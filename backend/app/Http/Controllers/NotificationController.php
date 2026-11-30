<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    /**
     * Tampilan daftar notifikasi pengguna terpusat dengan filter tab & pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $tab = $request->query('tab', 'semua');
        $perPage = $this->resolvePerPage($request);

        $notifData = $this->notificationService->getNotifications(
            $request->user(),
            $tab,
            $perPage
        );

        return $this->paginatedResponse(
            $notifData['notifications'],
            'Daftar notifikasi berhasil diambil.',
            fn (Notification $notification): array => $this->formatNotification($notification),
            [
                'unread_count' => $notifData['unread_count'],
                'unread_notifications_count' => $notifData['unread_count'],
                'active_tab' => $notifData['active_tab'],
            ]
        );
    }

    /**
     * Mengambil ringkasan notifikasi terbaru dan counter unread (untuk topbar / layout).
     */
    public function summary(Request $request): JsonResponse
    {
        $limit = min(max((int) $request->query('limit', 5), 1), 100);
        $summary = $this->notificationService->getRecentAndUnreadCount($request->user(), $limit);

        $recentNotifications = $summary['recentNotifications']
            ->map(fn (Notification $notification): array => $this->formatNotification($notification))
            ->values()
            ->all();

        return $this->successResponse([
            'recent_notifications' => $recentNotifications,
            'unread_count' => $summary['unreadNotificationsCount'],
            'unread_notifications_count' => $summary['unreadNotificationsCount'],
        ], 'Ringkasan notifikasi berhasil diambil.');
    }

    /**
     * Mengambil jumlah notifikasi yang belum dibaca pengguna.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = $this->notificationService->getUnreadCount($request->user());

        return $this->successResponse([
            'unread_count' => $count,
        ], 'Jumlah notifikasi belum dibaca berhasil diambil.');
    }

    /**
     * Menandai semua notifikasi pengguna sebagai telah dibaca.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $affected = $this->notificationService->markAllAsRead($request->user());

        return $this->successResponse([
            'affected' => $affected,
        ], 'Semua notifikasi telah ditandai dibaca.');
    }

    /**
     * Menandai satu notifikasi sebagai telah dibaca.
     */
    public function markOneRead(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return $this->errorResponse('Anda tidak memiliki akses ke notifikasi ini.', 403);
        }

        $this->notificationService->markAsRead($notification, $request->user());
        $notification->refresh();

        return $this->successResponse([
            'id' => $notification->id,
            'read_at' => $notification->read_at?->toIso8601String(),
        ], 'Notifikasi ditandai dibaca.');
    }

    /**
     * Mengirim / membuat notifikasi baru (opsional untuk kebutuhan API).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'judul' => 'required|string|max:255',
            'pesan' => 'required|string',
            'channel' => 'nullable|string|max:50',
            'ref_type' => 'nullable|string|max:100',
            'ref_id' => 'nullable|integer',
        ]);

        $notification = $this->notificationService->send(
            user: $validated['user_id'],
            judul: $validated['judul'],
            pesan: $validated['pesan'],
            refType: $validated['ref_type'] ?? null,
            refId: $validated['ref_id'] ?? null,
            channel: $validated['channel'] ?? 'in_app'
        );

        return $this->createdResponse(
            $this->formatNotification($notification),
            'Notifikasi berhasil dikirim.'
        );
    }

    /**
     * Menghapus notifikasi milik pengguna.
     */
    public function destroy(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return $this->errorResponse('Anda tidak memiliki akses ke notifikasi ini.', 403);
        }

        $this->notificationService->delete($notification, $request->user());

        return $this->deletedResponse('Notifikasi berhasil dihapus.');
    }

    /**
     * Format a Notification model into the standardized snake_case API payload.
     *
     * @return array<string, mixed>
     */
    private function formatNotification(Notification $notification): array
    {
        return [
            'id' => $notification->id,
            'user_id' => $notification->user_id,
            'channel' => $notification->channel,
            'judul' => $notification->judul,
            'pesan' => $notification->pesan,
            'ref_type' => $notification->ref_type,
            'ref_id' => $notification->ref_id,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}
