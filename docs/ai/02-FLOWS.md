Verified at commit: 9a5aaf8c4fec2fe10b1f55803d49e19352776ce4 | Ngày: 2026-11-29

# 02 — Luồng Nghiệp Vụ Chi Tiết (Business Flows)

Tài liệu mô tả toàn bộ các luồng nghiệp vụ trọng yếu theo đúng mã nguồn thực tế, nhấn mạnh dữ liệu đọc/ghi, cơ chế transaction/locking và xử lý lỗi.
Mọi thay đổi liên quan đến luồng tiền, đơn hàng, tồn kho hoặc trạng thái phải đối chiếu lại với file này trước và sau khi sửa.

## 1. Đăng ký, Đăng nhập, Đăng xuất & Tự khóa tài khoản

Auth dùng guard `web` (session) với model `User`; tài khoản bị khóa (`status=locked`) bị chặn cả lúc đăng nhập lẫn khi đang có phiên hoạt động.
Khi guest đăng nhập/đăng ký, `session()->regenerate()` đổi session ID chống session fixation nhưng giữ nguyên `session('cart')`.

| Luồng | Trigger → Chuỗi hàm | Đọc / Ghi | Transaction / Lock | Lỗi & xử lý |
|---|---|---|---|---|
| **Đăng ký** | `POST /register` (`guest`, `throttle:10,1`) → `RegisterRequest::rules` → `AuthController::register` | Ghi `users` (`role=user`, `status=active` theo default DB; pass tự hash qua cast); `Auth::login`; `session()->regenerate()` | Không | Trùng email / pass < 6 ký tự → redirect back + validation errors |
| **Đăng nhập** | `POST /login` (`guest`, `throttle:6,1`) → `LoginRequest::rules` → `AuthController::login` | Đọc `users` với điều kiện `status='active'`; `session()->regenerate()` | Không | Sai thông tin hoặc `status=locked` → back với lỗi chung (không lộ tài khoản bị khóa hay sai pass) |
| **Đăng xuất** | `POST /logout` (`auth`) → `AuthController::logout` | `Auth::logout()`; `session()->invalidate()`; `regenerateToken()` (**xóa luôn giỏ session**) | Không | — |
| **User bị khóa giữa phiên** | Mọi request nhóm `web` → `EnsureUserIsActive::handle` | Đọc `$request->user()->isActive()`; nếu `false` → `Auth::logout()` + `invalidate()` | Không | Redirect `/login` kèm lỗi `'Tài khoản của bạn đã bị khóa.'` |

## 2. Giỏ hàng (Cart AJAX)

Giỏ hàng chỉ lưu `[product_id => quantity]` trong `session('cart')`; mọi thông tin giá, tên, ảnh, tồn kho đều được tải lại từ bảng `products` mỗi lần gọi `CartService::detail()`.
Mọi thao tác sửa giỏ đều xác thực sản phẩm còn `active` và số lượng không vượt `products.stock`.

| Thao tác | Trigger → Chuỗi hàm | Đọc / Ghi | Transaction / Lock | Lỗi & xử lý |
|---|---|---|---|---|
| **Xem giỏ** | `GET /cart` → `CartController::index` → `CartService::detail` | Đọc `session('cart')` + `products` (`active`); tự loại SP inactive/soft-deleted/hết kho, cắt `qty = min(qty, stock)`; ghi lại `session('cart')` nếu lệch | Không | Không ném lỗi; trả view `front/cart.blade.php` (hiện đang là placeholder TODO) |
| **Đếm số lượng** | `GET /cart/count` → `CartController::count` → `CartService::count` | Đọc `session('cart')`, trả `array_sum` | Không | JSON `{success:true, data:{count}}` |
| **Thêm vào giỏ** | `POST /cart/add` (từ `app.js` `.btn-add-to-cart`) → `CartController::add` → `CartService::add` | Đọc `products` (`active`); cộng dồn số lượng; kiểm `qty <= stock`; ghi `session('cart')` | Không | `DomainException` → JSON `422` qua `ApiResponse::fail` |
| **Cập nhật SL** | `PATCH /cart/update` → `CartController::update` → `CartService::update` → `CartService::detail` | Đọc `products` (`active`); kiểm `qty >= 1` và `<= stock`; ghi `session('cart')` | Không | `DomainException` → JSON `422`; thành công trả full `$cart` mới |
| **Xóa khỏi giỏ** | `DELETE /cart/remove` → `CartController::remove` → `CartService::remove` → `CartService::detail` | Xóa key khỏi `session('cart')` | Không | Trả JSON full `$cart` mới |

