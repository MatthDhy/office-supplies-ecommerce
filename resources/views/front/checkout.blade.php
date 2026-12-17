@extends('layouts.app')

@section('title', 'Thanh toán')

@push('styles')
<link href="{{ asset('assets/css/pages/catalog.css') }}" rel="stylesheet">
<link href="{{ asset('assets/css/pages/orders.css') }}" rel="stylesheet">
@endpush

{{-- CheckoutController@index truyền: $cart, $user, $addresses, $default, $shippingFee, $freeShipFrom --}}
@section('content')
@php
    $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫';
    $initName = old('shipping_name', $default?->receiver_name ?? $user->full_name);
    $initPhone = old('shipping_phone', $default?->receiver_phone ?? $user->phone);
    $initAddress = old('shipping_address', $default?->address ?? '');
    $initMethod = old('payment_method', 'cod');
    $initCoupon = old('coupon_code', '');
@endphp

<div class="pc-container cat">

    <nav class="cat-crumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a> /
        <a href="{{ route('cart.index') }}">Giỏ hàng</a> /
        <span aria-current="page">Thanh toán</span>
    </nav>

    <header class="cat-head">
        <div>
            <h1 class="cat-title">Thanh toán</h1>
            <p class="cat-summary">Miễn phí vận chuyển cho đơn từ {{ $money($freeShipFrom) }} (sau giảm giá)</p>
        </div>
    </header>

    <hr class="cat-rule">

    <form method="POST" action="{{ route('checkout.store') }}" id="checkout-form" class="od-layout">
        @csrf
        <input type="hidden" name="coupon_code" id="co-coupon-hidden" value="{{ $initCoupon }}">

        {{-- ============ CỘT TRÁI: ĐỊA CHỈ + PHƯƠNG THỨC THANH TOÁN ============ --}}
        <section class="d-flex flex-column gap-4" aria-labelledby="co-ship-title">
            @if ($addresses->isNotEmpty())
                <div class="od-box">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="od-h3 mb-0">Chọn nhanh từ sổ địa chỉ</h2>
                        <a href="{{ route('profile.edit') }}" class="small">Quản lý sổ địa chỉ</a>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        @foreach ($addresses as $addr)
                            <label class="d-flex align-items-start gap-2 p-2 border rounded bg-white" style="cursor:pointer;">
                                <input type="radio"
                                       name="saved_address_choice"
                                       form="saved-address-picker"
                                       class="form-check-input mt-1 co-address-radio"
                                       value="{{ $addr->id }}"
                                       data-name="{{ $addr->receiver_name }}"
                                       data-phone="{{ $addr->receiver_phone }}"
                                       data-address="{{ $addr->address }}"
                                       @checked($default && $default->id === $addr->id && !old('shipping_address'))>
                                <span class="small">
                                    <strong>{{ $addr->receiver_name }}</strong> · {{ $addr->receiver_phone }}
                                    @if ($addr->is_default)
                                        <span class="badge bg-dark ms-1">Mặc định</span>
                                    @endif
                                    <br>
                                    <span class="text-muted">{{ $addr->address }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="od-box">
                <h2 id="co-ship-title" class="od-h3">Thông tin nhận hàng</h2>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="shipping_name" class="form-label fw-semibold">Họ tên người nhận</label>
                        <input type="text" id="shipping_name" name="shipping_name" value="{{ $initName }}"
                               class="form-control @error('shipping_name') is-invalid @enderror" required maxlength="100">
                        @error('shipping_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="shipping_phone" class="form-label fw-semibold">Số điện thoại</label>
                        <input type="text" id="shipping_phone" name="shipping_phone" value="{{ $initPhone }}"
                               class="form-control @error('shipping_phone') is-invalid @enderror" required placeholder="0901234567">
                        @error('shipping_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <label for="shipping_address" class="form-label fw-semibold">Địa chỉ giao hàng</label>
                        <textarea id="shipping_address" name="shipping_address" rows="2"
                                  class="form-control @error('shipping_address') is-invalid @enderror" required maxlength="500">{{ $initAddress }}</textarea>
                        @error('shipping_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <label for="note" class="form-label fw-semibold">Ghi chú đơn hàng (tùy chọn)</label>
                        <textarea id="note" name="note" rows="2"
                                  class="form-control @error('note') is-invalid @enderror" maxlength="500"
                                  placeholder="Ví dụ: Giao giờ hành chính...">{{ old('note') }}</textarea>
                        @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="od-box">
                <h2 class="od-h3">Phương thức thanh toán</h2>

                <div class="d-flex flex-column gap-2">
                    <label class="d-flex align-items-start gap-2 p-3 border rounded bg-white" style="cursor:pointer;">
                        <input type="radio" name="payment_method" value="cod" class="form-check-input mt-1"
                               @checked($initMethod === 'cod')>
                        <span>
                            <strong>Thanh toán khi nhận hàng (COD)</strong><br>
                            <span class="small text-muted">Thanh toán tiền mặt cho nhân viên giao hàng.</span>
                        </span>
                    </label>

                    <label class="d-flex align-items-start gap-2 p-3 border rounded bg-white" style="cursor:pointer;">
                        <input type="radio" name="payment_method" value="sepay" class="form-check-input mt-1"
                               @checked($initMethod === 'sepay')>
                        <span>
                            <strong>Chuyển khoản ngân hàng qua VietQR (SePay)</strong><br>
                            <span class="small text-muted">Sinh mã VietQR động riêng cho đơn hàng, xác nhận tự động trong vài giây.</span>
                        </span>
                    </label>
                </div>
                @error('payment_method') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
            </div>
        </section>

        {{-- ============ CỘT PHẢI: TÓM TẮT ĐƠN + COUPON AJAX ============ --}}
        <aside class="od-side">
            <section class="od-box" aria-labelledby="co-items-title">
                <h2 id="co-items-title" class="od-h3">Đơn hàng ({{ $cart['count'] }} sản phẩm)</h2>

                <ul class="list-unstyled mb-3 d-flex flex-column gap-2">
                    @foreach ($cart['items'] as $item)
                        <li class="d-flex justify-content-between align-items-start gap-2 small pb-2 border-bottom">
                            <div>
                                <div class="fw-semibold">{{ $item['name'] }}</div>
                                <div class="text-muted">{{ $money($item['unit_price']) }} × {{ $item['quantity'] }}</div>
                            </div>
                            <span class="fw-semibold text-nowrap">{{ $money($item['subtotal']) }}</span>
                        </li>
                    @endforeach
                </ul>

                {{-- Khối áp mã giảm giá AJAX --}}
                <div class="mb-3">
                    <label for="co-coupon-input" class="form-label small fw-semibold">Mã giảm giá</label>
                    <div class="input-group">
                        <input type="text" id="co-coupon-input" value="{{ $initCoupon }}"
                               class="form-control text-uppercase" placeholder="Nhập mã giảm giá">
                        <button type="button" class="btn btn-dark" id="btn-apply-coupon">Áp dụng</button>
                    </div>
                    <div class="small mt-1 d-none" id="co-coupon-msg"></div>
                    @error('coupon_code') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <dl class="od-sum">
                    <div>
                        <dt>Tạm tính</dt>
                        <dd id="co-subtotal">{{ $money($cart['subtotal']) }}</dd>
                    </div>
                    <div id="co-discount-row" class="d-none">
                        <dt>Giảm giá <span id="co-coupon-label"></span></dt>
                        <dd class="text-success" id="co-discount">-0₫</dd>
                    </div>
                    <div>
                        <dt>Phí vận chuyển</dt>
                        <dd id="co-shipping">{{ $shippingFee > 0 ? $money($shippingFee) : 'Miễn phí' }}</dd>
                    </div>
                    <div class="od-sum__total">
                        <dt>Tổng thanh toán</dt>
                        <dd id="co-total">{{ $money($cart['subtotal'] + $shippingFee) }}</dd>
                    </div>
                </dl>
            </section>

            <button type="submit" class="pc-btn pc-btn--primary w-100" id="btn-submit-order">
                Đặt hàng
            </button>
        </aside>
    </form>
    <form id="saved-address-picker" aria-hidden="true"></form>

</div>
@endsection

@push('scripts')
<script>
(() => {
    const applyUrl = @json(route('coupon.apply'));
    const baseSubtotal = {{ (int) $cart['subtotal'] }};
    const baseShip = {{ (int) $shippingFee }};
    const fmt = n => Number(n || 0).toLocaleString('vi-VN') + '₫';

    // Chọn nhanh từ sổ địa chỉ
    $(document).on('change', '.co-address-radio', function () {
        const $r = $(this);
        $('#shipping_name').val($r.data('name'));
        $('#shipping_phone').val($r.data('phone'));
        $('#shipping_address').val($r.data('address'));
    });

    function resetCoupon() {
        $('#co-coupon-hidden').val('');
        $('#co-discount-row').addClass('d-none');
        $('#co-shipping').text(baseShip > 0 ? fmt(baseShip) : 'Miễn phí');
        $('#co-total').text(fmt(baseSubtotal + baseShip));
    }

    // Áp mã giảm giá AJAX (chỉ để xem trước; backend OrderService luôn tính lại)
    $('#btn-apply-coupon').on('click', function () {
        const code = String($('#co-coupon-input').val() || '').trim().toUpperCase();
        const $btn = $(this);
        const $msg = $('#co-coupon-msg');

        if (!code) {
            resetCoupon();
            $msg.removeClass('d-none text-success').addClass('text-danger').text('Vui lòng nhập mã giảm giá.');
            return;
        }

        $btn.prop('disabled', true);
        ajaxCall('POST', applyUrl, { code })
            .done(res => {
                const d = res.data || {};
                $('#co-coupon-hidden').val(d.code);
                $('#co-coupon-input').val(d.code);
                $('#co-coupon-label').text(`(${d.code})`);
                $('#co-discount').text('-' + fmt(d.discount));
                $('#co-discount-row').removeClass('d-none');
                $('#co-shipping').text(d.shipping_fee > 0 ? fmt(d.shipping_fee) : 'Miễn phí');
                $('#co-total').text(fmt(d.total));
                $msg.removeClass('d-none text-danger').addClass('text-success').text(res.message);
            })
            .fail(() => {
                resetCoupon();
                $msg.addClass('d-none');
            })
            .always(() => $btn.prop('disabled', false));
    });

    // Chống bấm đúp khi đặt hàng
    $('#checkout-form').on('submit', function () {
        const $btn = $('#btn-submit-order');
        if ($btn.prop('disabled')) return false;
        $btn.prop('disabled', true).text('Đang xử lý...');
    });
})();
</script>
@endpush
