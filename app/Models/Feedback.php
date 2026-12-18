<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    protected $table = 'customer_feedbacks';

    public const TYPE_SERVICE = 'service';
    public const TYPE_ADVICE  = 'advice';
    public const TYPE_PRODUCT = 'product_request';
    public const TYPE_OTHER   = 'other';

    public const TYPES = [
        self::TYPE_SERVICE => 'Phản ánh trải nghiệm/chất lượng dịch vụ',
        self::TYPE_ADVICE  => 'Cần tư vấn',
        self::TYPE_PRODUCT => 'Đề xuất nhập sản phẩm (hết hàng/mới ra mắt/trend shop chưa có)',
        self::TYPE_OTHER   => 'Khác',
    ];

    public const STATUS_NEW        = 'new';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_DONE       = 'done';

    public const STATUSES = [
        self::STATUS_NEW        => 'Mới tiếp nhận',
        self::STATUS_PROCESSING => 'Đang xử lý',
        self::STATUS_DONE       => 'Đã xử lý',
    ];

    protected $fillable = [
        'user_id', 'type', 'name', 'phone', 'email',
        'product_wanted', 'message', 'page_url', 'status', 'admin_note',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_NEW        => 'bg-warning text-dark',
            self::STATUS_PROCESSING => 'bg-info text-dark',
            self::STATUS_DONE       => 'bg-success',
            default                 => 'bg-secondary',
        };
    }
}
