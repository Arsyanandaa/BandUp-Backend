<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttemptRequest;
use App\Http\Resources\AttemptResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AttemptController extends Controller
{
    public function store(StoreAttemptRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user('api');

        [$attempt, $user, $xpGained] = DB::transaction(function () use ($user, $validated): array {
            $attempt = $user->attempts()->create($validated);

            $xpGained = 10 + $validated['score'];
            $today = now()->toDateString();
            $yesterday = now()->subDay()->toDateString();
            $lastActive = $user->last_active_date?->toDateString();

            $streak = match (true) {
                $lastActive === $today => $user->streak,
                $lastActive === $yesterday => $user->streak + 1,
                default => 1,
            };

            $user->update([
                'xp' => $user->xp + $xpGained,
                'streak' => $streak,
                'last_active_date' => $today,
            ]);

            return [$attempt, $user, $xpGained];
        });

        return response()->json([
            'attempt' => new AttemptResource($attempt),
            'xp_gained' => $xpGained,
            'user' => new UserResource($user->refresh()),
        ], 201);
    }
}
