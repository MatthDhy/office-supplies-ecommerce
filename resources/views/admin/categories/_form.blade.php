@php $c = $category ?? null; @endphp
<form method="POST" action="{{ $c ? route('admin.categories.update', $c) : route('admin.categories.store') }}"
      class="card card-body border-0 shadow-sm" style="max-width:720px">
    @csrf
    @if ($c) @method('PUT') @endif

    <div class="mb-3">
        <label class="form-label">Tên danh mục <span class="text-danger">*</span></label>
        <input type="text" name="name" maxlength="150" value="{{ old('name', $c?->name) }}" class="form-control @error('name') is-invalid @enderror">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label class="form-label">Slug</label>
        <input type="text" name="slug" maxlength="180" value="{{ old('slug', $c?->slug) }}" class="form-control @error('slug') is-invalid @enderror">
        <div class="form-text">Để trống: tạo mới sẽ tự sinh theo tên, khi sửa sẽ giữ slug cũ.</div>
        @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label class="form-label">Mô tả</label>
        <textarea name="description" rows="4" maxlength="2000" class="form-control @error('description') is-invalid @enderror">{{ old('description', $c?->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-4">
        <label class="form-label">Trạng thái</label>
        <select name="status" class="form-select @error('status') is-invalid @enderror">
            <option value="active" @selected(old('status', $c?->status ?? 'active') === 'active')>Hoạt động</option>
            <option value="inactive" @selected(old('status', $c?->status ?? 'active') === 'inactive')>Ẩn</option>
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div>
        <button class="btn btn-dark">Lưu danh mục</button>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Hủy</a>
    </div>
</form>
