<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'sepay' => [
        'bank_code'       => env('SEPAY_BANK_CODE'),
        'account_number'  => env('SEPAY_ACCOUNT_NUMBER'),
        'account_name'    => env('SEPAY_ACCOUNT_NAME'),
        'webhook_api_key' => env('SEPAY_WEBHOOK_API_KEY'),
        'code_prefix'     => env('SEPAY_CODE_PREFIX', 'DH'),
        'qr_base_url'     => env('SEPAY_QR_BASE_URL', 'https://qr.sepay.vn/img'),
        'qr_template'     => env('SEPAY_QR_TEMPLATE', 'compact'),
    ],

    'pos' => [
        'scanner_token'     => env('POS_SCANNER_TOKEN'),
        'qr_expire_minutes' => (int) env('POS_QR_EXPIRE_MINUTES', 10),
    ],

];
