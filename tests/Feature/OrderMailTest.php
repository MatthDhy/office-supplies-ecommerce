<?php

namespace Tests\Feature;

use App\Mail\OrderPlacedMail;
use App\Mail\OrderRefundAlertMail;
use App\Mail\OrderStatusMail;
use App\Mail\PaymentReceivedMail;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderMailTest extends TestCase
{
    use RefreshDatabase;

    private function seedProduct(int $price = 50000, int $stock = 10): Product
    {
        $cat = Category::create([
            'name'   => 'Bút viết',
            'slug'   => 'but-viet',
            'status' => 'active',
        ]);

        return Product::create([
            'category_id' => $cat->id,
            'name'        => 'Bút bi Thiên Long TL-027',
            'slug'        => 'but-bi-thien-long-tl-027',
            'price'       => $price,
            'stock'       => $stock,
            'status'      => 'active',
        ]);
    }

    private function createUser(string $email = 'buyer@example.test', string $role = 'user'): User
    {
        $u = new User([
            'full_name' => $role === 'admin' ? 'Quản trị viên' : 'Khách Hàng',
            'email'     => $email,
            'password'  => 'Secret@123',
            'phone'     => '0901234567',
        ]);
        $u->role = $role;
        $u->status = 'active';
        $u->save();

        return $u;
    }

    public function test_cod_checkout_queues_order_placed_mail_once_using_snapshot(): void
    {
        Mail::fake();

        $user = $this->createUser();
        $product = $this->seedProduct(50000, 10);

        $this->actingAs($user)
            ->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertOk();

        $response = $this->actingAs($user)->post(route('checkout.store'), [
            'shipping_name'    => 'Nguyễn Văn A',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '123 Đường Lê Lợi, Quận 1, TP.HCM',
            'payment_method'   => 'cod',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order->order_code));

        // Đổi giá sản phẩm hiện tại -> mail phải vẫn hiển thị snapshot 50.000₫, không phải 99.000₫
        $product->update(['price' => 99000]);

        Mail::assertQueued(OrderPlacedMail::class, 1);
        Mail::assertQueued(OrderPlacedMail::class, function (OrderPlacedMail $mail) use ($user, $order) {
            $html = $mail->render();

            return $mail->hasTo($user->email)
                && $mail->afterCommit === true
                && str_contains($html, $order->order_code)
                && str_contains($html, '50.000₫')
                && !str_contains($html, '99.000₫')
                && str_contains($html, '123 Đường Lê Lợi, Quận 1, TP.HCM');
        });
    }

    public function test_sepay_checkout_queues_order_placed_mail_with_payment_link(): void
    {
        Mail::fake();
        config([
            'services.sepay.bank_code'       => 'MBBank',
            'services.sepay.account_number'  => '0123456789',
            'services.sepay.account_name'    => 'CONG TY VPP',
            'services.sepay.webhook_api_key' => 'test-secret-key',
        ]);

        $user = $this->createUser();
        $product = $this->seedProduct(120000, 5);

        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($user)->post(route('checkout.store'), [
            'shipping_name'    => 'Nguyễn Văn B',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '456 Nguyễn Huệ, Quận 1, TP.HCM',
            'payment_method'   => 'sepay',
        ]);

        $order = Order::firstOrFail();

        Mail::assertQueued(OrderPlacedMail::class, function (OrderPlacedMail $mail) use ($order) {
            $html = $mail->render();

            return str_contains($html, route('payment.show', $order->order_code))
                && str_contains($html, 'Thanh toán QR ngay');
        });
    }

    public function test_repeated_sepay_webhook_queues_payment_received_mail_only_once(): void
    {
        Mail::fake();
        config([
            'services.sepay.bank_code'       => 'MBBank',
            'services.sepay.account_number'  => '0123456789',
            'services.sepay.account_name'    => 'CONG TY VPP',
            'services.sepay.webhook_api_key' => 'test-secret-key',
            'services.sepay.code_prefix'     => 'DH',
        ]);

        $user = $this->createUser();
        $product = $this->seedProduct(100000, 5);

        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $order = app(OrderService::class)->createFromCart($user, [
            'shipping_name'    => 'Nguyễn Văn C',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '789 Hai Bà Trưng, Quận 3, TP.HCM',
            'payment_method'   => 'sepay',
        ]);
        app(PaymentService::class)->createSepayPayment($order);

        $payload = [
            'id'             => 998877,
            'transferType'   => 'in',
            'accountNumber'  => '0123456789',
            'transferAmount' => $order->total_amount,
            'code'           => $order->order_code,
            'content'        => 'Thanh toan ' . $order->order_code,
        ];

        for ($i = 0; $i < 3; $i++) {
            $this->withHeaders(['Authorization' => 'Apikey test-secret-key'])
                ->postJson(route('payment.webhook'), $payload)
                ->assertOk();
        }

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(Order::CONFIRMED, $order->fresh()->status);

        Mail::assertQueued(PaymentReceivedMail::class, 1);
        Mail::assertQueued(PaymentReceivedMail::class, fn (PaymentReceivedMail $mail) => $mail->hasTo($user->email));
    }

    public function test_sepay_webhook_on_cancelled_order_alerts_admin_instead_of_payment_received(): void
    {
        Mail::fake();
        config([
            'services.sepay.bank_code'       => 'MBBank',
            'services.sepay.account_number'  => '0123456789',
            'services.sepay.account_name'    => 'CONG TY VPP',
            'services.sepay.webhook_api_key' => 'test-secret-key',
            'services.sepay.code_prefix'     => 'DH',
        ]);

        $admin = $this->createUser('admin@example.test', 'admin');
        $user = $this->createUser('customer@example.test');
        $product = $this->seedProduct(150000, 5);

        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $order = app(OrderService::class)->createFromCart($user, [
            'shipping_name'    => 'Khách Trễ',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '12 Võ Văn Tần, Quận 3, TP.HCM',
            'payment_method'   => 'sepay',
        ]);
        app(PaymentService::class)->createSepayPayment($order);

        app(OrderService::class)->cancel($order, true, 'Đơn hàng quá hạn thanh toán');
        Mail::assertQueued(OrderStatusMail::class, 1);

        $this->withHeaders(['Authorization' => 'Apikey test-secret-key'])
            ->postJson(route('payment.webhook'), [
                'id'             => 555666,
                'transferType'   => 'in',
                'accountNumber'  => '0123456789',
                'transferAmount' => $order->total_amount,
                'code'           => $order->order_code,
            ])
            ->assertOk();

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        $this->assertSame('paid', $order->fresh()->payment_status);

        Mail::assertNotQueued(PaymentReceivedMail::class);
        Mail::assertQueued(OrderRefundAlertMail::class, 1);
        Mail::assertQueued(OrderRefundAlertMail::class, fn (OrderRefundAlertMail $mail) => $mail->hasTo($admin->email));
    }

    public function test_admin_status_changes_and_cancellations_queue_order_status_mail(): void
    {
        Mail::fake();

        $admin = $this->createUser('admin@example.test', 'admin');
        $user = $this->createUser('buyer@example.test');
        $product = $this->seedProduct(80000, 10);

        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $order = app(OrderService::class)->createFromCart($user, [
            'shipping_name'    => 'Nguyễn Văn D',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '99 Cách Mạng Tháng 8, TP.HCM',
            'payment_method'   => 'cod',
        ]);

        foreach ([Order::CONFIRMED, Order::PROCESSING, Order::SHIPPING, Order::COMPLETED] as $nextStatus) {
            $this->actingAs($admin)
                ->patchJson(route('admin.orders.status', $order), ['status' => $nextStatus])
                ->assertOk();
        }

        Mail::assertQueued(OrderStatusMail::class, 4);

        // Kiểm tra email hủy bởi khách có ghi rõ lý do
        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $order2 = app(OrderService::class)->createFromCart($user, [
            'shipping_name'    => 'Nguyễn Văn E',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '100 Điện Biên Phủ, TP.HCM',
            'payment_method'   => 'cod',
        ]);

        $this->actingAs($user)
            ->post(route('orders.cancel', $order2->order_code))
            ->assertRedirect(route('orders.show', $order2->order_code));

        Mail::assertQueued(OrderStatusMail::class, function (OrderStatusMail $mail) use ($order2) {
            return $mail->order->id === $order2->id
                && str_contains($mail->render(), 'Khách hàng yêu cầu hủy đơn');
        });
    }

    public function test_cancel_expired_sepay_orders_queues_order_status_mail_with_expiry_reason(): void
    {
        Mail::fake();

        $user = $this->createUser('expired@example.test');
        $product = $this->seedProduct(60000, 5);

        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $order = app(OrderService::class)->createFromCart($user, [
            'shipping_name'    => 'Khách Quá Hạn',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '15 Lê Duẩn, Quận 1, TP.HCM',
            'payment_method'   => 'sepay',
        ]);

        $order->update(['expires_at' => now()->subMinute()]);

        $cancelled = app(OrderService::class)->cancelExpired();
        $this->assertSame(1, $cancelled);
        $this->assertSame(Order::CANCELLED, $order->fresh()->status);

        Mail::assertQueued(OrderStatusMail::class, function (OrderStatusMail $mail) use ($order) {
            return $mail->order->id === $order->id
                && str_contains($mail->render(), 'Đơn hàng quá hạn thanh toán');
        });
    }
}
