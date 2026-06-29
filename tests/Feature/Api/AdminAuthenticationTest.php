<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_issue_a_sanctum_token(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/v1/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
            'device_name' => 'postman-demo',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.is_admin', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['token', 'token_type', 'user' => ['id', 'name', 'email', 'is_admin']],
            ]);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
            'name' => 'postman-demo',
        ]);
    }

    public function test_admin_routes_require_authentication(): void
    {
        $response = $this->getJson('/api/v1/products');

        $response
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_non_admin_user_cannot_issue_admin_token(): void
    {
        User::factory()->nonAdmin()->create([
            'email' => 'staff@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/admin/login', [
            'email' => 'staff@example.com',
            'password' => 'password',
            'device_name' => 'staff-device',
        ])
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_authenticated_non_admin_user_cannot_access_admin_routes(): void
    {
        Sanctum::actingAs(User::factory()->nonAdmin()->create());

        $this->getJson('/api/v1/products')
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'message' => 'Forbidden.',
            ]);
    }

    public function test_admin_can_revoke_current_token(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        $plainTextToken = $user->createToken('cli-demo')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$plainTextToken)
            ->deleteJson('/api/v1/admin/tokens/current');

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Current admin token revoked successfully.',
                'data' => [],
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_login_rate_limit_uses_consistent_error_shape(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/admin/login', [
                'email' => 'admin@example.com',
                'password' => 'wrong-password',
            ])->assertUnauthorized();
        }

        $response = $this->postJson('/api/v1/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $response
            ->assertStatus(429)
            ->assertJson([
                'success' => false,
                'message' => 'Too many requests. Please retry later.',
            ])
            ->assertJsonStructure([
                'meta' => ['retry_after'],
            ]);
    }
}
