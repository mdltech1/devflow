<?php

namespace Database\Factories;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Answer> */
class AnswerFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'question_id' => Question::factory(),
            'user_id' => User::factory(),
            'body' => fake()->paragraphs(2, true),
        ];
    }

    /** Garde le compteur dénormalisé de la question à jour. */
    public function configure(): static
    {
        return $this->afterCreating(fn (Answer $answer) => $answer->question()->increment('answers_count'));
    }
}
