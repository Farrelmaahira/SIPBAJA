<?php

namespace Database\Seeders\Support;

use App\Models\ApprovalPembayaran;
use App\Models\ApprovalPengadaan;
use App\Models\ApprovalPermohonan;
use App\Models\Dokumen;
use App\Models\JenisPengadaan;
use App\Models\Kontrak;
use App\Models\LevelPengadaan;
use App\Models\Mak;
use App\Models\MetodePengadaan;
use App\Models\Notification;
use App\Models\Pembayaran;
use App\Models\PenerimaanBarang;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Models\Reminder;
use App\Models\RencanaPembayaran;
use App\Models\StatusHistory;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Menjalankan skenario siklus hidup Permohonan–Pengadaan dari tahap 0..N secara deterministik dan idempoten.
 */
final class LifecycleWriter
{
    private Carbon $clock;

    /** @var array<string, User> */
    private array $roleUsers = [];

    private ?Unit $defaultUnit = null;

    /**
     * Menjalankan satu skenario penuh dan mengembalikan model Permohonan hasil seed.
     *
     * @param  array{
     *     kode: string,
     *     nomor_surat: string,
     *     judul: string,
     *     ringkasan_tujuan: string,
     *     estimasi_anggaran: int|float,
     *     mak_kode?: string,
     *     permohonan_target: string,
     *     pengadaans?: list<array{
     *         level: string,
     *         jenis?: string,
     *         metode?: string,
     *         target: string,
     *         keuangan_submits?: int,
     *         vendor_nama?: string,
     *         nominal_kontrak?: int|float,
     *         nomor_kontrak?: string,
     *         tipe_kontrak?: string
     *     }>
     * }  $scenario
     */
    public function run(array $scenario): Permohonan
    {
        $this->clock = Carbon::now()->subDays(30);
        $this->bootstrapActors();

        $pemohon = $this->actor('Pemohon');
        $makKode = $scenario['mak_kode'] ?? '532111';
        $mak = Mak::where('kode', $makKode)->first() ?? Mak::firstOrFail();
        $ppkUser = User::find($mak->ppk_user_id) ?? $this->actor('PPK');

        $permohonan = Permohonan::firstOrCreate(
            ['nomor_surat' => $scenario['nomor_surat']],
            [
                'unit_id' => $pemohon->unit_id ?? $this->defaultUnit?->id ?? 1,
                'created_by' => $pemohon->id,
                'judul' => $scenario['judul'],
                'ringkasan_tujuan' => $scenario['ringkasan_tujuan'],
                'estimasi_anggaran' => $scenario['estimasi_anggaran'],
                'revisi_ke' => 0,
                'status' => 'diajukan',
            ]
        );

        $this->resetChildren($permohonan);

        $permohonan->update([
            'unit_id' => $pemohon->unit_id ?? $this->defaultUnit?->id ?? 1,
            'created_by' => $pemohon->id,
            'judul' => $scenario['judul'],
            'ringkasan_tujuan' => $scenario['ringkasan_tujuan'],
            'estimasi_anggaran' => $scenario['estimasi_anggaran'],
            'revisi_ke' => 0,
            'status' => 'diajukan',
            'created_at' => $this->clock->copy(),
        ]);

        // P1: Pemohon mengajukan permohonan
        $this->writeHistory('permohonan', $permohonan->id, null, 'diajukan', $pemohon);
        $this->writeDocument('permohonan', $permohonan->id, 'surat_permohonan', 1, $pemohon, $scenario['nomor_surat'], 'pdf');
        $this->writeNotifications('permohonan', $permohonan->id, [
            ['Permohonan Baru Perlu Diverifikasi', 'Perencanaan'],
            ['Permohonan Baru', 'Bidang 2'],
            ['Permohonan Baru Masuk', 'PPBJ'],
            ['Permohonan Berhasil Diajukan', 'Pemohon'],
        ]);

        if ($scenario['permohonan_target'] === LifecycleSpec::STAGE_P1) {
            return $permohonan->fresh();
        }

        // P1B: Perencanaan menetapkan MAK & meneruskan
        $this->tickDays(1);
        $perencanaan = $this->actor('Perencanaan');
        $permohonanMak = PermohonanMak::create([
            'permohonan_id' => $permohonan->id,
            'mak_id' => $mak->id,
            'ditentukan_oleh' => $perencanaan->id,
            'created_at' => $this->now(),
        ]);
        ApprovalPermohonan::create([
            'permohonan_id' => $permohonan->id,
            'tahap' => 'PERENCANAAN',
            'revisi_ke' => 0,
            'keputusan' => 'disetujui',
            'alasan' => 'MAK sesuai pagu anggaran.',
            'memo_dokumen_id' => null,
            'actor_id' => $perencanaan->id,
            'created_at' => $this->now(),
        ]);
        $permohonan->update(['status' => 'diteruskan']);
        $this->writeHistory('permohonan', $permohonan->id, 'diajukan', 'diteruskan', $perencanaan);
        $this->writeNotifications('permohonan', $permohonan->id, [
            ['Permohonan Menunggu Persetujuan Bidang 2', 'Bidang 2'],
            ['Dokumen Turunan Menunggu Persetujuan PPK', 'PPK'],
            ['Status Permohonan Diperbarui', 'Pemohon'],
        ], $ppkUser);

        // P2_TOLAK: Ditolak PPK
        if ($scenario['permohonan_target'] === LifecycleSpec::STAGE_P2_TOLAK) {
            $this->tickDays(1);
            ApprovalPermohonan::create([
                'permohonan_id' => $permohonan->id,
                'tahap' => 'PPK',
                'revisi_ke' => 0,
                'keputusan' => 'ditolak',
                'alasan' => 'RAB perlu penyesuaian spesifikasi dan kewajaran harga.',
                'memo_dokumen_id' => null,
                'actor_id' => $ppkUser->id,
                'created_at' => $this->now(),
            ]);
            $permohonan->update(['status' => 'ditolak']);
            $this->writeHistory('permohonan', $permohonan->id, 'diteruskan', 'ditolak', $ppkUser);
            $this->writeNotifications('permohonan', $permohonan->id, [
                ['Permohonan Ditolak oleh PPK', 'Pemohon'],
            ]);

            return $permohonan->fresh();
        }

        // P2: PPK menyetujui permohonan
        $this->tickDays(1);
        $approvalPpk = ApprovalPermohonan::create([
            'permohonan_id' => $permohonan->id,
            'tahap' => 'PPK',
            'revisi_ke' => 0,
            'keputusan' => 'disetujui',
            'alasan' => 'Disetujui PPK.',
            'memo_dokumen_id' => null,
            'actor_id' => $ppkUser->id,
            'created_at' => $this->now(),
        ]);
        $memoPpk = $this->writeDocument('approval_permohonan', $permohonan->id, 'memo_persetujuan', 1, $ppkUser, $scenario['nomor_surat'], 'pdf');
        $approvalPpk->update(['memo_dokumen_id' => $memoPpk->id]);
        $this->writeHistory('permohonan', $permohonan->id, 'diteruskan', 'diteruskan', $ppkUser);
        $this->writeNotifications('permohonan', $permohonan->id, [
            ['Permohonan Disetujui oleh PPK', 'Pemohon'],
        ]);

        if ($scenario['permohonan_target'] === LifecycleSpec::STAGE_P2) {
            return $permohonan->fresh();
        }

        // P3_TOLAK: Ditolak Bidang 2
        $bidang2 = $this->actor('Bidang 2');
        if ($scenario['permohonan_target'] === LifecycleSpec::STAGE_P3_TOLAK) {
            $this->tickDays(1);
            ApprovalPermohonan::create([
                'permohonan_id' => $permohonan->id,
                'tahap' => 'BIDANG2',
                'revisi_ke' => 0,
                'keputusan' => 'ditolak',
                'alasan' => 'Anggaran belum menjadi prioritas triwulan berjalan.',
                'memo_dokumen_id' => null,
                'actor_id' => $bidang2->id,
                'created_at' => $this->now(),
            ]);
            $permohonan->update(['status' => 'ditolak']);
            $this->writeHistory('permohonan', $permohonan->id, 'diteruskan', 'ditolak', $bidang2);

            return $permohonan->fresh();
        }

        // P3: Bidang 2 menyetujui permohonan
        $this->tickDays(1);
        $approvalBidang2 = ApprovalPermohonan::create([
            'permohonan_id' => $permohonan->id,
            'tahap' => 'BIDANG2',
            'revisi_ke' => 0,
            'keputusan' => 'disetujui',
            'alasan' => 'Disetujui Bidang 2.',
            'memo_dokumen_id' => null,
            'actor_id' => $bidang2->id,
            'created_at' => $this->now(),
        ]);
        $memoBidang2 = $this->writeDocument('approval_permohonan', $permohonan->id, 'memo_persetujuan', 1, $bidang2, $scenario['nomor_surat'], 'pdf');
        $approvalBidang2->update(['memo_dokumen_id' => $memoBidang2->id]);
        $permohonan->update(['status' => 'disetujui']);
        $this->writeHistory('permohonan', $permohonan->id, 'diteruskan', 'disetujui', $bidang2);
        $this->writeNotifications('permohonan', $permohonan->id, [
            ['Permohonan Siap Disusun Paket Pengadaan', 'PPBJ'],
        ]);

        if (empty($scenario['pengadaans'])) {
            return $permohonan->fresh();
        }

        $baseTime = $this->clock->copy();
        foreach ($scenario['pengadaans'] as $index => $paketSpec) {
            $this->clock = $baseTime->copy()->addHours($index * 2);
            $this->runPengadaan($permohonan, $permohonanMak, $ppkUser, $scenario, $paketSpec, $index + 1);
        }

        return $permohonan->fresh();
    }

