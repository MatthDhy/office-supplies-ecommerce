Verified at commit: 9a5aaf8c4fec2fe10b1f55803d49e19352776ce4 | Ngày: 2026-11-29

# 06 — Trạng Thái Tính Năng & Lộ Trình Kỹ Thuật (Roadmap R1–R8)

Toàn bộ backend (19 Controllers, 4 Services, 11 Migrations, 60 app routes) đã được triển khai, nhưng dự án vẫn chưa chạy trọn vẹn luồng mua hàng và quản trị do thiếu 15 view Blade (Checkout, Cart UI, toàn bộ Admin CRUD + Chart.js) và còn 2 lỗ hổng P0 (`verifySignature` key rỗng, H1 mất cập nhật kho).
Roadmap dưới đây phân tách rành mạch giữa **Hoàn thiện sản phẩm cốt lõi + Sửa lỗi (Bugfix)** với **Tính năng/Hạ tầng mở rộng**, kèm thứ tự triển khai tối ưu để giảm rủi ro.

## 1. Ma trận trạng thái tính năng hiện tại (Code là chuẩn)

Quy ước: **ĐÃ XONG** = route + controller/service chạy + view có + hết TODO/501 · **ĐANG LÀM** = có khung/backend, thiếu view hoặc còn TODO · **DỰ ĐỊNH** = chỉ có trong Plan/Đặc tả/Roadmap.
Tổng kết: **9 ĐÃ XONG · 11 ĐANG LÀM · 6 DỰ ĐỊNH** (tổng 26 hạng mục/nhóm).

| Nhóm | Tính năng | Trạng thái | Phụ trách | Bằng chứng (`file::method` & view) |
|---|---|---|---|---|
| **Core** | Trang chủ (Home Paper Club) | **ĐÃ XONG** | [A] | `Front\HomeController::index`, `front/home.blade.php` *(lưu ý: thiếu 2 file `collage-*.webp`, 2 query thừa `$categories`/`$onSale`)* |
| **Core** | Đăng ký / Đăng nhập / Đăng xuất / Phân quyền | **ĐÃ XONG** | [A] | `Auth\AuthController::*`, `AdminMiddleware::handle`, `EnsureUserIsActive::handle`, `auth/{login,register}.blade.php` |
| **Storefront** | Danh sách SP + Search/Filter/Sort/AJAX | **ĐÃ XONG** | [B] | `Front\ProductController::index`, `front/products/{index,_grid,pagination}.blade.php` *(có 1 file dư untracked `grid.blade.php`)* |
| **Storefront** | Chi tiết sản phẩm | **ĐÃ XONG** | [B] | `Front\ProductController::show`, `front/products/show.blade.php` |
| **Storefront** | Wishlist (Danh sách, toggle, chuyển vào giỏ) | **ĐÃ XONG** | [B] | `Front\WishlistController::{index,toggle,moveToCart}`, `front/wishlist.blade.php` |
| **Storefront** | Review (Viết/sửa sau khi đơn completed) | **ĐÃ XONG** | [B] | `Front\ReviewController::{store,update}`, `ReviewRequest`, tích hợp trong `front/products/show.blade.php` |
| **Storefront** | Lịch sử đơn, chi tiết đơn, user hủy đơn | **ĐÃ XONG** | [B] | `Front\OrderController::{index,show,cancel}`, `front/orders/{index,show}.blade.php` |
| **Storefront** | Profile + Sổ địa chỉ (tối đa 10) | **ĐÃ XONG** | [B] | `Front\ProfileController::*`, `ProfileUpdateRequest`, `front/profile.blade.php` |
| **Storefront** | Trang lỗi 403 / 404 / 419 / 429 / 500 | **ĐÃ XONG** | [B] | `resources/views/errors/{_layout,403,404,419,429,500}.blade.php` |
| **Tiền/Đơn** | Giỏ hàng AJAX | **ĐANG LÀM** | [A] | `CartService`, `Front\CartController` xong; `front/cart.blade.php` mới là placeholder 11 dòng còn `TODO` |
| **Tiền/Đơn** | Áp mã giảm giá (Front AJAX) | **ĐANG LÀM** | [A] | `CouponService`, `Front\CouponController::apply` xong; chưa có UI nhập mã ở `front/cart` & `front/checkout` |
| **Tiền/Đơn** | Checkout & Tạo đơn (COD/PayOS) | **ĐANG LÀM** | [A] | `CheckoutController`, `CheckoutRequest`, `OrderService` xong; **thiếu `front/checkout.blade.php`** (`GET /checkout` → 500) |
| **Tiền/Đơn** | Thanh toán PayOS / Webhook / Return / Cancel | **ĐANG LÀM** | [A] | `PaymentService`, `Front\PaymentController` xong; thiếu `PAYOS_*` ở `.env.example`, lỗ hổng `checksum_key` rỗng, chưa test live |
| **Admin** | Admin Dashboard + Chart.js | **ĐANG LÀM** | [C] | `Admin\DashboardController::index` xong; `admin/dashboard.blade.php` còn `TODO` Chart.js & chưa hiện `$topProducts` |
| **Admin** | Admin CRUD Danh mục | **ĐANG LÀM** | [C] | `Admin\CategoryController`, `CategoryRequest` xong; thiếu 3 views `admin/categories/{index,create,edit}.blade.php` |
| **Admin** | Admin CRUD Sản phẩm + Upload ảnh | **ĐANG LÀM** | [C] | `Admin\ProductController`, `ProductRequest` xong; thiếu 3 views `admin/products/{index,create,edit}.blade.php` |
| **Admin** | Admin CRUD Mã giảm giá | **ĐANG LÀM** | [C] | `Admin\CouponController`, `CouponRequest` xong; thiếu 3 views `admin/coupons/{index,create,edit}.blade.php` |
| **Admin** | Admin Quản lý Đơn hàng | **ĐANG LÀM** | [C] | `Admin\OrderController` xong; thiếu 2 views `admin/orders/{index,show}.blade.php` |
| **Admin** | Admin Quản lý Người dùng | **ĐANG LÀM** | [C] | `Admin\UserController` xong; thiếu 2 views `admin/users/{index,show}.blade.php` |
| **Admin** | Admin Quản lý Đánh giá | **ĐANG LÀM** | [C] | `Admin\ReviewController` xong; thiếu view `admin/reviews/index.blade.php` |
| **Mở rộng** | 6 nhóm dự định (Email/Quên MK, Tests, R1 Sổ cái kho, R2 Ảnh SP, R3–R6 Hạ tầng, Trang tĩnh/R8) | **DỰ ĐỊNH** | [A][B][C] | Chỉ có trong Đặc tả/Roadmap; `tests/` chỉ có 2 stub; `MAIL_MAILER=log` |

