<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentEvent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Trang theo dõi log webhook SePay (đối soát tiền lệch, chuyển 2 lần, tiền về sau khi hủy, sai nội dung).
 */
class PaymentEventController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q'              => ['nullable', 'string', 'max:100'],
            'status'         => ['nullable', Rule::in(array_keys(PaymentEvent::STATUS_LABELS))],
            'only_anomalies' => ['nullable', 'boolean'],
        ]);

        $like = !empty($filters['q']) ? '%' . addcslashes(trim($filters['q']), '%_\\') . '%' : null;

        $events = PaymentEvent::with('order:id,order_code,status,payment_status,total_amount')
            ->when($like, fn ($q) => $q->where(fn ($w) => $w
                ->where('order_code', 'like', $like)
                ->orWhere('sepay_id', 'like', $like)
                ->orWhere('transaction_id', 'like', $like)
                ->orWhere('content', 'like', $like)))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when(!empty($filters['only_anomalies']), fn ($q) => $q->anomalies())
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.payment-events.index', [
            'events'       => $events,
            'filters'      => $filters,
            'statuses'     => PaymentEvent::STATUS_LABELS,
            'anomalyCount' => PaymentEvent::anomalies()->count(),
        ]);
    }
}
