<?php

namespace Tests\Feature\Http\Middleware;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class EnsureUserHasRoleTest extends TestCase
{
    use RefreshDatabase;

    private function defineAdminRoute(): void
    {
        Route::middleware(['auth:api', 'role:admin'])
            ->get('/api/_test/admin-only', fn () => response()->json(['ok' => true]));
    }

    public function test_returns_401_when_request_has_no_token(): void
    {
        $this->defineAdminRoute();

        $this->getJson('/api/_test/admin-only')
            ->assertUnauthorized();
    }

    public function test_returns_403_when_user_has_wrong_role(): void
    {
        $this->defineAdminRoute();

        $user = User::factory()->create();

        $this->withToken(JWTAuth::fromUser($user))
            ->getJson('/api/_test/admin-only')
            ->assertForbidden()
            ->assertJsonPath('message', 'Forbidden.');
    }

    public function test_allows_user_with_admin_role(): void
    {
        $this->defineAdminRoute();

        $admin = User::factory()->admin()->create();

        $this->withToken(JWTAuth::fromUser($admin))
            ->getJson('/api/_test/admin-only')
            ->assertOk()
            ->assertJsonPath('ok', true);
    }
}
