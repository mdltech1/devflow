<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            // Participation
            ['slug' => 'first-question',    'name' => 'Débutant',          'description' => 'Posez votre première question.',                    'icon' => '❓', 'color' => '#f59e0b', 'tier' => 'bronze'],
            ['slug' => 'first-answer',      'name' => 'Premier pas',       'description' => 'Postez votre première réponse.',                    'icon' => '💬', 'color' => '#f59e0b', 'tier' => 'bronze'],
            ['slug' => 'prolific-answerer', 'name' => 'Répondeur',         'description' => 'Postez 10 réponses.',                               'icon' => '📝', 'color' => '#6366f1', 'tier' => 'bronze'],
            ['slug' => 'scholar',           'name' => 'Érudit',            'description' => 'Ayez une réponse acceptée.',                        'icon' => '🎓', 'color' => '#10b981', 'tier' => 'bronze'],
            ['slug' => 'teacher',           'name' => 'Professeur',        'description' => 'Ayez une réponse appréciée (score ≥ 1).',           'icon' => '🏫', 'color' => '#3b82f6', 'tier' => 'bronze'],

            // Questions
            ['slug' => 'nice-question',    'name' => 'Bonne question',    'description' => 'Question avec un score de 10 ou plus.',             'icon' => '⭐', 'color' => '#f59e0b', 'tier' => 'bronze'],
            ['slug' => 'good-question',    'name' => 'Très bonne question', 'description' => 'Question avec un score de 25 ou plus.',            'icon' => '🌟', 'color' => '#8b5cf6', 'tier' => 'silver'],
            ['slug' => 'great-question',   'name' => 'Excellente question', 'description' => 'Question avec un score de 100 ou plus.',           'icon' => '💎', 'color' => '#ec4899', 'tier' => 'gold'],

            // Answers
            ['slug' => 'nice-answer',      'name' => 'Bonne réponse',     'description' => 'Réponse avec un score de 10 ou plus.',              'icon' => '👍', 'color' => '#f59e0b', 'tier' => 'bronze'],
            ['slug' => 'good-answer',      'name' => 'Très bonne réponse', 'description' => 'Réponse avec un score de 25 ou plus.',             'icon' => '🏆', 'color' => '#8b5cf6', 'tier' => 'silver'],
            ['slug' => 'great-answer',     'name' => 'Excellente réponse', 'description' => 'Réponse avec un score de 100 ou plus.',            'icon' => '👑', 'color' => '#ec4899', 'tier' => 'gold'],

            // Views
            ['slug' => 'popular-question', 'name' => 'Question populaire', 'description' => 'Une question avec 100 vues ou plus.',              'icon' => '🔥', 'color' => '#ef4444', 'tier' => 'bronze'],
            ['slug' => 'notable-question', 'name' => 'Question notable',  'description' => 'Une question avec 1000 vues ou plus.',             'icon' => '⚡', 'color' => '#8b5cf6', 'tier' => 'silver'],

            // Reputation
            ['slug' => 'established',      'name' => 'Établi',            'description' => 'Atteignez une réputation de 100.',                  'icon' => '🎯', 'color' => '#10b981', 'tier' => 'bronze'],
            ['slug' => 'trusted',          'name' => 'De confiance',      'description' => 'Atteignez une réputation de 500.',                  'icon' => '🛡️', 'color' => '#6366f1', 'tier' => 'silver'],
        ];

        foreach ($badges as $badge) {
            Badge::updateOrCreate(['slug' => $badge['slug']], $badge);
        }
    }
}
