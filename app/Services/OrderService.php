<?php

namespace App\Services;

use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Tạo / hủy đơn hàng. Nghiệp vụ nhạy cảm nhất -> luôn DB::transaction + khóa dòng.
 * Controller khác (User hủy đơn, Admin hủy đơn) PHẢI gọi cancel() ở đây để hoàn kho + hoàn coupon đồng nhất.
 */
class OrderService
{
    public const SHIPPING_FEE          = 30000;
    public const FREE_SHIP_THRESHOLD   = 300000;
    public const ONLINE_EXPIRE_MINUTES = 15;

    private const METHODS     = ['cod', 'sepay'];
    private const POS_METHODS = ['cash', 'sepay'];

    public function __construct(private CartService $cart, private CouponService $coupons) {}

    /** Miễn phí ship từ 300.000đ (tính trên tiền hàng SAU giảm giá), còn lại 30.000đ. */
    public function shippingFee(int $subtotal): int
    {
        return ($subtotal <= 0 || $subtotal >= self::FREE_SHIP_THRESHOLD) ? 0 : self::SHIPPING_FEE;
    }

    /**
     * Giỏ hàng (session) -> Order + OrderItems.
     * $data: shipping_name, shipping_phone, shipping_address, payment_method, coupon_code?, note?
     * Lỗi nghiệp vụ -> DomainException (controller bắt và báo user).
     */
    public function createFromCart(User $user, array $data): Order
    {
        if (!$user->isActive()) {
            throw new DomainException('Tài khoản của bạn đã bị khóa.');
        }

        $method = $data['payment_method'] ?? null;
        if (!in_array($method, self::METHODS, true)) {
            throw new DomainException('Phương thức thanh toán không hợp lệ.');
        }

        // Chống bấm đúp / mở 2 tab đặt cùng lúc -> tạo 2 đơn trừ kho 2 lần
        $lock = Cache::lock("checkout:{$user->id}", 20);
        if (!$lock->get()) {
            throw new DomainException('Đơn hàng đang được xử lý, vui lòng đợi giây lát.');
        }

        try {
            $order = DB::transaction(fn () => $this->placeOrder($user, $data, $method), 3);

            // Kho đã được giữ chỗ trong đơn nên xóa giỏ ngay (cả COD lẫn SePay).
            // Webhook SePay là server gọi server, không có session của user nên không thể xóa giỏ ở đó.
            $this->cart->clear();

            return $order->load('items');
        } finally {
            $lock->release();
        }
    }

    /**
     * Tạo đơn bán tại quầy (POS) từ danh sách [product_id => quantity].
     * Không dùng session('cart'); tính tiền 100% ở backend; khóa dòng chung chuẩn với đặt hàng online.
     *
     * @param  array<int|string, int|string>  $items
     * @param  array{customer_name?: ?string, customer_phone?: ?string, note?: ?string}  $meta
     */
    public function createPosOrder(User $cashier, array $items, string $method, array $meta = []): Order
    {
        if (!$cashier->isAdmin() || !$cashier->isActive()) {
            throw new DomainException('Tài khoản thu ngân không hợp lệ hoặc đã bị khóa.');
        }

        if (!in_array($method, self::POS_METHODS, true)) {
            throw new DomainException('Phương thức thanh toán tại quầy không hợp lệ.');
        }

        $qtyByProductId = [];
        foreach ($items as $productId => $qty) {
            $id = (int) $productId;
            $q  = (int) $qty;
            if ($id < 1 || $q < 1) {
                continue;
            }
            $qtyByProductId[$id] = ($qtyByProductId[$id] ?? 0) + $q;
        }

        if (empty($qtyByProductId)) {
            throw new DomainException('Đơn tại quầy chưa có sản phẩm nào.');
        }

        $lock = Cache::lock("pos:checkout:{$cashier->id}", 20);
        if (!$lock->get()) {
            throw new DomainException('Đơn hàng tại quầy đang được xử lý, vui lòng đợi giây lát.');
        }

        try {
            $order = DB::transaction(function () use ($cashier, $qtyByProductId, $method, $meta) {
                [$lines, $subtotal] = $this->lockAndPriceLines($qtyByProductId);

                // Coupon tại quầy: không giới hạn theo user_id (vì user_id là thu ngân), vẫn khóa dòng & kiểm max_uses/hạn dùng/đơn tối thiểu
                $coupon   = null;
                $discount = 0;
                $code     = trim((string) ($meta['coupon_code'] ?? ''));
                if ($code !== '') {
                    $result   = $this->coupons->validate($code, $subtotal, $cashier, true, false);
                    $coupon   = $result['coupon'];
                    $discount = $result['discount'];
                }

                $total         = max(0, $subtotal - $discount);
                $isCash        = $method === 'cash';
                $expireMinutes = max(1, (int) config('services.pos.qr_expire_minutes', 10));
                $customerName  = trim((string) ($meta['customer_name'] ?? '')) ?: 'Khách lẻ';
                $customerPhone = trim((string) ($meta['customer_phone'] ?? '')) ?: (string) config('shop.phone', '0900 000 000');
                $note          = isset($meta['note']) && trim((string) $meta['note']) !== '' ? trim((string) $meta['note']) : null;

                $order = $this->persistOrderAndDeductStock([
                    'user_id'          => $cashier->id,
                    'channel'          => Order::CHANNEL_POS,
                    'subtotal'         => $subtotal,
                    'discount_amount'  => $discount,
                    'shipping_fee'     => 0,
                    'total_amount'     => $total,
                    'payment_method'   => $method,
                    'payment_status'   => $isCash ? 'paid' : 'pending',
                    'status'           => $isCash ? Order::COMPLETED : Order::PENDING,
                    'shipping_name'    => mb_substr($customerName, 0, 100),
                    'shipping_phone'   => mb_substr($customerPhone, 0, 20),
                    'shipping_address' => 'Mua trực tiếp tại cửa hàng',
                    'note'             => $note,
                    'expires_at'       => $isCash ? null : now()->addMinutes($expireMinutes),
                ], $lines);

                if ($coupon) {
                    OrderCoupon::create([
                        'order_id'        => $order->id,
                        'coupon_id'       => $coupon->id,
                        'coupon_code'     => $coupon->code,
                        'discount_amount' => $discount,
                    ]);
                    $this->coupons->consume($coupon);
                }

                if ($isCash) {
                    Payment::create([
                        'order_id'       => $order->id,
                        'payment_method' => 'cash',
                        'amount'         => $total,
                        'status'         => 'paid',
                        'paid_at'        => now(),
                    ]);
                }

                return $order;
            }, 3);

            return $order->load('items', 'payments', 'coupon');
        } finally {
            $lock->release();
        }
    }

