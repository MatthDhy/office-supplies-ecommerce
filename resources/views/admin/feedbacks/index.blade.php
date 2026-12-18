@extends('layouts.admin')
@section('title', 'Góp ý & tư vấn')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Góp ý &amp; tư vấn</h1>
    <span class="text-muted small">Tổng: {{ $feedbacks->total() }} yêu cầu</span>
</div>

<form method="GET" class="adm-filter-card row g-2">
    <div class="col-md-4">
        <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Tìm theo tên, SĐT, sản phẩm, nội dung">
    </div>
    <div class="col-md-3">
        <select name="type" class="form-select">
            <option value="">Mọi loại yêu cầu</option>
            @foreach (\App\Models\Feedback::TYPES as $key => $label)
                <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Mọi trạng thái</option>
            @foreach (\App\Models\Feedback::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <button class="btn btn-dark">Lọc</button>
        <a href="{{ route('admin.feedbacks.index') }}" class="btn btn-outline-secondary">Xóa lọc</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Khách hàng</th>
                    <th>Loại yêu cầu</th>
                    <th>Nội dung</th>
                    <th>Trạng thái</th>
                    <th>Thời gian</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($feedbacks as $fb)
                <tr>
                    <td class="text-muted small">#{{ $fb->id }}</td>
                    <td>
                        <div class="fw-semibold">{{ $fb->name }}</div>
                        <div class="small text-muted">{{ $fb->phone }}@if ($fb->email) · {{ $fb->email }}@endif</div>
                    </td>
                    <td class="small" style="max-width:210px">
                        <div>{{ $fb->type_label }}</div>
                        @if ($fb->product_wanted)
                            <div class="text-primary fw-semibold mt-1">SP: {{ $fb->product_wanted }}</div>
                        @endif
                    </td>
                    <td style="max-width:300px" class="small text-break">
                        {{ \Illuminate\Support\Str::limit($fb->message, 110) }}
                    </td>
                    <td><span class="badge {{ $fb->status_badge }}">{{ $fb->status_label }}</span></td>
                    <td class="small text-nowrap">{{ $fb->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.feedbacks.show', $fb) }}" class="btn btn-sm btn-outline-dark">Chi tiết</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Chưa có góp ý hoặc yêu cầu tư vấn nào</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $feedbacks->links() }}</div>
@endsection
