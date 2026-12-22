@extends('layouts.admin')
@section('title', 'Đơn ' . $order->order_code)

@section('content')
@php
    $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫';
    $methods = ['cod' => 'Thanh toán khi nhận hàng (COD)', 'sepay' => 'Chuyển khoản VietQR (SePay)', 'cash' => 'Tiền mặt (Tại quầy)', 'payos' => 'Chuyển khoản online (PayOS cũ)'];
    $payLabels = ['pending' => 'Chưa thanh toán', 'paid' => 'Đã thanh toán', 'failed' => 'Thất bại'];
    $needsRefund = $order->status === \App\Models\Order::CANCELLED && $order->payment_status === 'paid';
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">
        Đơn {{ $order->order_code }}
        @if ($order->isPos())
            <span class="badge bg-warning-subtle text-dark border fs-6 align-middle ms-1">Tại quầy</span>
        @endif
    </h1>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.orders.print', ['order' => $order, 'format' => 'receipt']) }}" target="_blank" class="btn btn-adm-gold btn-sm">
            <i class="bi bi-receipt"></i> In hóa đơn K80
        </a>
        <a href="{{ route('admin.orders.print', ['order' => $order, 'format' => 'a4']) }}" target="_blank" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-printer"></i> In phiếu A4
        </a>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Danh sách
        </a>
    </div>
</div>

@if ($needsRefund)
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div><strong>Cần hoàn tiền thủ công:</strong> Đơn hàng đã hủy nhưng hệ thống ghi nhận khách <strong>đã thanh toán</strong> online. Vui lòng kiểm tra sao kê và hoàn tiền cho khách.</div>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Sản phẩm</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Sản phẩm</th><th class="text-end">Đơn giá</th><th class="text-end">SL</th><th class="text-end">Thành tiền</th></tr></thead>
                    <tbody>
                    @forelse ($order->items as $item)
                        <tr>
                            <td>
                                <img src="{{ $item->product?->imageUrl(160) ?? asset('images/placeholder-product.svg') }}" alt="" width="40" height="40" class="rounded object-fit-cover me-2 border">
                                {{ $item->product_name }}
                            </td>
                            <td class="text-end">{{ $money($item->unit_price) }}</td>
                            <td class="text-end">{{ $item->quantity }}</td>
                            <td class="text-end">{{ $money($item->subtotal) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Đơn không có sản phẩm</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top">
                <dl class="row mb-0 justify-content-end text-end">
                    <dt class="col-8 fw-normal">Tạm tính</dt><dd class="col-4">{{ $money($order->subtotal) }}</dd>
                    <dt class="col-8 fw-normal">Giảm giá @if ($order->coupon?->coupon_code) ({{ $order->coupon->coupon_code }}) @endif</dt>
                    <dd class="col-4">-{{ $money($order->discount_amount) }}</dd>
                    <dt class="col-8 fw-normal">Phí vận chuyển</dt><dd class="col-4">{{ $money($order->shipping_fee) }}</dd>
                    <dt class="col-8">Tổng cộng</dt><dd class="col-4 fw-bold fs-5">{{ $money($order->total_amount) }}</dd>
                </dl>
            </div>
        </div>

        @if ($order->payments->isNotEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Lịch sử giao dịch</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Phương thức</th><th>Mã giao dịch</th><th class="text-end">Số tiền</th><th>Trạng thái</th><th>Thanh toán lúc</th></tr></thead>
                        <tbody>
                        @foreach ($order->payments as $pay)
                            <tr>
                                <td class="text-uppercase">{{ $pay->payment_method }}</td>
                                <td>{{ $pay->transaction_id ?? '—' }}</td>
                                <td class="text-end">{{ $money($pay->amount) }}</td>
                                <td>{{ $pay->status }}</td>
                                <td class="small">{{ $pay->paid_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Tóm tắt</div>
            <div class="card-body small">
                <div class="mb-1">Ngày đặt: <strong>{{ $order->created_at?->format('d/m/Y H:i') }}</strong></div>
                <div class="mb-1">Trạng thái: <span class="badge bg-dark">{{ $order->status_label }}</span></div>
                <div class="mb-1">Thanh toán: {{ $methods[$order->payment_method] ?? $order->payment_method }}</div>
                <div class="mb-1">Tình trạng: <strong>{{ $payLabels[$order->payment_status] ?? $order->payment_status }}</strong></div>
                @if ($order->cancelled_at)
                    <div class="text-danger">Đã hủy lúc {{ $order->cancelled_at->format('d/m/Y H:i') }}</div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Cập nhật trạng thái</div>
            <div class="card-body">
                @if (!empty($advanceStatuses) || $canCancel)
                    @foreach ($advanceStatuses as $nextCode => $nextLabel)
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mb-2">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $nextCode }}">
                            <button class="btn btn-dark w-100">
                                <i class="bi bi-arrow-right-circle me-1"></i> Chuyển sang: {{ $nextLabel }}
                            </button>
                        </form>
                    @endforeach

                    @if ($canCancel)
                        <hr class="my-3">
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}"
                              onsubmit="return confirm('Hủy đơn hàng này? Kho và mã giảm giá sẽ được hoàn lại.');">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ \App\Models\Order::CANCELLED }}">
                            <label for="cancel_reason" class="form-label small text-muted mb-1">Lý do hủy (gửi vào email khách)</label>
                            <input type="text" id="cancel_reason" name="cancel_reason" maxlength="255"
                                   class="form-control form-control-sm mb-2" placeholder="VD: Khách hẹn giao lại / hết hàng...">
                            <button class="btn btn-outline-danger w-100 btn-sm">
                                <i class="bi bi-x-circle me-1"></i> Hủy đơn hàng
                            </button>
                        </form>
                    @endif
                @else
                    <p class="text-muted mb-0 small">Đơn hàng đã kết thúc, hoặc đang chờ thanh toán online nên chưa thể chuyển tiếp.</p>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">{{ $order->isPos() ? 'Thu ngân &amp; Khách tại quầy' : 'Khách hàng &amp; giao hàng' }}</div>
            <div class="card-body small">
                <div class="mb-2">
                    {{ $order->isPos() ? 'Thu ngân' : 'Tài khoản' }}: {{ $order->user?->full_name ?? 'Khách' }}
                    @if ($order->user)
                        <br><span class="text-muted">{{ $order->user->email }}</span>
                        <br><a href="{{ route('admin.users.show', $order->user) }}" class="small">Xem hồ sơ khách</a>
                    @endif
                </div>
                <div><strong>{{ $order->shipping_name }}</strong></div>
                <div>{{ $order->shipping_phone }}</div>
                <div class="mb-2">{{ $order->shipping_address }}</div>
                @if (filled($order->note))
                    <div class="text-muted">Ghi chú: {!! nl2br(e($order->note)) !!}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
