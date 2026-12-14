<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@uji.test',
            'password' => 'rahasia123',
            'role' => User::ROLE_SUPERADMIN,
            'email_verified_at' => now(),
        ]);
    }

    private function loginToken(): string
    {
        $this->makeUser();

        $response = $this->postJson('/api/login', [
            'email' => 'admin@uji.test',
            'password' => 'rahasia123',
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        return $response->json('data.token');
    }

    public function test_login_ditolak_dengan_password_salah(): void
    {
        $this->makeUser();

        $this->postJson('/api/login', [
            'email' => 'admin@uji.test',
            'password' => 'salah',
        ])->assertStatus(401)->assertJsonPath('success', false);
    }

    public function test_endpoint_terlindungi_tanpa_token(): void
    {
        $this->getJson('/api/customers')->assertStatus(401);
    }

    public function test_daftar_dan_kelola_pelanggan_serta_tagihan(): void
    {
        $token = $this->loginToken();
        $headers = ['Authorization' => "Bearer {$token}"];

        $customer = Customer::create([
            'name' => 'Pelanggan Uji',
            'phone' => '0812000111',
            'internet_number' => 'TJ-TEST-1',
            'pppoe_username' => 'ujipppoe',
            'pppoe_password' => 'secret',
            'monthly_price' => 200000,
            'is_active' => true,
        ]);

        $invoice = Invoice::create([
            'customer_id' => $customer->id,
            'due_date' => now()->startOfMonth()->addDays(9)->toDateString(),
            'price' => 200000,
            'status' => 'unpaid',
        ]);

        $this->withHeaders($headers)
            ->getJson('/api/customers')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Pelanggan Uji');

        $this->withHeaders($headers)
            ->getJson('/api/invoices')
            ->assertOk()
            ->assertJsonPath('data.0.customer_id', (string) $customer->id);

        $this->withHeaders($headers)
            ->getJson('/api/stats')
            ->assertOk()
            ->assertJsonPath('data.total_customers', 1)
            ->assertJsonPath('data.connected_customers', 1)
            ->assertJsonPath('data.disconnected_customers', 0)
            ->assertJsonPath('data.router_connected', false)
            ->assertJsonPath('data.source', 'database');

        $this->withHeaders($headers)
            ->getJson('/api/monitor')
            ->assertOk()
            ->assertJsonPath('data.router_connected', false)
            ->assertJsonPath('data.pppoe_active', 0)
            ->assertJsonPath('data.dhcp_leases', 0)
            ->assertJsonPath('data.static_users', 0)
            ->assertJsonPath('data.simple_queues', 0);

        foreach ([
            '/api/monitor/pppoe',
            '/api/monitor/dhcp-leases',
            '/api/monitor/static-users',
            '/api/monitor/simple-queues',
        ] as $path) {
            $this->withHeaders($headers)
                ->getJson($path)
                ->assertOk()
                ->assertJsonPath('data.router_connected', false)
                ->assertJsonPath('data.total', 0)
                ->assertJsonPath('data.items', []);
        }

        $created = $this->withHeaders($headers)
            ->postJson('/api/customers', [
                'name' => 'Pelanggan Baru',
                'internet_number' => 'TJ-TEST-2',
                'pppoe_username' => 'ujibaru',
                'pppoe_password' => 'secret2',
                'profile' => 'Home 20 Mbps',
                'monthly_price' => 250000,
                'phone' => '0812000222',
                'is_active' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.customer.name', 'Pelanggan Baru');

        $newId = $created->json('data.customer.id');

        $this->withHeaders($headers)
            ->putJson("/api/customers/{$newId}", [
                'name' => 'Pelanggan Diubah',
                'internet_number' => 'TJ-TEST-2',
                'monthly_price' => 300000,
                'profile' => 'Home 30 Mbps',
                'phone' => '0812000333',
                'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.customer.name', 'Pelanggan Diubah')
            ->assertJsonPath('data.customer.monthly_price', 300000);

        $this->withHeaders($headers)
            ->patchJson("/api/invoices/{$invoice->id}/paid", ['paid' => true])
            ->assertOk()
            ->assertJsonPath('data.invoice.status', 'paid')
            ->assertJsonPath('data.invoice.paid_amount', 200000)
            ->assertJsonPath('data.whatsapp.sent', false);

        $this->withHeaders($headers)
            ->patchJson("/api/invoices/{$invoice->id}/paid", ['paid' => false])
            ->assertOk()
            ->assertJsonPath('data.invoice.status', 'unpaid')
            ->assertJsonPath('data.invoice.paid_amount', 0);

        $this->withHeaders($headers)
            ->deleteJson("/api/customers/{$newId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('customers', ['id' => $newId]);
    }
}
