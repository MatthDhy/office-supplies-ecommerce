<?php

namespace App\Services;

use App\Models\Product;
use DomainException;

/**
 * GIỎ HÀNG LƯU TRONG SESSION:  session('cart') = [ product_id => quantity ]
 *
 * Chỉ lưu id + số lượng. Giá, tên, ảnh luôn LOAD LẠI TỪ DB mỗi lần tính (detail())
 * => không bao giờ tin giá do client gửi lên.
 *
 * Mọi lỗi nghiệp vụ ném DomainException -> controller bắt và trả JSON fail.
 */
class CartService
{
    private const KEY = 'cart';

    /** @return array<int,int> [product_id => quantity] */
    public function raw(): array
    {
        return session(self::KEY, []);
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    public function add(int $productId, int $qty = 1): void
    {
        $product = $this->findBuyable($productId);
        $newQty  = ($this->raw()[$productId] ?? 0) + $qty;
        $this->assertQuantity($product, $newQty);

        $this->save([$productId => $newQty] + $this->raw());
    }

    public function update(int $productId, int $qty): void
    {
        $product = $this->findBuyable($productId);
        $this->assertQuantity($product, $qty);

        $cart = $this->raw();
        $cart[$productId] = $qty;
        $this->save($cart);
    }

    public function remove(int $productId): void
    {
        $cart = $this->raw();
        unset($cart[$productId]);
        $this->save($cart);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * Dữ liệu đầy đủ để hiển thị / checkout. Tự loại sản phẩm đã inactive/xóa/danh mục ẩn/hết hàng
     * và trả danh sách thông báo thay đổi (`notices`) để UI báo cho khách hàng.
     *
     * @return array{items: array, subtotal: int, count: int, notices: array<int, string>}
     */
    public function detail(): array
    {
        $cart     = $this->raw();
        $ids      = array_keys($cart);
        $products = $ids
            ? Product::available()->with('category:id,name,slug')->whereIn('id', $ids)->get()->keyBy('id')
            : collect();

        $allKnown = $ids
            ? Product::withTrashed()->whereIn('id', $ids)->pluck('name', 'id')
            : collect();

        $items = [];
        $subtotal = 0;
        $clean = [];
        $notices = [];

        foreach ($cart as $id => $requestedQty) {
            $requestedQty = (int) $requestedQty;
            $p = $products->get($id);
            if (!$p) {
                $name = $allKnown->get($id);
                $notices[] = $name
                    ? "Sản phẩm \"{$name}\" đã ngừng bán hoặc thuộc danh mục tạm ẩn và đã được gỡ khỏi giỏ."
                    : 'Một sản phẩm không còn khả dụng đã được gỡ khỏi giỏ hàng.';
                continue;
            }
            if ($p->stock < 1) {
                $notices[] = "Sản phẩm \"{$p->name}\" hiện đã hết hàng và được gỡ khỏi giỏ.";
                continue;
            }

            $qty = min($requestedQty, $p->stock);
            if ($qty < $requestedQty) {
                $notices[] = "Sản phẩm \"{$p->name}\" chỉ còn {$p->stock} trong kho, số lượng trong giỏ đã được điều chỉnh.";
            }

            $line = $p->final_price * $qty;

            $items[] = [
                'product_id'  => $p->id,
                'name'        => $p->name,
                'slug'        => $p->slug,
                'image_url'   => $p->imageUrl(160),
                'tone'        => $p->tone,
                'image_blend' => $p->image_blend,
                'cutout'      => $p->has_cutout_style,
                'unit_price'  => $p->final_price,
                'quantity'    => $qty,
                'stock'       => $p->stock,
                'subtotal'    => $line,
            ];
            $subtotal += $line;
            $clean[$id] = $qty;
        }

        if ($clean !== $cart) {
            $this->save($clean); // đồng bộ lại session nếu có thay đổi
        }

        return [
            'items'    => $items,
            'subtotal' => $subtotal,
            'count'    => array_sum($clean),
            'notices'  => $notices,
        ];
    }

    /* ---------------- helpers ---------------- */

    private function findBuyable(int $productId): Product
    {
        $product = Product::available()->find($productId);
        if (!$product) {
            throw new DomainException('Sản phẩm không tồn tại, đã ngừng bán hoặc danh mục đang ẩn.');
        }
        return $product;
    }

    private function assertQuantity(Product $product, int $qty): void
    {
        if ($qty < 1) {
            throw new DomainException('Số lượng phải lớn hơn 0.');
        }
        if ($qty > $product->stock) {
            throw new DomainException("Chỉ còn {$product->stock} sản phẩm trong kho.");
        }
    }

    private function save(array $cart): void
    {
        session([self::KEY => $cart]);
    }
}
