<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Vote;
use App\Services\BadgeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoteController extends Controller
{
    // Reputation points (Stack Overflow values)
    private const REP_QUESTION_UPVOTE   =  10;
    private const REP_QUESTION_DOWNVOTE =  -2;
    private const REP_ANSWER_UPVOTE     =  10;
    private const REP_ANSWER_DOWNVOTE   =  -2;

    public function voteQuestion(Request $request, Question $question)
    {
        return $this->vote($request, $question, 'question');
    }

    public function voteAnswer(Request $request, Answer $answer)
    {
        return $this->vote($request, $answer, 'answer');
    }

    private function vote(Request $request, $votable, string $type)
    {
        $data   = $request->validate(['value' => 'required|in:1,-1']);
        $userId = $request->user()->id;
        $value  = (int) $data['value'];

        // Prevent voting on own content
        if ($votable->user_id === $userId) {
            return response()->json(['message' => 'Vous ne pouvez pas voter pour votre propre contenu.'], 403);
        }

        DB::transaction(function () use ($userId, $value, $votable, $type) {
            $existing = Vote::where([
                'user_id'      => $userId,
                'votable_id'   => $votable->id,
                'votable_type' => get_class($votable),
            ])->first();

            if ($existing) {
                if ($existing->value === $value) {
                    // Remove vote
                    $votable->decrement('votes_count', $value);
                    $this->updateReputation($votable, $type, -$value);
                    $existing->delete();
                } else {
                    // Switch vote
                    $votable->increment('votes_count', $value * 2);
                    $this->updateReputation($votable, $type, $value * 2);
                    $existing->update(['value' => $value]);
                }
            } else {
                // New vote
                Vote::create([
                    'user_id'      => $userId,
                    'votable_id'   => $votable->id,
                    'votable_type' => get_class($votable),
                    'value'        => $value,
                ]);
                $votable->increment('votes_count', $value);
                $this->updateReputation($votable, $type, $value);
            }
        });

        $votable->refresh();

        if ($value === 1) {
            app(BadgeService::class)->checkAndAwardForVote($votable->user, $votable, $value);
        }

        $userVote = Vote::where([
            'user_id'      => $userId,
            'votable_id'   => $votable->id,
            'votable_type' => get_class($votable),
        ])->value('value');

        return response()->json([
            'votes_count' => $votable->votes_count,
            'user_vote'   => $userVote,
        ]);
    }

    private function updateReputation($votable, string $type, int $direction): void
    {
        if ($type === 'question') {
            $points = $direction > 0
                ? self::REP_QUESTION_UPVOTE * abs($direction)
                : self::REP_QUESTION_DOWNVOTE * abs($direction);
        } else {
            $points = $direction > 0
                ? self::REP_ANSWER_UPVOTE * abs($direction)
                : self::REP_ANSWER_DOWNVOTE * abs($direction);
        }

        // Clamp so reputation never goes below 1
        $votable->user()->increment('reputation', $points);
        $votable->user()->where('reputation', '<', 1)->update(['reputation' => 1]);
    }
}
