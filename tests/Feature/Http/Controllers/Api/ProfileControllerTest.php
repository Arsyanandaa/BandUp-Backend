<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_requires_authentication(): void
    {
        $this->putJson('/api/me', ['name' => 'Sya'])->assertUnauthorized();
    }

    public function test_update_changes_profile_fields_and_ignores_protected_attributes(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);

        $this->withToken(JWTAuth::fromUser($user))
            ->putJson('/api/me', [
                'name' => 'Sya',
                'mascot' => 'owl',
                'target_band' => 6.5,
                'daily_minutes' => 10,
                'role' => 'admin',
                'xp' => 9999,
            ])
            ->assertOk()
            ->assertJsonPath('name', 'Sya')
            ->assertJsonPath('mascot', 'owl')
            ->assertJsonPath('target_band', 6.5)
            ->assertJsonPath('daily_minutes', 10)
            ->assertJsonPath('role', 'user')
            ->assertJsonPath('xp', 0);

        $user->refresh();

        $this->assertSame('Sya', $user->name);
        $this->assertSame('owl', $user->mascot);
        $this->assertSame(6.5, $user->target_band);
        $this->assertSame(10, $user->daily_minutes);
        $this->assertSame(UserRole::User, $user->role);
        $this->assertSame(0, $user->xp);
    }

    public function test_update_rejects_invalid_values_with_422(): void
    {
        $user = User::factory()->create();

        $this->withToken(JWTAuth::fromUser($user))
            ->putJson('/api/me', [
                'name' => '',
                'mascot' => str_repeat('a', 51),
                'target_band' => 12,
                'daily_minutes' => 500,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'mascot', 'target_band', 'daily_minutes']);
    }

    public function test_update_accepts_target_band_and_daily_minutes_used_by_mobile_onboarding(): void
    {
        $user = User::factory()->create();

        $this->withToken(JWTAuth::fromUser($user))
            ->putJson('/api/me', [
                'target_band' => 7,
                'daily_minutes' => 30,
            ])
            ->assertOk()
            ->assertJsonPath('daily_minutes', 30);

        $user->refresh();

        $this->assertEquals(7.0, $user->target_band);
        $this->assertSame(30, $user->daily_minutes);
    }

    public function test_avatar_requires_authentication(): void
    {
        $this->postJson('/api/me/avatar')->assertUnauthorized();
    }

    public function test_avatar_upload_stores_file_and_updates_avatar_url(): void
    {
        Storage::fake('public');

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('avatar.png', 200, 200);

        $response = $this->withToken(JWTAuth::fromUser($user))
            ->post('/api/me/avatar', ['avatar' => $file], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonStructure(['avatar_url', 'user' => ['id', 'avatar_url']]);

        $avatarUrl = $response->json('avatar_url');
        $path = $this->storagePath($avatarUrl);

        $this->assertNotSame('', $path);
        $disk->assertExists($path);
        $this->assertSame($avatarUrl, $user->refresh()->avatar_url);
        $this->assertSame($avatarUrl, $response->json('user.avatar_url'));
    }

    public function test_avatar_upload_deletes_previous_file(): void
    {
        Storage::fake('public');

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $firstResponse = $this->withToken($token)
            ->post('/api/me/avatar', [
                'avatar' => UploadedFile::fake()->image('first.png', 100, 100),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $firstPath = $this->storagePath($firstResponse->json('avatar_url'));
        $disk->assertExists($firstPath);

        $secondResponse = $this->withToken($token)
            ->post('/api/me/avatar', [
                'avatar' => UploadedFile::fake()->image('second.png', 100, 100),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $secondPath = $this->storagePath($secondResponse->json('avatar_url'));

        $disk->assertMissing($firstPath);
        $disk->assertExists($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
    }

    public function test_avatar_rejects_missing_or_non_image_file_with_422(): void
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $this->withToken($token)
            ->postJson('/api/me/avatar')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar']);

        $this->withToken($token)
            ->post('/api/me/avatar', [
                'avatar' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar']);
    }

    private function storagePath(string $url): string
    {
        return Str::after(parse_url($url, PHP_URL_PATH) ?? '', '/storage/');
    }
}
