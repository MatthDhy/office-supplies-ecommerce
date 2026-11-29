Verified at commit: 9a5aaf8c4fec2fe10b1f55803d49e19352776ce4 | Ngày: 2026-11-29

# 08 — Hạ Tầng, Vận Hành & Lộ Trình Deploy (Local → VPS/Docker → K8s)

Hệ thống hiện chỉ cấu hình cho môi trường phát triển đơn máy (Laragon, file session/cache, queue `sync`, storage local, chưa có scheduler chạy nền).
Tài liệu này mô tả chính xác hiện trạng, các bước nâng cấp lên Redis + Reverb + Docker/VPS có HTTPS cho PayOS webhook, và định hướng lý thuyết Kubernetes (R6).

## 1. Hiện trạng hạ tầng (Xác minh từ code & môi trường)

Mọi cấu hình dưới đây được đối chiếu từ `.env.example`, `config/*.php`, `bootstrap/app.php`, `routes/console.php` và `php -m`.

| Thành phần | Hiện trạng trong repo | Giới hạn / Rủi ro khi đưa lên Production |
|---|---|---|
| **Session & Cache** | `SESSION_DRIVER=file`, `CACHE_STORE=file` (`.env.example`) | `Cache::lock("checkout:{$user->id}")` và `throttle` chỉ có tác dụng trong 1 máy; không chạy được đa container/node |
| **Queue & Mail** | `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log` | Mọi tác vụ nặng (email, broadcast) chặn HTTP request; mail không gửi thật |
| **Broadcast** | `BROADCAST_CONNECTION=log` | Chưa có kênh realtime (Reverb/Echo) |
| **File Storage** | `FILESYSTEM_DISK=local`; upload dùng disk `public` (`storage/app/public/{products,avatars}`) | Phụ thuộc symlink `public/storage` (bản copy Windows hiện là thư mục thường); cần volume bền vững (Docker) hoặc S3/MinIO (K8s) |
| **Scheduler** | `routes/console.php` đăng ký `orders:cancel-expired` (`everyMinute()`) | Thiếu `withoutOverlapping()`; không có cron/container chạy `schedule:run` thì đơn PayOS hết hạn không tự hoàn kho |
| **PayOS & HTTPS** | `config/services.php` đọc `PAYOS_{CLIENT_ID,API_KEY,CHECKSUM_KEY,BASE_URL}` | `.env.example` thiếu hoàn toàn 4 biến `PAYOS_*`; webhook bắt buộc URL HTTPS công khai; `bootstrap/app.php` thiếu `trustProxies` |
| **Bảo mật `.env`** | `.env.example` có sẵn `APP_KEY` và `APP_DEBUG=true`; không đặt `SESSION_SECURE_COOKIE` | Rủi ro lộ encryption key & stack trace Ignition nếu triển khai sơ suất |
| **PHP Extensions (local)** | PHP 8.3.33 có `gd`, `exif`, `fileinfo`, `pdo_mysql`, `pdo_sqlite`, `openssl`, `mbstring`, `intl` | **Thiếu** `ext-redis` và `imagick`; `composer.json` chưa có `predis/predis` |

## 2. Kiến trúc Docker Compose cho VPS Production (R5)

Sử dụng 1 VPS Linux (tối thiểu 2 vCPU, 2–4 GB RAM, SSD) chạy Docker Compose với 7 dịch vụ tách biệt trách nhiệm.
Toàn bộ dịch vụ nội bộ giao tiếp qua mạng bridge riêng; **chỉ dịch vụ `proxy` mở cổng `80` và `443` ra Internet**.

