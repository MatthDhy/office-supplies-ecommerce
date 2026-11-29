---
name: deploy-vps-docker
description: >-
  Dùng khi cấu hình Docker Compose, Caddy/Nginx HTTPS, `.env` production,
  chạy deploy lên VPS, thiết lập scheduler/worker/backup hoặc kiểm tra sau deploy (R5).
---

# Skill: Deploy VPS Docker (Đóng Gói & Vận Hành Production)

## Các bước thực hiện
1. Đọc `docs/ai/08-INFRA-DEPLOY.md` và `docs/ai/06-ROADMAP.md` (R3, R5).
2. **Kiểm tra kiến trúc Docker Compose**:
   - Đủ 7 dịch vụ (hoặc 6 nếu chưa bật R4 Reverb): `proxy` (Caddy/Nginx HTTPS), `app` (PHP 8.3-FPM + `pdo_mysql`, `gd`, `exif`, `redis`, `opcache`), `worker` (`queue:work redis`), `scheduler` (`schedule:run` mỗi 60s), `reverb` (tùy chọn), `mysql` 8.0, `redis` 7.
   - Named volumes bền vững cho `mysql_data`, `redis_data`, `storage_public`.
   - Chỉ mở cổng `80` và `443` trên `proxy`; **không expose** `3306` (MySQL) hay `6379` (Redis) ra IP công khai.
3. **Chuẩn bị `.env` production**:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain>`, sinh `APP_KEY` mới (`php artisan key:generate --show`).
   - `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `SESSION_SECURE_COOKIE=true`, `REDIS_PASSWORD` mạnh.
   - Đủ 4 biến `PAYOS_{CLIENT_ID,API_KEY,CHECKSUM_KEY,BASE_URL}` và xác nhận `bootstrap/app.php` đã cấu hình `trustProxies`.
4. **Lệnh deploy chuẩn**:
   - Build image với `composer install --no-dev --optimize-autoloader`.
   - `docker compose up -d --build`
   - `docker compose exec app php artisan migrate --force`
   - `docker compose exec app php artisan storage:link` (nếu chưa có)
   - `docker compose exec app php artisan optimize` (config + route + view cache)
   - `docker compose exec worker php artisan queue:restart`
5. **Backup & Firewall**:
   - Thiết lập cron host `mysqldump --single-transaction` nén `.sql.gz` hàng ngày + đẩy bản sao off-site; đồng bộ `storage_public`.
   - Bật UFW chỉ cho phép `22`, `80`, `443`; tắt SSH password login.

## Checklist kiểm tra sau deploy
- [ ] `curl -fsS https://<domain>/up` trả `200 OK` và chứng chỉ TLS hợp lệ.
- [ ] `curl -I https://<domain>` có đủ Security Headers (`HSTS`, `X-Content-Type-Options`, `X-Frame-Options`).
- [ ] `docker compose ps` tất cả container `Up (healthy)`, không restart loop.
- [ ] `docker compose exec app php artisan schedule:list` thấy `orders:cancel-expired` chạy mỗi phút.
- [ ] Gửi POST chữ ký sai tới `https://<domain>/payment/payos/webhook` nhận `400` (xác nhận HTTPS + miễn CSRF + verify hoạt động).
- [ ] Truy cập file `.php` giả trong `/storage/` bị chặn không thực thi.
