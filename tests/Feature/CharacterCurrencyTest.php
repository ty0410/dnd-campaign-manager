<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CharacterCurrencyTest extends TestCase
{
    use RefreshDatabase;

    private function character(User $owner): Character
    {
        return Character::create(['user_id' => $owner->id, 'name' => 'Thorin', 'level' => 1]);
    }

    public function test_owner_sets_coins_and_they_appear_on_the_sheet(): void
    {
        $owner = User::factory()->create();
        $character = $this->character($owner);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/characters/{$character->id}/currency", ['gold' => 120, 'silver' => 7])
            ->assertOk()
            ->assertJsonPath('currency.gold', 120)
            ->assertJsonPath('currency.silver', 7);

        $this->actingAs($owner, 'sanctum')->getJson("/api/characters/{$character->id}")
            ->assertOk()->assertJsonPath('currency.gold', 120);
    }

    public function test_updating_one_coin_keeps_the_others(): void
    {
        $owner = User::factory()->create();
        $character = $this->character($owner);

        $this->actingAs($owner, 'sanctum')->putJson("/api/characters/{$character->id}/currency", ['gold' => 50, 'copper' => 9])->assertOk();
        $this->actingAs($owner, 'sanctum')->putJson("/api/characters/{$character->id}/currency", ['gold' => 80])->assertOk();

        $this->assertDatabaseHas('character_currency', ['character_id' => $character->id, 'gold' => 80, 'copper' => 9]);
        $this->assertSame(1, $character->currency()->count());
    }

    public function test_negative_or_non_numeric_amounts_are_rejected(): void
    {
        $owner = User::factory()->create();
        $character = $this->character($owner);

        $this->actingAs($owner, 'sanctum')->putJson("/api/characters/{$character->id}/currency", ['gold' => -1])
            ->assertUnprocessable()->assertJsonValidationErrors('gold');
        $this->actingAs($owner, 'sanctum')->putJson("/api/characters/{$character->id}/currency", ['silver' => 'mucho'])
            ->assertUnprocessable()->assertJsonValidationErrors('silver');
    }

    public function test_only_the_owner_can_change_the_coins(): void
    {
        $owner = User::factory()->create();
        $character = $this->character($owner);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->putJson("/api/characters/{$character->id}/currency", ['gold' => 999])->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->putJson("/api/characters/{$character->id}/currency", ['gold' => 999])->assertUnauthorized();
        $this->assertDatabaseMissing('character_currency', ['character_id' => $character->id]);
    }
}
