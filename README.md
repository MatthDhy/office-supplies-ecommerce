<div align="center">

# Paper Club — Website Bán Văn Phòng Phẩm

Nền tảng thương mại điện tử bán văn phòng phẩm, thanh toán tự động VietQR (SePay) và bán hàng tại quầy (POS) tích hợp quét mã vạch cho **Khách hàng · Quản trị viên · Nhân viên quầy**.

![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-7-DC382D?style=flat-square&logo=redis&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![SePay](https://img.shields.io/badge/VietQR-SePay-00A86B?style=flat-square)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=flat-square&logo=docker&logoColor=white)

</div>

---

## Kiến trúc hệ thống

<p align="center">
  <img src="assets/architecture.png" alt="Kiến trúc hệ thống Paper Club" width="90%" />
</p>

- **Web Server (`nginx`):** `nginx:1.27-alpine` phục vụ tài nguyên tĩnh (`public/`) và ảnh `/storage/` (chặn thực thi `.php` trong `/storage`), mở cổng `${HTTP_PORT:-8081}:80` và reverse proxy sang PHP-FPM.
- **Application (`app` · `worker` · `scheduler`):** Laravel 11 / PHP 8.3-FPM (cùng `gd`+WebP, `exif`, `redis`, `opcache`); tách riêng `worker` chạy `queue:work redis` gửi email đơn hàng và `scheduler` chạy `orders:cancel-expired` mỗi phút.
- **Data & Persistence (`mysql` · `redis` · `vpp_storage`):** MySQL 8.0 (14 bảng nghiệp vụ, chỉ mạng nội bộ `vpp_net`), Redis 7 (Session, Cache/Lock chống đặt trùng, Queue — bật `--requirepass` + AOF) và Docker volume `vpp_storage` lưu bền vững ảnh sản phẩm WebP.

---

## Cấu trúc thư mục

```text
office-supplies-ecommerce/
├── app/                     # Controllers (Front/Admin/Auth), Models, Services, Requests, Mail
├── config/                  # Cấu hình Laravel (database, filesystems, cache, queue, services)
├── database/
│   ├── migrations/          # 14 bảng CSDL nghiệp vụ (FK RESTRICT bảo toàn lịch sử đơn)
│   └── seeders/             # Seeder dữ liệu mẫu + assets/products/ (37 ảnh thật + 3 ảnh dự phòng)
├── docker/                  # Cấu hình Nginx, PHP-FPM và entrypoint.sh
├── docs/                    # Hướng dẫn triển khai & vận hành VPS chi tiết (DEPLOY.md)
├── public/assets/           # CSS/JS giao diện (Bootstrap 5, jQuery, Chart.js)
├── resources/views/         # Blade templates (layouts, partials, front, admin, auth, emails)
├── routes/                  # Định tuyến web.php, admin.php, console.php
├── tests/                   # Bộ kiểm thử tự động PHPUnit (44 Feature/Unit tests)
├── assets/                  # Sơ đồ kiến trúc & ảnh giao diện hiển thị trong README
├── Dockerfile               # Multi-stage build image app (PHP 8.3-FPM) & nginx
├── docker-compose.yml       # Stack 6 service cô lập (name: vpp, mạng nội bộ vpp_net)
└── .env.production.example  # Mẫu cấu hình môi trường production
```

---

## Tính năng trọng tâm

- **Cửa hàng trực tuyến & Tìm kiếm/Lọc AJAX:** Duyệt danh mục, tìm kiếm gợi ý nhanh (autocomplete), lọc chéo theo danh mục/thương hiệu/khoảng giá, sắp xếp và phân trang không tải lại trang; trang chi tiết sản phẩm, yêu thích (Wishlist) và đánh giá sau khi đơn *Hoàn thành*.
- **Giỏ hàng, Coupon & Checkout an toàn:** Tính toàn bộ giá, giảm giá, phí vận chuyển ở backend từ DB; bọc `DB::transaction(..., 3)` kết hợp `lockForUpdate()` theo thứ tự `id` tăng dần và `Cache::lock` chống race-condition/đặt trùng; lưu snapshot `order_items` & `order_coupons`.
- **Thanh toán COD & SePay VietQR đối soát tự động:** Hỗ trợ trả tiền khi nhận hàng hoặc chuyển khoản QR tự động xác nhận qua webhook SePay (xác thực API Key, xử lý idempotent); ghi nhận đầy đủ `payment_events` (khớp, lệch tiền, trùng giao dịch, trả trễ sau khi hủy) để Admin đối soát.
- **Bán hàng tại quầy (POS) & Quét mã vạch:** Giao diện tính tiền nhanh tại cửa hàng (phím tắt `F2`/`F9`), hỗ trợ máy quét USB hoặc điện thoại quét từ xa bằng token API, in mã vạch/hóa đơn K80 và thanh toán tiền mặt hoặc QR.
- **Quản trị toàn diện & Xử lý ảnh WebP 3 cỡ:** Dashboard doanh thu 12 tháng (Chart.js), top bán chạy, cảnh báo sắp hết hàng; CRUD danh mục/sản phẩm (soft-delete & khôi phục), pipeline ảnh tự kiểm tra MIME/EXIF, nén WebP 3 kích cỡ (`160`/`400`/`800px`) và tự nhận diện hòa nền pastel; quản lý đơn hàng, coupon, người dùng, đánh giá và góp ý khách hàng.

---

## Giao diện hệ thống

### 1. Cửa hàng khách hàng (Storefront)

Trang chủ · Danh mục & tìm kiếm/lọc AJAX · Chi tiết sản phẩm · Giỏ hàng · Áp mã giảm giá · Thanh toán COD / VietQR · Lịch sử & hủy đơn · Đánh giá & Yêu thích · Sổ địa chỉ & Góp ý.

<p align="center">
  <img src="assets/storefront-home.png" alt="Paper Club - Trang chủ cửa hàng" width="100%" />
</p>

<p align="center">
  <img src="assets/storefront-product.png" alt="Paper Club - Chi tiết sản phẩm" width="100%" />
</p>

### 2. Trang quản trị & Bán tại quầy (Admin Studio & POS)

Dashboard doanh thu & cảnh báo kho · Bán tại quầy (POS) quét mã vạch · Quản lý & duyệt đơn hàng · Đối soát giao dịch SePay · CRUD sản phẩm / danh mục / mã giảm giá · Quản lý người dùng, đánh giá & phản hồi.

<p align="center">
  <img src="assets/admin-dashboard.png" alt="Paper Club - Dashboard quản trị" width="100%" />
</p>

<p align="center">
  <img src="assets/admin-pos.png" alt="Paper Club - Bán hàng tại quầy POS" width="100%" />
</p>

---

## Hướng dẫn tái lập & Triển khai trên VPS (Docker Compose)

> Xem thêm hướng dẫn vận hành, firewall, backup và cấu hình SePay webhook qua `cloudflared` tại [docs/DEPLOY.md](docs/DEPLOY.md).

### Bước 1: Chuẩn bị VPS & Clone mã nguồn
```bash
# Cài Docker & Docker Compose (Ubuntu/Debian)
curl -fsSL https://get.docker.com | sh

# Clone repo về VPS
git clone https://github.com/MatthDhy/office-supplies-ecommerce.git
cd office-supplies-ecommerce
```

### Bước 2: Tạo file `.env`
```bash
cp .env.production.example .env
nano .env
```

Các biến cần cập nhật trong `.env`:

```env
APP_URL=http://<IP-VPS>:8081
HTTP_PORT=8081
SESSION_SECURE_COOKIE=false        # Bắt buộc false nếu chạy thuần HTTP (đổi true khi có HTTPS)

# MySQL & Redis nội bộ (không publish cổng 3306 / 6379 ra ngoài)
DB_DATABASE=web_van_phong_pham
DB_USERNAME=vpp
DB_PASSWORD=<mat-khau-mysql-manh>
DB_ROOT_PASSWORD=<mat-khau-root-mysql-manh>
REDIS_PASSWORD=<mat-khau-redis-manh>

# Email SMTP (tùy chọn - đặt MAIL_MAILER=log nếu chưa dùng Gmail App Password)
MAIL_MAILER=log

# SePay VietQR & POS (tùy chọn khi kiểm thử chuyển khoản tự động / quét mã từ điện thoại)
SEPAY_BANK_CODE=MBBank
SEPAY_ACCOUNT_NUMBER=
SEPAY_ACCOUNT_NAME=""
SEPAY_WEBHOOK_API_KEY=<chuoi-ngau-nhien-toi-thieu-32-ky-tu>
POS_SCANNER_TOKEN=<chuoi-ngau-nhien-toi-thieu-32-ky-tu>
```

### Bước 3: Build & Chạy Docker Compose
```bash
docker compose up -d --build
```
*(Lần build đầu mất khoảng 2–5 phút; chờ tới khi `docker compose ps` hiện đủ 6 container ở trạng thái `Up`.)*

### Bước 4: Khởi tạo ứng dụng, Database & Hình ảnh mẫu
```bash
docker compose exec app php artisan key:generate --force
docker compose exec app php artisan storage:link
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan optimize
docker compose exec worker php artisan queue:restart
```
*(Seeder đã tích hợp sẵn 37 ảnh sản phẩm thật + 3 ảnh dự phòng trong `database/seeders/assets/products/` và tự sinh đủ 3 cỡ WebP vào volume `vpp_storage`.)*

### Bước 5: Truy cập & Tài khoản kiểm thử
- **Trang khách hàng (Storefront):** `http://<IP-VPS>:8081/`
- **Trang quản trị (Admin Studio):** `http://<IP-VPS>:8081/admin`
- **Healthcheck:** `http://<IP-VPS>:8081/up`

| Vai trò | Email | Mật khẩu | Ghi chú |
|---|---|---|---|
| **Quản trị viên (Admin)** | `24520656@gm.uit.edu.vn` | `Giahuy123` | Toàn quyền truy cập `/admin` |
| **Khách hàng (User)** | `dvghuy2911@gmail.com` | `Giahuy123` | Có sẵn địa chỉ giao hàng & wishlist |
| **Khách hàng khác** | `minhanh.nguyen@paperclub.vn` | `User@123` | Có sẵn lịch sử đơn hàng & địa chỉ |
| **Tài khoản bị khóa** | `vanminh.tran@paperclub.vn` | `User@123` | Kiểm thử chặn đăng nhập khi bị khóa |

---

## Chạy phát triển cục bộ (Local — Laragon / XAMPP)

```bash
composer install
cp .env.example .env             # Windows: copy .env.example .env
php artisan key:generate
# Tạo database MySQL `web_van_phong_pham` và cập nhật DB_* trong .env
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve                # Truy cập http://127.0.0.1:8000
```

Chạy bộ kiểm thử tự động:
```bash
php artisan test
```
