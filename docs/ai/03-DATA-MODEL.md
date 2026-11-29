Verified at commit: 9a5aaf8c4fec2fe10b1f55803d49e19352776ce4 | Ngày: 2026-11-29

# 03 — Mô Hình Dữ Liệu (Data Model)

CSDL MySQL 8 gồm đúng 11 bảng nghiệp vụ (không có bảng `sessions`, `cache`, `jobs` trong migrations vì dev dùng driver `file`/`sync`) ánh xạ sang 10 Eloquent Model (`wishlists` là bảng pivot không có Model riêng).
Tiền tệ lưu bằng `decimal(12,0)` (VNĐ nguyên) và được cast sang `integer` trong Model để tránh sai số chuỗi khi cộng trừ.

## 1. Danh sách 11 bảng & Ràng buộc từ Migrations

Mọi định nghĩa dưới đây lấy trực tiếp từ `database/migrations/2026_10_04_000001..000011_*.php` (chuẩn cao hơn `WebBanVanPhongPham-DB.sql`).
Các bảng tài chính (`orders`, `order_items`, `payments`, `order_coupons`) đều dùng FK mặc định `RESTRICT` để ngăn xóa mất lịch sử giao dịch.

| # | Bảng | Cột chính & Kiểu | Khóa ngoại (FK) & OnDelete | UNIQUE | Index thường | SoftDelete |
|---|---|---|---|---|---|---|
| 1 | `users` | `id`, `full_name(100)`, `email(150)`, `password`, `phone(20)?`, `avatar(500)?`, `role(20)` [`user`\|`admin`], `status(20)` [`active`\|`locked`], `remember_token` | — | `email` | `role`, `status` | Không |
| 2 | `user_addresses` | `id`, `user_id`, `receiver_name(100)`, `receiver_phone(20)`, `address(text)`, `is_default(bool)` | `user_id → users.id` (**CASCADE**) | — | `user_id` (từ FK) | Không |
| 3 | `categories` | `id`, `name(150)`, `slug(180)`, `description?`, `status(20)` [`active`\|`inactive`] | — | `slug` | `status` | Không |
| 4 | `products` | `id`, `category_id`, `name(200)`, `slug(220)`, `description?`, `brand(100)?`, `price(12,0)`, `sale_price(12,0)?`, `stock(uint)`, `image(500)?`, `is_featured(bool)`, `status(20)` [`active`\|`inactive`] | `category_id → categories.id` (RESTRICT) | `slug` | `category_id`, `brand`, `price`, `is_featured`, `status`, `created_at` | **Có (`deleted_at`)** |
| 5 | `orders` | `id`, `user_id`, `order_code(50)`, `subtotal/discount_amount/shipping_fee/total_amount(12,0)`, `payment_method(30)` [`cod`\|`payos`], `payment_status(30)` [`pending`\|`paid`\|`failed`], `status(30)`, `shipping_*`, `note?`, `expires_at?`, `cancelled_at?` | `user_id → users.id` (RESTRICT) | `order_code` | `user_id`, `payment_status`, `status`, `expires_at`, `created_at` | Không |
| 6 | `order_items` | `id`, `order_id`, `product_id`, `product_name(200)`, `unit_price(12,0)`, `quantity(uint)`, `subtotal(12,0)` | `order_id → orders.id`, `product_id → products.id` (RESTRICT) | `(order_id, product_id)` | `product_id` (từ FK) | Không |
| 7 | `payments` | `id`, `order_id`, `provider_order_code(ubigint)?`, `transaction_id(150)?`, `payment_method(30)`, `amount(12,0)`, `status(30)` [`pending`\|`paid`\|`cancelled`], `payment_url(1000)?`, `paid_at?`, `raw_response(text)?` | `order_id → orders.id` (RESTRICT) | `provider_order_code`, `transaction_id` | `order_id`, `status` | Không |
| 8 | `coupons` | `id`, `code(50)`, `type(20)` [`percent`\|`fixed`], `value(12,0)`, `minimum_order_amount(12,0)`, `max_discount_amount(12,0)?`, `max_uses(uint)?`, `per_user_limit(uint, def 1)`, `used_count(uint)`, `starts_at?`, `expires_at?`, `status(20)` | — | `code` | `starts_at`, `expires_at`, `status` | Không |
| 9 | `order_coupons` | `id`, `order_id`, `coupon_id`, `coupon_code(50)`, `discount_amount(12,0)` | `order_id → orders.id`, `coupon_id → coupons.id` (RESTRICT) | `order_id` (mỗi đơn tối đa 1 mã) | `coupon_id` (từ FK) | Không |
| 10 | `wishlists` | `id`, `user_id`, `product_id`, `created_at?` (không có `updated_at`) | `user_id → users.id`, `product_id → products.id` (**CASCADE**) | `(user_id, product_id)` | `product_id` (từ FK) | Không |
| 11 | `reviews` | `id`, `user_id`, `product_id`, `order_id`, `rating(utinyint 1..5)`, `comment?`, `status(20)` [`visible`\|`hidden`] | `user_id → users.id`, `product_id → products.id`, `order_id → orders.id` (RESTRICT) | `(user_id, product_id)` | `product_id`, `order_id`, `status` | Không |

