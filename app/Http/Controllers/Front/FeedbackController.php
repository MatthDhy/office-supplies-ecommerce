<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Requests\FeedbackRequest;
use App\Http\Traits\ApiResponse;
use App\Models\Feedback;

class FeedbackController extends Controller
{
    use ApiResponse;

    /** GET /feedback (trang dự phòng không cần JS) */
    public function create()
    {
        return view('front.feedback');
    }

    /** POST /feedback */
    public function store(FeedbackRequest $request)
    {
        $successMessage = 'Cảm ơn bạn đã gửi góp ý! Paper Club sẽ liên hệ lại sớm nhất.';

        // Honeypot ẩn: bot điền vào thì trả thành công giả nhưng không lưu DB
        if (is_string($request->input('website')) && trim($request->input('website')) !== '') {
            return $request->expectsJson()
                ? $this->success(null, $successMessage)
                : redirect()->route('feedback.create')->with('success', $successMessage);
        }

        $feedback = Feedback::create(array_merge($request->payload(), [
            'user_id' => $request->user()?->id,
            'status'  => Feedback::STATUS_NEW,
        ]));

        return $request->expectsJson()
            ? $this->success(['id' => $feedback->id], $successMessage)
            : redirect()->route('feedback.create')->with('success', $successMessage);
    }
}
