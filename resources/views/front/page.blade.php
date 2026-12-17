@extends('layouts.app')

@section('title', $page['title'])

@push('styles')
<link href="{{ asset('assets/css/pages/catalog.css') }}" rel="stylesheet">
<link href="{{ asset('assets/css/pages/orders.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="pc-container cat">
    <nav class="cat-crumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a> /
        <span aria-current="page">{{ $page['title'] }}</span>
    </nav>

    <header class="cat-head">
        <div>
            <p class="text-uppercase small fw-bold text-muted mb-1">{{ $page['eyebrow'] }}</p>
            <h1 class="cat-title">{{ $page['title'] }}</h1>
            <p class="cat-summary">{{ $page['lead'] }}</p>
        </div>
    </header>

    <hr class="cat-rule">

    <div class="d-grid gap-3" style="max-width: 860px;">
        @foreach ($page['sections'] as [$heading, $body])
            <section class="od-box">
                <h2 class="od-h3 mb-2">{{ $heading }}</h2>
                <p class="mb-0 text-secondary" style="line-height: 1.65;">{{ $body }}</p>
            </section>
        @endforeach
    </div>

    <div class="mt-4 d-flex flex-wrap gap-2">
        <a href="{{ route('products.index') }}" class="pc-btn pc-btn--primary">Khám phá sản phẩm</a>
        <a href="{{ route('home') }}" class="pc-btn pc-btn--outline">Về trang chủ</a>
    </div>
</div>
@endsection
