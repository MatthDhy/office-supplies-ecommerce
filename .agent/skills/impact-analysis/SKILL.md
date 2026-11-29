---
name: impact-analysis
description: >-
  Bắt buộc dùng TRƯỚC MỌI LẦN SỬA CODE trong dự án Website bán văn phòng phẩm.
  Kích hoạt ngay khi có yêu cầu sửa lỗi, thêm tính năng, refactor hoặc đổi cấu hình
  để điền mẫu phân tích tác động 7 mục trước khi chạm bất kỳ file nguồn nào.
---

# Skill: Impact Analysis (Phân Tích Tác Động Trước Khi Sửa)

## Các bước thực hiện
1. Đọc `docs/ai/00-INDEX.md` để tra **Bảng nạp theo tác vụ** và chỉ đọc đúng docs + file code liên quan.
2. Kiểm tra độ tươi: chạy `git log -1 --format=%H` và `git diff --name-only <sha_verified>..HEAD`; đọc lại code nếu file đã thay đổi.
3. Tra `docs/ai/04-IMPACT-MAP.md` và `docs/ai/02-FLOWS.md` để xác định mọi caller/callee, key session/cache/lock và view/JS phụ thuộc.
4. Kiểm tra ranh giới quyền sửa: `database/migrations/`, `app/Models/`, `database/seeders/`, `resources/views/layouts/` **chỉ Leader [A] sửa**; nếu cần đổi DB phải hỏi Leader trước.
5. Điền đầy đủ **Mẫu 7 mục** bên dưới và trình bày rõ ràng trước khi sửa code (nếu đang trên repo phụ, chỉ ghi hướng dẫn để Leader copy sang repo chính).

## Mẫu 7 mục bắt buộc
1. **Mục tiêu**: Nêu rõ mục đích trong 1–2 câu; gắn nhãn `[Sửa lỗi]` hay `[Tính năng]`.
2. **File sẽ sửa / File KHÔNG được sửa**: Liệt kê chính xác đường dẫn; khẳng định không chạm vùng cấm của Leader.
3. **Luồng bị ảnh hưởng**: Dẫn chiếu luồng trong `docs/ai/02-FLOWS.md` và caller trong `docs/ai/04-IMPACT-MAP.md`.
4. **DB / Session / Cache / Lock key**: Liệt kê bảng/cột, `session('cart')`, `Cache::lock(...)`, thứ tự `lockForUpdate()`.
5. **Rủi ro**: Đánh giá đủ 4 góc độ — Bảo mật · Đồng thời · Hiệu năng · Dữ liệu cũ.
6. **Cách kiểm tra**: Ghi lệnh cụ thể (`php artisan ...`, `phpunit`) + kịch bản đúng + kịch bản sai/biên.
7. **Tài liệu cần cập nhật cuối phiên**: Chọn các file trong `docs/ai/01..09` cần cập nhật.

## Checklist trước khi viết dòng code đầu tiên
- [ ] Đã kiểm tra `git diff --name-only <sha>..HEAD` cho các file liên quan.
- [ ] Đã điền đủ 7 mục, không bỏ trống mục Rủi ro và Cách kiểm tra.
- [ ] Không vi phạm luật cứng nào trong `AGENTS.md`.
- [ ] Nếu chạm tiền/kho/ảnh/bảo mật/deploy, đã nạp thêm skill chuyên biệt tương ứng.