    /**
     * Menjalankan siklus satu paket pengadaan dari G1 sampai targetnya.
     *
     * @param  array<string, mixed>  $scenario
     * @param  array<string, mixed>  $paketSpec
     */
    private function runPengadaan(
        Permohonan $permohonan,
        PermohonanMak $permohonanMak,
        User $ppkUser,
        array $scenario,
        array $paketSpec,
        int $seq
    ): Pengadaan {
        $ppbj = $this->actor('PPBJ');
        $pp = $this->actor('PP');
        $perlengkapan = $this->actor('Perlengkapan');
        $bidang2 = $this->actor('Bidang 2');
        $keuangan = $this->actor('Keuangan');

        $level = LevelPengadaan::where('nama', $paketSpec['level'])->firstOrFail();
        $jenis = JenisPengadaan::where('nama', $paketSpec['jenis'] ?? 'Barang')->firstOrFail();
        $metode = MetodePengadaan::where('nama', $paketSpec['metode'] ?? 'SPSE')->firstOrFail();

        $target = (string) $paketSpec['target'];
        $kodePaket = "{$scenario['nomor_surat']}-P{$seq}";

        // G1: PPBJ membuat draft dan submit ke reviewer
        $this->tickDays(1);
        $pengadaan = Pengadaan::create([
            'permohonan_id' => $permohonan->id,
            'permohonan_mak_id' => $permohonanMak->id,
            'jenis_id' => $jenis->id,
            'metode_id' => $metode->id,
            'level_id' => $level->id,
            'ppk_id' => $ppkUser->id,
            'revisi_ke' => 0,
            'status' => 'menunggu_review',
            'created_at' => $this->now(),
        ]);

        $this->writeDocument('pengadaan', $pengadaan->id, 'dokumen_pengadaan', 1, $ppbj, $kodePaket, 'pdf');
        $this->writeHistory('pengadaan', $pengadaan->id, null, 'menunggu_review', $ppbj);
        $this->tickMinutes(5);
        $this->writeHistory('pengadaan', $pengadaan->id, 'menunggu_review', 'menunggu_review', $ppbj);

        if ($level->perlu_review_pp) {
            $this->writeNotifications('pengadaan', $pengadaan->id, [
                ['Dokumen Pengadaan Baru Perlu Diverifikasi', 'PP'],
            ]);
        } else {
            $this->writeNotifications('pengadaan', $pengadaan->id, [
                ['Dokumen Pengadaan Baru Perlu Otorisasi', 'PPK'],
            ], $ppkUser);
        }

        if ($target === LifecycleSpec::STAGE_G1) {
            return $pengadaan;
        }

        // G2_TOLAK_REVISI: PP tolak -> PPBJ revisi -> PP approve
        if ($target === LifecycleSpec::STAGE_G2_TOLAK_REVISI) {
            $this->tickDays(1);
            ApprovalPengadaan::create([
                'pengadaan_id' => $pengadaan->id,
                'tahap' => 'PP',
                'revisi_ke' => 0,
                'keputusan' => 'ditolak',
                'alasan' => 'Spesifikasi teknis KAK perlu dilengkapi.',
                'bukti_tanda_tangan_id' => null,
                'actor_id' => $pp->id,
                'created_at' => $this->now(),
            ]);
            $pengadaan->update(['status' => 'ditolak']);
            $this->writeHistory('pengadaan', $pengadaan->id, 'menunggu_review', 'ditolak', $pp);
            $this->writeNotifications('pengadaan', $pengadaan->id, [
                ['Dokumen Pengadaan Perlu Revisi (PP)', 'PPBJ'],
            ]);

            $this->tickDays(1);
            $pengadaan->update(['revisi_ke' => 1, 'status' => 'menunggu_review']);
            $this->writeDocument('pengadaan', $pengadaan->id, 'dokumen_pengadaan', 2, $ppbj, $kodePaket, 'pdf');
            $this->writeHistory('pengadaan', $pengadaan->id, 'ditolak', 'menunggu_review', $ppbj);
            $this->writeNotifications('pengadaan', $pengadaan->id, [
                ['Dokumen Pengadaan Telah Direvisi', 'PP'],
            ]);

            $this->tickDays(1);
            ApprovalPengadaan::create([
                'pengadaan_id' => $pengadaan->id,
                'tahap' => 'PP',
                'revisi_ke' => 1,
                'keputusan' => 'disetujui',
                'alasan' => 'Revisi dokumen telah sesuai.',
                'bukti_tanda_tangan_id' => null,
                'actor_id' => $pp->id,
                'created_at' => $this->now(),
            ]);
            $pengadaan->update(['status' => 'diteruskan']);
            $this->writeHistory('pengadaan', $pengadaan->id, 'menunggu_review', 'diteruskan', $pp);
            $this->writeNotifications('pengadaan', $pengadaan->id, [
                ['Pengadaan Membutuhkan Otorisasi PPK', 'PPK'],
            ], $ppkUser);

            return $pengadaan;
        }

        // G2: PP approve (hanya jika level perlu_review_pp = true)
        $statusSebelumPpk = 'menunggu_review';
        if ($level->perlu_review_pp) {
            $this->tickDays(1);
            ApprovalPengadaan::create([
                'pengadaan_id' => $pengadaan->id,
                'tahap' => 'PP',
                'revisi_ke' => 0,
                'keputusan' => 'disetujui',
                'alasan' => 'Terverifikasi oleh Pejabat Pengadaan.',
                'bukti_tanda_tangan_id' => null,
                'actor_id' => $pp->id,
                'created_at' => $this->now(),
            ]);
            $pengadaan->update(['status' => 'diteruskan']);
            $this->writeHistory('pengadaan', $pengadaan->id, 'menunggu_review', 'diteruskan', $pp);
            $this->writeNotifications('pengadaan', $pengadaan->id, [
                ['Pengadaan Membutuhkan Otorisasi PPK', 'PPK'],
            ], $ppkUser);
            $statusSebelumPpk = 'diteruskan';
        }

        if ($target === LifecycleSpec::STAGE_G2) {
            return $pengadaan;
        }

        // G3_TOLAK: PPK menolak pengadaan
        if ($target === LifecycleSpec::STAGE_G3_TOLAK) {
            $this->tickDays(1);
            ApprovalPengadaan::create([
                'pengadaan_id' => $pengadaan->id,
                'tahap' => 'PPK',
                'revisi_ke' => 0,
                'keputusan' => 'ditolak',
                'alasan' => 'HPS belum memenuhi kewajaran harga pasar.',
                'bukti_tanda_tangan_id' => null,
                'actor_id' => $ppkUser->id,
                'created_at' => $this->now(),
            ]);
            $pengadaan->update(['status' => 'ditolak']);
            $this->writeHistory('pengadaan', $pengadaan->id, $statusSebelumPpk, 'ditolak', $ppkUser);
            $this->writeNotifications('pengadaan', $pengadaan->id, [
                ['Dokumen Pengadaan Ditolak PPK', 'PPBJ'],
            ]);

            return $pengadaan;
        }

        // G3: PPK menyetujui pengadaan
        $this->tickDays(1);
        ApprovalPengadaan::create([
            'pengadaan_id' => $pengadaan->id,
            'tahap' => 'PPK',
            'revisi_ke' => 0,
            'keputusan' => 'disetujui',
            'alasan' => 'Otorisasi PPK disetujui.',
            'bukti_tanda_tangan_id' => null,
            'actor_id' => $ppkUser->id,
            'created_at' => $this->now(),
        ]);
        $pengadaan->update(['status' => 'disetujui']);
        $this->writeHistory('pengadaan', $pengadaan->id, $statusSebelumPpk, 'disetujui', $ppkUser);
        $this->writeNotifications('pengadaan', $pengadaan->id, [
            ['Dokumen Pengadaan Disetujui PPK', 'PPBJ'],
        ]);

        if ($target === LifecycleSpec::STAGE_G3) {
            return $pengadaan;
        }

        // G4: Kontrak terbit + RencanaPembayaran + Reminder
        $this->tickDays(1);
        $nominalKontrak = $paketSpec['nominal_kontrak'] ?? $scenario['estimasi_anggaran'];
        $kontrak = Kontrak::create([
            'pengadaan_id' => $pengadaan->id,
            'tipe' => $paketSpec['tipe_kontrak'] ?? 'Kontrak',
            'nomor' => $paketSpec['nomor_kontrak'] ?? "KTR/{$scenario['kode']}/{$seq}",
            'tanggal' => $this->now()->toDateString(),
            'vendor_nama' => $paketSpec['vendor_nama'] ?? 'PT Mitra Teknologi Nusantara',
            'nominal_kontrak' => $nominalKontrak,
        ]);
        $rencana = RencanaPembayaran::create([
            'kontrak_id' => $kontrak->id,
            'nominal_rencana' => $nominalKontrak,
            'tanggal_jatuh_tempo' => $this->now()->addDays(20)->toDateString(),
            'status' => 'menunggu',
            'created_at' => $this->now(),
        ]);
        Reminder::create([
            'rencana_pembayaran_id' => $rencana->id,
            'tanggal_reminder' => $this->now()->addDays(15)->toDateString(),
            'jenis' => 'pembayaran',
            'dibuat_oleh' => $ppbj->id,
        ]);
        $this->writeDocument('kontrak', $kontrak->id, 'surat_kontrak', 1, $ppbj, $kodePaket, 'pdf');
        $this->writeDocument('kontrak', $kontrak->id, 'spk', 1, $ppbj, $kodePaket, 'pdf');
        $pengadaan->update(['status' => 'kontrak_terbit']);
        $this->writeHistory('pengadaan', $pengadaan->id, 'disetujui', 'kontrak_terbit', $ppbj);
        $this->writeNotifications('pengadaan', $pengadaan->id, [
            ['Pengadaan Menunggu Dokumentasi', 'Perlengkapan'],
        ]);

        if ($target === LifecycleSpec::STAGE_G4) {
            return $pengadaan;
        }

        // G5: Penerimaan Barang oleh Perlengkapan
        $this->tickDays(1);
        $penerimaan = PenerimaanBarang::create([
            'pengadaan_id' => $pengadaan->id,
            'tanggal_terima' => $this->now()->toDateString(),
            'diterima_oleh' => $perlengkapan->id,
        ]);
        $this->writeDocument('penerimaan_barang', $penerimaan->id, 'berita_acara', 1, $perlengkapan, $kodePaket, 'pdf');
        $this->writeDocument('penerimaan_barang', $penerimaan->id, 'foto_barang', 1, $perlengkapan, $kodePaket, 'png');
        $pengadaan->update(['status' => 'barang_diterima']);
        $this->writeHistory('pengadaan', $pengadaan->id, 'kontrak_terbit', 'barang_diterima', $perlengkapan);
        $this->writeNotifications('pengadaan', $pengadaan->id, [
            ['Penerimaan Barang Dicatat', 'PPBJ'],
            ['Penerimaan Barang Dicatat', 'PPK'],
            ['Penerimaan Barang Dicatat', 'Pemohon'],
        ], $ppkUser);

        if ($target === LifecycleSpec::STAGE_G5) {
            return $pengadaan;
        }

        // G6: PPBJ unggah dokumen tagihan & legalitas vendor
        $this->tickDays(1);
        $pembayaran = Pembayaran::create([
            'rencana_pembayaran_id' => $rencana->id,
            'nominal' => $nominalKontrak,
            'tanggal_pembayaran' => null,
            'revisi_ke' => 0,
            'status' => 'menunggu_persetujuan',
        ]);
        $this->writeDocument('pembayaran', $pembayaran->id, 'dokumen_tagihan', 1, $ppbj, $kodePaket, 'pdf');
        $pengadaan->update(['status' => 'pembayaran']);
        $this->writeHistory('pengadaan', $pengadaan->id, 'barang_diterima', 'pembayaran', $ppbj);

        $this->tickMinutes(10);
        $this->writeDocument('pembayaran', $pembayaran->id, 'dokumen_legalitas_vendor', 1, $ppbj, $kodePaket, 'pdf');
        $this->writeHistory('pengadaan', $pengadaan->id, 'pembayaran', 'pembayaran', $ppbj);

        if ($target === LifecycleSpec::STAGE_G6) {
            return $pengadaan;
        }

        // G7_REVISI: PPK tolak pembayaran -> PPBJ unggah ulang tagihan -> PPK & Bidang 2 setujui (revisi_ke = 1)
        $revisiPembayaranKe = 0;
        if ($target === LifecycleSpec::STAGE_G7_REVISI) {
            $this->tickDays(1);
            ApprovalPembayaran::create([
                'pembayaran_id' => $pembayaran->id,
                'tahap' => 'PPK',
                'revisi_ke' => 0,
                'keputusan' => 'ditolak',
                'alasan' => 'Faktur pajak dan kelengkapan tagihan perlu diperbarui.',
                'memo_dokumen_id' => null,
                'actor_id' => $ppkUser->id,
                'created_at' => $this->now(),
            ]);
            $pembayaran->update(['status' => 'perlu_revisi']);
            $this->writeHistory('pengadaan', $pengadaan->id, 'pembayaran', 'pembayaran', $ppkUser);
            $this->writeNotifications('pengadaan', $pengadaan->id, [
                ['Dokumen Pembayaran Ditolak PPK', 'PPBJ'],
            ]);

            $this->tickDays(1);
            $revisiPembayaranKe = 1;
            $pembayaran->update(['revisi_ke' => 1, 'status' => 'menunggu_persetujuan']);
            $this->writeDocument('pembayaran', $pembayaran->id, 'dokumen_tagihan', 2, $ppbj, $kodePaket, 'pdf');
            $this->writeHistory('pengadaan', $pengadaan->id, 'pembayaran', 'pembayaran', $ppbj);
        }

        // G7: PPK & Bidang 2 menyetujui pembayaran
        $this->tickDays(1);
        $appBayarPpk = ApprovalPembayaran::create([
            'pembayaran_id' => $pembayaran->id,
            'tahap' => 'PPK',
            'revisi_ke' => $revisiPembayaranKe,
            'keputusan' => 'disetujui',
            'alasan' => 'Berkas pembayaran disetujui PPK.',
            'memo_dokumen_id' => null,
            'actor_id' => $ppkUser->id,
            'created_at' => $this->now(),
        ]);
        $memoBayarPpk = $this->writeDocument('approval_pembayaran', $pembayaran->id, 'memo_persetujuan_pembayaran', 1, $ppkUser, $kodePaket, 'pdf');
        $appBayarPpk->update(['memo_dokumen_id' => $memoBayarPpk->id]);
        ApprovalPengadaan::create([
            'pengadaan_id' => $pengadaan->id,
            'tahap' => 'PPK_PEMBAYARAN',
            'revisi_ke' => 0,
            'keputusan' => 'disetujui',
            'alasan' => 'Berkas pembayaran disetujui PPK.',
            'bukti_tanda_tangan_id' => null,
            'actor_id' => $ppkUser->id,
            'created_at' => $this->now(),
        ]);
        $this->writeHistory('pengadaan', $pengadaan->id, 'pembayaran', 'pembayaran', $ppkUser);
        $this->writeNotifications('pengadaan', $pengadaan->id, [
            ['Persetujuan Pembayaran dari PPK', 'PPBJ'],
        ]);

        $this->tickDays(1);
        $appBayarB2 = ApprovalPembayaran::create([
            'pembayaran_id' => $pembayaran->id,
            'tahap' => 'BIDANG2',
            'revisi_ke' => $revisiPembayaranKe,
            'keputusan' => 'disetujui',
            'alasan' => 'Berkas pembayaran disetujui Bidang 2.',
            'memo_dokumen_id' => null,
            'actor_id' => $bidang2->id,
            'created_at' => $this->now(),
        ]);
        $memoBayarB2 = $this->writeDocument('approval_pembayaran', $pembayaran->id, 'memo_persetujuan_pembayaran', 2, $bidang2, $kodePaket, 'pdf');
        $appBayarB2->update(['memo_dokumen_id' => $memoBayarB2->id]);
        ApprovalPengadaan::create([
            'pengadaan_id' => $pengadaan->id,
            'tahap' => 'BIDANG2_PEMBAYARAN',
            'revisi_ke' => 0,
            'keputusan' => 'disetujui',
            'alasan' => 'Berkas pembayaran disetujui Bidang 2.',
            'bukti_tanda_tangan_id' => null,
            'actor_id' => $bidang2->id,
            'created_at' => $this->now(),
        ]);
        $pembayaran->update(['status' => 'disetujui']);
        $this->writeHistory('pengadaan', $pengadaan->id, 'pembayaran', 'pembayaran', $bidang2);
        $this->writeNotifications('pengadaan', $pengadaan->id, [
            ['Persetujuan Pembayaran dari Bidang 2', 'PPBJ'],
        ]);

        if ($target === LifecycleSpec::STAGE_G7_REVISI || $target === LifecycleSpec::STAGE_G7) {
            return $pengadaan;
        }

        // G7_KEUANGAN: PPBJ meneruskan pembayaran ke Keuangan
        $this->tickDays(1);
        $pembayaran->update(['status' => 'menunggu_keuangan']);
        $this->writeHistory('pengadaan', $pengadaan->id, 'pembayaran', 'pembayaran', $ppbj);
        $this->writeNotifications('pengadaan', $pengadaan->id, [
            ['Pembayaran Siap Diproses Keuangan', 'Keuangan'],
        ]);

        if ($target === LifecycleSpec::STAGE_G7_KEUANGAN) {
            return $pengadaan;
        }

        // G8: Keuangan submit bukti bayar 1..N kali (tanpa termin)
        $submits = max(1, (int) ($paketSpec['keuangan_submits'] ?? 1));
        for ($i = 1; $i <= $submits; $i++) {
            $this->tickDays(1);
            $prevStatus = $i === 1 ? 'pembayaran' : 'selesai';
            $this->writeDocument('pembayaran', $pembayaran->id, 'bukti_bayar', 1, $keuangan, "{$kodePaket}-B{$i}", 'pdf');
            $pembayaran->update([
                'status' => 'selesai',
                'tanggal_pembayaran' => $this->now()->toDateString(),
            ]);
            $rencana->update(['status' => 'selesai']);
            $pengadaan->update(['status' => 'selesai']);
            $this->writeHistory('pengadaan', $pengadaan->id, $prevStatus, 'selesai', $keuangan);
            $this->writeNotifications('pengadaan', $pengadaan->id, [
                ['Pengadaan dan Pembayaran Selesai', 'Pemohon'],
                ['Pengadaan dan Pembayaran Selesai', 'PPBJ'],
                ['Pengadaan dan Pembayaran Selesai', 'PPK'],
            ], $ppkUser);
        }

        return $pengadaan;
    }

