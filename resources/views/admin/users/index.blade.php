@extends('layouts.admin')
@section('title', 'Người dùng')

@section('content')
<h1 class="h3 mb-3">Người dùng</h1>

<form method="GET" class="adm-filter-card row g-2">
    <div class="col-md-5"><input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Tìm theo tên, email hoặc SĐT"></div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Tất cả trạng thái</option>
            <option value="active" @selected($filters['status'] === 'active')>Hoạt động</option>
            <option value="locked" @selected($filters['status'] === 'locked')>Đã khóa</option>
        </select>
    </div>
    <div class="col-md-4">
        <button class="btn btn-dark">Lọc</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Xóa lọc</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>ID</th><th>Họ tên</th><th>Email</th><th>SĐT</th><th>Số đơn</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td>{{ $u->id }}</td>
                    <td>{{ $u->full_name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->phone }}</td>
                    <td>{{ $u->orders_count }}</td>
                    <td><span class="badge {{ $u->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ $u->status === 'active' ? 'Hoạt động' : 'Đã khóa' }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.users.show', $u) }}" class="btn btn-sm btn-outline-dark">Xem</a>
                        <form action="{{ route('admin.users.toggle', $u) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('{{ $u->status === 'active' ? 'Khóa' : 'Mở khóa' }} tài khoản này?');">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm {{ $u->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $u->status === 'active' ? 'Khóa' : 'Mở khóa' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Không có người dùng nào</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
