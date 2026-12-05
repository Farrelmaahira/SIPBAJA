<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UserService
{
    /**
     * @param  array<int, string>  $statuses
     */
    public function paginate(?string $q, array $statuses = [], int $perPage = 10): LengthAwarePaginator
    {
        return User::query()
            ->with(['role:id,nama', 'unit:id,nama'])
            ->when($q, function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->whereLike('nama', "%{$q}%", caseSensitive: false)
                        ->orWhereLike('email', "%{$q}%", caseSensitive: false);
                });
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

    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            return User::create([
                'nama' => $data['nama'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role_id' => $data['role_id'],
                'unit_id' => $data['unit_id'] ?? null,
            ]);
        });
    }

    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data) {
            $user->fill([
                'nama' => $data['nama'],
                'email' => $data['email'],
                'role_id' => $data['role_id'],
                'unit_id' => $data['unit_id'] ?? null,
            ]);

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();

            return $user;
        });
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    public function count(): int
    {
        return User::count();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecentUsers(int $limit = 5): array
    {
        return User::query()
            ->with(['role:id,nama', 'unit:id,nama'])
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(function (User $u): array {
                $isActive = (bool) ($u->isActive ?? true);

                return [
                    'id' => $u->id,
                    'nama' => $u->nama,
                    'email' => $u->email,
                    'role' => $u->role?->nama ?? '-',
                    'unit' => $u->unit?->nama ?? '-',
                    'is_active' => $isActive,
                    'status' => $isActive ? 'aktif' : 'nonaktif',
                    'created_at' => $u->created_at?->toIso8601String(),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getPpkOptions(): array
    {
        return User::query()
            ->whereHas('role', fn ($q) => $q->where('nama', 'PPK'))
            ->orWhereDoesntHave('role') // fallback if no PPK role assigned yet
            ->orderBy('nama')
            ->get(['id', 'nama', 'email'])
            ->toArray();
    }

    public function deactivate($userId): bool
    {
        $user = User::find($userId);

        if (! $user) {
            return false;
        }

        if ($user->isActive) {
            $user->update([
                'isActive' => false,
            ]);

            $user->tokens()->delete();

            if (DB::getSchemaBuilder()->hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            return true;
        }

        return false;
    }

    public function activate($userId): bool
    {
        $user = User::find($userId);

        if (! $user->isActive) {
            $user->update([
                'isActive' => ! $user->isActive,
            ]);

            return true;
        }

        return false;
    }

    public function getProfilPengguna(User $user): User
    {
        return $user->load(['Role', 'Unit']);
    }

    /**
     * Format user profile payload with snake_case keys and ISO 8601 timestamps.
     *
     * @return array<string, mixed>
     */
    public function formatProfilUser(User $user): array
    {
        $loaded = $this->getProfilPengguna($user);

        return [
            'id' => $loaded->id,
            'nama' => $loaded->nama,
            'email' => $loaded->email,
            'role_id' => $loaded->role_id,
            'unit_id' => $loaded->unit_id,
            'is_active' => (bool) ($loaded->isActive ?? true),
            'role' => $loaded->Role ? [
                'id' => $loaded->Role->id,
                'nama' => $loaded->Role->nama,
            ] : null,
            'unit' => $loaded->Unit ? [
                'id' => $loaded->Unit->id,
                'kode' => $loaded->Unit->kode,
                'nama' => $loaded->Unit->nama,
            ] : null,
            'created_at' => $loaded->created_at?->toIso8601String(),
            'updated_at' => $loaded->updated_at?->toIso8601String(),
        ];
    }
}
