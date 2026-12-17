<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageAndAdminTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $u = new User([
            'full_name' => 'Admin',
            'email'     => 'admin@example.test',
            'password'  => 'Admin@123',
            'phone'     => '0901234567',
        ]);
        $u->role = 'admin';
        $u->status = 'active';
        $u->save();

        return $u;
    }

    private function createCategory(): Category
    {
        return Category::create([
            'name'   => 'Bút viết',
            'slug'   => 'but-viet',
            'status' => 'active',
        ]);
    }

    public function test_product_image_service_generates_three_webp_sizes_and_detects_white_bg(): void
    {
        Storage::fake('public');

        $admin = $this->createAdmin();
        $cat = $this->createCategory();

        $tmpPath = tempnam(sys_get_temp_dir(), 'vpp_white_') . '.png';
        $img = imagecreatetruecolor(1000, 600);
        $white = imagecolorallocate($img, 255, 255, 255);
        $blue = imagecolorallocate($img, 37, 99, 235);
        imagefilledrectangle($img, 0, 0, 1000, 600, $white);
        imagefilledrectangle($img, 300, 200, 700, 400, $blue);
        imagepng($img, $tmpPath);
        imagedestroy($img);

        $file = new UploadedFile($tmpPath, 'pen.png', 'image/png', null, true);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $cat->id,
            'name'        => 'Bút gel pastel',
            'price'       => 25000,
            'stock'       => 30,
            'status'      => 'active',
            'auto_blend'  => 1,
            'image'       => $file,
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::firstOrFail();
        $this->assertStringEndsWith('_800.webp', $product->image);
        $this->assertTrue($product->image_blend);

        $prefix = preg_replace('/_800\.webp$/', '', $product->image);
        Storage::disk('public')->assertExists("{$prefix}_800.webp");
        Storage::disk('public')->assertExists("{$prefix}_400.webp");
        Storage::disk('public')->assertExists("{$prefix}_160.webp");
    }

    public function test_rejects_svg_upload(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $cat = $this->createCategory();

        $svg = UploadedFile::fake()->createWithContent('xss.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $cat->id,
            'name'        => 'SVG test',
            'price'       => 10000,
            'stock'       => 5,
            'status'      => 'active',
            'image'       => $svg,
        ])->assertSessionHasErrors('image');

        $this->assertSame(0, Product::count());
    }

    public function test_admin_update_protects_stock_from_concurrent_lost_update(): void
    {
        $admin = $this->createAdmin();
        $cat = $this->createCategory();

        $product = Product::create([
            'category_id' => $cat->id,
            'name'        => 'Sổ tay A5',
            'slug'        => 'so-tay-a5',
            'price'       => 50000,
            'stock'       => 10,
            'status'      => 'active',
        ]);

        // Giả lập khách mua mất 3 cuốn trong lúc admin mở form sửa tên (với original_stock=10, stock=10)
        $product->decrement('stock', 3); // DB còn 7

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'category_id'    => $cat->id,
            'name'           => 'Sổ tay A5 bản mới',
            'price'          => 55000,
            'stock'          => 10,
            'original_stock' => 10,
            'status'         => 'active',
        ])->assertRedirect(route('admin.products.index'));

        // Tên & giá cập nhật, nhưng tồn kho vẫn là 7 (không bị ghi đè lại thành 10)
        $this->assertSame('Sổ tay A5 bản mới', $product->fresh()->name);
        $this->assertSame(7, $product->fresh()->stock);

        // Nếu admin cố sửa stock thành 20 khi original_stock=10 nhưng DB đã thành 7 -> phải từ chối
        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'category_id'    => $cat->id,
            'name'           => 'Sổ tay A5 bản mới',
            'price'          => 55000,
            'stock'          => 20,
            'original_stock' => 10,
            'status'         => 'active',
        ])->assertSessionHasErrors('stock');

        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_admin_adjust_stock_duplicate_soft_delete_and_restore(): void
    {
        $admin = $this->createAdmin();
        $cat = $this->createCategory();

        $product = Product::create([
            'category_id' => $cat->id,
            'name'        => 'Bút chì màu',
            'slug'        => 'but-chi-mau',
            'price'       => 40000,
            'stock'       => 10,
            'status'      => 'active',
        ]);

        // Nhập thêm +5
        $this->actingAs($admin)->patch(route('admin.products.adjust-stock', $product), ['delta' => 5])
            ->assertSessionHas('success');
        $this->assertSame(15, $product->fresh()->stock);

        // Xuất quá số tồn -> từ chối
        $this->actingAs($admin)->patch(route('admin.products.adjust-stock', $product), ['delta' => -20])
            ->assertSessionHas('error');
        $this->assertSame(15, $product->fresh()->stock);

        // Nhân bản
        $this->actingAs($admin)->post(route('admin.products.duplicate', $product))
            ->assertRedirect();
        $this->assertSame(2, Product::count());

        // Soft delete & Khôi phục
        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $this->actingAs($admin)->patch(route('admin.products.restore', $product->id))
            ->assertRedirect(route('admin.products.index', ['trashed' => 1]));
        $this->assertNull($product->fresh()->deleted_at);
    }
}