## 3. Áp mã giảm giá (Coupon Preview AJAX)

Endpoint `/coupon/apply` chỉ phục vụ xem trước mức giảm giá và tổng thanh toán trên giao diện; khi đặt hàng thực sự, `OrderService::placeOrder` luôn xác thực và tính lại từ đầu có khóa dòng.

| Bước | Chi tiết |
|---|---|
| **Trigger → Hàm** | `POST /coupon/apply` (`auth`, `throttle:15,1`) → `Front\CouponController::apply` → `CartService::detail` → `CouponService::validate(code, subtotal, user, lock: false)` → `OrderService::shippingFee` |
| **Dữ liệu đọc/ghi** | Chỉ đọc: `session('cart')`, `products`, `coupons` (UPPERCASE), `order_coupons` + `orders` (đếm lượt user đã dùng trên đơn `status != 'cancelled'`). Không ghi DB. |
| **Transaction / Lock** | Không (`lock = false`). |
| **Điều kiện kiểm tra** | Mã tồn tại, `status='active'`, trong khoảng `starts_at..expires_at`, `used_count < max_uses`, số lần dùng của user `< per_user_limit` (0 = không giới hạn), `subtotal >= minimum_order_amount`, `discount > 0`. |
| **Tính toán & Lỗi** | `percent`: `floor(subtotal * min(value,100) / 100)` rồi cắt theo `max_discount_amount`; `fixed`: `value`; luôn giới hạn `<= subtotal`. Phí ship tính trên `subtotal - discount` (miễn ship từ `300.000₫`, còn lại `30.000₫`). Lỗi → `DomainException` → JSON `422`. |

## 4. Checkout & Tạo đơn (COD và PayOS)

Đây là luồng nhạy cảm nhất: bảo vệ chống bấm đúp bằng `Cache::lock`, bọc toàn bộ ghi đơn–trừ kho–tiêu thụ coupon trong `DB::transaction(..., 3)` và xóa giỏ ngay khi giữ kho thành công.
Chú ý: view `front/checkout.blade.php` hiện chưa tồn tại nên `GET /checkout` sẽ lỗi view not found cho đến khi dựng xong.

| Giai đoạn | Trigger → Chuỗi hàm | Đọc / Ghi | Transaction / Lock | Lỗi & xử lý |
|---|---|---|---|---|
| **Mở trang Checkout** | `GET /checkout` (`auth`) → `CheckoutController::index` → `CartService::detail`, `OrderService::shippingFee` | Đọc `session('cart')`, `products`, `user_addresses` (mặc định lên đầu) | Không | Giỏ trống → redirect `/cart` kèm flash error |
| **Đặt đơn (chung)** | `POST /checkout` (`auth`, `throttle:10,1`) → `CheckoutRequest` → `CheckoutController::store` → `OrderService::createFromCart` → `OrderService::placeOrder` | Khóa & đọc `products` (`active`), `coupons`, `order_coupons`; ghi `orders` (`status=pending`, `payment_status=pending`, `expires_at=+15m` nếu PayOS), `order_items` (snapshot), giảm `products.stock`, ghi `order_coupons`, tăng `coupons.used_count`; xóa `session('cart')` | `Cache::lock("checkout:{$user->id}", 20)` + `DB::transaction(..., 3)` + `Product::orderBy('id')->lockForUpdate()` + `where('stock','>=',$qty)->decrement()` + `Coupon::lockForUpdate()` | User bị khóa / giỏ rỗng / không lấy được lock / SP ngừng bán / hết kho / coupon sai → `DomainException` → rollback toàn bộ, redirect back + flash error |
| **Nhánh COD** | Sau `createFromCart` trong `CheckoutController::store` | Không tạo bản ghi `payments` | Đã commit | Redirect `orders.show` kèm mã đơn |
| **Nhánh PayOS** | `CheckoutController::store` → `PaymentService::createPayosPayment` | Đọc `payments` pending cũ (nếu có dùng lại); gọi HTTP `POST /v2/payment-requests` (HMAC-SHA256); ghi `payments` (`provider_order_code`, `payment_url`, `status=pending`) | Không lock order ở bước gọi API ngoài | Nếu gọi PayOS lỗi (`Throwable`) → `report($e)` → gọi `OrderService::cancel($order, true)` (hoàn kho/coupon) → `OrderService::restoreCart($order)` → redirect `/checkout` báo lỗi |

## 5. PayOS Webhook, Return & Cancel Redirect

