@props([
    'product' => null,
    'size' => 400,
    'alt' => null,
    'loading' => 'lazy',
    'href' => null,
    'imgClass' => '',
])

@php
    $tone = $product?->tone ?? 'soft';
    $cutout = !$product || $product->has_cutout_style;
    $blend = (bool) ($product?->image_blend ?? false);
    $src = $product ? $product->imageUrl((int) $size) : asset('images/placeholder-product.svg');
    $altText = $alt ?? '';
    $classes = trim(implode(' ', array_filter([
        'pc-photo',
        'pc-bg-' . $tone,
        $cutout ? 'pc-photo--product' : 'pc-photo--cover',
        $blend ? 'pc-photo--multiply' : null,
        $attributes->get('class'),
    ])));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->except('class')->merge(['class' => $classes]) }}>
        <img src="{{ $src }}" alt="{{ $altText }}" loading="{{ $loading }}" @if ($imgClass !== '') class="{{ $imgClass }}" @endif>
        {{ $slot }}
    </a>
@else
    <div {{ $attributes->except('class')->merge(['class' => $classes]) }}>
        <img src="{{ $src }}" alt="{{ $altText }}" loading="{{ $loading }}" @if ($imgClass !== '') class="{{ $imgClass }}" @endif>
        {{ $slot }}
    </div>
@endif
