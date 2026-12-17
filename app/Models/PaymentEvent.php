<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentEvent extends Model
{
    public const STATUS_PROCESSED       = 'processed';
    public const STATUS_AMOUNT_MISMATCH = 'amount_mismatch';
    public const STATUS_ALREADY_PAID    = 'already_paid';
    public const STATUS_LATE_PAYMENT    = 'late_payment';
    public const STATUS_UNMATCHED       = 'unmatched';
    public const STATUS_IGNORED         = 'ignored';

    public const ANOMALY_STATUSES = [
        self::STATUS_AMOUNT_MISMATCH,
        self::STATUS_ALREADY_PAID,
        self::STATUS_LATE_PAYMENT,
        self::STATUS_UNMATCHED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_PROCESSED       => 'Khớp & đã xác nhận',
        self::STATUS_AMOUNT_MISMATCH => 'Chuyển sai số tiền',
        self::STATUS_ALREADY_PAID    => 'Chuyển trùng lần 2',
        self::STATUS_LATE_PAYMENT    => 'Tiền về sau khi hủy',
        self::STATUS_UNMATCHED       => 'Không khớp mã đơn',
        self::STATUS_IGNORED         => 'Bỏ qua (không phải tiền vào / khác STK)',
    ];

    public const STATUS_BADGES = [
        self::STATUS_PROCESSED       => 'bg-success',
        self::STATUS_AMOUNT_MISMATCH => 'bg-danger',
        self::STATUS_ALREADY_PAID    => 'bg-warning text-dark',
        self::STATUS_LATE_PAYMENT    => 'bg-danger',
        self::STATUS_UNMATCHED       => 'bg-info text-dark',
        self::STATUS_IGNORED         => 'bg-secondary',
    ];

    protected $fillable = [
        'order_id',
        'order_code',
        'sepay_id',
        'transaction_id',
        'transfer_type',
        'amount',
        'expected_amount',
        'account_number',
        'content',
        'status',
        'note',
        'raw_payload',
    ];

    protected $casts = [
        'amount'          => 'integer',
        'expected_amount' => 'integer',
    ];

    public function scopeAnomalies(Builder $q): Builder
    {
        return $q->whereIn('status', self::ANOMALY_STATUSES);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'bg-secondary';
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
