@extends('emails.layout')

@php $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫'; @endphp

@section('content')
<h1 style="margin:0 0 12px;font-size:20px;color:#b3261e;">Cảnh báo: Cần hoàn tiền thủ công</h1>
<p style="margin:0 0 16px;">
    Hệ thống vừa nhận được giao dịch chuyển khoản SePay cho đơn hàng <strong>{{ $order->order_code }}</strong>,
    nhưng đơn hàng này đã ở trạng thái <strong>Đã hủy</strong> trước đó (không tự động khôi phục đơn).
</p>

<div style="margin:0 0 20px;padding:14px 16px;border:1.5px solid #171717;border-radius:8px;background:#F0B8CF;">
    <div><strong>Mã đơn hàng:</strong> {{ $order->order_code }}</div>
    <div><strong>Số tiền nhận được:</strong> {{ $money($paidAmount) }}</div>
    <div><strong>Mã giao dịch:</strong> {{ $transactionId ?? 'Không có' }}</div>
    <div><strong>Khách hàng:</strong> {{ $order->user?->full_name ?? $order->shipping_name }} ({{ $order->user?->email ?? 'N/A' }})</div>
    <div><strong>SĐT giao hàng:</strong> {{ $order->shipping_phone }}</div>
</div>

<a href="{{ route('admin.orders.show', $order) }}"
   style="display:inline-block;padding:10px 18px;background:#171717;color:#FFFFFF;text-decoration:none;border-radius:6px;font-weight:bold;">
    Mở đơn hàng trong Admin
</a>
@endsection
