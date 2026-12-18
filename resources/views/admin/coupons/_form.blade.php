@php $c = $coupon ?? null; @endphp
<form method="POST" action="{{ $c ? route('admin.coupons.update', $c) : route('admin.coupons.store') }}"
      class="card card-body border-0 shadow-sm" style="max-width:860px">
    @csrf
    @if ($c) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Mã giảm giá <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="text" id="coupon-code-input" name="code" maxlength="50" value="{{ old('code', $c?->code) }}" class="form-control text-uppercase @error('code') is-invalid @enderror">
                <button type="button" class="btn btn-outline-dark" id="btn-gen-coupon">Sinh mã</button>
            </div>
            <div class="form-text">Chỉ gồm chữ, số, gạch ngang và gạch dưới. Tự chuyển thành chữ in hoa.</div>
            @error('code') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-3">
            <label class="form-label">Loại <span class="text-danger">*</span></label>
            <select name="type" class="form-select @error('type') is-invalid @enderror">
                <option value="percent" @selected(old('type', $c?->type ?? 'percent') === 'percent')>Phần trăm (%)</option>
                <option value="fixed" @selected(old('type', $c?->type ?? 'percent') === 'fixed')>Số tiền cố định (₫)</option>
            </select>
            @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-3">
            <label class="form-label">Mức giảm <span class="text-danger">*</span></label>
            <input type="number" name="value" min="1" step="1" value="{{ old('value', $c?->value) }}" class="form-control @error('value') is-invalid @enderror">
            <div class="form-text">Loại phần trăm: tối đa 100.</div>
            @error('value') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label">Đơn tối thiểu (₫)</label>
            <input type="number" name="minimum_order_amount" min="0" step="1" value="{{ old('minimum_order_amount', $c?->minimum_order_amount ?? 0) }}" class="form-control @error('minimum_order_amount') is-invalid @enderror">
            @error('minimum_order_amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label class="form-label">Giảm tối đa (₫)</label>
            <input type="number" name="max_discount_amount" min="1" step="1" value="{{ old('max_discount_amount', $c?->max_discount_amount) }}" class="form-control @error('max_discount_amount') is-invalid @enderror">
            <div class="form-text">Chỉ áp dụng cho loại phần trăm.</div>
            @error('max_discount_amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label">Tổng số lượt dùng</label>
            <input type="number" name="max_uses" min="1" step="1" value="{{ old('max_uses', $c?->max_uses) }}" class="form-control @error('max_uses') is-invalid @enderror">
            <div class="form-text">Để trống = không giới hạn.</div>
            @error('max_uses') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label class="form-label">Số lượt tối đa mỗi người</label>
            <input type="number" name="per_user_limit" min="0" step="1" value="{{ old('per_user_limit', $c?->per_user_limit ?? 1) }}" class="form-control @error('per_user_limit') is-invalid @enderror">
            <div class="form-text">0 = không giới hạn mỗi người.</div>
            @error('per_user_limit') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label">Bắt đầu</label>
            <input type="datetime-local" name="starts_at" value="{{ old('starts_at', optional($c?->starts_at)->format('Y-m-d\TH:i')) }}" class="form-control @error('starts_at') is-invalid @enderror">
            @error('starts_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label class="form-label">Kết thúc</label>
            <input type="datetime-local" name="expires_at" value="{{ old('expires_at', optional($c?->expires_at)->format('Y-m-d\TH:i')) }}" class="form-control @error('expires_at') is-invalid @enderror">
            <div class="form-text">Phải sau thời điểm bắt đầu.</div>
            @error('expires_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label">Trạng thái</label>
            <select name="status" class="form-select @error('status') is-invalid @enderror">
                <option value="active" @selected(old('status', $c?->status ?? 'active') === 'active')>Hoạt động</option>
                <option value="inactive" @selected(old('status', $c?->status ?? 'active') === 'inactive')>Tạm tắt</option>
            </select>
            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6 d-flex flex-column justify-content-end gap-2">
            <div class="form-check">
                <input type="checkbox" id="coupon-is-public" name="is_public" value="1"
                       class="form-check-input @error('is_public') is-invalid @enderror"
                       @checked((bool) old('is_public', $c?->is_public ?? true))>
                <label class="form-check-label" for="coupon-is-public">
                    Hiển thị công khai trên website
                </label>
                <div class="form-text mt-0">Tắt mục này nếu đây là mã nội bộ / gửi riêng cho khách VIP.</div>
                @error('is_public') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>
            @if ($c)
                <div class="text-muted small">Đã dùng: <strong>{{ $c->used_count }}</strong> lượt (hệ thống tự cập nhật)</div>
            @endif
        </div>
    </div>

    <div class="mt-4">
        <button class="btn btn-dark">Lưu mã giảm giá</button>
        <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary">Hủy</a>
    </div>
</form>

@push('scripts')
<script>
$('#btn-gen-coupon').on('click', function () {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    let code = 'PC-';
    for (let i = 0; i < 6; i++) {
        code += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    $('#coupon-code-input').val(code).trigger('focus');
});
</script>
@endpush
