<?php

namespace App\Support;

use App\Models\Pengadaan;
use App\Models\Permohonan;
use Illuminate\Database\Eloquent\Builder;

class RoleStatusMapper
{
    /**
     * Memetakan status internal Permohonan ke status & label sesuai role.
     *
     * @return array{status: string, status_label: string}
     */
    public static function mapPermohonan(string $role, Permohonan $permohonan): array
    {
        $raw = strtolower((string) $permohonan->status);
        $roleKey = self::normalizeRole($role);

        return match ($roleKey) {
            'pemohon' => self::mapPemohonPermohonan($raw, $permohonan),
            'perencanaan' => self::mapPerencanaanPermohonan($raw),
            'bidang2' => self::mapBidang2Permohonan($raw, $permohonan),
            'ppk' => self::mapPpkPermohonan($raw, $permohonan),
            'ppbj' => self::mapPpbjPermohonan($raw, $permohonan),
            default => ['status' => $raw, 'status_label' => ucwords(str_replace('_', ' ', $raw))],
        };
    }

    /**
     * Memetakan status internal Pengadaan ke status & label sesuai role.
     *
     * @return array{status: string, status_label: string}
     */
    public static function mapPengadaan(string $role, Pengadaan $pengadaan): array
    {
        $raw = strtolower((string) $pengadaan->status);
        $roleKey = self::normalizeRole($role);

        return match ($roleKey) {
            'bidang2' => self::mapBidang2Pengadaan($raw, $pengadaan),
            'ppk' => self::mapPpkPengadaan($raw, $pengadaan),
            'pp' => self::mapPpPengadaan($raw),
            'ppbj' => self::mapPpbjPengadaan($raw, $pengadaan),
            'keuangan' => self::mapKeuanganPengadaan($raw, $pengadaan),
            'perlengkapan' => self::mapPerlengkapanPengadaan($raw, $pengadaan),
            default => ['status' => $raw, 'status_label' => ucwords(str_replace('_', ' ', $raw))],
        };
    }

    /**
     * Menerapkan filter status berbasis role pada query Permohonan.
     *
     * @param  array<int, string>  $statuses
     */
    public static function applyPermohonanFilter(Builder $query, string $role, array $statuses): void
    {
        $statuses = array_values(array_filter(array_map(fn ($s) => strtolower(trim((string) $s)), $statuses)));
        if ($statuses === [] || in_array('semua', $statuses, true)) {
            return;
        }

        $roleKey = self::normalizeRole($role);

        $query->where(function (Builder $outer) use ($roleKey, $statuses) {
            foreach ($statuses as $status) {
                $outer->orWhere(function (Builder $q) use ($roleKey, $status) {
                    self::applySinglePermohonanFilter($q, $roleKey, $status);
                });
            }
        });
    }

    /**
     * Menerapkan filter status berbasis role pada query Pengadaan.
     *
     * @param  array<int, string>  $statuses
     */
    public static function applyPengadaanFilter(Builder $query, string $role, array $statuses): void
    {
        $statuses = array_values(array_filter(array_map(fn ($s) => strtolower(trim((string) $s)), $statuses)));
        if ($statuses === [] || in_array('semua', $statuses, true)) {
            return;
        }

        $roleKey = self::normalizeRole($role);

        $query->where(function (Builder $outer) use ($roleKey, $statuses) {
            foreach ($statuses as $status) {
                $outer->orWhere(function (Builder $q) use ($roleKey, $status) {
                    self::applySinglePengadaanFilter($q, $roleKey, $status);
                });
            }
        });
    }

