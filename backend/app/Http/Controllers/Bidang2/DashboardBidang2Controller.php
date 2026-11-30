<?php

namespace App\Http\Controllers\Bidang2;

use App\Http\Controllers\Controller;
use App\Services\DashboardBidang2Service;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardBidang2Controller extends Controller
{
    use ApiResponse;

    public function __construct(
        protected DashboardBidang2Service $dashboardService
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $tahun = (int) $request->input('tahun', Carbon::now()->year);

        $ringkasan = $this->dashboardService->ringkasan();
        $riwayatTerbaru = $this->dashboardService->riwayatTerbaru(4);
        $riwayatPengadaanTerbaru = $this->dashboardService->riwayatPengadaanTerbaru(4);
        $statistik = $this->dashboardService->statistikBulanan($tahun);

        return $this->successResponse([
            'ringkasan' => $ringkasan,
            'riwayat_terbaru' => $riwayatTerbaru,
            'riwayat_pengadaan_terbaru' => $riwayatPengadaanTerbaru,
            'statistik_bulanan' => $statistik['bulanan'],
            'total_disetujui' => $statistik['total_disetujui'],
            'total_ditolak' => $statistik['total_ditolak'],
            'tahun_aktif' => $tahun,
        ], 'Data dashboard Bidang 2 berhasil diambil.');
    }
}
