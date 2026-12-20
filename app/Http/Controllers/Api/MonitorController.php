<?php

namespace App\Http\Controllers\Api;

use App\Models\Customer;
use App\Services\MikrotikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class MonitorController extends ApiController
{
    /**
     * Data router dipakai bersama oleh seluruh layar Monitor.
     * Cache singkat agar polling dari aplikasi tidak membebani router.
     */
    private const CACHE_TTL = 12;

    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->routerData($user);
        $pppoe = $this->pppoeItems($user, $data);

        return $this->ok([
            'router_connected' => $data['connected'],
            'pppoe_active' => $this->onlineCount($pppoe),
            'dhcp_leases' => count($data['leases']),
            'static_users' => count($data['hotspot_users']),
            'simple_queues' => count($data['queues']),
            'updated_at' => now()->toIso8601String(),
        ], 'Ringkasan monitor dimuat.');
    }

    public function pppoe(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->routerData($user);
        $items = $this->pppoeItems($user, $data);
        $online = $this->onlineCount($items);

        return $this->ok([
            'router_connected' => $data['connected'],
            'total' => count($items),
            'online' => $online,
            'offline' => count($items) - $online,
            'items' => $items,
            'updated_at' => now()->toIso8601String(),
        ], 'Data PPPoE dimuat.');
    }

    public function dhcpLeases(Request $request): JsonResponse
    {
        $data = $this->routerData($request->user());

        return $this->ok([
            'router_connected' => $data['connected'],
            'total' => count($data['leases']),
            'items' => $data['leases'],
            'updated_at' => now()->toIso8601String(),
        ], 'DHCP leases dimuat.');
    }

    public function staticUsers(Request $request): JsonResponse
    {
        $data = $this->routerData($request->user());

        return $this->ok([
            'router_connected' => $data['connected'],
            'total' => count($data['hotspot_users']),
            'items' => $data['hotspot_users'],
            'updated_at' => now()->toIso8601String(),
        ], 'Static user hotspot dimuat.');
    }

    public function simpleQueues(Request $request): JsonResponse
    {
        $data = $this->routerData($request->user());

        return $this->ok([
            'router_connected' => $data['connected'],
            'total' => count($data['queues']),
            'items' => $data['queues'],
            'updated_at' => now()->toIso8601String(),
        ], 'Simple queue dimuat.');
    }

    /**
     * Ambil seluruh data monitor dari Mikrotik (dengan cache singkat).
     *
     * @return array{connected: bool, secrets: array, active: array, leases: array, hotspot_users: array, queues: array}
     */
    private function routerData($user): array
    {
        $ownerId = $this->routerOwnerId($user);
        $cacheKey = "api_monitor_router:{$ownerId}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($ownerId) {
            $result = [
                'connected' => false,
                'secrets' => [],
                'active' => [],
                'leases' => [],
                'hotspot_users' => [],
                'queues' => [],
            ];

            try {
                $mikrotik = app(MikrotikService::class);
                $mikrotik->setAdminId($ownerId);

                if (! $mikrotik->isConnected()) {
                    return $result;
                }

                $result['connected'] = true;
                $result['secrets'] = $this->normalizeSecrets($mikrotik->getSecrets());
                $result['active'] = $mikrotik->getActiveUsers();
                $result['leases'] = $this->mapLeases($mikrotik->getDhcpLeases());
                $result['hotspot_users'] = $this->mapHotspotUsers($mikrotik->getHotspotUsers());
                $result['queues'] = $this->mapQueues($mikrotik->getSimpleQueues());
            } catch (Throwable $e) {
                report($e);
            }

            return $result;
        });
    }

    /**
     * Gabungkan data pelanggan tenant, secret PPP, dan sesi aktif sehingga
     * daftar menampilkan status online/offline seperti halaman web.
     */
    private function pppoeItems($user, array $data): array
    {
        if (! $data['connected']) {
            return [];
        }

        $customers = $this->scopeCustomers(Customer::query(), $user)
            ->get(['name', 'pppoe_username', 'profile', 'is_active']);

        $activeByName = [];

        foreach ($data['active'] as $session) {
            if (is_array($session) && ! empty($session['name'])) {
                $activeByName[(string) $session['name']] = $session;
            }
        }

        $items = [];

        foreach ($customers as $customer) {
            $name = (string) ($customer->pppoe_username ?? '');

            if ($name === '') {
                continue;
            }

            $secret = $data['secrets'][$name] ?? [];
            $session = $activeByName[$name] ?? null;
            $online = $session !== null;

            $items[] = [
                'id' => (string) ($session['.id'] ?? ($secret['.id'] ?? $name)),
                'name' => $name,
                'customer_name' => (string) ($customer->name ?? ''),
                'status' => $online ? 'online' : 'offline',
                'address' => (string) ($session['address'] ?? ($secret['remote-address'] ?? '')),
                'caller_id' => (string) ($session['caller-id'] ?? ''),
                'uptime' => (string) ($session['uptime'] ?? ''),
                'service' => (string) ($session['service'] ?? 'pppoe'),
                'profile' => (string) ($secret['profile'] ?? $customer->profile ?? ''),
                'bytes_in' => (int) ($session['bytes-in'] ?? 0),
                'bytes_out' => (int) ($session['bytes-out'] ?? 0),
                'comment' => (string) ($secret['comment'] ?? ''),
                'disabled' => ($secret['disabled'] ?? 'false') === 'true',
            ];
        }

        usort($items, function (array $a, array $b) {
            if ($a['status'] !== $b['status']) {
                return $a['status'] === 'online' ? -1 : 1;
            }

            return strcmp($a['name'], $b['name']);
        });

        return $items;
    }

    private function onlineCount(array $items): int
    {
        return count(array_filter($items, fn (array $item) => $item['status'] === 'online'));
    }

    private function normalizeSecrets(array $secrets): array
    {
        $map = [];

        foreach ($secrets as $secret) {
            if (! is_array($secret)) {
                continue;
            }

            $name = (string) ($secret['name'] ?? '');

            if ($name !== '') {
                $map[$name] = $secret;
            }
        }

        return $map;
    }

    private function mapLeases(array $leases): array
    {
        $items = [];

        foreach ($leases as $lease) {
            if (! is_array($lease)) {
                continue;
            }

            $items[] = [
                'id' => (string) ($lease['.id'] ?? ''),
                'address' => (string) ($lease['address'] ?? ''),
                'mac_address' => (string) ($lease['mac-address'] ?? ''),
                'host_name' => (string) ($lease['host-name'] ?? ''),
                'status' => (string) ($lease['status'] ?? 'unknown'),
                'expires_after' => (string) ($lease['expires-after'] ?? ''),
                'server' => (string) ($lease['server'] ?? ''),
                'comment' => (string) ($lease['comment'] ?? ''),
                'dynamic' => ($lease['dynamic'] ?? 'false') === 'true',
                'disabled' => ($lease['disabled'] ?? 'false') === 'true',
            ];
        }

        usort($items, fn (array $a, array $b) => strcmp($a['address'], $b['address']));

        return $items;
    }

    private function mapHotspotUsers(array $users): array
    {
        $items = [];

        foreach ($users as $user) {
            if (! is_array($user)) {
                continue;
            }

            $items[] = [
                'id' => (string) ($user['.id'] ?? ''),
                'name' => (string) ($user['name'] ?? ''),
                'profile' => (string) ($user['profile'] ?? ''),
                'uptime' => (string) ($user['uptime'] ?? '0'),
                'bytes_in' => (int) ($user['bytes-in'] ?? 0),
                'bytes_out' => (int) ($user['bytes-out'] ?? 0),
                'comment' => (string) ($user['comment'] ?? ''),
                'limit_uptime' => (string) ($user['limit-uptime'] ?? ''),
                'disabled' => ($user['disabled'] ?? 'false') === 'true',
            ];
        }

        usort($items, fn (array $a, array $b) => strcmp($a['name'], $b['name']));

        return $items;
    }

    private function mapQueues(array $queues): array
    {
        $items = [];

        foreach ($queues as $queue) {
            if (! is_array($queue)) {
                continue;
            }

            [$rateUp, $rateDown] = $this->splitPair((string) ($queue['rate'] ?? ''));
            [$bytesUp, $bytesDown] = $this->splitPair((string) ($queue['bytes'] ?? ''));

            $items[] = [
                'id' => (string) ($queue['.id'] ?? ''),
                'name' => (string) ($queue['name'] ?? ''),
                'target' => (string) ($queue['target'] ?? ''),
                'max_limit' => (string) ($queue['max-limit'] ?? ''),
                'rate_up' => $rateUp,
                'rate_down' => $rateDown,
                'bytes_up' => $bytesUp,
                'bytes_down' => $bytesDown,
                'comment' => (string) ($queue['comment'] ?? ''),
                'disabled' => ($queue['disabled'] ?? 'false') === 'true',
            ];
        }

        usort($items, fn (array $a, array $b) => strcmp($a['name'], $b['name']));

        return $items;
    }

    /**
     * RouterOS mengirim pasangan angka dalam bentuk "angka1/angka2".
     *
     * @return array{0: int, 1: int}
     */
    private function splitPair(string $value): array
    {
        $parts = explode('/', $value);

        return [
            (int) trim($parts[0] ?? '0'),
            (int) trim($parts[1] ?? '0'),
        ];
    }
}
