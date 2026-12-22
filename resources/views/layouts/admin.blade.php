<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quản trị') — Paper Club Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/app.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/admin.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="adm-body">
<header class="d-lg-none adm-mobile-bar text-white px-3 py-2 d-flex align-items-center justify-content-between sticky-top">
    <a href="{{ route('admin.dashboard') }}" class="adm-brand">
        <span class="adm-brand__badge" style="width:30px;height:30px;font-size:14px;" aria-hidden="true"><i class="bi bi-pencil-fill"></i></span>
        <span class="adm-brand__title">Paper Club Admin</span>
    </a>
    <button class="btn btn-sm btn-adm-gold" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Mở menu quản trị">
        <i class="bi bi-list" aria-hidden="true"></i> Menu
    </button>
</header>

<div class="d-flex flex-column flex-lg-row admin-shell">
    <aside id="adminSidebar" class="admin-sidebar adm-sidebar offcanvas-lg offcanvas-start text-white p-3 d-flex flex-column" tabindex="-1" aria-labelledby="adminSidebarLabel">
        <div class="offcanvas-header d-lg-none px-0 pt-0 border-bottom border-secondary pb-3 mb-2">
            <span id="adminSidebarLabel" class="adm-brand">
                <span class="adm-brand__badge" aria-hidden="true"><i class="bi bi-pencil-fill"></i></span>
                <span>
                    <span class="adm-brand__title d-block">Paper Club</span>
                    <span class="adm-brand__sub d-block">Admin Studio</span>
                </span>
            </span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Đóng"></button>
        </div>

        <a href="{{ route('admin.dashboard') }}" class="d-none d-lg-flex adm-brand mb-3 px-1">
            <span class="adm-brand__badge" aria-hidden="true"><i class="bi bi-pencil-fill"></i></span>
            <span>
                <span class="adm-brand__title d-block">Paper Club</span>
                <span class="adm-brand__sub d-block">Admin Studio</span>
            </span>
        </a>

        @php
            $menuGroups = [
                'Vận hành' => [
                    ['admin.dashboard',            'bi-grid-1x2',          'Dashboard',      0],
                    ['admin.pos.index',            'bi-shop-window',       'Bán tại quầy',   0],
                    ['admin.orders.index',         'bi-receipt-cutoff',    'Đơn hàng',       $adminRefundNeededCount ?? 0],
                    ['admin.payment-events.index', 'bi-bank',              'Đối soát SePay', $adminPaymentAnomalyCount ?? 0],
                ],
                'Cửa hàng' => [
                    ['admin.products.index',       'bi-box-seam',          'Sản phẩm',       0],
                    ['admin.categories.index',     'bi-tags',              'Danh mục',       0],
                    ['admin.coupons.index',        'bi-ticket-perforated', 'Mã giảm giá',    0],
                    ['admin.reviews.index',        'bi-star',              'Đánh giá',       0],
                    ['admin.feedbacks.index',      'bi-chat-dots',         'Góp ý & tư vấn', $adminNewFeedbackCount ?? 0],
                    ['admin.users.index',          'bi-people',            'Người dùng',     0],
                ],
            ];
        @endphp

        <nav class="nav flex-column gap-1" aria-label="Menu quản trị">
            @foreach ($menuGroups as $groupLabel => $items)
                <div class="adm-nav-group">{{ $groupLabel }}</div>
                @foreach ($items as [$r, $icon, $label, $badgeCount])
                    @php
                        $isActive = $r === 'admin.dashboard'
                            ? request()->routeIs($r)
                            : request()->routeIs(Str::beforeLast($r, '.') . '.*');
                    @endphp
                    <a class="nav-link {{ $isActive ? 'active' : '' }}" href="{{ route($r) }}">
                        <span><i class="bi {{ $icon }} me-2" aria-hidden="true"></i>{{ $label }}</span>
                        @if ($badgeCount > 0)
                            <span class="badge rounded-pill bg-warning text-dark">{{ $badgeCount }}</span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="adm-sidebar-foot d-flex flex-column gap-1">
            <a class="nav-link" href="{{ route('home') }}"><i class="bi bi-shop me-2" aria-hidden="true"></i>Về cửa hàng</a>
            <form action="{{ route('logout') }}" method="POST">@csrf
                <button class="btn btn-link nav-link w-100 text-start" type="submit"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Đăng xuất</button>
            </form>
        </div>
    </aside>

    <main class="flex-grow-1 p-3 p-lg-4 admin-main adm-main">
        <div class="adm-topbar d-none d-lg-flex">
            <div>
                <div class="adm-topbar__crumb">Paper Club · Bảng điều khiển quản trị</div>
                <div class="fw-bold small">@yield('title', 'Quản trị')</div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark">
                    <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Xem cửa hàng
                </a>
                @auth
                    <div class="adm-topbar__user">
                        <span class="adm-topbar__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->full_name, 0, 1)) }}</span>
                        <span>{{ auth()->user()->full_name }}</span>
                    </div>
                @endauth
            </div>
        </div>

        @yield('content')
    </main>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toast-container"></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/app.js') }}"></script>
@if (session('success')) <script>toast(@json(session('success')), 'success');</script> @endif
@if (session('error'))   <script>toast(@json(session('error')), 'danger');</script> @endif
@stack('scripts')
</body>
</html>
