<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\User;

class BadgeService
{
    public function checkAndAwardForQuestion(User $user): void
    {
        $qCount = $user->questions()->count();

        if ($qCount >= 1) {
            $this->award($user, 'first-question');
        }
    }

    public function checkAndAwardForAnswer(User $user): void
    {
        $aCount = $user->answers()->count();

        if ($aCount >= 1) {
            $this->award($user, 'first-answer');
        }

        if ($aCount >= 10) {
            $this->award($user, 'prolific-answerer');
        }
    }

    public function checkAndAwardForAcceptedAnswer(User $user): void
    {
        $this->award($user, 'scholar');
    }

    public function checkAndAwardForVote(User $author, $votable, int $voteValue): void
    {
        if ($voteValue !== 1) {
            return;
        }

        $votable->refresh();
        $score = $votable->votes_count;

        if ($votable instanceof \App\Models\Question) {
            if ($score >= 10)  $this->award($author, 'nice-question');
            if ($score >= 25)  $this->award($author, 'good-question');
            if ($score >= 100) $this->award($author, 'great-question');
        } elseif ($votable instanceof \App\Models\Answer) {
            if ($score >= 1)   $this->award($author, 'teacher');
            if ($score >= 10)  $this->award($author, 'nice-answer');
            if ($score >= 25)  $this->award($author, 'good-answer');
            if ($score >= 100) $this->award($author, 'great-answer');
        }

        if ($author->reputation >= 100) $this->award($author, 'established');
        if ($author->reputation >= 500) $this->award($author, 'trusted');
    }

    public function checkAndAwardForViews(User $author, \App\Models\Question $question): void
    {
        $views = $question->views;

        if ($views >= 100)  $this->award($author, 'popular-question');
        if ($views >= 1000) $this->award($author, 'notable-question');
    }

    private function award(User $user, string $slug): void
    {
        $badge = Badge::where('slug', $slug)->first();
        if (!$badge) {
            return;
        }

        if (!$user->badges()->where('badge_id', $badge->id)->exists()) {
            $user->badges()->attach($badge->id);
        }
    }
}
