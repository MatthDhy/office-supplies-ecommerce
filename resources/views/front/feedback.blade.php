@extends('layouts.app')

@section('title', 'Góp ý & tư vấn')

@push('styles')
<link href="{{ asset('assets/css/pages/catalog.css') }}" rel="stylesheet">
<link href="{{ asset('assets/css/pages/orders.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="pc-container cat">
    <nav class="cat-crumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a> /
        <span aria-current="page">Góp ý &amp; tư vấn</span>
    </nav>

    <header class="cat-head">
        <div>
            <p class="text-uppercase small fw-bold text-muted mb-1">Kết nối với {{ config('shop.brand_short', 'PAPER CLUB') }}</p>
            <h1 class="cat-title">Góp ý &amp; tư vấn</h1>
            <p class="cat-summary">Phản ánh chất lượng dịch vụ, nhờ tư vấn dụng cụ phù hợp hoặc đề xuất sản phẩm bạn muốn cửa hàng nhập thêm.</p>
        </div>
    </header>

    <hr class="cat-rule">

    <div class="row g-4 align-items-start">
        <div class="col-lg-7">
            <div class="od-box">
                @include('partials.feedback-form', ['formId' => 'pageFeedbackForm', 'compact' => false])
            </div>
        </div>

        <div class="col-lg-5">
            <aside class="od-box d-grid gap-2">
                <h2 class="od-h3 mb-1">Thông tin hỗ trợ trực tiếp</h2>
                <p class="small text-secondary mb-2">Bạn cũng có thể liên hệ nhanh qua các kênh dưới đây trong giờ làm việc:</p>
                <div class="small d-grid gap-2">
                    <div><i class="bi bi-envelope me-2" aria-hidden="true"></i><a href="mailto:{{ config('shop.email') }}" class="text-dark">{{ config('shop.email') }}</a></div>
                    <div><i class="bi bi-telephone me-2" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) config('shop.phone')) }}" class="text-dark">{{ config('shop.phone') }}</a></div>
                    <div><i class="bi bi-geo-alt me-2" aria-hidden="true"></i>{{ config('shop.address') }}</div>
                    <div><i class="bi bi-clock me-2" aria-hidden="true"></i>{{ config('shop.hours') }}</div>
                </div>
                <hr class="my-2">
                <p class="small text-muted mb-0">
                    Thông tin bạn gửi chỉ dùng để cửa hàng liên hệ lại theo <a href="{{ route('pages.show', 'chinh-sach-bao-mat') }}" class="text-dark">Chính sách bảo mật</a>.
                </p>
            </aside>
        </div>
    </div>
</div>
@endsection
