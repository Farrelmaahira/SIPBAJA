<?php

namespace App\Http\Controllers\PPBJ;

use App\Http\Controllers\Controller;
use App\Http\Requests\PPBJ\HapusDraftPengadaanRequest;
use App\Http\Requests\PPBJ\SimpanKontrakPengadaanRequest;
use App\Http\Requests\PPBJ\UpdateKlasifikasiPengadaanRequest;
use App\Models\Pengadaan;
use App\Rules\NonEmptyPdf;
use App\Services\DokumenService;
use App\Services\PengadaanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengadaanController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PengadaanService $pengadaanService,
        private readonly DokumenService $dokumenService,
    ) {}

    /**
     * Menampilkan daftar pengadaan untuk peran PPBJ dengan fitur pencarian & filter.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [
            'q' => $request->query('q', $request->query('search', '')),
            'status' => $request->query('status'),
            'statuses' => $request->query('statuses', []),
            'bulan' => $request->query('bulan'),
            'tahun' => $request->query('tahun'),
            'review_pp' => $request->query('review_pp'),
        ];

        $perPage = $this->resolvePerPage($request);
        $paginated = $this->pengadaanService->paginatePengadaanPpbj($filters, $perPage);

        return $this->paginatedResponse(
            $paginated,
            'Daftar pengadaan berhasil diambil.',
            fn (Pengadaan $item): array => $this->normalizeNominalsToInt($item->toArray()),
            ['filters' => $filters]
        );
    }

    /**
     * Menampilkan detail terpadu pengadaan untuk PPBJ.
     */
    public function show(string $id): JsonResponse
    {
        $detail = $this->pengadaanService->getDetailPengadaanPpbj((int) $id);
        $normalized = $this->normalizeNominalsToInt($detail->toArray());

        return $this->successResponse($normalized, 'Detail pengadaan berhasil diambil.');
    }

    /**
     * Memperbarui klasifikasi pengadaan & re-upload dokumen pengadaan (status draft/ditolak).
     */
    public function update(UpdateKlasifikasiPengadaanRequest $request, string $id): JsonResponse
    {
        $pengadaan = Pengadaan::findOrFail((int) $id);
        $fileDokumen = $request->file('dokumen');

        $statusLama = $pengadaan->status;
        $updated = $this->pengadaanService->updateKlasifikasiPengadaan(
            $pengadaan,
            $request->validated(),
            $fileDokumen,
            $request->user()
        );

        $message = ($statusLama === 'ditolak' && $updated->status === 'menunggu_review')
            ? 'Dokumen pengadaan revisi berhasil diperbarui dan dikirim kembali ke reviewer.'
            : 'Klasifikasi pengadaan berhasil diperbarui.';

        return $this->successResponse(
            $this->normalizeNominalsToInt($updated->toArray()),
            $message
        );
    }

    /**
     * Menyimpan data vendor, biaya riil, jadwal reminder, dan dokumen pembelian awal.
     */
    public function storeKontrak(SimpanKontrakPengadaanRequest $request, string $id): JsonResponse
    {
        $pengadaan = Pengadaan::findOrFail((int) $id);
        $fileDokumen = $request->file('dokumen');
        $multiDokumen = [
            'dokumen_surat_kontrak' => $request->file('dokumen_surat_kontrak'),
            'dokumen_spk' => $request->file('dokumen_spk'),
            'dokumen_surat_pemesanan' => $request->file('dokumen_surat_pemesanan'),
            'dokumen_kwitansi' => $request->file('dokumen_kwitansi'),
            'dokumen_invoice' => $request->file('dokumen_invoice'),
        ];

        $kontrak = $this->pengadaanService->simpanAtauPerbaruiKontrak(
            $pengadaan,
            $request->validated(),
            $fileDokumen,
            $request->user(),
            $multiDokumen
        );

        return $this->createdResponse(
            $this->normalizeNominalsToInt($kontrak->toArray()),
            'Data kontrak dan vendor berhasil disimpan.'
        );
    }

    /**
     * Memperbarui data vendor, jadwal reminder, atau dokumen pembelian selama belum diterima Perlengkapan.
     */
    public function updateKontrak(SimpanKontrakPengadaanRequest $request, string $id): JsonResponse
    {
        $pengadaan = Pengadaan::findOrFail((int) $id);
        $fileDokumen = $request->file('dokumen');
        $multiDokumen = [
            'dokumen_surat_kontrak' => $request->file('dokumen_surat_kontrak'),
            'dokumen_spk' => $request->file('dokumen_spk'),
            'dokumen_surat_pemesanan' => $request->file('dokumen_surat_pemesanan'),
            'dokumen_kwitansi' => $request->file('dokumen_kwitansi'),
            'dokumen_invoice' => $request->file('dokumen_invoice'),
        ];

        $kontrak = $this->pengadaanService->simpanAtauPerbaruiKontrak(
            $pengadaan,
            $request->validated(),
            $fileDokumen,
            $request->user(),
            $multiDokumen
        );

        return $this->successResponse(
            $this->normalizeNominalsToInt($kontrak->toArray()),
            'Data kontrak dan vendor berhasil diperbarui.'
        );
    }

    /**
     * Mengunduh berkas dokumen pengadaan / dokumen pembelian.
     */
    public function downloadDokumen(Request $request, string $pengadaanId, string $dokumenId): StreamedResponse|BinaryFileResponse|JsonResponse
    {
        $disposition = $request->query('disposition') === 'inline' ? 'inline' : 'attachment';
        $resolved = $this->dokumenService->resolvePengadaanDokumen($pengadaanId, $dokumenId);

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

    /**
     * Menghapus paket pengadaan berstatus draft.
     */
    public function destroy(HapusDraftPengadaanRequest $request, string $id): JsonResponse
    {
        $this->pengadaanService->hapusDraftPengadaan((int) $id, $request->user());

        return $this->deletedResponse('Draft pengadaan berhasil dihapus.');
    }

    /**
     * Mengambil konteks pembayaran, BAST, foto fisik, serta status dual approval (FR-40).
     */
    public function pembayaranContext(string $id): JsonResponse
    {
        $pengadaan = Pengadaan::findOrFail((int) $id);
        $context = $this->pengadaanService->getPembayaranContext($pengadaan);

        return $this->successResponse($context, 'Konteks pembayaran berhasil diambil.');
    }

    /**
     * Mengunggah atau mengunggah ulang dokumen tagihan (FR-41, FR-42).
     */
    public function uploadDokumenTagihan(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'dokumen_tagihan' => ['bail', 'required', 'file', new NonEmptyPdf, 'mimes:pdf', 'max:10240'],
            'nominal' => 'nullable|numeric|min:0',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $pengadaan = Pengadaan::findOrFail((int) $id);
        $result = $this->pengadaanService->uploadDokumenTagihan(
            pengadaan: $pengadaan,
            file: $request->file('dokumen_tagihan'),
            nominal: $request->filled('nominal') ? (float) $request->input('nominal') : null,
            catatan: $request->input('catatan'),
            actor: $request->user()
        );

        $normalized = $this->normalizeNominalsToInt(json_decode(json_encode($result), true) ?? []);

        return $this->successResponse($normalized, 'Dokumen tagihan berhasil diunggah.');
    }

    /**
     * Mengunggah atau mengunggah ulang dokumen legalitas vendor (FR-43, FR-44, FR-45).
     */
    public function uploadLegalitasVendor(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'dokumen_legalitas' => ['bail', 'required', 'file', new NonEmptyPdf, 'mimes:pdf', 'max:10240'],
        ]);

        $pengadaan = Pengadaan::findOrFail((int) $id);
        $result = $this->pengadaanService->uploadLegalitasVendor(
            pengadaan: $pengadaan,
            file: $request->file('dokumen_legalitas'),
            actor: $request->user()
        );

        $normalized = $this->normalizeNominalsToInt(json_decode(json_encode($result), true) ?? []);

        return $this->successResponse($normalized, 'Dokumen legalitas vendor berhasil diunggah.');
    }

    /**
     * Meneruskan pembayaran pengadaan dari PPBJ ke Keuangan setelah disetujui PPK dan Bidang 2.
     */
    public function teruskanPembayaranKeKeuangan(Request $request, string $id): JsonResponse
    {
        $pengadaan = Pengadaan::findOrFail((int) $id);
        $result = $this->pengadaanService->teruskanPembayaranKeKeuangan(
            pengadaan: $pengadaan,
            actor: $request->user()
        );

        $normalized = $this->normalizeNominalsToInt(json_decode(json_encode($result), true) ?? []);

        return $this->successResponse($normalized, 'Pembayaran berhasil diteruskan ke bagian Keuangan.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeNominalsToInt(array $data): array
    {
        $monetaryKeys = ['estimasi_anggaran', 'nominal', 'nominal_kontrak', 'nominal_rencana', 'min_nominal', 'max_nominal'];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->normalizeNominalsToInt($value);
            } elseif (in_array($key, $monetaryKeys, true) && $value !== null && is_numeric($value)) {
                $data[$key] = (int) $value;
            }
        }

        return $data;
    }
}
