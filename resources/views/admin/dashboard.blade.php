@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Dashboard</h1>
        <p class="text-muted small mb-0">Tổng quan doanh thu, đơn hàng và tình trạng kho hàng.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if ($refundNeededCount > 0)
            <a href="{{ route('admin.orders.index', ['refund_needed' => 1]) }}" class="btn btn-sm btn-danger">
                <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>{{ $refundNeededCount }} đơn cần hoàn tiền
            </a>
        @endif
        @if ($paymentAnomalyCount > 0)
            <a href="{{ route('admin.payment-events.index', ['only_anomalies' => 1]) }}" class="btn btn-sm btn-adm-gold">
                <i class="bi bi-bank me-1" aria-hidden="true"></i>{{ $paymentAnomalyCount }} giao dịch SePay bất thường
            </a>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach ([
        ['Tổng doanh thu', number_format($totalRevenue, 0, ',', '.') . '₫', 'bi-currency-exchange', 'gold', true],
        ['Tổng đơn hàng',  number_format($totalOrders),                      'bi-receipt',           'forest', false],
        ['Đơn chờ xử lý',  number_format($newOrders),                        'bi-hourglass-split',   'gold', true],
        ['Người dùng',     number_format($totalUsers),                       'bi-people',            'forest', false],
        ['Sản phẩm',       number_format($totalProducts),                    'bi-box-seam',          'forest', false],
    ] as [$label, $value, $icon, $iconTone, $isGold])
        <div class="col-6 col-xl">
            <div class="card adm-kpi {{ $isGold ? 'adm-kpi--gold' : '' }} h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="adm-kpi__icon adm-kpi__icon--{{ $iconTone }}" aria-hidden="true">
                        <i class="bi {{ $icon }}"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="h5 mb-0 adm-kpi__val text-truncate">{{ $value }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart-line me-2 text-success" aria-hidden="true"></i>Doanh thu 12 tháng gần nhất</span>
                <span class="badge rounded-pill" style="background:var(--adm-forest-soft);color:var(--adm-forest);">VNĐ</span>
            </div>
            <div class="card-body"><canvas id="revenueChart" height="120"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header fw-semibold">
                <i class="bi bi-trophy me-2 text-warning" aria-hidden="true"></i>Top 5 sản phẩm bán chạy
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Sản phẩm</th><th class="text-end">Đã bán</th><th class="text-end">Doanh thu</th></tr></thead>
                    <tbody>
                    @forelse ($topProducts as $p)
                        <tr>
                            <td class="small fw-medium">{{ $p->name }}</td>
                            <td class="text-end">{{ number_format($p->sold) }}</td>
                            <td class="text-end fw-semibold">{{ number_format($p->revenue, 0, ',', '.') }}₫</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">Chưa có dữ liệu bán hàng</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-clock-history me-2" aria-hidden="true"></i>Đơn hàng gần đây</span>
                <a href="{{ route('admin.orders.index') }}" class="small fw-semibold">Xem tất cả</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>Mã đơn</th><th>Khách</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                    @forelse ($recentOrders as $o)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $o) }}" class="fw-semibold">{{ $o->order_code }}</a></td>
                            <td>{{ $o->user?->full_name ?? 'Khách' }}</td>
                            <td class="fw-semibold">{{ number_format($o->total_amount, 0, ',', '.') }}₫</td>
                            <td><span class="badge rounded-pill" style="background:var(--adm-forest-soft);color:var(--adm-forest);">{{ $o->status_label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Chưa có đơn hàng</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-box-seam text-warning me-2" aria-hidden="true"></i>Cảnh báo sắp hết hàng (≤ 10)</span>
                <a href="{{ route('admin.products.index', ['stock_state' => 'low']) }}" class="small fw-semibold">Quản lý kho</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead><tr><th>Sản phẩm</th><th class="text-end">Tồn</th><th class="text-end">Thao tác</th></tr></thead>
                    <tbody>
                    @forelse ($lowStockProducts as $lp)
                        <tr>
                            <td>
                                <div class="fw-semibold small">{{ $lp->name }}</div>
                                <div class="text-muted" style="font-size:11px">{{ $lp->category?->name }}</div>
                            </td>
                            <td class="text-end">
                                <span class="badge {{ $lp->stock <= 0 ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $lp->stock }}</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.products.edit', $lp) }}" class="btn btn-sm btn-outline-dark">Nhập hàng</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">Kho hàng đang ổn định</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: @json($chartLabels),
        datasets: [{
            label: 'Doanh thu (₫)',
            data: @json($chartData),
            backgroundColor: '#1B4332',
            hoverBackgroundColor: '#E9C46A',
            borderRadius: 6,
            maxBarThickness: 32
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false } },
            y: {
                beginAtZero: true,
                grid: { color: '#EDF1EE' },
                ticks: { callback: v => Number(v).toLocaleString('vi-VN') }
            }
        }
    }
});
</script>
@endpush
