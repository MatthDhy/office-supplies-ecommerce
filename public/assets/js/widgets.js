/**
 * Widget nổi (Ưu đãi + Góp ý & tư vấn) & tự đóng drawer #siteDrawer khi bấm link.
 */
(function () {
    'use strict';

    const $doc = $(document);

    // 1) Tự đóng Offcanvas Drawer khi người dùng bấm vào liên kết điều hướng bên trong
    $doc.on('click', '#siteDrawer a[href]', function () {
        const drawerEl = document.getElementById('siteDrawer');
        if (!drawerEl || typeof bootstrap === 'undefined') return;
        const instance = bootstrap.Offcanvas.getInstance(drawerEl);
        if (instance) instance.hide();
    });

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

            items.forEach((c) => {
                const $card = $('<article class="pc-coupon-item"></article>');
                if (c.exhausted_by_user) {
                    $card.addClass('is-exhausted');
                }

                const $top = $('<div class="pc-coupon-item__top"></div>');
                const $code = $('<span class="pc-coupon-item__code"></span>').text(c.code);
                const $copyBtn = $('<button type="button" class="pc-coupon-copy">Sao chép mã</button>')
                    .attr('data-copy-code', c.code);
                $top.append($code, $copyBtn);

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
