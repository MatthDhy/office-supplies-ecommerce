<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>In tem mã vạch — Paper Club Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/admin.css') }}" rel="stylesheet">
    <style>
        body.adm-body { background: #F4F6F4; }
        .bc-toolbar { max-width: 1120px; margin: 18px auto; }
        .bc-picker-list { max-height: 320px; overflow-y: auto; }
        .bc-preview-wrap { max-width: 1120px; margin: 0 auto 40px; }
        .bc-sheet {
            background: #fff;
            border: 1px solid #D8E0DA;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(27, 67, 50, .06);
            margin: 0 auto;
        }

        /* Khổ A4 Tomy 24 tem (3 cột x 8 hàng) */
        .bc-sheet--a4-24 {
            width: 210mm;
            padding: 10mm 8mm;
        }
        .bc-sheet--a4-24 .bc-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 3mm 4mm;
        }
        .bc-sheet--a4-24 .bc-label {
            height: 32mm;
            padding: 2mm 2.5mm;
        }

        /* Khổ A4 Tomy 40 tem (4 cột x 10 hàng) */
        .bc-sheet--a4-40 {
            width: 210mm;
            padding: 8mm 6mm;
        }
        .bc-sheet--a4-40 .bc-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2mm 2.5mm;
        }
        .bc-sheet--a4-40 .bc-label {
            height: 26mm;
            padding: 1.5mm 2mm;
        }
        .bc-sheet--a4-40 .bc-name { font-size: 7.5pt; }
        .bc-sheet--a4-40 .bc-price { font-size: 8pt; }

        /* Khổ cuộn nhiệt 70x22mm (2 tem/hàng, mỗi tem ~34x20mm) */
        .bc-sheet--thermal-70x22 {
            width: 74mm;
            padding: 2mm;
        }
        .bc-sheet--thermal-70x22 .bc-grid {
            display: grid;
            grid-template-columns: repeat(2, 34mm);
            gap: 2mm;
            justify-content: center;
        }
        .bc-sheet--thermal-70x22 .bc-label {
            height: 20mm;
            padding: 1mm 1.5mm;
        }
        .bc-sheet--thermal-70x22 .bc-shop { font-size: 5.5pt; }
        .bc-sheet--thermal-70x22 .bc-name { font-size: 6.2pt; -webkit-line-clamp: 1; }
        .bc-sheet--thermal-70x22 .bc-price { font-size: 6.8pt; }

        .bc-label {
            border: 1px dashed #CBD5CE;
            border-radius: 3px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            text-align: center;
            overflow: hidden;
            break-inside: avoid;
            page-break-inside: avoid;
            background: #fff;
            color: #111;
        }
        .bc-shop {
            font-size: 6.5pt;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #333;
            line-height: 1.1;
        }
        .bc-name {
            font-size: 8pt;
            font-weight: 600;
            line-height: 1.15;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            width: 100%;
        }
        .bc-svg {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .bc-svg svg {
            max-width: 100%;
            max-height: 15mm;
            height: auto;
            display: block;
        }
        .bc-sheet--thermal-70x22 .bc-svg svg { max-height: 10.5mm; }
        .bc-price {
            font-size: 9pt;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            line-height: 1.1;
        }
        .bc-price s {
            font-weight: 400;
            font-size: .82em;
            color: #666;
            margin-left: 3px;
        }

        @media print {
            @page {
                size: {{ $layout === 'thermal-70x22' ? '74mm auto' : 'A4 portrait' }};
                margin: {{ $layout === 'thermal-70x22' ? '0' : '6mm' }};
            }
            html, body { background: #fff !important; margin: 0 !important; padding: 0 !important; }
            .no-print { display: none !important; }
            .bc-preview-wrap { max-width: none; margin: 0; padding: 0; }
            .bc-sheet {
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                width: 100% !important;
                padding: 0 !important;
            }
            .bc-label { border-color: #E2E2E2; }
        }
    </style>
</head>
<body class="adm-body">
@php
    $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫';
    $selectedSet = array_flip($selectedIds);
@endphp

<div class="bc-toolbar px-3 no-print">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0"><i class="bi bi-upc-scan me-2"></i>In tem mã vạch &amp; Xuất PDF</h1>
            <div class="small text-muted">Chọn sản phẩm, số lượng tem và khổ giấy. Bấm <strong>In / Lưu PDF</strong> → chọn "Lưu dưới dạng PDF" để mang đi in.</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($missingBarcodeCount > 0)
                <form method="POST" action="{{ route('admin.products.barcodes.generate-missing') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-dark btn-sm">
                        <i class="bi bi-magic me-1"></i>Sinh mã cho {{ $missingBarcodeCount }} SP chưa có
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Về Sản phẩm
            </a>
            <button type="button" onclick="window.print()" class="btn btn-adm-gold btn-sm" {{ empty($labelEntries) ? 'disabled' : '' }}>
                <i class="bi bi-printer me-1"></i>In / Lưu PDF ({{ count($labelEntries) }} tem)
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
    @endif

    <form method="GET" action="{{ route('admin.products.barcodes') }}" id="barcode-config-form" class="card border-0 shadow-sm">
        <input type="hidden" name="configured" value="1">
        <div class="card-body">
            <div class="row g-2 align-items-end mb-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Khổ giấy in tem</label>
                    <select name="layout" class="form-select form-select-sm">
                        <option value="a4-24" @selected($layout === 'a4-24')>A4 Tomy — 24 tem (3×8, dễ cắt dán)</option>
                        <option value="a4-40" @selected($layout === 'a4-40')>A4 Tomy — 40 tem (4×10, tiết kiệm giấy)</option>
                        <option value="thermal-70x22" @selected($layout === 'thermal-70x22')>Cuộn nhiệt 70×22mm (2 tem/hàng)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Giá in trên tem</label>
                    <select name="price_mode" class="form-select form-select-sm">
                        <option value="original" @selected($priceMode === 'original')>Giá niêm yết gốc (mặc định)</option>
                        <option value="sale" @selected($priceMode === 'sale')>Giá bán hiện tại (kèm gạch giá gốc nếu sale)</option>
                        <option value="none" @selected($priceMode === 'none')>Không in giá trên tem</option>
                    </select>
                </div>
                <div class="col-md-2 pb-1">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="show_shop" id="bc-show-shop" value="1" @checked($showShop)>
                        <label class="form-check-label small" for="bc-show-shop">Hiện tên shop</label>
                    </div>
                </div>
                <div class="col-md-2 text-md-end">
                    <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-arrow-repeat me-1"></i>Xem trước</button>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <input type="text" id="bc-search" class="form-control form-control-sm" style="max-width:260px" placeholder="Lọc nhanh tên / mã vạch...">
                <select id="bc-cat" class="form-select form-select-sm" style="max-width:190px">
                    <option value="">Tất cả danh mục</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
                <div class="ms-auto d-flex flex-wrap gap-1">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="bc-select-all">Chọn tất cả</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="bc-select-none">Bỏ chọn</button>
                    <button type="button" class="btn btn-outline-dark btn-sm bc-fill-qty" data-mode="1">SL = 1</button>
                    <button type="button" class="btn btn-outline-dark btn-sm bc-fill-qty" data-mode="5">SL = 5</button>
                    <button type="button" class="btn btn-outline-dark btn-sm bc-fill-qty" data-mode="stock">SL = Tồn kho</button>
                </div>
            </div>

            <div class="bc-picker-list border rounded-3">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="sticky-top bg-light">
                        <tr>
                            <th style="width:36px"></th>
                            <th>Sản phẩm</th>
                            <th>Mã vạch</th>
                            <th class="text-end">Giá bán</th>
                            <th class="text-center">Tồn</th>
                            <th style="width:96px" class="text-end">Số tem</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($products as $p)
                        @php
                            $isChecked = isset($selectedSet[$p->id]) && $p->barcode;
                            $qtyVal = $qtysMap[$p->id] ?? (isset($selectedSet[$p->id]) ? $defaultQty : 1);
                        @endphp
                        <tr class="bc-row"
                            data-name="{{ mb_strtolower($p->name . ' ' . ($p->brand ?? '') . ' ' . ($p->barcode ?? '')) }}"
                            data-cat="{{ $p->category_id }}"
                            data-stock="{{ max(1, (int) $p->stock) }}">
                            <td class="text-center">
                                <input type="checkbox" name="ids[]" value="{{ $p->id }}"
                                       class="form-check-input bc-check"
                                       @checked($isChecked) @disabled(!$p->barcode)>
                            </td>
                            <td class="small fw-medium">{{ $p->name }}</td>
                            <td class="small font-monospace">
                                @if ($p->barcode)
                                    {{ $p->barcode }}
                                @else
                                    <span class="badge bg-warning-subtle text-dark border fw-normal">Chưa có mã</span>
                                @endif
                            </td>
                            <td class="small text-end text-nowrap">{{ $money($p->final_price) }}</td>
                            <td class="small text-center">{{ $p->stock }}</td>
                            <td>
                                <input type="number" name="qtys[{{ $p->id }}]" min="1" max="200"
                                       value="{{ $qtyVal }}"
                                       class="form-control form-control-sm text-end bc-qty"
                                       @disabled(!$p->barcode)>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>

<div class="bc-preview-wrap px-3">
    @if (empty($labelEntries))
        <div class="card border-0 shadow-sm p-5 text-center text-muted no-print">
            <i class="bi bi-upc-scan fs-1 mb-2"></i>
            <div class="fw-semibold">Chưa chọn sản phẩm nào để in tem</div>
            <div class="small mt-1">Hãy tick chọn sản phẩm ở bảng trên rồi bấm <strong>Cập nhật bản xem trước</strong>.</div>
        </div>
    @else
        <div class="bc-sheet bc-sheet--{{ $layout }}">
            <div class="bc-grid">
                @foreach ($labelEntries as $entry)
                    @php $prod = $entry['product']; @endphp
                    <div class="bc-label">
                        @if ($showShop)
                            <div class="bc-shop">{{ $shopName }}</div>
                        @endif
                        <div class="bc-name">{{ $prod->name }}</div>
                        <div class="bc-svg">{!! $entry['svg'] !!}</div>
                        @if ($priceMode === 'original')
                            <div class="bc-price">{{ $money($prod->price) }}</div>
                        @elseif ($priceMode === 'sale')
                            <div class="bc-price">
                                {{ $money($prod->final_price) }}
                                @if ($prod->is_on_sale)
                                    <s>{{ $money($prod->price) }}</s>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
(function () {
    function filterRows() {
        const q = ($('#bc-search').val() || '').trim().toLowerCase();
        const cat = $('#bc-cat').val() || '';
        $('.bc-row').each(function () {
            const $r = $(this);
            const matchQ = !q || String($r.data('name')).includes(q);
            const matchC = !cat || String($r.data('cat')) === cat;
            $r.toggle(matchQ && matchC);
        });
    }

    $('#bc-search').on('input', filterRows);
    $('#bc-cat').on('change', filterRows);

    $('#bc-select-all').on('click', function () {
        $('.bc-row:visible .bc-check:not(:disabled)').prop('checked', true);
    });
    $('#bc-select-none').on('click', function () {
        $('.bc-check').prop('checked', false);
    });
    $('.bc-fill-qty').on('click', function () {
        const mode = $(this).data('mode');
        $('.bc-row:visible').each(function () {
            const $r = $(this);
            const $q = $r.find('.bc-qty:not(:disabled)');
            if (!$q.length) return;
            $q.val(mode === 'stock' ? Math.min(200, Number($r.data('stock') || 1)) : mode);
        });
    });
})();
</script>
</body>
</html>
