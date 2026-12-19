@extends('layouts.app')

@section('title', 'Giỏ hàng')

@push('styles')
<link href="{{ asset('assets/css/pages/catalog.css') }}" rel="stylesheet">
<link href="{{ asset('assets/css/pages/orders.css') }}" rel="stylesheet">
@endpush

@section('content')
@php
    $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫';
    $freeShipFrom = \App\Services\OrderService::FREE_SHIP_THRESHOLD;
    $shippingFee = app(\App\Services\OrderService::class)->shippingFee($cart['subtotal']);
    $missing = max(0, $freeShipFrom - $cart['subtotal']);
    $freeShipPct = $freeShipFrom > 0 ? min(100, (int) round(($cart['subtotal'] / $freeShipFrom) * 100)) : 100;
@endphp

<div class="pc-container cat">

    <nav class="cat-crumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a> /
        <span aria-current="page">Giỏ hàng</span>
    </nav>

    <header class="cat-head">
        <div>
            <h1 class="cat-title">Giỏ hàng</h1>
            <p class="cat-summary" id="cart-summary-text">
                Đang có <span id="cart-page-count">{{ $cart['count'] }}</span> sản phẩm
            </p>
        </div>
    </header>

    <hr class="cat-rule">

    @if (!empty($cart['notices']))
        <div class="od-alert od-alert--danger mb-3" id="cart-notices-box" role="status">
            <div>
                <strong>Giỏ hàng vừa được cập nhật theo tồn kho mới nhất:</strong>
                <ul class="mb-0 mt-1 ps-3">
                    @foreach ($cart['notices'] as $notice)
                        <li>{{ $notice }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @else
        <div class="od-alert od-alert--danger mb-3 d-none" id="cart-notices-box" role="status"></div>
    @endif

    @if (empty($cart['items']))
        <div class="cat-empty" id="cart-empty-box">
            <i class="bi bi-bag" aria-hidden="true"></i>
            <h2>Giỏ hàng đang trống.</h2>
            <p>Khám phá các sản phẩm văn phòng phẩm và thêm vào giỏ để bắt đầu mua sắm.</p>
            <a href="{{ route('products.index') }}" class="pc-btn pc-btn--primary">Tiếp tục mua sắm</a>
        </div>
    @else
        <div class="cat-empty d-none" id="cart-empty-box">
            <i class="bi bi-bag" aria-hidden="true"></i>
            <h2>Giỏ hàng đang trống.</h2>
            <p>Khám phá các sản phẩm văn phòng phẩm và thêm vào giỏ để bắt đầu mua sắm.</p>
            <a href="{{ route('products.index') }}" class="pc-btn pc-btn--primary">Tiếp tục mua sắm</a>
        </div>

        <div class="od-layout" id="cart-main-layout">
            {{-- ============ DANH SÁCH SẢN PHẨM TRONG GIỎ ============ --}}
            <section aria-labelledby="cart-items-title">
                <h2 id="cart-items-title" class="od-h2">Sản phẩm đã chọn</h2>

                <ul class="od-items" id="cart-items-list">
                    @foreach ($cart['items'] as $item)
                        <li class="od-item" data-id="{{ $item['product_id'] }}">
                            <a href="{{ route('products.show', $item['slug']) }}"
                               class="pc-photo pc-bg-{{ $item['tone'] ?? 'soft' }} {{ !empty($item['cutout']) ? 'pc-photo--product' : 'pc-photo--cover' }} {{ !empty($item['image_blend']) ? 'pc-photo--multiply' : '' }} od-item__img"
                               tabindex="-1" aria-hidden="true">
                                <img src="{{ $item['image_url'] }}" alt="" loading="lazy">
                            </a>

                            <div class="od-item__body">
                                <p class="od-item__name">
                                    <a href="{{ route('products.show', $item['slug']) }}">{{ $item['name'] }}</a>
                                </p>
                                <p class="od-muted mb-2">
                                    Đơn giá: {{ $money($item['unit_price']) }}
                                    @if ($item['stock'] <= 10)
                                        · <span class="text-danger">Chỉ còn {{ $item['stock'] }} sản phẩm</span>
                                    @endif
                                </p>

                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <div class="input-group input-group-sm" style="width: 126px;">
                                        <button type="button" class="btn btn-outline-dark btn-qty-dec" aria-label="Giảm số lượng">−</button>
                                        <input type="number" class="form-control text-center cart-qty-input"
                                               value="{{ $item['quantity'] }}" min="1" max="{{ min(999, $item['stock']) }}"
                                               aria-label="Số lượng {{ $item['name'] }}">
                                        <button type="button" class="btn btn-outline-dark btn-qty-inc" aria-label="Tăng số lượng">+</button>
                                    </div>

                                    <button type="button" class="btn btn-sm btn-outline-danger btn-cart-remove"
                                            aria-label="Xóa {{ $item['name'] }} khỏi giỏ">
                                        <i class="bi bi-trash" aria-hidden="true"></i> Xóa
                                    </button>
                                </div>
                            </div>

                            <p class="od-item__sum cart-line-subtotal">{{ $money($item['subtotal']) }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- ============ TỔNG KẾT GIỎ HÀNG ============ --}}
            <aside class="od-side">
                <div class="od-alert od-alert--stack {{ $missing > 0 ? 'od-alert--info' : 'od-alert--success' }}" id="cart-freeship-box">
                    <span id="cart-freeship-text">
                        @if ($missing > 0)
                            Mua thêm <strong>{{ $money($missing) }}</strong> để được <strong>miễn phí vận chuyển</strong>.
                        @else
                            Đơn hàng của bạn đã đủ điều kiện <strong>miễn phí vận chuyển</strong>!
                        @endif
                    </span>
                    <div class="od-progress" aria-hidden="true">
                        <span class="od-progress__bar" id="cart-freeship-bar" style="width: {{ $freeShipPct }}%"></span>
                    </div>
                </div>

                <section class="od-box" aria-labelledby="cart-sum-title">
                    <h2 id="cart-sum-title" class="od-h3">Tạm tính đơn hàng</h2>

                    <dl class="od-sum">
                        <div>
                            <dt>Tạm tính</dt>
                            <dd id="cart-subtotal">{{ $money($cart['subtotal']) }}</dd>
                        </div>
                        <div>
                            <dt>Phí vận chuyển (ước tính)</dt>
                            <dd id="cart-shipping">{{ $shippingFee > 0 ? $money($shippingFee) : 'Miễn phí' }}</dd>
                        </div>
                        <div class="od-sum__total">
                            <dt>Tổng tạm tính</dt>
                            <dd id="cart-total">{{ $money($cart['subtotal'] + $shippingFee) }}</dd>
                        </div>
                    </dl>

                    <p class="od-muted mt-2 mb-3">
                        Mã giảm giá được áp dụng tại bước thanh toán.
                    </p>

                    <div class="d-grid gap-2">
                        <a href="{{ route('checkout.index') }}" class="pc-btn pc-btn--primary w-100">
                            Tiến hành thanh toán
                        </a>
                        <a href="{{ route('products.index') }}" class="pc-btn pc-btn--outline w-100">
                            Tiếp tục mua sắm
                        </a>
                    </div>
                </section>
            </aside>
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
(() => {
    const updateUrl = @json(route('cart.update'));
    const removeUrl = @json(route('cart.remove'));
    const freeShipFrom = {{ $freeShipFrom }};
    const defaultShip = {{ \App\Services\OrderService::SHIPPING_FEE }};
    const fmt = n => Number(n || 0).toLocaleString('vi-VN') + '₫';

    function renderCart(cart) {
        const items = cart.items || [];
        const subtotal = Number(cart.subtotal || 0);
        const count = Number(cart.count || 0);
        const notices = cart.notices || [];

        const $noticeBox = $('#cart-notices-box');
        if (notices.length) {
            const $ul = $('<ul class="mb-0 mt-1 ps-3"></ul>');
            notices.forEach(n => $ul.append($('<li></li>').text(n)));
            $noticeBox.empty()
                .append('<div><strong>Giỏ hàng vừa được cập nhật theo tồn kho mới nhất:</strong></div>')
                .find('div').append($ul);
            $noticeBox.removeClass('d-none');
        }

        setCartCount(count);
        $('#cart-page-count').text(count);

        if (items.length === 0) {
            $('#cart-main-layout').addClass('d-none');
            $('#cart-empty-box').removeClass('d-none');
            return;
        }

        const byId = {};
        items.forEach(it => { byId[it.product_id] = it; });

        $('#cart-items-list .od-item').each(function () {
            const $row = $(this);
            const id = Number($row.data('id'));
            if (!byId[id]) {
                $row.remove();
                return;
            }
            $row.find('.cart-qty-input').val(byId[id].quantity).attr('max', Math.min(999, byId[id].stock));
            $row.find('.cart-line-subtotal').text(fmt(byId[id].subtotal));
        });

        const ship = (subtotal <= 0 || subtotal >= freeShipFrom) ? 0 : defaultShip;
        const missing = Math.max(0, freeShipFrom - subtotal);

        $('#cart-subtotal').text(fmt(subtotal));
        $('#cart-shipping').text(ship > 0 ? fmt(ship) : 'Miễn phí');
        $('#cart-total').text(fmt(subtotal + ship));

        const $fs = $('#cart-freeship-box');
        const $fsText = $('#cart-freeship-text');
        const pct = freeShipFrom > 0 ? Math.min(100, Math.round((subtotal / freeShipFrom) * 100)) : 100;
        $('#cart-freeship-bar').css('width', pct + '%');
        if (missing > 0) {
            $fs.removeClass('od-alert--success').addClass('od-alert--info');
            $fsText.empty()
                .append(document.createTextNode('Mua thêm '))
                .append($('<strong></strong>').text(fmt(missing)))
                .append(document.createTextNode(' để được '))
                .append($('<strong></strong>').text('miễn phí vận chuyển'))
                .append(document.createTextNode('.'));
        } else {
            $fs.removeClass('od-alert--info').addClass('od-alert--success');
            $fsText.empty()
                .append(document.createTextNode('Đơn hàng của bạn đã đủ điều kiện '))
                .append($('<strong></strong>').text('miễn phí vận chuyển'))
                .append(document.createTextNode('!'));
        }
    }

    function sendQty($row, qty) {
        const id = Number($row.data('id'));
        const max = Number($row.find('.cart-qty-input').attr('max') || 999);
        const clamped = Math.max(1, Math.min(max, Number(qty) || 1));

        $row.find('button, input').prop('disabled', true);
        ajaxCall('PATCH', updateUrl, { product_id: id, quantity: clamped })
            .done(res => renderCart(res.data))
            .always(() => $row.find('button, input').prop('disabled', false));
    }

    $(document).on('click', '.btn-qty-dec', function () {
        const $row = $(this).closest('.od-item');
        const cur = Number($row.find('.cart-qty-input').val() || 1);
        if (cur > 1) sendQty($row, cur - 1);
    });

    $(document).on('click', '.btn-qty-inc', function () {
        const $row = $(this).closest('.od-item');
        const $inp = $row.find('.cart-qty-input');
        const cur = Number($inp.val() || 1);
        const max = Number($inp.attr('max') || 999);
        if (cur < max) sendQty($row, cur + 1);
    });

    $(document).on('change', '.cart-qty-input', function () {
        sendQty($(this).closest('.od-item'), $(this).val());
    });

    $(document).on('click', '.btn-cart-remove', function () {
        const $row = $(this).closest('.od-item');
        const id = Number($row.data('id'));
        $row.find('button, input').prop('disabled', true);
        ajaxCall('DELETE', removeUrl, { product_id: id })
            .done(res => {
                renderCart(res.data);
                toast(res.message, 'success');
            })
            .always(() => $row.find('button, input').prop('disabled', false));
    });
})();
</script>
@endpush
