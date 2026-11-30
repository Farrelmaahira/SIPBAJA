<?php

namespace App\Http\Controllers\Perencanaan;

use App\Http\Controllers\Controller;
use App\Services\PermohonanService;
use Illuminate\Http\JsonResponse;

class DashboardPerencanaanController extends Controller
{
    public function __construct(
        private PermohonanService $permohonanService
    ) {}

    public function __invoke(): JsonResponse
    {
        $data = $this->permohonanService->getDashboardPerencanaan();

        return $this->successResponse([
            'stats' => $data['stats'],
            'permohonan_terbaru' => $data['permohonan_terbaru'],
            'statistik_bulanan' => $data['statistik_bulanan'] ?? [],
            'statistik_tahunan' => $data['statistik_tahunan'] ?? [],
        ], 'Data dashboard Perencanaan berhasil dimuat.');
    }
}
