@extends('layouts.app')
@section('title', 'Đặt lại mật khẩu')

@push('styles')
<link href="{{ asset('assets/css/pages/auth.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="pc-container">
    <div class="pc-auth">
        <div class="pc-auth__card">
            <p class="pc-auth__eyebrow">Khôi phục tài khoản</p>
            <h1 class="pc-auth__title">Đặt lại mật khẩu</h1>
            <p class="pc-auth__sub">Nhập mật khẩu mới cho tài khoản của bạn (tối thiểu 8 ký tự).</p>

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label for="reset-email" class="pc-auth__label">Email</label>
                    <input id="reset-email" type="email" name="email" value="{{ old('email', $email) }}"
                           class="pc-auth__input @error('email') is-invalid @enderror"
                           autocomplete="email" required autofocus>
                    @error('email') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="reset-password" class="pc-auth__label">Mật khẩu mới</label>
                    <input id="reset-password" type="password" name="password"
                           class="pc-auth__input @error('password') is-invalid @enderror"
                           autocomplete="new-password" required>
                    @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-4">
                    <label for="reset-password-confirm" class="pc-auth__label">Nhập lại mật khẩu mới</label>
                    <input id="reset-password-confirm" type="password" name="password_confirmation"
                           class="pc-auth__input" autocomplete="new-password" required>
                </div>

                <button type="submit" class="pc-btn pc-btn--primary w-100">Cập nhật mật khẩu</button>

                <p class="pc-auth__foot">
                    <a href="{{ route('login') }}" class="pc-auth__link">Quay lại đăng nhập</a>
                </p>
            </form>
        </div>
    </div>
</div>
@endsection
