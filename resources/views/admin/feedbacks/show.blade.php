@extends('layouts.admin')
@section('title', 'Góp ý #' . $feedback->id)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Góp ý #{{ $feedback->id }}</h1>
    <a href="{{ route('admin.feedbacks.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Danh sách
    </a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Nội dung khách gửi</span>
                <span class="badge {{ $feedback->status_badge }}">{{ $feedback->status_label }}</span>
            </div>
            <div class="card-body">
                <dl class="row mb-3">
                    <dt class="col-sm-4 fw-normal text-muted">Loại yêu cầu</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $feedback->type_label }}</dd>

                    <dt class="col-sm-4 fw-normal text-muted">Họ tên</dt>
                    <dd class="col-sm-8">{{ $feedback->name }}</dd>

                    <dt class="col-sm-4 fw-normal text-muted">Số điện thoại</dt>
                    <dd class="col-sm-8"><a href="tel:{{ $feedback->phone }}">{{ $feedback->phone }}</a></dd>

                    <dt class="col-sm-4 fw-normal text-muted">Email</dt>
                    <dd class="col-sm-8">
                        @if ($feedback->email)
                            <a href="mailto:{{ $feedback->email }}">{{ $feedback->email }}</a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </dd>

                    @if ($feedback->product_wanted)
                        <dt class="col-sm-4 fw-normal text-muted">Sản phẩm mong muốn</dt>
                        <dd class="col-sm-8 fw-semibold text-primary">{{ $feedback->product_wanted }}</dd>
                    @endif

                    <dt class="col-sm-4 fw-normal text-muted">Tài khoản liên kết</dt>
                    <dd class="col-sm-8">
                        @if ($feedback->user)
                            <a href="{{ route('admin.users.show', $feedback->user) }}">{{ $feedback->user->full_name }} ({{ $feedback->user->email }})</a>
                        @else
                            <span class="text-muted">Khách vãng lai</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4 fw-normal text-muted">Trang gửi</dt>
                    <dd class="col-sm-8 small text-muted">{{ $feedback->page_url ?? '—' }}</dd>

                    <dt class="col-sm-4 fw-normal text-muted">Thời gian gửi</dt>
                    <dd class="col-sm-8 small">{{ $feedback->created_at?->format('d/m/Y H:i:s') }}</dd>
                </dl>

                <div class="border rounded p-3 bg-light">
                    <div class="small text-muted mb-1">Nội dung chi tiết</div>
                    <div class="text-break">{!! nl2br(e($feedback->message)) !!}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Xử lý &amp; ghi chú nội bộ</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.feedbacks.update', $feedback) }}">
                    @csrf
                    @method('PATCH')

                    <div class="mb-3">
                        <label class="form-label" for="fb-status">Trạng thái</label>
                        <select id="fb-status" name="status" class="form-select @error('status') is-invalid @enderror">
                            @foreach (\App\Models\Feedback::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', $feedback->status) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="fb-admin-note">Ghi chú nội bộ</label>
                        <textarea id="fb-admin-note" name="admin_note" rows="4" maxlength="2000"
                                  class="form-control @error('admin_note') is-invalid @enderror"
                                  placeholder="Ghi nhận kết quả liên hệ lại hoặc hướng xử lý...">{{ old('admin_note', $feedback->admin_note) }}</textarea>
                        @error('admin_note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="btn btn-adm-gold">Cập nhật xử lý</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
