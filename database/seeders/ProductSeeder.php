<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductImageService;
use App\Support\BarcodeGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $images = app(ProductImageService::class);
        $assetsDir = database_path('seeders/assets/products');

        // [name, brand, price, sale_price|null, stock, is_featured, status, asset_key, soft_deleted?, description]
        $catalog = [
            'but-viet' => [
                ['Bút bi Thiên Long TL-027', 'Thiên Long', 5000, null, 200, true, 'active', 'but-bi-tl-027', false, 'Ngòi 0.5mm viết trơn mượt, mực ra đều không lem giấy, phù hợp ghi chép hằng ngày.'],
                ['Bút gel Uni-ball Signo 0.5', 'Uni-ball', 25000, 22000, 120, true, 'active', 'but-gel-uniball-signo', false, 'Mực gel kháng nước khô nhanh, tay cầm đệm cao su chống mỏi khi viết lâu.'],
                ['Bút lông bảng Thiên Long WB-03', 'Thiên Long', 12000, null, 80, false, 'active', 'but-long-bang-wb03', false, 'Mực đậm dễ xóa sạch bằng khăn khô, không để lại vệt mờ trên bảng trắng.'],
                ['Bộ 5 bút highlight pastel dịu mắt', 'Deli', 42000, 35000, 65, true, 'active', 'but-highlight-pastel', false, 'Màu pastel nhẹ nhàng không chói mắt khi đọc tài liệu dài, đầu vát tiện gạch dòng.'],
                ['Bút gel Muji ngòi kim 0.38mm', 'Muji', 28000, null, 95, false, 'active', 'but-gel-muji', false, 'Ngòi kim siêu mảnh cho nét chữ gọn gàng trong sổ tay và bullet journal.'],
                ['Bút bi bấm Pentel EnerGel 0.7mm', 'Pentel', 38000, 32000, 6, false, 'active', 'but-pentel-energel', false, 'Công nghệ mực EnerGel khô tức thì, lý tưởng cho người thuận tay trái.'],
                ['Bộ 2 bút dạ dầu không xóa được', 'Thiên Long', 24000, null, 0, false, 'active', 'but-da-dau', false, 'Bám tốt trên nhựa, thùng carton, đĩa CD và nhãn phân loại hồ sơ.'],
            ],
            'vo-so-tay' => [
                ['Vở kẻ ngang Hồng Hà 96 trang', 'Hồng Hà', 9000, null, 300, true, 'active', 'vo-hong-ha-96', false, 'Giấy trắng tự nhiên 70gsm chống lóa mắt, gáy may chắc chắn mở phẳng 180 độ.'],
                ['Sổ tay bìa da A5', 'Klong', 65000, 55000, 60, true, 'active', 'so-tay-bia-da-a5', false, 'Bìa giả da mềm có dây chun cài, kèm dây đánh dấu trang và túi nhỏ phía sau.'],
                ['Sổ lò xo A4 200 trang', 'Campus', 48000, null, 70, false, 'active', 'so-lo-xo-a4-200', false, 'Giấy kẻ caro chấm bi 100gsm không thấm mực bút gel hay highlighter.'],
                ['Vở Campus B5 120 trang giấy Nhật', 'Campus', 18000, 15000, 140, true, 'active', 'vo-campus-b5-120', false, 'Thiết kế tối giản với dòng kẻ chấm thông minh giúp căn lề và vẽ bảng nhanh.'],
                ['Sổ bullet journal chấm bi A5 120gsm', 'Klong', 89000, 75000, 8, false, 'active', 'so-bullet-journal-a5', false, 'Giấy dày 120gsm chuyên dụng cho viết sáng tạo, sketchnote và trang trí sổ.'],
                ['Sổ tay bỏ túi A6 bìa kraft', 'Muji', 22000, null, 50, false, 'active', 'so-tay-bo-tui-a6', false, 'Nhỏ gọn bỏ vừa túi áo hoặc túi đeo chéo để ghi nhanh ý tưởng bất chợt.'],
            ],
            'giay-in-photo' => [
                ['Giấy A4 Double A 70gsm (500 tờ)', 'Double A', 85000, 79000, 150, true, 'active', 'giay-a4-double-a', false, 'Bề mặt láng mịn giảm kẹt giấy, in hai mặt sắc nét cho máy in laser và phun.'],
                ['Giấy A4 IK Plus 70gsm (500 tờ)', 'IK Plus', 72000, null, 100, false, 'active', 'giay-a4-ik-plus', false, 'Độ trắng cao và cắt mép chuẩn xác, phù hợp in tài liệu văn phòng số lượng lớn.'],
                ['Giấy A4 PaperOne 80gsm (500 tờ)', 'PaperOne', 96000, 89000, 45, false, 'active', 'giay-a4-paperone-80', false, 'Định lượng dày 80gsm cứng cáp, phù hợp in hợp đồng, báo cáo và hồ sơ trình ký.'],
                ['Tập giấy note pastel 4 màu 400 tờ', 'Deli', 26000, 21000, 110, true, 'active', 'giay-note-pastel', false, 'Keo dán bám chắc nhiều lần không rách giấy, tiện phân trang và nhắc việc.'],
                ['Giấy note mũi tên đánh dấu trang', 'Deli', 14000, null, 4, false, 'active', 'giay-note-mui-ten', false, 'Dạng thẻ trong suốt nửa phần đầu giúp nhìn xuyên chữ khi đánh dấu sách giáo trình.'],
            ],
            'dung-cu-hoc-tap' => [
                ['Thước kẻ nhựa 30cm', 'Deli', 8000, null, 150, false, 'active', 'thuoc-ke-nhua-30cm', false, 'Nhựa dẻo trong suốt khó gãy, vạch chia milimet in sắc nét chống phai.'],
                ['Hộp bút chì màu 24 màu', 'Colokit', 45000, 39000, 90, true, 'active', 'but-chi-mau-24', false, 'Ruột chì mềm mịn dễ pha chuyển sắc, thân gỗ dễ chuốt an toàn cho học sinh.'],
                ['Máy tính Casio FX-580VN X', 'Casio', 690000, 650000, 25, true, 'active', 'casio-fx580vnx', false, '521 tính năng khoa học, màn hình LCD độ phân giải cao, được phép mang vào phòng thi.'],
                ['Bộ thước eke & đo độ 4 món', 'Deli', 29000, 24000, 75, false, 'active', 'bo-thuoc-eke-4-mon', false, 'Gồm thước thẳng 20cm, 2 thước eke vuông góc và thước đo độ 180 độ.'],
                ['Hộp bút vải canvas tối giản', 'Muji', 68000, 58000, 40, true, 'active', 'hop-but-vai-canvas', false, 'Vải canvas dày dặn chống bám bẩn, khóa kéo mượt chứa được 15–20 cây bút.'],
                ['Bút chì gỗ 2B kèm tẩy đầu (hộp 12 cây)', 'Faber-Castell', 42000, null, 7, false, 'active', 'but-chi-go-2b', false, 'Nét chì 2B đậm chuẩn tô trắc nghiệm và ký họa phác thảo cơ bản.'],
                ['Máy tính văn phòng để bàn 12 số', 'Casio', 240000, null, 15, false, 'inactive', 'may-tinh-de-ban-12-so', false, 'Màn hình nghiêng lớn đọc số rõ ràng, hỗ trợ hai nguồn pin và năng lượng mặt trời.'],
            ],
            'do-dung-van-phong' => [
                ['Kẹp giấy màu (hộp 100 cái)', 'Deli', 15000, null, 200, false, 'active', 'kep-giay-mau', false, 'Lõi thép bọc nhựa màu pastel chống gỉ sét, giữ chặt tập tài liệu đến 20 tờ.'],
                ['Máy bấm kim số 10', 'Deli', 35000, null, 50, false, 'active', 'may-bam-kim-10', false, 'Thiết kế nhỏ gọn bấm nhẹ tay tới 15 tờ A4, kèm lẫy gỡ kim phía đuôi.'],
                ['Băng keo trong 5cm', 'Deli', 18000, 15000, 120, false, 'active', 'bang-keo-trong-5cm', false, 'Độ bám dính cao, cuộn dày dặn dùng bền khi đóng gói thùng hàng và bưu kiện.'],
                ['Khay cắm bút đa năng để bàn', 'Deli', 95000, 79000, 35, true, 'active', 'khay-cam-but-de-ban', false, '4 ngăn phân tầng đựng bút, kéo, giấy note và kẹp giấy giúp bàn làm việc gọn gàng.'],
                ['Combo kẹp bướm đen 3 kích cỡ (hộp 40 cái)', 'Deli', 32000, null, 85, false, 'active', 'kep-buom-den-40', false, 'Kẹp tài liệu dày chắc chắn, tay cầm thép mạ sáng dễ gập gọn khi lưu trữ.'],
                ['Dụng cụ cắt băng keo để bàn chống trượt', 'Deli', 54000, 46000, 3, false, 'active', 'cat-bang-keo-de-ban', false, 'Đế nặng có đệm chống trượt giúp kéo và cắt băng keo nhanh bằng một tay.'],
                ['Dập ghim đại bấm 50 tờ (mẫu cũ)', 'Deli', 145000, null, 12, false, 'active', 'stapler', true, 'Sản phẩm mẫu cũ đang lưu trữ trong thùng rác để kiểm thử tính năng khôi phục.'],
            ],
            'balo-tui' => [
                ['Balo học sinh chống gù', 'Miti', 320000, 289000, 30, true, 'active', 'balo-hoc-sinh', false, 'Đệm lưng thoáng khí trợ lực vai, vải trượt nước nhẹ kèm nhiều ngăn đựng bình nước.'],
                ['Túi đựng tài liệu A4 có khóa', 'Deli', 22000, null, 100, false, 'active', 'tui-dung-tai-lieu-a4', false, 'Nhựa lưới mờ chống nước nhẹ, khóa kéo bền đựng vừa hồ sơ A4 và iPad.'],
                ['Balo laptop tối giản 15.6 inch', 'Miti', 390000, 349000, 18, true, 'active', 'balo-laptop-156', false, 'Ngăn chống sốc riêng cho laptop 15.6 inch, phom đứng lịch sự đi học và đi làm.'],
                ['Bìa còng bật A4 gáy 7cm', 'Thiên Long', 42000, null, 60, false, 'active', 'bia-cong-a4-7cm', false, 'Thanh kẹp thép chắc chắn chứa tới 500 tờ A4, có nhãn gáy dễ phân loại hồ sơ.'],
                ['Túi vải tote đeo vai đựng sách vở', 'Paper Club', 115000, 99000, 0, false, 'active', 'tui-vai-tote', false, 'Canvas cotton dày dặn chịu lực tốt, in họa tiết tối giản đồng bộ bộ sưu tập.'],
                ['Cặp táp chống sốc cũ (đã xóa)', 'Miti', 180000, null, 10, false, 'active', 'backpack-school', true, 'Sản phẩm đã xóa mềm dùng minh họa khôi phục từ thùng rác trong Admin.'],
            ],
            'qua-tang-theo-mua' => [
                ['Hộp quà Tết Văn Phòng Phẩm Limited', 'Paper Club', 250000, 219000, 20, true, 'active', 'desk-organizer', false, 'Sản phẩm nằm trong danh mục đang ẩn để kiểm thử chặn mua hàng danh mục ẩn.'],
                ['Set sổ tay + bút ký hộp quà mùa thu', 'Klong', 195000, null, 15, false, 'active', 'set-qua-so-but', false, 'Sản phẩm thuộc danh mục tạm ẩn.'],
            ],
        ];

        // Chuẩn hóa toàn bộ ảnh sản phẩm được tham chiếu trong $catalog thành WebP 3 cỡ trong storage/app/public/products/seed_*
        $assetKeys = [];
        foreach ($catalog as $items) {
            foreach ($items as $item) {
                $assetKeys[$item[7]] = true;
            }
        }

        $storedAssets = [];
        foreach (array_keys($assetKeys) as $key) {
            foreach (['webp', 'png', 'jpg', 'jpeg'] as $ext) {
                $path = $assetsDir . DIRECTORY_SEPARATOR . $key . '.' . $ext;
                if (is_file($path)) {
                    $storedAssets[$key] = $images->storeFromPath($path, $key);
                    break;
                }
            }
        }

        foreach ($catalog as $catSlug => $items) {
            $cat = Category::where('slug', $catSlug)->first();
            if (!$cat) {
                continue;
            }

            foreach ($items as [$name, $brand, $price, $sale, $stock, $featured, $status, $assetKey, $softDeleted, $desc]) {
                $slug = Str::slug($name);
                $existing = Product::withTrashed()->where('slug', $slug)->first();

                $asset = $storedAssets[$assetKey] ?? null;

                if ($existing) {
                    $updates = [];
                    // Bảo toàn ảnh tùy chỉnh nếu admin đã upload ảnh mới không phải seed_*
                    $hasCustomImage = $existing->image && !str_starts_with($existing->image, 'products/seed_');
                    if (!$hasCustomImage && $asset) {
                        $updates['image']       = $asset['path'];
                        $updates['image_blend'] = $asset['suggest_blend'];
                    }
                    // Gán mã vạch nội bộ idempotent nếu sản phẩm chưa có mã
                    if ($existing->barcode === null) {
                        $updates['barcode'] = BarcodeGenerator::uniqueInternal($existing->id, $existing->id);
                    }
                    if (!empty($updates)) {
                        $existing->update($updates);
                    }
                    continue;
                }

                $product = Product::create([
                    'category_id'   => $cat->id,
                    'name'          => $name,
                    'slug'          => $slug,
                    'description'   => $desc,
                    'brand'         => $brand,
                    'price'         => $price,
                    'sale_price'    => $sale,
                    'stock'         => $stock,
                    'image'         => $asset['path'] ?? null,
                    'image_blend'   => $asset['suggest_blend'] ?? false,
                    'image_bg_tone' => null,
                    'is_featured'   => $featured,
                    'status'        => $status,
                ]);
                $product->update([
                    'barcode' => BarcodeGenerator::uniqueInternal($product->id, $product->id),
                ]);

                if ($softDeleted) {
                    $product->delete();
                }
            }
        }
    }
}
