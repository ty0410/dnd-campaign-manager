<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Npc;
use App\Models\NpcAttribute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NpcTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: User, 2: Campaign, 3: Npc} DM, jugador, campaña y PNJ */
    private function scene(): array
    {
        $dm = User::factory()->create();
        $player = User::factory()->create();
        $campaign = Campaign::create(['name' => 'Mina', 'master_id' => $dm->id]);
        $campaign->users()->attach([$dm->id, $player->id]);
        $npc = Npc::create(['campaign_id' => $campaign->id, 'name' => 'Durnan']);

        return [$dm, $player, $campaign, $npc];
    }

    public function test_any_member_can_create_an_npc_but_a_name_is_required(): void
    {
        [, $player, $campaign] = $this->scene();

        $this->actingAs($player, 'sanctum')
            ->postJson("/api/campaigns/{$campaign->id}/npcs", ['name' => 'Posadera', 'race' => 'Humana', 'role' => 'Tabernera'])
            ->assertCreated();
        $this->assertDatabaseHas('npcs', ['campaign_id' => $campaign->id, 'name' => 'Posadera']);

        $this->actingAs($player, 'sanctum')
            ->postJson("/api/campaigns/{$campaign->id}/npcs", ['role' => 'Sin nombre'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_non_members_cannot_see_or_create_npcs(): void
    {
        [, , $campaign, $npc] = $this->scene();
        $stranger = User::factory()->create();

        $this->actingAs($stranger, 'sanctum')->postJson("/api/campaigns/{$campaign->id}/npcs", ['name' => 'Intruso'])->assertNotFound();
        $this->actingAs($stranger, 'sanctum')->getJson("/api/npcs/{$npc->id}/detail")->assertNotFound();
        $this->actingAs($stranger, 'sanctum')->deleteJson("/api/npcs/{$npc->id}")->assertNotFound();
        $this->assertDatabaseHas('npcs', ['id' => $npc->id]);
    }

    public function test_hidden_attributes_are_only_sent_to_the_dungeon_master(): void
    {
        [$dm, $player, , $npc] = $this->scene();
        NpcAttribute::create(['npc_id' => $npc->id, 'label' => 'CA', 'value' => '15', 'is_visible' => true, 'sort_order' => 1]);
        NpcAttribute::create(['npc_id' => $npc->id, 'label' => 'Secreto', 'value' => 'Es un vampiro', 'is_visible' => false, 'sort_order' => 2]);

        $this->actingAs($dm, 'sanctum')->getJson("/api/npcs/{$npc->id}/detail")
            ->assertOk()->assertJsonPath('is_master', true)->assertJsonCount(2, 'custom_attributes');

        $response = $this->actingAs($player, 'sanctum')->getJson("/api/npcs/{$npc->id}/detail")
            ->assertOk()->assertJsonPath('is_master', false)->assertJsonCount(1, 'custom_attributes');

        $this->assertStringNotContainsString('vampiro', $response->getContent());
    }

    public function test_only_the_dungeon_master_manages_attributes(): void
    {
        [$dm, $player, , $npc] = $this->scene();
        $payload = ['label' => 'Debilidad', 'value' => 'Plata', 'is_visible' => false];

        $this->actingAs($player, 'sanctum')->postJson("/api/npcs/{$npc->id}/attributes", $payload)->assertForbidden();
        $this->actingAs($dm, 'sanctum')->postJson("/api/npcs/{$npc->id}/attributes", $payload)->assertCreated();

        $attribute = NpcAttribute::first();
        $this->actingAs($player, 'sanctum')->deleteJson("/api/npc-attributes/{$attribute->id}")->assertNotFound();
        $this->actingAs($dm, 'sanctum')->deleteJson("/api/npc-attributes/{$attribute->id}")->assertOk();
    }

    public function test_player_notes_are_private_but_the_dungeon_master_reads_all(): void
    {
        [$dm, $player, $campaign, $npc] = $this->scene();
        $other = User::factory()->create();
        $campaign->users()->attach($other->id);

        $this->actingAs($player, 'sanctum')->putJson("/api/npcs/{$npc->id}/note", ['body' => 'Parece nervioso'])->assertOk();
        $this->actingAs($other, 'sanctum')->putJson("/api/npcs/{$npc->id}/note", ['body' => 'Me debe dinero'])->assertOk();

        $this->actingAs($player, 'sanctum')->getJson("/api/npcs/{$npc->id}/detail")
            ->assertJsonCount(1, 'notes')->assertJsonPath('notes.0.body', 'Parece nervioso');
        $this->actingAs($dm, 'sanctum')->getJson("/api/npcs/{$npc->id}/detail")->assertJsonCount(2, 'notes');
    }

    public function test_an_empty_note_removes_it(): void
    {
        [, $player, , $npc] = $this->scene();

        $this->actingAs($player, 'sanctum')->putJson("/api/npcs/{$npc->id}/note", ['body' => 'Algo'])->assertOk();
        $this->actingAs($player, 'sanctum')->putJson("/api/npcs/{$npc->id}/note", ['body' => '   '])->assertOk();

        $this->actingAs($player, 'sanctum')->getJson("/api/npcs/{$npc->id}/detail")->assertJsonCount(0, 'notes');
    }
}
