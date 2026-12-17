@extends('layouts.admin')
@section('title', 'Đối soát Webhook SePay')

@section('content')
@php $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫'; @endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 mb-0">Đối soát Webhook SePay</h1>
        <div class="text-muted small">Lưu mọi thông báo giao dịch từ SePay: tiền lệch, chuyển trùng lần 2, tiền về sau khi hủy hoặc sai nội dung.</div>
    </div>
    @if ($anomalyCount > 0)
        <a href="{{ route('admin.payment-events.index', ['only_anomalies' => 1]) }}" class="btn btn-danger btn-sm">
            <i class="bi bi-exclamation-triangle"></i> Xem {{ $anomalyCount }} bất thường
        </a>
    @endif
</div>

<form method="GET" class="adm-filter-card row g-2 align-items-center">
    <div class="col-md-4">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Tìm mã đơn, mã giao dịch, nội dung CK">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Tất cả kết quả</option>
            @foreach ($statuses as $val => $label)
                <option value="{{ $val }}" @selected(($filters['status'] ?? '') === $val)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="only_anomalies" id="only_anomalies" value="1" @checked(!empty($filters['only_anomalies']))>
            <label class="form-check-label" for="only_anomalies">Chỉ xem giao dịch bất thường</label>
        </div>
    </div>
    <div class="col-md-2 d-flex gap-2">
        <button class="btn btn-dark">Lọc</button>
        <a href="{{ route('admin.payment-events.index') }}" class="btn btn-outline-secondary">Xóa lọc</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Thời gian</th>
                    <th>Mã đơn / GD</th>
                    <th class="text-end">Tiền nhận</th>
                    <th class="text-end">Tiền đơn</th>
                    <th>Trạng thái</th>
                    <th>Nội dung CK &amp; Ghi chú</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($events as $ev)
                <tr>
                    <td class="small text-nowrap">{{ $ev->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td>
                        @if ($ev->order)
                            <a href="{{ route('admin.orders.show', $ev->order) }}" class="fw-semibold">{{ $ev->order_code }}</a>
                        @else
                            <span class="fw-semibold text-muted">{{ $ev->order_code ?? '—' }}</span>
                        @endif
                        <div class="small text-muted">{{ $ev->transaction_id ?? ('sepay_id: ' . ($ev->sepay_id ?? '—')) }}</div>
                    </td>
                    <td class="text-end fw-semibold text-nowrap">{{ $money($ev->amount) }}</td>
                    <td class="text-end text-nowrap">{{ $ev->expected_amount !== null ? $money($ev->expected_amount) : '—' }}</td>
                    <td><span class="badge {{ $ev->status_badge }}">{{ $ev->status_label }}</span></td>
                    <td style="max-width: 360px;">
                        @if ($ev->content)
                            <div class="small text-break"><code>{{ $ev->content }}</code></div>
                        @endif
                        <div class="small text-muted">{{ $ev->note }}</div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Chưa ghi nhận sự kiện webhook nào</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $events->links() }}</div>
@endsection
