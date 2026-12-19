{{-- Footer dùng chung. $full = true (trang chủ) -> bản đầy đủ 4 cột + chữ thương hiệu cỡ lớn. --}}
@php
    $brand   = config('shop.brand_short', 'PAPER CLUB');
    $email   = config('shop.email', 'hello@paperclub.example');
    $phone   = config('shop.phone', '0900 000 000');
    $address = config('shop.address', 'Địa chỉ cửa hàng — cập nhật sau');
    $hours   = config('shop.hours', 'Thứ 2 – Thứ 7 (08:30 – 18:00)');
    $socials = config('shop.socials', []);
    $telHref = 'tel:' . preg_replace('/[^0-9+]/', '', (string) $phone);
    $full    = $full ?? false;

    $shopLinks = [
        ['Tất cả sản phẩm',  route('products.index')],
        ['Đơn hàng của tôi', route('orders.index')],
        ['Yêu thích',        route('wishlist.index')],
    ];

    $supportLinks = [
        ['Câu hỏi thường gặp',  route('pages.show', 'cau-hoi-thuong-gap')],
        ['Giao hàng & đổi trả', route('pages.show', 'giao-hang-doi-tra')],
        ['Chính sách bảo mật',  route('pages.show', 'chinh-sach-bao-mat')],
        ['Điều khoản sử dụng',  route('pages.show', 'dieu-khoan-su-dung')],
        ['Góp ý & tư vấn',      route('feedback.create')],
    ];

    $compact = [
        ['Sản phẩm',            route('products.index')],
        ['Giới thiệu',          route('pages.show', 'gioi-thieu')],
        ['Câu hỏi thường gặp',  route('pages.show', 'cau-hoi-thuong-gap')],
        ['Giao hàng & đổi trả', route('pages.show', 'giao-hang-doi-tra')],
        ['Bảo mật',             route('pages.show', 'chinh-sach-bao-mat')],
        ['Điều khoản',          route('pages.show', 'dieu-khoan-su-dung')],
        ['Góp ý & tư vấn',      route('feedback.create')],
    ];

    $socialItems = [
        'facebook'  => ['Facebook',  'bi-facebook'],
        'instagram' => ['Instagram', 'bi-instagram'],
        'tiktok'    => ['TikTok',    'bi-tiktok'],
        'youtube'   => ['YouTube',   'bi-youtube'],
        'zalo'      => ['Zalo',      null],
    ];
