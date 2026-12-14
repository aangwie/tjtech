<?php

namespace App\Http\Controllers\Api;

use App\Models\Customer;
use App\Services\MikrotikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class CustomerController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = $this->scopeCustomers(Customer::query(), $user);

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('internet_number', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%");
            });
        }

        $status = (string) $request->query('status', 'all');

        if ($status === 'active' || $status === 'inactive') {
            $query->where('is_active', $status === 'active');
        }

        $customers = $query->orderBy('name')->get();

        return $this->ok(
            $customers->map(fn (Customer $customer) => $this->customerPayload($customer))->values(),
            'Daftar pelanggan dimuat.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'internet_number' => ['required', 'string', 'max:50', 'unique:customers,internet_number'],
                'pppoe_username' => ['required', 'string', 'max:255', 'unique:customers,pppoe_username'],
                'pppoe_password' => ['required', 'string', 'max:255'],
                'profile' => ['nullable', 'string', 'max:255'],
                'monthly_price' => ['required', 'numeric', 'min:0'],
                'phone' => ['nullable', 'string', 'max:255'],
                'address' => ['nullable', 'string'],
                'notes' => ['nullable', 'string'],
                'is_active' => ['sometimes', 'boolean'],
            ]);
        } catch (ValidationException $e) {
            return $this->fail('Data pelanggan tidak valid.', 422, $e->errors());
        }

        $user = $request->user();

        if (!$user->isSuperAdmin()) {
            $admin = $user->isAdmin() ? $user : $user->parent;
            $plan = $admin?->plan;

            if (!$plan) {
                return $this->fail(
                    'Layanan Anda belum diaktifkan (belum memiliki paket).',
                    403
                );
            }

            $customerCount = Customer::withoutGlobalScopes()
                ->where('admin_id', $admin->id)
                ->count();

            if ($customerCount >= (int) $plan->max_customers) {
                return $this->fail(
                    "Limit pelanggan tercapai. Paket {$plan->name} hanya mendukung maksimal {$plan->max_customers} pelanggan.",
                    403
                );
            }
        }

        $profile = !empty($data['profile']) ? $data['profile'] : 'default';
        $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
        $operatorId = $user->isOperator() ? $user->id : null;

        try {
            $customer = DB::transaction(function () use ($data, $profile, $isActive, $operatorId) {
                return Customer::create([
                    'internet_number' => $data['internet_number'],
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? null,
                    'pppoe_username' => $data['pppoe_username'],
                    'pppoe_password' => $data['pppoe_password'],
                    'profile' => $profile,
                    'monthly_price' => (int) $data['monthly_price'],
                    'is_active' => $isActive,
                    'operator_id' => $operatorId,
                    'address' => $data['address'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);
            });
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Gagal menyimpan pelanggan: ' . $e->getMessage(), 500);
        }

        $warning = $this->syncNewSecretToRouter($user, [
            'username' => $data['pppoe_username'],
            'password' => $data['pppoe_password'],
            'profile' => $profile,
            'comment' => $data['name'] . ' (' . $data['internet_number'] . ')',
        ]);

        $this->forgetConnectionStats($user);

        return $this->ok([
            'customer' => $this->customerPayload($customer),
            'warning' => $warning,
        ], 'Pelanggan berhasil ditambahkan.', 201);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        if ($denied = $this->denyOtherOperator($request->user(), $customer)) {
            return $denied;
        }

        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'internet_number' => [
                    'required',
                    'string',
                    'max:50',
                    Rule::unique('customers', 'internet_number')->ignore($customer->id),
                ],
                'profile' => ['nullable', 'string', 'max:255'],
                'monthly_price' => ['required', 'numeric', 'min:0'],
                'phone' => ['nullable', 'string', 'max:255'],
                'address' => ['nullable', 'string'],
                'notes' => ['nullable', 'string'],
                'is_active' => ['sometimes', 'boolean'],
            ]);
        } catch (ValidationException $e) {
            return $this->fail('Data pelanggan tidak valid.', 422, $e->errors());
        }

        $profile = !empty($data['profile'])
            ? $data['profile']
            : ($customer->profile ?: 'default');
        $isActive = array_key_exists('is_active', $data)
            ? (bool) $data['is_active']
            : (bool) $customer->is_active;

        try {
            $customer->update([
                'internet_number' => $data['internet_number'],
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'monthly_price' => (int) $data['monthly_price'],
                'profile' => $profile,
                'address' => $data['address'] ?? null,
                'notes' => $data['notes'] ?? null,
                'is_active' => $isActive,
            ]);
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Gagal memperbarui pelanggan: ' . $e->getMessage(), 500);
        }

        $warning = $this->syncSecretUpdateToRouter($request->user(), $customer, $profile, $isActive);

        $this->forgetConnectionStats($request->user());

        return $this->ok([
            'customer' => $this->customerPayload($customer->refresh()),
            'warning' => $warning,
        ], 'Data pelanggan berhasil diperbarui.');
    }

    public function destroy(Request $request, Customer $customer): JsonResponse
    {
        if ($denied = $this->denyOtherOperator($request->user(), $customer)) {
            return $denied;
        }

        try {
            $customer->delete();
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Gagal menghapus pelanggan: ' . $e->getMessage(), 500);
        }

        $this->forgetConnectionStats($request->user());

        return $this->ok(null, 'Pelanggan berhasil dihapus.');
    }

    private function forgetConnectionStats($user): void
    {
        $tenantId = $user->isOperator() ? ($user->parent_id ?: $user->id) : $user->id;

        Cache::forget("api_connection_stats:{$tenantId}");
    }

    private function syncNewSecretToRouter($user, array $secret): ?string
    {
        try {
            $mikrotik = app(MikrotikService::class);
            $this->setRouterOwner($mikrotik, $user);

            if ($mikrotik->addSecret($secret)) {
                return null;
            }

            return 'Data tersimpan, tetapi sinkronisasi PPPoE ke Mikrotik gagal (router tidak terhubung).';
        } catch (Throwable $e) {
            report($e);

            return 'Data tersimpan, tetapi sinkronisasi PPPoE ke Mikrotik gagal.';
        }
    }

    private function syncSecretUpdateToRouter($user, Customer $customer, string $profile, bool $isActive): ?string
    {
        try {
            $mikrotik = app(MikrotikService::class);
            $this->setRouterOwner($mikrotik, $user);

            $synced = $mikrotik->updateSecret($customer->pppoe_username, [
                'profile' => $profile,
                'disabled' => $isActive ? 'false' : 'true',
            ]);

            if ($synced) {
                return null;
            }

            return 'Data tersimpan, tetapi sinkronisasi perubahan ke Mikrotik gagal (router tidak terhubung).';
        } catch (Throwable $e) {
            report($e);

            return 'Data tersimpan, tetapi sinkronisasi perubahan ke Mikrotik gagal.';
        }
    }

    private function setRouterOwner(MikrotikService $mikrotik, $user): void
    {
        $adminId = $user->isSuperAdmin()
            ? $user->id
            : ($user->isAdmin() ? $user->id : $user->parent_id);

        if ($adminId) {
            $mikrotik->setAdminId($adminId);
        }
    }
}
