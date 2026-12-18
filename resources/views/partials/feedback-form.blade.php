@php
    $user          = auth()->user();
    $formId        = $formId ?? 'widgetFeedbackForm';
    $compact       = $compact ?? false;
    $selectedType  = old('type', \App\Models\Feedback::TYPE_ADVICE);
    $showProduct   = $selectedType === \App\Models\Feedback::TYPE_PRODUCT;
    $defaultName   = old('name', $user?->full_name ?? '');
    $defaultPhone  = old('phone', $user?->phone ?? '');
    $defaultEmail  = old('email', $user?->email ?? '');
    $defaultPath   = '/' . ltrim(request()->path(), '/');
@endphp

<form id="{{ $formId }}" class="pc-fb-form js-feedback-form" action="{{ route('feedback.store') }}" method="POST" novalidate>
    @csrf
    <input type="hidden" name="page_url" class="js-fb-page-url" value="{{ old('page_url', $defaultPath) }}">

    {{-- Trường honeypot ẩn: người dùng thật không thấy, bot tự điền sẽ bị bỏ qua êm --}}
    <div class="pc-fb-hp" aria-hidden="true">
        <label for="{{ $formId }}_website">Website</label>
        <input id="{{ $formId }}_website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
    </div>

    <div class="pc-fb-field">
        <label class="pc-fb-label" for="{{ $formId }}_type">Loại yêu cầu <span class="text-danger">*</span></label>
        <select id="{{ $formId }}_type" name="type" class="form-select pc-fb-input js-fb-type @error('type') is-invalid @enderror" required>
            @foreach (\App\Models\Feedback::TYPES as $val => $label)
                <option value="{{ $val }}" @selected($selectedType === $val)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="invalid-feedback js-fb-error" data-field="type">@error('type'){{ $message }}@enderror</div>
    </div>

    <div class="pc-fb-row">
        <div class="pc-fb-field">
            <label class="pc-fb-label" for="{{ $formId }}_name">Họ tên <span class="text-danger">*</span></label>
            <input id="{{ $formId }}_name" type="text" name="name" maxlength="100" value="{{ $defaultName }}"
                   class="form-control pc-fb-input @error('name') is-invalid @enderror" placeholder="Nguyễn Văn A" required>
            <div class="invalid-feedback js-fb-error" data-field="name">@error('name'){{ $message }}@enderror</div>
        </div>

        <div class="pc-fb-field">
            <label class="pc-fb-label" for="{{ $formId }}_phone">Số điện thoại <span class="text-danger">*</span></label>
            <input id="{{ $formId }}_phone" type="tel" name="phone" maxlength="20" value="{{ $defaultPhone }}"
                   class="form-control pc-fb-input @error('phone') is-invalid @enderror" placeholder="0901234567" required>
            <div class="invalid-feedback js-fb-error" data-field="phone">@error('phone'){{ $message }}@enderror</div>
        </div>
    </div>

    <div class="pc-fb-field">
        <label class="pc-fb-label" for="{{ $formId }}_email">Email (không bắt buộc)</label>
        <input id="{{ $formId }}_email" type="email" name="email" maxlength="150" value="{{ $defaultEmail }}"
               class="form-control pc-fb-input @error('email') is-invalid @enderror" placeholder="ban@example.com">
        <div class="invalid-feedback js-fb-error" data-field="email">@error('email'){{ $message }}@enderror</div>
    </div>

    <div class="pc-fb-field js-fb-product-wrap {{ $showProduct ? '' : 'd-none' }}">
        <label class="pc-fb-label" for="{{ $formId }}_product">Tên sản phẩm mong muốn</label>
        <input id="{{ $formId }}_product" type="text" name="product_wanted" maxlength="200" value="{{ old('product_wanted') }}"
               class="form-control pc-fb-input @error('product_wanted') is-invalid @enderror"
               placeholder="Ví dụ: Bút gel Muji 0.38mm, sổ dot grid A5...">
        <div class="invalid-feedback js-fb-error" data-field="product_wanted">@error('product_wanted'){{ $message }}@enderror</div>
    </div>

    <div class="pc-fb-field">
        <label class="pc-fb-label" for="{{ $formId }}_message">Nội dung <span class="text-danger">*</span></label>
        <textarea id="{{ $formId }}_message" name="message" rows="{{ $compact ? 3 : 4 }}" maxlength="1000"
                  class="form-control pc-fb-input @error('message') is-invalid @enderror"
                  placeholder="Chia sẻ trải nghiệm, câu hỏi tư vấn hoặc sản phẩm bạn muốn shop nhập thêm (10–1000 ký tự)..." required>{{ old('message') }}</textarea>
        <div class="invalid-feedback js-fb-error" data-field="message">@error('message'){{ $message }}@enderror</div>
    </div>

    <div class="form-check pc-fb-consent">
        <input id="{{ $formId }}_consent" type="checkbox" name="consent" value="1"
               class="form-check-input @error('consent') is-invalid @enderror" @checked(old('consent')) required>
        <label class="form-check-label" for="{{ $formId }}_consent">
            Tôi đồng ý để cửa hàng liên hệ lại qua số điện thoại/email trên
        </label>
        <div class="invalid-feedback js-fb-error" data-field="consent">@error('consent'){{ $message }}@enderror</div>
    </div>

    <button type="submit" class="pc-btn pc-btn--primary w-100 js-fb-submit">
        <i class="bi bi-send" aria-hidden="true"></i>
        <span>Gửi yêu cầu</span>
    </button>
</form>
