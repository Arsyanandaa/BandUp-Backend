<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_admin_account_with_hashed_password(): void
    {
        $this->seed(AdminSeeder::class);

        $admin = User::query()->where('email', 'admin@bandup.test')->firstOrFail();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('password123', $admin->password));
    }

    public function test_does_not_duplicate_admin_when_run_twice(): void
    {
        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::query()->where('email', 'admin@bandup.test')->count());
    }
}
