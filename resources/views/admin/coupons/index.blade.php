@extends('layouts.admin')
@section('title', 'Mã giảm giá')

@section('content')
@php $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫'; @endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Mã giảm giá</h1>
    <a href="{{ route('admin.coupons.create') }}" class="btn btn-dark"><i class="bi bi-plus-lg"></i> Thêm mã</a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5"><input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Tìm theo mã"></div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Tất cả trạng thái</option>
            <option value="active" @selected($filters['status'] === 'active')>Hoạt động</option>
            <option value="inactive" @selected($filters['status'] === 'inactive')>Tạm tắt</option>
        </select>
    </div>
    <div class="col-md-4">
        <button class="btn btn-dark">Lọc</button>
        <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary">Xóa lọc</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Mã</th><th>Loại &amp; mức giảm</th><th>Đơn tối thiểu</th><th>Đã dùng / Giới hạn</th><th>Hiệu lực</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            @forelse ($coupons as $c)
                <tr>
                    <td class="fw-semibold">{{ $c->code }}</td>
                    <td>
                        @if ($c->type === 'percent')
                            {{ $c->value }}%
                            @if ($c->max_discount_amount) <span class="text-muted small">(tối đa {{ $money($c->max_discount_amount) }})</span> @endif
                        @else
                            {{ $money($c->value) }}
                        @endif
                    </td>
                    <td>{{ $money($c->minimum_order_amount) }}</td>
                    <td>{{ $c->used_count }} / {{ $c->max_uses ?? '∞' }}</td>
                    <td class="small text-nowrap">
                        {{ $c->starts_at?->format('d/m/Y H:i') ?? '—' }}<br>→ {{ $c->expires_at?->format('d/m/Y H:i') ?? '—' }}
                    </td>
                    <td><span class="badge {{ $c->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $c->status === 'active' ? 'Hoạt động' : 'Tạm tắt' }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.coupons.edit', $c) }}" class="btn btn-sm btn-outline-dark">Sửa</a>
                        <form action="{{ route('admin.coupons.destroy', $c) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Xóa mã giảm giá này? Mã đã từng dùng sẽ chỉ chuyển sang tạm tắt.');">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Chưa có mã giảm giá nào</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $coupons->links() }}</div>
@endsection
