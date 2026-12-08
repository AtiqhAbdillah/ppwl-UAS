<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * POST /api/login
     * Login menggunakan email atau username dan mengembalikan Sanctum Bearer Token.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'       => ['required', 'string'], // bisa berisi email/username
            'password'    => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return $this->errorResponse(
                "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
                429
            );
        }

        $loginInput = $credentials['email'];
        $password = $credentials['password'];

        $user = User::withTrashed()
            ->where('email', $loginInput)
            ->orWhere('username', $loginInput)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey);

            return $this->errorResponse('Email/Username atau password salah.', 401);
        }

        if ($user->trashed() || $user->status === 'tidak aktif') {
            return $this->errorResponse(
                'Akun Anda saat ini sedang dinonaktifkan. Silakan hubungi Super Admin.',
                403
            );
        }

        RateLimiter::clear($throttleKey);

        $deviceName = $credentials['device_name'] ?? ($request->userAgent() ?: 'api-client');
        $token = $user->createToken($deviceName)->plainTextToken;

        return $this->successResponse([
            'token'      => $token,
            'token_type' => 'Bearer',
            'user'       => $this->formatUser($user),
        ], 'Login berhasil.');
    }

    /**
     * GET /api/me
     * Mengambil profil & hak akses admin yang sedang login.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->successResponse(
            $this->formatUser($request->user()),
            'Data profil pengguna berhasil diambil.'
        );
    }

    /**
     * POST /api/logout
     * Menghapus token Sanctum yang sedang digunakan saat ini.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->successResponse(null, 'Logout berhasil.');
    }

    /**
     * Format data user yang aman dikembalikan ke client.
     */
    protected function formatUser(User $user): array
    {
        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'username'   => $user->username,
            'email'      => $user->email,
            'role'       => $user->role,
            'status'     => $user->status,
            'privileges' => $user->isSuperAdmin()
                ? User::fullPrivileges()
                : ($user->privileges ?? []),
        ];
    }

    protected function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower((string) $request->input('email')) . '|' . $request->ip());
    }
}