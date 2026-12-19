<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;

/**
 * [Thành viên B] Danh sách + tìm kiếm + lọc + sắp xếp (AJAX) và trang chi tiết sản phẩm.
 */
class ProductController extends Controller
{
    use ApiResponse;

    private const PER_PAGE = 12;

    /** Giá khách thực trả: có sale (và sale < giá gốc) thì lấy sale. Khớp với Product::final_price. */
    private const FINAL_PRICE_SQL = 'CASE WHEN products.sale_price IS NOT NULL AND products.sale_price < products.price '
                                  . 'THEN products.sale_price ELSE products.price END';

    private const SORTS = [
        'newest'     => 'Mới nhất',
        'bestseller' => 'Bán chạy',
        'price_asc'  => 'Giá tăng dần',
        'price_desc' => 'Giá giảm dần',
    ];

    /** GET /products  (?q=&category=&brand=&min_price=&max_price=&sort=&page=) */
    public function index(Request $request)
    {
        $f = $this->filters($request);

        $query = Product::available()
            ->with('category')
            ->when($f['q'] !== '', function ($q) use ($f) {
                $like = '%' . addcslashes($f['q'], '%_\\') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('brand', 'like', $like));
            })
            ->when($f['category'] !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $f['category'])))
            ->when($f['brand'] !== '', fn ($q) => $q->where('brand', $f['brand']))
            ->when($f['min_price'] !== null, fn ($q) => $q->whereRaw('(' . self::FINAL_PRICE_SQL . ') >= ?', [$f['min_price']]))
            ->when($f['max_price'] !== null, fn ($q) => $q->whereRaw('(' . self::FINAL_PRICE_SQL . ') <= ?', [$f['max_price']]));

        match ($f['sort']) {
            'price_asc'  => $query->orderByRaw('(' . self::FINAL_PRICE_SQL . ') asc'),
            'price_desc' => $query->orderByRaw('(' . self::FINAL_PRICE_SQL . ') desc'),
            'bestseller' => $query
                // Chỉ tính các đơn chưa bị hủy
                ->withSum(['orderItems as sold' => fn ($i) => $i->whereHas('order', fn ($o) => $o->where('status', '!=', Order::CANCELLED))], 'quantity')
                ->orderByDesc('sold')
                ->latest(),
            default      => $query->latest(),
        };

        // id giảm dần làm khóa phụ để phân trang ổn định khi nhiều sản phẩm trùng giá / cùng thời điểm
        $products = $query->orderByDesc('products.id')->paginate(self::PER_PAGE)->withQueryString();

        $allCategories = Category::active()->orderBy('name')->get(['id', 'name', 'slug']);

        // 1 query duy nhất lấy các cặp (category_slug, brand) khả dụng để lọc chéo 2 chiều
        $pairs = Product::available()
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereNotNull('products.brand')
            ->where('products.brand', '!=', '')
            ->select('categories.slug as category_slug', 'products.brand')
            ->distinct()
            ->get();

        $categoryBrands = [];
        $brandCategories = [];
        $allBrandsMap = [];
        foreach ($pairs as $pair) {
            $slug  = (string) $pair->category_slug;
            $brand = (string) $pair->brand;
            $categoryBrands[$slug][$brand] = $brand;
            $brandCategories[$brand][$slug] = $slug;
            $allBrandsMap[$brand] = $brand;
        }
        foreach ($categoryBrands as $slug => $list) {
            $vals = array_values($list);
            sort($vals, SORT_NATURAL | SORT_FLAG_CASE);
            $categoryBrands[$slug] = $vals;
        }
        foreach ($brandCategories as $brand => $list) {
            $brandCategories[$brand] = array_values($list);
        }
        $allBrands = array_values($allBrandsMap);
        sort($allBrands, SORT_NATURAL | SORT_FLAG_CASE);

        // Danh mục chỉ giữ những danh mục có sản phẩm thuộc hãng đang chọn
        $categories = $f['brand'] !== ''
            ? $allCategories->filter(fn ($c) => in_array($c->slug, $brandCategories[$f['brand']] ?? [], true))->values()
            : $allCategories;

        // Hãng chỉ giữ những hãng có sản phẩm thuộc danh mục đang chọn
        $brands = $f['category'] !== ''
            ? collect($categoryBrands[$f['category']] ?? [])
            : collect($allBrands);

        $facets = [
            'categories'      => $categories->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->name])->values()->all(),
            'brands'          => $brands->values()->all(),
            'allCategories'   => $allCategories->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->name])->values()->all(),
            'allBrands'       => $allBrands,
            'categoryBrands'  => $categoryBrands,
            'brandCategories' => $brandCategories,
        ];

        $categoryName = $f['category'] !== ''
            ? ($allCategories->firstWhere('slug', $f['category'])?->name ?? $f['category'])
            : null;
        $chips = $this->chips($f);
        $activeDrawerFilterCount = ($f['category'] !== '' ? 1 : 0)
            + ($f['brand'] !== '' ? 1 : 0)
            + (($f['min_price'] !== null || $f['max_price'] !== null) ? 1 : 0);

        $data = [
            'products'                => $products,
            'categories'              => $categories,
            'brands'                  => $brands,
            'facets'                  => $facets,
            'activeDrawerFilterCount' => $activeDrawerFilterCount,
            'filters'                 => $f,
            'categoryName'            => $categoryName,
            'chips'                   => $chips,
            'hasFilters'              => $categoryName !== null || count($chips) > 0,
            'summary'                 => number_format($products->total(), 0, ',', '.') . ' sản phẩm · ' . ($categoryName ?? 'Tất cả văn phòng phẩm'),
            'sortOptions'             => self::SORTS,
        ];

        // AJAX chỉ lấy phần kết quả (HTML); vào thẳng URL thì trả cả trang.
        // Vary: tránh trình duyệt cache nhầm bản "chỉ có lưới" cho cùng một URL (nút Back).
        $view = $request->ajax() ? 'front.products._grid' : 'front.products.index';

        return response()->view($view, $data)->header('Vary', 'X-Requested-With');
    }

    /** GET /products/suggest  (?q=&category=&brand=) — Live search gợi ý tối đa 6 sản phẩm */
    public function suggest(Request $request)
    {
        $text = function (string $key, int $max = 100) use ($request): string {
            $v = $request->query($key);
            return is_scalar($v) ? mb_substr(trim((string) $v), 0, $max) : '';
        };

        $q        = $text('q', 100);
        $category = $text('category', 180);
        $brand    = $text('brand', 100);

        if ($q === '') {
            return $this->success([
                'q'            => '',
                'items'        => [],
                'total'        => 0,
                'global_total' => 0,
                'filtered'     => false,
            ]);
        }

        $escaped    = addcslashes($q, '%_\\');
        $like       = '%' . $escaped . '%';
        $prefixLike = $escaped . '%';

        $baseQuery = Product::available()
            ->with('category:id,name,slug')
            ->where(fn ($w) => $w->where('products.name', 'like', $like)->orWhere('products.brand', 'like', $like));

        $isFiltered  = ($category !== '' || $brand !== '');
        $globalTotal = $isFiltered ? (clone $baseQuery)->count() : null;

        $scopedQuery = (clone $baseQuery)
            ->when($category !== '', fn ($query) => $query->whereHas('category', fn ($c) => $c->where('slug', $category)))
            ->when($brand !== '', fn ($query) => $query->where('products.brand', $brand));

        $total = (clone $scopedQuery)->count();

        $items = $scopedQuery
            ->orderByRaw('CASE WHEN products.name LIKE ? THEN 0 ELSE 1 END', [$prefixLike])
            ->orderByDesc('products.is_featured')
            ->orderByDesc('products.id')
            ->limit(6)
            ->get()
            ->map(fn (Product $p) => [
                'id'               => $p->id,
                'name'             => $p->name,
                'slug'             => $p->slug,
                'url'              => route('products.show', $p->slug),
                'image_url'        => $p->imageUrl(160),
                'tone'             => $p->tone,
                'cutout'           => $p->has_cutout_style,
                'image_blend'      => (bool) $p->image_blend,
                'category_name'    => $p->category?->name ?? '',
                'brand'            => $p->brand ?? '',
                'final_price'      => $p->final_price,
                'final_price_text' => $p->final_price_text,
                'price_text'       => $p->price_text,
                'is_on_sale'       => $p->is_on_sale,
                'in_stock'         => $p->stock > 0,
            ])
            ->values()
            ->all();

        return $this->success([
            'q'            => $q,
            'items'        => $items,
            'total'        => $total,
            'global_total' => $globalTotal ?? $total,
            'filtered'     => $isFiltered,
        ]);
    }

    /** GET /products/{slug} */
    public function show(Request $request, Product $product)
    {
        // 1. Sản phẩm ngừng bán hoặc danh mục đang ẩn -> 404
        abort_unless($product->status === 'active', 404);
        $product->load('category');
        abort_unless($product->category?->status === 'active', 404);

        // 2. Review đang hiển thị (kèm user) + điểm trung bình
        $reviews = $product->reviews()->visible()->with('user:id,full_name,avatar')->latest()->get();
        $avgRating = round((float) $product->reviews()->visible()->avg('rating'), 1);

        $user = $request->user();
        $inWishlist = false;
        $canReview = false;
        $myReview = null;

        if ($user) {
            // 3. Đã nằm trong wishlist chưa (để tô tim)
            $inWishlist = $user->wishlistProducts()->where('products.id', $product->id)->exists();

            // 4. Được review khi: có đơn completed chứa sản phẩm này + chưa review
            $myReview = $reviews->firstWhere('user_id', $user->id)
                ?? $product->reviews()->where('user_id', $user->id)->first();   // review của mình kể cả khi bị admin ẩn
            $hasBought = Order::where('user_id', $user->id)
                ->where('status', Order::COMPLETED)
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                ->exists();
            $canReview = $hasBought && !$myReview;
        }

        // 5. 4 sản phẩm cùng danh mục để gợi ý
        $related = Product::available()
            ->with('category')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->inRandomOrder()->limit(4)->get();

        // 6.
        return view('front.products.show', compact(
            'product', 'reviews', 'avgRating', 'inWishlist', 'canReview', 'myReview', 'related'
        ));
    }

    /* ---------------- helpers ---------------- */

    /** Chuẩn hóa query string: giá trị sai (mảng, số âm, sort lạ...) bị bỏ qua thay vì gây lỗi. */
    private function filters(Request $request): array
    {
        $text = function (string $key, int $max = 100) use ($request): string {
            $v = $request->query($key);
            return is_scalar($v) ? mb_substr(trim((string) $v), 0, $max) : '';
        };
        $money = function (string $key) use ($request): ?int {
            $v = $request->query($key);
            return (is_scalar($v) && is_numeric($v) && $v >= 0) ? (int) min($v, 1_000_000_000) : null;
        };

        $min = $money('min_price');
        $max = $money('max_price');
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $sort = $text('sort');

        return [
            'q'         => $text('q'),
            'category'  => $text('category', 180),
            'brand'     => $text('brand'),
            'min_price' => $min,
            'max_price' => $max,
            'sort'      => array_key_exists($sort, self::SORTS) ? $sort : 'newest',
        ];
    }

    /** Thẻ bộ lọc đang bật (bấm để bỏ). field: q | brand | price. Danh mục hiển thị riêng ở view. */
    private function chips(array $f): array
    {
        $money = fn (int $v) => number_format($v, 0, ',', '.') . '₫';
        $chips = [];

        if ($f['q'] !== '') {
            $chips[] = ['field' => 'q', 'label' => 'Từ khóa: ' . $f['q']];
        }
        if ($f['brand'] !== '') {
            $chips[] = ['field' => 'brand', 'label' => 'Hãng: ' . $f['brand']];
        }
        if ($f['min_price'] !== null || $f['max_price'] !== null) {
            $label = match (true) {
                $f['min_price'] !== null && $f['max_price'] !== null => $money($f['min_price']) . ' – ' . $money($f['max_price']),
                $f['min_price'] !== null                             => 'Từ ' . $money($f['min_price']),
                default                                              => 'Đến ' . $money($f['max_price']),
            };
            $chips[] = ['field' => 'price', 'label' => 'Giá: ' . $label];
        }

        return $chips;
    }
}