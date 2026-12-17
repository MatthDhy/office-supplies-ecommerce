# Hướng Dẫn Deploy Docker Trên VPS Dùng Chung (Thuần HTTP)

Tài liệu này hướng dẫn triển khai dự án **Website Bán Văn Phòng Phẩm** bằng Docker Compose lên một VPS Linux đã có sẵn dự án khác đang chiếm cổng `80` và `8080`, **không dùng tên miền riêng, chạy thuần HTTP qua IP và cổng `8081`**.

---

## 1. Kiến trúc mạng & tránh xung đột với dự án cũ

```text
Internet ──► :80   (dự án cũ - KHÔNG đụng)
         ──► :8080 (dự án cũ - KHÔNG đụng)
         ──► :8081 (UFW cho phép) ──► container nginx (vpp) ──► app:9000 (PHP-FPM 8.3)
                                                                 ├─ worker (queue:work redis)
                                                                 ├─ scheduler (schedule:run mỗi phút)
                                                                 ├─ mysql:8.0 (chỉ mạng nội bộ vpp_net)
                                                                 └─ redis:7   (chỉ mạng nội bộ vpp_net)
```

Nguyên tắc bắt buộc:
- Compose đặt `name: vpp` → toàn bộ container/network/volume đều có tiền tố `vpp_`, không trùng tên với dự án cũ.
- **Chỉ duy nhất `nginx` publish cổng** `${HTTP_PORT:-8081}:80`. Tuyệt đối không mở cổng `3306` (MySQL) hay `6379` (Redis) ra ngoài (Docker publish port sẽ đi xuyên qua UFW).
- Nếu sau này bật Reverb, chỉ chạy nội bộ trong `vpp_net`, không publish `8080`.
- Ảnh sản phẩm upload vào `storage/app/public` được lưu trong named volume `vpp_storage` để không mất ảnh khi rebuild container.

---

## 2. Chuẩn bị & kiểm tra VPS trước khi chạy

### 2.1. Kiểm tra cổng đang dùng
```bash
sudo ss -tulpn
docker ps --format "table {{.Names}}\t{{.Ports}}"
```
Xác nhận cổng `8081` chưa có tiến trình nào chiếm (nếu `8081` bận, đổi `HTTP_PORT=8082` trong `.env`).

### 2.2. Mở tường lửa UFW (chỉ SSH và HTTP_PORT)
```bash
sudo ufw allow 22/tcp
sudo ufw allow 8081/tcp
sudo ufw status
```
Kiểm tra VPS có kết nối được SMTP Gmail (cổng 587) để gửi mail đơn hàng:
```bash
nc -zv smtp.gmail.com 587
```

---

## 3. Triển khai lần đầu từ VPS trống (đã cài Docker & Docker Compose v2)

```bash
# 1. Clone mã nguồn về VPS
git clone <URL_REPO> /opt/vpp
cd /opt/vpp

# 2. Tạo file cấu hình production từ mẫu
cp .env.production.example .env
nano .env
```

Các giá trị cần điền trong `.env`:
- `APP_URL=http://<IP_VPS>:8081`
- `SESSION_SECURE_COOKIE=false` *(bắt buộc `false` khi chạy thuần HTTP; đặt `true` trình duyệt sẽ không gửi cookie đăng nhập)*
- `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `REDIS_PASSWORD`: đặt mật khẩu mạnh, không chứa ký tự xuống dòng.
- `MAIL_USERNAME`, `MAIL_PASSWORD`: Gmail + App Password 16 ký tự (sau khi bật xác minh 2 bước).
- `SEPAY_BANK_CODE`, `SEPAY_ACCOUNT_NUMBER`, `SEPAY_ACCOUNT_NAME`, `SEPAY_WEBHOOK_API_KEY`, `SEPAY_CODE_PREFIX=DH`.

```bash
# 3. Build và khởi động 6 container
docker compose up -d --build

# 4. Sinh APP_KEY, chạy migration, tạo symlink storage, tối ưu cache
docker compose exec app php artisan key:generate --force
docker compose exec app php artisan migrate --force
docker compose exec app php artisan storage:link
docker compose exec app php artisan optimize