| Service Compose | Image / Base | Vai trò & Lệnh chạy | Persistence / Kết nối |
|---|---|---|---|
| `proxy` | `caddy:2-alpine` *(hoặc `nginx:alpine` + certbot)* | Tự cấp & gia hạn SSL Let's Encrypt; phục vụ tĩnh `/assets`, `/storage` (cấm thực thi `.php`); proxy PHP-FPM tới `app:9000`; proxy WebSocket `/app` tới `reverb:8080`; gắn Security Headers | Volumes: `caddy_data`, `caddy_config`, mount read-only `public/` & `storage_public` |
| `app` | Custom `php:8.3-fpm-alpine` | Chạy ứng dụng Laravel (`pdo_mysql`, `gd`+webp, `exif`, `redis`, `opcache`, `pcntl`, `intl`) | Mount `storage_public:/var/www/storage/app/public`, `storage_logs` |
| `worker` | Dùng chung image `app` | `php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600` (email, broadcast, job nền) | Kết nối `mysql`, `redis` |
| `scheduler` | Dùng chung image `app` | Vòng lặp `php artisan schedule:run` mỗi 60s (hoặc Supervisord/Ofelia) chạy `orders:cancel-expired` | Kết nối `mysql`, `redis` |
| `reverb` *(khi bật R4)* | Dùng chung image `app` | `php artisan reverb:start --host=0.0.0.0 --port=8080` | Kết nối `redis` (scaling pub/sub) |
| `mysql` | `mysql:8.0` | CSDL chính (`utf8mb4`, `innodb_buffer_pool_size` ~30–40% RAM, không expose port 3306 ra host public) | Volume `mysql_data:/var/lib/mysql` |
| `redis` | `redis:7-alpine` | Session (DB 0 hoặc riêng), Cache/Lock (DB 1), Queue, Reverb; đặt `--requirepass` + `appendonly yes` | Volume `redis_data:/data` |

## 3. Cấu hình Production bắt buộc (`.env` & Reverse Proxy)

Mọi triển khai production phải vượt qua bảng cấu hình cứng dưới đây trước khi mở truy cập công khai.

