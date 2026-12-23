@php
    $p = $product ?? null;
    $categoryTones = $categories->mapWithKeys(fn ($c) => [$c->id => \App\Models\Product::TONES[$c->slug] ?? 'soft'])->all();
    $initialTone = old('image_bg_tone', $p?->image_bg_tone) ?: ($p ? $p->tone : 'soft');
    $initialBlend = (bool) old('image_blend', $p?->image_blend ?? false);
    $brandList = $brands ?? [];
    $currentBrand = (string) old('brand', $p?->brand ?? '');
    $isCustomBrand = $currentBrand !== '' && !in_array($currentBrand, $brandList, true);
    $slugExpanded = $errors->has('slug') || old('slug') !== null;
@endphp
<form method="POST" action="{{ $p ? route('admin.products.update', $p) : route('admin.products.store') }}"
      enctype="multipart/form-data" class="card card-body border-0 shadow-sm" style="max-width:920px">
    @csrf
    @if ($p)
        @method('PUT')
        <input type="hidden" name="original_stock" value="{{ old('original_stock', $p->stock) }}">
    @endif

    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label">Tên sản phẩm <span class="text-danger">*</span></label>
            <input type="text" name="name" id="prod-name" maxlength="200" value="{{ old('name', $p?->name) }}" class="form-control @error('name') is-invalid @enderror">
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-4">
            <label class="form-label">Danh mục <span class="text-danger">*</span></label>
            <select name="category_id" id="prod-category" class="form-select @error('category_id') is-invalid @enderror">
                <option value="">-- Chọn danh mục --</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((int) old('category_id', $p?->category_id) === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-5">
            <label class="form-label" for="prod-brand-select">Hãng sản xuất</label>
            <select id="prod-brand-select" class="form-select @error('brand') is-invalid @enderror">
                <option value="">-- Không chọn hãng --</option>
                @foreach ($brandList as $bName)
                    <option value="{{ $bName }}" @selected(!$isCustomBrand && $currentBrand === $bName)>{{ $bName }}</option>
                @endforeach
                <option value="__new__" @selected($isCustomBrand)>+ Thêm hãng mới…</option>
            </select>
            <input type="text" name="brand" id="prod-brand-input" maxlength="100" value="{{ $currentBrand }}"
                   class="form-control mt-2 {{ $isCustomBrand ? '' : 'd-none' }} @error('brand') is-invalid @enderror"
                   placeholder="Nhập tên hãng mới (VD: Pentel, Klong…)">
            <div class="form-text">Chọn hãng sẵn có để đồng bộ bộ lọc cửa hàng, hoặc chọn thêm hãng mới.</div>
            @error('brand') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-7">
            <label class="form-label" for="prod-barcode">Mã vạch (Barcode)</label>
            <div class="input-group">
                <input type="text" name="barcode" id="prod-barcode" maxlength="50" value="{{ old('barcode', $p?->barcode) }}"
                       class="form-control font-monospace @error('barcode') is-invalid @enderror"
                       placeholder="Quét mã hãng (USB/ĐT) hoặc để trống tự sinh">
                <button type="button" id="btn-pull-phone-barcode"
                        data-url="{{ route('admin.pos.scan.pull') }}"
                        class="btn btn-outline-dark" title="Lấy mã vạch vừa quét bằng điện thoại">
                    <i class="bi bi-phone me-1"></i>Lấy từ ĐT
                </button>
            </div>
            @error('barcode') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            <div class="form-check mt-1">
                <input class="form-check-input" type="checkbox" name="auto_barcode" id="auto_barcode" value="1"
                       @checked(old('auto_barcode', !$p || !$p->barcode))>
                <label class="form-check-label small text-muted" for="auto_barcode">Tự sinh mã nội bộ (GS1 200…) nếu để trống (chặn Enter tự lưu form khi quét USB)</label>
            </div>
        </div>

        <div class="col-12">
            <button class="btn btn-link btn-sm p-0 text-decoration-none" type="button"
                    data-bs-toggle="collapse" data-bs-target="#prod-slug-collapse"
                    aria-expanded="{{ $slugExpanded ? 'true' : 'false' }}">
                <i class="bi bi-link-45deg me-1"></i>Tùy chỉnh đường dẫn URL (Slug — tự sinh duy nhất cho từng sản phẩm)
            </button>
            <div class="collapse mt-2 {{ $slugExpanded ? 'show' : '' }}" id="prod-slug-collapse">
                <input type="text" name="slug" id="prod-slug" maxlength="220" value="{{ old('slug', $p?->slug) }}"
                       class="form-control form-control-sm @error('slug') is-invalid @enderror"
                       placeholder="Tự sinh từ tên sản phẩm">
                <div class="form-text">Mỗi sản phẩm có <strong>1 slug duy nhất</strong> cho URL <code>/products/{slug}</code> (không dùng chung giữa nhiều SP — để gom nhóm hãy dùng <strong>Danh mục</strong> hoặc <strong>Hãng</strong>).</div>
                @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        @if ($p)
            <div class="col-12">
                <div class="border rounded-3 p-2 px-3 bg-light d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <div class="small fw-semibold"><i class="bi bi-upc-scan me-1"></i>Xem trước tem mã vạch:</div>
                        <div id="barcode-preview-wrap" class="bg-white border rounded px-2 py-1" style="min-width:160px;max-width:240px;">
                            @if ($p->barcode)
                                {!! \App\Support\BarcodeGenerator::toSvg($p->barcode, 38, true) !!}
                            @else
                                <span class="text-muted small">Chưa có mã vạch</span>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        @if (!$p->barcode)
                            <button type="button" id="btn-gen-barcode"
                                    data-url="{{ route('admin.products.barcode.generate', $p) }}"
                                    class="btn btn-sm btn-outline-dark">
                                <i class="bi bi-magic me-1"></i>Sinh mã ngay
                            </button>
                        @endif
                        <a id="btn-print-single-barcode"
                           href="{{ route('admin.products.barcodes', ['ids' => $p->id, 'qty' => max(1, (int) $p->stock)]) }}"
                           class="btn btn-sm btn-adm-gold {{ $p->barcode ? '' : 'd-none' }}" target="_blank">
                            <i class="bi bi-printer me-1"></i>In tem mã vạch
                        </a>
                    </div>
                </div>
            </div>
        @endif

        <div class="col-12">
            <label class="form-label">Mô tả</label>
            <textarea name="description" rows="4" maxlength="10000" class="form-control @error('description') is-invalid @enderror">{{ old('description', $p?->description) }}</textarea>
            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
            <label class="form-label">Giá gốc (₫) <span class="text-danger">*</span></label>
            <input type="number" name="price" id="prod-price" min="1" step="1" value="{{ old('price', $p?->price) }}" class="form-control @error('price') is-invalid @enderror">
            @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-4">
            <label class="form-label d-flex justify-content-between">
                <span>Giá khuyến mãi (₫)</span>
                <span class="badge bg-dark d-none" id="sale-percent-badge"></span>
            </label>
            <input type="number" name="sale_price" id="prod-sale" min="1" step="1" value="{{ old('sale_price', $p?->sale_price) }}" class="form-control @error('sale_price') is-invalid @enderror">
            <div class="form-text">Phải nhỏ hơn giá gốc. Để trống nếu không giảm.</div>
            @error('sale_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4" id="stock-field">
            <label class="form-label">Tồn kho <span class="text-danger">*</span></label>
            <input type="number" name="stock" min="0" step="1" value="{{ old('stock', $p?->stock ?? 0) }}" class="form-control @error('stock') is-invalid @enderror">
            @if ($p)
                <div class="form-text">Tồn kho được bảo vệ chống ghi đè khi có đơn phát sinh lúc bạn đang sửa.</div>
            @endif
            @error('stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        {{-- Khối Upload Ảnh & Hòa Nền Pastel --}}
        <div class="col-md-7">
            <label class="form-label">Ảnh sản phẩm (tự chuẩn hóa WebP 3 kích cỡ)</label>
            <div id="image-dropzone" class="border rounded-3 p-3 bg-light" style="border-style:dashed !important;">
                <input type="file" name="image" id="image-input" accept=".jpg,.jpeg,.png,.webp" class="form-control @error('image') is-invalid @enderror">
                <div class="form-text mt-1">Kéo-thả ảnh, chọn file hoặc nhấn <code>Ctrl+V</code> dán ảnh từ clipboard (JPG/PNG/WebP ≤ 5MB, ≤ 4000px).</div>
            </div>
            @error('image') <div class="text-danger small mt-1">{{ $message }}</div> @enderror

            <div class="row g-2 mt-2">
                <div class="col-sm-6">
                    <label class="form-label small mb-1" for="image_bg_tone">Tông nền pastel</label>
                    <select name="image_bg_tone" id="image_bg_tone" class="form-select form-select-sm">
                        <option value="">Tự động theo danh mục</option>
                        @foreach (\App\Models\Product::TONE_LABELS as $toneKey => $toneLabel)
                            <option value="{{ $toneKey }}" @selected(old('image_bg_tone', $p?->image_bg_tone) === $toneKey)>{{ $toneLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 d-flex flex-column justify-content-end gap-1">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="image_blend" id="image_blend" value="1" @checked($initialBlend)>
                        <label class="form-check-label small" for="image_blend">Hòa nền trắng vào pastel (multiply)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="auto_blend" id="auto_blend" value="1" @checked(old('auto_blend', !$p))>
                        <label class="form-check-label small text-muted" for="auto_blend">Tự bật hòa nền nếu ảnh mới có nền trắng</label>
                    </div>
                </div>
            </div>

            <button type="button" id="image-clear" class="btn btn-sm btn-outline-secondary mt-2 d-none">Bỏ ảnh vừa chọn</button>
            @if ($p && $p->image)
                <div class="form-check mt-2" id="remove-image-wrap">
                    <input class="form-check-input" type="checkbox" name="remove_image" id="remove_image" value="1" @checked(old('remove_image'))>
                    <label class="form-check-label text-danger" for="remove_image">Xóa ảnh hiện tại</label>
                </div>
            @endif
        </div>

        <div class="col-md-5 d-flex flex-column align-items-start">
            <div class="small text-muted mb-1" id="image-label">Xem trước trên thẻ sản phẩm</div>
            <div id="image-preview-box"
                 class="pc-photo pc-photo--product pc-bg-{{ $initialTone }} {{ $initialBlend ? 'pc-photo--multiply' : '' }}"
                 style="width:180px;height:180px;">
                <img id="image-preview"
                     src="{{ $p ? $p->imageUrl(400) : asset('images/placeholder-product.svg') }}"
                     alt="Xem trước ảnh sản phẩm">
            </div>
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
                <label class="form-check-label" for="is_featured">
                    Sản phẩm nổi bật
                    <span class="d-block small text-muted">Ghim sản phẩm này lên khu vực <strong>"Đồ hay ho"</strong> ở Trang chủ (ưu tiên hàng còn kho).</span>
                </label>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex flex-wrap gap-2">
        <button class="btn btn-dark">Lưu sản phẩm</button>
        @unless ($p)
            <button type="submit" name="save_and_print" value="1" class="btn btn-adm-gold">
                <i class="bi bi-upc-scan me-1"></i>Lưu &amp; In tem ngay
            </button>
        @endunless
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Hủy</a>
    </div>
</form>

@push('scripts')
<script>
(function () {
    const categoryTones = @json($categoryTones);
    const placeholder   = @json(asset('images/placeholder-product.svg'));
    const isEdit        = @json((bool) $p);

    const $input      = $('#image-input');
    const $preview    = $('#image-preview');
    const $previewBox = $('#image-preview-box');
    const $label      = $('#image-label');
    const $clear      = $('#image-clear');
    const $remove     = $('#remove_image');
    const $blend      = $('#image_blend');
    const $tone       = $('#image_bg_tone');
    const $category   = $('#prod-category');
    const $name       = $('#prod-name');
    const $slug       = $('#prod-slug');
    const $price      = $('#prod-price');
    const $sale       = $('#prod-sale');
    const $saleBadge  = $('#sale-percent-badge');

    const originalSrc   = $preview.attr('src');
    const originalLabel = $label.text();
    let slugEdited = isEdit || $slug.val().trim() !== '';
    let blobUrl = null;

    function slugify(str) {
        return String(str || '')
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd').replace(/Đ/g, 'D')
            .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    }

    function syncPreviewStyle() {
        const chosenTone = $tone.val() || categoryTones[$category.val()] || 'soft';
        $previewBox
            .removeClass('pc-bg-pink pc-bg-mint pc-bg-butter pc-bg-lavender pc-bg-peach pc-bg-soft')
            .addClass('pc-bg-' + chosenTone)
            .toggleClass('pc-photo--multiply', $blend.is(':checked'));
    }

    function syncSaleBadge() {
        const p = Number($price.val() || 0);
        const s = Number($sale.val() || 0);
        if (p > 0 && s > 0 && s < p) {
            const pct = Math.round((1 - s / p) * 100);
            $saleBadge.removeClass('d-none').text('-' + pct + '%');
        } else {
            $saleBadge.addClass('d-none').text('');
        }
    }

    function setFile(file) {
        if (!file || !file.type.startsWith('image/')) return;
        if (blobUrl) URL.revokeObjectURL(blobUrl);
        blobUrl = URL.createObjectURL(file);
        $preview.attr('src', blobUrl);
        $label.text('Ảnh mới chọn (xem trước trên nền pastel)');
        $clear.removeClass('d-none');
        $remove.prop('checked', false);
    }

    function resetPreview() {
        if (blobUrl) { URL.revokeObjectURL(blobUrl); blobUrl = null; }
        $label.text(originalLabel);
        $preview.attr('src', $remove.is(':checked') ? placeholder : originalSrc);
    }

    $name.on('input', function () {
        if (!slugEdited) $slug.val(slugify($(this).val()));
    });
    $slug.on('input', function () {
        slugEdited = $(this).val().trim() !== '';
    });

    $price.add($sale).on('input', syncSaleBadge);
    $tone.add($category).add($blend).on('change', syncPreviewStyle);
    syncPreviewStyle();
    syncSaleBadge();

    $input.on('change', function () {
        if (this.files && this.files[0]) setFile(this.files[0]);
    });

    $clear.on('click', function () {
        $input.val('');
        $clear.addClass('d-none');
        resetPreview();
    });

    $remove.on('change', function () {
        if (this.checked) {
            $input.val('');
            $clear.addClass('d-none');
        }
        resetPreview();
        if (this.checked) $label.text('Ảnh sẽ bị xóa khi lưu');
    });

    // Combobox chọn Hãng có sẵn hoặc thêm mới
    const $brandSelect = $('#prod-brand-select');
    const $brandInput  = $('#prod-brand-input');
    $brandSelect.on('change', function () {
        const val = $(this).val();
        if (val === '__new__') {
            $brandInput.removeClass('d-none').val('').trigger('focus');
        } else {
            $brandInput.addClass('d-none').val(val);
        }
    });

    // Chặn Enter trong ô mã vạch (máy quét USB luôn gửi Enter sau mã -> không auto-submit form)
    $('#prod-barcode').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            if ($(this).val().trim() !== '') {
                $('#auto_barcode').prop('checked', false);
            }
            const $next = $('#prod-name').val().trim() === '' ? $('#prod-name') : $('#prod-price');
            $next.trigger('focus');
        }
    });

    // Lấy mã vạch hãng vừa quét từ điện thoại (qua hàng đợi PosScanQueue)
    $('#btn-pull-phone-barcode').on('click', function () {
        const $btn = $(this).prop('disabled', true);
        ajaxCall('GET', $btn.data('url'), {})
            .done(res => {
                const scans = res?.data?.scans || [];
                if (!scans.length) {
                    toast('Chưa có mã mới nào gửi từ điện thoại. Hãy quét bằng app trước.', 'warning');
                    return;
                }
                const latest = scans[scans.length - 1];
                $('#prod-barcode').val(latest.code);
                $('#auto_barcode').prop('checked', false);
                toast('Đã lấy mã vạch từ điện thoại: ' + latest.code, 'success');
            })
            .always(() => $btn.prop('disabled', false));
    });

    // Sinh mã vạch nội bộ ngay trên form sửa
    $('#btn-gen-barcode').on('click', function () {
        const $btn = $(this).prop('disabled', true);
        ajaxCall('POST', $btn.data('url'), {})
            .done(res => {
                $('#prod-barcode').val(res.data.barcode);
                $('#barcode-preview-wrap').html(res.data.svg);
                $('#btn-print-single-barcode').attr('href', res.data.print_url).removeClass('d-none');
                $btn.addClass('d-none');
                toast(res.message);
            })
            .always(() => $btn.prop('disabled', false));
    });

    // Kéo-thả & dán clipboard Ctrl+V
    const dropzone = document.getElementById('image-dropzone');
    if (dropzone && window.DataTransfer) {
        ['dragenter', 'dragover'].forEach(ev => dropzone.addEventListener(ev, e => {
            e.preventDefault();
            dropzone.classList.add('border-dark');
        }));
        ['dragleave', 'drop'].forEach(ev => dropzone.addEventListener(ev, e => {
            e.preventDefault();
            dropzone.classList.remove('border-dark');
        }));
        dropzone.addEventListener('drop', e => {
            const file = e.dataTransfer?.files?.[0];
            if (file && file.type.startsWith('image/')) {
                const dt = new DataTransfer();
                dt.items.add(file);
                $input[0].files = dt.files;
                setFile(file);
            }
        });
        document.addEventListener('paste', e => {
            const items = e.clipboardData?.items || [];
            for (const item of items) {
                if (item.type.startsWith('image/')) {
                    const file = item.getAsFile();
                    if (file) {
                        const dt = new DataTransfer();
                        dt.items.add(file);
                        $input[0].files = dt.files;
                        setFile(file);
                    }
                    break;
                }
            }
        });
    }
})();
</script>
@endpush
