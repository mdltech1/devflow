<?php

use App\Http\Controllers\Api\AnswerController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BadgeController;
use App\Http\Controllers\Api\BookmarkController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VoteController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

// Les limites de débit sont définies dans AppServiceProvider.

Route::middleware('throttle:auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Lecture publique
Route::middleware('throttle:api')->group(function () {
    Route::get('/stats', StatsController::class);
    Route::get('/questions', [QuestionController::class, 'index']);
    Route::get('/questions/{question:slug}', [QuestionController::class, 'show']);
    Route::get('/questions/{question}/related', [QuestionController::class, 'related']);
    Route::get('/tags', [TagController::class, 'index']);
    Route::get('/tags/popular', [TagController::class, 'popular']);
    Route::get('/tags/{tag:slug}', [TagController::class, 'show']);
    Route::get('/users/{user:username}', [UserController::class, 'show']);
    Route::get('/users/{user:username}/questions', [UserController::class, 'questions']);
    Route::get('/users/{user:username}/answers', [UserController::class, 'answers']);
    Route::get('/users/{user:username}/badges', [BadgeController::class, 'userBadges']);
    Route::get('/badges', [BadgeController::class, 'index']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::middleware('throttle:api')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/me/bookmarks', [BookmarkController::class, 'index']);
        Route::post('/questions/{question}/bookmark', [BookmarkController::class, 'toggle']);

        Route::middleware(EnsureUserIsAdmin::class)->prefix('admin')->group(function () {
            Route::get('/reports', [ReportController::class, 'index']);
            Route::put('/reports/{report}', [ReportController::class, 'update']);
        });
    });

    Route::middleware('throttle:write')->group(function () {
        Route::put('/me', [ProfileController::class, 'update']);
        Route::put('/me/password', [ProfileController::class, 'updatePassword']);
        Route::post('/me/avatar', [ProfileController::class, 'uploadAvatar']);

        Route::post('/questions', [QuestionController::class, 'store']);
        Route::put('/questions/{question}', [QuestionController::class, 'update']);
        Route::delete('/questions/{question}', [QuestionController::class, 'destroy']);

        Route::post('/questions/{question}/answers', [AnswerController::class, 'store']);
        Route::put('/answers/{answer}', [AnswerController::class, 'update']);
        Route::delete('/answers/{answer}', [AnswerController::class, 'destroy']);
        Route::post('/answers/{answer}/accept', [AnswerController::class, 'accept']);

        Route::post('/questions/{question}/comments', [CommentController::class, 'commentQuestion']);
        Route::post('/answers/{answer}/comments', [CommentController::class, 'commentAnswer']);
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

        Route::post('/questions/{question}/report', [ReportController::class, 'reportQuestion']);
        Route::post('/answers/{answer}/report', [ReportController::class, 'reportAnswer']);
    });

    Route::middleware('throttle:votes')->group(function () {
        Route::post('/questions/{question}/vote', [VoteController::class, 'voteQuestion']);
        Route::post('/answers/{answer}/vote', [VoteController::class, 'voteAnswer']);
    });
});
