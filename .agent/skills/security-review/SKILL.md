---
name: security-review
description: >-
  Dùng khi rà soát bảo mật cho PR, tính năng mới, endpoint webhook/auth/upload/admin
  hoặc kiểm tra trước khi deploy production theo checklist OWASP của repo này.
---

# Skill: Security Review (Kiểm Toán Bảo Mật OWASP Cho Repo)

## Quy trình rà soát
1. Đọc `docs/ai/05-CONCURRENCY-SECURITY.md` để đối chiếu các lỗ hổng đã biết và chuẩn bảo mật hiện hành.
2. Quét mã nguồn thay đổi bằng grep các mẫu nhạy cảm: `{!!`, `DB::raw`, `whereRaw`, `orderByRaw`, `$request->all()`, `fillable`, `except:`, `throttle`, `storage`, `hash_hmac`.
3. Kiểm tra từng hạng mục trong checklist bên dưới và ghi rõ bằng chứng `file::method` + mức độ (`Cao` / `TB` / `Thấp`).

## Checklist OWASP áp vào repo
- [ ] **IDOR / Access Control**: Mọi route `/orders/*`, `/reviews/*`, `/profile/addresses/*`, `/payment/{return,cancel}` đều kiểm `(int) $model->user_id === (int) $request->user()->id` (`403`/`404`). Route `/admin/*` đi qua `['web', 'auth', 'admin']`; không cho khóa tài khoản admin hay tự khóa mình.
- [ ] **State-transition Race**: Kiểm tra quyền/trạng thái hủy đơn hoặc duyệt đơn diễn ra **bên trong** `DB::transaction` sau `lockForUpdate()`.
- [ ] **CSRF**: Mọi form ghi dữ liệu có `@csrf`; chỉ miễn CSRF duy nhất `payment/payos/webhook`; hạn chế đổi state qua `GET` (lưu ý `GET /payment/cancel`).
- [ ] **XSS**: Không dùng `{!! !!}` với dữ liệu người dùng (chỉ chấp nhận `{!! nl2br(e(...)) !!}`); JS dùng `.text()` thay `.html()` khi chèn chuỗi người dùng; `toast()` whitelist `type`.
- [ ] **SQL Injection**: Mọi `whereRaw`/`orderByRaw` chỉ dùng hằng SQL cứng và bind tham số `?`; `LIKE` phải escape `%`, `_`, `\` qua `addcslashes`.
- [ ] **Upload File**: Chặn SVG/script, kiểm `image` + `mimes:jpg,jpeg,png,webp` + giới hạn dung lượng & `dimensions`; re-encode WebP (R2); lưu tên hash; server web chặn chạy `.php` trong `/storage/`.
- [ ] **Mass Assignment**: `User::$fillable` không chứa `role`, `status`; `FormRequest` không nhận `price`/`total`/`discount`/`used_count`/`stock` (sau R1); không truyền `$request->all()` vào `create`/`update`.
- [ ] **Webhook Signature**: `PaymentService::verifySignature` từ chối ngay nếu `PAYOS_CHECKSUM_KEY` rỗng, so sánh bằng `hash_equals`, đối chiếu khớp `amount`, `markPaid` idempotent.
- [ ] **Rate Limit**: Các endpoint nhạy cảm (`login`, `register`, `checkout`, `coupon.apply`, `webhook`, `reviews`, `profile`, `orders.cancel`) đều có `throttle`; login giới hạn theo `email+IP`.
- [ ] **Production Config**: `.env.example` không chứa `APP_KEY` thật; production bật `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `trustProxies`, Security Headers (`HSTS`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `CSP`), `composer install --no-dev`.
