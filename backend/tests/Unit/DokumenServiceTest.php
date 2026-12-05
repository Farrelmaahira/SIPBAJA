<?php

namespace Tests\Unit;

use App\Models\Dokumen;
use App\Models\JenisPengadaan;
use App\Models\LevelPengadaan;
use App\Models\Mak;
use App\Models\MetodePengadaan;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Models\Unit;
use App\Models\User;
use App\Services\DokumenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DokumenServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_format_bytes_and_resolve_dokumen_label(): void
    {
        $service = app(DokumenService::class);

        $this->assertSame('0 B', $service->formatBytes(0));
        $this->assertSame('512 B', $service->formatBytes(512));
        $this->assertSame('2 KB', $service->formatBytes(2048));
        $this->assertSame('1.5 MB', $service->formatBytes(1572864));

        $this->assertSame('Surat Kontrak', $service->resolveDokumenLabel('surat_kontrak'));
        $this->assertSame('SPK', $service->resolveDokumenLabel('spk'));
        $this->assertSame('Invoice', $service->resolveDokumenLabel(null, '09_Invoice_Vendor.pdf'));
    }

    public function test_resolve_pengadaan_dokumen_finds_public_and_rejects_unrelated(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('dokumen_pengadaan/abc.pdf', 'pdf-bytes');

        $this->seed();
        $user = User::firstOrFail();
        $unit = Unit::firstOrFail();
        $jenis = JenisPengadaan::firstOrFail();
        $metode = MetodePengadaan::firstOrFail();
        $level = LevelPengadaan::firstOrFail();
        $permohonan = Permohonan::create([
            'unit_id' => $unit->id,
            'created_by' => $user->id,
            'nomor_surat' => 'SRT-UNIT-001',
            'judul' => 'Pengadaan Test Unit',
            'ringkasan_tujuan' => 'Tujuan test unit',
            'estimasi_anggaran' => 10000000,
            'status' => 'disetujui',
        ]);
        $mak = Mak::firstOrFail();
        $pm = PermohonanMak::create([
            'permohonan_id' => $permohonan->id,
            'mak_id' => $mak->id,
            'nominal' => 10000000,
            'ditentukan_oleh' => $user->id,
        ]);
        $pengadaan = Pengadaan::create([
            'permohonan_id' => $permohonan->id,
            'permohonan_mak_id' => $pm->id,
            'jenis_id' => $jenis->id,
            'metode_id' => $metode->id,
            'level_id' => $level->id,
            'ppk_id' => $user->id,
            'status' => 'berjalan',
        ]);
        $doc = Dokumen::create([
            'ref_type' => 'pengadaan',
            'ref_id' => $pengadaan->id,
            'tipe_dokumen' => 'dokumen_pengadaan',
            'versi' => 1,
            'nama_asli' => 'pengadaan.pdf',
            'nama_hash' => 'abc.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_bytes' => 9,
            'uploaded_by' => 1,
        ]);

        $service = app(DokumenService::class);
        $resolved = $service->resolvePengadaanDokumen($pengadaan->id, $doc->id);

        $this->assertTrue($resolved['found']);
        $this->assertSame('public', $resolved['disk']);
        $this->assertSame('dokumen_pengadaan/abc.pdf', $resolved['path']);

        $blockedByRef = $service->resolvePengadaanDokumen($pengadaan->id, $doc->id, ['permohonan']);
        $this->assertFalse($blockedByRef['found']);

        $nonNumeric = $service->resolvePengadaanDokumen('invalid', $doc->id);
        $this->assertFalse($nonNumeric['found']);
    }
}
