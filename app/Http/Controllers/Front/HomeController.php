<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;

/** Trang chủ: Route -> HomeController@index -> Model -> view front.home */
class HomeController extends Controller
{
    public function index()
    {
        // Khối "Đồ hay ho": sản phẩm do Admin ghim "Sản phẩm nổi bật" (ưu tiên hàng còn kho)
        $featured = Product::available()
            ->featured()
            ->where('stock', '>', 0)
            ->with('category')
            ->latest('id')
            ->take(8)
            ->get();

        if ($featured->isEmpty()) {
            $featured = Product::available()
                ->featured()
                ->with('category')
                ->latest('id')
                ->take(8)
                ->get();
        }

        // Khối "Ai cũng mê": chỉ lấy hàng còn kho, xếp theo dữ liệu thực (bán chạy + yêu thích + đánh giá)
        $favorites = Product::available()
            ->where('stock', '>', 0)
            ->whereNotIn('products.id', $featured->pluck('id'))
            ->with('category')
            ->withSum(['orderItems as sold_qty' => fn ($q) => $q->whereHas('order', fn ($o) => $o->where('status', '!=', Order::CANCELLED))], 'quantity')
            ->withCount('wishlistedBy as wishlist_count')
            ->withAvg(['reviews as avg_rating' => fn ($q) => $q->where('status', 'visible')], 'rating')
            ->orderByRaw('COALESCE(sold_qty, 0) DESC')
            ->orderByDesc('wishlist_count')
            ->orderByRaw('COALESCE(avg_rating, 0) DESC')
            ->latest('products.id')
            ->take(8)
            ->get();

        if ($favorites->isEmpty()) {
            $favorites = $featured;
        }

        return view('front.home', [
            'featured'  => $featured,
            'favorites' => $favorites,
        ]);
    }
}
