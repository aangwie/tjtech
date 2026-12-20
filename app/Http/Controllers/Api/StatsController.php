<?php

namespace App\Http\Controllers\Api;

use App\Models\Customer;
use App\Services\MikrotikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class StatsController extends ApiController
{
    /**
     * Ringkasan koneksi pelanggan: tersambung (online) dan putus (offline).
     *
     * Data online diambil dari sesi PPPoE aktif di Mikrotik melalui server.
     * Jika router tidak dapat dijangkau, jumlah pelanggan aktif di database
     * dipakai sebagai perkiraan agar dashboard tetap dapat ditampilkan.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = $this->scopeCustomers(Customer::query(), $user);
        $total = (clone $query)->count();

        $tenantId = $this->routerOwnerId($user);
        $roleKey = (int) $user->id.':'.($user->role ?? 'user');

        // Cache key menyertakan identitas user/role agar operator tidak menerima cache admin.
        $cacheKey = "api_connection_stats:{$tenantId}:{$roleKey}";

        $stats = Cache::remember($cacheKey, 60, function () use ($query) {
            $routerConnected = false;
            $online = null;

            try {
                $mikrotik = app(MikrotikService::class);
                $routerConnected = $mikrotik->isConnected();

                if ($routerConnected) {
                    $usernames = (clone $query)
                        ->whereNotNull('pppoe_username')
                        ->where('pppoe_username', '<>', '')
                        ->pluck('pppoe_username')
                        ->all();

                    $allowed = array_flip($usernames);
                    $online = 0;

                    foreach ($mikrotik->getActiveUsers() as $active) {
                        $name = is_array($active) ? ($active['name'] ?? null) : null;

                        if ($name !== null && isset($allowed[$name])) {
                            $online++;
                        }
                    }
                }
            } catch (Throwable $e) {
                report($e);
            }

            if ($online === null) {
                $online = (clone $query)->where('is_active', true)->count();
            }

            return [
                'online' => max(0, (int) $online),
                'router_connected' => $routerConnected,
            ];
        });

        $online = min($total, (int) ($stats['online'] ?? 0));

        return $this->ok([
            'total_customers' => $total,
            'connected_customers' => $online,
            'disconnected_customers' => max(0, $total - $online),
            'router_connected' => (bool) ($stats['router_connected'] ?? false),
            'source' => ! empty($stats['router_connected']) ? 'router' : 'database',
        ], 'Statistik koneksi pelanggan dimuat.');
    }
}
