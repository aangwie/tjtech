<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\SiteSetting;
use App\Scopes\TenantScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

 // Tambahkan ini

class FrontendController extends Controller
{
    // 1. Tampilkan Halaman Depan
    public function index()
    {
        return view('frontend.home');
    }

    // 1.1 Tampilkan Halaman Paket
    public function pricing()
    {
        $plans = Plan::where('is_active', true)->withCount('users')->get();

        return view('frontend.pricing', compact('plans'));
    }

    // 1.2 Tampilkan Halaman Tentang Kami
    public function about()
    {
        $setting = SiteSetting::first();

        return view('frontend.about', compact('setting'));
    }

    // 1.3 Tampilkan Halaman Syarat & Ketentuan
    public function terms()
    {
        $setting = SiteSetting::first();

        return view('frontend.terms', compact('setting'));
    }

    // 2. Proses Cek Tagihan
    public function check(Request $request)
    {
        // Handle direct GET request from QR code scan
        if ($request->isMethod('get')) {
            if ($request->has('token')) {
                try {
                    $internet_number = decrypt($request->token);
                    $request->merge(['internet_number' => $internet_number]);
                } catch (DecryptException $e) {
                    return redirect()->route('frontend.index')->with('error', 'Token QR Code tidak valid atau telah usang.');
                }
            }

            if (! $request->has('internet_number')) {
                return redirect()->route('frontend.index');
            }
            if (! $request->has('month')) {
                $request->merge(['month' => date('n')]);
            }
            if (! $request->has('year')) {
                $request->merge(['year' => date('Y')]);
            }
        }

        $request->validate([
            'internet_number' => 'required|string',
            'month' => 'required|numeric',
            'year' => 'required|numeric',
        ]);

        // Cari Customer berdasarkan Nomor Internet
        $customer = Customer::where('internet_number', $request->internet_number)->first();

        if (! $customer) {
            return redirect()->route('frontend.index')->with('error', 'Nomor Internet tidak ditemukan.');
        }

        // Cari Tagihan pada Bulan & Tahun tersebut
        $invoice = Invoice::where('customer_id', $customer->id)
            ->whereMonth('due_date', $request->month)
            ->whereYear('due_date', $request->year)
            ->first();

        if (! $invoice) {
            return redirect()->route('frontend.index')->with('error', 'Tidak ada tagihan ditemukan untuk periode tersebut.');
        }

        // Kembalikan ke halaman depan dengan membawa data invoice
        return view('frontend.home', compact('invoice', 'customer'));
    }

    // 3. Cetak Invoice (Versi Publik Tanpa Login)
    // Hanya bisa diakses lewat signed URL atau token terenkripsi (dikirim via WA/QR).
    public function downloadInvoice(Request $request, $id)
    {
        $isSigned = $request->hasValidSignature();
        $tokenPayload = null;

        if (! $isSigned && $request->filled('token')) {
            try {
                $tokenPayload = json_decode(Crypt::decryptString($request->token), true);
            } catch (\Throwable $e) {
                $tokenPayload = null;
            }
        }

        $tokenValid = is_array($tokenPayload)
            && (int) ($tokenPayload['invoice_id'] ?? 0) === (int) $id
            && (int) ($tokenPayload['exp'] ?? 0) >= now()->getTimestamp();

        abort_unless($isSigned || $tokenValid, 403, 'Link unduhan invoice tidak valid atau telah kedaluwarsa.');

        $invoice = Invoice::withoutGlobalScopes()->with('customer')->findOrFail($id);

        // Determine Admin ID (Fallback to customer's admin_id if invoice doesn't have it)
        $adminId = $invoice->admin_id ?? $invoice->customer->admin_id;

        $company = Company::withoutGlobalScope(TenantScope::class)
            ->where('admin_id', $adminId)
            ->first();

        // Fallback 1: Jika Company spesifik tidak ketemu, cari punya Superadmin
        if (! $company) {
            $company = Company::withoutGlobalScope(TenantScope::class)
                ->whereHas('admin', function ($q) {
                    $q->where('role', 'superadmin');
                })->first();
        }

        // Fallback 2: Ambil Company pertama yang ada di DB
        if (! $company) {
            $company = Company::withoutGlobalScope(TenantScope::class)->first();
        }

        // Convert Logo to Base64 for PDF
        $logoBase64 = null;
        if ($company && ! empty($company->logo_path)) {
            $path = public_path('uploads/'.$company->logo_path);
            if (file_exists($path)) {
                $type = pathinfo($path, PATHINFO_EXTENSION);
                $data = file_get_contents($path);
                $logoBase64 = 'data:image/'.$type.';base64,'.base64_encode($data);
            }
        }

        $data = [
            'invoice' => $invoice,
            'company' => $company,
            'logoBase64' => $logoBase64,
            'isPdf' => true,
        ];

        $pdf = Pdf::loadView('billing.invoice', $data);

        $pdf->setOptions(['isRemoteEnabled' => true]);
        $pdf->setPaper('a4', 'portrait');

        $fileName = 'Invoice-'.$invoice->customer->internet_number.'-'.$invoice->id.'.pdf';

        return $pdf->download($fileName);
    }
}
