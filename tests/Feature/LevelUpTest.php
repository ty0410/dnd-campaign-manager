<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Character;
use App\Models\CharacterClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Permisos y validaciones de la subida de nivel que no dependen del catálogo externo.
 */
class LevelUpTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: Character, 2: CharacterClass} */
    private function fighter(int $level = 4): array
    {
        $owner = User::factory()->create();
        $character = Character::create(['user_id' => $owner->id, 'name' => 'Thorin', 'level' => $level]);
        $class = CharacterClass::create([
            'character_id' => $character->id, 'class' => 'Fighter', 'class_index' => 'fighter',
            'level' => $level, 'is_primary' => true, 'hit_die' => 10,
        ]);

        return [$owner, $character, $class];
    }

    public function test_guests_cannot_level_up(): void
    {
        [, $character, $class] = $this->fighter();

        $this->postJson("/api/characters/{$character->id}/classes/{$class->id}/level-up", ['hp_method' => 'average'])
            ->assertUnauthorized();
    }

    public function test_a_stranger_cannot_level_up_someone_elses_character(): void
    {
        [, $character, $class] = $this->fighter();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson("/api/characters/{$character->id}/classes/{$class->id}/level-up", ['hp_method' => 'average'])
            ->assertNotFound();
        $this->assertSame(4, $class->fresh()->level);
    }

    public function test_the_hit_point_method_is_required_and_manual_needs_a_roll(): void
    {
        [$owner, $character, $class] = $this->fighter();

        $this->actingAs($owner, 'sanctum')->postJson("/api/characters/{$character->id}/classes/{$class->id}/level-up", [])
            ->assertUnprocessable()->assertJsonValidationErrors('hp_method');
        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/characters/{$character->id}/classes/{$class->id}/level-up", ['hp_method' => 'manual'])
            ->assertUnprocessable()->assertJsonValidationErrors('base_hp_gained');
        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/characters/{$character->id}/classes/{$class->id}/level-up", ['hp_method' => 'manual', 'base_hp_gained' => 13])
            ->assertUnprocessable()->assertJsonValidationErrors('base_hp_gained');
    }

    public function test_a_level_twenty_character_cannot_level_up_again(): void
    {
        [$owner, $character, $class] = $this->fighter(20);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/characters/{$character->id}/classes/{$class->id}/level-up", ['hp_method' => 'average'])
            ->assertUnprocessable()->assertJsonValidationErrors('level');
        $this->assertSame(20, $class->fresh()->level);
    }

    public function test_an_unknown_class_row_answers_404(): void
    {
        [$owner, $character] = $this->fighter();

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/characters/{$character->id}/classes/99999/level-up", ['hp_method' => 'average'])
            ->assertNotFound();
    }

    public function test_campaign_mates_can_read_the_classes_but_cannot_change_them(): void
    {
        [$owner, $character, $class] = $this->fighter();
        $campaign = Campaign::create(['name' => 'Mina', 'master_id' => $owner->id]);
        $campaign->characters()->attach($character->id);
        $mate = User::factory()->create();
        $campaign->users()->attach([$owner->id, $mate->id]);

        $this->actingAs($mate, 'sanctum')->getJson("/api/characters/{$character->id}/classes")->assertOk();

        $this->actingAs($mate, 'sanctum')
            ->postJson("/api/characters/{$character->id}/classes/{$class->id}/level-up", ['hp_method' => 'average'])
            ->assertNotFound();
        $this->actingAs($mate, 'sanctum')
            ->postJson("/api/characters/{$character->id}/classes", ['class_index' => 'wizard', 'level' => 1])
            ->assertNotFound();

        $this->assertSame(4, $class->fresh()->level);
        $this->assertSame(1, $character->characterClasses()->count());
    }
}
