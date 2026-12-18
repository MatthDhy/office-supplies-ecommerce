<?php

namespace App\Http\Requests\Admin;

use App\Models\Feedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeedbackUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'admin_note' => is_string($this->admin_note) && trim($this->admin_note) !== ''
                ? trim($this->admin_note)
                : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'status'     => ['required', Rule::in(array_keys(Feedback::STATUSES))],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Vui lòng chọn trạng thái xử lý.',
            'status.in'       => 'Trạng thái xử lý không hợp lệ.',
            'admin_note.max'  => 'Ghi chú nội bộ tối đa 2000 ký tự.',
        ];
    }
}
