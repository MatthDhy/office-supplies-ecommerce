<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Feedback;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class WidgetsAndFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email = 'user@example.test', string $role = 'user'): User
    {
        $u = new User([
            'full_name' => $role === 'admin' ? 'Admin User' : 'Khách Hàng',
            'email'     => $email,
            'password'  => 'Secret@123',
            'phone'     => '0901234567',
        ]);
        $u->role = $role;
        $u->status = 'active';
        $u->save();

        return $u;
    }

    public function test_feedback_valid_submission_is_saved_and_sanitizes_page_url(): void
    {
        $response = $this->postJson(route('feedback.store'), [
            'type'           => Feedback::TYPE_PRODUCT,
            'name'           => '  Nguyễn Văn An  ',
            'phone'          => '0901 234 567',
            'email'          => 'an@example.test',
            'product_wanted' => 'Bút gel Muji 0.38mm',
            'message'        => 'Mong shop nhập thêm bút gel ngòi 0.38mm màu đen.',
            'consent'        => '1',
            'page_url'       => 'https://paperclub.test/products?category=but-viet',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('customer_feedbacks', [
            'type'           => Feedback::TYPE_PRODUCT,
            'name'           => 'Nguyễn Văn An',
            'phone'          => '0901234567',
            'email'          => 'an@example.test',
            'product_wanted' => 'Bút gel Muji 0.38mm',
            'page_url'       => '/products',
            'status'         => Feedback::STATUS_NEW,
        ]);
    }

    public function test_feedback_validation_errors_on_missing_name_bad_phone_and_unchecked_consent(): void
    {
        $response = $this->postJson(route('feedback.store'), [
            'type'    => Feedback::TYPE_ADVICE,
            'name'    => '',
            'phone'   => '12345',
            'message' => 'Ngắn',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'phone', 'message', 'consent']);

        $this->assertSame(0, Feedback::count());
    }

    public function test_feedback_honeypot_returns_fake_success_without_saving(): void
    {
        $response = $this->postJson(route('feedback.store'), [
            'type'     => Feedback::TYPE_OTHER,
            'name'     => 'Spam Bot',
            'phone'    => '0901234567',
            'message'  => 'Đây là nội dung tự động từ bot thử nghiệm.',
            'consent'  => '1',
            'website'  => 'https://spam-bot.example',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(0, Feedback::count());
    }

    public function test_feedback_endpoint_enforces_throttle_429(): void
    {
        RateLimiter::clear('127.0.0.1');

        $payload = [
            'type'    => Feedback::TYPE_SERVICE,
            'name'    => 'Khách Kiểm Thử',
            'phone'   => '0901234567',
            'message' => 'Nội dung kiểm thử giới hạn tần suất gửi góp ý.',
            'consent' => '1',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('feedback.store'), $payload)->assertOk();
        }

        $this->postJson(route('feedback.store'), $payload)->assertStatus(429);
    }

    public function test_admin_feedbacks_access_control_and_update(): void
    {
        $customer = $this->makeUser('customer@example.test', 'user');
        $admin    = $this->makeUser('admin@example.test', 'admin');

        $feedback = Feedback::create([
            'user_id'  => $customer->id,
            'type'     => Feedback::TYPE_ADVICE,
            'name'     => 'Trần Bình',
            'phone'    => '0912345678',
            'message'  => 'Tư vấn giúp mình loại giấy in phù hợp máy in phun.',
            'page_url' => '/products',
            'status'   => Feedback::STATUS_NEW,
        ]);

        $this->actingAs($customer)
            ->get(route('admin.feedbacks.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.feedbacks.index'))
            ->assertOk()
            ->assertSee('Trần Bình');

        $this->actingAs($admin)
            ->get(route('admin.feedbacks.show', $feedback))
            ->assertOk()
            ->assertSee('0912345678');

        $this->actingAs($admin)
            ->patch(route('admin.feedbacks.update', $feedback), [
                'status'     => Feedback::STATUS_DONE,
                'admin_note' => 'Đã gọi điện tư vấn giấy Double A 80gsm.',
            ])
            ->assertRedirect(route('admin.feedbacks.show', $feedback));

        $this->assertDatabaseHas('customer_feedbacks', [
            'id'         => $feedback->id,
            'status'     => Feedback::STATUS_DONE,
            'admin_note' => 'Đã gọi điện tư vấn giấy Double A 80gsm.',
        ]);
    }

    public function test_available_coupons_endpoint_filters_properly_and_marks_user_exhaustion(): void
    {
        $user = $this->makeUser('couponuser@example.test', 'user');

        $valid = Coupon::create([
            'code' => 'CONHAN10', 'type' => 'percent', 'value' => 10,
            'minimum_order_amount' => 100000, 'max_discount_amount' => 30000,
            'max_uses' => 10, 'per_user_limit' => 1, 'used_count' => 1,
            'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(5),
            'status' => 'active', 'is_public' => true,
        ]);

        // Đơn đã hủy -> không tính vào lượt user
        $cancelledOrder = Order::create([
            'user_id' => $user->id, 'order_code' => 'DH-CANCEL-1',
            'shipping_name' => 'A', 'shipping_phone' => '0901234567', 'shipping_address' => '123 Lê Lợi',
            'payment_method' => 'cod', 'payment_status' => 'unpaid', 'status' => Order::CANCELLED,
            'subtotal' => 150000, 'discount_amount' => 15000, 'shipping_fee' => 30000, 'total_amount' => 165000,
        ]);
        OrderCoupon::create([
            'order_id' => $cancelledOrder->id, 'coupon_id' => $valid->id,
            'coupon_code' => $valid->code, 'discount_amount' => 15000,
        ]);

        $usedUpByUser = Coupon::create([
            'code' => 'HETLUOTUSER', 'type' => 'fixed', 'value' => 20000,
            'minimum_order_amount' => 100000, 'max_uses' => 20, 'per_user_limit' => 1, 'used_count' => 1,
            'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(10),
            'status' => 'active', 'is_public' => true,
        ]);
        $paidOrder = Order::create([
            'user_id' => $user->id, 'order_code' => 'DH-DONE-1',
            'shipping_name' => 'A', 'shipping_phone' => '0901234567', 'shipping_address' => '123 Lê Lợi',
            'payment_method' => 'cod', 'payment_status' => 'paid', 'status' => Order::COMPLETED,
            'subtotal' => 150000, 'discount_amount' => 20000, 'shipping_fee' => 30000, 'total_amount' => 160000,
        ]);
        OrderCoupon::create([
            'order_id' => $paidOrder->id, 'coupon_id' => $usedUpByUser->id,
            'coupon_code' => $usedUpByUser->code, 'discount_amount' => 20000,
        ]);

        // Các mã KHÔNG được phép hiển thị
        Coupon::create([
            'code' => 'INACTIVE1', 'type' => 'fixed', 'value' => 10000,
            'status' => 'inactive', 'is_public' => true,
        ]);
        Coupon::create([
            'code' => 'PRIVATE1', 'type' => 'fixed', 'value' => 10000,
            'status' => 'active', 'is_public' => false,
        ]);
        Coupon::create([
            'code' => 'EXPIRED1', 'type' => 'fixed', 'value' => 10000,
            'expires_at' => now()->subMinute(),
            'status' => 'active', 'is_public' => true,
        ]);
        Coupon::create([
            'code' => 'NOTSTARTED1', 'type' => 'fixed', 'value' => 10000,
            'starts_at' => now()->addDay(),
            'status' => 'active', 'is_public' => true,
        ]);
        Coupon::create([
            'code' => 'MAXEDOUT1', 'type' => 'fixed', 'value' => 10000,
            'max_uses' => 3, 'used_count' => 3,
            'status' => 'active', 'is_public' => true,
        ]);

        // Khách vãng lai vẫn gọi được
        $guestRes = $this->getJson(route('coupon.available'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.authenticated', false);

        $guestCodes = collect($guestRes->json('data.coupons'))->pluck('code')->all();
        $this->assertSame(['CONHAN10', 'HETLUOTUSER'], $guestCodes);

        // User đã đăng nhập: CONHAN10 chưa hết lượt (vì đơn trước bị hủy), HETLUOTUSER bị đánh dấu exhausted_by_user
        $userRes = $this->actingAs($user)
            ->getJson(route('coupon.available'))
            ->assertOk()
            ->assertJsonPath('data.authenticated', true);

        $byCode = collect($userRes->json('data.coupons'))->keyBy('code');
        $this->assertFalse($byCode['CONHAN10']['exhausted_by_user']);
        $this->assertTrue($byCode['HETLUOTUSER']['exhausted_by_user']);
    }

    public function test_header_drawer_categories_and_fallback_feedback_page_render(): void
    {
        Category::create(['name' => 'Bút máy', 'slug' => 'but-may', 'status' => 'active']);
        Category::create(['name' => 'Danh mục ẩn', 'slug' => 'an', 'status' => 'inactive']);

        // 1. Trang /feedback: chỉ mở nhóm Hỗ trợ, không còn nhóm Tài khoản trong #siteDrawer
        $feedbackRes = $this->get(route('feedback.create'))
            ->assertOk()
            ->assertSee('PAPER CLUB')
            ->assertSee('Bút máy')
            ->assertDontSee('Danh mục ẩn')
            ->assertSee('Góp ý &amp; tư vấn', false);

        $html = $feedbackRes->getContent();
        $this->assertMatchesRegularExpression('/id="siteDrawer".*id="siteDrawerAccordion"/s', $html);
        $this->assertMatchesRegularExpression('/id="drawerAccSupport" class="collapse show"/', $html);
        $this->assertMatchesRegularExpression('/id="drawerAccNav" class="collapse "/', $html);
        $this->assertMatchesRegularExpression('/id="drawerAccCats" class="collapse "/', $html);

        $drawerStart = strpos($html, 'id="siteDrawer"');
        $this->assertNotFalse($drawerStart);
        $mainStart = strpos($html, '<main class="pc-main">', $drawerStart);
        $this->assertNotFalse($mainStart);
        $drawerHtml = substr($html, $drawerStart, $mainStart - $drawerStart);
        $this->assertStringNotContainsString('Tài khoản', $drawerHtml);
        $this->assertStringNotContainsString(route('login'), $drawerHtml);
        $this->assertStringNotContainsString(route('register'), $drawerHtml);

        // Không còn thẻ <a href="#" target="_blank"> cho MXH chưa cấu hình
        $this->assertStringNotContainsString('href="#"', $html);

        // 2. Trang chủ: chỉ mở nhóm Điều hướng
        $homeHtml = $this->get(route('home'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="drawerAccNav" class="collapse show"/', $homeHtml);
        $this->assertMatchesRegularExpression('/id="drawerAccCats" class="collapse "/', $homeHtml);
        $this->assertMatchesRegularExpression('/id="drawerAccSupport" class="collapse "/', $homeHtml);

        // 3. Trang /products?category=but-may: chỉ mở nhóm Danh mục sản phẩm (không mở Điều hướng)
        $catHtml = $this->get(route('products.index', ['category' => 'but-may']))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="drawerAccCats" class="collapse show"/', $catHtml);
        $this->assertMatchesRegularExpression('/id="drawerAccNav" class="collapse "/', $catHtml);
        $this->assertMatchesRegularExpression('/id="drawerAccSupport" class="collapse "/', $catHtml);
    }
}
