<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\Api\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Autentikasi staf Android (hanya Kasir & Kurir aktif yang memiliki cabang) dan terbitkan token Sanctum.
     *
     * @throws ValidationException
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $email = $request->string('email')->toString();
        $throttleKey = Str::transliterate('api_login|'.Str::lower($email).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => __('Terlalu banyak percobaan masuk. Silakan coba lagi dalam :seconds detik.', [
                    'seconds' => $seconds,
                ]),
            ], 429);
        }

        $user = User::query()
            ->with('cabang')
            ->where('email', $email)
            ->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => [__('Email atau kata sandi salah.')],
            ]);
        }

        if (! $user->role->canAccessApi()) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json([
                'message' => __('Hanya akun Kasir dan Kurir yang dapat masuk ke aplikasi Android.'),
            ], 403);
        }

        if (! $user->is_active || $user->cabang_id === null) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json([
                'message' => __('Akun Anda tidak aktif atau belum terikat ke cabang.'),
            ], 403);
        }

        RateLimiter::clear($throttleKey);

        $deviceName = trim($request->string('device_name')->toString()) ?: 'flutter-app';
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'message' => __('Login berhasil.'),
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Ambil profil staf yang sedang terautentikasi via token Sanctum.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('cabang');

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Cabut token Sanctum yang sedang digunakan saat keluar dari aplikasi.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json([
            'message' => __('Logout berhasil.'),
        ]);
    }
}
