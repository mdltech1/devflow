<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_spa_shell_is_served_for_front_end_routes(): void
    {
        $this->withoutVite()->get('/questions/une-question')->assertOk()->assertSee('id="app"', false);
    }

    public function test_unknown_api_routes_return_json(): void
    {
        $this->get('/api/inconnu')->assertNotFound()->assertHeader('content-type', 'application/json');
        $this->get('/api/me')->assertUnauthorized()->assertHeader('content-type', 'application/json');
    }

    public function test_demo_data_can_be_seeded(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->getJson('/api/stats')->assertExactJson(['questions' => 8, 'tags' => 12, 'members' => 5]);
    }

    public function test_seeding_production_is_repeatable_and_creates_no_demo_account(): void
    {
        $this->app['env'] = 'production';

        (new DatabaseSeeder)->setContainer($this->app)->run();
        (new DatabaseSeeder)->setContainer($this->app)->run();

        $this->assertSame(0, User::count());
        $this->assertSame(12, Tag::count());
    }
}
