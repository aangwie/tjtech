<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?: $request->header('X-Api-Token');

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak ditemukan. Silakan masuk kembali.',
            ], 401);
        }

        $payload = ApiToken::parse($token);

        if (! $payload) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak valid. Silakan masuk kembali.',
            ], 401);
        }

        if (now()->getTimestamp() >= $payload['exp']) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
            ], 401);
        }

        // Token yang sudah di-revoke (logout) tidak boleh dipakai lagi.
        if (! empty($payload['jti']) && Cache::has($this->revokedKey($payload['jti']))) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
            ], 401);
        }

        $user = User::find($payload['uid']);

        if (! $user || ! hash_equals(ApiToken::passwordVersion($user), $payload['pv'])) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak berlaku lagi. Silakan masuk kembali.',
            ], 401);
        }

        if (! $user->email_verified_at) {
            return response()->json([
                'success' => false,
                'message' => 'Email Anda belum diverifikasi. Hubungi administrator.',
            ], 403);
        }

        // Login tanpa sesi agar TenantScope Eloquent ikut menerapkan
        // filter data sesuai pemilik akun.
        auth()->setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    private function revokedKey(string $jti): string
    {
        return 'api_token_revoked:'.$jti;
    }
}