## 2. Kế hoạch chi tiết các hạng mục R0–R8

> **Quy tắc bất biến cho mọi hạng mục**: Các file `database/migrations/*`, `app/Models/*`, `database/seeders/*`, `resources/views/layouts/*` **CHỈ Leader [A] sửa**; thành viên [B]/[C] tuyệt đối không tự chạm.
> Các hạng mục **Sửa lỗi (Bugfix)** được gắn nhãn rõ: **R0 (Vá nóng bảo mật & race P0)** và **R1 (Sổ cái kho — sửa lỗi Lost Update H1)**.

### R0 — Vá nóng P0 (Bảo mật, Race Condition & Hoàn thiện 15 Views còn thiếu) `[SỬA LỖI + HOÀN THIỆN CORE]`

| Trường | Nội dung |
|---|---|
| **Mục tiêu & Lý do** | Đóng 3 lỗ hổng P0 (`PaymentService::verifySignature` chấp nhận key rỗng; `Front\OrderController::cancel` race hủy đơn đang giao; `Admin\OrderController::cancel` mất cảnh báo hoàn tiền + xóa `APP_KEY` khỏi `.env.example`), dọn file dư và hoàn thiện 15 views đang thiếu để website chạy trọn luồng E2E. |
| **File chạm / KHÔNG chạm** | **Chạm**: `PaymentService.php`, `OrderService.php`, `Front\OrderController`, `Front\PaymentController`, `Admin\OrderController`, `routes/console.php`, `.env.example`, `front/{cart,checkout}.blade.php`, 14 view `admin/*`. **KHÔNG chạm** (với [B]/[C]): `migrations/`, `Models/`, `seeders/`, `layouts/`. |
| **Migration cần?** | Không. |
| **Luồng ảnh hưởng** | Cart, Coupon, Checkout, PayOS Webhook/Cancel, Hủy đơn User/Admin, Hết hạn đơn, toàn bộ Admin UI. |
| **Rủi ro** | **Bảo mật**: cần giữ chuẩn `{{ }}` ở 14 view Admin mới, không `{!! !!}`. **Đồng thời**: kiểm đủ 5 caller khi thêm `$allowedStatuses` vào `OrderService::cancel`. **Dữ liệu cũ**: không ảnh hưởng. |
| **Cách kiểm tra** | Lệnh: `php artisan route:list`, `php artisan test`. Kịch bản đúng: đặt COD & PayOS trọn luồng, Admin CRUD 6 module. Kịch bản sai: xóa `PAYOS_CHECKSUM_KEY` gửi webhook giả phải trả `400`; user hủy đơn đã chuyển `shipping` phải bị từ chối. |
| **Ưu tiên / Công sức / Phụ thuộc** | **P0** · **L** (chia song song [A] vá P0 + Cart/Checkout view, [C] 14 Admin views) · Phụ thuộc: không. |

