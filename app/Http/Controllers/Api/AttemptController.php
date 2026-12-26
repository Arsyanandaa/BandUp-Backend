<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttemptRequest;
use App\Http\Resources\AttemptResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class AttemptController extends Controller
{
    #[OA\Post(
        path: '/api/attempts',
        operationId: 'attemptsStore',
        tags: ['Practice'],
        summary: 'Simpan hasil latihan dan update XP/streak',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['lesson_id', 'score', 'duration_seconds'],
                properties: [
                    new OA\Property(property: 'lesson_id', type: 'integer', example: 1),
                    new OA\Property(property: 'score', type: 'integer', minimum: 0, maximum: 100, example: 80),
                    new OA\Property(property: 'duration_seconds', type: 'integer', minimum: 0, example: 120),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Attempt tersimpan, XP bertambah 10 + score, streak diperbarui',
                content: new OA\JsonContent(
                    required: ['attempt', 'xp_gained', 'user'],
                    properties: [
                        new OA\Property(property: 'attempt', ref: '#/components/schemas/Attempt'),
                        new OA\Property(property: 'xp_gained', type: 'integer', example: 90),
                        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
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
