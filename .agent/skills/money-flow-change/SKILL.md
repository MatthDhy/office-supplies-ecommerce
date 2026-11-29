---
name: money-flow-change
description: >-
  Dùng khi sửa bất kỳ code nào liên quan đến Giỏ hàng, Coupon, Checkout, Order,
  Payment (COD/PayOS/Webhook) hoặc Tồn kho (`CartService`, `CouponService`,
  `OrderService`, `PaymentService`, `StockService`, `CheckoutController`, `OrderController`, `PaymentController`).
---

# Skill: Money Flow Change (Thay Đổi Luồng Tiền – Đơn – Kho)

## Quy trình bắt buộc
1. Chạy `impact-analysis` và đọc `docs/ai/02-FLOWS.md`, `docs/ai/04-IMPACT-MAP.md`, `docs/ai/05-CONCURRENCY-SECURITY.md`.
2. **Tính tiền 100% ở backend**: Lấy giá từ `Product::getFinalPriceAttribute` (`$product->final_price`), tính lại tạm tính, giảm giá (`CouponService::validate`), phí ship (`OrderService::shippingFee`) và tổng đơn từ DB. Không bao giờ nhận giá/giảm giá/tổng tiền từ request.
3. **Transaction & thứ tự khóa chuẩn**:
   - Bọc bằng `DB::transaction(..., 3)` để tự retry khi MySQL deadlock.
   - Khóa `products` theo `orderBy('id')->lockForUpdate()` (id tăng dần) trước khi kiểm & trừ/cộng kho.
   - Khóa `orders` trước rồi mới khóa `payments` (đồng bộ giữa `OrderService::cancel` và `PaymentService::markPaid`).
   - Khóa `coupons` bằng `lockForUpdate()` khi validate/consume/release.
4. **Snapshot bất biến**: Lưu `product_name`, `unit_price`, `subtotal` vào `order_items` và `coupon_code`, `discount_amount` vào `order_coupons`. Không xóa đơn hàng/payment.
5. **Hủy đơn duy nhất 1 cửa**: Mọi luồng hủy phải gọi `OrderService::cancel()` và kiểm tra trạng thái cho phép **bên trong** `DB::transaction` sau `lockForUpdate()`.
6. **Webhook idempotent & verify chữ ký**: `PaymentService::verifySignature` phải từ chối nếu `PAYOS_CHECKSUM_KEY` rỗng, so chữ ký bằng `hash_equals`, kiểm khớp `amount`, không hồi sinh đơn đã `cancelled`.

## Danh sách Test đồng thời bắt buộc phải chạy (trên MySQL InnoDB test)
- [ ] Nhiều request mua món cuối cùng (`stock = 1`) → đúng 1 đơn thành công, `stock = 0`, không âm.
- [ ] User bấm đúp / mở 2 tab `POST /checkout` → `Cache::lock` chặn, chỉ tạo 1 đơn.
- [ ] Coupon `max_uses = 1` hoặc `per_user_limit = 1` với 2 request đồng thời → chỉ 1 đơn áp thành công.
- [ ] PayOS webhook gửi lặp nhiều lần cùng `orderCode`/`transaction_id` → chỉ `markPaid` 1 lần.
- [ ] PayOS webhook đến SAU khi `orders:cancel-expired` đã hủy đơn → giữ `status = cancelled`, ghi `payment_status = paid` và cảnh báo hoàn tiền.
- [ ] User hủy đơn đồng thời Admin chuyển `processing`/`shipping` → user bị từ chối.
- [ ] Webhook với `PAYOS_CHECKSUM_KEY` rỗng hoặc chữ ký sai → trả `400`.
