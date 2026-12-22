@extends('layouts.app')

@section('title', $page['title'])

@push('styles')
<link href="{{ asset('assets/css/pages/catalog.css') }}?v={{ filemtime(public_path('assets/css/pages/catalog.css')) }}" rel="stylesheet">
<link href="{{ asset('assets/css/pages/orders.css') }}?v={{ filemtime(public_path('assets/css/pages/orders.css')) }}" rel="stylesheet">
@endpush

@section('content')
@php
    $shopEmail = config('shop.email', 'hello@paperclub.example');
    $shopPhone = config('shop.phone', '0900 000 000');
    $telHref   = 'tel:' . preg_replace('/[^0-9+]/', '', (string) $shopPhone);
    $layout    = $page['layout'] ?? 'article';
@endphp

<div class="pc-container cat">
    <nav class="cat-crumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a> /
        <span aria-current="page">{{ $page['title'] }}</span>
    </nav>

    <header class="cat-head">
        <div>
            <p class="text-uppercase small fw-bold text-muted mb-1">{{ $page['eyebrow'] }}</p>
            <h1 class="cat-title">{{ $page['title'] }}</h1>
            <p class="cat-summary" style="max-width: 68ch;">{{ $page['lead'] }}</p>
        </div>
    </header>

    @if (!empty($page['highlights']))
        <div class="pg-highlights" style="max-width: 860px;">
            @foreach ($page['highlights'] as [$hlTitle, $hlSub])
                <div class="pg-highlight">
                    <strong>{{ $hlTitle }}</strong>
                    <span>{{ $hlSub }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <hr class="cat-rule">

    <div class="pg-content" style="max-width: 860px;">
        @if ($layout === 'faq')
            @php $faqIdx = 0; @endphp
            @foreach ($page['groups'] as $gIdx => $group)
                <section class="pg-group" aria-labelledby="faq-group-{{ $gIdx }}">
                    <h2 id="faq-group-{{ $gIdx }}" class="pg-group-title">{{ $group['title'] }}</h2>
                    <div class="pg-faq" id="faqGroup{{ $gIdx }}">
                        @foreach ($group['items'] as $item)
                            @php
                                $faqIdx++;
                                $isOpen = $faqIdx === 1;
                                $panelId = 'faqPanel' . $faqIdx;
                            @endphp
                            <div class="pg-faq__item">
                                <button type="button"
                                        class="pg-faq__btn"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#{{ $panelId }}"
                                        aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                                        aria-controls="{{ $panelId }}">
                                    <span>{{ $item['q'] }}</span>
                                    <i class="bi bi-chevron-down pg-faq__chevron" aria-hidden="true"></i>
                                </button>
                                <div id="{{ $panelId }}" class="collapse {{ $isOpen ? 'show' : '' }}">
                                    <div class="pg-faq__body">
                                        <p class="mb-0">{{ $item['a'] }}</p>
                                        @if (!empty($item['bullets']))
                                            <ul class="pg-list">
                                                @foreach ($item['bullets'] as $bullet)
                                                    <li>{{ $bullet }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        @else
            <div class="d-grid gap-3">
                @foreach ($page['sections'] as $section)
                    <section class="od-box pg-section">
                        <h2 class="od-h3 mb-2">{{ $section['heading'] }}</h2>
                        <p class="mb-0 pg-body">{{ $section['body'] }}</p>
                        @if (!empty($section['bullets']))
                            <ul class="pg-list">
                                @foreach ($section['bullets'] as $bullet)
                                    <li>{{ $bullet }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if (!empty($section['note']))
                            <p class="pg-note">{{ $section['note'] }}</p>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif

        <aside class="pg-help">
            <div>
                <h2 class="pg-help__title">Vẫn còn băn khoăn?</h2>
                <p class="pg-help__desc">
                    Cứ nhắn cho tụi mình qua mục Góp ý &amp; tư vấn, gọi <a href="{{ $telHref }}">{{ $shopPhone }}</a>
                    hoặc gửi email tới <a href="mailto:{{ $shopEmail }}">{{ $shopEmail }}</a> — shop sẽ trả lời bạn sớm.
                </p>
            </div>
            <div class="pg-help__actions">
                <a href="{{ route('feedback.create') }}" class="pc-btn pc-btn--primary">Gửi câu hỏi cho shop</a>
                <a href="{{ route('products.index') }}" class="pc-btn pc-btn--outline">Khám phá sản phẩm</a>
            </div>
        </aside>
    </div>
</div>
@endsection
