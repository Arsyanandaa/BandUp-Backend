<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\Lesson;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AttemptControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_requires_authentication(): void
    {
        $lesson = Lesson::factory()->create();

        $this->postJson('/api/attempts', [
            'lesson_id' => $lesson->id,
            'score' => 80,
            'duration_seconds' => 90,
        ])->assertUnauthorized();
    }

    public function test_store_rejects_invalid_payload_with_422(): void
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $this->withToken($token)
            ->postJson('/api/attempts')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lesson_id', 'score', 'duration_seconds']);

        $this->withToken($token)
            ->postJson('/api/attempts', [
                'lesson_id' => 99999,
                'score' => 101,
                'duration_seconds' => -1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lesson_id', 'score', 'duration_seconds']);
    }

    public function test_store_creates_attempt_and_updates_xp_streak_and_active_date(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 10:00:00'));

        $lesson = Lesson::factory()->create();
        $user = User::factory()->create([
            'xp' => 0,
            'streak' => 0,
            'last_active_date' => null,
        ]);

        $this->postAttempt($user, [
            'lesson_id' => $lesson->id,
            'score' => 80,
            'duration_seconds' => 90,
        ])
            ->assertCreated()
            ->assertJsonPath('attempt.lesson_id', $lesson->id)
            ->assertJsonPath('attempt.score', 80)
            ->assertJsonPath('attempt.duration_seconds', 90)
            ->assertJsonPath('xp_gained', 90)
            ->assertJsonPath('user.xp', 90)
            ->assertJsonPath('user.streak', 1)
            ->assertJsonPath('user.last_active_date', '2026-12-26');

        $this->assertDatabaseHas('attempts', [
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'score' => 80,
            'duration_seconds' => 90,
        ]);
    }

    public function test_second_attempt_on_same_day_adds_xp_without_incrementing_streak(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 10:00:00'));

        $lesson = Lesson::factory()->create();
        $user = User::factory()->create(['xp' => 0, 'streak' => 0]);

        $this->postAttempt($user, [
            'lesson_id' => $lesson->id,
            'score' => 40,
            'duration_seconds' => 60,
        ])->assertCreated()
            ->assertJsonPath('user.xp', 50)
            ->assertJsonPath('user.streak', 1);

        $user->refresh();

        $this->postAttempt($user, [
            'lesson_id' => $lesson->id,
            'score' => 20,
            'duration_seconds' => 45,
        ])->assertCreated()
            ->assertJsonPath('xp_gained', 30)
            ->assertJsonPath('user.xp', 80)
            ->assertJsonPath('user.streak', 1)
            ->assertJsonPath('user.last_active_date', '2026-12-26');
    }

    public function test_attempt_on_next_day_increments_streak(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 10:00:00'));

        $lesson = Lesson::factory()->create();
        $user = User::factory()->create(['xp' => 0, 'streak' => 0]);

        $this->postAttempt($user, [
            'lesson_id' => $lesson->id,
            'score' => 70,
            'duration_seconds' => 60,
        ])->assertCreated()
            ->assertJsonPath('user.xp', 80)
            ->assertJsonPath('user.streak', 1);

        $this->travelTo(Carbon::parse('2026-12-27 09:00:00'));
        $user->refresh();

        $this->postAttempt($user, [
            'lesson_id' => $lesson->id,
            'score' => 30,
            'duration_seconds' => 60,
        ])->assertCreated()
            ->assertJsonPath('xp_gained', 40)
            ->assertJsonPath('user.xp', 120)
            ->assertJsonPath('user.streak', 2)
            ->assertJsonPath('user.last_active_date', '2026-12-27');
    }

    public function test_attempt_after_missed_day_resets_streak_to_one(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 10:00:00'));

        $lesson = Lesson::factory()->create();
        $user = User::factory()->create([
            'xp' => 0,
            'streak' => 5,
            'last_active_date' => '2026-12-20',
        ]);

        $this->postAttempt($user, [
            'lesson_id' => $lesson->id,
            'score' => 0,
            'duration_seconds' => 30,
        ])->assertCreated()
            ->assertJsonPath('xp_gained', 10)
            ->assertJsonPath('user.xp', 10)
            ->assertJsonPath('user.streak', 1)
            ->assertJsonPath('user.last_active_date', '2026-12-26');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postAttempt(User $user, array $payload): TestResponse
    {
        Auth::forgetGuards();

        return $this->withToken(JWTAuth::fromUser($user))
            ->postJson('/api/attempts', $payload);
    }
}
