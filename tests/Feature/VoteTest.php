<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VoteTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{array<int, int>, int, ?int, int}> */
    public static function voteSequences(): array
    {
        return [
            'positif' => [[1], 1, 1, 11],
            'positif annulé' => [[1, 1], 0, null, 1],
            'négatif, réputation bornée à 1' => [[-1], -1, -1, 1],
            'négatif annulé, sans gain' => [[-1, -1], 0, null, 1],
            'négatif puis positif' => [[-1, 1], 1, 1, 11],
            'positif puis négatif' => [[1, -1], -1, -1, 1],
        ];
    }

    /** @param  array<int, int>  $votes */
    #[DataProvider('voteSequences')]
    public function test_votes_are_reversible_and_cannot_farm_reputation(array $votes, int $score, ?int $userVote, int $reputation): void
    {
        $question = Question::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        foreach ($votes as $value) {
            $response = $this->postJson("/api/questions/{$question->id}/vote", ['value' => $value])->assertOk();
        }

        $response->assertExactJson(['votes_count' => $score, 'user_vote' => $userVote]);
        $this->getJson("/api/questions/{$question->slug}")->assertJsonPath('user_vote', $userVote);
        $this->assertSame($reputation, $question->user->fresh()->reputation);
    }

    public function test_members_cannot_vote_for_themselves(): void
    {
        $question = Question::factory()->create();
        Sanctum::actingAs($question->user);

        $this->postJson("/api/questions/{$question->id}/vote", ['value' => 1])
            ->assertForbidden()
            ->assertJsonPath('message', 'Vous ne pouvez pas voter pour votre propre contenu.');
    }

    public function test_only_plus_or_minus_one_is_accepted(): void
    {
        $question = Question::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/questions/{$question->id}/vote", ['value' => 50])->assertJsonValidationErrors('value');
    }
}
