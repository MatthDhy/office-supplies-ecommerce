<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentEvent;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\CartService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorefrontUxAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_is_idempotent_and_populates_rich_dataset(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class); // chạy lần 2 không trùng lặp

        $this->assertGreaterThanOrEqual(38, Product::withTrashed()->count());
        $this->assertSame(6, Coupon::count());
        $this->assertSame(32, Order::count());
        $this->assertSame(6, PaymentEvent::count());
        $this->assertSame(22, Review::count());

        // Bảo toàn ảnh tùy chỉnh nếu admin đã upload ảnh riêng cho sản phẩm
        $pen = Product::where('slug', 'but-bi-thien-long-tl-027')->firstOrFail();
        $pen->update(['image' => 'products/custom_admin_photo.webp', 'image_blend' => false]);

        $this->seed(DatabaseSeeder::class);
        $this->assertSame('products/custom_admin_photo.webp', $pen->fresh()->image);
    }

    public function test_wishlist_heart_renders_filled_on_product_card_and_cart_notices_work(): void
    {
        $user = new User([
            'full_name' => 'Khách UX',
            'email'     => 'ux@example.test',
            'password'  => 'Secret@123',
            'phone'     => '0901234567',
        ]);
        $user->role = 'user';
        $user->status = 'active';
        $user->save();

        $cat = Category::create(['name' => 'Sổ tay', 'slug' => 'vo-so-tay', 'status' => 'active']);
        $prod = Product::create([
            'category_id' => $cat->id,
            'name'        => 'Sổ tay UX',
            'slug'        => 'so-tay-ux',
            'price'       => 45000,
            'stock'       => 5,
            'status'      => 'active',
            'is_featured' => true,
        ]);

        $user->wishlistProducts()->attach($prod->id, ['created_at' => now()]);

        $this->actingAs($user)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('bi-heart-fill')
            ->assertSee('pc-bg-mint');

        // Giỏ hàng: thêm 4 cái, sau đó kho giảm còn 2 -> CartService::detail() phải báo notice
        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $prod->id, 'quantity' => 4])->assertOk();
        $prod->update(['stock' => 2]);

        $detail = app(CartService::class)->detail();
        $this->assertSame(2, $detail['count']);
        $this->assertNotEmpty($detail['notices']);
    }

    public function test_info_pages_register_8char_password_and_admin_utilities(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        // Footer /info/* routes (all 5 pages + FAQ accordion)
        foreach (['gioi-thieu', 'giao-hang-doi-tra', 'cau-hoi-thuong-gap', 'chinh-sach-bao-mat', 'dieu-khoan-su-dung'] as $slug) {
            $pageRes = $this->get(route('pages.show', $slug))->assertOk();
            if ($slug === 'gioi-thieu') {
                $pageRes->assertSee('Paper Club');
            }
            if ($slug === 'cau-hoi-thuong-gap') {
                $pageRes->assertSee('pg-faq', false)->assertSee('Thanh toán VietQR hoạt động thế nào?');
            }
        }

        // Đăng ký yêu cầu mật khẩu >= 8 ký tự
        $this->post(route('register.submit'), [
            'full_name'             => 'Test User',
            'email'                 => 'newuser@example.test',
            'password'              => '123456',
            'password_confirmation' => '123456',
        ])->assertSessionHasErrors('password');

        // Admin Dashboard, Coupons (no merge conflict markers), Export CSV & Print Order
        $admin = User::where('email', '24520656@gm.uit.edu.vn')->firstOrFail();
        $order = Order::firstOrFail();

        $couponsHtml = $this->actingAs($admin)->get(route('admin.coupons.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('<<<<<<<', $couponsHtml);
        $this->assertStringNotContainsString('=======', $couponsHtml);
        $this->assertStringNotContainsString('>>>>>>>', $couponsHtml);
        $this->assertStringNotContainsString('agent/work', $couponsHtml);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard');
        $this->actingAs($admin)->get(route('admin.orders.print', $order))->assertOk()->assertSee($order->order_code);
        $this->actingAs($admin)->get(route('admin.orders.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
