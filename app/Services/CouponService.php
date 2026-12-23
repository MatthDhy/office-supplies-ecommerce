<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderCoupon;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;

/**
 * Kiểm tra & tính giảm giá. Mọi con số do BACKEND tính, client chỉ gửi mã.
 */
class CouponService
{
    /**
     * Trả ['coupon' => Coupon, 'discount' => int]. Sai điều kiện -> DomainException.
     *
     * @param bool $lock true khi gọi TRONG transaction tạo đơn: khóa dòng coupon (FOR UPDATE)
     *                   để 2 người dùng cùng lúc không vượt quá max_uses / per_user_limit.
     */
    /** @var array<int, string> */
    public function validate(string $code, int $subtotal, ?User $user, bool $lock = false, bool $checkPerUserLimit = true): array
    {
        $code = strtoupper(trim($code));

        if ($code === '') {
            throw new DomainException('Vui lòng nhập mã giảm giá.');
        }
        if (!$user) {
            throw new DomainException('Vui lòng đăng nhập để sử dụng mã giảm giá.');
        }

        $coupon = Coupon::where('code', $code)
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->first();

        if (!$coupon) {
            throw new DomainException('Mã giảm giá không tồn tại.');
        }
        if ($coupon->status !== 'active') {
            throw new DomainException('Mã giảm giá hiện không khả dụng.');
        }
        if ($coupon->starts_at && now()->lt($coupon->starts_at)) {
            throw new DomainException('Mã giảm giá chưa đến thời gian áp dụng.');
        }
        if ($coupon->expires_at && now()->gt($coupon->expires_at)) {
            throw new DomainException('Mã giảm giá đã hết hạn.');
        }
        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            throw new DomainException('Mã giảm giá đã hết lượt sử dụng.');
        }

        // Đơn đã hủy thì không tính vào số lần user đã dùng. per_user_limit = 0 => không giới hạn.
        // POS truyền checkPerUserLimit=false vì orders.user_id là tài khoản thu ngân, không phải khách lẻ.
        if ($checkPerUserLimit && $coupon->per_user_limit > 0) {
            $used = OrderCoupon::where('coupon_id', $coupon->id)
                ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('status', '!=', 'cancelled'))
                ->count();

            if ($used >= $coupon->per_user_limit) {
                throw new DomainException('Bạn đã dùng hết số lượt cho mã này.');
            }
        }

        if ($subtotal < $coupon->minimum_order_amount) {
            throw new DomainException(
                'Đơn hàng tối thiểu ' . number_format($coupon->minimum_order_amount, 0, ',', '.') . '₫ để dùng mã này.'
            );
        }

        $discount = $this->calculate($coupon, $subtotal);
        if ($discount <= 0) {
            throw new DomainException('Mã giảm giá không áp dụng được cho đơn hàng này.');
        }

        return ['coupon' => $coupon, 'discount' => $discount];
    }

    /** Tăng used_count — gọi TRONG transaction tạo đơn. */
    public function consume(Coupon $coupon): void
    {
        $fresh = Coupon::whereKey($coupon->id)->lockForUpdate()->firstOrFail();

        if ($fresh->max_uses !== null && $fresh->used_count >= $fresh->max_uses) {
            throw new DomainException('Mã giảm giá đã hết lượt sử dụng.');
        }

        $fresh->increment('used_count');
    }

    /** Hoàn lượt dùng khi đơn bị hủy (không để used_count âm). */
    public function release(int $couponId): void
    {
        Coupon::whereKey($couponId)->where('used_count', '>', 0)->decrement('used_count');
    }

    /**
     * Danh sách mã giảm giá công khai đang hiệu lực để gợi ý trên storefront.
     * Chỉ dùng để hiển thị — việc áp mã thật vẫn do validate() quyết định.
     */
    public function publicAvailable(?User $user = null, int $limit = 10): Collection
    {
        $now = now();

        $coupons = Coupon::query()
            ->where('status', 'active')
            ->where('is_public', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))
            ->where(fn ($q) => $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses'))
            ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expires_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($coupons->isEmpty()) {
            return collect();
        }

        $usedMap = collect();
        if ($user) {
            $usedMap = OrderCoupon::query()
                ->selectRaw('coupon_id, COUNT(*) as aggregate')
                ->whereIn('coupon_id', $coupons->pluck('id'))
                ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('status', '!=', Order::CANCELLED))
                ->groupBy('coupon_id')
                ->pluck('aggregate', 'coupon_id');
        }

        return $coupons->map(function (Coupon $coupon) use ($user, $usedMap): array {
            $usedByUser = (int) ($usedMap[$coupon->id] ?? 0);
            $exhausted  = $user !== null && $coupon->per_user_limit > 0 && $usedByUser >= $coupon->per_user_limit;

            return [
                'id'                => $coupon->id,
                'code'              => $coupon->code,
                'description'       => $this->describe($coupon),
                'expires_at'        => $coupon->expires_at?->toIso8601String(),
                'expires_label'     => $coupon->expires_at ? 'HSD: ' . $coupon->expires_at->format('d/m/Y H:i') : 'Không giới hạn hạn dùng',
                'exhausted_by_user' => $exhausted,
            ];
        })->values();
    }

    /**
     * Danh sách mã giảm giá đang hiệu lực dành cho thu ngân tại quầy POS (gồm cả mã nội bộ).
     * Chỉ dùng để gợi ý chọn nhanh — áp dụng thực tế vẫn qua validate(..., checkPerUserLimit: false).
     */
    public function posAvailable(int $limit = 20): Collection
    {
        $now = now();

        return Coupon::query()
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))
            ->where(fn ($q) => $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses'))
            ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expires_at')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (Coupon $coupon): array => [
                'id'                   => $coupon->id,
                'code'                 => $coupon->code,
                'description'          => $this->describe($coupon),
                'minimum_order_amount' => (int) $coupon->minimum_order_amount,
            ])
            ->values();
    }

    public function describe(Coupon $coupon): string
    {
        $money = fn (int $n): string => number_format($n, 0, ',', '.') . '₫';

        $text = $coupon->type === 'percent'
            ? 'Giảm ' . $coupon->value . '%'
            : 'Giảm ' . $money((int) $coupon->value);

        if ($coupon->type === 'percent' && $coupon->max_discount_amount !== null) {
            $text .= ', tối đa ' . $money((int) $coupon->max_discount_amount);
        }

        if ($coupon->minimum_order_amount > 0) {
            $text .= ' · đơn từ ' . $money((int) $coupon->minimum_order_amount);
        }

        return $text;
    }

    private function calculate(Coupon $coupon, int $subtotal): int
    {
        $discount = match ($coupon->type) {
            'percent' => (int) floor($subtotal * min($coupon->value, 100) / 100),
            'fixed'   => (int) $coupon->value,
            default   => throw new DomainException('Loại mã giảm giá không hợp lệ.'),
        };

        if ($coupon->type === 'percent' && $coupon->max_discount_amount !== null) {
            $discount = min($discount, (int) $coupon->max_discount_amount);
        }

        return max(0, min($discount, $subtotal)); // không bao giờ giảm quá tiền hàng
    }
}
