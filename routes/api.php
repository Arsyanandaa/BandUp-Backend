<?php

use App\Http\Controllers\Api\Admin\QuestionController as AdminQuestionController;
use App\Http\Controllers\Api\AttemptController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FriendController;
use App\Http\Controllers\Api\LessonController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SyncGuestController;
use App\Models\Attempt;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::get('/lessons', [LessonController::class, 'index']);
Route::get('/lessons/{lesson}', [LessonController::class, 'show']);

Route::middleware('auth:api')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/me', [ProfileController::class, 'show']);
    Route::put('/me', [ProfileController::class, 'update']);
    Route::post('/me/avatar', [ProfileController::class, 'avatar']);
    Route::post('/me/banner', [ProfileController::class, 'banner']);
    Route::post('/attempts', [AttemptController::class, 'store']);
    Route::post('/sync-guest', [SyncGuestController::class, 'sync']);

    Route::get('/users/search', [FriendController::class, 'search']);
    Route::get('/friends', [FriendController::class, 'index']);
    Route::get('/friends/updates', [FriendController::class, 'updates']);
    Route::get('/friends/requests', [FriendController::class, 'requests']);
    Route::post('/friends/requests', [FriendController::class, 'store']);
    Route::post('/friends/requests/{friendship}/accept', [FriendController::class, 'accept']);
    Route::delete('/friends/requests/{friendship}', [FriendController::class, 'reject']);
    Route::get('/friends/{user}/messages', [FriendController::class, 'messages']);
    Route::post('/friends/{user}/messages', [FriendController::class, 'send']);
});

Route::middleware(['auth:api', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/users', function () {
        $attempts = Attempt::latest()->get()->groupBy('user_id');

        return User::where('role', 'user')->orderByDesc('xp')->get()->map(fn ($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'xp' => $u->xp,
            'streak' => $u->streak,
            'last_active_date' => $u->last_active_date,
            'attempts' => ($attempts[$u->id] ?? collect())->take(5)->values(),
        ]);
    });

    Route::post('/questions', [AdminQuestionController::class, 'store']);
    Route::put('/questions/{question}', [AdminQuestionController::class, 'update']);
    Route::delete('/questions/{question}', [AdminQuestionController::class, 'destroy']);
});