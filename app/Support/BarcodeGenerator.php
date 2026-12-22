<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Sinh mã vạch nội bộ chuẩn GS1 (đầu số 200 — dải 20–29 dành riêng cho cửa hàng,
 * không trùng với mã EAN-13 của nhà sản xuất như 893/690/490) và render SVG thuần PHP.
 */
class BarcodeGenerator
{
    public const INTERNAL_PREFIX = '200';

    /** @var array<int, string> */
    private const EAN_L = [
        '0001101', '0011001', '0010011', '0111101', '0100011',
        '0110001', '0101111', '0111011', '0110111', '0001011',
    ];

    /** @var array<int, string> */
    private const EAN_G = [
        '0100111', '0110011', '0011011', '0100001', '0011101',
        '0111001', '0000101', '0010001', '0001001', '0010111',
    ];

    /** @var array<int, string> */
    private const EAN_R = [
        '1110010', '1100110', '1101100', '1000010', '1011100',
        '1001110', '1010000', '1000100', '1001000', '1110100',
    ];

    /** @var array<int, string> Parity bảng L/G cho 6 chữ số bên trái theo chữ số đầu tiên */
    private const EAN_PARITY = [
        'LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG',
        'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL',
    ];

    /** @var array<int, string> Bảng độ rộng vạch/khoảng Code128 (0..106) theo ISO/IEC 15417 */
    private const CODE128_PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    /** Tính chữ số kiểm tra EAN-13 từ 12 chữ số đầu. */
    public static function ean13CheckDigit(string $digits12): int
    {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $digit = (int) $digits12[$i];
            $sum += ($i % 2 === 0) ? $digit : $digit * 3;
        }

