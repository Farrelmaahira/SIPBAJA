<?php

namespace Tests\Feature\Perencanaan;

use App\Models\ApprovalPermohonan;
use App\Models\Mak;
use App\Models\Permohonan;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengajuanApproveCatatanTest extends TestCase
{
    use RefreshDatabase;

    public function test_perencanaan_can_approve_permohonan_with_notes(): void
    {
        $role = Role::create(['nama' => 'Perencanaan']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $unit = Unit::create(['nama' => 'Teknik Informatika']);
        $mak = Mak::create(['nama' => 'MAK 01', 'kode' => 'MAK-TEST-01', 'ppk_user_id' => $user->id]);

        $permohonan = Permohonan::create([
            'unit_id' => $unit->id,
            'created_by' => $user->id,
            'nomor_surat' => '001/TI/2026',
            'judul' => 'Pengadaan Komputer',
            'ringkasan_tujuan' => 'Lab Komputer',
            'estimasi_anggaran' => 50000000,
            'status' => 'diajukan',
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/v1/perencanaan/pengajuan/{$permohonan->id}/approve", [
            'mak_ids' => [$mak->id],
            'catatan' => 'Gunakan MAK 01 untuk belanja modal komputer lab.',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure(['message', 'data', 'status']);

        $approval = ApprovalPermohonan::where('permohonan_id', $permohonan->id)
            ->where('tahap', 'PERENCANAAN')
            ->first();

        $this->assertNotNull($approval);
        $this->assertEquals('disetujui', $approval->keputusan);
        $this->assertEquals('Gunakan MAK 01 untuk belanja modal komputer lab.', $approval->alasan);
    }

    public function test_detail_returns_latest_perencanaan_approval_reason_and_selected_mak(): void
    {
        $role = Role::create(['nama' => 'Perencanaan']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $unit = Unit::create(['nama' => 'Teknik Informatika']);
        $mak = Mak::create(['nama' => 'MAK 01', 'kode' => '01', 'ppk_user_id' => $user->id]);

        $permohonan = Permohonan::create([
            'unit_id' => $unit->id,
            'created_by' => $user->id,
            'nomor_surat' => '003/TI/2026',
            'judul' => 'Pengadaan Printer',
            'ringkasan_tujuan' => 'Printer Lab',
            'estimasi_anggaran' => 10000000,
            'status' => 'diteruskan',
        ]);

        ApprovalPermohonan::create([
            'permohonan_id' => $permohonan->id,
            'tahap' => 'PERENCANAAN',
            'revisi_ke' => 0,
            'keputusan' => 'ditolak',
            'alasan' => 'Alasan lama.',
            'actor_id' => $user->id,
        ]);

        ApprovalPermohonan::create([
            'permohonan_id' => $permohonan->id,
            'tahap' => 'PERENCANAAN',
            'revisi_ke' => 1,
            'keputusan' => 'disetujui',
            'alasan' => 'MAK disetujui untuk printer.',
            'actor_id' => $user->id,
        ]);

        $permohonan->PermohonanMak()->create([
            'mak_id' => $mak->id,
            'ditentukan_oleh' => $user->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/perencanaan/pengajuan/{$permohonan->id}");

        $response->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.selected_mak_ids.0', $mak->id)
            ->assertJsonPath('data.approval_perencanaan.alasan', 'MAK disetujui untuk printer.')
            ->assertJsonStructure([
                'message',
                'data' => [
                    'permohonan',
                    'maks',
                    'selected_mak_ids',
                    'approval_perencanaan',
                    'catatan_penolakan',
                    'dokumen_permohonan',
                    'dokumen',
                    'rkakl_active',
                    'timeline_stages',
                    'history',
                    'pengadaan',
                    'tracking',
                ],
                'status',
            ]);

        $this->assertIsInt($response->json('data.permohonan.estimasi_anggaran'));
        $this->assertIsBool($response->json('data.maks.0.is_active'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $response->json('data.history.0.created_at'));
    }

    public function test_detail_uses_latest_rejection_reason_instead_of_approval_note(): void
    {
        $role = Role::create(['nama' => 'Perencanaan']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $roleBidang2 = Role::create(['nama' => 'Bidang 2']);
        $actorBidang2 = User::factory()->create(['role_id' => $roleBidang2->id]);
        $unit = Unit::create(['nama' => 'Teknik Informatika']);

        $permohonan = Permohonan::create([
            'unit_id' => $unit->id,
            'created_by' => $user->id,
            'nomor_surat' => '004/TI/2026',
            'judul' => 'Pengadaan Laptop',
            'ringkasan_tujuan' => 'Laptop Lab',
            'estimasi_anggaran' => 30000000,
            'status' => 'ditolak',
        ]);

        ApprovalPermohonan::create([
            'permohonan_id' => $permohonan->id,
            'tahap' => 'PERENCANAAN',
            'revisi_ke' => 0,
            'keputusan' => 'disetujui',
            'alasan' => 'Disetujui untuk diteruskan ke Bidang 2.',
            'actor_id' => $user->id,
        ]);

        ApprovalPermohonan::create([
            'permohonan_id' => $permohonan->id,
            'tahap' => 'BIDANG2',
            'revisi_ke' => 0,
            'keputusan' => 'ditolak',
            'alasan' => 'Estimasi anggaran melebihi alokasi MAK semester ini.',
            'actor_id' => $actorBidang2->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/perencanaan/pengajuan/{$permohonan->id}");

        $response->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.approval_perencanaan.alasan', 'Disetujui untuk diteruskan ke Bidang 2.')
            ->assertJsonPath('data.catatan_penolakan.alasan', 'Estimasi anggaran melebihi alokasi MAK semester ini.')
            ->assertJsonPath('data.catatan_penolakan.pemeriksa_peran', 'Tim Bidang 2');
    }

    public function test_perencanaan_can_approve_permohonan_without_notes(): void
    {
        $role = Role::create(['nama' => 'Perencanaan']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $unit = Unit::create(['nama' => 'Teknik Informatika']);
        $mak = Mak::create(['nama' => 'MAK 01', 'kode' => 'MAK-TEST-01', 'ppk_user_id' => $user->id]);

        $permohonan = Permohonan::create([
            'unit_id' => $unit->id,
            'created_by' => $user->id,
            'nomor_surat' => '002/TI/2026',
            'judul' => 'Pengadaan Meja',
            'ringkasan_tujuan' => 'Meja Lab',
            'estimasi_anggaran' => 20000000,
            'status' => 'diajukan',
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/v1/perencanaan/pengajuan/{$permohonan->id}/approve", [
            'mak_ids' => [$mak->id],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure(['message', 'data', 'status']);

        $approval = ApprovalPermohonan::where('permohonan_id', $permohonan->id)
            ->where('tahap', 'PERENCANAAN')
            ->first();

        $this->assertNotNull($approval);
        $this->assertNull($approval->alasan);
    }

    public function test_perencanaan_can_list_pengajuan_with_paginated_envelope_and_reject(): void
    {
        $role = Role::create(['nama' => 'Perencanaan']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $unit = Unit::create(['nama' => 'Teknik Informatika']);

        $permohonan = Permohonan::create([
            'unit_id' => $unit->id,
            'created_by' => $user->id,
            'nomor_surat' => '005/TI/2026',
            'judul' => 'Pengadaan Proyektor',
            'ringkasan_tujuan' => 'Proyektor Lab',
            'estimasi_anggaran' => 15000000,
            'status' => 'diajukan',
        ]);

        $listResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/perencanaan/pengajuan?per_page=150');

        $listResponse->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('meta.per_page', 100)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => ['id', 'nomor_surat', 'judul', 'estimasi_anggaran', 'status', 'unit_nama', 'created_at'],
                ],
                'meta' => ['current_page', 'per_page', 'total', 'last_page', 'from', 'to'],
                'links' => ['first', 'prev', 'next', 'last'],
                'filters',
                'status',
            ])
            ->assertJsonMissingPath('permohonan');

        $item = $listResponse->json('data.0');
        $this->assertSame('Teknik Informatika', $item['unit_nama']);
        $this->assertIsInt($item['estimasi_anggaran']);
        $this->assertSame(15000000, $item['estimasi_anggaran']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $item['created_at']);

        $rejectResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/perencanaan/pengajuan/{$permohonan->id}/reject", [
                'alasan' => 'Anggaran tidak tersedia di RKAKL.',
            ]);

        $rejectResponse->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure(['message', 'data', 'status']);
    }
}
