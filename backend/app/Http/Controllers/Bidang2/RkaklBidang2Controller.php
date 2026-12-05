<?php

namespace App\Http\Controllers\Bidang2;

use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Services\DokumenService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RkaklBidang2Controller extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly DokumenService $dokumenService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $this->dokumenService->getRkaklData(
            downloadPrefix: '/api/v1/bidang-2/rkakl/dokumen',
        );

        $defaultTahun = (int) date('Y');
        $activeDoc = $data['active_doc'] ? array_merge($data['active_doc'], [
            'tahun_anggaran' => (int) ($data['active_doc']['tahun_anggaran'] ?? $defaultTahun),
            'nomor_dokumen' => 'RKAKL-'.$defaultTahun,
            'perihal' => 'Rencana Kerja dan Anggaran',
            'tanggal' => $data['active_doc']['created_at'] ?? null,
            'diperbarui_oleh' => 'Unit Perencanaan',
            'status' => 'Aktif',
            'total_halaman' => 24,
            'download_url' => '/api/v1/bidang-2/rkakl/dokumen?disposition=attachment',
            'view_url' => '/api/v1/bidang-2/rkakl/dokumen?disposition=inline',
        ]) : null;

        $history = array_map(
            fn (array $item): array => array_merge($item, [
                'tahun_anggaran' => (int) ($item['tahun_anggaran'] ?? $defaultTahun),
                'nomor_dokumen' => 'RKAKL-'.$defaultTahun,
            ]),
            $data['history'] ?? [],
        );

        return $this->successResponse([
            'active_doc' => $activeDoc,
            'history' => $history,
        ], 'Dokumen RKAKL berhasil diambil.');
    }

    public function downloadDokumen(Request $request, ?Dokumen $dokumen = null): StreamedResponse|BinaryFileResponse
    {
        $fileInfo = $this->dokumenService->ambilDokumenRkakl($dokumen, generateSampleIfMissing: false);
        $disposition = $request->query('disposition', 'attachment') === 'inline' ? 'inline' : 'attachment';

        return $this->dokumenService->streamFile(
            'local',
            $fileInfo['path'],
            $fileInfo['nama_asli'],
            'application/pdf',
            $disposition,
        );
    }
}
