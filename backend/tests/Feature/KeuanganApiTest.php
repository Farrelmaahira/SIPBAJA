<?php

namespace Tests\Feature;

use App\Mail\SipbajaNotificationMail;
use App\Models\Dokumen;
use App\Models\JenisPengadaan;
use App\Models\Kontrak;
use App\Models\LevelPengadaan;
use App\Models\Mak;
use App\Models\MetodePengadaan;
use App\Models\Pembayaran;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Models\RencanaPembayaran;
use App\Models\StatusHistory;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KeuanganApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    private function keuanganUser(): User
    {
        return User::where('email', 'keuangan@pnj.ac.id')->firstOrFail();
    }

    private function pemohonUser(): User
    {
        return User::where('email', 'jurusan@pnj.ac.id')->firstOrFail();
    }

    private function ppkUser(): User
    {
        return User::where('email', 'ppk.blufisik@pnj.ac.id')->first()
            ?? User::where('email', 'pp@pnj.ac.id')->firstOrFail();
    }

    private function createPengadaanWithKontrak(array $overrides = []): Pengadaan
    {
        $pemohon = $this->pemohonUser();
        $ppk = $this->ppkUser();
        $unit = Unit::firstOrFail();
        $mak = Mak::firstOrFail();
        $jenis = JenisPengadaan::firstOrFail();
        $metode = MetodePengadaan::firstOrFail();
        $level = LevelPengadaan::firstOrFail();

        $permohonan = Permohonan::create([
            'unit_id' => $pemohon->unit_id ?? $unit->id,
            'created_by' => $pemohon->id,
            'nomor_surat' => $overrides['nomor_surat'] ?? '111-FFF-'.uniqid(),
            'judul' => $overrides['judul'] ?? 'Pengadaan Komputer Keuangan',
            'ringkasan_tujuan' => 'Pengadaan operasional',
            'estimasi_anggaran' => $overrides['estimasi'] ?? 100000000,
            'revisi_ke' => 0,
            'status' => 'disetujui',
        ]);

        $pMak = PermohonanMak::create([
            'permohonan_id' => $permohonan->id,
            'mak_id' => $mak->id,
            'ditentukan_oleh' => $ppk->id,
        ]);

        $pengadaan = Pengadaan::create([
            'permohonan_id' => $permohonan->id,
            'permohonan_mak_id' => $pMak->id,
            'jenis_id' => $jenis->id,
            'metode_id' => $metode->id,
            'level_id' => $level->id,
            'ppk_id' => $ppk->id,
            'nominal' => $overrides['nominal'] ?? 98500000,
            'status' => $overrides['status'] ?? 'berjalan',
        ]);

        $kontrak = Kontrak::create([
            'pengadaan_id' => $pengadaan->id,
            'tipe' => 'SPK',
            'nomor' => $overrides['nomor_kontrak'] ?? 'PGD-2027-'.$pengadaan->id,
            'tanggal' => now()->toDateString(),
            'vendor_nama' => 'PT PNJ PPBJ JAYA ABADI',
            'nominal_kontrak' => array_key_exists('nominal_kontrak', $overrides)
                ? $overrides['nominal_kontrak']
                : 98500000,
        ]);

        if (! empty($overrides['with_pembayaran'])) {
            $rencana = RencanaPembayaran::create([
                'kontrak_id' => $kontrak->id,
                'nominal_rencana' => $overrides['nominal'] ?? 98500000,
                'tanggal_jatuh_tempo' => '2027-03-18',
                'status' => $overrides['pembayaran_status'] ?? 'menunggu_keuangan',
            ]);

            Pembayaran::create([
                'rencana_pembayaran_id' => $rencana->id,
                'nominal' => $overrides['nominal'] ?? 98500000,
                'revisi_ke' => 0,
                'status' => $overrides['pembayaran_status'] ?? 'menunggu_keuangan',
            ]);
        }

        StatusHistory::create([
            'ref_type' => 'pengadaan',
            'ref_id' => $pengadaan->id,
            'status_lama' => 'draft',
            'status_baru' => $pengadaan->status,
            'actor_id' => $ppk->id,
            'created_at' => now(),
        ]);

        return $pengadaan->fresh(['Permohonan.Unit', 'Kontrak.RencanaPembayaran.Pembayaran']);
    }

    public function test_unauthenticated_cannot_access_keuangan_endpoints(): void
    {
        $this->getJson('/api/v1/keuangan/dashboard')->assertStatus(401);
        $this->getJson('/api/v1/keuangan/pengadaan')->assertStatus(401);
        $this->getJson('/api/v1/keuangan/profil')->assertStatus(401);
    }

    public function test_non_keuangan_cannot_access_keuangan_dashboard(): void
    {
        $this->actingAs($this->pemohonUser(), 'sanctum')
            ->getJson('/api/v1/keuangan/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('status', 403);
    }

    public function test_dashboard_returns_empty_when_database_is_empty(): void
    {
        $response = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson('/api/v1/keuangan/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.summary.total_menunggu_pembayaran', 0)
            ->assertJsonPath('data.pengadaan_menunggu_pembayaran', [])
            ->assertJsonStructure([
                'message',
                'data' => [
                    'summary' => ['total_menunggu_pembayaran'],
                    'pengadaan_menunggu_pembayaran',
                ],
                'status',
            ]);
    }

    public function test_dashboard_reads_real_database_records_with_int_nominals(): void
    {
        $pengadaan = $this->createPengadaanWithKontrak([
            'nominal' => 45000000,
            'with_pembayaran' => true,
        ]);

        $response = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson('/api/v1/keuangan/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.summary.total_menunggu_pembayaran', 1);

        $firstItem = $response->json('data.pengadaan_menunggu_pembayaran.0');
        $this->assertSame($pengadaan->id, $firstItem['id']);
        $this->assertIsInt($firstItem['nilai_pengajuan']);
        $this->assertSame(45000000, $firstItem['nilai_pengajuan']);
    }

    public function test_pengadaan_list_returns_empty_paginator_when_database_is_empty(): void
    {
        $response = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson('/api/v1/keuangan/pengadaan');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0)
            ->assertJsonStructure([
                'message',
                'data',
                'meta' => ['current_page', 'per_page', 'total', 'last_page', 'from', 'to'],
                'links' => ['first', 'prev', 'next', 'last'],
                'status',
            ]);
    }

    public function test_pengadaan_list_clamps_per_page_to_100(): void
    {
        $this->createPengadaanWithKontrak();

        $response = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson('/api/v1/keuangan/pengadaan?per_page=250');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('meta.per_page', 100)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_pengadaan_list_is_ordered_by_newest_created_at(): void
    {
        $newest = $this->createPengadaanWithKontrak();
        $oldest = $this->createPengadaanWithKontrak();
        $middle = $this->createPengadaanWithKontrak();

        $newest->forceFill(['created_at' => now()->subDay()])->save();
        $oldest->forceFill(['created_at' => now()->subDays(3)])->save();
        $middle->forceFill(['created_at' => now()->subDays(2)])->save();

        $response = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson('/api/v1/keuangan/pengadaan')
            ->assertStatus(200);

        $this->assertSame(
            [$newest->id, $middle->id, $oldest->id],
            array_column($response->json('data'), 'id')
        );
    }

    public function test_pengadaan_list_supports_search_and_status_filter(): void
    {
        $this->createPengadaanWithKontrak(['judul' => 'Pengadaan Laptop Asus', 'status' => 'berjalan']);
        $this->createPengadaanWithKontrak(['judul' => 'Pengadaan Meja Rapat', 'status' => 'selesai']);

        $searchRes = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson('/api/v1/keuangan/pengadaan?search=Laptop');

        $searchRes->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('meta.total', 1);
        $this->assertStringContainsString('Laptop', $searchRes->json('data.0.judul'));

        $selesaiRes = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson('/api/v1/keuangan/pengadaan?status=selesai');

        $selesaiRes->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.status', 'selesai');
    }

    public function test_pengadaan_detail_returns_404_for_missing_id(): void
    {
        $response = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson('/api/v1/keuangan/pengadaan/99999');

        $response->assertStatus(404)
            ->assertJsonPath('status', 404)
            ->assertJsonPath('data', null);
    }

    public function test_pengadaan_detail_returns_real_data_without_fake_documents_and_with_iso_dates(): void
    {
        $pengadaan = $this->createPengadaanWithKontrak([
            'estimasi' => 100000000,
            'nominal_kontrak' => 98500000,
            'with_pembayaran' => true,
        ]);

        $response = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson("/api/v1/keuangan/pengadaan/{$pengadaan->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.id', $pengadaan->id)
            ->assertJsonPath('data.dokumen_diterima', []);

        $data = $response->json('data');
        $this->assertIsInt($data['informasi_pengadaan']['nominal_estimasi']);
        $this->assertIsInt($data['informasi_pengadaan']['biaya_riil']);
        $this->assertSame(100000000, $data['informasi_pengadaan']['nominal_estimasi']);
        $this->assertSame(98500000, $data['informasi_pengadaan']['biaya_riil']);

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $data['tanggal_pengajuan']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $data['tanggal_pengingat']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $data['informasi_pengadaan']['tanggal_pengajuan']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $data['tracking_proses']['timeline'][0]['tanggal']);
    }

    public function test_store_bukti_bayar_returns_404_for_missing_pengadaan(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('Bukti.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->postJson('/api/v1/keuangan/pengadaan/99999/bukti-bayar', [
                'tanggal_pembayaran' => '2027-03-18',
                'bukti_bayar' => [$file],
            ]);

        $response->assertStatus(404)
            ->assertJsonPath('status', 404)
            ->assertJsonPath('data', null);
    }

    public function test_keuangan_can_submit_bukti_pembayaran_and_returns_201_envelope(): void
    {
        Mail::fake();
        Storage::fake('local');
        $pengadaan = $this->createPengadaanWithKontrak([
            'nominal_kontrak' => null,
            'with_pembayaran' => true,
            'pembayaran_status' => 'menunggu_keuangan',
        ]);

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $file1 = UploadedFile::fake()->create('Bukti_Transfer_001.jpg', 240, 'image/jpeg');
        $file2 = UploadedFile::fake()->create('Bukti_Transfer_002.png', 180, 'image/png');

        $response = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->postJson("/api/v1/keuangan/pengadaan/{$pengadaan->id}/bukti-bayar", [
                'tanggal_pembayaran' => $today,
                'tanggal_pembayaran_list' => [$yesterday, $today],
                'bukti_bayar' => [$file1, $file2],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 201)
            ->assertJsonPath('data.pengadaan_id', $pengadaan->id)
            ->assertJsonPath('data.pengadaan_status', 'selesai')
            ->assertJsonStructure([
                'message',
                'data' => [
                    'pengadaan_id',
                    'pengadaan_status',
                    'uploaded_files' => [
                        '*' => ['id', 'nama', 'ukuran_bytes', 'tanggal_pembayaran'],
                    ],
                ],
                'status',
            ]);

        $uploadedFile = $response->json('data.uploaded_files.0');
        $this->assertIsInt($uploadedFile['ukuran_bytes']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $uploadedFile['tanggal_pembayaran']);
        Mail::assertSent(SipbajaNotificationMail::class, fn (SipbajaNotificationMail $mail) => $mail->judul === 'Pengadaan dan Pembayaran Selesai' && $mail->hasTo('ppbj@pnj.ac.id'));
        $this->assertDatabaseHas('notifications', [
            'ref_type' => 'pengadaan',
            'ref_id' => $pengadaan->id,
            'judul' => 'Pengadaan dan Pembayaran Selesai',
        ]);

        // Verifikasi detail setelah submit berstatus selesai
        $detailRes = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson("/api/v1/keuangan/pengadaan/{$pengadaan->id}");

        $detailRes->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.status', 'selesai');
        $this->assertNotEmpty($detailRes->json('data.pembayaran.dokumen_bukti_bayar'));

        // Download real bukti bayar returns 200
        $dokumenId = $uploadedFile['id'];
        $this->actingAs($this->keuanganUser(), 'sanctum')
            ->get("/api/v1/keuangan/pengadaan/{$pengadaan->id}/dokumen/{$dokumenId}")
            ->assertStatus(200);
    }

    public function test_download_dokumen_returns_404_when_missing(): void
    {
        $pengadaan = $this->createPengadaanWithKontrak();

        $response = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson("/api/v1/keuangan/pengadaan/{$pengadaan->id}/dokumen/99999");

        $response->assertStatus(404)
            ->assertJsonPath('status', 404)
            ->assertJsonPath('message', 'Dokumen tidak ditemukan.')
            ->assertJsonPath('data', null);
    }

    public function test_download_dokumen_returns_404_when_dokumen_belongs_to_other_pengadaan(): void
    {
        $pengadaan = $this->createPengadaanWithKontrak();

        $otherDokumen = Dokumen::create([
            'ref_type' => 'pengadaan',
            'ref_id' => 999999,
            'tipe_dokumen' => 'dokumen_pengadaan',
            'versi' => 1,
            'nama_asli' => 'other.pdf',
            'nama_hash' => 'dokumen/pengadaan/other.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_bytes' => 1024,
            'uploaded_by' => $this->keuanganUser()->id,
        ]);

        $response = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson("/api/v1/keuangan/pengadaan/{$pengadaan->id}/dokumen/{$otherDokumen->id}");

        $response->assertStatus(404)
            ->assertJsonPath('status', 404)
            ->assertJsonPath('data', null);
    }

    public function test_keuangan_can_edit_existing_bukti_pembayaran(): void
    {
        Storage::fake('local');
        $pengadaan = $this->createPengadaanWithKontrak([
            'with_pembayaran' => true,
            'pembayaran_status' => 'menunggu_keuangan',
        ]);

        $tglAwal = now()->subDays(3)->toDateString();
        $tglEdit1 = now()->subDays(2)->toDateString();
        $tglEdit2 = now()->toDateString();

        $file1 = UploadedFile::fake()->create('Bukti_Lama.jpg', 150, 'image/jpeg');

        $this->actingAs($this->keuanganUser(), 'sanctum')
            ->postJson("/api/v1/keuangan/pengadaan/{$pengadaan->id}/bukti-bayar", [
                'tanggal_pembayaran' => $tglAwal,
                'bukti_bayar' => [$file1],
            ])
            ->assertStatus(201);

        $detailBefore = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson("/api/v1/keuangan/pengadaan/{$pengadaan->id}")
            ->json('data');

        $existingDoc = $detailBefore['pembayaran']['dokumen_bukti_bayar'][0];
        $this->assertStringStartsWith($tglAwal.'T', $existingDoc['tanggal_pembayaran']);

        $file2 = UploadedFile::fake()->create('Bukti_Tambahan.pdf', 120, 'application/pdf');

        $editRes = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->postJson("/api/v1/keuangan/pengadaan/{$pengadaan->id}/bukti-bayar", [
                'is_edit' => true,
                'tanggal_pembayaran' => $tglEdit2,
                'existing_items' => [
                    [
                        'id' => $existingDoc['id'],
                        'tanggal_pembayaran' => $tglEdit1,
                    ],
                ],
                'bukti_bayar' => [$file2],
                'tanggal_pembayaran_list' => [$tglEdit2],
            ]);

        $editRes->assertStatus(201)
            ->assertJsonPath('status', 201);

        $detailAfter = $this->actingAs($this->keuanganUser(), 'sanctum')
            ->getJson("/api/v1/keuangan/pengadaan/{$pengadaan->id}")
            ->json('data');

        $docs = $detailAfter['pembayaran']['dokumen_bukti_bayar'];
        $this->assertCount(2, $docs);
        $this->assertStringStartsWith($tglEdit1.'T', $docs[0]['tanggal_pembayaran']);
        $this->assertStringStartsWith($tglEdit2.'T', $docs[1]['tanggal_pembayaran']);
    }
}
