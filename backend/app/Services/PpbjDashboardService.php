<?php

namespace App\Services;

use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\RencanaPembayaran;
use App\Support\RoleStatusMapper;
use Illuminate\Support\Carbon;

class PpbjDashboardService
{
    /**
     * @return array{
     *     stats: array<int, array{label: string, value: int, unit: string, variant: string}>,
     *     permohonan_masuk: array<int, mixed>,
     *     pengadaan_berjalan: array<int, mixed>,
     *     termin_kontrak: array<int, mixed>,
     *     statistik_bulanan: array<int, array{bulan: int, disetujui: int, ditolak: int}>,
     *     statistik_tahunan: array<int, array{tahun: int, disetujui: int, ditolak: int}>
     * }
     */
    public function getDashboardData(): array
    {
        return [
            'stats' => $this->hitungStats(),
            'permohonan_masuk' => $this->ambilPermohonanMasuk(),
            'pengadaan_berjalan' => $this->ambilPengadaanBerjalan(),
            'termin_kontrak' => $this->ambilTerminKontrak(),
            'statistik_bulanan' => $this->hitungStatistikBulanan(),
            'statistik_tahunan' => $this->hitungStatistikTahunan(),
        ];
    }

    /**
     * @return array<int, array{bulan: int, disetujui: int, ditolak: int}>
     */
    public function hitungStatistikBulanan(): array
    {
        $tahunIni = Carbon::now()->year;
        $rowsBulan = Permohonan::whereYear('created_at', $tahunIni)
            ->whereIn('status', ['disetujui', 'diproses_ppbj', 'selesai', 'ditolak'])
            ->get(['status', 'created_at']);

        $groupedBulan = $rowsBulan->groupBy(fn ($item) => Carbon::parse($item->created_at)->month);

        return collect(range(1, 12))->map(function (int $bulan) use ($groupedBulan) {
            $items = $groupedBulan->get($bulan, collect());

            return [
                'bulan' => $bulan,
                'disetujui' => $items->whereIn('status', ['disetujui', 'diproses_ppbj', 'selesai'])->count(),
                'ditolak' => $items->where('status', 'ditolak')->count(),
            ];
        })->values()->all();
    }

    /**
     * @return array<int, array{tahun: int, disetujui: int, ditolak: int}>
     */
    public function hitungStatistikTahunan(): array
    {
        $tahunIni = Carbon::now()->year;
        $tahunAwal = $tahunIni - 4;
        $rowsTahun = Permohonan::whereBetween('created_at', [
            Carbon::create($tahunAwal, 1, 1)->startOfDay(),
            Carbon::create($tahunIni, 12, 31)->endOfDay(),
        ])
            ->whereIn('status', ['disetujui', 'diproses_ppbj', 'selesai', 'ditolak'])
            ->get(['status', 'created_at']);

        $groupedTahun = $rowsTahun->groupBy(fn ($item) => Carbon::parse($item->created_at)->year);

        return collect(range($tahunAwal, $tahunIni))->map(function (int $thn) use ($groupedTahun) {
            $items = $groupedTahun->get($thn, collect());

            return [
                'tahun' => $thn,
                'disetujui' => $items->whereIn('status', ['disetujui', 'diproses_ppbj', 'selesai'])->count(),
                'ditolak' => $items->where('status', 'ditolak')->count(),
            ];
        })->values()->all();
    }

