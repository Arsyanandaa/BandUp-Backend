<?php

namespace Tests\Feature\Database\Seeders;

use App\Models\Lesson;
use Database\Seeders\LessonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LessonSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_reading_and_listening_lessons_with_questions_and_options(): void
    {
        $this->seed(LessonSeeder::class);

        $reading = Lesson::query()->where('skill', 'reading')->firstOrFail();
        $listening = Lesson::query()->where('skill', 'listening')->firstOrFail();

        $this->assertSame('Focus', $reading->title);
        $this->assertSame(2, $reading->questions()->count());
        $this->assertTrue($reading->questions()->first()->options()->where('is_correct', true)->exists());

        $this->assertSame('Campus Life', $listening->title);
        $this->assertNotEmpty($listening->questions()->first()->audio_url);
        $this->assertSame(1, $listening->questions()->first()->options()->where('is_correct', true)->count());
    }

    public function test_does_not_duplicate_lessons_when_run_twice(): void
    {
        $this->seed(LessonSeeder::class);
        $this->seed(LessonSeeder::class);

        $this->assertSame(2, Lesson::query()->count());
    }
}