        return (10 - ($sum % 10)) % 10;
    }

    /** Kiểm tra chuỗi có phải mã EAN-13 hợp lệ (13 chữ số + đúng checksum). */
    public static function isValidEan13(string $code): bool
    {
        if (!preg_match('/^\d{13}$/', $code)) {
            return false;
        }

        return self::ean13CheckDigit(substr($code, 0, 12)) === (int) $code[12];
    }

    /** Tạo mã EAN-13 nội bộ từ product ID (20001 + 7 số + check digit). */
    public static function forProductId(int $productId): string
    {
        $seq    = str_pad((string) max(1, $productId), 7, '0', STR_PAD_LEFT);
        $base12 = '20001' . substr($seq, -7);

        return $base12 . self::ean13CheckDigit($base12);
    }

    /**
     * Sinh mã EAN-13 nội bộ DUY NHẤT trên toàn bảng products (tính cả bản ghi đã soft delete).
     */
    public static function uniqueInternal(?int $preferredId = null, ?int $ignoreId = null): string
    {
        $exists = static function (string $candidate) use ($ignoreId): bool {
            return DB::table('products')
                ->where('barcode', $candidate)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists();
        };

        if ($preferredId !== null && $preferredId > 0) {
            $candidate = self::forProductId($preferredId);
            if (!$exists($candidate)) {
                return $candidate;
            }
        }

        $next = ((int) DB::table('products')->max('id')) + 1;
        for ($i = 0; $i < 10000; $i++) {
            $candidate = self::forProductId($next + $i);
            if (!$exists($candidate)) {
                return $candidate;
            }
        }

        // Fallback ngẫu nhiên an toàn nếu dải tuần tự bị chiếm dày
        do {
            $base12    = '20099' . str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
            $candidate = $base12 . self::ean13CheckDigit($base12);
        } while ($exists($candidate));

        return $candidate;
    }

    /**
     * Render mã vạch dạng SVG vector sắc nét, thuần PHP (không cần thư viện ngoài / CDN).
     * Hỗ trợ chuẩn EAN-13 (khi mã là EAN-13 hợp lệ) và fallback Code128-B cho mọi mã ASCII.
     */
    public static function toSvg(string $code, int $height = 46, bool $showText = true): string
    {
        $code = trim($code);
        if ($code === '') {
            return '';
        }

        $height = max(20, min(160, $height));

        if (self::isValidEan13($code)) {
            return self::renderEan13Svg($code, $height, $showText);
        }

        return self::renderCode128Svg($code, $height, $showText);
    }

    private static function renderEan13Svg(string $code, int $barHeight, bool $showText): string
    {
        $first  = (int) $code[0];
        $parity = self::EAN_PARITY[$first];

        // 10 modules quiet zone mỗi bên -> tổng 115 modules
        $quiet     = 10;
        $modules   = 95;
        $totalW    = $modules + $quiet * 2;
        $guardExt  = $showText ? 6 : 0;
        $textH     = $showText ? 14 : 0;
        $svgHeight = $barHeight + $textH + 2;

        $bits = '101'; // left guard (3)
        for ($i = 0; $i < 6; $i++) {
            $d = (int) $code[$i + 1];
            $bits .= ($parity[$i] === 'L') ? self::EAN_L[$d] : self::EAN_G[$d];
        }
        $bits .= '01010'; // center guard (5)
        for ($i = 0; $i < 6; $i++) {
            $d = (int) $code[$i + 7];
            $bits .= self::EAN_R[$d];
        }
        $bits .= '101'; // right guard (3)

        $rects = self::bitsToRects($bits, $quiet, $barHeight, $guardExt, [
            [0, 2],
            [45, 49],
            [92, 94],
        ]);

        $textSvg = '';
        if ($showText) {
            $y = $barHeight + 11;
            $d0 = htmlspecialchars($code[0], ENT_QUOTES, 'UTF-8');
            $dL = htmlspecialchars(substr($code, 1, 6), ENT_QUOTES, 'UTF-8');
            $dR = htmlspecialchars(substr($code, 7, 6), ENT_QUOTES, 'UTF-8');
            $textSvg = sprintf(
                '<g fill="#111111" font-family="ui-monospace,SFMono-Regular,Menlo,Consolas,monospace" font-size="10.5" font-weight="600">'
                . '<text x="%d" y="%d" text-anchor="middle">%s</text>'
                . '<text x="%s" y="%d" text-anchor="middle" letter-spacing="1.2">%s</text>'
                . '<text x="%s" y="%d" text-anchor="middle" letter-spacing="1.2">%s</text>'
                . '</g>',
                $quiet - 4,
                $y,
                $d0,
                $quiet + 24,
                $y,
                $dL,
                $quiet + 71,
                $y,
                $dR
            );
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="100%%" height="%d" role="img" aria-label="Mã vạch %s" shape-rendering="crispEdges">'
            . '<rect width="%d" height="%d" fill="#ffffff"/>'
            . '<g fill="#111111">%s</g>%s</svg>',
            $totalW,
            $svgHeight,
            $svgHeight,
            htmlspecialchars($code, ENT_QUOTES, 'UTF-8'),
            $totalW,
            $svgHeight,
            $rects,
            $textSvg
        );
    }

    private static function renderCode128Svg(string $code, int $barHeight, bool $showText): string
    {
        // Chuẩn hóa chỉ giữ ASCII in được (32..126) cho Code128-B
        $safe = preg_replace('/[^\x20-\x7E]/', '', $code) ?? '';
        if ($safe === '') {
            return '';
        }

        $values   = [104]; // Start Code B
        $checksum = 104;
        $len      = strlen($safe);

        for ($i = 0; $i < $len; $i++) {
            $val = ord($safe[$i]) - 32;
            $values[] = $val;
            $checksum += $val * ($i + 1);
        }

        $values[] = $checksum % 103;
        $values[] = 106; // Stop pattern

        $quiet  = 10;
        $x      = $quiet;
        $rects  = '';

        foreach ($values as $v) {
            $pattern = self::CODE128_PATTERNS[$v];
            $pLen    = strlen($pattern);
            for ($j = 0; $j < $pLen; $j++) {
                $w = (int) $pattern[$j];
                if ($j % 2 === 0) {
                    $rects .= '<rect x="' . $x . '" y="1" width="' . $w . '" height="' . $barHeight . '"/>';
                }
                $x += $w;
            }
        }

        $totalW    = $x + $quiet;
        $textH     = $showText ? 14 : 0;
        $svgHeight = $barHeight + $textH + 2;
        $escaped   = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');

        $textSvg = $showText
            ? sprintf(
                '<text x="%s" y="%d" text-anchor="middle" fill="#111111" font-family="ui-monospace,SFMono-Regular,Menlo,Consolas,monospace" font-size="10" font-weight="600">%s</text>',
                rtrim(rtrim(number_format($totalW / 2, 2, '.', ''), '0'), '.'),
                $barHeight + 11,
                $escaped
            )
            : '';

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="100%%" height="%d" role="img" aria-label="Mã vạch %s" shape-rendering="crispEdges">'
            . '<rect width="%d" height="%d" fill="#ffffff"/>'
            . '<g fill="#111111">%s</g>%s</svg>',
            $totalW,
            $svgHeight,
            $svgHeight,
            $escaped,
            $totalW,
            $svgHeight,
            $rects,
            $textSvg
        );
    }

    /**
     * @param  array<int, array{0:int,1:int}>  $guardRanges
     */
    private static function bitsToRects(string $bits, int $quiet, int $barHeight, int $guardExt, array $guardRanges): string
    {
        $rects = '';
        $len   = strlen($bits);
        $i     = 0;

        while ($i < $len) {
            if ($bits[$i] !== '1') {
                $i++;
                continue;
            }
            $isGuard = false;
            foreach ($guardRanges as [$start, $end]) {
                if ($i >= $start && $i <= $end) {
                    $isGuard = true;
                    break;
                }
            }
            $h = $isGuard ? ($barHeight + $guardExt) : $barHeight;
            $w = 1;
            while ($i + $w < $len && $bits[$i + $w] === '1') {
                $nextGuard = false;
                foreach ($guardRanges as [$start, $end]) {
                    if (($i + $w) >= $start && ($i + $w) <= $end) {
                        $nextGuard = true;
                        break;
                    }
                }
                if ($nextGuard !== $isGuard) {
                    break;
                }
                $w++;
            }
            $rects .= '<rect x="' . ($quiet + $i) . '" y="1" width="' . $w . '" height="' . $h . '"/>';
            $i += $w;
        }

        return $rects;
    }
}
