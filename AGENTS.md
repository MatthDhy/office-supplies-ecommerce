# AGENTS.md — Hướng dẫn & Luật Cứng Dự Án Website Bán Văn Phòng Phẩm

> Stack: Laravel 11 · PHP 8.3 · MySQL 8 · Blade · Bootstrap 5 · jQuery/AJAX · Chart.js · PayOS/VietQR.
> Nhóm 3 người: **[A] Huy (Leader)** nền tảng & luồng tiền · **[B]** Storefront · **[C]** Admin.
> Agent KHÔNG có trí nhớ giữa các phiên; mọi hiểu biết phải nằm trong `docs/ai/` và nạp lại đầu phiên.

## 1. Luật cứng (Tuyệt đối không vi phạm)

| # | Luật | Áp dụng thực tế |
|---|---|---|
| 1 | **Không tin tiền từ client** | Giá (`$product->final_price`), tạm tính, giảm giá, phí ship, tổng đơn luôn tính ở backend từ DB. |
| 2 | **Transaction + khóa tăng dần** | Tiền–đơn–kho bọc trong `DB::transaction(..., 3)` và `lockForUpdate()` theo `id` tăng dần chống deadlock. |
| 3 | **Snapshot đơn hàng** | `order_items` lưu `product_name`, `unit_price`, `subtotal`; `order_coupons` lưu `coupon_code`, `discount_amount`. |
| 4 | **Webhook chỉ tin chữ ký** | `PaymentService::verifySignature` bắt buộc `PAYOS_CHECKSUM_KEY` khác rỗng, dùng `hash_equals`, và `markPaid` idempotent. |
| 5 | **Không sửa `products.stock` trực tiếp** | Không ghi đè tồn kho từ form CRUD; sau R1 mọi biến động kho bắt buộc đi qua `StockService`. |
| 6 | **Hủy đơn duy nhất 1 cửa** | Mọi luồng hủy (User, Admin, PayOS cancel, hết hạn) phải gọi `OrderService::cancel()`. |
| 7 | **Chống XSS & chuẩn AJAX** | Không dùng `{!! !!}` với dữ liệu người dùng (chỉ cho phép `{!! nl2br(e(...)) !!}`); AJAX trả JSON qua `ApiResponse`. |
| 8 | **Validation & Ownership** | Validation đặt trong `FormRequest` (thông báo tiếng Việt); luôn kiểm tra chủ sở hữu (`403`) chống IDOR. |
| 9 | **Phân quyền file lõi** | `database/migrations/`, `app/Models/`, `database/seeders/`, `resources/views/layouts/` chỉ Leader sửa; cần đổi thì tạo đề xuất. |
| 10 | **Đổi DB phải hỏi Leader** | Mọi thay đổi schema, cột, FK, index hoặc bảng mới phải được Leader duyệt trước khi viết migration. |

## 2. Quy trình mỗi phiên làm việc

### Đầu phiên
1. Đọc theo thứ tự: `AGENTS.md` → `docs/ai/00-INDEX.md` → `docs/ai/09-SESSION-LOG.md`.
2. Kiểm tra độ tươi tài liệu bằng 2 lệnh:
   - `git log -1 --format=%H` (lấy commit HEAD hiện tại).
   - `git diff --name-only <sha_da_verify>..HEAD` (so với `Verified at commit` ở đầu các file `docs/ai/*.md`).
   - Nếu file code nào đã thay đổi sau `<sha>`, đọc lại file code đó trước khi tin tài liệu liên quan.
3. Tra **Bảng nạp theo tác vụ** trong `docs/ai/00-INDEX.md` và chỉ đọc đúng docs + code của tác vụ.

### Trong phiên
1. **Bắt buộc** kích hoạt skill `impact-analysis` và điền đủ 7 mục trước khi sửa bất kỳ dòng code nào.
2. Nếu chạm luồng tiền/đơn/kho/ảnh/bảo mật/deploy, nạp thêm skill chuyên biệt tương ứng (mục 4).
3. Nếu làm trên repo phụ (bản copy), **chỉ tạo/sửa docs hoặc ghi rõ hướng dẫn & diff** để Leader copy sang repo chính.
4. Sửa xong phải chạy lệnh kiểm tra + kịch bản đúng/sai đã ghi trong phân tích tác động.

