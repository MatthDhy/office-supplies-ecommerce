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
 * Idempotent 100%: dùng mã đơn cố định DH2601001..DH2601032 và sepay_id cố định.
 */
class OrderAndReviewSeeder extends Seeder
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

        $fallbackAddresses = [
            '123 Lê Lợi, Quận 1, TP.HCM',
            '88 Hai Bà Trưng, Quận 1, TP.HCM',
            '19 Võ Văn Tần, Quận 3, TP.HCM',
            '56 Phan Xích Long, Phú Nhuận, TP.HCM',
        ];

        // 32 đơn hàng phân bổ 12 tháng gần nhất để Chart.js và Top 5 hiển thị đẹp ngay
        $specs = [
            // 24 đơn completed rải đều 12 tháng (2 đơn / tháng)
            ['DH2601001', 11, 'cod',   'paid',    Order::COMPLETED, 0, [0, 3],     null],
            ['DH2601002', 11, 'sepay', 'paid',    Order::COMPLETED, 1, [4, 7, 10], 'CHAOBAN10'],
            ['DH2601003', 10, 'cod',   'paid',    Order::COMPLETED, 2, [1, 8],     null],
            ['DH2601004', 10, 'sepay', 'paid',    Order::COMPLETED, 0, [5, 11],    'GIAM30K'],
            ['DH2601005',  9, 'cod',   'paid',    Order::COMPLETED, 3, [2, 6, 9],  null],
            ['DH2601006',  9, 'sepay', 'paid',    Order::COMPLETED, 1, [12, 14],   null],
            ['DH2601007',  8, 'cod',   'paid',    Order::COMPLETED, 4, [3, 13],    'CHAOBAN10'],
            ['DH2601008',  8, 'sepay', 'paid',    Order::COMPLETED, 0, [0, 15, 16],null],
            ['DH2601009',  7, 'cod',   'paid',    Order::COMPLETED, 2, [17, 18],   null],
            ['DH2601010',  7, 'sepay', 'paid',    Order::COMPLETED, 3, [4, 19],    'GIAM30K'],
            ['DH2601011',  6, 'cod',   'paid',    Order::COMPLETED, 1, [20, 21],   null],
            ['DH2601012',  6, 'sepay', 'paid',    Order::COMPLETED, 5, [0, 1, 2],  null],
            ['DH2601013',  5, 'cod',   'paid',    Order::COMPLETED, 0, [6, 10],    'CHAOBAN10'],
            ['DH2601014',  5, 'sepay', 'paid',    Order::COMPLETED, 2, [11, 22],   null],
            ['DH2601015',  4, 'cod',   'paid',    Order::COMPLETED, 4, [7, 14],    null],
            ['DH2601016',  4, 'sepay', 'paid',    Order::COMPLETED, 1, [15, 23],   'GIAM30K'],
            ['DH2601017',  3, 'cod',   'paid',    Order::COMPLETED, 3, [0, 8, 12], null],
            ['DH2601018',  3, 'sepay', 'paid',    Order::COMPLETED, 0, [13, 19],   null],
            ['DH2601019',  2, 'cod',   'paid',    Order::COMPLETED, 2, [4, 24],    'CHAOBAN10'],
            ['DH2601020',  2, 'sepay', 'paid',    Order::COMPLETED, 5, [16, 20],   null],
            ['DH2601021',  1, 'cod',   'paid',    Order::COMPLETED, 1, [1, 9, 25], null],
            ['DH2601022',  1, 'sepay', 'paid',    Order::COMPLETED, 0, [10, 18],   'GIAM30K'],
            ['DH2601023',  0, 'cod',   'paid',    Order::COMPLETED, 3, [0, 5, 11], null],
            ['DH2601024',  0, 'sepay', 'paid',    Order::COMPLETED, 1, [2, 14, 21],null],

            // Các trạng thái đang vận hành hiện tại
            ['DH2601025',  0, 'sepay', 'paid',    Order::SHIPPING,   0, [4, 7],    null],
            ['DH2601026',  0, 'cod',   'pending', Order::PROCESSING, 2, [8, 13],   null],
            ['DH2601027',  0, 'sepay', 'paid',    Order::CONFIRMED,  1, [15, 22],  null],
            ['DH2601028',  0, 'cod',   'pending', Order::PENDING,    0, [0, 3],    null],

            // Case đặc biệt 1: Đơn SePay đã hủy nhưng tiền về muộn -> hiển thị cảnh báo "Cần hoàn tiền"
            ['DH2601029',  0, 'sepay', 'paid',    Order::CANCELLED,  1, [12, 17],  null],
            // Case đặc biệt 2: Đơn SePay chờ thanh toán đã quá hạn 15 phút
            ['DH2601030',  0, 'sepay', 'pending', Order::PENDING,    2, [6, 9],    null],
            // Case hủy bình thường (COD & SePay hết hạn)
            ['DH2601031',  1, 'cod',   'pending', Order::CANCELLED,  4, [1, 4],    null],
            ['DH2601032',  1, 'sepay', 'failed',  Order::CANCELLED,  3, [7, 11],   null],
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
            $shippingAddress = $user->addresses()->orderByDesc('is_default')->value('address')
                ?: $fallbackAddresses[$userIdx % count($fallbackAddresses)];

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
                'shipping_address' => $shippingAddress,
                'note'             => $idx % 4 === 0 ? 'Giao giờ hành chính giúp mình.' : null,
                'expires_at'       => $code === 'DH2601030' ? now()->subMinutes(10) : ($method === 'sepay' && $payStatus === 'pending' ? now()->addMinutes(12) : null),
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
                    'transaction_id' => $payStatus === 'paid' ? 'SEPAY_' . $code : null,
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
        $order24 = Order::where('order_code', 'DH2601024')->first();
        $order25 = Order::where('order_code', 'DH2601025')->first();
        $order29 = Order::where('order_code', 'DH2601029')->first();

        $events = [
            [
                'sepay_id'        => 'SP2601001',
                'order_id'        => $order24?->id,
                'order_code'      => 'DH2601024',
                'transaction_id'  => 'FT2601001',
                'transfer_type'   => 'in',
                'amount'          => $order24?->total_amount ?? 150000,
                'expected_amount' => $order24?->total_amount ?? 150000,
                'account_number'  => '0123456789',
                'content'         => 'MBVCB DH2601024',
                'status'          => PaymentEvent::STATUS_PROCESSED,
                'note'            => 'Xác nhận thanh toán tự động thành công.',
            ],
            [
                'sepay_id'        => 'SP2601002',
                'order_id'        => $order25?->id,
                'order_code'      => 'DH2601025',
                'transaction_id'  => 'FT2601002',
                'transfer_type'   => 'in',
                'amount'          => max(1000, ($order25?->total_amount ?? 100000) - 10000),
                'expected_amount' => $order25?->total_amount ?? 100000,
                'account_number'  => '0123456789',
                'content'         => 'DH2601025 chuyen thieu 10k',
                'status'          => PaymentEvent::STATUS_AMOUNT_MISMATCH,
                'note'            => 'Số tiền chuyển không khớp số tiền đơn hàng.',
            ],
            [
                'sepay_id'        => 'SP2601003',
                'order_id'        => $order25?->id,
                'order_code'      => 'DH2601025',
                'transaction_id'  => 'FT2601003',
                'transfer_type'   => 'in',
                'amount'          => $order25?->total_amount ?? 100000,
                'expected_amount' => $order25?->total_amount ?? 100000,
                'account_number'  => '0123456789',
                'content'         => 'DH2601025 chuyen lai lan 2',
                'status'          => PaymentEvent::STATUS_ALREADY_PAID,
                'note'            => 'Đơn đã thanh toán trước đó nhưng nhận thêm giao dịch mới — cần đối soát hoàn tiền trùng.',
            ],
            [
                'sepay_id'        => 'SP2601004',
                'order_id'        => $order29?->id,
                'order_code'      => 'DH2601029',
                'transaction_id'  => 'FT2601004',
                'transfer_type'   => 'in',
                'amount'          => $order29?->total_amount ?? 120000,
                'expected_amount' => $order29?->total_amount ?? 120000,
                'account_number'  => '0123456789',
                'content'         => 'Thanh toan tre DH2601029',
                'status'          => PaymentEvent::STATUS_LATE_PAYMENT,
                'note'            => 'Khách chuyển khoản sau khi đơn đã hủy/hết hạn — cần hoàn tiền thủ công.',
            ],
            [
                'sepay_id'        => 'SP2601005',
                'order_id'        => null,
                'order_code'      => null,
                'transaction_id'  => 'FT2601005',
                'transfer_type'   => 'in',
                'amount'          => 85000,
                'expected_amount' => null,
                'account_number'  => '0123456789',
                'content'         => 'Chuyen tien mua but vo khong ghi ma don',
                'status'          => PaymentEvent::STATUS_UNMATCHED,
                'note'            => 'Nội dung chuyển khoản không chứa mã đơn hợp lệ.',
            ],
            [
                'sepay_id'        => 'SP2601006',
                'order_id'        => null,
                'order_code'      => null,
                'transaction_id'  => 'FT2601006',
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

        // Wishlist cho dvghuy2911@gmail.com
        $primaryUser = User::where('email', 'dvghuy2911@gmail.com')->first();
        if ($primaryUser) {
            $wishIds = $products->take(4)->pluck('id')->mapWithKeys(fn ($id) => [$id => ['created_at' => now()]])->all();
            $primaryUser->wishlistProducts()->syncWithoutDetaching($wishIds);
        }
    }
}
