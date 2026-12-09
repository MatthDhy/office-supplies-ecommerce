@extends('layouts.admin')
@section('title', 'Sản phẩm')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Sản phẩm</h1>
    <a href="{{ route('admin.products.create') }}" class="btn btn-dark"><i class="bi bi-plus-lg"></i> Thêm sản phẩm</a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4"><input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Tìm theo tên hoặc hãng"></div>
    <div class="col-md-3">
        <select name="category" class="form-select">
            <option value="">Tất cả danh mục</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected($filters['category'] === $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Mọi trạng thái</option>
            <option value="active" @selected($filters['status'] === 'active')>Đang bán</option>
            <option value="inactive" @selected($filters['status'] === 'inactive')>Ngừng bán</option>
        </select>
    </div>
    <div class="col-md-3">
        <button class="btn btn-dark">Lọc</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Xóa lọc</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Ảnh</th><th>Tên &amp; hãng</th><th>Danh mục</th><th>Giá</th><th>Tồn kho</th><th>Nổi bật</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td><img src="{{ $p->image_url }}" alt="" width="48" height="48" class="rounded object-fit-cover"></td>
                    <td>
                        <div class="fw-semibold">{{ $p->name }}</div>
                        <div class="text-muted small">{{ $p->brand }}</div>
                    </td>
                    <td>{{ $p->category?->name }}</td>
                    <td class="text-nowrap">
                        {{ $p->final_price_text }}
                        @if ($p->is_on_sale) <s class="text-muted small ms-1">{{ $p->price_text }}</s> @endif
                    </td>
                    <td>{{ $p->stock }}</td>
                    <td>@if ($p->is_featured) <span class="badge bg-warning text-dark">Nổi bật</span> @endif</td>
                    <td><span class="badge {{ $p->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $p->status === 'active' ? 'Đang bán' : 'Ngừng bán' }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.products.edit', $p) }}" class="btn btn-sm btn-outline-dark">Sửa</a>
                        <form action="{{ route('admin.products.destroy', $p) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Xóa sản phẩm này?');">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Chưa có sản phẩm nào</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $products->links() }}</div>
@endsection
