<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\MonitorController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\WhatsappController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Aplikasi Mobile
|--------------------------------------------------------------------------
| Autentikasi memakai token terenkripsi (stateless) yang diterbitkan oleh
| /api/login. Sertakan token pada header: Authorization: Bearer <token>.
*/
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::middleware(['api.token', 'throttle:120,1'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/stats', [StatsController::class, 'index']);

    Route::get('/customers', [CustomerController::class, 'index']);
    Route::post('/customers', [CustomerController::class, 'store']);
    Route::put('/customers/{customer}', [CustomerController::class, 'update']);
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy']);

    Route::get('/invoices', [InvoiceController::class, 'index']);
    Route::patch('/invoices/{invoice}/paid', [InvoiceController::class, 'setPaid'])->middleware('throttle:30,1');

    Route::prefix('monitor')->group(function () {
        Route::get('/', [MonitorController::class, 'overview']);
        Route::get('/pppoe', [MonitorController::class, 'pppoe']);
        Route::get('/dhcp-leases', [MonitorController::class, 'dhcpLeases']);
        Route::get('/static-users', [MonitorController::class, 'staticUsers']);
        Route::get('/simple-queues', [MonitorController::class, 'simpleQueues']);
    });

    // Pengiriman WhatsApp via API key (token per-user di header X-Api-Token).
    Route::post('/send-message', [WhatsappController::class, 'sendMessage'])->middleware('throttle:30,1');
});
