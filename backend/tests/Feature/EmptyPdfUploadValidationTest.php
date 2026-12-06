<?php

namespace Tests\Feature;

use App\Models\JenisPengadaan;
use App\Models\LevelPengadaan;
use App\Models\Mak;
use App\Models\MetodePengadaan;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Models\Unit;
use App\Models\User;
use App\Rules\NonEmptyPdf;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmptyPdfUploadValidationTest extends TestCase
{
    use RefreshDatabase;

    private const EXPECTED_MESSAGE = NonEmptyPdf::ERROR_MESSAGE;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
        Storage::fake('local');
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function emptyPdf(string $name = 'kosong.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 0, 'application/pdf');
    }

    private function createPermohonanAndPengadaan(): array
    {
        $pemohon = $this->user('jurusan@pnj.ac.id');
        $ppk = $this->user('ppk.blufisik@pnj.ac.id');
        $unit = Unit::firstOrFail();
        $mak = Mak::firstOrFail();
        $jenis = JenisPengadaan::firstOrFail();
        $metode = MetodePengadaan::firstOrFail();
        $level = LevelPengadaan::firstOrFail();

        $permohonan = Permohonan::create([
            'nomor_surat' => 'SRT-TEST-001',
            'judul' => 'Pengadaan Uji Validasi PDF',
            'ringkasan_tujuan' => 'Pengujian validasi PDF 0 bytes',
            'estimasi_anggaran' => 10000000,
            'revisi_ke' => 0,
            'status' => 'diajukan',
            'created_by' => $pemohon->id,
            'unit_id' => $pemohon->unit_id ?? $unit->id,
        ]);

        $permohonanMak = PermohonanMak::create([
            'permohonan_id' => $permohonan->id,
            'mak_id' => $mak->id,
            'ditentukan_oleh' => $ppk->id,
        ]);

        $pengadaan = Pengadaan::create([
            'permohonan_id' => $permohonan->id,
            'permohonan_mak_id' => $permohonanMak->id,
            'jenis_id' => $jenis->id,
            'metode_id' => $metode->id,
            'level_id' => $level->id,
            'nominal' => 10000000,
            'status' => 'draft',
            'ppk_id' => $ppk->id,
        ]);

        return [$permohonan, $permohonanMak, $pengadaan];
    }

    public function test_pemohon_store_and_revisi_reject_empty_pdf(): void
    {
        $pemohon = $this->user('jurusan@pnj.ac.id');
        [$permohonan] = $this->createPermohonanAndPengadaan();

        $storeResponse = $this->actingAs($pemohon, 'sanctum')->postJson('/api/v1/pemohon/permohonan', [
            'judul' => 'Permohonan PDF Kosong',
            'estimasi_anggaran' => 5000000,
            'file_dokumen' => $this->emptyPdf(),
        ]);

        $storeResponse->assertStatus(422)
            ->assertJsonPath('data.errors.file_dokumen.0', self::EXPECTED_MESSAGE);

        $revisiResponse = $this->actingAs($pemohon, 'sanctum')->postJson("/api/v1/pemohon/permohonan/{$permohonan->id}/revisi", [
            'judul' => 'Revisi PDF Kosong',
            'estimasi_anggaran' => 5000000,
            'file_dokumen' => $this->emptyPdf(),
        ]);

        $revisiResponse->assertStatus(422)
            ->assertJsonPath('data.errors.file_dokumen.0', self::EXPECTED_MESSAGE);
    }

    public function test_perencanaan_rkakl_store_and_ganti_reject_empty_pdf(): void
    {
        $perencanaan = $this->user('perencanaan@pnj.ac.id');

        $storeResponse = $this->actingAs($perencanaan, 'sanctum')->postJson('/api/v1/perencanaan/rkakl', [
            'tahun_anggaran' => '2026',
            'berkas' => $this->emptyPdf('rkakl.pdf'),
        ]);

        $storeResponse->assertStatus(422)
            ->assertJsonPath('data.errors.berkas.0', self::EXPECTED_MESSAGE);

        $validStore = $this->actingAs($perencanaan, 'sanctum')->postJson('/api/v1/perencanaan/rkakl', [
            'tahun_anggaran' => '2026',
            'berkas' => UploadedFile::fake()->create('rkakl_lama.pdf', 20, 'application/pdf'),
        ]);
        $validStore->assertStatus(201);
        $dokumenId = $validStore->json('data.id');

        $gantiResponse = $this->actingAs($perencanaan, 'sanctum')->postJson("/api/v1/perencanaan/rkakl/{$dokumenId}/ganti", [
            'file' => $this->emptyPdf('rkakl_baru.pdf'),
        ]);

        $gantiResponse->assertStatus(422)
            ->assertJsonPath('data.errors.file.0', self::EXPECTED_MESSAGE);
    }

    public function test_bidang2_approve_permohonan_and_pembayaran_reject_empty_pdf(): void
    {
        $bidang2 = $this->user('bidang2@pnj.ac.id');
        [$permohonan, , $pengadaan] = $this->createPermohonanAndPengadaan();

        $permohonanRes = $this->actingAs($bidang2, 'sanctum')->postJson("/api/v1/bidang-2/pengajuan/{$permohonan->id}/approve", [
            'file_memo' => $this->emptyPdf('memo_b2.pdf'),
        ]);

        $permohonanRes->assertStatus(422)
            ->assertJsonPath('data.errors.file_memo.0', self::EXPECTED_MESSAGE);

        $pembayaranRes = $this->actingAs($bidang2, 'sanctum')->postJson("/api/v1/bidang-2/pengadaan/{$pengadaan->id}/pembayaran/approve", [
            'memo' => $this->emptyPdf('memo_bayar_b2.pdf'),
        ]);

        $pembayaranRes->assertStatus(422)
            ->assertJsonPath('data.errors.memo.0', self::EXPECTED_MESSAGE);
    }

    public function test_ppk_approve_permohonan_and_pembayaran_reject_empty_pdf(): void
    {
        $ppk = $this->user('ppk.blufisik@pnj.ac.id');
        [$permohonan, , $pengadaan] = $this->createPermohonanAndPengadaan();

        $permohonanRes = $this->actingAs($ppk, 'sanctum')->postJson("/api/v1/ppk/permohonan/{$permohonan->id}/approve", [
            'memo' => $this->emptyPdf('memo_ppk.pdf'),
        ]);

        $permohonanRes->assertStatus(422)
            ->assertJsonPath('data.errors.memo.0', self::EXPECTED_MESSAGE);

        $pembayaranRes = $this->actingAs($ppk, 'sanctum')->postJson("/api/v1/ppk/pengajuan/{$pengadaan->id}/pembayaran/approve", [
            'memo' => $this->emptyPdf('memo_bayar_ppk.pdf'),
        ]);

        $pembayaranRes->assertStatus(422)
            ->assertJsonPath('data.errors.memo.0', self::EXPECTED_MESSAGE);
    }

    public function test_ppbj_uploads_reject_empty_pdf(): void
    {
        $ppbj = $this->user('ppbj@pnj.ac.id');
        [$permohonan, $permohonanMak, $pengadaan] = $this->createPermohonanAndPengadaan();

        $draftRes = $this->actingAs($ppbj, 'sanctum')->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
            'items' => [
                [
                    'permohonan_mak_id' => $permohonanMak->id,
                    'jenis_id' => $pengadaan->jenis_id,
                    'metode_id' => $pengadaan->metode_id,
                    'level_id' => $pengadaan->level_id,
                    'dokumen' => $this->emptyPdf('draft.pdf'),
                ],
            ],
        ]);

        $draftRes->assertStatus(422)
            ->assertJsonPath('data.errors', fn (array $errors): bool => ($errors['items.0.dokumen'][0] ?? null) === self::EXPECTED_MESSAGE);

        $klasifikasiRes = $this->actingAs($ppbj, 'sanctum')->postJson("/api/v1/ppbj/pengadaan/{$pengadaan->id}", [
            '_method' => 'PUT',
            'permohonan_mak_id' => $permohonanMak->id,
            'jenis_id' => $pengadaan->jenis_id,
            'metode_id' => $pengadaan->metode_id,
            'level_id' => $pengadaan->level_id,
            'dokumen' => $this->emptyPdf('klasifikasi.pdf'),
        ]);

        $klasifikasiRes->assertStatus(422)
            ->assertJsonPath('data.errors.dokumen.0', self::EXPECTED_MESSAGE);

        $kontrakRes = $this->actingAs($ppbj, 'sanctum')->postJson("/api/v1/ppbj/pengadaan/{$pengadaan->id}/kontrak", [
            'vendor_nama' => 'PT Vendor Uji',
            'nominal_kontrak' => 5000000,
            'tanggal_reminder' => now()->addDay()->toDateString(),
            'dokumen_spk' => $this->emptyPdf('spk.pdf'),
        ]);

        $kontrakRes->assertStatus(422)
            ->assertJsonPath('data.errors.dokumen_spk.0', self::EXPECTED_MESSAGE);

        $tagihanRes = $this->actingAs($ppbj, 'sanctum')->postJson("/api/v1/ppbj/pengadaan/{$pengadaan->id}/dokumen-tagihan", [
            'dokumen_tagihan' => $this->emptyPdf('tagihan.pdf'),
        ]);

        $tagihanRes->assertStatus(422)
            ->assertJsonPath('data.errors.dokumen_tagihan.0', self::EXPECTED_MESSAGE);

        $legalitasRes = $this->actingAs($ppbj, 'sanctum')->postJson("/api/v1/ppbj/pengadaan/{$pengadaan->id}/legalitas-vendor", [
            'dokumen_legalitas' => $this->emptyPdf('legalitas.pdf'),
        ]);

        $legalitasRes->assertStatus(422)
            ->assertJsonPath('data.errors.dokumen_legalitas.0', self::EXPECTED_MESSAGE);
    }

    public function test_perlengkapan_and_keuangan_uploads_reject_empty_pdf(): void
    {
        $perlengkapan = $this->user('perlengkapan@pnj.ac.id');
        $keuangan = $this->user('keuangan@pnj.ac.id');
        [, , $pengadaan] = $this->createPermohonanAndPengadaan();

        $perlengkapanRes = $this->actingAs($perlengkapan, 'sanctum')->postJson("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}/penerimaan", [
            'dokumen_barang' => [$this->emptyPdf('bast.pdf')],
            'dokumentasi_foto' => [UploadedFile::fake()->image('foto.jpg')],
        ]);

        $perlengkapanRes->assertStatus(422)
            ->assertJsonPath('data.errors', fn (array $errors): bool => ($errors['dokumen_barang.0'][0] ?? null) === self::EXPECTED_MESSAGE);

        $keuanganRes = $this->actingAs($keuangan, 'sanctum')->postJson("/api/v1/keuangan/pengadaan/{$pengadaan->id}/bukti-bayar", [
            'tanggal_pembayaran' => now()->toDateString(),
            'bukti_bayar' => [$this->emptyPdf('bukti.pdf')],
        ]);

        $keuanganRes->assertStatus(422)
            ->assertJsonPath('data.errors', fn (array $errors): bool => ($errors['bukti_bayar.0'][0] ?? null) === self::EXPECTED_MESSAGE);
    }

    public function test_non_empty_pdf_passes_and_empty_non_pdf_uses_mimes_message(): void
    {
        $pemohon = $this->user('jurusan@pnj.ac.id');

        $validRes = $this->actingAs($pemohon, 'sanctum')->postJson('/api/v1/pemohon/permohonan', [
            'judul' => 'Permohonan PDF Valid',
            'estimasi_anggaran' => 5000000,
            'file_dokumen' => UploadedFile::fake()->create('valid.pdf', 10, 'application/pdf'),
        ]);

        $validRes->assertStatus(201);

        $emptyImageRes = $this->actingAs($pemohon, 'sanctum')->postJson('/api/v1/pemohon/permohonan', [
            'judul' => 'Permohonan Gambar Kosong',
            'estimasi_anggaran' => 5000000,
            'file_dokumen' => UploadedFile::fake()->create('kosong.jpg', 0, 'image/jpeg'),
        ]);

        $emptyImageRes->assertStatus(422)
            ->assertJsonPath('data.errors.file_dokumen.0', 'Surat permohonan harus berformat PDF (.pdf).');
    }
}
