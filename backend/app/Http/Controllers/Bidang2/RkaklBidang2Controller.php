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

        return $this->successResponse([
            'active_doc' => $data['active_doc'],
            'history' => $data['history'],
        ], 'Dokumen RKAKL berhasil diambil.');
    }

    public function downloadDokumen(Request $request, ?Dokumen $dokumen = null): StreamedResponse|BinaryFileResponse
    {
        $fileInfo = $this->dokumenService->ambilDokumenRkakl($dokumen);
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
