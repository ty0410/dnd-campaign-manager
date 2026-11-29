<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\CharacterSpell;
use App\Models\User;
use App\Services\DndApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class CharacterSpellTest extends TestCase
{
    use RefreshDatabase;

    private function character(User $owner): Character
    {
        return Character::create(['user_id' => $owner->id, 'name' => 'Lyra', 'level' => 3]);
    }

    private function fakeCatalog(array $spells): void
    {
        $this->mock(DndApiService::class, function (MockInterface $mock) use ($spells) {
            $mock->shouldReceive('getSpellDetailsForIndexes')->andReturn($spells);
        });
    }

    public function test_owner_adds_manual_spells_as_exceptions(): void
    {
        $owner = User::factory()->create();
        $character = $this->character($owner);
        $this->fakeCatalog([
            ['index' => 'fireball', 'name' => 'Fireball', 'level' => 3],
            ['index' => 'light', 'name' => 'Light', 'level' => 0],
        ]);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/characters/{$character->id}/spells", ['spell_indexes' => ['fireball', 'light'], 'list_class' => 'wizard'])
            ->assertCreated()->assertJsonPath('added', 2);

        $this->assertDatabaseHas('character_spells', [
            'character_id' => $character->id, 'spell_index' => 'fireball', 'spell_level' => 3,
            'is_exception' => true, 'source_class_index' => 'wizard',
        ]);
    }

    public function test_spells_already_known_are_not_added_again(): void
    {
        $owner = User::factory()->create();
        $character = $this->character($owner);
        CharacterSpell::create([
            'character_id' => $character->id, 'spell_index' => 'light', 'spell_name' => 'Light', 'spell_level' => 0,
            'spell_type' => 'known', 'source_class_index' => 'manual', 'is_known' => true, 'is_prepared' => false, 'is_exception' => true,
        ]);
        $this->fakeCatalog([]);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/characters/{$character->id}/spells", ['spell_indexes' => ['light']])
            ->assertUnprocessable();
        $this->assertSame(1, $character->spells()->count());
    }

    public function test_the_spell_list_is_required_and_the_class_list_must_be_valid(): void
    {
        $owner = User::factory()->create();
        $character = $this->character($owner);

        $this->actingAs($owner, 'sanctum')->postJson("/api/characters/{$character->id}/spells", [])
            ->assertUnprocessable()->assertJsonValidationErrors('spell_indexes');
        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/characters/{$character->id}/spells", ['spell_indexes' => ['light'], 'list_class' => 'barbarian'])
            ->assertUnprocessable()->assertJsonValidationErrors('list_class');
    }

    public function test_a_catalog_failure_answers_502_without_saving_anything(): void
    {
        $owner = User::factory()->create();
        $character = $this->character($owner);
        $this->mock(DndApiService::class, function (MockInterface $mock) {
            $mock->shouldReceive('getSpellDetailsForIndexes')->andThrow(new \RuntimeException('sin conexión'));
        });

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/characters/{$character->id}/spells", ['spell_indexes' => ['light']])
            ->assertStatus(502);
        $this->assertSame(0, $character->spells()->count());
    }

    public function test_owner_prepares_and_removes_a_spell_and_others_cannot(): void
    {
        $owner = User::factory()->create();
        $character = $this->character($owner);
        $spell = CharacterSpell::create([
            'character_id' => $character->id, 'spell_index' => 'shield', 'spell_name' => 'Shield', 'spell_level' => 1,
            'spell_type' => 'known', 'source_class_index' => 'wizard', 'is_known' => true, 'is_prepared' => false, 'is_exception' => false,
        ]);
        $stranger = User::factory()->create();

        $this->actingAs($stranger, 'sanctum')->patchJson("/api/characters/{$character->id}/spells/{$spell->id}", ['is_prepared' => true])->assertNotFound();
        $this->assertFalse($spell->fresh()->is_prepared);

        $this->actingAs($owner, 'sanctum')->patchJson("/api/characters/{$character->id}/spells/{$spell->id}", ['is_prepared' => true])->assertOk();
        $this->assertTrue($spell->fresh()->is_prepared);

        $this->actingAs($owner, 'sanctum')->deleteJson("/api/characters/{$character->id}/spells/{$spell->id}")->assertOk();
        $this->assertDatabaseMissing('character_spells', ['id' => $spell->id]);
    }
}
