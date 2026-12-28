<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnswerResource;
use App\Http\Resources\QuestionResource;
use App\Http\Resources\UserProfileResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function show(User $user): UserProfileResource
    {
        return new UserProfileResource($user->loadCount(['questions', 'answers']));
    }

    public function questions(User $user): AnonymousResourceCollection
    {
        return QuestionResource::collection($user->questions()->with(['user', 'tags'])->latest()->paginate(10));
    }

    public function answers(User $user): AnonymousResourceCollection
    {
        return AnswerResource::collection($user->answers()->with('question')->latest()->paginate(10));
    }
}
