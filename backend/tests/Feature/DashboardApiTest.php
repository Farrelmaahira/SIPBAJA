<?php

namespace Tests\Feature;

use App\Models\Permohonan;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PermohonanPengadaanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    public function test_unauthenticated_user_cannot_access_dashboard_endpoints(): void
    {
        $endpoints = [
            '/api/v1/admin/dashboard',
            '/api/v1/pemohon/dashboard',
            '/api/v1/bidang-2/dashboard',
            '/api/v1/ppbj/dashboard',
            '/api/v1/perencanaan/dashboard',
            '/api/v1/pp/dashboard',
            '/api/v1/ppk/dashboard',
            '/api/v1/keuangan/dashboard',
            '/api/v1/perlengkapan/dashboard',
        ];

        foreach ($endpoints as $endpoint) {
            $response = $this->getJson($endpoint);
            $response->assertStatus(401);
        }
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::where('email', 'admin@pnj.ac.id')->firstOrFail();

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'stats',
                    'recent_users',
                ],
                'status',
            ]);

        $payload = $response->json('data');
        $this->assertCount(3, $payload['stats']);
        $this->assertEquals(User::count(), $payload['stats'][0]['value']);
        $this->assertNotEmpty($payload['recent_users']);
        $this->assertArrayHasKey('nama', $payload['recent_users'][0]);
        $this->assertArrayHasKey('email', $payload['recent_users'][0]);
        $this->assertArrayHasKey('is_active', $payload['recent_users'][0]);
        $this->assertArrayHasKey('created_at', $payload['recent_users'][0]);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $payload['recent_users'][0]['created_at']);
    }

    public function test_pemohon_can_access_pemohon_dashboard(): void
    {
        $pemohon = User::where('email', 'jurusan@pnj.ac.id')->firstOrFail();

        Permohonan::create([
            'unit_id' => $pemohon->unit_id,
            'created_by' => $pemohon->id,
            'nomor_surat' => 'DASH-PEM-001',
            'judul' => 'Pengadaan Dashboard Test',
            'ringkasan_tujuan' => 'Uji dashboard pemohon',
            'estimasi_anggaran' => 45000000,
            'revisi_ke' => 0,
            'status' => 'diajukan',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($pemohon, 'sanctum')->getJson('/api/v1/pemohon/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'ringkasan',
                    'permohonan_aktif',
                    'statistik_bulanan',
                    'statistik_tahunan',
                    'tahun_aktif',
                ],
                'status',
            ]);

        $aktif = $response->json('data.permohonan_aktif.0');
        $this->assertIsInt($aktif['estimasi_anggaran']);
        $this->assertSame(45000000, $aktif['estimasi_anggaran']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $aktif['created_at']);
    }

    public function test_bidang_2_can_access_bidang_2_dashboard(): void
    {
        $bidang2 = User::where('email', 'bidang2@pnj.ac.id')->firstOrFail();

        $response = $this->actingAs($bidang2, 'sanctum')->getJson('/api/v1/bidang-2/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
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
    }

    public function test_ppbj_can_access_ppbj_dashboard(): void
    {
        $ppbj = User::where('email', 'ppbj@pnj.ac.id')->firstOrFail();

        $response = $this->actingAs($ppbj, 'sanctum')->getJson('/api/v1/ppbj/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'stats',
                    'permohonan_masuk',
                    'pengadaan_berjalan',
                    'termin_kontrak',
                    'statistik_bulanan',
                    'statistik_tahunan',
                ],
                'status',
            ]);
    }

    public function test_perencanaan_can_access_perencanaan_dashboard(): void
    {
        $perencanaan = User::where('email', 'perencanaan@pnj.ac.id')->firstOrFail();

        Permohonan::create([
            'unit_id' => $perencanaan->unit_id ?? 1,
            'created_by' => $perencanaan->id,
            'nomor_surat' => 'DASH-PER-001',
            'judul' => 'Pengadaan Dashboard Perencanaan',
            'ringkasan_tujuan' => 'Uji dashboard perencanaan',
            'estimasi_anggaran' => 75000000,
            'revisi_ke' => 0,
            'status' => 'diajukan',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($perencanaan, 'sanctum')->getJson('/api/v1/perencanaan/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'stats' => [
                        'total',
                        'diajukan',
                        'selesai',
                        'ditolak',
                        'tambahan_bulan_ini',
                        'selesai_bulan_ini',
                    ],
                    'permohonan_terbaru',
                    'statistik_bulanan',
                    'statistik_tahunan',
                ],
                'status',
            ]);

        $terbaru = $response->json('data.permohonan_terbaru.0');
        $this->assertIsInt($terbaru['estimasi_anggaran']);
        $this->assertSame(75000000, $terbaru['estimasi_anggaran']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $terbaru['created_at']);
    }

    public function test_pp_can_access_pp_dashboard(): void
    {
        $pp = User::where('email', 'pp@pnj.ac.id')->firstOrFail();

        $response = $this->actingAs($pp, 'sanctum')->getJson('/api/v1/pp/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'stats',
                    'chart',
                    'pengadaan_perlu_review',
                    'recent_notifications',
                    'unread_notifications_count',
                ],
                'status',
            ]);
    }

    public function test_ppk_can_access_ppk_dashboard(): void
    {
        $ppk = User::where('email', 'ppk.blufisik@pnj.ac.id')->firstOrFail();

        $response = $this->actingAs($ppk, 'sanctum')->getJson('/api/v1/ppk/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'stats',
                    'pengajuan_terbaru',
                    'permohonan_terbaru',
                    'statistik_bulanan',
                    'statistik_tahunan',
                    'recent_notifications',
                    'unread_notifications_count',
                ],
                'status',
            ]);
    }

    public function test_keuangan_can_access_keuangan_dashboard(): void
    {
        $keuangan = User::where('email', 'keuangan@pnj.ac.id')->firstOrFail();

        $response = $this->actingAs($keuangan, 'sanctum')->getJson('/api/v1/keuangan/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'summary' => ['total_menunggu_pembayaran'],
                    'pengadaan_menunggu_pembayaran',
                ],
                'status',
            ]);
    }

    public function test_perlengkapan_can_access_perlengkapan_dashboard(): void
    {
        $perlengkapan = User::where('email', 'perlengkapan@pnj.ac.id')->firstOrFail();

        $response = $this->actingAs($perlengkapan, 'sanctum')->getJson('/api/v1/perlengkapan/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'summary' => ['total_pengadaan_masuk'],
                    'pengadaan_masuk',
                ],
                'status',
            ]);
    }

    public function test_pemohon_forbidden_from_admin_dashboard(): void
    {
        $pemohon = User::where('email', 'jurusan@pnj.ac.id')->firstOrFail();

        $response = $this->actingAs($pemohon, 'sanctum')->getJson('/api/v1/admin/dashboard');

        $response->assertStatus(403);
    }

    public function test_role_isolation_across_dashboards(): void
    {
        $pemohon = User::where('email', 'jurusan@pnj.ac.id')->firstOrFail();

        $otherEndpoints = [
            '/api/v1/admin/dashboard',
            '/api/v1/bidang-2/dashboard',
            '/api/v1/ppbj/dashboard',
            '/api/v1/perencanaan/dashboard',
            '/api/v1/pp/dashboard',
            '/api/v1/ppk/dashboard',
            '/api/v1/keuangan/dashboard',
            '/api/v1/perlengkapan/dashboard',
        ];

        foreach ($otherEndpoints as $endpoint) {
            $response = $this->actingAs($pemohon, 'sanctum')->getJson($endpoint);
            $response->assertStatus(403);
        }
    }

    public function test_semua_role_dashboard_selaras_dengan_role_status_mapper(): void
    {
        $this->seed(PermohonanPengadaanSeeder::class);

        // 1. Pemohon: hanya permohonan aktif unit sendiri (bukan selesai/ditolak)
        $pemohon = User::where('email', 'jurusan@pnj.ac.id')->firstOrFail();
        $pemohonRes = $this->actingAs($pemohon, 'sanctum')->getJson('/api/v1/pemohon/dashboard')->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, $pemohonRes->json('data.ringkasan.menunggu_verifikasi'));
        foreach ($pemohonRes->json('data.permohonan_aktif') as $item) {
            $this->assertContains($item['status'], ['diajukan', 'sedang_dalam_proses']);
        }

        // 2. Perencanaan: hanya permohonan yang menunggu penetapan MAK (diajukan)
        $perencanaan = User::where('email', 'perencanaan@pnj.ac.id')->firstOrFail();
        $perRes = $this->actingAs($perencanaan, 'sanctum')->getJson('/api/v1/perencanaan/dashboard')->assertStatus(200);
        $this->assertSame(1, $perRes->json('data.stats.diajukan'));
        $this->assertCount(1, $perRes->json('data.permohonan_terbaru'));
        $this->assertSame('PRM/2026/001', $perRes->json('data.permohonan_terbaru.0.nomor_surat'));

        // 3. Bidang 2: hanya permohonan membutuhkan approval & pengadaan menunggu approval pembayaran
        $bidang2 = User::where('email', 'bidang2@pnj.ac.id')->firstOrFail();
        $b2Res = $this->actingAs($bidang2, 'sanctum')->getJson('/api/v1/bidang-2/dashboard')->assertStatus(200);
        $this->assertSame(1, $b2Res->json('data.ringkasan.menunggu_verifikasi'));
        $this->assertCount(1, $b2Res->json('data.riwayat_terbaru'));
        $this->assertSame('PRM/BPMN/04B-2026', $b2Res->json('data.riwayat_terbaru.0.nomor_surat'));
        $this->assertNotEmpty($b2Res->json('data.riwayat_pengadaan_terbaru'));
        foreach ($b2Res->json('data.riwayat_pengadaan_terbaru') as $item) {
            $this->assertSame('menunggu_approval_pembayaran', $item['status']);
        }

        // 4. PPBJ: permohonan siap dipaketkan (belum ada pengadaan) & pengadaan butuh aksi PPBJ
        $ppbj = User::where('email', 'ppbj@pnj.ac.id')->firstOrFail();
        $ppbjRes = $this->actingAs($ppbj, 'sanctum')->getJson('/api/v1/ppbj/dashboard')->assertStatus(200);
        $this->assertCount(1, $ppbjRes->json('data.permohonan_masuk'));
        $this->assertSame('PRM-PPBJ-001', $ppbjRes->json('data.permohonan_masuk.0.nomor_surat'));
        $this->assertNotEmpty($ppbjRes->json('data.pengadaan_berjalan'));

        // 5. PP: hanya pengadaan level perlu_review_pp yang membutuhkan approval PP
        $pp = User::where('email', 'pp@pnj.ac.id')->firstOrFail();
        $ppRes = $this->actingAs($pp, 'sanctum')->getJson('/api/v1/pp/dashboard')->assertStatus(200);
        $this->assertSame(count($ppRes->json('data.pengadaan_perlu_review')), $ppRes->json('data.stats.menunggu') > 4 ? 4 : $ppRes->json('data.stats.menunggu'));

        // 6. PPK: hanya permohonan & pengadaan yang membutuhkan approval PPK tersebut
        $ppk = User::where('email', 'ppk.blufisik@pnj.ac.id')->firstOrFail();
        $ppkRes = $this->actingAs($ppk, 'sanctum')->getJson('/api/v1/ppk/dashboard')->assertStatus(200);
        foreach ($ppkRes->json('data.pengajuan_terbaru') as $item) {
            $this->assertContains($item['status'], ['membutuhkan_approval', 'menunggu_approval_pembayaran']);
        }

        // 7. Perlengkapan: hanya pengadaan berkontrak yang belum diterima
        $perlengkapan = User::where('email', 'perlengkapan@pnj.ac.id')->firstOrFail();
        $plRes = $this->actingAs($perlengkapan, 'sanctum')->getJson('/api/v1/perlengkapan/dashboard')->assertStatus(200);
        $this->assertSame(1, $plRes->json('data.summary.total_pengadaan_masuk'));
        $this->assertCount(1, $plRes->json('data.pengadaan_masuk'));

        // 8. Keuangan: hanya pembayaran berstatus menunggu_keuangan / siap_bayar
        $keuangan = User::where('email', 'keuangan@pnj.ac.id')->firstOrFail();
        $keuRes = $this->actingAs($keuangan, 'sanctum')->getJson('/api/v1/keuangan/dashboard')->assertStatus(200);
        $this->assertSame(7, $keuRes->json('data.summary.total_menunggu_pembayaran'));
        $this->assertCount(7, $keuRes->json('data.pengadaan_menunggu_pembayaran'));
    }
}
