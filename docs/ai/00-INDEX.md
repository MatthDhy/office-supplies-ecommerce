Verified at commit: 9a5aaf8c4fec2fe10b1f55803d49e19352776ce4 | Ngày: 2026-11-29

# 00 — Chỉ Mục & Bảng Nạp Tri Thức Theo Tác Vụ

Tài liệu này là điểm khởi đầu sau `AGENTS.md`, giúp nạp tối thiểu đúng docs và đúng file code cần thiết cho từng tác vụ.
Mục tiêu là tránh đọc lan man cả repo, tiết kiệm ngữ cảnh nhưng không bỏ sót điểm ảnh hưởng chéo.

## 1. Quy trình kiểm tra độ tươi trước khi tin tài liệu

Đầu mỗi phiên, luôn đối chiếu commit HEAD với dòng `Verified at commit` ở đầu tài liệu trước khi dùng thông tin trong `docs/ai/`.
Nếu file nguồn đã thay đổi sau commit đó, phải đọc lại code thực tế rồi mới lên kế hoạch sửa.

| Bước | Lệnh / Hành động | Ý nghĩa |
|---|---|---|
| 1 | Đọc `AGENTS.md` → `docs/ai/00-INDEX.md` → `docs/ai/09-SESSION-LOG.md` | Nắm luật cứng và điểm dừng phiên trước |
| 2 | `git log -1 --format=%H` | Lấy SHA hiện tại của nhánh đang làm |
| 3 | `git diff --name-only <sha_verified>..HEAD` | Tìm file code đã đổi kể từ lần verify cuối |
| 4 | Đối chiếu danh sách file đổi với `04-IMPACT-MAP.md` | Xác định file docs nào cần kiểm tra lại trước khi tin |

## 2. Bảng nạp theo tác vụ

Tra đúng hàng tương ứng với yêu cầu của người dùng để nạp tài liệu và code theo phạm vi hẹp nhất.
Chỉ đọc thêm file khác khi `04-IMPACT-MAP.md` chỉ ra có phụ thuộc trực tiếp.

| Tác vụ | Đọc docs (`docs/ai/`) | Đọc code (`repo/`) | Skill đi kèm |
|---|---|---|---|
| **Giỏ hàng / Coupon / Checkout / Đơn / Thanh toán** | `02-FLOWS`, `05-CONCURRENCY-SECURITY`, `04-IMPACT-MAP` | `app/Services/*`, `app/Http/Controllers/Front/{Cart,Coupon,Checkout,Payment,Order}Controller.php`, `app/Http/Requests/CheckoutRequest.php`, `routes/web.php` | `impact-analysis`, `money-flow-change` |
| **Kho hàng (tồn kho / sổ cái R1)** | `02-FLOWS`, `03-DATA-MODEL`, `05-CONCURRENCY-SECURITY`, `06-ROADMAP` (R1) | `app/Services/OrderService.php`, `app/Http/Controllers/Admin/ProductController.php`, `app/Http/Requests/Admin/ProductRequest.php`, `app/Models/Product.php`, `database/migrations/*_create_products_table.php` | `impact-analysis`, `stock-ledger`, `money-flow-change` |
| **Ảnh sản phẩm (pipeline / pastel / component R2)** | `06-ROADMAP` (R2), `04-IMPACT-MAP` | `public/assets/css/app.css`, `resources/views/partials/product-card.blade.php`, `resources/views/front/products/show.blade.php`, `resources/views/front/wishlist.blade.php`, `resources/views/front/orders/show.blade.php`, `resources/views/front/home.blade.php`, `app/Models/Product.php`, `app/Http/Requests/Admin/ProductRequest.php` | `impact-analysis`, `product-image` |
| **Auth / Phân quyền / Tài khoản** | `02-FLOWS`, `05-CONCURRENCY-SECURITY` | `app/Http/Controllers/Auth/AuthController.php`, `app/Http/Middleware/*`, `bootstrap/app.php`, `app/Http/Requests/Auth/*`, `app/Models/User.php` | `impact-analysis`, `security-review` |
| **Admin (CRUD / Dashboard / Duyệt đơn)** | `03-DATA-MODEL`, `04-IMPACT-MAP`, `06-ROADMAP` | `app/Http/Controllers/Admin/*`, `app/Http/Requests/Admin/*`, `resources/views/admin/*`, `resources/views/layouts/admin.blade.php`, `routes/admin.php` | `impact-analysis`, `feature-vertical-slice` |
| **Deploy / Redis / Realtime / K8s (R3–R6)** | `08-INFRA-DEPLOY`, `06-ROADMAP` (R3–R6) | `config/{session,cache,queue,filesystems,database,services}.php`, `.env.example`, `routes/console.php`, `bootstrap/app.php` | `impact-analysis`, `deploy-vps-docker` |
| **Storefront (Catalog / Review / Wishlist / Profile)** | `01-ARCHITECTURE`, `02-FLOWS`, `04-IMPACT-MAP` | `app/Http/Controllers/Front/{Home,Product,Wishlist,Review,Profile}Controller.php`, `resources/views/front/*`, `public/assets/js/app.js`, `public/assets/css/pages/*` | `impact-analysis`, `feature-vertical-slice` |
| **Kiểm toán bảo mật / Viết Test (R7)** | `05-CONCURRENCY-SECURITY`, `06-ROADMAP` (R7) | `app/Services/*`, `app/Http/Middleware/*`, `app/Http/Requests/*`, `tests/*`, `phpunit.xml` | `security-review`, `money-flow-change` |

