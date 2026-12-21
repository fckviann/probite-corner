(function () {
    'use strict';

    // DEMO: landing page sections that PHP rendered server-side (featured dishes, kitchen status, queue summary).
    const { escapeHtml, formatRupiah } = window.ProbiteUI;
    // Same selection as ProductModel::getFeaturedForLanding(3)
    const FEATURED_CODES = ['STK001', 'SAL001', 'BUR001'];
    const PLUS = '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';

    window.DemoData.ready.then((data) => {
        const grid = document.getElementById('pbFeaturedGrid');
        if (grid) {
            const byCode = new Map(data.products.map((p) => [p.code, p]));
            grid.innerHTML = FEATURED_CODES.map((c) => byCode.get(c)).filter(Boolean).map((p) => {
                const isSoldOut = p.availability === 'Sold Out';
                const nut = data.formatCardNutrition(p);
                const addPayload = JSON.stringify({ id: p.id, name: p.name, price: p.price, availability: p.availability });
                return (
                    '<article class="food-card ' + (isSoldOut ? 'sold-out' : '') + '">' +
                        '<a class="food-image" href="/order">' +
                            '<img src="' + escapeHtml(p.image_url) + '" alt="' + escapeHtml(p.name) + '" loading="lazy">' +
                            (isSoldOut ? '<span class="sold-label">Sold out</span>' : '') +
                        '</a>' +
                        '<div class="food-info">' +
                            '<span class="category">' + escapeHtml(p.category_name) + '</span>' +
                            '<h3><a href="/order">' + escapeHtml(p.name) + '</a></h3>' +
                            '<div class="food-bottom">' +
                                '<div>' +
                                    '<strong class="tabular-nums">' + formatRupiah(p.price) + '</strong>' +
                                    (nut ? '<small>' + escapeHtml(nut) + '</small>' : '') +
                                '</div>' +
                                '<button type="button" class="food-add-btn" ' + (isSoldOut ? 'disabled' : '') + ' aria-label="Add ' + escapeHtml(p.name) + '" data-home-add-product="' + escapeHtml(addPayload) + '">' + PLUS + '</button>' +
                            '</div>' +
                        '</div>' +
                    '</article>'
                );
            }).join('');
        }

        const avail = data.availabilityCounts();
        const q = data.queueSummary();
        const availEl = document.getElementById('qsAvailCount');
        if (availEl) {
            availEl.innerHTML = 'Usually ready in 15–20 minutes &middot; ' + avail.available_count + '/' + avail.total_active + ' dishes available';
        }
        const readyEl = document.getElementById('qsLastReady');
        if (readyEl) readyEl.textContent = q.last_ready_queue !== '-' ? '#' + q.last_ready_queue : '—';
        const activeEl = document.getElementById('qsActiveCount');
        if (activeEl) activeEl.textContent = q.active_queue_count + ' orders';
    }).catch(() => { /* leave static placeholders */ });
})();
