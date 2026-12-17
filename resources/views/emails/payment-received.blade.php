@extends('emails.layout')

@php $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫'; @endphp

@section('content')
<h1 style="margin:0 0 12px;font-size:20px;">Thanh toán thành công!</h1>
<p style="margin:0 0 16px;">
    Chúng tôi đã nhận được khoản thanh toán cho đơn hàng <strong>{{ $order->order_code }}</strong>.
    Đơn hàng hiện ở trạng thái <strong>{{ $order->status_label }}</strong>.
</p>

<div style="margin:0 0 20px;padding:14px 16px;border:1.5px solid #171717;border-radius:8px;background:#C8DDBA;">
    <div><strong>Số tiền đã thanh toán:</strong> {{ $money($order->total_amount) }}</div>
    <div><strong>Người nhận:</strong> {{ $order->shipping_name }} · {{ $order->shipping_phone }}</div>
    <div><strong>Địa chỉ:</strong> {{ $order->shipping_address }}</div>
</div>

<a href="{{ route('orders.show', $order->order_code) }}"
   style="display:inline-block;padding:10px 18px;background:#171717;color:#FFFFFF;text-decoration:none;border-radius:6px;font-weight:bold;">
    Theo dõi đơn hàng
</a>
@endsection