Nguyên tắc bảo mật cốt lõi: **không bao giờ tin query string trên URL return/cancel** để xác nhận đã trả tiền.
Chỉ `PaymentService::handleWebhook` (xác thực chữ ký HMAC-SHA256) hoặc `PaymentService::syncStatus` (server-to-server gọi PayOS API bằng API key) mới được gọi `PaymentService::markPaid`.

| Luồng | Trigger → Chuỗi hàm | Đọc / Ghi | Transaction / Lock | Lỗi & xử lý |
|---|---|---|---|---|
| **Webhook PayOS** | `POST /payment/payos/webhook` (không `auth`, không CSRF, `throttle:120,1`) → `PaymentController::webhook` → `PaymentService::handleWebhook` → `verifySignature` → `markPaid` | Đọc `payments` theo `provider_order_code`; khóa `orders` rồi khóa `payments`; ghi `payments` (`status=paid`, `transaction_id`, `paid_at`, `raw_response`) và `orders` (`payment_status=paid`, nếu `pending` → `confirmed`, `expires_at=null`). Nếu đơn đã `cancelled` → vẫn ghi `payment_status=paid`, **không hồi sinh đơn**, log cảnh báo hoàn tiền | `DB::transaction(..., 3)`; khóa **Order trước → Payment sau** (khớp `OrderService::cancel` tránh deadlock); idempotent qua check `$payment->status === 'paid'` + `UNIQUE(transaction_id)` | Sai chữ ký → `400`; số tiền lệch → log error & return; lỗi server → `500` để PayOS retry |
| **Return URL** | `GET /payment/return?orderCode=...` (`auth`) → `PaymentController::payosReturn` → `findOwnedPayment` → `PaymentService::syncStatus` | Kiểm sở hữu `payment->order->user_id === auth()->id()`; gọi PayOS `GET /v2/payment-requests/{code}`; nếu `PAID` thì chạy `markPaid` | Như `markPaid` | Không tìm thấy/không phải chủ → redirect `orders.index`; lỗi mạng PayOS → bỏ qua, chờ webhook |
| **Cancel URL** | `GET /payment/cancel?orderCode=...` (`auth`) → `PaymentController::payosCancel` → `findOwnedPayment` → `syncStatus` → `cancelPayosLink` → `OrderService::cancel($order, true)` → `restoreCart` | Nếu thực tế đã `paid` → không hủy, chuyển `orders.show`. Chưa `paid` → hủy link PayOS (best-effort) → hủy đơn (hoàn kho/coupon) → trả SP về `session('cart')` | Như `OrderService::cancel` | `DomainException` → redirect `orders.show` kèm lỗi |

## 6. Hủy đơn (User, Admin) & Hủy tự động quá hạn

Mọi thao tác hủy đơn hội tụ tại `OrderService::cancel(Order $order, bool $unpaidOnly = false)` nhằm đảm bảo hoàn kho, hoàn lượt coupon và đóng payment pending nhất quán trong 1 transaction.

| Nguồn hủy | Trigger → Chuỗi hàm | Điều kiện bổ sung & tác dụng phụ | Transaction / Lock | Lưu ý / Khe hở |
|---|---|---|---|---|
| **User tự hủy** | `POST /orders/{order:order_code}/cancel` (`auth`) → `Front\OrderController::cancel` → `OrderService::cancel($order, true)` → `PaymentService::cancelPayosLink` | Check ownership (`403`); `userCanCancel` yêu cầu `status ∈ [pending, confirmed]` và `payment_status != 'paid'`; sau khi hủy DB mới hủy link PayOS | `DB::transaction(..., 3)` + `Order::lockForUpdate()`; hoàn kho theo `orderBy('product_id')`; `CouponService::release` | **Khe hở H2**: `userCanCancel` kiểm ngoài transaction, trong `cancel()` chỉ kiểm `canChangeTo('cancelled')` nên race với Admin có thể hủy nhầm đơn `processing`/`shipping` |
| **Admin hủy** | `PATCH /admin/orders/{order}/status` (`status=cancelled`) → `Admin\OrderController::updateStatus` → `Admin\OrderController::cancel` → `OrderService::cancel($order, false)` → `cancelPayosLink` | Được hủy cả đơn đã thanh toán online; thông báo admin hoàn tiền thủ công nếu `$wasPaidOnline` | Như `OrderService::cancel` | **Khe hở H2**: `$wasPaidOnline` đọc trước transaction, có thể bỏ sót cảnh báo hoàn tiền nếu webhook vừa chạy chen vào |
| **Hết hạn PayOS** | Cron mỗi phút `routes/console.php` (`orders:cancel-expired`) → `OrderService::cancelExpired` → `OrderService::cancel($order, true)` | Lọc `payment_method='payos'`, `payment_status='pending'`, `status='pending'`, `expires_at < now()` | Từng đơn chạy transaction riêng trong `cancel()` | Không gọi `cancelPayosLink`; thiếu `withoutOverlapping()` trong schedule |

