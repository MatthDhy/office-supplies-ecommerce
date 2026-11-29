Verified at commit: 9a5aaf8c4fec2fe10b1f55803d49e19352776ce4 | Ngày: 2026-11-29

# 01 — Kiến Trúc Hệ Thống & Phân Công

Hệ thống là ứng dụng thương mại điện tử đơn khối (Monolith MVC) xây bằng Laravel 11 + Blade + Bootstrap 5 + jQuery/AJAX, tách biệt rõ khu Khách hàng (`Front/*`) và khu Quản trị (`Admin/*`).
Phần backend (11 migrations, 10 Models, 4 Services, 19 Controllers, 8 FormRequests, 60 app routes) đã hoàn thiện gần như toàn bộ; điểm nghẽn hiện tại nằm ở 15 view Blade chưa dựng (chủ yếu Admin và Checkout/Cart) cùng các hạng mục gia cố đồng thời, kho, bảo mật và hạ tầng.

## 1. Công nghệ & Môi trường thực tế

Thông tin dưới đây được kiểm chứng trực tiếp từ `composer.json`, `package.json`, `layouts/*.blade.php` và lệnh `php -v` / `php -m`.
Không dùng SPA framework (React/Vue/Angular); toàn bộ tương tác động dựa trên jQuery 3.7.1 + Bootstrap 5.3.3 CDN.

| Lớp | Công nghệ thực tế trong repo | Ghi chú xác minh |
|---|---|---|
| Backend | Laravel `^11.0`, PHP `8.3.33` (`composer.json` yêu cầu `^8.2`) | Có `gd`, `exif`, `fileinfo`, `pdo_mysql`, `pdo_sqlite`; **chưa có** `ext-redis`, `imagick`, `predis` |
| Database | MySQL 8 (`DB_CONNECTION=mysql`, `utf8mb4`, `strict=true`) | 11 migrations (11 bảng nghiệp vụ, không dùng bảng `sessions`/`cache`/`jobs`) |
| Giao diện | Blade + Bootstrap 5.3.3 + Bootstrap Icons 1.11.3 + Paper Club CSS | Font `Baloo 2` + `Be Vietnam Pro`; CSS tách `app.css` + `pages/*.css` |
| Tương tác | jQuery 3.7.1 + AJAX (`public/assets/js/app.js`) | JSON chuẩn qua `ApiResponse` trait (`{success, message, data, errors}`) |
| Thanh toán | COD + PayOS / VietQR (`PaymentService` gọi HTTP trực tiếp) | Không dùng SDK ngoài; `.env.example` hiện thiếu biến `PAYOS_*` |
| Biểu đồ | Chart.js (dự kiến cho `admin/dashboard.blade.php`) | Backend `DashboardController::index` đã trả `$chartLabels`, `$chartData`, `$topProducts`; view chưa nhúng Chart.js |
| Session / Cache / Queue | `file` / `file` / `sync` (`.env.example`) | Phù hợp dev 1 máy; cản trở scale ngang và `Cache::lock` phân tán |
| Build assets | Vite có sẵn trong `package.json` nhưng **không dùng ở runtime** | Views nạp trực tiếp `public/assets/css/*` và `public/assets/js/app.js` |

## 2. Luồng Request tổng thể

Mọi request đều đi qua `bootstrap/app.php` để định tuyến giữa `routes/web.php` (nhóm `web`) và `routes/admin.php` (tự gắn prefix `/admin`, tên `admin.*`, middleware `web`, `auth`, `admin`).
Middleware `EnsureUserIsActive` được gắn vào cuối nhóm `web`, nên mọi tài khoản bị khóa đều bị đăng xuất ngay ở request kế tiếp.

| Bước | Thành phần | Trách nhiệm |
|---|---|---|
| 1 | `bootstrap/app.php` | Nạp `routes/web.php`, `routes/admin.php`, `routes/console.php`, `/up`; đăng ký alias `admin`, gắn `EnsureUserIsActive` vào `web`, miễn CSRF cho `payment/payos/webhook` |
| 2 | `routes/{web,admin}.php` | Khớp URL, Route Model Binding (`{product:slug}`, `{order:order_code}`, `{category}`...), gắn `auth`, `guest`, `admin`, `throttle` |
| 3 | `app/Http/Middleware/*` | `AdminMiddleware::handle` chặn non-admin hoặc admin bị khóa (`403`); `EnsureUserIsActive::handle` logout + invalidate session nếu user bị khóa |
| 4 | `app/Http/Requests/*` | Validate input, chuẩn hóa dữ liệu (`prepareForValidation`), trả lỗi tiếng Việt, tạo mảng sạch (`payload()`) |
| 5 | `app/Http/Controllers/*` | Mỏng: điều phối request, kiểm tra ownership, gọi Service/Model, bắt `DomainException`, trả Blade view hoặc `ApiResponse` JSON |
| 6 | `app/Services/*` | Nghiệp vụ lõi nhiều bước: `CartService`, `CouponService`, `OrderService`, `PaymentService` (transaction, locking, gọi API PayOS) |
| 7 | `app/Models/*` & `app/Support/*` | Eloquent ORM, scopes, accessors (`final_price`, `image_url`), `Order::TRANSITIONS`, `SlugGenerator::unique` |
| 8 | `resources/views/*` + `public/assets/*` | Render HTML (Bootstrap 5 + Paper Club tokens) hoặc JSON cho `app.js::ajaxCall` |

