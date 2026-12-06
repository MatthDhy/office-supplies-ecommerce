@extends('layouts.admin')
@section('title', 'Người dùng: ' . $user->full_name)

@section('content')
@php $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫'; @endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ $user->full_name }}</h1>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Danh sách</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Thông tin cá nhân</div>
            <div class="card-body">
                <dl class="row mb-3">
                    <dt class="col-4 fw-normal text-muted">Họ tên</dt><dd class="col-8">{{ $user->full_name }}</dd>
                    <dt class="col-4 fw-normal text-muted">Email</dt><dd class="col-8">{{ $user->email }}</dd>
                    <dt class="col-4 fw-normal text-muted">SĐT</dt><dd class="col-8">{{ $user->phone ?? '—' }}</dd>
                    <dt class="col-4 fw-normal text-muted">Trạng thái</dt>
                    <dd class="col-8"><span class="badge {{ $user->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ $user->status === 'active' ? 'Hoạt động' : 'Đã khóa' }}</span></dd>
                    <dt class="col-4 fw-normal text-muted">Tham gia</dt><dd class="col-8">{{ $user->created_at?->format('d/m/Y H:i') }}</dd>
                </dl>
                <form action="{{ route('admin.users.toggle', $user) }}" method="POST"
                      onsubmit="return confirm('{{ $user->status === 'active' ? 'Khóa' : 'Mở khóa' }} tài khoản này?');">
                    @csrf @method('PATCH')
                    <button class="btn {{ $user->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $user->status === 'active' ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="text-muted small">Tổng chi tiêu (đơn đã thanh toán, chưa hủy)</div>
                <div class="h3 mb-0">{{ $money($totalSpent) }}</div>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Sổ địa chỉ</div>
            <ul class="list-group list-group-flush">
                @forelse ($user->addresses as $a)
                    <li class="list-group-item">
                        <strong>{{ $a->receiver_name }}</strong> · {{ $a->receiver_phone }}
                        @if ($a->is_default) <span class="badge bg-dark ms-1">Mặc định</span> @endif
                        <div class="text-muted small">{{ $a->address }}</div>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Chưa lưu địa chỉ nào</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Lịch sử đơn hàng</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Mã đơn</th><th>Tổng tiền</th><th>Trạng thái</th><th>Ngày đặt</th></tr></thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $o) }}">{{ $o->order_code }}</a></td>
                    <td>{{ $money($o->total_amount) }}</td>
                    <td>{{ $o->status_label }}</td>
                    <td class="small">{{ $o->created_at?->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Chưa có đơn hàng</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
