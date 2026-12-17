@extends('layouts.app')
@section('title', 'Đăng ký')

@push('styles')
<link href="{{ asset('assets/css/pages/auth.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="pc-container">
    <div class="pc-auth">
        <div class="pc-auth__card">
            <p class="pc-auth__eyebrow">Paper Club</p>
            <h1 class="pc-auth__title">Đăng ký</h1>
            <p class="pc-auth__sub">Tạo tài khoản mới để đặt hàng và lưu sổ địa chỉ giao nhận.</p>

            <form method="POST" action="{{ route('register.submit') }}">
                @csrf
                @foreach ([
                    ['full_name', 'Họ tên', 'text', 'name'],
                    ['email', 'Email', 'email', 'email'],
                    ['phone', 'Số điện thoại', 'tel', 'tel'],
                    ['password', 'Mật khẩu', 'password', 'new-password'],
                    ['password_confirmation', 'Nhập lại mật khẩu', 'password', 'new-password'],
                ] as [$name, $label, $type, $auto])
                    <div class="mb-3">
                        <label for="reg-{{ $name }}" class="pc-auth__label">{{ $label }}</label>
                        <input id="reg-{{ $name }}" type="{{ $type }}" name="{{ $name }}"
                               value="{{ $type === 'password' ? '' : old($name) }}"
                               autocomplete="{{ $auto }}"
                               @if ($name === 'password') placeholder="Tối thiểu 8 ký tự" @endif
                               class="pc-auth__input @error($name) is-invalid @enderror">
                        @error($name) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                @endforeach

                <button type="submit" class="pc-btn pc-btn--primary w-100 mt-1">Tạo tài khoản</button>

                <p class="pc-auth__foot">
                    Đã có tài khoản? <a href="{{ route('login') }}" class="pc-auth__link">Đăng nhập</a>
                </p>
            </form>
        </div>
    </div>
</div>
@endsection
