<?php

namespace App\Policies;

use App\Models\Answer;
use App\Models\User;

class AnswerPolicy extends PostPolicy
{
    /** Seul l'auteur de la question choisit la réponse acceptée. */
    public function accept(User $user, Answer $answer): bool
    {
        return $user->id === $answer->question->user_id;
    }
}