## 2. Bản đồ 10 Eloquent Models, Quan hệ & Thuộc tính dẫn xuất

Toàn bộ Model nằm tại `app/Models/` và chỉ Leader được sửa.
Các điểm bảo vệ quan trọng nằm ở `$fillable` (loại `role`/`status` khỏi `User`) và accessor `Product::getFinalPriceAttribute`.

| Model | Quan hệ (Eloquent) | Scopes / Helpers / Accessors | Lưu ý `$fillable` & `$casts` |
|---|---|---|---|
| `User` | `addresses()` (HasMany), `orders()` (HasMany), `reviews()` (HasMany), `wishlistProducts()` (BelongsToMany `wishlists`, pivot `created_at`) | `isAdmin()`, `isActive()` | **KHÔNG** fillable `role`, `status`; `$hidden`: `password`, `remember_token`; cast `password => 'hashed'` |
| `UserAddress` | `user()` (BelongsTo) | — | Cast `is_default => 'boolean'` |
| `Category` | `products()` (HasMany) | `scopeActive` | Fillable: `name`, `slug`, `description`, `status` |
| `Product` | `category()` (BelongsTo), `reviews()` (HasMany), `orderItems()` (HasMany) | `scopeActive`, `scopeFeatured`, `scopeOnSale`; accessors `final_price`, `is_on_sale`, `final_price_text`, `price_text`, `image_url` | `SoftDeletes`; casts `price`/`sale_price`/`stock => int`, `is_featured => bool`; **cảnh báo H1**: hiện có `stock` trong `$fillable`; `image_url` fallback ra `placehold.co` |
| `Order` | `user()` (BelongsTo), `items()` (HasMany), `payments()` (HasMany), `coupon()` (HasOne `OrderCoupon`) | `generateCode()` (`DH`+`ymd`+5 ký tự), `canChangeTo($status)`, accessor `status_label`, hằng `LABELS`, `TRANSITIONS` | Casts 4 cột tiền `=> int`; `expires_at`, `cancelled_at => datetime` |
| `OrderItem` | `order()` (BelongsTo), `product()` (BelongsTo **`withTrashed()`**) | — | Snapshot `product_name`, `unit_price`, `subtotal` (`int`) |
| `Payment` | `order()` (BelongsTo) | — | Casts `amount => int`, `paid_at => datetime` |
| `Coupon` | `orderCoupons()` (HasMany) | — | Casts `value`, `minimum_order_amount`, `max_discount_amount => int`; `starts_at`, `expires_at => datetime` (**thiếu** cast `max_uses`/`per_user_limit`/`used_count` nhưng MySQL trả int) |
| `OrderCoupon` | `order()` (BelongsTo), `coupon()` (BelongsTo) | — | Snapshot `coupon_code`, `discount_amount` (chưa cast `discount_amount => int`) |
| `Review` | `user()` (BelongsTo), `product()` (BelongsTo), `order()` (BelongsTo) | `scopeVisible` (`status='visible'`) | Lưu ý: `product()` không `withTrashed()` mặc định; `Admin\ReviewController::index` tự gắn `withTrashed()` khi eager load |

## 3. Máy trạng thái đơn hàng (`Order::TRANSITIONS`)

Cả Admin và `OrderService::cancel` đều kiểm tra chuyển trạng thái hợp lệ qua `Order::canChangeTo()`.
Hai trạng thái kết thúc (`completed`, `cancelled`) không cho phép chuyển sang trạng thái khác.

