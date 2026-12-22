<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Product;
use App\Support\PosScanQueue;
use Illuminate\Http\Request;

/**
 * Endpoint nhận mã vạch từ điện thoại (vd HTTP Shortcuts / app quét gửi HTTP).
 * Tách khỏi group web (không session/CSRF), bảo vệ bằng POS_SCANNER_TOKEN (hash_equals) + throttle.
 */
class PosScanController extends Controller
{
    use ApiResponse;

    public function store(Request $request)
    {
        $expected = trim((string) config('services.pos.scanner_token'));
        if ($expected === '') {
            return $this->fail('Chưa cấu hình POS_SCANNER_TOKEN trên server.', 503);
        }

        $provided = $request->header('X-Scanner-Token');
        if (!is_string($provided) || trim($provided) === '') {
            $auth = (string) $request->header('Authorization', '');
            if (preg_match('/^Bearer\s+(.+)$/i', trim($auth), $m)) {
                $provided = $m[1];
            }
        }

        if (!is_string($provided) || trim($provided) === '' || !hash_equals($expected, trim($provided))) {
            return $this->fail('Token máy quét không hợp lệ.', 401);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ], [
            'code.required' => 'Thiếu mã vạch (trường code).',
            'code.max'      => 'Mã vạch tối đa 64 ký tự.',
        ]);

        $code = trim($validated['code']);
        if ($code === '') {
            return $this->fail('Mã vạch không được để trống.', 422);
        }

        PosScanQueue::push($code);

        $product = Product::available()
            ->where('barcode', $code)
            ->first(['id', 'name', 'price', 'sale_price', 'stock']);

        return $this->success([
            'code'         => $code,
            'matched'      => (bool) $product,
            'product_name' => $product?->name,
            'price'        => $product?->final_price,
            'stock'        => $product?->stock,
        ], $product ? "Đã quét: {$product->name}" : "Đã gửi mã: {$code} (chưa khớp SP đang bán)");
    }
}
