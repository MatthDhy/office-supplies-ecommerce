@extends('layouts.admin')
@section('title', 'Bán tại quầy (POS)')

@push('styles')
    <link href="{{ asset('assets/css/pages/admin-pos.css') }}" rel="stylesheet">
@endpush

@section('content')
@php
    $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫';
    $sampleBarcode = $quickProducts->first(fn ($p) => !empty($p['barcode']))['barcode'] ?? '';
@endphp

<div id="pos-app"
     data-lookup-url="{{ route('admin.pos.lookup') }}"
     data-store-url="{{ route('admin.pos.orders.store') }}"
     data-pull-url="{{ route('admin.pos.scan.pull') }}"
     data-clear-url="{{ route('admin.pos.scan.clear') }}"
     data-simulate-url="{{ route('admin.pos.scan.simulate') }}"
     data-coupon-url="{{ route('admin.pos.coupon.preview') }}"
     data-scanner-configured="{{ $scannerConfigured ? 1 : 0 }}"
     data-sepay-configured="{{ $sepayConfigured ? 1 : 0 }}">

    {{-- Header + Nút kết nối điện thoại --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0">Bán tại quầy (POS)</h1>
            <div class="small text-muted">Quét mã USB/ĐT · Trừ kho tức thì · Tiền mặt &amp; VietQR SePay</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" id="pos-toggle-poll" class="pos-status-pill {{ $scannerConfigured ? 'is-active' : '' }}">
                <span class="pos-dot"></span>
                <span id="pos-poll-label">{{ $scannerConfigured ? 'Đang nhận mã từ ĐT' : 'Nhận từ ĐT: Tắt' }}</span>
            </button>
            <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#posPhoneModal">
                <i class="bi bi-phone me-1"></i>Cài máy quét ĐT
            </button>
            <button type="button" id="pos-toggle-sound" class="btn btn-outline-secondary btn-sm" title="Bật/tắt tiếng bíp">
                <i class="bi bi-volume-up-fill"></i>
            </button>
            <a href="{{ route('admin.products.barcodes') }}" target="_blank" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-upc-scan me-1"></i>In tem
            </a>
            <a href="{{ route('admin.orders.index', ['channel' => 'pos']) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-receipt me-1"></i>Đơn tại quầy
            </a>
        </div>
    </div>

    {{-- KPI ca hôm nay --}}
    <div class="row g-2 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card adm-kpi h-100"><div class="card-body py-2 px-3 d-flex align-items-center gap-2">
                <div class="adm-kpi__icon adm-kpi__icon--forest"><i class="bi bi-bag-check"></i></div>
                <div>
                    <div class="small text-muted">Đơn tại quầy hôm nay</div>
                    <div class="fs-5 adm-kpi__val" id="pos-stat-orders">{{ $todayStats['order_count'] }}</div>
                </div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card adm-kpi adm-kpi--gold h-100"><div class="card-body py-2 px-3 d-flex align-items-center gap-2">
                <div class="adm-kpi__icon adm-kpi__icon--gold"><i class="bi bi-cash-stack"></i></div>
                <div>
                    <div class="small text-muted">Thu tiền mặt</div>
                    <div class="fs-5 adm-kpi__val" id="pos-stat-cash">{{ $money($todayStats['cash_revenue']) }}</div>
                </div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card adm-kpi h-100"><div class="card-body py-2 px-3 d-flex align-items-center gap-2">
                <div class="adm-kpi__icon adm-kpi__icon--forest"><i class="bi bi-qr-code-scan"></i></div>
                <div>
                    <div class="small text-muted">Chuyển khoản QR</div>
                    <div class="fs-5 adm-kpi__val" id="pos-stat-sepay">{{ $money($todayStats['sepay_revenue']) }}</div>
                </div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card adm-kpi adm-kpi--gold h-100"><div class="card-body py-2 px-3 d-flex align-items-center gap-2">
                <div class="adm-kpi__icon adm-kpi__icon--gold"><i class="bi bi-graph-up-arrow"></i></div>
                <div>
                    <div class="small text-muted">Tổng doanh thu quầy</div>
                    <div class="fs-5 adm-kpi__val" id="pos-stat-total">{{ $money($todayStats['total_revenue']) }}</div>
                </div>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        {{-- CỘT TRÁI: Ô quét + Giỏ tính tiền + Chọn nhanh --}}
        <div class="col-lg-7 col-xl-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="pos-scan-wrap">
                        <i class="bi bi-upc-scan pos-scan-icon"></i>
                        <input type="text" id="pos-scan-input" class="form-control pos-scan-input"
                               placeholder="Quét mã vạch (USB) hoặc nhập tên, hãng, #ID..." autocomplete="off">
                        <span class="pos-scan-hint">F2 · Enter</span>
                        <div id="pos-lookup-dropdown" class="pos-lookup-dropdown d-none"></div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-basket3 me-2 text-success"></i>Đơn đang tính tiền (<span id="pos-cart-items-count">0</span> SP)</span>
                    <button type="button" id="pos-btn-clear-cart" class="btn btn-sm btn-outline-danger" disabled>
                        <i class="bi bi-x-circle me-1"></i>Xóa giỏ
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-center" style="width:126px">Số lượng</th>
                                <th class="text-end">Thành tiền</th>
                                <th style="width:44px"></th>
                            </tr>
                        </thead>
                        <tbody id="pos-cart-body"></tbody>
                    </table>
                </div>
            </div>

            {{-- Chọn nhanh sản phẩm --}}
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-bold"><i class="bi bi-grid-3x3-gap me-2 text-success"></i>Chọn nhanh tại quầy</span>
                    <select id="pos-quick-cat" class="form-select form-select-sm" style="max-width:220px">
                        <option value="">Tất cả danh mục</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="card-body">
                    <div id="pos-quick-grid" class="pos-quick-grid"></div>
                </div>
            </div>
        </div>

        {{-- CỘT PHẢI: Thanh toán & Đơn vừa bán --}}
        <div class="col-lg-5 col-xl-4">
            <div class="pos-checkout-sticky d-flex flex-column gap-3">
                <div class="card">
                    <div class="card-body d-flex flex-column gap-3">
                        <div class="pos-total-box">
                            <div class="small opacity-75">TỔNG THANH TOÁN (ĐÃ GỒM GIÁ BÁN)</div>
                            <div class="pos-total-box__amount" id="pos-total-amount">0₫</div>
                            <div class="small mt-1 d-none" id="pos-discount-summary">
                                <span class="opacity-75">Tạm tính: <span id="pos-subtotal-amount">0₫</span></span>
                                <span class="mx-1 opacity-50">·</span>
                                <span class="text-warning fw-semibold">Giảm (<span id="pos-discount-code"></span>): -<span id="pos-discount-amount">0₫</span></span>
                            </div>
                            <div class="small opacity-75 mt-1">Phí giao hàng: 0₫ · Mua trực tiếp tại cửa hàng</div>
                        </div>

                        {{-- Mã giảm giá tại quầy --}}
                        <div class="border rounded-3 p-2 bg-light">
                            <label for="pos-coupon-code" class="form-label small fw-semibold mb-1"><i class="bi bi-ticket-perforated me-1"></i>Mã giảm giá tại quầy (tùy chọn)</label>
                            @if ($posCoupons->isNotEmpty())
                                <select id="pos-coupon-select" class="form-select form-select-sm mb-1">
                                    <option value="">-- Chọn nhanh ưu đãi đang chạy --</option>
                                    @foreach ($posCoupons as $cp)
                                        <option value="{{ $cp['code'] }}">{{ $cp['code'] }} — {{ $cp['description'] }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <div class="input-group input-group-sm">
                                <input type="text" id="pos-coupon-code" maxlength="50" class="form-control text-uppercase font-monospace" placeholder="Nhập mã ưu đãi...">
                                <button type="button" id="pos-btn-apply-coupon" class="btn btn-dark">Áp dụng</button>
                                <button type="button" id="pos-btn-clear-coupon" class="btn btn-outline-danger d-none" title="Gỡ mã giảm giá"><i class="bi bi-x-lg"></i></button>
                            </div>
                            <div id="pos-coupon-msg" class="small mt-1 d-none"></div>
                        </div>

                        <div class="row g-2">
                            <div class="col-6">
                                <button type="button" class="pos-method-tab w-100 is-active" data-method="cash">
                                    <i class="bi bi-cash-coin"></i> Tiền mặt
                                </button>
                            </div>
                            <div class="col-6">
                                <button type="button" class="pos-method-tab w-100" data-method="sepay">
                                    <i class="bi bi-qr-code"></i> Chuyển khoản QR
                                </button>
                            </div>
                        </div>

                        {{-- Tiền mặt --}}
                        <div id="pos-pane-cash" class="d-flex flex-column gap-2">
                            <div>
                                <label for="pos-cash-tender" class="form-label small fw-semibold mb-1">Tiền khách đưa (chỉ dùng tính tiền thối)</label>
                                <input type="number" id="pos-cash-tender" min="0" step="1000" class="form-control" placeholder="VD: 100000">
                                <div id="pos-tender-chips" class="d-flex flex-wrap gap-1 mt-2"></div>
                            </div>
                            <div id="pos-change-box" class="pos-change-box d-flex justify-content-between align-items-center d-none">
                                <span class="small fw-semibold" id="pos-change-label">Tiền thối lại:</span>
                                <span class="fs-5 fw-bold" id="pos-change-value">0₫</span>
                            </div>
                            <button type="button" id="pos-btn-pay-cash" class="btn btn-adm-gold btn-lg w-100 mt-1" disabled>
                                <i class="bi bi-check2-circle me-1"></i>Thanh toán tiền mặt (F9)
                            </button>
                        </div>

                        {{-- Chuyển khoản QR SePay --}}
                        <div id="pos-pane-sepay" class="d-flex flex-column gap-2 d-none">
                            @if ($sepayConfigured)
                                <div class="alert alert-success py-2 px-3 small mb-0">
                                    Tạo mã VietQR động đúng số tiền. Đơn tự động hoàn tất khi webhook SePay xác nhận tiền vào (hạn {{ $qrExpireMinutes }} phút).
                                </div>
                            @else
                                <div class="alert alert-warning py-2 px-3 small mb-0">
                                    Chưa cấu hình đầy đủ <code>SEPAY_*</code> trong <code>.env</code> nên tạm khóa tạo mã QR.
                                </div>
                            @endif
                            <button type="button" id="pos-btn-pay-qr" class="btn btn-dark btn-lg w-100" disabled>
                                <i class="bi bi-qr-code-scan me-1"></i>Tạo mã QR thanh toán
                            </button>
                        </div>

                        {{-- Thông tin khách tùy chọn --}}
                        <div class="border-top pt-2">
                            <button class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#pos-customer-collapse">
                                <i class="bi bi-person-plus me-1"></i>Ghi tên khách / ghi chú (tùy chọn)
                            </button>
                            <div class="collapse mt-2" id="pos-customer-collapse">
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="text" id="pos-customer-name" maxlength="100" class="form-control form-control-sm" placeholder="Tên (mặc định Khách lẻ)">
                                    </div>
                                    <div class="col-6">
                                        <input type="text" id="pos-customer-phone" maxlength="20" class="form-control form-control-sm" placeholder="Số điện thoại">
                                    </div>
                                    <div class="col-12">
                                        <input type="text" id="pos-order-note" maxlength="500" class="form-control form-control-sm" placeholder="Ghi chú in trên hóa đơn...">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="pos-auto-print">
                            <label class="form-check-label small text-muted" for="pos-auto-print">Tự mở trang in hóa đơn K80 sau khi bán</label>
                        </div>
                    </div>
                </div>

                {{-- Đơn vừa bán hôm nay --}}
                <div class="card">
                    <div class="card-header fw-bold small"><i class="bi bi-clock-history me-1"></i>Đơn tại quầy gần nhất hôm nay</div>
                    <div class="card-body py-2" id="pos-recent-orders">
                        @forelse ($recentOrders as $ro)
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <div>
                                    <a href="{{ route('admin.orders.show', $ro) }}" class="fw-semibold small text-decoration-none">{{ $ro->order_code }}</a>
                                    <div class="text-muted" style="font-size:11.5px">
                                        {{ $ro->created_at?->format('H:i') }} ·
                                        {{ $ro->payment_method === 'cash' ? 'Tiền mặt' : 'QR SePay' }} ·
                                        {{ $ro->items_count }} dòng
                                        @if ($ro->status === \App\Models\Order::PENDING)
                                            <span class="badge bg-warning text-dark">Chờ QR</span>
                                        @elseif ($ro->status === \App\Models\Order::CANCELLED)
                                            <span class="badge bg-secondary">Đã hủy</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-semibold small">{{ $money($ro->total_amount) }}</span>
                                    <a href="{{ route('admin.orders.print', ['order' => $ro, 'format' => 'receipt']) }}"
                                       target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="In hóa đơn K80">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="text-muted small py-3 text-center pos-recent-empty">Chưa có đơn tại quầy nào hôm nay.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal QR Thanh toán SePay --}}
<div class="modal fade" id="posQrModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h6 fw-bold mb-0"><i class="bi bi-qr-code-scan me-1"></i>Khách quét mã thanh toán</h2>
                <span class="badge bg-warning text-dark font-monospace" id="pos-qr-countdown">--:--</span>
            </div>
            <div class="modal-body text-center">
                <div class="small text-muted">Mã đơn hàng: <strong id="pos-qr-code" class="text-dark"></strong></div>
                <div class="fs-3 fw-bold text-success mb-2" id="pos-qr-amount">0₫</div>
                <div class="pos-qr-frame mb-2">
                    <img id="pos-qr-img" src="" alt="VietQR SePay">
                </div>
                <div class="small fw-semibold" id="pos-qr-bank"></div>
                <div class="small text-muted mb-2" id="pos-qr-account-name"></div>
                <div class="alert alert-light border small py-2 mb-0 d-flex align-items-center justify-content-center gap-2">
                    <span class="spinner-border spinner-border-sm text-success" role="status"></span>
                    <span id="pos-qr-status-text">Đang chờ webhook SePay xác nhận...</span>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <div class="small text-muted">Chỉ tự xác nhận qua webhook ký số.</div>
                <button type="button" id="pos-qr-cancel-btn" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-x-circle me-1"></i>Hủy đơn QR &amp; hoàn kho
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Hoàn tất đơn & In K80 --}}
<div class="modal fade" id="posDoneModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content text-center">
            <div class="modal-body p-4">
                <div class="fs-1 text-success mb-1"><i class="bi bi-check-circle-fill"></i></div>
                <div class="fw-bold fs-5">Thanh toán thành công</div>
                <div class="text-muted small mb-2">Mã đơn: <strong id="pos-done-code" class="text-dark"></strong></div>
                <div class="fs-4 fw-bold text-dark mb-1" id="pos-done-total">0₫</div>
                <div class="small text-muted mb-3" id="pos-done-method"></div>
                <div class="d-grid gap-2">
                    <a href="#" id="pos-done-print" target="_blank" class="btn btn-adm-gold">
                        <i class="bi bi-printer me-1"></i>In hóa đơn K80
                    </a>
                    <a href="#" id="pos-done-detail" class="btn btn-outline-dark btn-sm">Xem chi tiết đơn</a>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Bán đơn tiếp theo</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Hướng dẫn & Test máy quét ĐT (HTTP Shortcuts) --}}
