<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LessonResource;
use App\Models\Lesson;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class LessonController extends Controller
{
    #[OA\Get(
        path: '/api/lessons',
        operationId: 'lessonsIndex',
        tags: ['Lessons'],
        summary: 'Daftar semua lesson',
        responses: [
            new OA\Response(
                response: 200,
                description: 'Daftar lesson beserta jumlah soal',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/LessonSummary'),
                ),
            ),
        ],
    )]
    public function index(): AnonymousResourceCollection
    {
        $lessons = Lesson::query()
            ->withCount('questions')
            ->orderBy('id')
            ->get();

        return LessonResource::collection($lessons);
    }

    #[OA\Get(
        path: '/api/lessons/{lesson}',
        operationId: 'lessonsShow',
        tags: ['Lessons'],
        summary: 'Detail lesson beserta questions dan options',
        parameters: [
            new OA\Parameter(name: 'lesson', in: 'path', required: true, description: 'ID lesson', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Detail lesson',
                content: new OA\JsonContent(ref: '#/components/schemas/LessonDetail'),
            ),
            new OA\Response(
                response: 404,
                description: 'Lesson tidak ditemukan',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(Lesson $lesson): LessonResource
    {
        $lesson->load('questions.options');

        return new LessonResource($lesson);
    }
}
