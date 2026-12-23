<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use SoftDeletes;

    /** Ánh xạ slug danh mục -> tông nền pastel dùng chung cho Storefront & Admin. */
    public const TONES = [
        'vo-so-tay'         => 'mint',
        'but-viet'          => 'pink',
        'do-dung-van-phong' => 'butter',
        'dung-cu-hoc-tap'   => 'lavender',
        'giay-in-photo'     => 'peach',
        'balo-tui'          => 'soft',
    ];

    public const TONE_LABELS = [
        'pink'     => 'Hồng pastel',
        'mint'     => 'Xanh bạc hà',
        'butter'   => 'Vàng bơ',
        'lavender' => 'Tím oải hương',
        'peach'    => 'Cam đào',
        'soft'     => 'Xám kem',
    ];

    protected $fillable = [
        'category_id', 'name', 'slug', 'barcode', 'description', 'brand',
        'price', 'sale_price', 'stock', 'image', 'image_blend', 'image_bg_tone',
        'is_featured', 'status',
    ];

    // decimal(12,0) mặc định ra string -> ép về int để tính toán
    protected $casts = [
        'price'       => 'integer',
        'sale_price'  => 'integer',
        'stock'       => 'integer',
        'image_blend' => 'boolean',
        'is_featured' => 'boolean',
    ];

    /* ---------- Scopes ---------- */
    public function scopeActive(Builder $q): Builder   { return $q->where('products.status', 'active'); }
    public function scopeAvailable(Builder $q): Builder
    {
        return $q->where('products.status', 'active')
            ->whereHas('category', fn (Builder $c) => $c->where('status', 'active'));
    }
    public function scopeFeatured(Builder $q): Builder { return $q->where('is_featured', true); }
    public function scopeOnSale(Builder $q): Builder
    {
        return $q->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price');
    }

    /* ---------- Accessors ---------- */
    /** Giá thực tế khách phải trả (có sale thì lấy sale). LUÔN dùng giá này khi tính tiền. */
    public function getFinalPriceAttribute(): int
    {
        return ($this->sale_price !== null && $this->sale_price < $this->price)
            ? $this->sale_price
            : $this->price;
    }

    public function getIsOnSaleAttribute(): bool { return $this->final_price < $this->price; }

    public function getFinalPriceTextAttribute(): string { return number_format($this->final_price, 0, ',', '.') . '₫'; }
    public function getPriceTextAttribute(): string      { return number_format($this->price, 0, ',', '.') . '₫'; }

    public function getToneAttribute(): string
    {
        if ($this->image_bg_tone && array_key_exists($this->image_bg_tone, self::TONE_LABELS)) {
            return $this->image_bg_tone;
        }

        return self::TONES[$this->category?->slug] ?? 'soft';
    }

    public function getHasCutoutStyleAttribute(): bool
    {
        if (!$this->image || $this->image_blend) {
            return true;
        }

        return (bool) preg_match('/\.(webp|png)$/i', $this->image);
    }

    public function imageUrl(int $size = 400): string
    {
        if (!$this->image) {
            return asset('images/placeholder-product.svg');
        }
        if (str_starts_with($this->image, 'http')) {
            return $this->image;
        }

        $allowedSize = in_array($size, [160, 400, 800], true) ? $size : 400;
        if (preg_match('/^(.+)_(160|400|800)\.webp$/', $this->image, $m)) {
            $sizedPath = "{$m[1]}_{$allowedSize}.webp";
            if (Storage::disk('public')->exists($sizedPath)) {
                return asset('storage/' . $sizedPath);
            }
        }

        return asset('storage/' . $this->image);
    }

    public function getImageUrlAttribute(): string
    {
        return $this->imageUrl(400);
    }

    /* ---------- Relations ---------- */
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function reviews(): HasMany    { return $this->hasMany(Review::class); }
    public function orderItems(): HasMany { return $this->hasMany(OrderItem::class); }
    public function wishlistedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'wishlists')->withPivot('created_at');
    }
}
