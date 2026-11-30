<?php

namespace App\Http\Controllers\Pemohon;

use App\Http\Controllers\Controller;
use App\Http\Requests\RevisiPermohonanRequest;
use App\Http\Requests\SimpanPermohonanRequest;
use App\Models\Permohonan;
use App\Services\PermohonanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PermohonanPemohonController extends Controller
{
    public function __construct(
        private PermohonanService $permohonanService,
    ) {}

    /**
     * Menampilkan formulir pembuatan permohonan baru untuk Pemohon.
     */
    public function create(Request $request): JsonResponse
    {
        return $this->successResponse(null, 'Formulir permohonan baru.');
    }

    /**
     * Menampilkan daftar seluruh permohonan pengadaan untuk Pemohon.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $status = $request->input('status');
        $search = $request->input('search');
        $tahun = $request->filled('tahun') ? (int) $request->input('tahun') : null;
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        $perPage = $this->resolvePerPage($request);

        $permohonanList = $this->permohonanService->daftarPermohonan($user, $status, $search, $tahun, $bulan, $perPage);

        return $this->paginatedResponse(
            $permohonanList,
            'Daftar permohonan pengadaan berhasil dimuat.',
            fn (Permohonan $item): array => $this->formatPermohonan($item),
            [
                'filters' => [
                    'status' => $status ?? 'semua',
                    'search' => $search ?? '',
                    'tahun' => $tahun,
                    'bulan' => $bulan,
                ],
            ]
        );
    }

    /**
     * Menampilkan detail lengkap permohonan pengadaan untuk Pemohon.
     */
    public function show(Request $request, Permohonan $permohonan): JsonResponse
    {
        $user = $request->user();
        $detail = $this->permohonanService->detailPermohonan($user, $permohonan);

        return $this->successResponse($detail, 'Detail permohonan pengadaan berhasil dimuat.');
    }

    /**
     * Mengunduh atau menampilkan pratinjau berkas surat permohonan.
     */
    public function downloadDokumen(Request $request, Permohonan $permohonan): StreamedResponse
    {
        $user = $request->user();
        $info = $this->permohonanService->ambilDokumen($user, $permohonan);

        $disposition = $request->query('disposition', 'attachment');
        if ($disposition === 'inline') {
            return Storage::disk('local')->response($info['path'], $info['nama_asli']);
        }

        return Storage::disk('local')->download($info['path'], $info['nama_asli']);
    }

    /**
     * Menyimpan permohonan baru melalui PermohonanService.
     */
    public function store(SimpanPermohonanRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $file = $request->file('file_dokumen');

        $permohonan = $this->permohonanService->simpanPermohonan($user, $validated, $file);

        return $this->createdResponse(
            $this->formatPermohonan($permohonan),
            'Permohonan pengadaan berhasil dikirim dan masuk antrean verifikasi.'
        );
    }

    /**
     * Memperbarui permohonan yang belum diproses/disetujui atau ditolak dan mengajukan ulang melalui PermohonanService.
     */
    public function update(RevisiPermohonanRequest $request, Permohonan $permohonan): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $file = $request->file('file_dokumen');

        $statusLama = $permohonan->status;
        $updatedPermohonan = $this->permohonanService->revisiPermohonan($user, $permohonan, $validated, $file);

        $message = $statusLama === 'ditolak'
            ? 'Permohonan pengadaan berhasil diperbaiki dan diajukan ulang.'
            : 'Permohonan pengadaan berhasil diperbarui.';

        return $this->successResponse($this->formatPermohonan($updatedPermohonan), $message);
    }

    /**
     * Menghapus permohonan pengadaan untuk Pemohon.
     */
    public function destroy(Request $request, Permohonan $permohonan): JsonResponse
    {
        $user = $request->user();
        $this->permohonanService->hapusPermohonan($user, $permohonan);

        return $this->deletedResponse('Permohonan pengadaan berhasil dihapus.');
    }

    /**
     * Memetakan model Permohonan ke payload JSON standar.
     *
     * @return array<string, mixed>
     */
    private function formatPermohonan(Permohonan $permohonan): array
    {
        $data = [
            'id' => (int) $permohonan->id,
            'unit_id' => (int) $permohonan->unit_id,
            'created_by' => (int) $permohonan->created_by,
            'nomor_surat' => $permohonan->nomor_surat,
            'judul' => $permohonan->judul,
            'ringkasan_tujuan' => $permohonan->ringkasan_tujuan,
            'estimasi_anggaran' => (int) $permohonan->estimasi_anggaran,
            'revisi_ke' => (int) ($permohonan->revisi_ke ?? 0),
            'status' => (string) $permohonan->status,
            'created_at' => $permohonan->created_at?->toIso8601String(),
        ];

        if ($permohonan->getAttribute('status_label') !== null) {
            $data['status_label'] = $permohonan->getAttribute('status_label');
        }

        if ($permohonan->relationLoaded('Dokumen')) {
            $data['dokumen'] = $permohonan->Dokumen->map(fn ($doc): array => [
                'id' => (int) $doc->id,
                'ref_type' => $doc->ref_type,
                'ref_id' => (int) $doc->ref_id,
                'tipe_dokumen' => $doc->tipe_dokumen,
                'versi' => (int) ($doc->versi ?? 1),
                'nama_asli' => $doc->nama_asli,
                'mime_type' => $doc->mime_type,
                'ukuran_bytes' => (int) ($doc->ukuran_bytes ?? 0),
                'created_at' => $doc->created_at?->toIso8601String(),
            ])->values()->all();
        }

        return $data;
    }
}
