<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentEvent;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard. Doanh thu chỉ tính đơn payment_status = 'paid' và không bị cancelled.
 */
class DashboardController extends Controller
{
    public function index()
    {
        $revenueQuery = fn () => Order::where('payment_status', 'paid')->where('status', '!=', Order::CANCELLED);

        // 12 tháng gần nhất, cũ -> mới (tương thích cả MySQL lẫn SQLite khi chạy test)
        $months = collect(range(11, 0))->map(fn (int $i) => now()->startOfMonth()->subMonths($i));
        $ymExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";

        $byMonth = $revenueQuery()
            ->where('created_at', '>=', $months->first())
            ->selectRaw("{$ymExpr} as ym, SUM(total_amount) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        // Bán chạy: cộng từ order_items của đơn chưa hủy (tên lấy từ snapshot nên sản phẩm đã xóa vẫn hiện)
        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', Order::CANCELLED)
            ->selectRaw('order_items.product_id, MAX(order_items.product_name) as name, SUM(order_items.quantity) as sold, SUM(order_items.subtotal) as revenue')
            ->groupBy('order_items.product_id')
            ->orderByDesc('sold')
            ->limit(5)
            ->get();

        $lowStockProducts = Product::active()
            ->with('category:id,name')
            ->where('stock', '<=', 10)
            ->orderBy('stock')
            ->orderBy('id')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'totalRevenue'        => (int) $revenueQuery()->sum('total_amount'),
            'totalOrders'         => Order::count(),
            'newOrders'           => Order::where('status', Order::PENDING)->count(),
            'totalUsers'          => User::where('role', 'user')->count(),
            'totalProducts'       => Product::count(),
            'recentOrders'        => Order::with('user:id,full_name')->latest('id')->take(5)->get(),
            'chartLabels'         => $months->map(fn ($m) => $m->format('m/Y'))->all(),
            'chartData'           => $months->map(fn ($m) => (int) ($byMonth[$m->format('Y-m')] ?? 0))->all(),
            'topProducts'         => $topProducts,
            'lowStockProducts'    => $lowStockProducts,
            'refundNeededCount'   => Order::where('status', Order::CANCELLED)->where('payment_status', 'paid')->count(),
            'paymentAnomalyCount' => PaymentEvent::anomalies()->count(),
        ]);
    }
}
