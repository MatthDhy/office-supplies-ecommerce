<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Seeder;

/**
 * Seeder dữ liệu nghiệp vụ đa kịch bản (đơn 12 tháng, payment_events, reviews, wishlist).
 * Idempotent 100%: dùng mã đơn cố định DHDEMO001..DHDEMO032 và sepay_id cố định.
 */
class DemoOrderAndReviewSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('role', 'user')->where('status', 'active')->orderBy('id')->get();
        $products = Product::available()->where('stock', '>', 0)->orderBy('id')->get();

        if ($users->isEmpty() || $products->count() < 6) {
            return;
        }

        $coupon10 = Coupon::where('code', 'CHAOBAN10')->first();
        $coupon30 = Coupon::where('code', 'GIAM30K')->first();

        // 32 đơn hàng phân bổ 12 tháng gần nhất để Chart.js và Top 5 hiển thị đẹp ngay
        $specs = [
            // 24 đơn completed rải đều 12 tháng (2 đơn / tháng)
            ['DHDEMO001', 11, 'cod',   'paid',    Order::COMPLETED, 0, [0, 3],     null],
            ['DHDEMO002', 11, 'sepay', 'paid',    Order::COMPLETED, 1, [4, 7, 10], 'CHAOBAN10'],
            ['DHDEMO003', 10, 'cod',   'paid',    Order::COMPLETED, 2, [1, 8],     null],
            ['DHDEMO004', 10, 'sepay', 'paid',    Order::COMPLETED, 0, [5, 11],    'GIAM30K'],
            ['DHDEMO005',  9, 'cod',   'paid',    Order::COMPLETED, 3, [2, 6, 9],  null],
            ['DHDEMO006',  9, 'sepay', 'paid',    Order::COMPLETED, 1, [12, 14],   null],
            ['DHDEMO007',  8, 'cod',   'paid',    Order::COMPLETED, 4, [3, 13],    'CHAOBAN10'],
            ['DHDEMO008',  8, 'sepay', 'paid',    Order::COMPLETED, 0, [0, 15, 16],null],
            ['DHDEMO009',  7, 'cod',   'paid',    Order::COMPLETED, 2, [17, 18],   null],
            ['DHDEMO010',  7, 'sepay', 'paid',    Order::COMPLETED, 3, [4, 19],    'GIAM30K'],
            ['DHDEMO011',  6, 'cod',   'paid',    Order::COMPLETED, 1, [20, 21],   null],
            ['DHDEMO012',  6, 'sepay', 'paid',    Order::COMPLETED, 5, [0, 1, 2],  null],
            ['DHDEMO013',  5, 'cod',   'paid',    Order::COMPLETED, 0, [6, 10],    'CHAOBAN10'],
            ['DHDEMO014',  5, 'sepay', 'paid',    Order::COMPLETED, 2, [11, 22],   null],
            ['DHDEMO015',  4, 'cod',   'paid',    Order::COMPLETED, 4, [7, 14],    null],
            ['DHDEMO016',  4, 'sepay', 'paid',    Order::COMPLETED, 1, [15, 23],   'GIAM30K'],
            ['DHDEMO017',  3, 'cod',   'paid',    Order::COMPLETED, 3, [0, 8, 12], null],
            ['DHDEMO018',  3, 'sepay', 'paid',    Order::COMPLETED, 0, [13, 19],   null],
            ['DHDEMO019',  2, 'cod',   'paid',    Order::COMPLETED, 2, [4, 24],    'CHAOBAN10'],
            ['DHDEMO020',  2, 'sepay', 'paid',    Order::COMPLETED, 5, [16, 20],   null],
            ['DHDEMO021',  1, 'cod',   'paid',    Order::COMPLETED, 1, [1, 9, 25], null],
            ['DHDEMO022',  1, 'sepay', 'paid',    Order::COMPLETED, 0, [10, 18],   'GIAM30K'],
            ['DHDEMO023',  0, 'cod',   'paid',    Order::COMPLETED, 3, [0, 5, 11], null],
            ['DHDEMO024',  0, 'sepay', 'paid',    Order::COMPLETED, 1, [2, 14, 21],null],

            // Các trạng thái đang vận hành hiện tại
            ['DHDEMO025',  0, 'sepay', 'paid',    Order::SHIPPING,   0, [4, 7],    null],
            ['DHDEMO026',  0, 'cod',   'pending', Order::PROCESSING, 2, [8, 13],   null],
            ['DHDEMO027',  0, 'sepay', 'paid',    Order::CONFIRMED,  1, [15, 22],  null],
            ['DHDEMO028',  0, 'cod',   'pending', Order::PENDING,    0, [0, 3],    null],

            // Case đặc biệt 1: Đơn SePay đã hủy nhưng tiền về muộn -> hiển thị cảnh báo "Cần hoàn tiền"
            ['DHDEMO029',  0, 'sepay', 'paid',    Order::CANCELLED,  1, [12, 17],  null],
            // Case đặc biệt 2: Đơn SePay chờ thanh toán đã quá hạn 15 phút (để test orders:cancel-expired)
            ['DHDEMO030',  0, 'sepay', 'pending', Order::PENDING,    2, [6, 9],    null],
            // Case hủy bình thường (COD & SePay hết hạn)
            ['DHDEMO031',  1, 'cod',   'pending', Order::CANCELLED,  4, [1, 4],    null],
            ['DHDEMO032',  1, 'sepay', 'failed',  Order::CANCELLED,  3, [7, 11],   null],
        ];

        $completedOrders = [];

        foreach ($specs as $idx => [$code, $monthsAgo, $method, $payStatus, $status, $userIdx, $prodIndexes, $couponCode]) {
            $existing = Order::where('order_code', $code)->first();
            if ($existing) {
                if ($existing->status === Order::COMPLETED) {
                    $completedOrders[] = $existing->load('items', 'user');
                }
                continue;
            }

            $user = $users[$userIdx % $users->count()];
            $createdAt = now()->subMonths($monthsAgo)->setDay(min(25, 3 + ($idx % 20)))->setHour(9 + ($idx % 10));

            $lines = [];
            $subtotal = 0;
            foreach ($prodIndexes as $k => $pIdx) {
                $p = $products[$pIdx % $products->count()];
                $qty = ($k % 2) + 1;
                $unit = $p->final_price;
                $line = $unit * $qty;
                $lines[] = ['product' => $p, 'qty' => $qty, 'unit' => $unit, 'line' => $line];
                $subtotal += $line;
            }

            $discount = 0;
            $couponModel = null;
            if ($couponCode === 'CHAOBAN10' && $coupon10) {
                $discount = min(30000, (int) floor($subtotal * 0.1));
                $couponModel = $coupon10;
            } elseif ($couponCode === 'GIAM30K' && $coupon30 && $subtotal >= 200000) {
                $discount = 30000;
                $couponModel = $coupon30;
            }

            $shipping = ($subtotal - $discount >= OrderService::FREE_SHIP_THRESHOLD) ? 0 : OrderService::SHIPPING_FEE;
            $total = $subtotal - $discount + $shipping;

            $order = new Order([
                'user_id'          => $user->id,
                'order_code'       => $code,
                'subtotal'         => $subtotal,
                'discount_amount'  => $discount,
                'shipping_fee'     => $shipping,
                'total_amount'     => $total,
                'payment_method'   => $method,
                'payment_status'   => $payStatus,
                'status'           => $status,
                'shipping_name'    => $user->full_name,
                'shipping_phone'   => $user->phone ?: '0901234567',
                'shipping_address' => '123 Đường Mẫu, Quận 1, TP.HCM',
                'note'             => $idx % 4 === 0 ? 'Giao giờ hành chính giúp mình.' : null,
                'expires_at'       => $code === 'DHDEMO030' ? now()->subMinutes(10) : ($method === 'sepay' && $payStatus === 'pending' ? now()->addMinutes(12) : null),
                'cancelled_at'     => $status === Order::CANCELLED ? $createdAt->copy()->addHours(2) : null,
            ]);
            $order->created_at = $createdAt;
            $order->updated_at = $createdAt;
            $order->save();

            foreach ($lines as $l) {
                OrderItem::create([
                    'order_id'     => $order->id,
                    'product_id'   => $l['product']->id,
                    'product_name' => $l['product']->name,
                    'unit_price'   => $l['unit'],
                    'quantity'     => $l['qty'],
                    'subtotal'     => $l['line'],
                ]);
            }

            if ($couponModel && $discount > 0) {
                OrderCoupon::create([
                    'order_id'        => $order->id,
                    'coupon_id'       => $couponModel->id,
                    'coupon_code'     => $couponModel->code,
                    'discount_amount' => $discount,
                ]);
            }

            if ($method === 'sepay') {
                Payment::create([
                    'order_id'       => $order->id,
                    'transaction_id' => $payStatus === 'paid' ? 'sepay_demo_' . $code : null,
                    'payment_method' => 'sepay',
                    'amount'         => $total,
                    'status'         => $payStatus === 'paid' ? 'paid' : ($status === Order::CANCELLED ? 'cancelled' : 'pending'),
                    'payment_url'    => "https://qr.sepay.vn/img?des={$code}&amount={$total}",
                    'paid_at'        => $payStatus === 'paid' ? $createdAt->copy()->addMinutes(3) : null,
                ]);
            }

            if ($status === Order::COMPLETED) {
                $completedOrders[] = $order->load('items', 'user');
            }
        }

        // 6 bản ghi PaymentEvent đủ mọi kịch bản để Admin xem trang Đối soát SePay ngay
        $demoOrder24 = Order::where('order_code', 'DHDEMO024')->first();
        $demoOrder25 = Order::where('order_code', 'DHDEMO025')->first();
        $demoOrder29 = Order::where('order_code', 'DHDEMO029')->first();

        $events = [
            [
                'sepay_id'        => 'DEMO_EV_01',
                'order_id'        => $demoOrder24?->id,
                'order_code'      => 'DHDEMO024',
                'transaction_id'  => 'sepay_DEMO_EV_01',
                'transfer_type'   => 'in',
                'amount'          => $demoOrder24?->total_amount ?? 150000,
                'expected_amount' => $demoOrder24?->total_amount ?? 150000,
                'account_number'  => '0123456789',
                'content'         => 'MBVCB DHDEMO024',
                'status'          => PaymentEvent::STATUS_PROCESSED,
                'note'            => 'Xác nhận thanh toán tự động thành công.',
            ],
            [
                'sepay_id'        => 'DEMO_EV_02',
                'order_id'        => $demoOrder25?->id,
                'order_code'      => 'DHDEMO025',
                'transaction_id'  => 'sepay_DEMO_EV_02',
                'transfer_type'   => 'in',
                'amount'          => max(1000, ($demoOrder25?->total_amount ?? 100000) - 10000),
                'expected_amount' => $demoOrder25?->total_amount ?? 100000,
                'account_number'  => '0123456789',
                'content'         => 'DHDEMO025 chuyen thieu 10k',
                'status'          => PaymentEvent::STATUS_AMOUNT_MISMATCH,
                'note'            => 'Số tiền chuyển không khớp số tiền đơn hàng.',
            ],
            [
                'sepay_id'        => 'DEMO_EV_03',
                'order_id'        => $demoOrder25?->id,
                'order_code'      => 'DHDEMO025',
                'transaction_id'  => 'sepay_DEMO_EV_03',
                'transfer_type'   => 'in',
                'amount'          => $demoOrder25?->total_amount ?? 100000,
                'expected_amount' => $demoOrder25?->total_amount ?? 100000,
                'account_number'  => '0123456789',
                'content'         => 'DHDEMO025 chuyen lai lan 2',
                'status'          => PaymentEvent::STATUS_ALREADY_PAID,
                'note'            => 'Đơn đã thanh toán trước đó nhưng nhận thêm giao dịch mới — cần đối soát hoàn tiền trùng.',
            ],
            [
                'sepay_id'        => 'DEMO_EV_04',
                'order_id'        => $demoOrder29?->id,
                'order_code'      => 'DHDEMO029',
                'transaction_id'  => 'sepay_DEMO_EV_04',
                'transfer_type'   => 'in',
                'amount'          => $demoOrder29?->total_amount ?? 120000,
                'expected_amount' => $demoOrder29?->total_amount ?? 120000,
                'account_number'  => '0123456789',
                'content'         => 'Thanh toan tre DHDEMO029',
                'status'          => PaymentEvent::STATUS_LATE_PAYMENT,
                'note'            => 'Khách chuyển khoản sau khi đơn đã hủy/hết hạn — cần hoàn tiền thủ công.',
            ],
            [
                'sepay_id'        => 'DEMO_EV_05',
                'order_id'        => null,
                'order_code'      => null,
                'transaction_id'  => 'sepay_DEMO_EV_05',
                'transfer_type'   => 'in',
                'amount'          => 85000,
                'expected_amount' => null,
                'account_number'  => '0123456789',
                'content'         => 'Chuyen tien mua but vo khong ghi ma don',
                'status'          => PaymentEvent::STATUS_UNMATCHED,
                'note'            => 'Nội dung chuyển khoản không chứa mã đơn hợp lệ.',
            ],
            [
                'sepay_id'        => 'DEMO_EV_06',
                'order_id'        => null,
                'order_code'      => null,
                'transaction_id'  => 'sepay_DEMO_EV_06',
                'transfer_type'   => 'out',
                'amount'          => 250000,
                'expected_amount' => null,
                'account_number'  => '0123456789',
                'content'         => 'Rut tien nha cung cap',
                'status'          => PaymentEvent::STATUS_IGNORED,
                'note'            => 'Bỏ qua giao dịch không phải tiền vào (transferType=out).',
            ],
        ];

        foreach ($events as $ev) {
            PaymentEvent::firstOrCreate(['sepay_id' => $ev['sepay_id']], $ev);
        }

        // 22 đánh giá thật gắn vào các đơn completed
        $comments = [
            [5, 'Sản phẩm đóng gói cẩn thận, mực viết rất êm và đều nét. Sẽ ủng hộ shop tiếp!'],
            [5, 'Chất lượng đúng như mô tả, giao hàng nhanh hơn dự kiến.'],
            [4, 'Hàng đẹp, màu pastel dịu mắt, giá hợp lý cho sinh viên.'],
            [5, 'Giấy dày dặn không bị thấm mực mặt sau, rất hài lòng.'],
            [4, 'Sản phẩm ổn trong tầm giá, đóng gói chống sốc kỹ.'],
            [3, 'Dùng khá ổn, tuy nhiên giao hơi chậm 1 ngày so với dự kiến.'],
        ];

        $reviewCount = Review::count();
        foreach ($completedOrders as $oIdx => $ord) {
            foreach ($ord->items as $iIdx => $item) {
                if ($reviewCount >= 22) {
                    break 2;
                }
                if (!$item->product_id) {
                    continue;
                }
                [$rating, $text] = $comments[($oIdx + $iIdx) % count($comments)];
                $rev = Review::firstOrCreate(
                    ['user_id' => $ord->user_id, 'product_id' => $item->product_id],
                    [
                        'order_id' => $ord->id,
                        'rating'   => $rating,
                        'comment'  => $text,
                        'status'   => ($reviewCount % 10 === 9) ? 'hidden' : 'visible',
                    ]
                );
                if ($rev->wasRecentlyCreated) {
                    $reviewCount++;
                }
            }
        }

        // Wishlist mẫu cho user1@shop.test để kiểm chứng ngay icon tim đặc
        $user1 = User::where('email', 'user1@shop.test')->first();
        if ($user1) {
            $wishIds = $products->take(4)->pluck('id')->mapWithKeys(fn ($id) => [$id => ['created_at' => now()]])->all();
            $user1->wishlistProducts()->syncWithoutDetaching($wishIds);
        }
    }
}
