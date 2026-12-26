<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LessonResource;
use App\Models\Lesson;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LessonController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $lessons = Lesson::query()
            ->withCount('questions')
            ->orderBy('id')
            ->get();

        return LessonResource::collection($lessons);
    }

    public function show(Lesson $lesson): LessonResource
    {
        $lesson->load('questions.options');

        return new LessonResource($lesson);
    }
}
