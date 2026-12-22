/**
 * Widget nổi (Ưu đãi + Góp ý & tư vấn + Lên đầu trang), Live Search & tiện ích header/footer.
 */
(function () {
    'use strict';

    const $doc = $(document);
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1) Tự đóng Offcanvas Drawer khi người dùng bấm vào liên kết điều hướng bên trong
    $doc.on('click', '#siteDrawer a[href]', function () {
        const drawerEl = document.getElementById('siteDrawer');
        if (!drawerEl || typeof bootstrap === 'undefined') return;
        const instance = bootstrap.Offcanvas.getInstance(drawerEl);
        if (instance) instance.hide();
    });

    // 1b) Thanh tìm kiếm trên header: tự focus khi mở, bấm Esc khi dropdown đang đóng thì thu gọn
    const headerSearchEl = document.getElementById('headerSearchBar');
    if (headerSearchEl) {
        headerSearchEl.addEventListener('shown.bs.collapse', function () {
            const input = headerSearchEl.querySelector('input[name="q"]');
            if (input) input.focus();
        });
    }

    // 1c) Nút mạng xã hội chưa cấu hình URL ở footer: báo nhẹ thay vì mở tab trắng
    $doc.on('click', '.js-social-soon', function () {
        const name = String($(this).data('social-name') || 'Kênh liên hệ');
        if (typeof window.toast === 'function') {
            window.toast(name + ' đang được cập nhật.', 'secondary');
        }
    });

    // 1d) Live Search kiểu Google autocomplete — chỉ gợi ý chữ gọn nhẹ, KHÔNG nhấp nháy loading
    function appendSuggestedText(targetEl, text, query) {
        const str = String(text || '');
        const q = String(query || '').trim();
        if (!q) {
            targetEl.appendChild(document.createTextNode(str));
            return;
        }
        const lowerStr = str.toLowerCase();
        const lowerQ = q.toLowerCase();
        let pos = 0;
        let idx = lowerStr.indexOf(lowerQ, pos);

        while (idx !== -1) {
            if (idx > pos) {
                targetEl.appendChild(document.createTextNode(str.slice(pos, idx)));
            }
            const strong = document.createElement('strong');
            strong.className = 'pc-live-search__match';
            strong.textContent = str.slice(idx, idx + q.length);
            targetEl.appendChild(strong);
            pos = idx + q.length;
            idx = lowerStr.indexOf(lowerQ, pos);
        }
        if (pos < str.length) {
            targetEl.appendChild(document.createTextNode(str.slice(pos)));
        }
    }

    $('[data-live-search]').each(function () {
        const $rootEl = $(this);
        const $input = $rootEl.find('input[name="q"]').first();
        const $panel = $rootEl.find('.pc-live-search__panel').first();
        const suggestUrl = $rootEl.data('suggest-url');
        const scope = $rootEl.data('scope') || 'global';
        const filterFormSel = $rootEl.data('filter-form');
        const $filterForm = filterFormSel ? $(filterFormSel) : $();

        if (!$input.length || !$panel.length || !suggestUrl) return;

        const cache = new Map();
        let timer = null;
        let xhr = null;
        let activeIdx = -1;

        function getScopeParams() {
            if (scope !== 'catalog' || !$filterForm.length) {
                return { category: '', brand: '' };
            }
            return {
                category: $.trim($filterForm.find('[name="category"]').val() || ''),
                brand: $.trim($filterForm.find('[name="brand"]').val() || ''),
            };
        }

        function isOpen() {
            return !$panel.prop('hidden');
        }

        function closePanel() {
            $panel.prop('hidden', true).empty();
            $input.attr('aria-expanded', 'false').removeAttr('aria-activedescendant');
            activeIdx = -1;
        }

        function openPanel() {
            $panel.prop('hidden', false);
            $input.attr('aria-expanded', 'true');
        }

        function getNavigableItems() {
            return $panel.find('[data-ls-option]');
        }

        function setActive(index) {
            const $items = getNavigableItems();
            $items.removeClass('is-active').attr('aria-selected', 'false');
            if (!$items.length || index < 0) {
                activeIdx = -1;
                $input.removeAttr('aria-activedescendant');
                return;
            }
            activeIdx = ((index % $items.length) + $items.length) % $items.length;
            const $el = $items.eq(activeIdx).addClass('is-active').attr('aria-selected', 'true');
            const id = $el.attr('id');
            if (id) $input.attr('aria-activedescendant', id);
            $el[0].scrollIntoView({ block: 'nearest' });
        }

        function applySuggestion(name) {
            $input.val(name);
            closePanel();
            if (scope === 'catalog' && $filterForm.length) {
                $filterForm.trigger('pc:catalog-apply');
            } else {
                const form = $input.closest('form')[0];
                if (form) form.submit();
            }
        }

        function renderResults(data, q) {
            const items = Array.isArray(data?.items) ? data.items : [];
            const total = Number(data?.total || 0);
            const globalTotal = Number(data?.global_total || total);
            const filtered = Boolean(data?.filtered);
            const baseId = ($panel.attr('id') || 'ls') + '-opt-';

            const showGlobalFallback = scope === 'catalog' && filtered && (
                (items.length === 0 && globalTotal > 0) ||
                (items.length > 0 && globalTotal > total)
            );

            // Không có gợi ý phù hợp -> đóng gọn như Google, không nhấp nháy thông báo lỗi giữa lúc đang gõ
            if (!items.length && !showGlobalFallback) {
                closePanel();
                return;
            }

            const $list = $('<div class="pc-live-search__list"></div>');

            items.forEach((item, idx) => {
                const $row = $('<button type="button" class="pc-live-search__item" role="option" aria-selected="false" data-ls-option></button>')
                    .attr('id', baseId + idx);

                const $icon = $('<i class="bi bi-search pc-live-search__icon" aria-hidden="true"></i>');
                const $text = $('<span class="pc-live-search__text"></span>');
                appendSuggestedText($text[0], item.name, q);

                $row.append($icon, $text);
                if (item.category_name) {
                    $row.append($('<span class="pc-live-search__hint"></span>').text(item.category_name));
                }

                $row.on('click', function () {
                    applySuggestion(item.name);
                });

                $list.append($row);
            });

            if (showGlobalFallback) {
                if (items.length > 0) {
                    $list.append('<hr class="pc-live-search__divider">');
                }
                const $globalRow = $('<button type="button" class="pc-live-search__item" role="option" aria-selected="false" data-ls-option></button>')
                    .attr('id', baseId + 'global');
                const $icon = $('<i class="bi bi-search pc-live-search__icon" aria-hidden="true"></i>');
                const $text = $('<span class="pc-live-search__text"></span>')
                    .text(`Tìm "${q}" trên toàn bộ cửa hàng`);
                const $hint = $('<span class="pc-live-search__hint"></span>').text(globalTotal + ' SP');

                $globalRow.append($icon, $text, $hint).on('click', function () {
                    closePanel();
                    $filterForm.trigger('pc:catalog-search-all');
                });
                $list.append($globalRow);
            }

            // Thay nội dung 1 lần duy nhất khi có dữ liệu mới -> triệt tiêu nhấp nháy
            $panel.empty().append($list);
            activeIdx = -1;
            openPanel();
        }

        function fetchSuggestions() {
            const q = $.trim($input.val() || '');
            if (q === '') {
                if (xhr) xhr.abort();
                closePanel();
                return;
            }

            const params = getScopeParams();
            const cacheKey = [scope, params.category, params.brand, q.toLowerCase()].join('|');
            if (cache.has(cacheKey)) {
                renderResults(cache.get(cacheKey), q);
                return;
            }

            if (xhr) xhr.abort();

            const queryObj = { q };
            if (params.category) queryObj.category = params.category;
            if (params.brand) queryObj.brand = params.brand;

            const req = xhr = $.ajax({ url: suggestUrl, method: 'GET', data: queryObj, dataType: 'json' })
                .done((res) => {
                    const data = res?.data || { items: [], total: 0, global_total: 0, filtered: false };
                    cache.set(cacheKey, data);
                    renderResults(data, q);
                })
                .always(() => {
                    if (req === xhr) xhr = null;
                });
        }

        $input.on('input', function () {
            clearTimeout(timer);
            const q = $.trim($input.val() || '');
            if (q === '') {
                if (xhr) xhr.abort();
                closePanel();
                return;
            }
            timer = setTimeout(fetchSuggestions, 200);
        });

        $input.on('keydown', function (e) {
            if (e.key === 'ArrowDown' && isOpen()) {
                e.preventDefault();
                setActive(activeIdx + 1);
            } else if (e.key === 'ArrowUp' && isOpen()) {
                e.preventDefault();
                setActive(activeIdx - 1);
            } else if (e.key === 'Enter' && isOpen() && activeIdx >= 0) {
                const $el = getNavigableItems().eq(activeIdx);
                if ($el.length) {
                    e.preventDefault();
                    $el.trigger('click');
                }
            } else if (e.key === 'Escape') {
                if (isOpen()) {
                    e.preventDefault();
                    e.stopPropagation();
                    closePanel();
                } else if (scope === 'global' && headerSearchEl && typeof bootstrap !== 'undefined') {
                    const instance = bootstrap.Collapse.getInstance(headerSearchEl);
                    if (instance) instance.hide();
                }
            }
        });

        $input.closest('form').on('submit', function () {
            closePanel();
        });

        $doc.on('click', function (e) {
            if (isOpen() && $(e.target).closest($rootEl).length === 0) {
                closePanel();
            }
        });
    });

    // 1e) Nút "Lên đầu trang"
    const $backTop = $('#pcBackToTop');
    if ($backTop.length) {
        const updateBackTop = () => {
            $backTop.prop('hidden', window.scrollY < 450);
        };
        window.addEventListener('scroll', updateBackTop, { passive: true });
        updateBackTop();
        $backTop.on('click', function () {
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        });
    }

    // 2) Quản lý 2 panel nổi góc phải dưới
    const $root = $('.pc-widgets');
    if ($root.length) {
        let activePanelId = null;
        let lastTriggerEl = null;
        let couponsLoaded = false;
        let couponsLoading = false;

        const getPanel = (id) => $('#' + id);
        const getToggle = (id) => $(`[data-widget-toggle="${id}"]`);

        function closePanel(restoreFocus = false) {
            if (!activePanelId) return;
            const id = activePanelId;
            getPanel(id).attr('hidden', true);
            getToggle(id).attr('aria-expanded', 'false');
            activePanelId = null;

            if (restoreFocus && lastTriggerEl) {
                lastTriggerEl.focus();
            }
            lastTriggerEl = null;
        }

        function openPanel(id, triggerEl) {
            if (activePanelId && activePanelId !== id) {
                closePanel(false);
            }

            const $panel = getPanel(id);
            if (!$panel.length) return;

            lastTriggerEl = triggerEl || getToggle(id)[0] || null;
            $panel.removeAttr('hidden');
            getToggle(id).attr('aria-expanded', 'true');
            activePanelId = id;

            if (id === 'pcWidgetCoupons' && !couponsLoaded && !couponsLoading) {
                loadCoupons();
            }

            const focusTarget = $panel.find('input:not([type="hidden"]):not([tabindex="-1"]), select, textarea, button[data-widget-close]').first()[0];
            if (focusTarget) {
                setTimeout(() => focusTarget.focus(), 20);
            }
        }

        $doc.on('click', '[data-widget-toggle]', function (e) {
            e.stopPropagation();
            const targetId = $(this).data('widget-toggle');
            if (activePanelId === targetId) {
                closePanel(true);
            } else {
                openPanel(targetId, this);
            }
        });

        $doc.on('click', '[data-widget-close]', function () {
            closePanel(true);
        });

        $doc.on('keydown', function (e) {
            if (e.key === 'Escape' && activePanelId) {
                e.preventDefault();
                closePanel(true);
            }
        });

        $doc.on('click', function (e) {
            if (!activePanelId) return;
            if ($(e.target).closest('.pc-widgets').length === 0) {
                closePanel(false);
            }
        });

        // 3) Tải danh sách mã giảm giá công khai (lần mở đầu tiên)
        function loadCoupons() {
            const url = $root.data('coupons-url');
            const $list = $('#pcCouponList');
            if (!url || !$list.length) return;

            couponsLoading = true;
            $list.html('<div class="pc-widget-state">Đang tải ưu đãi...</div>');

            $.getJSON(url)
                .done((res) => {
                    const items = res?.data?.coupons || [];
                    couponsLoaded = true;
                    renderCoupons($list, items);
                })
                .fail(() => {
                    $list.html(
                        '<div class="pc-widget-state">' +
                        '<p class="mb-2">Không thể tải ưu đãi lúc này.</p>' +
                        '<button type="button" class="pc-coupon-copy js-retry-coupons">Thử lại</button>' +
                        '</div>'
                    );
                })
                .always(() => {
                    couponsLoading = false;
                });
        }

        $doc.on('click', '.js-retry-coupons', function () {
            couponsLoaded = false;
            loadCoupons();
        });

        function renderCoupons($list, items) {
            $list.empty();
            if (!items.length) {
                $list.html('<div class="pc-widget-state">Hiện chưa có ưu đãi.</div>');
                return;
            }

            const onCheckout = $('#co-coupon-input').length > 0 && $('#btn-apply-coupon').length > 0;

            items.forEach((c) => {
                const $card = $('<article class="pc-coupon-item"></article>');
                if (c.exhausted_by_user) {
                    $card.addClass('is-exhausted');
                }

                const $top = $('<div class="pc-coupon-item__top"></div>');
                const $code = $('<span class="pc-coupon-item__code"></span>').text(c.code);
                const $actionBtn = (onCheckout && !c.exhausted_by_user)
                    ? $('<button type="button" class="pc-coupon-copy">Áp dụng ngay</button>').attr('data-apply-code', c.code)
                    : $('<button type="button" class="pc-coupon-copy">Sao chép mã</button>').attr('data-copy-code', c.code);
                $top.append($code, $actionBtn);

                const $desc = $('<p class="pc-coupon-item__desc"></p>').text(c.description);

                const $meta = $('<div class="pc-coupon-item__meta"></div>');
                $meta.append($('<span></span>').text(c.expires_label || ''));
                if (c.exhausted_by_user) {
                    $meta.append($('<span class="fw-semibold text-danger"></span>').text('Bạn đã dùng hết lượt'));
                }

                $card.append($top, $desc, $meta);
                $list.append($card);
            });
        }

        // 4a) Ở trang Thanh toán: bấm "Áp dụng ngay" sẽ điền & kích hoạt áp mã trực tiếp
        $doc.on('click', '[data-apply-code]', function () {
            const code = String($(this).data('apply-code') || '').trim().toUpperCase();
            if (!code) return;
            const $input = $('#co-coupon-input');
            const $applyBtn = $('#btn-apply-coupon');
            if ($input.length && $applyBtn.length) {
                $input.val(code);
                closePanel(false);
                $applyBtn.trigger('click');
            }
        });

        // 4) Sao chép mã (Clipboard API + fallback execCommand)
        $doc.on('click', '[data-copy-code]', function () {
            const code = String($(this).data('copy-code') || '');
            if (!code) return;

            const notifyOk = () => {
                if (typeof window.toast === 'function') {
                    window.toast('Đã sao chép mã ' + code, 'success');
                }
            };
            const notifyFail = () => {
                if (typeof window.toast === 'function') {
                    window.toast('Không thể tự động sao chép, vui lòng chép mã: ' + code, 'danger');
                }
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(code).then(notifyOk).catch(() => {
                    fallbackCopy(code) ? notifyOk() : notifyFail();
                });
            } else {
                fallbackCopy(code) ? notifyOk() : notifyFail();
            }
        });

        function fallbackCopy(text) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            let copied = false;
            try {
                copied = document.execCommand('copy');
            } catch (_) {
                copied = false;
            }
            document.body.removeChild(ta);
            return copied;
        }
    }

    // 5) Form Góp ý & tư vấn (dùng chung cho Panel nổi và trang /feedback)
    function syncProductWantedField($form) {
        const isProductRequest = $form.find('.js-fb-type').val() === 'product_request';
        const $wrap = $form.find('.js-fb-product-wrap');
        $wrap.toggleClass('d-none', !isProductRequest);
        if (!isProductRequest) {
            $wrap.find('input').val('');
        }
    }

    $('.js-feedback-form').each(function () {
        const $form = $(this);
        $form.find('.js-fb-page-url').val(window.location.pathname.slice(0, 255));
        syncProductWantedField($form);
    });

    $doc.on('change', '.js-fb-type', function () {
        syncProductWantedField($(this).closest('.js-feedback-form'));
    });

    function clearFormErrors($form) {
        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.js-fb-error').text('');
    }

    $doc.on('submit', '.js-feedback-form', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('.js-fb-submit').prop('disabled', true);
        clearFormErrors($form);

        $form.find('.js-fb-page-url').val(window.location.pathname.slice(0, 255));

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
        })
            .done((res) => {
                if (typeof window.toast === 'function') {
                    window.toast(res?.message || 'Đã gửi góp ý thành công!', 'success');
                }
                $form[0].reset();
                $form.find('.js-fb-page-url').val(window.location.pathname.slice(0, 255));
                syncProductWantedField($form);

                const $panel = $form.closest('.pc-widget-panel');
                if ($panel.length) {
                    $panel.attr('hidden', true);
                    $(`[data-widget-toggle="${$panel.attr('id')}"]`).attr('aria-expanded', 'false');
                }
            })
            .fail((xhr) => {
                const errors = xhr.responseJSON?.errors;
                if (xhr.status === 422 && errors) {
                    Object.keys(errors).forEach((field) => {
                        const msg = errors[field]?.[0] || '';
                        const $input = $form.find(`[name="${field}"]`);
                        $input.addClass('is-invalid');
                        $form.find(`.js-fb-error[data-field="${field}"]`).text(msg);
                    });
                    return;
                }

                const msg = xhr.status === 429
                    ? 'Bạn gửi quá nhanh, vui lòng thử lại sau ít phút.'
                    : (xhr.responseJSON?.message || 'Có lỗi xảy ra, vui lòng thử lại.');
                if (typeof window.toast === 'function') {
                    window.toast(msg, 'danger');
                }
            })
            .always(() => {
                $btn.prop('disabled', false);
            });
    });
})();
