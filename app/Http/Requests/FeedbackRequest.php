<?php

namespace App\Http\Requests;

use App\Models\Feedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawPage = is_string($this->page_url) ? trim($this->page_url) : null;
        $path    = null;

        if ($rawPage !== null && $rawPage !== '') {
            $parsed = parse_url($rawPage, PHP_URL_PATH);
            if (is_string($parsed) && $parsed !== '') {
                $path = mb_substr($parsed, 0, 255);
            }
        }

        $this->merge([
            'type'           => is_string($this->type) ? trim($this->type) : $this->type,
            'name'           => is_string($this->name) ? trim($this->name) : $this->name,
            'phone'          => is_string($this->phone) ? preg_replace('/\s+/', '', $this->phone) : $this->phone,
            'email'          => is_string($this->email) && trim($this->email) !== '' ? trim($this->email) : null,
            'product_wanted' => is_string($this->product_wanted) && trim($this->product_wanted) !== '' ? trim($this->product_wanted) : null,
            'message'        => is_string($this->message) ? trim($this->message) : $this->message,
            'page_url'       => $path,
        ]);
    }

    public function rules(): array
    {
        return [
            'type'           => ['required', Rule::in(array_keys(Feedback::TYPES))],
            'name'           => ['required', 'string', 'max:100'],
            'phone'          => ['required', 'regex:/^(0|\+84)[0-9]{9}$/'],
            'email'          => ['nullable', 'email', 'max:150'],
            'product_wanted' => ['nullable', 'string', 'max:200'],
            'message'        => ['required', 'string', 'min:10', 'max:1000'],
            'consent'        => ['accepted'],
            'page_url'       => ['nullable', 'string', 'max:255'],
            'website'        => ['nullable', 'string', 'max:500'],
        ];
    }

    public function payload(): array
    {
        $data = $this->validated();

        return [
            'type'           => $data['type'],
            'name'           => $data['name'],
            'phone'          => $data['phone'],
            'email'          => $data['email'] ?? null,
            'product_wanted' => $data['type'] === Feedback::TYPE_PRODUCT ? ($data['product_wanted'] ?? null) : null,
            'message'        => $data['message'],
            'page_url'       => $data['page_url'] ?? null,
        ];
    }

    public function messages(): array
    {
        return [
            'type.required'      => 'Vui lòng chọn loại yêu cầu.',
            'type.in'            => 'Loại yêu cầu không hợp lệ.',
            'name.required'      => 'Vui lòng nhập họ tên.',
            'name.max'           => 'Họ tên tối đa 100 ký tự.',
            'phone.required'     => 'Vui lòng nhập số điện thoại.',
            'phone.regex'        => 'Số điện thoại không hợp lệ (vd: 0901234567).',
            'email.email'        => 'Email không đúng định dạng.',
            'email.max'          => 'Email tối đa 150 ký tự.',
            'product_wanted.max' => 'Tên sản phẩm mong muốn tối đa 200 ký tự.',
            'message.required'   => 'Vui lòng nhập nội dung góp ý hoặc cần tư vấn.',
            'message.min'        => 'Nội dung tối thiểu 10 ký tự.',
            'message.max'        => 'Nội dung tối đa 1000 ký tự.',
            'consent.accepted'   => 'Vui lòng đồng ý để cửa hàng liên hệ lại với bạn.',
        ];
    }
}
