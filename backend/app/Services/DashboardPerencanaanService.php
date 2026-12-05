<?php

namespace App\Services;

use App\Models\Permohonan;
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
        $diajukan = Permohonan::whereIn('status', ['diajukan', 'menunggu_verifikasi'])->count();
        $selesai = Permohonan::whereIn('status', ['selesai', 'disetujui', 'diteruskan'])->count();
        $ditolak = Permohonan::where('status', 'ditolak')->count();

        $tambahanBulanIni = Permohonan::whereYear('created_at', $tahunIni)
            ->whereMonth('created_at', $bulanIni)
            ->count();

        $selesaiBulanIni = Permohonan::whereYear('created_at', $tahunIni)
            ->whereMonth('created_at', $bulanIni)
            ->whereIn('status', ['selesai', 'disetujui', 'diteruskan'])
            ->count();

        $permohonanTerbaru = Permohonan::with(['Unit', 'Creator'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (Permohonan $item): array => [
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
                'status' => (string) $item->status,
                'created_at' => $item->created_at?->toIso8601String(),
            ])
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
