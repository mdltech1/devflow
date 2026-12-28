<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnswerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_can_answer(): void
    {
        $question = Question::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/questions/{$question->id}/answers", ['body' => str_repeat('réponse ', 10)])
            ->assertCreated()
            ->assertJsonPath('votes_count', 0)
            ->assertJsonPath('comments', []);

        $this->assertSame(1, $question->fresh()->answers_count);
    }

    public function test_only_the_question_author_can_accept_and_only_one_answer(): void
    {
        $question = Question::factory()->create();
        [$first, $second] = Answer::factory(2)->for($question)->create();

        Sanctum::actingAs($first->user);
        $this->postJson("/api/answers/{$first->id}/accept")->assertForbidden();

        Sanctum::actingAs($question->user);
        $this->postJson("/api/answers/{$first->id}/accept")->assertNoContent();
        $this->postJson("/api/answers/{$second->id}/accept")->assertNoContent();

        $this->assertFalse($first->fresh()->is_accepted);
        $this->assertTrue($second->fresh()->is_accepted);
        $this->assertSame($second->id, $question->fresh()->accepted_answer_id);
    }

    public function test_deleting_the_accepted_answer_reopens_the_question(): void
    {
        $answer = Answer::factory()->create();
        Sanctum::actingAs($answer->question->user);
        $this->postJson("/api/answers/{$answer->id}/accept")->assertNoContent();

        Sanctum::actingAs($answer->user);
        $this->deleteJson("/api/answers/{$answer->id}")->assertNoContent();

        $question = $answer->question->fresh();
        $this->assertNull($question->accepted_answer_id);
        $this->assertSame(0, $question->answers_count);
    }

    public function test_only_the_author_can_delete_a_comment(): void
    {
        $answer = Answer::factory()->create();
        Sanctum::actingAs($answer->user);
        $id = $this->postJson("/api/answers/{$answer->id}/comments", ['body' => 'Un commentaire'])->assertCreated()->json('id');

        Sanctum::actingAs(User::factory()->create());
        $this->deleteJson("/api/comments/{$id}")->assertForbidden();

        Sanctum::actingAs($answer->user);
        $this->deleteJson("/api/comments/{$id}")->assertNoContent();
    }
}
