---
name: update-knowledge-base
description: >-
  Bắt buộc chạy vào CUỐI MỖI PHIÊN làm việc có thay đổi code, quyết định kiến trúc
  hoặc phân tích mới, nhằm đồng bộ `docs/ai/*`, cập nhật `Verified at commit`,
  ghi `07-DECISIONS.md` và bàn giao vào `09-SESSION-LOG.md`.
---

# Skill: Update Knowledge Base (Cập Nhật Trí Nhớ Cuối Phiên)

## Các bước thực hiện
1. Lấy commit SHA hiện tại: chạy `git log -1 --format=%H` và kiểm tra danh sách file đã thay đổi (`git status --short`).
2. Xác định các file `docs/ai/*.md` bị ảnh hưởng bởi phiên làm việc:
   - Đổi luồng nghiệp vụ → cập nhật `02-FLOWS.md` và `04-IMPACT-MAP.md`.
   - Đổi migration/Model/quan hệ → cập nhật `03-DATA-MODEL.md` và `04-IMPACT-MAP.md`.
   - Vá lỗ hổng hoặc đổi cơ chế khóa → cập nhật `05-CONCURRENCY-SECURITY.md`.
   - Hoàn thành tính năng / thêm backlog → cập nhật trạng thái trong `06-ROADMAP.md`.
   - Đổi hạ tầng/Docker/env → cập nhật `08-INFRA-DEPLOY.md`.
   - Thêm file tài liệu hoặc skill → cập nhật `00-INDEX.md` và `AGENTS.md`.
3. Cập nhật dòng đầu tiên của các file docs vừa sửa:
   `Verified at commit: <full_sha> | Ngày: <yyyy-mm-dd>`
4. Nếu phiên có chốt quyết định thiết kế mới → thêm 1 dòng vào bảng trong `docs/ai/07-DECISIONS.md` (`Ngày | ID | Quyết định | Lý do | Phương án đã loại`).
5. **Bắt buộc**: Thêm mục phiên mới lên đầu mục "Lịch sử phiên" trong `docs/ai/09-SESSION-LOG.md` (mục tiêu, đã làm, còn dở/chưa chắc, bước tiếp theo, file đã chạm).
6. Nếu hoàn thành một mốc lớn (phase/R1..R5), cập nhật lại các sheet liên quan trong `docs/ai/he-thong-tong-hop.xlsx`.

## Checklist tuân thủ quy ước tài liệu
- [ ] Mọi tham chiếu code dùng `path/to/file.php::tenHam`, **không dùng số dòng**.
- [ ] Giới hạn dòng: `AGENTS.md` ≤ 150 dòng; mỗi `docs/ai/*.md` ≤ 300 dòng; mỗi `SKILL.md` ≤ 80 dòng.
- [ ] Mỗi mục trong docs có 2 dòng tóm tắt bức tranh lớn trước chi tiết; không dán code dài.
- [ ] Đã kiểm tra `git status` để chắc chắn không sửa nhầm file nguồn ngoài phạm vi.
- [ ] Báo cáo cuối phiên gửi người dùng gọn **≤ 15 dòng** (đã làm, file đã chạm, còn dở, bước tiếp theo).
