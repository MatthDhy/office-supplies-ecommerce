@extends('layouts.admin')
@section('title', 'Đơn hàng')

@section('content')
@php
    $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫';
    $methods = ['cod' => 'COD', 'sepay' => 'SePay', 'payos' => 'PayOS (cũ)'];
    $payLabels = ['pending' => 'Chưa thanh toán', 'paid' => 'Đã thanh toán', 'failed' => 'Thất bại'];
    $payClass = ['pending' => 'bg-warning text-dark', 'paid' => 'bg-success', 'failed' => 'bg-danger'];
    $f = fn ($k) => $filters[$k] ?? '';
@endphp
<h1 class="h3 mb-3">Đơn hàng</h1>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3"><input type="text" name="q" value="{{ $f('q') }}" class="form-control" placeholder="Mã đơn / tên / SĐT"></div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Mọi trạng thái</option>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected($f('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="payment_status" class="form-select">
            <option value="">Mọi thanh toán</option>
            @foreach ($payLabels as $value => $label)
                <option value="{{ $value }}" @selected($f('payment_status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="from" value="{{ $f('from') }}" class="form-control" title="Từ ngày"></div>
    <div class="col-md-2"><input type="date" name="to" value="{{ $f('to') }}" class="form-control" title="Đến ngày"></div>
    <div class="col-md-1 d-grid"><button class="btn btn-dark">Lọc</button></div>
    <div class="col-12"><a href="{{ route('admin.orders.index') }}" class="small">Xóa lọc</a></div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th>Ngày đặt</th><th class="text-end"></th></tr></thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td class="fw-semibold">{{ $o->order_code }}</td>
                    <td>
                        {{ $o->user?->full_name ?? 'Khách' }}
                        <div class="text-muted small">{{ $o->shipping_phone }}</div>
                    </td>
                    <td>{{ $money($o->total_amount) }}</td>
                    <td>
                        {{ $methods[$o->payment_method] ?? $o->payment_method }}
                        <span class="badge {{ $payClass[$o->payment_status] ?? 'bg-secondary' }}">{{ $payLabels[$o->payment_status] ?? $o->payment_status }}</span>
                    </td>
                    <td>{{ $o->status_label }}</td>
                    <td class="small text-nowrap">{{ $o->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="text-end"><a href="{{ route('admin.orders.show', $o) }}" class="btn btn-sm btn-outline-dark">Chi tiết</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Không có đơn hàng nào</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
