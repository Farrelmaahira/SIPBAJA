<?php

namespace App\Http\Controllers\Perencanaan;

use App\Http\Controllers\Controller;
use App\Http\Requests\PerbaikiJenisMakPengadaanRequest;
use App\Http\Requests\TolakPermohonanRequest;
use App\Http\Requests\VerifikasiPermohonanRequest;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Services\ApprovalService;
use App\Services\PengadaanService;
use App\Services\PermohonanService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengajuanPerencanaanController extends Controller
{
    public function __construct(
        private PermohonanService $permohonanService,
        private PengadaanService $pengadaanService,
        private ApprovalService $approvalService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = [
            'q' => $request->query('q', $request->query('search', '')),
            'search' => $request->query('search', $request->query('q', '')),
            'status' => $request->query('status'),
            'statuses' => $request->query('statuses', []),
            'bulan' => $request->query('bulan'),
            'tahun' => $request->query('tahun'),
            'unit_id' => $request->query('unit_id'),
        ];

        $perPage = $this->resolvePerPage($request);
        $permohonan = $this->permohonanService->paginatePermohonanPerencanaan($filters, $perPage);

        return $this->paginatedResponse(
            $permohonan,
            'Daftar pengajuan permohonan berhasil dimuat.',
            fn (Permohonan $item): array => $this->formatPermohonanListItem($item),
            ['filters' => $filters]
        );
    }

    public function show(Permohonan $permohonan): JsonResponse
    {
        $detail = $this->permohonanService->getDetailPermohonanPerencanaan($permohonan);

        return $this->successResponse($detail, 'Detail permohonan berhasil dimuat.');
    }

    public function downloadDokumen(Request $request, Permohonan $permohonan): StreamedResponse|JsonResponse
    {
        $user = $request->user();
        $dokumenId = $request->filled('dokumen_id') ? $request->integer('dokumen_id') : null;

        try {
            $info = $this->permohonanService->ambilDokumen($user, $permohonan, $dokumenId);
        } catch (ModelNotFoundException) {
            return $this->errorResponse('Berkas fisik atau rekaman dokumen permohonan tidak ditemukan.', 404);
        }

        $disposition = $request->query('disposition', 'attachment');
        if ($disposition === 'inline') {
            return Storage::disk('local')->response($info['path'], $info['nama_asli']);
        }

        return Storage::disk('local')->download($info['path'], $info['nama_asli']);
    }

    public function approve(VerifikasiPermohonanRequest $request, Permohonan $permohonan): JsonResponse
    {
        $updated = $this->approvalService->approvePermohonanPerencanaan(
            $permohonan,
            $request->user(),
            $request->validated('mak_ids'),
            $request->validated('catatan')
        );

        return $this->successResponse(
            $this->formatPermohonanListItem($updated),
            'Permohonan berhasil diverifikasi dan diteruskan ke tahap berikutnya.'
        );
    }

    public function reject(TolakPermohonanRequest $request, Permohonan $permohonan): JsonResponse
    {
        $updated = $this->approvalService->rejectPermohonanPerencanaan(
            $permohonan,
            $request->user(),
            $request->validated('alasan')
        );

        return $this->successResponse(
            $this->formatPermohonanListItem($updated),
            'Permohonan telah ditolak dan dikembalikan ke pemohon.'
        );
    }

    /**
     * @deprecated Endpoint ini tidak lagi digunakan karena setelah Jenis MAK ditetapkan oleh Perencanaan,
     * Bidang 2 dan PPK menyetujui secara paralel dan sistem meneruskan ke PPBJ secara otomatis setelah keduanya setuju.
     */
    public function kirimPengadaan(Request $request, Permohonan $permohonan): JsonResponse
    {
        $makId = (int) $request->input('mak_id', 1);
        $updated = $this->permohonanService->kirimPengadaanDeprecated($permohonan, $request->user(), $makId);

        return $this->successResponse(
            $this->formatPermohonanListItem($updated),
            'Jenis MAK pengadaan berhasil ditetapkan dan dikirim.'
        );
    }

    /**
     * Melihat detail Dokumen Pengadaan oleh Perencanaan (read-only + konteks perbaikan Jenis MAK).
     */
    public function showPengadaan(Pengadaan $pengadaan): JsonResponse
    {
        $detail = $this->pengadaanService->getDetailPengadaanPerencanaan($pengadaan);

        return $this->successResponse($detail, 'Detail pengadaan berhasil dimuat.');
    }

    /**
     * Memperbaiki Jenis MAK pada Dokumen Pengadaan sebelum disetujui oleh PPK.
     */
    public function updateJenisMakPengadaan(
        PerbaikiJenisMakPengadaanRequest $request,
        Pengadaan $pengadaan
    ): JsonResponse {
        $updated = $this->pengadaanService->perbaikiJenisMakPengadaan(
            $pengadaan,
            $request->user(),
            (int) $request->validated('permohonan_mak_id')
        );

        return $this->successResponse($updated, 'Jenis MAK pada dokumen pengadaan berhasil diperbaiki.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPermohonanListItem(Permohonan $item): array
    {
        $item->loadMissing(['Unit:id,nama', 'Creator:id,nama']);

        $data = [
            'id' => (int) $item->id,
            'unit_id' => (int) $item->unit_id,
            'unit_nama' => (string) ($item->Unit?->nama ?? '-'),
            'unit' => $item->Unit ? [
                'id' => (int) $item->Unit->id,
                'nama' => (string) $item->Unit->nama,
            ] : null,
            'created_by' => (int) $item->created_by,
            'creator' => $item->Creator ? [
                'id' => (int) $item->Creator->id,
                'nama' => (string) $item->Creator->nama,
            ] : null,
            'nomor_surat' => (string) ($item->nomor_surat ?? '-'),
            'judul' => (string) ($item->judul ?? '-'),
            'ringkasan_tujuan' => (string) ($item->ringkasan_tujuan ?? ''),
            'estimasi_anggaran' => (int) ($item->estimasi_anggaran ?? 0),
            'revisi_ke' => (int) ($item->revisi_ke ?? 0),
            'status' => (string) $item->status,
            'created_at' => $item->created_at?->toIso8601String(),
        ];

        if ($item->getAttribute('status_label') !== null) {
            $data['status_label'] = (string) $item->getAttribute('status_label');
        }

        return $data;
    }
}
