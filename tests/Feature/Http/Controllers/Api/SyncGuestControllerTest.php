<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\Lesson;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class SyncGuestControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_requires_authentication(): void
    {
        $this->postJson('/api/sync-guest', ['xp' => 50])->assertUnauthorized();
    }

    public function test_sync_creates_attempts_and_updates_guest_progress(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 10:00:00'));

        $user = User::factory()->create([
            'mascot' => null,
            'target_band' => null,
            'daily_minutes' => null,
            'xp' => 0,
            'streak' => 0,
            'last_active_date' => null,
        ]);
        $lesson = Lesson::factory()->create();

        $this->withToken(JWTAuth::fromUser($user))
            ->postJson('/api/sync-guest', [
                'mascot' => 'owl',
                'target_band' => 7.5,
                'daily_minutes' => 15,
                'xp' => 120,
                'streak' => 4,
                'last_active_date' => '2026-12-25',
                'attempts' => [
                    [
                        'lesson_id' => $lesson->id,
                        'score' => 80,
                        'duration_seconds' => 120,
                        'created_at' => '2026-12-25 08:00:00',
                    ],
                    [
                        'lesson_id' => $lesson->id,
                        'score' => 60,
                        'duration_seconds' => 90,
                        'created_at' => '2026-12-25 09:00:00',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('synced_attempts', 2)
            ->assertJsonPath('user.mascot', 'owl')
            ->assertJsonPath('user.target_band', 7.5)
            ->assertJsonPath('user.daily_minutes', 15)
            ->assertJsonPath('user.xp', 120)
            ->assertJsonPath('user.streak', 4)
            ->assertJsonPath('user.last_active_date', '2026-12-25');

        $this->assertDatabaseHas('attempts', [
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'score' => 80,
            'duration_seconds' => 120,
            'created_at' => '2026-12-25 08:00:00',
        ]);
        $this->assertDatabaseHas('attempts', [
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'score' => 60,
            'duration_seconds' => 90,
            'created_at' => '2026-12-25 09:00:00',
        ]);
    }

    public function test_sync_does_not_lower_existing_progress(): void
    {
        $user = User::factory()->create([
            'xp' => 200,
            'streak' => 10,
            'last_active_date' => '2026-12-26',
        ]);

        $this->withToken(JWTAuth::fromUser($user))
            ->postJson('/api/sync-guest', [
                'xp' => 50,
                'streak' => 2,
                'last_active_date' => '2026-12-20',
            ])
            ->assertOk()
            ->assertJsonPath('synced_attempts', 0)
            ->assertJsonPath('user.xp', 200)
            ->assertJsonPath('user.streak', 10)
            ->assertJsonPath('user.last_active_date', '2026-12-26');
    }

    public function test_sync_sets_last_active_date_today_when_streak_has_no_date(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 10:00:00'));

        $user = User::factory()->create([
            'streak' => 0,
            'last_active_date' => null,
        ]);

        $this->withToken(JWTAuth::fromUser($user))
            ->postJson('/api/sync-guest', [
                'streak' => 3,
            ])
            ->assertOk()
            ->assertJsonPath('user.streak', 3)
            ->assertJsonPath('user.last_active_date', '2026-12-26');
    }

    public function test_sync_allows_partial_payload_without_changes(): void
    {
        $user = User::factory()->create([
            'mascot' => 'cat',
            'xp' => 40,
            'streak' => 2,
        ]);

        Auth::forgetGuards();

        $this->withToken(JWTAuth::fromUser($user))
            ->postJson('/api/sync-guest', [])
            ->assertOk()
            ->assertJsonPath('synced_attempts', 0)
            ->assertJsonPath('user.mascot', 'cat')
            ->assertJsonPath('user.xp', 40)
            ->assertJsonPath('user.streak', 2);
    }

    public function test_sync_accepts_target_band_and_daily_minutes_used_by_mobile_onboarding(): void
    {
        $user = User::factory()->create([
            'target_band' => null,
            'daily_minutes' => null,
        ]);

        $this->withToken(JWTAuth::fromUser($user))
            ->postJson('/api/sync-guest', [
                'target_band' => 6,
                'daily_minutes' => 20,
            ])
            ->assertOk()
            ->assertJsonPath('user.daily_minutes', 20);

        $user->refresh();

        $this->assertEquals(6.0, $user->target_band);
        $this->assertSame(20, $user->daily_minutes);
    }

    public function test_sync_rejects_invalid_payload_with_422(): void
    {
        $user = User::factory()->create();

        $this->withToken(JWTAuth::fromUser($user))
            ->postJson('/api/sync-guest', [
                'target_band' => 12,
                'daily_minutes' => 500,
                'xp' => -1,
                'streak' => -1,
                'last_active_date' => 'not-a-date',
                'attempts' => [
                    [
                        'lesson_id' => 99999,
                        'score' => 150,
                        'duration_seconds' => -5,
                        'created_at' => 'not-a-date',
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'target_band',
                'daily_minutes',
                'xp',
                'streak',
                'last_active_date',
                'attempts.0.lesson_id',
                'attempts.0.score',
                'attempts.0.duration_seconds',
                'attempts.0.created_at',
            ]);
    }
}
