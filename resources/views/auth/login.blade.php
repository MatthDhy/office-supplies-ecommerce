@extends('layouts.app')
@section('title', 'Đăng nhập')

@push('styles')
<link href="{{ asset('assets/css/pages/auth.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="pc-container">
    <div class="pc-auth">
        <div class="pc-auth__card">
            <p class="pc-auth__eyebrow">Paper Club</p>
            <h1 class="pc-auth__title">Đăng nhập</h1>
            <p class="pc-auth__sub">Theo dõi đơn hàng, lưu sản phẩm yêu thích và thanh toán nhanh hơn.</p>

            @if (session('status'))
                <div class="pc-auth__alert pc-auth__alert--info" role="status">{{ session('status') }}</div>
            @endif
            @if (session('success'))
                <div class="pc-auth__alert pc-auth__alert--success" role="status">{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}">
                @csrf
                <div class="mb-3">
                    <label for="login-email" class="pc-auth__label">Email</label>
                    <input id="login-email" type="email" name="email" value="{{ old('email') }}"
                           class="pc-auth__input @error('email') is-invalid @enderror"
                           autocomplete="email" required autofocus>
                    @error('email') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="login-password" class="pc-auth__label">Mật khẩu</label>
                    <input id="login-password" type="password" name="password"
                           class="pc-auth__input @error('password') is-invalid @enderror"
                           autocomplete="current-password" required>
                    @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="pc-auth__meta">
                    <label class="pc-auth__check" for="remember">
                        <input type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                        <span>Ghi nhớ đăng nhập</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="pc-auth__link small">Quên mật khẩu?</a>
                </div>

                <button type="submit" class="pc-btn pc-btn--primary w-100">Đăng nhập</button>

                <p class="pc-auth__foot">
                    Chưa có tài khoản? <a href="{{ route('register') }}" class="pc-auth__link">Đăng ký ngay</a>
                </p>
            </form>
        </div>
    </div>
</div>
@endsection
