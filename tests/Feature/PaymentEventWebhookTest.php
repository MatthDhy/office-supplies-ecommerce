<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\PaymentEvent;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentEventWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function configureSepay(): void
    {
        config([
            'services.sepay.bank_code'       => 'MBBank',
            'services.sepay.account_number'  => '0123456789',
            'services.sepay.account_name'    => 'PAPER CLUB',
            'services.sepay.webhook_api_key' => 'test-secret-key',
            'services.sepay.code_prefix'     => 'DH',
        ]);
    }

    private function makeOrder(): array
    {
        $user = new User([
            'full_name' => 'Khách SePay',
            'email'     => 'sepay@example.test',
            'password'  => 'Secret@123',
            'phone'     => '0901234567',
        ]);
        $user->role = 'user';
        $user->status = 'active';
        $user->save();

        $cat = Category::create(['name' => 'Bút', 'slug' => 'but', 'status' => 'active']);
        $prod = Product::create([
            'category_id' => $cat->id,
            'name'        => 'Bút test',
            'slug'        => 'but-test',
            'price'       => 100000,
            'stock'       => 10,
            'status'      => 'active',
        ]);

        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $prod->id, 'quantity' => 1]);
        $order = app(OrderService::class)->createFromCart($user, [
            'shipping_name'    => 'Khách SePay',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '123 Lê Lợi',
            'payment_method'   => 'sepay',
        ]);
        app(PaymentService::class)->createSepayPayment($order);

        return [$user, $order];
    }

    public function test_records_payment_events_for_mismatch_processed_duplicate_and_unmatched(): void
    {
        Mail::fake();
        $this->configureSepay();
        [$user, $order] = $this->makeOrder();

        $headers = ['Authorization' => 'Apikey test-secret-key'];

        // 1. Chuyển thiếu tiền -> amount_mismatch (đơn vẫn pending)
        $this->withHeaders($headers)->postJson(route('payment.webhook'), [
            'id'             => 1001,
            'transferType'   => 'in',
            'accountNumber'  => '0123456789',
            'transferAmount' => 50000,
            'code'           => $order->order_code,
        ])->assertOk();
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertDatabaseHas('payment_events', [
            'sepay_id' => '1001',
            'status'   => PaymentEvent::STATUS_AMOUNT_MISMATCH,
        ]);

        // 2. Chuyển đúng tiền -> processed (đơn paid + confirmed)
        $this->withHeaders($headers)->postJson(route('payment.webhook'), [
            'id'             => 1002,
            'transferType'   => 'in',
            'accountNumber'  => '0123456789',
            'transferAmount' => $order->total_amount,
            'code'           => $order->order_code,
        ])->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseHas('payment_events', [
            'sepay_id' => '1002',
            'status'   => PaymentEvent::STATUS_PROCESSED,
        ]);

        // 3. Khách chuyển thêm lần 2 (sepay_id MỚI) -> already_paid
        $this->withHeaders($headers)->postJson(route('payment.webhook'), [
            'id'             => 1003,
            'transferType'   => 'in',
            'accountNumber'  => '0123456789',
            'transferAmount' => $order->total_amount,
            'code'           => $order->order_code,
        ])->assertOk();
        $this->assertDatabaseHas('payment_events', [
            'sepay_id' => '1003',
            'status'   => PaymentEvent::STATUS_ALREADY_PAID,
        ]);

        // 4. Chuyển không ghi mã đơn -> unmatched
        $this->withHeaders($headers)->postJson(route('payment.webhook'), [
            'id'             => 1004,
            'transferType'   => 'in',
            'accountNumber'  => '0123456789',
            'transferAmount' => 99000,
            'content'        => 'Chuyen tien mua do',
        ])->assertOk();
        $this->assertDatabaseHas('payment_events', [
            'sepay_id' => '1004',
            'status'   => PaymentEvent::STATUS_UNMATCHED,
        ]);

        // 5. Trang admin/payment-events hiển thị cho Admin, chặn User thường
        $admin = new User([
            'full_name' => 'Admin',
            'email'     => 'admin@example.test',
            'password'  => 'Admin@123',
            'phone'     => '0900000000',
        ]);
        $admin->role = 'admin';
        $admin->status = 'active';
        $admin->save();

        $this->actingAs($user)->get(route('admin.payment-events.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.payment-events.index', ['only_anomalies' => 1]))
            ->assertOk()
            ->assertSee('1001')
            ->assertSee('1003')
            ->assertSee('1004');
    }
}
