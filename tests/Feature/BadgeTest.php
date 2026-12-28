<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\BadgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BadgeSeeder::class);
    }

    public function test_a_first_question_awards_a_badge_once(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $payload = ['title' => 'Comment tester une API ?', 'body' => str_repeat('contenu ', 10), 'tags' => ['php']];

        $this->postJson('/api/questions', $payload)->assertCreated();
        $this->postJson('/api/questions', $payload)->assertCreated();

        $this->getJson("/api/users/{$user->username}/badges")->assertJsonPath('*.slug', ['first-question']);
    }

    public function test_an_upvoted_answer_awards_every_threshold_reached(): void
    {
        $answer = Answer::factory()->create(['votes_count' => 9]);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/answers/{$answer->id}/vote", ['value' => 1])->assertOk();

        $this->assertEqualsCanonicalizing(['teacher', 'nice-answer'], $answer->user->badges()->pluck('slug')->all());
    }

    public function test_popular_questions_award_a_badge(): void
    {
        $question = Question::factory()->create(['views' => 99]);

        $this->getJson("/api/questions/{$question->slug}")->assertOk();

        $this->assertSame(['popular-question'], $question->user->badges()->pluck('slug')->all());
    }
}
