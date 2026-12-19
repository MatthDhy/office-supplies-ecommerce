{{-- Hai nút nổi góc phải dưới: (A) Ưu đãi & (B) Góp ý & tư vấn (chỉ nạp ở layouts.app) --}}
<div class="pc-widgets" data-coupons-url="{{ route('coupon.available') }}">
    {{-- Panel (A): Danh sách mã giảm giá --}}
    <section id="pcWidgetCoupons" class="pc-widget-panel" role="dialog" aria-modal="false" aria-labelledby="pcWidgetCouponsTitle" hidden>
        <header class="pc-widget-panel__head pc-widget-panel__head--butter">
            <div>
                <h2 id="pcWidgetCouponsTitle" class="pc-widget-panel__title">
                    <i class="bi bi-ticket-perforated me-1" aria-hidden="true"></i> Ưu đãi hiện có
                </h2>
                <p class="pc-widget-panel__sub">Sao chép mã và nhập tại bước Thanh toán</p>
            </div>
            <button type="button" class="pc-widget-close" data-widget-close aria-label="Đóng bảng ưu đãi">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </header>

        <div class="pc-widget-panel__body">
            <div class="pc-coupon-list" id="pcCouponList" aria-live="polite"></div>
        </div>

        <footer class="pc-widget-panel__foot">
            <span><i class="bi bi-info-circle me-1" aria-hidden="true"></i> Nhập mã tại bước Thanh toán</span>
            @guest
                <a href="{{ route('login') }}" class="pc-widget-panel__link">Đăng nhập để dùng mã</a>
            @endguest
        </footer>
    </section>

    {{-- Panel (B): Form Góp ý & tư vấn --}}
    <section id="pcWidgetFeedback" class="pc-widget-panel" role="dialog" aria-modal="false" aria-labelledby="pcWidgetFeedbackTitle" hidden>
        <header class="pc-widget-panel__head pc-widget-panel__head--mint">
            <div>
                <h2 id="pcWidgetFeedbackTitle" class="pc-widget-panel__title">
                    <i class="bi bi-chat-dots me-1" aria-hidden="true"></i> Góp ý &amp; tư vấn
                </h2>
                <p class="pc-widget-panel__sub">Để lại lời nhắn, shop sẽ liên hệ lại sớm</p>
            </div>
            <button type="button" class="pc-widget-close" data-widget-close aria-label="Đóng hộp góp ý">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </header>

        <div class="pc-widget-panel__body">
            @include('partials.feedback-form', ['formId' => 'widgetFeedbackForm', 'compact' => true])
        </div>
    </section>

    {{-- Cụm nút tròn xếp dọc --}}
    <div class="pc-widget-stack">
        <button type="button" id="pcBackToTop" class="pc-widget-fab pc-widget-fab--top"
                aria-label="Lên đầu trang" hidden>
            <i class="bi bi-arrow-up" aria-hidden="true"></i>
            <span class="pc-widget-fab__tip" aria-hidden="true">Lên đầu trang</span>
        </button>

        <button type="button" class="pc-widget-fab pc-widget-fab--butter"
                data-widget-toggle="pcWidgetCoupons"
                aria-expanded="false"
                aria-controls="pcWidgetCoupons"
                aria-label="Mở danh sách ưu đãi">
            <i class="bi bi-ticket-perforated" aria-hidden="true"></i>
            <span class="pc-widget-fab__tip" aria-hidden="true">Ưu đãi</span>
        </button>

        <button type="button" class="pc-widget-fab pc-widget-fab--mint"
                data-widget-toggle="pcWidgetFeedback"
                aria-expanded="false"
                aria-controls="pcWidgetFeedback"
                aria-label="Mở form góp ý và tư vấn">
            <i class="bi bi-chat-dots" aria-hidden="true"></i>
            <span class="pc-widget-fab__tip" aria-hidden="true">Góp ý &amp; tư vấn</span>
        </button>
    </div>
</div>
