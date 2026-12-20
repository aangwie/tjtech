<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Throwable;

/**
 * Token API mobile bersifat stateless: payload dienkripsi dengan APP_KEY
 * sehingga tidak membutuhkan tabel tambahan. Token otomatis tidak berlaku
 * ketika password pengguna berubah atau masa berlakunya habis.
 */
class ApiToken
{
    public static function make(User $user, CarbonInterface $expiresAt): string
    {
        return Crypt::encryptString(json_encode([
            'uid' => $user->id,
            'exp' => $expiresAt->getTimestamp(),
            'pv' => self::passwordVersion($user),
            'jti' => (string) Str::uuid(),
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @return array{uid: int, exp: int, pv: string, jti: string}|null
     */
    public static function parse(string $token): ?array
    {
        try {
            $payload = json_decode(
                Crypt::decryptString($token),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (Throwable) {
            return null;
        }

        if (! is_array($payload) || empty($payload['uid']) || empty($payload['exp'])) {
            return null;
        }

        return [
            'uid' => (int) $payload['uid'],
            'exp' => (int) $payload['exp'],
            'pv' => (string) ($payload['pv'] ?? ''),
            'jti' => (string) ($payload['jti'] ?? ''),
        ];
    }

    public static function passwordVersion(User $user): string
    {
        return substr(hash('sha256', (string) $user->password), 0, 16);
    }
}
