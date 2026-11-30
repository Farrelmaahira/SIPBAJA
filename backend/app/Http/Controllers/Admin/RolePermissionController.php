<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanRolePermissionRequest;
use App\Models\Role;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RolePermissionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private RolePermissionService $assignments) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Role::class);

        $selectedRoleId = (int) $request->query('role_id', 0);
        $matrix = $this->assignments->getMatrixData($selectedRoleId > 0 ? $selectedRoleId : null);

        return $this->successResponse($matrix, 'Data hak akses peran berhasil diambil.');
    }

    public function update(SimpanRolePermissionRequest $request, Role $role): JsonResponse
    {
        $permissionIds = $request->validated()['permission_ids'] ?? [];
        $this->assignments->sync($role, $permissionIds);

        return $this->successResponse([
            'role_id' => $role->id,
            'permission_ids' => array_values(array_map('intval', $permissionIds)),
        ], 'Hak akses berhasil disimpan.');
    }
}
