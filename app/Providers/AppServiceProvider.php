<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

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
