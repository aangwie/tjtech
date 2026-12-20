<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression tests untuk temuan audit keamanan (IDOR, webhook, role, API).
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $email = 'admin1@test.local'): User
    {
        return User::create([
            'name' => 'Admin Satu',
            'email' => $email,
            'password' => 'rahasia123',
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
        ]);
    }

    private function customerFor(User $admin): Customer
    {
        return Customer::withoutGlobalScopes()->create([
            'admin_id' => $admin->id,
            'name' => 'Pelanggan '.$admin->id,
            'internet_number' => 'NET-'.$admin->id,
            'pppoe_username' => 'pppoe-'.$admin->id,
            'pppoe_password' => 'secret',
            'monthly_price' => 150000,
            'is_active' => true,
        ]);
    }

    public function test_invoice_download_publik_tanpa_signature_ditolak(): void
    {
        $admin = $this->admin();
        $customer = $this->customerFor($admin);
        $invoice = Invoice::withoutGlobalScopes()->create([
            'admin_id' => $admin->id,
            'customer_id' => $customer->id,
            'due_date' => now()->startOfMonth()->addDays(5)->toDateString(),
            'price' => 150000,
            'status' => 'unpaid',
        ]);

        // Tanpa signed URL / token -> 403
        $this->get("/invoice/{$invoice->id}/download")->assertStatus(403);
    }

    public function test_admin_tidak_bisa_akses_invoice_tenant_lain(): void
    {
        $adminA = $this->admin('a@test.local');
        $adminB = $this->admin('b@test.local');
        $customerB = $this->customerFor($adminB);
        $invoiceB = Invoice::withoutGlobalScopes()->create([
            'admin_id' => $adminB->id,
            'customer_id' => $customerB->id,
            'due_date' => now()->toDateString(),
            'price' => 100000,
            'status' => 'unpaid',
        ]);

        // TenantScope menyembunyikan invoice milik admin lain -> 404 (tidak bocor & tidak diproses).
        $this->actingAs($adminA)
            ->post("/billing/{$invoiceB->id}/pay")
            ->assertStatus(404);
    }

    public function test_operator_tidak_bisa_akses_billing_bulk_admin(): void
    {
        $admin = $this->admin();
        $operator = User::create([
            'name' => 'Operator',
            'email' => 'op@test.local',
            'password' => 'rahasia123',
            'role' => User::ROLE_OPERATOR,
            'parent_id' => $admin->id,
            'email_verified_at' => now(),
        ]);

        // CheckRole mengembalikan redirect (302) untuk non-JSON; yang penting bukan 200.
        $response = $this->actingAs($operator)
            ->post('/billing/bulk-update-due-date', [
                'ids' => [],
                'due_date' => now()->toDateString(),
            ]);

        $this->assertTrue(in_array($response->status(), [302, 403], true));
    }

    public function test_webhook_midtrans_tanpa_signature_ditolak(): void
    {
        PaymentSetting::create([
            'active_provider' => 'midtrans',
            'midtrans_server_key' => 'SB-Mid-server-TESTKEY',
            'midtrans_client_key' => 'SB-Mid-client-TEST',
            'is_active' => true,
        ]);

        $this->postJson('/payment/webhook', [
            'transaction_status' => 'settlement',
            'order_id' => 'order-xyz',
            'status_code' => '200',
            'gross_amount' => '100000',
            'custom_field1' => json_encode(['user_id' => 1, 'plan_id' => 1, 'cycle' => 'annual']),
        ])->assertStatus(403);
    }

    public function test_api_send_message_tanpa_token_ditolak(): void
    {
        $this->postJson('/api/send-message', [
            'number' => '08120000000',
            'message' => 'halo',
        ])->assertStatus(401);
    }
}
