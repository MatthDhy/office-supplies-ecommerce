Verified at commit: 9a5aaf8c4fec2fe10b1f55803d49e19352776ce4 | Ngày: 2026-11-29

# 04 — Bản Đồ Tác Động (Impact Map)

Bảng dưới đây ánh xạ phụ thuộc ngược và xuôi của từng file/hàm trọng yếu, kèm key session/cache/lock và view/JS bị ảnh hưởng.
Trước mọi lần sửa code, tra mục tương ứng tại đây để điền mẫu `impact-analysis` và kiểm tra hồi quy đầy đủ.

## 1. Lớp Services lõi (Luồng tiền – đơn – kho – giỏ)

Đây là các điểm nút trung tâm có độ lan tỏa cao nhất trong hệ thống.
Mọi thay đổi chữ ký hàm hoặc hành vi của 4 service này đều tác động trực tiếp đến nhiều controller và tính đúng đắn tài chính.

| File::Hàm | Ai gọi nó | Nó gọi ai | Bảng / Session / Cache / Lock | View / JS phụ thuộc | Sửa thì kiểm tra thêm gì | Rủi ro |
|---|---|---|---|---|---|---|
| `CartService::{raw,count,add,update,remove,clear,detail}` | `Front\CartController`, `Front\CheckoutController`, `Front\CouponController`, `Front\WishlistController::moveToCart`, `OrderService`, `partials/header.blade.php` | `Product::active()` | Đọc/ghi `session('cart')`; đọc `products` | `partials/header` (`#cart-count`), `front/cart`, `front/checkout`, `app.js` (`.btn-add-to-cart`, `setCartCount`) | Giữ nguyên chữ ký public khi chuyển sang R3 (DB+Redis); test guest→login và logout | **Cao** (gãy toàn bộ luồng mua hàng) |
| `CouponService::{validate,consume,release}` | `Front\CouponController::apply` (`lock=false`), `OrderService::placeOrder` (`lock=true`, `consume`), `OrderService::cancel` (`release`) | `Coupon`, `OrderCoupon`, `Order` | Đọc/ghi `coupons`; đọc `order_coupons`, `orders`; `Coupon::lockForUpdate()` | JS áp mã tại `front/cart` & `front/checkout` (chưa dựng) | Kiểm `max_uses`, `per_user_limit=0`, hoàn lượt khi hủy không để `used_count < 0`, deadlock với `OrderService::cancel` | **Cao** (vượt lượt mã / giảm sai tiền) |
| `OrderService::createFromCart` & `placeOrder` | `Front\CheckoutController::store` | `CartService::{raw,clear}`, `CouponService::{validate,consume}`, `Order::generateCode`, `Product`, `Order`, `OrderItem`, `OrderCoupon` | Ghi `orders`, `order_items`, `order_coupons`; trừ `products.stock`; tăng `coupons.used_count`; xóa `session('cart')`; **`Cache::lock("checkout:{$user->id}", 20)`**; `DB::transaction(...,3)`; `Product::orderBy('id')->lockForUpdate()` | `front/checkout` (chưa dựng), `front/orders/show` | Khi làm R1: thay `decrement` bằng `StockService::deduct`; test bấm đúp, hết hàng món cuối, coupon lượt cuối | **Rất cao** (bán âm kho / đơn trùng / sai tiền) |
| `OrderService::cancel` | `Front\OrderController::cancel`, `Front\PaymentController::payosCancel`, `Front\CheckoutController::store` (khi PayOS lỗi), `Admin\OrderController::cancel`, `OrderService::cancelExpired` | `CouponService::release`, `Order`, `Product::withTrashed()` | Khóa `Order::lockForUpdate()`; cộng `products.stock`; giảm `coupons.used_count`; update `payments` (`pending→cancelled`) & `orders` (`status=cancelled`, `cancelled_at`) | `front/orders/show`, `admin/orders/show` | Khi sửa tham số hoặc ràng buộc trạng thái (vá H2 user cancel): rà soát đủ 5 caller; khi làm R1: gọi `StockService::restock` | **Rất cao** (hoàn kho 2 lần / hủy nhầm đơn đã giao hoặc đã trả tiền) |
| `OrderService::cancelExpired` | `routes/console.php` (`orders:cancel-expired`, chạy mỗi phút) | `OrderService::cancel($order, true)` | Đọc `orders` (`payos`, `pending`, `expires_at < now()`) | `front/orders/show` (`$payUrl` ẩn khi hết hạn) | Thêm `withoutOverlapping()` vào schedule; cân nhắc gọi `cancelPayosLink`; test đua với webhook trễ | **Cao** (treo kho vĩnh viễn nếu cron tắt) |
| `OrderService::restoreCart` | `Front\CheckoutController::store`, `Front\PaymentController::payosCancel` | `CartService::add` | Đọc `order_items`; ghi `session('cart')` | `front/cart`, `#cart-count` | Kiểm SP đã hết hàng/inactive được bỏ qua êm | **Thấp** |
| `PaymentService::createPayosPayment` | `Front\CheckoutController::store` | PayOS `POST /v2/payment-requests`, `Payment::create` | Đọc/ghi `payments`; đọc `config('services.payos.*')` | Redirect ngoài tới `checkoutUrl` | Chưa lock order khi check `$existing` → có thể tạo 2 link nếu bấm song song; `description` tối đa 25 ký tự | **Cao** (2 mã QR sống song song) |
| `PaymentService::{handleWebhook,syncStatus,verifySignature,markPaid}` | `Front\PaymentController::{webhook,payosReturn,payosCancel}` | PayOS `GET /v2/payment-requests/{code}`, `Order`, `Payment` | `DB::transaction(...,3)`; khóa **`Order` trước → `Payment` sau**; ghi `payments` (`paid`, `transaction_id`, `raw_response`) & `orders` (`paid`, `confirmed`) | `front/orders/show`, `admin/orders/show`, `admin/dashboard` (doanh thu) | **Vá ngay**: `verifySignature` phải từ chối khi `checksum_key` rỗng; giữ nguyên thứ tự khóa `Order→Payment` và tính idempotent | **Rất cao** (giả mạo thanh toán / mất tiền) |

