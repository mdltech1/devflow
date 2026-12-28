<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuestionTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return [
            'title' => 'Comment tester une API Laravel ?',
            'body' => str_repeat('contenu ', 10),
            'tags' => ['php'],
            ...$override,
        ];
    }

    public function test_guests_cannot_ask(): void
    {
        $this->postJson('/api/questions', $this->payload())->assertUnauthorized();
    }

    public function test_identical_titles_get_distinct_slugs(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/questions', $this->payload())->assertCreated()->assertJsonPath('slug', 'comment-tester-une-api-laravel');
        $this->postJson('/api/questions', $this->payload())->assertCreated()->assertJsonPath('slug', 'comment-tester-une-api-laravel-1');
    }

    public function test_invalid_questions_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/questions', ['title' => 'Court', 'body' => 'Court', 'tags' => ['***']])
            ->assertJsonValidationErrors(['title', 'body', 'tags.0']);
    }

    public function test_only_the_author_can_edit(): void
    {
        $question = Question::factory()->create();

        Sanctum::actingAs(User::factory()->create());
        $this->putJson("/api/questions/{$question->id}", ['title' => 'Un titre détourné'])->assertForbidden();
        $this->deleteJson("/api/questions/{$question->id}")->assertForbidden();

        Sanctum::actingAs($question->user);
        $this->putJson("/api/questions/{$question->id}", ['title' => 'Un titre corrigé ici'])
            ->assertOk()
            ->assertJsonPath('title', 'Un titre corrigé ici');
    }

    public function test_deleting_a_question_removes_everything_attached(): void
    {
        $question = Question::factory()->create();
        $answer = Answer::factory()->for($question)->create();
        $answer->comments()->create(['user_id' => $answer->user_id, 'body' => 'Un commentaire']);
        $answer->votes()->create(['user_id' => $question->user_id, 'value' => 1]);

        Sanctum::actingAs($question->user);
        $this->deleteJson("/api/questions/{$question->id}")->assertNoContent();

        foreach (['questions', 'answers', 'comments', 'votes'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
    }

    public function test_tag_counters_follow_edits_and_deletions(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $count = fn (string $slug) => Tag::firstWhere('slug', $slug)->questions_count;

        $id = $this->postJson('/api/questions', $this->payload(['tags' => ['c', 'c++', 'c#']]))->json('id');
        $this->assertSame([1, 1, 1], [$count('c'), $count('cpp'), $count('c-sharp')]);

        $this->putJson("/api/questions/{$id}", ['tags' => ['c++']])->assertOk();
        $this->assertSame([0, 1, 0], [$count('c'), $count('cpp'), $count('c-sharp')]);

        $this->deleteJson("/api/questions/{$id}")->assertNoContent();
        $this->assertSame(0, $count('cpp'));
    }

    public function test_listing_can_be_searched_filtered_and_sorted(): void
    {
        $old = Question::factory()->create(['title' => 'Optimiser Laravel en production', 'votes_count' => 5, 'created_at' => now()->subDay()]);
        $new = Question::factory()->create(['title' => 'Centrer une div en CSS moderne']);
        Answer::factory()->for($old)->create();
        $old->tags()->attach(Tag::idsFor(['php']));

        $this->getJson('/api/questions')->assertJsonPath('data.0.id', $new->id)->assertJsonPath('meta.total', 2);
        $this->getJson('/api/questions?sort=votes')->assertJsonPath('data.0.id', $old->id);
        $this->getJson('/api/questions?sort=unanswered')->assertJsonPath('data.*.id', [$new->id]);
        $this->getJson('/api/questions?q=LARAVEL')->assertJsonPath('data.*.id', [$old->id]);
        $this->getJson('/api/questions?tag=php')->assertJsonPath('data.*.id', [$old->id]);
        $this->getJson('/api/questions?q[]=x&per_page=1000')->assertJsonValidationErrors(['q', 'per_page']);
    }

    public function test_viewing_counts_without_changing_the_activity_date(): void
    {
        $question = Question::factory()->create();
        $this->travel(1)->hours();

        $this->getJson("/api/questions/{$question->slug}")->assertOk()->assertJsonPath('views', 1);

        $this->assertTrue($question->updated_at->equalTo($question->fresh()->updated_at));
    }

    public function test_bookmarks_can_be_toggled(): void
    {
        $question = Question::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/questions/{$question->id}/bookmark")->assertJson(['bookmarked' => true]);
        $this->getJson("/api/questions/{$question->slug}")->assertJsonPath('is_bookmarked', true);
        $this->getJson('/api/me/bookmarks')->assertJsonPath('data.0.id', $question->id);
        $this->postJson("/api/questions/{$question->id}/bookmark")->assertJson(['bookmarked' => false]);
    }
}
