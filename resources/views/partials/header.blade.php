@php
    $cartCount      = app(\App\Services\CartService::class)->count();
    $queryQ         = is_string(request('q')) ? request('q') : '';
    $brandShort     = config('shop.brand_short', 'PAPER CLUB');
    $brandFull      = config('app.name', 'Paper Club');
    $drawerCats     = $headerCategories ?? collect();
    $featuredCoupon = $headerFeaturedCoupon ?? null;

    $navLinks = [
        ['Trang chủ',  route('home'),                              request()->routeIs('home')],
        ['Mua sắm',    route('products.index'),                    request()->routeIs('products.*')],
        ['Vận chuyển', route('pages.show', 'giao-hang-doi-tra'),   request()->is('info/giao-hang-doi-tra')],
        ['Giới thiệu', route('pages.show', 'gioi-thieu'),          request()->is('info/gioi-thieu')],
    ];

    $supportLinks = [
        ['Câu hỏi thường gặp',  route('pages.show', 'cau-hoi-thuong-gap'), request()->is('info/cau-hoi-thuong-gap')],
        ['Chính sách bảo mật',  route('pages.show', 'chinh-sach-bao-mat'), request()->is('info/chinh-sach-bao-mat')],
        ['Điều khoản sử dụng',  route('pages.show', 'dieu-khoan-su-dung'), request()->is('info/dieu-khoan-su-dung')],
        ['Góp ý & tư vấn',      route('feedback.create'),                  request()->routeIs('feedback.*')],
    ];

    $showHeaderSearch    = $queryQ !== '' && !request()->routeIs('products.index');
    $drawerCatActive     = $drawerCats->isNotEmpty() && request()->routeIs('products.*') && filled(request('category'));
    $drawerSupportActive = collect($supportLinks)->contains(fn ($item) => $item[2]);
    $drawerNavActive     = !$drawerCatActive && !$drawerSupportActive && collect($navLinks)->contains(fn ($item) => $item[2]);
@endphp

{{-- Dải thông báo trên cùng --}}
<div class="pc-announce" role="region" aria-label="Thông báo ưu đãi">
    <div class="pc-announce__track">
        @for ($loopIdx = 0; $loopIdx < 2; $loopIdx++)
            <span class="pc-announce__item"><span class="pc-announce__star" aria-hidden="true">✦</span> Miễn phí vận chuyển cho đơn từ 300.000₫</span>
            @if ($featuredCoupon)
                <span class="pc-announce__item"><span class="pc-announce__star" aria-hidden="true">✦</span> Mã {{ $featuredCoupon['code'] }} · {{ $featuredCoupon['description'] }}</span>
            @endif
            <span class="pc-announce__item"><span class="pc-announce__star" aria-hidden="true">✦</span> Thanh toán VietQR xác nhận tự động trong vài giây</span>
            <span class="pc-announce__item"><span class="pc-announce__star" aria-hidden="true">✦</span> {{ $brandShort }} · Dụng cụ tốt, ý tưởng hay</span>
        @endfor
    </div>
</div>

