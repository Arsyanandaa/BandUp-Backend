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
use OpenApi\Attributes as OA;

class QuestionController extends Controller
{
    #[OA\Post(
        path: '/api/admin/questions',
        operationId: 'adminQuestionsStore',
        tags: ['Admin Questions'],
        summary: 'Tambah soal baru (admin)',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['lesson_id', 'prompt', 'options'],
                properties: [
                    new OA\Property(property: 'lesson_id', type: 'integer', example: 1),
                    new OA\Property(property: 'passage', type: 'string', nullable: true, example: 'BandUp helps students practice IELTS every day.'),
                    new OA\Property(property: 'audio_url', type: 'string', nullable: true, example: null),
                    new OA\Property(property: 'prompt', type: 'string', example: 'What is the main idea of the passage?'),
                    new OA\Property(
                        property: 'options',
                        type: 'array',
                        minItems: 2,
                        items: new OA\Items(
                            required: ['text'],
                            properties: [
                                new OA\Property(property: 'text', type: 'string', maxLength: 500, example: 'BandUp helps students practice IELTS daily.'),
                                new OA\Property(property: 'is_correct', type: 'boolean', default: false, example: true),
                            ],
                        ),
                    ),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Soal berhasil dibuat',
                content: new OA\JsonContent(ref: '#/components/schemas/Question'),
            ),
            new OA\Response(
                response: 401,
                description: 'Token tidak valid atau belum login',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 403,
                description: 'Bukan admin',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'Validasi gagal (minimal 2 opsi dan 1 opsi benar)',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError'),
            ),
        ],
    )]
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

    #[OA\Put(
        path: '/api/admin/questions/{question}',
        operationId: 'adminQuestionsUpdate',
        tags: ['Admin Questions'],
        summary: 'Ubah soal dan/atau ganti options (admin)',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'question', in: 'path', required: true, description: 'ID soal', schema: new OA\Schema(type: 'integer', example: 10)),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'lesson_id', type: 'integer', example: 1),
                    new OA\Property(property: 'passage', type: 'string', nullable: true, example: 'BandUp helps students practice IELTS every day.'),
                    new OA\Property(property: 'audio_url', type: 'string', nullable: true, example: null),
                    new OA\Property(property: 'prompt', type: 'string', example: 'Updated: what is the main idea?'),
                    new OA\Property(
                        property: 'options',
                        type: 'array',
                        minItems: 2,
                        items: new OA\Items(
                            required: ['text'],
                            properties: [
                                new OA\Property(property: 'text', type: 'string', maxLength: 500, example: 'BandUp helps students practice IELTS daily.'),
                                new OA\Property(property: 'is_correct', type: 'boolean', default: false, example: true),
                            ],
                        ),
                    ),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Soal berhasil diubah',
                content: new OA\JsonContent(ref: '#/components/schemas/Question'),
            ),
            new OA\Response(
                response: 401,
                description: 'Token tidak valid atau belum login',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 403,
                description: 'Bukan admin',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 404,
                description: 'Soal tidak ditemukan',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'Validasi gagal',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError'),
            ),
        ],
    )]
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

    #[OA\Delete(
        path: '/api/admin/questions/{question}',
        operationId: 'adminQuestionsDestroy',
        tags: ['Admin Questions'],
        summary: 'Hapus soal beserta options (admin)',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'question', in: 'path', required: true, description: 'ID soal', schema: new OA\Schema(type: 'integer', example: 10)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Soal berhasil dihapus',
                content: new OA\JsonContent(
                    required: ['message'],
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Question deleted successfully.'),
                    ],
                ),
            ),
            new OA\Response(
                response: 401,
                description: 'Token tidak valid atau belum login',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 403,
                description: 'Bukan admin',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 404,
                description: 'Soal tidak ditemukan',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function destroy(Question $question): JsonResponse
    {
        $question->delete();

        return response()->json([
            'message' => 'Question deleted successfully.',
        ]);
    }
}
