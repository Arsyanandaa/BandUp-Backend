<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncGuestRequest;
use App\Http\Resources\UserResource;
use App\Models\Attempt;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SyncGuestController extends Controller
{
    public function sync(SyncGuestRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user('api');

        $syncedAttempts = DB::transaction(function () use ($user, $validated): int {
            $updates = Arr::only($validated, ['mascot', 'target_band', 'daily_minutes']);

            if (isset($validated['xp'])) {
                $updates['xp'] = max($user->xp, (int) $validated['xp']);
            }

            if (isset($validated['streak'])) {
                $updates['streak'] = max($user->streak, (int) $validated['streak']);
            }

            $lastActive = $user->last_active_date?->toDateString();
            $incomingDate = isset($validated['last_active_date'])
                ? Carbon::parse($validated['last_active_date'])->toDateString()
                : null;

            if ($incomingDate !== null && ($lastActive === null || $incomingDate > $lastActive)) {
                $updates['last_active_date'] = $incomingDate;
                $lastActive = $incomingDate;
            }

            if (($validated['streak'] ?? 0) > 0 && $lastActive === null) {
                $updates['last_active_date'] = now()->toDateString();
            }

            $user->update($updates);

            $synced = 0;

            foreach ($validated['attempts'] ?? [] as $attemptData) {
                /** @var Attempt $attempt */
                $attempt = $user->attempts()->make([
                    'lesson_id' => $attemptData['lesson_id'],
                    'score' => $attemptData['score'],
                    'duration_seconds' => $attemptData['duration_seconds'] ?? 0,
                ]);

                if (isset($attemptData['created_at'])) {
                    $createdAt = Carbon::parse($attemptData['created_at']);
                    $attempt->created_at = $createdAt;
                    $attempt->updated_at = $createdAt;
                }

                $attempt->save();
                $synced++;
            }

            return $synced;
        });

        /** @var User $freshUser */
        $freshUser = $user->refresh();

        return response()->json([
            'user' => new UserResource($freshUser),
            'synced_attempts' => $syncedAttempts,
        ]);
    }
}
