<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\AnswerController;
use App\Http\Controllers\Api\VoteController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Auth
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

// Public
Route::get('/questions',        [QuestionController::class, 'index']);
Route::get('/questions/{slug}', [QuestionController::class, 'show']);
Route::get('/tags',             [TagController::class, 'index']);
Route::get('/tags/popular',     [TagController::class, 'popular']);
Route::get('/tags/{slug}',      [TagController::class, 'show']);
Route::get('/users/{username}',           [UserController::class, 'show']);
Route::get('/users/{username}/questions', [UserController::class, 'questions']);
Route::get('/users/{username}/answers',   [UserController::class, 'answers']);

// Authenticated
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);

    Route::post('/questions',           [QuestionController::class, 'store']);
    Route::put('/questions/{question}', [QuestionController::class, 'update']);
    Route::delete('/questions/{question}', [QuestionController::class, 'destroy']);

    Route::post('/questions/{question}/answers', [AnswerController::class, 'store']);
    Route::put('/answers/{answer}',              [AnswerController::class, 'update']);
    Route::delete('/answers/{answer}',           [AnswerController::class, 'destroy']);
    Route::post('/answers/{answer}/accept',      [AnswerController::class, 'accept']);

    Route::post('/questions/{question}/vote', [VoteController::class, 'voteQuestion']);
    Route::post('/answers/{answer}/vote',     [VoteController::class, 'voteAnswer']);

    Route::post('/questions/{question}/comments', [CommentController::class, 'storeForQuestion']);
    Route::post('/answers/{answer}/comments',     [CommentController::class, 'storeForAnswer']);
    Route::delete('/comments/{comment}',          [CommentController::class, 'destroy']);

    Route::put('/me', [UserController::class, 'update']);
});
