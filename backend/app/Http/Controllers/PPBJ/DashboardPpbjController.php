<?php

namespace App\Http\Controllers\PPBJ;

use App\Http\Controllers\Controller;
use App\Services\PpbjDashboardService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardPpbjController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PpbjDashboardService $ppbjDashboardService
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        return $this->successResponse(
            $this->ppbjDashboardService->getDashboardData(),
            'Dashboard PPBJ berhasil diambil.'
        );
    }
}
