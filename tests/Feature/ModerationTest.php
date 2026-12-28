<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_report_can_only_be_filed_once(): void
    {
        $answer = Answer::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/answers/{$answer->id}/report", ['reason' => 'spam'])->assertCreated();
        $this->postJson("/api/answers/{$answer->id}/report", ['reason' => 'other'])->assertConflict();
        $this->postJson("/api/answers/{$answer->id}/report", ['reason' => 'inconnu'])->assertUnprocessable();
    }

    public function test_reports_are_reserved_to_admins(): void
    {
        $this->getJson('/api/admin/reports')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/admin/reports')->assertForbidden();
    }

    public function test_an_admin_can_remove_reported_content(): void
    {
        $answer = Answer::factory()->create();
        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/answers/{$answer->id}/report", ['reason' => 'spam'])->assertCreated();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/admin/reports?status=pending')
            ->assertJsonPath('data.0.type', 'answer')
            ->assertJsonPath('data.0.content.slug', $answer->question->slug);

        $this->deleteJson("/api/answers/{$answer->id}")->assertNoContent();

        $this->getJson('/api/admin/reports')
            ->assertJsonPath('data.0.status', 'reviewed')
            ->assertJsonPath('data.0.content', null);
    }

    public function test_an_admin_cannot_rewrite_someone_elses_content(): void
    {
        $answer = Answer::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->putJson("/api/answers/{$answer->id}", ['body' => str_repeat('modifié ', 10)])->assertForbidden();
    }

    public function test_the_admin_command_grants_and_revokes(): void
    {
        $user = User::factory()->create();

        $this->artisan('user:admin', ['email' => $user->email])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);

        $this->artisan('user:admin', ['email' => $user->email, '--revoke' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->is_admin);

        $this->artisan('user:admin', ['email' => 'absent@example.com'])->assertFailed();
    }
}
