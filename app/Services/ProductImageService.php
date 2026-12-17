<?php

namespace App\Services;

use App\Models\Product;
use DomainException;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pipeline xử lý ảnh sản phẩm (R2):
 *  - Kiểm tra chặt MIME + getimagesize() + kích thước <= 4000px (chặn SVG & file giả).
 *  - Xoay đúng chiều EXIF Orientation cho JPEG.
 *  - Chuẩn hóa lên canvas vuông trong suốt (800 / 400 / 160), KHÔNG chèn padding cứng vào pixel ảnh.
 *  - Nén WebP (~82) để giảm dung lượng & loại bỏ metadata/payload ẩn.
 *  - Tự phát hiện ảnh nền trắng thuần để gợi ý bật hòa nền pastel (`image_blend`).
 */
class ProductImageService
{
    private const SIZES = [800, 400, 160];
    private const MAX_DIMENSION = 4000;
    private const WEBP_QUALITY = 82;

    /**
     * @return array{path: string, suggest_blend: bool, has_alpha: bool}
     */
    public function store(UploadedFile $file): array
    {
        $realPath = $file->getRealPath();
        if (!$realPath || !is_file($realPath)) {
            throw new DomainException('Không đọc được tệp ảnh tải lên.');
        }

        $key = Str::random(24);
        return $this->processFromFile($realPath, "products/{$key}");
    }

    /**
     * Tạo/đồng bộ 3 biến thể WebP từ file nguồn (dùng cho Seeder, idempotent).
     *
     * @return array{path: string, suggest_blend: bool, has_alpha: bool}
     */
    public function storeFromPath(string $absolutePath, string $stableKey): array
    {
        if (!is_file($absolutePath)) {
            throw new DomainException("Không tìm thấy tệp ảnh nguồn: {$absolutePath}");
        }

        $safeKey = Str::slug($stableKey, '_');
        return $this->processFromFile($absolutePath, "products/seed_{$safeKey}");
    }

    /**
     * Xóa ảnh (đủ 3 cỡ nếu là chuẩn R2), bỏ qua URL ngoài và không xóa ảnh seed nếu sản phẩm khác còn dùng.
     */
    public function delete(?string $path): void
    {
        if (!$path || str_starts_with($path, 'http')) {
            return;
        }

        $disk = Storage::disk('public');

        if (preg_match('/^(.+)_(160|400|800)\.webp$/', $path, $m)) {
            $prefix = $m[1];
            if (str_starts_with($prefix, 'products/seed_')) {
                $stillUsed = Product::withTrashed()
                    ->where('image', 'like', $prefix . '_%.webp')
                    ->exists();
                if ($stillUsed) {
                    return;
                }
            }

            foreach (self::SIZES as $size) {
                $disk->delete("{$prefix}_{$size}.webp");
            }
            return;
        }

        $disk->delete($path);
    }

    /* ---------------- nội bộ ---------------- */

    /**
     * @return array{path: string, suggest_blend: bool, has_alpha: bool}
     */
    private function processFromFile(string $sourcePath, string $baseRelativePath): array
    {
        $gdInfo = function_exists('gd_info') ? gd_info() : [];
        if (empty($gdInfo['WebP Support'])) {
            throw new DomainException('Máy chủ chưa bật hỗ trợ WebP cho GD.');
        }

        $info = @getimagesize($sourcePath);
        if (!$info || empty($info[0]) || empty($info[1]) || empty($info['mime'])) {
            throw new DomainException('Tệp tải lên không phải hình ảnh hợp lệ.');
        }

        [$width, $height] = [(int) $info[0], (int) $info[1]];
        if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            throw new DomainException('Kích thước ảnh không được vượt quá 4000×4000px.');
        }

