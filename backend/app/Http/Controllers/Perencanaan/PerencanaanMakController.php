<?php

namespace App\Http\Controllers\Perencanaan;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanJenisMakRequest;
use App\Models\Mak;
use App\Services\MakService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerencanaanMakController extends Controller
{
    public function __construct(
        private MakService $makService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $q = (string) $request->query('q', '');
        $status = (string) $request->query('status', '');
        $perPage = $this->resolvePerPage($request);
        $maks = $this->makService->paginateUntukPerencanaan($q, $status, $perPage);
        $ppkOptions = $this->makService->getOpsiPpk();

        return $this->paginatedResponse(
            $maks,
            'Daftar Jenis MAK berhasil dimuat.',
            fn (Mak $mak): array => $this->formatMak($mak),
            [
                'ppk_options' => $ppkOptions,
                'filters' => ['q' => $q, 'status' => $status],
            ]
        );
    }

    public function store(SimpanJenisMakRequest $request): JsonResponse
    {
        $mak = $this->makService->simpanJenisMakPerencanaan($request->validated());

        return $this->createdResponse($this->formatMak($mak), 'Jenis MAK baru berhasil ditambahkan.');
    }

    public function update(SimpanJenisMakRequest $request, Mak $mak): JsonResponse
    {
        $mak = $this->makService->ubahJenisMakPerencanaan($mak, $request->validated());

        return $this->successResponse($this->formatMak($mak), 'Jenis MAK berhasil diperbarui.');
    }

    public function destroy(Mak $mak): JsonResponse
    {
        $this->makService->hapusJenisMakPerencanaan($mak);

        return $this->deletedResponse('Jenis MAK berhasil dihapus.');
    }

    public function toggleStatus(Mak $mak): JsonResponse
    {
        $mak = $this->makService->toggleStatus($mak);
        $statusText = $mak->isActive ? 'diaktifkan' : 'dinonaktifkan';

        return $this->successResponse($this->formatMak($mak), "Jenis MAK berhasil {$statusText}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMak(Mak $mak): array
    {
        $mak->loadMissing(['Ppk:id,nama,email']);

        return [
            'id' => (int) $mak->id,
            'kode' => $mak->kode,
            'nama' => $mak->nama,
            'ppk_user_id' => $mak->ppk_user_id ? (int) $mak->ppk_user_id : null,
            'ppk' => $mak->Ppk ? [
                'id' => (int) $mak->Ppk->id,
                'nama' => $mak->Ppk->nama,
                'email' => $mak->Ppk->email,
            ] : null,
            'permohonan_mak_count' => (int) ($mak->permohonan_mak_count ?? 0),
            'is_active' => (bool) ($mak->isActive ?? true),
        ];
    }
}
