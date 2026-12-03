<?php

namespace Tests\Unit;

use App\Models\Kontrak;
use App\Models\LevelPengadaan;
use App\Models\Pembayaran;
use App\Models\PenerimaanBarang;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Models\RencanaPembayaran;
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

        $ditolak = new Permohonan(['status' => 'ditolak']);
        $this->assertSame('ditolak', RoleStatusMapper::mapPermohonan('Pemohon', $ditolak)['status']);
        $this->assertSame('ditolak', RoleStatusMapper::mapPermohonan('Perencanaan', $ditolak)['status']);
        $this->assertSame('ditolak', RoleStatusMapper::mapPermohonan('Bidang 2', $ditolak)['status']);
        $this->assertSame('ditolak', RoleStatusMapper::mapPermohonan('PPK', $ditolak)['status']);

        $ppbjBelumPaket = new Permohonan(['status' => 'disetujui']);
        $ppbjBelumPaket->setRelation('Pengadaan', collect());
        $this->assertSame('diajukan', RoleStatusMapper::mapPermohonan('PPBJ', $ppbjBelumPaket)['status']);

        $ppbjSudahPaket = new Permohonan(['status' => 'disetujui']);
        $ppbjSudahPaket->setRelation('Pengadaan', collect([new Pengadaan(['status' => 'menunggu_review'])]));
        $this->assertSame('selesai', RoleStatusMapper::mapPermohonan('PPBJ', $ppbjSudahPaket)['status']);
    }

    public function test_maps_pengadaan_status_per_role(): void
    {
        $levelPerluPp = new LevelPengadaan(['perlu_review_pp' => true]);
        $levelTanpaPp = new LevelPengadaan(['perlu_review_pp' => false]);

        $menungguReviewPerluPp = new Pengadaan(['status' => 'menunggu_review']);
        $menungguReviewPerluPp->setRelation('Level', $levelPerluPp);
        $this->assertSame('membutuhkan_approval', RoleStatusMapper::mapPengadaan('PP', $menungguReviewPerluPp)['status']);
        $this->assertSame('menunggu_pp', RoleStatusMapper::mapPengadaan('PPBJ', $menungguReviewPerluPp)['status']);
        $this->assertSame('menunggu_approval_pp', RoleStatusMapper::mapPengadaan('PPK', $menungguReviewPerluPp)['status']);

        $menungguReviewTanpaPp = new Pengadaan(['status' => 'menunggu_review']);
        $menungguReviewTanpaPp->setRelation('Level', $levelTanpaPp);
        $this->assertSame('menunggu_ppk', RoleStatusMapper::mapPengadaan('PPBJ', $menungguReviewTanpaPp)['status']);
        $this->assertSame('membutuhkan_approval', RoleStatusMapper::mapPengadaan('PPK', $menungguReviewTanpaPp)['status']);

        $diteruskan = new Pengadaan(['status' => 'diteruskan']);
        $this->assertSame('diproses', RoleStatusMapper::mapPengadaan('PP', $diteruskan)['status']);
        $this->assertSame('menunggu_ppk', RoleStatusMapper::mapPengadaan('PPBJ', $diteruskan)['status']);
        $this->assertSame('membutuhkan_approval', RoleStatusMapper::mapPengadaan('PPK', $diteruskan)['status']);

        $pembayaranApproval = $this->makePengadaanWithPembayaran('menunggu_persetujuan');
        $this->assertSame('menunggu_approval_pembayaran', RoleStatusMapper::mapPengadaan('PPK', $pembayaranApproval)['status']);
        $this->assertSame('menunggu_approval_pembayaran', RoleStatusMapper::mapPengadaan('Bidang 2', $pembayaranApproval)['status']);
        $this->assertSame('menunggu_approval_pembayaran', RoleStatusMapper::mapPengadaan('PPBJ', $pembayaranApproval)['status']);

        $pembayaranRevisi = $this->makePengadaanWithPembayaran('perlu_revisi');
        $this->assertSame('revisi', RoleStatusMapper::mapPengadaan('PPK', $pembayaranRevisi)['status']);
        $this->assertSame('revisi', RoleStatusMapper::mapPengadaan('Bidang 2', $pembayaranRevisi)['status']);
        $this->assertSame('revisi_pembayaran', RoleStatusMapper::mapPengadaan('PPBJ', $pembayaranRevisi)['status']);

        $pembayaranProses = $this->makePengadaanWithPembayaran('menunggu_keuangan');
        $this->assertSame('diproses', RoleStatusMapper::mapPengadaan('PPK', $pembayaranProses)['status']);
        $this->assertSame('diproses', RoleStatusMapper::mapPengadaan('Bidang 2', $pembayaranProses)['status']);
        $this->assertSame('proses_pembayaran', RoleStatusMapper::mapPengadaan('PPBJ', $pembayaranProses)['status']);
        $this->assertSame('menunggu_dokumentasi', RoleStatusMapper::mapPengadaan('Keuangan', $pembayaranProses)['status']);

        $perlengkapanPending = new Pengadaan(['status' => 'disetujui']);
        $perlengkapanPending->setRelation('Penerimaan', null);
        $this->assertSame('menunggu_dokumentasi', RoleStatusMapper::mapPengadaan('Perlengkapan', $perlengkapanPending)['status']);

        $perlengkapanDone = new Pengadaan(['status' => 'disetujui']);
        $perlengkapanDone->setRelation('Penerimaan', new PenerimaanBarang);
        $this->assertSame('selesai', RoleStatusMapper::mapPengadaan('Perlengkapan', $perlengkapanDone)['status']);
    }

    private function makePengadaanWithPembayaran(string $pembayaranStatus): Pengadaan
    {
        $pembayaran = new Pembayaran(['status' => $pembayaranStatus]);
        $rencana = new RencanaPembayaran;
        $rencana->setRelation('Pembayaran', $pembayaran);
        $kontrak = new Kontrak;
        $kontrak->setRelation('RencanaPembayaran', collect([$rencana]));

        $pengadaan = new Pengadaan(['status' => 'pembayaran']);
        $pengadaan->setRelation('Kontrak', $kontrak);

        return $pengadaan;
    }
}
