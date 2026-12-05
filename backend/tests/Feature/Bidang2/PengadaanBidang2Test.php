<?php

namespace Tests\Feature\Bidang2;

use App\Models\Dokumen;
use App\Models\JenisPengadaan;
use App\Models\Kontrak;
use App\Models\LevelPengadaan;
use App\Models\Mak;
use App\Models\MetodePengadaan;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengadaanBidang2Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    private function getBidang2User(): User
    {
        return User::where('email', 'bidang2@pnj.ac.id')->firstOrFail();
    }

    private function createPengadaan(string $judul, string $status, int $nominal, ?string $nomorSurat = null): Pengadaan
    {
        $pemohon = User::where('email', 'jurusan@pnj.ac.id')->firstOrFail();
        $perencanaan = User::where('email', 'perencanaan@pnj.ac.id')->firstOrFail();
        $ppk = User::where('email', 'ppk.blufisik@pnj.ac.id')->firstOrFail();
        $unit = Unit::firstOrCreate(['nama' => 'Teknik Informatika']);

        $permohonan = Permohonan::create([
            'unit_id' => $unit->id,
            'created_by' => $pemohon->id,
            'nomor_surat' => $nomorSurat ?? 'SRT-'.uniqid(),
            'judul' => $judul,
            'ringkasan_tujuan' => 'Kebutuhan pengadaan',
            'estimasi_anggaran' => $nominal,
            'status' => 'disetujui',
        ]);

        $mak = Mak::firstOrFail();
        $pm = PermohonanMak::create([
            'permohonan_id' => $permohonan->id,
            'mak_id' => $mak->id,
            'nominal' => $nominal,
            'ditentukan_oleh' => $perencanaan->id,
        ]);

        $jenis = JenisPengadaan::firstOrFail();
        $metode = MetodePengadaan::firstOrFail();
        $level = LevelPengadaan::firstOrFail();

        $pengadaan = Pengadaan::create([
            'permohonan_id' => $permohonan->id,
            'permohonan_mak_id' => $pm->id,
            'jenis_id' => $jenis->id,
            'metode_id' => $metode->id,
            'level_id' => $level->id,
            'ppk_id' => $ppk->id,
            'status' => $status,
            'created_at' => now(),
        ]);

        Kontrak::create([
            'pengadaan_id' => $pengadaan->id,
            'tipe' => 'spk',
            'nomor' => 'SPK-'.uniqid(),
            'tanggal' => now(),
            'vendor_nama' => 'PT Vendor Maju',
            'nominal_kontrak' => $nominal,
            'tanggal_jatuh_tempo' => now()->addDays(14),
            'status' => 'aktif',
        ]);

        return $pengadaan;
    }

    public function test_bidang2_pengajuan_index_returns_paginated_envelope(): void
    {
        $bidang2 = $this->getBidang2User();
        $this->createPengadaan('Pengadaan Router Lab', 'review_pembayaran', 50000000, 'SRT-PGJ-01');

        $response = $this->actingAs($bidang2, 'sanctum')->getJson('/api/v1/bidang-2/pengajuan?per_page=5');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => ['id', 'nomor_surat', 'judul', 'unit_nama', 'estimasi_anggaran', 'status', 'status_label', 'created_at'],
                ],
                'meta' => ['current_page', 'per_page', 'total', 'last_page', 'from', 'to'],
                'links' => ['first', 'prev', 'next', 'last'],
                'filters' => ['status', 'search'],
                'status',
            ]);

        $first = $response->json('data.0');
        $this->assertIsInt($first['estimasi_anggaran']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $first['created_at']);
    }

    public function test_bidang2_pengadaan_index_supports_server_side_filter_search_and_pagination(): void
    {
        $bidang2 = $this->getBidang2User();

        $this->createPengadaan('Pengadaan Server AI', 'review_pembayaran', 120000000, 'SRT-AI-001');
        $this->createPengadaan('Pengadaan Meja Kantor', 'ditolak', 15000000, 'SRT-MEJA-002');
        $this->createPengadaan('Pengadaan Switch Core', 'pelaksanaan', 45000000, 'SRT-SW-003');

        // Filter by status=menunggu_approval_pembayaran & search & per_page
        $res = $this->actingAs($bidang2, 'sanctum')
            ->getJson('/api/v1/bidang-2/pengadaan?status=menunggu_approval_pembayaran&search=Server&per_page=150');

        $res->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('meta.per_page', 100)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.judul', 'Pengadaan Server AI')
            ->assertJsonPath('data.0.status', 'menunggu_approval_pembayaran')
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => ['id', 'nomor_pengadaan', 'nomor_permohonan', 'judul', 'unit_nama', 'nominal', 'status', 'status_label', 'created_at'],
                ],
                'meta' => ['current_page', 'per_page', 'total', 'last_page', 'from', 'to'],
                'links' => ['first', 'prev', 'next', 'last'],
                'filters',
                'status',
            ]);

        $this->assertIsInt($res->json('data.0.nominal'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $res->json('data.0.created_at'));

        // Filter by statuses[]=ditolak&statuses[]=diproses
        $resMulti = $this->actingAs($bidang2, 'sanctum')
            ->getJson('/api/v1/bidang-2/pengadaan?statuses[]=ditolak&statuses[]=diproses');

        $resMulti->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('meta.total', 2);

        // Search via ?q=
        $resQ = $this->actingAs($bidang2, 'sanctum')
            ->getJson('/api/v1/bidang-2/pengadaan?q=Switch');

        $resQ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.judul', 'Pengadaan Switch Core');
    }

    public function test_bidang2_pengadaan_show_returns_standardized_envelope_with_int_nominals(): void
    {
        $bidang2 = $this->getBidang2User();
        $pengadaan = $this->createPengadaan('Pengadaan Proyektor', 'review_pembayaran', 30000000, 'SRT-PRJ-01');

        $res = $this->actingAs($bidang2, 'sanctum')
            ->getJson("/api/v1/bidang-2/pengadaan/{$pengadaan->id}");

        $res->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'pengadaan',
                    'dokumen_permohonan',
                    'dokumen_pengadaan',
                    'memo_permohonan',
                    'mak_list',
                    'tracking',
                ],
                'status',
            ]);

        $this->assertIsInt($res->json('data.pengadaan.permohonan.estimasi_anggaran'));
        $this->assertIsInt($res->json('data.pengadaan.kontrak.nominal_kontrak'));
    }

    public function test_bidang2_rkakl_returns_standardized_envelope_with_iso_dates(): void
    {
        $bidang2 = $this->getBidang2User();
        $perencanaan = User::where('email', 'perencanaan@pnj.ac.id')->firstOrFail();

        Dokumen::create([
            'ref_type' => 'rkakl',
            'ref_id' => 1,
            'tipe_dokumen' => 'rkakl',
            'versi' => 2,
            'nama_asli' => 'RKAKL_v2.pdf',
            'nama_hash' => 'hash_rkakl_v2.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_bytes' => 1024000,
            'uploaded_by' => $perencanaan->id,
        ]);

        Dokumen::create([
            'ref_type' => 'rkakl',
            'ref_id' => 1,
            'tipe_dokumen' => 'rkakl',
            'versi' => 1,
            'nama_asli' => 'RKAKL_v1.pdf',
            'nama_hash' => 'hash_rkakl_v1.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_bytes' => 1024000,
            'uploaded_by' => $perencanaan->id,
        ]);

        $res = $this->actingAs($bidang2, 'sanctum')->getJson('/api/v1/bidang-2/rkakl');

        $res->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'active_doc' => ['id', 'nama_asli', 'versi', 'created_at', 'updated_at', 'download_url', 'view_url'],
                    'history',
                ],
                'status',
            ]);

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $res->json('data.active_doc.created_at'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $res->json('data.history.0.created_at'));
    }

    public function test_bidang2_pengadaan_selesai_dibayar_maps_to_selesai_and_filters_correctly(): void
    {
        $bidang2 = $this->getBidang2User();
        $this->createPengadaan('Pengadaan Selesai Bayar', 'selesai', 50000000, 'SRT-SLS-01');
        $this->createPengadaan('Pengadaan Masih Proses', 'pembayaran', 25000000, 'SRT-PRS-01');

        $resSelesai = $this->actingAs($bidang2, 'sanctum')
            ->getJson('/api/v1/bidang-2/pengadaan?status=selesai');

        $resSelesai->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.judul', 'Pengadaan Selesai Bayar')
            ->assertJsonPath('data.0.status', 'selesai')
            ->assertJsonPath('data.0.status_label', 'Selesai');

        $resDiproses = $this->actingAs($bidang2, 'sanctum')
            ->getJson('/api/v1/bidang-2/pengadaan?status=diproses');

        $resDiproses->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.judul', 'Pengadaan Masih Proses');
    }
}
