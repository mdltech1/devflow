<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_endpoints_never_expose_private_fields(): void
    {
        $user = User::factory()->create(['email' => 'prive@example.com']);
        $question = Question::factory()->for($user)->create();
        Answer::factory()->for($question)->for($user)->create();
        $question->comments()->create(['user_id' => $user->id, 'body' => 'Un commentaire']);

        $urls = [
            '/api/questions',
            "/api/questions/{$question->slug}",
            "/api/questions/{$question->id}/related",
            "/api/users/{$user->username}",
            "/api/users/{$user->username}/questions",
            "/api/users/{$user->username}/answers",
            "/api/users/{$user->username}/badges",
        ];

        foreach ($urls as $url) {
            $body = $this->getJson($url)->assertOk()->getContent();

            $this->assertStringNotContainsString('prive@example.com', $body, $url);
            $this->assertStringNotContainsString('is_admin', $body, $url);
        }
    }

    public function test_security_headers_are_sent(): void
    {
        $this->app['env'] = 'production';

        $this->getJson('/api/stats')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy');
    }
}
