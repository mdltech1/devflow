<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoteRequest;
use App\Models\Answer;
use App\Models\Question;
use App\Services\VoteService;
use Illuminate\Http\JsonResponse;

class VoteController extends Controller
{
    public function __construct(private readonly VoteService $votes) {}

    public function voteQuestion(VoteRequest $request, Question $question): JsonResponse
    {
        return $this->vote($request, $question);
    }

    public function voteAnswer(VoteRequest $request, Answer $answer): JsonResponse
    {
        return $this->vote($request, $answer);
    }

    private function vote(VoteRequest $request, Question|Answer $post): JsonResponse
    {
        $this->authorize('vote', $post);

        $userVote = $this->votes->cast($request->user(), $post, $request->integer('value'));

        return response()->json([
            'votes_count' => $post->votes_count,
            'user_vote' => $userVote,
        ]);
    }
}
