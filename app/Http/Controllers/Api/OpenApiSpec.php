<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'BandUp API',
    description: 'REST API aplikasi latihan IELTS BandUp. Autentikasi menggunakan JWT Bearer token.',
)]
#[OA\Server(url: 'http://127.0.0.1:8000', description: 'Local development')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'Tempel JWT token hasil register/login. Swagger UI otomatis menambahkan prefix "Bearer ".',
)]
#[OA\Tag(name: 'Friends', description: 'Pertemanan dan chat')]
#[OA\Tag(name: 'Auth', description: 'Register, login, dan logout')]
#[OA\Tag(name: 'Lessons', description: 'Daftar lesson dan detail soal latihan')]
#[OA\Tag(name: 'Profile', description: 'Profil user dan upload avatar')]
#[OA\Tag(name: 'Practice', description: 'Submit attempt dan sinkronisasi progres guest')]
#[OA\Tag(name: 'Admin Questions', description: 'CRUD soal khusus role admin')]
#[OA\Schema(
    schema: 'User',
    type: 'object',
    required: ['id', 'name', 'email', 'role'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Sya'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'sya@mail.com'),
        new OA\Property(property: 'role', type: 'string', enum: ['user', 'admin'], example: 'user'),
        new OA\Property(property: 'mascot', type: 'string', nullable: true, example: 'owl'),
        new OA\Property(property: 'target_band', type: 'number', format: 'float', nullable: true, example: 6.5),
        new OA\Property(property: 'daily_minutes', type: 'integer', nullable: true, example: 10),
        new OA\Property(property: 'avatar_url', type: 'string', nullable: true, example: 'http://127.0.0.1:8000/storage/avatars/abc.png'),
        new OA\Property(property: 'xp', type: 'integer', example: 120),
        new OA\Property(property: 'streak', type: 'integer', example: 3),
        new OA\Property(property: 'last_active_date', type: 'string', format: 'date', nullable: true, example: '2026-12-26'),
    ],
)]
#[OA\Schema(
    schema: 'Option',
    type: 'object',
    required: ['id', 'text', 'is_correct'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 101),
        new OA\Property(property: 'text', type: 'string', example: 'Short and focused sessions'),
        new OA\Property(property: 'is_correct', type: 'boolean', example: true),
    ],
)]
#[OA\Schema(
    schema: 'Question',
    type: 'object',
    required: ['id', 'lesson_id', 'prompt', 'options'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 10),
        new OA\Property(property: 'lesson_id', type: 'integer', example: 1),
        new OA\Property(property: 'passage', type: 'string', nullable: true, example: 'A short passage.'),
        new OA\Property(property: 'audio_url', type: 'string', nullable: true, example: null),
        new OA\Property(property: 'prompt', type: 'string', example: 'What is the main idea?'),
        new OA\Property(property: 'options', type: 'array', items: new OA\Items(ref: '#/components/schemas/Option')),
    ],
)]
#[OA\Schema(
    schema: 'LessonSummary',
    type: 'object',
    required: ['id', 'title', 'skill', 'level', 'questions_count'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', example: 'Focus'),
        new OA\Property(property: 'skill', type: 'string', enum: ['reading', 'listening'], example: 'reading'),
        new OA\Property(property: 'level', type: 'integer', example: 1),
        new OA\Property(property: 'questions_count', type: 'integer', example: 2),
    ],
)]
#[OA\Schema(
    schema: 'LessonDetail',
    type: 'object',
    required: ['id', 'title', 'skill', 'level', 'questions'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', example: 'Focus'),
        new OA\Property(property: 'skill', type: 'string', enum: ['reading', 'listening'], example: 'reading'),
        new OA\Property(property: 'level', type: 'integer', example: 1),
        new OA\Property(property: 'questions', type: 'array', items: new OA\Items(ref: '#/components/schemas/Question')),
    ],
)]
#[OA\Schema(
    schema: 'Attempt',
    type: 'object',
    required: ['id', 'lesson_id', 'score', 'duration_seconds'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 5),
        new OA\Property(property: 'lesson_id', type: 'integer', example: 1),
        new OA\Property(property: 'score', type: 'integer', example: 80),
        new OA\Property(property: 'duration_seconds', type: 'integer', example: 120),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-12-26T10:00:00+00:00'),
    ],
)]
#[OA\Schema(
    schema: 'AuthResponse',
    type: 'object',
    required: ['token', 'user'],
    properties: [
        new OA\Property(property: 'token', type: 'string', example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
    ],
)]
#[OA\Schema(
    schema: 'ErrorResponse',
    type: 'object',
    required: ['message'],
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.'),
    ],
)]
#[OA\Schema(
    schema: 'ValidationError',
    type: 'object',
    required: ['message', 'errors'],
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The email field is required.'),
        new OA\Property(property: 'errors', type: 'object', example: ['email' => ['The email field is required.']]),
    ],
)]
final class OpenApiSpec {}
