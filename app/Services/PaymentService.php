<?php

namespace App\Services;

use App\Mail\OrderRefundAlertMail;
use App\Mail\PaymentReceivedMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

/**
 * SePay / VietQR động theo từng đơn hàng.
 * NGUYÊN TẮC: chỉ webhook từ SePay (đã verify Header Authorization: Apikey + khớp mã đơn + khớp số tiền)
 * mới được đánh dấu "paid". Tuyệt đối không dùng QR tĩnh chung hoặc tin dữ liệu từ trình duyệt.
 * Mọi webhook hợp lệ đều được ghi nhận vào bảng `payment_events` để Admin đối soát bất thường.
 */
class PaymentService
{
    /** Tạo (hoặc trả lại) payment pending kèm URL ảnh VietQR động gắn mã đơn & số tiền. */
    public function createSepayPayment(Order $order): Payment
    {
        $this->assertConfigured();

        $lock = Cache::lock("sepay:create:{$order->id}", 15);
        if (!$lock->get()) {
            $existing = $this->findPendingPayment($order);
            if ($existing) {
                return $existing;
            }
            throw new DomainException('Đang khởi tạo mã QR thanh toán, vui lòng thử lại sau giây lát.');
        }

        try {
            $existing = $this->findPendingPayment($order);
            if ($existing) {
                return $existing;
            }

            return Payment::create([
                'order_id'       => $order->id,
                'payment_method' => 'sepay',
                'amount'         => (int) $order->total_amount,
                'status'         => 'pending',
                'payment_url'    => $this->buildQrUrl($order),
            ]);
        } finally {
            $lock->release();
        }
    }

    /** Sinh URL ảnh VietQR động của SePay cho một đơn hàng cụ thể. */
    public function buildQrUrl(Order $order): string
    {
        $params = http_build_query([
            'acc'      => (string) config('services.sepay.account_number'),
            'bank'     => (string) config('services.sepay.bank_code'),
            'amount'   => (int) $order->total_amount,
            'des'      => $order->order_code,
            'template' => (string) config('services.sepay.qr_template', 'compact'),
        ]);

        return rtrim((string) config('services.sepay.qr_base_url', 'https://qr.sepay.vn/img'), '?') . '?' . $params;
    }

    /** Thông tin tài khoản ngân hàng nhận tiền để hiển thị kèm QR cho khách chuyển khoản thủ công. */
    public function bankInfo(): array
    {
        return [
            'bank_code'      => (string) config('services.sepay.bank_code'),
            'account_number' => (string) config('services.sepay.account_number'),
            'account_name'   => (string) config('services.sepay.account_name'),
        ];
    }

    /**
     * Xác thực Header "Authorization: Apikey <SEPAY_WEBHOOK_API_KEY>".
     * Từ chối ngay nếu SEPAY_WEBHOOK_API_KEY rỗng (chống bypass khi thiếu cấu hình).
     */
    public function verifyWebhookAuth(?string $authHeader): bool
    {
        $expected = trim((string) config('services.sepay.webhook_api_key'));
        if ($expected === '') {
            return false;
        }

        if (!preg_match('/^Apikey\s+(.+)$/i', trim((string) $authHeader), $matches)) {
            return false;
        }

        return hash_equals($expected, trim($matches[1]));
    }

    /**
     * Xử lý payload webhook SePay gửi sang.
     *
     * @throws InvalidArgumentException khi sai API Key (controller trả 401)
     */
    public function handleWebhook(array $payload, ?string $authHeader): void
    {
        if (!$this->verifyWebhookAuth($authHeader)) {
            throw new InvalidArgumentException('Unauthorized webhook.');
        }

        $sepayId = isset($payload['id']) && $payload['id'] !== '' ? (string) $payload['id'] : null;
        $transactionId = $sepayId !== null
            ? 'sepay_' . $sepayId
            : (filled($payload['referenceCode'] ?? null) ? (string) $payload['referenceCode'] : null);
        $amount = (int) round((float) ($payload['transferAmount'] ?? 0));
        $transferType = strtolower((string) ($payload['transferType'] ?? ''));

        // Chỉ xử lý giao dịch tiền vào
        if ($transferType !== 'in') {
            $this->recordEvent($payload, PaymentEvent::STATUS_IGNORED, 'Bỏ qua giao dịch không phải tiền vào (transferType=' . ($transferType ?: 'empty') . ').');
            return;
        }

        // Nếu cấu hình STK nhận tiền và payload có gửi STK -> kiểm tra khớp để tránh nhầm tài khoản khác
        $expectedAcc = trim((string) config('services.sepay.account_number'));
        $incomingAcc = trim((string) ($payload['accountNumber'] ?? ''));
        $incomingSub = trim((string) ($payload['subAccount'] ?? ''));
        if ($expectedAcc !== '' && $incomingAcc !== '' && $incomingAcc !== $expectedAcc && $incomingSub !== $expectedAcc) {
            Log::warning('SePay: số tài khoản nhận không khớp cấu hình', [
                'expected'      => $expectedAcc,
                'accountNumber' => $incomingAcc,
                'subAccount'    => $incomingSub,
            ]);
            $this->recordEvent($payload, PaymentEvent::STATUS_IGNORED, "Khác số tài khoản nhận (nhận {$incomingAcc}, cấu hình {$expectedAcc}).");
            return;
        }

        $orderCode = $this->extractOrderCode($payload);
        if (!$orderCode) {
            Log::info('SePay: bỏ qua giao dịch không chứa mã đơn hàng', [
                'sepay_id' => $sepayId,
                'content'  => $payload['content'] ?? null,
            ]);
            $this->recordEvent($payload, PaymentEvent::STATUS_UNMATCHED, 'Nội dung chuyển khoản không chứa mã đơn hợp lệ.');
            return;
        }

        $this->markPaid($orderCode, $amount, $transactionId, $payload);
    }

