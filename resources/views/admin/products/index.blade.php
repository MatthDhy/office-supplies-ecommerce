@extends('layouts.admin')
@section('title', 'Sản phẩm')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <h1 class="h3 mb-0">Sản phẩm</h1>
        @if ($lowStockCount > 0)
            <a href="{{ route('admin.products.index', ['stock_state' => 'low']) }}" class="badge bg-warning text-dark text-decoration-none">
                {{ $lowStockCount }} sắp hết/hết hàng
            </a>
        @endif
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.products.barcodes') }}" class="btn btn-outline-dark">
            <i class="bi bi-upc-scan"></i> In tem mã vạch
            @if (($missingBarcodeCount ?? 0) > 0)
                <span class="badge bg-warning text-dark ms-1">{{ $missingBarcodeCount }}</span>
            @endif
        </a>
        <a href="{{ route('admin.products.index', ['trashed' => $filters['trashed'] ? 0 : 1]) }}"
           class="btn {{ $filters['trashed'] ? 'btn-dark' : 'btn-outline-secondary' }}">
            <i class="bi bi-trash"></i> Thùng rác ({{ $trashedCount }})
        </a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-adm-gold"><i class="bi bi-plus-lg"></i> Thêm sản phẩm</a>
    </div>
</div>

<form method="GET" class="adm-filter-card row g-2 align-items-center">
    @if ($filters['trashed'])
        <input type="hidden" name="trashed" value="1">
    @endif
    <div class="col-md-3"><input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Tìm theo tên, hãng hoặc mã vạch"></div>
    <div class="col-md-2">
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
    <div class="col-md-2">
        <select name="stock_state" class="form-select">
            <option value="">Mọi tồn kho</option>
            <option value="in" @selected($filters['stock_state'] === 'in')>Còn nhiều (&gt; 10)</option>
            <option value="low" @selected($filters['stock_state'] === 'low')>Sắp hết (1–10)</option>
            <option value="out" @selected($filters['stock_state'] === 'out')>Hết hàng (0)</option>
        </select>
    </div>
    <div class="col-md-3 d-flex flex-wrap align-items-center gap-2">
        <div class="form-check form-check-inline mb-0">
            <input class="form-check-input" type="checkbox" name="sale" id="f-sale" value="1" @checked($filters['sale'])>
            <label class="form-check-label small" for="f-sale">Đang sale</label>
        </div>
        <div class="form-check form-check-inline mb-0">
            <input class="form-check-input" type="checkbox" name="featured" id="f-featured" value="1" @checked($filters['featured'])>
            <label class="form-check-label small" for="f-featured">Nổi bật</label>
        </div>
        <button class="btn btn-dark btn-sm">Lọc</button>
        <a href="{{ route('admin.products.index', $filters['trashed'] ? ['trashed' => 1] : []) }}" class="btn btn-outline-secondary btn-sm">Xóa lọc</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Ảnh</th><th>Tên &amp; hãng</th><th>Danh mục</th><th>Giá</th><th>Tồn kho</th><th>Nổi bật</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>
                        <div class="pc-photo pc-bg-{{ $p->tone }} {{ $p->has_cutout_style ? 'pc-photo--product' : 'pc-photo--cover' }} {{ $p->image_blend ? 'pc-photo--multiply' : '' }}"
                             style="width:52px;height:52px;border-radius:10px;">
                            <img src="{{ $p->imageUrl(160) }}" alt="">
                        </div>
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $p->name }}</div>
                        <div class="text-muted small d-flex flex-wrap align-items-center gap-2">
                            <span>{{ $p->brand ?: '—' }}</span>
                            @if ($p->barcode)
                                <span class="badge bg-light text-dark border font-monospace fw-normal" title="Mã vạch">
                                    <i class="bi bi-upc me-1"></i>{{ $p->barcode }}
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-dark border fw-normal">Chưa có mã</span>
                            @endif
                        </div>
                    </td>
                    <td>{{ $p->category?->name }}</td>
                    <td class="text-nowrap">
                        {{ $p->final_price_text }}
                        @if ($p->is_on_sale) <s class="text-muted small ms-1">{{ $p->price_text }}</s> @endif
                    </td>
                    <td class="text-nowrap">
                        <span class="badge {{ $p->stock <= 0 ? 'bg-danger' : ($p->stock <= 10 ? 'bg-warning text-dark' : 'bg-light text-dark border') }}">
                            {{ $p->stock }}
                        </span>
                        @unless ($filters['trashed'])
                            <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-decoration-none btn-adjust-stock"
                                    data-url="{{ route('admin.products.adjust-stock', $p) }}"
                                    data-name="{{ $p->name }}"
                                    data-stock="{{ $p->stock }}"
                                    title="Nhập / xuất kho nhanh">±</button>
                        @endunless
                    </td>
                    <td>
                        @if ($filters['trashed'])
                            @if ($p->is_featured) <span class="badge bg-warning text-dark">Nổi bật</span> @endif
                        @else
                            <form action="{{ route('admin.products.toggle-featured', $p) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm {{ $p->is_featured ? 'btn-warning text-dark' : 'btn-outline-secondary' }}" title="Bật/tắt nổi bật">
                                    <i class="bi {{ $p->is_featured ? 'bi-star-fill' : 'bi-star' }}"></i>
                                </button>
                            </form>
                        @endif
                    </td>
                    <td>
                        @if ($filters['trashed'])
                            <span class="badge bg-danger">Đã xóa</span>
                        @else
                            <form action="{{ route('admin.products.toggle-status', $p) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm {{ $p->status === 'active' ? 'btn-success' : 'btn-secondary' }}" title="Bấm để đổi trạng thái bán">
                                    {{ $p->status === 'active' ? 'Đang bán' : 'Ngừng bán' }}
                                </button>
                            </form>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        @if ($filters['trashed'])
                            <form action="{{ route('admin.products.restore', $p->id) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-success">Khôi phục</button>
                            </form>
                        @else
                            @if ($p->barcode)
                                <a href="{{ route('admin.products.barcodes', ['ids' => $p->id, 'qty' => max(1, (int) $p->stock)]) }}"
                                   target="_blank" class="btn btn-sm btn-outline-secondary" title="In tem mã vạch">
                                    <i class="bi bi-upc-scan"></i>
                                </a>
                            @endif
                            <a href="{{ route('admin.products.edit', $p) }}" class="btn btn-sm btn-outline-dark">Sửa</a>
                            <form action="{{ route('admin.products.duplicate', $p) }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary" title="Nhân bản sản phẩm">Nhân bản</button>
                            </form>
                            <form action="{{ route('admin.products.destroy', $p) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Chuyển sản phẩm này vào thùng rác?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Xóa</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">{{ $filters['trashed'] ? 'Thùng rác đang trống' : 'Chưa có sản phẩm nào' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $products->links() }}</div>

