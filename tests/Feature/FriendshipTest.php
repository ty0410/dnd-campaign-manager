<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FriendshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_accept_and_list_friends(): void
    {
        $ana = User::factory()->create(['username' => 'ana_t']);
        $luis = User::factory()->create(['username' => 'luis_v']);

        $this->actingAs($ana, 'sanctum')->postJson('/api/friend-requests', ['user_id' => $luis->id])->assertCreated();

        $this->actingAs($luis, 'sanctum')->getJson('/api/friends/summary')->assertOk()->assertJsonPath('incoming', 1);

        $id = Friendship::first()->id;
        $this->actingAs($luis, 'sanctum')->postJson("/api/friend-requests/{$id}/accept")->assertOk();

        $this->actingAs($ana, 'sanctum')->getJson('/api/friends')
            ->assertOk()->assertJsonPath('friends.0.user.username', 'luis_v');
        $this->actingAs($luis, 'sanctum')->getJson('/api/friends/summary')->assertJsonPath('incoming', 0);
    }

    public function test_cannot_send_duplicate_or_self_requests(): void
    {
        $ana = User::factory()->create();
        $luis = User::factory()->create();

        $this->actingAs($ana, 'sanctum')->postJson('/api/friend-requests', ['user_id' => $ana->id])->assertNotFound();
        $this->actingAs($ana, 'sanctum')->postJson('/api/friend-requests', ['user_id' => $luis->id])->assertCreated();
        $this->actingAs($ana, 'sanctum')->postJson('/api/friend-requests', ['user_id' => $luis->id])->assertUnprocessable();
        // La otra parte tampoco puede crear una solicitud paralela.
        $this->actingAs($luis, 'sanctum')->postJson('/api/friend-requests', ['user_id' => $ana->id])->assertUnprocessable();
        $this->assertSame(1, Friendship::count());
    }

    public function test_only_the_addressee_can_accept_or_reject(): void
    {
        $ana = User::factory()->create();
        $luis = User::factory()->create();
        $eva = User::factory()->create();
        $request = Friendship::create(['requester_id' => $ana->id, 'addressee_id' => $luis->id, 'status' => Friendship::PENDING]);

        $this->actingAs($ana, 'sanctum')->postJson("/api/friend-requests/{$request->id}/accept")->assertNotFound();
        $this->actingAs($eva, 'sanctum')->postJson("/api/friend-requests/{$request->id}/reject")->assertNotFound();
        $this->assertSame(Friendship::PENDING, $request->fresh()->status);

        $this->actingAs($luis, 'sanctum')->postJson("/api/friend-requests/{$request->id}/reject")->assertOk();
        $this->assertDatabaseMissing('friendships', ['id' => $request->id]);
    }

    public function test_the_sender_can_cancel_a_pending_request(): void
    {
        $ana = User::factory()->create();
        $luis = User::factory()->create();
        $request = Friendship::create(['requester_id' => $ana->id, 'addressee_id' => $luis->id, 'status' => Friendship::PENDING]);

        $this->actingAs($luis, 'sanctum')->deleteJson("/api/friend-requests/{$request->id}")->assertNotFound();
        $this->actingAs($ana, 'sanctum')->deleteJson("/api/friend-requests/{$request->id}")->assertOk();
        $this->assertDatabaseMissing('friendships', ['id' => $request->id]);
    }

    public function test_either_friend_can_remove_the_friendship(): void
    {
        $ana = User::factory()->create();
        $luis = User::factory()->create();
        Friendship::create(['requester_id' => $ana->id, 'addressee_id' => $luis->id, 'status' => Friendship::ACCEPTED]);

        $this->actingAs($luis, 'sanctum')->deleteJson("/api/friends/{$ana->id}")->assertOk();
        $this->assertSame(0, Friendship::count());
    }

    public function test_search_is_by_username_hides_admins_and_deactivated_users(): void
    {
        $viewer = User::factory()->create(['username' => 'viewer']);
        User::factory()->create(['username' => 'marta_dm']);
        User::factory()->admin()->create(['username' => 'marta_admin']);
        User::factory()->deactivated()->create(['username' => 'marta_baja']);

        $names = collect($this->actingAs($viewer, 'sanctum')->getJson('/api/friends/search?q=marta')->assertOk()->json())
            ->pluck('username')->all();

        $this->assertSame(['marta_dm'], $names);
        $this->actingAs($viewer, 'sanctum')->getJson('/api/friends/search?q=m')->assertOk()->assertExactJson([]);
    }

    public function test_normal_users_cannot_befriend_administrators(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/friend-requests', ['user_id' => $admin->id])->assertForbidden();
        $this->actingAs($admin, 'sanctum')->postJson('/api/friend-requests', ['user_id' => $user->id])->assertCreated();
    }
}
