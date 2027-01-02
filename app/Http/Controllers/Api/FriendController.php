<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Friendship;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class FriendController extends Controller
{
    #[OA\Get(path: '/api/users/search', operationId: 'usersSearch', tags: ['Friends'], summary: 'Cari user berdasarkan nama', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'q', in: 'query', required: true, schema: new OA\Schema(type: 'string', minLength: 2))], responses: [new OA\Response(response: 200, description: 'Daftar user')])]
    public function search(Request $request): JsonResponse
    {
        $query = $request->validate(['q' => ['required', 'string', 'min:2', 'max:50']])['q'];
        $me = $request->user();
        // % dan _ diperlakukan sebagai huruf biasa
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query).'%';

        $users = User::query()
            ->whereKeyNot($me->id)
            ->where('role', '!=', UserRole::Admin)
            ->whereRaw("name LIKE ? ESCAPE '!'", [$like])
            ->orderBy('name')
            ->limit(20)
            ->get();

        return response()->json($users->map(function (User $user) use ($me): array {
            $friendship = Friendship::between($me->id, $user->id);

            return $this->profile($user) + [
                // Nama bisa kembar, jadi email disamarkan sebagai pembeda
                'email_masked' => Str::mask($user->email, '*', 2, max(strpos($user->email, '@') - 2, 1)),
                'relation' => match (true) {
                    $friendship === null => 'none',
                    $friendship->status === Friendship::ACCEPTED => 'friends',
                    $friendship->requester_id == $me->id => 'sent',
                    default => 'received',
                },
            ];
        }));
    }

    #[OA\Get(path: '/api/friends', operationId: 'friendsIndex', tags: ['Friends'], summary: 'Daftar teman', security: [['bearerAuth' => []]], responses: [new OA\Response(response: 200, description: 'Daftar teman, pesan terakhir, dan jumlah belum dibaca')])]
    public function index(Request $request): JsonResponse
    {
        $me = $request->user();

        $friends = $this->friendsOf($me)->map(function (User $friend) use ($me): array {
            $last = $this->conversation($me->id, $friend->id)->latest('id')->first();

            return $this->profile($friend) + [
                'unread_count' => Message::where('sender_id', $friend->id)->where('receiver_id', $me->id)->whereNull('read_at')->count(),
                'last_message' => $last?->toPayload(),
            ];
        });

        return response()->json($friends->sortByDesc(fn (array $f) => $f['last_message']['id'] ?? 0)->values());
    }

    #[OA\Get(path: '/api/friends/requests', operationId: 'friendRequestsIndex', tags: ['Friends'], summary: 'Request pertemanan yang masuk', security: [['bearerAuth' => []]], responses: [new OA\Response(response: 200, description: 'Daftar request')])]
    public function requests(Request $request): JsonResponse
    {
        return response()->json($this->incoming($request->user()));
    }

    #[OA\Post(path: '/api/friends/requests', operationId: 'friendRequestsStore', tags: ['Friends'], summary: 'Kirim request pertemanan', security: [['bearerAuth' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['user_id'], properties: [new OA\Property(property: 'user_id', type: 'integer')])), responses: [new OA\Response(response: 201, description: 'Request terkirim')])]
    public function store(Request $request): JsonResponse
    {
        $id = (int) $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']])['user_id'];
        $me = $request->user();

        if ($id === $me->id) {
            return response()->json(['message' => 'Tidak bisa menambahkan diri sendiri.'], 422);
        }

        $existing = Friendship::between($me->id, $id);

        if ($existing === null) {
            Friendship::create(['requester_id' => $me->id, 'addressee_id' => $id, 'status' => Friendship::PENDING]);

            return response()->json(['status' => Friendship::PENDING], 201);
        }

        // Dia sudah lebih dulu mengirim request: langsung jadi teman
        if ($existing->status === Friendship::PENDING && $existing->addressee_id == $me->id) {
            $existing->update(['status' => Friendship::ACCEPTED]);

            return response()->json(['status' => Friendship::ACCEPTED]);
        }

        return response()->json(['message' => $existing->status === Friendship::ACCEPTED ? 'Kalian sudah berteman.' : 'Request sudah dikirim.'], 422);
    }

    #[OA\Post(path: '/api/friends/requests/{friendship}/accept', operationId: 'friendRequestsAccept', tags: ['Friends'], summary: 'Terima request', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'friendship', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Diterima')])]
    public function accept(Request $request, Friendship $friendship): JsonResponse
    {
        $this->ensureAddressee($request, $friendship);
        $friendship->update(['status' => Friendship::ACCEPTED]);

        return response()->json(['status' => Friendship::ACCEPTED]);
    }

    #[OA\Delete(path: '/api/friends/requests/{friendship}', operationId: 'friendRequestsReject', tags: ['Friends'], summary: 'Tolak request', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'friendship', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Ditolak')])]
    public function reject(Request $request, Friendship $friendship): JsonResponse
    {
        $this->ensureAddressee($request, $friendship);
        $friendship->delete();

        return response()->json(['message' => 'Request ditolak.']);
    }

    #[OA\Get(path: '/api/friends/{user}/messages', operationId: 'messagesIndex', tags: ['Friends'], summary: 'Isi chat dengan teman', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'after_id', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Pesan urut dari yang lama')])]
    public function messages(Request $request, User $user): JsonResponse
    {
        $me = $request->user();
        $this->ensureFriends($me, $user);
        $after = (int) $request->query('after_id', 0);

        $messages = $this->conversation($me->id, $user->id)
            ->where('id', '>', $after)
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        Message::where('sender_id', $user->id)->where('receiver_id', $me->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json($messages->map->toPayload());
    }

    #[OA\Post(path: '/api/friends/{user}/messages', operationId: 'messagesStore', tags: ['Friends'], summary: 'Kirim pesan ke teman', security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['body'], properties: [new OA\Property(property: 'body', type: 'string', maxLength: 1000)])), responses: [new OA\Response(response: 201, description: 'Terkirim')])]
    public function send(Request $request, User $user): JsonResponse
    {
        $me = $request->user();
        $this->ensureFriends($me, $user);
        $body = $request->validate(['body' => ['required', 'string', 'max:1000']])['body'];

        $message = Message::create(['sender_id' => $me->id, 'receiver_id' => $user->id, 'body' => $body]);

        return response()->json($message->toPayload(), 201);
    }

    #[OA\Get(path: '/api/friends/updates', operationId: 'friendsUpdates', tags: ['Friends'], summary: 'Ringkasan untuk notifikasi', security: [['bearerAuth' => []]], responses: [new OA\Response(response: 200, description: 'Request masuk, teman, dan pesan belum dibaca')])]
    public function updates(Request $request): JsonResponse
    {
        $me = $request->user();

        $unread = Message::with('sender')->where('receiver_id', $me->id)->whereNull('read_at')->latest('id')->limit(20)->get();

        return response()->json([
            'requests' => $this->incoming($me),
            'friends' => $this->friendsOf($me)->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])->values(),
            'unread' => $unread->map(fn (Message $m) => $m->toPayload() + ['sender_name' => $m->sender->name])->values(),
        ]);
    }

    /** @return array<string, mixed> Data yang boleh dilihat user lain */
    private function profile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'avatar_url' => $user->avatar_url,
            'mascot' => $user->mascot,
        ];
    }

    private function incoming(User $me)
    {
        return Friendship::with('requester')
            ->where('addressee_id', $me->id)
            ->where('status', Friendship::PENDING)
            ->latest('id')
            ->get()
            ->map(fn (Friendship $f) => ['id' => $f->id, 'user' => $this->profile($f->requester)])
            ->values();
    }

    private function friendsOf(User $me)
    {
        return Friendship::with(['requester', 'addressee'])
            ->where('status', Friendship::ACCEPTED)
            ->where(fn ($q) => $q->where('requester_id', $me->id)->orWhere('addressee_id', $me->id))
            ->get()
            ->map(fn (Friendship $f) => $f->requester_id == $me->id ? $f->addressee : $f->requester);
    }

    private function conversation(int $a, int $b)
    {
        return Message::query()->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('sender_id', $a)->where('receiver_id', $b))
            ->orWhere(fn ($q) => $q->where('sender_id', $b)->where('receiver_id', $a)));
    }

    private function ensureAddressee(Request $request, Friendship $friendship): void
    {
        abort_unless(
            $friendship->addressee_id == $request->user()->id && $friendship->status === Friendship::PENDING,
            403,
            'Request ini bukan untukmu.',
        );
    }

    private function ensureFriends(User $me, User $other): void
    {
        abort_unless(
            Friendship::between($me->id, $other->id)?->status === Friendship::ACCEPTED,
            403,
            'Kalian belum berteman.',
        );
    }
}
