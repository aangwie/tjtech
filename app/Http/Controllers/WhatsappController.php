<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\ScheduledMessage;
use App\Models\User;
use App\Models\WaBillTemplate;
use App\Models\WhatsappSetting;
use App\Services\WhatsappService;
use App\Support\SafeUrl;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WhatsappController extends Controller
{
    protected $waService;

    public function __construct(WhatsappService $waService)
    {
        $this->waService = $waService;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $plan = $user->plan;
        $selectedAdminId = $request->input('admin_id');

        if (! $user->isSuperAdmin() && ! $user->isAdmin()) {
            if (! $plan || ! $plan->wa_gateway) {
                return redirect()->route('router.index')->with('warning', 'Layanan WhatsApp Gateway tidak tersedia di paket Anda. Silakan upgrade paket.');
            }
        }

        // Setiap superadmin/tenant memiliki konfigurasi & sesi WhatsApp sendiri.
        $tenantId = WhatsappService::tenantAdminId($user);
        $setting = WhatsappService::settingFor($tenantId);
        $gatewaySession = WhatsappService::sessionIdFor($tenantId);

        // Base URL efektif: superadmin memakai miliknya, admin mewarisi milik superadmin.
        $effectiveGatewayUrl = WhatsappService::effectiveGatewayUrl($setting);
        $globalGatewayUrl = WhatsappService::globalGatewayUrl();

        // Ringkasan sesi semua admin pada base URL (khusus superadmin).
        $gatewaySessions = null;
        $gatewaySessionsSummary = null;
        $adminSessionMap = [];
        if ($user->isSuperAdmin()) {
            $gatewaySessions = WhatsappService::listGatewaySessions($globalGatewayUrl);

            // Daftar admin (tenant) beserta sesi yang terhubung di gateway.
            $gatewayAdminList = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPERADMIN])
                ->orderBy('name')
                ->get(['id', 'name', 'role']);

            $sessionById = [];
            foreach (($gatewaySessions['sessions'] ?? []) as $s) {
                if (isset($s['session'])) {
                    $sessionById[$s['session']] = $s;
                }
            }

            $connectedCount = 0;
            foreach ($gatewayAdminList as $adminUser) {
                $sid = WhatsappService::sessionIdFor($adminUser->id);
                $info = $sessionById[$sid] ?? null;
                $status = is_array($info) ? ($info['status'] ?? 'disconnected') : 'disconnected';
                if ($status === 'connected') {
                    $connectedCount++;
                }
                $adminSessionMap[$adminUser->id] = [
                    'session' => $sid,
                    'status' => $status,
                    'number' => is_array($info) ? ($info['number'] ?? null) : null,
                ];
            }

            $gatewaySessionsSummary = [
                'reachable' => (bool) ($gatewaySessions['reachable'] ?? false),
                'base_url' => $globalGatewayUrl,
                'total_sessions' => count($sessionById),
                'connected' => $connectedCount,
                'total_admins' => $gatewayAdminList->count(),
                'message' => $gatewaySessions['message'] ?? '',
            ];
        }

        // Global Adsense: Fetch any record that has adsense content (bypassing all scopes)
        $globalAdsense = WhatsappSetting::withoutGlobalScopes()
            ->whereNotNull('adsense_content')
            ->where('adsense_content', '!=', '')
            ->first();

        // Ambil pelanggan yang punya Nomor HP saja
        $customerQuery = Customer::whereNotNull('phone')
            ->where('phone', '!=', '');

        if ($user->role == 'superadmin' && $selectedAdminId) {
            $customerQuery->where('admin_id', $selectedAdminId);
        }

        $customers = $customerQuery->orderBy('name', 'asc')->get();

        $admins = [];
        if ($user->role == 'superadmin') {
            $admins = User::whereIn('role', ['admin', 'superadmin'])->get(['id', 'name', 'role']);
        }

        // Fetch operators for the unpaid tab filter
        $operators = User::where('role', 'operator')->orderBy('name', 'asc')->get(['id', 'name']);

        // Fetch scheduled messages (history & queue)
        $scheduledMessages = ScheduledMessage::orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        // Fetch bill templates based on role
        if ($user->role == 'superadmin') {
            $billTemplates = WaBillTemplate::with('admin')->orderBy('name', 'asc')->get();
        } else {
            $billTemplates = WaBillTemplate::where('admin_id', $user->id)->orderBy('name', 'asc')->get();
        }

        return view('whatsapp.index', compact(
            'setting',
            'customers',
            'globalAdsense',
            'scheduledMessages',
            'admins',
            'selectedAdminId',
            'billTemplates',
            'operators',
            'gatewaySession',
            'effectiveGatewayUrl',
            'globalGatewayUrl',
            'gatewaySessions',
            'gatewaySessionsSummary',
            'adminSessionMap'
        ));
    }

    // Simpan Konfigurasi
    public function update(Request $request)
    {
        $user = auth()->user();

        // API External dinonaktifkan — hanya self-gateway.
        $rules = [
            'wa_provider' => 'nullable|in:gateway',
        ];

        // Hanya superadmin yang boleh mengubah Base URL gateway (global).
        if ($user->isSuperAdmin()) {
            $rules['wa_gateway_url'] = 'nullable|url';
            $rules['adsense_content'] = 'nullable|string';
            $rules['adsense_url'] = 'nullable|url';
        }

        $data = $request->validate($rules);

        $tenantId = WhatsappService::tenantAdminId($user);
        $setting = WhatsappSetting::withoutGlobalScopes()->firstOrCreate(
            ['admin_id' => $tenantId],
            [
                'wa_provider' => 'gateway',
                'target_url' => '',
                'api_key' => '',
                'wa_gateway_url' => '',
                'wa_gateway_status' => 'disconnected',
            ]
        );

        // Provider selalu gateway.
        $data['wa_provider'] = 'gateway';

        // Base URL hanya disimpan oleh superadmin.
        if ($user->isSuperAdmin() && ! empty($data['wa_gateway_url'])) {
            $normalized = WhatsappService::normalizeBaseUrl($data['wa_gateway_url']);
            // Cegah SSRF: blokir host internal/loopback/link-local.
            if (! SafeUrl::isAllowedOutbound($normalized)) {
                return back()->with('error', 'URL gateway tidak diizinkan (host internal/privat).');
            }
            $data['wa_gateway_url'] = $normalized;
        } else {
            // Admin tidak boleh menimpa Base URL.
            unset($data['wa_gateway_url']);
        }

        $setting->update($data);

        return back()->with('success', 'Pengaturan WhatsApp disimpan.');
    }

    // Test Kirim Pesan (Satu Nomor)
    public function sendTest(Request $request)
    {
        $request->validate(['target' => 'required', 'message' => 'required']);

        $result = $this->waService->send(
            $request->target,
            $request->message,
            WhatsappService::tenantAdminId()
        );

        if ($result['status']) {
            return back()->with('success', 'Pesan terkirim! Response: '.$result['response']);
        } else {
            return back()->with('error', 'Gagal: '.$result['message']);
        }
    }

    // Broadcast (Masal)
    public function broadcast(Request $request)
    {
        $type = $request->type; // 'unpaid', 'paid', 'all'
        $messageTemplate = $request->message;

        $targets = [];

        if ($type == 'unpaid') {
            // Ambil user yang punya invoice unpaid
            $invoices = Invoice::with('customer')->where('status', 'unpaid')->get();
            foreach ($invoices as $inv) {
                $targets[] = [
                    'phone' => $inv->customer->phone,
                    'name' => $inv->customer->name,
                    'bill' => $inv->customer->monthly_price,
                    'admin_id' => $inv->customer->admin_id,
                ];
            }
        } elseif ($type == 'all') {
            $customers = Customer::whereNotNull('phone')->get();
            foreach ($customers as $c) {
                $targets[] = ['phone' => $c->phone, 'name' => $c->name, 'bill' => 0, 'admin_id' => $c->admin_id];
            }
        }

        $count = 0;
        foreach ($targets as $target) {
            if (! empty($target['phone'])) {
                // Replace variabel dinamis {name} dan {bill}
                $msg = str_replace('{name}', $target['name'], $messageTemplate);
                $msg = str_replace('{tagihan}', number_format($target['bill']), $msg);

                $this->waService->send($target['phone'], $msg, $target['admin_id'] ?? null);
                $count++;
            }
        }

        return back()->with('success', "Broadcast sedang diproses ke $count nomor.");
    }

    // Kirim ke Satu Pelanggan (Dipilih dari Dropdown)
    // Kirim ke BANYAK Pelanggan (Multi Select)
    public function sendToCustomer(Request $request)
    {
        // Validasi: customer_ids sekarang harus berupa ARRAY
        $request->validate([
            'customer_ids' => 'required|array',
            'customer_ids.*' => 'exists:customers,id', // Pastikan setiap ID valid
            'message' => 'required',
        ]);

        $successCount = 0;
        $failCount = 0;

        // Loop setiap customer yang dipilih
        foreach ($request->customer_ids as $id) {
            $customer = Customer::find($id);

            if ($customer && ! empty($customer->phone)) {
                // Replace variable {name} & {tagihan} unik per customer
                $msg = str_replace('{name}', $customer->name, $request->message);
                $msg = str_replace('{tagihan}', number_format($customer->monthly_price, 0, ',', '.'), $msg);

                // Kirim Pesan
                $result = $this->waService->send($customer->phone, $msg, $customer->admin_id);

                if ($result['status']) {
                    $successCount++;
                } else {
                    $failCount++;
                }
            }
        }

        // Berikan feedback hasil pengiriman
        if ($successCount > 0) {
            return back()->with('success', "Pesan berhasil dikirim ke $successCount pelanggan.".($failCount > 0 ? " ($failCount gagal)" : ''));
        } else {
            return back()->with('error', 'Gagal mengirim pesan. Periksa nomor tujuan.');
        }
    }

    // HALAMAN UTAMA BROADCAST
    public function broadcastIndex()
    {
        // Ambil ID, Nama, dan No HP semua pelanggan yang punya nomor HP
        $targets = Customer::whereNotNull('phone')
            ->where('phone', '!=', '')
            ->select('id', 'name', 'phone')
            ->get();

        return view('whatsapp.broadcast', compact('targets'));
    }

    // PROSES KIRIM PER ITEM (Dipanggil AJAX)
    public function broadcastProcess(Request $request)
    {
        $request->validate([
            'id' => 'required',
            'message' => 'required',
        ]);

        $customer = Customer::find($request->id);

        if (! $customer) {
            return response()->json(['status' => false, 'message' => 'Data tidak ditemukan']);
        }

        // Replace variable dinamis
        $msg = str_replace('{name}', $customer->name, $request->message);
        $msg = str_replace('{tagihan}', number_format($customer->monthly_price, 0, ',', '.'), $msg);

        // Replace {operator} with the operator name assigned to this customer
        if (strpos($msg, '{operator}') !== false) {
            $operatorName = '-';
            if ($customer->operator_id) {
                $operator = User::find($customer->operator_id);
                $operatorName = $operator ? $operator->name : '-';
            }
            $msg = str_replace('{operator}', $operatorName, $msg);
        }

        // Kirim WA
        try {
            $result = $this->waService->send($customer->phone, $msg, $customer->admin_id);

            if ($result['status']) {
                return response()->json([
                    'status' => true,
                    'target' => $customer->name,
                    'phone' => $customer->phone,
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'target' => $customer->name,
                    'message' => $result['message'] ?? 'Gagal koneksi/Error WA',
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'target' => $customer->name,
                'message' => $e->getMessage(),
            ]);
        }
    }

    // API: Ambil Daftar Target untuk Broadcast (Dipanggil AJAX)
    public function getBroadcastTargets(Request $request)
    {
        $type = $request->type; // 'unpaid', 'all', atau 'custom'
        $customerIds = $request->customer_ids; // Array of customer IDs for custom selection
        $whatsappAge = $request->whatsapp_age ?? '12+';
        $adminId = $request->admin_id;
        $operatorId = $request->operator_id;
        $user = auth()->user();

        // Get max recipients based on WhatsApp age
        $maxRecipients = ScheduledMessage::getMaxRecipients($whatsappAge);

        $query = Customer::whereNotNull('phone')
            ->where('phone', '!=', '');

        if ($user->role == 'superadmin' && $adminId) {
            $query->where('admin_id', $adminId);
        }

        // Filter by operator if specified
        if ($operatorId) {
            $query->where('operator_id', $operatorId);
        }

        if ($type == 'unpaid') {
            $query->whereHas('invoices', function ($q) {
                $q->where('status', '!=', 'paid');
            });
        } elseif ($type == 'custom' && ! empty($customerIds)) {
            $query->whereIn('id', $customerIds);
        }

        $targets = $query->limit($maxRecipients)
            ->get(['id', 'name', 'phone', 'monthly_price', 'operator_id']);

        return response()->json([
            'targets' => $targets,
            'max_recipients' => $maxRecipients,
            'total_available' => $targets->count(),
        ]);
    }

    // API: Get customers for broadcast selection
    public function getCustomersForBroadcast(Request $request)
    {
        $customers = Customer::whereNotNull('phone')
            ->where('phone', '!=', '')
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'phone']);

        return response()->json($customers);
    }

    // Schedule or immediately process broadcast
    public function scheduleBroadcast(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
            'selection_mode' => 'required|in:all,custom',
            'whatsapp_age' => 'required|in:1-6,6-12,12+',
            'schedule_mode' => 'required|in:now,scheduled',
            'scheduled_at' => 'required_if:schedule_mode,scheduled|nullable|date',
            'customer_ids' => 'required_if:selection_mode,custom|nullable|array',
        ]);

        $user = auth()->user();
        $whatsappAge = $request->whatsapp_age;
        $maxRecipients = ScheduledMessage::getMaxRecipients($whatsappAge);

        // Get customer IDs based on selection mode
        if ($request->selection_mode === 'custom') {
            $customerIds = $request->customer_ids;
        } else {
            // All customers
            $customerIds = Customer::whereNotNull('phone')
                ->where('phone', '!=', '')
                ->limit($maxRecipients)
                ->pluck('id')
                ->toArray();
        }

        // Enforce limit based on WhatsApp age
        if (count($customerIds) > $maxRecipients) {
            $customerIds = array_slice($customerIds, 0, $maxRecipients);
        }

        // Determine scheduled time
        $scheduledAt = null;
        if ($request->schedule_mode === 'scheduled' && $request->scheduled_at) {
            $scheduledAt = Carbon::parse($request->scheduled_at);
        }

        // Create scheduled message record
        $scheduledMessage = ScheduledMessage::create([
            'admin_id' => $user->id,
            'message' => $request->message,
            'customer_ids' => $customerIds,
            'whatsapp_age' => $whatsappAge,
            'scheduled_at' => $scheduledAt,
            'status' => $scheduledAt ? 'pending' : 'processing',
            'total_count' => count($customerIds),
        ]);

        // If immediate send, return the customer list for AJAX processing
        if (! $scheduledAt) {
            $targets = Customer::whereIn('id', $customerIds)
                ->whereNotNull('phone')
                ->get(['id', 'name', 'phone', 'monthly_price']);

            return response()->json([
                'status' => true,
                'mode' => 'immediate',
                'scheduled_message_id' => $scheduledMessage->id,
                'targets' => $targets,
                'total' => count($customerIds),
                'message' => 'Broadcast dimulai...',
            ]);
        }

        // Scheduled for later
        return response()->json([
            'status' => true,
            'mode' => 'scheduled',
            'scheduled_message_id' => $scheduledMessage->id,
            'scheduled_at' => $scheduledAt->format('d M Y H:i'),
            'total' => count($customerIds),
            'message' => 'Broadcast dijadwalkan untuk '.$scheduledAt->format('d M Y H:i'),
        ]);
    }

    // Schedule unpaid batch broadcast (batch + interval)
    public function scheduleUnpaidBatch(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
            'target_mode' => 'required|in:all,partial',
            'batch_size' => 'required_if:target_mode,partial|nullable|integer|in:5,10,15,20,25',
            'interval_minutes' => 'required_if:target_mode,partial|nullable|integer|in:5,10,15,20',
            'start_time' => 'required_if:target_mode,partial|nullable|date',
            'admin_id' => 'nullable|integer|exists:users,id',
            'operator_id' => 'nullable|integer|exists:users,id',
        ]);

        $user = auth()->user();
        $message = $request->message;

        // Get unpaid customer IDs
        $query = Customer::whereNotNull('phone')
            ->where('phone', '!=', '');

        if ($user->role == 'superadmin' && $request->admin_id) {
            $query->where('admin_id', $request->admin_id);
        }
        if ($request->operator_id) {
            $query->where('operator_id', $request->operator_id);
        }

        $query->whereHas('invoices', function ($q) {
            $q->where('status', '!=', 'paid');
        });

        $allCustomerIds = $query->pluck('id')->toArray();

        if (empty($allCustomerIds)) {
            return response()->json([
                'status' => false,
                'message' => 'Tidak ada pelanggan dengan tagihan unpaid.',
            ], 400);
        }

        // Mode: ALL - single schedule or immediate
        if ($request->target_mode === 'all') {
            $scheduledMessage = ScheduledMessage::create([
                'admin_id' => $user->id,
                'message' => $message,
                'customer_ids' => $allCustomerIds,
                'whatsapp_age' => '12+',
                'scheduled_at' => now()->addMinute(),
                'status' => 'pending',
                'total_count' => count($allCustomerIds),
                'batch_number' => 1,
                'total_batches' => 1,
            ]);

            return response()->json([
                'status' => true,
                'mode' => 'all',
                'scheduled_message_id' => $scheduledMessage->id,
                'total' => count($allCustomerIds),
                'message' => 'Broadcast unpaid akan diproses dalam 1 menit.',
            ]);
        }

        // Mode: PARTIAL - split into batches
        $batchSize = (int) $request->batch_size;
        $intervalMinutes = (int) $request->interval_minutes;
        $startTime = Carbon::parse($request->start_time);

        $batches = array_chunk($allCustomerIds, $batchSize);
        $totalBatches = count($batches);

        $createdSchedules = [];

        foreach ($batches as $batchIndex => $batchIds) {
            $batchTime = $startTime->copy()->addMinutes($batchIndex * $intervalMinutes);

            $scheduledMessage = ScheduledMessage::create([
                'admin_id' => $user->id,
                'message' => $message,
                'customer_ids' => $batchIds,
                'whatsapp_age' => '12+',
                'scheduled_at' => $batchTime,
                'status' => 'pending',
                'total_count' => count($batchIds),
                'batch_number' => $batchIndex + 1,
                'total_batches' => $totalBatches,
            ]);

            $createdSchedules[] = [
                'id' => $scheduledMessage->id,
                'batch' => $batchIndex + 1,
                'total_batches' => $totalBatches,
                'scheduled_at' => $batchTime->format('d M Y H:i'),
                'count' => count($batchIds),
            ];
        }

        return response()->json([
            'status' => true,
            'mode' => 'partial',
            'batches' => $createdSchedules,
            'total_batches' => $totalBatches,
            'total_customers' => count($allCustomerIds),
            'message' => "Berhasil membuat {$totalBatches} jadwal broadcast dengan interval {$intervalMinutes} menit.",
        ]);
    }

    // Update scheduled message progress (called by AJAX during immediate broadcast)
    public function updateBroadcastProgress(Request $request)
    {
        $request->validate([
            'scheduled_message_id' => 'required|exists:scheduled_messages,id',
            'success_count' => 'required|integer',
            'failed_count' => 'required|integer',
            'status' => 'required|in:processing,completed,failed',
        ]);

        $scheduledMessage = ScheduledMessage::find($request->scheduled_message_id);
        $scheduledMessage->update([
            'success_count' => $request->success_count,
            'failed_count' => $request->failed_count,
            'status' => $request->status,
        ]);

        return response()->json(['status' => true]);
    }

    public function destroyScheduled($id)
    {
        $message = ScheduledMessage::findOrFail($id);

        // Security check: only allow owners or superadmins
        if ($message->admin_id !== auth()->id() && ! auth()->user()->isSuperAdmin()) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        $message->delete();

        return response()->json(['status' => true, 'message' => 'Jadwal pesan berhasil dihapus.']);
    }

    // Store a new bill template
    public function storeBillTemplate(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'content' => 'required|string',
        ]);

        $template = WaBillTemplate::create([
            'admin_id' => auth()->id(),
            'name' => $request->name,
            'content' => $request->input('content'),
        ]);

        $template->load('admin');

        return response()->json([
            'status' => true,
            'message' => 'Template berhasil disimpan.',
            'template' => $template,
        ]);
    }

    // Delete a bill template
    public function destroyBillTemplate($id)
    {
        $template = WaBillTemplate::findOrFail($id);
        $user = auth()->user();

        // Admin can only delete own templates; superadmin can delete any
        if ($user->role !== 'superadmin' && $template->admin_id !== $user->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        $template->delete();

        return response()->json([
            'status' => true,
            'message' => 'Template berhasil dihapus.',
        ]);
    }

    public function regenerateApiKey()
    {
        $user = auth()->user();
        $user->api_token = Str::random(60);
        $user->save();

        return back()->with('success', 'API Key Generated successfully.');
    }

    // --- GATEWAY HELPERS (AJAX) ---

    public function getGatewayStatus()
    {
        $tenantId = WhatsappService::tenantAdminId();
        $setting = WhatsappService::resolveSetting($tenantId);

        if (! $setting) {
            return response()->json([
                'reachable' => false,
                'status' => 'unconfigured',
                'session' => WhatsappService::sessionIdFor($tenantId),
                'message' => 'Konfigurasi WhatsApp belum dibuat.',
            ]);
        }

        $result = WhatsappService::gatewayStatus($setting);

        // Simpan status terakhir untuk kebutuhan tampilan lain.
        if (isset($result['status']) && is_string($result['status'])) {
            $setting->forceFill(['wa_gateway_status' => $result['status']])->saveQuietly();
        }

        return response()->json($result);
    }

    public function connectGateway()
    {
        $tenantId = WhatsappService::tenantAdminId();
        $setting = WhatsappService::resolveSetting($tenantId);

        if (! $setting) {
            return response()->json([
                'reachable' => false,
                'status' => 'unconfigured',
                'session' => WhatsappService::sessionIdFor($tenantId),
                'message' => 'Konfigurasi WhatsApp belum dibuat.',
            ], 400);
        }

        return response()->json(WhatsappService::gatewayConnect($setting));
    }

    public function logoutGateway()
    {
        $tenantId = WhatsappService::tenantAdminId();
        $setting = WhatsappService::resolveSetting($tenantId);

        if (! $setting) {
            return response()->json([
                'reachable' => false,
                'status' => 'unconfigured',
                'message' => 'Konfigurasi WhatsApp belum dibuat.',
            ], 400);
        }

        return response()->json(WhatsappService::gatewayLogout($setting));
    }
}