    /**
     * Hủy đơn: hoàn kho + hoàn lượt coupon + đóng payment pending.
     * @param bool        $unpaidOnly      true => từ chối nếu đơn đã thanh toán online (dùng cho user hủy / hết hạn)
     * @param string|null $reason          Lý do hủy hiển thị trong email thông báo
     * @param bool        $notify          Có gửi OrderStatusMail sau khi commit hay không
     * @param array|null  $allowedStatuses Danh sách trạng thái cho phép hủy (kiểm sau lockForUpdate chống race condition)
     */
    public function cancel(
        Order $order,
        bool $unpaidOnly = false,
        ?string $reason = null,
        bool $notify = true,
        ?array $allowedStatuses = null
    ): Order {
        $lockedOrder = DB::transaction(function () use ($order, $unpaidOnly, $reason, $notify, $allowedStatuses) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($allowedStatuses !== null && !in_array($locked->status, $allowedStatuses, true)) {
                throw new DomainException('Đơn hàng đã được xử lý, không thể tự hủy ở trạng thái hiện tại.');
            }
            if (!$locked->canChangeTo(Order::CANCELLED)) {
                throw new DomainException('Đơn hàng không thể hủy ở trạng thái hiện tại.');
            }
            if ($unpaidOnly && $locked->payment_status === 'paid') {
                throw new DomainException('Đơn hàng đã thanh toán, không thể tự hủy. Vui lòng liên hệ cửa hàng.');
            }

            foreach ($locked->items()->orderBy('product_id')->get() as $item) {
                Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->quantity);
            }

            if ($oc = $locked->coupon) {
                $this->coupons->release($oc->coupon_id);
            }

            $locked->payments()->where('status', 'pending')->update(['status' => 'cancelled']);

            $locked->update([
                'status'         => Order::CANCELLED,
                'cancelled_at'   => now(),
                'payment_status' => ($locked->payment_method === 'sepay' && $locked->payment_status === 'pending')
                    ? 'failed' : $locked->payment_status,
            ]);

            if ($notify) {
                $orderId = $locked->id;
                DB::afterCommit(function () use ($orderId, $reason) {
                    $fresh = Order::with('user', 'items', 'coupon')->find($orderId);
                    $email = $fresh?->user?->email;
                    if (!$email) {
                        return;
                    }
                    try {
                        Mail::to($email)->queue(new OrderStatusMail($fresh, $reason));
                    } catch (Throwable $e) {
                        Log::error('Không thể gửi email hủy đơn hàng', [
                            'order_code' => $fresh->order_code,
                            'error'      => $e->getMessage(),
                        ]);
                    }
                });
            }

            return $locked;
        }, 3);

        return $lockedOrder->refresh();
    }

    /** Hủy các đơn chuyển khoản online (SePay) quá hạn thanh toán (gọi từ lệnh orders:cancel-expired). Trả về số đơn đã hủy. */
    public function cancelExpired(): int
    {
        $count = 0;

        Order::where('payment_method', 'sepay')
            ->where('payment_status', 'pending')
            ->where('status', Order::PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->eachById(function (Order $order) use (&$count) {
                try {
                    $this->cancel($order, true, 'Đơn hàng quá hạn thanh toán', !$order->isPos());
                    $count++;
                } catch (DomainException) {
                    // vừa được thanh toán / đổi trạng thái -> bỏ qua
                }
            });

        return $count;
    }

    /** Đưa lại các sản phẩm của đơn vào giỏ (khi tạo QR thanh toán lỗi). */
    public function restoreCart(Order $order): void
    {
        foreach ($order->items as $item) {
            try {
                $this->cart->add($item->product_id, $item->quantity);
            } catch (DomainException) {
                // sản phẩm hết hàng / ngừng bán -> bỏ qua dòng đó
            }
        }
    }

    /* ---------------- nội bộ ---------------- */

    private function placeOrder(User $user, array $data, string $method): Order
    {
        $cart = $this->cart->raw();
        if (empty($cart)) {
            throw new DomainException('Giỏ hàng đang trống.');
        }

        [$lines, $subtotal] = $this->lockAndPriceLines($cart);

        // Coupon: validate lại + khóa dòng ngay trong transaction
        $coupon = null;
        $discount = 0;
        $code = trim((string) ($data['coupon_code'] ?? ''));
        if ($code !== '') {
            $result = $this->coupons->validate($code, $subtotal, $user, true);
            $coupon = $result['coupon'];
            $discount = $result['discount'];
        }

        $shipping = $this->shippingFee($subtotal - $discount);
        $total = $subtotal - $discount + $shipping;

        $order = $this->persistOrderAndDeductStock([
            'user_id'          => $user->id,
            'channel'          => Order::CHANNEL_ONLINE,
            'subtotal'         => $subtotal,
            'discount_amount'  => $discount,
            'shipping_fee'     => $shipping,
            'total_amount'     => $total,
            'payment_method'   => $method,
            'payment_status'   => 'pending',
            'status'           => Order::PENDING,
            'shipping_name'    => trim($data['shipping_name']),
            'shipping_phone'   => trim($data['shipping_phone']),
            'shipping_address' => trim($data['shipping_address']),
            'note'             => isset($data['note']) ? trim($data['note']) : null,
            'expires_at'       => $method === 'sepay' ? now()->addMinutes(self::ONLINE_EXPIRE_MINUTES) : null,
        ], $lines);

        if ($coupon) {
            OrderCoupon::create([
                'order_id'        => $order->id,
                'coupon_id'       => $coupon->id,
                'coupon_code'     => $coupon->code,
                'discount_amount' => $discount,
            ]);
            $this->coupons->consume($coupon);
        }

        return $order;
    }

    /**
     * Khóa sản phẩm theo ID tăng dần chống deadlock, kiểm tra tồn kho và tính giá từ DB.
     *
     * @param  array<int|string, int|string>  $qtyByProductId
     * @return array{0: array<int, array{product: Product, qty: int, unit: int, line: int}>, 1: int}
     */
    private function lockAndPriceLines(array $qtyByProductId): array
    {
        $ids = array_values(array_unique(array_map('intval', array_keys($qtyByProductId))));
        sort($ids);
        $products = Product::available()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $lines = [];
        $subtotal = 0;

        foreach ($qtyByProductId as $id => $qty) {
            $qty = (int) $qty;
            $product = $products->get((int) $id);

            if (!$product) {
                throw new DomainException('Có sản phẩm đã ngừng bán hoặc thuộc danh mục đang ẩn, vui lòng kiểm tra lại.');
            }
            if ($qty < 1) {
                continue;
            }
            if ($product->stock < $qty) {
                throw new DomainException("Sản phẩm \"{$product->name}\" chỉ còn {$product->stock} trong kho.");
            }

            $unit = $product->final_price;              // GIÁ LẤY TỪ DB, không từ client
            $lines[] = ['product' => $product, 'qty' => $qty, 'unit' => $unit, 'line' => $unit * $qty];
            $subtotal += $unit * $qty;
        }

        if (!$lines) {
            throw new DomainException('Danh sách sản phẩm đang trống.');
        }

        return [$lines, $subtotal];
    }

    /**
     * Tạo Order + snapshot OrderItems + trừ kho có điều kiện (chống âm kho).
     *
     * @param  array<string, mixed>  $orderAttrs
     * @param  array<int, array{product: Product, qty: int, unit: int, line: int}>  $lines
     */
    private function persistOrderAndDeductStock(array $orderAttrs, array $lines): Order
    {
        do {
            $orderCode = Order::generateCode();
        } while (Order::where('order_code', $orderCode)->exists());

        $order = Order::create(array_merge($orderAttrs, ['order_code' => $orderCode]));

        foreach ($lines as $l) {
            OrderItem::create([
                'order_id'     => $order->id,
                'product_id'   => $l['product']->id,
                'product_name' => $l['product']->name,   // SNAPSHOT tên
                'unit_price'   => $l['unit'],            // SNAPSHOT giá tại thời điểm mua
                'quantity'     => $l['qty'],
                'subtotal'     => $l['line'],
            ]);

            // Trừ kho có điều kiện: 0 dòng bị ảnh hưởng => hết hàng
            $affected = Product::whereKey($l['product']->id)
                ->where('stock', '>=', $l['qty'])
                ->decrement('stock', $l['qty']);

            if ($affected === 0) {
                throw new DomainException("Sản phẩm \"{$l['product']->name}\" vừa hết hàng.");
            }
        }

        return $order;
    }
}