### Cuối phiên
1. Chạy skill `update-knowledge-base`: cập nhật đúng file `docs/ai/*`, cập nhật `Verified at commit`, ghi thêm dòng vào `07-DECISIONS.md` (nếu có quyết định mới) và `09-SESSION-LOG.md`.
2. Báo cáo bàn giao **≤ 15 dòng**: đã làm gì, file đã chạm, việc còn dở, bước tiếp theo.

## 3. Mẫu Phân tích tác động (Bắt buộc trước mọi lần sửa)

```markdown
1. Mục tiêu: <1–2 câu rõ ràng, phân biệt Sửa lỗi hay Tính năng>
2. File sẽ sửa / File KHÔNG được sửa: <liệt kê rõ; nhớ migrations/Models/seeders/layouts chỉ Leader>
3. Luồng bị ảnh hưởng: <tra docs/ai/02-FLOWS.md & 04-IMPACT-MAP.md>
4. DB / Session / Cache / Lock key liên quan: <bảng, cột, session('cart'), Cache::lock(...), lockForUpdate>
5. Rủi ro: <bảo mật | đồng thời | hiệu năng | dữ liệu cũ>
6. Cách kiểm tra: <lệnh artisan/phpunit + kịch bản đúng + kịch bản sai/biên>
7. Tài liệu cần cập nhật cuối phiên: <02/03/04/05/06/07/08/09>
```

## 4. Mục lục Kho tri thức & Skills

| Tài liệu (`docs/ai/`) | Nội dung chính |
|---|---|
| `00-INDEX.md` | Bảng nạp theo tác vụ, quy tắc đọc tài liệu & kiểm tra độ tươi |
| `01-ARCHITECTURE.md` | Kiến trúc request, stack, phân công [A]/[B]/[C], sai khác Docs vs Code |
| `02-FLOWS.md` | Chi tiết luồng nghiệp vụ: Trigger → Hàm → Đọc/Ghi → Lock → Lỗi |
| `03-DATA-MODEL.md` | 11 bảng DB, FK/UNIQUE/index, 10 Models, quan hệ, quy tắc xóa |
| `04-IMPACT-MAP.md` | Bản đồ phụ thuộc hàm/file, key session/cache/lock, view/JS liên quan |
| `05-CONCURRENCY-SECURITY.md` | Kiểm chứng H1–H6, khe hở đồng thời & checklist bảo mật OWASP |
| `06-ROADMAP.md` | Trạng thái tính năng (Xong/Đang làm/Dự định) & kế hoạch chi tiết R1–R8 |
| `07-DECISIONS.md` | Nhật ký quyết định kiến trúc & phương án đã loại |
| `08-INFRA-DEPLOY.md` | Hiện trạng hạ tầng, lộ trình Redis, Reverb, Docker/VPS và hướng K8s |
| `09-SESSION-LOG.md` | Nhật ký bàn giao giữa các phiên làm việc |
| `he-thong-tong-hop.xlsx` | Bảng tính tổng hợp 12 sheet (tính năng, routes, DB, rủi ro, backlog) |

**Skills tại `.agent/skills/<tên>/SKILL.md`**: `impact-analysis` · `money-flow-change` · `feature-vertical-slice` · `stock-ledger` · `product-image` · `security-review` · `deploy-vps-docker` · `update-knowledge-base`.

## 5. Quy ước viết tài liệu
- Tham chiếu bằng `đường/dẫn.php::tênHàm`, **không ghi số dòng**.
- Đầu mỗi file `docs/ai/*.md` ghi: `Verified at commit: <sha> | Ngày: <yyyy-mm-dd>`.
- Giới hạn dòng: `AGENTS.md` ≤ 150 dòng; `docs/ai/*.md` ≤ 300 dòng; mỗi `SKILL.md` ≤ 80 dòng.
- Mâu thuẫn giữa tài liệu thiết kế và code: **luôn lấy CODE làm chuẩn**.
