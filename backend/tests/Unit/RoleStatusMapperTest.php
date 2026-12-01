<?php

namespace Tests\Unit;

use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Support\RoleStatusMapper;
use PHPUnit\Framework\TestCase;

class RoleStatusMapperTest extends TestCase
{
    public function test_maps_permohonan_status_per_role(): void
    {
        $diajukan = new Permohonan(['status' => 'diajukan']);
        $this->assertSame('diajukan', RoleStatusMapper::mapPermohonan('Pemohon', $diajukan)['status']);
        $this->assertSame('diajukan', RoleStatusMapper::mapPermohonan('Perencanaan', $diajukan)['status']);
        $this->assertSame('menunggu_jenis_mak', RoleStatusMapper::mapPermohonan('Bidang 2', $diajukan)['status']);
        $this->assertSame('diajukan', RoleStatusMapper::mapPermohonan('PPK', $diajukan)['status']);

        $menungguPersetujuan = new Permohonan(['status' => 'menunggu_persetujuan']);
        $this->assertSame('sedang_dalam_proses', RoleStatusMapper::mapPermohonan('Pemohon', $menungguPersetujuan)['status']);
        $this->assertSame('selesai', RoleStatusMapper::mapPermohonan('Perencanaan', $menungguPersetujuan)['status']);
        $this->assertSame('menunggu_jenis_mak', RoleStatusMapper::mapPermohonan('Bidang 2', $menungguPersetujuan)['status']);
        $this->assertSame('membutuhkan_approval', RoleStatusMapper::mapPermohonan('PPK', $menungguPersetujuan)['status']);

        $menungguPersetujuanWithMak = new Permohonan(['status' => 'menunggu_persetujuan']);
        $menungguPersetujuanWithMak->setRelation('PermohonanMak', collect([new PermohonanMak]));
        $this->assertSame('membutuhkan_approval', RoleStatusMapper::mapPermohonan('Bidang 2', $menungguPersetujuanWithMak)['status']);
    }

    public function test_maps_pengadaan_status_per_role(): void
    {
        $reviewPp = new Pengadaan(['status' => 'review_pp']);
        $this->assertSame('membutuhkan_approval', RoleStatusMapper::mapPengadaan('PP', $reviewPp)['status']);
        $this->assertSame('menunggu_pp', RoleStatusMapper::mapPengadaan('PPBJ', $reviewPp)['status']);
        $this->assertSame('menunggu_approval_pp', RoleStatusMapper::mapPengadaan('PPK', $reviewPp)['status']);

        $prosesPembayaran = new Pengadaan(['status' => 'proses_pembayaran']);
        $this->assertSame('proses_pembayaran', RoleStatusMapper::mapPengadaan('PPBJ', $prosesPembayaran)['status']);
        $this->assertSame('menunggu_dokumentasi', RoleStatusMapper::mapPengadaan('Keuangan', $prosesPembayaran)['status']);
    }
}
