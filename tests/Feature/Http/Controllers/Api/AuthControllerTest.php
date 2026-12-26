<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_user_and_returns_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Sya',
            'email' => 'sya@mail.com',
            'password' => 'rahasia123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'role', 'xp', 'streak'],
            ])
            ->assertJsonPath('user.name', 'Sya')
            ->assertJsonPath('user.email', 'sya@mail.com')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('user.xp', 0)
            ->assertJsonPath('user.streak', 0);

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('users', [
            'email' => 'sya@mail.com',
            'role' => UserRole::User->value,
        ]);
    }

    public function test_register_ignores_attempted_admin_role(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Sya',
            'email' => 'sya@mail.com',
            'password' => 'rahasia123',
            'role' => 'admin',
        ])->assertCreated()
            ->assertJsonPath('user.role', 'user');

        $this->assertDatabaseHas('users', [
            'email' => 'sya@mail.com',
            'role' => UserRole::User->value,
        ]);
    }

    public function test_register_rejects_empty_payload_with_422(): void
    {
        $this->postJson('/api/auth/register')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_register_rejects_duplicate_email_with_422(): void
    {
        User::factory()->create(['email' => 'sya@mail.com']);

        $this->postJson('/api/auth/register', [
            'name' => 'Sya',
            'email' => 'sya@mail.com',
            'password' => 'rahasia123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_rejects_short_password_with_422(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Sya',
            'email' => 'sya@mail.com',
            'password' => '123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_login_returns_token_and_user_for_valid_credentials(): void
    {
        $user = User::factory()->create([
            'name' => 'Sya',
            'email' => 'user@mail.com',
            'password' => 'rahasia123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'user@mail.com',
            'password' => 'rahasia123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'role']])
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.name', 'Sya')
            ->assertJsonPath('user.role', 'user');

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_login_rejects_wrong_password_with_401(): void
    {
        User::factory()->create([
            'email' => 'user@mail.com',
            'password' => 'rahasia123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'user@mail.com',
            'password' => 'salah123',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid email or password.');
    }

    public function test_login_rejects_empty_payload_with_422(): void
    {
        $this->postJson('/api/auth/login')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_me_returns_401_without_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_me_returns_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->withToken(JWTAuth::fromUser($user))
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('email', $user->email);
    }

    public function test_logout_invalidates_token(): void
    {
        $user = User::factory()->create([
            'email' => 'user@mail.com',
            'password' => 'rahasia123',
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'user@mail.com',
            'password' => 'rahasia123',
        ])->json('token');

        Auth::forgetGuards();

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        Auth::forgetGuards();

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    public function test_logout_returns_401_without_token(): void
    {
        $this->postJson('/api/auth/logout')->assertUnauthorized();
    }
}
