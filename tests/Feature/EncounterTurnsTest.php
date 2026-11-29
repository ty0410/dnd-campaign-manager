<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Combatant;
use App\Models\Encounter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EncounterTurnsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: Campaign, 2: Encounter} */
    private function scene(): array
    {
        $dm = User::factory()->create();
        $campaign = Campaign::create(['name' => 'Mina', 'master_id' => $dm->id]);
        $campaign->users()->attach($dm->id);
        $encounter = Encounter::create([
            'campaign_id' => $campaign->id, 'name' => 'Emboscada', 'type' => 'combat', 'status' => 'planned',
        ]);

        return [$dm, $campaign, $encounter];
    }

    private function combatant(Encounter $encounter, string $name, ?int $initiative, bool $defeated = false): Combatant
    {
        return Combatant::create([
            'encounter_id' => $encounter->id, 'name' => $name, 'initiative' => $initiative,
            'hit_points' => 10, 'max_hit_points' => 10, 'is_player' => false, 'is_defeated' => $defeated,
        ]);
    }

    public function test_start_gives_the_turn_to_the_highest_initiative_in_round_one(): void
    {
        [$dm, , $encounter] = $this->scene();
        $this->combatant($encounter, 'Goblin', 10);
        $top = $this->combatant($encounter, 'Thorin', 18);
        $this->combatant($encounter, 'Orco', 14);

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/start")
            ->assertOk()
            ->assertJsonPath('encounter.status', 'active')
            ->assertJsonPath('encounter.round', 1)
            ->assertJsonPath('encounter.current_combatant_id', $top->id);
    }

    public function test_start_needs_at_least_one_combatant_standing(): void
    {
        [$dm, , $encounter] = $this->scene();

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/start")->assertUnprocessable();

        $this->combatant($encounter, 'Goblin', 10, defeated: true);

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/start")->assertUnprocessable();
        $this->assertSame('planned', $encounter->fresh()->status);
    }

    public function test_next_turn_walks_the_order_and_a_new_round_starts_after_the_last(): void
    {
        [$dm, , $encounter] = $this->scene();
        $a = $this->combatant($encounter, 'A', 18);
        $b = $this->combatant($encounter, 'B', 14);
        $c = $this->combatant($encounter, 'C', 10);

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/start")->assertOk();

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/next-turn")
            ->assertOk()->assertJsonPath('encounter.current_combatant_id', $b->id)->assertJsonPath('encounter.round', 1);

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/next-turn")
            ->assertOk()->assertJsonPath('encounter.current_combatant_id', $c->id)->assertJsonPath('encounter.round', 1);

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/next-turn")
            ->assertOk()->assertJsonPath('encounter.current_combatant_id', $a->id)->assertJsonPath('encounter.round', 2);
    }

    public function test_defeated_combatants_lose_their_turn(): void
    {
        [$dm, , $encounter] = $this->scene();
        $a = $this->combatant($encounter, 'A', 18);
        $this->combatant($encounter, 'B', 14, defeated: true);
        $c = $this->combatant($encounter, 'C', 10);

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/start")
            ->assertJsonPath('encounter.current_combatant_id', $a->id);

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/next-turn")
            ->assertJsonPath('encounter.current_combatant_id', $c->id);
    }

    public function test_next_turn_requires_an_active_combat(): void
    {
        [$dm, , $encounter] = $this->scene();
        $this->combatant($encounter, 'A', 18);

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/next-turn")->assertUnprocessable();
    }

    public function test_end_completes_the_combat_and_keeps_the_round_reached(): void
    {
        [$dm, , $encounter] = $this->scene();
        $this->combatant($encounter, 'A', 18);
        $this->combatant($encounter, 'B', 14);

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/start");
        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/next-turn");
        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/next-turn"); // vuelta: ronda 2

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/end")
            ->assertOk()
            ->assertJsonPath('encounter.status', 'completed')
            ->assertJsonPath('encounter.round', 2)
            ->assertJsonPath('encounter.current_combatant_id', null);
    }

    public function test_only_the_dungeon_master_can_control_the_turns(): void
    {
        [, $campaign, $encounter] = $this->scene();
        $this->combatant($encounter, 'A', 18);
        $player = User::factory()->create();
        $campaign->users()->attach($player->id);

        $this->actingAs($player, 'sanctum')->postJson("/api/encounters/{$encounter->id}/start")->assertNotFound();
        $this->actingAs($player, 'sanctum')->postJson("/api/encounters/{$encounter->id}/next-turn")->assertNotFound();
        $this->actingAs($player, 'sanctum')->postJson("/api/encounters/{$encounter->id}/end")->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->postJson("/api/encounters/{$encounter->id}/start")->assertUnauthorized();
    }

    public function test_editing_the_encounter_keeps_its_status(): void
    {
        [$dm, , $encounter] = $this->scene();
        $this->combatant($encounter, 'A', 18);
        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/start");

        $this->actingAs($dm, 'sanctum')->putJson("/api/encounters/{$encounter->id}", ['name' => 'Emboscada en el puente'])
            ->assertOk();

        $this->assertSame('active', $encounter->fresh()->status);
        $this->assertSame('Emboscada en el puente', $encounter->fresh()->name);
    }

    public function test_removing_the_combatant_with_the_turn_passes_it_on(): void
    {
        [$dm, , $encounter] = $this->scene();
        $a = $this->combatant($encounter, 'A', 18);
        $b = $this->combatant($encounter, 'B', 14);

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/start");
        $this->actingAs($dm, 'sanctum')->deleteJson("/api/combatants/{$a->id}")->assertOk();

        $this->assertSame($b->id, $encounter->fresh()->current_combatant_id);
    }

    public function test_removing_the_last_combatant_leaves_nobody_with_the_turn(): void
    {
        [$dm, , $encounter] = $this->scene();
        $a = $this->combatant($encounter, 'A', 18);

        $this->actingAs($dm, 'sanctum')->postJson("/api/encounters/{$encounter->id}/start");
        $this->actingAs($dm, 'sanctum')->deleteJson("/api/combatants/{$a->id}")->assertOk();

        $this->assertNull($encounter->fresh()->current_combatant_id);
    }
}
