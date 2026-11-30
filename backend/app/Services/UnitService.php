<?php

namespace App\Services;

use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UnitService
{
    /**
     * @param  array<int, string>  $statuses
     */
    public function paginate(?string $q, array $statuses = [], int $perPage = 10): LengthAwarePaginator
    {
        return Unit::query()
            ->withCount('Users')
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

    public function create(array $data): Unit
    {
        return DB::transaction(function () use ($data) {
            return Unit::create(['nama' => $data['nama']]);
        });
    }

    public function update(Unit $unit, array $data): Unit
    {
        return DB::transaction(function () use ($unit, $data) {
            $unit->update(['nama' => $data['nama']]);

            return $unit;
        });
    }

    public function delete(Unit $unit): bool
    {
        if ($unit->Users()->exists() || $unit->Permohonan()->exists()) {
            return false;
        }

        $unit->delete();

        return true;
    }

    public function deactivate(Unit $unit): Unit
    {
        return DB::transaction(function () use ($unit) {
            $unit->update(['isActive' => false]);

            return $unit->fresh();
        });
    }

    public function activate(Unit $unit): Unit
    {
        return DB::transaction(function () use ($unit) {
            $unit->update(['isActive' => true]);

            return $unit->fresh();
        });
    }

    public function toggleStatus(Unit $unit): Unit
    {
        return DB::transaction(function () use ($unit) {
            $unit->update(['isActive' => ! ($unit->isActive ?? true)]);

            return $unit->fresh();
        });
    }

    public function count(): int
    {
        return Unit::count();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getUnitOptions(): array
    {
        return Unit::query()
            ->orderBy('nama')
            ->get(['id', 'nama'])
            ->toArray();
    }
}
