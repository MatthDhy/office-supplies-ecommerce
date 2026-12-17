{{-- Footer dùng chung. $full = true (trang chủ) -> bản đầy đủ có cột liên kết + chữ thương hiệu cỡ lớn. --}}
@php
    $brand = 'PAPER CLUB';
    $full  = $full ?? false;

    $columns = [
        'Mua sắm' => [
            ['Tất cả văn phòng phẩm', route('products.index')],
            ['Bút viết',              route('products.index', ['category' => 'but-viet'])],
            ['Sổ & giấy',             route('products.index', ['category' => 'vo-so-tay'])],
            ['Đồ dùng văn phòng',     route('products.index', ['category' => 'do-dung-van-phong'])],
        ],
        $brand => [
            ['Câu chuyện của chúng mình', route('pages.show', 'gioi-thieu')],
            ['Balo & Túi',                route('products.index', ['category' => 'balo-tui'])],
            ['Dụng cụ học tập',           route('products.index', ['category' => 'dung-cu-hoc-tap'])],
            ['Giấy in & Photo',           route('products.index', ['category' => 'giay-in-photo'])],
        ],
        'Hỗ trợ' => [
            ['Câu hỏi thường gặp',  route('pages.show', 'cau-hoi-thuong-gap')],
            ['Giao hàng & đổi trả', route('pages.show', 'giao-hang-doi-tra')],
            ['Chính sách bảo mật',  route('pages.show', 'chinh-sach-bao-mat')],
            ['Điều khoản sử dụng',  route('pages.show', 'dieu-khoan-su-dung')],
        ],
    ];

    $compact = [
        ['Cửa hàng', route('products.index')],
        ['Giới thiệu', route('pages.show', 'gioi-thieu')],
        ['Câu hỏi thường gặp', route('pages.show', 'cau-hoi-thuong-gap')],
        ['Giao hàng & đổi trả', route('pages.show', 'giao-hang-doi-tra')],
        ['Bảo mật', route('pages.show', 'chinh-sach-bao-mat')],
        ['Điều khoản', route('pages.show', 'dieu-khoan-su-dung')],
    ];
@endphp
<footer class="pc-footer {{ $full ? 'pc-footer--full' : 'pc-footer--compact' }}">
    <div class="pc-container">
        @if ($full)
            <div class="pc-footer__top">
                <div class="pc-footer__brand">
                    <p class="pc-footer__slogan">Chừa chỗ cho ý tưởng.</p>
                    <p>Đồ hay cho bàn làm việc của bạn. Thêm chỗ cho điều đến tiếp theo.</p>
                    <p class="pc-footer__mail"><a href="mailto:hello@paperclub.example">hello@paperclub.example</a></p>
                </div>

                @foreach ($columns as $title => $items)
                    <nav class="pc-footer__col" aria-label="{{ $title }}">
                        <h2 class="pc-footer__title">{{ $title }}</h2>
                        <ul>
                            @foreach ($items as [$label, $url])
                                <li><a href="{{ $url }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endforeach
            </div>
        @else
            <p class="pc-footer__slogan">{{ $brand }} · Chừa chỗ cho ý tưởng.</p>
            <ul class="pc-footer__inline">
                @foreach ($compact as [$label, $url])
                    <li><a href="{{ $url }}">{{ $label }}</a></li>
                @endforeach
            </ul>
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
