<?php

namespace App\Http\Controllers\PPBJ;

use App\Http\Controllers\Controller;
use App\Http\Requests\PPBJ\HapusDraftPengadaanRequest;
use App\Http\Requests\PPBJ\SimpanKontrakPengadaanRequest;
use App\Http\Requests\PPBJ\UpdateKlasifikasiPengadaanRequest;
use App\Models\Dokumen;
use App\Models\Pengadaan;
use App\Services\PengadaanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengadaanController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PengadaanService $pengadaanService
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
    public function downloadDokumen(Request $request, string $pengadaanId, string $dokumenId): StreamedResponse|JsonResponse
    {
        $pengadaan = Pengadaan::with(['Kontrak.RencanaPembayaran.Pembayaran', 'Penerimaan'])->findOrFail((int) $pengadaanId);
        $dokumen = Dokumen::findOrFail((int) $dokumenId);

        $pembayaranIds = $pengadaan->Kontrak?->RencanaPembayaran?->pluck('Pembayaran.id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all() ?? [];

        $isPengadaanDoc = ($dokumen->ref_type === 'pengadaan' && (int) $dokumen->ref_id === (int) $pengadaan->id);
        $isPermohonanDoc = ($dokumen->ref_type === 'permohonan' && (int) $dokumen->ref_id === (int) $pengadaan->permohonan_id);
        $isPermohonanMemo = ($dokumen->ref_type === 'approval_permohonan' && (int) $dokumen->ref_id === (int) $pengadaan->permohonan_id);
        $isKontrakDoc = ($dokumen->ref_type === 'kontrak' && (int) $dokumen->ref_id === (int) ($pengadaan->Kontrak?->id ?? 0));
        $isPenerimaanDoc = ($dokumen->ref_type === 'penerimaan_barang' && (int) $dokumen->ref_id === (int) ($pengadaan->Penerimaan?->id ?? 0));
        $isPembayaranDoc = ($dokumen->ref_type === 'pembayaran' && in_array((int) $dokumen->ref_id, $pembayaranIds, true));
        $isApprovalMemo = ($dokumen->ref_type === 'approval_pembayaran' && ((int) $dokumen->ref_id === (int) $pengadaan->id || in_array((int) $dokumen->ref_id, $pembayaranIds, true)));

        if (! $isPengadaanDoc && ! $isPermohonanDoc && ! $isPermohonanMemo && ! $isKontrakDoc && ! $isPenerimaanDoc && ! $isPembayaranDoc && ! $isApprovalMemo) {
            return $this->errorResponse('Dokumen tidak berkaitan dengan pengadaan ini.', 404);
        }

        $namaHash = basename($dokumen->nama_hash);
        $candidates = array_unique(array_filter([
            $dokumen->nama_hash,
            'dokumen/penerimaan/'.$namaHash,
            'dokumen/pembayaran/tagihan/'.$namaHash,
            'dokumen/pembayaran/legalitas/'.$namaHash,
            'dokumen/pembayaran/memo/'.$namaHash,
            'dokumen/pengadaan/'.$namaHash,
            'dokumen_pengadaan/'.$namaHash,
            'dokumen/kontrak/'.$namaHash,
            'dokumen/permohonan/'.$namaHash,
            'dokumen/memo/'.$namaHash,
            'dokumen/permohonan/memo/'.$namaHash,
        ]));

        $disk = 'local';
        $path = null;

        foreach ($candidates as $candidate) {
            if (Storage::disk('local')->exists($candidate)) {
                $path = $candidate;
                $disk = 'local';
                break;
            }
            if (Storage::disk('public')->exists($candidate)) {
                $path = $candidate;
                $disk = 'public';
                break;
            }
        }

        if (! $path) {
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
            'dokumen_tagihan' => 'required|file|mimes:pdf|max:10240',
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
            'dokumen_legalitas' => 'required|file|mimes:pdf|max:10240',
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
