<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $username): User
    {
        return User::create([
            'name' => ucfirst($username), 'username' => $username,
            'email' => "$username@example.com", 'password' => 'secret-password',
        ])->fresh();
    }

    private function as(?User $user): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return $user ? $this->withToken($user->createToken('t')->plainTextToken) : $this;
    }

    private function ask(User $user, array $tags = ['php']): Question
    {
        $id = $this->as($user)->postJson('/api/questions', [
            'title' => 'Comment tester une API Laravel ?', 'body' => str_repeat('contenu ', 10), 'tags' => $tags,
        ])->assertCreated()->json('id');

        return Question::findOrFail($id);
    }

    private function answer(User $user, Question $q): int
    {
        return $this->as($user)->postJson("/api/questions/{$q->id}/answers", ['body' => str_repeat('réponse ', 10)])
            ->assertCreated()->json('id');
    }

    public function test_register_login_logout(): void
    {
        $payload = ['name' => 'Ada', 'username' => 'ada', 'email' => 'ada@example.com',
            'password' => 'secret-password', 'password_confirmation' => 'secret-password', 'is_admin' => true];
        $this->postJson('/api/register', $payload)->assertCreated()->assertJsonPath('user.is_admin', false);
        $this->postJson('/api/register', $payload)->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Ce champ email est déjà utilisé.');
        $this->postJson('/api/login', ['email' => 'ada@example.com', 'password' => 'faux'])->assertUnprocessable();
        $token = $this->postJson('/api/login', ['email' => 'ada@example.com', 'password' => 'secret-password'])->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('email', 'ada@example.com');
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_public_endpoints_never_expose_emails_or_admin_flag(): void
    {
        $ann = $this->member('ann');
        $q = $this->ask($ann);
        $this->answer($this->member('bob'), $q);
        foreach (['/api/questions', "/api/questions/{$q->slug}", "/api/questions/{$q->id}/related",
            '/api/users/ann', '/api/users/ann/questions', '/api/users/bob/answers', "/api/users/{$ann->id}/badges"] as $url) {
            $body = $this->as(null)->getJson($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('@example.com', $body, $url);
            $this->assertStringNotContainsString('is_admin', $body, $url);
        }
        $this->getJson('/api/questions')->assertJsonPath('data.0.user.avatar_url', $ann->avatar_url);
    }

    public function test_votes_are_reversible_and_cannot_farm_reputation(): void
    {
        $author = $this->member('ann');
        $voter = $this->member('bob');
        $q = $this->ask($author);
        $rep = fn () => $author->fresh()->reputation;
        $vote = fn (int $v) => $this->as($voter)->postJson("/api/questions/{$q->id}/vote", ['value' => $v])->assertOk();

        $vote(1)->assertJson(['votes_count' => 1, 'user_vote' => 1]);
        $this->assertSame(11, $rep());
        $this->as($voter)->getJson("/api/questions/{$q->slug}")->assertJsonPath('user_vote', 1);
        $vote(1)->assertJson(['votes_count' => 0, 'user_vote' => null]);
        $this->assertSame(1, $rep());
        $vote(-1)->assertJson(['votes_count' => -1]);
        $this->assertSame(1, $rep());
        $vote(1)->assertJson(['votes_count' => 1]);
        $this->assertSame(11, $rep());
        $vote(-1);
        $vote(-1);
        $this->assertSame(1, $rep());

        $this->as($author)->postJson("/api/questions/{$q->id}/vote", ['value' => 1])->assertForbidden();
    }

    public function test_ownership_accept_and_admin_moderation(): void
    {
        [$ann, $bob, $admin] = [$this->member('ann'), $this->member('bob'), $this->member('root')];
        $this->artisan('user:admin', ['email' => 'root@example.com'])->assertSuccessful();
        $admin->refresh();
        $q = $this->ask($ann);
        $a = $this->answer($bob, $q);

        $this->as($bob)->putJson("/api/questions/{$q->id}", ['title' => 'Un titre détourné ici'])->assertForbidden();
        $this->as($bob)->deleteJson("/api/questions/{$q->id}")->assertForbidden();
        $this->as($bob)->postJson("/api/answers/$a/accept")->assertForbidden();
        $this->as($ann)->postJson("/api/answers/$a/accept")->assertOk();
        $this->assertSame($a, $q->fresh()->accepted_answer_id);

        $this->as($ann)->postJson("/api/answers/$a/report", ['reason' => 'spam'])->assertCreated();
        $this->as($ann)->postJson("/api/answers/$a/report", ['reason' => 'spam'])->assertConflict();
        $this->as($bob)->getJson('/api/admin/reports')->assertForbidden();
        $this->as($admin)->getJson('/api/admin/reports')->assertOk()->assertJsonPath('data.0.reportable.question.slug', $q->slug);
        $this->as($admin)->deleteJson("/api/answers/$a")->assertNoContent();
        $this->as($admin)->getJson('/api/admin/reports')->assertJsonPath('data.0.status', 'reviewed');
        $this->assertNull($q->fresh()->accepted_answer_id);
        $this->assertSame(0, $q->fresh()->answers_count);
    }

    public function test_tags_slugs_and_counts(): void
    {
        $ann = $this->member('ann');
        $q = $this->ask($ann, ['c', 'c++', 'c#']);
        $this->assertSame(['c', 'c-sharp', 'cpp'], Tag::orderBy('slug')->pluck('slug')->all());
        $second = $this->ask($ann, ['c']);
        $this->assertNotSame($q->slug, $second->slug);
        $this->assertSame(2, Tag::firstWhere('slug', 'c')->questions_count);
        $this->as($ann)->putJson("/api/questions/{$q->id}", ['tags' => ['c++']])->assertOk();
        $this->assertSame(1, Tag::firstWhere('slug', 'c')->questions_count);
        $this->as($ann)->deleteJson("/api/questions/{$second->id}")->assertNoContent();
        $this->assertSame(0, Tag::firstWhere('slug', 'c')->questions_count);
        $this->as($ann)->getJson('/api/questions?tag=cpp&q=LARAVEL')->assertJsonPath('meta.total', 1);
    }

    public function test_views_do_not_change_activity_date(): void
    {
        $q = $this->ask($this->member('ann'));
        $before = $q->updated_at;
        $this->travel(1)->hours();
        $this->getJson("/api/questions/{$q->slug}")->assertOk();
        $this->assertSame(1, $q->fresh()->views);
        $this->assertTrue($before->equalTo($q->fresh()->updated_at));
    }

    public function test_bookmarks_comments_and_badges(): void
    {
        $this->seed(BadgeSeeder::class);
        $ann = $this->member('ann');
        $q = $this->ask($ann);
        $this->getJson("/api/users/{$ann->id}/badges")->assertJsonPath('0.slug', 'first-question');
        $this->as($ann)->postJson("/api/questions/{$q->id}/bookmark")->assertJson(['bookmarked' => true]);
        $this->as($ann)->getJson("/api/questions/{$q->slug}")->assertJsonPath('is_bookmarked', true);
        $c = $this->as($ann)->postJson("/api/questions/{$q->id}/comments", ['body' => 'Un commentaire'])->assertCreated()->json('id');
        $this->as($this->member('bob'))->deleteJson("/api/comments/$c")->assertForbidden();
        $this->as($ann)->deleteJson("/api/comments/$c")->assertNoContent();
    }

    public function test_profile_password_and_avatar(): void
    {
        Storage::fake('public');
        $ann = $this->member('ann');
        $other = $ann->createToken('autre')->plainTextToken;
        $this->as($ann)->putJson('/api/me/password', ['current_password' => 'faux', 'password' => 'nouveau-secret', 'password_confirmation' => 'nouveau-secret'])->assertUnprocessable();
        $this->as($ann)->putJson('/api/me/password', ['current_password' => 'secret-password', 'password' => 'nouveau-secret', 'password_confirmation' => 'nouveau-secret'])->assertOk();
        $this->postJson('/api/login', ['email' => 'ann@example.com', 'password' => 'nouveau-secret'])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson('/api/me')->assertUnauthorized();
        $this->as($ann)->post('/api/me/avatar', ['avatar' => UploadedFile::fake()->image('a.png')])->assertOk();
        Storage::disk('public')->assertExists($ann->fresh()->avatar);
        $this->as($ann)->putJson('/api/me', ['website' => 'javascript:alert(1)'])->assertUnprocessable();
    }

    public function test_production_seed_has_no_demo_accounts(): void
    {
        $this->app['env'] = 'production';
        (new DatabaseSeeder)->setContainer($this->app)->run();
        (new DatabaseSeeder)->setContainer($this->app)->run();
        $this->assertSame(0, User::count());
        $this->assertSame(12, Tag::count());
    }

    public function test_unknown_api_route_is_json_404(): void
    {
        $this->get('/api/inconnu')->assertNotFound()->assertHeader('content-type', 'application/json');
        $this->get('/api/me')->assertUnauthorized();
        $this->getJson('/api/stats')->assertExactJson(['questions' => 0, 'tags' => 0, 'members' => 0]);
    }
}
