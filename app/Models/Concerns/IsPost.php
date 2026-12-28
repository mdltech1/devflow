<?php

namespace App\Models\Concerns;

use App\Models\Comment;
use App\Models\Report;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Comportement commun aux contenus publiés (questions et réponses) :
 * auteur, votes, commentaires et nettoyage à la suppression.
 */
trait IsPost
{
    protected static function bootIsPost(): void
    {
        // Les relations polymorphiques n'ont pas de clé étrangère : pas de cascade SQL.
        static::deleting(function (self $post) {
            $post->comments()->delete();
            $post->votes()->delete();
            Report::resolveFor($post);
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphMany<Vote, $this> */
    public function votes(): MorphMany
    {
        return $this->morphMany(Vote::class, 'votable');
    }

    /** @return MorphMany<Comment, $this> */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest();
    }
}
