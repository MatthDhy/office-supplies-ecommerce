<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PosOrderRequest;
use App\Http\Traits\ApiResponse;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\PosScanQueue;
use DomainException;
use Illuminate\Http\Request;

/**
 * Quầy thu ngân (POS) gọn nhẹ cho Admin:
 * - Nhận mã từ máy quét USB (Enter) hoặc từ hàng đợi Cache do điện thoại gửi lên (/api/pos/scan).
 * - Tính tiền 100% ở backend qua OrderService::createPosOrder (dùng chung khóa tồn kho với online).
 * - Chuyển khoản QR dùng lại SePay & webhook ký xác thực; KHÔNG có nút "Đã nhận tiền" thủ công.
 */
class PosController extends Controller
{
    use ApiResponse;

    public function __construct(
        private OrderService $orders,
        private PaymentService $payments,
        private CouponService $coupons
    ) {}

    /** GET /admin/pos */
    public function index()
    {
        $todayStats = $this->buildTodayStats();

        $recentOrders = Order::where('channel', Order::CHANNEL_POS)
            ->whereDate('created_at', today())
            ->withCount('items')
            ->latest('id')
            ->limit(6)
            ->get();

        $categories = Category::active()
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $quickProducts = Product::available()
            ->with('category:id,slug')
            ->where('stock', '>', 0)
            ->orderByDesc('is_featured')
            ->latest('id')
            ->limit(12)
            ->get()
            ->map(fn (Product $p) => $this->mapProduct($p))
            ->values();

        $scannerConfigured = trim((string) config('services.pos.scanner_token')) !== '';
        $sepayConfigured   = true;
        foreach (['bank_code', 'account_number', 'account_name', 'webhook_api_key'] as $k) {
            if (trim((string) config("services.sepay.{$k}")) === '') {
                $sepayConfigured = false;
                break;
            }
        }

        return view('admin.pos.index', [
            'todayStats'        => $todayStats,
            'recentOrders'      => $recentOrders,
            'categories'        => $categories,
            'quickProducts'     => $quickProducts,
            'scannerConfigured' => $scannerConfigured,
            'sepayConfigured'   => $sepayConfigured,
            'posCoupons'        => $this->coupons->posAvailable(20),
            'qrExpireMinutes'   => max(1, (int) config('services.pos.qr_expire_minutes', 10)),
            'scanEndpoint'      => url('/api/pos/scan'),
        ]);
    }