## 2. Models, Middleware, Support & Traits dùng chung

Các lớp nền tảng được gọi rộng khắp ở cả Front lẫn Admin; sửa sai một accessor hoặc middleware sẽ ảnh hưởng toàn bộ site.

| File::Hàm | Ai gọi nó | Nó gọi ai | Bảng / Session / Cache / Lock | View / JS phụ thuộc | Sửa thì kiểm tra thêm gì | Rủi ro |
|---|---|---|---|---|---|---|
| `Product::getFinalPriceAttribute` & `scopeOnSale` | `CartService`, `OrderService::placeOrder`, `Product::is_on_sale`, `product-card`, `wishlist`, `products/show` | — | Đọc `products.price`, `sale_price` | Khớp biểu thức `FINAL_PRICE_SQL` trong `Front\ProductController` | Nếu đổi quy tắc giá sale phải sửa đồng bộ cả `ProductController::FINAL_PRICE_SQL` | **Cao** (lệch giá lọc vs giá giỏ hàng) |
| `Product::getImageUrlAttribute` | `CartService::detail`, `product-card`, `wishlist`, `products/show`, `orders/show` | `asset('storage/...')` | Đọc `products.image`, symlink `public/storage` | 4 view vẽ ảnh sản phẩm (sẽ gom vào `<x-product-image>` ở R2) | Kiểm ảnh URL `http...`, ảnh local, và `image=null` (hiện gọi `placehold.co`) | **TB** (vỡ ảnh toàn site) |
| `Order::TRANSITIONS` & `canChangeTo` | `OrderService::cancel`, `Admin\OrderController::{show,advance}` | — | Đọc `orders.status` | `admin/orders/show` (`$nextStatuses`) | Đổi bảng chuyển trạng thái phải kiểm tra cả nhánh hủy của User, Admin và Review (`completed`) | **Cao** |
| `User` (`isAdmin`, `isActive`, `$fillable`) | `AuthController`, `AdminMiddleware`, `EnsureUserIsActive`, `OrderService::createFromCart`, `Admin\UserController`, `partials/header` | `UserAddress`, `Order`, `Review`, `Product` (pivot `wishlists`) | `users`, `wishlists` | `partials/header`, `front/profile` | Tuyệt đối không thêm `role`, `status` vào `$fillable` | **Rất cao** (leo thang đặc quyền) |
| `EnsureUserIsActive::handle` & `AdminMiddleware::handle` | `bootstrap/app.php` (nhóm `web` và `admin`) | `User::{isActive,isAdmin}`, `Auth::logout` | Session (`invalidate`, `regenerateToken`) | Redirect `/login` hoặc trang lỗi `403` | Khi user bị khóa gọi AJAX: kiểm tra xử lý `401`/redirect trong `app.js` | **Cao** |
| `ApiResponse::{success,fail}` | 13 Controllers (Front & Admin) | `response()->json` | — | `public/assets/js/app.js::ajaxCall` đọc `res.success`, `res.message`, `res.data` | Không đổi tên 4 key JSON (`success`, `message`, `data`, `errors`) | **Cao** (gãy toàn bộ AJAX) |
| `SlugGenerator::unique` | `Admin\CategoryRequest::payload`, `Admin\ProductRequest::payload` | `DB::table($table)` (tính cả soft-deleted) | Đọc `categories.slug` hoặc `products.slug` | Form tạo/sửa Category & Product | Đảm bảo không bỏ qua bản ghi `deleted_at != null` của `products` | **Thấp** |

