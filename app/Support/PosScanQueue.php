<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Hàng đợi mã vạch tạm trong Cache để nhận payload từ điện thoại (HTTP Shortcuts / app quét)
 * và chuyển sang màn hình POS trên máy tính mà không cần thêm bảng DB hay WebSocket.
 */
class PosScanQueue
{
    public const QUEUE_KEY   = 'pos:scan_queue:default';
    public const LOCK_KEY    = 'pos:scan_queue_lock:default';
    public const MAX_ITEMS   = 50;
    public const TTL_SECONDS = 300;

    public static function push(string $code): int
    {
        $code = trim($code);
        if ($code === '') {
            return 0;
        }

        $lock = Cache::lock(self::LOCK_KEY, 5);

        return $lock->block(3, static function () use ($code): int {
            $queue = Cache::get(self::QUEUE_KEY, []);
            if (!is_array($queue)) {
                $queue = [];
            }

            $queue[] = [
                'code' => $code,
                'at'   => now()->toIso8601String(),
            ];

            if (count($queue) > self::MAX_ITEMS) {
                $queue = array_slice($queue, -self::MAX_ITEMS);
            }

            Cache::put(self::QUEUE_KEY, array_values($queue), self::TTL_SECONDS);

            return count($queue);
        });
    }

    /**
     * Lấy toàn bộ mã đang chờ và làm rỗng hàng đợi nguyên tử.
     *
     * @return array<int, array{code: string, at: string}>
     */
    public static function pullAll(): array
    {
        $lock = Cache::lock(self::LOCK_KEY, 5);

        return $lock->block(3, static function (): array {
            $queue = Cache::get(self::QUEUE_KEY, []);
            Cache::forget(self::QUEUE_KEY);

            return is_array($queue) ? array_values($queue) : [];
        });
    }

    public static function clear(): void
    {
        $lock = Cache::lock(self::LOCK_KEY, 5);

        $lock->block(3, static function (): void {
            Cache::forget(self::QUEUE_KEY);
        });
    }
}