## 7. Admin cập nhật trạng thái đơn (Advance)

Admin chỉ được đẩy trạng thái theo đúng máy trạng thái `Order::TRANSITIONS`: `pending → confirmed → processing → shipping → completed` (hoặc rẽ sang `cancelled` trừ khi đã `completed`/`cancelled`).

| Bước | Chi tiết |
|---|---|
| **Trigger → Hàm** | `PATCH /admin/orders/{order}/status` (`admin`) → `Admin\OrderController::updateStatus` → `Admin\OrderController::advance` (nếu khác `cancelled`) |
| **Đọc / Ghi** | Khóa dòng `orders`; kiểm `$locked->canChangeTo($status)` và không phải đơn PayOS chưa thanh toán (`awaitingOnlinePayment`); cập nhật `orders.status`; nếu `completed` và `payment_method === 'cod'` thì đặt luôn `payment_status = 'paid'`. |
| **Transaction / Lock** | `DB::transaction(..., 3)` + `Order::whereKey($order->id)->lockForUpdate()->firstOrFail()`. |
| **Lỗi & Phản hồi** | Sai chuyển trạng thái hoặc đơn PayOS chưa thanh toán → `DomainException`; hỗ trợ cả form redirect (`back()`) lẫn AJAX (`$request->expectsJson()` trả `ApiResponse`). |

## 8. Đánh giá (Review), Yêu thích (Wishlist), Catalog AJAX & Profile

Các luồng storefront của [B] đã hoàn thiện cả backend lẫn view và sử dụng chung quy ước `ApiResponse` hoặc PRG (Post-Redirect-Get) kèm flash toast.

| Luồng | Trigger → Chuỗi hàm | Đọc / Ghi chính | Chốt bảo vệ & Lỗi |
|---|---|---|---|
| **Tạo Review** | `POST /products/{product}/reviews` (`auth`) → `ReviewRequest` → `Front\ReviewController::store` | Kiểm có đơn `completed` chứa `product_id` (lấy `order_id` mới nhất); tạo `reviews` (`status='visible'`) | Chưa mua/chưa hoàn thành → `403`; trùng `(user_id, product_id)` → kiểm trước + bắt `UniqueConstraintViolationException` |
| **Sửa Review** | `PUT /reviews/{review}` (`auth`) → `ReviewRequest` → `Front\ReviewController::update` | Cập nhật `rating`, `comment` (không cho user sửa `status`) | Không phải chủ → `403` |
| **Admin duyệt Review** | `PATCH /admin/reviews/{review}/toggle`, `DELETE /admin/reviews/{review}` → `Admin\ReviewController` | Đảo `visible <-> hidden` hoặc xóa hẳn bản ghi | Middleware `admin` |
| **Wishlist Toggle** | `POST /wishlist/toggle` (`auth`, AJAX) → `Front\WishlistController::toggle` | Nếu đã có trong `wishlists` → `detach` (kể cả SP ngừng bán); chưa có → kiểm SP `active`, `syncWithoutDetaching` kèm `created_at` | SP không bán → JSON `404`; trả `{added, count}` |
| **Wishlist → Cart** | `POST /wishlist/move-to-cart` (`auth`, AJAX) → `Front\WishlistController::moveToCart` | Gọi `CartService::add($productId)` rồi `detach` khỏi `wishlists` | Hết hàng/ngừng bán → `DomainException` JSON `422`, giữ nguyên trong wishlist |
| **Catalog Lọc AJAX** | `GET /products?...` → `Front\ProductController::index` | Lọc `Product::active()` có category `active` theo `q`, `category`, `brand`, `min_price`, `max_price`, `sort` (`newest`/`bestseller`/`price_asc`/`price_desc`), paginate 12 | AJAX trả partial `front/products/_grid.blade.php` + header `Vary: X-Requested-With`; thường trả `index.blade.php` |
| **Profile & Địa chỉ** | `PUT /profile`, `POST/DELETE/PATCH /profile/addresses*` → `Front\ProfileController` | Upload avatar `public/avatars` (xóa cũ sau update); đổi pass yêu cầu `current_password`; sổ địa chỉ tối đa 10, `DB::transaction` đảm bảo 1 địa chỉ `is_default=true` | Check ownership `403` khi xóa/đặt mặc định; `email`/`role`/`status` bị chặn khỏi `ProfileUpdateRequest` |
