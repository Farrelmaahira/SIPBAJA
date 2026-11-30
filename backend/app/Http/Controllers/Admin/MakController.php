<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanMakRequest;
use App\Models\Mak;
use App\Services\MakService;
use App\Services\UserService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MakController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private MakService $maks,
        private UserService $users,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Mak::class);

        $q = $request->query('q');
        $statuses = (array) $request->query('statuses', []);
        $perPage = $this->resolvePerPage($request);

        return $this->paginatedResponse(
            $this->maks->paginate($q, $statuses, $perPage),
            'Daftar MAK berhasil diambil.',
            fn (Mak $mak): array => $this->mapMak($mak),
            [
                'ppk_options' => $this->users->getPpkOptions(),
                'filters' => [
                    'q' => (string) ($q ?? ''),
                    'statuses' => $statuses,
                ],
            ],
        );
    }

    public function store(SimpanMakRequest $request): JsonResponse
    {
        $this->authorize('create', Mak::class);

        $mak = $this->maks->create($request->validated());

        return $this->createdResponse($this->mapMak($mak), 'MAK berhasil ditambahkan.');
    }

    public function update(SimpanMakRequest $request, Mak $mak): JsonResponse
    {
        $this->authorize('update', $mak);

        $mak = $this->maks->update($mak, $request->validated());

        return $this->successResponse($this->mapMak($mak), 'MAK berhasil diubah.');
    }

    public function toggleStatus(Mak $mak): JsonResponse
    {
        $this->authorize('update', $mak);

        $mak = $this->maks->toggleStatus($mak);
        $statusText = $mak->isActive ? 'diaktifkan' : 'dinonaktifkan';

        return $this->successResponse($this->mapMak($mak), "MAK berhasil {$statusText}.");
    }

    public function deactivate(Mak $mak): JsonResponse
    {
        $this->authorize('update', $mak);

        $mak = $this->maks->deactivate($mak);

        return $this->successResponse($this->mapMak($mak), 'MAK berhasil dinonaktifkan.');
    }

    public function activate(Mak $mak): JsonResponse
    {
        $this->authorize('update', $mak);

        $mak = $this->maks->activate($mak);

        return $this->successResponse($this->mapMak($mak), 'MAK berhasil diaktifkan.');
    }

    public function destroy(Mak $mak): JsonResponse
    {
        $this->authorize('delete', $mak);

        if (! $this->maks->delete($mak)) {
            return $this->errorResponse('MAK dipakai permohonan dan tidak bisa dihapus.', 422);
        }

        return $this->deletedResponse('MAK berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapMak(Mak $mak): array
    {
        $mak->loadMissing(['Ppk:id,nama,email']);
        $isActive = (bool) ($mak->isActive ?? true);

        return [
            'id' => $mak->id,
            'kode' => $mak->kode,
            'nama' => $mak->nama,
            'ppk_user_id' => $mak->ppk_user_id,
            'ppk' => $mak->Ppk ? [
                'id' => $mak->Ppk->id,
                'nama' => $mak->Ppk->nama,
                'email' => $mak->Ppk->email,
            ] : null,
            'permohonan_mak_count' => (int) ($mak->permohonan_mak_count ?? 0),
            'is_active' => $isActive,
            'status' => $isActive ? 'aktif' : 'nonaktif',
        ];
    }
}
