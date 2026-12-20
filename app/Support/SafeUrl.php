<?php

namespace App\Support;

/**
 * Validasi URL outbound untuk mencegah SSRF ke host internal/privat.
 */
class SafeUrl
{
    public static function isAllowedOutbound(?string $url): bool
    {
        $url = trim((string) $url);
        if ($url === '') {
            return true; // kosong = tidak ada request
        }

        $parts = parse_url($url);
        if (! $parts || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = $parts['host'];

        // Tolak localhost / nama host internal umum.
        $lowerHost = strtolower($host);
        if (in_array($lowerHost, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)
            || str_ends_with($lowerHost, '.local')
            || str_ends_with($lowerHost, '.internal')) {
            return false;
        }

        // Jika host berupa IP, tolak rentang privat/loopback/link-local.
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }

            return true;
        }

        // Resolve DNS dan tolak bila mengarah ke IP privat.
        $ips = @gethostbynamel($host) ?: [];
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
