<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Traits\ApiResponse;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductImageService;
use App\Support\BarcodeGenerator;
use App\Support\SlugGenerator;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin CRUD sản phẩm + pipeline ảnh WebP pastel + chống ghi đè tồn kho đồng thời.
 * Xóa = SOFT DELETE (order_items còn tham chiếu); có thùng rác + khôi phục + nhân bản + nhập/xuất nhanh.
 */
class ProductController extends Controller
{
    use ApiResponse;

    public function __construct(private ProductImageService $images) {}

    /** GET /admin/products?q=&status=&category=&stock_state=&sale=&featured=&trashed= */
    public function index(Request $request)
    {
        $filters = [
            'q'           => is_string($request->query('q')) ? trim($request->query('q')) : '',
            'status'      => in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : '',
            'category'    => ctype_digit((string) $request->query('category')) ? (int) $request->query('category') : null,
            'stock_state' => in_array($request->query('stock_state'), ['in', 'low', 'out'], true) ? $request->query('stock_state') : '',
            'sale'        => $request->boolean('sale'),
            'featured'    => $request->boolean('featured'),
            'trashed'     => $request->boolean('trashed'),
        ];
        $like = '%' . addcslashes($filters['q'], '%_\\') . '%';

        $baseQuery = $filters['trashed'] ? Product::onlyTrashed() : Product::query();

        $products = $baseQuery
            ->with('category:id,name,slug')
            ->when($filters['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('brand', 'like', $like)->orWhere('barcode', 'like', $like)))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['category'], fn ($q, $c) => $q->where('category_id', $c))
            ->when($filters['stock_state'] === 'in', fn ($q) => $q->where('stock', '>', 10))
            ->when($filters['stock_state'] === 'low', fn ($q) => $q->whereBetween('stock', [1, 10]))
            ->when($filters['stock_state'] === 'out', fn ($q) => $q->where('stock', '<=', 0))
            ->when($filters['sale'], fn ($q) => $q->onSale())
            ->when($filters['featured'], fn ($q) => $q->featured())
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products'            => $products,
            'filters'             => $filters,
            'categories'          => Category::orderBy('name')->get(['id', 'name', 'slug']),
            'trashedCount'        => Product::onlyTrashed()->count(),
            'lowStockCount'       => Product::where('stock', '<=', 10)->count(),
            'missingBarcodeCount' => Product::whereNull('barcode')->count(),
        ]);
    }

    /** GET /admin/products/create */
    public function create()
    {
        return view('admin.products.create', [
            'categories' => Category::orderBy('name')->get(['id', 'name', 'slug']),
            'brands'     => $this->existingBrands(),
        ]);
    }

    /** POST /admin/products (multipart) */
    public function store(ProductRequest $request)
    {
        $data = $request->payload();

        if ($request->hasFile('image')) {
            try {
                $stored = $this->images->store($request->file('image'));
            } catch (DomainException $e) {
                return back()->withInput()->withErrors(['image' => $e->getMessage()]);
            }

            $data['image'] = $stored['path'];
            if ($request->boolean('auto_blend') && $stored['suggest_blend']) {
                $data['image_blend'] = true;
            }
        }

        $product = Product::create($data);

        if ($product->barcode === null && $request->boolean('auto_barcode')) {
            $product->update([
                'barcode' => BarcodeGenerator::uniqueInternal($product->id, $product->id),
            ]);
        }

        if ($request->boolean('save_and_print') && $product->barcode) {
            return redirect()->route('admin.products.barcodes', [
                'ids' => $product->id,
                'qty' => max(1, (int) $product->stock),
            ])->with('success', "Đã thêm sản phẩm và sinh mã vạch {$product->barcode}. Sẵn sàng in tem!");
        }

        return redirect()->route('admin.products.index')->with('success', 'Đã thêm sản phẩm.');
    }

    /** GET /admin/products/{product}/edit */
    public function edit(Product $product)
    {
        return view('admin.products.edit', [
            'product'    => $product->load('category:id,name,slug'),
            'categories' => Category::orderBy('name')->get(['id', 'name', 'slug']),
            'brands'     => $this->existingBrands(),
        ]);
    }