### R1 — Sổ cái kho (`stock_movements` & `StockService`) `[SỬA LỖI H1 — LOST UPDATE]`

| Trường | Nội dung |
|---|---|
| **Mục tiêu & Lý do** | Khắc phục triệt để lỗi ghi đè tồn kho (H1) và thiết lập truy vết nhập/xuất/hoàn/điều chỉnh; cấm sửa `products.stock` trực tiếp từ form sản phẩm. |
| **Thiết kế kỹ thuật** | Bảng `stock_movements`(`id`, `product_id`, `type` [`import`\|`sale`\|`cancel_return`\|`adjust`\|`damaged`\|`return_supplier`], `quantity` có dấu ±, `stock_before`, `stock_after`, `order_id?`, `user_id?`, `note`, `created_at`). `StockService` chạy trong `DB::transaction` + `Product::lockForUpdate()` (theo `id` tăng dần). `OrderService::{placeOrder,cancel}` gọi `StockService` thay vì `increment`/`decrement` trực tiếp (**giữ nguyên chữ ký hàm** `OrderService`). Ô `stock` ở form sửa SP thành `readonly`; thêm nút **Nhập kho / Điều chỉnh** bắt buộc `note`; trang lịch sử kho + cảnh báo tồn thấp (`stock <= ngưỡng`); lệnh đối soát `php artisan stock:reconcile` kiểm `SUM(quantity) = products.stock`. |
| **File chạm / KHÔNG chạm** | **Leader chạm**: migration `create_stock_movements_table` (kèm data migration ghi dòng `import` "Tồn đầu kỳ" cho mọi SP hiện có), `app/Models/StockMovement.php`, `app/Models/Product.php`, `app/Services/StockService.php`, `app/Services/OrderService.php`, `routes/admin.php`, `routes/console.php`. **[C] chạm**: `Admin\ProductRequest`, `Admin\ProductController`, `Admin\StockController`, `Admin\StockAdjustRequest`, views `admin/products/*` & `admin/stocks/*`. **KHÔNG chạm**: `migrations/`, `Models/`, `seeders/`, `layouts/` (chỉ Leader). |
| **Migration cần?** | **Có** (1 migration tạo `stock_movements` + backfill dòng "Tồn đầu kỳ" cho sản phẩm hiện có, kể cả `withTrashed()`). |
| **Luồng ảnh hưởng** | Tạo đơn, hủy đơn (user/admin/hết hạn/PayOS lỗi), Admin tạo/sửa sản phẩm, Admin nhập/điều chỉnh kho. |
| **Rủi ro** | **Đồng thời**: deadlock nếu thứ tự khóa `cancel` (`orders→products`) đụng luồng khác → chuẩn hóa khóa `products` theo `product_id` tăng dần. **Dữ liệu cũ**: bắt buộc backfill "Tồn đầu kỳ" đúng kể cả SP `softDeleted` để lệnh đối soát khớp 100%. **Hiệu năng**: đánh index `(product_id, created_at)` và `order_id`. |
| **Cách kiểm tra** | Lệnh: `php artisan migrate`, `php artisan stock:reconcile`, `php artisan test --filter=Stock`. Kịch bản đúng: tạo đơn → dòng `sale` (-qty); hủy đơn → `cancel_return` (+qty); nhập kho → `import` (+qty) có `note`; đối soát lệch = 0. Kịch bản sai: POST `stock=999` vào `admin.products.update` bị phớt lờ; điều chỉnh thiếu `note` hoặc làm `stock_after < 0` → báo lỗi `422`. |
| **Ưu tiên / Công sức / Phụ thuộc** | **P0** · **M** · Phụ thuộc: R0 (Admin product views). |

