(function () {
    'use strict';

    const cfg = window.PROBITE_CONFIG || { baseUrl: '', isOpen: true };
    const CART_STORAGE_KEY = 'probite_corner_cart_v2';

    function apiUrl(path) {
        return (cfg.baseUrl || '') + path;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatRupiah(amount) {
        return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
    }

    function showToast(message, type) {
        const container = document.getElementById('pbToastContainer');
        if (!container) return;
        const tone = type === 'danger' ? 'is-danger' : (type === 'warning' ? 'is-warning' : (type === 'success' ? 'is-success' : ''));
        const el = document.createElement('div');
        el.className = 'pb-toast ' + tone;
        el.setAttribute('role', 'status');
        el.innerHTML =
            '<span>' + escapeHtml(message) + '</span>' +
            '<button type="button" aria-label="Dismiss">&times;</button>';
        const closeBtn = el.querySelector('button');
        const remove = () => {
            if (el.parentNode) el.parentNode.removeChild(el);
        };
        if (closeBtn) closeBtn.addEventListener('click', remove);
        container.appendChild(el);
        setTimeout(remove, 3200);
    }

    function readCart() {
        try {
            const raw = localStorage.getItem(CART_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            if (!Array.isArray(parsed)) return [];
            return parsed
                .filter((it) => it && Number(it.product_id) > 0 && Number(it.quantity) > 0)
                .map((it) => ({
                    product_id: Number(it.product_id),
                    quantity: Math.floor(Number(it.quantity)),
                    note: String(it.note || '').slice(0, 255),
                    cached_name: String(it.cached_name || ''),
                    cached_price: Number(it.cached_price || 0),
                }));
        } catch (e) {
            return [];
        }
    }

    function writeCart(items) {
        try {
            localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(items));
        } catch (e) {
            // Ignore quota errors
        }
        syncHeaderCartBadge();
    }

    function syncHeaderCartBadge() {
        const badge = document.getElementById('pbHeaderCartCount');
        if (!badge) return;
        const count = readCart().reduce((sum, it) => sum + Number(it.quantity || 0), 0);
        badge.textContent = String(count);
    }

    window.ProbiteUI = {
        CART_STORAGE_KEY,
        apiUrl,
        escapeHtml,
        formatRupiah,
        showToast,
        readCart,
        writeCart,
        syncHeaderCartBadge,
    };

    syncHeaderCartBadge();
    window.addEventListener('storage', syncHeaderCartBadge);

    // Mobile Nav Toggle
    const menuToggle = document.getElementById('pbMenuToggle');
    const mainNav = document.getElementById('pbMainNav');
    const iconOpen = document.getElementById('pbMenuIconOpen');
    const iconClose = document.getElementById('pbMenuIconClose');

    if (menuToggle && mainNav) {
        menuToggle.addEventListener('click', () => {
            const isOpen = mainNav.classList.toggle('open');
            menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (iconOpen) iconOpen.classList.toggle('d-none', isOpen);
            if (iconClose) iconClose.classList.toggle('d-none', !isOpen);
        });
    }

    // Home Featured FoodCard Quick-Add to Cart
    document.addEventListener('click', (e) => {
        const homeAddBtn = e.target.closest('[data-home-add-product]');
        if (!homeAddBtn) return;

        if (!cfg.isOpen) {
            showToast('Kitchen is currently closed.', 'warning');
            return;
        }
        try {
            const prod = JSON.parse(homeAddBtn.getAttribute('data-home-add-product') || '{}');
            if (!prod.id || prod.availability === 'Sold Out') {
                showToast('This dish is sold out.', 'warning');
                return;
            }
            const items = readCart();
            const existing = items.find((it) => it.product_id === Number(prod.id));
            if (existing) {
                existing.quantity += 1;
                existing.cached_name = prod.name;
                existing.cached_price = Number(prod.price);
            } else {
                items.push({
                    product_id: Number(prod.id),
                    quantity: 1,
                    note: '',
                    cached_name: String(prod.name || ''),
                    cached_price: Number(prod.price || 0),
                });
            }
            writeCart(items);
            showToast('Added ' + prod.name + ' to cart.', 'success');
        } catch (err) {
            // Ignore malformed JSON
        }
    });

    // Dedicated /track Page Logic + Live 7s Polling
    const trackForm = document.getElementById('pbTrackPageForm');
    const trackInput = document.getElementById('pbTrackPageInput');
    const trackError = document.getElementById('pbTrackError');
    const trackCard = document.getElementById('pbTrackingCard');

    if (trackForm && trackInput && trackCard) {
        let activeQuery = null;
        let pollTimer = null;

        function stopPoll() {
            if (pollTimer) {
                clearInterval(pollTimer);
                pollTimer = null;
            }
        }

        function renderTrackedOrder(order) {
            const steps = ['Baru', 'Diproses', 'Siap', 'Disajikan'];
            const idx = Math.max(0, steps.indexOf(order.order_status));
            const pct = Math.round((idx / 3) * 100);

            const headlines = {
                Baru: 'Order received',
                Diproses: 'Preparing your meal',
                Siap: 'Ready for pickup',
                Disajikan: 'Order served',
            };
            const notes = {
                Baru: 'Your order is queued in our kitchen.',
                Diproses: 'Freshly preparing your meal (usually 15–20 minutes).',
                Siap: 'Please collect your order at the counter.',
                Disajikan: 'Order completed. Enjoy your meal!',
            };

            document.getElementById('tkOrderMeta').textContent = 'Order ' + order.order_code + ' · ' + order.order_date;
            document.getElementById('tkStatusTitle').textContent = headlines[order.order_status] || order.order_status;
            document.getElementById('tkQueueNumber').textContent = '#' + order.queue_number;

            const ob = document.getElementById('tkOrderBadge');
            ob.textContent = order.order_status;
            ob.setAttribute('data-status', order.order_status);

            const pb = document.getElementById('tkPayBadge');
            pb.textContent = order.payment_status;
            pb.setAttribute('data-payment', order.payment_status);

            document.getElementById('tkProgressFill').style.width = pct + '%';
            trackCard.querySelectorAll('.tk-dot').forEach((dot, i) => {
                dot.classList.toggle('done', i <= idx);
            });
            trackCard.querySelectorAll('.tk-label').forEach((lbl, i) => {
                lbl.classList.toggle('active', i === idx);
            });

            document.getElementById('tkNoteHeadline').textContent = notes[order.order_status] || '';
            document.getElementById('tkCustomerName').textContent = order.customer_name;
            document.getElementById('tkPaymentMethod').textContent = order.payment_method;
            document.getElementById('tkOrderTotal').textContent = formatRupiah(order.total);
            document.getElementById('tkReceiptLink').href = order.receipt_url;

            const itemsWrap = document.getElementById('tkItemsList');
            itemsWrap.innerHTML = (order.items || []).map((it) => {
                const note = it.note ? '<small style="font-style:italic;">Note: ' + escapeHtml(it.note) + '</small>' : '';
                return (
                    '<div class="tracking-item-row">' +
                        '<div><strong>' + Number(it.quantity) + '&times; ' + escapeHtml(it.product_name_snapshot) + '</strong>' + note + '</div>' +
                        '<strong class="tabular-nums" style="white-space:nowrap;">' + formatRupiah(it.line_subtotal) + '</strong>' +
                    '</div>'
                );
            }).join('');

            trackCard.classList.remove('d-none');
        }

        async function fetchOrder(query, isSilent) {
            try {
                const res = await fetch(apiUrl('/api/orders/track?queue=' + encodeURIComponent(query)), {
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    stopPoll();
                    trackError.textContent = data.message || 'Order not found for today.';
                    trackError.classList.remove('d-none');
                    if (!isSilent) {
                        trackCard.classList.add('d-none');
                    }
                    return false;
                }
                trackError.classList.add('d-none');
                renderTrackedOrder(data.order);
                if (data.order.order_status === 'Disajikan') {
                    stopPoll();
                }
                return true;
            } catch (err) {
                if (!isSilent) {
                    trackError.textContent = 'Unable to reach server. Please check your connection.';
                    trackError.classList.remove('d-none');
                }
                return false;
            }
        }

        async function startTracking(rawQuery) {
            stopPoll();
            const q = String(rawQuery || '').trim();
            if (!q) {
                trackError.textContent = 'Enter your queue number or today\'s order code.';
                trackError.classList.remove('d-none');
                trackCard.classList.add('d-none');
                return;
            }
            activeQuery = q;
            const ok = await fetchOrder(q, false);
            if (ok) {
                pollTimer = setInterval(() => {
                    if (activeQuery) fetchOrder(activeQuery, true);
                }, 7000);
            }
        }

        trackForm.addEventListener('submit', (e) => {
            e.preventDefault();
            startTracking(trackInput.value);
        });

        if ((trackInput.value || '').trim() !== '') {
            startTracking(trackInput.value);
        } else {
            try {
                const saved = JSON.parse(localStorage.getItem('probite_last_order_today') || 'null');
                if (saved && saved.queue && (!cfg.todayDate || saved.date === cfg.todayDate)) {
                    trackInput.value = saved.queue;
                    startTracking(saved.queue);
                }
            } catch (e) { /* ignore */ }
        }
    }
})();
