<?php

namespace App\Http\Controllers\Bidang2;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bidang2\SetujuiPembayaranBidang2Request;
use App\Http\Requests\Bidang2\SetujuPermohonanBidang2Request;
use App\Http\Requests\Bidang2\TolakPermohonanBidang2Request;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Services\ApprovalService;
use App\Services\Bidang2Service;
use App\Services\PengadaanService;
use App\Support\ApiResponse;
use App\Support\RoleStatusMapper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengajuanBidang2Controller extends Controller
{
    use ApiResponse;

    public function __construct(
        private Bidang2Service $bidang2Service,
        private PengadaanService $pengadaanService,
        private ApprovalService $approvalService,
    ) {}

    /**
     * Menampilkan daftar seluruh pengajuan permohonan untuk Bidang 2.
     */
    public function index(Request $request): JsonResponse
    {
        $status = (string) $request->query('status', 'semua');
        $search = (string) ($request->query('search') ?? $request->query('q') ?? '');
        $perPage = $this->resolvePerPage($request);

        $permohonanList = $this->bidang2Service->getPengajuanList($status, $search, $perPage);

        return $this->paginatedResponse(
            $permohonanList,
            'Daftar pengajuan permohonan berhasil diambil.',
            function (Permohonan $item): array {
                return [
                    'id' => $item->id,
                    'nomor_surat' => (string) ($item->nomor_surat ?? '-'),
                    'judul' => (string) ($item->judul ?? '-'),
                    'ringkasan_tujuan' => (string) ($item->ringkasan_tujuan ?? ''),
                    'unit_id' => $item->unit_id,
                    'unit_nama' => (string) ($item->Unit?->nama ?? '-'),
                    'estimasi_anggaran' => (int) ($item->estimasi_anggaran ?? 0),
                    'status' => (string) $item->status,
                    'status_label' => (string) ($item->status_label ?? $item->status),
                    'dokumen' => $item->Dokumen,
                    'created_at' => $item->created_at ? Carbon::parse($item->created_at)->toIso8601String() : null,
                ];
            },
            [
                'filters' => [
                    'status' => $status,
                    'search' => $search,
                ],
            ]
        );
    }

    /**
     * Menampilkan detail lengkap permohonan pengadaan untuk Bidang 2.
     */
    public function show(Request $request, Permohonan $permohonan): JsonResponse
    {
        $detail = $this->bidang2Service->getDetailPengajuan($permohonan);

        return $this->successResponse($detail, 'Detail pengajuan permohonan berhasil diambil.');
    }

    /**
     * Menyetujui permohonan pengadaan dengan mengunggah memo persetujuan.
     */
    public function approve(SetujuPermohonanBidang2Request $request, Permohonan $permohonan): JsonResponse
    {
        $user = $request->user();
        $fileMemo = $request->file('file_memo');

        $updatedPermohonan = $this->bidang2Service->setujuPengajuan($user, $permohonan, $fileMemo);

        return $this->successResponse(
            $updatedPermohonan,
            'Permohonan berhasil disetujui dan memo persetujuan telah tersimpan.'
        );
    }

    /**
     * Menolak permohonan pengadaan dengan menyertakan catatan alasan penolakan.
     */
    public function reject(TolakPermohonanBidang2Request $request, Permohonan $permohonan): JsonResponse
    {
        $user = $request->user();
        $alasan = $request->validated('alasan');

        $updatedPermohonan = $this->bidang2Service->tolakPengajuan($user, $permohonan, $alasan);

        return $this->successResponse(
            $updatedPermohonan,
            'Permohonan berhasil ditolak dan catatan telah diteruskan ke pemohon serta Perencanaan.'
        );
    }

    /**
     * Menampilkan daftar seluruh paket pengadaan untuk Bidang 2 dengan filter dan paginasi server-side.
     */
    public function indexPengadaan(Request $request): JsonResponse
    {
        $search = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        $status = $request->query('status');
        $statuses = $request->query('statuses');
        $perPage = $this->resolvePerPage($request);

        $query = Pengadaan::with(['Permohonan.unit', 'Jenis', 'Metode', 'Level', 'Kontrak.RencanaPembayaran.Pembayaran']);

        if (is_array($statuses) && $statuses !== []) {
            RoleStatusMapper::applyPengadaanFilter($query, 'Bidang 2', $statuses);
        } elseif (is_string($status) && $status !== '' && $status !== 'semua') {
            RoleStatusMapper::applyPengadaanFilter($query, 'Bidang 2', explode(',', $status));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                if (preg_match('/^PGD-(\d+)$/i', $search, $matches)) {
                    $q->orWhere('id', (int) $matches[1]);
                } elseif (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }

                $q->orWhereHas('Permohonan', function ($pq) use ($search) {
                    $pq->whereLike('nomor_surat', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('judul', "%{$search}%", caseSensitive: false)
                        ->orWhereHas('Unit', function ($uq) use ($search) {
                            $uq->whereLike('nama', "%{$search}%", caseSensitive: false);
                        });
                });
            });
        }

        $paginator = $query->orderBy('id', 'desc')->paginate($perPage)->withQueryString();

        return $this->paginatedResponse(
            $paginator,
            'Daftar pengadaan berhasil diambil.',
            function (Pengadaan $item): array {
                $mapped = RoleStatusMapper::mapPengadaan('Bidang 2', $item);
                $nominal = $item->Kontrak?->nominal_kontrak !== null
                    ? (int) $item->Kontrak->nominal_kontrak
                    : (int) ($item->nominal ?? 0);

                return [
                    'id' => $item->id,
                    'nomor_pengadaan' => sprintf('PGD-%04d', $item->id),
                    'nomor_permohonan' => $item->Permohonan?->nomor_surat ?? '-',
                    'judul' => $item->Permohonan?->judul ?? '-',
                    'unit_nama' => $item->Permohonan?->unit?->nama ?? '-',
                    'nominal' => $nominal,
                    'status' => $mapped['status'],
                    'status_label' => $mapped['status_label'],
                    'created_at' => $item->created_at ? Carbon::parse($item->created_at)->toIso8601String() : null,
                ];
            },
            [
                'filters' => [
                    'search' => $search,
                    'status' => is_string($status) && $status !== '' ? $status : 'semua',
                    'statuses' => is_array($statuses) ? array_values($statuses) : [],
                ],
            ]
        );
    }

    /**
     * Menampilkan detail lengkap pengadaan untuk Bidang 2 (termasuk status & tracking FR-05).
     */
    public function showPengadaan(Request $request, Pengadaan $pengadaan): JsonResponse
    {
        $detail = $this->pengadaanService->getDetailPengadaanLengkap($pengadaan, $request->user());
        $normalized = $this->normalizeNominalsToInt(json_decode(json_encode($detail), true) ?? []);

        return $this->successResponse($normalized, 'Detail pengadaan berhasil diambil.');
    }

    /**
     * Menampilkan konteks lengkap peninjauan pembayaran & riwayat pengadaan untuk Bidang 2 (FR-55).
     */
    public function pembayaranReview(Pengadaan $pengadaan): JsonResponse
    {
        $context = $this->pengadaanService->getPembayaranContext($pengadaan);

        return $this->successResponse($context, 'Konteks peninjauan pembayaran berhasil diambil.');
    }

    /**
     * Menyetujui dokumen pembayaran pengadaan oleh Bidang 2 dengan mengunggah memo (FR-56).
     */
    public function approvePembayaran(SetujuiPembayaranBidang2Request $request, Pengadaan $pengadaan): JsonResponse
    {
        $updated = $this->approvalService->approvePembayaranBidang2(
            $pengadaan,
            $request->user(),
            $request->file('memo'),
            $request->validated('catatan')
        );

        return $this->successResponse(
            PengadaanService::normalizeNominalsToInt($updated->toArray()),
            'Dokumen pembayaran beserta Memo Persetujuan Bidang 2 berhasil disetujui.'
        );
    }

    /**
     * Menolak dokumen pembayaran pengadaan oleh Bidang 2 dengan alasan spesifik (FR-57).
     */
    public function rejectPembayaran(Request $request, Pengadaan $pengadaan): JsonResponse
    {
        $request->validate([
            'alasan' => 'required|string|min:5|max:1000',
        ], [
            'alasan.required' => 'Alasan penolakan dokumen pembayaran wajib diisi.',
            'alasan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $updated = $this->approvalService->rejectPembayaranBidang2(
            $pengadaan,
            $request->user(),
            (string) $request->input('alasan')
        );

        return $this->successResponse(
            PengadaanService::normalizeNominalsToInt($updated->toArray()),
            'Dokumen pembayaran telah ditolak oleh Bidang 2 beserta catatan revisi.'
        );
    }

    /**
     * Mengubah seluruh nilai nominal Rupiah pada array detail menjadi integer.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeNominalsToInt(array $data): array
    {
        $monetaryKeys = ['estimasi_anggaran', 'nominal', 'nominal_kontrak', 'nominal_rencana'];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->normalizeNominalsToInt($value);
            } elseif (in_array($key, $monetaryKeys, true) && $value !== null && is_numeric($value)) {
                $data[$key] = (int) $value;
            }
        }

        return $data;
    }

    /**
     * Mengunduh atau menampilkan pratinjau dokumen memo persetujuan Bidang 2.
     */
    public function downloadMemo(Request $request, Permohonan $permohonan): StreamedResponse
    {
        $memo = $this->bidang2Service->ambilMemo($permohonan);
        $disposition = $request->query('disposition', 'attachment');

        if ($disposition === 'inline') {
            return Storage::disk('local')->response($memo['path'], $memo['nama_asli']);
        }

        return Storage::disk('local')->download($memo['path'], $memo['nama_asli']);
    }
}
