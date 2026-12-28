<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Badge;
use App\Models\Question;
use App\Models\User;

/** Attribue les badges définis dans BadgeSeeder. */
class BadgeService
{
    /** Seuils (valeur minimale => badge), par type de mesure. */
    private const QUESTION_SCORE = [10 => 'nice-question', 25 => 'good-question', 100 => 'great-question'];

    private const ANSWER_SCORE = [1 => 'teacher', 10 => 'nice-answer', 25 => 'good-answer', 100 => 'great-answer'];

    private const ANSWERS_POSTED = [1 => 'first-answer', 10 => 'prolific-answerer'];

    private const REPUTATION = [100 => 'established', 500 => 'trusted'];

    private const VIEWS = [100 => 'popular-question', 1000 => 'notable-question'];

    public function checkAndAwardForQuestion(User $user): void
    {
        $this->award($user, ['first-question']);
    }

    public function checkAndAwardForAnswer(User $user): void
    {
        $this->award($user, $this->reached(self::ANSWERS_POSTED, $user->answers()->count()));
    }

    public function checkAndAwardForAcceptedAnswer(User $user): void
    {
        $this->award($user, ['scholar']);
    }

    public function checkAndAwardForUpvote(Question|Answer $post): void
    {
        $scores = $post instanceof Question ? self::QUESTION_SCORE : self::ANSWER_SCORE;

        $this->award($post->user, [
            ...$this->reached($scores, $post->votes_count),
            ...$this->reached(self::REPUTATION, $post->user->reputation),
        ]);
    }

    public function checkAndAwardForViews(Question $question): void
    {
        // Appelé à chaque visite : on n'interroge la base qu'au franchissement d'un seuil.
        if (isset(self::VIEWS[$question->views])) {
            $this->award($question->user, [self::VIEWS[$question->views]]);
        }
    }

    /**
     * @param  array<int, string>  $thresholds
     * @return array<int, string>
     */
    private function reached(array $thresholds, int $value): array
    {
        return array_values(array_filter($thresholds, fn (int $min) => $value >= $min, ARRAY_FILTER_USE_KEY));
    }

    /** @param  array<int, string>  $slugs */
    private function award(User $user, array $slugs): void
    {
        if ($slugs !== []) {
            $user->badges()->syncWithoutDetaching(Badge::whereIn('slug', $slugs)->pluck('id'));
        }
    }
}
