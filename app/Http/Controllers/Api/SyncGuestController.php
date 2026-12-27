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
use OpenApi\Attributes as OA;

class SyncGuestController extends Controller
{
    #[OA\Post(
        path: '/api/sync-guest',
        operationId: 'syncGuest',
        tags: ['Practice'],
        summary: 'Sinkronkan onboarding dan progres guest ke user baru',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'mascot', type: 'string', nullable: true, example: 'owl'),
                    new OA\Property(property: 'target_band', type: 'number', format: 'float', minimum: 0, maximum: 9, example: 6.5),
                    new OA\Property(property: 'daily_minutes', type: 'integer', minimum: 1, maximum: 120, example: 10),
                    new OA\Property(property: 'xp', type: 'integer', minimum: 0, example: 120),
                    new OA\Property(property: 'streak', type: 'integer', minimum: 0, example: 3),
                    new OA\Property(property: 'last_active_date', type: 'string', format: 'date', nullable: true, example: '2026-12-25'),
                    new OA\Property(
                        property: 'attempts',
                        type: 'array',
                        items: new OA\Items(
                            required: ['lesson_id', 'score'],
                            properties: [
                                new OA\Property(property: 'lesson_id', type: 'integer', example: 1),
                                new OA\Property(property: 'score', type: 'integer', minimum: 0, maximum: 100, example: 70),
                                new OA\Property(property: 'duration_seconds', type: 'integer', minimum: 0, example: 90),
                                new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-12-25 08:00:00'),
                            ],
                        ),
                    ),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Progres guest tersinkron',
                content: new OA\JsonContent(
                    required: ['user', 'synced_attempts'],
                    properties: [
                        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
                        new OA\Property(property: 'synced_attempts', type: 'integer', example: 1),
                    ],
                ),
            ),
            new OA\Response(
                response: 401,
                description: 'Token tidak valid atau belum login',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'Validasi gagal',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError'),
            ),
        ],
    )]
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
