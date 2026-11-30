<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanUnitRequest;
use App\Models\Unit;
use App\Services\UnitService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnitKerjaController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private UnitService $units) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Unit::class);

        $q = $request->query('q');
        $statuses = (array) $request->query('statuses', []);
        $perPage = $this->resolvePerPage($request);

        return $this->paginatedResponse(
            $this->units->paginate($q, $statuses, $perPage),
            'Daftar unit kerja berhasil diambil.',
            fn (Unit $unit): array => $this->mapUnit($unit),
            [
                'filters' => [
                    'q' => (string) ($q ?? ''),
                    'statuses' => $statuses,
                ],
            ],
        );
    }

    public function store(SimpanUnitRequest $request): JsonResponse
    {
        $this->authorize('create', Unit::class);

        $unit = $this->units->create($request->validated());

        return $this->createdResponse($this->mapUnit($unit), 'Unit kerja berhasil ditambahkan.');
    }

    public function update(SimpanUnitRequest $request, Unit $unit): JsonResponse
    {
        $this->authorize('update', $unit);

        $unit = $this->units->update($unit, $request->validated());

        return $this->successResponse($this->mapUnit($unit), 'Unit kerja berhasil diubah.');
    }

    public function toggleStatus(Unit $unit): JsonResponse
    {
        $this->authorize('update', $unit);

        $unit = $this->units->toggleStatus($unit);
        $statusText = $unit->isActive ? 'diaktifkan' : 'dinonaktifkan';

        return $this->successResponse($this->mapUnit($unit), "Unit kerja berhasil {$statusText}.");
    }

    public function deactivate(Unit $unit): JsonResponse
    {
        $this->authorize('update', $unit);

        $unit = $this->units->deactivate($unit);

        return $this->successResponse($this->mapUnit($unit), 'Unit kerja berhasil dinonaktifkan.');
    }

    public function activate(Unit $unit): JsonResponse
    {
        $this->authorize('update', $unit);

        $unit = $this->units->activate($unit);

        return $this->successResponse($this->mapUnit($unit), 'Unit kerja berhasil diaktifkan.');
    }

    public function destroy(Unit $unit): JsonResponse
    {
        $this->authorize('delete', $unit);

        if (! $this->units->delete($unit)) {
            return $this->errorResponse('Unit kerja dipakai pengguna atau permohonan dan tidak bisa dihapus.', 422);
        }

        return $this->deletedResponse('Unit kerja berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapUnit(Unit $unit): array
    {
        $isActive = (bool) ($unit->isActive ?? true);

        return [
            'id' => $unit->id,
            'nama' => $unit->nama,
            'users_count' => (int) ($unit->users_count ?? 0),
            'is_active' => $isActive,
            'status' => $isActive ? 'aktif' : 'nonaktif',
        ];
    }
}
