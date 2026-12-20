<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Support\ApiToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends ApiController
{
    public function login(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);
        } catch (ValidationException $e) {
            return $this->fail('Email dan password wajib diisi dengan benar.', 422, $e->errors());
        }

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $this->fail('Email atau password salah.', 401);
        }

        if (! $user->email_verified_at) {
            return $this->fail(
                'Email Anda belum diverifikasi. Silakan verifikasi melalui website terlebih dahulu.',
                403
            );
        }

        $expiresAt = now()->addDays(30);

        return $this->ok([
            'token' => ApiToken::make($user, $expiresAt),
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => $this->userPayload($user),
        ], 'Login berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->ok([
            'user' => $this->userPayload($request->user()),
        ], 'Sesi aktif.');
    }

    public function logout(Request $request): JsonResponse
    {
        $payload = ApiToken::parse((string) ($request->bearerToken() ?: $request->header('X-Api-Token')));

        if ($payload && ! empty($payload['jti'])) {
            $ttl = max(1, $payload['exp'] - now()->getTimestamp());
            Cache::put('api_token_revoked:'.$payload['jti'], true, $ttl);
        }

        return $this->ok(null, 'Anda telah keluar.');
    }
}
