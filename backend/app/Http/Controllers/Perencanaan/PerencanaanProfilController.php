<?php

namespace App\Http\Controllers\Perencanaan;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerencanaanProfilController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user()->load(['Role', 'Unit']);

        return $this->successResponse([
            'id' => (int) $user->id,
            'nama' => $user->nama,
            'email' => $user->email,
            'role_id' => $user->role_id ? (int) $user->role_id : null,
            'unit_id' => $user->unit_id ? (int) $user->unit_id : null,
            'is_active' => (bool) ($user->isActive ?? true),
            'role' => $user->Role ? [
                'id' => (int) $user->Role->id,
                'nama' => $user->Role->nama,
            ] : null,
            'unit' => $user->Unit ? [
                'id' => (int) $user->Unit->id,
                'nama' => $user->Unit->nama,
            ] : null,
            'created_at' => $user->created_at?->toIso8601String(),
            'updated_at' => $user->updated_at?->toIso8601String(),
        ], 'Profil pengguna berhasil dimuat.');
    }
}