{{-- Modal điều chỉnh tồn kho nhanh --}}
<div class="modal fade" id="adjustStockModal" tabindex="-1" aria-labelledby="adjustStockLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <form method="POST" id="adjustStockForm" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h2 class="modal-title h6 mb-0" id="adjustStockLabel">Điều chỉnh tồn kho</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="fw-semibold small mb-1" id="adjustStockName"></div>
                <div class="text-muted small mb-2">Tồn hiện tại: <strong id="adjustStockCurrent"></strong></div>
                <label for="adjustStockDelta" class="form-label small">Số lượng (+ nhập thêm, - xuất bớt)</label>
                <input type="number" id="adjustStockDelta" name="delta" class="form-control" required placeholder="VD: 20 hoặc -5">
                <div class="form-check mt-2 d-none" id="adjustStockPrintWrap">
                    <input class="form-check-input" type="checkbox" name="print_labels" id="adjustStockPrint" value="1">
                    <label class="form-check-label small" for="adjustStockPrint">Mở trang in tem đúng số lượng vừa nhập</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-sm btn-dark">Áp dụng</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const modalEl = document.getElementById('adjustStockModal');
    if (!modalEl) return;
    const modal = new bootstrap.Modal(modalEl);

    $(document).on('click', '.btn-adjust-stock', function () {
        const $b = $(this);
        $('#adjustStockForm').attr('action', $b.data('url'));
        $('#adjustStockName').text($b.data('name'));
        $('#adjustStockCurrent').text($b.data('stock'));
        $('#adjustStockDelta').val('');
        $('#adjustStockPrint').prop('checked', false);
        $('#adjustStockPrintWrap').addClass('d-none');
        modal.show();
        setTimeout(() => $('#adjustStockDelta').trigger('focus'), 200);
    });

    $('#adjustStockDelta').on('input', function () {
        const val = Number($(this).val() || 0);
        $('#adjustStockPrintWrap').toggleClass('d-none', val <= 0);
        if (val <= 0) $('#adjustStockPrint').prop('checked', false);
    });
})();
</script>
@endpush
