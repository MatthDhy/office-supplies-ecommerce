@php
    $cartCount = app(\App\Services\CartService::class)->count();
    $queryQ    = is_string(request('q')) ? request('q') : '';
    $navLinks  = [
        ['Trang chủ', route('home'),                                           request()->routeIs('home')],
        ['Cửa hàng',  route('products.index'),                                 request()->routeIs('products.*') && !request('category')],
        ['Bút viết',  route('products.index', ['category' => 'but-viet']),     request('category') === 'but-viet'],
        ['Sổ & giấy', route('products.index', ['category' => 'vo-so-tay']),    request('category') === 'vo-so-tay'],
        ['Giới thiệu',route('pages.show', 'gioi-thieu'),                       request()->is('info/gioi-thieu')],
    ];
@endphp

{{-- Dải thông báo trên cùng lấy cảm hứng từ Black Star Pastry --}}
<div class="pc-announce" role="region" aria-label="Thông báo ưu đãi">
    <div class="pc-announce__track">
        @for ($loopIdx = 0; $loopIdx < 2; $loopIdx++)
            <span class="pc-announce__item"><span class="pc-announce__star" aria-hidden="true">✦</span> Miễn phí vận chuyển cho đơn từ 300.000₫</span>
            <span class="pc-announce__item"><span class="pc-announce__star" aria-hidden="true">✦</span> Nhập mã CHAOBAN10 giảm ngay 10%</span>
            <span class="pc-announce__item"><span class="pc-announce__star" aria-hidden="true">✦</span> Thanh toán VietQR xác nhận tự động trong vài giây</span>
            <span class="pc-announce__item"><span class="pc-announce__star" aria-hidden="true">✦</span> Paper Club · Dụng cụ tốt, ý tưởng hay</span>
        @endfor
    </div>
</div>

<header class="site-header pc-header">
    <div class="pc-container">
        <div class="pc-header__bar">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="pc-icon-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#mobileNavDrawer"
                        aria-controls="mobileNavDrawer" aria-label="Mở menu điều hướng">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>

                <a class="pc-brand" href="{{ route('home') }}">
                    <span class="pc-brand__mark" aria-hidden="true"><i class="bi bi-pencil-fill"></i></span>
                    <span>{{ config('app.name', 'Paper Club') }}</span>
                </a>
            </div>

            {{-- Menu viên thuốc nền mực ở giữa (Desktop) --}}
            <nav class="pc-nav-pill d-none d-lg-inline-flex" aria-label="Điều hướng chính">
                @foreach ($navLinks as [$label, $url, $active])
                    <a class="pc-nav-pill__link {{ $active ? 'is-active' : '' }}" href="{{ $url }}">{{ $label }}</a>
                @endforeach
                <button type="button" class="pc-nav-pill__search" data-bs-toggle="collapse" data-bs-target="#headerSearchBar"
                        aria-expanded="{{ $queryQ !== '' ? 'true' : 'false' }}" aria-controls="headerSearchBar" aria-label="Tìm kiếm sản phẩm">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </button>
            </nav>

            {{-- Cụm nút tròn thao tác nhanh bên phải --}}
            <div class="pc-header__actions">
                <button type="button" class="pc-icon-btn d-lg-none" data-bs-toggle="collapse" data-bs-target="#headerSearchBar"
                        aria-expanded="{{ $queryQ !== '' ? 'true' : 'false' }}" aria-controls="headerSearchBar" aria-label="Tìm kiếm sản phẩm">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </button>

                @auth
                    <a class="pc-icon-btn" href="{{ route('wishlist.index') }}" aria-label="Danh sách yêu thích" title="Yêu thích">
                        <i class="bi bi-heart" aria-hidden="true"></i>
                    </a>
                @endauth

                <a class="pc-icon-btn" href="{{ route('cart.index') }}" aria-label="Giỏ hàng" title="Giỏ hàng">
                    <i class="bi bi-bag" aria-hidden="true"></i>
                    <span id="cart-count" class="pc-cart-badge">{{ $cartCount }}</span>
                </a>

                @guest
                    <a class="pc-icon-btn d-sm-none" href="{{ route('login') }}" aria-label="Đăng nhập" title="Đăng nhập">
                        <i class="bi bi-person" aria-hidden="true"></i>
                    </a>
                    <div class="d-none d-sm-flex align-items-center gap-2">
                        <a class="pc-btn pc-btn--outline" style="min-height:40px;padding:0 14px;" href="{{ route('login') }}">Đăng nhập</a>
                        <a class="pc-btn pc-btn--primary" style="min-height:40px;padding:0 14px;" href="{{ route('register') }}">Đăng ký</a>
                    </div>
                @else
                    <div class="dropdown">
                        <button type="button" class="pc-user-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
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
        <div class="collapse {{ $queryQ !== '' ? 'show' : '' }}" id="headerSearchBar">
            <div class="pc-search-bar">
                <form class="pc-search-form" action="{{ route('products.index') }}" method="GET">
                    <input class="pc-search-input" type="search" name="q" value="{{ $queryQ }}"
                           placeholder="Tìm bút, vở, giấy in, máy tính, balo..." aria-label="Từ khóa tìm kiếm">
                    <button class="pc-btn pc-btn--primary" style="min-height:42px;padding:0 18px;" type="submit">
                        <i class="bi bi-search" aria-hidden="true"></i> Tìm
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>

{{-- Offcanvas Menu Mobile --}}
<div class="offcanvas offcanvas-start pc-mobile-drawer d-lg-none" tabindex="-1" id="mobileNavDrawer" aria-labelledby="mobileNavLabel">
    <div class="offcanvas-header border-bottom border-dark">
        <span class="pc-brand" id="mobileNavLabel">
            <span class="pc-brand__mark" aria-hidden="true"><i class="bi bi-pencil-fill"></i></span>
            <span>{{ config('app.name', 'Paper Club') }}</span>
        </span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng menu"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column gap-3">
        <nav class="pc-mobile-nav" aria-label="Menu di động">
            @foreach ($navLinks as [$label, $url, $active])
                <a class="{{ $active ? 'is-active' : '' }}" href="{{ $url }}">
                    <span>{{ $label }}</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            @endforeach
        </nav>

        @guest
            <div class="d-grid gap-2 mt-2">
                <a href="{{ route('login') }}" class="pc-btn pc-btn--outline">Đăng nhập</a>
                <a href="{{ route('register') }}" class="pc-btn pc-btn--primary">Tạo tài khoản</a>
            </div>
        @endguest
    </div>
</div>
