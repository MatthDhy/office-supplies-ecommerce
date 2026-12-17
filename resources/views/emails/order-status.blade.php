@extends('emails.layout')

@php $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫'; @endphp

@section('content')
<h1 style="margin:0 0 12px;font-size:20px;">
    {{ $order->status === \App\Models\Order::CANCELLED ? 'Đơn hàng đã bị hủy' : 'Cập nhật trạng thái đơn hàng' }}
</h1>
<p style="margin:0 0 16px;">
    Đơn hàng <strong>{{ $order->order_code }}</strong> vừa được cập nhật trạng thái thành:
    <strong>{{ $order->status_label }}</strong>.
</p>

@if ($order->status === \App\Models\Order::CANCELLED && filled($cancelReason))
    <div style="margin:0 0 18px;padding:12px 16px;border:1.5px solid #171717;border-radius:8px;background:#F0B8CF;">
        <strong>Lý do hủy:</strong> {{ $cancelReason }}
    </div>
@endif

<div style="margin:0 0 20px;padding:14px 16px;border:1px solid #EAEAE6;border-radius:8px;background:#FAFAF7;">
    <div><strong>Tổng giá trị đơn:</strong> {{ $money($order->total_amount) }}</div>
    <div><strong>Người nhận:</strong> {{ $order->shipping_name }} · {{ $order->shipping_phone }}</div>
    <div><strong>Địa chỉ:</strong> {{ $order->shipping_address }}</div>
</div>

<a href="{{ route('orders.show', $order->order_code) }}"
   style="display:inline-block;padding:10px 18px;background:#171717;color:#FFFFFF;text-decoration:none;border-radius:6px;font-weight:bold;">
    Xem chi tiết đơn hàng
</a>
@endsection