@endphp
<footer class="pc-footer {{ $full ? 'pc-footer--full' : 'pc-footer--compact' }}">
    <div class="pc-container">
        @if ($full)
            <div class="pc-footer__top">
                <div class="pc-footer__brand">
                    <p class="pc-footer__slogan">Chừa chỗ cho ý tưởng.</p>
                    <p>Đồ hay cho bàn làm việc của bạn. Thêm chỗ cho điều đến tiếp theo.</p>

                    {{-- TODO: điền URL thật vào .env (SHOP_SOCIAL_*) khi có trang mạng xã hội chính thức --}}
                    <div class="pc-footer__socials" aria-label="Mạng xã hội {{ $brand }}">
                        @foreach ($socialItems as $key => [$label, $icon])
                            @php $url = trim((string) ($socials[$key] ?? '')); @endphp
                            @if ($url !== '')
                                <a class="pc-icon-btn pc-icon-btn--sm"
                                   href="{{ $url }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   aria-label="{{ $label }} của {{ $brand }}"
                                   title="{{ $label }}">
                                    @if ($icon)
                                        <i class="bi {{ $icon }}" aria-hidden="true"></i>
                                    @else
                                        <span class="pc-zalo-badge" aria-hidden="true">Zalo</span>
                                    @endif
                                </a>
                            @else
                                <button type="button"
                                        class="pc-icon-btn pc-icon-btn--sm js-social-soon"
                                        data-social-name="{{ $label }}"
                                        aria-label="{{ $label }} của {{ $brand }} (đang cập nhật)"
                                        title="{{ $label }} — đang cập nhật">
                                    @if ($icon)
                                        <i class="bi {{ $icon }}" aria-hidden="true"></i>
                                    @else
                                        <span class="pc-zalo-badge" aria-hidden="true">Zalo</span>
                                    @endif
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>

                <nav class="pc-footer__col" aria-label="Mua sắm">
                    <h2 class="pc-footer__title">Mua sắm</h2>
                    <ul>
                        @foreach ($shopLinks as [$label, $url])
                            <li><a href="{{ $url }}">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                <nav class="pc-footer__col" aria-label="Hỗ trợ">
                    <h2 class="pc-footer__title">Hỗ trợ</h2>
                    <ul>
                        @foreach ($supportLinks as [$label, $url])
                            <li><a href="{{ $url }}">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                <div class="pc-footer__col">
                    <h2 class="pc-footer__title">Liên hệ</h2>
                    <ul class="pc-footer__contact">
                        <li>
                            <i class="bi bi-envelope" aria-hidden="true"></i>
                            <a href="mailto:{{ $email }}">{{ $email }}</a>
                        </li>
                        <li>
                            <i class="bi bi-telephone" aria-hidden="true"></i>
                            <a href="{{ $telHref }}">{{ $phone }}</a>
                        </li>
                        <li>
                            <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            <span>{{ $address }}</span>
                        </li>
                        <li>
                            <i class="bi bi-clock" aria-hidden="true"></i>
                            <span>{{ $hours }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        @else
            <div class="pc-footer__compact-top">
                <div>
                    <p class="pc-footer__slogan">{{ $brand }} · Chừa chỗ cho ý tưởng.</p>
                    <ul class="pc-footer__inline">
                        @foreach ($compact as [$label, $url])
                            <li><a href="{{ $url }}">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                    <div class="pc-footer__compact-contact">
                        <a href="mailto:{{ $email }}"><i class="bi bi-envelope" aria-hidden="true"></i> {{ $email }}</a>
                        <a href="{{ $telHref }}"><i class="bi bi-telephone" aria-hidden="true"></i> {{ $phone }}</a>
                    </div>
                </div>

                {{-- TODO: điền URL thật vào .env (SHOP_SOCIAL_*) khi có trang mạng xã hội chính thức --}}
                <div class="pc-footer__socials" aria-label="Mạng xã hội {{ $brand }}">
                    @foreach ($socialItems as $key => [$label, $icon])
                        @php $url = trim((string) ($socials[$key] ?? '')); @endphp
                        @if ($url !== '')
                            <a class="pc-icon-btn pc-icon-btn--sm"
                               href="{{ $url }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               aria-label="{{ $label }} của {{ $brand }}"
                               title="{{ $label }}">
                                @if ($icon)
                                    <i class="bi {{ $icon }}" aria-hidden="true"></i>
                                @else
                                    <span class="pc-zalo-badge" aria-hidden="true">Zalo</span>
                                @endif
                            </a>
                        @else
                            <button type="button"
                                    class="pc-icon-btn pc-icon-btn--sm js-social-soon"
                                    data-social-name="{{ $label }}"
                                    aria-label="{{ $label }} của {{ $brand }} (đang cập nhật)"
                                    title="{{ $label }} — đang cập nhật">
                                @if ($icon)
                                    <i class="bi {{ $icon }}" aria-hidden="true"></i>
                                @else
                                    <span class="pc-zalo-badge" aria-hidden="true">Zalo</span>
                                @endif
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        <div class="pc-footer__bottom">
            <span>© {{ date('Y') }} {{ $brand }} · Đồ án website bán văn phòng phẩm</span>
            <span>Thanh toán khi nhận hàng · Thanh toán online qua VietQR (SePay)</span>
        </div>

        @if ($full)
            <p class="pc-footer__mark" aria-hidden="true">{{ $brand }}</p>
        @endif
    </div>
</footer>
