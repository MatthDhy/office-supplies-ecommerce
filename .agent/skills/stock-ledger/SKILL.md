---
name: stock-ledger
description: >-
  Dùng khi triển khai R1 (Sổ cái kho) hoặc bất kỳ tính năng/sửa lỗi nào làm thay đổi
  số lượng tồn kho `products.stock` (nhập kho, bán hàng, hủy đơn hoàn kho, điều chỉnh,
  hàng hỏng, trả nhà cung cấp, đối soát kho).
---

# Skill: Stock Ledger (Sổ Cái Kho & Chống Lost Update)

## Nguyên tắc bất biến
- **Cấm sửa `products.stock` trực tiếp** qua `ProductController::update`, `Product::update()` hay `increment`/`decrement` rải rác.
- Mọi biến động tồn kho sau R1 **bắt buộc đi qua `App\Services\StockService`** để vừa khóa dòng, vừa ghi lịch sử vào `stock_movements`.

## Các bước triển khai & sử dụng
1. Chạy `impact-analysis` + nạp `money-flow-change`; đọc `docs/ai/03-DATA-MODEL.md` và `docs/ai/06-ROADMAP.md` (R1).
2. **Schema `stock_movements`** (Leader tạo migration):
   - Cột: `id`, `product_id` (FK `products`), `type` (`import` | `sale` | `cancel_return` | `adjust` | `damaged` | `return_supplier`), `quantity` (signed integer: dương tăng, âm giảm), `stock_before`, `stock_after`, `order_id?` (FK `orders`), `user_id?` (FK `users`), `note` (bắt buộc cho nhập/điều chỉnh thủ công), `created_at`.
   - Index: `(product_id, created_at)`, `order_id`, `type`.
   - Migration backfill dòng `type='import'`, `note='Tồn đầu kỳ'` cho toàn bộ sản phẩm hiện có (kể cả `withTrashed()`).
3. **`StockService`**:
   - Mọi hàm biến động chạy trong `DB::transaction(..., 3)` và khóa `Product::withTrashed()->whereKey($id)->lockForUpdate()`.
   - Khi thao tác nhiều sản phẩm (tạo/hủy đơn), luôn khóa theo **`product_id` tăng dần**.
   - Từ chối bằng `DomainException` nếu `stock_after < 0`.
4. **Tích hợp không phá vỡ**:
   - `OrderService::placeOrder` & `OrderService::cancel` gọi `StockService` (giữ nguyên chữ ký public của `OrderService`).
   - `Admin\ProductRequest`: bỏ `stock` khi `PUT/PATCH update` (khi tạo mới có thể ghi nhận tồn ban đầu qua `StockService` hoặc mặc định `0`).
   - Form sửa sản phẩm hiển thị `stock` ở chế độ `readonly` + nút **Nhập kho / Điều chỉnh** (bắt buộc `note`).
5. **Đối soát**: Cung cấp lệnh `php artisan stock:reconcile` kiểm tra `SUM(stock_movements.quantity) === products.stock` cho mọi sản phẩm.

## Checklist kiểm tra
- [ ] Không còn chỗ nào gọi `Product::...->increment('stock')` / `decrement('stock')` ngoài `StockService`.
- [ ] Gửi `stock=999` vào `PUT /admin/products/{product}` không làm đổi tồn kho.
- [ ] Nhập/điều chỉnh thiếu `note` hoặc gây tồn âm bị chặn `422`.
- [ ] `php artisan stock:reconcile` trả 0 sai lệch sau chuỗi tạo đơn + hủy đơn + nhập kho.
