@extends('layouts.admin')
@section('title', 'Danh mục')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Danh mục</h1>
    <a href="{{ route('admin.categories.create') }}" class="btn btn-dark"><i class="bi bi-plus-lg"></i> Thêm danh mục</a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5"><input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Tìm theo tên hoặc slug"></div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Tất cả trạng thái</option>
            <option value="active" @selected($filters['status'] === 'active')>Hoạt động</option>
            <option value="inactive" @selected($filters['status'] === 'inactive')>Ẩn</option>
        </select>
    </div>
    <div class="col-md-4">
        <button class="btn btn-dark">Lọc</button>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Xóa lọc</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>ID</th><th>Tên</th><th>Slug</th><th>Số SP</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            @forelse ($categories as $c)
                <tr>
                    <td>{{ $c->id }}</td>
                    <td>{{ $c->name }}</td>
                    <td class="text-muted">{{ $c->slug }}</td>
                    <td>{{ $c->products_count }}</td>
                    <td><span class="badge {{ $c->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $c->status === 'active' ? 'Hoạt động' : 'Ẩn' }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.categories.edit', $c) }}" class="btn btn-sm btn-outline-dark">Sửa</a>
                        <form action="{{ route('admin.categories.destroy', $c) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Xóa danh mục này?');">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Chưa có danh mục nào</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $categories->links() }}</div>
@endsection
