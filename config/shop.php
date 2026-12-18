<?php

return [
    // Tên hiển thị ngắn trên header, footer, email (TODO: cập nhật nếu đổi thương hiệu)
    'brand_short' => env('SHOP_BRAND_SHORT', 'PAPER CLUB'),

    // TODO: Thay bằng thông tin liên hệ thật của cửa hàng trước khi deploy production
    'email'   => env('SHOP_EMAIL', 'hello@paperclub.example'),
    'phone'   => env('SHOP_PHONE', '0900 000 000'),
    'address' => env('SHOP_ADDRESS', 'Địa chỉ cửa hàng — cập nhật sau'),
    'hours'   => env('SHOP_HOURS', 'Thứ 2 – Thứ 7 (08:30 – 18:00)'),

    // TODO: Điền link mạng xã hội thật của cửa hàng vào .env
    'socials' => [
        'facebook'  => env('SHOP_SOCIAL_FACEBOOK', ''),
        'instagram' => env('SHOP_SOCIAL_INSTAGRAM', ''),
        'tiktok'    => env('SHOP_SOCIAL_TIKTOK', ''),
        'youtube'   => env('SHOP_SOCIAL_YOUTUBE', ''),
        'zalo'      => env('SHOP_SOCIAL_ZALO', ''),
    ],
];
