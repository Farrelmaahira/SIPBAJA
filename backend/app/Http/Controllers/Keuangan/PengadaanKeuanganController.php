<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Pengadaan;
use App\Rules\NonEmptyPdf;
use App\Services\DokumenService;
use App\Services\KeuanganService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengadaanKeuanganController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly KeuanganService $keuanganService,
        private readonly DokumenService $dokumenService,
    ) {}

    /**
     * Menampilkan daftar paket pengadaan yang ditangani Keuangan dengan paginasi, pencarian, dan filter.
     */
    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = $this->resolvePerPage($request, 10, 100);

        $filters = [
            'search' => $request->query('search', $request->query('q', '')),
            'status' => $request->query('status', []),
            'bulan' => $request->query('bulan'),
            'tahun' => $request->query('tahun'),
        ];

        $paginator = $this->keuanganService->getPengadaanList($filters, $page, $perPage);

        return $this->paginatedResponse($paginator, 'Daftar pengadaan keuangan berhasil diambil.');
    }

    /**
     * Menampilkan detail pengadaan untuk role Keuangan.
     */
    public function show(Request $request, int|string $pengadaan): JsonResponse
    {
        $data = $this->keuanganService->getPengadaanDetail($pengadaan);

        return $this->successResponse($data, 'Detail pengadaan keuangan berhasil diambil.');
    }

    /**
     * Menyimpan tanggal pembayaran dan bukti pembayaran untuk paket pengadaan.
     */
    public function storeBuktiBayar(Request $request, int|string $pengadaan): JsonResponse
    {
        Pengadaan::findOrFail($pengadaan);

        Pengadaan::findOrFail($pengadaan);

        $tanggalInput = $request->input('tanggal_pembayaran');
        if (is_array($tanggalInput)) {
            $tanggal = end($tanggalInput) ?: reset($tanggalInput);
            $request->merge(['tanggal_pembayaran' => $tanggal]);
        }

        $isEdit = $request->boolean('is_edit');
        $hasExisting = $request->has('existing_items') && ! empty($request->input('existing_items'));

        $rules = [
            'tanggal_pembayaran' => ['required', 'date', 'before_or_equal:today'],
            'tanggal_pembayaran_list.*' => ['nullable', 'date', 'before_or_equal:today'],
        ];

        if ($isEdit && $hasExisting) {
            $rules['bukti_bayar'] = ['nullable', 'array'];
            $rules['bukti_bayar.*'] = ['bail', 'file', new NonEmptyPdf, 'mimes:pdf,jpg,jpeg,png', 'max:10240'];
        } else {
            $rules['bukti_bayar'] = ['required', 'array', 'min:1'];
            $rules['bukti_bayar.*'] = ['bail', 'file', new NonEmptyPdf, 'mimes:pdf,jpg,jpeg,png', 'max:10240'];
        }

        $request->validate($rules, [
            'tanggal_pembayaran.before_or_equal' => 'Tanggal pembayaran tidak boleh melebihi tanggal hari ini.',
            'tanggal_pembayaran_list.*.before_or_equal' => 'Tanggal pembayaran tidak boleh melebihi tanggal hari ini.',
        ]);

        $buktiFiles = $request->file('bukti_bayar') ?: [];
        if (! is_array($buktiFiles)) {
            $buktiFiles = [$buktiFiles];
        }

        $tanggalList = $request->input('tanggal_pembayaran_list');
        if (! is_array($tanggalList)) {
            $tanggalList = $tanggalList ? [$tanggalList] : [];
        }

        $existingItems = $request->input('existing_items', []);

        $result = $this->keuanganService->simpanBuktiPembayaran(
            $pengadaan,
            [
                'tanggal_pembayaran' => $request->input('tanggal_pembayaran'),
                'tanggal_pembayaran_list' => $tanggalList,
                'is_edit' => $isEdit,
                'existing_items' => $existingItems,
            ],
            $buktiFiles,
            $request->user()
        );

        return $this->createdResponse($result, 'Bukti pembayaran berhasil diunggah dan status pengadaan telah selesai.');
    }

    /**
     * Mengunduh atau menampilkan pratinjau dokumen pengadaan/bukti bayar.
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
