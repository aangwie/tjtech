<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetDisposalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BillingKomisiController;
use App\Http\Controllers\BillingRekapController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ControlController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceMapController;
use App\Http\Controllers\DeviceRelationController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\HotspotController;
use App\Http\Controllers\MailSettingController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\MonitorController;
use App\Http\Controllers\PaymentSettingController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PppoeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RouterSettingController;
use App\Http\Controllers\SiteSettingController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\TrafficController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WhatsappController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES (Bisa diakses siapa saja)
|--------------------------------------------------------------------------
*/

// Halaman Depan (Cek Tagihan)
Route::get('/', [FrontendController::class, 'index'])->name('frontend.index');
Route::get('/paket', [FrontendController::class, 'pricing'])->name('frontend.pricing');
Route::get('/tentang-kami', [FrontendController::class, 'about'])->name('frontend.about');
Route::get('/syarat-ketentuan', [FrontendController::class, 'terms'])->name('frontend.terms');
Route::match(['get', 'post'], '/check-bill', [FrontendController::class, 'check'])->name('frontend.check');
Route::get('/invoice/{id}/download', [FrontendController::class, 'downloadInvoice'])->name('frontend.invoice');

// Login, Register & Reset Password
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    // Registration
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');

    // Password Reset
    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

    // Account Activation (Public)
    Route::get('/activate/{token}', [AuthController::class, 'activateUser'])->name('activate.user');
});

