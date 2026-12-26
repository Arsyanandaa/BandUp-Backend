<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\Lesson;
use App\Models\Option;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LessonControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_lessons_with_question_counts(): void
    {
        $reading = Lesson::factory()->create([
            'title' => 'Focus',
            'skill' => 'reading',
            'level' => 1,
        ]);
        Question::factory()->count(2)->for($reading)->create();

        $listening = Lesson::factory()->create([
            'title' => 'Campus Life',
            'skill' => 'listening',
            'level' => 2,
        ]);

        $this->getJson('/api/lessons')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonStructure([
                '*' => ['id', 'title', 'skill', 'level', 'questions_count'],
            ])
            ->assertJsonPath('0.id', $reading->id)
            ->assertJsonPath('0.title', 'Focus')
            ->assertJsonPath('0.questions_count', 2)
            ->assertJsonPath('1.id', $listening->id)
            ->assertJsonPath('1.questions_count', 0);
    }

    public function test_show_returns_questions_and_options_including_answer_key(): void
    {
        $lesson = Lesson::factory()->create([
            'title' => 'Focus',
            'skill' => 'reading',
            'level' => 1,
        ]);

        $question = Question::factory()->for($lesson)->create([
            'passage' => 'A short passage.',
            'audio_url' => null,
            'prompt' => 'What is the main idea?',
        ]);

        $correctOption = Option::factory()->for($question)->correct()->create([
            'text' => 'The right answer',
        ]);
        $wrongOption = Option::factory()->for($question)->create([
            'text' => 'The wrong answer',
        ]);

        $this->getJson("/api/lessons/{$lesson->id}")
            ->assertOk()
            ->assertJsonPath('id', $lesson->id)
            ->assertJsonPath('title', 'Focus')
            ->assertJsonPath('skill', 'reading')
            ->assertJsonPath('questions.0.id', $question->id)
            ->assertJsonPath('questions.0.passage', 'A short passage.')
            ->assertJsonPath('questions.0.audio_url', null)
            ->assertJsonPath('questions.0.prompt', 'What is the main idea?')
            ->assertJsonPath('questions.0.options.0.id', $correctOption->id)
            ->assertJsonPath('questions.0.options.0.text', 'The right answer')
            ->assertJsonPath('questions.0.options.0.is_correct', true)
            ->assertJsonPath('questions.0.options.1.id', $wrongOption->id)
            ->assertJsonPath('questions.0.options.1.is_correct', false);
    }

    public function test_show_includes_audio_url_for_listening_question(): void
    {
        $lesson = Lesson::factory()->create([
            'skill' => 'listening',
        ]);
        $question = Question::factory()->for($lesson)->create([
            'passage' => null,
            'audio_url' => 'https://example.com/audio/campus-life.mp3',
        ]);
        Option::factory()->for($question)->correct()->create();

        $this->getJson("/api/lessons/{$lesson->id}")
            ->assertOk()
            ->assertJsonPath('questions.0.passage', null)
            ->assertJsonPath('questions.0.audio_url', 'https://example.com/audio/campus-life.mp3');
    }

    public function test_show_returns_404_for_unknown_lesson(): void
    {
        $this->getJson('/api/lessons/99999')->assertNotFound();
    }
}
