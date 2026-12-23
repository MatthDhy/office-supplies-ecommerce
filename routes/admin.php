<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FeedbackController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentEventController;
use App\Http\Controllers\Admin\PosController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ROUTES ADMIN — tự động có prefix "/admin", tên "admin.*", middleware auth+admin
| (cấu hình trong bootstrap/app.php). Ví dụ: route('admin.products.index') => /admin/products
|--------------------------------------------------------------------------
*/

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');   // [C]

Route::controller(PosController::class)->prefix('pos')->name('pos.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/lookup', 'lookup')->name('lookup');
    Route::get('/scan/pull', 'pullScans')->name('scan.pull');
    Route::post('/scan/clear', 'clearScans')->name('scan.clear');
    Route::post('/scan/simulate', 'simulateScan')->name('scan.simulate');
    Route::post('/coupon/preview', 'previewCoupon')->name('coupon.preview');
    Route::post('/orders', 'store')->middleware('throttle:30,1')->name('orders.store');
    Route::get('/orders/{order}/status', 'status')->name('orders.status');
    Route::post('/orders/{order}/cancel', 'cancel')->name('orders.cancel');
});

Route::patch('categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])
    ->name('categories.toggle-status');
Route::resource('categories', CategoryController::class)->except('show');   // [C]

Route::get('products/barcodes', [ProductController::class, 'barcodes'])->name('products.barcodes');
Route::post('products/barcodes/generate-missing', [ProductController::class, 'generateMissingBarcodes'])->name('products.barcodes.generate-missing');
Route::post('products/{product}/barcode', [ProductController::class, 'generateBarcode'])->name('products.barcode.generate');
Route::patch('products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');
Route::patch('products/{product}/toggle-featured', [ProductController::class, 'toggleFeatured'])->name('products.toggle-featured');
Route::patch('products/{product}/adjust-stock', [ProductController::class, 'adjustStock'])->name('products.adjust-stock');
Route::post('products/{product}/duplicate', [ProductController::class, 'duplicate'])->name('products.duplicate');
Route::patch('products/{id}/restore', [ProductController::class, 'restore'])->name('products.restore');
Route::resource('products', ProductController::class)->except('show');      // [C]

Route::patch('coupons/{coupon}/toggle-status', [CouponController::class, 'toggleStatus'])->name('coupons.toggle-status');
Route::resource('coupons', CouponController::class)->except('show');        // [C]

Route::controller(OrderController::class)->prefix('orders')->name('orders.')->group(function () { // [C]
    Route::get('/', 'index')->name('index');
    Route::get('/export', 'export')->name('export');
    Route::get('/{order}', 'show')->name('show');
    Route::get('/{order}/print', 'print')->name('print');
    Route::patch('/{order}/status', 'updateStatus')->name('status');
});

Route::get('/payment-events', [PaymentEventController::class, 'index'])->name('payment-events.index');

Route::controller(UserController::class)->prefix('users')->name('users.')->group(function () {    // [C]
    Route::get('/', 'index')->name('index');
    Route::get('/{user}', 'show')->name('show');
    Route::patch('/{user}/toggle-status', 'toggleStatus')->name('toggle');
});

Route::controller(ReviewController::class)->prefix('reviews')->name('reviews.')->group(function () { // [C]
    Route::get('/', 'index')->name('index');
    Route::patch('/{review}/toggle', 'toggle')->name('toggle');
    Route::delete('/{review}', 'destroy')->name('destroy');
});

Route::controller(FeedbackController::class)->prefix('feedbacks')->name('feedbacks.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/{feedback}', 'show')->name('show');
    Route::patch('/{feedback}', 'update')->name('update');
});
