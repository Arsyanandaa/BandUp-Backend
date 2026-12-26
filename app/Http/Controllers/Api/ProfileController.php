<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAvatarRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user('api'));
    }

    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user('api');
        $user->update($request->validated());

        return new UserResource($user->refresh());
    }

    public function avatar(UpdateAvatarRequest $request): JsonResponse
    {
        $user = $request->user('api');

        $path = $request->file('avatar')->store('avatars', 'public');
        $avatarUrl = Storage::disk('public')->url($path);
        $oldPath = $this->avatarPathFromUrl($user->avatar_url);

        $user->update(['avatar_url' => $avatarUrl]);

        if ($oldPath !== null && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }

        return response()->json([
            'avatar_url' => $avatarUrl,
            'user' => new UserResource($user->refresh()),
        ]);
    }

    private function avatarPathFromUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH);

        if (! is_string($path) || ! str_starts_with($path, '/storage/')) {
            return null;
        }

        return Str::after($path, '/storage/');
    }
}
