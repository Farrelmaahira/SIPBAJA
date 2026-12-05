<?php

namespace Tests\Unit;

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
use App\Services\PembayaranService;
use App\Services\PengadaanQueryService;
use App\Services\PengadaanService;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengadaanServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_service_formats_profil_user_with_role_and_unit(): void
    {
        $this->seed();
        $user = User::firstOrFail();

        $formatted = app(UserService::class)->formatProfilUser($user);

        $this->assertSame($user->id, $formatted['id']);
        $this->assertSame($user->nama, $formatted['nama']);
        $this->assertArrayHasKey('role', $formatted);
        $this->assertArrayHasKey('unit', $formatted);
    }

    public function test_pembayaran_service_can_edit_kontrak_and_pengadaan_tracking(): void
    {
        $this->seed();
        $user = User::firstOrFail();
        $unit = Unit::firstOrFail();
        $mak = Mak::firstOrFail();

        $permohonan = Permohonan::create([
            'unit_id' => $unit->id,
            'created_by' => $user->id,
            'nomor_surat' => 'SRT-UNIT-PGD',
            'judul' => 'Uji Tracking Pengadaan',
            'ringkasan_tujuan' => 'Tujuan uji',
            'estimasi_anggaran' => 20000000,
            'status' => 'disetujui',
        ]);

        $pm = PermohonanMak::create([
            'permohonan_id' => $permohonan->id,
            'mak_id' => $mak->id,
            'nominal' => 20000000,
            'ditentukan_oleh' => $user->id,
        ]);

        $pengadaan = Pengadaan::create([
            'permohonan_id' => $permohonan->id,
            'permohonan_mak_id' => $pm->id,
            'jenis_id' => JenisPengadaan::firstOrFail()->id,
            'metode_id' => MetodePengadaan::firstOrFail()->id,
            'level_id' => LevelPengadaan::firstOrFail()->id,
            'ppk_id' => $user->id,
            'status' => 'disetujui',
        ]);

        $pembayaranService = app(PembayaranService::class);
        $this->assertTrue($pembayaranService->canEditKontrak($pengadaan));

        Kontrak::create([
            'pengadaan_id' => $pengadaan->id,
            'tipe' => 'SPK',
            'nomor' => 'SPK-01',
            'tanggal' => now()->toDateString(),
            'vendor_nama' => 'PT Uji',
            'nominal_kontrak' => 20000000,
        ]);
        $pengadaan->status = 'barang_diterima';
        $pengadaan->save();

        $this->assertFalse($pembayaranService->canEditKontrak($pengadaan->fresh()));

        $tracking = app(PengadaanService::class)->buildTrackingData($pengadaan);
        $this->assertCount(5, $tracking['stepper']);
        $this->assertNotEmpty($tracking['timeline']);

        $detail = app(PengadaanQueryService::class)->getDetailPengadaanPpbj($pengadaan->id);
        $this->assertSame($pengadaan->id, $detail->id);
    }
}
