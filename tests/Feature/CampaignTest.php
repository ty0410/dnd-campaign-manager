<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_list_campaigns(): void
    {
        $this->getJson('/api/campaigns')->assertUnauthorized();
    }

    public function test_dungeon_master_creates_a_campaign_and_is_a_member(): void
    {
        $dm = User::factory()->create();

        $response = $this->actingAs($dm, 'sanctum')
            ->postJson('/api/campaigns', ['name' => 'La Mina Perdida', 'description' => 'Aventura inicial'])
            ->assertCreated();

        $id = $response->json('campaign.id');
        $this->assertDatabaseHas('campaigns', ['id' => $id, 'master_id' => $dm->id]);
        $this->actingAs($dm, 'sanctum')->getJson("/api/campaigns/{$id}")->assertOk()->assertJsonPath('name', 'La Mina Perdida');
    }

    public function test_name_is_required(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/campaigns', ['description' => 'sin nombre'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_non_members_get_404_and_never_see_the_invite_code(): void
    {
        $dm = User::factory()->create();
        $stranger = User::factory()->create();
        $id = $this->actingAs($dm, 'sanctum')->postJson('/api/campaigns', ['name' => 'Privada'])->json('campaign.id');

        $this->actingAs($stranger, 'sanctum')->getJson("/api/campaigns/{$id}")->assertNotFound();
        $this->actingAs($dm, 'sanctum')->getJson("/api/campaigns/{$id}")->assertJsonStructure(['invite_code']);
    }

    public function test_only_the_master_can_delete_a_campaign(): void
    {
        $dm = User::factory()->create();
        $player = User::factory()->create();
        $campaign = Campaign::create(['name' => 'Borrable', 'master_id' => $dm->id]);
        $campaign->users()->attach([$dm->id, $player->id]);

        $this->actingAs($player, 'sanctum')->deleteJson("/api/campaigns/{$campaign->id}")->assertNotFound();
        $this->assertDatabaseHas('campaigns', ['id' => $campaign->id]);

        $this->actingAs($dm, 'sanctum')->deleteJson("/api/campaigns/{$campaign->id}")->assertSuccessful();
        $this->assertDatabaseMissing('campaigns', ['id' => $campaign->id]);
    }
}