### R2 — Pipeline Ảnh sản phẩm & Hệ thống Pastel (`ProductImageService`, `<x-product-image>`) `[TÍNH NĂNG + SỬA UX H5]`

| Trường | Nội dung |
|---|---|
| **Mục tiêu & Lý do** | Ngừng cắt ảnh sản phẩm (`object-fit: cover`), chuẩn hóa tốc độ tải/dung lượng/bảo mật upload, đồng nhất 4+ nơi vẽ ảnh và áp tông nền pastel theo danh mục. |
| **Thiết kế kỹ thuật** | `ProductImageService`: validate `≤5MB`, `≤4000×4000px`, `jpg/png/webp`, chặn SVG; tự xoay theo EXIF; đặt ảnh lên canvas vuông 800×800 (hoặc fit) rồi re-encode WebP chất lượng ~82, sinh 3 cỡ `160`/`400`/`800`, lưu tên hash tại `storage/app/public/products/{hash}_{size}.webp`. CSS `app.css`: thêm `.pc-photo--product` (`object-fit: contain; padding: 10%;` tùy chọn `.pc-photo--multiply` dùng `mix-blend-mode: multiply` cho ảnh nền trắng). Accessor `Product::tone` ánh xạ `category.slug → tone` (dùng lại bảng của `home.blade.php` + bổ sung `giay-in-photo → peach`, `balo-tui → soft`). Blade component `<x-product-image :product="$p" size="400" />` thay 4 chỗ vẽ ảnh (`product-card`, `wishlist`, `products/show`, `orders/show`) và bỏ phụ thuộc `placehold.co` bằng SVG placeholder cục bộ. Admin form: kéo thả/dán clipboard + preview đúng khung vuông trên nền pastel. |
| **File chạm / KHÔNG chạm** | **Leader chạm**: `app/Services/ProductImageService.php`, `app/Models/Product.php` (accessor `tone`, `imageUrl($size)`), `public/assets/css/app.css`. **[B]/[C] chạm**: `resources/views/components/product-image.blade.php`, 4 view front, `Admin\ProductRequest`, `Admin\ProductController`, `admin/products/{create,edit}.blade.php`. **KHÔNG chạm**: `migrations/`, `Models/`, `seeders/`, `layouts/` (chỉ Leader). |
| **Migration cần?** | **Không** ở giai đoạn đầu (tận dụng cột `products.image` lưu đường dẫn base hoặc file 800 và suy diễn hậu tố `_160`/`_400`, giữ tương thích ngược với ảnh cũ/URL `http`). |
| **Luồng ảnh hưởng** | Admin tạo/sửa/xóa SP, hiển thị ảnh ở Home, Catalog, Chi tiết SP, Wishlist, Giỏ hàng, Checkout, Đơn hàng. |
| **Rủi ro** | **Bảo mật**: chặn SVG/polyglot nhờ re-encode WebP, chặn decompression bomb nhờ `dimensions` + kiểm `getimagesize` trước khi nạp vào GD. **Hiệu năng**: GD nén 3 bản mất ~100–300ms (chấp nhận được lúc Admin lưu). **Dữ liệu cũ**: ảnh cũ (`.jpg`/URL ngoài) vẫn hiển thị bình thường nhờ fallback. |
| **Cách kiểm tra** | Lệnh: `php -m` (có `gd`, `exif`), `php artisan storage:link`, `php artisan test --filter=ProductImage`. Kịch bản đúng: upload ảnh dọc/ngang JPEG xoay EXIF → tạo đủ 3 file `.webp`, hiển thị nguyên vẹn trên nền pastel đúng danh mục; dán ảnh từ clipboard ở form admin preview ngay. Kịch bản sai: upload `.svg`, `.php` đổi đuôi `.jpg`, ảnh >5MB hoặc 5000×5000px → bị từ chối `422`. |
| **Ưu tiên / Công sức / Phụ thuộc** | **P1** · **M** · Phụ thuộc: R0 (Admin product views). |

### R3 — Redis & Giỏ hàng bền vững (DB + Redis Cache) `[HẠ TẦNG + TÍNH NĂNG H3/H4]`

