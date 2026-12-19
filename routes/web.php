<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Front\CartController;
use App\Http\Controllers\Front\CheckoutController;
use App\Http\Controllers\Front\CouponController;
use App\Http\Controllers\Front\FeedbackController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\OrderController;
use App\Http\Controllers\Front\PageController;
use App\Http\Controllers\Front\PaymentController;
use App\Http\Controllers\Front\ProductController;
use App\Http\Controllers\Front\ProfileController;
use App\Http\Controllers\Front\ReviewController;
use App\Http\Controllers\Front\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ROUTES CHO KHÁCH / USER (khu Admin nằm ở routes/admin.php)
| Tag [A] [B] [C] = người phụ trách. Thêm route mới vào ĐÚNG nhóm của mình.
| throttle:N,1 = tối đa N request / phút / IP (chống dò mật khẩu, dò mã giảm giá, spam đặt đơn)
|--------------------------------------------------------------------------
*/

// ============ PUBLIC (ai cũng vào được) ============
Route::get('/', [HomeController::class, 'index'])->name('home');                              // [A]
Route::get('/products', [ProductController::class, 'index'])->name('products.index');        // [B] list + search + filter + sort
Route::get('/products/suggest', [ProductController::class, 'suggest'])
    ->middleware('throttle:60,1')
    ->name('products.suggest');                                                                 // [B] live search suggest
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show'); // [B]
Route::get('/info/{slug}', [PageController::class, 'show'])->name('pages.show');               // [B]
Route::get('/coupons/available', [CouponController::class, 'available'])
    ->middleware('throttle:30,1')
    ->name('coupon.available');
Route::get('/feedback', [FeedbackController::class, 'create'])->name('feedback.create');
Route::post('/feedback', [FeedbackController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('feedback.store');

// ============ CART (session, guest cũng dùng được) ============ [A]
Route::prefix('cart')->name('cart.')->controller(CartController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/count', 'count')->name('count');
    Route::post('/add', 'add')->name('add');
    Route::patch('/update', 'update')->name('update');
    Route::delete('/remove', 'remove')->name('remove');
});

// ============ AUTH (chưa đăng nhập) ============ [A]
Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->middleware('throttle:6,1')->name('login.submit');
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->middleware('throttle:10,1')->name('register.submit');
});
Route::middleware('guest')->controller(PasswordResetController::class)->group(function () {
    Route::get('/forgot-password', 'showForgotForm')->name('password.request');
    Route::post('/forgot-password', 'sendResetLink')->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', 'showResetForm')->name('password.reset');
    Route::post('/reset-password', 'reset')->middleware('throttle:5,1')->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ============ USER (bắt buộc đăng nhập) ============
Route::middleware('auth')->group(function () {

    // --- Checkout / Coupon / Order create --- [A]
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::post('/coupon/apply', [CouponController::class, 'apply'])->middleware('throttle:15,1')->name('coupon.apply');

    // --- Payment QR (SePay VietQR) --- [A]
    Route::get('/orders/{order:order_code}/pay', [PaymentController::class, 'show'])->name('payment.show');
    Route::get('/orders/{order:order_code}/payment-status', [PaymentController::class, 'status'])
        ->middleware('throttle:60,1')
        ->name('payment.status');

    // --- Orders (lịch sử, chi tiết, hủy) --- [B]
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order:order_code}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order:order_code}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    // --- Wishlist --- [B]
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::post('/wishlist/move-to-cart', [WishlistController::class, 'moveToCart'])->name('wishlist.move-to-cart');

    // --- Review --- [B]
    Route::post('/products/{product}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');

    // --- Profile + địa chỉ --- [B]
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/addresses', [ProfileController::class, 'storeAddress'])->name('profile.addresses.store');
    Route::delete('/profile/addresses/{address}', [ProfileController::class, 'destroyAddress'])->name('profile.addresses.destroy');
    Route::patch('/profile/addresses/{address}/default', [ProfileController::class, 'setDefaultAddress'])->name('profile.addresses.default');
});