    /** PUT /admin/products/{product} (multipart) */
    public function update(ProductRequest $request, Product $product)
    {
        $data          = $request->payload();
        $originalStock = $request->validated('original_stock');
        $autoBarcode   = $request->boolean('auto_barcode');
        $newImagePath  = null;

        if ($request->hasFile('image')) {
            try {
                $stored = $this->images->store($request->file('image'));
            } catch (DomainException $e) {
                return back()->withInput()->withErrors(['image' => $e->getMessage()]);
            }

            $newImagePath  = $stored['path'];
            $data['image'] = $newImagePath;
            if ($request->boolean('auto_blend') && $stored['suggest_blend']) {
                $data['image_blend'] = true;
            }
        } elseif ($request->boolean('remove_image')) {
            $data['image']       = null;
            $data['image_blend'] = false;
        }

        try {
            $oldImage = DB::transaction(function () use ($product, $data, $originalStock, $autoBarcode) {
                $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                $oldImg = $locked->image;

                if ($originalStock !== null) {
                    $submittedStock = (int) $data['stock'];
                    $orig           = (int) $originalStock;

                    if ($submittedStock === $orig) {
                        // Admin không đổi tồn kho -> giữ nguyên giá trị DB hiện tại (tránh ghi đè đơn hàng vừa phát sinh)
                        unset($data['stock']);
                    } elseif ((int) $locked->stock !== $orig) {
                        throw new DomainException(
                            "Tồn kho vừa thay đổi từ {$orig} thành {$locked->stock} trong lúc bạn sửa (do có đơn đặt/hủy). Vui lòng kiểm tra lại hoặc dùng nút Nhập/Xuất kho."
                        );
                    }
                }

                if ($data['barcode'] === null && $autoBarcode) {
                    $data['barcode'] = BarcodeGenerator::uniqueInternal($locked->id, $locked->id);
                }

                $locked->update($data);

                return $oldImg;
            }, 3);
        } catch (DomainException $e) {
            if ($newImagePath) {
                $this->images->delete($newImagePath);
            }
            return back()->withInput()->withErrors(['stock' => $e->getMessage()])->with('error', $e->getMessage());
        }

        // Chỉ xóa file ảnh cũ SAU KHI cập nhật DB thành công
        if (array_key_exists('image', $data) && $oldImage !== $data['image']) {
            $this->images->delete($oldImage);
        }

        return redirect()->route('admin.products.index')->with('success', 'Đã cập nhật sản phẩm.');
    }

    /** PATCH /admin/products/{product}/toggle-status */
    public function toggleStatus(Product $product)
    {
        $next = $product->status === 'active' ? 'inactive' : 'active';
        $product->update(['status' => $next]);

        return back()->with('success', $next === 'active' ? 'Đã bật bán sản phẩm.' : 'Đã tạm ngừng bán sản phẩm.');
    }

    /** PATCH /admin/products/{product}/toggle-featured */
    public function toggleFeatured(Product $product)
    {
        $product->update(['is_featured' => !$product->is_featured]);

        return back()->with('success', $product->is_featured ? 'Đã đánh dấu sản phẩm nổi bật.' : 'Đã bỏ đánh dấu nổi bật.');
    }

