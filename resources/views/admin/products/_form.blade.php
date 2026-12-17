@php $p = $product ?? null; @endphp
<form method="POST" action="{{ $p ? route('admin.products.update', $p) : route('admin.products.store') }}"
      enctype="multipart/form-data" class="card card-body border-0 shadow-sm" style="max-width:860px">
    @csrf
    @if ($p) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label">Tên sản phẩm <span class="text-danger">*</span></label>
            <input type="text" name="name" maxlength="200" value="{{ old('name', $p?->name) }}" class="form-control @error('name') is-invalid @enderror">
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-4">
            <label class="form-label">Danh mục <span class="text-danger">*</span></label>
            <select name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                <option value="">-- Chọn danh mục --</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((int) old('category_id', $p?->category_id) === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label">Slug</label>
            <input type="text" name="slug" maxlength="220" value="{{ old('slug', $p?->slug) }}" class="form-control @error('slug') is-invalid @enderror">
            <div class="form-text">Để trống sẽ tự sinh theo tên (hoặc giữ slug cũ khi sửa).</div>
            @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label class="form-label">Hãng</label>
            <input type="text" name="brand" maxlength="100" value="{{ old('brand', $p?->brand) }}" class="form-control @error('brand') is-invalid @enderror">
            @error('brand') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
            <label class="form-label">Mô tả</label>
            <textarea name="description" rows="5" maxlength="10000" class="form-control @error('description') is-invalid @enderror">{{ old('description', $p?->description) }}</textarea>
            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
            <label class="form-label">Giá gốc (₫) <span class="text-danger">*</span></label>
            <input type="number" name="price" min="1" step="1" value="{{ old('price', $p?->price) }}" class="form-control @error('price') is-invalid @enderror">
            @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-4">
            <label class="form-label">Giá khuyến mãi (₫)</label>
            <input type="number" name="sale_price" min="1" step="1" value="{{ old('sale_price', $p?->sale_price) }}" class="form-control @error('sale_price') is-invalid @enderror">
            <div class="form-text">Phải nhỏ hơn giá gốc. Để trống nếu không giảm.</div>
            @error('sale_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        {{-- Ô tồn kho tách riêng (id="stock-field") để sau này Leader chuyển sang readonly + nút nhập kho --}}
        <div class="col-md-4" id="stock-field">
            <label class="form-label">Tồn kho <span class="text-danger">*</span></label>
            <input type="number" name="stock" min="0" step="1" value="{{ old('stock', $p?->stock ?? 0) }}" class="form-control @error('stock') is-invalid @enderror">
            @error('stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-8">
            <label class="form-label">Ảnh sản phẩm</label>
            <input type="file" name="image" id="image-input" accept=".jpg,.jpeg,.png,.webp" class="form-control @error('image') is-invalid @enderror">
            <div class="form-text">JPG, PNG hoặc WebP, tối đa 2MB.</div>
            @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <button type="button" id="image-clear" class="btn btn-sm btn-outline-secondary mt-2 d-none">Bỏ ảnh vừa chọn</button>
            @if ($p && $p->image)
                <div class="form-check mt-2" id="remove-image-wrap">
                    <input class="form-check-input" type="checkbox" name="remove_image" id="remove_image" value="1" @checked(old('remove_image'))>
                    <label class="form-check-label text-danger" for="remove_image">Xóa ảnh hiện tại</label>
                </div>
            @endif
        </div>
        <div class="col-md-4">
            @if ($p)
                <div class="small text-muted mb-1" id="image-label">Ảnh hiện tại</div>
                <img id="image-preview" src="{{ $p->image_url }}" alt="" class="rounded border" style="width:120px;height:120px;object-fit:cover">
            @else
                <div class="small text-muted mb-1" id="image-label">Xem trước</div>
                <img id="image-preview" src="" alt="" class="rounded border d-none" style="width:120px;height:120px;object-fit:cover">
            @endif
        </div>

        <div class="col-md-6">
            <label class="form-label">Trạng thái</label>
            <select name="status" class="form-select @error('status') is-invalid @enderror">
                <option value="active" @selected(old('status', $p?->status ?? 'active') === 'active')>Đang bán</option>
                <option value="inactive" @selected(old('status', $p?->status ?? 'active') === 'inactive')>Ngừng bán</option>
            </select>
            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6 d-flex align-items-end">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1" @checked(old('is_featured', $p?->is_featured ?? false))>
                <label class="form-check-label" for="is_featured">Sản phẩm nổi bật</label>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <button class="btn btn-dark">Lưu sản phẩm</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Hủy</a>
    </div>
</form>

@push('scripts')
<script>
(function () {
    const $input   = $('#image-input');
    const $preview = $('#image-preview');
    const $label   = $('#image-label');
    const $clear   = $('#image-clear');
    const $remove  = $('#remove_image');
    const originalSrc   = $preview.attr('src');
    const originalLabel = $label.text();
    const hadImage = "{{ $p && $p->image ? '1' : '0' }}" === '1';
    const placeholder   = "{{ $p ? 'https://placehold.co/400x400?text=' . urlencode($p->name) : '' }}";
    let blobUrl = null;

    function resetPreview() {
        if (blobUrl) { URL.revokeObjectURL(blobUrl); blobUrl = null; }
        $label.text(originalLabel);
        if (hadImage) {
            $preview.attr('src', $remove.is(':checked') ? placeholder : originalSrc).removeClass('d-none');
        } else {
            $preview.attr('src', '').addClass('d-none');
        }
    }

    $input.on('change', function () {
        const file = this.files && this.files[0];
        if (!file || !file.type.startsWith('image/')) return;
        if (blobUrl) URL.revokeObjectURL(blobUrl);
        blobUrl = URL.createObjectURL(file);
        $preview.attr('src', blobUrl).removeClass('d-none');
        $label.text('Ảnh mới chọn (xem trước)');
        $clear.removeClass('d-none');
        $remove.prop('checked', false);   // đã chọn ảnh mới thì không cần "xóa ảnh"
    });

    // Bỏ file vừa chọn nhầm (chưa lưu)
    $clear.on('click', function () {
        $input.val('');
        $clear.addClass('d-none');
        resetPreview();
    });

    // Tick "Xóa ảnh hiện tại": hủy file đã chọn + hiện ảnh placeholder
    $remove.on('change', function () {
        if (this.checked) {
            $input.val('');
            $clear.addClass('d-none');
        }
        resetPreview();
        if (this.checked) $label.text('Ảnh sẽ bị xóa khi lưu');
    });
})();
</script>
@endpush