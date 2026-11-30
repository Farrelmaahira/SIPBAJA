<?php

namespace App\Http\Controllers\Pemohon;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterStatistikRequest;
use App\Services\DashboardPemohonService;
use Illuminate\Http\JsonResponse;

class DashboardPemohonController extends Controller
{
    public function __construct(
        private DashboardPemohonService $dashboardService,
    ) {}

    public function __invoke(FilterStatistikRequest $request): JsonResponse
    {
        $user = $request->user();
        $tahun = $request->tahun();

        return $this->successResponse([
            'ringkasan' => $this->dashboardService->ringkasan($user),
            'permohonan_aktif' => $this->dashboardService->permohonanAktif($user),
            'statistik_bulanan' => $this->dashboardService->statistikPerBulan($user, $tahun),
            'statistik_tahunan' => $this->dashboardService->statistikPerTahun($user, $tahun),
            'tahun_aktif' => $tahun,
        ], 'Data dashboard pemohon berhasil dimuat.');
    }
}
