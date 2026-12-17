@extends('layouts.app')

@section('title', 'Thanh toán đơn ' . $order->order_code)

@push('styles')
<link href="{{ asset('assets/css/pages/catalog.css') }}" rel="stylesheet">
<link href="{{ asset('assets/css/pages/orders.css') }}" rel="stylesheet">
@endpush

@section('content')
@php
    $money = fn ($n) => number_format((int) $n, 0, ',', '.') . '₫';
@endphp

<div class="pc-container cat">

    <nav class="cat-crumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a> /
        <a href="{{ route('orders.index') }}">Đơn hàng của tôi</a> /
        <a href="{{ route('orders.show', $order->order_code) }}">{{ $order->order_code }}</a> /
        <span aria-current="page">Thanh toán VietQR</span>
    </nav>

    <header class="cat-head">
        <div>
            <h1 class="cat-title">Thanh toán đơn {{ $order->order_code }}</h1>
            <p class="cat-summary">Quét mã VietQR bằng ứng dụng ngân hàng để thanh toán tự động</p>
        </div>
        @if ($order->expires_at)
            <span class="od-badge od-badge--pending od-badge--lg" id="qr-countdown"
                  data-expires="{{ $order->expires_at->timestamp }}">
                Còn hạn đến {{ $order->expires_at->format('H:i d/m/Y') }}
            </span>
        @endif
    </header>

    <hr class="cat-rule">

    <div class="od-layout">
        {{-- ============ KHỐI QR CODE ============ --}}
        <section class="od-box text-center" aria-labelledby="qr-title">
            <h2 id="qr-title" class="od-h2 mb-2">Mã QR chuyển khoản</h2>
            <p class="od-muted mb-3">
                Số tiền và nội dung chuyển khoản đã được gắn sẵn theo đơn hàng <strong>{{ $order->order_code }}</strong>.
                Vui lòng không sửa nội dung hoặc số tiền.
            </p>

            <div class="d-inline-block p-3 bg-white border rounded-4 mb-3">
                <img src="{{ $payment->payment_url }}"
                     alt="Mã VietQR thanh toán đơn {{ $order->order_code }}"
                     style="max-width: 280px; width: 100%; height: auto;">
            </div>

            <div class="od-alert od-alert--info justify-content-center" role="status" id="qr-poll-status">
                <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                <span>Đang chờ xác nhận chuyển khoản từ ngân hàng...</span>
            </div>
        </section>

        {{-- ============ THÔNG TIN CHUYỂN KHOẢN THỦ CÔNG ============ --}}
        <aside class="od-side">
            <section class="od-box" aria-labelledby="bank-info-title">
                <h2 id="bank-info-title" class="od-h3">Thông tin chuyển khoản</h2>

                <dl class="od-sum">
                    <div>
                        <dt>Ngân hàng</dt>
                        <dd>{{ $bankInfo['bank_code'] }}</dd>
                    </div>
                    @if ($bankInfo['account_name'] !== '')
                        <div>
                            <dt>Chủ tài khoản</dt>
                            <dd>{{ $bankInfo['account_name'] }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt>Số tài khoản</dt>
                        <dd class="d-flex align-items-center gap-2 justify-content-end">
                            <span>{{ $bankInfo['account_number'] }}</span>
                            <button type="button" class="btn btn-sm btn-outline-dark btn-copy"
                                    data-copy="{{ $bankInfo['account_number'] }}" title="Sao chép số tài khoản">
                                <i class="bi bi-copy" aria-hidden="true"></i>
                            </button>
                        </dd>
                    </div>
                    <div>
                        <dt>Số tiền</dt>
                        <dd class="d-flex align-items-center gap-2 justify-content-end">
                            <strong>{{ $money($order->total_amount) }}</strong>
                            <button type="button" class="btn btn-sm btn-outline-dark btn-copy"
                                    data-copy="{{ (int) $order->total_amount }}" title="Sao chép số tiền">
                                <i class="bi bi-copy" aria-hidden="true"></i>
                            </button>
                        </dd>
                    </div>
                    <div class="od-sum__total">
                        <dt>Nội dung CK</dt>
                        <dd class="d-flex align-items-center gap-2 justify-content-end">
                            <span class="text-danger">{{ $order->order_code }}</span>
                            <button type="button" class="btn btn-sm btn-outline-dark btn-copy"
                                    data-copy="{{ $order->order_code }}" title="Sao chép nội dung">
                                <i class="bi bi-copy" aria-hidden="true"></i>
                            </button>
                        </dd>
                    </div>
                </dl>

                <p class="od-muted mt-3 mb-0">
                    Hệ thống tự động xác nhận trong vài giây sau khi ngân hàng ghi nhận giao dịch.
                </p>
            </section>

            <div class="d-grid gap-2">
                <a href="{{ route('orders.show', $order->order_code) }}" class="pc-btn pc-btn--outline">
                    Xem chi tiết đơn hàng
                </a>

                <form method="POST" action="{{ route('orders.cancel', $order->order_code) }}"
                      onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');">
                    @csrf
                    <button type="submit" class="pc-btn pc-btn--outline w-100">Hủy đơn hàng</button>
                </form>
            </div>
        </aside>
    </div>

</div>
@endsection

@push('scripts')
<script>
(() => {
    // Copy nhanh thông tin chuyển khoản
    $(document).on('click', '.btn-copy', function () {
        const text = String($(this).data('copy') || '');
        if (!text) return;
        navigator.clipboard?.writeText(text)
            .then(() => toast('Đã sao chép: ' + text, 'success'))
            .catch(() => toast('Không sao chép được tự động, vui lòng bôi đen để copy.', 'warning'));
    });

    // Đếm ngược thời gian hết hạn
    const $cd = $('#qr-countdown');
    if ($cd.length) {
        const expiresAt = Number($cd.data('expires')) * 1000;
        const tick = () => {
            const diff = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
            const m = String(Math.floor(diff / 60)).padStart(2, '0');
            const s = String(diff % 60).padStart(2, '0');
            $cd.text(diff > 0 ? `Còn lại ${m}:${s}` : 'Đã hết hạn thanh toán');
            if (diff === 0) clearInterval(cdTimer);
        };
        tick();
        var cdTimer = setInterval(tick, 1000);
    }

    // Tự động kiểm tra trạng thái thanh toán mỗi 3 giây (có cảnh báo khi mất mạng & tự phục hồi)
    const statusUrl = @json(route('payment.status', $order->order_code));
    const $pollBox = $('#qr-poll-status');
    let failCount = 0;

    const setPollOnline = () => {
        if (failCount > 0) {
            failCount = 0;
            $pollBox.removeClass('od-alert--danger').addClass('od-alert--info')
                .html('<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span><span>Đang chờ xác nhận chuyển khoản từ ngân hàng...</span>');
        }
    };

    const setPollOffline = () => {
        $pollBox.removeClass('od-alert--info').addClass('od-alert--danger')
            .html('<i class="bi bi-wifi-off me-2" aria-hidden="true"></i><span>Mất kết nối mạng, hệ thống đang tự thử lại... Nếu bạn đã chuyển khoản, đơn hàng vẫn sẽ tự động xác nhận ở máy chủ.</span>');
    };

    window.addEventListener('offline', setPollOffline);
    window.addEventListener('online', () => checkStatus());

    function checkStatus() {
        $.getJSON(statusUrl)
            .done(res => {
                setPollOnline();
                const d = res.data || {};
                if (d.payment_status === 'paid') {
                    clearInterval(poll);
                    toast('Thanh toán thành công! Đang chuyển trang...', 'success');
                    setTimeout(() => { window.location.href = d.redirect; }, 900);
                } else if (d.status === 'cancelled') {
                    clearInterval(poll);
                    window.location.href = d.redirect;
                }
            })
            .fail(() => {
                failCount++;
                if (failCount >= 2 || !navigator.onLine) {
                    setPollOffline();
                }
            });
    }

    const poll = setInterval(checkStatus, 3000);
})();
</script>
@endpush
