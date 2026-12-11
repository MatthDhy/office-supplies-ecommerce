<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/** SePay VietQR: trang hiển thị QR, API polling trạng thái & webhook (idempotent). */
class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(private PaymentService $payments, private OrderService $orders) {}

    /** GET /orders/{order:order_code}/pay — trang quét mã VietQR động của đơn hàng. */
    public function show(Request $request, Order $order)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);

        if ($order->payment_method !== 'sepay') {
            return redirect()->route('orders.show', $order->order_code);
        }
        if ($order->payment_status === 'paid') {
            return redirect()->route('orders.show', $order->order_code)
                ->with('success', 'Đơn hàng này đã được thanh toán.');
        }
        if ($order->status === Order::CANCELLED) {
            return redirect()->route('orders.show', $order->order_code)
                ->with('error', 'Đơn hàng đã bị hủy.');
        }

        if ($order->expires_at?->isPast()) {
            try {
                $this->orders->cancel($order, true);
            } catch (DomainException) {
                // vừa được thanh toán hoặc đổi trạng thái ở luồng khác
            }

            $order->refresh();
            if ($order->payment_status === 'paid') {
                return redirect()->route('orders.show', $order->order_code)
                    ->with('success', 'Thanh toán thành công! Đơn hàng đã được xác nhận.');
            }

            return redirect()->route('orders.show', $order->order_code)
                ->with('error', 'Đơn hàng đã quá hạn thanh toán và được tự động hủy.');
        }

        try {
            $payment = $this->payments->createSepayPayment($order);
        } catch (DomainException $e) {
            return redirect()->route('orders.show', $order->order_code)->with('error', $e->getMessage());
        }

        return view('front.payment-qr', [
            'order'    => $order,
            'payment'  => $payment,
            'bankInfo' => $this->payments->bankInfo(),
        ]);
    }

    /** GET /orders/{order:order_code}/payment-status — JSON cho trang QR poll mỗi 3 giây. */
    public function status(Request $request, Order $order)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);

        return $this->success([
            'payment_status' => $order->payment_status,
            'status'         => $order->status,
            'redirect'       => route('orders.show', $order->order_code),
        ]);
    }

    /** POST /payment/sepay/webhook — SePay gọi (ngoài middleware web, xác thực Authorization: Apikey). */
    public function webhook(Request $request)
    {
        try {
            $this->payments->handleWebhook($request->all(), $request->header('Authorization'));
        } catch (InvalidArgumentException $e) {
            Log::warning('SePay webhook: sai API Key', ['ip' => $request->ip()]);
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'Server error'], 500); // 5xx để SePay retry
        }

        return response()->json(['success' => true]);
    }
}