<div class="modal fade" id="posPhoneModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h6 fw-bold mb-0"><i class="bi bi-phone me-1"></i>Kết nối điện thoại làm máy quét không dây</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body small">
                @if (!$scannerConfigured)
                    <div class="alert alert-warning py-2">
                        <strong>Chưa bật token:</strong> Hãy thêm <code>POS_SCANNER_TOKEN=&lt;chuoi-bi-mat&gt;</code> vào file <code>.env</code> trên server để điện thoại gửi được mã vạch.
                    </div>
                @else
                    <div class="alert alert-success py-2">
                        Server đã cấu hình <code>POS_SCANNER_TOKEN</code>. Cài app <strong>HTTP Shortcuts</strong> (Android) 1 lần để quét gửi thẳng về VPS HTTP.
                    </div>
                @endif

                <label class="form-label fw-semibold mb-1">Endpoint nhận mã quét (POST)</label>
                <div class="input-group input-group-sm mb-3">
                    <input type="text" id="pos-endpoint-text" class="form-control font-monospace" value="{{ $scanEndpoint }}" readonly>
                    <button type="button" id="pos-copy-endpoint" class="btn btn-outline-dark">Chép</button>
                </div>

                <div class="bg-light border rounded p-2 mb-3 font-monospace" style="font-size:12px">
                    <div><strong>Header:</strong> X-Scanner-Token: &lt;giá trị POS_SCANNER_TOKEN&gt;</div>
                    <div><strong>Content-Type:</strong> application/json</div>
                    <div><strong>Body:</strong> {"code": "{barcode}"}</div>
                </div>

                <div class="border-top pt-3">
                    <label class="form-label fw-semibold mb-1">Thử nhanh giả lập điện thoại gửi mã (chỉ Admin)</label>
                    <div class="input-group input-group-sm">
                        <input type="text" id="pos-sim-code" class="form-control font-monospace"
                               value="{{ $sampleBarcode }}" placeholder="Nhập mã vạch SP có sẵn...">
                        <button type="button" id="pos-sim-btn" class="btn btn-dark">Gửi thử vào POS</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script>window.POS_INITIAL_QUICK = @json($quickProducts);</script>
    <script src="{{ asset('assets/js/admin-pos.js') }}"></script>
@endpush
