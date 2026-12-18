<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@800&family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/app.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/widgets.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    @include('partials.header')

    <main class="pc-main">
        @yield('content')
    </main>

    @include('partials.footer', ['full' => $__env->hasSection('footer_full')])
    @include('partials.floating-widgets')

    {{-- Toast dùng chung: đặt góc trên-phải dưới header để không đè nút nổi góc phải dưới --}}
    <div class="toast-container position-fixed top-0 end-0 p-3 pc-toast-container" id="toast-container"></div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>
    <script src="{{ asset('assets/js/widgets.js') }}"></script>

    {{-- Flash message từ redirect()->with('success'|'error', ...) --}}
    @if (session('success')) <script>toast(@json(session('success')), 'success');</script> @endif
    @if (session('error'))   <script>toast(@json(session('error')), 'danger');</script> @endif

    @stack('scripts')
</body>
</html>
