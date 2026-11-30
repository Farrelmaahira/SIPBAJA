<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AuthController extends Controller
{
    /**
     * Format a User model into the standardized snake_case API payload.
     *
     * @return array<string, mixed>
     */
    public static function formatUser(User $user): array
    {
        $user->loadMissing('Role');

        return [
            'id' => $user->id,
            'nama' => $user->nama,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'unit_id' => $user->unit_id,
            'is_active' => (bool) ($user->isActive ?? true),
            'role' => $user->Role ? [
                'id' => $user->Role->id,
                'nama' => $user->Role->nama,
            ] : null,
            'created_at' => $user->created_at?->toIso8601String(),
            'updated_at' => $user->updated_at?->toIso8601String(),
        ];
    }

    public function show(): JsonResponse
    {
        return $this->successResponse(null, 'Please login via POST /api/v1/login');
    }

    public function store(LoginRequest $request, AuthService $authService): JsonResponse
    {
        $validated = $request->validated();
        $remember = (bool) ($validated['remember'] ?? false);

        $user = $authService->attemptLogin($validated['login'], $validated['password'], $request->ip(), $remember);
        $role = str_replace(' ', '', strtolower($user->Role->nama ?? ''));

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $expiresAt = $remember
            ? now()->addDays(30)
            : now()->addMinutes((int) config('session.lifetime', 60));
        $token = $user->createToken('auth_token', ['*'], $expiresAt);

        return $this->successResponse([
            'user' => self::formatUser($user),
            'role' => $role,
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
        ], 'Login berhasil.');
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            $currentToken = $user->currentAccessToken();
            if ($currentToken && method_exists($currentToken, 'delete')) {
                $currentToken->delete();
            }
        }

        $bearerToken = $request->bearerToken();
        if ($bearerToken) {
            /** @var class-string<PersonalAccessToken> $model */
            $model = Sanctum::$personalAccessTokenModel;
            $tokenInstance = $model::findToken($bearerToken);
            $tokenInstance?->delete();
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->deletedResponse('Logout berhasil.');
    }
}
