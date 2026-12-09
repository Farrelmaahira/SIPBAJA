<?php

namespace App\Services;

use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Support\RoleStatusMapper;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardBidang2Service
{
    /**
     * Ringkasan statistik permohonan kampus untuk Bidang 2.
     */
    public function ringkasan(): array
    {
        $bulanIni = Carbon::now()->month;
        $tahunIni = Carbon::now()->year;

        $total = Permohonan::count();

        $menungguQuery = Permohonan::query();
        RoleStatusMapper::applyPermohonanFilter($menungguQuery, 'Bidang 2', ['membutuhkan_approval']);
        $menungguVerifikasi = $menungguQuery->count();

        $disetujuiQuery = Permohonan::query();
        RoleStatusMapper::applyPermohonanFilter($disetujuiQuery, 'Bidang 2', ['selesai']);
        $disetujui = $disetujuiQuery->count();

        $ditolakQuery = Permohonan::query();
        RoleStatusMapper::applyPermohonanFilter($ditolakQuery, 'Bidang 2', ['ditolak']);
        $ditolak = $ditolakQuery->count();

        $tambahanBulanIni = Permohonan::whereYear('created_at', $tahunIni)
            ->whereMonth('created_at', $bulanIni)
            ->count();

        $disetujuiBulanQuery = Permohonan::whereYear('created_at', $tahunIni)
            ->whereMonth('created_at', $bulanIni);
        RoleStatusMapper::applyPermohonanFilter($disetujuiBulanQuery, 'Bidang 2', ['selesai']);
        $disetujuiBulanIni = $disetujuiBulanQuery->count();

        return [
            'total' => $total,
            'menunggu_verifikasi' => $menungguVerifikasi,
            'disetujui' => $disetujui,
            'ditolak' => $ditolak,
            'tambahan_bulan_ini' => $tambahanBulanIni,
            'disetujui_bulan_ini' => $disetujuiBulanIni,
        ];
    }

    /**
     * Riwayat permohonan terbaru di sistem untuk pengawasan Bidang 2.
     */
    public function riwayatTerbaru(int $limit = 5): Collection
    {
        $query = Permohonan::with(['Unit', 'Dokumen', 'PermohonanMak']);
        RoleStatusMapper::applyPermohonanFilter($query, 'Bidang 2', ['membutuhkan_approval']);

        return $query
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get(['id', 'unit_id', 'nomor_surat', 'judul', 'estimasi_anggaran', 'status', 'created_at', 'ringkasan_tujuan'])
            ->map(function (Permohonan $item): array {
                $mapped = RoleStatusMapper::mapPermohonan('Bidang 2', $item);

                return [
                    'id' => $item->id,
                    'unit_id' => $item->unit_id,
                    'unit_nama' => $item->Unit?->nama ?? '-',
                    'unit' => $item->Unit ? [
                        'id' => $item->Unit->id,
                        'nama' => $item->Unit->nama,
                    ] : null,
                    'nomor_surat' => $item->nomor_surat,
                    'judul' => $item->judul,
                    'estimasi_anggaran' => (int) ($item->estimasi_anggaran ?? 0),
                    'status' => $mapped['status'],
                    'status_label' => $mapped['status_label'],
                    'created_at' => $item->created_at ? Carbon::parse($item->created_at)->toIso8601String() : null,
                    'ringkasan_tujuan' => $item->ringkasan_tujuan,
                    'dokumen' => $item->Dokumen,
                ];
            });
    }

    /**
     * Daftar pengadaan yang membutuhkan approval pembayaran Bidang 2.
     */
    public function riwayatPengadaanTerbaru(int $limit = 4): Collection
    {
        $query = Pengadaan::with([
            'Permohonan.Unit',
            'Jenis',
            'Metode',
            'Level',
            'Kontrak.RencanaPembayaran.Pembayaran',
        ]);
        RoleStatusMapper::applyPengadaanFilter($query, 'Bidang 2', ['menunggu_approval_pembayaran']);

        return $query
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get()
            ->map(function (Pengadaan $item): array {
                $mapped = RoleStatusMapper::mapPengadaan('Bidang 2', $item);
                $nominal = $item->Kontrak?->nominal_kontrak !== null
                    ? (int) $item->Kontrak->nominal_kontrak
                    : ($item->Permohonan?->estimasi_anggaran !== null ? (int) $item->Permohonan->estimasi_anggaran : null);

                return [
                    'id' => $item->id,
                    'nomor_pengadaan' => sprintf('PGD-%04d', $item->id),
                    'nomor_permohonan' => $item->Permohonan?->nomor_surat ?? '-',
                    'judul' => $item->Permohonan?->judul ?? '-',
                    'unit_nama' => $item->Permohonan?->Unit?->nama ?? '-',
                    'nominal' => $nominal,
                    'status' => $mapped['status'],
                    'status_label' => $mapped['status_label'],
                    'created_at' => $item->created_at ? Carbon::parse($item->created_at)->toIso8601String() : null,
                ];
            });
    }

    /**
     * Data grafik batang: disetujui vs ditolak per bulan untuk tahun tertentu.
     */
    public function statistikBulanan(int $tahun): array
    {
        $records = Permohonan::whereYear('created_at', $tahun)
            ->whereIn('status', ['disetujui', 'ditolak'])
            ->get(['id', 'status', 'created_at']);

        $grouped = $records->groupBy(function ($item) {
            return Carbon::parse($item->created_at)->month;
        });

        $bulanan = collect(range(1, 12))->map(function (int $bulan) use ($grouped) {
            $items = $grouped->get($bulan, collect());
            $disetujui = $items->where('status', 'disetujui')->count();
            $ditolak = $items->where('status', 'ditolak')->count();

            return [
                'bulan' => $bulan,
                'disetujui' => $disetujui,
                'ditolak' => $ditolak,
            ];
        })->values()->all();

        $totalDisetujui = $records->where('status', 'disetujui')->count();
        $totalDitolak = $records->where('status', 'ditolak')->count();

        return [
            'bulanan' => $bulanan,
            'total_disetujui' => $totalDisetujui,
            'total_ditolak' => $totalDitolak,
        ];
    }
}
