<?php

namespace App\Http\Controllers\Pp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewPengadaanRequest;
use App\Models\Dokumen;
use App\Models\Pengadaan;
use App\Services\ApprovalService;
use App\Services\DokumenService;
use App\Services\NotificationService;
use App\Services\PengadaanService;
use App\Services\UserService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PpController extends Controller
{
    use ApiResponse;

    public function __construct(
        private PengadaanService $pengadaanService,
        private ApprovalService $approvalService,
        private NotificationService $notificationService,
        private readonly DokumenService $dokumenService,
        private readonly UserService $userService,
    ) {}

    /**
     * Tampilan Halaman List Pengajuan dengan pencarian & filter status.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [
            'q' => $request->query('q', $request->query('search', '')),
            'status' => $request->query('status'),
            'statuses' => $request->query('statuses', []),
            'bulan' => $request->query('bulan'),
            'tahun' => $request->query('tahun'),
            'unit_id' => $request->query('unit_id'),
        ];

        $perPage = $this->resolvePerPage($request);
        $pengajuan = $this->pengadaanService->paginatePengadaanPp($filters, $perPage);
        $notifData = $this->notificationService->getRecentAndUnreadCount((int) $request->user()->id);

        return $this->paginatedResponse(
            $pengajuan,
            'Daftar permohonan pengadaan PP berhasil diambil.',
            fn (Pengadaan $item): array => PengadaanService::normalizeNominalsToInt($item->toArray()),
            [
                'filters' => $filters,
                'recent_notifications' => $notifData['recentNotifications']->toArray(),
                'unread_notifications_count' => $notifData['unreadNotificationsCount'],
            ]
        );
    }

    /**
     * Tampilan Halaman Review Dokumen Pengadaan.
     */
    public function review(Request $request, Pengadaan $pengadaan): JsonResponse
    {
        $detail = $this->pengadaanService->getDetailPengadaanLengkap($pengadaan, $request->user());
        $notifData = $this->notificationService->getRecentAndUnreadCount((int) $request->user()->id);

        $data = PengadaanService::normalizeNominalsToInt(
            array_merge(
                json_decode(json_encode($detail), true) ?? [],
                [
                    'recent_notifications' => $notifData['recentNotifications']->toArray(),
                    'unread_notifications_count' => $notifData['unreadNotificationsCount'],
                ]
            )
        );

        return $this->successResponse($data, 'Detail review pengadaan berhasil diambil.');
    }

    /**
     * Aksi Verifikasi Berhasil Dokumen Pengadaan oleh PP.
     */
    public function approve(Request $request, Pengadaan $pengadaan): JsonResponse
    {
        $updated = $this->approvalService->approvePengadaanPp($pengadaan, $request->user());

        return $this->successResponse(
            PengadaanService::normalizeNominalsToInt($updated->toArray()),
            'Dokumen pengadaan berhasil diverifikasi dan diteruskan ke PPK.'
        );
    }

    /**
     * Aksi Verifikasi Gagal / Permintaan Revisi Dokumen Pengadaan oleh PP.
     */
    public function reject(ReviewPengadaanRequest $request, Pengadaan $pengadaan): JsonResponse
    {
        $catatan = (string) ($request->validated('catatan') ?? $request->validated('alasan'));
        $updated = $this->approvalService->rejectPengadaanPp($pengadaan, $request->user(), $catatan);

        return $this->successResponse(
            PengadaanService::normalizeNominalsToInt($updated->toArray()),
            'Dokumen pengadaan berhasil ditolak dan dikembalikan ke PPBJ untuk direvisi.'
        );
    }

    /**
     * Mengunduh atau melihat dokumen pengadaan/permohonan oleh PP.
     */
    public function downloadDokumen(Request $request, Pengadaan $pengadaan, Dokumen $dokumen): StreamedResponse|BinaryFileResponse|JsonResponse
    {
        $disposition = $request->query('disposition') === 'inline' ? 'inline' : 'attachment';
        $resolved = $this->dokumenService->resolvePengadaanDokumen(
            $pengadaan,
            $dokumen,
            ['pengadaan', 'permohonan', 'approval_permohonan'],
        );

        if (! $resolved['found']) {
            return $this->errorResponse($resolved['error'] ?? 'Dokumen tidak ditemukan.', 404);
        }

        return $this->dokumenService->streamFile(
            $resolved['disk'],
            $resolved['path'],
            $dokumen->nama_asli ?: 'dokumen.pdf',
            $dokumen->mime_type,
            $disposition,
        );
    }

    /**
     * Tampilan Halaman Rekap Pengajuan (Detail Siklus 5 Tahap).
     */
    public function show(Request $request, Pengadaan $pengadaan): JsonResponse
    {
        $detail = $this->pengadaanService->getDetailPengadaanLengkap($pengadaan, $request->user());
        $notifData = $this->notificationService->getRecentAndUnreadCount((int) $request->user()->id);

        $data = PengadaanService::normalizeNominalsToInt(
            array_merge(
                json_decode(json_encode($detail), true) ?? [],
                [
                    'recent_notifications' => $notifData['recentNotifications']->toArray(),
                    'unread_notifications_count' => $notifData['unreadNotificationsCount'],
                ]
            )
        );

        return $this->successResponse($data, 'Detail pengadaan berhasil diambil.');
    }

    /**
     * Tampilan Halaman Profil Pengguna PP.
     */
    public function profil(Request $request): JsonResponse
    {
        $user = $this->userService->formatProfilUser($request->user());
        $notifData = $this->notificationService->getRecentAndUnreadCount((int) $request->user()->id);

        return $this->successResponse([
            'user' => $user,
            'recent_notifications' => $notifData['recentNotifications']->toArray(),
            'unread_notifications_count' => $notifData['unreadNotificationsCount'],
        ], 'Profil PP berhasil diambil.');
    }
}
