(function () {
    'use strict';

    // DEMO: admin login simulation + page renderers. Everything is browser-only; nothing is sent to a server.
    // Markup mirrors the original app/views/admin/*.php templates.
    const D = window.DemoData;
    const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    const rp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    const $ = (id) => document.getElementById(id);
    const params = new URLSearchParams(window.location.search);

    /* ------------------------------ Login page ------------------------------ */
    const loginForm = $('pbAdminLoginForm');
    if (loginForm) {
        const err = $('pbLoginError');
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const sel = loginForm.querySelector('input[name="user_id"]:checked');
            const pin = ($('adminPinInput').value || '').trim();
            const user = sel ? D.adminLogin(sel.value, pin) : null;
            if (!user) {
                err.textContent = 'Invalid PIN for the selected demo account.';
                err.classList.remove('d-none');
                return;
            }
            window.location.href = '/admin';
        });
        return;
    }

    /* ------------------------------ Admin shell ------------------------------ */
    const user = D.adminUser();
    if (!user) return; // guard in <head> already redirects
    const isOwner = user.role === 'Owner';

    const words = user.display_name.trim().split(/\s+/);
    const initials = ((words[0] || 'A').charAt(0) + (words[1] || '').charAt(0)).toUpperCase();
    document.querySelectorAll('[data-admin-name]').forEach((el) => { el.textContent = user.display_name; });
    document.querySelectorAll('[data-admin-role]').forEach((el) => { el.textContent = user.role; });
    document.querySelectorAll('[data-admin-initials]').forEach((el) => { el.textContent = initials; });
    document.querySelectorAll('[data-admin-role-pill]').forEach((el) => {
        el.textContent = user.role;
        el.className = 'pb-role-pill ' + (isOwner ? 'is-owner' : 'is-staff');
    });
    document.querySelectorAll('[data-admin-logout]').forEach((btn) => {
        btn.addEventListener('click', () => {
            D.adminLogout();
            window.location.href = '/admin/login';
        });
    });

    const payBadge = (o) => '<span class="pb-pay-badge" data-payment="' + esc(o.payment_status) + '">' + esc(o.payment_status) + '</span>';
    const statusBadge = (o) => '<span class="pb-order-badge" data-status="' + esc(o.order_status) + '">' + esc(o.order_status) + '</span>';
    const timeOf = (o) => o.created_at.substring(11, 16);
    const detailBtn = (o, label) => '<button type="button" class="btn btn-light border btn-sm pb-view-order-btn" data-order-id="' + o.id + '">' + label + '</button>';

    function sortQueue(list, dir) {
        return list.slice().sort((a, b) => (Number(a.queue_number) - Number(b.queue_number) || a.id - b.id) * (dir === 'ASC' ? 1 : -1));
    }

    /* ------------------------------ Dashboard ------------------------------ */
    function renderDashboard() {
        const m = D.dashboardMetrics(user.role);
        const orders = D.orders;
        const limit = D.dashboard.metrics.recent_orders_limit;
        const recent = orders.slice().sort((a, b) => b.id - a.id).slice(0, limit);
        const activeStatuses = D.dashboard.metrics.active_statuses;
        const queueOrders = recent.filter((o) => activeStatuses.includes(o.order_status));
        const ready = recent.filter((o) => o.order_status === 'Siap');
        const nowServing = ready.length ? '#' + ready[0].queue_number : (m.current_order_number !== '-' ? '#' + m.current_order_number : '—');

        $('dbDate').textContent = m.date;
        let html = '';
        if (isOwner && 'revenue' in m) {
            html += '<div class="pb-metric-highlight"><span>Today&rsquo;s revenue</span><strong class="tabular-nums">' + rp(m.revenue) + '</strong><small>Completed (Disajikan) orders today</small></div>';
        }
        html += '<div><span>Active orders</span><strong class="tabular-nums">' + m.active_orders + '</strong><small>' + m.completed_transactions + ' served today</small></div>';
        if (isOwner && 'avg_transaction' in m) {
            html += '<div><span>Average order</span><strong class="tabular-nums">' + rp(m.avg_transaction) + '</strong><small>Revenue per served order</small></div>';
        }
        html += '<div><span>Latest queue</span><strong class="tabular-nums">' + (m.current_order_number !== '-' ? '#' + esc(m.current_order_number) : '—') + '</strong><small>Last issued queue today</small></div>';
        html += '<div><span>Menu availability</span><strong class="tabular-nums">' + m.available_menus + ' / ' + m.total_active_menus + '</strong><small>Dishes ready to order</small></div>';
        $('dbMetrics').innerHTML = html;

        $('dbRecentBody').innerHTML = recent.length ? recent.map((o) =>
            '<tr>' +
                '<td class="fw-bold tabular-nums">#' + esc(o.queue_number) + '</td>' +
                '<td><div class="fw-medium text-dark">' + esc(o.customer_name) + '</div><div class="text-muted" style="font-size: 0.74rem;">' + o.total_items + ' items &middot; ' + esc(o.order_code) + '</div></td>' +
                '<td class="fw-semibold tabular-nums">' + rp(o.total) + '</td>' +
                '<td>' + payBadge(o) + '</td>' +
                '<td>' + statusBadge(o) + '</td>' +
                '<td class="text-end">' + detailBtn(o, 'View') + '</td>' +
            '</tr>'
        ).join('') : '<tr><td colspan="6" class="text-center py-4 text-secondary small">No orders placed today yet.</td></tr>';

        $('dbActiveLink').innerHTML = m.active_orders + ' active &rarr;';
        $('dbNowServing').textContent = nowServing;
        $('dbQueueRows').innerHTML = queueOrders.length ? queueOrders.slice(0, 5).map((o) =>
            '<div class="queue-row"><span class="text-dark fw-semibold tabular-nums">#' + esc(o.queue_number) + ' &middot; ' + esc(o.order_status) + '</span><span>' + esc(o.customer_name) + '</span></div>'
        ).join('') : '<div class="text-center py-3 text-secondary small">No active orders in queue.</div>';
    }

    /* ------------------------------ Orders ------------------------------ */
    function renderOrders() {
        const today = D.state.today;
        const date = /^\d{4}-\d{2}-\d{2}$/.test(params.get('date') || '') ? params.get('date') : today;
        const status = params.get('status') || '';
        const q = (params.get('q') || '').trim();
        $('ordDate').value = date;
        $('ordStatus').value = status;
        $('ordSearch').value = q;
        $('ordSearch').placeholder = 'Contoh: 001 atau ' + today.replace(/-/g, '') + '-001';

        let list = D.orders.filter((o) => o.order_date === date);
        if (status) list = list.filter((o) => o.order_status === status);
        if (q) list = list.filter((o) => o.queue_number.includes(q) || o.order_code.includes(q));
        list = sortQueue(list, 'DESC');

        $('ordBody').innerHTML = list.length ? list.map((o) =>
            '<tr data-order-row="' + o.id + '">' +
                '<td><div class="fw-bold tabular-nums">#' + esc(o.queue_number) + '</div><div class="text-muted" style="font-size: 0.72rem;">' + esc(o.order_code) + '</div></td>' +
                '<td class="small text-secondary tabular-nums">' + timeOf(o) + ' WIB</td>' +
                '<td><div class="fw-medium text-dark">' + esc(o.customer_name) + '</div></td>' +
                '<td><div class="fw-semibold tabular-nums">' + rp(o.total) + '</div><div class="text-muted" style="font-size: 0.72rem;">' + esc(o.payment_method) + '</div></td>' +
                '<td>' + payBadge(o) + '</td>' +
                '<td>' + statusBadge(o) + '</td>' +
                '<td class="text-end text-nowrap"><div class="d-inline-flex flex-wrap gap-1 justify-content-end">' + detailBtn(o, 'Detail') + '</div></td>' +
            '</tr>'
        ).join('') : '<tr><td colspan="7" class="text-center py-4 text-secondary small">Tidak ada pesanan yang cocok dengan filter.</td></tr>';
    }

    /* ------------------------------ Queue ------------------------------ */
    function renderQueue() {
        const status = params.get('status') || '';
        const all = sortQueue(D.orders, 'ASC');
        const list = status ? all.filter((o) => o.order_status === status) : all;
        $('qDate').textContent = D.state.today;

        const counts = { Semua: all.length, Baru: 0, Diproses: 0, Siap: 0, Disajikan: 0, Dibatalkan: 0 };
        all.forEach((o) => { if (o.order_status in counts) counts[o.order_status]++; });
        const tabs = [['', 'Semua'], ['Baru', 'Baru'], ['Diproses', 'Diproses'], ['Siap', 'Siap'], ['Disajikan', 'Disajikan'], ['Dibatalkan', 'Dibatalkan']];
        $('qTabs').innerHTML = tabs.map(([val, label]) =>
            '<a href="/admin/queue' + (val ? '?status=' + encodeURIComponent(val) : '') + '" class="pb-queue-tab ' + (status === val ? 'active' : '') + '">' +
                '<span>' + label + '</span><span class="pb-queue-tab-count tabular-nums">' + (counts[val || 'Semua'] || 0) + '</span>' +
            '</a>'
        ).join('');

        $('qBody').innerHTML = list.length ? '<div class="row g-3">' + list.map((o) =>
            '<div class="col-md-6 col-xl-4"><div class="pb-queue-card h-100 d-flex flex-column">' +
                '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">' +
                    '<div><div class="pb-queue-number tabular-nums">#' + esc(o.queue_number) + '</div><div class="small text-secondary">' + timeOf(o) + ' WIB</div></div>' +
                    '<div class="text-end d-grid gap-1">' + statusBadge(o) + payBadge(o) + '</div>' +
                '</div>' +
                '<div class="border-top border-bottom py-2 my-2 small">' +
                    '<div class="fw-semibold text-dark">' + esc(o.customer_name) + '</div>' +
                    '<div class="text-secondary d-flex justify-content-between mt-1"><span>' + o.total_items + ' item &middot; ' + esc(o.payment_method) + '</span><strong class="text-dark tabular-nums">' + rp(o.total) + '</strong></div>' +
                '</div>' +
                '<div class="d-flex flex-wrap gap-2 mt-auto pt-1">' + detailBtn(o, 'Detail') + '</div>' +
            '</div></div>'
        ).join('') + '</div>' : '<div class="pb-admin-card p-5 text-center text-secondary small">Belum ada pesanan pada kategori antrean ini untuk hari ini.</div>';
    }

    /* ------------------------------ Menu ------------------------------ */
    function renderMenu() {
        const products = D.products;
        const categories = D.categories;
        const labels = D.labels;
        const tab = ['products', 'categories', 'labels'].includes(params.get('tab')) ? params.get('tab') : 'products';

        $('mnSubtitle').textContent = isOwner
            ? 'Manage products, categories, nutrition metadata, local photos, and menu labels. (Demo: changes are not saved.)'
            : 'Read-only catalog view for Staff.';
        if (!isOwner) {
            $('mnReadOnlyBadge').classList.remove('d-none');
            const modals = $('mnModals');
            if (modals) modals.remove();
        }

        $('mnTabs').innerHTML = [['products', 'Produk', products.length], ['categories', 'Kategori', categories.length], ['labels', 'Label', labels.length]].map(([k, l, n]) =>
            '<li class="nav-item"><a class="nav-link ' + (tab === k ? 'active' : '') + '" href="/admin/menu?tab=' + k + '">' + l + ' (' + n + ')</a></li>'
        ).join('');

        const addBtn = (id, label) => isOwner ? '<button type="button" class="btn pb-btn-primary btn-sm" id="' + id + '"><i class="bi bi-plus-lg me-1"></i>' + label + '</button>' : '';
        const delBtn = '<button type="button" class="btn btn-outline-danger btn-sm pb-demo-blocked-btn">Hapus</button>';
        let html = '';

        if (tab === 'products') {
            html = '<div class="pb-admin-card"><div class="pb-admin-card-header d-flex justify-content-between align-items-center"><h2 class="h6 fw-bold mb-0">Daftar Produk Aktif</h2>' + addBtn('pbBtnAddProduct', 'Tambah Produk') + '</div>' +
                '<div class="table-responsive"><table class="table pb-table align-middle mb-0"><thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Nutrisi</th><th>Status</th>' + (isOwner ? '<th class="text-end">Aksi</th>' : '') + '</tr></thead><tbody>' +
                products.map((p) => {
                    const lbls = p.labels.length ? '<div class="d-flex flex-wrap gap-1 mt-1">' + p.labels.map((l) => '<span class="pb-global-label">' + esc(l.name) + '</span>').join('') + '</div>' : '';
                    const payload = JSON.stringify({ id: p.id, category_id: p.category_id, code: p.code, name: p.name, description: p.description || '', price: p.price, availability: p.availability, protein_g: p.protein_g, calories_kcal: p.calories_kcal, added_sugar_g: p.added_sugar_g, label_ids: p.labels.map((l) => l.id) });
                    return '<tr><td><div class="d-flex align-items-center gap-3"><img src="' + esc(p.image_url) + '" alt="' + esc(p.name) + '" class="pb-admin-thumb"><div><div class="fw-semibold text-dark">' + esc(p.name) + '</div><div class="text-muted" style="font-size: 0.74rem;">' + esc(p.code) + '</div>' + lbls + '</div></div></td>' +
                        '<td class="small">' + esc(p.category_name) + '</td>' +
                        '<td class="fw-semibold tabular-nums small">' + rp(p.price) + '</td>' +
                        '<td class="small">' + p.nutrition.map((n) => '<span class="d-inline-block me-2 text-secondary">' + esc(n.text) + '</span>').join('') + '</td>' +
                        '<td><span class="pb-avail-pill ' + (p.availability === 'Tersedia' ? 'is-avail' : 'is-soldout') + '">' + esc(p.availability) + '</span></td>' +
                        (isOwner ? '<td class="text-end text-nowrap"><button type="button" class="btn btn-light border btn-sm pb-edit-product-btn" data-product="' + esc(payload) + '">Edit</button> ' + delBtn + '</td>' : '') + '</tr>';
                }).join('') + '</tbody></table></div></div>';
        } else if (tab === 'categories') {
            html = '<div class="pb-admin-card"><div class="pb-admin-card-header d-flex justify-content-between align-items-center"><h2 class="h6 fw-bold mb-0">Daftar Kategori</h2>' + addBtn('pbBtnAddCategory', 'Tambah Kategori') + '</div>' +
                '<div class="table-responsive"><table class="table pb-table align-middle mb-0"><thead><tr><th>Urutan</th><th>Nama Kategori</th><th>Tipe Nutrisi</th><th>Produk Aktif</th><th>Total Relasi Produk</th>' + (isOwner ? '<th class="text-end">Aksi</th>' : '') + '</tr></thead><tbody>' +
                categories.map((c) => {
                    const payload = JSON.stringify({ id: c.id, name: c.name, is_beverage: c.is_beverage, sort_order: c.sort_order });
                    return '<tr><td class="tabular-nums">' + c.sort_order + '</td><td class="fw-semibold text-dark">' + esc(c.name) + '</td>' +
                        '<td class="small">' + (c.is_beverage === 1 ? 'Minuman (Protein, Kalori, Added Sugar)' : 'Makanan (Protein &amp; Kalori saja)') + '</td>' +
                        '<td class="tabular-nums">' + c.active_product_count + '</td><td class="tabular-nums text-secondary small">' + c.total_linked_product_count + '</td>' +
                        (isOwner ? '<td class="text-end text-nowrap"><button type="button" class="btn btn-light border btn-sm pb-edit-category-btn" data-category="' + esc(payload) + '">Edit</button> ' + delBtn + '</td>' : '') + '</tr>';
                }).join('') + '</tbody></table></div></div>';
        } else {
            html = '<div class="pb-admin-card"><div class="pb-admin-card-header d-flex justify-content-between align-items-center"><h2 class="h6 fw-bold mb-0">Daftar Label Menu (Satu Gaya Global)</h2>' + addBtn('pbBtnAddLabel', 'Tambah Label') + '</div>' +
                '<div class="table-responsive"><table class="table pb-table align-middle mb-0"><thead><tr><th>Preview Gaya Global</th><th>Nama Label</th><th>Dipakai Produk Aktif</th>' + (isOwner ? '<th class="text-end">Aksi</th>' : '') + '</tr></thead><tbody>' +
                labels.map((l) =>
                    '<tr><td><span class="pb-global-label">' + esc(l.name) + '</span></td><td class="fw-semibold text-dark">' + esc(l.name) + '</td><td class="tabular-nums">' + l.product_count + ' produk</td>' +
                    (isOwner ? '<td class="text-end text-nowrap"><button type="button" class="btn btn-light border btn-sm pb-edit-label-btn" data-label="' + esc(JSON.stringify({ id: l.id, name: l.name })) + '">Edit</button> ' + delBtn + '</td>' : '') + '</tr>'
                ).join('') + '</tbody></table></div></div>';
        }
        $('mnBody').innerHTML = html;

        if (isOwner) {
            const sel = $('pmCategory');
            if (sel) sel.innerHTML = categories.map((c) => '<option value="' + c.id + '" data-is-beverage="' + c.is_beverage + '">' + esc(c.name) + '</option>').join('');
            const wrap = document.querySelector('#pbProductModal .d-flex.flex-wrap.gap-3');
            if (wrap) wrap.innerHTML = labels.map((l) => '<label class="form-check-label small d-flex align-items-center gap-1"><input type="checkbox" name="label_ids[]" value="' + l.id + '" class="form-check-input pm-label-check"><span>' + esc(l.name) + '</span></label>').join('');
        }
    }

    /* ------------------------------ Inventory (read-only) ------------------------------ */
    function renderInventory() {
        const products = D.products;
        const counts = D.availabilityCounts();
        $('invAvailBadge').textContent = 'Tersedia: ' + counts.available_count;
        $('invSoldOutBadge').textContent = 'Sold Out: ' + counts.sold_out_count;
        $('invCategoryFilter').insertAdjacentHTML('beforeend', D.categories.map((c) => '<option value="' + c.id + '">' + esc(c.name) + '</option>').join(''));
        $('invBody').innerHTML = products.map((p) => {
            const avail = p.availability === 'Tersedia';
            return '<tr data-inv-row data-cat-id="' + p.category_id + '" data-name="' + esc(p.name.toLowerCase()) + '">' +
                '<td><div class="d-flex align-items-center gap-3"><img src="' + esc(p.image_url) + '" alt="' + esc(p.name) + '" class="pb-admin-thumb"><div><div class="fw-semibold text-dark">' + esc(p.name) + '</div><div class="text-muted" style="font-size: 0.74rem;">' + esc(p.code) + '</div></div></div></td>' +
                '<td class="small">' + esc(p.category_name) + '</td>' +
                '<td class="small fw-semibold tabular-nums">' + rp(p.price) + '</td>' +
                '<td><span class="pb-avail-pill ' + (avail ? 'is-avail' : 'is-soldout') + '" id="invStatusPill-' + p.id + '">' + esc(p.availability) + '</span></td>' +
                '<td class="text-end"><div class="form-check form-switch d-inline-flex align-items-center gap-2 justify-content-end mb-0">' +
                    '<input class="form-check-input pb-inv-switch" type="checkbox" role="switch" id="invSwitch-' + p.id + '" data-product-id="' + p.id + '" ' + (avail ? 'checked' : '') + ' disabled title="Read-only in demo">' +
                    '<label class="form-check-label small text-secondary" for="invSwitch-' + p.id + '">' + esc(p.availability) + '</label>' +
                '</div></td></tr>';
        }).join('');
    }

    D.ready.then(() => {
        if ($('dbMetrics')) renderDashboard();
        if ($('ordBody')) renderOrders();
        if ($('qBody')) renderQueue();
        if ($('mnBody')) renderMenu();
        if ($('invBody')) renderInventory();
    }).catch(() => {
        const main = document.querySelector('.admin-content');
        if (main) main.insertAdjacentHTML('afterbegin', '<div class="alert alert-danger small">Demo data could not be loaded. Please refresh the page.</div>');
    });
})();