# 5. (Tùy chọn nếu lần đầu chưa có dữ liệu mẫu) Seed tài khoản & danh mục mẫu
# Lưu ý: nhớ đổi mật khẩu admin ngay sau khi đăng nhập!
docker compose exec app php artisan db:seed --force
```

---

## 4. Kiểm tra sau deploy

```bash
# 1. Kiểm tra trạng thái container (không bị Restarting)
docker compose ps

# 2. Kiểm tra healthcheck ứng dụng
curl -i http://127.0.0.1:8081/up

# 3. Kiểm tra lịch hủy đơn online quá hạn
docker compose exec app php artisan schedule:list

# 4. Kiểm tra chặn thực thi PHP giả trong /storage (phải trả 403)
docker compose exec app sh -c 'echo "<?php echo 1;" > storage/app/public/test.php'
curl -i http://127.0.0.1:8081/storage/test.php
docker compose exec app rm -f storage/app/public/test.php

# 5. Kiểm tra webhook SePay từ chối request sai API Key (phải trả 401)
curl -i -X POST http://127.0.0.1:8081/payment/sepay/webhook -H "Authorization: Apikey sai-key"
```

---

## 5. Cấu hình SePay Webhook & Test khi chưa có Domain (Cloudflared)

1. Trên trang quản trị SePay, liên kết tài khoản ngân hàng nhận tiền và bật nhận diện mã thanh toán với tiền tố **`DH`** (khớp `SEPAY_CODE_PREFIX=DH`).
2. Tạo Webhook với kiểu xác thực **API Key** và dán đúng giá trị `SEPAY_WEBHOOK_API_KEY`.
3. URL Webhook:
   - **Lưu ý quan trọng**: Tài liệu SePay yêu cầu URL webhook phải sử dụng **HTTPS** (không gửi webhook tới `http://IP`).
   - Khi VPS chưa gắn tên miền/TLS và đang test ở cổng `:8081`, dùng Cloudflare Quick Tunnel (`cloudflared`) trỏ tạm vào cổng `8081`:
     ```bash
     # Chạy thử nghiệm để lấy URL https://*.trycloudflare.com
     cloudflared tunnel --url http://127.0.0.1:8081
     ```
     Lấy URL `https://xxxx.trycloudflare.com/payment/sepay/webhook` dán vào cấu hình Webhook của SePay. *(Lưu ý: Quick Tunnel đổi URL mỗi lần khởi động lại; muốn cố định lâu dài cần cấu hình Named Tunnel hoặc gắn tên miền + TLS).*

---

## 6. Sao lưu (Backup), Cập nhật & Rollback

### 6.1. Backup MySQL & ảnh sản phẩm hàng ngày
```bash
mkdir -p /opt/backups/vpp

# Backup database (không khóa bảng InnoDB nhờ --single-transaction)
docker compose exec -T mysql mysqldump -uroot -p"$DB_ROOT_PASSWORD" --single-transaction --routines --triggers "$DB_DATABASE" | gzip > /opt/backups/vpp/db-$(date +%F).sql.gz

# Backup volume ảnh upload
docker run --rm -v vpp_vpp_storage:/src:ro -v /opt/backups/vpp:/dst alpine tar czf /dst/storage-$(date +%F).tar.gz -C /src .
```
*(Gợi ý crontab trên host chạy lúc 02:00 sáng mỗi ngày và đồng bộ `/opt/backups/vpp` sang nơi lưu trữ ngoài VPS).*

### 6.2. Cập nhật phiên bản mới
```bash
cd /opt/vpp
git pull origin main
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan optimize
docker compose exec worker php artisan queue:restart
```

### 6.3. Rollback khi gặp sự cố
```bash
cd /opt/vpp
# 1. Quay lại commit ổn định trước đó
git checkout <commit_an_toan>
docker compose up -d --build
docker compose exec app php artisan optimize
docker compose exec worker php artisan queue:restart

# 2. Nếu cần khôi phục DB từ bản backup:
gunzip -c /opt/backups/vpp/db-YYYY-MM-DD.sql.gz | docker compose exec -T mysql mysql -uroot -p"$DB_ROOT_PASSWORD" "$DB_DATABASE"
```
