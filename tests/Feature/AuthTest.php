<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Marta Gómez',
            'username' => 'marta_g',
            'email' => 'marta@example.com',
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
        ], $override);
    }

    public function test_user_can_register_and_receives_a_token(): void
    {
        $this->postJson('/api/register', $this->payload())
            ->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'email'], 'token']);

        $this->assertDatabaseHas('users', ['email' => 'marta@example.com', 'role' => 'user']);
    }

    public function test_register_cannot_assign_the_admin_role(): void
    {
        $this->postJson('/api/register', $this->payload(['role' => 'admin']))->assertCreated();

        $this->assertSame('user', User::where('email', 'marta@example.com')->first()->role);
    }

    public function test_register_validates_username_password_and_duplicates(): void
    {
        User::factory()->create(['email' => 'marta@example.com', 'username' => 'marta_g']);

        $this->postJson('/api/register', $this->payload())->assertUnprocessable()->assertJsonValidationErrors(['username', 'email']);
        $this->postJson('/api/register', $this->payload(['username' => 'a b', 'password_confirmation' => 'otra']))
            ->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);
    }

    public function test_login_with_valid_credentials(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user']);
    }

    public function test_login_with_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'incorrecta'])->assertUnauthorized();
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        User::factory()->deactivated()->create(['email' => 'baja@example.com']);

        $this->postJson('/api/login', ['email' => 'baja@example.com', 'password' => 'password'])->assertForbidden();
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/me')->assertOk();
    }

    public function test_forgot_password_gives_the_same_answer_for_unknown_emails(): void
    {
        $known = User::factory()->create();

        $a = $this->postJson('/api/forgot-password', ['email' => $known->email]);
        $b = $this->postJson('/api/forgot-password', ['email' => 'nadie@example.com']);

        $a->assertOk();
        $b->assertOk();
        $this->assertSame($a->json('message'), $b->json('message'));
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create();
        $token = \Illuminate\Support\Facades\Password::createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'nuevaClave123', 'password_confirmation' => 'nuevaClave123',
        ])->assertOk();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'nuevaClave123'])->assertOk();
    }

    public function test_password_reset_rejects_an_invalid_token(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/reset-password', [
            'token' => 'falso', 'email' => $user->email,
            'password' => 'nuevaClave123', 'password_confirmation' => 'nuevaClave123',
        ])->assertStatus(422);
    }
}