// Activation & Notifications (Requires Auth)
Route::middleware(['auth'])->group(function () {
    Route::post('/request-activation', [AuthController::class, 'requestRouterActivation'])->name('request.activation');

    Route::get('/notifications', [AuthController::class, 'getNotifications'])->name('notifications.index');
    Route::post('/notifications/mark-read', [AuthController::class, 'markNotificationsRead'])->name('notifications.markRead');
});

Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| PROTECTED ROUTES (Harus Login)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {

    // Redirect /dashboard ke dashboard baru
    Route::get('/dashboard', function () {
        return redirect()->route('dashboard.index');
    });

    // Dashboard Utama
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/admin/system-stats', [DashboardController::class, 'getStatsJson'])->name('dashboard.systemStats');

    // PPPoE Monitoring (Sebelumnya Dashboard)
    Route::get('/admin/pppoe', [PppoeController::class, 'index'])->name('pppoe.dashboard');
    // Route Maps Pelanggan
    Route::get('/maps', [MapController::class, 'index'])->name('maps.index');

    // Billing
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');

    // Billing Rekap (before {id} routes to avoid route conflict)
    Route::middleware(['role:admin,superadmin'])->group(function () {
        Route::get('/billing/rekap', [BillingRekapController::class, 'index'])->name('billing.rekap');
        Route::post('/billing/rekap/topup', [BillingRekapController::class, 'topUpBalance'])->name('billing.topup');
        Route::post('/billing/rekap/update-balance', [BillingRekapController::class, 'updateBalance'])->name('billing.updateBalance');

        // Rekap Operator
        Route::get('/billing/rekap-operator', [BillingRekapController::class, 'rekapOperator'])->name('billing.rekapOperator');

        // Simpan komisi operator
        Route::post('/billing/rekap-operator/komisi', [BillingKomisiController::class, 'store'])->name('billing.rekapOperator.komisi');
    });

    Route::post('/billing/{id}/pay', [BillingController::class, 'processPayment'])->name('billing.pay');
    Route::post('/billing/{id}/pay-ajax', [BillingController::class, 'processPaymentAjax'])->name('billing.payAjax');
    Route::post('/billing/{id}/pay-method', [BillingController::class, 'payWithMethod'])->name('billing.payMethod');
    Route::get('/billing/{id}/info', [BillingController::class, 'getInvoiceInfo'])->name('billing.info');
    Route::get('/billing/{id}/payments', [BillingController::class, 'getPaymentDetails'])->name('billing.payments');
    Route::post('/billing/payment/{paymentId}/cancel', [BillingController::class, 'cancelSinglePayment'])->name('billing.cancelSinglePayment');

    Route::post('/billing/{id}/cancel', [BillingController::class, 'cancelPayment'])->name('billing.cancel');
    Route::post('/billing/store', [BillingController::class, 'store'])->name('billing.store');
    Route::post('/billing/generate', [BillingController::class, 'generate'])->name('billing.generate');
    // AJAX Bulk Billing
    Route::get('/billing/generate-list', [BillingController::class, 'getList'])->name('billing.list');
    Route::post('/billing/generate-process', [BillingController::class, 'processItem'])->name('billing.process');
    Route::get('/billing/{id}/print', [BillingController::class, 'print'])->name('billing.print');

    // Aksi massal & konfigurasi billing — hanya Admin/Superadmin.
    Route::middleware(['role:admin,superadmin'])->group(function () {
        Route::delete('/billing/bulk-destroy', [BillingController::class, 'bulkDestroy'])->name('billing.bulkDestroy');
        Route::post('/billing/bulk-update-due-date', [BillingController::class, 'bulkUpdateDueDate'])->name('billing.bulkUpdateDueDate');
        Route::post('/billing/rollback-generate', [BillingController::class, 'rollbackGenerate'])->name('billing.rollbackGenerate');
    });
    Route::delete('/billing/{id}', [BillingController::class, 'destroy'])->name('billing.destroy');

    // Report (Admin & Superadmin)
    Route::middleware(['role:admin,superadmin'])->group(function () {
        Route::get('/report', [ReportController::class, 'index'])->name('report.index');
    });

    // Admin Only
    Route::middleware(['role:admin,superadmin'])->group(function () {
        // EXPORT & IMPORT
        Route::get('/customers/export', [CustomerController::class, 'export'])->name('customers.export');
        Route::post('/customers/import', [CustomerController::class, 'import'])->name('customers.import');
        Route::get('/customers/template', [CustomerController::class, 'downloadTemplate'])->name('customers.template');
        // ... (masukkan route admin lainnya disini seperti sebelumnya)
        Route::get('/company', [CompanyController::class, 'index'])->name('company.index');
        Route::post('/company', [CompanyController::class, 'update'])->name('company.update');
        Route::get('/whatsapp', [WhatsappController::class, 'index'])->name('whatsapp.index');
        // ...
        Route::get('/sync/get-list', [CustomerController::class, 'syncGetList'])->name('sync.list');
        Route::post('/sync/process', [CustomerController::class, 'syncProcessItem'])->name('sync.process');
        Route::post('/pppoe/kick', [PppoeController::class, 'kick'])->name('pppoe.kick');
        Route::post('/pppoe/toggle', [PppoeController::class, 'toggle'])->name('pppoe.toggle');
        // ...
        Route::post('/whatsapp/update', [WhatsappController::class, 'update'])->name('whatsapp.update');
        Route::post('/whatsapp/test', [WhatsappController::class, 'sendTest'])->name('whatsapp.test');
        Route::post('/whatsapp/broadcast', [WhatsappController::class, 'broadcast'])->name('whatsapp.broadcast');
        Route::post('/whatsapp/send-customer', [WhatsappController::class, 'sendToCustomer'])->name('whatsapp.send.customer');
        Route::get('/whatsapp/broadcast', [WhatsappController::class, 'broadcastIndex'])->name('whatsapp.broadcast.index');
        Route::post('/whatsapp/broadcast/process', [WhatsappController::class, 'broadcastProcess'])->name('whatsapp.broadcast.process');
        // API Helper untuk Broadcast
        Route::get('/whatsapp/broadcast/targets', [WhatsappController::class, 'getBroadcastTargets'])->name('whatsapp.broadcast.targets');
        Route::get('/whatsapp/customers', [WhatsappController::class, 'getCustomersForBroadcast'])->name('whatsapp.customers');
        Route::post('/whatsapp/broadcast/schedule', [WhatsappController::class, 'scheduleBroadcast'])->name('whatsapp.broadcast.schedule');
        Route::post('/whatsapp/unpaid-batch', [WhatsappController::class, 'scheduleUnpaidBatch'])->name('whatsapp.unpaid.batch');
        Route::post('/whatsapp/broadcast/progress', [WhatsappController::class, 'updateBroadcastProgress'])->name('whatsapp.broadcast.progress');
        Route::delete('/whatsapp/broadcast/schedule/{id}', [WhatsappController::class, 'destroyScheduled'])->name('whatsapp.broadcast.schedule.destroy');
        // Route Helper Gateway (Essential only)
        Route::post('/whatsapp/api-key', [WhatsappController::class, 'regenerateApiKey'])->name('whatsapp.apikey');
        Route::get('/whatsapp/gateway-status', [WhatsappController::class, 'getGatewayStatus'])->name('whatsapp.gateway.status');
        Route::post('/whatsapp/gateway-connect', [WhatsappController::class, 'connectGateway'])->name('whatsapp.gateway.connect');
        Route::post('/whatsapp/gateway-logout', [WhatsappController::class, 'logoutGateway'])->name('whatsapp.gateway.logout');

        // Bill Template CRUD (AJAX)
        Route::post('/whatsapp/bill-template', [WhatsappController::class, 'storeBillTemplate'])->name('whatsapp.billTemplate.store');
        Route::delete('/whatsapp/bill-template/{id}', [WhatsappController::class, 'destroyBillTemplate'])->name('whatsapp.billTemplate.destroy');

        // Route Proses Kirim (yang sudah dibuat sebelumnya)
        Route::post('/whatsapp/broadcast/process', [WhatsappController::class, 'broadcastProcess'])->name('whatsapp.broadcast.process');
        Route::delete('/customers/{id}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        // AKUNTANSI & KEUANGAN
        Route::get('/accounting', [AccountingController::class, 'index'])->name('accounting.index');
        Route::post('/accounting/expense', [AccountingController::class, 'storeExpense'])->name('accounting.store');
        Route::delete('/accounting/expense/{id}', [AccountingController::class, 'destroyExpense'])->name('accounting.destroy');
        Route::get('/accounting/print', [AccountingController::class, 'print'])->name('accounting.print');

        // MANAJEMEN ASET
        Route::get('/asset', [AssetController::class, 'index'])->name('asset.index');
        Route::post('/asset', [AssetController::class, 'store'])->name('asset.store');
        Route::put('/asset/{id}', [AssetController::class, 'update'])->name('asset.update');
        Route::delete('/asset/{id}', [AssetController::class, 'destroy'])->name('asset.destroy');
        Route::get('/asset/laporan', [AssetController::class, 'report'])->name('asset.report');
        Route::post('/asset/laporan/cetak', [AssetController::class, 'printReport'])->name('asset.print');

        Route::get('/asset/disposal', [AssetDisposalController::class, 'index'])->name('asset.disposal.index');
        Route::post('/asset/disposal', [AssetDisposalController::class, 'store'])->name('asset.disposal.store');

        // MANAJEMEN PERANGKAT
        Route::resource('devices', DeviceController::class)->except(['create', 'show', 'edit']);

        // Device Relations
        Route::get('device-relations', [DeviceRelationController::class, 'index'])->name('device-relations.index');
        Route::post('device-relations', [DeviceRelationController::class, 'store'])->name('device-relations.store');
        Route::put('device-relations/{source_id}', [DeviceRelationController::class, 'update'])->name('device-relations.update');
        Route::delete('device-relations/{source_id}', [DeviceRelationController::class, 'destroy'])->name('device-relations.destroy');

        // Device Map
        Route::get('device-map', [DeviceMapController::class, 'index'])->name('device-map.index');

        // Fetch Customer IP for Devices
        Route::get('devices/customer-ip/{id}', [DeviceController::class, 'getCustomerIp'])->name('devices.customer_ip');

        // TRAFFIC MONITOR
        Route::get('/traffic', [TrafficController::class, 'index'])->name('traffic.index');
        Route::post('/traffic/data', [TrafficController::class, 'data'])->name('traffic.data');

        // ROUTER SETTINGS (CRUD & SWITCH)
        Route::get('/router-setting', [RouterSettingController::class, 'index'])->name('router.index');
        Route::post('/router-setting', [RouterSettingController::class, 'store'])->name('router.store'); // Create & Update
        Route::post('/router-setting/activate/{id}', [RouterSettingController::class, 'activate'])->name('router.activate');
        Route::delete('/router-setting/{id}', [RouterSettingController::class, 'destroy'])->name('router.destroy');

        Route::get('/paket-plan', [PlanController::class, 'publicIndex'])->name('plans.public');
        Route::post('/paket-plan/checkout', [SubscriptionController::class, 'checkout'])->name('plans.checkout');

        // SUPERADMIN ONLY (System & Mail)
        Route::middleware(['role:superadmin'])->group(function () {
            // SYSTEM UPDATE
            Route::get('/system/update', [SystemController::class, 'index'])->name('system.index');
            Route::post('/system/update', [SystemController::class, 'update'])->name('system.update');
            Route::post('/system/update-token', [SystemController::class, 'saveToken'])->name('system.saveToken');
            Route::post('/system/clear-cache', [SystemController::class, 'clearCache'])->name('system.clear-cache');

            Route::post('/system/migrate', [SystemController::class, 'migrate'])->name('system.migrate');
            Route::get('/system/backup', [SystemController::class, 'backup'])->name('system.backup');
            Route::post('/system/restore', [SystemController::class, 'restore'])->name('system.restore');

            // MAIL SETTINGS
            Route::get('/mail/setting', [MailSettingController::class, 'index'])->name('mail.index');
            Route::post('/mail/setting', [MailSettingController::class, 'update'])->name('mail.update');
            Route::post('/mail/test', [MailSettingController::class, 'sendTestEmail'])->name('mail.test');

            // PLAN MANAGEMENT
            Route::resource('plans', PlanController::class);

            // PAYMENT SETTINGS
            Route::get('/settings/payment', [PaymentSettingController::class, 'index'])->name('payment.index');
            Route::post('/settings/payment', [PaymentSettingController::class, 'update'])->name('payment.update');

            Route::get('/settings/site', [SiteSettingController::class, 'index'])->name('site.index');
            Route::post('/settings/site', [SiteSettingController::class, 'update'])->name('site.update');
            Route::post('/users/{id}/suspend', [UserController::class, 'suspendSubscription'])->name('users.suspend');
            Route::post('/users/{id}/remove-plan', [UserController::class, 'removeSubscription'])->name('users.removePlan');

            // KONTROL MENU
            Route::get('/kontrol', [ControlController::class, 'index'])->name('control.index');
            Route::post('/kontrol/clear-login-logs', [ControlController::class, 'clearLoginLogs'])->name('control.clearLoginLogs');
            Route::post('/kontrol/clear-cron-logs', [ControlController::class, 'clearCronLogs'])->name('control.clearCronLogs');
        });

        Route::resource('users', UserController::class);
    });

    // Hotspot Routes (Admin & Operator)
    Route::prefix('hotspot')->name('hotspot.')->group(function () {
        Route::get('/monitor', [HotspotController::class, 'monitor'])->name('monitor');
        Route::get('/generate', [HotspotController::class, 'generateForm'])->name('generate');
        Route::post('/generate', [HotspotController::class, 'generateStore'])->name('generate.store');
        Route::delete('/user/{name}', [HotspotController::class, 'destroy'])->name('destroy');
    });

    // Monitor Routes (Admin & Operator)
    Route::prefix('monitor')->name('monitor.')->group(function () {
        Route::get('/dhcp-leases', [MonitorController::class, 'dhcpLeases'])->name('dhcp-leases');
        Route::get('/static-users', [MonitorController::class, 'staticUsers'])->name('static-users');
        Route::get('/simple-queues', [MonitorController::class, 'simpleQueues'])->name('simple-queues');
        Route::get('/simple-queues-json', [MonitorController::class, 'getSimpleQueuesJson'])->name('simple-queues-json');
    });

    // CUSTOMER MANAGEMENT (Accessible by Admin & Operator)
    Route::middleware(['role:admin,superadmin'])->group(function () {
        Route::post('/customers/destroy-all', [CustomerController::class, 'destroyAll'])->name('customers.destroyAll');
        Route::put('/customers/topup/{topupId}', [CustomerController::class, 'updateTopup'])->name('customers.updateTopup');
        Route::delete('/customers/topup/{topupId}', [CustomerController::class, 'deleteTopup'])->name('customers.deleteTopup');
    });
    Route::get('/customers/{id}/topup-history', [CustomerController::class, 'getTopupHistory'])->name('customers.topupHistory');
    Route::get('/customers/print-all-card', [CustomerController::class, 'printAllCards'])->name('customers.printAllCards');
    Route::get('/customers/{id}/print-card', [CustomerController::class, 'printCard'])->name('customers.printCard');
    Route::resource('customers', CustomerController::class);
});

Route::match(['get', 'post'], '/payment/webhook', [SubscriptionController::class, 'webhook'])->name('payment.webhook');
Route::get('/payment/finish', [SubscriptionController::class, 'paymentFinish'])->name('payment.finish');
Route::get('/payment/unfinish', [SubscriptionController::class, 'paymentUnfinish'])->name('payment.unfinish');
Route::get('/payment/error', [SubscriptionController::class, 'paymentError'])->name('payment.error');
