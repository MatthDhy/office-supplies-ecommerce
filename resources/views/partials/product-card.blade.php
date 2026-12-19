{{-- Dùng: @include('partials.product-card', ['product' => $p])
     Giữ nguyên class .btn-add-to-cart / .btn-wishlist và data-id, data-url: app.js dựa vào đó. --}}
@php
    $meta       = collect([mb_strtoupper($product->category?->name ?? ''), $product->brand])->filter()->implode(' · ');
    $soldOut    = $product->stock < 1;
    $inWishlist = in_array($product->id, $wishlistIds ?? [], true);
    $discount   = ($product->is_on_sale && $product->price > 0)
        ? (int) round((1 - $product->final_price / $product->price) * 100)
        : 0;
@endphp
<article class="pc-card">
    <div class="pc-card__media">
        <x-product-image :product="$product" size="400" class="pc-card__img"
                         :href="route('products.show', $product->slug)"
                         tabindex="-1" aria-hidden="true" />

        @if ($product->is_on_sale)
            <span class="pc-badge-sale">SALE{{ $discount > 0 ? ' -' . $discount . '%' : '' }}</span>
        @endif

        {{-- [B] handler .btn-wishlist viết trong app.js (đổi bi-heart <-> bi-heart-fill) --}}
        <button type="button" class="pc-card__heart btn-wishlist" data-id="{{ $product->id }}"
                data-url="{{ route('wishlist.toggle') }}"
                aria-label="Lưu {{ $product->name }} vào yêu thích"
                aria-pressed="{{ $inWishlist ? 'true' : 'false' }}">
            <i class="bi {{ $inWishlist ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
        </button>
    </div>

    @if ($meta !== '')
        <p class="pc-card__meta">{{ $meta }}</p>
    @endif

    <h3 class="pc-card__name">
        <a href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a>
    </h3>

    <p class="pc-card__price">
        <strong>{{ $product->final_price_text }}</strong>
        @if ($product->is_on_sale)
            <s>{{ $product->price_text }}</s>
        @endif
    </p>

    <button type="button" class="pc-card__add btn-add-to-cart" data-id="{{ $product->id }}"
            data-url="{{ route('cart.add') }}" @disabled($soldOut)>
        <span>{{ $soldOut ? 'Hết hàng' : 'Thêm nhanh' }}</span>
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
    </button>
</article>
