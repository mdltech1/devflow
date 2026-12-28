<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AnswerService
{
    public function __construct(private readonly BadgeService $badges) {}

    public function create(User $author, Question $question, string $body): Answer
    {
        $answer = DB::transaction(function () use ($author, $question, $body) {
            $question->increment('answers_count');

            return $question->answers()->create(['user_id' => $author->id, 'body' => $body]);
        });

        $this->badges->checkAndAwardForAnswer($author);

        return $answer;
    }

    /** Une question n'a qu'une seule réponse acceptée : la précédente est remplacée. */
    public function accept(Answer $answer): void
    {
        DB::transaction(function () use ($answer) {
            $answer->question->answers()->update(['is_accepted' => false]);
            $answer->update(['is_accepted' => true]);
            $answer->question->update(['accepted_answer_id' => $answer->id]);
        });

        $this->badges->checkAndAwardForAcceptedAnswer($answer->user);
    }

    public function delete(Answer $answer): void
    {
        DB::transaction(function () use ($answer) {
            $answer->question->decrement('answers_count');
            $answer->delete();
        });
    }
}
