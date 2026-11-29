---
name: product-image
description: >-
  Dùng khi triển khai R2 hoặc chỉnh sửa pipeline upload/resize ảnh sản phẩm,
  tông nền pastel theo danh mục, CSS `.pc-photo--product` và Blade component `<x-product-image>`.
---

# Skill: Product Image (Pipeline Ảnh WebP, Pastel & Component)

## Các bước triển khai
1. Chạy `impact-analysis`; đọc `docs/ai/06-ROADMAP.md` (R2), `docs/ai/04-IMPACT-MAP.md` và `public/assets/css/app.css`.
2. **Validate upload chặt (chống DoS & file độc hại)**:
   - `Admin\ProductRequest::rules`: `'nullable'`, `'image'`, `'mimes:jpg,jpeg,png,webp'`, `'max:5120'` (5MB), `'dimensions:max_width=4000,max_height=4000'`.
   - **Tuyệt đối không cho phép SVG** (tránh Stored XSS). Kiểm `getimagesize()` trước khi giải mã vào bộ nhớ GD.
3. **`ProductImageService` (dùng PHP GD + `exif` có sẵn)**:
   - Tự xoay ảnh đúng chiều theo EXIF Orientation (`exif_read_data` cho JPEG).
   - Chuẩn hóa lên khung vuông `800×800` (contain/padding cân đối), re-encode sang **WebP chất lượng ~82** (tự động loại bỏ EXIF/metadata và payload ẩn).
   - Sinh 3 biến thể: `160` (thumbnail giỏ/đơn), `400` (thẻ sản phẩm), `800` (chi tiết sản phẩm) theo tên hash duy nhất trong `storage/app/public/products/`.
   - Xóa đủ 3 biến thể cũ chỉ **SAU KHI** cập nhật DB thành công; giữ nguyên ảnh khi soft delete sản phẩm (đơn cũ vẫn xem lại).
4. **Tông pastel & CSS không phá trang chủ**:
   - Không đổi `.pc-photo img { object-fit: cover; }` (để giữ nguyên ảnh hero/banner/collage ở `home.blade.php`).
   - Thêm modifier `.pc-photo--product img { object-fit: contain; padding: 10%; }` và tùy chọn `.pc-photo--multiply img { mix-blend-mode: multiply; }` cho ảnh nền trắng.
   - Thêm accessor `Product::tone` ánh xạ `category.slug → tone` (`vo-so-tay→mint`, `but-viet→pink`, `do-dung-van-phong→butter`, `dung-cu-hoc-tap→lavender`, `giay-in-photo→peach`, `balo-tui→soft`).
5. **Component `<x-product-image :product="$p" size="400" />`**:
   - Thay toàn bộ 4 nơi tự vẽ `<img>`: `partials/product-card`, `front/wishlist`, `front/products/show`, `front/orders/show` (và `cart`/`checkout`/`admin`).
   - Fallback bằng SVG nội bộ nhẹ thay cho `https://placehold.co/...`.
   - Form Admin sản phẩm hỗ trợ kéo-thả / dán clipboard (`paste`) + xem trước đúng khung vuông trên nền pastel của danh mục đang chọn.

## Checklist kiểm tra
- [ ] Upload JPEG chụp dọc có EXIF xoay → ảnh hiển thị đứng đúng chiều, không bị cắt mất đầu/đuôi.
- [ ] Upload `.svg`, file >5MB, ảnh >4000px hoặc file PHP giả đuôi `.jpg` đều bị từ chối.
- [ ] Ảnh cũ (`.jpg` hoặc URL `http`) chưa qua R2 vẫn hiển thị bình thường (tương thích ngược).
- [ ] Trang chủ `home.blade.php` không bị lệch hero/tiles/banner/collage.