    /**
     * @return array<int, array{label: string, value: int, unit: string, variant: string}>
     */
    public function hitungStats(): array
    {
        $totalPermohonan = Permohonan::count();

        $menungguReview = Permohonan::whereIn('status', ['disetujui', 'diproses_ppbj'])
            ->whereDoesntHave('Pengadaan')
            ->count();

        $disetujuiQuery = Permohonan::query();
        RoleStatusMapper::applyPermohonanFilter($disetujuiQuery, 'PPBJ', ['selesai']);
        $disetujuiCount = $disetujuiQuery->count();

        $ditolakCount = Permohonan::where('status', 'ditolak')->count();

        return [
            [
                'label' => 'Total Permohonan',
                'value' => $totalPermohonan,
                'unit' => 'Permohonan',
                'variant' => 'info',
            ],
            [
                'label' => 'Menunggu Review',
                'value' => $menungguReview,
                'unit' => 'Dalam antrean',
                'variant' => 'warning',
            ],
            [
                'label' => 'Disetujui',
                'value' => $disetujuiCount,
                'unit' => 'Disetujui',
                'variant' => 'success',
            ],
            [
                'label' => 'Ditolak',
                'value' => $ditolakCount,
                'unit' => 'Perlu revisi',
                'variant' => 'danger',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ambilPermohonanMasuk(): array
    {
        $query = Permohonan::with(['Unit', 'permohonanMak.Mak'])
            ->whereIn('status', ['disetujui', 'diproses_ppbj'])
            ->whereDoesntHave('Pengadaan');

        return $query
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Permohonan $p): array {
                $mapped = RoleStatusMapper::mapPermohonan('PPBJ', $p);

                return [
                    'id' => (int) $p->id,
                    'nomor_surat' => $p->nomor_surat,
                    'judul' => $p->judul,
                    'ringkasan_tujuan' => $p->ringkasan_tujuan,
                    'unit_nama' => $p->Unit?->nama ?? '-',
                    'estimasi_anggaran' => (int) $p->estimasi_anggaran,
                    'revisi_ke' => (int) $p->revisi_ke,
                    'status' => $mapped['status'],
                    'status_label' => $mapped['status_label'],
                    'tanggal_pengajuan' => $p->created_at?->toIso8601String(),
                    'created_at' => $p->created_at?->toIso8601String(),
                    'mak_list' => $p->permohonanMak->map(fn ($pm) => $pm->Mak?->nama)->filter()->values()->all(),
                    'jumlah_paket' => (int) $p->Pengadaan()->count(),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ambilPengadaanBerjalan(): array
    {
        return Pengadaan::with([
            'Permohonan.Unit',
            'PermohonanMak.Mak',
            'Jenis',
            'Metode',
            'Level',
            'Ppk',
            'Kontrak.RencanaPembayaran.Pembayaran',
        ])
            ->where(function ($q): void {
                $q->whereIn('status', ['disetujui', 'barang_diterima', 'ditolak'])
                    ->orWhere(function ($sub): void {
                        $sub->where('status', 'pembayaran')
                            ->whereHas('Kontrak.RencanaPembayaran.Pembayaran', fn ($p) => $p->whereIn('status', ['perlu_revisi', 'disetujui']));
                    });
            })
            ->orderByDesc('id')
            ->get()
            ->map(function (Pengadaan $p): array {
                $mapped = RoleStatusMapper::mapPengadaan('PPBJ', $p);

                return [
                    'id' => (int) $p->id,
                    'nomor_surat' => $p->Permohonan?->nomor_surat ?? '-',
                    'judul' => $p->Permohonan?->judul ?? ('Paket Pengadaan #'.$p->id),
                    'unit_nama' => $p->Permohonan?->Unit?->nama ?? '-',
                    'mak_nama' => $p->PermohonanMak?->Mak?->nama ?? '-',
                    'jenis_nama' => $p->Jenis?->nama ?? '-',
                    'metode_nama' => $p->Metode?->nama ?? '-',
                    'level_nama' => $p->Level?->nama ?? '-',
                    'ppk_nama' => $p->Ppk?->nama ?? '-',
                    'nominal' => $p->Kontrak?->nominal_kontrak !== null ? (int) $p->Kontrak->nominal_kontrak : null,
                    'revisi_ke' => (int) $p->revisi_ke,
                    'status' => $mapped['status'],
                    'status_label' => $mapped['status_label'],
                    'tanggal_dibuat' => $p->created_at?->toIso8601String(),
                    'created_at' => $p->created_at?->toIso8601String(),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ambilTerminKontrak(): array
    {
        return RencanaPembayaran::with([
            'Kontrak.Pengadaan.Permohonan.Unit',
            'Reminders',
            'Pembayaran',
        ])
            ->orderByDesc('id')
            ->get()
            ->map(fn (RencanaPembayaran $r) => [
                'id' => (int) $r->id,
                'kontrak_nomor' => $r->Kontrak?->nomor ?? '-',
                'kontrak_tipe' => $r->Kontrak?->tipe ?? '-',
                'judul' => $r->Kontrak?->Pengadaan?->Permohonan?->judul ?? '-',
                'unit_nama' => $r->Kontrak?->Pengadaan?->Permohonan?->Unit?->nama ?? '-',
                'nominal_rencana' => (int) $r->nominal_rencana,
                'tanggal_jatuh_tempo' => $r->tanggal_jatuh_tempo ? Carbon::parse($r->tanggal_jatuh_tempo)->toIso8601String() : null,
                'status' => $r->status,
                'pembayaran_status' => $r->Pembayaran?->status ?? 'belum_diajukan',
                'pembayaran_nominal' => $r->Pembayaran ? (int) $r->Pembayaran->nominal : null,
                'reminder_tanggal' => $r->Reminders->first()?->tanggal_reminder ? Carbon::parse($r->Reminders->first()->tanggal_reminder)->toIso8601String() : null,
            ])
            ->all();
    }
}
