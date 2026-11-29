Verified at commit: 9a5aaf8c4fec2fe10b1f55803d49e19352776ce4 | Ngày: 2026-11-29

# 07 — Nhật Ký Quyết Định Kiến Trúc (ADR Log)

File ghi nhận mọi quyết định thiết kế quan trọng đã được áp dụng trong repo hoặc chốt cho lộ trình nâng cấp, kèm lý do và phương án đã loại.
Khi có quyết định mới làm thay đổi kiến trúc/quy ước, bổ sung 1 dòng mới vào cuối bảng trong bước `update-knowledge-base`.

## 1. Các quyết định nền tảng (Đã xác minh trong code hiện tại)

Những quyết định này đã được Leader [A] hiện thực hóa trong mã nguồn ở commit `9a5aaf8` và là chuẩn bắt buộc của cả nhóm.

| Ngày | ID | Quyết định | Lý do | Phương án đã loại |
|---|---|---|---|---|
| 2026-10-04 | **ADR-01** | Lưu tiền tệ bằng `decimal(12,0)` (VNĐ nguyên) và cast `integer` trong Models | Tránh lỗi làm tròn dấu phẩy động và loại bỏ sai lệch khi `decimal` trả kiểu string trong PHP | Dùng `float`/`double` (sai số) hoặc `decimal(12,2)` (thừa phần thập phân với VNĐ) |
| 2026-10-04 | **ADR-02** | Snapshot `product_name`, `unit_price`, `subtotal` ở `order_items` và `coupon_code`, `discount_amount` ở `order_coupons`; dùng `SoftDeletes` cho `products` và cấm xóa `orders` | Đảm bảo đơn hàng cũ không bị biến đổi khi Admin đổi giá/tên/xóa sản phẩm hay sửa coupon | Tham chiếu giá động từ bảng `products` hoặc cho xóa cứng sản phẩm/đơn hàng |
| 2026-10-04 | **ADR-03** | Dùng Monolith Blade + Bootstrap 5 + jQuery/AJAX + Paper Club CSS (không chạy Vite bundle ở runtime) | Khớp yêu cầu đồ án, đường cong học tập thấp cho nhóm 3 người, không tốn công duy trì API riêng | SPA React/Vue/Angular hoặc Livewire/Inertia |
| 2026-10-04 | **ADR-04** | Không tin query string PayOS `return`/`cancel`; chỉ đánh dấu `paid` qua Webhook HMAC-SHA256 hoặc server-to-server `syncStatus` | Ngăn người dùng sửa URL trình duyệt để tự xác nhận thanh toán | Đánh dấu `paid` trực tiếp tại `GET /payment/return?status=PAID` |
| 2026-10-04 | **ADR-05** | Hủy đơn hội tụ duy nhất qua `OrderService::cancel()`; không hồi sinh đơn đã hủy nếu PayOS webhook đến trễ | Tránh hoàn kho/coupon 2 lần và tránh bán âm kho khi hàng đã hoàn trả về kho cho người khác mua | Cho mỗi controller tự sửa `status='cancelled'` hoặc tự phục hồi đơn khi nhận webhook trễ |
| 2026-10-04 | **ADR-06** | Tách 2 lớp Middleware bảo mật (`AdminMiddleware` cho `/admin`, `EnsureUserIsActive` cho toàn bộ nhóm `web`) và loại `role`/`status` khỏi `User::$fillable` | Chống leo thang đặc quyền qua mass assignment và đá user bị khóa ngay ở request kế tiếp | Kiểm tra role/status rải rác trong từng controller |

## 2. Các quyết định từ phiên kiểm toán & thiết lập hệ thống trí nhớ (2026-11-29)

Các quyết định sau được chốt trong phiên phân tích hiện tại để định hướng cho toàn bộ giai đoạn triển khai tiếp theo.

| Ngày | ID | Quyết định | Lý do | Phương án đã loại |
|---|---|---|---|---|
| 2026-11-29 | **ADR-07** | Đặt 8 Skills tại `.agent/skills/<tên>/SKILL.md` và bộ tài liệu tại `AGENTS.md` + `docs/ai/` trong thư mục `repo/` | Antigravity tự động khám phá `AGENTS.md` và `.agent/skills/*/SKILL.md` ở gốc git repo; tiện copy nguyên 3 đường dẫn sang repo chính | Đặt skills trong `docs/ai/skills/` (mất tính năng tự discovery của Antigravity) hoặc ngoài thư mục git `repo/` |
| 2026-11-29 | **ADR-08** | Khi tài liệu gốc (`README.md`, `Plan_Web.txt`, `Dac_ta_do_an`, `.sql`) mâu thuẫn với Code → luôn lấy **CODE** làm chuẩn | Code đã tiến xa hơn tài liệu (hết `abort(501)`, có `EnsureUserIsActive`, `SlugGenerator`, 5 trang lỗi, `expires_at`) | Tin theo tài liệu cũ dẫn tới làm lại hoặc lệch cấu trúc |
| 2026-11-29 | **ADR-09** | Chọn mô hình **Sổ cái kho (`stock_movements` + `StockService`)** cho R1 và giữ nguyên chữ ký public của `OrderService` | Vừa giải quyết dứt điểm Lost Update (H1), vừa có đối soát `SUM(quantity) = stock` và lịch sử kiểm toán mà không phá caller hiện có | Chỉ thêm optimistic lock (`version`) lên bảng `products` (không giải quyết được thiếu lịch sử nhập/xuất) |
| 2026-11-29 | **ADR-10** | Pipeline ảnh R2 dùng PHP GD + `exif` có sẵn (re-encode WebP 160/400/800), tách class `.pc-photo--product` và component `<x-product-image>` (chưa cần migration) | PHP 8.3.33 local đã có sẵn `gd` & `exif` (không có `imagick`); tách modifier class tránh làm vỡ ảnh editorial trang chủ (`object-fit: cover`) | Sửa trực tiếp `.pc-photo img` thành `contain` (làm hỏng hero/banner/collage trang chủ) hoặc phụ thuộc dịch vụ CDN trả phí |
| 2026-11-29 | **ADR-11** | Triển khai Giỏ hàng bền R3 bằng bảng `cart_items` (MySQL) + cache Redis + giữ nguyên chữ ký `CartService` | Giỏ hàng là dữ liệu bền vững cần sống qua restart Redis; Redis làm lớp cache + store dùng chung cho `SESSION`, `CACHE`, `QUEUE`, `Cache::lock` | Chỉ lưu giỏ trong Redis (dễ mất giỏ khi Redis flush/restart) hoặc chỉ lưu DB không cache (tăng query mỗi page load từ header) |
| 2026-11-29 | **ADR-12** | Dùng MySQL test riêng (InnoDB) với `DatabaseTruncation` cho bộ test đồng thời R7 | SQLite `:memory:` không mô phỏng chính xác `SELECT ... FOR UPDATE` và deadlock giữa nhiều kết nối thực | Dùng SQLite in-memory cho concurrency tests (cho kết quả giả an toàn) |
| 2026-11-29 | **ADR-13** | Phiên này chỉ đọc/phân tích/tạo tài liệu trong repo phụ, tuyệt đối không sửa file nguồn; mọi đề xuất sửa code ghi vào `06-ROADMAP.md` để Leader copy/áp dụng sang repo chính | Giữ sạch lịch sử diff của bản copy và bảo đảm chủ sở hữu kiểm soát hoàn toàn thay đổi mã nguồn | Tự ý sửa trực tiếp `app/` trên repo phụ gây lệch với repo chính |