    /** POST /admin/pos/coupon/preview — kiểm tra nhanh mã giảm giá tại quầy (tính lại tiền từ DB) */
    public function previewCoupon(Request $request)
    {
        $data = $request->validate([
            'coupon_code'        => ['required', 'string', 'max:50'],
            'items'              => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity'   => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'coupon_code.required' => 'Vui lòng nhập hoặc chọn mã giảm giá.',
            'items.required'       => 'Vui lòng thêm sản phẩm trước khi áp mã giảm giá.',
        ]);

        $qtyMap = [];
        foreach ($data['items'] as $row) {
            $id = (int) $row['product_id'];
            $qtyMap[$id] = ($qtyMap[$id] ?? 0) + (int) $row['quantity'];
        }

        $products = Product::available()->whereIn('id', array_keys($qtyMap))->get()->keyBy('id');
        $subtotal = 0;
        foreach ($qtyMap as $pid => $qty) {
            $product = $products->get($pid);
            if ($product) {
                $subtotal += $product->final_price * $qty;
            }
        }

        if ($subtotal <= 0) {
            return $this->fail('Không có sản phẩm hợp lệ trong giỏ để áp mã giảm giá.', 422);
        }

        try {
            $result = $this->coupons->validate($data['coupon_code'], $subtotal, $request->user(), false, false);
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        $coupon   = $result['coupon'];
        $discount = (int) $result['discount'];

        return $this->success([
            'code'        => $coupon->code,
            'description' => $this->coupons->describe($coupon),
            'subtotal'    => $subtotal,
            'discount'    => $discount,
            'total'       => max(0, $subtotal - $discount),
        ], "Đã áp mã {$coupon->code} (giảm " . number_format($discount, 0, ',', '.') . '₫).');
    }

    /** GET /admin/pos/lookup?code=&q=&category_id=&quick=1 */
    public function lookup(Request $request)
    {
        $code       = is_string($request->query('code')) ? trim($request->query('code')) : '';
        $q          = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $categoryId = ctype_digit((string) $request->query('category_id')) ? (int) $request->query('category_id') : null;
        $term       = $code !== '' ? $code : $q;

        if ($request->boolean('quick')) {
            $items = Product::available()
                ->with('category:id,slug')
                ->where('stock', '>', 0)
                ->when($categoryId, fn ($qr, $cid) => $qr->where('category_id', $cid))
                ->orderByDesc('is_featured')
                ->latest('id')
                ->limit(12)
                ->get()
                ->map(fn (Product $p) => $this->mapProduct($p))
                ->values();

            return $this->success(['exact' => null, 'items' => $items]);
        }

        if ($term === '') {
            return $this->success(['exact' => null, 'items' => []]);
        }

        // 1) Khớp chính xác mã vạch trên sản phẩm đang bán (và danh mục active)
        $exactProduct = Product::available()
            ->with('category:id,slug')
            ->where('barcode', $term)
            ->first();

        if (!$exactProduct && preg_match('/^#(\d+)$/', $term, $m)) {
            $exactProduct = Product::available()
                ->with('category:id,slug')
                ->find((int) $m[1]);
        }

        if ($exactProduct) {
            $mapped = $this->mapProduct($exactProduct);

            return $this->success(['exact' => $mapped, 'items' => [$mapped]]);
        }

        // Nếu mã khớp đúng 1 sản phẩm nhưng đang ngừng bán / danh mục ẩn / đã xóa mềm -> báo rõ
        if ($code !== '') {
            $unavailable = Product::withTrashed()->where('barcode', $code)->first();
            if ($unavailable) {
                return $this->fail("Sản phẩm \"{$unavailable->name}\" hiện đang ngừng bán hoặc thuộc danh mục ẩn.", 422);
            }
        }

        // 2) Fallback tìm theo tên, hãng hoặc một phần mã vạch
        $like = '%' . addcslashes($term, '%_\\') . '%';
        $items = Product::available()
            ->with('category:id,slug')
            ->when($categoryId, fn ($qr, $cid) => $qr->where('category_id', $cid))
            ->where(fn ($w) => $w
                ->where('name', 'like', $like)
                ->orWhere('brand', 'like', $like)
                ->orWhere('barcode', 'like', $like))
            ->orderByDesc('stock')
            ->limit(12)
            ->get()
            ->map(fn (Product $p) => $this->mapProduct($p))
            ->values();

        return $this->success(['exact' => null, 'items' => $items]);
    }

    /** POST /admin/pos/orders */
    public function store(PosOrderRequest $request)
    {
        $method = $request->validated('payment_method');
        $meta   = $request->only(['customer_name', 'customer_phone', 'note', 'coupon_code']);

        try {
            $order = $this->orders->createPosOrder($request->user(), $request->itemsMap(), $method, $meta);
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        $printUrl = route('admin.orders.print', ['order' => $order, 'format' => 'receipt']);
        $stats    = $this->buildTodayStats();

        if ($method === 'cash') {
            return $this->success([
                'order' => [
                    'id'              => $order->id,
                    'order_code'      => $order->order_code,
                    'subtotal'        => (int) $order->subtotal,
                    'discount_amount' => (int) $order->discount_amount,
                    'total_amount'    => (int) $order->total_amount,
                    'coupon_code'     => $order->coupon?->coupon_code,
                    'payment_method'  => $order->payment_method,
                    'payment_status'  => $order->payment_status,
                    'status'          => $order->status,
                    'status_label'    => $order->status_label,
                    'items_count'     => $order->items->sum('quantity'),
                    'created_time'    => $order->created_at?->format('H:i'),
                ],
                'print_url'   => $printUrl,
                'detail_url'  => route('admin.orders.show', $order),
                'today_stats' => $stats,
            ], "Đã hoàn tất đơn tại quầy {$order->order_code}.");
        }

        try {
            $payment = $this->payments->createSepayPayment($order);
        } catch (DomainException $e) {
            $this->orders->cancel($order, true, 'Lỗi khởi tạo mã QR tại quầy', false);

            return $this->fail($e->getMessage(), 422);
        }

        return $this->success([
            'order' => [
                'id'              => $order->id,
                'order_code'      => $order->order_code,
                'subtotal'        => (int) $order->subtotal,
                'discount_amount' => (int) $order->discount_amount,
                'total_amount'    => (int) $order->total_amount,
                'coupon_code'     => $order->coupon?->coupon_code,
                'payment_method'  => $order->payment_method,
                'payment_status'  => $order->payment_status,
                'status'          => $order->status,
                'status_label'    => $order->status_label,
                'expires_at'      => $order->expires_at?->toIso8601String(),
                'items_count'     => $order->items->sum('quantity'),
                'created_time'    => $order->created_at?->format('H:i'),
            ],
            'qr_url'      => $payment->payment_url,
            'bank_info'   => $this->payments->bankInfo(),
            'status_url'  => route('admin.pos.orders.status', $order),
            'cancel_url'  => route('admin.pos.orders.cancel', $order),
            'print_url'   => $printUrl,
            'detail_url'  => route('admin.orders.show', $order),
            'today_stats' => $stats,
        ], "Đã tạo mã QR cho đơn {$order->order_code}.");
    }

    /** GET /admin/pos/orders/{order}/status */
    public function status(Order $order)
    {
        abort_unless($order->isPos(), 404);

        return $this->success([
            'status'         => $order->status,
            'status_label'   => $order->status_label,
            'payment_status' => $order->payment_status,
            'paid'           => $order->payment_status === 'paid',
            'cancelled'      => $order->status === Order::CANCELLED,
            'print_url'      => route('admin.orders.print', ['order' => $order, 'format' => 'receipt']),
            'today_stats'    => $this->buildTodayStats(),
        ]);
    }

    /** POST /admin/pos/orders/{order}/cancel */
    public function cancel(Order $order)
    {
        abort_unless($order->isPos(), 404);

        try {
            $this->orders->cancel($order, true, 'Hủy đơn QR tại quầy', false, [Order::PENDING]);
        } catch (DomainException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->success([
            'status'      => Order::CANCELLED,
            'today_stats' => $this->buildTodayStats(),
        ], "Đã hủy đơn QR {$order->order_code} và hoàn tồn kho.");
    }

    /** GET /admin/pos/scan/pull */
    public function pullScans()
    {
        $entries = PosScanQueue::pullAll();
        if (empty($entries)) {
            return $this->success(['scans' => []]);
        }

        $codes = array_values(array_unique(array_column($entries, 'code')));
        $available = Product::available()
            ->with('category:id,slug')
            ->whereIn('barcode', $codes)
            ->get()
            ->keyBy('barcode');

        $unavailable = Product::withTrashed()
            ->whereIn('barcode', $codes)
            ->get(['id', 'name', 'barcode', 'status', 'deleted_at'])
            ->keyBy('barcode');

        $scans = [];
        foreach ($entries as $entry) {
            $code = $entry['code'];
            $prod = $available->get($code);

            if ($prod) {
                $scans[] = [
                    'code'    => $code,
                    'status'  => 'found',
                    'product' => $this->mapProduct($prod),
                    'message' => null,
                ];
                continue;
            }

            $blocked = $unavailable->get($code);
            $scans[] = [
                'code'    => $code,
                'status'  => $blocked ? 'unavailable' : 'not_found',
                'product' => null,
                'message' => $blocked
                    ? "Mã {$code} (\"{$blocked->name}\") đang ngừng bán hoặc thuộc danh mục ẩn."
                    : "Không tìm thấy sản phẩm có mã vạch: {$code}",
            ];
        }

        return $this->success(['scans' => $scans]);
    }

    /** POST /admin/pos/scan/clear */
    public function clearScans()
    {
        PosScanQueue::clear();

        return $this->success([], 'Đã dọn hàng đợi quét.');
    }

    /** POST /admin/pos/scan/simulate — gửi mã thử từ màn hình hướng dẫn (chỉ Admin) */
    public function simulateScan(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ], [
            'code.required' => 'Vui lòng nhập hoặc chọn mã vạch để thử.',
        ]);

        $code = trim($data['code']);
        PosScanQueue::push($code);

        return $this->success(['code' => $code], "Đã gửi mã thử \"{$code}\" vào hàng đợi POS.");
    }

    /* ---------------- nội bộ ---------------- */

    private function buildTodayStats(): array
    {
        $rows = Order::where('channel', Order::CHANNEL_POS)
            ->where('payment_status', 'paid')
            ->where('status', '!=', Order::CANCELLED)
            ->whereDate('created_at', today())
            ->selectRaw('payment_method, COUNT(*) as order_count, SUM(total_amount) as revenue')
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $cashOrders  = (int) ($rows->get('cash')?->order_count ?? 0);
        $cashRevenue = (int) ($rows->get('cash')?->revenue ?? 0);
        $qrOrders    = (int) ($rows->get('sepay')?->order_count ?? 0);
        $qrRevenue   = (int) ($rows->get('sepay')?->revenue ?? 0);

        return [
            'order_count'   => $cashOrders + $qrOrders,
            'cash_orders'   => $cashOrders,
            'cash_revenue'  => $cashRevenue,
            'sepay_orders'  => $qrOrders,
            'sepay_revenue' => $qrRevenue,
            'total_revenue' => $cashRevenue + $qrRevenue,
        ];
    }

    private function mapProduct(Product $p): array
    {
        return [
            'id'               => $p->id,
            'name'             => $p->name,
            'brand'            => $p->brand,
            'barcode'          => $p->barcode,
            'price'            => (int) $p->price,
            'final_price'      => (int) $p->final_price,
            'is_on_sale'       => (bool) $p->is_on_sale,
            'stock'            => (int) $p->stock,
            'tone'             => $p->tone,
            'image_url'        => $p->imageUrl(160),
            'image_blend'      => (bool) $p->image_blend,
            'has_cutout_style' => (bool) $p->has_cutout_style,
        ];
    }
}
