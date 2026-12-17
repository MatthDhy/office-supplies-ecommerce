@extends('emails.layout')

@php
    $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫';
    $needPayOnline = $order->payment_method === 'sepay' && $order->payment_status !== 'paid';
@endphp

@section('content')
<h1 style="margin:0 0 12px;font-size:20px;">Cảm ơn bạn đã đặt hàng!</h1>
<p style="margin:0 0 16px;">
    Đơn hàng <strong>{{ $order->order_code }}</strong> của bạn đã được ghi nhận lúc
    <strong>{{ $order->created_at?->format('H:i d/m/Y') }}</strong>.
</p>

@if ($needPayOnline)
    <div style="margin:0 0 20px;padding:14px 16px;border:1.5px solid #171717;border-radius:8px;background:#EEE4AA;">
        <p style="margin:0 0 8px;">
            <strong>Đơn hàng đang chờ thanh toán qua VietQR (SePay).</strong>
            @if ($order->expires_at)
                Vui lòng hoàn tất thanh toán trước <strong>{{ $order->expires_at->format('H:i d/m/Y') }}</strong>.
            @endif
        </p>
        <a href="{{ route('payment.show', $order->order_code) }}"
           style="display:inline-block;padding:10px 16px;background:#171717;color:#FFFFFF;text-decoration:none;border-radius:6px;font-weight:bold;">
            Thanh toán QR ngay
        </a>
    </div>
@endif

<h2 style="margin:20px 0 8px;font-size:15px;text-transform:uppercase;">Chi tiết sản phẩm</h2>
<table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse;border:1px solid #EAEAE6;">
    <thead>
        <tr style="background:#FAFAF7;text-align:left;">
            <th style="border-bottom:1px solid #EAEAE6;">Sản phẩm</th>
            <th style="border-bottom:1px solid #EAEAE6;text-align:right;">Đơn giá</th>
            <th style="border-bottom:1px solid #EAEAE6;text-align:right;">SL</th>
            <th style="border-bottom:1px solid #EAEAE6;text-align:right;">Thành tiền</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td style="border-bottom:1px solid #EAEAE6;">{{ $item->product_name }}</td>
                <td style="border-bottom:1px solid #EAEAE6;text-align:right;">{{ $money($item->unit_price) }}</td>
                <td style="border-bottom:1px solid #EAEAE6;text-align:right;">{{ $item->quantity }}</td>
                <td style="border-bottom:1px solid #EAEAE6;text-align:right;">{{ $money($item->subtotal) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table role="presentation" width="100%" cellspacing="0" cellpadding="4" style="margin-top:12px;">
    <tr>
        <td style="color:#62625D;">Tạm tính</td>
        <td style="text-align:right;">{{ $money($order->subtotal) }}</td>
    </tr>
    @if ($order->discount_amount > 0)
        <tr>
            <td style="color:#62625D;">Giảm giá {{ $order->coupon ? '(' . $order->coupon->coupon_code . ')' : '' }}</td>
            <td style="text-align:right;">-{{ $money($order->discount_amount) }}</td>
        </tr>
    @endif
    <tr>
        <td style="color:#62625D;">Phí vận chuyển</td>
        <td style="text-align:right;">{{ $order->shipping_fee > 0 ? $money($order->shipping_fee) : 'Miễn phí' }}</td>
    </tr>
    <tr>
        <td style="padding-top:8px;border-top:1.5px solid #171717;font-weight:bold;">Tổng thanh toán</td>
        <td style="padding-top:8px;border-top:1.5px solid #171717;text-align:right;font-weight:bold;font-size:16px;">{{ $money($order->total_amount) }}</td>
    </tr>
</table>

<h2 style="margin:20px 0 8px;font-size:15px;text-transform:uppercase;">Thông tin giao hàng</h2>
<p style="margin:0 0 18px;">
    <strong>{{ $order->shipping_name }}</strong><br>
    {{ $order->shipping_phone }}<br>
    {{ $order->shipping_address }}
</p>

<a href="{{ route('orders.show', $order->order_code) }}"
   style="display:inline-block;padding:10px 18px;border:1.5px solid #171717;background:#FFFFFF;color:#171717;text-decoration:none;border-radius:6px;font-weight:bold;">
    Xem chi tiết đơn hàng
</a>
@endsection
