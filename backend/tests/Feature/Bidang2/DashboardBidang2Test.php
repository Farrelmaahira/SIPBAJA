<?php

namespace Tests\Feature\Bidang2;

use App\Models\Permohonan;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardBidang2Test extends TestCase
{
    use RefreshDatabase;

    public function test_bidang2_can_fetch_genuine_dashboard_statistics(): void
    {
        $role = Role::create(['nama' => 'Bidang 2']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $unit = Unit::create(['nama' => 'Teknik Mesin']);

        Permohonan::create([
            'unit_id' => $unit->id,
            'created_by' => $user->id,
            'nomor_surat' => '001/TM/2026',
            'judul' => 'Pengadaan CNC Mesin',
            'ringkasan_tujuan' => 'Peralatan Bengkel',
            'estimasi_anggaran' => 150000000,
            'status' => 'disetujui',
        ]);

        Permohonan::create([
            'unit_id' => $unit->id,
            'created_by' => $user->id,
            'nomor_surat' => '002/TM/2026',
            'judul' => 'Pengadaan Las Listrik',
            'ringkasan_tujuan' => 'Peralatan Bengkel',
            'estimasi_anggaran' => 25000000,
            'status' => 'menunggu_bidang2',
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/bidang-2/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJson([
                'data' => [
                    'ringkasan' => [
                        'total' => 2,
                        'menunggu_verifikasi' => 1,
                        'disetujui' => 1,
                        'ditolak' => 0,
                    ],
                    'total_disetujui' => 1,
                    'total_ditolak' => 0,
                ],
            ])
            ->assertJsonStructure([
                'message',
                'data' => [
                    'ringkasan',
                    'riwayat_terbaru',
                    'riwayat_pengadaan_terbaru',
                    'statistik_bulanan',
                    'total_disetujui',
                    'total_ditolak',
                    'tahun_aktif',
                ],
                'status',
            ]);

        $firstHistory = $response->json('data.riwayat_terbaru.0');
        $this->assertIsInt($firstHistory['estimasi_anggaran']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $firstHistory['created_at']);
    }

    public function test_bidang2_dashboard_returns_zeros_when_database_is_empty(): void
    {
        $role = Role::create(['nama' => 'Bidang 2']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/bidang-2/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJson([
                'data' => [
                    'ringkasan' => [
                        'total' => 0,
                        'menunggu_verifikasi' => 0,
                        'disetujui' => 0,
                        'ditolak' => 0,
                    ],
                    'total_disetujui' => 0,
                    'total_ditolak' => 0,
                    'riwayat_terbaru' => [],
                    'riwayat_pengadaan_terbaru' => [],
                ],
            ]);
    }
}
