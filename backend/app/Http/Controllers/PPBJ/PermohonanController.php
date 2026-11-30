<?php

namespace App\Http\Controllers\PPBJ;

use App\Http\Controllers\Controller;
use App\Http\Requests\PPBJ\HapusDraftPengadaanRequest;
use App\Http\Requests\PPBJ\StoreDraftPengadaanRequest;
use App\Http\Requests\PPBJ\SubmitPengadaanReviewerRequest;
use App\Models\Permohonan;
use App\Services\PengadaanService;
use App\Services\PermohonanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PermohonanController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PermohonanService $permohonanService,
        protected PengadaanService $pengadaanService
    ) {}

    /**
     * Menampilkan daftar permohonan pengadaan untuk peran PPBJ.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [
            'q' => $request->query('q', $request->query('search', '')),
            'status' => $request->query('status'),
            'statuses' => $request->query('statuses', []),
            'bulan' => $request->query('bulan'),
            'tahun' => $request->query('tahun'),
        ];

        $perPage = $this->resolvePerPage($request);
        $paginated = $this->permohonanService->paginatePermohonanPpbj($filters, $perPage);

        return $this->paginatedResponse(
            $paginated,
            'Daftar permohonan berhasil diambil.',
            null,
            ['filters' => $filters]
        );
    }

    /**
     * Menampilkan detail permohonan pengadaan untuk peran PPBJ.
     */
    public function show(string $id): JsonResponse
    {
        $detail = $this->permohonanService->getPermohonanDetail((int) $id);
        $splitContext = $this->pengadaanService->getSplitContext((int) $id);

        return $this->successResponse(
            array_merge($detail, $splitContext),
            'Detail permohonan berhasil diambil.'
        );
    }

    /**
     * Mengunduh atau menampilkan pratinjau berkas dokumen permohonan untuk PPBJ.
     */
    public function downloadDokumen(Request $request, Permohonan $permohonan): StreamedResponse
    {
        $user = $request->user();
        $dokumenId = $request->filled('dokumen_id') ? $request->integer('dokumen_id') : null;
        $info = $this->permohonanService->ambilDokumen($user, $permohonan, $dokumenId);

        $disposition = $request->query('disposition', 'attachment');
        if ($disposition === 'inline') {
            return Storage::disk('local')->response($info['path'], $info['nama_asli']);
        }

        return Storage::disk('local')->download($info['path'], $info['nama_asli']);
    }

    /**
     * Menyimpan paket pengadaan draft baru.
     */
    public function storeDraft(StoreDraftPengadaanRequest $request, string $id): JsonResponse
    {
        $created = $this->pengadaanService->simpanDraftPengadaan(
            (int) $id,
            $request->validated('items'),
            $request->user()
        );

        return $this->createdResponse($created, 'Paket pengadaan berhasil dibuat dan dikirim ke reviewer.');
    }

    /**
     * Menghapus paket pengadaan berstatus draft.
     */
    public function destroyDraft(HapusDraftPengadaanRequest $request, string $id): JsonResponse
    {
        $this->pengadaanService->hapusDraftPengadaan((int) $id, $request->user());

        return $this->deletedResponse('Draft pengadaan berhasil dihapus.');
    }

    /**
     * Submit seluruh paket pengadaan ke reviewer dan kunci permohonan.
     */
    public function submitReviewer(SubmitPengadaanReviewerRequest $request, string $id): JsonResponse
    {
        $this->pengadaanService->submitKeReviewer((int) $id, $request->user());

        return $this->successResponse(
            [
                'permohonan_id' => (int) $id,
                'status' => 'diproses_ppbj',
            ],
            'Seluruh paket pengadaan berhasil dikirim ke reviewer dan permohonan telah dikunci.'
        );
    }
}
