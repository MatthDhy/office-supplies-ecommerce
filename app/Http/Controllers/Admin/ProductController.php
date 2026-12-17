<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Traits\ApiResponse;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductImageService;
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
            ->when($filters['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('brand', 'like', $like)))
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
            'products'      => $products,
            'filters'       => $filters,
            'categories'    => Category::orderBy('name')->get(['id', 'name', 'slug']),
            'trashedCount'  => Product::onlyTrashed()->count(),
            'lowStockCount' => Product::where('stock', '<=', 10)->count(),
        ]);
    }

    /** GET /admin/products/create */
    public function create()
    {
        return view('admin.products.create', [
            'categories' => Category::orderBy('name')->get(['id', 'name', 'slug']),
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

        Product::create($data);

        return redirect()->route('admin.products.index')->with('success', 'Đã thêm sản phẩm.');
    }

    /** GET /admin/products/{product}/edit */
    public function edit(Product $product)
    {
        return view('admin.products.edit', [
            'product'    => $product->load('category:id,name,slug'),
            'categories' => Category::orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    /** PUT /admin/products/{product} (multipart) */
    public function update(ProductRequest $request, Product $product)
    {
        $data          = $request->payload();
        $originalStock = $request->validated('original_stock');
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
            $oldImage = DB::transaction(function () use ($product, $data, $originalStock) {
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
        return back()->with('success', "{$action} cho \"{$product->name}\". Tồn kho mới: {$newStock}.");
    }

    /** POST /admin/products/{product}/duplicate */
    public function duplicate(Product $product)
    {
        $copyName = $product->name . ' (Bản sao)';
        $copy = $product->replicate();
        $copy->name = mb_substr($copyName, 0, 200);
        $copy->slug = SlugGenerator::unique('products', $copy->name, null, 220);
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

    /** DELETE /admin/products/{product} — soft delete, giữ ảnh vì đơn cũ vẫn hiển thị sản phẩm */
    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Đã chuyển sản phẩm vào thùng rác.');
    }
}