    /** PATCH /admin/products/{product}/adjust-stock */
    public function adjustStock(Request $request, Product $product)
    {
        $data = $request->validate([
            'delta' => ['required', 'integer', 'not_in:0', 'min:-100000', 'max:100000'],
        ], [
            'delta.required' => 'Vui lòng nhập số lượng điều chỉnh.',
            'delta.not_in'   => 'Số lượng điều chỉnh phải khác 0.',
        ]);

        $delta = (int) $data['delta'];

        try {
            $newStock = DB::transaction(function () use ($product, $delta) {
                $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                $target = $locked->stock + $delta;
                if ($target < 0) {
                    throw new DomainException("Không thể xuất {$delta} vì tồn kho hiện tại chỉ còn {$locked->stock}.");
                }
                $locked->update(['stock' => $target]);
                return $target;
            }, 3);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $action = $delta > 0 ? "Nhập thêm +{$delta}" : 'Xuất giảm ' . abs($delta);
        if ($delta > 0 && $request->boolean('print_labels') && $product->barcode) {
            return redirect()->route('admin.products.barcodes', [
                'ids' => $product->id,
                'qty' => $delta,
            ])->with('success', "{$action} cho \"{$product->name}\". Tồn kho mới: {$newStock}.");
        }

        return back()->with('success', "{$action} cho \"{$product->name}\". Tồn kho mới: {$newStock}.");
    }

    /** POST /admin/products/{product}/duplicate */
    public function duplicate(Product $product)
    {
        $copyName = $product->name . ' (Bản sao)';
        $copy = $product->replicate();
        $copy->name = mb_substr($copyName, 0, 200);
        $copy->slug = SlugGenerator::unique('products', $copy->name, null, 220);
        $copy->barcode = null;
        $copy->status = 'inactive';
        $copy->is_featured = false;
        $copy->save();

        return redirect()->route('admin.products.edit', $copy)
            ->with('success', 'Đã nhân bản sản phẩm (đang tạm ngừng bán để bạn chỉnh thông tin).');
    }

    /** PATCH /admin/products/{id}/restore */
    public function restore(int $id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();

        return redirect()->route('admin.products.index', ['trashed' => 1])
            ->with('success', "Đã khôi phục sản phẩm \"{$product->name}\".");
    }

    /** POST /admin/products/{product}/barcode — sinh mã vạch nội bộ EAN-13 cho 1 sản phẩm */
    public function generateBarcode(Request $request, Product $product)
    {
        if (!$product->barcode) {
            $product->update([
                'barcode' => BarcodeGenerator::uniqueInternal($product->id, $product->id),
            ]);
        }

        if ($request->expectsJson()) {
            return $this->success([
                'barcode'   => $product->barcode,
                'svg'       => BarcodeGenerator::toSvg($product->barcode, 40),
                'print_url' => route('admin.products.barcodes', [
                    'ids' => $product->id,
                    'qty' => max(1, (int) $product->stock),
                ]),
            ], "Đã sinh mã vạch {$product->barcode}.");
        }

        return back()->with('success', "Đã sinh mã vạch {$product->barcode} cho \"{$product->name}\".");
    }

    /** POST /admin/products/barcodes/generate-missing — sinh mã hàng loạt cho SP chưa có mã */
    public function generateMissingBarcodes()
    {
        $products = Product::whereNull('barcode')->orderBy('id')->get(['id', 'barcode']);
        $count    = 0;

        foreach ($products as $p) {
            $p->update([
                'barcode' => BarcodeGenerator::uniqueInternal($p->id, $p->id),
            ]);
            $count++;
        }

        $msg = $count > 0
            ? "Đã sinh mã vạch nội bộ cho {$count} sản phẩm."
            : 'Tất cả sản phẩm hiện đều đã có mã vạch.';

        return back()->with('success', $msg);
    }

    /** GET /admin/products/barcodes — chọn sản phẩm & in tem mã vạch (A4 Tomy / cuộn nhiệt 70×22mm) */
    public function barcodes(Request $request)
    {
        $layout = in_array($request->query('layout'), ['a4-24', 'a4-40', 'thermal-70x22'], true)
            ? $request->query('layout')
            : 'a4-24';

        $showShop = $request->has('configured') ? $request->boolean('show_shop') : true;

        $priceMode = $request->query('price_mode');
        if (!in_array($priceMode, ['original', 'sale', 'none'], true)) {
            // Mặc định in giá niêm yết gốc; tương thích ngược nếu link cũ gửi show_price=0
            $priceMode = ($request->has('configured') && $request->has('show_price') && !$request->boolean('show_price'))
                ? 'none'
                : 'original';
        }
        $defaultQty = max(1, min(200, (int) $request->query('qty', 1)));

        $rawIds = $request->query('ids', []);
        if (is_string($rawIds)) {
            $rawIds = array_filter(explode(',', $rawIds), 'ctype_digit');
        }
        $selectedIds = array_values(array_unique(array_map('intval', is_array($rawIds) ? $rawIds : [])));

        $qtysInput = $request->query('qtys', []);
        $qtysMap   = [];
        if (is_array($qtysInput)) {
            foreach ($qtysInput as $pid => $q) {
                if (ctype_digit((string) $pid) && is_numeric($q)) {
                    $qtysMap[(int) $pid] = max(1, min(200, (int) $q));
                }
            }
        }

        $allProducts = Product::with('category:id,name')
            ->orderBy('name')
            ->get(['id', 'category_id', 'name', 'brand', 'barcode', 'price', 'sale_price', 'stock', 'status']);

        $selectedLookup = array_flip($selectedIds);
        $labelEntries   = [];
        $svgCache       = [];

        foreach ($allProducts as $p) {
            if (!$p->barcode || !isset($selectedLookup[$p->id])) {
                continue;
            }
            $count = $qtysMap[$p->id] ?? $defaultQty;
            $svgCache[$p->id] = BarcodeGenerator::toSvg($p->barcode, $layout === 'thermal-70x22' ? 34 : 42, true);
            for ($i = 0; $i < $count; $i++) {
                $labelEntries[] = [
                    'product' => $p,
                    'svg'     => $svgCache[$p->id],
                ];
            }
        }

        return view('admin.products.barcodes', [
            'products'            => $allProducts,
            'categories'          => Category::orderBy('name')->get(['id', 'name']),
            'selectedIds'         => $selectedIds,
            'qtysMap'             => $qtysMap,
            'defaultQty'          => $defaultQty,
            'layout'              => $layout,
            'showShop'            => $showShop,
            'priceMode'           => $priceMode,
            'labelEntries'        => $labelEntries,
            'missingBarcodeCount' => $allProducts->whereNull('barcode')->count(),
            'shopName'            => (string) config('shop.brand_short', 'PAPER CLUB'),
        ]);
    }

    /** DELETE /admin/products/{product} — soft delete, giữ ảnh vì đơn cũ vẫn hiển thị sản phẩm */
    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Đã chuyển sản phẩm vào thùng rác.');
    }

    /** Danh sách tên hãng duy nhất đang có (gồm cả SP đã xóa mềm) để chuẩn hóa chọn/thêm mới. */
    private function existingBrands(): array
    {
        return Product::withTrashed()
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->pluck('brand')
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }
}
