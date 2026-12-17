<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email = 'user@example.test', string $role = 'user'): User
    {
        $u = new User([
            'full_name' => $role === 'admin' ? 'Admin' : 'Khách',
            'email'     => $email,
            'password'  => 'Secret@123',
            'phone'     => '0901234567',
        ]);
        $u->role = $role;
        $u->status = 'active';
        $u->save();

        return $u;
    }

    private function makeProduct(string $catStatus = 'active', int $stock = 10): Product
    {
        $cat = Category::create([
            'name'   => 'Danh mục ' . $catStatus,
            'slug'   => 'cat-' . $catStatus . '-' . uniqid(),
            'status' => $catStatus,
        ]);

        return Product::create([
            'category_id' => $cat->id,
            'name'        => 'Bút bi thử nghiệm',
            'slug'        => 'but-bi-' . uniqid(),
            'price'       => 20000,
            'stock'       => $stock,
            'status'      => 'active',
        ]);
    }

    public function test_user_cannot_cancel_order_once_status_moves_to_processing_or_shipping(): void
    {
        Mail::fake();
        $user = $this->makeUser();
        $product = $this->makeProduct();

        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $order = app(OrderService::class)->createFromCart($user, [
            'shipping_name'    => 'Khách A',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '123 Lê Lợi, Q1',
            'payment_method'   => 'cod',
        ]);

        // Giả lập Admin vừa chuyển trạng thái sang processing
        $order->update(['status' => Order::PROCESSING]);

        $this->expectException(DomainException::class);
        app(OrderService::class)->cancel($order, true, 'Hủy trễ', true, [Order::PENDING, Order::CONFIRMED]);
    }

    public function test_user_cancel_route_rejects_shipping_order_and_preserves_stock(): void
    {
        Mail::fake();
        $user = $this->makeUser();
        $product = $this->makeProduct('active', 5);

        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2]);
        $order = app(OrderService::class)->createFromCart($user, [
            'shipping_name'    => 'Khách A',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '123 Lê Lợi, Q1',
            'payment_method'   => 'cod',
        ]);
        $order->update(['status' => Order::SHIPPING]);

        $this->actingAs($user)
            ->post(route('orders.cancel', $order->order_code))
            ->assertSessionHas('error');

        $this->assertSame(Order::SHIPPING, $order->fresh()->status);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_cancel_expired_each_by_id_cancels_all_expired_orders_without_skipping(): void
    {
        Mail::fake();
        $user = $this->makeUser();
        $product = $this->makeProduct('active', 20);

        for ($i = 0; $i < 5; $i++) {
            $order = Order::create([
                'user_id'          => $user->id,
                'order_code'       => 'DHEXP00' . $i,
                'subtotal'         => 20000,
                'discount_amount'  => 0,
                'shipping_fee'     => 30000,
                'total_amount'     => 50000,
                'payment_method'   => 'sepay',
                'payment_status'   => 'pending',
                'status'           => Order::PENDING,
                'shipping_name'    => 'Khách',
                'shipping_phone'   => '0901234567',
                'shipping_address' => '123 ABC',
                'expires_at'       => now()->subMinutes(5),
            ]);
            $order->items()->create([
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'unit_price'   => 20000,
                'quantity'     => 1,
                'subtotal'     => 20000,
            ]);
        }

        $cancelled = app(OrderService::class)->cancelExpired();
        $this->assertSame(5, $cancelled);
        $this->assertSame(5, Order::where('status', Order::CANCELLED)->count());
        $this->assertSame(25, $product->fresh()->stock);
    }

    public function test_admin_cancel_paid_sepay_order_warns_manual_refund(): void
    {
        Mail::fake();
        $admin = $this->makeUser('admin@example.test', 'admin');
        $user = $this->makeUser('buyer@example.test');
        $product = $this->makeProduct('active', 5);

        $order = Order::create([
            'user_id'          => $user->id,
            'order_code'       => 'DHPAID999',
            'subtotal'         => 100000,
            'discount_amount'  => 0,
            'shipping_fee'     => 30000,
            'total_amount'     => 130000,
            'payment_method'   => 'sepay',
            'payment_status'   => 'paid',
            'status'           => Order::CONFIRMED,
            'shipping_name'    => 'Khách',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '123 ABC',
        ]);
        $order->items()->create([
            'product_id'   => $product->id,
            'product_name' => $product->name,
            'unit_price'   => 100000,
            'quantity'     => 1,
            'subtotal'     => 100000,
        ]);
        Payment::create([
            'order_id'       => $order->id,
            'transaction_id' => 'sepay_paid_999',
            'payment_method' => 'sepay',
            'amount'         => 130000,
            'status'         => 'paid',
            'paid_at'        => now(),
        ]);

        $response = $this->actingAs($admin)->patchJson(route('admin.orders.status', $order), [
            'status'        => Order::CANCELLED,
            'cancel_reason' => 'Khách đổi ý sau khi trả tiền',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);
        $this->assertStringContainsString('hoàn tiền thủ công', $response->json('message'));
    }

    public function test_hidden_category_product_is_blocked_from_cart_and_checkout(): void
    {
        $user = $this->makeUser();
        $hiddenProduct = $this->makeProduct('inactive', 10);

        $this->actingAs($user)
            ->postJson(route('cart.add'), ['product_id' => $hiddenProduct->id, 'quantity' => 1])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Nếu đã có trong session trước khi danh mục bị ẩn -> checkout phải chặn
        $activeProduct = $this->makeProduct('active', 10);
        $this->actingAs($user)
            ->postJson(route('cart.add'), ['product_id' => $activeProduct->id, 'quantity' => 1])
            ->assertOk();

        $activeProduct->category->update(['status' => 'inactive']);

        $this->expectException(DomainException::class);
        app(OrderService::class)->createFromCart($user, [
            'shipping_name'    => 'Khách',
            'shipping_phone'   => '0901234567',
            'shipping_address' => '123 Lê Lợi',
            'payment_method'   => 'cod',
        ]);
    }
}
