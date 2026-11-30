<?php

namespace App\Services;

use App\Models\Role;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class RoleService
{
    /**
     * @param  array<int, string>  $statuses
     */
    public function paginate(?string $q, array $statuses = [], int $perPage = 10): LengthAwarePaginator
    {
        return Role::query()
            ->withCount(['Users', 'Permissions'])
            ->when($q, function ($query, $q) {
                $query->whereLike('nama', "%{$q}%", caseSensitive: false);
            })
            ->when($statuses, function ($query) use ($statuses) {
                $query->whereIn('isActive', array_unique(array_map(
                    fn (string $status) => $status === 'aktif',
                    $statuses,
                )));
            })
            ->orderBy('nama')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Role
    {
        return DB::transaction(function () use ($data) {
            return Role::create(['nama' => $data['nama']]);
        });
    }

    public function update(Role $role, array $data): Role
    {
        return DB::transaction(function () use ($role, $data) {
            $role->update(['nama' => $data['nama']]);

            return $role;
        });
    }

    public function deactivate(Role $role): Role
    {
        return DB::transaction(function () use ($role) {
            $role->update(['isActive' => false]);

            return $role->fresh();
        });
    }

    public function activate(Role $role): Role
    {
        return DB::transaction(function () use ($role) {
            $role->update(['isActive' => true]);

            return $role->fresh();
        });
    }

    public function toggleStatus(Role $role): Role
    {
        return DB::transaction(function () use ($role) {
            $role->update(['isActive' => ! ($role->isActive ?? true)]);

            return $role->fresh();
        });
    }

    public function delete(Role $role): bool
    {
        if ($role->Users()->exists()) {
            return false;
        }

        $role->Permissions()->detach();
        $role->delete();

        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRoleOptions(): array
    {
        return Role::query()
            ->orderBy('nama')
            ->get(['id', 'nama'])
            ->toArray();
    }
}
