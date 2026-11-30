<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_login_with_email_returns_user_and_role(): void
    {
        $role = Role::factory()->create(['nama' => 'Admin']);
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);

        $response = $this->postJson('/api/v1/login', [
            'login' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'nama',
                        'email',
                        'role_id',
                        'unit_id',
                        'is_active',
                        'role',
                        'created_at',
                        'updated_at',
                    ],
                    'role',
                    'token',
                    'token_type',
                    'expires_at',
                ],
                'status',
            ])
            ->assertJsonPath('status', 200)
            ->assertJsonPath('message', 'Login berhasil.')
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.email', 'admin@example.com')
            ->assertJsonPath('data.user.is_active', true);

        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_login_with_username_returns_user_and_role(): void
    {
        $role = Role::factory()->create(['nama' => 'Pejabat Pengadaan']);
        $user = User::factory()->create([
            'nama' => 'pejabat1',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);

        $response = $this->postJson('/api/v1/login', [
            'login' => 'pejabat1',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'user',
                    'role',
                    'token',
                    'token_type',
                    'expires_at',
                ],
                'status',
            ])
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.role', 'pejabatpengadaan')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.nama', 'pejabat1');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_invalid_password_returns_422(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'login' => 'user@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('message', 'Validasi gagal.')
            ->assertJsonPath('data.errors.login.0', 'Kredensial tidak cocok dengan data kami.');

        $this->assertGuest();
    }

    public function test_login_validation_errors_for_empty_fields(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'login' => '',
            'password' => 'short',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('message', 'Validasi gagal.')
            ->assertJsonStructure([
                'message',
                'data' => [
                    'errors' => ['login', 'password'],
                ],
                'status',
            ]);

        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/logout');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('message', 'Logout berhasil.')
            ->assertJsonPath('data', null);
        $this->assertGuest('web');
    }

    public function test_login_then_logout_cycle(): void
    {
        $role = Role::factory()->create(['nama' => 'Admin']);
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);

        $loginResponse = $this->postJson('/api/v1/login', [
            'login' => 'admin@example.com',
            'password' => 'password123',
        ]);
        $loginResponse->assertStatus(200);
        $this->assertAuthenticatedAs($user);

        $logoutResponse = $this->postJson('/api/v1/logout');
        $logoutResponse->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data', null);
        $this->assertGuest('web');
    }

    public function test_stateful_spa_login_regenerates_session(): void
    {
        $role = Role::factory()->create(['nama' => 'Admin']);
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);

        $response = $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173/',
        ])->postJson('/api/v1/login', [
            'login' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.user.id', $user->id);

        $this->assertAuthenticatedAs($user);
    }

    public function test_unauthenticated_logout_returns_401(): void
    {
        $response = $this->postJson('/api/v1/logout');

        $response->assertStatus(401)
            ->assertJsonPath('status', 401)
            ->assertJsonPath('data', null);
    }

    public function test_deactivated_user_cannot_login(): void
    {
        $role = Role::factory()->create(['nama' => 'Admin']);
        $user = User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
            'isActive' => false,
        ]);

        $response = $this->postJson('/api/v1/login', [
            'login' => 'inactive@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'errors' => ['login'],
                ],
                'status',
            ]);

        $this->assertGuest();
    }

    public function test_login_rate_limit_returns_429_with_retry_after_header(): void
    {
        User::factory()->create([
            'email' => 'throttle@example.com',
            'password' => Hash::make('password123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', [
                'login' => 'throttle@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $response = $this->postJson('/api/v1/login', [
            'login' => 'throttle@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('status', 429)
            ->assertJsonPath('data', null);
    }
}
