<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            [
                'code'                 => 'CHAOBAN10',
                'type'                 => 'percent',
                'value'                => 10,
                'minimum_order_amount' => 100000,
                'max_discount_amount'  => 30000,
                'max_uses'             => 200,
                'per_user_limit'       => 2,
                'used_count'           => 8,
                'starts_at'            => now()->subDays(15),
                'expires_at'           => now()->addDays(60),
                'status'               => 'active',
                'is_public'            => true,
            ],
            [
                'code'                 => 'GIAM30K',
                'type'                 => 'fixed',
                'value'                => 30000,
                'minimum_order_amount' => 200000,
                'max_discount_amount'  => null,
                'max_uses'             => 100,
                'per_user_limit'       => 1,
                'used_count'           => 5,
                'starts_at'            => now()->subDays(10),
                'expires_at'           => now()->addDays(45),
                'status'               => 'active',
                'is_public'            => true,
            ],
            [
                'code'                 => 'FREESHIP',
                'type'                 => 'fixed',
                'value'                => 30000,
                'minimum_order_amount' => 150000,
                'max_discount_amount'  => null,
                'max_uses'             => null,
                'per_user_limit'       => 0,
                'used_count'           => 12,
                'starts_at'            => now()->subDays(30),
                'expires_at'           => now()->addDays(90),
                'status'               => 'active',
                'is_public'            => true,
            ],
            [
                'code'                 => 'VIP20',
                'type'                 => 'percent',
                'value'                => 20,
                'minimum_order_amount' => 300000,
                'max_discount_amount'  => 80000,
                'max_uses'             => 50,
                'per_user_limit'       => 1,
                'used_count'           => 0,
                'starts_at'            => now()->addDays(7),
                'expires_at'           => now()->addDays(37),
                'status'               => 'active',
                'is_public'            => false,
            ],
            [
                'code'                 => 'HETHAN50',
                'type'                 => 'fixed',
                'value'                => 50000,
                'minimum_order_amount' => 250000,
                'max_discount_amount'  => null,
                'max_uses'             => 30,
                'per_user_limit'       => 1,
                'used_count'           => 11,
                'starts_at'            => now()->subDays(40),
                'expires_at'           => now()->subDays(5),
                'status'               => 'active',
                'is_public'            => true,
            ],
            [
                'code'                 => 'HETLUOT',
                'type'                 => 'percent',
                'value'                => 15,
                'minimum_order_amount' => 100000,
                'max_discount_amount'  => 25000,
                'max_uses'             => 5,
                'per_user_limit'       => 1,
                'used_count'           => 5,
                'starts_at'            => now()->subDays(20),
                'expires_at'           => now()->addDays(20),
                'status'               => 'active',
                'is_public'            => true,
            ],
        ];

        foreach ($coupons as $c) {
            Coupon::firstOrCreate(['code' => $c['code']], $c);
        }
    }
}