    /* ---------------- nội bộ ---------------- */

    private function findPendingPayment(Order $order): ?Payment
    {
        return $order->payments()
            ->where('payment_method', 'sepay')
            ->where('status', 'pending')
            ->whereNotNull('payment_url')
            ->latest('id')
            ->first();
    }

    /** Bóc mã đơn hàng từ $payload['code'] (SePay tự tách) hoặc fallback tìm trong $payload['content']. */
    private function extractOrderCode(array $payload): ?string
    {
        $prefix = strtoupper(trim((string) config('services.sepay.code_prefix', 'DH')));
        $pattern = '/\b' . preg_quote($prefix, '/') . '[0-9A-Z]{8,20}\b/i';

        $code = trim((string) ($payload['code'] ?? ''));
        if ($code !== '' && preg_match($pattern, $code, $m)) {
            return strtoupper($m[0]);
        }

        $content = (string) ($payload['content'] ?? '');
        if ($content !== '' && preg_match($pattern, $content, $m)) {
            return strtoupper($m[0]);
        }

        return null;
    }

    /** Đánh dấu đã thanh toán. IDEMPOTENT: webhook lặp lại nhiều lần chỉ xử lý 1 lần. */
    private function markPaid(string $orderCode, int $amount, ?string $transactionId, array $raw): void
    {
        DB::transaction(function () use ($orderCode, $amount, $transactionId, $raw) {
            if ($transactionId !== null && Payment::where('transaction_id', $transactionId)->exists()) {
                return; // retry cùng 1 giao dịch SePay đã xử lý -> bỏ qua im lặng
            }

            // Khóa order TRƯỚC rồi mới khóa payment (cùng thứ tự với OrderService::cancel -> chống deadlock)
            $order = Order::where('order_code', $orderCode)->lockForUpdate()->first();
            if (!$order) {
                Log::warning('SePay: không tìm thấy đơn hàng khớp mã', ['order_code' => $orderCode]);
                $this->recordEvent($raw, PaymentEvent::STATUS_UNMATCHED, "Không tìm thấy đơn hàng mã {$orderCode}.", null, $orderCode);
                return;
            }

            $payment = $order->payments()
                ->where('payment_method', 'sepay')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$payment) {
                Log::warning('SePay: đơn hàng chưa có bản ghi payment SePay', ['order_code' => $orderCode]);
                $this->recordEvent($raw, PaymentEvent::STATUS_UNMATCHED, 'Đơn hàng chưa khởi tạo giao dịch SePay.', $order->id, $orderCode, (int) $order->total_amount);
                return;
            }

            if ($payment->status === 'paid') {
                // Giao dịch MỚI (transaction_id khác) vào đơn ĐÃ thanh toán trước đó => khách chuyển 2 lần!
                Log::warning('SePay: phát hiện chuyển khoản lần 2 cho đơn đã thanh toán', [
                    'order_code'     => $orderCode,
                    'amount'         => $amount,
                    'transaction_id' => $transactionId,
                ]);
                $this->recordEvent(
                    $raw,
                    PaymentEvent::STATUS_ALREADY_PAID,
                    'Đơn đã thanh toán trước đó nhưng nhận thêm giao dịch mới — cần đối soát hoàn tiền trùng.',
                    $order->id,
                    $orderCode,
                    (int) $payment->amount
                );
                return;
            }

            if ($amount !== (int) $payment->amount) {
                Log::error('SePay: số tiền chuyển khoản không khớp', [
                    'order_code' => $orderCode,
                    'paid'       => $amount,
                    'expected'   => (int) $payment->amount,
                    'sepay_id'   => $raw['id'] ?? null,
                ]);
                $this->recordEvent(
                    $raw,
                    PaymentEvent::STATUS_AMOUNT_MISMATCH,
                    'Số tiền chuyển (' . number_format($amount, 0, ',', '.') . '₫) không khớp số tiền đơn (' . number_format((int) $payment->amount, 0, ',', '.') . '₫).',
                    $order->id,
                    $orderCode,
                    (int) $payment->amount
                );
                return;
            }

            $payment->update([
                'status'         => 'paid',
                'transaction_id' => $transactionId,
                'paid_at'        => now(),
                'raw_response'   => json_encode($raw, JSON_UNESCAPED_UNICODE),
            ]);

            if ($order->status === Order::CANCELLED) {
                // Khách chuyển khoản sau khi đơn đã hủy/hết hạn: ghi nhận tiền, KHÔNG hồi sinh đơn -> admin hoàn tiền thủ công
                $order->update(['payment_status' => 'paid']);
                Log::warning('SePay: thanh toán cho đơn đã hủy, cần hoàn tiền thủ công', ['order' => $order->order_code]);

                $this->recordEvent(
                    $raw,
                    PaymentEvent::STATUS_LATE_PAYMENT,
                    'Khách chuyển khoản sau khi đơn đã hủy/hết hạn — cần hoàn tiền thủ công.',
                    $order->id,
                    $orderCode,
                    (int) $payment->amount
                );

                $orderId = $order->id;
                DB::afterCommit(function () use ($orderId, $amount, $transactionId) {
                    $fresh = Order::with('user')->find($orderId);
                    if (!$fresh) {
                        return;
                    }
                    $admins = User::where('role', 'admin')
                        ->where('status', 'active')
                        ->pluck('email')
                        ->filter()
                        ->values()
                        ->all();
                    $recipients = $admins ?: array_filter([config('mail.from.address')]);
                    if (!$recipients) {
                        return;
                    }
                    try {
                        Mail::to($recipients)->queue(new OrderRefundAlertMail($fresh, $amount, $transactionId));
                    } catch (Throwable $e) {
                        Log::error('Không thể gửi email cảnh báo hoàn tiền', [
                            'order_code' => $fresh->order_code,
                            'error'      => $e->getMessage(),
                        ]);
                    }
                });
                return;
            }

            $nextStatus = $order->status === Order::PENDING
                ? ($order->isPos() ? Order::COMPLETED : Order::CONFIRMED)
                : $order->status;

            $order->update([
                'payment_status' => 'paid',
                'status'         => $nextStatus,
                'expires_at'     => null,
            ]);

            $this->recordEvent(
                $raw,
                PaymentEvent::STATUS_PROCESSED,
                $order->isPos() ? 'Xác nhận thanh toán QR tại quầy (POS) thành công.' : 'Xác nhận thanh toán tự động thành công.',
                $order->id,
                $orderCode,
                (int) $payment->amount
            );

            if (!$order->isPos()) {
                $orderId = $order->id;
                DB::afterCommit(function () use ($orderId) {
                    $fresh = Order::with('user', 'items', 'coupon')->find($orderId);
                    $email = $fresh?->user?->email;
                    if (!$email) {
                        return;
                    }
                    try {
                        Mail::to($email)->queue(new PaymentReceivedMail($fresh));
                    } catch (Throwable $e) {
                        Log::error('Không thể gửi email xác nhận thanh toán', [
                            'order_code' => $fresh->order_code,
                            'error'      => $e->getMessage(),
                        ]);
                    }
                });
            }
        }, 3);
    }

    private function recordEvent(
        array $payload,
        string $status,
        string $note,
        ?int $orderId = null,
        ?string $orderCode = null,
        ?int $expectedAmount = null
    ): void {
        $sepayId = isset($payload['id']) && $payload['id'] !== '' ? (string) $payload['id'] : null;
        $transactionId = $sepayId !== null
            ? 'sepay_' . $sepayId
            : (filled($payload['referenceCode'] ?? null) ? (string) $payload['referenceCode'] : null);

        PaymentEvent::create([
            'order_id'        => $orderId,
            'order_code'      => $orderCode,
            'sepay_id'        => $sepayId,
            'transaction_id'  => $transactionId,
            'transfer_type'   => strtolower((string) ($payload['transferType'] ?? 'unknown')),
            'amount'          => max(0, (int) round((float) ($payload['transferAmount'] ?? 0))),
            'expected_amount' => $expectedAmount,
            'account_number'  => isset($payload['accountNumber']) ? (string) $payload['accountNumber'] : null,
            'content'         => isset($payload['content']) ? (string) $payload['content'] : null,
            'status'          => $status,
            'note'            => mb_substr($note, 0, 250),
            'raw_payload'     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
    }

    private function assertConfigured(): void
    {
        foreach (['bank_code', 'account_number', 'webhook_api_key'] as $key) {
            if (trim((string) config("services.sepay.$key")) === '') {
                throw new DomainException('Chưa cấu hình SePay (kiểm tra SEPAY_* trong .env).');
            }
        }
    }
}
