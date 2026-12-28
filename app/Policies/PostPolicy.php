<?php

namespace App\Policies;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Règles communes aux questions et aux réponses. */
abstract class PostPolicy
{
    public function update(User $user, Question|Answer $post): bool
    {
        return $user->id === $post->user_id;
    }

    public function delete(User $user, Question|Answer $post): bool
    {
        return $user->id === $post->user_id || $user->is_admin;
    }

    public function vote(User $user, Question|Answer $post): Response
    {
        return $user->id === $post->user_id
            ? Response::deny('Vous ne pouvez pas voter pour votre propre contenu.')
            : Response::allow();
    }
}
