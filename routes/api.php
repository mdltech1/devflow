<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\AnswerController;
use App\Http\Controllers\Api\VoteController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\BookmarkController;
use App\Http\Controllers\Api\BadgeController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;

RateLimiter::for('auth', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
RateLimiter::for('votes', fn (Request $r) => Limit::perMinute(30)->by($r->user()?->id ?: $r->ip()));
RateLimiter::for('write', fn (Request $r) => Limit::perMinute(20)->by($r->user()?->id ?: $r->ip()));
RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->id ?: $r->ip()));

// Auth
Route::middleware('throttle:auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});

// Public (read)
Route::middleware('throttle:api')->group(function () {
    Route::get('/questions',                    [QuestionController::class, 'index']);
    Route::get('/questions/{slug}',             [QuestionController::class, 'show']);
    Route::get('/questions/{question}/related', [QuestionController::class, 'related']);
    Route::get('/tags',             [TagController::class, 'index']);
    Route::get('/tags/popular',     [TagController::class, 'popular']);
    Route::get('/tags/{slug}',      [TagController::class, 'show']);
    Route::get('/users/{username}',           [UserController::class, 'show']);
    Route::get('/users/{username}/questions', [UserController::class, 'questions']);
    Route::get('/users/{username}/answers',   [UserController::class, 'answers']);
    Route::get('/users/{user}/badges',        [BadgeController::class, 'userBadges']);
    Route::get('/stats', fn () => response()->json([
        'questions' => \App\Models\Question::count(),
        'tags'      => \App\Models\Tag::count(),
        'members'   => \App\Models\User::count(),
    ]));
    Route::get('/badges',                     [BadgeController::class, 'index']);
});

// Authenticated
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);
    Route::put('/me',               [UserController::class, 'update']);
    Route::post('/me/avatar',       [UserController::class, 'uploadAvatar']);
    Route::put('/me/password',      [UserController::class, 'changePassword']);
    Route::get('/me/bookmarks',     [BookmarkController::class, 'index']);
    Route::post('/questions/{question}/bookmark', [BookmarkController::class, 'toggle']);

    Route::middleware('throttle:write')->group(function () {
        Route::post('/questions',              [QuestionController::class, 'store']);
        Route::put('/questions/{question}',    [QuestionController::class, 'update']);
        Route::delete('/questions/{question}', [QuestionController::class, 'destroy']);

        Route::post('/questions/{question}/answers', [AnswerController::class, 'store']);
        Route::put('/answers/{answer}',              [AnswerController::class, 'update']);
        Route::delete('/answers/{answer}',           [AnswerController::class, 'destroy']);
        Route::post('/answers/{answer}/accept',      [AnswerController::class, 'accept']);

        Route::post('/questions/{question}/comments', [CommentController::class, 'storeForQuestion']);
        Route::post('/answers/{answer}/comments',     [CommentController::class, 'storeForAnswer']);
        Route::delete('/comments/{comment}',          [CommentController::class, 'destroy']);
    });

    Route::middleware('throttle:votes')->group(function () {
        Route::post('/questions/{question}/vote', [VoteController::class, 'voteQuestion']);
        Route::post('/answers/{answer}/vote',     [VoteController::class, 'voteAnswer']);
    });

    Route::middleware('throttle:write')->group(function () {
        Route::post('/questions/{question}/report', [ReportController::class, 'storeForQuestion']);
        Route::post('/answers/{answer}/report',     [ReportController::class, 'storeForAnswer']);
    });

    Route::middleware(\App\Http\Middleware\EnsureUserIsAdmin::class)->group(function () {
        Route::get('/admin/reports',              [ReportController::class, 'index']);
        Route::put('/admin/reports/{report}',     [ReportController::class, 'update']);
    });
});
