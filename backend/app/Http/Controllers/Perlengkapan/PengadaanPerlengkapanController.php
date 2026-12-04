<?php

namespace App\Http\Controllers\Perlengkapan;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanPenerimaanBarangRequest;
use App\Models\Dokumen;
use App\Models\Pengadaan;
use App\Services\PerlengkapanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengadaanPerlengkapanController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PerlengkapanService $perlengkapanService,
    ) {}

    /**
     * Menampilkan daftar pengadaan untuk Unit Perlengkapan.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [
            'search' => $request->query('search', $request->query('q', '')),
            'status' => $request->query('status', $request->query('statuses', [])),
            'bulan' => $request->query('bulan'),
            'tahun' => $request->query('tahun'),
        ];

        $page = max($request->integer('page', 1), 1);
        $perPage = $this->resolvePerPage($request, 10, 100);

        $paginator = $this->perlengkapanService->getPengadaanList($filters, $page, $perPage);

        return $this->paginatedResponse($paginator, 'Daftar pengadaan perlengkapan berhasil diambil.');
    }

    /**
     * Menampilkan detail pengadaan untuk Unit Perlengkapan.
     */
    public function show(int|string $pengadaan): JsonResponse
    {
        $data = $this->perlengkapanService->getPengadaanDetail($pengadaan);

        return $this->successResponse($data, 'Detail pengadaan perlengkapan berhasil diambil.');
    }

    /**
     * Menyimpan data penerimaan barang, dokumen BAST/pendukung, dan foto fisik dokumentasi.
     */
    public function storePenerimaan(SimpanPenerimaanBarangRequest $request, int|string $pengadaan): JsonResponse
    {
        $validated = $request->validated();
        $dokumenBarang = $request->file('dokumen_barang', []);
        $dokumentasiFoto = $request->file('dokumentasi_foto', []);

        $result = $this->perlengkapanService->simpanPenerimaanBarang(
            $pengadaan,
            $validated,
            is_array($dokumenBarang) ? $dokumenBarang : [$dokumenBarang],
            is_array($dokumentasiFoto) ? $dokumentasiFoto : ($dokumentasiFoto ? [$dokumentasiFoto] : []),
            $request->user()
        );

        return $this->createdResponse($result, 'Dokumen barang/jasa dan dokumentasi fisik serah terima berhasil disimpan.');
    }

    /**
     * Mengunduh atau melihat dokumen terkait pengadaan atau serah terima barang.
     */
    public function downloadDokumen(Request $request, int|string $pengadaan, int|string $dokumenId): StreamedResponse|BinaryFileResponse|JsonResponse
    {
        $disposition = $request->query('disposition') === 'inline' ? 'inline' : 'attachment';

        if (! is_numeric($pengadaan) || ! is_numeric($dokumenId)) {
            return $this->errorResponse('Dokumen tidak ditemukan.', 404);
        }

        $pengadaanModel = Pengadaan::with(['Kontrak.RencanaPembayaran.Pembayaran', 'Penerimaan'])->find((int) $pengadaan);
        if (! $pengadaanModel) {
            return $this->errorResponse('Pengadaan tidak ditemukan.', 404);
        }

        $dokumen = Dokumen::find((int) $dokumenId);
        if (! $dokumen) {
            return $this->errorResponse('Dokumen tidak ditemukan.', 404);
        }

        $pembayaranIds = $pengadaanModel->Kontrak?->RencanaPembayaran?->pluck('Pembayaran.id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all() ?? [];

        $isPengadaanDoc = ($dokumen->ref_type === 'pengadaan' && (int) $dokumen->ref_id === (int) $pengadaanModel->id);
        $isPermohonanDoc = ($dokumen->ref_type === 'permohonan' && (int) $dokumen->ref_id === (int) $pengadaanModel->permohonan_id);
        $isPermohonanMemo = ($dokumen->ref_type === 'approval_permohonan' && (int) $dokumen->ref_id === (int) $pengadaanModel->permohonan_id);
        $isKontrakDoc = ($dokumen->ref_type === 'kontrak' && (int) $dokumen->ref_id === (int) ($pengadaanModel->Kontrak?->id ?? 0));
        $isPenerimaanDoc = ($dokumen->ref_type === 'penerimaan_barang' && (int) $dokumen->ref_id === (int) ($pengadaanModel->Penerimaan?->id ?? 0));
        $isPembayaranDoc = ($dokumen->ref_type === 'pembayaran' && in_array((int) $dokumen->ref_id, $pembayaranIds, true));
        $isApprovalMemo = ($dokumen->ref_type === 'approval_pembayaran' && ((int) $dokumen->ref_id === (int) $pengadaanModel->id || in_array((int) $dokumen->ref_id, $pembayaranIds, true)));

        if (! $isPengadaanDoc && ! $isPermohonanDoc && ! $isPermohonanMemo && ! $isKontrakDoc && ! $isPenerimaanDoc && ! $isPembayaranDoc && ! $isApprovalMemo) {
            return $this->errorResponse('Dokumen tidak berkaitan dengan pengadaan ini.', 404);
        }

        $possiblePaths = array_unique(array_filter([
            $dokumen->nama_hash,
            $dokumen->ref_type === 'penerimaan_barang' ? "dokumen/penerimaan/{$dokumen->nama_hash}" : null,
            $dokumen->ref_type === 'kontrak' ? "dokumen/kontrak/{$dokumen->nama_hash}" : null,
            "dokumen/pengadaan/{$dokumen->nama_hash}",
            "dokumen_pengadaan/{$dokumen->nama_hash}",
            "dokumen/permohonan/{$dokumen->nama_hash}",
            "dokumen_permohonan/{$dokumen->nama_hash}",
            "dokumen/penerimaan/{$dokumen->nama_hash}",
        ]));

        foreach ($possiblePaths as $path) {
            foreach (['local', 'public'] as $disk) {
                if (Storage::disk($disk)->exists($path)) {
                    $fullPath = Storage::disk($disk)->path($path);

                    if ($disposition === 'inline') {
                        return response()->file(
                            $fullPath,
                            [
                                'Content-Type' => $dokumen->mime_type ?: 'application/pdf',
                                'Content-Disposition' => 'inline; filename="'.($dokumen->nama_asli ?: 'dokumen.pdf').'"',
                            ]
                        );
                    }

                    return Storage::disk($disk)->download(
                        $path,
                        $dokumen->nama_asli ?: 'dokumen.pdf',
                        [
                            'Content-Type' => $dokumen->mime_type ?: 'application/pdf',
                        ]
                    );
                }
            }
        }

        return $this->errorResponse('Dokumen tidak ditemukan.', 404);
    }
}
