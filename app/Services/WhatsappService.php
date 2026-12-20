<?php

namespace App\Services;

use App\Models\User;
use App\Models\WhatsappSetting;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class WhatsappService
{
    /**
     * Base URL default gateway WhatsApp (self-hosted Baileys).
     * Cukup host/domain. Path "/server.js" hanyalah nama file entry point
     * Node.js di hosting, BUKAN bagian dari URL API gateway.
     */
    public const DEFAULT_GATEWAY_URL = 'http://gateway.billnesia.com';

    /**
     * Tentukan ID admin/tenant yang memiliki data WhatsApp.
     * Operator memakai data admin (parent)-nya.
     */
    public static function tenantAdminId($user = null): ?int
    {
        $user = $user ?: Auth::user();

        if (! $user) {
            return null;
        }

        if ($user->isOperator()) {
            return $user->parent_id ? (int) $user->parent_id : (int) $user->id;
        }

        return (int) $user->id;
    }

    /**
     * ID sesi WhatsApp per tenant. Superadmin dan setiap tenant memiliki
     * sesi masing-masing sehingga tidak saling bentrok di gateway.
     */
    public static function sessionIdFor(?int $adminId): string
    {
        return 'user-'.($adminId ?: 'guest');
    }

    /**
     * Normalisasi Base URL gateway.
     * Base URL yang dipakai cukup host/domain, contoh:
     *   http://gateway.billnesia.com
     *
     * Jika terlanjur diisi "http://gateway.billnesia.com/server.js"
     * (nama file entry point Node.js), path file tersebut dibuang.
     */
    /**
     * Ambil baris setting milik superadmin (pemilik Base URL gateway global).
     */
    public static function superadminSetting(): ?WhatsappSetting
    {
        $superadminIds = User::where('role', User::ROLE_SUPERADMIN)
            ->pluck('id')
            ->all();

        if (empty($superadminIds)) {
            return null;
        }

        return WhatsappSetting::withoutGlobalScopes()
            ->whereIn('admin_id', $superadminIds)
            ->orderBy('id')
            ->first();
    }

    /**
     * Base URL gateway global yang ditetapkan superadmin (dipakai semua tenant).
     * Fallback ke konstanta default bila belum diset.
     */
    public static function globalGatewayUrl(): string
    {
        $super = self::superadminSetting();
        $url = self::normalizeBaseUrl($super->wa_gateway_url ?? '');

        return $url !== '' ? $url : self::DEFAULT_GATEWAY_URL;
    }

    /**
     * Base URL efektif untuk sebuah setting tenant: pakai milik tenant bila ada,
     * jika tidak gunakan Base URL global superadmin.
     */
    public static function effectiveGatewayUrl(?WhatsappSetting $setting): string
    {
        $own = self::normalizeBaseUrl($setting->wa_gateway_url ?? '');

        return $own !== '' ? $own : self::globalGatewayUrl();
    }

    /**
     * Daftar sesi yang aktif di gateway (dipanggil superadmin untuk ringkasan).
     *
     * @return array{ok: bool, reachable: bool, base_url: string, sessions: array<int, array<string, mixed>>, message: string}
     */
    public static function listGatewaySessions(?string $baseUrl = null, int $timeout = 8): array
    {
        $baseUrl = self::normalizeBaseUrl($baseUrl ?? '') ?: self::globalGatewayUrl();

        if ($baseUrl === '') {
            return [
                'ok' => false,
                'reachable' => false,
                'base_url' => '',
                'sessions' => [],
                'message' => 'Base URL gateway belum diatur.',
            ];
        }

        $result = self::gatewayJsonRequest('GET', $baseUrl.'/sessions', [], $timeout);

        if (! $result['ok']) {
            return [
                'ok' => false,
                'reachable' => false,
                'base_url' => $baseUrl,
                'sessions' => [],
                'message' => self::gatewayErrorMessage($result, '/sessions'),
            ];
        }

        $data = $result['data'] ?? [];
        $sessions = [];

        if (isset($data['sessions']) && is_array($data['sessions'])) {
            $sessions = $data['sessions'];
        } elseif (is_array($data) && array_is_list($data)) {
            $sessions = $data;
        }

        return [
            'ok' => true,
            'reachable' => true,
            'base_url' => $baseUrl,
            'sessions' => $sessions,
            'message' => '',
        ];
    }

    /**
     * Ubah Base URL menjadi sesi default bila belum ada.
     */
    public static function normalizeBaseUrl(?string $url): string
    {
        $url = trim((string) $url);

        if ($url === '' || $url === 'null') {
            return '';
        }

        if (! preg_match('~^https?://~i', $url)) {
            $url = 'http://'.$url;
        }

        // Buang nama file entry point jika ikut dimasukkan.
        $url = preg_replace('~/(server|index)\.js/?$~i', '', $url);
        $url = preg_replace('~/+$~', '', $url);

        return $url;
    }

    public static function gatewayUrl(?WhatsappSetting $setting): string
    {
        return self::effectiveGatewayUrl($setting);
    }

    /**
     * Request JSON ke gateway. Mengembalikan array terstruktur agar pemanggil
     * bisa membedakan "tidak reachable" vs "response tidak valid".
     *
     * @return array{ok: bool, code: int, data: array|null, error: string}
     */
    private static function gatewayJsonRequest(
        string $method,
        string $url,
        array $options = [],
        int $timeout = 8
    ): array {
        try {
            $client = new Client;
            $headers = ['Accept' => 'application/json'];

            // Sertakan API key gateway bila tersedia (wajib bila gateway mengaktifkan auth).
            $gatewayKey = env('WA_GATEWAY_API_KEY');
            if (! empty($gatewayKey)) {
                $headers['X-Gateway-Key'] = $gatewayKey;
            }

            $response = $client->request($method, $url, array_merge([
                'timeout' => $timeout,
                'http_errors' => false,
                'headers' => $headers,
            ], $options));

            $code = $response->getStatusCode();
            $body = (string) $response->getBody();
            $data = json_decode($body, true);

            if ($code >= 400) {
                $error = is_array($data)
                    ? ($data['message'] ?? $data['error'] ?? ('HTTP '.$code))
                    : ('HTTP '.$code);

                return ['ok' => false, 'code' => $code, 'data' => is_array($data) ? $data : null, 'error' => $error];
            }

            if (! is_array($data)) {
                return [
                    'ok' => false,
                    'code' => $code,
                    'data' => null,
                    'error' => 'Response bukan JSON (HTTP '.$code.'). Gunakan Base URL host saja, contoh: http://gateway.billnesia.com',
                ];
            }

            return ['ok' => true, 'code' => $code, 'data' => $data, 'error' => ''];
        } catch (\Exception $e) {
            return ['ok' => false, 'code' => 0, 'data' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Cek apakah sebuah konfigurasi WhatsApp sudah siap dipakai.
     */
    public static function isSettingConfigured($setting): bool
    {
        if (! $setting) {
            return false;
        }

        // Hanya self-gateway yang didukung (API external dinonaktifkan).
        return self::effectiveGatewayUrl($setting) !== '';
    }

    /**
     * Ambil konfigurasi milik tenant TERTENTU tanpa fallback lintas tenant.
     * Ini penting agar notifikasi pelanggan selalu memakai WhatsApp tenant-nya.
     */
    public static function resolveSetting(?int $adminId = null): ?WhatsappSetting
    {
        if (! $adminId) {
            $adminId = self::tenantAdminId();
        }

        if (! $adminId) {
            return null;
        }

        return WhatsappSetting::withoutGlobalScopes()
            ->where('admin_id', $adminId)
            ->first();
    }

    /**
     * Ambil (atau buat) konfigurasi WhatsApp milik tenant.
     */
    public static function settingFor(?int $adminId = null): WhatsappSetting
    {
        $adminId = $adminId ?: self::tenantAdminId();

        $setting = WhatsappSetting::withoutGlobalScopes()->firstOrCreate(
            ['admin_id' => $adminId],
            [
                'wa_provider' => 'gateway',
                // Kolom lama masih NOT NULL, isi string kosong agar insert tetap valid.
                'target_url' => '',
                'api_key' => '',
                // Base URL diwarisi dari setting superadmin (lihat effectiveGatewayUrl()).
                'wa_gateway_url' => '',
                'wa_gateway_status' => 'disconnected',
            ]
        );

        // Rapikan Base URL lama yang terlanjur berakhiran /server.js.
        $currentUrl = (string) ($setting->wa_gateway_url ?? '');
        $normalizedUrl = self::normalizeBaseUrl($currentUrl);

        if ($currentUrl !== '' && $normalizedUrl !== $currentUrl) {
            $setting->forceFill(['wa_gateway_url' => $normalizedUrl])->saveQuietly();
        }

        return $setting;
    }

    /**
     * Kirim pesan WhatsApp memakai konfigurasi tenant pemilik $adminId.
     *
     * @return array{status: bool, message?: string, response?: string}
     */
    public static function send($targetNumber, $message, $adminId = null, int $timeout = 25)
    {
        $adminId = $adminId ?: self::tenantAdminId();

        if (! $adminId) {
            return ['status' => false, 'message' => 'Tenant pengirim WhatsApp tidak diketahui.'];
        }

        $setting = self::resolveSetting($adminId);

        if (! self::isSettingConfigured($setting)) {
            return [
                'status' => false,
                'message' => 'WhatsApp untuk tenant ini belum dikonfigurasi. Atur Base URL gateway terlebih dahulu.',
            ];
        }

        // Format nomor tujuan (pastikan format 62...).
        $targetNumber = preg_replace('/[^0-9]/', '', (string) $targetNumber);

        if (empty($targetNumber)) {
            return ['status' => false, 'message' => 'Nomor HP tujuan kosong atau tidak valid.'];
        }

        if (substr($targetNumber, 0, 1) === '0') {
            $targetNumber = '62'.substr($targetNumber, 1);
        }

        // --- Provider: SELF-HOSTED GATEWAY (Baileys multi-device) ---
        if (($setting->wa_provider ?? 'api') === 'gateway') {
            $baseUrl = self::gatewayUrl($setting);
            $deviceId = self::sessionIdFor($adminId);

            // Kirim dengan beberapa nama field sekaligus agar kompatibel
            // dengan gateway versi device (/send device_id+recipient) maupun
            // gateway multi-session (/send session+number).
            $result = self::gatewayJsonRequest('POST', $baseUrl.'/send', [
                'json' => [
                    'device_id' => $deviceId,
                    'session' => $deviceId,
                    'recipient' => $targetNumber,
                    'nomor_penerima' => $targetNumber,
                    'number' => $targetNumber,
                    'message' => $message,
                    'pesan' => $message,
                ],
            ], max(3, $timeout));

            if ($result['ok'] && (! empty($result['data']['success']) || ! empty($result['data']['status']))) {
                return [
                    'status' => true,
                    'response' => json_encode($result['data']),
                ];
            }

            $error = $result['data']['error']
                ?? $result['data']['message']
                ?? $result['error'];

            Log::error("WA Gateway send failed (tenant {$adminId}, device {$deviceId}): ".$error);

            return ['status' => false, 'message' => 'Gateway Error: '.$error];
        }

        // --- Provider: API EXTERNAL (provider lama) ---
        $url = $setting->target_url;

        if (empty($url)) {
            return ['status' => false, 'message' => 'Target URL API WhatsApp belum diisi pada pengaturan.'];
        }

        $data = [
            'api_key' => $setting->api_key,
            'nomor_pengirim' => $setting->sender_number,
            'nomor_penerima' => $targetNumber,
            'pesan' => $message,
        ];

        try {
            $client = new Client;
            $response = $client->post($url, [
                'form_params' => $data,
                'timeout' => max(3, $timeout),
                'http_errors' => false,
            ]);

            $body = $response->getBody()->getContents();
            Log::info("WA API Response (tenant {$adminId}): ".$body);

            if ($response->getStatusCode() === 200) {
                return ['status' => true, 'response' => $body];
            }

            return ['status' => false, 'message' => 'API Error ('.$response->getStatusCode().'): '.$body];
        } catch (\Exception $e) {
            Log::error("WA API Exception (tenant {$adminId}): ".$e->getMessage());

            return ['status' => false, 'message' => 'Exception: '.$e->getMessage()];
        }
    }

    /**
     * Ubah response mentah gateway menjadi bentuk yang dipakai UI.
     * Gateway mengembalikan status: connected | pending | connecting |
     * initializing | disconnected, plus phone_number dan qr (data URL).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function mapGatewaySession(array $data): array
    {
        $raw = strtolower((string) ($data['status'] ?? 'disconnected'));

        $status = match ($raw) {
            'connected', 'open' => 'connected',
            'pending' => 'pending',
            'initializing', 'connecting', 'qr' => 'connecting',
            default => 'disconnected',
        };

        $mapped = [
            'reachable' => true,
            'status' => $status,
            'raw_status' => $raw,
        ];

        $phone = $data['phone_number'] ?? $data['number'] ?? null;

        if (! empty($phone)) {
            $mapped['number'] = preg_replace('/[^0-9]/', '', (string) $phone);
        }

        if (! empty($data['qr'])) {
            $mapped['qr'] = $data['qr'];
        }

        // Status pending tanpa gambar QR berarti QR belum siap; tampilkan
        // state "menyiapkan" agar UI menunggu, bukan menampilkan tombol kosong.
        if ($mapped['status'] === 'pending' && empty($mapped['qr'])) {
            $mapped['status'] = 'connecting';
        }

        if (! empty($data['message'])) {
            $mapped['message'] = $data['message'];
        }

        return $mapped;
    }

    /**
     * Coba beberapa kandidat request sampai ada yang membalas JSON valid.
     * Dipakai agar aplikasi kompatibel dengan dua gaya API gateway:
     *   - /status/{device}, /qr/{device}, /disconnect/{device}
     *   - /status?session=, /qr, /connect, /logout
     *
     * @param  array<int, array{method: string, url: string, options?: array, timeout?: int}>  $candidates
     * @return array{ok: bool, code: int, data: array|null, error: string}
     */
    private static function firstGatewayOk(array $candidates): array
    {
        $last = ['ok' => false, 'code' => 0, 'data' => null, 'error' => 'Tidak ada endpoint gateway yang dapat dihubungi.'];

        foreach ($candidates as $candidate) {
            $last = self::gatewayJsonRequest(
                $candidate['method'],
                $candidate['url'],
                $candidate['options'] ?? [],
                $candidate['timeout'] ?? 8
            );

            if ($last['ok']) {
                return $last;
            }
        }

        return $last;
    }

    /**
     * Pesan bantuan ketika gateway tidak bisa dibaca / endpoint tidak ada.
     */
    private static function gatewayErrorMessage(array $result, string $endpoint): string
    {
        if ($result['code'] === 0) {
            return 'Tidak dapat terhubung ke gateway. Periksa Base URL dan pastikan server gateway aktif.';
        }

        if ($result['code'] === 404 || $result['data'] === null) {
            return 'Endpoint '.$endpoint.' tidak ditemukan di gateway (HTTP '.$result['code'].'). '
                .'Isi Base URL hanya dengan host, contoh: http://gateway.billnesia.com';
        }

        return $result['error'] ?: ('HTTP '.$result['code']);
    }

    /**
     * Ambil status sesi WhatsApp tenant dari gateway.
     * Jika sesi belum terhubung, gateway diminta menyiapkan QR sehingga QR
     * muncul otomatis selama Base URL dapat dibaca.
     *
     * @return array<string, mixed>
     */
    public static function gatewayStatus(?WhatsappSetting $setting): array
    {
        if (! $setting) {
            return [
                'reachable' => false,
                'status' => 'unconfigured',
                'message' => 'Konfigurasi WhatsApp belum dibuat.',
            ];
        }

        $baseUrl = self::effectiveGatewayUrl($setting);

        if ($baseUrl === '') {
            return [
                'reachable' => false,
                'status' => 'unconfigured',
                'message' => 'Base URL gateway belum diisi.',
            ];
        }

        $session = self::sessionIdFor($setting->admin_id);

        // 1. Cek status sesi (dua gaya endpoint didukung).
        $statusResult = self::firstGatewayOk([
            ['method' => 'GET', 'url' => $baseUrl.'/status/'.rawurlencode($session), 'timeout' => 5],
            ['method' => 'GET', 'url' => $baseUrl.'/status', 'options' => ['query' => ['session' => $session]], 'timeout' => 5],
        ]);

        if (! $statusResult['ok']) {
            Log::warning("WA Gateway status unreachable ({$baseUrl}): ".$statusResult['error']);

            return [
                'reachable' => false,
                'status' => 'offline',
                'session' => $session,
                'base_url' => $baseUrl,
                'message' => 'Base URL tidak dapat dibaca: '.self::gatewayErrorMessage($statusResult, '/status'),
            ];
        }

        $mapped = self::mapGatewaySession($statusResult['data'] ?? []);

        // 2. Sudah terhubung? Tidak perlu membuat QR.
        if ($mapped['status'] === 'connected') {
            return array_merge($mapped, [
                'session' => $session,
                'base_url' => $baseUrl,
            ]);
        }

        // 3. Belum terhubung: minta gateway menyiapkan sesi + QR.
        $qrResult = self::firstGatewayOk([
            ['method' => 'GET', 'url' => $baseUrl.'/qr/'.rawurlencode($session), 'timeout' => 8],
            ['method' => 'POST', 'url' => $baseUrl.'/qr', 'options' => ['json' => ['session' => $session]], 'timeout' => 8],
            ['method' => 'POST', 'url' => $baseUrl.'/connect', 'options' => ['json' => ['session' => $session]], 'timeout' => 8],
        ]);

        if ($qrResult['ok']) {
            $mapped = self::mapGatewaySession($qrResult['data'] ?? []);
        } else {
            // Status tetap bisa dibaca walau QR gagal dibuat; pertahankan status.
            $mapped['reachable'] = true;
            $mapped['message'] = $mapped['message']
                ?? ('QR belum dapat dibuat: '.self::gatewayErrorMessage($qrResult, '/qr'));
        }

        return array_merge($mapped, [
            'session' => $session,
            'base_url' => $baseUrl,
        ]);
    }

    /**
     * Minta gateway memulai sesi tenant (memunculkan QR untuk scan).
     * Memakai endpoint /qr/{session} milik gateway.
     *
     * @return array<string, mixed>
     */
    public static function gatewayConnect(?WhatsappSetting $setting): array
    {
        if (! $setting) {
            return ['reachable' => false, 'status' => 'unconfigured', 'message' => 'Konfigurasi WhatsApp belum dibuat.'];
        }

        $baseUrl = self::effectiveGatewayUrl($setting);

        if ($baseUrl === '') {
            return ['reachable' => false, 'status' => 'unconfigured', 'message' => 'Base URL gateway belum diisi.'];
        }

        $session = self::sessionIdFor($setting->admin_id);

        $result = self::firstGatewayOk([
            ['method' => 'GET', 'url' => $baseUrl.'/qr/'.rawurlencode($session), 'timeout' => 8],
            ['method' => 'POST', 'url' => $baseUrl.'/qr', 'options' => ['json' => ['session' => $session]], 'timeout' => 8],
            ['method' => 'POST', 'url' => $baseUrl.'/connect', 'options' => ['json' => ['session' => $session]], 'timeout' => 8],
        ]);

        if (! $result['ok']) {
            return [
                'reachable' => false,
                'status' => 'offline',
                'session' => $session,
                'base_url' => $baseUrl,
                'message' => 'Gagal meminta sesi ke gateway: '.self::gatewayErrorMessage($result, '/qr'),
            ];
        }

        return array_merge(self::mapGatewaySession($result['data'] ?? []), [
            'session' => $session,
            'base_url' => $baseUrl,
        ]);
    }

    /**
     * Putuskan sesi WhatsApp tenant.
     * Memakai endpoint /disconnect/{session} milik gateway.
     *
     * @return array<string, mixed>
     */
    public static function gatewayLogout(?WhatsappSetting $setting): array
    {
        if (! $setting) {
            return ['reachable' => false, 'status' => 'unconfigured', 'message' => 'Konfigurasi WhatsApp belum dibuat.'];
        }

        $baseUrl = self::effectiveGatewayUrl($setting);

        if ($baseUrl === '') {
            return ['reachable' => false, 'status' => 'unconfigured', 'message' => 'Base URL gateway belum diisi.'];
        }

        $session = self::sessionIdFor($setting->admin_id);

        $result = self::firstGatewayOk([
            ['method' => 'POST', 'url' => $baseUrl.'/disconnect/'.rawurlencode($session), 'timeout' => 15],
            ['method' => 'POST', 'url' => $baseUrl.'/logout', 'options' => ['json' => ['session' => $session]], 'timeout' => 15],
        ]);

        if (! $result['ok']) {
            return [
                'reachable' => false,
                'status' => 'offline',
                'session' => $session,
                'base_url' => $baseUrl,
                'message' => 'Gagal memutus sesi di gateway: '.self::gatewayErrorMessage($result, '/disconnect'),
            ];
        }

        return [
            'reachable' => true,
            'status' => 'disconnected',
            'session' => $session,
            'base_url' => $baseUrl,
            'message' => $result['data']['message'] ?? 'Sesi WhatsApp diputuskan.',
        ];
    }
}
