<?php

namespace App\Http\Controllers\Ppk;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewPengadaanRequest;
use App\Http\Requests\SetujuiPembayaranPpkRequest;
use App\Http\Requests\TolakPermohonanRequest;
use App\Models\Dokumen;
use App\Models\Pengadaan;
use App\Services\ApprovalService;
use App\Services\NotificationService;
use App\Services\PengadaanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PpkController extends Controller
{
    use ApiResponse;

    public function __construct(
        private PengadaanService $pengadaanService,
        private ApprovalService $approvalService,
        private NotificationService $notificationService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'q' => $request->query('q', $request->query('search', '')),
            'search' => $request->query('search', $request->query('q', '')),
            'statuses' => $request->query('statuses', []),
            'status' => $request->query('status'),
            'bulan' => $request->query('bulan'),
            'tahun' => $request->query('tahun'),
            'unit_id' => $request->query('unit_id'),
        ];

        $perPage = $this->resolvePerPage($request);
        $pengajuan = $this->pengadaanService->paginatePengadaanPpk($request->user(), $filters, $perPage);
        $notifData = $this->notificationService->getRecentAndUnreadCount((int) $request->user()->id);

        return $this->paginatedResponse(
            $pengajuan,
            'Daftar pengajuan pengadaan PPK berhasil diambil.',
            fn (Pengadaan $item): array => PengadaanService::normalizeNominalsToInt($item->toArray()),
            [
                'filters' => $filters,
                'recent_notifications' => $notifData['recentNotifications']->toArray(),
                'unread_notifications_count' => $notifData['unreadNotificationsCount'],
            ]
        );
    }

    public function review(Request $request, Pengadaan $pengadaan): JsonResponse
    {
        return $this->detailResponse($request, $pengadaan, 'Detail review pengadaan berhasil diambil.');
    }

    public function approve(Request $request, Pengadaan $pengadaan): JsonResponse
    {
        $updated = $this->approvalService->approvePengadaanPpk($pengadaan, $request->user());

        return $this->successResponse(
            PengadaanService::normalizeNominalsToInt($updated->toArray()),
            'Dokumen pengadaan berhasil disetujui oleh PPK dan diteruskan ke PPBJ.'
        );
    }

    public function reject(ReviewPengadaanRequest $request, Pengadaan $pengadaan): JsonResponse
    {
        $updated = $this->approvalService->rejectPengadaanPpk(
            $pengadaan,
            $request->user(),
            $request->alasanPenolakan()
        );

        return $this->successResponse(
            PengadaanService::normalizeNominalsToInt($updated->toArray()),
            'Dokumen pengadaan ditolak dan dikembalikan ke PPBJ.'
        );
    }

    public function pembayaran(Request $request, Pengadaan $pengadaan): JsonResponse
    {
        return $this->detailResponse($request, $pengadaan, 'Detail pembayaran pengadaan berhasil diambil.');
    }

    public function approvePembayaran(SetujuiPembayaranPpkRequest $request, Pengadaan $pengadaan): JsonResponse
    {
        $updated = $this->approvalService->approvePembayaranPpk(
            $pengadaan,
            $request->user(),
            $request->file('memo'),
            $request->validated('catatan')
        );

        return $this->successResponse(
            PengadaanService::normalizeNominalsToInt($updated->toArray()),
            'Dokumen pembayaran beserta Memo Persetujuan berhasil disetujui.'
        );
    }

    public function rejectPembayaran(TolakPermohonanRequest $request, Pengadaan $pengadaan): JsonResponse
    {
        $updated = $this->approvalService->rejectPembayaranPpk(
            $pengadaan,
            $request->user(),
            (string) $request->validated('alasan')
        );

        return $this->successResponse(
            PengadaanService::normalizeNominalsToInt($updated->toArray()),
            'Dokumen pembayaran telah ditolak beserta catatan revisi.'
        );
    }

    public function pembayaranReview(Request $request, Pengadaan $pengadaan): JsonResponse
    {
        $this->approvalService->pastikanPpkBerhakAtasPengadaan($pengadaan, $request->user());
        $context = $this->pengadaanService->getPembayaranContext($pengadaan);

        return $this->successResponse(
            PengadaanService::normalizeNominalsToInt(json_decode(json_encode($context), true) ?? []),
            'Konteks peninjauan pembayaran berhasil diambil.'
        );
    }

    public function show(Request $request, Pengadaan $pengadaan): JsonResponse
    {
        return $this->detailResponse($request, $pengadaan, 'Detail pengadaan berhasil diambil.');
    }

    public function profil(Request $request): JsonResponse
    {
        $user = $this->pengadaanService->formatProfilUser($request->user());
        $notifData = $this->notificationService->getRecentAndUnreadCount((int) $request->user()->id);

        return $this->successResponse([
            'user' => $user,
            'recent_notifications' => $notifData['recentNotifications']->toArray(),
            'unread_notifications_count' => $notifData['unreadNotificationsCount'],
        ], 'Profil PPK berhasil diambil.');
    }

    private function detailResponse(Request $request, Pengadaan $pengadaan, string $message): JsonResponse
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

        return $this->successResponse($data, $message);
    }

    /**
     * Mengunduh atau melihat dokumen pengadaan/permohonan oleh PPK.
     */
    public function downloadDokumen(Request $request, Pengadaan $pengadaan, Dokumen $dokumen): StreamedResponse|JsonResponse
    {
        // Validasi kepemilikan MAK oleh PPK
        $makPpkId = $pengadaan->PermohonanMak?->Mak?->ppk_user_id;
        if ($pengadaan->ppk_id !== null || $makPpkId !== null) {
            $cocok = ((int) $pengadaan->ppk_id === (int) auth()->id())
                || ((int) $makPpkId === (int) auth()->id());
            if (! $cocok) {
                abort(403, 'Anda tidak memiliki akses pada dokumen pengadaan milik PPK lain.');
            }
        }

        // Validasi keterkaitan dokumen dengan pengadaan / permohonan ini
        $isPengadaanDoc = ($dokumen->ref_type === 'pengadaan' && (int) $dokumen->ref_id === (int) $pengadaan->id);
        $isPermohonanDoc = ($dokumen->ref_type === 'permohonan' && (int) $dokumen->ref_id === (int) $pengadaan->permohonan_id);
        $isPermohonanMemo = ($dokumen->ref_type === 'approval_permohonan' && (int) $dokumen->ref_id === (int) $pengadaan->permohonan_id);

        if (! $isPengadaanDoc && ! $isPermohonanDoc && ! $isPermohonanMemo) {
            abort(404, 'Dokumen tidak berkaitan dengan pengadaan ini.');
        }

        $disk = 'local';
        $path = $dokumen->path;

        if (! $path) {
            $namaHash = basename($dokumen->nama_hash);
            $candidates = array_unique(array_filter([
                'dokumen/pengadaan/'.$namaHash,
                'dokumen_pengadaan/'.$namaHash,
                'dokumen/permohonan/'.$namaHash,
                'dokumen/permohonan/memo/'.$namaHash,
                'dokumen/memo/'.$namaHash,
            ]));

            foreach ($candidates as $candidate) {
                if (Storage::disk('local')->exists($candidate)) {
                    $path = $candidate;
                    break;
                }
                if (Storage::disk('public')->exists($candidate)) {
                    $path = $candidate;
                    $disk = 'public';
                    break;
                }
            }
        }

        if (! $path || ! Storage::disk($disk)->exists($path)) {
            return $this->errorResponse('Berkas fisik dokumen tidak ditemukan di server.', 404);
        }

        $disposition = $request->query('disposition') === 'inline' ? 'inline' : 'attachment';

        return Storage::disk($disk)->download(
            $path,
            $dokumen->nama_asli ?: 'dokumen.pdf',
            [
                'Content-Type' => $dokumen->mime_type ?: 'application/pdf',
                'Content-Disposition' => "{$disposition}; filename=\"".($dokumen->nama_asli ?: 'dokumen.pdf').'"',
            ]
        );
    }
}
