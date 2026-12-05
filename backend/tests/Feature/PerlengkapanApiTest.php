<?php

namespace Tests\Feature;

use App\Mail\SipbajaNotificationMail;
use App\Models\Dokumen;
use App\Models\JenisPengadaan;
use App\Models\Kontrak;
use App\Models\LevelPengadaan;
use App\Models\Mak;
use App\Models\MetodePengadaan;
use App\Models\PenerimaanBarang;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerlengkapanApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    private function perlengkapanUser(): User
    {
        return User::where('email', 'perlengkapan@pnj.ac.id')->firstOrFail();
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

    private function createPengadaan(array $overrides = []): Pengadaan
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
            'judul' => $overrides['judul'] ?? 'Pengadaan Komputer Lab',
            'ringkasan_tujuan' => 'Pengadaan operasional',
            'estimasi_anggaran' => $overrides['nominal'] ?? 150000000,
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
            'nominal' => $overrides['nominal'] ?? 150000000,
            'status' => $overrides['status'] ?? 'berjalan',
        ]);

        Kontrak::create([
            'pengadaan_id' => $pengadaan->id,
            'tipe' => 'SPK',
            'nomor' => $overrides['nomor_kontrak'] ?? '01010-FF-'.$pengadaan->id,
            'tanggal' => now()->toDateString(),
            'vendor_nama' => 'PT PNJ Vendor Jaya',
            'nominal_kontrak' => $overrides['nominal'] ?? 150000000,
        ]);

        return $pengadaan->fresh(['Permohonan.Unit', 'Kontrak']);
    }

    public function test_unauthenticated_cannot_access_perlengkapan_endpoints(): void
    {
        $this->getJson('/api/v1/perlengkapan/dashboard')->assertStatus(401);
        $this->getJson('/api/v1/perlengkapan/pengadaan')->assertStatus(401);
    }

    public function test_non_perlengkapan_cannot_access_perlengkapan_endpoints(): void
    {
        $this->actingAs($this->pemohonUser(), 'sanctum')
            ->getJson('/api/v1/perlengkapan/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('status', 403);
    }

    public function test_dashboard_returns_empty_when_database_is_empty(): void
    {
        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->getJson('/api/v1/perlengkapan/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.summary.total_pengadaan_masuk', 0)
            ->assertJsonPath('data.pengadaan_masuk', [])
            ->assertJsonStructure([
                'message',
                'data' => ['summary' => ['total_pengadaan_masuk'], 'pengadaan_masuk'],
                'status',
            ]);
    }

    public function test_dashboard_returns_real_database_records_with_int_nominals(): void
    {
        $pengadaan = $this->createPengadaan(['nominal' => 185000000, 'judul' => 'Pengadaan Server Baru']);

        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->getJson('/api/v1/perlengkapan/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.summary.total_pengadaan_masuk', 1);

        $item = $response->json('data.pengadaan_masuk.0');
        $this->assertSame($pengadaan->id, $item['id']);
        $this->assertSame('Pengadaan Server Baru', $item['judul']);
        $this->assertIsInt($item['nilai_pengajuan']);
        $this->assertSame(185000000, $item['nilai_pengajuan']);
    }

    public function test_pengadaan_list_returns_empty_paginator_when_database_is_empty(): void
    {
        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->getJson('/api/v1/perlengkapan/pengadaan');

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
        $this->createPengadaan();

        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->getJson('/api/v1/perlengkapan/pengadaan?per_page=999');

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('meta.per_page', 100)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_pengadaan_detail_returns_404_for_missing_id(): void
    {
        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->getJson('/api/v1/perlengkapan/pengadaan/99999');

        $response->assertStatus(404)
            ->assertJsonPath('status', 404)
            ->assertJsonPath('data', null);
    }

    public function test_pengadaan_detail_returns_real_data_without_mock_documents_and_with_iso_dates(): void
    {
        $pengadaan = $this->createPengadaan(['nominal' => 98500000]);

        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->getJson("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.id', $pengadaan->id)
            ->assertJsonPath('data.vendor.dokumen', [])
            ->assertJsonPath('data.penerimaan', null);

        $data = $response->json('data');
        $this->assertIsInt($data['nominal']);
        $this->assertIsInt($data['nominal_kontrak']);
        $this->assertSame(98500000, $data['nominal']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $data['tanggal_pengajuan']);
    }

    public function test_store_penerimaan_returns_404_for_missing_pengadaan(): void
    {
        Storage::fake('local');

        $bastFile = UploadedFile::fake()->create('BAST.pdf', 500, 'application/pdf');
        $fotoFile = UploadedFile::fake()->image('foto_barang.jpg');

        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->postJson('/api/v1/perlengkapan/pengadaan/99999/penerimaan', [
                'tanggal_terima' => '2027-03-12',
                'dokumen_barang' => [$bastFile],
                'dokumentasi_foto' => [$fotoFile],
            ]);

        $response->assertStatus(404)
            ->assertJsonPath('status', 404)
            ->assertJsonPath('data', null);
    }

    public function test_store_penerimaan_fails_without_dokumentasi_foto(): void
    {
        Storage::fake('local');

        $pengadaan = $this->createPengadaan(['status' => 'berjalan']);
        $bastFile = UploadedFile::fake()->create('BAST.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->postJson("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}/penerimaan", [
                'tanggal_terima' => '2027-03-12',
                'dokumen_barang' => [$bastFile],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dokumentasi_foto'], 'data.errors');
    }

    public function test_perlengkapan_can_store_penerimaan_barang_and_download_real_document(): void
    {
        Mail::fake();
        Storage::fake('local');
        $pengadaan = $this->createPengadaan();

        $bastFile = UploadedFile::fake()->create('Berita_Acara_Serah_Terima.pdf', 500, 'application/pdf');
        $fotoFile = UploadedFile::fake()->image('dokumentasi_barang.jpg', 640, 480);

        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->postJson("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}/penerimaan", [
                'tanggal_terima' => '2027-03-12',
                'dokumen_barang' => [$bastFile],
                'dokumentasi_foto' => [$fotoFile],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 201)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'penerimaan_id',
                    'dokumen_barang',
                    'dokumentasi_foto',
                ],
                'status',
            ]);

        $dokumenId = $response->json('data.dokumen_barang.0.id');
        $this->assertIsInt($response->json('data.dokumen_barang.0.ukuran_bytes'));
        Mail::assertSent(SipbajaNotificationMail::class, fn (SipbajaNotificationMail $mail) => $mail->judul === 'Penerimaan Barang Dicatat' && $mail->hasTo('ppbj@pnj.ac.id'));
        $this->assertDatabaseHas('notifications', [
            'ref_type' => 'pengadaan',
            'ref_id' => $pengadaan->id,
            'judul' => 'Penerimaan Barang Dicatat',
        ]);

        // Detail berubah menjadi status selesai & penerimaan terisi dengan tanggal ISO 8601
        $detailRes = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->getJson("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}");

        $detailRes->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.status', 'selesai')
            ->assertJsonPath('data.status_label', 'Selesai');

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', (string) $detailRes->json('data.penerimaan.tanggal_terima'));
        $this->assertNotEmpty($detailRes->json('data.penerimaan.dokumen_barang'));
        $this->assertNotEmpty($detailRes->json('data.penerimaan.dokumentasi_foto'));

        // Download real document returns 200
        $downloadRes = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->get("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}/dokumen/{$dokumenId}");
        $downloadRes->assertStatus(200);
    }

    public function test_download_dokumen_returns_404_when_missing(): void
    {
        $pengadaan = $this->createPengadaan();

        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->getJson("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}/dokumen/99999");

        $response->assertStatus(404)
            ->assertJsonPath('status', 404)
            ->assertJsonPath('message', 'Dokumen tidak ditemukan.')
            ->assertJsonPath('data', null);
    }

    public function test_download_dokumen_returns_404_when_dokumen_belongs_to_other_pengadaan(): void
    {
        $pengadaan = $this->createPengadaan();

        $otherDokumen = Dokumen::create([
            'ref_type' => 'penerimaan_barang',
            'ref_id' => 999999,
            'tipe_dokumen' => 'bast',
            'versi' => 1,
            'nama_asli' => 'other.pdf',
            'nama_hash' => 'dokumen/penerimaan/other.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_bytes' => 1024,
            'uploaded_by' => $this->perlengkapanUser()->id,
        ]);

        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->getJson("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}/dokumen/{$otherDokumen->id}");

        $response->assertStatus(404)
            ->assertJsonPath('status', 404)
            ->assertJsonPath('data', null);
    }

    public function test_completed_pengadaan_does_not_inject_fake_bast_or_foto_when_none_uploaded(): void
    {
        $pengadaan = $this->createPengadaan(['status' => 'barang_diterima']);
        PenerimaanBarang::create([
            'pengadaan_id' => $pengadaan->id,
            'tanggal_terima' => '2027-03-15',
            'diterima_oleh' => $this->perlengkapanUser()->id,
        ]);

        $response = $this->actingAs($this->perlengkapanUser(), 'sanctum')
            ->getJson("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('data.status', 'selesai')
            ->assertJsonPath('data.penerimaan.dokumen_barang', [])
            ->assertJsonPath('data.penerimaan.dokumentasi_foto', []);
    }
}
