<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Character;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_includes_stats_and_username_availability(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('username_next_change_at', null)
            ->assertJsonStructure(['user', 'stats' => ['characters', 'campaigns_mastered', 'campaigns_played', 'friends', 'highest_level']]);
    }

    public function test_username_can_only_change_once_every_30_days(): void
    {
        $user = User::factory()->create(['username' => 'primero']);

        $this->actingAs($user, 'sanctum')->patchJson('/api/profile', ['username' => 'segundo'])->assertOk();
        $this->assertSame('segundo', $user->fresh()->username);
        $this->assertNotNull($user->fresh()->username_changed_at);

        $this->actingAs($user->fresh(), 'sanctum')->patchJson('/api/profile', ['username' => 'tercero'])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->assertSame('segundo', $user->fresh()->username);

        $this->travel(31)->days();
        $this->actingAs($user->fresh(), 'sanctum')->patchJson('/api/profile', ['username' => 'tercero'])->assertOk();
        $this->assertSame('tercero', $user->fresh()->username);
    }

    public function test_other_fields_can_change_while_the_username_is_locked(): void
    {
        $user = User::factory()->create(['username' => 'fijo', 'username_changed_at' => now()]);

        $this->actingAs($user, 'sanctum')->patchJson('/api/profile', [
            'username' => 'fijo', 'name' => 'Nuevo nombre', 'bio' => 'Dungeon Master veterano', 'play_style' => 'narrativo', 'favorite_class' => 'wizard',
        ])->assertOk();

        $fresh = $user->fresh();
        $this->assertSame('Nuevo nombre', $fresh->name);
        $this->assertSame('narrativo', $fresh->play_style);
        $this->assertSame('wizard', $fresh->favorite_class);
    }

    public function test_invalid_play_style_and_class_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->patchJson('/api/profile', ['play_style' => 'caos', 'favorite_class' => 'pirata'])
            ->assertUnprocessable()->assertJsonValidationErrors(['play_style', 'favorite_class']);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->patchJson('/api/profile/password', [
            'current_password' => 'incorrecta', 'password' => 'nuevaClave123', 'password_confirmation' => 'nuevaClave123',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
    }

    public function test_password_can_be_changed(): void
    {
        $user = User::factory()->create(['email' => 'cambio@example.com']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->patchJson('/api/profile/password', [
            'current_password' => 'password', 'password' => 'nuevaClave123', 'password_confirmation' => 'nuevaClave123',
        ])->assertOk();

        // Se comprueba el hash: el guard de Sanctum queda cacheado en la misma petición de test y no admite attempt().
        $user->refresh();
        $this->assertTrue(Hash::check('nuevaClave123', $user->password));
        $this->assertFalse(Hash::check('password', $user->password));
    }

    public function test_public_profile_hides_characters_when_the_owner_asks_for_it(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create(['username' => 'oculta', 'show_characters' => false, 'bio' => 'Hola']);
        $campaign = Campaign::create(['name' => 'C', 'master_id' => $owner->id]);
        Character::create(['campaign_id' => $campaign->id, 'user_id' => $owner->id, 'name' => 'Secreto', 'level' => 3]);

        $this->actingAs($viewer, 'sanctum')->getJson('/api/users/oculta')
            ->assertOk()
            ->assertJsonPath('bio', 'Hola')
            ->assertJsonPath('characters', null)
            ->assertJsonPath('stats.characters', 1);
    }

    public function test_public_profile_lists_characters_by_default(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create(['username' => 'visible']);
        $campaign = Campaign::create(['name' => 'C', 'master_id' => $owner->id]);
        Character::create(['campaign_id' => $campaign->id, 'user_id' => $owner->id, 'name' => 'Aria', 'level' => 5]);

        $this->actingAs($viewer, 'sanctum')->getJson('/api/users/visible')
            ->assertOk()
            ->assertJsonPath('characters.0.name', 'Aria')
            ->assertJsonPath('stats.highest_level', 5);
    }
}
