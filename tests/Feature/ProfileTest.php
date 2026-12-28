<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_can_be_updated_but_not_privileges(): void
    {
        Sanctum::actingAs($user = User::factory()->create());

        $this->putJson('/api/me', ['bio' => 'Développeuse', 'is_admin' => true, 'reputation' => 999])
            ->assertOk()
            ->assertJson(['bio' => 'Développeuse', 'is_admin' => false, 'reputation' => 1]);
        $this->assertFalse($user->fresh()->is_admin);

        $this->putJson('/api/me', ['website' => 'javascript:alert(1)'])->assertJsonValidationErrors('website');
    }

    public function test_changing_the_password_signs_out_other_devices(): void
    {
        $user = User::factory()->create();
        $current = $user->createToken('actuel')->plainTextToken;
        $user->createToken('autre appareil');
        $new = ['password' => 'nouveau-secret', 'password_confirmation' => 'nouveau-secret'];

        $this->withToken($current)->putJson('/api/me/password', ['current_password' => 'faux'] + $new)
            ->assertJsonValidationErrors(['current_password' => 'Mot de passe actuel incorrect.']);
        $this->withToken($current)->putJson('/api/me/password', ['current_password' => 'password'] + $new)->assertNoContent();

        $this->assertSame(['actuel'], $user->tokens()->pluck('name')->all());
    }

    public function test_a_new_avatar_replaces_the_previous_one(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($user = User::factory()->create());

        $this->postJson('/api/me/avatar', ['avatar' => UploadedFile::fake()->image('a.png')])->assertOk();
        $first = $user->fresh()->avatar;
        $this->postJson('/api/me/avatar', ['avatar' => UploadedFile::fake()->image('b.png')])->assertOk();

        Storage::disk('public')->assertMissing($first)->assertExists($user->fresh()->avatar);
        $this->postJson('/api/me/avatar', ['avatar' => UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')])->assertUnprocessable();
    }
}
