<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const CREDENTIALS = ['email' => 'ada@example.com', 'password' => 'secret-password'];

    private function registration(array $override = []): array
    {
        return [...self::CREDENTIALS, 'name' => 'Ada', 'username' => 'ada', 'password_confirmation' => 'secret-password', ...$override];
    }

    public function test_a_visitor_can_register_but_not_as_admin(): void
    {
        $this->postJson('/api/register', $this->registration(['is_admin' => true, 'reputation' => 999]))
            ->assertCreated()
            ->assertJsonPath('user.is_admin', false)
            ->assertJsonPath('user.reputation', 1)
            ->assertJsonStructure(['token']);
    }

    public function test_email_uniqueness_ignores_case(): void
    {
        $this->postJson('/api/register', $this->registration())->assertCreated();

        $this->postJson('/api/register', $this->registration(['email' => 'ADA@example.com', 'username' => 'ada2']))
            ->assertJsonValidationErrors(['email' => 'Ce champ email est déjà utilisé.']);
    }

    public function test_login_and_logout(): void
    {
        User::factory()->create(self::CREDENTIALS);

        $this->postJson('/api/login', ['password' => 'faux'] + self::CREDENTIALS)->assertUnprocessable();
        $token = $this->postJson('/api/login', self::CREDENTIALS)->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('email', 'ada@example.com');
        $this->withToken($token)->postJson('/api/logout')->assertNoContent();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_expired_tokens_are_rejected(): void
    {
        $token = User::factory()->create()->createToken('app')->plainTextToken;

        $this->travel(31)->days();

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        foreach (range(1, 10) as $ignored) {
            $this->postJson('/api/login', self::CREDENTIALS)->assertUnprocessable();
        }

        $this->postJson('/api/login', self::CREDENTIALS)->assertTooManyRequests();
    }
}
