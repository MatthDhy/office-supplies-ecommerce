@extends('layouts.app')
@section('title', 'Quên mật khẩu')

@push('styles')
<link href="{{ asset('assets/css/pages/auth.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="pc-container">
    <div class="pc-auth">
        <div class="pc-auth__card">
            <p class="pc-auth__eyebrow">Khôi phục tài khoản</p>
            <h1 class="pc-auth__title">Quên mật khẩu</h1>
            <p class="pc-auth__sub">Nhập email tài khoản của bạn để nhận liên kết đặt lại mật khẩu.</p>

            @if (session('status'))
                <div class="pc-auth__alert pc-auth__alert--info" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="mb-3">
                    <label for="forgot-email" class="pc-auth__label">Email</label>
                    <input id="forgot-email" type="email" name="email" value="{{ old('email') }}"
                           class="pc-auth__input @error('email') is-invalid @enderror"
                           autocomplete="email" required autofocus>
                    @error('email') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="pc-btn pc-btn--primary w-100">Gửi liên kết đặt lại</button>

                <p class="pc-auth__foot">
                    Nhớ mật khẩu rồi? <a href="{{ route('login') }}" class="pc-auth__link">Quay lại đăng nhập</a>
                </p>
            </form>
        </div>
    </div>
</div>
@endsection
