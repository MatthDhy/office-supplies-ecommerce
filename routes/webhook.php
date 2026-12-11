<?php

use App\Http\Controllers\Front\PaymentController;
use Illuminate\Support\Facades\Route;

// Webhook SePay: server-to-server, KHÔNG nằm trong group web, bảo vệ bằng Authorization: Apikey + throttle
Route::post('/payment/sepay/webhook', [PaymentController::class, 'webhook'])
    ->middleware('throttle:120,1')
    ->name('payment.webhook');