        $mime = strtolower((string) $info['mime']);
        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png'  => @imagecreatefrompng($sourcePath),
            'image/webp' => @imagecreatefromwebp($sourcePath),
            default      => throw new DomainException('Chỉ hỗ trợ ảnh JPG, PNG hoặc WebP.'),
        };

        if (!$src instanceof GdImage) {
            throw new DomainException('Không thể giải mã hình ảnh tải lên.');
        }

        try {
            if ($mime === 'image/jpeg') {
                $src = $this->applyExifOrientation($src, $sourcePath);
            }

            $srcW = imagesx($src);
            $srcH = imagesy($src);
            $hasAlpha = $this->detectAlpha($src, $srcW, $srcH);
            $suggestBlend = !$hasAlpha && $this->detectWhiteBackground($src, $srcW, $srcH);

            $disk = Storage::disk('public');
            $disk->makeDirectory('products');

            foreach (self::SIZES as $size) {
                $canvas = $this->renderSquareCanvas($src, $srcW, $srcH, $size);
                try {
                    ob_start();
                    $ok = imagewebp($canvas, null, self::WEBP_QUALITY);
                    $binary = ob_get_clean();
                } finally {
                    imagedestroy($canvas);
                }

                if (!$ok || $binary === false) {
                    throw new DomainException('Không thể nén ảnh sang định dạng WebP.');
                }

                $disk->put("{$baseRelativePath}_{$size}.webp", $binary);
            }

            return [
                'path'          => "{$baseRelativePath}_800.webp",
                'suggest_blend' => $suggestBlend,
                'has_alpha'     => $hasAlpha,
            ];
        } finally {
            imagedestroy($src);
        }
    }

    private function applyExifOrientation(GdImage $image, string $sourcePath): GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($sourcePath);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated instanceof GdImage) {
            imagedestroy($image);
            return $rotated;
        }

        return $image;
    }

    private function renderSquareCanvas(GdImage $src, int $srcW, int $srcH, int $size): GdImage
    {
        $canvas = imagecreatetruecolor($size, $size);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $size, $size, $transparent);
        imagealphablending($canvas, true);

        $scale = min($size / $srcW, $size / $srcH);
        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));
        $dstX = (int) floor(($size - $dstW) / 2);
        $dstY = (int) floor(($size - $dstH) / 2);

        imagecopyresampled($canvas, $src, $dstX, $dstY, 0, 0, $dstW, $dstH, $srcW, $srcH);

        return $canvas;
    }

    private function detectAlpha(GdImage $img, int $w, int $h): bool
    {
        $points = $this->edgeSamplePoints($w, $h);
        foreach ($points as [$x, $y]) {
            $rgba = imagecolorat($img, $x, $y);
            $alpha = ($rgba >> 24) & 0x7F;
            if ($alpha > 10) {
                return true;
            }
        }
        return false;
    }

    private function detectWhiteBackground(GdImage $img, int $w, int $h): bool
    {
        $points = $this->edgeSamplePoints($w, $h);
        $whiteCount = 0;

        foreach ($points as [$x, $y]) {
            $rgba = imagecolorat($img, $x, $y);
            $r = ($rgba >> 16) & 0xFF;
            $g = ($rgba >> 8) & 0xFF;
            $b = $rgba & 0xFF;
            if ($r >= 238 && $g >= 238 && $b >= 238) {
                $whiteCount++;
            }
        }

        return $whiteCount >= (int) ceil(count($points) * 0.75);
    }

    /** @return array<int, array{0: int, 1: int}> */
    private function edgeSamplePoints(int $w, int $h): array
    {
        $padX = max(0, min($w - 1, (int) floor($w * 0.03)));
        $padY = max(0, min($h - 1, (int) floor($h * 0.03)));
        $maxX = max(0, $w - 1 - $padX);
        $maxY = max(0, $h - 1 - $padY);
        $midX = (int) floor($w / 2);
        $midY = (int) floor($h / 2);

        return [
            [$padX, $padY],
            [$maxX, $padY],
            [$padX, $maxY],
            [$maxX, $maxY],
            [$midX, $padY],
            [$midX, $maxY],
            [$padX, $midY],
            [$maxX, $midY],
        ];
    }
}
