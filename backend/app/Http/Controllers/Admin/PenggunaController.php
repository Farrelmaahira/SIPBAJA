<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanPenggunaRequest;
use App\Models\User;
use App\Services\RoleService;
use App\Services\UnitService;
use App\Services\UserService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PenggunaController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private UserService $users,
        private RoleService $roles,
        private UnitService $units,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $q = $request->query('q');
        $statuses = (array) $request->query('statuses', []);
        $perPage = $this->resolvePerPage($request);

        return $this->paginatedResponse(
            $this->users->paginate($q, $statuses, $perPage),
            'Daftar pengguna berhasil diambil.',
            fn (User $user): array => $this->mapUser($user),
            [
                'roles' => $this->roles->getRoleOptions(),
                'units' => $this->units->getUnitOptions(),
                'filters' => [
                    'q' => (string) ($q ?? ''),
                    'statuses' => $statuses,
                ],
            ],
        );
    }

    public function store(SimpanPenggunaRequest $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $user = $this->users->create($request->validated());

        return $this->createdResponse($this->mapUser($user), 'Pengguna berhasil ditambahkan.');
    }

    public function update(SimpanPenggunaRequest $request, User $pengguna): JsonResponse
    {
        $this->authorize('update', $pengguna);

        $validated = $request->validated();

        if ($request->user()?->id === $pengguna->id && (int) ($validated['role_id'] ?? $pengguna->role_id) !== (int) $pengguna->role_id) {
            throw ValidationException::withMessages([
                'role_id' => ['Anda tidak dapat mengubah peran akun Anda sendiri.'],
            ]);
        }

        $user = $this->users->update($pengguna, $validated);

        return $this->successResponse($this->mapUser($user), 'Pengguna berhasil diubah.');
    }

    public function deactivate(User $pengguna): JsonResponse
    {
        $this->authorize('update', $pengguna);

        $this->users->deactivate($pengguna->id);

        return $this->successResponse($this->mapUser($pengguna->fresh()), 'Pengguna berhasil dinonaktifkan.');
    }

    public function activate(User $pengguna): JsonResponse
    {
        $this->authorize('update', $pengguna);

        $this->users->activate($pengguna->id);

        return $this->successResponse($this->mapUser($pengguna->fresh()), 'Pengguna berhasil diaktifkan.');
    }

    public function toggleStatus(User $pengguna): JsonResponse
    {
        $this->authorize('update', $pengguna);

        if ($pengguna->isActive) {
            $this->users->deactivate($pengguna->id);
        } else {
            $this->users->activate($pengguna->id);
        }

        $fresh = $pengguna->fresh();
        $statusText = ! $fresh->isActive ? 'dinonaktifkan' : 'diaktifkan';

        return $this->successResponse($this->mapUser($fresh), "Pengguna berhasil {$statusText}.");
    }

    public function destroy(User $pengguna): JsonResponse
    {
        $this->authorize('delete', $pengguna);

        $this->users->delete($pengguna);

        return $this->deletedResponse('Pengguna berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapUser(User $user): array
    {
        $user->loadMissing(['role:id,nama', 'unit:id,nama']);
        $isActive = (bool) ($user->isActive ?? true);

        return [
            'id' => $user->id,
            'nama' => $user->nama,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'role_nama' => $user->role?->nama,
            'role' => $user->role ? [
                'id' => $user->role->id,
                'nama' => $user->role->nama,
            ] : null,
            'unit_id' => $user->unit_id,
            'unit_nama' => $user->unit?->nama,
            'unit' => $user->unit ? [
                'id' => $user->unit->id,
                'nama' => $user->unit->nama,
            ] : null,
            'is_active' => $isActive,
            'status' => $isActive ? 'aktif' : 'nonaktif',
            'created_at' => $user->created_at?->toIso8601String(),
            'updated_at' => $user->updated_at?->toIso8601String(),
        ];
    }
}
