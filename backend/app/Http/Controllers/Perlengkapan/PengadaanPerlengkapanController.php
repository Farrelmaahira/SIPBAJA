<?php

namespace App\Http\Controllers\Perlengkapan;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanPenerimaanBarangRequest;
use App\Services\DokumenService;
use App\Services\PerlengkapanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengadaanPerlengkapanController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PerlengkapanService $perlengkapanService,
        private readonly DokumenService $dokumenService,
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
        $resolved = $this->dokumenService->resolvePengadaanDokumen($pengadaan, $dokumenId);

        if (! $resolved['found']) {
            return $this->errorResponse($resolved['error'] ?? 'Dokumen tidak ditemukan.', 404);
        }

        $dokumen = $resolved['dokumen'];

        return $this->dokumenService->streamFile(
            $resolved['disk'],
            $resolved['path'],
            $dokumen->nama_asli ?: 'dokumen.pdf',
            $dokumen->mime_type,
            $disposition,
        );
    }
}
