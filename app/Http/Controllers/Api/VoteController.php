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

            // 0 = pas de vote ; revoter la même valeur annule le vote.
            $old = $existing->value ?? 0;
            $new = $old === $value ? 0 : $value;

            if ($new === 0) {
                $existing->delete();
            } elseif ($existing) {
                $existing->update(['value' => $new]);
            } else {
                Vote::create([
                    'user_id'      => $userId,
                    'votable_id'   => $votable->id,
                    'votable_type' => get_class($votable),
                    'value'        => $new,
                ]);
            }

            $votable::withoutTimestamps(fn () => $votable->increment('votes_count', $new - $old));
            $votable->user()->increment('reputation', $this->points($type, $new) - $this->points($type, $old));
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

    private function points(string $type, int $vote): int
    {
        return match (true) {
            $vote > 0 => $type === 'question' ? self::REP_QUESTION_UPVOTE : self::REP_ANSWER_UPVOTE,
            $vote < 0 => $type === 'question' ? self::REP_QUESTION_DOWNVOTE : self::REP_ANSWER_DOWNVOTE,
            default   => 0,
        };
    }
}
