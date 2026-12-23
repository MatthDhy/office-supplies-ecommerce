/**
 * PAPER CLUB POS — JS điều khiển quầy thu ngân tại cửa hàng.
 * Tuân thủ chống XSS: mọi dữ liệu sản phẩm/lỗi đều chèn qua .text().
 */
(function () {
    const $root = $('#pos-app');
    if (!$root.length) return;

    const cfg = {
        lookupUrl:         $root.data('lookup-url'),
        storeUrl:          $root.data('store-url'),
        pullUrl:           $root.data('pull-url'),
        clearUrl:          $root.data('clear-url'),
        simulateUrl:       $root.data('simulate-url'),
        couponUrl:         $root.data('coupon-url'),
        scannerConfigured: Boolean(Number($root.data('scanner-configured'))),
        sepayConfigured:   Boolean(Number($root.data('sepay-configured'))),
    };

    const CART_KEY  = 'pc_pos_cart_v1';
    const SOUND_KEY = 'pc_pos_sound_v1';

    let cart          = loadCart();
    let appliedCoupon = null; // { code, discount, description }
    let method        = 'cash';
    let soundEnabled = localStorage.getItem(SOUND_KEY) !== '0';
    let pollEnabled  = cfg.scannerConfigured;
    let pollTimer    = null;
    let lookupTimer  = null;
    let qrPollTimer  = null;
    let qrCountTimer = null;
    let activeQr     = null;
    let lastPrintUrl = null;
    let isSubmitting = false;

    const $scanInput     = $('#pos-scan-input');
    const $lookupBox     = $('#pos-lookup-dropdown');
    const $cartBody      = $('#pos-cart-body');
    const $cartCount     = $('#pos-cart-items-count');
    const $totalAmount   = $('#pos-total-amount');
    const $tenderInput   = $('#pos-cash-tender');
    const $tenderChips   = $('#pos-tender-chips');
    const $changeBox     = $('#pos-change-box');
    const $changeLabel   = $('#pos-change-label');
    const $changeValue   = $('#pos-change-value');
    const $btnPayCash    = $('#pos-btn-pay-cash');
    const $btnPayQr      = $('#pos-btn-pay-qr');
    const $btnClearCart  = $('#pos-btn-clear-cart');
    const $btnTogglePoll = $('#pos-toggle-poll');
    const $pollLabel     = $('#pos-poll-label');
    const $btnSound      = $('#pos-toggle-sound');

    const qrModalEl   = document.getElementById('posQrModal');
    const qrModal     = qrModalEl ? new bootstrap.Modal(qrModalEl) : null;
    const doneModalEl = document.getElementById('posDoneModal');
    const doneModal   = doneModalEl ? new bootstrap.Modal(doneModalEl) : null;

    /* ---------------- Helpers ---------------- */
    function formatMoney(n) {
        return Math.round(Number(n) || 0).toLocaleString('vi-VN') + '₫';
    }

    function loadCart() {
        try {
            const raw = JSON.parse(localStorage.getItem(CART_KEY) || '[]');
            return Array.isArray(raw) ? raw.filter(i => i && i.id && i.qty > 0) : [];
        } catch (e) {
            return [];
        }
    }

    function saveCart() {
        localStorage.setItem(CART_KEY, JSON.stringify(cart));
    }

    function beep(ok = true) {
        if (!soundEnabled) return;
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        try {
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = ok ? 'sine' : 'sawtooth';
            osc.frequency.value = ok ? 980 : 240;
            gain.gain.value = 0.08;
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + (ok ? 0.09 : 0.22));
        } catch (e) {
            // Trình duyệt có thể chặn autoplay audio trước tương tác đầu tiên
        }
    }

    function cartSubtotal() {
        return cart.reduce((sum, item) => sum + (Number(item.final_price) * Number(item.qty)), 0);
    }

    function cartTotalQty() {
        return cart.reduce((sum, item) => sum + Number(item.qty), 0);
    }

    function cartGrandTotal() {
        const sub  = cartSubtotal();
        const disc = appliedCoupon ? Math.min(sub, Number(appliedCoupon.discount) || 0) : 0;
        return Math.max(0, sub - disc);
    }

    function clearCoupon(silent = true) {
        appliedCoupon = null;
        $('#pos-coupon-code').val('');
        $('#pos-coupon-select').val('');
        $('#pos-btn-clear-coupon').addClass('d-none');
        $('#pos-coupon-msg').addClass('d-none').text('').removeClass('text-success text-danger');
        if (!silent) renderCart();
    }

    function refreshCouponIfNeeded() {
        if (!appliedCoupon) return;
        if (!cart.length) {
            clearCoupon(true);
            return;
        }
        $.ajax({
            url: cfg.couponUrl,
            method: 'POST',
            global: false,
            data: {
                coupon_code: appliedCoupon.code,
                items: cart.map(i => ({ product_id: i.id, quantity: i.qty })),
            },
        }).done(res => {
            if (res?.success && res.data) {
                appliedCoupon = {
                    code: res.data.code,
                    discount: Number(res.data.discount) || 0,
                    description: res.data.description || '',
                };
                $('#pos-coupon-msg')
                    .removeClass('d-none text-danger')
                    .addClass('text-success')
                    .text('Đang áp mã ' + appliedCoupon.code + ': giảm ' + formatMoney(appliedCoupon.discount));
                renderCart();
            }
        }).fail(xhr => {
            const msg = xhr.responseJSON?.message || 'Mã giảm giá không còn đủ điều kiện.';
            clearCoupon(true);
            renderCart();
            toast('Đã gỡ mã giảm giá: ' + msg, 'warning');
        });
    }

    function applyCouponCode(rawCode) {
        const code = String(rawCode || '').trim().toUpperCase();
        if (!code) {
            toast('Vui lòng nhập hoặc chọn mã giảm giá.', 'warning');
            return;
        }
        if (!cart.length) {
            toast('Vui lòng thêm sản phẩm trước khi áp mã.', 'warning');
            return;
        }
        const $btn = $('#pos-btn-apply-coupon').prop('disabled', true);
        $.ajax({
            url: cfg.couponUrl,
            method: 'POST',
            global: false,
            data: {
                coupon_code: code,
                items: cart.map(i => ({ product_id: i.id, quantity: i.qty })),
            },
        }).done(res => {
            appliedCoupon = {
                code: res.data.code,
                discount: Number(res.data.discount) || 0,
                description: res.data.description || '',
            };
            $('#pos-coupon-code').val(appliedCoupon.code);
            $('#pos-btn-clear-coupon').removeClass('d-none');
            $('#pos-coupon-msg')
                .removeClass('d-none text-danger')
                .addClass('text-success')
                .text('Đã áp ' + appliedCoupon.code + ': giảm ' + formatMoney(appliedCoupon.discount));
            renderCart();
            toast(res.message, 'success');
        }).fail(xhr => {
            const msg = xhr.responseJSON?.message || 'Không áp dụng được mã giảm giá.';
            appliedCoupon = null;
            $('#pos-btn-clear-coupon').addClass('d-none');
            $('#pos-coupon-msg').removeClass('d-none text-success').addClass('text-danger').text(msg);
            renderCart();
            toast(msg, 'danger');
        }).always(() => $btn.prop('disabled', false));
    }

    function hasStockOverflow() {
        return cart.some(item => Number(item.qty) > Number(item.stock));
    }

    /* ---------------- Giỏ hàng POS ---------------- */
    function addProduct(product, sourceLabel = '') {
        if (!product || !product.id) return;
        if (Number(product.stock) <= 0) {
            beep(false);
            toast('Sản phẩm "' + product.name + '" đã hết hàng.', 'danger');
            return;
        }

        const existing = cart.find(i => Number(i.id) === Number(product.id));
        if (existing) {
            existing.stock = Number(product.stock);
            existing.final_price = Number(product.final_price);
            if (existing.qty + 1 > existing.stock) {
                beep(false);
                toast('"' + product.name + '" chỉ còn ' + existing.stock + ' trong kho.', 'warning');
                renderCart();
                return;
            }
            existing.qty += 1;
        } else {
            cart.push({
                id: Number(product.id),
                name: String(product.name || ''),
                barcode: product.barcode ? String(product.barcode) : '',
                final_price: Number(product.final_price),
                stock: Number(product.stock),
                image_url: String(product.image_url || ''),
                tone: String(product.tone || 'soft'),
                image_blend: Boolean(product.image_blend),
                qty: 1,
            });
        }

        saveCart();
        renderCart();
        refreshCouponIfNeeded();
        beep(true);
        toast((sourceLabel ? sourceLabel + ' ' : '+1 ') + product.name, 'success');
    }

    function renderCart() {
        $cartBody.empty();

        if (!cart.length) {
            const $tr = $('<tr></tr>');
            const $td = $('<td colspan="5" class="text-center text-muted py-5"></td>');
            $td.append($('<i class="bi bi-upc-scan fs-1 d-block mb-2 opacity-50"></i>'));
            $td.append($('<div class="fw-semibold">Chưa có sản phẩm trong đơn</div>'));
            $td.append($('<div class="small">Quét mã vạch, nhận mã từ điện thoại hoặc bấm chọn nhanh bên dưới.</div>'));
            $tr.append($td);
            $cartBody.append($tr);
        } else {
            cart.forEach((item, idx) => {
                const over = Number(item.qty) > Number(item.stock);
                const $tr = $('<tr></tr>').toggleClass('table-danger', over);

                // Cột SP
                const $tdProd = $('<td></td>');
                const $flex = $('<div class="d-flex align-items-center gap-2"></div>');
                const $thumb = $('<div></div>')
                    .addClass('pos-thumb pc-bg-' + item.tone + (item.image_blend ? ' pc-photo--multiply' : ''));
                $thumb.append($('<img>').attr('src', item.image_url).attr('alt', ''));
                const $info = $('<div class="min-w-0"></div>');
                $info.append($('<div class="fw-semibold small text-truncate" style="max-width:240px"></div>').text(item.name));
                const $meta = $('<div class="text-muted" style="font-size:11.5px"></div>');
                $meta.append($('<span class="font-monospace me-2"></span>').text(item.barcode || '#' + item.id));
                $meta.append($('<span></span>').addClass(over ? 'text-danger fw-bold' : '').text('Tồn: ' + item.stock));
                $info.append($meta);
                $flex.append($thumb, $info);
                $tdProd.append($flex);

                // Đơn giá
                const $tdPrice = $('<td class="text-end text-nowrap small"></td>').text(formatMoney(item.final_price));

                // Số lượng
                const $tdQty = $('<td class="text-center"></td>');
                const $ctrl = $('<div class="pos-qty-control"></div>');
                const $minus = $('<button type="button" class="pos-qty-dec" aria-label="Giảm">−</button>').data('idx', idx);
                const $inp = $('<input type="number" min="1" max="999" class="pos-qty-inp">').val(item.qty).data('idx', idx);
                const $plus = $('<button type="button" class="pos-qty-inc" aria-label="Tăng">+</button>').data('idx', idx);
                $ctrl.append($minus, $inp, $plus);
                $tdQty.append($ctrl);

                // Thành tiền
                const $tdLine = $('<td class="text-end fw-semibold text-nowrap small"></td>').text(formatMoney(item.final_price * item.qty));

                // Xóa
                const $tdDel = $('<td class="text-end"></td>');
                const $delBtn = $('<button type="button" class="btn btn-sm btn-link text-danger p-1 pos-qty-del" title="Xóa dòng"></button>')
                    .data('idx', idx)
                    .append($('<i class="bi bi-trash"></i>'));
                $tdDel.append($delBtn);

                $tr.append($tdProd, $tdPrice, $tdQty, $tdLine, $tdDel);
                $cartBody.append($tr);
            });
        }

        const subtotal = cartSubtotal();
        const discount = appliedCoupon ? Math.min(subtotal, Number(appliedCoupon.discount) || 0) : 0;
        const total    = Math.max(0, subtotal - discount);
        const qty      = cartTotalQty();
        $cartCount.text(qty);
        $totalAmount.text(formatMoney(total));

        if (discount > 0 && appliedCoupon) {
            $('#pos-discount-summary').removeClass('d-none');
            $('#pos-subtotal-amount').text(formatMoney(subtotal));
            $('#pos-discount-code').text(appliedCoupon.code);
            $('#pos-discount-amount').text(formatMoney(discount));
        } else {
            $('#pos-discount-summary').addClass('d-none');
        }

        const disabled = cart.length === 0 || hasStockOverflow() || isSubmitting;
        $btnPayCash.prop('disabled', disabled);
        $btnPayQr.prop('disabled', disabled || !cfg.sepayConfigured);
        $btnClearCart.prop('disabled', cart.length === 0);

        renderTenderChips(total);
        updateChange();
    }

    function renderTenderChips(total) {
        $tenderChips.empty();
        if (total <= 0) return;

        const suggestions = [total];
        [50000, 100000, 200000, 500000].forEach(step => {
            const rounded = Math.ceil(total / step) * step;
            if (rounded > total && !suggestions.includes(rounded)) {
                suggestions.push(rounded);
            }
        });

        suggestions.slice(0, 4).forEach((val, i) => {
            const $chip = $('<button type="button" class="btn btn-sm btn-outline-dark py-0 px-2"></button>')
                .text(i === 0 ? 'Đúng tiền' : formatMoney(val))
                .on('click', () => {
                    $tenderInput.val(val);
                    updateChange();
                });
            $tenderChips.append($chip);
        });
    }

    function updateChange() {
        const total = cartGrandTotal();
        const raw   = $tenderInput.val();
        if (total <= 0 || raw === '') {
            $changeBox.addClass('d-none').removeClass('is-short');
            return;
        }
        const paid = Number(raw);
        const diff = paid - total;
        $changeBox.removeClass('d-none').toggleClass('is-short', diff < 0);
        if (diff >= 0) {
            $changeLabel.text('Tiền thối lại:');
            $changeValue.text(formatMoney(diff));
        } else {
            $changeLabel.text('Khách còn thiếu:');
            $changeValue.text(formatMoney(Math.abs(diff)));
        }
    }

    function updateTodayStats(stats) {
        if (!stats) return;
        $('#pos-stat-orders').text(stats.order_count ?? 0);
        $('#pos-stat-cash').text(formatMoney(stats.cash_revenue ?? 0));
        $('#pos-stat-sepay').text(formatMoney(stats.sepay_revenue ?? 0));
        $('#pos-stat-total').text(formatMoney(stats.total_revenue ?? 0));
    }

    function prependRecentOrder(order, printUrl, detailUrl) {
        const $list = $('#pos-recent-orders');
        $list.find('.pos-recent-empty').remove();

        const $row = $('<div class="d-flex justify-content-between align-items-center py-2 border-bottom"></div>');
        const $left = $('<div></div>');
        const $codeLink = $('<a class="fw-semibold small text-decoration-none"></a>')
            .attr('href', detailUrl)
            .text(order.order_code);
        const methodText = order.payment_method === 'cash' ? 'Tiền mặt' : 'QR SePay';
        const $meta = $('<div class="text-muted" style="font-size:11.5px"></div>')
            .text((order.created_time || 'Vừa xong') + ' · ' + methodText + ' · ' + (order.items_count || 0) + ' SP');
        $left.append($codeLink, $meta);

        const $right = $('<div class="d-flex align-items-center gap-2"></div>');
        $right.append($('<span class="fw-semibold small"></span>').text(formatMoney(order.total_amount)));
        $right.append(
            $('<a target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="In hóa đơn K80"></a>')
                .attr('href', printUrl)
                .append($('<i class="bi bi-printer"></i>'))
        );

        $row.append($left, $right);
        $list.prepend($row);
        $list.children().slice(6).remove();
    }

    /* ---------------- Lookup & Quick Pick ---------------- */
    function renderLookupDropdown(items) {
        $lookupBox.empty();
        if (!items || !items.length) {
            $lookupBox.append($('<div class="p-3 text-center text-muted small">Không tìm thấy sản phẩm phù hợp.</div>')).removeClass('d-none');
            return;
        }
        items.forEach(p => {
            const $btn = $('<button type="button" class="pos-lookup-item"></button>').prop('disabled', p.stock <= 0);
            const $thumb = $('<div></div>').addClass('pos-thumb pc-bg-' + p.tone + (p.image_blend ? ' pc-photo--multiply' : ''));
            $thumb.append($('<img>').attr('src', p.image_url).attr('alt', ''));
            const $mid = $('<div class="flex-grow-1 min-w-0"></div>');
            $mid.append($('<div class="fw-semibold small text-truncate"></div>').text(p.name));
            $mid.append($('<div class="text-muted font-monospace" style="font-size:11px"></div>').text((p.barcode || '#' + p.id) + ' · Tồn: ' + p.stock));
            const $right = $('<div class="fw-bold small text-nowrap"></div>').text(formatMoney(p.final_price));
            $btn.append($thumb, $mid, $right);
            $btn.on('click', () => {
                addProduct(p);
                $scanInput.val('').trigger('focus');
                $lookupBox.addClass('d-none');
            });
            $lookupBox.append($btn);
        });
        $lookupBox.removeClass('d-none');
    }

    function submitScanTerm(term) {
        term = String(term || '').trim();
        if (!term) return;

        ajaxCall('GET', cfg.lookupUrl, { code: term })
            .done(res => {
                if (res.data?.exact) {
                    addProduct(res.data.exact);
                    $scanInput.val('').trigger('focus');
                    $lookupBox.addClass('d-none');
                } else if (res.data?.items && res.data.items.length === 1 && term.length >= 4) {
                    addProduct(res.data.items[0]);
                    $scanInput.val('').trigger('focus');
                    $lookupBox.addClass('d-none');
                } else {
                    renderLookupDropdown(res.data?.items || []);
                    if (!(res.data?.items || []).length) {
                        beep(false);
                    }
                }
            })
            .fail(() => beep(false));
    }

    function renderQuickGrid(items) {
        const $grid = $('#pos-quick-grid').empty();
        if (!items || !items.length) {
            $grid.append($('<div class="text-muted small py-2">Không có sản phẩm còn hàng trong nhóm này.</div>'));
            return;
        }
        items.forEach(p => {
            const $card = $('<button type="button" class="pos-quick-card"></button>').prop('disabled', p.stock <= 0);
            const $imgWrap = $('<div></div>').addClass('pos-quick-card__img pc-bg-' + p.tone + (p.image_blend ? ' pc-photo--multiply' : ''));
            $imgWrap.append($('<img>').attr('src', p.image_url).attr('alt', ''));
            const $name = $('<div class="pos-quick-card__name"></div>').text(p.name);
            const $meta = $('<div class="pos-quick-card__meta"></div>');
            $meta.append($('<span class="fw-bold text-dark"></span>').text(formatMoney(p.final_price)));
            $meta.append($('<span class="text-muted"></span>').text('Còn ' + p.stock));
            $card.append($imgWrap, $name, $meta);
            $card.on('click', () => {
                addProduct(p);
                $scanInput.trigger('focus');
            });
            $grid.append($card);
        });
    }

    /* ---------------- Remote Phone Scan Polling ---------------- */
    function updatePollUi() {
        $btnTogglePoll.toggleClass('is-active', pollEnabled);
        $pollLabel.text(pollEnabled ? 'Đang nhận mã từ ĐT' : 'Nhận từ ĐT: Tắt');
    }

    function pullScansOnce() {
        if (!pollEnabled || document.hidden || (qrModalEl && qrModalEl.classList.contains('show'))) {
            return;
        }
        $.ajax({
            url: cfg.pullUrl,
            method: 'GET',
            global: false,
        }).done(res => {
            const scans = res?.data?.scans || [];
            scans.forEach(scan => {
                if (scan.status === 'found' && scan.product) {
                    addProduct(scan.product, '[ĐT]');
                } else {
                    beep(false);
                    toast(scan.message || ('Mã không khớp: ' + scan.code), 'warning');
                }
            });
        });
    }

    function startPolling() {
        stopPolling();
        if (pollEnabled) {
            pollTimer = setInterval(pullScansOnce, 2000);
        }
        updatePollUi();
    }

    function stopPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    /* ---------------- Thanh toán (Tiền mặt & QR SePay) ---------------- */
    function buildPayload(paymentMethod) {
        return {
            payment_method: paymentMethod,
            coupon_code:    appliedCoupon ? appliedCoupon.code : '',
            customer_name:  ($('#pos-customer-name').val() || '').trim(),
            customer_phone: ($('#pos-customer-phone').val() || '').trim(),
            note:           ($('#pos-order-note').val() || '').trim(),
            items: cart.map(i => ({ product_id: i.id, quantity: i.qty })),
        };
    }

    function resetAfterOrder() {
        cart = [];
        saveCart();
        clearCoupon(true);
        $tenderInput.val('');
        $('#pos-customer-name, #pos-customer-phone, #pos-order-note').val('');
        renderCart();
        setTimeout(() => $scanInput.trigger('focus'), 150);
    }

    function stopQrTimers() {
        if (qrPollTimer) { clearInterval(qrPollTimer); qrPollTimer = null; }
        if (qrCountTimer) { clearInterval(qrCountTimer); qrCountTimer = null; }
    }

    function submitOrder(paymentMethod) {
        if (isSubmitting || !cart.length || hasStockOverflow()) return;
        isSubmitting = true;
        renderCart();

        ajaxCall('POST', cfg.storeUrl, buildPayload(paymentMethod))
            .done(res => {
                const data = res.data;
                updateTodayStats(data.today_stats);

                if (paymentMethod === 'cash') {
                    lastPrintUrl = data.print_url;
                    prependRecentOrder(data.order, data.print_url, data.detail_url);
                    resetAfterOrder();
                    beep(true);
                    $('#pos-done-code').text(data.order.order_code);
                    $('#pos-done-total').text(formatMoney(data.order.total_amount));
                    $('#pos-done-method').text('Tiền mặt tại quầy');
                    $('#pos-done-print').attr('href', data.print_url);
                    $('#pos-done-detail').attr('href', data.detail_url);
                    if ($('#pos-auto-print').is(':checked')) {
                        window.open(data.print_url, '_blank');
                    }
                    if (doneModal) doneModal.show();
                    return;
                }

                // Nhánh SePay VietQR
                activeQr = data;
                $('#pos-qr-code').text(data.order.order_code);
                $('#pos-qr-amount').text(formatMoney(data.order.total_amount));
                $('#pos-qr-img').attr('src', data.qr_url);
                $('#pos-qr-bank').text((data.bank_info.bank_code || '') + ' · ' + (data.bank_info.account_number || ''));
                $('#pos-qr-account-name').text(data.bank_info.account_name || '');
                $('#pos-qr-status-text').text('Đang chờ ngân hàng báo tiền về (tự động kiểm tra mỗi 3 giây)...');
                $('#pos-qr-countdown').text('--:--');

                if (qrModal) qrModal.show();
                startQrMonitoring(data);
            })
            .fail(() => beep(false))
            .always(() => {
                isSubmitting = false;
                renderCart();
            });
    }

    function startQrMonitoring(qrData) {
        stopQrTimers();
        const expiresAt = qrData.order.expires_at ? new Date(qrData.order.expires_at).getTime() : null;

        qrCountTimer = setInterval(() => {
            if (!expiresAt) return;
            const leftSec = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
            const mm = String(Math.floor(leftSec / 60)).padStart(2, '0');
            const ss = String(leftSec % 60).padStart(2, '0');
            $('#pos-qr-countdown').text(mm + ':' + ss);
            if (leftSec === 0) {
                $('#pos-qr-status-text').text('Mã QR đã hết hạn thanh toán. Vui lòng hủy đơn để hoàn tồn kho.');
            }
        }, 1000);

        qrPollTimer = setInterval(() => {
            $.ajax({
                url: qrData.status_url,
                method: 'GET',
                global: false,
            }).done(res => {
                const st = res?.data;
                if (!st) return;
                if (st.paid) {
                    stopQrTimers();
                    updateTodayStats(st.today_stats);
                    prependRecentOrder(qrData.order, st.print_url, qrData.detail_url);
                    lastPrintUrl = st.print_url;
                    if (qrModal) qrModal.hide();
                    resetAfterOrder();
                    beep(true);
                    $('#pos-done-code').text(qrData.order.order_code);
                    $('#pos-done-total').text(formatMoney(qrData.order.total_amount));
                    $('#pos-done-method').text('Chuyển khoản QR (SePay đã xác nhận)');
                    $('#pos-done-print').attr('href', st.print_url);
                    $('#pos-done-detail').attr('href', qrData.detail_url);
                    if ($('#pos-auto-print').is(':checked')) {
                        window.open(st.print_url, '_blank');
                    }
                    if (doneModal) doneModal.show();
                    activeQr = null;
                } else if (st.cancelled) {
                    stopQrTimers();
                    if (qrModal) qrModal.hide();
                    activeQr = null;
                    toast('Đơn QR đã được hủy.', 'warning');
                }
            });
        }, 3000);
    }

    /* ---------------- Event Listeners ---------------- */
    $scanInput.on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(lookupTimer);
            submitScanTerm($(this).val());
        } else if (e.key === 'Escape') {
            $lookupBox.addClass('d-none');
        }
    });

    $scanInput.on('input', function () {
        clearTimeout(lookupTimer);
        const val = $(this).val().trim();
        if (val.length < 2) {
            $lookupBox.addClass('d-none');
            return;
        }
        lookupTimer = setTimeout(() => {
            $.ajax({ url: cfg.lookupUrl, method: 'GET', data: { q: val }, global: false })
                .done(res => renderLookupDropdown(res?.data?.items || []));
        }, 220);
    });

    $(document).on('click', function (e) {
        if (!$(e.target).closest('.pos-scan-wrap').length) {
            $lookupBox.addClass('d-none');
        }
    });

    // Giỏ hàng buttons
    $cartBody.on('click', '.pos-qty-dec', function () {
        const idx = Number($(this).data('idx'));
        if (!cart[idx]) return;
        if (cart[idx].qty <= 1) {
            cart.splice(idx, 1);
        } else {
            cart[idx].qty -= 1;
        }
        saveCart();
        renderCart();
        refreshCouponIfNeeded();
    });

    $cartBody.on('click', '.pos-qty-inc', function () {
        const idx = Number($(this).data('idx'));
        if (!cart[idx]) return;
        if (cart[idx].qty + 1 > cart[idx].stock) {
            beep(false);
            toast('"' + cart[idx].name + '" chỉ còn ' + cart[idx].stock + ' trong kho.', 'warning');
            return;
        }
        cart[idx].qty += 1;
        saveCart();
        renderCart();
        refreshCouponIfNeeded();
    });

    $cartBody.on('change', '.pos-qty-inp', function () {
        const idx = Number($(this).data('idx'));
        if (!cart[idx]) return;
        let q = Math.floor(Number($(this).val()) || 1);
        q = Math.max(1, Math.min(999, q));
        cart[idx].qty = q;
        saveCart();
        renderCart();
        refreshCouponIfNeeded();
    });

    $cartBody.on('click', '.pos-qty-del', function () {
        const idx = Number($(this).data('idx'));
        cart.splice(idx, 1);
        saveCart();
        renderCart();
        refreshCouponIfNeeded();
    });

    $btnClearCart.on('click', function () {
        if (!cart.length) return;
        if (!confirm('Xóa trắng giỏ tính tiền hiện tại và dọn mã quét đang chờ?')) return;
        cart = [];
        saveCart();
        clearCoupon(true);
        $tenderInput.val('');
        renderCart();
        ajaxCall('POST', cfg.clearUrl, {});
        $scanInput.trigger('focus');
    });

    // Coupon tại quầy
    $('#pos-coupon-select').on('change', function () {
        const code = $(this).val();
        if (code) {
            $('#pos-coupon-code').val(code);
            applyCouponCode(code);
        }
    });
    $('#pos-btn-apply-coupon').on('click', function () {
        applyCouponCode($('#pos-coupon-code').val());
    });
    $('#pos-coupon-code').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            applyCouponCode($(this).val());
        }
    });
    $('#pos-btn-clear-coupon').on('click', function () {
        clearCoupon(false);
        toast('Đã gỡ mã giảm giá.');
    });

    // Phương thức thanh toán
    $('.pos-method-tab').on('click', function () {
        method = $(this).data('method');
        $('.pos-method-tab').removeClass('is-active');
        $(this).addClass('is-active');
        $('#pos-pane-cash').toggleClass('d-none', method !== 'cash');
        $('#pos-pane-sepay').toggleClass('d-none', method !== 'sepay');
    });

    $tenderInput.on('input', updateChange);
    $btnPayCash.on('click', () => submitOrder('cash'));
    $btnPayQr.on('click', () => submitOrder('sepay'));

    $('#pos-qr-cancel-btn').on('click', function () {
        if (!activeQr) return;
        if (!confirm('Hủy đơn QR này và hoàn lại tồn kho?')) return;
        const $btn = $(this).prop('disabled', true);
        ajaxCall('POST', activeQr.cancel_url, {})
            .done(res => {
                stopQrTimers();
                updateTodayStats(res.data?.today_stats);
                if (qrModal) qrModal.hide();
                toast(res.message);
                activeQr = null;
            })
            .always(() => $btn.prop('disabled', false));
    });

    if (qrModalEl) {
        qrModalEl.addEventListener('hidden.bs.modal', stopQrTimers);
    }

    // Lọc nhanh danh mục
    $('#pos-quick-cat').on('change', function () {
        const catId = $(this).val();
        ajaxCall('GET', cfg.lookupUrl, { quick: 1, category_id: catId })
            .done(res => renderQuickGrid(res.data?.items || []));
    });

    // Toggle polling & âm thanh
    $btnTogglePoll.on('click', function () {
        pollEnabled = !pollEnabled;
        startPolling();
        toast(pollEnabled ? 'Đã bật nhận mã quét từ điện thoại.' : 'Đã tạm dừng nhận mã từ điện thoại.', 'success');
    });

    function updateSoundUi() {
        $btnSound.find('i').toggleClass('bi-volume-up-fill', soundEnabled).toggleClass('bi-volume-mute-fill', !soundEnabled);
        $btnSound.attr('title', soundEnabled ? 'Đang bật tiếng bíp' : 'Đang tắt tiếng bíp');
    }
    $btnSound.on('click', function () {
        soundEnabled = !soundEnabled;
        localStorage.setItem(SOUND_KEY, soundEnabled ? '1' : '0');
        updateSoundUi();
        if (soundEnabled) beep(true);
    });

    // Copy endpoint & gửi mã thử trong modal hướng dẫn điện thoại
    $('#pos-copy-endpoint').on('click', function () {
        const text = $('#pos-endpoint-text').val();
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(() => toast('Đã chép URL API nhận mã quét.'));
        }
    });

    $('#pos-sim-btn').on('click', function () {
        const code = ($('#pos-sim-code').val() || '').trim();
        if (!code) {
            toast('Vui lòng nhập mã vạch để gửi thử.', 'warning');
            return;
        }
        const $btn = $(this).prop('disabled', true);
        ajaxCall('POST', cfg.simulateUrl, { code })
            .done(res => {
                toast(res.message);
                if (!pollEnabled) {
                    pollEnabled = true;
                    startPolling();
                }
                setTimeout(pullScansOnce, 250);
            })
            .always(() => $btn.prop('disabled', false));
    });

    // Phím tắt F2 (quét), F9 (tiền mặt)
    document.addEventListener('keydown', function (e) {
        if (e.key === 'F2') {
            e.preventDefault();
            $scanInput.trigger('focus').trigger('select');
        } else if (e.key === 'F9' && method === 'cash' && !$btnPayCash.prop('disabled') && !$('.modal.show').length) {
            e.preventDefault();
            submitOrder('cash');
        }
    });

    /* ---------------- Init ---------------- */
    updateSoundUi();
    renderCart();
    renderQuickGrid(window.POS_INITIAL_QUICK || []);
    startPolling();
    $scanInput.trigger('focus');
})();
