(function () {
    'use strict';

    // DEMO: static build. Data comes from window.DemoData. Order statuses, availability and menu data are
    // read-only; menu "save/delete" actions only show a demo notice and never persist anything.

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

    function showAdminToast(message, type) {
        const container = document.getElementById('pbAdminToastContainer');
        if (!container || typeof bootstrap === 'undefined') return;
        const bgClass = type === 'danger' ? 'text-bg-danger' : (type === 'success' ? 'text-bg-success' : 'text-bg-dark');
        const el = document.createElement('div');
        el.className = 'toast align-items-center border-0 ' + bgClass;
        el.innerHTML =
            '<div class="d-flex">' +
                '<div class="toast-body small">' + escapeHtml(message) + '</div>' +
                '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>' +
            '</div>';
        container.appendChild(el);
        const t = new bootstrap.Toast(el, { delay: 3200 });
        t.show();
        el.addEventListener('hidden.bs.toast', () => el.remove());
    }

    window.ProbiteAdminUI = { escapeHtml, formatRupiah, showAdminToast };

    // Order Detail Modal (read-only)
    const orderModalEl = document.getElementById('pbAdminOrderModal');
    const orderModal = orderModalEl ? new bootstrap.Modal(orderModalEl) : null;

    async function openOrderDetail(orderId) {
        if (!orderModal) return;
        const titleEl = document.getElementById('aoModalTitle');
        const bodyEl = document.getElementById('aoModalBody');
        titleEl.textContent = 'Detail Pesanan';
        bodyEl.innerHTML = '<div class="text-center py-4 text-secondary small">Memuat detail...</div>';
        orderModal.show();

        try {
            await window.DemoData.ready;
        } catch (err) {
            bodyEl.innerHTML = '<div class="alert alert-danger small">Data demo gagal dimuat.</div>';
            return;
        }
        const ord = window.DemoData.findOrderById(orderId);
        if (!ord) {
            bodyEl.innerHTML = '<div class="alert alert-danger small">Pesanan tidak ditemukan.</div>';
            return;
        }

        titleEl.textContent = 'Pesanan #' + ord.queue_number + ' (' + ord.order_code + ')';

        const itemsHtml = (ord.items || []).map((it) => {
            const note = it.note ? '<div class="text-muted fst-italic" style="font-size:0.75rem;">Catatan: ' + escapeHtml(it.note) + '</div>' : '';
            return (
                '<div class="d-flex justify-content-between gap-2 pb-2 mb-2 border-bottom">' +
                    '<div>' +
                        '<div class="fw-semibold text-dark">' + Number(it.quantity) + '&times; ' + escapeHtml(it.product_name_snapshot) + '</div>' +
                        '<div class="text-secondary" style="font-size:0.75rem;">' + escapeHtml(it.product_code_snapshot) + ' &middot; ' + formatRupiah(it.unit_price_snapshot) + '</div>' +
                        note +
                    '</div>' +
                    '<div class="fw-semibold tabular-nums text-nowrap">' + formatRupiah(it.line_subtotal) + '</div>' +
                '</div>'
            );
        }).join('');

        bodyEl.innerHTML =
            '<div class="pb-cream-box rounded-3 p-3 mb-3 small d-grid gap-1">' +
                '<div class="d-flex justify-content-between"><span class="text-secondary">Pelanggan</span><strong>' + escapeHtml(ord.customer_name) + '</strong></div>' +
                '<div class="d-flex justify-content-between"><span class="text-secondary">Waktu</span><span class="tabular-nums">' + escapeHtml(ord.created_at) + '</span></div>' +
                '<div class="d-flex justify-content-between"><span class="text-secondary">Metode Bayar</span><span>' + escapeHtml(ord.payment_method) + '</span></div>' +
                '<div class="d-flex justify-content-between align-items-center mt-1"><span class="text-secondary">Status Bayar</span><span class="pb-pay-badge" data-payment="' + escapeHtml(ord.payment_status) + '">' + escapeHtml(ord.payment_status) + '</span></div>' +
                '<div class="d-flex justify-content-between align-items-center"><span class="text-secondary">Status Pesanan</span><span class="pb-order-badge" data-status="' + escapeHtml(ord.order_status) + '">' + escapeHtml(ord.order_status) + '</span></div>' +
            '</div>' +
            '<div class="fw-semibold small mb-2">Snapshot Item Pesanan</div>' +
            '<div class="small mb-3">' + itemsHtml + '</div>' +
            '<div class="small d-grid gap-1 tabular-nums mb-3">' +
                '<div class="d-flex justify-content-between text-secondary"><span>Subtotal</span><span>' + formatRupiah(ord.subtotal) + '</span></div>' +
                '<div class="d-flex justify-content-between text-secondary"><span>Pajak (' + Math.round(Number(ord.tax_rate) * 100) + '%)</span><span>' + formatRupiah(ord.tax_amount) + '</span></div>' +
                '<div class="d-flex justify-content-between fw-bold fs-6 text-dark border-top pt-2"><span>Total</span><span>' + formatRupiah(ord.total) + '</span></div>' +
            '</div>' +
            '<div class="small text-muted border-top pt-2">Mode demo: status pesanan bersifat tetap (read-only).</div>';
    }

    document.addEventListener('click', (e) => {
        const viewBtn = e.target.closest('.pb-view-order-btn');
        if (viewBtn) {
            openOrderDetail(viewBtn.getAttribute('data-order-id'));
            return;
        }
        const demoBtn = e.target.closest('.pb-demo-blocked-btn');
        if (demoBtn) {
            showAdminToast('Demo only — this action is disabled and nothing is saved.', 'dark');
        }
    });

    // Inventory Client-Side Search & Category Filter
    const invSearch = document.getElementById('invSearchInput');
    const invCat = document.getElementById('invCategoryFilter');
    function filterInventory() {
        const q = (invSearch ? invSearch.value : '').trim().toLowerCase();
        const cid = invCat ? invCat.value : 'all';
        document.querySelectorAll('[data-inv-row]').forEach((row) => {
            const matchName = q === '' || (row.getAttribute('data-name') || '').includes(q);
            const matchCat = cid === 'all' || String(row.getAttribute('data-cat-id')) === String(cid);
            row.classList.toggle('d-none', !(matchName && matchCat));
        });
    }
    if (invSearch) invSearch.addEventListener('input', filterInventory);
    if (invCat) invCat.addEventListener('change', filterInventory);

    // Owner Menu modals (inspect only; saving is disabled in the demo)
    const prodModalEl = document.getElementById('pbProductModal');
    const prodModal = prodModalEl ? new bootstrap.Modal(prodModalEl) : null;
    const pmCategory = document.getElementById('pmCategory');
    const pmAddedSugarGroup = document.getElementById('pmAddedSugarGroup');

    function syncAddedSugarFieldVisibility() {
        if (!pmCategory || !pmAddedSugarGroup) return;
        const opt = pmCategory.options[pmCategory.selectedIndex];
        const isBev = opt && opt.getAttribute('data-is-beverage') === '1';
        pmAddedSugarGroup.classList.toggle('d-none', !isBev);
    }

    if (pmCategory) {
        pmCategory.addEventListener('change', syncAddedSugarFieldVisibility);
    }

    function openAddProduct() {
        const form = document.getElementById('pbProductForm');
        form.reset();
        document.getElementById('pmTitle').textContent = 'Tambah Produk Baru';
        document.getElementById('pmImageHint').textContent = 'Mode demo: unggah foto dinonaktifkan.';
        document.querySelectorAll('.pm-label-check').forEach((c) => { c.checked = false; });
        syncAddedSugarFieldVisibility();
        prodModal.show();
    }

    function openEditProduct(btn) {
        const p = JSON.parse(btn.getAttribute('data-product') || '{}');
        document.getElementById('pmTitle').textContent = 'Edit Produk — ' + p.name;
        document.getElementById('pmCode').value = p.code || '';
        document.getElementById('pmName').value = p.name || '';
        document.getElementById('pmCategory').value = String(p.category_id || '');
        document.getElementById('pmPrice').value = p.price || '';
        document.getElementById('pmAvailability').value = p.availability || 'Tersedia';
        document.getElementById('pmDescription').value = p.description || '';
        document.getElementById('pmProtein').value = p.protein_g !== null ? p.protein_g : '';
        document.getElementById('pmCalories').value = p.calories_kcal !== null ? p.calories_kcal : '';
        document.getElementById('pmAddedSugar').value = p.added_sugar_g !== null ? p.added_sugar_g : '0';
        document.getElementById('pmImage').value = '';
        document.getElementById('pmImageHint').textContent = 'Mode demo: foto produk saat ini tidak diubah.';
        const selectedLabels = new Set((p.label_ids || []).map(Number));
        document.querySelectorAll('.pm-label-check').forEach((c) => {
            c.checked = selectedLabels.has(Number(c.value));
        });
        syncAddedSugarFieldVisibility();
        prodModal.show();
    }

    const catModalEl = document.getElementById('pbCategoryModal');
    const catModal = catModalEl ? new bootstrap.Modal(catModalEl) : null;
    const lblModalEl = document.getElementById('pbLabelModal');
    const lblModal = lblModalEl ? new bootstrap.Modal(lblModalEl) : null;

    document.addEventListener('click', (e) => {
        if (e.target.closest('#pbBtnAddProduct') && prodModal) { openAddProduct(); return; }
        const editProd = e.target.closest('.pb-edit-product-btn');
        if (editProd && prodModal) { openEditProduct(editProd); return; }

        if (e.target.closest('#pbBtnAddCategory') && catModal) {
            document.getElementById('pbCategoryForm').reset();
            document.getElementById('cmTitle').textContent = 'Tambah Kategori';
            catModal.show();
            return;
        }
        const editCat = e.target.closest('.pb-edit-category-btn');
        if (editCat && catModal) {
            const c = JSON.parse(editCat.getAttribute('data-category') || '{}');
            document.getElementById('cmTitle').textContent = 'Edit Kategori';
            document.getElementById('cmName').value = c.name || '';
            document.getElementById('cmSort').value = c.sort_order ?? 0;
            document.getElementById('cmIsBeverage').checked = Number(c.is_beverage) === 1;
            catModal.show();
            return;
        }

        if (e.target.closest('#pbBtnAddLabel') && lblModal) {
            document.getElementById('pbLabelForm').reset();
            document.getElementById('lmTitle').textContent = 'Tambah Label';
            lblModal.show();
            return;
        }
        const editLbl = e.target.closest('.pb-edit-label-btn');
        if (editLbl && lblModal) {
            const l = JSON.parse(editLbl.getAttribute('data-label') || '{}');
            document.getElementById('lmTitle').textContent = 'Edit Label';
            document.getElementById('lmName').value = l.name || '';
            lblModal.show();
        }
    });

    // Menu forms: never submitted anywhere in the demo.
    [['pbProductForm', prodModal], ['pbCategoryForm', catModal], ['pbLabelForm', lblModal]].forEach(([id, modal]) => {
        const form = document.getElementById(id);
        if (!form) return;
        form.setAttribute('novalidate', 'novalidate');
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (modal) modal.hide();
            showAdminToast('Demo only — changes are not saved.', 'dark');
        });
    });
})();
