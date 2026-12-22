<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Services\OrderService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Quản lý đơn hàng. KHÔNG có xóa đơn (đơn đã phát sinh giao dịch chỉ đổi trạng thái).
 */
class OrderController extends Controller
{
    use ApiResponse;

    public function __construct(private OrderService $orders) {}

    /** GET /admin/orders?q=&status=&payment_status=&channel=&from=&to=&refund_needed= */
    public function index(Request $request)
    {
        $f = $request->validate([
            'q'              => ['nullable', 'string', 'max:100'],
            'status'         => ['nullable', Rule::in(array_keys(Order::LABELS))],
            'payment_status' => ['nullable', Rule::in(['pending', 'paid', 'failed'])],
            'channel'        => ['nullable', Rule::in(array_keys(Order::CHANNELS))],
            'from'           => ['nullable', 'date'],
            'to'             => ['nullable', 'date'],
            'refund_needed'  => ['nullable', 'boolean'],
        ]);

        $orders = $this->filteredOrdersQuery($f)
            ->with('user:id,full_name,email')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $statusCounts = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $refundNeededCount = Order::where('status', Order::CANCELLED)
            ->where('payment_status', 'paid')
            ->count();

        return view('admin.orders.index', [
            'orders'            => $orders,
            'filters'           => $f,
            'statuses'          => Order::LABELS,
            'statusCounts'      => $statusCounts,
            'totalAllOrders'    => array_sum($statusCounts),
            'refundNeededCount' => $refundNeededCount,
        ]);
    }

    /** GET /admin/orders/export — xuất CSV UTF-8 BOM theo bộ lọc hiện tại */
    public function export(Request $request): StreamedResponse
    {
        $f = $request->validate([
            'q'              => ['nullable', 'string', 'max:100'],
            'status'         => ['nullable', Rule::in(array_keys(Order::LABELS))],
            'payment_status' => ['nullable', Rule::in(['pending', 'paid', 'failed'])],
            'channel'        => ['nullable', Rule::in(array_keys(Order::CHANNELS))],
            'from'           => ['nullable', 'date'],
            'to'             => ['nullable', 'date'],
            'refund_needed'  => ['nullable', 'boolean'],
        ]);

        $orders = $this->filteredOrdersQuery($f)->with('user:id,full_name,email')->latest('id')->get();
        $filename = 'don-hang-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($orders): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM để Excel hiển thị đúng tiếng Việt
            fputcsv($out, ['Mã đơn', 'Kênh bán', 'Khách hàng', 'Email', 'SĐT nhận', 'Địa chỉ', 'Phương thức', 'TT thanh toán', 'Trạng thái', 'Tạm tính', 'Giảm giá', 'Phí ship', 'Tổng cộng', 'Ngày đặt']);

            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->order_code,
                    $o->channel_label,
                    $o->shipping_name,
                    $o->user?->email ?? '',
                    $o->shipping_phone,
                    $o->shipping_address,
                    strtoupper($o->payment_method),
                    $o->payment_status,
                    $o->status_label,
                    $o->subtotal,
                    $o->discount_amount,
                    $o->shipping_fee,
                    $o->total_amount,
                    $o->created_at?->format('Y-m-d H:i:s'),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** GET /admin/orders/{order} */
    public function show(Order $order)
    {
        $order->load('user', 'items.product', 'payments', 'coupon');

        $nextStatuses = collect(Order::TRANSITIONS[$order->status] ?? [])
            ->reject(fn ($s) => $s !== Order::CANCELLED && $this->awaitingOnlinePayment($order))
            ->mapWithKeys(fn ($s) => [$s => Order::LABELS[$s]])
            ->all();

        $advanceStatuses = array_filter($nextStatuses, fn ($label, $key) => $key !== Order::CANCELLED, ARRAY_FILTER_USE_BOTH);
        $canCancel       = array_key_exists(Order::CANCELLED, $nextStatuses);

        return view('admin.orders.show', compact('order', 'nextStatuses', 'advanceStatuses', 'canCancel'));
    }

    /** GET /admin/orders/{order}/print?format=a4|receipt — in phiếu giao hàng A4 hoặc hóa đơn nhiệt K80 */
    public function print(Request $request, Order $order)
    {
        $order->load('user', 'items', 'coupon');

        $format = $request->query('format');
        if (!in_array($format, ['a4', 'receipt'], true)) {
            $format = $order->isPos() ? 'receipt' : 'a4';
        }

        return view('admin.orders.print', compact('order', 'format'));
    }

    /** PATCH /admin/orders/{order}/status — body: status, cancel_reason?. Trả redirect back hoặc JSON */
    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status'        => ['required', Rule::in(array_keys(Order::LABELS))],
            'cancel_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $status = $data['status'];

        try {
            $message = $status === Order::CANCELLED
                ? $this->cancel($order, $data['cancel_reason'] ?? null)
                : $this->advance($order, $status);
        } catch (DomainException $e) {
            return $request->expectsJson() ? $this->fail($e->getMessage()) : back()->with('error', $e->getMessage());
        }

        $order->refresh();

        return $request->expectsJson()
            ? $this->success(['status' => $order->status, 'label' => $order->status_label, 'payment_status' => $order->payment_status], $message)
            : back()->with('success', $message);
    }

