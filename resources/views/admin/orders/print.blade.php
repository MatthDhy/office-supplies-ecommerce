<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Phiếu giao hàng {{ $order->order_code }} — Paper Club</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; color: #171717; }
        .sheet { max-width: 780px; margin: 24px auto; background: #fff; padding: 32px; border: 1px solid #dee2e6; border-radius: 12px; }
        @media print {
            body { background: #fff; }
            .sheet { margin: 0; border: 0; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
@php $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫'; @endphp

<div class="sheet">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1">PAPER CLUB — PHIẾU GIAO HÀNG</h1>
            <div class="small text-muted">Cửa hàng văn phòng phẩm · hello@paperclub.example</div>
        </div>
        <div class="text-end">
            <div class="fw-bold fs-5">{{ $order->order_code }}</div>
            <div class="small text-muted">Ngày đặt: {{ $order->created_at?->format('d/m/Y H:i') }}</div>
        </div>
    </div>

    <div class="row g-3 mb-4 small">
        <div class="col-sm-7">
            <div class="text-uppercase text-muted fw-bold mb-1">Người nhận</div>
            <div class="fw-bold">{{ $order->shipping_name }}</div>
            <div>SĐT: {{ $order->shipping_phone }}</div>
            <div>Địa chỉ: {{ $order->shipping_address }}</div>
            @if (filled($order->note))
                <div class="mt-1">Ghi chú: {!! nl2br(e($order->note)) !!}</div>
            @endif
        </div>
        <div class="col-sm-5 text-sm-end">
            <div class="text-uppercase text-muted fw-bold mb-1">Thanh toán</div>
            <div>Hình thức: <strong>{{ strtoupper($order->payment_method) }}</strong></div>
            <div>Trạng thái: <strong>{{ $order->payment_status === 'paid' ? 'Đã thanh toán' : 'Thu hộ / Chờ thanh toán' }}</strong></div>
            <div>Trạng thái đơn: <strong>{{ $order->status_label }}</strong></div>
        </div>
    </div>

    <table class="table table-bordered align-middle mb-3">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Sản phẩm</th>
                <th class="text-end">Đơn giá</th>
                <th class="text-end">SL</th>
                <th class="text-end">Thành tiền</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($order->items as $idx => $item)
            <tr>
                <td>{{ $idx + 1 }}</td>
                <td>{{ $item->product_name }}</td>
                <td class="text-end">{{ $money($item->unit_price) }}</td>
                <td class="text-end">{{ $item->quantity }}</td>
                <td class="text-end">{{ $money($item->subtotal) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="row justify-content-end mb-4">
        <div class="col-sm-6">
            <dl class="row mb-0 small">
                <dt class="col-7 fw-normal">Tạm tính</dt><dd class="col-5 text-end">{{ $money($order->subtotal) }}</dd>
                @if ($order->discount_amount > 0)
                    <dt class="col-7 fw-normal">Giảm giá {{ $order->coupon?->coupon_code ? '(' . $order->coupon->coupon_code . ')' : '' }}</dt>
                    <dd class="col-5 text-end">-{{ $money($order->discount_amount) }}</dd>
                @endif
                <dt class="col-7 fw-normal">Phí vận chuyển</dt><dd class="col-5 text-end">{{ $money($order->shipping_fee) }}</dd>
                <dt class="col-7 fs-6">Tổng thanh toán</dt><dd class="col-5 text-end fw-bold fs-6">{{ $money($order->total_amount) }}</dd>
                @if ($order->payment_method === 'cod' && $order->payment_status !== 'paid')
                    <dt class="col-7 text-danger">Tiền thu hộ (COD)</dt>
                    <dd class="col-5 text-end text-danger fw-bold">{{ $money($order->total_amount) }}</dd>
                @endif
            </dl>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center pt-3 border-top no-print">
        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">Quay lại đơn hàng</a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm">In phiếu ngay</button>
    </div>
</div>
</body>
</html>
