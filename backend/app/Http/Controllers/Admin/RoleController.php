<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanRoleRequest;
use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private RoleService $roles) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        $q = $request->query('q');
        $statuses = (array) $request->query('statuses', []);
        $perPage = $this->resolvePerPage($request);

        return $this->paginatedResponse(
            $this->roles->paginate($q, $statuses, $perPage),
            'Daftar peran berhasil diambil.',
            fn (Role $role): array => $this->mapRole($role),
            [
                'filters' => [
                    'q' => (string) ($q ?? ''),
                    'statuses' => $statuses,
                ],
            ],
        );
    }

    public function store(SimpanRoleRequest $request): JsonResponse
    {
        $this->authorize('create', Role::class);

        $role = $this->roles->create($request->validated());

        return $this->createdResponse($this->mapRole($role), 'Peran berhasil ditambahkan.');
    }

    public function update(SimpanRoleRequest $request, Role $role): JsonResponse
    {
        $this->authorize('update', $role);

        $role = $this->roles->update($role, $request->validated());

        return $this->successResponse($this->mapRole($role), 'Peran berhasil diubah.');
    }

    public function toggleStatus(Role $role): JsonResponse
    {
        $this->authorize('update', $role);

        $role = $this->roles->toggleStatus($role);
        $statusText = $role->isActive ? 'diaktifkan' : 'dinonaktifkan';

        return $this->successResponse($this->mapRole($role), "Peran berhasil {$statusText}.");
    }

    public function deactivate(Role $role): JsonResponse
    {
        $this->authorize('update', $role);

        $role = $this->roles->deactivate($role);

        return $this->successResponse($this->mapRole($role), 'Peran berhasil dinonaktifkan.');
    }

    public function activate(Role $role): JsonResponse
    {
        $this->authorize('update', $role);

        $role = $this->roles->activate($role);

        return $this->successResponse($this->mapRole($role), 'Peran berhasil diaktifkan.');
    }

    public function destroy(Role $role): JsonResponse
    {
        $this->authorize('delete', $role);

        if (! $this->roles->delete($role)) {
            return $this->errorResponse('Peran dipakai pengguna dan tidak bisa dihapus.', 422);
        }

        return $this->deletedResponse('Peran berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRole(Role $role): array
    {
        $isActive = (bool) ($role->isActive ?? true);

        return [
            'id' => $role->id,
            'nama' => $role->nama,
            'users_count' => (int) ($role->users_count ?? 0),
            'permissions_count' => (int) ($role->permissions_count ?? 0),
            'is_active' => $isActive,
            'status' => $isActive ? 'aktif' : 'nonaktif',
            'created_at' => $role->created_at?->toIso8601String(),
            'updated_at' => $role->updated_at?->toIso8601String(),
        ];
    }
}
