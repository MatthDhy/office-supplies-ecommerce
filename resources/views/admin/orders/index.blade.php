@extends('layouts.admin')
@section('title', 'Đơn hàng')

@section('content')
@php
    $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫';
    $methods = ['cod' => 'COD', 'sepay' => 'SePay', 'cash' => 'Tiền mặt', 'payos' => 'PayOS (cũ)'];
    $payLabels = ['pending' => 'Chưa thanh toán', 'paid' => 'Đã thanh toán', 'failed' => 'Thất bại'];
    $payClass = ['pending' => 'bg-warning text-dark', 'paid' => 'bg-success', 'failed' => 'bg-danger'];
    $f = fn ($k) => $filters[$k] ?? '';
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Đơn hàng</h1>
    <a href="{{ route('admin.orders.export', request()->query()) }}" class="btn btn-outline-dark btn-sm">
        <i class="bi bi-download"></i> Xuất CSV
    </a>
</div>

{{-- Tab lọc nhanh theo trạng thái kèm số lượng --}}
<ul class="nav nav-pills flex-wrap gap-1 mb-3">
    <li class="nav-item">
        <a class="nav-link py-1 px-2 small {{ $f('status') === '' && empty($filters['refund_needed']) ? 'active bg-dark' : 'text-dark border bg-white' }}"
           href="{{ route('admin.orders.index') }}">
            Tất cả <span class="badge bg-secondary ms-1">{{ $totalAllOrders }}</span>
        </a>
    </li>
    @foreach ($statuses as $val => $label)
        <li class="nav-item">
            <a class="nav-link py-1 px-2 small {{ $f('status') === $val && empty($filters['refund_needed']) ? 'active bg-dark' : 'text-dark border bg-white' }}"
               href="{{ route('admin.orders.index', ['status' => $val]) }}">
                {{ $label }} <span class="badge bg-secondary ms-1">{{ $statusCounts[$val] ?? 0 }}</span>
            </a>
        </li>
    @endforeach
    @if ($refundNeededCount > 0)
        <li class="nav-item">
            <a class="nav-link py-1 px-2 small {{ !empty($filters['refund_needed']) ? 'active bg-danger' : 'text-danger border border-danger bg-white' }}"
               href="{{ route('admin.orders.index', ['refund_needed' => 1]) }}">
                Cần hoàn tiền <span class="badge bg-danger ms-1">{{ $refundNeededCount }}</span>
            </a>
        </li>
    @endif
</ul>

<form method="GET" class="adm-filter-card row g-2">
    @if (!empty($filters['refund_needed']))
        <input type="hidden" name="refund_needed" value="1">
    @endif
    <div class="col-md-2"><input type="text" name="q" value="{{ $f('q') }}" class="form-control" placeholder="Mã đơn / tên / SĐT"></div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Mọi trạng thái</option>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected($f('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-1">
        <select name="payment_status" class="form-select">
            <option value="">Mọi TT</option>
            @foreach ($payLabels as $value => $label)
                <option value="{{ $value }}" @selected($f('payment_status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="channel" class="form-select">
            <option value="">Mọi kênh</option>
            @foreach (\App\Models\Order::CHANNELS as $val => $label)
                <option value="{{ $val }}" @selected($f('channel') === $val)>{{ $label }}</option>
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
                    <td class="fw-semibold">
                        {{ $o->order_code }}
                        @if ($o->isPos())
                            <span class="badge bg-warning-subtle text-dark border ms-1 fw-normal">Tại quầy</span>
                        @endif
                    </td>
                    <td>
                        @if ($o->isPos())
                            {{ $o->shipping_name }}
                            <div class="text-muted small">Thu ngân: {{ $o->user?->full_name ?? 'Admin' }}</div>
                        @else
                            {{ $o->user?->full_name ?? 'Khách' }}
                            <div class="text-muted small">{{ $o->shipping_phone }}</div>
                        @endif
                    </td>
                    <td>{{ $money($o->total_amount) }}</td>
                    <td>
                        {{ $methods[$o->payment_method] ?? $o->payment_method }}
                        <span class="badge {{ $payClass[$o->payment_status] ?? 'bg-secondary' }}">{{ $payLabels[$o->payment_status] ?? $o->payment_status }}</span>
                    </td>
                    <td>
                        {{ $o->status_label }}
                        @if ($o->status === \App\Models\Order::CANCELLED && $o->payment_status === 'paid')
                            <span class="badge bg-danger ms-1">Cần hoàn tiền</span>
                        @endif
                    </td>
                    <td class="small text-nowrap">{{ $o->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.orders.print', $o) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="In phiếu"><i class="bi bi-printer"></i></a>
                        <a href="{{ route('admin.orders.show', $o) }}" class="btn btn-sm btn-outline-dark">Chi tiết</a>
                    </td>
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
