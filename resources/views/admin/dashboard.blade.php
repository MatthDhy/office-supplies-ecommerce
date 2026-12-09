@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
<h1 class="h3 mb-4">Dashboard</h1>

<div class="row g-3 mb-4">
    @foreach ([
        ['Tổng doanh thu', number_format($totalRevenue, 0, ',', '.') . '₫'],
        ['Tổng đơn hàng', $totalOrders],
        ['Đơn chờ xử lý', $newOrders],
        ['Người dùng', $totalUsers],
        ['Sản phẩm', $totalProducts],
    ] as [$label, $value])
        <div class="col-6 col-lg"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">{{ $label }}</div>
            <div class="h4 mb-0">{{ $value }}</div>
        </div></div></div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Doanh thu 12 tháng gần nhất</div>
            <div class="card-body"><canvas id="revenueChart" height="120"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Top 5 sản phẩm bán chạy</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Sản phẩm</th><th class="text-end">Đã bán</th><th class="text-end">Doanh thu</th></tr></thead>
                    <tbody>
                    @forelse ($topProducts as $p)
                        <tr>
                            <td>{{ $p->name }}</td>
                            <td class="text-end">{{ number_format($p->sold) }}</td>
                            <td class="text-end">{{ number_format($p->revenue, 0, ',', '.') }}₫</td>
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

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Đơn hàng gần đây</div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Mã đơn</th><th>Khách</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead>
            <tbody>
            @forelse ($recentOrders as $o)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $o) }}">{{ $o->order_code }}</a></td>
                    <td>{{ $o->user?->full_name ?? 'Khách' }}</td>
                    <td>{{ number_format($o->total_amount, 0, ',', '.') }}₫</td>
                    <td>{{ $o->status_label }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Chưa có đơn hàng</td></tr>
            @endforelse
            </tbody>
        </table>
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
        datasets: [{ label: 'Doanh thu (₫)', data: @json($chartData), backgroundColor: 'rgba(33,37,41,.85)', borderRadius: 4 }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { callback: v => Number(v).toLocaleString('vi-VN') } } }
    }
});
</script>
@endpush