| Trường | Nội dung |
|---|---|
| **Mục tiêu & Lý do** | Chuyển `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` sang Redis để `Cache::lock` và `throttle` hoạt động tin cậy ở đa tiến trình/container; đồng thời lưu giỏ hàng user xuống DB để không mất khi hết session/đổi thiết bị. |
| **Thiết kế kỹ thuật** | Cài `predis/predis` (hoặc `ext-redis` trong Docker). Tạo bảng `cart_items` (`user_id`, `product_id`, `quantity`, `UNIQUE(user_id, product_id)`). Guest vẫn dùng session/cookie `cart_token`; khi đăng nhập/đăng ký (`AuthController::{login,register}`), gọi `CartService::mergeGuestToUser($user)` cộng dồn số lượng và cắt theo `min($qty, $product->stock)`. Redis cache danh sách giỏ theo `cart:user:{id}` (TTL ngắn, invalidate khi ghi). **Giữ nguyên 100% API public của `CartService`** (`raw/count/add/update/remove/clear/detail`). |
| **File chạm / KHÔNG chạm** | **Leader chạm**: `composer.json`, `.env.example`, `config/{session,cache,queue,database}.php`, migration `create_cart_items_table`, `app/Models/CartItem.php`, `app/Services/CartService.php`, `app/Http/Controllers/Auth/AuthController.php`. **KHÔNG chạm**: `Front\CartController`, `OrderService`, views (nhờ giữ nguyên API `CartService`). |
| **Migration cần?** | **Có** (`cart_items` + tùy chọn `failed_jobs` nếu không dùng Redis failed driver). |
| **Luồng ảnh hưởng** | Auth (login/register/logout), Cart, Wishlist `moveToCart`, Checkout, `OrderService::restoreCart`, `Cache::lock`, `throttle`. |
| **Rủi ro** | **Đồng thời**: merge cart khi user mở 2 tab login cùng lúc → dùng `upsert`/transaction. **Hiệu năng**: header gọi `CartService::count()` mọi request → bắt buộc cache Redis theo `user_id` tránh query DB lặp. **Dữ liệu cũ**: session file cũ sẽ reset 1 lần khi đổi `SESSION_DRIVER=redis`. |
| **Cách kiểm tra** | Lệnh: `redis-cli ping`, `php artisan migrate`, `php artisan test --filter=Cart`. Kịch bản đúng: guest thêm 2 bút → login tài khoản đã có 3 bút (tồn 4) → giỏ gộp thành 4 (cắt theo tồn kho); logout rồi login máy khác vẫn còn giỏ; `Cache::lock` khóa được giữa 2 worker. Kịch bản sai: Redis tắt → báo lỗi rõ ràng/healthcheck fail. |
| **Ưu tiên / Công sức / Phụ thuộc** | **P1** · **M** · Phụ thuộc: R0. |

### R4 — Realtime (Laravel Reverb + Echo) `[TÍNH NĂNG]`

| Trường | Nội dung |
|---|---|
| **Mục tiêu & Lý do** | Đẩy cập nhật tức thời không cần F5: Admin nhận thông báo đơn mới/thanh toán thành công/cảnh báo tồn kho thấp; User thấy trạng thái đơn và xác nhận PayOS nhảy realtime. |
| **Thiết kế kỹ thuật** | Cài `laravel/reverb` + `laravel-echo` + `pusher-js`, phát event qua Queue (`ShouldBroadcast` với `afterCommit()`). Kênh private `orders.{userId}` (chỉ đúng user đó nghe) và `admin.dashboard` (chỉ `$user->isAdmin() && $user->isActive()`). Các sự kiện: `OrderCreated`, `OrderStatusUpdated`, `PaymentSucceeded`, `StockLowAlert`. |
| **File chạm / KHÔNG chạm** | **Leader chạm**: `composer.json`, `bootstrap/app.php` (bật `channels`), `routes/channels.php`, `config/broadcasting.php`, `app/Events/*`, phát event từ `OrderService`, `PaymentService`, `Admin\OrderController`, `StockService`. **[B]/[C] chạm**: JS listener ở `front/orders/show.blade.php` & `layouts/admin.blade.php`. |
| **Migration cần?** | Không. |
| **Luồng ảnh hưởng** | Đặt đơn, Webhook PayOS, Admin đổi trạng thái đơn, biến động kho R1. |
| **Rủi ro** | **Bảo mật**: **Bắt buộc** kiểm authorization trong `routes/channels.php`, không bao giờ dùng public channel cho đơn hàng (lộ PII). **Hiệu năng**: luôn `ShouldBroadcast` qua Redis Queue + `afterCommit` để không làm chậm HTTP checkout và không bắn event khi transaction rollback. |
| **Cách kiểm tra** | Lệnh: `php artisan reverb:start`, `php artisan queue:work`. Kịch bản đúng: Webhook PayOS về → trang `orders/show` tự đổi sang "Đã xác nhận" và Admin hiện toast. Kịch bản sai: User A đăng ký kênh `private-orders.{userB}` → server trả `403`. |
| **Ưu tiên / Công sức / Phụ thuộc** | **P2** · **M** · Phụ thuộc: R1, R3 (Redis Queue), R5 (proxy WebSocket WSS). |

