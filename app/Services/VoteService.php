<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class VoteService
{
    private const UPVOTE_POINTS = 10;

    private const DOWNVOTE_POINTS = -2;

    public function __construct(private readonly BadgeService $badges) {}

    /**
     * Enregistre un vote (1 ou -1). Revoter la même valeur annule le vote.
     *
     * @return int|null le vote de l'utilisateur après l'opération
     */
    public function cast(User $voter, Question|Answer $post, int $value): ?int
    {
        $new = DB::transaction(function () use ($voter, $post, $value) {
            // Sérialise les votes simultanés sur un même contenu.
            $post->newQuery()->whereKey($post->id)->lockForUpdate()->first();

            $vote = $post->votes()->firstOrNew(['user_id' => $voter->id]);
            $old = $vote->exists ? $vote->value : 0;
            $new = $old === $value ? 0 : $value;

            $new === 0 ? $vote->delete() : $vote->fill(['value' => $new])->save();

            // Un vote n'est pas une activité : updated_at reste inchangé.
            $post::withoutTimestamps(fn () => $post->increment('votes_count', $new - $old));
            $post->user()->increment('reputation', $this->points($new) - $this->points($old));

            return $new;
        });

        $post->refresh();

        if ($new === 1) {
            $this->badges->checkAndAwardForUpvote($post);
        }

        return $new ?: null;
    }

    private function points(int $vote): int
    {
        return match ($vote) {
            1 => self::UPVOTE_POINTS,
            -1 => self::DOWNVOTE_POINTS,
            default => 0,
        };
    }
}
