<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Throwable;

abstract class ApiController extends Controller
{
    protected function ok(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    protected function fail(string $message, int $status = 400, array $errors = []): JsonResponse
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    protected function userPayload(User $user): array
    {
        $company = null;

        try {
            $company = Company::query()->first();
        } catch (Throwable) {
            // Abaikan bila tabel company belum tersedia.
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'company' => $company?->company_name ?: config('app.name', 'TJTech'),
        ];
    }

    protected function customerPayload(Customer $customer): array
    {
        return [
            'id' => (string) $customer->id,
            'name' => (string) $customer->name,
            'phone' => (string) ($customer->phone ?? ''),
            'internet_number' => (string) ($customer->internet_number ?? ''),
            'monthly_price' => (int) $customer->monthly_price,
            'is_active' => (bool) $customer->is_active,
            'pppoe_username' => (string) ($customer->pppoe_username ?? ''),
            'profile' => (string) ($customer->profile ?? ''),
            'address' => (string) ($customer->address ?? ''),
            'notes' => (string) ($customer->notes ?? ''),
            'joined_at' => optional($customer->created_at)->toIso8601String(),
        ];
    }

    protected function invoicePayload(Invoice $invoice): array
    {
        $price = (int) $invoice->price;

        if ($price <= 0) {
            $price = (int) ($invoice->customer?->monthly_price ?? 0);
        }

        return [
            'id' => (string) $invoice->id,
            'customer_id' => (string) $invoice->customer_id,
            'customer_name' => (string) ($invoice->customer?->name ?? ''),
            'due_date' => Carbon::parse($invoice->due_date)->format('Y-m-d'),
            'price' => $price,
            'status' => $invoice->status === 'paid' ? 'paid' : 'unpaid',
            'paid_amount' => (int) round((float) $invoice->amount_paid),
            'paid_at' => optional($invoice->paid_at)->toIso8601String(),
        ];
    }

    protected function scopeCustomers(Builder $query, User $user): Builder
    {
        if ($user->isOperator()) {
            $query->where('operator_id', $user->id);
        } elseif ($user->isAdmin()) {
            // Defense-in-depth: scope admin juga, walau TenantScope sudah memfilter.
            $query->where('admin_id', $user->id);
        }

        return $query;
    }

    protected function scopeInvoices(Builder $query, User $user): Builder
    {
        if ($user->isOperator()) {
            $query->whereHas('customer', function (Builder $query) use ($user) {
                $query->where('operator_id', $user->id);
            });
        } elseif ($user->isAdmin()) {
            $query->where('admin_id', $user->id);
        }

        return $query;
    }

    protected function denyOtherOperator(User $user, Customer $customer): ?JsonResponse
    {
        if ($user->isOperator() && (int) $customer->operator_id !== (int) $user->id) {
            return $this->fail('Anda tidak memiliki akses ke data pelanggan ini.', 403);
        }

        return null;
    }

    protected function effectivePrice(Invoice $invoice): int
    {
        $price = (int) $invoice->price;

        if ($price <= 0) {
            $price = (int) ($invoice->customer?->monthly_price ?? 0);
        }

        return $price;
    }

    /**
     * ID admin pemilik konfigurasi router/WhatsApp untuk pengguna ini.
     * Operator memakai admin induknya.
     */
    protected function routerOwnerId(User $user): int
    {
        if ($user->isOperator()) {
            return (int) ($user->parent_id ?: $user->id);
        }

        return (int) $user->id;
    }
}
