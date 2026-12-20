<?php

namespace App\Http\Controllers;

use App\Exports\CustomersExport;
use App\Exports\CustomerTemplateExport;
use App\Imports\CustomersImport;
use App\Models\BalanceTopup;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Services\MikrotikService;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class CustomerController extends Controller
{
    protected $mikrotik;

    public function __construct(MikrotikService $mikrotik)
    {
        $this->mikrotik = $mikrotik;
    }

    // 1. Halaman Utama Manajemen Pelanggan
    public function index(Request $request)
    {
        $user = auth()->user();
        $selectedAdmin = $request->input('admin_id');

        $query = Customer::with(['operator', 'admin']);

        if ($user->role == 'operator') {
            $query->where('operator_id', $user->id);
        } elseif ($user->isSuperAdmin() && $selectedAdmin) {
            $query->where('admin_id', $selectedAdmin);
        }

        $customers = $query->get();
        $operators = User::where('role', 'operator')->get();

        $admins = [];
        if ($user->isSuperAdmin()) {
            $admins = User::whereIn('role', ['admin', 'superadmin'])->get();
        }

        // Hitung total saldo seluruh pelanggan
        $totalBalance = $customers->sum(function ($c) {
            return (float) $c->balance;
        });
        $totalCustomers = $customers->count();
        $customersWithBalance = $customers->filter(function ($c) {
            return (float) $c->balance > 0;
        })->count();

        // Ambil profile dari Mikrotik untuk dropdown 'Tambah User'
        $profiles = [];
        try {
            if ($this->mikrotik->isConnected()) {
                $profiles = $this->mikrotik->getProfiles();
            }
        } catch (\Exception $e) {
            // Abaikan error koneksi agar halaman tetap jalan
        }

        return view('customers.index', compact('customers', 'profiles', 'operators', 'admins', 'selectedAdmin', 'totalBalance', 'totalCustomers', 'customersWithBalance'));
    }

    // 2. Simpan User Baru (Ke DB & Mikrotik)
    public function store(Request $request)
    {
        $user = auth()->user();
        if (! $user->isSuperAdmin()) {
            $admin = $user->isAdmin() ? $user : $user->parent;
            $plan = $admin->plan;

            if (! $plan) {
                return back()->with('error', 'Layanan Anda belum diaktifkan (Belum memiliki paket).');
            }

            if (! $request->id) { // New customer
                $currentCount = Customer::where('admin_id', $admin->id)->count();
                if ($currentCount >= $plan->max_customers) {
                    return back()->with('error', 'Limit Pelanggan Tercapai! Paket Anda ('.$plan->name.') hanya mendukung maksimal '.$plan->max_customers.' pelanggan.');
                }
            }
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'internet_number' => 'required|string|max:50|unique:customers,internet_number',
            'pppoe_username' => 'required|string|max:255|unique:customers,pppoe_username',
            'pppoe_password' => 'required|string|max:255',
            // Profile boleh kosong ketika router belum terhubung / belum punya profile.
            'profile' => 'nullable|string|max:255',
            'monthly_price' => 'required|numeric|min:0',
            'operator_id' => 'nullable|exists:users,id',
        ]);

        // Normalisasi input opsional (hindari "" masuk ke kolom integer).
        $profile = $request->filled('profile') ? $request->input('profile') : 'default';
        $operatorId = $request->filled('operator_id') ? (int) $request->input('operator_id') : null;

        try {
            // 1. Simpan ke Mikrotik (Username & Password tetap dipakai disini).
            //    Jika router sedang offline, data tetap disimpan ke database.
            $mikrotikOk = $this->mikrotik->addSecret([
                'username' => $request->pppoe_username,
                'password' => $request->pppoe_password,
                'profile' => $profile,
                'comment' => $request->name.' ('.$request->internet_number.')',
            ]);

            // 2. Simpan ke Database
            Customer::create([
                'internet_number' => $request->internet_number,
                'name' => $request->name,
                'phone' => $request->phone,
                'pppoe_username' => $request->pppoe_username,
                'pppoe_password' => $request->pppoe_password,
                'profile' => $profile,
                'monthly_price' => $request->monthly_price,
                'is_active' => true,
                'operator_id' => $operatorId,
                'address' => $request->address,
                'latitude' => $request->latitude ?: null,
                'longitude' => $request->longitude ?: null,
                'notes' => $request->notes,
            ]);

            $message = 'Pelanggan berhasil ditambahkan.';

            if (! $mikrotikOk) {
                $message .= ' Catatan: data tersimpan di aplikasi, namun gagal sinkron ke Mikrotik (router tidak terhubung).';
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal: '.$e->getMessage());
        }
    }

    // 3. Update Data Database (No HP / Harga)
    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        $request->validate([
            'internet_number' => 'required|string|max:50|unique:customers,internet_number,'.$id,
            'name' => 'required|string|max:255',
            'monthly_price' => 'required|numeric|min:0',
            // Profile boleh kosong; gunakan profile lama jika tidak diubah.
            'profile' => 'nullable|string|max:255',
            'operator_id' => 'nullable|exists:users,id',
        ]);

        $profile = $request->filled('profile')
            ? $request->input('profile')
            : ($customer->profile ?: 'default');
        $operatorId = $request->filled('operator_id') ? (int) $request->input('operator_id') : null;
        $isActive = $request->boolean('is_active');

        // 1. Update ke Mikrotik. Kegagalan sinkronisasi tidak boleh
        //    menggagalkan penyimpanan data di aplikasi.
        $mikrotikOk = true;

        try {
            $mikrotikData = [
                'profile' => $profile,
                'disabled' => $isActive ? 'false' : 'true',
            ];

            $mikrotikOk = $this->mikrotik->updateSecret($customer->pppoe_username, $mikrotikData);
        } catch (\Exception $e) {
            $mikrotikOk = false;
        }

        // 2. Update Database Lokal
        $customer->update([
            'internet_number' => $request->internet_number,
            'name' => $request->name,
            'phone' => $request->phone,
            'monthly_price' => $request->monthly_price,
            'operator_id' => $operatorId,
            'address' => $request->address,
            'latitude' => $request->latitude ?: null,
            'longitude' => $request->longitude ?: null,
            'profile' => $profile,
            'notes' => $request->notes,
            'is_active' => $isActive,
        ]);

        $message = 'Data pelanggan & Paket Internet (Profile) berhasil diperbarui.';

        if (! $mikrotikOk) {
            $message .= ' Catatan: data tersimpan di aplikasi, namun gagal sinkron ke Mikrotik (router tidak terhubung).';
        }

        return back()->with('success', $message);
    }

    // 4. Hapus User (Dari DB & Mikrotik OPSIONAL)
    public function destroy(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        try {
            // Hapus di Mikrotik jika diminta (default true jika dari form lama tanpa flag,
            // tapi kita akan ubah workflow di view untuk selalu kirim flag)
            $deleteMikrotik = $request->input('delete_mikrotik', '0') == '1';

            if ($deleteMikrotik) {
                $this->mikrotik->removeSecret($customer->pppoe_username);
            }

            // Hapus di DB
            $customer->delete();

            $msg = 'Pelanggan dihapus dari database.';
            if ($deleteMikrotik) {
                $msg .= ' PPPoE Secret juga dihapus dari Mikrotik.';
            }

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // --- LOGIKA SINKRONISASI (AJAX) ---

    // Tahap A: Ambil daftar username dari Mikrotik
    public function syncGetList(Request $request)
    {
        try {
            $user = auth()->user();
            $adminId = $user->isSuperAdmin() ? ($request->admin_id ?: $user->id) : ($user->isAdmin() ? $user->id : $user->parent_id);
            $this->mikrotik->setAdminId($adminId);

            $secrets = $this->mikrotik->getSecrets();

            // Kita hanya butuh data mentahnya untuk dikirim ke JS
            return response()->json([
                'status' => 'success',
                'data' => $secrets,
                'total' => count($secrets),
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function syncProcessItem(Request $request)
    {
        $secret = $request->secret;
        if (! $secret || ! isset($secret['name'])) {
            return response()->json(['status' => 'error', 'message' => 'Invalid data'], 400);
        }

        $user = auth()->user();
        $adminId = $user->isSuperAdmin() ? ($request->admin_id ?: $user->id) : ($user->isAdmin() ? $user->id : $user->parent_id);
        $this->mikrotik->setAdminId($adminId);

        $routerConfig = $this->mikrotik->getConfig();
        if (! $routerConfig) {
            return response()->json(['status' => 'error', 'message' => 'Tidak ada router aktif yang ditemukan.'], 400);
        }

        // Owner of the router setting is the admin for these customers
        $routerOwnerId = $routerConfig->admin_id;
        if (! $routerOwnerId) {
            $routerOwnerId = $adminId;
        }

        $admin = User::find($routerOwnerId);
        if (! $admin) {
            return response()->json(['status' => 'error', 'message' => 'Admin pemilik router tidak ditemukan.'], 404);
        }

        $customer = Customer::withoutGlobalScopes()
            ->where('pppoe_username', $secret['name'])
            ->first();

        // Check Plan Limit (Total Pelanggan)
        // Hanya cek limit jika pelanggan baru atau akan dipindahkan kepemilikannya ke admin ini
        $isNewForThisAdmin = ! $customer || ($customer->admin_id !== $admin->id);

        if (! $admin->isSuperAdmin()) {
            $plan = $admin->plan;

            if ($plan && $plan->max_customers > 0 && $isNewForThisAdmin) {
                $currentCount = Customer::where('admin_id', $admin->id)->count();
                if ($currentCount >= $plan->max_customers) {
                    return response()->json([
                        'status' => 'error',
                        'message' => "Limit pelanggan ({$plan->max_customers}) tercapai untuk Admin {$admin->name}. Sinkronisasi dihentikan.",
                        'stop' => true,
                    ], 403);
                }
            }
        }

        if ($customer) {
            // Logic Update (Sama seperti sebelumnya, tapi pastikan admin_id disesuaikan ke pemilik router yang benar)
            $customer->update([
                'admin_id' => $admin->id,
                'pppoe_password' => $secret['password'] ?? '',
                'profile' => $secret['profile'] ?? 'default',
            ]);

            return response()->json(['status' => 'updated', 'name' => $secret['name']]);
        } else {
            // Logic Insert Baru (DIPERBARUI)

            // Generate 8 Digit Angka Acak untuk Nomor Internet (cek keunikan secara global)
            do {
                $randomInet = rand(10000000, 99999999);
            } while (Customer::withoutGlobalScopes()->where('internet_number', $randomInet)->exists());

            Customer::create([
                'admin_id' => $admin->id, // <-- Explicitly set resolved admin ID (owner of the router)
                'internet_number' => $randomInet, // <-- Pakai angka acak 8 digit
                'name' => $secret['comment'] ?? $secret['name'],
                'pppoe_username' => $secret['name'],
                'pppoe_password' => $secret['password'] ?? '',
                'profile' => $secret['profile'] ?? 'default',
                'monthly_price' => 0,
                'is_active' => ($secret['disabled'] ?? 'false') == 'false',
            ]);

            return response()->json(['status' => 'created', 'name' => $secret['name']]);
        }
    }

    public function export()
    {
        return Excel::download(new CustomersExport, 'data_pelanggan.xlsx');
    }

    // 2. Import Data dari Excel
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        try {
            Excel::import(new CustomersImport, $request->file('file'));

            return back()->with('success', 'Data pelanggan berhasil diimpor ke Database!');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal impor: '.$e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new CustomerTemplateExport, 'template_import_pelanggan.xlsx');
    }

    // 10. Hapus Semua Pelanggan (Tenant-Aware)
    public function destroyAll(Request $request)
    {
        $user = auth()->user();

        // Hanya Admin/Superadmin (route sudah dijaga role), dan operator tidak boleh menghapus massal.
        if (! $user->isAdmin() && ! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $query = Customer::query();
        // TenantScope sudah memfilter admin_id untuk admin. Superadmin: batasi jika admin_id dikirim.
        if ($user->isSuperAdmin() && $request->filled('admin_id')) {
            $query->where('admin_id', (int) $request->input('admin_id'));
        }

        $customers = $query->get();

        if ($customers->isEmpty()) {
            return back()->with('info', 'Tidak ada data pelanggan untuk dihapus.');
        }

        try {
            $failedMikrotik = [];
            $deleteMikrotik = $request->has('delete_mikrotik') && $request->delete_mikrotik == '1';

            if ($deleteMikrotik) {
                foreach ($customers as $customer) {
                    try {
                        $this->mikrotik->removeSecret($customer->pppoe_username);
                    } catch (\Exception $e) {
                        $failedMikrotik[] = $customer->pppoe_username;
                    }
                }
            }

            // Bulk delete database records
            $count = $customers->count();
            Customer::whereIn('id', $customers->pluck('id'))->delete();

            $msg = "Berhasil menghapus {$count} pelanggan dari database.";
            if ($deleteMikrotik) {
                if (empty($failedMikrotik)) {
                    $msg .= ' Semua user juga berhasil dihapus dari Mikrotik.';
                } else {
                    $msg .= ' Catatan: '.count($failedMikrotik).' user gagal dihapus di Mikrotik.';
                }
            }

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal hapus massal: '.$e->getMessage());
        }
    }

    /**
     * AJAX: Get customer top-up history
     */
    public function getTopupHistory($id)
    {
        $customer = Customer::findOrFail($id);

        $topups = BalanceTopup::where('customer_id', $customer->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($topup) {
                return [
                    'id' => $topup->id,
                    'amount' => (float) $topup->amount,
                    'amount_formatted' => 'Rp '.number_format($topup->amount, 0, ',', '.'),
                    'balance_before' => (float) $topup->balance_before,
                    'balance_after' => (float) $topup->balance_after,
                    'notes' => $topup->notes,
                    'date' => Carbon::parse($topup->created_at)->locale('id')->isoFormat('DD MMM YYYY, HH:mm'),
                ];
            });

        return response()->json([
            'customer_name' => $customer->name,
            'balance' => (float) $customer->balance,
            'balance_formatted' => 'Rp '.number_format($customer->balance, 0, ',', '.'),
            'topups' => $topups,
        ]);
    }

    /**
     * AJAX: Update a top-up record
     */
    public function updateTopup(Request $request, $topupId)
    {
        $user = auth()->user();
        if (! $user->isAdmin() && ! $user->isSuperAdmin()) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki akses.'], 403);
        }

        $request->validate([
            'amount' => 'required|numeric|min:1',
        ]);

        $topup = BalanceTopup::findOrFail($topupId);
        $customer = Customer::findOrFail($topup->customer_id);

        if (! $user->isSuperAdmin() && ! Tenant::owns($customer)) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki akses.'], 403);
        }

        // Calculate balance adjustment: reverse old, apply new (atomic)
        $oldAmount = (float) $topup->amount;
        $newAmount = (float) $request->amount;
        $diff = $newAmount - $oldAmount;

        DB::transaction(function () use ($customer, $topup, $diff, $newAmount, $request) {
            $lockedCustomer = Customer::lockForUpdate()->findOrFail($customer->id);
            $lockedCustomer->balance = (float) $lockedCustomer->balance + $diff;
            $lockedCustomer->save();

            $topup->update([
                'amount' => $newAmount,
                'balance_after' => (float) $topup->balance_after + $diff,
                'notes' => $request->input('notes', $topup->notes),
            ]);
        });

        $customer->refresh();

        return response()->json([
            'status' => true,
            'message' => 'Top up berhasil diperbarui.',
            'new_balance' => (float) $customer->balance,
            'new_balance_formatted' => 'Rp '.number_format($customer->balance, 0, ',', '.'),
        ]);
    }

    /**
     * AJAX: Delete a top-up record
     */
    public function deleteTopup($topupId)
    {
        $user = auth()->user();
        if (! $user->isAdmin() && ! $user->isSuperAdmin()) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki akses.'], 403);
        }

        $topup = BalanceTopup::findOrFail($topupId);
        $customer = Customer::findOrFail($topup->customer_id);

        if (! $user->isSuperAdmin() && ! Tenant::owns($customer)) {
            return response()->json(['status' => false, 'message' => 'Tidak memiliki akses.'], 403);
        }

        // Reverse the balance (atomic)
        DB::transaction(function () use ($customer, $topup) {
            $lockedCustomer = Customer::lockForUpdate()->findOrFail($customer->id);
            $lockedCustomer->balance = (float) $lockedCustomer->balance - (float) $topup->amount;
            if ($lockedCustomer->balance < 0) {
                $lockedCustomer->balance = 0;
            }
            $lockedCustomer->save();

            $topup->delete();
        });

        $customer->refresh();

        return response()->json([
            'status' => true,
            'message' => 'Data top up berhasil dihapus. Saldo disesuaikan.',
            'new_balance' => (float) $customer->balance,
            'new_balance_formatted' => 'Rp '.number_format($customer->balance, 0, ',', '.'),
        ]);
    }

    /**
     * Cetak Kartu Informasi Router
     */
    public function printCard(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $user = auth()->user();

        if (! $user->isSuperAdmin() && ! Tenant::owns($customer)) {
            abort(403, 'Akses ditolak.');
        }

        $company = Company::first() ?? new Company;

        $data = [
            'customer' => $customer,
            'company' => $company,
        ];

        if ($request->type == 'pdf') {
            // Ukuran 12cm x 8cm dalam point (1cm = 28.346 pt)
            // 12 * 28.346 = 340.152
            // 8 * 28.346 = 226.768
            $customPaper = [0, 0, 340.152, 226.768];

            $pdf = Pdf::loadView('customers.card', $data)->setPaper($customPaper, 'landscape');

            return $pdf->stream('kartu-router-'.$customer->internet_number.'.pdf');
        } elseif ($request->type == 'jpg') {
            return view('customers.card-jpg', $data);
        }

        return back()->with('error', 'Format cetak tidak valid.');
    }

    /**
     * Cetak Semua Kartu Informasi Router
     */
    public function printAllCards(Request $request)
    {
        $user = auth()->user();

        // Sesuaikan query pengambilan pelanggan berdasarkan role (mirip dengan index)
        $query = Customer::query();
        if ($user->role == 'operator') {
            $query->where('operator_id', $user->id);
        } elseif ($user->isSuperAdmin() && $request->has('admin_id')) {
            $query->where('admin_id', $request->admin_id);
        }

        $customers = $query->orderBy('name', 'asc')->get();
        $company = Company::first() ?? new Company;

        if ($customers->isEmpty()) {
            return back()->with('error', 'Tidak ada data pelanggan untuk dicetak.');
        }

        $data = [
            'customers' => $customers,
            'company' => $company,
        ];

        if ($request->type == 'pdf') {
            // Ukuran Folio / F4: 8.5 x 13 inchi (612 x 936 point)
            $folioPaper = [0, 0, 612, 936];

            $pdf = Pdf::loadView('customers.print-all-pdf', $data)->setPaper($folioPaper, 'landscape');

            return $pdf->stream('Semua-Kartu-Router.pdf');
        } elseif ($request->type == 'jpg') {
            $data['customers_json'] = $customers->map(function ($c) {
                $qr_url = route('frontend.check', ['token' => encrypt($c->internet_number)]);
                $qr_svg = QrCode::size(120)->margin(0)->generate($qr_url);
                $qr_base64 = 'data:image/svg+xml;base64,'.base64_encode($qr_svg);

                return [
                    'inet' => $c->internet_number,
                    'name' => strtoupper($c->name ?? ''),
                    'filename' => preg_replace('/[^A-Za-z0-9\-]/', '_', $c->name ?? 'Unknown'),
                    'qr_base64' => $qr_base64,
                ];
            });

            return view('customers.print-all-jpg', $data);
        }

        return back()->with('error', 'Format cetak tidak valid.');
    }
}
