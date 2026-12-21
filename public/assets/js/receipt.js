(function () {
    'use strict';

    const container = document.getElementById('pbReceiptContainer');
    if (!container) return;

    const { apiUrl } = window.ProbiteUI;
    const queue = container.getAttribute('data-queue');
    const badgeEl = document.getElementById('rcOrderStatusBadge');
    const payEl = document.getElementById('rcPaymentStatusBadge');
    const fillEl = document.getElementById('rcProgressFill');
    const headlineEl = document.getElementById('rcStatusHeadline');
    const noticeEl = document.getElementById('rcPollNotice');
    const steps = ['Baru', 'Diproses', 'Siap', 'Disajikan'];
    const headlines = {
        Baru: 'Order received',
        Diproses: 'Preparing your meal',
        Siap: 'Ready for pickup',
        Disajikan: 'Order served',
    };

    function updateProgress(status) {
        const curIdx = Math.max(0, steps.indexOf(status));
        const pct = Math.round((curIdx / 3) * 100);
        if (fillEl) fillEl.style.width = pct + '%';
        if (headlineEl && headlines[status]) headlineEl.textContent = headlines[status];
        container.querySelectorAll('.rc-step-dot').forEach((el, idx) => {
            el.classList.toggle('done', idx <= curIdx);
        });
        container.querySelectorAll('.rc-step-label').forEach((el, idx) => {
            el.classList.toggle('active', idx === curIdx);
        });
    }

    updateProgress(container.getAttribute('data-order-status') || 'Baru');

    let timer = null;

    async function pollStatus() {
        try {
            const res = await fetch(apiUrl('/api/orders/track?queue=' + encodeURIComponent(queue)), {
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                clearInterval(timer);
                if (noticeEl) {
                    noticeEl.textContent = 'This order is no longer active in today\'s queue.';
                }
                return;
            }
            const ord = data.order;
            if (badgeEl) {
                badgeEl.textContent = ord.order_status;
                badgeEl.setAttribute('data-status', ord.order_status);
            }
            if (payEl) {
                payEl.textContent = ord.payment_status;
                payEl.setAttribute('data-payment', ord.payment_status);
            }
            updateProgress(ord.order_status);

            if (ord.order_status === 'Disajikan') {
                clearInterval(timer);
                if (noticeEl) {
                    noticeEl.textContent = 'Order completed and served. Thank you for dining with Probite Corner.';
                }
            }
        } catch (e) {
            // Keep polling across transient network hiccups
        }
    }

    if (container.getAttribute('data-order-status') !== 'Disajikan') {
        timer = setInterval(pollStatus, 7000);
    }
})();