| Trạng thái hiện tại | Nhãn (`Order::LABELS`) | Chuyển hợp lệ (`TRANSITIONS`) | Ràng buộc nghiệp vụ thêm |
|---|---|---|---|
| `pending` | Chờ xác nhận | `confirmed`, `cancelled` | Đơn PayOS chưa `paid`: Admin không được đẩy sang `confirmed` (chỉ webhook xác nhận) |
| `confirmed` | Đã xác nhận | `processing`, `cancelled` | User chỉ được tự hủy ở `pending` hoặc `confirmed` khi chưa `paid` |
| `processing` | Đang chuẩn bị | `shipping`, `cancelled` | Chỉ Admin được hủy (cần khóa chặt trong `OrderService::cancel` để vá khe hở H2) |
| `shipping` | Đang giao | `completed`, `cancelled` | Đơn COD chuyển `completed` → tự đặt `payment_status='paid'` |
| `completed` | Hoàn thành | *(rỗng)* | Mở quyền tạo `Review` cho các `product_id` trong đơn |
| `cancelled` | Đã hủy | *(rỗng)* | Ghi `cancelled_at`; hoàn kho + hoàn `used_count` coupon + đóng `payments` pending |

## 4. Quy tắc xóa dữ liệu & Toàn vẹn tham chiếu

Chính sách xóa được thiết kế để đơn hàng cũ luôn xem lại được đầy đủ tên sản phẩm, giá mua, mã giảm giá và ảnh.
Mọi bảng mới trong tương lai (R1 `stock_movements`, R3 `cart_items`) phải tuân thủ nguyên tắc không làm gãy lịch sử giao dịch.

| Thực thể | Hành vi xóa hiện tại | Bằng chứng |
|---|---|---|
| **Order / Payment / OrderItem / OrderCoupon** | **Cấm xóa** (không có route DELETE; FK `RESTRICT`) | `routes/admin.php`, `Admin\OrderController` |
| **Product** | **Soft Delete** (`deleted_at`); **giữ nguyên file ảnh** vì đơn cũ vẫn hiển thị; UNIQUE `slug` vẫn giữ cả bản ghi đã xóa mềm (`SlugGenerator::unique` query `DB::table` không bỏ `deleted_at`) | `Admin\ProductController::destroy`, `app/Support/SlugGenerator.php::unique` |
| **Category** | Chặn xóa nếu còn sản phẩm (tính **cả sản phẩm đã soft delete**); buộc chuyển `inactive` hoặc đổi danh mục cho SP trước | `Admin\CategoryController::destroy` |
| **Coupon** | Nếu `used_count > 0` hoặc có dòng trong `order_coupons` → chuyển `status='inactive'`; chưa dùng bao giờ → xóa hẳn | `Admin\CouponController::destroy` |
| **User** | **Không xóa**; chỉ khóa/mở (`active <-> locked`), chặn khóa admin hoặc tự khóa mình | `Admin\UserController::toggleStatus` |
| **UserAddress** | Xóa hẳn (đơn cũ đã lưu snapshot `shipping_*`); nếu xóa địa chỉ mặc định → tự đẩy địa chỉ mới nhất lên làm mặc định | `Front\ProfileController::destroyAddress` |
| **Review** | Admin được xóa hẳn hoặc ẩn/hiện (`visible <-> hidden`); User không có nút xóa | `Admin\ReviewController::{toggle,destroy}` |
| **Wishlist** | Xóa bản ghi pivot qua `detach()`; cascade tự xóa khi user hoặc product bị xóa cứng | `Front\WishlistController::{toggle,moveToCart}` |

## 5. Dữ liệu Seeder & Bảng dự kiến mở rộng

Seeder hiện tạo dữ liệu tối thiểu để dev giao diện storefront và admin (chưa seed đơn hàng, coupon, review).
Các hạng mục R1 và R3 sẽ bổ sung bảng mới theo sự phê duyệt của Leader.

| Seeder / Bảng mới | Nội dung |
|---|---|
| `UserSeeder::run` | 3 tài khoản: `admin@shop.test` (`Admin@123`, role `admin`), `user1@shop.test`, `user2@shop.test` (`User@123`, role `user`) |
| `CategorySeeder::run` | 6 danh mục `active`: `but-viet`, `vo-so-tay`, `giay-in-photo`, `dung-cu-hoc-tap`, `do-dung-van-phong`, `balo-tui` |
| `ProductSeeder::run` | 16 sản phẩm phân bổ vào 6 danh mục (8 nổi bật, 7 có `sale_price`, `image=null` nên hiện `placehold.co`) |
| **Dự kiến R1** | Bảng `stock_movements` (`product_id`, `type`, `quantity`, `stock_before`, `stock_after`, `order_id?`, `user_id?`, `note`, `created_at`) |
| **Dự kiến R3** | Bảng `cart_items` (`user_id`, `product_id`, `quantity`, `UNIQUE(user_id, product_id)`) + cache Redis |
| **Dự kiến R8** | Bảng `password_reset_tokens` (chuẩn Laravel, `config/auth.php` đã trỏ sẵn tới tên bảng này nhưng chưa có migration), `audit_logs`, `failed_jobs` |