    private static function normalizeRole(string $role): string
    {
        return str_replace([' ', '_', '-'], '', strtolower(trim($role)));
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function mapPemohonPermohonan(string $raw, Permohonan $permohonan): array
    {
        if ($raw === 'selesai') {
            return ['status' => 'selesai', 'status_label' => 'Selesai'];
        }

        if ($raw === 'ditolak') {
            return ['status' => 'ditolak', 'status_label' => 'Ditolak'];
        }

        if (in_array($raw, ['diajukan', 'menunggu_verifikasi'], true)) {
            return ['status' => 'diajukan', 'status_label' => 'Diajukan'];
        }

        // Jika seluruh pengadaan sudah selesai, tandai selesai
        if ($permohonan->relationLoaded('Pengadaan') && $permohonan->Pengadaan->isNotEmpty()) {
            $allDone = $permohonan->Pengadaan->every(fn (Pengadaan $p) => strtolower((string) $p->status) === 'selesai');
            if ($allDone) {
                return ['status' => 'selesai', 'status_label' => 'Selesai'];
            }
        }

        return ['status' => 'sedang_dalam_proses', 'status_label' => 'Sedang Dalam Proses'];
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function mapPerencanaanPermohonan(string $raw): array
    {
        if ($raw === 'ditolak') {
            return ['status' => 'ditolak', 'status_label' => 'Ditolak'];
        }

        if (in_array($raw, ['diajukan', 'menunggu_verifikasi', 'menunggu_jenis_mak'], true)) {
            return ['status' => 'diajukan', 'status_label' => 'Diajukan'];
        }

        return ['status' => 'selesai', 'status_label' => 'Selesai'];
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function mapBidang2Permohonan(string $raw, Permohonan $permohonan): array
    {
        if ($raw === 'ditolak') {
            return ['status' => 'ditolak', 'status_label' => 'Ditolak'];
        }

        $hasMak = $permohonan->relationLoaded('PermohonanMak')
            ? $permohonan->PermohonanMak->isNotEmpty()
            : ($permohonan->exists ? $permohonan->PermohonanMak()->exists() : false);

        if (in_array($raw, ['diajukan', 'menunggu_verifikasi', 'menunggu_jenis_mak'], true)) {
            return ['status' => 'menunggu_jenis_mak', 'status_label' => 'Menunggu Jenis MAK'];
        }

        if (in_array($raw, ['menunggu_persetujuan', 'diteruskan', 'menunggu_bidang2', 'review_surat_permohonan'], true)) {
            if (! $hasMak) {
                return ['status' => 'menunggu_jenis_mak', 'status_label' => 'Menunggu Jenis MAK'];
            }

            return ['status' => 'membutuhkan_approval', 'status_label' => 'Membutuhkan Approval'];
        }

        return ['status' => 'selesai', 'status_label' => 'Selesai'];
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function mapPpkPermohonan(string $raw, Permohonan $permohonan): array
    {
        if ($raw === 'ditolak') {
            return ['status' => 'ditolak', 'status_label' => 'Ditolak'];
        }

        if (in_array($raw, ['diajukan', 'menunggu_verifikasi', 'menunggu_jenis_mak'], true)) {
            return ['status' => 'menunggu_jenis_mak', 'status_label' => 'Menunggu Jenis MAK'];
        }

        if (in_array($raw, ['menunggu_persetujuan', 'diteruskan', 'menunggu_ppk', 'review_surat_permohonan'], true)) {
            return ['status' => 'membutuhkan_approval', 'status_label' => 'Membutuhkan Approval'];
        }

        if ($raw === 'menunggu_bidang2') {
            return ['status' => 'selesai', 'status_label' => 'Selesai'];
        }

        return ['status' => 'selesai', 'status_label' => 'Selesai'];
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function mapPpbjPermohonan(string $raw, Permohonan $permohonan): array
    {
        $hasPengadaan = $permohonan->relationLoaded('Pengadaan')
            ? $permohonan->Pengadaan->isNotEmpty()
            : $permohonan->Pengadaan()->exists();

        if ($hasPengadaan || $raw === 'selesai') {
            return ['status' => 'selesai', 'status_label' => 'Selesai'];
        }

        return ['status' => 'diajukan', 'status_label' => 'Diajukan'];
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function mapBidang2Pengadaan(string $raw, Pengadaan $pengadaan): array
    {
        if ($raw === 'selesai') {
            return ['status' => 'selesai', 'status_label' => 'Selesai'];
        }

        if (in_array($raw, ['ditolak', 'ditolak_pp', 'ditolak_ppk', 'batal'], true)) {
            return ['status' => 'ditolak', 'status_label' => 'Ditolak'];
        }

        if (in_array($raw, ['pembayaran_ditolak', 'revisi'], true)) {
            return ['status' => 'revisi', 'status_label' => 'Revisi'];
        }

        if (in_array($raw, ['review_pembayaran', 'diteruskan'], true)) {
            return ['status' => 'menunggu_approval_pembayaran', 'status_label' => 'Menunggu Approval Pembayaran'];
        }

        if ($raw === 'pembayaran') {
            if ($pengadaan->exists && ! $pengadaan->relationLoaded('Kontrak')) {
                $pengadaan->load('Kontrak.RencanaPembayaran.Pembayaran');
            }
            $pembayaranStatus = strtolower((string) ($pengadaan->Kontrak?->RencanaPembayaran?->first()?->Pembayaran?->status ?? ''));

            if ($pembayaranStatus === 'selesai') {
                return ['status' => 'selesai', 'status_label' => 'Selesai'];
            }

            if ($pembayaranStatus === 'perlu_revisi') {
                return ['status' => 'revisi', 'status_label' => 'Revisi'];
            }

            if (in_array($pembayaranStatus, ['menunggu_persetujuan', 'menunggu_verifikasi', 'menunggu_ppk', 'menunggu_bidang2'], true)) {
                return ['status' => 'menunggu_approval_pembayaran', 'status_label' => 'Menunggu Approval Pembayaran'];
            }
        }

        return ['status' => 'diproses', 'status_label' => 'Diproses'];
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function mapPpkPengadaan(string $raw, Pengadaan $pengadaan): array
    {
        if (in_array($raw, ['ditolak', 'ditolak_pp', 'ditolak_ppk', 'batal'], true)) {
            return ['status' => 'ditolak', 'status_label' => 'Ditolak'];
        }

        if (in_array($raw, ['pembayaran_ditolak', 'revisi'], true)) {
            return ['status' => 'revisi', 'status_label' => 'Revisi'];
        }

        if ($raw === 'review_pp') {
            return ['status' => 'menunggu_approval_pp', 'status_label' => 'Menunggu Approval PP'];
        }

        if (in_array($raw, ['review_ppk', 'diverifikasi_pp', 'diteruskan'], true)) {
            return ['status' => 'membutuhkan_approval', 'status_label' => 'Membutuhkan Approval'];
        }

        if (in_array($raw, ['menunggu_review', 'menunggu_persetujuan'], true)) {
            if ($pengadaan->exists && ! $pengadaan->relationLoaded('Level')) {
                $pengadaan->load('Level');
            }

            return ($pengadaan->Level?->perlu_review_pp ?? false)
                ? ['status' => 'menunggu_approval_pp', 'status_label' => 'Menunggu Approval PP']
                : ['status' => 'membutuhkan_approval', 'status_label' => 'Membutuhkan Approval'];
        }

        if ($raw === 'review_pembayaran') {
            return ['status' => 'menunggu_approval_pembayaran', 'status_label' => 'Menunggu Approval Pembayaran'];
        }

        if ($raw === 'pembayaran') {
            if ($pengadaan->exists && ! $pengadaan->relationLoaded('Kontrak')) {
                $pengadaan->load('Kontrak.RencanaPembayaran.Pembayaran');
            }
            $pembayaranStatus = strtolower((string) ($pengadaan->Kontrak?->RencanaPembayaran?->first()?->Pembayaran?->status ?? ''));

            if ($pembayaranStatus === 'selesai') {
                return ['status' => 'selesai', 'status_label' => 'Selesai'];
            }

            if ($pembayaranStatus === 'perlu_revisi') {
                return ['status' => 'revisi', 'status_label' => 'Revisi'];
            }

            if (in_array($pembayaranStatus, ['menunggu_persetujuan', 'menunggu_verifikasi', 'menunggu_ppk', 'menunggu_bidang2'], true)) {
                return ['status' => 'menunggu_approval_pembayaran', 'status_label' => 'Menunggu Approval Pembayaran'];
            }
        }

        return ['status' => 'diproses', 'status_label' => 'Diproses'];
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function mapPpPengadaan(string $raw): array
    {
        return match ($raw) {
            'menunggu_review', 'menunggu_persetujuan', 'review_pp', 'review_dokumen_pengadaan' => ['status' => 'membutuhkan_approval', 'status_label' => 'Membutuhkan Approval'],
            'ditolak', 'ditolak_pp', 'ditolak_ppk', 'verifikasi_gagal', 'batal' => ['status' => 'ditolak', 'status_label' => 'Ditolak'],
            'selesai' => ['status' => 'selesai', 'status_label' => 'Selesai'],
            default => ['status' => 'diproses', 'status_label' => 'Diproses'],
        };
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function mapPpbjPengadaan(string $raw, Pengadaan $pengadaan): array
    {
        if ($raw === 'selesai') {
            return ['status' => 'selesai', 'status_label' => 'Selesai'];
        }

        if ($raw === 'review_pp') {
            return ['status' => 'menunggu_pp', 'status_label' => 'Menunggu PP'];
        }

        if (in_array($raw, ['menunggu_review', 'menunggu_persetujuan'], true)) {
            if ($pengadaan->exists && ! $pengadaan->relationLoaded('Level')) {
                $pengadaan->load('Level');
            }

            return ($pengadaan->Level?->perlu_review_pp ?? false)
                ? ['status' => 'menunggu_pp', 'status_label' => 'Menunggu PP']
                : ['status' => 'menunggu_ppk', 'status_label' => 'Menunggu PPK'];
        }

        if (in_array($raw, ['review_ppk', 'diverifikasi_pp', 'diteruskan'], true)) {
            return ['status' => 'menunggu_ppk', 'status_label' => 'Menunggu PPK'];
        }

        if ($raw === 'review_pembayaran') {
            return ['status' => 'menunggu_approval_pembayaran', 'status_label' => 'Menunggu Approval Pembayaran'];
        }

        if ($raw === 'pembayaran_ditolak') {
            return ['status' => 'revisi_pembayaran', 'status_label' => 'Revisi Pembayaran'];
        }

        if ($raw === 'pembayaran') {
            if ($pengadaan->exists && ! $pengadaan->relationLoaded('Kontrak')) {
                $pengadaan->load('Kontrak.RencanaPembayaran.Pembayaran');
            }
            $pembayaranStatus = strtolower((string) ($pengadaan->Kontrak?->RencanaPembayaran?->first()?->Pembayaran?->status ?? ''));

            if ($pembayaranStatus === 'selesai') {
                return ['status' => 'selesai', 'status_label' => 'Selesai'];
            }

            if ($pembayaranStatus === 'perlu_revisi') {
                return ['status' => 'revisi_pembayaran', 'status_label' => 'Revisi Pembayaran'];
            }

            if (in_array($pembayaranStatus, ['menunggu_persetujuan', 'menunggu_verifikasi', 'menunggu_ppk', 'menunggu_bidang2'], true)) {
                return ['status' => 'menunggu_approval_pembayaran', 'status_label' => 'Menunggu Approval Pembayaran'];
            }

            if (in_array($pembayaranStatus, ['disetujui', 'menunggu_keuangan', 'siap_bayar', 'proses_pembayaran'], true)) {
                return ['status' => 'proses_pembayaran', 'status_label' => 'Proses Pembayaran'];
            }
        }

        if ($raw === 'proses_pembayaran') {
            return ['status' => 'proses_pembayaran', 'status_label' => 'Proses Pembayaran'];
        }

        if ($raw === 'menunggu_perlengkapan') {
            return ['status' => 'menunggu_dokumentasi', 'status_label' => 'Menunggu Dokumentasi'];
        }

        $hasKontrak = $pengadaan->relationLoaded('Kontrak') ? $pengadaan->Kontrak !== null : false;
        $hasPenerimaan = $pengadaan->relationLoaded('Penerimaan') ? $pengadaan->Penerimaan !== null : false;
        if ($hasKontrak && ! $hasPenerimaan && $raw === 'proses_pengadaan') {
            return ['status' => 'menunggu_dokumentasi', 'status_label' => 'Menunggu Dokumentasi'];
        }

        return ['status' => 'sedang_diproses', 'status_label' => 'Sedang Diproses'];
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function mapKeuanganPengadaan(string $raw, Pengadaan $pengadaan): array
    {
        if ($raw === 'selesai') {
            return ['status' => 'selesai', 'status_label' => 'Selesai'];
        }

        return ['status' => 'menunggu_dokumentasi', 'status_label' => 'Menunggu Dokumentasi'];
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function mapPerlengkapanPengadaan(string $raw, Pengadaan $pengadaan): array
    {
        $hasPenerimaan = $pengadaan->relationLoaded('Penerimaan') ? $pengadaan->Penerimaan !== null : false;
        if ($hasPenerimaan || in_array($raw, ['barang_diterima', 'selesai', 'review_pembayaran', 'proses_pembayaran'], true)) {
            return ['status' => 'selesai', 'status_label' => 'Selesai'];
        }

        return ['status' => 'menunggu_dokumentasi', 'status_label' => 'Menunggu Dokumentasi'];
    }

    private static function applySinglePermohonanFilter(Builder $q, string $roleKey, string $status): void
    {
        if ($roleKey === 'pemohon') {
            match ($status) {
                'diajukan' => $q->whereIn('status', ['diajukan', 'menunggu_verifikasi']),
                'selesai' => $q->where(fn (Builder $sub) => $sub
                    ->where('status', 'selesai')
                    ->orWhere(fn (Builder $p) => $p
                        ->whereNotIn('status', ['diajukan', 'menunggu_verifikasi', 'ditolak'])
                        ->whereHas('Pengadaan')
                        ->whereDoesntHave('Pengadaan', fn (Builder $pg) => $pg->where('status', '!=', 'selesai')))),
                'ditolak' => $q->where('status', 'ditolak'),
                'sedang_dalam_proses', 'sedang_diproses', 'sedang_diajukan' => $q
                    ->whereNotIn('status', ['diajukan', 'menunggu_verifikasi', 'selesai', 'ditolak'])
                    ->where(fn (Builder $sub) => $sub
                        ->whereDoesntHave('Pengadaan')
                        ->orWhereHas('Pengadaan', fn (Builder $pg) => $pg->where('status', '!=', 'selesai'))),
                default => $q->where('status', $status),
            };

            return;
        }

        if ($roleKey === 'perencanaan') {
            match ($status) {
                'diajukan', 'menunggu_jenis_mak' => $q->whereIn('status', ['diajukan', 'menunggu_verifikasi', 'menunggu_jenis_mak']),
                'ditolak' => $q->where('status', 'ditolak'),
                'selesai', 'disetujui', 'sedang_diproses' => $q->whereNotIn('status', ['diajukan', 'menunggu_verifikasi', 'menunggu_jenis_mak', 'ditolak']),
                default => $q->where('status', $status),
            };

            return;
        }

        if ($roleKey === 'bidang2') {
            match ($status) {
                'menunggu_jenis_mak' => $q->where(fn (Builder $sub) => $sub
                    ->whereIn('status', ['diajukan', 'menunggu_verifikasi', 'menunggu_jenis_mak'])
                    ->orWhere(fn (Builder $noMak) => $noMak
                        ->whereIn('status', ['menunggu_persetujuan', 'diteruskan', 'menunggu_bidang2', 'review_surat_permohonan'])
                        ->whereDoesntHave('PermohonanMak'))),
                'membutuhkan_approval', 'review_surat_permohonan', 'review_permohonan' => $q
                    ->whereIn('status', ['menunggu_persetujuan', 'diteruskan', 'menunggu_bidang2', 'review_surat_permohonan'])
                    ->whereHas('PermohonanMak'),
                'ditolak' => $q->where('status', 'ditolak'),
                'selesai' => $q->whereNotIn('status', ['ditolak', 'diajukan', 'menunggu_verifikasi', 'menunggu_jenis_mak', 'menunggu_persetujuan', 'diteruskan', 'menunggu_bidang2', 'review_surat_permohonan']),
                default => $q->where('status', $status),
            };

            return;
        }

        if ($roleKey === 'ppk') {
            match ($status) {
                'diajukan', 'menunggu_jenis_mak' => $q->whereIn('status', ['diajukan', 'menunggu_verifikasi', 'menunggu_jenis_mak']),
                'membutuhkan_approval', 'review_surat_permohonan' => $q->whereIn('status', ['menunggu_persetujuan', 'diteruskan', 'menunggu_ppk', 'review_surat_permohonan']),
                'ditolak' => $q->where('status', 'ditolak'),
                'selesai', 'sedang_diproses', 'menunggu_persetujuan_bidang_2' => $q->whereNotIn('status', ['ditolak', 'diajukan', 'menunggu_verifikasi', 'menunggu_jenis_mak', 'menunggu_persetujuan', 'diteruskan', 'menunggu_ppk', 'review_surat_permohonan']),
                default => $q->where('status', $status),
            };

            return;
        }

        if ($roleKey === 'ppbj') {
            match ($status) {
                'diajukan', 'menunggu_dokumen_pengadaan' => $q->whereDoesntHave('Pengadaan')->where('status', '!=', 'selesai'),
                'selesai' => $q->where(fn (Builder $sub) => $sub->whereHas('Pengadaan')->orWhere('status', 'selesai')),
                default => $q->where('status', $status),
            };

            return;
        }

        $q->where('status', $status);
    }

    private static function applySinglePengadaanFilter(Builder $q, string $roleKey, string $status): void
    {
        if ($roleKey === 'bidang2') {
            match ($status) {
                'menunggu_approval_pembayaran' => $q->where(fn (Builder $sub) => $sub
                    ->whereIn('status', ['review_pembayaran', 'diteruskan'])
                    ->orWhere(fn (Builder $s) => $s->where('status', 'pembayaran')->whereHas('Kontrak.RencanaPembayaran.Pembayaran', fn (Builder $p) => $p->whereIn('status', ['menunggu_persetujuan', 'menunggu_verifikasi', 'menunggu_ppk', 'menunggu_bidang2'])))),
                'ditolak' => $q->whereIn('status', ['ditolak', 'ditolak_pp', 'ditolak_ppk', 'batal']),
                'revisi' => $q->where(fn (Builder $sub) => $sub
                    ->whereIn('status', ['pembayaran_ditolak', 'revisi'])
                    ->orWhere(fn (Builder $s) => $s->where('status', 'pembayaran')->whereHas('Kontrak.RencanaPembayaran.Pembayaran', fn (Builder $p) => $p->where('status', 'perlu_revisi')))),
                'selesai' => $q->where(fn (Builder $sub) => $sub
                    ->where('status', 'selesai')
                    ->orWhere(fn (Builder $s) => $s->where('status', 'pembayaran')->whereHas('Kontrak.RencanaPembayaran.Pembayaran', fn (Builder $p) => $p->where('status', 'selesai')))),
                'diproses' => $q->whereNotIn('status', ['selesai', 'review_pembayaran', 'diteruskan', 'ditolak', 'ditolak_pp', 'ditolak_ppk', 'batal', 'pembayaran_ditolak', 'revisi'])
                    ->where(fn (Builder $sub) => $sub->where('status', '!=', 'pembayaran')
                        ->orWhereDoesntHave('Kontrak.RencanaPembayaran.Pembayaran', fn (Builder $p) => $p->whereIn('status', ['menunggu_persetujuan', 'menunggu_verifikasi', 'menunggu_ppk', 'menunggu_bidang2', 'perlu_revisi', 'selesai']))),
                default => $q->where('status', $status),
            };

            return;
        }

        if ($roleKey === 'ppk') {
            match ($status) {
                'membutuhkan_approval' => $q->where(fn (Builder $sub) => $sub->whereIn('status', ['review_ppk', 'diverifikasi_pp', 'diteruskan'])
                    ->orWhere(fn (Builder $s) => $s->whereIn('status', ['menunggu_review', 'menunggu_persetujuan'])->whereHas('Level', fn (Builder $l) => $l->where('perlu_review_pp', false)))),
                'menunggu_approval_pp' => $q->where(fn (Builder $sub) => $sub->where('status', 'review_pp')
                    ->orWhere(fn (Builder $s) => $s->whereIn('status', ['menunggu_review', 'menunggu_persetujuan'])->whereHas('Level', fn (Builder $l) => $l->where('perlu_review_pp', true)))),
                'menunggu_approval_pembayaran' => $q->where(fn (Builder $sub) => $sub->where('status', 'review_pembayaran')
                    ->orWhere(fn (Builder $s) => $s->where('status', 'pembayaran')->whereHas('Kontrak.RencanaPembayaran.Pembayaran', fn (Builder $p) => $p->whereIn('status', ['menunggu_persetujuan', 'menunggu_verifikasi', 'menunggu_ppk', 'menunggu_bidang2'])))),
                'ditolak' => $q->whereIn('status', ['ditolak', 'ditolak_pp', 'ditolak_ppk', 'batal']),
                'revisi' => $q->where(fn (Builder $sub) => $sub->whereIn('status', ['pembayaran_ditolak', 'revisi'])
                    ->orWhere(fn (Builder $s) => $s->where('status', 'pembayaran')->whereHas('Kontrak.RencanaPembayaran.Pembayaran', fn (Builder $p) => $p->where('status', 'perlu_revisi')))),
                'diproses' => $q->whereNotIn('status', ['review_ppk', 'diverifikasi_pp', 'diteruskan', 'review_pp', 'menunggu_review', 'menunggu_persetujuan', 'review_pembayaran', 'ditolak', 'ditolak_pp', 'ditolak_ppk', 'batal', 'pembayaran_ditolak', 'revisi'])
                    ->where(fn (Builder $sub) => $sub->where('status', '!=', 'pembayaran')
                        ->orWhereDoesntHave('Kontrak.RencanaPembayaran.Pembayaran', fn (Builder $p) => $p->whereIn('status', ['menunggu_persetujuan', 'menunggu_verifikasi', 'menunggu_ppk', 'menunggu_bidang2', 'perlu_revisi']))),
                default => $q->where('status', $status),
            };

            return;
        }

        if ($roleKey === 'pp') {
            match ($status) {
                'membutuhkan_approval', 'review_dokumen_pengadaan' => $q->whereIn('status', ['menunggu_review', 'menunggu_persetujuan', 'review_pp', 'review_dokumen_pengadaan']),
                'ditolak', 'verifikasi_gagal' => $q->whereIn('status', ['ditolak', 'ditolak_pp', 'ditolak_ppk', 'verifikasi_gagal', 'batal']),
                'selesai' => $q->where('status', 'selesai'),
                'diproses', 'terverifikasi' => $q->whereNotIn('status', ['menunggu_review', 'menunggu_persetujuan', 'review_pp', 'review_dokumen_pengadaan', 'ditolak', 'ditolak_pp', 'ditolak_ppk', 'verifikasi_gagal', 'batal', 'selesai']),
                default => $q->where('status', $status),
            };

            return;
        }

        if ($roleKey === 'ppbj') {
            match ($status) {
                'menunggu_pp' => $q->where(fn (Builder $sub) => $sub->where('status', 'review_pp')
                    ->orWhere(fn (Builder $s) => $s->whereIn('status', ['menunggu_review', 'menunggu_persetujuan'])->whereHas('Level', fn (Builder $l) => $l->where('perlu_review_pp', true)))),
                'menunggu_ppk' => $q->where(fn (Builder $sub) => $sub->whereIn('status', ['review_ppk', 'diverifikasi_pp', 'diteruskan'])
                    ->orWhere(fn (Builder $s) => $s->whereIn('status', ['menunggu_review', 'menunggu_persetujuan'])->whereHas('Level', fn (Builder $l) => $l->where('perlu_review_pp', false)))),
                'menunggu_dokumentasi' => $q->where(fn (Builder $sub) => $sub->where('status', 'menunggu_perlengkapan')->orWhere(fn (Builder $s) => $s->where('status', 'proses_pengadaan')->whereHas('Kontrak')->whereDoesntHave('Penerimaan'))),
                'menunggu_approval_pembayaran' => $q->where(fn (Builder $sub) => $sub->where('status', 'review_pembayaran')
                    ->orWhere(fn (Builder $s) => $s->where('status', 'pembayaran')->whereHas('Kontrak.RencanaPembayaran.Pembayaran', fn (Builder $p) => $p->whereIn('status', ['menunggu_persetujuan', 'menunggu_verifikasi', 'menunggu_ppk', 'menunggu_bidang2'])))),
                'revisi_pembayaran' => $q->where(fn (Builder $sub) => $sub->where('status', 'pembayaran_ditolak')
                    ->orWhere(fn (Builder $s) => $s->where('status', 'pembayaran')->whereHas('Kontrak.RencanaPembayaran.Pembayaran', fn (Builder $p) => $p->where('status', 'perlu_revisi')))),
                'proses_pembayaran' => $q->where(fn (Builder $sub) => $sub->where('status', 'proses_pembayaran')
                    ->orWhere(fn (Builder $s) => $s->where('status', 'pembayaran')->whereHas('Kontrak.RencanaPembayaran.Pembayaran', fn (Builder $p) => $p->whereIn('status', ['disetujui', 'menunggu_keuangan', 'siap_bayar', 'proses_pembayaran'])))),
                'selesai' => $q->where('status', 'selesai'),
                'sedang_diproses' => $q->whereNotIn('status', ['menunggu_review', 'menunggu_persetujuan', 'review_pp', 'review_ppk', 'diverifikasi_pp', 'diteruskan', 'menunggu_perlengkapan', 'review_pembayaran', 'pembayaran_ditolak', 'proses_pembayaran', 'selesai'])
                    ->where(fn (Builder $sub) => $sub->where('status', '!=', 'proses_pengadaan')
                        ->orWhereDoesntHave('Kontrak')
                        ->orWhereHas('Penerimaan'))
                    ->where(fn (Builder $sub) => $sub->where('status', '!=', 'pembayaran')
                        ->orWhereDoesntHave('Kontrak.RencanaPembayaran.Pembayaran', fn (Builder $p) => $p->whereIn('status', ['menunggu_persetujuan', 'menunggu_verifikasi', 'menunggu_ppk', 'menunggu_bidang2', 'perlu_revisi', 'disetujui', 'menunggu_keuangan', 'siap_bayar', 'proses_pembayaran']))),
                default => $q->where('status', $status),
            };

            return;
        }

        if ($roleKey === 'keuangan') {
            match ($status) {
                'menunggu_dokumentasi', 'menunggu_input', 'menunggu_bukti_pembayaran' => $q->where('status', '!=', 'selesai'),
                'selesai' => $q->where('status', 'selesai'),
                default => $q->where('status', $status),
            };

            return;
        }

        if ($roleKey === 'perlengkapan') {
            match ($status) {
                'menunggu_dokumentasi', 'menunggu_input', 'menunggu_proses_perlengkapan' => $q->whereDoesntHave('Penerimaan')->whereNotIn('status', ['barang_diterima', 'selesai', 'review_pembayaran', 'proses_pembayaran']),
                'selesai', 'selesai_proses_perlengkapan' => $q->where(fn (Builder $sub) => $sub->whereHas('Penerimaan')->orWhereIn('status', ['barang_diterima', 'selesai', 'review_pembayaran', 'proses_pembayaran'])),
                default => $q->where('status', $status),
            };

            return;
        }

        $q->where('status', $status);
    }
}
