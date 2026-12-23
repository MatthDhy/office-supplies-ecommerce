<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PosOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'payment_method'      => ['required', Rule::in(['cash', 'sepay'])],
            'coupon_code'         => ['nullable', 'string', 'max:50'],
            'items'               => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id'  => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity'    => ['required', 'integer', 'min:1', 'max:999'],
            'customer_name'       => ['nullable', 'string', 'max:100'],
            'customer_phone'      => ['nullable', 'string', 'max:20'],
            'note'                => ['nullable', 'string', 'max:500'],
        ];
    }

    /** Gộp trùng product_id thành mảng [product_id => tổng số lượng]. */
    public function itemsMap(): array
    {
        $map = [];
        foreach ($this->validated('items') as $row) {
            $id  = (int) $row['product_id'];
            $qty = (int) $row['quantity'];
            $map[$id] = ($map[$id] ?? 0) + $qty;
        }

        return $map;
    }

    public function messages(): array
    {
        return [
            'payment_method.required'    => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in'          => 'Phương thức thanh toán tại quầy không hợp lệ.',
            'coupon_code.max'            => 'Mã giảm giá tối đa 50 ký tự.',
            'items.required'             => 'Giỏ tính tiền đang trống.',
            'items.min'                  => 'Vui lòng thêm ít nhất 1 sản phẩm.',
            'items.max'                  => 'Mỗi đơn tại quầy tối đa 100 dòng sản phẩm.',
            'items.*.product_id.exists'  => 'Có sản phẩm không tồn tại trong hệ thống.',
            'items.*.quantity.required'  => 'Thiếu số lượng sản phẩm.',
            'items.*.quantity.integer'   => 'Số lượng phải là số nguyên.',
            'items.*.quantity.min'       => 'Số lượng mỗi dòng tối thiểu là 1.',
            'items.*.quantity.max'       => 'Số lượng mỗi dòng tối đa 999.',
            'customer_name.max'          => 'Tên khách hàng tối đa 100 ký tự.',
            'customer_phone.max'         => 'Số điện thoại tối đa 20 ký tự.',
            'note.max'                   => 'Ghi chú tối đa 500 ký tự.',
        ];
    }
}