### R5 — Docker & Deploy VPS Production `[HẠ TẦNG H3]`

| Trường | Nội dung |
|---|---|
| **Mục tiêu & Lý do** | Đóng gói đồng nhất môi trường và vận hành an toàn có HTTPS công khai cho PayOS webhook, scheduler tự chạy mỗi phút, queue worker và backup tự động. |
| **Thiết kế kỹ thuật** | Docker Compose 7 dịch vụ: `proxy` (Caddy hoặc Nginx + Let's Encrypt HTTPS, reverse proxy PHP-FPM & WSS Reverb, chặn `.php` trong `/storage/`), `app` (PHP 8.3-FPM + `pdo_mysql`, `gd`, `exif`, `redis`, `opcache`), `worker` (`queue:work`), `scheduler` (vòng lặp `schedule:run` 60s), `reverb` (khi bật R4), `mysql` (8.0), `redis` (7-alpine). Named volumes cho `mysql_data` và `storage_public`. `.env` production: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` mới, `SESSION_SECURE_COOKIE=true`, `PAYOS_*`, Redis. Cấu hình `trustProxies` & Security Headers. Deploy chuẩn: `composer install --no-dev`, `migrate --force`, `storage:link`, `config/route/view:cache`. Cron backup `mysqldump` hàng ngày + UFW firewall chỉ mở `22, 80, 443`. |
| **File chạm / KHÔNG chạm** | **Leader chạm**: `Dockerfile`, `docker-compose.yml`, `docker/caddy/Caddyfile` (hoặc Nginx), `docker/php/php.ini`, `bootstrap/app.php` (`trustProxies`), SecurityHeaders middleware, `.env.example`, `scripts/deploy.sh`, `scripts/backup-db.sh`. |
| **Migration cần?** | Không. |
| **Luồng ảnh hưởng** | Toàn bộ hệ thống (HTTPS, Cookie, Webhook PayOS, Scheduler `orders:cancel-expired`, Upload `storage`). |
| **Rủi ro** | **Bảo mật**: để lộ cổng 3306/6379 ra internet; quên tắt `APP_DEBUG`; quên `trustProxies` làm hỏng `throttle`. **Dữ liệu cũ**: mất ảnh upload hoặc DB nếu không mount persistent volume. |
| **Cách kiểm tra** | Lệnh: `docker compose config`, `docker compose ps`, `curl -I https://<domain>/up`, `docker compose exec app php artisan schedule:list`. Kịch bản đúng: HTTPS xanh, `/up` trả 200, PayOS gọi được webhook, đơn quá hạn tự hủy sau 1 phút, restart container không mất ảnh/DB. Kịch bản sai: truy cập `/storage/test.php` không thực thi PHP; truy cập cổng 3306 từ ngoài bị firewall chặn. |
| **Ưu tiên / Công sức / Phụ thuộc** | **P1** · **L** · Phụ thuộc: R0, R3. |

### R6 — Định hướng Kubernetes (Chỉ lý thuyết) `[HẠ TẦNG — LÝ THUYẾT]`

| Trường | Nội dung |
|---|---|
| **Mục tiêu & Lý do** | Chuẩn bị kiến trúc không trạng thái (stateless) để sẵn sàng chuyển từ 1 VPS sang cụm K8s khi lưu lượng tăng cao (không triển khai code trong đồ án). |
| **Thiết kế lý thuyết** | App PHP-FPM + Nginx sidecar stateless (`Deployment` + HPA); Session/Cache/Queue/Lock dùng Redis managed/cluster; ảnh chuyển từ local volume sang **S3/MinIO** (`FILESYSTEM_DISK=s3` — `config/filesystems.php` đã cấu hình sẵn driver `s3`); MySQL Managed hoặc Operator (primary + replica); `orders:cancel-expired` tách thành K8s `CronJob`; Queue worker là `Deployment` riêng; Migration chạy bằng K8s `Job` (pre-deploy hook); toàn bộ pod dùng chung `APP_KEY` và `PAYOS_*` qua K8s `Secret` (hoặc External Secrets). |
| **File chạm / Migration / Rủi ro** | Chỉ tài liệu tại `docs/ai/08-INFRA-DEPLOY.md` (không chạm code/migration). Rủi ro nếu áp dụng thật: ảnh cục bộ chưa di chuyển lên S3 sẽ mất giữa các pod; khác `APP_KEY` giữa các pod sẽ làm hỏng session/CSRF. |
| **Ưu tiên / Công sức / Phụ thuộc** | **P2** · **S** (tài liệu lý thuyết đã ghi ở `08-INFRA-DEPLOY.md`) · Phụ thuộc: R3, R5. |

### R7 — Bộ Test tự động & Test đồng thời (`OrderService` / `PaymentService`) `[CHẤT LƯỢNG — BẢO VỆ HỒI QUY]`

| Trường | Nội dung |
|---|---|
| **Mục tiêu & Lý do** | Repo hiện chưa có test nghiệp vụ nào (chỉ 2 stub). Cần test tự động cho luồng tiền–kho–coupon–webhook để chứng minh độ an toàn và chống hồi quy khi sửa R0–R3. |
| **Thiết kế kỹ thuật** | Cấu hình DB test MySQL riêng (bắt buộc MySQL/InnoDB cho `lockForUpdate` & concurrency, không dùng SQLite `:memory:` cho test đồng thời). Viết Feature/Integration tests cho: (1) 2+ tiến trình mua món cuối cùng → đúng 1 thành công, tồn kho = 0, không âm; (2) bấm đúp checkout → chỉ tạo 1 đơn (`Cache::lock`); (3) coupon còn 1 lượt (`max_uses=1` và `per_user_limit=1`) → chỉ 1 đơn áp được; (4) webhook gửi lặp 3 lần → chỉ `markPaid` 1 lần; (5) webhook đến SAU khi đơn đã hết hạn/hủy → ghi nhận `paid`, giữ nguyên `cancelled`, không hoàn/trừ kho sai; (6) user hủy đơn khi Admin chuyển `shipping` → bị chặn; (7) webhook với `PAYOS_CHECKSUM_KEY` rỗng hoặc sai chữ ký → `400`. |
| **File chạm / KHÔNG chạm** | **Leader chạm**: `phpunit.xml`, `tests/Feature/OrderConcurrencyTest.php`, `tests/Feature/CouponFlowTest.php`, `tests/Feature/PaymentWebhookTest.php`, `tests/Feature/StockLedgerTest.php`, `tests/Feature/SecurityAccessTest.php`, `database/factories/*`. **KHÔNG chạm**: dữ liệu DB dev. |
| **Migration cần?** | Không (dùng `RefreshDatabase` hoặc `DatabaseTruncation` trên DB test riêng). |
| **Luồng ảnh hưởng** | Kiểm chứng toàn bộ `OrderService`, `CouponService`, `PaymentService`, `StockService`, `CartService`, phân quyền. |
| **Rủi ro** | **Đồng thời**: test đa tiến trình (`Symfony\Component\Process\Process` chạy song song trên MySQL test) cần tắt `RefreshDatabase` transaction wrapper (dùng `DatabaseTruncation`) thì các kết nối mới thấy được nhau. |
| **Cách kiểm tra** | Lệnh: `php artisan test` (trên máy dev/Docker có MySQL test). Kịch bản đúng: 100% test pass, chạy lặp 10 lần không flaky. Kịch bản sai: cố tình bỏ `lockForUpdate` → test đồng thời phải fail ngay. |
| **Ưu tiên / Công sức / Phụ thuộc** | **P0** · **M** · Phụ thuộc: R0, R1. |

### R8 — Backlog tính năng "Web Thật" (P1–P2) `[TÍNH NĂNG & TỐI ƯU]`

| Mã | Hạng mục | Ưu tiên | Công sức | Migration? | Phụ thuộc | Ghi chú phạm vi & file chạm chính |
|---|---|---|---|---|---|---|
| **R8.1** | Chọn địa chỉ từ Sổ địa chỉ ngay tại Checkout | **P1** | **S** | Không | R0 | `CheckoutController::index` đã truyền `$addresses` & `$default`; chỉ cần dựng UI chọn nhanh trong `front/checkout.blade.php` |
| **R8.2** | Quên mật khẩu & Xác minh email | **P1** | **M** | Có (`password_reset_tokens`, `users.email_verified_at`) | R3/Mail | Kích hoạt Laravel Password Broker (`config/auth.php` đã trỏ sẵn) + SMTP/Queue |
| **R8.3** | Email xác nhận đơn & đổi trạng thái (Queue) | **P1** | **M** | Không | R3 (Redis Queue) | Mailable + `ShouldQueue` sau commit từ `OrderService`, `PaymentService`, `Admin\OrderController` |
| **R8.4** | Mini-cart dropdown/offcanvas | **P1** | **S** | Không | R0 | Thêm JSON endpoint hoặc mở rộng `CartController::count` + partial header + `app.js` |
| **R8.5** | Cache trang chủ & tối ưu truy vấn | **P1** | **S** | Không | R3 | Cache `HomeController::index` (bỏ 2 query thừa `$categories`/`$onSale`), sửa `whereDate` ở `Admin\OrderController::index`, bỏ `ORDER BY RAND()` ở `ProductController::show` |
| **R8.6** | Autocomplete tìm kiếm + `FULLTEXT` index | **P2** | **M** | Có (`FULLTEXT(name, brand)` trên `products`) | R8.5 | API `GET /products/suggest` + debounce JS + thay `LIKE '%...%'` bằng `MATCH ... AGAINST` |
| **R8.7** | Phí ship theo vùng/tỉnh thành | **P2** | **M** | Có (bảng `shipping_zones` + cột tỉnh/quận) | R0 | Thay hằng `OrderService::SHIPPING_FEE` bằng `ShippingService` |
| **R8.8** | Hóa đơn PDF & Xuất Excel báo cáo Admin | **P2** | **M** | Không | R0 | `barryvdh/laravel-dompdf` (in hóa đơn từ snapshot đơn), `maatwebsite/excel` (export đơn/kho/doanh thu) |
| **R8.9** | Audit Log hành động Admin | **P2** | **M** | Có (`audit_logs`) | R0 | Ghi vết đổi trạng thái đơn, khóa user, đổi giá SP, điều chỉnh kho |
| **R8.10** | SEO (meta OG, canonical, `sitemap.xml`) & Sentry | **P2** | **S** | Không | R5 | Sitemap động cho SP/danh mục active; cài `sentry/sentry-laravel` theo dõi lỗi production |

## 3. Thứ tự triển khai đề xuất

Ưu tiên tuyệt đối: **vá lỗ hổng P0 + dựng xong UI đang thiếu → sửa lỗi kho H1 → bọc test đồng thời → nâng cấp ảnh & Redis → đóng gói VPS → mở rộng realtime & backlog**.

| Thứ tự | Hạng mục | Loại | Lý do xếp thứ tự |
|---|---|---|---|
| **1** | **R0** (Vá P0 + 15 views đang thiếu) | **Sửa lỗi + Core** | Bỏ chặn 500 ở `/checkout` & Admin; đóng ngay lỗ hổng giả mạo webhook & user hủy đơn đang giao |
| **2** | **R1** (Sổ cái kho `StockService`) | **Sửa lỗi (H1)** | Xử lý triệt để Lost Update tồn kho trước khi dữ liệu đơn hàng thật phát sinh |
| **3** | **R7** (Bộ test tự động & đồng thời) | **Chất lượng** | Tạo lưới an toàn tự động xác minh R0 & R1 trước khi refactor lớn sang R2/R3 |
| **4** | **R2** (Pipeline ảnh + Pastel + Component) | **Tính năng + UX (H5)** | Độc lập với Redis, cải thiện mạnh thẩm mỹ & tốc độ tải, gia cố bảo mật upload |
| **5** | **R3** (Redis + Giỏ hàng bền DB) | **Hạ tầng + Tính năng (H3/H4)** | Nền tảng bắt buộc để `Cache::lock`, `throttle`, Queue và Session chạy ổn định trên production |
| **6** | **R5** (Docker Compose + VPS HTTPS) | **Hạ tầng (H3)** | Đưa hệ thống lên HTTPS thật để chạy Webhook PayOS & Scheduler mỗi phút |
| **7** | **R4** (Reverb Realtime) | **Tính năng** | Cần sẵn Redis Queue (R3) và reverse proxy WSS (R5) |
| **8** | **R8** (Backlog web thật P1→P2) | **Tính năng** | Bắt đầu từ R8.1 (chọn địa chỉ checkout) → R8.2/R8.3 (Email) → R8.5 (Cache) → phần còn lại |
| **9** | **R6** (Hướng K8s) | **Lý thuyết** | Chỉ tài liệu hóa kiến trúc mở rộng khi vượt ngưỡng 1 VPS |