    /* ---------------- nội bộ ---------------- */

    private function filteredOrdersQuery(array $f)
    {
        $like = isset($f['q']) ? '%' . addcslashes($f['q'], '%_\\') . '%' : null;

        return Order::query()
            ->when($like, fn ($q) => $q->where(fn ($w) => $w
                ->where('order_code', 'like', $like)
                ->orWhere('shipping_name', 'like', $like)
                ->orWhere('shipping_phone', 'like', $like)))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['payment_status'] ?? null, fn ($q, $v) => $q->where('payment_status', $v))
            ->when($f['channel'] ?? null, fn ($q, $v) => $q->where('channel', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when(!empty($f['refund_needed']), fn ($q) => $q->where('status', Order::CANCELLED)->where('payment_status', 'paid'));
    }

    private function cancel(Order $order, ?string $cancelReason = null): string
    {
        $reason    = trim((string) $cancelReason) ?: 'Cửa hàng hủy đơn hàng';
        $cancelled = $this->orders->cancel($order, false, $reason);

        // Đọc từ bản ghi đã khóa/refresh sau transaction (tránh webhook chen giữa làm sai thông báo)
        $wasPaidOnline = $cancelled->payment_method === 'sepay' && $cancelled->payment_status === 'paid';

        return $wasPaidOnline
            ? 'Đã hủy đơn. Đơn này ĐÃ THANH TOÁN ONLINE — cần hoàn tiền thủ công cho khách.'
            : 'Đã hủy đơn hàng.';
    }

    private function advance(Order $order, string $status): string
    {
        DB::transaction(function () use ($order, $status) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (!$locked->canChangeTo($status)) {
                throw new DomainException('Không thể chuyển từ "' . $locked->status_label . '" sang "' . (Order::LABELS[$status] ?? $status) . '".');
            }
            if ($this->awaitingOnlinePayment($locked)) {
                throw new DomainException('Đơn chuyển khoản (SePay) chưa thanh toán, chưa thể xử lý tiếp. Chỉ có thể hủy đơn.');
            }

            $update = ['status' => $status];
            if ($status === Order::COMPLETED && $locked->payment_method === 'cod') {
                $update['payment_status'] = 'paid';   // COD: thu tiền khi giao xong
            }

            $locked->update($update);

            $orderId = $locked->id;
            DB::afterCommit(function () use ($orderId) {
                $fresh = Order::with('user', 'items', 'coupon')->find($orderId);
                $email = $fresh?->user?->email;
                if (!$email) {
                    return;
                }
                try {
                    Mail::to($email)->queue(new OrderStatusMail($fresh));
                } catch (Throwable $e) {
                    Log::error('Không thể gửi email cập nhật trạng thái đơn hàng', [
                        'order_code' => $fresh->order_code,
                        'error'      => $e->getMessage(),
                    ]);
                }
            });
        }, 3);

        return 'Đã cập nhật trạng thái đơn hàng.';
    }

    private function awaitingOnlinePayment(Order $order): bool
    {
        return $order->payment_method === 'sepay' && $order->payment_status !== 'paid';
    }
}