| Nhóm | Biến / Cấu hình bắt buộc | Ghi chú kỹ thuật |
|---|---|---|
| **App Core** | `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain.vn`, `APP_KEY=<sinh mới>`, `APP_TIMEZONE=Asia/Ho_Chi_Minh`, `APP_LOCALE=vi` | Tuyệt đối không dùng key cũ trong `.env.example`; build image chạy `composer install --no-dev --optimize-autoloader` |
| **Cookie & Proxy** | `SESSION_DRIVER=redis`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax` + `$middleware->trustProxies(at: '*')` (hoặc dải subnet Docker proxy) trong `bootstrap/app.php` | Đảm bảo Laravel nhận đúng `https://` cho `route('payment.return')` và đúng IP thật của khách cho `throttle` |
| **Redis & Queue** | `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `REDIS_CLIENT=phpredis`, `REDIS_HOST=redis`, `REDIS_PASSWORD=<mạnh>` | `config/cache.php` đã tách sẵn `REDIS_CACHE_CONNECTION=cache` (DB 1) và `lock_connection=default` (DB 0) |
| **PayOS** | `PAYOS_CLIENT_ID`, `PAYOS_API_KEY`, `PAYOS_CHECKSUM_KEY`, `PAYOS_BASE_URL=https://api-merchant.payos.vn` | Cấu hình URL webhook trên dashboard PayOS: `https://domain.vn/payment/payos/webhook` |
| **Security Headers** | `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `CSP` | Thiết lập tại Caddy/Nginx hoặc Laravel Middleware; chặn chạy PHP trong `/storage/*` |

## 4. Quy trình Deploy, Backup & Firewall trên VPS

Mọi thao tác deploy phải đảm bảo idempotent, không làm mất dữ liệu và có kiểm tra sức khỏe ngay sau khi lên bản mới.

| Quy trình | Các bước / Lệnh chuẩn |
|---|---|
| **Deploy bản mới** | `git pull` (hoặc pull Docker image) → `docker compose up -d --build` → `docker compose exec app php artisan migrate --force` → `php artisan storage:link` (nếu chưa có) → `php artisan optimize` (`config:cache`, `route:cache`, `view:cache`, `event:cache`) → `docker compose exec worker php artisan queue:restart` |
| **Kiểm tra sau deploy** | `curl -fsS https://domain.vn/up` (200 OK); kiểm SSL + Security Headers (`curl -I`); kiểm `docker compose ps` (không container restart loop); kiểm `schedule:list` & log `orders:cancel-expired`; test tạo đơn COD + kiểm tra webhook PayOS trả 400 khi chữ ký sai |
| **Backup MySQL** | Cron host chạy `mysqldump --single-transaction --routines --triggers` nén `.sql.gz` hàng ngày lúc 02:00 → lưu giữ 7 bản gần nhất local + đẩy bản sao off-site (S3/R2/Backblaze); định kỳ test restore trên DB tạm |
| **Backup Ảnh** | Đồng bộ `storage_public` hàng ngày bằng `rclone` / `rsync` ra lưu trữ ngoài VPS (hoặc chuyển hẳn lên S3/MinIO) |
| **Firewall VPS** | UFW: `default deny incoming`, chỉ `allow 22/tcp` (tắt password SSH, dùng SSH key), `allow 80/tcp`, `allow 443/tcp`; cài `fail2ban` cho SSH |

## 5. Định hướng Kubernetes (R6 — Chỉ lý thuyết)

Khi vượt ngưỡng 1 VPS hoặc cần High Availability / Auto-scaling, kiến trúc phải chuyển sang **100% stateless ở tầng App**.
Bảng sau đối chiếu từng thành phần từ Docker Compose (R5) sang tài nguyên Kubernetes tương ứng.

| Thành phần | Trên 1 VPS (Docker Compose R5) | Trên Kubernetes (R6 — Lý thuyết) | Yêu cầu thay đổi code/config |
|---|---|---|---|
| **Web App (PHP-FPM + Nginx)** | 1 container `app` + `proxy` | `Deployment` (≥2 replicas, Nginx+PHP-FPM cùng Pod) + `HorizontalPodAutoscaler` + `Ingress` (cert-manager TLS) | **App stateless**: không ghi session/cache/ảnh vào disk cục bộ của Pod; bật `/up` cho `readinessProbe` & `livenessProbe` |
| **Session / Cache / Lock / Queue** | Container `redis` | Managed Redis (Memorystore/ElastiCache) hoặc Redis Sentinel/Operator | Đã sẵn sàng sau khi xong R3 (`SESSION`/`CACHE`/`QUEUE=redis`) |
| **Ảnh upload (`products`, `avatars`)** | Volume `storage_public` | Object Storage (**S3 / Cloudflare R2 / MinIO**) + CDN phía trước | Đổi disk upload từ `public` sang `s3` (`FILESYSTEM_DISK=s3`, cập nhật `Product::getImageUrlAttribute` & `ProductImageService` đọc `Storage::disk(...)->url()`) |
| **Database MySQL** | Container `mysql` + volume | Managed MySQL (Cloud SQL/RDS) hoặc MySQL Operator (InnoDB Cluster) | Cấu hình SSL DB (`MYSQL_ATTR_SSL_CA`) trong `config/database.php` |
| **Scheduler (`orders:cancel-expired`)** | Container `scheduler` vòng lặp 60s | K8s `CronJob` (`* * * * *`, `concurrencyPolicy: Forbid`) chạy `php artisan schedule:run` | Không chạy scheduler bên trong Pod web; tránh chạy trùng giữa nhiều Pod |
| **Queue Worker & Reverb** | Container `worker` & `reverb` | `Deployment` riêng cho `worker` (scale theo độ dài queue); `Deployment` riêng cho `reverb` bật Redis scaling + sticky Ingress WSS | Tách tài nguyên CPU/RAM độc lập với luồng web |
| **Database Migration** | Chạy tay `exec app migrate --force` | K8s `Job` (Helm `pre-upgrade` hook) chạy 1 lần trước khi rollout Pod mới | Viết migration tương thích ngược (expand-and-contract) cho zero-downtime |
| **Secrets (`APP_KEY`, `PAYOS_*`, DB)** | File `.env` trên VPS | K8s `Secret` (hoặc External Secrets Operator / Vault) bơm env cho mọi Pod | **Bắt buộc** tất cả Pod `app`, `worker`, `scheduler`, `reverb` dùng chung 1 `APP_KEY` để giải mã session/cookie/queue payload đồng nhất |