## 3. Controllers quan trọng & Điểm ảnh hưởng chéo

Chỉ liệt kê các controller có tương tác chéo với tồn kho, doanh thu, bảo mật hoặc view dùng chung.

| File::Hàm | Ai gọi (Route) | Gọi xuống | Tác động chéo cần chú ý | Rủi ro |
|---|---|---|---|---|
| `Admin\ProductController::{store,update,destroy}` | `admin.products.*` | `ProductRequest`, `Product`, `Storage::disk('public')` | **Lỗi H1**: `update` ghi đè `products.stock` trực tiếp; `destroy` soft delete và giữ ảnh cho đơn cũ | **Cao** |
| `Admin\OrderController::{show,updateStatus,advance,cancel}` | `admin.orders.*` | `OrderService::cancel`, `PaymentService::cancelPayosLink`, `Order::lockForUpdate` | Ảnh hưởng trực tiếp doanh thu (`DashboardController`), quyền Review (`completed`), tồn kho & coupon (`cancelled`) | **Cao** |
| `Admin\DashboardController::index` | `admin.dashboard` | `Order`, `OrderItem`, `Product`, `User` | Doanh thu tính từ `payment_status='paid' AND status!='cancelled'`; view `admin/dashboard.blade.php` chưa vẽ Chart.js & `$topProducts` | **TB** |
| `Front\ProductController::{index,show}` | `products.{index,show}` | `Product`, `Category`, `Order`, `Review`, `User` | Dùng `FINAL_PRICE_SQL` lặp logic của `Product::final_price`; AJAX trả `_grid.blade.php` + header `Vary` | **TB** |
| `Front\ProfileController::{update,storeAddress,destroyAddress,setDefaultAddress}` | `profile.*` | `ProfileUpdateRequest`, `User`, `UserAddress`, `Storage::disk('public')` | `storeAddress` đếm giới hạn 10 địa chỉ ngoài transaction; địa chỉ mặc định dùng sẵn tại `CheckoutController::index` | **TB** |

## 4. Assets, Layouts & Partials dùng chung

Sửa các file này tác động lên mọi trang khách hoặc mọi trang admin.

| File | Ai phụ thuộc | Hợp đồng (Contract) không được phá | Rủi ro |
|---|---|---|---|
| `resources/views/layouts/app.blade.php` | Toàn bộ views `front/*` và `auth/*` | `<meta name="csrf-token">`, `#toast-container`, nạp jQuery → Bootstrap → `app.js`, `@stack('styles')`, `@stack('scripts')`, `@section('footer_full')` | **Cao** |
| `resources/views/layouts/admin.blade.php` | Toàn bộ views `admin/*` | Sidebar 7 mục menu, `<meta name="csrf-token">`, `#toast-container`, `app.js`, `@stack('scripts')` (Chart.js sẽ push ở dashboard) | **TB** |
| `public/assets/js/app.js` | Mọi trang Front & Admin | `$.ajaxSetup` gắn `X-CSRF-TOKEN` + `Accept: application/json`; hàm global `toast()`, `ajaxCall()`, `setCartCount()`; delegated click `.btn-add-to-cart` (`data-id`, `data-url`, `data-qty`) và `.btn-wishlist` (`data-id`, `data-url`) | **Cao** |
| `public/assets/css/app.css` | Mọi trang (kể cả `errors/_layout`) | Token `--color-{ink,paper,white,soft,pink,mint,butter,lavender,peach,muted}`, `--pc-border`, `.pc-photo` (R2 sẽ thêm `.pc-photo--product` thay vì phá ảnh editorial trang chủ), `.pc-card`, `.pc-btn` | **TB** |
| `resources/views/partials/product-card.blade.php` | `front/product-rail`, `front/products/_grid`, `front/products/show` | Giữ class `.btn-add-to-cart`, `.btn-wishlist` và `data-id`, `data-url`; R2 sẽ thay thẻ `<img>` bằng `<x-product-image>` | **TB** |
| `resources/views/front/products/index.blade.php` + `_grid.blade.php` | `Front\ProductController::index` | JS dựa vào `#filter-form`, `#product-grid`, `[data-summary]`, `[data-crumb]`, `.filter-chip`, `.btn-reset-filters`, `#product-grid .cat-pages a` | **TB** |
