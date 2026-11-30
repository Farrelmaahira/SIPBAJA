<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanMetodePengadaanRequest;
use App\Models\MetodePengadaan;
use App\Services\MetodePengadaanService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MetodePengadaanController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly MetodePengadaanService $metodeService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MetodePengadaan::class);

        $q = $request->query('q', $request->query('search', ''));
        $statuses = (array) $request->query('statuses', []);
        $perPage = $this->resolvePerPage($request);

        return $this->paginatedResponse(
            $this->metodeService->paginate($q, $perPage, $statuses),
            'Daftar metode pengadaan berhasil diambil.',
            fn (MetodePengadaan $metode): array => $this->mapMetode($metode),
            [
                'filters' => ['q' => (string) ($q ?? ''), 'statuses' => $statuses],
            ],
        );
    }

    public function store(SimpanMetodePengadaanRequest $request): JsonResponse
    {
        $this->authorize('create', MetodePengadaan::class);

        $metode = $this->metodeService->create($request->validated());

        return $this->createdResponse($this->mapMetode($metode), 'Metode pengadaan berhasil ditambahkan.');
    }

    public function update(SimpanMetodePengadaanRequest $request, MetodePengadaan $metode_pengadaan): JsonResponse
    {
        $this->authorize('update', $metode_pengadaan);

        $metode = $this->metodeService->update($metode_pengadaan, $request->validated());

        return $this->successResponse($this->mapMetode($metode), 'Metode pengadaan berhasil diubah.');
    }

    public function toggleStatus(MetodePengadaan $metode_pengadaan): JsonResponse
    {
        $this->authorize('update', $metode_pengadaan);

        $metode = $this->metodeService->toggleStatus($metode_pengadaan);

        $statusText = $metode->isActive ? 'diaktifkan' : 'dinonaktifkan';

        return $this->successResponse($this->mapMetode($metode), "Metode pengadaan berhasil {$statusText}.");
    }

    public function deactivate(MetodePengadaan $metode_pengadaan): JsonResponse
    {
        $this->authorize('update', $metode_pengadaan);

        $metode = $this->metodeService->deactivate($metode_pengadaan);

        return $this->successResponse($this->mapMetode($metode), 'Metode pengadaan berhasil dinonaktifkan.');
    }

    public function activate(MetodePengadaan $metode_pengadaan): JsonResponse
    {
        $this->authorize('update', $metode_pengadaan);

        $metode = $this->metodeService->activate($metode_pengadaan);

        return $this->successResponse($this->mapMetode($metode), 'Metode pengadaan berhasil diaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapMetode(MetodePengadaan $metode): array
    {
        $isActive = (bool) ($metode->isActive ?? true);

        return [
            'id' => $metode->id,
            'nama' => $metode->nama,
            'pengadaan_count' => (int) ($metode->pengadaan_count ?? 0),
            'is_active' => $isActive,
            'status' => $isActive ? 'aktif' : 'nonaktif',
        ];
    }
}
