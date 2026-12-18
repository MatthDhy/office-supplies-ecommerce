<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Feedback;
use App\Models\Order;
use App\Models\PaymentEvent;
use App\Services\CouponService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // $products->links() mặc định ra Tailwind -> đổi sang Bootstrap 5 cho khớp giao diện
        Paginator::useBootstrapFive();

        // Chia sẻ danh sách ID sản phẩm đã yêu thích (1 query duy nhất mỗi request) cho thẻ sản phẩm
        View::composer([
            'partials.product-card',
            'front.home',
            'front.products.index',
            'front.products._grid',
            'front.products.show',
        ], function ($view): void {
            $req = request();
            if (!$req->attributes->has('vpp_wishlist_ids')) {
                $ids = Auth::check()
                    ? Auth::user()->wishlistProducts()->pluck('products.id')->all()
                    : [];
                $req->attributes->set('vpp_wishlist_ids', $ids);
            }

            $view->with('wishlistIds', $req->attributes->get('vpp_wishlist_ids', []));
        });

        // Chia sẻ danh mục hoạt động & 1 ưu đãi công khai nổi bật cho header/drawer (chỉ 1 lần/request)
        View::composer('partials.header', function ($view): void {
            $req = request();
            if (!$req->attributes->has('pc_header_data')) {
                try {
                    $categories = Category::active()
                        ->select(['id', 'name', 'slug'])
                        ->orderBy('name')
                        ->get();
                    $featuredCoupon = app(CouponService::class)->publicAvailable(null, 1)->first();
                } catch (Throwable) {
                    $categories     = collect();
                    $featuredCoupon = null;
                }

                $req->attributes->set('pc_header_data', [
                    'headerCategories'     => $categories,
                    'headerFeaturedCoupon' => $featuredCoupon,
                ]);
            }

            $view->with($req->attributes->get('pc_header_data'));
        });

        // Chia sẻ số cảnh báo cho sidebar Admin (đơn cần hoàn tiền, sự kiện webhook bất thường, góp ý mới)
        View::composer('layouts.admin', function ($view): void {
            try {
                $refundCount = Order::where('status', Order::CANCELLED)
                    ->where('payment_status', 'paid')
                    ->count();
                $anomalyCount = PaymentEvent::anomalies()->count();
                $newFeedbackCount = Feedback::where('status', Feedback::STATUS_NEW)->count();
            } catch (Throwable) {
                $refundCount = 0;
                $anomalyCount = 0;
                $newFeedbackCount = 0;
            }

            $view->with([
                'adminRefundNeededCount'   => $refundCount,
                'adminPaymentAnomalyCount' => $anomalyCount,
                'adminNewFeedbackCount'    => $newFeedbackCount,
            ]);
        });

        // Mail đặt lại mật khẩu tiếng Việt cho Password Broker chuẩn Laravel
        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $expire = (int) config('auth.passwords.' . config('auth.defaults.passwords', 'users') . '.expire', 60);

            return (new MailMessage)
                ->subject('[' . config('app.name') . '] Đặt lại mật khẩu')
                ->greeting('Xin chào!')
                ->line('Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.')
                ->action('Đặt lại mật khẩu', $url)
                ->line("Liên kết đặt lại mật khẩu này sẽ hết hạn sau {$expire} phút.")
                ->line('Nếu bạn không yêu cầu đặt lại mật khẩu, vui lòng bỏ qua email này.')
                ->salutation('Trân trọng, ' . config('app.name'));
        });
    }
}
