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
use OpenApi\Attributes as OA;
use App\Http\Requests\UpdateBannerRequest;

class ProfileController extends Controller
{
    #[OA\Get(
        path: '/api/me',
        operationId: 'profileShow',
        tags: ['Profile'],
        summary: 'Ambil profil user yang login',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Profil user',
                content: new OA\JsonContent(ref: '#/components/schemas/User'),
            ),
            new OA\Response(
                response: 401,
                description: 'Token tidak valid atau belum login',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user('api'));
    }

    #[OA\Put(
        path: '/api/me',
        operationId: 'profileUpdate',
        tags: ['Profile'],
        summary: 'Ubah profil dan pilihan onboarding',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Sya'),
                    new OA\Property(property: 'mascot', type: 'string', nullable: true, maxLength: 50, example: 'owl'),
                    new OA\Property(property: 'target_band', type: 'number', format: 'float', minimum: 0, maximum: 9, example: 6.5),
                    new OA\Property(property: 'daily_minutes', type: 'integer', minimum: 1, maximum: 120, example: 10),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Profil terupdate',
                content: new OA\JsonContent(ref: '#/components/schemas/User'),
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
    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user('api');
        $user->update($request->validated());

        return new UserResource($user->refresh());
    }

    #[OA\Post(
        path: '/api/me/avatar',
        operationId: 'profileAvatar',
        tags: ['Profile'],
        summary: 'Upload foto profil',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['avatar'],
                    properties: [
                        new OA\Property(property: 'avatar', type: 'string', format: 'binary', description: 'File gambar jpg/jpeg/png/webp, maksimal 2MB'),
                    ],
                ),
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Avatar berhasil diupload',
                content: new OA\JsonContent(
                    required: ['avatar_url', 'user'],
                    properties: [
                        new OA\Property(property: 'avatar_url', type: 'string', example: 'http://127.0.0.1:8000/storage/avatars/abc.png'),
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
                description: 'File tidak valid atau terlalu besar',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError'),
            ),
        ],
    )]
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
        public function banner(UpdateBannerRequest $request): JsonResponse
    {
        $user = $request->user('api');

        $path = $request->file('banner')->store('banners', 'public');
        $bannerUrl = Storage::disk('public')->url($path);
        $oldPath = $this->avatarPathFromUrl($user->banner_url);

        $user->update(['banner_url' => $bannerUrl]);

        if ($oldPath !== null && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }

        return response()->json([
            'banner_url' => $bannerUrl,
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
