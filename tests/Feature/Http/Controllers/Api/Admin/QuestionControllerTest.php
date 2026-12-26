<?php

namespace Tests\Feature\Http\Controllers\Api\Admin;

use App\Models\Lesson;
use App\Models\Option;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class QuestionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401_on_all_admin_question_routes(): void
    {
        $question = Question::factory()->create();

        $this->postJson('/api/admin/questions', [])->assertUnauthorized();
        $this->putJson("/api/admin/questions/{$question->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/admin/questions/{$question->id}")->assertUnauthorized();
    }

    public function test_non_admin_user_gets_403_on_all_admin_question_routes(): void
    {
        $lesson = Lesson::factory()->create();
        $question = Question::factory()->for($lesson)->create();
        $token = JWTAuth::fromUser(User::factory()->create());

        $this->withToken($token)
            ->postJson('/api/admin/questions', [
                'lesson_id' => $lesson->id,
                'prompt' => 'Question?',
                'options' => [
                    ['text' => 'A', 'is_correct' => true],
                    ['text' => 'B', 'is_correct' => false],
                ],
            ])
            ->assertForbidden();

        Auth::forgetGuards();

        $this->withToken($token)
            ->putJson("/api/admin/questions/{$question->id}", ['prompt' => 'Changed?'])
            ->assertForbidden();

        Auth::forgetGuards();

        $this->withToken($token)
            ->deleteJson("/api/admin/questions/{$question->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'prompt' => $question->prompt,
        ]);
    }

    public function test_admin_creates_question_with_options_and_it_appears_in_lesson(): void
    {
        $admin = User::factory()->admin()->create();
        $lesson = Lesson::factory()->create();

        $response = $this->withToken(JWTAuth::fromUser($admin))
            ->postJson('/api/admin/questions', [
                'lesson_id' => $lesson->id,
                'passage' => 'Passage text.',
                'audio_url' => 'https://example.com/audio/question.mp3',
                'prompt' => 'What is the main idea?',
                'options' => [
                    ['text' => 'First option', 'is_correct' => false],
                    ['text' => 'Second option', 'is_correct' => true],
                    ['text' => 'Third option'],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('lesson_id', $lesson->id)
            ->assertJsonPath('passage', 'Passage text.')
            ->assertJsonPath('audio_url', 'https://example.com/audio/question.mp3')
            ->assertJsonPath('prompt', 'What is the main idea?')
            ->assertJsonCount(3, 'options')
            ->assertJsonPath('options.0.text', 'First option')
            ->assertJsonPath('options.0.is_correct', false)
            ->assertJsonPath('options.1.text', 'Second option')
            ->assertJsonPath('options.1.is_correct', true)
            ->assertJsonPath('options.2.is_correct', false);

        $questionId = $response->json('id');

        $this->assertDatabaseHas('questions', [
            'id' => $questionId,
            'lesson_id' => $lesson->id,
            'prompt' => 'What is the main idea?',
        ]);
        $this->assertDatabaseCount('options', 3);

        Auth::forgetGuards();

        $this->getJson("/api/lessons/{$lesson->id}")
            ->assertOk()
            ->assertJsonPath('questions.0.id', $questionId)
            ->assertJsonPath('questions.0.options.1.is_correct', true);
    }

    public function test_store_rejects_missing_required_fields_with_422(): void
    {
        $admin = User::factory()->admin()->create();

        $this->withToken(JWTAuth::fromUser($admin))
            ->postJson('/api/admin/questions', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lesson_id', 'prompt', 'options']);
    }

    public function test_store_rejects_invalid_options_with_422(): void
    {
        $admin = User::factory()->admin()->create();
        $lesson = Lesson::factory()->create();
        $token = JWTAuth::fromUser($admin);

        $this->withToken($token)
            ->postJson('/api/admin/questions', [
                'lesson_id' => 99999,
                'prompt' => 'Question?',
                'options' => [
                    ['is_correct' => false],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lesson_id', 'options', 'options.0.text']);

        Auth::forgetGuards();

        $this->withToken($token)
            ->postJson('/api/admin/questions', [
                'lesson_id' => $lesson->id,
                'prompt' => 'Question?',
                'options' => [
                    ['text' => 'A', 'is_correct' => false],
                    ['text' => 'B', 'is_correct' => false],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'options' => 'At least one option must be marked as correct.',
            ]);
    }

    public function test_admin_updates_question_and_replaces_options(): void
    {
        $admin = User::factory()->admin()->create();
        $lesson = Lesson::factory()->create();
        $otherLesson = Lesson::factory()->create();
        $question = Question::factory()->for($lesson)->create([
            'passage' => 'Old passage.',
            'audio_url' => null,
            'prompt' => 'Old prompt?',
        ]);
        $firstOption = Option::factory()->for($question)->correct()->create(['text' => 'Old correct']);
        $secondOption = Option::factory()->for($question)->create(['text' => 'Old wrong']);
        $token = JWTAuth::fromUser($admin);

        $this->withToken($token)
            ->putJson("/api/admin/questions/{$question->id}", [
                'prompt' => 'Partially updated prompt?',
            ])
            ->assertOk()
            ->assertJsonPath('prompt', 'Partially updated prompt?')
            ->assertJsonPath('lesson_id', $lesson->id)
            ->assertJsonCount(2, 'options')
            ->assertJsonPath('options.0.id', $firstOption->id)
            ->assertJsonPath('options.1.id', $secondOption->id);

        Auth::forgetGuards();

        $this->withToken($token)
            ->putJson("/api/admin/questions/{$question->id}", [
                'lesson_id' => $otherLesson->id,
                'passage' => 'New passage.',
                'audio_url' => 'https://example.com/audio/new.mp3',
                'prompt' => 'New prompt?',
                'options' => [
                    ['text' => 'New correct', 'is_correct' => true],
                    ['text' => 'New wrong', 'is_correct' => false],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('lesson_id', $otherLesson->id)
            ->assertJsonPath('passage', 'New passage.')
            ->assertJsonPath('audio_url', 'https://example.com/audio/new.mp3')
            ->assertJsonPath('prompt', 'New prompt?')
            ->assertJsonCount(2, 'options')
            ->assertJsonPath('options.0.text', 'New correct')
            ->assertJsonPath('options.0.is_correct', true)
            ->assertJsonPath('options.1.text', 'New wrong')
            ->assertJsonPath('options.1.is_correct', false);

        $this->assertDatabaseMissing('options', ['id' => $firstOption->id]);
        $this->assertDatabaseMissing('options', ['id' => $secondOption->id]);
        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'lesson_id' => $otherLesson->id,
            'passage' => 'New passage.',
            'prompt' => 'New prompt?',
        ]);
    }

    public function test_update_rejects_invalid_options_with_422(): void
    {
        $admin = User::factory()->admin()->create();
        $question = Question::factory()->create([
            'lesson_id' => Lesson::factory()->create()->id,
        ]);

        $this->withToken(JWTAuth::fromUser($admin))
            ->putJson("/api/admin/questions/{$question->id}", [
                'options' => [
                    ['text' => 'A', 'is_correct' => false],
                    ['text' => 'B', 'is_correct' => false],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'options' => 'At least one option must be marked as correct.',
            ]);
    }

    public function test_update_and_delete_return_404_for_unknown_question(): void
    {
        $admin = User::factory()->admin()->create();
        $token = JWTAuth::fromUser($admin);

        $this->withToken($token)
            ->putJson('/api/admin/questions/99999', ['prompt' => 'Updated?'])
            ->assertNotFound();

        Auth::forgetGuards();

        $this->withToken($token)
            ->deleteJson('/api/admin/questions/99999')
            ->assertNotFound();
    }

    public function test_admin_deletes_question_and_its_options(): void
    {
        $admin = User::factory()->admin()->create();
        $question = Question::factory()->create([
            'lesson_id' => Lesson::factory()->create()->id,
        ]);
        $option = Option::factory()->for($question)->correct()->create();

        $this->withToken(JWTAuth::fromUser($admin))
            ->deleteJson("/api/admin/questions/{$question->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Question deleted successfully.');

        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
        $this->assertDatabaseMissing('options', ['id' => $option->id]);
    }
}