<header class="site-header pc-header">
    <div class="pc-container">
        <div class="pc-header__bar">
            <div class="pc-header__left">
                <button type="button" class="pc-icon-btn" data-bs-toggle="offcanvas" data-bs-target="#siteDrawer"
                        aria-controls="siteDrawer" aria-label="Mở menu điều hướng" title="Menu">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>

                <a class="pc-brand" href="{{ route('home') }}" title="{{ $brandFull }}" aria-label="{{ $brandFull }}">
                    <span class="pc-brand__mark" aria-hidden="true"><i class="bi bi-pencil-fill"></i></span>
                    <span class="pc-brand__text">{{ $brandShort }}</span>
                </a>
            </div>

            {{-- Menu viên thuốc nền mực ở giữa (Desktop >= 992px) --}}
            <nav class="pc-nav-pill d-none d-lg-inline-flex" aria-label="Điều hướng chính">
                @foreach ($navLinks as [$label, $url, $active])
                    <a class="pc-nav-pill__link {{ $active ? 'is-active' : '' }}" href="{{ $url }}">{{ $label }}</a>
                @endforeach
                <button type="button" class="pc-nav-pill__search" data-bs-toggle="collapse" data-bs-target="#headerSearchBar"
                        aria-expanded="{{ $showHeaderSearch ? 'true' : 'false' }}" aria-controls="headerSearchBar" aria-label="Tìm kiếm sản phẩm">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </button>
            </nav>

            {{-- Cụm nút tròn thao tác nhanh bên phải --}}
            <div class="pc-header__actions">
                <button type="button" class="pc-icon-btn d-lg-none" data-bs-toggle="collapse" data-bs-target="#headerSearchBar"
                        aria-expanded="{{ $showHeaderSearch ? 'true' : 'false' }}" aria-controls="headerSearchBar" aria-label="Tìm kiếm sản phẩm">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </button>

                @auth
                    <a class="pc-icon-btn d-none d-sm-inline-flex" href="{{ route('wishlist.index') }}" aria-label="Danh sách yêu thích" title="Yêu thích">
                        <i class="bi bi-heart" aria-hidden="true"></i>
                    </a>
                @endauth

                <a class="pc-icon-btn" href="{{ route('cart.index') }}" aria-label="Giỏ hàng" title="Giỏ hàng">
                    <i class="bi bi-bag" aria-hidden="true"></i>
                    <span id="cart-count" class="pc-cart-badge {{ $cartCount < 1 ? 'is-empty' : '' }}">{{ $cartCount }}</span>
                </a>

                @guest
                    <a class="pc-icon-btn d-sm-none" href="{{ route('login') }}" aria-label="Đăng nhập" title="Đăng nhập">
                        <i class="bi bi-person" aria-hidden="true"></i>
                    </a>
                    <div class="d-none d-sm-flex align-items-center gap-2">
                        <a class="pc-btn pc-btn--outline pc-header__auth-btn" href="{{ route('login') }}">Đăng nhập</a>
                        <a class="pc-btn pc-btn--primary pc-header__auth-btn" href="{{ route('register') }}">Đăng ký</a>
                    </div>
                @else
                    <div class="dropdown">
                        <button type="button" class="pc-user-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Tài khoản {{ auth()->user()->full_name }}">
                            <span class="pc-user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->full_name, 0, 1)) }}</span>
                            <span class="pc-user-name d-none d-md-inline">{{ auth()->user()->full_name }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-dark">
                            @if (auth()->user()->isAdmin())
                                <li><a class="dropdown-item fw-semibold" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2" aria-hidden="true"></i>Trang quản trị</a></li>
                                <li><hr class="dropdown-divider"></li>
                            @endif
                            <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2" aria-hidden="true"></i>Tài khoản</a></li>
                            <li><a class="dropdown-item" href="{{ route('orders.index') }}"><i class="bi bi-receipt me-2" aria-hidden="true"></i>Đơn hàng của tôi</a></li>
                            <li><a class="dropdown-item" href="{{ route('wishlist.index') }}"><i class="bi bi-heart me-2" aria-hidden="true"></i>Yêu thích</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="{{ route('logout') }}" method="POST">@csrf
                                    <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Đăng xuất</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endguest
            </div>
        </div>

        {{-- Thanh tìm nhanh thả xuống gọn gàng (giữ input[name=q] bên trong .site-header để đồng bộ JS) --}}
        <div class="collapse {{ $showHeaderSearch ? 'show' : '' }}" id="headerSearchBar">
            <div class="pc-search-bar">
                <div class="pc-live-search pc-search-wrap"
                     data-live-search
                     data-suggest-url="{{ route('products.suggest') }}"
                     data-search-url="{{ route('products.index') }}"
                     data-scope="global">
                    <form class="pc-search-form" action="{{ route('products.index') }}" method="GET">
                        <input class="pc-search-input" type="search" name="q" value="{{ $queryQ }}"
                               placeholder="Tìm bút, vở, giấy in, máy tính, balo..." aria-label="Từ khóa tìm kiếm"
                               autocomplete="off" role="combobox" aria-autocomplete="list"
                               aria-expanded="false" aria-controls="headerLiveSearchList">
                        <button class="pc-btn pc-btn--primary" style="min-height:42px;padding:0 18px;" type="submit">
                            <i class="bi bi-search" aria-hidden="true"></i> Tìm
                        </button>
                    </form>
                    <div id="headerLiveSearchList" class="pc-live-search__panel" role="listbox" aria-label="Gợi ý sản phẩm" hidden></div>
                </div>
            </div>
        </div>
    </div>
</header>

{{-- Offcanvas Menu Toàn Site tinh gọn dạng Accordion (bỏ nhóm Tài khoản vì đã có trên header) --}}
<div class="offcanvas offcanvas-start pc-mobile-drawer" tabindex="-1" id="siteDrawer" aria-labelledby="siteDrawerLabel">
    <div class="offcanvas-header border-bottom border-dark">
        <span class="pc-brand" id="siteDrawerLabel">
            <span class="pc-brand__mark" aria-hidden="true"><i class="bi bi-pencil-fill"></i></span>
            <span class="pc-brand__text">{{ $brandShort }}</span>
        </span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng menu"></button>
    </div>
    <div class="offcanvas-body pc-drawer__body">
        <div class="pc-drawer-acc" id="siteDrawerAccordion">
            {{-- 1. Điều hướng --}}
            <section class="pc-drawer-acc__item">
                <button type="button"
                        class="pc-drawer-acc__btn"
                        data-bs-toggle="collapse"
                        data-bs-target="#drawerAccNav"
                        aria-expanded="{{ $drawerNavActive ? 'true' : 'false' }}"
                        aria-controls="drawerAccNav">
                    <span class="pc-drawer-acc__title">
                        <i class="bi bi-compass" aria-hidden="true"></i>
                        <span>Điều hướng</span>
                    </span>
                    <i class="bi bi-chevron-down pc-drawer-acc__chevron" aria-hidden="true"></i>
                </button>
                <div id="drawerAccNav" class="collapse {{ $drawerNavActive ? 'show' : '' }}" data-bs-parent="#siteDrawerAccordion">
                    <nav class="pc-drawer-list" aria-label="Điều hướng trong ngăn kéo">
                        @foreach ($navLinks as [$label, $url, $active])
                            <a class="{{ $active ? 'is-active' : '' }}" href="{{ $url }}">
                                <span>{{ $label }}</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </nav>
                </div>
            </section>

            {{-- 2. Danh mục sản phẩm --}}
            @if ($drawerCats->isNotEmpty())
                <section class="pc-drawer-acc__item">
                    <button type="button"
                            class="pc-drawer-acc__btn"
                            data-bs-toggle="collapse"
                            data-bs-target="#drawerAccCats"
                            aria-expanded="{{ $drawerCatActive ? 'true' : 'false' }}"
                            aria-controls="drawerAccCats">
                        <span class="pc-drawer-acc__title">
                            <i class="bi bi-grid" aria-hidden="true"></i>
                            <span>Danh mục sản phẩm</span>
                        </span>
                        <i class="bi bi-chevron-down pc-drawer-acc__chevron" aria-hidden="true"></i>
                    </button>
                    <div id="drawerAccCats" class="collapse {{ $drawerCatActive ? 'show' : '' }}" data-bs-parent="#siteDrawerAccordion">
                        <nav class="pc-drawer-list" aria-label="Danh mục sản phẩm">
                            @foreach ($drawerCats as $cat)
                                @php $catActive = request()->routeIs('products.*') && request('category') === $cat->slug; @endphp
                                <a class="{{ $catActive ? 'is-active' : '' }}" href="{{ route('products.index', ['category' => $cat->slug]) }}">
                                    <span>{{ $cat->name }}</span>
                                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                </a>
                            @endforeach
                        </nav>
                    </div>
                </section>
            @endif

            {{-- 3. Hỗ trợ --}}
            <section class="pc-drawer-acc__item">
                <button type="button"
                        class="pc-drawer-acc__btn"
                        data-bs-toggle="collapse"
                        data-bs-target="#drawerAccSupport"
                        aria-expanded="{{ $drawerSupportActive ? 'true' : 'false' }}"
                        aria-controls="drawerAccSupport">
                    <span class="pc-drawer-acc__title">
                        <i class="bi bi-life-preserver" aria-hidden="true"></i>
                        <span>Hỗ trợ</span>
                    </span>
                    <i class="bi bi-chevron-down pc-drawer-acc__chevron" aria-hidden="true"></i>
                </button>
                <div id="drawerAccSupport" class="collapse {{ $drawerSupportActive ? 'show' : '' }}" data-bs-parent="#siteDrawerAccordion">
                    <nav class="pc-drawer-list" aria-label="Hỗ trợ khách hàng">
                        @foreach ($supportLinks as [$label, $url, $active])
                            <a class="{{ $active ? 'is-active' : '' }}" href="{{ $url }}">
                                <span>{{ $label }}</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </nav>
                </div>
            </section>
        </div>
    </div>
</div>
