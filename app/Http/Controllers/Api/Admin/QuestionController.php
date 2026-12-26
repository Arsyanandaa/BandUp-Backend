<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreQuestionRequest;
use App\Http\Requests\Admin\UpdateQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class QuestionController extends Controller
{
    public function store(StoreQuestionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $question = DB::transaction(function () use ($validated): Question {
            $question = Question::create(Arr::only($validated, [
                'lesson_id',
                'passage',
                'audio_url',
                'prompt',
            ]));

            foreach ($validated['options'] as $option) {
                $question->options()->create([
                    'text' => $option['text'],
                    'is_correct' => $option['is_correct'] ?? false,
                ]);
            }

            return $question;
        });

        return (new QuestionResource($question->load('options')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateQuestionRequest $request, Question $question): QuestionResource
    {
        $validated = $request->validated();

        DB::transaction(function () use ($question, $validated): void {
            $question->update(Arr::only($validated, [
                'lesson_id',
                'passage',
                'audio_url',
                'prompt',
            ]));

            if (array_key_exists('options', $validated)) {
                $question->options()->delete();

                foreach ($validated['options'] as $option) {
                    $question->options()->create([
                        'text' => $option['text'],
                        'is_correct' => $option['is_correct'] ?? false,
                    ]);
                }
            }
        });

        return new QuestionResource($question->load('options'));
    }

    public function destroy(Question $question): JsonResponse
    {
        $question->delete();

        return response()->json([
            'message' => 'Question deleted successfully.',
        ]);
    }
}