    private function bootstrapActors(): void
    {
        if ($this->roleUsers !== []) {
            return;
        }

        $this->defaultUnit = Unit::first();
        foreach (['Pemohon', 'Perencanaan', 'PPK', 'Bidang 2', 'PPBJ', 'PP', 'Perlengkapan', 'Keuangan'] as $role) {
            $this->roleUsers[$role] = User::whereHas('Role', fn ($q) => $q->where('nama', $role))->firstOrFail();
        }
    }

    private function actor(string $role): User
    {
        return $this->roleUsers[$role];
    }

    private function resetChildren(Permohonan $permohonan): void
    {
        $pengadaanIds = Pengadaan::where('permohonan_id', $permohonan->id)->pluck('id')->all();
        $kontrakIds = Kontrak::whereIn('pengadaan_id', $pengadaanIds)->pluck('id')->all();
        $rencanaIds = RencanaPembayaran::whereIn('kontrak_id', $kontrakIds)->pluck('id')->all();
        $pembayaranIds = Pembayaran::whereIn('rencana_pembayaran_id', $rencanaIds)->pluck('id')->all();
        $penerimaanIds = PenerimaanBarang::whereIn('pengadaan_id', $pengadaanIds)->pluck('id')->all();
        $appPermohonanIds = ApprovalPermohonan::where('permohonan_id', $permohonan->id)->pluck('id')->all();
        $appPengadaanIds = ApprovalPengadaan::whereIn('pengadaan_id', $pengadaanIds)->pluck('id')->all();
        $appPembayaranIds = ApprovalPembayaran::whereIn('pembayaran_id', $pembayaranIds)->pluck('id')->all();

        $dokumenQuery = Dokumen::where(function ($q) use (
            $permohonan,
            $pengadaanIds,
            $kontrakIds,
            $pembayaranIds,
            $penerimaanIds,
            $appPengadaanIds

        ): void {
            $q->where(fn ($sub) => $sub->where('ref_type', 'permohonan')->where('ref_id', $permohonan->id));
            if ($pengadaanIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'pengadaan')->whereIn('ref_id', $pengadaanIds));
            }
            if ($kontrakIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'kontrak')->whereIn('ref_id', $kontrakIds));
            }
            if ($pembayaranIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'pembayaran')->whereIn('ref_id', $pembayaranIds));
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'approval_pembayaran')->whereIn('ref_id', $pembayaranIds));
            }
            if ($penerimaanIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'penerimaan_barang')->whereIn('ref_id', $penerimaanIds));
            }
            $q->orWhere(fn ($sub) => $sub->where('ref_type', 'approval_permohonan')->where('ref_id', $permohonan->id));
            if ($appPengadaanIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'approval_pengadaan')->whereIn('ref_id', $appPengadaanIds));
            }
        });
        $dokumenQuery->delete();

        StatusHistory::where(function ($q) use ($permohonan, $pengadaanIds): void {
            $q->where(fn ($sub) => $sub->where('ref_type', 'permohonan')->where('ref_id', $permohonan->id));
            if ($pengadaanIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'pengadaan')->whereIn('ref_id', $pengadaanIds));
            }
        })->delete();

        Notification::where(function ($q) use ($permohonan, $pengadaanIds, $pembayaranIds): void {
            $q->where(fn ($sub) => $sub->where('ref_type', 'permohonan')->where('ref_id', $permohonan->id));
            if ($pengadaanIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'pengadaan')->whereIn('ref_id', $pengadaanIds));
            }
            if ($pembayaranIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'pembayaran')->whereIn('ref_id', $pembayaranIds));
            }
        })->delete();

        ApprovalPembayaran::whereIn('pembayaran_id', $pembayaranIds)->delete();
        ApprovalPengadaan::whereIn('pengadaan_id', $pengadaanIds)->delete();
        ApprovalPermohonan::where('permohonan_id', $permohonan->id)->delete();
        Reminder::whereIn('rencana_pembayaran_id', $rencanaIds)->delete();
        Pembayaran::whereIn('id', $pembayaranIds)->delete();
        RencanaPembayaran::whereIn('id', $rencanaIds)->delete();
        PenerimaanBarang::whereIn('id', $penerimaanIds)->delete();
        Kontrak::whereIn('id', $kontrakIds)->delete();
        Pengadaan::whereIn('id', $pengadaanIds)->delete();
        PermohonanMak::where('permohonan_id', $permohonan->id)->delete();
    }

    private function tickDays(int $days): void
    {
        $next = $this->clock->copy()->addDays($days);
        $cap = Carbon::now()->subMinute();
        $this->clock = $next->greaterThan($cap) ? $cap : $next;
    }

    private function tickMinutes(int $minutes): void
    {
        $next = $this->clock->copy()->addMinutes($minutes);
        $cap = Carbon::now()->subMinute();
        $this->clock = $next->greaterThan($cap) ? $cap : $next;
    }

    private function now(): Carbon
    {
        return $this->clock->copy();
    }

    private function writeHistory(string $refType, int $refId, ?string $from, string $to, User $actor): void
    {
        StatusHistory::create([
            'ref_type' => $refType,
            'ref_id' => $refId,
            'status_lama' => $from,
            'status_baru' => $to,
            'actor_id' => $actor->id,
            'created_at' => $this->now(),
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $items
     */
    private function writeNotifications(string $refType, int $refId, array $items, ?User $ppkOverride = null): void
    {
        foreach ($items as [$judul, $role]) {
            $recipient = ($role === 'PPK' && $ppkOverride !== null) ? $ppkOverride : $this->actor($role);
            Notification::create([
                'user_id' => $recipient->id,
                'channel' => 'in_app',
                'judul' => $judul,
                'pesan' => "{$judul} ({$refType} #{$refId}).",
                'ref_type' => $refType,
                'ref_id' => $refId,
                'read_at' => null,
                'created_at' => $this->now(),
            ]);
        }
    }

    private function writeDocument(
        string $refType,
        int $refId,
        string $tipeDokumen,
        int $versi,
        User $uploader,
        string $kode,
        string $ext
    ): Dokumen {
        $safeKode = preg_replace('/[^A-Za-z0-9_-]+/', '_', $kode) ?? 'DOC';
        $prefix = strtoupper($tipeDokumen);
        $namaAsli = "{$prefix}_{$safeKode}_v{$versi}.{$ext}";
        $folder = match ($refType) {
            'permohonan' => 'dokumen/permohonan',
            'approval_permohonan' => 'dokumen/memo',
            'pengadaan' => 'dokumen/pengadaan',
            'kontrak' => 'dokumen/kontrak',
            'penerimaan_barang' => 'dokumen/penerimaan',
            'approval_pembayaran' => 'dokumen/pembayaran/memo',
            'pembayaran' => $tipeDokumen === 'bukti_bayar' ? 'dokumen/keuangan/bukti-bayar' : 'dokumen/pembayaran',
            default => 'dokumen/lainnya',
        };
        $path = "{$folder}/{$namaAsli}";
        $bytes = $ext === 'png' ? $this->minimalPng() : $this->minimalPdf($namaAsli);

        Storage::disk('local')->put($path, $bytes);

        return Dokumen::create([
            'ref_type' => $refType,
            'ref_id' => $refId,
            'tipe_dokumen' => $tipeDokumen,
            'versi' => $versi,
            'nama_asli' => $namaAsli,
            'nama_hash' => $path,
            'mime_type' => $ext === 'png' ? 'image/png' : 'application/pdf',
            'ukuran_bytes' => strlen($bytes),
            'uploaded_by' => $uploader->id,
            'created_at' => $this->now(),
        ]);
    }

    private function minimalPdf(string $label): string
    {
        $escaped = str_replace(['(', ')', '\\'], ['\\(', '\\)', '\\\\'], $label);
        $stream = "BT /F1 12 Tf 50 750 Td ({$escaped}) Tj ET";
        $len = strlen($stream);

        return "%PDF-1.4\n"
            ."1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            ."3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            ."4 0 obj << /Length {$len} >> stream\n{$stream}\nendstream endobj\n"
            ."5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
            ."xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n0000000360 00000 n \n"
            ."trailer << /Size 6 /Root 1 0 R >>\nstartxref\n430\n%%EOF\n";
    }

    private function minimalPng(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=') ?: '';
    }
}
