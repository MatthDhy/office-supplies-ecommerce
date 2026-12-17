@extends('layouts.admin')
@section('title', 'Đánh giá')

@section('content')
<h1 class="h3 mb-3">Đánh giá</h1>

<form method="GET" class="adm-filter-card row g-2">
    <div class="col-md-4"><input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Tìm theo nhận xét, sản phẩm, người dùng"></div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Mọi trạng thái</option>
            <option value="visible" @selected($filters['status'] === 'visible')>Đang hiện</option>
            <option value="hidden" @selected($filters['status'] === 'hidden')>Đã ẩn</option>
        </select>
    </div>
    <div class="col-md-2">
        <select name="rating" class="form-select">
            <option value="">Mọi số sao</option>
            @for ($i = 5; $i >= 1; $i--)
                <option value="{{ $i }}" @selected($filters['rating'] === $i)>{{ $i }} sao</option>
            @endfor
        </select>
    </div>
    <div class="col-md-4">
        <button class="btn btn-dark">Lọc</button>
        <a href="{{ route('admin.reviews.index') }}" class="btn btn-outline-secondary">Xóa lọc</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Sản phẩm</th><th>Người đánh giá</th><th>Số sao</th><th>Nhận xét</th><th>Trạng thái</th><th>Ngày tạo</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            @forelse ($reviews as $r)
                <tr>
                    <td>
                        @if ($r->product)
                            <a href="{{ route('admin.products.edit', $r->product) }}" class="text-decoration-none fw-semibold">{{ $r->product->name }}</a>
                        @else
                            <span class="text-muted">Đã xóa</span>
                        @endif
                    </td>
                    <td>
                        @if ($r->user)
                            <a href="{{ route('admin.users.show', $r->user) }}" class="text-decoration-none">{{ $r->user->full_name }}</a>
                        @else
                            Khách
                        @endif
                    </td>
                    <td class="text-nowrap">{{ $r->rating }}/5 <i class="bi bi-star-fill text-warning"></i></td>
                    <td style="max-width:320px" class="text-break">{{ $r->comment }}</td>
                    <td><span class="badge {{ $r->status === 'visible' ? 'bg-success' : 'bg-secondary' }}">{{ $r->status === 'visible' ? 'Đang hiện' : 'Đã ẩn' }}</span></td>
                    <td class="small text-nowrap">{{ $r->created_at?->format('d/m/Y') }}</td>
                    <td class="text-end text-nowrap">
                        <form action="{{ route('admin.reviews.toggle', $r) }}" method="POST" class="d-inline">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-dark">{{ $r->status === 'visible' ? 'Ẩn' : 'Hiện' }}</button>
                        </form>
                        <form action="{{ route('admin.reviews.destroy', $r) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Xóa đánh giá này?');">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Chưa có đánh giá nào</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $reviews->links() }}</div>
@endsection