## 3. Cấu trúc thư mục & Quyền sửa theo vai trò

Phân quyền sửa thư mục nhằm giảm xung đột Git trong nhóm 3 người và bảo vệ toàn vẹn schema/luồng tiền.
Ký hiệu: `🔒` Chỉ Leader sửa · `✏️` Được sửa đúng phạm vi · `⚠️` File chung cần phối hợp.

| Thư mục / File | Quyền sửa | Nội dung & ghi chú thực tế |
|---|---|---|
| `database/migrations/`, `database/seeders/` | `🔒` Leader | 11 migrations, 4 seeders (`DatabaseSeeder`, `User`, `Category`, `Product`) |
| `app/Models/`, `app/Support/`, `bootstrap/app.php` | `🔒` Leader | 10 Models, `SlugGenerator`, cấu hình routing & middleware |
| `app/Http/Middleware/`, `app/Http/Traits/` | `🔒` Leader | `AdminMiddleware`, `EnsureUserIsActive`, `ApiResponse` |
| `app/Services/` | `🔒` [A] Leader | 4 services lõi tiền–đơn–giỏ–thanh toán |
| `app/Http/Controllers/Auth/` | `🔒` [A] Leader | `AuthController` (đăng ký, đăng nhập, đăng xuất) |
| `app/Http/Controllers/Front/` | `✏️` [A] & [B] | [A]: `Home`, `Cart`, `Coupon`, `Checkout`, `Payment` · [B]: `Product`, `Wishlist`, `Review`, `Order`, `Profile` |
| `app/Http/Controllers/Admin/` | `✏️` [C] | 7 controllers: `Dashboard`, `Category`, `Product`, `Coupon`, `Order`, `User`, `Review` |
| `app/Http/Requests/` | `✏️` Theo module | `Auth/*`, `CheckoutRequest` [A] · `ReviewRequest`, `ProfileUpdateRequest` [B] · `Admin/*` [C] |
| `routes/web.php`, `routes/admin.php`, `routes/console.php` | `🔒` Leader | Đã khai báo đầy đủ 60 route ứng dụng + lịch `orders:cancel-expired` |
| `resources/views/layouts/`, `resources/views/partials/` | `🔒` / `⚠️` Chung | `layouts/{app,admin}`, `partials/{header,footer,product-card}` |
| `resources/views/front/`, `resources/views/errors/` | `✏️` [A] & [B] | [B] đã dựng đủ views; [A] còn thiếu `front/checkout.blade.php` và hoàn thiện `front/cart.blade.php` |
| `resources/views/admin/` | `✏️` [C] | Mới có `admin/dashboard.blade.php` (còn TODO); thiếu toàn bộ 13 view CRUD/quản lý |
| `public/assets/css/app.css`, `public/assets/js/app.js` | `⚠️` Chung | Design tokens Paper Club + helper `ajaxCall`, `toast`, `.btn-add-to-cart`, `.btn-wishlist` |
| `public/assets/css/pages/*.css` | `✏️` Theo trang | 7 file CSS riêng (`home`, `catalog`, `product-detail`, `wishlist`, `orders`, `profile`, `error`) |

## 4. Phân công nhóm & Thực trạng triển khai

Ba thành viên chia theo lát cắt dọc giữa nền tảng/luồng tiền, cửa hàng khách và khu quản trị.
Điểm đáng chú ý: toàn bộ Controller và FormRequest của cả 3 vai trò đã được code xong, chỉ còn khoảng trống ở tầng View của [A] và [C].

