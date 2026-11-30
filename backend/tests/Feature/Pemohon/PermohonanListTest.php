<?php

namespace Tests\Feature\Pemohon;

use App\Models\Permohonan;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermohonanListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    private function getPemohonUser(): User
    {
        return User::where('email', 'jurusan@pnj.ac.id')->firstOrFail();
    }

    public function test_guest_cannot_access_permohonan_list(): void
    {
        $response = $this->getJson('/api/v1/pemohon/permohonan');
        $response->assertStatus(401);
    }

    public function test_pemohon_can_access_own_unit_permohonan_list(): void
    {
        $pemohon = $this->getPemohonUser();

        Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => '01010-FF-11',
            'judul' => 'Pengadaan Komputer Lab',
            'ringkasan_tujuan' => 'Kebutuhan praktikum mahasiswa',
            'estimasi_anggaran' => 185000000,
            'revisi_ke' => 0,
            'status' => 'diajukan',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($pemohon, 'sanctum')->getJson('/api/v1/pemohon/permohonan');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data',
                'meta' => [
                    'current_page',
                    'per_page',
                    'total',
                    'last_page',
                    'from',
                    'to',
                ],
                'links' => [
                    'first',
                    'prev',
                    'next',
                    'last',
                ],
                'filters',
                'status',
            ])
            ->assertJsonFragment(['nomor_surat' => '01010-FF-11']);

        $first = $response->json('data.0');
        $this->assertIsInt($first['estimasi_anggaran']);
        $this->assertSame(185000000, $first['estimasi_anggaran']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $first['created_at']);

        $clamped = $this->actingAs($pemohon, 'sanctum')->getJson('/api/v1/pemohon/permohonan?per_page=200');
        $clamped->assertStatus(200)
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_pemohon_cannot_see_other_unit_permohonan(): void
    {
        $pemohon = $this->getPemohonUser();
        $otherUnit = Unit::create(['nama' => 'Unit Lain']);

        Permohonan::create([
            'unit_id' => $otherUnit->id,
            'created_by' => $pemohon->id,
            'nomor_surat' => 'OTHER-UNIT-01',
            'judul' => 'Pengadaan Rahasia Unit Lain',
            'ringkasan_tujuan' => 'Unit lain',
            'estimasi_anggaran' => 50000000,
            'revisi_ke' => 0,
            'status' => 'diajukan',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($pemohon, 'sanctum')->getJson('/api/v1/pemohon/permohonan');

        $response->assertStatus(200)
            ->assertJsonMissing(['nomor_surat' => 'OTHER-UNIT-01']);
    }

    public function test_pemohon_can_filter_permohonan_by_single_status(): void
    {
        $pemohon = $this->getPemohonUser();

        Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => 'SRT-DISETUJUI-01',
            'judul' => 'Pengadaan Server Kampus',
            'ringkasan_tujuan' => 'Server',
            'estimasi_anggaran' => 320000000,
            'revisi_ke' => 0,
            'status' => 'disetujui',
            'created_at' => now(),
        ]);

        Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => 'SRT-DITOLAK-01',
            'judul' => 'Pengadaan Printer Lab',
            'ringkasan_tujuan' => 'Printer',
            'estimasi_anggaran' => 27800000,
            'revisi_ke' => 0,
            'status' => 'ditolak',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($pemohon, 'sanctum')->getJson('/api/v1/pemohon/permohonan?status=disetujui');

        $response->assertStatus(200)
            ->assertJsonFragment(['nomor_surat' => 'SRT-DISETUJUI-01'])
            ->assertJsonMissing(['nomor_surat' => 'SRT-DITOLAK-01']);
    }

    public function test_pemohon_can_filter_permohonan_by_multi_status(): void
    {
        $pemohon = $this->getPemohonUser();

        Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => 'SRT-MENUNGGU-01',
            'judul' => 'Pengadaan Switch Jaringan',
            'ringkasan_tujuan' => 'Switch',
            'estimasi_anggaran' => 92750000,
            'revisi_ke' => 0,
            'status' => 'menunggu_bidang2',
            'created_at' => now(),
        ]);

        Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => 'SRT-PROSES-01',
            'judul' => 'Pengadaan Router Core',
            'ringkasan_tujuan' => 'Router',
            'estimasi_anggaran' => 88000000,
            'revisi_ke' => 0,
            'status' => 'proses_pengadaan',
            'created_at' => now(),
        ]);

        Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => 'SRT-DITOLAK-02',
            'judul' => 'Pengadaan AC Rusak',
            'ringkasan_tujuan' => 'AC',
            'estimasi_anggaran' => 15000000,
            'revisi_ke' => 0,
            'status' => 'ditolak',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($pemohon, 'sanctum')->getJson('/api/v1/pemohon/permohonan?status=menunggu_persetujuan,sedang_diproses');

        $response->assertStatus(200)
            ->assertJsonFragment(['nomor_surat' => 'SRT-MENUNGGU-01'])
            ->assertJsonFragment(['nomor_surat' => 'SRT-PROSES-01'])
            ->assertJsonMissing(['nomor_surat' => 'SRT-DITOLAK-02']);
    }

    public function test_pemohon_can_search_permohonan_by_keyword(): void
    {
        $pemohon = $this->getPemohonUser();

        Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => '01016-FF-11',
            'judul' => 'Pengadaan Access Point',
            'ringkasan_tujuan' => 'WiFi Lab',
            'estimasi_anggaran' => 38900000,
            'revisi_ke' => 0,
            'status' => 'diajukan',
            'created_at' => now(),
        ]);

        Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => '01017-FF-11',
            'judul' => 'Pengadaan Lisensi Perangkat Lunak',
            'ringkasan_tujuan' => 'Software',
            'estimasi_anggaran' => 112000000,
            'revisi_ke' => 0,
            'status' => 'diajukan',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($pemohon, 'sanctum')->getJson('/api/v1/pemohon/permohonan?search=Access+Point');

        $response->assertStatus(200)
            ->assertJsonFragment(['nomor_surat' => '01016-FF-11'])
            ->assertJsonMissing(['nomor_surat' => '01017-FF-11']);
    }

    public function test_pemohon_can_filter_permohonan_by_tahun_and_bulan(): void
    {
        $pemohon = $this->getPemohonUser();

        Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => '01018-THN-2025',
            'judul' => 'Pengadaan Tahun 2025',
            'ringkasan_tujuan' => 'Tahun lalu',
            'estimasi_anggaran' => 50000000,
            'revisi_ke' => 0,
            'status' => 'diajukan',
            'created_at' => '2025-05-10 10:00:00',
        ]);

        Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => '01019-BLN-05-2026',
            'judul' => 'Pengadaan Mei 2026',
            'ringkasan_tujuan' => 'Bulan Mei',
            'estimasi_anggaran' => 60000000,
            'revisi_ke' => 0,
            'status' => 'diajukan',
            'created_at' => '2026-05-15 10:00:00',
        ]);

        $resTahun = $this->actingAs($pemohon, 'sanctum')->getJson('/api/v1/pemohon/permohonan?tahun=2025');
        $resTahun->assertStatus(200)
            ->assertJsonFragment(['nomor_surat' => '01018-THN-2025'])
            ->assertJsonMissing(['nomor_surat' => '01019-BLN-05-2026']);

        $resBulan = $this->actingAs($pemohon, 'sanctum')->getJson('/api/v1/pemohon/permohonan?tahun=2026&bulan=5');
        $resBulan->assertStatus(200)
            ->assertJsonFragment(['nomor_surat' => '01019-BLN-05-2026'])
            ->assertJsonMissing(['nomor_surat' => '01018-THN-2025']);
    }

    public function test_pemohon_can_delete_own_draft_or_pending_permohonan(): void
    {
        $pemohon = $this->getPemohonUser();

        $permohonan = Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => '01099-DEL-11',
            'judul' => 'Pengadaan Mau Dihapus',
            'ringkasan_tujuan' => 'Kebutuhan uji coba delete',
            'estimasi_anggaran' => 10000000,
            'revisi_ke' => 0,
            'status' => 'diajukan',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($pemohon, 'sanctum')
            ->deleteJson("/api/v1/pemohon/permohonan/{$permohonan->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Permohonan pengadaan berhasil dihapus.',
                'data' => null,
                'status' => 200,
            ]);

        $this->assertDatabaseMissing('permohonan', ['id' => $permohonan->id]);
    }
}
