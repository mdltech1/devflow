<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Vote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoteController extends Controller
{
    public function voteQuestion(Request $request, Question $question)
    {
        return $this->vote($request, $question);
    }

    public function voteAnswer(Request $request, Answer $answer)
    {
        return $this->vote($request, $answer);
    }

    private function vote(Request $request, $votable)
    {
        $data = $request->validate([
            'value' => 'required|in:1,-1',
        ]);

        $userId = $request->user()->id;
        $value  = (int) $data['value'];

        DB::transaction(function () use ($userId, $value, $votable) {
            $existing = Vote::where([
                'user_id'      => $userId,
                'votable_id'   => $votable->id,
                'votable_type' => get_class($votable),
            ])->first();

            if ($existing) {
                if ($existing->value === $value) {
                    $votable->decrement('votes_count', $value);
                    $existing->delete();
                } else {
                    $votable->increment('votes_count', $value * 2);
                    $existing->update(['value' => $value]);
                }
            } else {
                Vote::create([
                    'user_id'      => $userId,
                    'votable_id'   => $votable->id,
                    'votable_type' => get_class($votable),
                    'value'        => $value,
                ]);
                $votable->increment('votes_count', $value);
            }
        });

        $votable->refresh();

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
}
