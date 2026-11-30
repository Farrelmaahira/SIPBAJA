<?php

namespace App\Http\Controllers\Pp;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Services\PengadaanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardPpController extends Controller
{
    use ApiResponse;

    public function __construct(
        private PengadaanService $pengadaanService,
        private NotificationService $notificationService
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $dashboardData = $this->pengadaanService->getDashboardPp();
        $notifData = $this->notificationService->getRecentAndUnreadCount((int) $request->user()->id);

        $payload = PengadaanService::normalizeNominalsToInt([
            'stats' => $dashboardData['stats'],
            'chart' => $dashboardData['chart'],
            'pengadaan_perlu_review' => $dashboardData['pengadaan_perlu_review']->toArray(),
            'recent_notifications' => $notifData['recentNotifications']->toArray(),
            'unread_notifications_count' => $notifData['unreadNotificationsCount'],
        ]);

        return $this->successResponse($payload, 'Dashboard PP berhasil diambil.');
    }
}
