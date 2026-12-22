<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ($format ?? 'a4') === 'receipt' ? 'Hóa đơn K80' : 'Phiếu giao hàng' }} {{ $order->order_code }} — {{ config('shop.brand_short', 'Paper Club') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; color: #171717; }
        .sheet { max-width: 780px; margin: 24px auto; background: #fff; padding: 32px; border: 1px solid #dee2e6; border-radius: 12px; }
        .receipt {
            max-width: 80mm;
            margin: 20px auto;
            background: #fff;
            padding: 12px 10px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 12px;
            line-height: 1.35;
        }
        .receipt-hr { border-top: 1px dashed #333; margin: 8px 0; }
        .receipt table { width: 100%; border-collapse: collapse; font-size: 11.5px; }
        .receipt th, .receipt td { padding: 3px 0; vertical-align: top; }
        .toolbar-wrap { max-width: 780px; margin: 16px auto 0; }
        @media print {
            @page {
                size: {{ ($format ?? 'a4') === 'receipt' ? '80mm auto' : 'A4 portrait' }};
                margin: {{ ($format ?? 'a4') === 'receipt' ? '3mm' : '10mm' }};
            }
            body { background: #fff !important; }
            .sheet, .receipt { margin: 0 !important; border: 0 !important; padding: 0 !important; max-width: 100% !important; box-shadow: none !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
@php
    $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫';
    $fmt = $format ?? ($order->isPos() ? 'receipt' : 'a4');
    $methodLabels = ['cod' => 'COD', 'sepay' => 'Chuyển khoản QR', 'cash' => 'Tiền mặt', 'payos' => 'PayOS (cũ)'];
    $shopName = (string) config('shop.brand_short', 'PAPER CLUB');
    $shopAddr = (string) config('shop.address', '');
    $shopPhone = (string) config('shop.phone', '');
    $shopEmail = (string) config('shop.email', '');
@endphp

<div class="toolbar-wrap px-2 d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
    <div class="btn-group btn-group-sm">
        <a href="{{ route('admin.orders.print', ['order' => $order, 'format' => 'receipt']) }}"
           class="btn {{ $fmt === 'receipt' ? 'btn-dark' : 'btn-outline-dark' }}">Khổ K80 (Nhiệt)</a>
        <a href="{{ route('admin.orders.print', ['order' => $order, 'format' => 'a4']) }}"
           class="btn {{ $fmt === 'a4' ? 'btn-dark' : 'btn-outline-dark' }}">Khổ A4 (Phiếu giao)</a>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">Quay lại đơn hàng</a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm">In ngay</button>
    </div>
</div>

@if ($fmt === 'receipt')
    <div class="receipt">
        <div class="text-center">
            <div style="font-size:15px;font-weight:700;letter-spacing:.05em">{{ $shopName }}</div>
            @if ($shopAddr) <div>{{ $shopAddr }}</div> @endif
            @if ($shopPhone) <div>ĐT: {{ $shopPhone }}</div> @endif
            <div class="fw-bold mt-2">HÓA ĐƠN BÁN HÀNG{{ $order->isPos() ? ' TẠI QUẦY' : '' }}</div>
        </div>

        <div class="receipt-hr"></div>
        <div><strong>Mã đơn:</strong> {{ $order->order_code }}</div>
        <div><strong>Ngày:</strong> {{ $order->created_at?->format('d/m/Y H:i') }}</div>
        <div><strong>{{ $order->isPos() ? 'Thu ngân' : 'Khách hàng' }}:</strong> {{ $order->isPos() ? ($order->user?->full_name ?? 'Admin') : $order->shipping_name }}</div>
        @if ($order->isPos() && $order->shipping_name !== 'Khách lẻ')
            <div><strong>Khách:</strong> {{ $order->shipping_name }}</div>
        @endif
        <div><strong>TT:</strong> {{ $methodLabels[$order->payment_method] ?? strtoupper($order->payment_method) }} ({{ $order->payment_status === 'paid' ? 'Đã trả' : 'Chưa trả' }})</div>

        <div class="receipt-hr"></div>
        <table>
            <thead>
                <tr style="border-bottom:1px solid #222">
                    <th class="text-start">Mặt hàng</th>
                    <th class="text-end">SL</th>
                    <th class="text-end">T.Tiền</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        <div>{{ $item->product_name }}</div>
                        <div style="color:#555;font-size:10.5px">{{ $money($item->unit_price) }}</div>
                    </td>
                    <td class="text-end">{{ $item->quantity }}</td>
                    <td class="text-end">{{ $money($item->subtotal) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <div class="receipt-hr"></div>
        <table>
            <tr>
                <td>Tạm tính</td>
                <td class="text-end">{{ $money($order->subtotal) }}</td>
            </tr>
            @if ($order->discount_amount > 0)
                <tr>
                    <td>Giảm giá</td>
                    <td class="text-end">-{{ $money($order->discount_amount) }}</td>
                </tr>
            @endif
            @if ($order->shipping_fee > 0)
                <tr>
                    <td>Phí vận chuyển</td>
                    <td class="text-end">{{ $money($order->shipping_fee) }}</td>
                </tr>
            @endif
            <tr style="font-size:14px;font-weight:700">
                <td>TỔNG CỘNG</td>
                <td class="text-end">{{ $money($order->total_amount) }}</td>
            </tr>
        </table>

        @if (filled($order->note))
            <div class="receipt-hr"></div>
            <div><strong>Ghi chú:</strong> {!! nl2br(e($order->note)) !!}</div>
        @endif

        <div class="receipt-hr"></div>
        <div class="text-center" style="font-size:11px">
            <div>Cảm ơn quý khách đã mua hàng!</div>
            <div>Hẹn gặp lại tại {{ $shopName }}</div>
        </div>
    </div>
@else
    <div class="sheet">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
            <div>
                <h1 class="h4 fw-bold mb-1">{{ $shopName }} — {{ $order->isPos() ? 'HÓA ĐƠN BÁN LẺ' : 'PHIẾU GIAO HÀNG' }}</h1>
                <div class="small text-muted">Cửa hàng văn phòng phẩm · {{ $shopEmail }}</div>
            </div>
            <div class="text-end">
                <div class="fw-bold fs-5">{{ $order->order_code }}</div>
                <div class="small text-muted">Ngày: {{ $order->created_at?->format('d/m/Y H:i') }}</div>
            </div>
        </div>

        <div class="row g-3 mb-4 small">
            <div class="col-sm-7">
                <div class="text-uppercase text-muted fw-bold mb-1">{{ $order->isPos() ? 'Khách tại quầy' : 'Người nhận' }}</div>
                <div class="fw-bold">{{ $order->shipping_name }}</div>
                <div>SĐT: {{ $order->shipping_phone }}</div>
                <div>Địa chỉ: {{ $order->shipping_address }}</div>
                @if (filled($order->note))
                    <div class="mt-1">Ghi chú: {!! nl2br(e($order->note)) !!}</div>
                @endif
            </div>
            <div class="col-sm-5 text-sm-end">
                <div class="text-uppercase text-muted fw-bold mb-1">Thanh toán</div>
                <div>Kênh: <strong>{{ $order->channel_label }}</strong></div>
                <div>Hình thức: <strong>{{ $methodLabels[$order->payment_method] ?? strtoupper($order->payment_method) }}</strong></div>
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
    </div>
@endif
</body>
</html>
