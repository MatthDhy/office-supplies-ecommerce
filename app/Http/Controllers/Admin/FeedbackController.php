<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FeedbackUpdateRequest;
use App\Models\Feedback;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    /** GET /admin/feedbacks?type=&status=&q= */
    public function index(Request $request)
    {
        $filters = [
            'type'   => array_key_exists((string) $request->query('type'), Feedback::TYPES) ? (string) $request->query('type') : '',
            'status' => array_key_exists((string) $request->query('status'), Feedback::STATUSES) ? (string) $request->query('status') : '',
            'q'      => is_string($request->query('q')) ? trim($request->query('q')) : '',
        ];

        $feedbacks = Feedback::query()
            ->with('user:id,full_name,email')
            ->when($filters['type'] !== '', fn ($q) => $q->where('type', $filters['type']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['q'] !== '', function ($q) use ($filters): void {
                $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
                $q->where(fn ($sub) => $sub
                    ->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('message', 'like', $like)
                    ->orWhere('product_wanted', 'like', $like));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.feedbacks.index', compact('feedbacks', 'filters'));
    }

    /** GET /admin/feedbacks/{feedback} */
    public function show(Feedback $feedback)
    {
        $feedback->load('user:id,full_name,email,phone');

        return view('admin.feedbacks.show', compact('feedback'));
    }

    /** PATCH /admin/feedbacks/{feedback} */
    public function update(FeedbackUpdateRequest $request, Feedback $feedback)
    {
        $feedback->update($request->validated());

        return redirect()
            ->route('admin.feedbacks.show', $feedback)
            ->with('success', 'Đã cập nhật trạng thái góp ý.');
    }
}
