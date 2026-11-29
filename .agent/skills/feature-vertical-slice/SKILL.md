---
name: feature-vertical-slice
description: >-
  Dùng khi xây dựng tính năng mới hoặc hoàn thiện view/module còn thiếu (như 15 views
  Cart/Checkout/Admin hoặc backlog R8) theo quy trình lát cắt dọc chuẩn của repo.
---

# Skill: Feature Vertical Slice (Triển Khai Lát Cắt Dọc)

## Các bước thực hiện theo thứ tự
1. Chạy `impact-analysis` trước khi bắt đầu; đọc `docs/ai/01-ARCHITECTURE.md` và `docs/ai/06-ROADMAP.md`.
2. **Route**: Kiểm tra `routes/web.php` hoặc `routes/admin.php` (hầu hết route đã khai báo sẵn). Luôn dùng `route('ten.route')` trong Blade/JS, không gõ URL cứng.
3. **FormRequest**: Đặt validate + `prepareForValidation()` + `messages()` tiếng Việt trong `app/Http/Requests/` (Admin đặt trong `app/Http/Requests/Admin/`). Trả mảng sạch qua `payload()` nếu cần chuẩn hóa.
4. **Controller (mỏng)**: Kiểm tra quyền sở hữu (`abort_unless(..., 403)`), gọi Model/Service, bắt `DomainException` và trả:
   - Blade view hoặc redirect PRG kèm `->with('success'|'error', '...')`, hoặc
   - JSON chuẩn qua trait `ApiResponse`: `$this->success($data, 'msg')` / `$this->fail('msg', 422)`.
5. **Service / Model**: Nghiệp vụ nhiều bước (tiền, đơn, kho, ảnh) đặt trong `app/Services/` kèm `DB::transaction`. Không tạo Service chỉ để bọc 1 lệnh CRUD đơn giản.
6. **View Blade**: Kế thừa `layouts.app` hoặc `layouts.admin`; tuân thủ design token Paper Club (`app.css`), CSS riêng đặt ở `public/assets/css/pages/<trang>.css` qua `@push('styles')`; luôn có trạng thái rỗng (empty state) và hiển thị lỗi validate rõ ràng.
7. **JS (nếu AJAX)**: Đặt trong `@push('scripts')` (trừ handler dùng chung toàn site mới vào `app.js`); dùng `ajaxCall(method, url, data)` và `toast(msg, type)`; disable nút khi đang gửi để chống bấm đúp.
8. **Test**: Kiểm cả luồng đúng và luồng sai (dữ liệu rỗng/sai kiểu, chưa đăng nhập, user khác truy cập, quyền non-admin).

## Checklist hoàn tất slice
- [ ] Validation nằm trong `FormRequest` với thông báo tiếng Việt đầy đủ.
- [ ] Mọi form có `@csrf`; không dùng `{!! !!}` với dữ liệu người dùng (trừ `{!! nl2br(e(...)) !!}`).
- [ ] AJAX trả đúng cấu trúc `{success, message, data, errors}` qua `ApiResponse`.
- [ ] Không còn `abort(501)`, `TODO`, `dd()`, `console.log` thừa.
- [ ] Không sửa `migrations/`, `Models/`, `seeders/`, `layouts/` nếu không phải Leader.
