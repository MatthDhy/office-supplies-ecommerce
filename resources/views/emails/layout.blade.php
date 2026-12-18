<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
</head>
<body style="margin:0;padding:24px 12px;background:#FAFAF7;color:#171717;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background:#FFFFFF;border:1.5px solid #171717;border-radius:12px;overflow:hidden;">
        <tr>
            <td style="padding:20px 24px;border-bottom:1.5px solid #171717;background:#EEE4AA;">
                <strong style="font-size:18px;letter-spacing:.03em;text-transform:uppercase;">{{ config('app.name', 'Văn Phòng Phẩm') }}</strong>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;">
                @yield('content')
            </td>
        </tr>
        <tr>
            <td style="padding:16px 24px;border-top:1px solid #EAEAE6;background:#FAFAF7;font-size:12px;color:#62625D;">
                <div>Email tự động từ {{ config('app.name', 'Văn Phòng Phẩm') }} ({{ config('shop.brand_short', 'PAPER CLUB') }}). Vui lòng không chia sẻ liên kết cá nhân cho người khác.</div>
                <div style="margin-top:4px;">Hỗ trợ: {{ config('shop.email') }} · Hotline: {{ config('shop.phone') }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
