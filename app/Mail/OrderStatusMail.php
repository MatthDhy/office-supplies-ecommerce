<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 60, 300];

    public function __construct(
        public Order $order,
        public ?string $cancelReason = null,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        $prefix = $this->order->status === Order::CANCELLED
            ? 'Đơn hàng đã hủy '
            : 'Cập nhật đơn hàng ';

        return new Envelope(
            subject: '[' . config('app.name') . '] ' . $prefix . $this->order->order_code,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-status',
            with: [
                'order'        => $this->order->loadMissing('items', 'coupon'),
                'cancelReason' => $this->cancelReason,
            ],
        );
    }
}
