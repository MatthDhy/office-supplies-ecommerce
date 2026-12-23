<?php

namespace Tests\Feature;

use App\Mail\PaymentReceivedMail;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Support\BarcodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use ReflectionClass;
use Tests\TestCase;

class PosAndBarcodeTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email, string $role = 'user'): User
    {
        $u = new User([
            'full_name' => $role === 'admin' ? 'Thu Ngân Admin' : 'Khách Hàng',
            'email'     => $email,
            'password'  => 'Secret@123',
            'phone'     => '0901234567',
        ]);
        $u->role   = $role;
        $u->status = 'active';
        $u->save();

        return $u;
    }

    private function makeCategory(string $name = 'Bút viết', string $status = 'active'): Category
    {
        return Category::create([
            'name'   => $name,
            'slug'   => 'cat-' . uniqid(),
            'status' => $status,
        ]);
    }

    private function makeProduct(Category $cat, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $cat->id,
            'name'        => 'Bút bi test ' . uniqid(),
            'slug'        => 'prod-' . uniqid(),
            'price'       => 15000,
            'sale_price'  => null,
            'stock'       => 20,
            'status'      => 'active',
        ], $overrides));
    }

    public function test_barcode_generator_produces_valid_ean13_and_code128_svg(): void
    {
        // Xác thực bảng độ rộng Code128 (107 mẫu, tổng 11 modules; mã stop 106 = 13 modules)
        $patterns = (new ReflectionClass(BarcodeGenerator::class))->getConstant('CODE128_PATTERNS');
        $this->assertCount(107, $patterns);
        foreach ($patterns as $idx => $pat) {
            $expected = $idx === 106 ? 13 : 11;
            $this->assertSame($expected, array_sum(str_split($pat)), "Code128 pattern {$idx} invalid");
        }

        $code = BarcodeGenerator::forProductId(42);
        $this->assertSame(13, strlen($code));
        $this->assertStringStartsWith('200', $code);
        $this->assertTrue(BarcodeGenerator::isValidEan13($code));

        $eanSvg = BarcodeGenerator::toSvg($code);
        $this->assertStringStartsWith('<svg ', $eanSvg);
        $this->assertStringContainsString('<rect ', $eanSvg);

        $c128Svg = BarcodeGenerator::toSvg('PC-0042');
        $this->assertStringStartsWith('<svg ', $c128Svg);
        $this->assertStringContainsString('PC-0042', $c128Svg);

        // Kiểm tra uniqueInternal không trùng với bản ghi đã soft delete
        $cat = $this->makeCategory();
        $p1  = $this->makeProduct($cat, ['barcode' => BarcodeGenerator::forProductId(1)]);
        $p1->delete();

        $next = BarcodeGenerator::uniqueInternal(1);
        $this->assertNotSame($p1->barcode, $next);
        $this->assertTrue(BarcodeGenerator::isValidEan13($next));
    }

    public function test_admin_product_barcode_crud_duplicate_and_print_views(): void
    {
        $admin = $this->makeUser('admin@test.local', 'admin');
        $cat   = $this->makeCategory();

        // Tạo mới để trống barcode + auto_barcode = 1 -> tự sinh mã 200...
        $res = $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id'  => $cat->id,
            'name'         => 'Vở kẻ ngang 120 trang',
            'price'        => 12000,
            'stock'        => 15,
            'status'       => 'active',
            'auto_barcode' => '1',
        ]);
        $res->assertRedirect(route('admin.products.index'));

        $p = Product::where('name', 'Vở kẻ ngang 120 trang')->firstOrFail();
        $this->assertNotNull($p->barcode);
        $this->assertTrue(BarcodeGenerator::isValidEan13($p->barcode));

        // Trùng barcode -> 422 (redirect kèm lỗi)
        $dup = $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $cat->id,
            'name'        => 'SP trùng mã',
            'barcode'     => $p->barcode,
            'price'       => 10000,
            'stock'       => 5,
            'status'      => 'active',
        ]);
        $dup->assertSessionHasErrors('barcode');

        // Nhân bản -> tự reset barcode = null, không lỗi UNIQUE
        $this->actingAs($admin)->post(route('admin.products.duplicate', $p))->assertRedirect();
        $copy = Product::where('name', 'like', '%Bản sao%')->firstOrFail();
        $this->assertNull($copy->barcode);

        // Sinh mã hàng loạt
        $this->actingAs($admin)->post(route('admin.products.barcodes.generate-missing'))->assertRedirect();
        $copy->refresh();
        $this->assertNotNull($copy->barcode);

        // Nhập thêm kho kèm print_labels=1 -> chuyển thẳng tới trang in đúng số tem
        $this->actingAs($admin)->patch(route('admin.products.adjust-stock', $p), [
            'delta'        => 7,
            'print_labels' => '1',
        ])->assertRedirect(route('admin.products.barcodes', ['ids' => $p->id, 'qty' => 7]));

        // Trang in tem render tốt ở cả 3 khổ
        foreach (['a4-24', 'a4-40', 'thermal-70x22'] as $layout) {
            $this->actingAs($admin)->get(route('admin.products.barcodes', [
                'configured' => 1,
                'ids'        => [$p->id],
                'qtys'       => [$p->id => 2],
                'layout'     => $layout,
                'show_shop'  => 1,
                'show_price' => 1,
            ]))->assertOk()->assertSee($p->barcode)->assertSee($p->name);
        }
    }

    public function test_remote_phone_scan_api_token_and_pos_queue(): void
    {
        $admin = $this->makeUser('admin@test.local', 'admin');
        $cat   = $this->makeCategory();
        $prod  = $this->makeProduct($cat, ['barcode' => '2000100000999', 'name' => 'Thước kẻ 20cm']);

        // 1) Token rỗng -> 503
        config(['services.pos.scanner_token' => '']);
        $this->postJson(route('api.pos.scan'), ['code' => $prod->barcode])->assertStatus(503);

        // 2) Token sai -> 401
        config(['services.pos.scanner_token' => 'secret-scanner-key']);
        $this->postJson(route('api.pos.scan'), ['code' => $prod->barcode], [
            'X-Scanner-Token' => 'wrong-token',
        ])->assertStatus(401);

        // 3) Token đúng qua X-Scanner-Token -> 200
        $this->postJson(route('api.pos.scan'), ['code' => $prod->barcode], [
            'X-Scanner-Token' => 'secret-scanner-key',
        ])->assertOk()
            ->assertJsonPath('data.matched', true)
            ->assertJsonPath('data.product_name', 'Thước kẻ 20cm');

        // 4) Token đúng qua Bearer -> 200
        $this->postJson(route('api.pos.scan'), ['code' => '9999999999999'], [
            'Authorization' => 'Bearer secret-scanner-key',
        ])->assertOk()
            ->assertJsonPath('data.matched', false);

        // 5) Laptop POS pull lấy đủ 2 mã và làm rỗng hàng đợi
        $pull = $this->actingAs($admin)->getJson(route('admin.pos.scan.pull'))->assertOk();
        $this->assertCount(2, $pull->json('data.scans'));
        $this->assertSame('found', $pull->json('data.scans.0.status'));
        $this->assertSame('not_found', $pull->json('data.scans.1.status'));

        $pullEmpty = $this->actingAs($admin)->getJson(route('admin.pos.scan.pull'))->assertOk();
        $this->assertCount(0, $pullEmpty->json('data.scans'));

        // 6) Clear dọn sạch
        $this->actingAs($admin)->postJson(route('admin.pos.scan.simulate'), ['code' => $prod->barcode])->assertOk();
        $this->actingAs($admin)->postJson(route('admin.pos.scan.clear'))->assertOk();
        $this->actingAs($admin)->getJson(route('admin.pos.scan.pull'))->assertJsonCount(0, 'data.scans');
    }

    public function test_pos_cash_checkout_ignores_client_price_and_updates_stock_and_dashboard(): void
    {
        $admin = $this->makeUser('admin@test.local', 'admin');
        $cat   = $this->makeCategory();
        $p1    = $this->makeProduct($cat, ['price' => 20000, 'sale_price' => 15000, 'stock' => 10]);
        $p2    = $this->makeProduct($cat, ['price' => 50000, 'stock' => 5]);

        // Cố tình gửi price/total giả từ client -> server bỏ qua, tính theo DB: 2*15000 + 1*50000 = 80000
        $res = $this->actingAs($admin)->postJson(route('admin.pos.orders.store'), [
            'payment_method' => 'cash',
            'total_amount'   => 1000,
            'items'          => [
                ['product_id' => $p1->id, 'quantity' => 2, 'price' => 100],
                ['product_id' => $p2->id, 'quantity' => 1, 'price' => 200],
            ],
        ])->assertOk();

        $orderCode = $res->json('data.order.order_code');
        $order     = Order::where('order_code', $orderCode)->firstOrFail();

        $this->assertSame(Order::CHANNEL_POS, $order->channel);
        $this->assertSame(Order::COMPLETED, $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('cash', $order->payment_method);
        $this->assertSame(0, $order->shipping_fee);
        $this->assertSame(80000, $order->total_amount);
        $this->assertSame('Khách lẻ', $order->shipping_name);

        $this->assertSame(8, $p1->fresh()->stock);
        $this->assertSame(4, $p2->fresh()->stock);

        $payment = Payment::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('cash', $payment->payment_method);
        $this->assertSame('paid', $payment->status);
        $this->assertSame(80000, (int) $payment->amount);

        // Đơn POS tự vào lọc /admin/orders?channel=pos và bị ẩn ở lịch sử storefront của admin
        $this->actingAs($admin)->get(route('admin.orders.index', ['channel' => 'pos']))
            ->assertOk()
            ->assertSee($order->order_code);

        $this->actingAs($admin)->get(route('orders.index'))
            ->assertOk()
            ->assertDontSee($order->order_code);

        // Trang in hỗ trợ cả K80 receipt lẫn A4
        $this->actingAs($admin)->get(route('admin.orders.print', ['order' => $order, 'format' => 'receipt']))
            ->assertOk()
            ->assertSee('HÓA ĐƠN BÁN HÀNG TẠI QUẦY')
            ->assertSee($order->order_code);

        $this->actingAs($admin)->get(route('admin.orders.print', ['order' => $order, 'format' => 'a4']))
            ->assertOk()
            ->assertSee('HÓA ĐƠN BÁN LẺ');
    }

    public function test_pos_sepay_qr_completes_on_webhook_without_mail_and_cancel_restores_stock(): void
    {
        Mail::fake();
        config([
            'services.sepay.bank_code'       => 'MBBank',
            'services.sepay.account_number'  => '0123456789',
            'services.sepay.account_name'    => 'PAPER CLUB',
            'services.sepay.webhook_api_key' => 'sepay-test-key-1234567890',
            'services.sepay.code_prefix'     => 'DH',
        ]);

        $admin = $this->makeUser('admin@test.local', 'admin');
        $cat   = $this->makeCategory();
        $prod  = $this->makeProduct($cat, ['price' => 30000, 'stock' => 5]);

        // 1) Tạo đơn QR -> pending, kho giữ 3
        $res = $this->actingAs($admin)->postJson(route('admin.pos.orders.store'), [
            'payment_method' => 'sepay',
            'items'          => [['product_id' => $prod->id, 'quantity' => 2]],
        ])->assertOk();

        $order = Order::where('order_code', $res->json('data.order.order_code'))->firstOrFail();
        $this->assertSame(Order::PENDING, $order->status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame(3, $prod->fresh()->stock);

        // 2) Webhook SePay hợp lệ -> đơn POS chuyển thẳng COMPLETED + paid, KHÔNG gửi PaymentReceivedMail
        $this->postJson(route('payment.webhook'), [
            'id'              => 90001,
            'transferType'    => 'in',
            'transferAmount'  => 60000,
            'accountNumber'   => '0123456789',
            'content'         => "Thanh toan {$order->order_code}",
        ], ['Authorization' => 'Apikey sepay-test-key-1234567890'])->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(Order::COMPLETED, $order->status);
        Mail::assertNotQueued(PaymentReceivedMail::class);

        // 3) Tạo thêm 1 đơn QR thứ 2 rồi hủy tại quầy -> hoàn kho
        $res2   = $this->actingAs($admin)->postJson(route('admin.pos.orders.store'), [
            'payment_method' => 'sepay',
            'items'          => [['product_id' => $prod->id, 'quantity' => 1]],
        ])->assertOk();
        $order2 = Order::where('order_code', $res2->json('data.order.order_code'))->firstOrFail();
        $this->assertSame(2, $prod->fresh()->stock);

        $this->actingAs($admin)->postJson(route('admin.pos.orders.cancel', $order2))->assertOk();
        $this->assertSame(Order::CANCELLED, $order2->fresh()->status);
        $this->assertSame(3, $prod->fresh()->stock);
    }

    public function test_pos_access_control_and_validation_guards(): void
    {
        $user      = $this->makeUser('buyer@test.local', 'user');
        $admin     = $this->makeUser('admin@test.local', 'admin');
        $activeCat = $this->makeCategory('Đang bán', 'active');
        $hiddenCat = $this->makeCategory('Ẩn', 'inactive');

        $pLow    = $this->makeProduct($activeCat, ['stock' => 2]);
        $pHidden = $this->makeProduct($hiddenCat, ['stock' => 10]);

        // Non-admin bị chặn 403
        $this->actingAs($user)->get(route('admin.pos.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.products.barcodes'))->assertForbidden();
        $this->actingAs($user)->postJson(route('admin.pos.orders.store'), [
            'payment_method' => 'cash',
            'items'          => [['product_id' => $pLow->id, 'quantity' => 1]],
        ])->assertForbidden();

        // Vượt tồn kho -> 422, không trừ kho
        $this->actingAs($admin)->postJson(route('admin.pos.orders.store'), [
            'payment_method' => 'cash',
            'items'          => [['product_id' => $pLow->id, 'quantity' => 5]],
        ])->assertStatus(422);
        $this->assertSame(2, $pLow->fresh()->stock);

        // SP thuộc danh mục ẩn -> 422
        $this->actingAs($admin)->postJson(route('admin.pos.orders.store'), [
            'payment_method' => 'cash',
            'items'          => [['product_id' => $pHidden->id, 'quantity' => 1]],
        ])->assertStatus(422);

        // Status/Cancel từ chối đơn online (404)
        $onlineOrder = Order::create([
            'user_id'          => $user->id,
            'order_code'       => Order::generateCode(),
            'channel'          => Order::CHANNEL_ONLINE,
            'subtotal'         => 15000,
            'discount_amount'  => 0,
            'shipping_fee'     => 30000,
            'total_amount'     => 45000,
            'payment_method'   => 'cod',
            'payment_status'   => 'pending',
            'status'           => Order::PENDING,
            'shipping_name'    => 'Khách',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '123 Test',
        ]);
        $this->actingAs($admin)->getJson(route('admin.pos.orders.status', $onlineOrder))->assertNotFound();
        $this->actingAs($admin)->postJson(route('admin.pos.orders.cancel', $onlineOrder))->assertNotFound();
    }

    public function test_barcode_print_defaults_to_original_price_and_supports_modes(): void
    {
        $admin = $this->makeUser('admin@test.local', 'admin');
        $cat   = $this->makeCategory();
        $prod  = $this->makeProduct($cat, [
            'name'       => 'Sổ tay bìa da',
            'barcode'    => BarcodeGenerator::forProductId(77),
            'price'      => 100000,
            'sale_price' => 75000,
            'stock'      => 10,
        ]);

        // Mặc định in giá niêm yết gốc (100.000₫), không in giá sale (75.000₫) trên tem .bc-price
        $this->actingAs($admin)->get(route('admin.products.barcodes', [
            'ids' => $prod->id,
            'qty' => 1,
        ]))->assertOk()
            ->assertSee('<div class="bc-price">100.000₫</div>', false)
            ->assertDontSee('<s>100.000₫</s>', false);

        // Chế độ sale: in cả giá bán 75.000₫ và giá gốc gạch 100.000₫
        $this->actingAs($admin)->get(route('admin.products.barcodes', [
            'configured' => 1,
            'price_mode' => 'sale',
            'ids'        => [$prod->id],
            'qtys'       => [$prod->id => 1],
        ]))->assertOk()
            ->assertSee('75.000₫')
            ->assertSee('<s>100.000₫</s>', false);

        // Chế độ none: ẩn hoàn toàn khối giá trên tem
        $this->actingAs($admin)->get(route('admin.products.barcodes', [
            'configured' => 1,
            'price_mode' => 'none',
            'ids'        => [$prod->id],
            'qtys'       => [$prod->id => 1],
        ]))->assertOk()
            ->assertDontSee('class="bc-price"', false);
    }

    public function test_pos_coupon_preview_checkout_per_user_bypass_and_cancel_release(): void
    {
        $admin = $this->makeUser('admin@test.local', 'admin');
        $cat   = $this->makeCategory();
        $prod  = $this->makeProduct($cat, ['price' => 50000, 'stock' => 10]);

        $coupon = Coupon::create([
            'code'                 => 'QUAY10',
            'type'                 => 'percent',
            'value'                => 10,
            'minimum_order_amount' => 40000,
            'max_discount_amount'  => 20000,
            'max_uses'             => 2,
            'per_user_limit'       => 1,
            'used_count'           => 0,
            'status'               => 'active',
            'is_public'            => false,
        ]);

        // Preview JSON hợp lệ (subtotal = 100000 -> giảm 10000 -> còn 90000)
        $this->actingAs($admin)->postJson(route('admin.pos.coupon.preview'), [
            'coupon_code' => 'quay10',
            'items'       => [['product_id' => $prod->id, 'quantity' => 2]],
        ])->assertOk()
            ->assertJsonPath('data.code', 'QUAY10')
            ->assertJsonPath('data.discount', 10000)
            ->assertJsonPath('data.total', 90000);

        // Đơn POS #1 (tiền mặt) áp coupon per_user_limit=1
        $res1 = $this->actingAs($admin)->postJson(route('admin.pos.orders.store'), [
            'payment_method' => 'cash',
            'coupon_code'    => 'QUAY10',
            'items'          => [['product_id' => $prod->id, 'quantity' => 2]],
        ])->assertOk();
        $order1 = Order::where('order_code', $res1->json('data.order.order_code'))->firstOrFail();
        $this->assertSame(100000, $order1->subtotal);
        $this->assertSame(10000, $order1->discount_amount);
        $this->assertSame(90000, $order1->total_amount);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(90000, (int) Payment::where('order_id', $order1->id)->value('amount'));

        // Đơn POS #2 (QR SePay): cùng thu ngân vẫn áp được dù per_user_limit=1
        config([
            'services.sepay.bank_code'       => 'MBBank',
            'services.sepay.account_number'  => '0123456789',
            'services.sepay.account_name'    => 'PAPER CLUB',
            'services.sepay.webhook_api_key' => 'sepay-test-key-1234567890',
        ]);
        $res2 = $this->actingAs($admin)->postJson(route('admin.pos.orders.store'), [
            'payment_method' => 'sepay',
            'coupon_code'    => 'QUAY10',
            'items'          => [['product_id' => $prod->id, 'quantity' => 1]],
        ])->assertOk();
        $order2 = Order::where('order_code', $res2->json('data.order.order_code'))->firstOrFail();
        $this->assertSame(2, $coupon->fresh()->used_count);

        // Đơn #3 vượt max_uses=2 -> bị từ chối 422
        $this->actingAs($admin)->postJson(route('admin.pos.orders.store'), [
            'payment_method' => 'cash',
            'coupon_code'    => 'QUAY10',
            'items'          => [['product_id' => $prod->id, 'quantity' => 1]],
        ])->assertStatus(422);

        // Hủy đơn QR #2 -> hoàn lượt coupon (2 -> 1) và hoàn kho
        $this->actingAs($admin)->postJson(route('admin.pos.orders.cancel', $order2))->assertOk();
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(8, $prod->fresh()->stock);
    }

    public function test_product_form_brand_combobox_and_homepage_real_data_ranking(): void
    {
        $admin = $this->makeUser('admin@test.local', 'admin');
        $buyer = $this->makeUser('buyer@test.local', 'user');
        $cat   = $this->makeCategory();

        $pOut  = $this->makeProduct($cat, ['name' => 'Món Hết Hàng', 'brand' => 'Thiên Long', 'stock' => 0]);
        $pNew  = $this->makeProduct($cat, ['name' => 'Món Mới Ít Mua', 'brand' => 'Deli', 'stock' => 15]);
        $pHot  = $this->makeProduct($cat, ['name' => 'Món Bán Chạy Nhất', 'brand' => 'Muji', 'stock' => 10]);

        // Form thêm SP hiển thị combobox hãng sẵn có & nút lấy mã từ ĐT
        $this->actingAs($admin)->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('prod-brand-select', false)
            ->assertSee('Thiên Long')
            ->assertSee('Thêm hãng mới')
            ->assertSee('btn-pull-phone-barcode', false);

        // Tạo 1 đơn completed mua 5 cái pHot
        $ord = Order::create([
            'user_id'          => $buyer->id,
            'order_code'       => Order::generateCode(),
            'channel'          => Order::CHANNEL_ONLINE,
            'subtotal'         => 75000,
            'discount_amount'  => 0,
            'shipping_fee'     => 0,
            'total_amount'     => 75000,
            'payment_method'   => 'cod',
            'payment_status'   => 'paid',
            'status'           => Order::COMPLETED,
            'shipping_name'    => 'Khách',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '123 Test',
        ]);
        OrderItem::create([
            'order_id'     => $ord->id,
            'product_id'   => $pHot->id,
            'product_name' => $pHot->name,
            'unit_price'   => 15000,
            'quantity'     => 5,
            'subtotal'     => 75000,
        ]);

        // Trang chủ: "Ai cũng mê" loại món hết hàng & ưu tiên món bán chạy lên đầu
        $res = $this->get(route('home'))->assertOk();
        $favorites = $res->viewData('favorites');
        $this->assertFalse($favorites->contains('id', $pOut->id));
        $this->assertSame($pHot->id, $favorites->first()->id);
        $this->assertTrue($favorites->contains('id', $pNew->id));
    }
}