## 3. Bản đồ toàn bộ kho tri thức

Kho tri thức gồm 10 file Markdown (mỗi file ≤ 300 dòng), 1 workbook Excel 12 sheet và 8 Skill đặt đúng chuẩn Antigravity `.agent/skills/`.
Cấu trúc này tách biệt rành mạch giữa kiến trúc tĩnh, luồng chạy, rủi ro và kế hoạch để cập nhật cục bộ dễ dàng.

| Đường dẫn | Mục đích | Khi nào cần cập nhật |
|---|---|---|
| `AGENTS.md` | Luật cứng, quy trình phiên, mẫu impact-analysis | Đổi luật dự án, đổi cấu trúc docs hoặc quy trình |
| `docs/ai/00-INDEX.md` | Chỉ mục & bảng nạp theo tác vụ | Thêm tài liệu, thêm skill hoặc module mới |
| `docs/ai/01-ARCHITECTURE.md` | Kiến trúc, stack, phân công, Docs vs Code | Đổi công nghệ, thêm layer/middleware, đổi phân công |
| `docs/ai/02-FLOWS.md` | Các luồng nghiệp vụ end-to-end | Thêm hoặc đổi hành vi của luồng nghiệp vụ |
| `docs/ai/03-DATA-MODEL.md` | Schema 11 bảng, 10 Models, quan hệ, quy tắc xóa | Có migration mới, thêm/sửa Model hoặc quan hệ |
| `docs/ai/04-IMPACT-MAP.md` | Ma trận gọi–được gọi, key session/cache/lock | Đổi chữ ký service, key cache/session, partial/JS chung |
| `docs/ai/05-CONCURRENCY-SECURITY.md` | Kiểm chứng H1–H6, đồng thời & checklist OWASP | Vá lỗ hổng, đổi cơ chế khóa, hoàn thành audit mới |
| `docs/ai/06-ROADMAP.md` | Ma trận trạng thái & kế hoạch R1–R8 | Hoàn thành tính năng/hạng mục hoặc thêm backlog |
| `docs/ai/07-DECISIONS.md` | Nhật ký quyết định kiến trúc (ADR gọn) | Chốt quyết định thiết kế/công nghệ mới |
| `docs/ai/08-INFRA-DEPLOY.md` | Hạ tầng hiện tại & lộ trình Redis/Reverb/Docker/K8s | Đổi cấu hình `.env`, Docker, queue, scheduler, deploy |
| `docs/ai/09-SESSION-LOG.md` | Nhật ký bàn giao giữa các phiên | **Mỗi cuối phiên làm việc** |
| `docs/ai/he-thong-tong-hop.xlsx` | Tổng hợp quản trị 12 sheet cho nhóm & báo cáo | Sau mỗi mốc hoàn thành lớn (milestone/phase) |
| `.agent/skills/<tên>/SKILL.md` | 8 quy trình hướng dẫn thực thi tự động cho AI | Chuẩn hóa thêm bước kiểm tra hoặc đổi convention |

## 4. Danh sách 8 Skills tại `.agent/skills/`

Antigravity tự động phát hiện workspace skills đặt trong `.agent/skills/<tên>/SKILL.md` (theo chuẩn progressive disclosure).
Khi copy sang repo chính, cần giữ nguyên cấu trúc 3 đường dẫn gốc: `AGENTS.md`, `docs/ai/`, `.agent/skills/`.

| Tên skill | Kích hoạt khi nào |
|---|---|
| `impact-analysis` | Trước MỌI thay đổi code (bắt buộc) |
| `money-flow-change` | Chạm Cart, Coupon, Checkout, Order, Payment, Stock |
| `feature-vertical-slice` | Xây mới hoặc hoàn thiện tính năng theo lát cắt dọc |
| `stock-ledger` | Triển khai hoặc sửa logic nhập/xuất/điều chỉnh tồn kho |
| `product-image` | Xử lý upload ảnh SP, nền pastel, `<x-product-image>` |
| `security-review` | Rà soát PR/tính năng theo checklist OWASP của repo |
| `deploy-vps-docker` | Đóng gói Docker, cấu hình `.env` production, deploy VPS |
| `update-knowledge-base` | Cuối mỗi phiên để đồng bộ `docs/ai/` và commit SHA |
