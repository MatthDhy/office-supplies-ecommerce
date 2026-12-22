<?php

use App\Http\Controllers\Api\PosScanController;
use App\Http\Controllers\Front\PaymentController;
use Illuminate\Support\Facades\Route;

// Webhook SePay: server-to-server, KHÔNG nằm trong group web, bảo vệ bằng Authorization: Apikey + throttle
Route::post('/payment/sepay/webhook', [PaymentController::class, 'webhook'])
    ->middleware('throttle:120,1')
    ->name('payment.webhook');

// Nhận mã vạch từ điện thoại / máy quét HTTP: không session/CSRF, bảo vệ bằng X-Scanner-Token + throttle
Route::post('/api/pos/scan', [PosScanController::class, 'store'])
    ->middleware('throttle:120,1')
    ->name('api.pos.scan');
