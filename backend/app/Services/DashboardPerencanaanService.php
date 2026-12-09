<?php

namespace App\Services;

use App\Models\Permohonan;
use App\Support\RoleStatusMapper;
use Illuminate\Support\Carbon;

class DashboardPerencanaanService
{
    /**
     * Mengambil ringkasan statistik dan daftar permohonan terbaru untuk Dashboard Perencanaan.
     *
     * @return array<string, mixed>
     */
    public function getDashboardPerencanaan(): array
    {
        $tahunIni = Carbon::now()->year;
        $bulanIni = Carbon::now()->month;

        $total = Permohonan::count();

        $diajukanQuery = Permohonan::query();
        RoleStatusMapper::applyPermohonanFilter($diajukanQuery, 'Perencanaan', ['diajukan']);
        $diajukan = $diajukanQuery->count();

        $selesaiQuery = Permohonan::query();
        RoleStatusMapper::applyPermohonanFilter($selesaiQuery, 'Perencanaan', ['selesai']);
        $selesai = $selesaiQuery->count();

        $ditolakQuery = Permohonan::query();
        RoleStatusMapper::applyPermohonanFilter($ditolakQuery, 'Perencanaan', ['ditolak']);
        $ditolak = $ditolakQuery->count();

        $tambahanBulanIni = Permohonan::whereYear('created_at', $tahunIni)
            ->whereMonth('created_at', $bulanIni)
            ->count();

        $selesaiBulanQuery = Permohonan::whereYear('created_at', $tahunIni)
            ->whereMonth('created_at', $bulanIni);
        RoleStatusMapper::applyPermohonanFilter($selesaiBulanQuery, 'Perencanaan', ['selesai']);
        $selesaiBulanIni = $selesaiBulanQuery->count();

        $terbaruQuery = Permohonan::with(['Unit', 'Creator']);
        RoleStatusMapper::applyPermohonanFilter($terbaruQuery, 'Perencanaan', ['diajukan']);

        $permohonanTerbaru = $terbaruQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(function (Permohonan $item): array {
                $mapped = RoleStatusMapper::mapPermohonan('Perencanaan', $item);

                return [
                    'id' => (int) $item->id,
                    'unit_id' => (int) $item->unit_id,
                    'unit_nama' => (string) ($item->Unit?->nama ?? '-'),
                    'unit' => $item->Unit ? [
                        'id' => (int) $item->Unit->id,
                        'nama' => (string) $item->Unit->nama,
                    ] : null,
                    'created_by' => (int) $item->created_by,
                    'creator' => $item->Creator ? [
                        'id' => (int) $item->Creator->id,
                        'nama' => (string) $item->Creator->nama,
                    ] : null,
                    'nomor_surat' => (string) ($item->nomor_surat ?? '-'),
                    'judul' => (string) ($item->judul ?? '-'),
                    'ringkasan_tujuan' => (string) ($item->ringkasan_tujuan ?? ''),
                    'estimasi_anggaran' => (int) ($item->estimasi_anggaran ?? 0),
                    'revisi_ke' => (int) ($item->revisi_ke ?? 0),
                    'status' => $mapped['status'],
                    'status_label' => $mapped['status_label'],
                    'created_at' => $item->created_at?->toIso8601String(),
                ];
            })
            ->values()
            ->all();

        $rowsBulan = Permohonan::whereYear('created_at', $tahunIni)
            ->whereIn('status', ['disetujui', 'selesai', 'diteruskan', 'ditolak'])
            ->get(['status', 'created_at']);

        $groupedBulan = $rowsBulan->groupBy(fn ($item) => Carbon::parse($item->created_at)->month);

        $statistikBulanan = collect(range(1, 12))->map(function (int $bulan) use ($groupedBulan) {
            $items = $groupedBulan->get($bulan, collect());

            return [
                'bulan' => $bulan,
                'disetujui' => $items->whereIn('status', ['disetujui', 'selesai', 'diteruskan'])->count(),
                'ditolak' => $items->where('status', 'ditolak')->count(),
            ];
        })->values()->all();

        $tahunAwal = $tahunIni - 4;
        $rowsTahun = Permohonan::whereBetween('created_at', [
            Carbon::create($tahunAwal, 1, 1)->startOfDay(),
            Carbon::create($tahunIni, 12, 31)->endOfDay(),
        ])
            ->whereIn('status', ['disetujui', 'selesai', 'diteruskan', 'ditolak'])
            ->get(['status', 'created_at']);

        $groupedTahun = $rowsTahun->groupBy(fn ($item) => Carbon::parse($item->created_at)->year);

        $statistikTahunan = collect(range($tahunAwal, $tahunIni))->map(function (int $thn) use ($groupedTahun) {
            $items = $groupedTahun->get($thn, collect());

            return [
                'tahun' => $thn,
                'disetujui' => $items->whereIn('status', ['disetujui', 'selesai', 'diteruskan'])->count(),
                'ditolak' => $items->where('status', 'ditolak')->count(),
            ];
        })->values()->all();

        return [
            'stats' => [
                'total' => $total,
                'diajukan' => $diajukan,
                'selesai' => $selesai,
                'ditolak' => $ditolak,
                'tambahan_bulan_ini' => $tambahanBulanIni,
                'selesai_bulan_ini' => $selesaiBulanIni,
            ],
            'permohonan_terbaru' => $permohonanTerbaru,
            'statistik_bulanan' => $statistikBulanan,
            'statistik_tahunan' => $statistikTahunan,
        ];
    }
}
