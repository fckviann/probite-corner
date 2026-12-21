(function () {
    'use strict';

    // DEMO: the receipt is rendered from the local demo dataset (or the order generated in this browser).
    // Markup mirrors app/views/customer/receipt.php. No polling, no backend; status is static.
    const root = document.getElementById('pbReceiptRoot');
    if (!root) return;

    const { escapeHtml, formatRupiah } = window.ProbiteUI;
    const steps = ['Baru', 'Diproses', 'Siap', 'Disajikan'];
    const headlines = {
        Baru: 'Order received',
        Diproses: 'Preparing your meal',
        Siap: 'Ready for pickup',
        Disajikan: 'Order served',
    };

    function codeFromUrl() {
        const m = window.location.pathname.match(/\/receipt\/([^/]+)\/?$/);
        if (m) return decodeURIComponent(m[1]);
        return new URLSearchParams(window.location.search).get('code') || '';
    }

    function renderNotFound() {
        root.innerHTML =
            '<div class="tracking-card" style="text-align: center; padding: 56px 28px;">' +
                '<p class="kicker">Digital receipt</p>' +
                '<h1 style="font-size: 30px; margin: 0 0 12px;">Order not found</h1>' +
                '<p style="color: var(--subtle); font-size: 14px; line-height: 1.6; max-width: 420px; margin: 0 auto 26px;">' +
                    'Digital receipts are available for active and completed demo orders placed today. Cancelled orders or receipts from previous days are not shown.' +
                '</p>' +
                '<div class="success-actions">' +
                    '<a href="/order" class="button primary">Explore menu</a>' +
                    '<a href="/track" class="button outline">Track order</a>' +
                '</div>' +
            '</div>';
    }

    function renderReceipt(order) {
        const curIdx = Math.max(0, steps.indexOf(order.order_status));
        const pct = Math.round((curIdx / 3) * 100);
        const labels = ['Received', 'Preparing', 'Ready', 'Served'];

        const dots = steps.map((st, i) =>
            '<span class="rc-step-dot ' + (i <= curIdx ? 'done' : '') + '" data-step="' + st + '"></span>'
        ).join('');
        const lbls = labels.map((l, i) =>
            '<span class="rc-step-label ' + (i === curIdx ? 'active' : '') + '">' + l + '</span>'
        ).join('');
        const items = order.items.map((it) =>
            '<div class="tracking-item-row">' +
                '<div>' +
                    '<strong>' + Number(it.quantity) + '&times; ' + escapeHtml(it.product_name_snapshot) + '</strong>' +
                    '<small class="tabular-nums">' + formatRupiah(it.unit_price_snapshot) + ' each</small>' +
                    (it.note ? '<small style="font-style: italic;">Note: ' + escapeHtml(it.note) + '</small>' : '') +
                '</div>' +
                '<strong class="tabular-nums" style="white-space: nowrap;">' + formatRupiah(it.line_subtotal) + '</strong>' +
            '</div>'
        ).join('');

        document.title = 'Struk Antrean #' + order.queue_number + ' — Probite Corner';
        root.innerHTML =
            '<div class="tracking-card" id="pbReceiptContainer" data-queue="' + escapeHtml(order.queue_number) + '" data-order-status="' + escapeHtml(order.order_status) + '">' +
                '<div class="tracking-top">' +
                    '<div>' +
                        '<p class="kicker" style="margin-bottom: 6px;">Digital receipt</p>' +
                        '<h1 style="font-size: 26px; margin: 0 0 6px;" id="rcStatusHeadline">' + escapeHtml(headlines[order.order_status] || order.order_status) + '</h1>' +
                        '<span class="tabular-nums">' + escapeHtml(order.order_code) + ' &middot; ' + escapeHtml(order.order_date) + '</span>' +
                        '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">' +
                            '<span class="pb-order-badge" id="rcOrderStatusBadge" data-status="' + escapeHtml(order.order_status) + '">' + escapeHtml(order.order_status) + '</span>' +
                            '<span class="pb-pay-badge" id="rcPaymentStatusBadge" data-payment="' + escapeHtml(order.payment_status) + '">' + escapeHtml(order.payment_status) + '</span>' +
                        '</div>' +
                    '</div>' +
                    '<div class="tracking-queue-box tabular-nums"><small>Queue</small>#' + escapeHtml(order.queue_number) + '</div>' +
                '</div>' +
                '<div class="progress" id="rcStepper">' + dots + '<i id="rcProgressFill" style="width: ' + pct + '%;"></i></div>' +
                '<div class="progress-labels">' + lbls + '</div>' +
                '<div class="tracking-note">' +
                    '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>' +
                    '<span>' +
                        '<strong>Show queue #' + escapeHtml(order.queue_number) + ' at the counter</strong>' +
                        '<em style="font-style:normal;" id="rcPollNotice">Demo receipt &mdash; no real order or payment. Status is a fixed sample.</em>' +
                    '</span>' +
                '</div>' +
                '<div class="tracking-meta-list">' +
                    '<div class="tracking-meta-row"><span>Customer</span><strong>' + escapeHtml(order.customer_name) + '</strong></div>' +
                    '<div class="tracking-meta-row"><span>Payment method</span><span>' + escapeHtml(order.payment_method) + '</span></div>' +
                '</div>' +
                '<div class="tracking-items-list">' + items + '</div>' +
                '<div class="totals tabular-nums" style="margin-top: 20px;">' +
                    '<div><span>Subtotal</span><span>' + formatRupiah(order.subtotal) + '</span></div>' +
                    '<div><span>Tax</span><span>' + formatRupiah(order.tax_amount) + '</span></div>' +
                    '<div class="total"><strong>Total</strong><strong>' + formatRupiah(order.total) + '</strong></div>' +
                '</div>' +
                '<div class="success-actions" style="margin-top: 16px;">' +
                    '<a href="/order" class="button primary">Order again</a>' +
                    '<a href="/" class="button outline">Back to home</a>' +
                '</div>' +
            '</div>';
    }

    window.DemoData.ready.then(() => {
        const order = window.DemoData.findCustomerOrder(codeFromUrl());
        if (order) renderReceipt(order); else renderNotFound();
    }).catch(() => renderNotFound());
})();
