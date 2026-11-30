<?php

namespace Tests\Feature\Perencanaan;

use App\Models\Mak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerencanaanMakTest extends TestCase
{
    use RefreshDatabase;

    private User $perencanaan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->perencanaan = User::whereHas('Role', fn ($q) => $q->where('nama', 'Perencanaan'))->firstOrFail();
    }

    public function test_perencanaan_can_toggle_mak_status(): void
    {
        $mak = Mak::firstOrFail();
        $initialStatus = (bool) ($mak->isActive ?? true);

        $response = $this->actingAs($this->perencanaan, 'sanctum')
            ->patchJson("/api/v1/perencanaan/jenis-mak/{$mak->id}/toggle-status");

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'nama', 'is_active'],
                'status',
            ])
            ->assertJsonMissingPath('mak');

        $this->assertSame(! $initialStatus, (bool) $mak->fresh()->isActive);

        // Toggle back
        $response2 = $this->actingAs($this->perencanaan, 'sanctum')
            ->patchJson("/api/v1/perencanaan/jenis-mak/{$mak->id}/toggle-status");

        $response2->assertStatus(200)
            ->assertJsonPath('status', 200);
        $this->assertSame($initialStatus, (bool) $mak->fresh()->isActive);
    }

    public function test_perencanaan_can_list_create_update_and_delete_mak_with_standard_envelope(): void
    {
        $ppk = User::whereHas('Role', fn ($q) => $q->where('nama', 'PPK'))->firstOrFail();

        $indexResponse = $this->actingAs($this->perencanaan, 'sanctum')
            ->getJson('/api/v1/perencanaan/jenis-mak?per_page=200');

        $indexResponse->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('meta.per_page', 100)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => ['id', 'kode', 'nama', 'ppk_user_id', 'is_active'],
                ],
                'meta' => ['current_page', 'per_page', 'total', 'last_page', 'from', 'to'],
                'links' => ['first', 'prev', 'next', 'last'],
                'ppk_options',
                'filters',
                'status',
            ])
            ->assertJsonMissingPath('maks')
            ->assertJsonMissingPath('ppkOptions');

        $createResponse = $this->actingAs($this->perencanaan, 'sanctum')
            ->postJson('/api/v1/perencanaan/jenis-mak', [
                'kode' => '521199',
                'nama' => '521199 - Belanja Operasional Test',
                'ppk_user_id' => $ppk->id,
            ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('status', 201)
            ->assertJsonPath('data.kode', '521199')
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'kode', 'nama', 'ppk_user_id', 'is_active'],
                'status',
            ]);

        $makId = $createResponse->json('data.id');

        $updateResponse = $this->actingAs($this->perencanaan, 'sanctum')
            ->putJson("/api/v1/perencanaan/jenis-mak/{$makId}", [
                'kode' => '521199',
                'nama' => '521199 - Belanja Operasional Updated',
                'ppk_user_id' => $ppk->id,
            ]);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.nama', '521199 - Belanja Operasional Updated');

        $deleteResponse = $this->actingAs($this->perencanaan, 'sanctum')
            ->deleteJson("/api/v1/perencanaan/jenis-mak/{$makId}");

        $deleteResponse->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data', null);
    }

    public function test_perencanaan_profil_returns_standardized_snake_case_envelope(): void
    {
        $response = $this->actingAs($this->perencanaan, 'sanctum')
            ->getJson('/api/v1/perencanaan/profil');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'nama',
                    'email',
                    'role_id',
                    'unit_id',
                    'is_active',
                    'role' => ['id', 'nama'],
                    'unit',
                ],
                'status',
            ])
            ->assertJsonMissingPath('user');

        $this->assertIsBool($response->json('data.is_active'));
    }
}
