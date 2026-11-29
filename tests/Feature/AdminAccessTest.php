<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_users_are_forbidden_from_admin_routes(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/admin/stats')->assertForbidden();
        $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_guests_are_unauthorized(): void
    {
        $this->getJson('/api/admin/stats')->assertUnauthorized();
    }

    public function test_admins_can_read_stats_and_users(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/stats')->assertOk();
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/users')->assertOk();
    }

    public function test_users_can_be_filtered_by_content_and_sorted(): void
    {
        $admin = User::factory()->admin()->create();
        $withCharacter = User::factory()->create(['username' => 'conpj', 'name' => 'Con']);
        User::factory()->create(['username' => 'sinpj', 'name' => 'Sin']);
        $campaign = \App\Models\Campaign::create(['name' => 'C', 'master_id' => $withCharacter->id]);
        \App\Models\Character::create(['campaign_id' => $campaign->id, 'user_id' => $withCharacter->id, 'name' => 'Aria', 'level' => 2]);

        $with = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/users?content=with_characters')->assertOk();
        $this->assertSame(['conpj'], array_column($with->json('data'), 'username'));

        $without = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/users?content=without_characters&sort=username')->assertOk();
        $this->assertSame(['sinpj'], array_column($without->json('data'), 'username'));

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/users?from=2999-01-01')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_characters_can_be_filtered_by_level_range_and_race(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $campaign = \App\Models\Campaign::create(['name' => 'C', 'master_id' => $owner->id]);
        foreach ([['Bajo', 2, 'Elfo'], ['Medio', 8, 'Enano'], ['Alto', 15, 'Elfo']] as [$name, $level, $race]) {
            \App\Models\Character::create(['campaign_id' => $campaign->id, 'user_id' => $owner->id, 'name' => $name, 'level' => $level, 'race' => $race]);
        }

        $range = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/characters?level_min=5&level_max=10')->assertOk();
        $this->assertSame(['Medio'], array_column($range->json('data'), 'name'));

        $race = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/characters?race=elfo&sort=level_asc')->assertOk();
        $this->assertSame(['Bajo', 'Alto'], array_column($race->json('data'), 'name'));
    }
}
