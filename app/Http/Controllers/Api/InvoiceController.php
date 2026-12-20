<?php

namespace App\Http\Controllers\Api;

use App\Models\BalanceTopup;
use App\Models\BillingPayment;
use App\Models\Invoice;
use App\Services\WhatsappService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Throwable;

class InvoiceController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = $this->scopeInvoices(Invoice::with('customer'), $user);

        $status = (string) $request->query('status', 'all');

        if ($status === 'paid' || $status === 'unpaid') {
            $query->where('status', $status);
        }

        if ($request->filled('month')) {
            $query->whereMonth('due_date', (int) $request->query('month'));
        }

        if ($request->filled('year')) {
            $query->whereYear('due_date', (int) $request->query('year'));
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', (int) $request->query('customer_id'));
        }

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->whereHas('customer', function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('internet_number', 'like', "%{$search}%");
            });
        }

        $invoices = $query
            ->orderByDesc('due_date')
            ->orderByDesc('id')
            ->get();

        return $this->ok(
            $invoices->map(fn (Invoice $invoice) => $this->invoicePayload($invoice))->values(),
            'Daftar tagihan dimuat.'
        );
    }

    public function setPaid(Request $request, Invoice $invoice): JsonResponse
    {
        $invoice->load('customer');

        if (! $invoice->customer) {
            return $this->fail('Pelanggan untuk tagihan ini tidak ditemukan.', 404);
        }

        if ($denied = $this->denyOtherOperator($request->user(), $invoice->customer)) {
            return $denied;
        }

        try {
            $data = $request->validate([
                'paid' => ['required', 'boolean'],
            ]);
        } catch (ValidationException $e) {
            return $this->fail('Status pembayaran tidak valid.', 422, $e->errors());
        }

        $paid = (bool) $data['paid'];
        $adminId = $request->user()->id;
        $notifyPaid = false;
        $whatsapp = null;

        try {
            if ($paid && $invoice->status !== 'paid') {
                $notifyPaid = true;

                DB::transaction(function () use ($invoice, $adminId) {
                    $price = $this->effectivePrice($invoice);
                    $remaining = max(0, $price - (float) $invoice->amount_paid);

                    $invoice->update([
                        'status' => 'paid',
                        'amount_paid' => $price,
                        'underpayment' => 0,
                        'payment_method' => 'manual',
                        'paid_at' => now(),
                    ]);

                    if ($remaining > 0) {
                        BillingPayment::create([
                            'invoice_id' => $invoice->id,
                            'customer_id' => $invoice->customer_id,
                            'admin_id' => $adminId,
                            'amount' => $remaining,
                            'method' => 'manual',
                            'balance_used' => 0,
                            'excess_to_balance' => 0,
                            'notes' => 'Pembayaran via aplikasi mobile',
                        ]);
                    }

                    $invoice->customer->update(['is_active' => true]);
                });
            }

            if (! $paid && $invoice->status !== 'unpaid') {
                DB::transaction(function () use ($invoice) {
                    $customer = $invoice->customer;
                    $payments = BillingPayment::where('invoice_id', $invoice->id)->get();

                    foreach ($payments as $payment) {
                        if ((float) $payment->excess_to_balance > 0) {
                            $customer->balance = (float) $customer->balance - (float) $payment->excess_to_balance;
                        }

                        if ((float) $payment->balance_used > 0) {
                            $customer->balance = (float) $customer->balance + (float) $payment->balance_used;
                        }
                    }

                    if ((float) $customer->balance < 0) {
                        $customer->balance = 0;
                    }

                    $customer->save();

                    BillingPayment::where('invoice_id', $invoice->id)->delete();
                    BalanceTopup::where('invoice_id', $invoice->id)->delete();

                    $invoice->update([
                        'status' => 'unpaid',
                        'amount_paid' => 0,
                        'underpayment' => 0,
                        'payment_method' => null,
                        'paid_at' => null,
                    ]);

                    $customer->update(['is_active' => false]);
                });
            }
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Gagal memperbarui pembayaran: '.$e->getMessage(), 500);
        }

        $user = $request->user();
        Cache::forget('api_connection_stats:'.$this->routerOwnerId($user));

        $invoice->refresh()->load('customer');

        if ($notifyPaid) {
            $whatsapp = $this->sendPaidNotification($invoice);
        }

        $payload = ['invoice' => $this->invoicePayload($invoice)];

        if ($whatsapp !== null) {
            $payload['whatsapp'] = $whatsapp;
        }

        return $this->ok(
            $payload,
            $paid ? 'Tagihan ditandai lunas.' : 'Pembayaran berhasil dibatalkan.'
        );
    }

    /**
     * Kirim notifikasi WhatsApp pembayaran lunas melalui server utama.
     *
     * @return array{sent: bool, message: string}
     */
    private function sendPaidNotification(Invoice $invoice): array
    {
        $customer = $invoice->customer;

        if (! $customer) {
            return ['sent' => false, 'message' => 'Data pelanggan tidak ditemukan.'];
        }

        if (empty($customer->phone)) {
            return ['sent' => false, 'message' => 'Nomor HP pelanggan belum diisi.'];
        }

        try {
            $tglBayar = Carbon::now()->locale('id')->isoFormat('D MMMM Y, HH:mm');
            $nominal = number_format((float) $invoice->amount_paid, 0, ',', '.');
            $periode = Carbon::parse($invoice->due_date)->locale('id')->isoFormat('MMMM Y');
            $linkDownload = URL::temporarySignedRoute(
                'frontend.invoice',
                now()->addDays(7),
                ['id' => $invoice->id]
            );

            $text = "*PEMBAYARAN DITERIMA*\n\n";
            $text .= "Halo {$customer->name},\n";
            $text .= "Terima kasih, pembayaran tagihan internet Anda telah kami terima.\n\n";
            $text .= "📅 Tanggal Bayar: {$tglBayar}\n";
            $text .= "💰 Nominal: Rp {$nominal}\n";
            $text .= "💳 Metode: Manual\n";
            $text .= "🗓️ Periode Tagihan: {$periode}\n";
            $text .= "✅ Status: LUNAS\n\n";
            $text .= "📄 *Unduh Invoice (PDF):*\n";
            $text .= "{$linkDownload}\n\n";
            $text .= 'Internet Anda sudah aktif kembali. Terima kasih atas kepercayaan Anda.';

            $result = WhatsappService::send(
                $customer->phone,
                $text,
                $customer->admin_id,
                12
            );

            if (! empty($result['status'])) {
                return ['sent' => true, 'message' => 'Notifikasi WhatsApp terkirim.'];
            }

            $message = $result['message'] ?? 'Gagal mengirim notifikasi WhatsApp.';
            Log::warning("Gagal mengirim notifikasi WA lunas invoice {$invoice->id}: {$message}");

            return ['sent' => false, 'message' => $message];
        } catch (Throwable $e) {
            report($e);
            Log::error("Exception notifikasi WA lunas invoice {$invoice->id}: ".$e->getMessage());

            return ['sent' => false, 'message' => 'Gagal mengirim notifikasi WhatsApp.'];
        }
    }
}