| Thành viên | Phạm vi phụ trách | Thực trạng xác minh từ code |
|---|---|---|
| **[A] Huy (Leader)** | Khung, DB, Auth, Home, Cart, Coupon, Checkout/Order, Payment PayOS, bảo mật, deploy | Xong nền tảng, Auth, Home, 4 Services, 5 Controllers; **còn thiếu** UI `front/cart.blade.php`, view `front/checkout.blade.php`, cấu hình `PAYOS_*`, test |
| **[B] Storefront** | Catalog AJAX, Chi tiết SP, Wishlist, Review, Đơn hàng khách, Profile + Địa chỉ, Trang lỗi | **Hoàn thành 100%** cả Controller, Request, View, CSS riêng (có 1 file rác untracked `front/products/grid.blade.php`) |
| **[C] Admin** | Dashboard Chart.js, CRUD Danh mục/SP/Coupon, Quản lý Đơn/User/Review | Backend 7 Controllers + 3 Admin FormRequests **đã xong**; **thiếu 13 views CRUD** và phần Chart.js + `$topProducts` ở `admin/dashboard.blade.php` |

## 5. Mâu thuẫn giữa Tài liệu gốc và Code (Lấy CODE làm chuẩn)

Khi đọc `README.md`, `Plan_Web.txt`, `Dac_ta_do_an_Website_Ban_Van_Phong_Pham.md` và `WebBanVanPhongPham-DB.sql`, có một số điểm đã lỗi thời so với code hiện tại.
Mọi phát triển tiếp theo phải bám theo bảng đối chiếu dưới đây.

| Hạng mục | Tài liệu gốc nói | Thực tế trong CODE (Chuẩn) |
|---|---|---|
| Trạng thái `abort(501)` | `README.md` bảo tìm `abort(501)` để làm controller | Grep `abort(501)` ra **0 kết quả**; 19/19 controller đã viết xong logic |
| Vị trí Admin FormRequests | `Plan_Web.txt` để ở `app/Http/Requests/{Category,Product,Coupon}Request.php` | Thực tế nằm trong `app/Http/Requests/Admin/` |
| Schema SQL vs Migrations | `WebBanVanPhongPham-DB.sql` dùng `int` có dấu, không có `ON DELETE CASCADE` | Migrations dùng `unsignedInteger` cho `stock`/`quantity`/`used_count`, có `cascadeOnDelete()` cho `user_addresses` và `wishlists`, thêm `softDeletes()` cho `products` |
| Middleware & Support mới | `Plan_Web.txt` chỉ nêu `AdminMiddleware` | Code bổ sung `EnsureUserIsActive` (nhóm `web`) và `app/Support/SlugGenerator.php` |
| Trang lỗi | `Plan_Web.txt` liệt kê 403/404/500 | Code đã có 5 trang: 403, 404, 419, 429, 500 + `errors/_layout.blade.php` |
| Đơn hết hạn PayOS | `Dac_ta_do_an` không mô tả cron hết hạn | Code có `orders.expires_at` (15 phút), `OrderService::cancelExpired`, lịch `orders:cancel-expired` trong `routes/console.php` |
| Thiết kế giao diện | `README.md` khung Bootstrap cơ bản | Đã nâng cấp sang hệ thống thiết kế **Paper Club** (pastel tokens, `Baloo 2`, viền 1.5px `#171717`) |

## 6. Kết quả lệnh chẩn đoán hệ thống (2026-11-29)

Các lệnh artisan được chạy trong môi trường làm việc của phiên này để xác minh tình trạng thực thi.
Những lệnh phụ thuộc MySQL hoặc kiểm tra `is_readable` trên `vendor/autoload.php` bị môi trường cục bộ chặn nên được ghi rõ trạng thái `CẦN XÁC MINH` trên máy dev có Laragon/MySQL.

| Lệnh | Kết quả | Chi tiết xác minh |
|---|---|---|
| `php artisan route:list` | **THÀNH CÔNG** | Tổng **64 routes** (60 route ứng dụng + 3 `_ignition/*` dev + 1 `/up` healthcheck) |
| `php artisan migrate:status` | **THẤT BẠI (chưa có MySQL)** | `SQLSTATE[HY000] [2002] No connection could be made` tới `127.0.0.1:3306` — **CẦN XÁC MINH** khi bật MySQL Laragon |
| `php artisan test` / `phpunit` | **THẤT BẠI (sandbox ACL)** | `Cannot open bootstrap script ".../vendor/autoload.php"` do `is_readable()` trả `false` trong Windows sandbox dù `file_exists()` là `true` — **CẦN XÁC MINH** trên máy chính (và hiện chỉ có 2 stub test mặc định) |
| Grep `abort(501` | **0 kết quả** | Toàn bộ controller đã bỏ stub 501 |
| Grep `TODO` | **2 kết quả** | `resources/views/front/cart.blade.php` và `resources/views/admin/dashboard.blade.php` |
| Grep `{!!` | **3 kết quả (an toàn)** | Cả 3 đều là `{!! nl2br(e(...)) !!}` tại `front/orders/show.blade.php` và `front/products/show.blade.php` |
