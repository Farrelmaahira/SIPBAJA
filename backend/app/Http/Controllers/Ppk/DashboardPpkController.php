<?php

namespace App\Http\Controllers\Ppk;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Services\PengadaanService;
use App\Services\PermohonanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardPpkController extends Controller
{
    use ApiResponse;

    public function __construct(
        private PengadaanService $pengadaanService,
        private PermohonanService $permohonanService,
        private NotificationService $notificationService
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->pengadaanService->getDashboardPpk($user);
        $permohonanPaginator = $this->permohonanService->paginatePermohonanUntukPpk($user, ['statuses' => ['membutuhkan_approval']], 4);
        $notifData = $this->notificationService->getRecentAndUnreadCount((int) $user->id);

        $payload = PengadaanService::normalizeNominalsToInt([
            'stats' => $data['stats'],
            'pengajuan_terbaru' => $data['pengajuan_terbaru']->toArray(),
            'permohonan_terbaru' => collect($permohonanPaginator->items())->map->toArray()->values()->all(),
            'statistik_bulanan' => $data['statistik_bulanan'] ?? [],
            'statistik_tahunan' => $data['statistik_tahunan'] ?? [],
            'recent_notifications' => $notifData['recentNotifications']->toArray(),
            'unread_notifications_count' => $notifData['unreadNotificationsCount'],
        ]);

        return $this->successResponse($payload, 'Dashboard PPK berhasil diambil.');
    }
}
