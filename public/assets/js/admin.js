(function () {
    'use strict';

    const cfg = window.PROBITE_ADMIN || { baseUrl: '', csrfToken: '' };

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

    async function adminPost(path, payload) {
        const res = await fetch(apiUrl(path), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-Token': cfg.csrfToken || '',
            },
            body: JSON.stringify(payload || {}),
        });
        const data = await res.json();
        if (res.status === 401) {
            window.location.href = apiUrl('/admin/login' + (data.expired ? '?expired=1' : ''));
            return null;
        }
        return { ok: res.ok && data.ok, status: res.status, data };
    }

    // Order Detail Modal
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
            const res = await fetch(apiUrl('/admin/api/orders/' + orderId), {
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (res.status === 401) {
                window.location.href = apiUrl('/admin/login' + (data.expired ? '?expired=1' : ''));
                return;
            }
            if (!res.ok || !data.ok) {
                bodyEl.innerHTML = '<div class="alert alert-danger small">' + escapeHtml(data.message || 'Gagal memuat detail pesanan.') + '</div>';
                return;
            }

            const ord = data.order;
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

            const isFinal = ord.order_status === 'Disajikan' || ord.order_status === 'Dibatalkan';
            let actionsHtml = '';
            if (ord.payment_status === 'Belum Dibayar' && !isFinal) {
                actionsHtml += '<button type="button" class="btn btn-outline-success btn-sm pb-mark-paid-btn" data-order-id="' + ord.id + '">Tandai Lunas</button>';
            }
            (data.allowed_next_statuses || []).forEach((st) => {
                const cls = st.status === 'Dibatalkan' ? 'btn-outline-danger' : 'pb-btn-primary';
                const dis = st.allowed ? '' : 'disabled title="' + escapeHtml(st.reason) + '"';
                actionsHtml += '<button type="button" class="btn ' + cls + ' btn-sm pb-status-btn" data-order-id="' + ord.id + '" data-target-status="' + escapeHtml(st.status) + '" ' + dis + '>' + (st.status === 'Dibatalkan' ? 'Batalkan' : '&rarr; ' + escapeHtml(st.status)) + '</button>';
            });

            bodyEl.innerHTML =
                '<div class="pb-cream-box rounded-3 p-3 mb-3 small d-grid gap-1">' +
                    '<div class="d-flex justify-content-between"><span class="text-secondary">Pelanggan</span><strong>' + escapeHtml(ord.customer_name) + '</strong></div>' +
                    '<div class="d-flex justify-content-between"><span class="text-secondary">WhatsApp</span><span>' + escapeHtml(ord.whatsapp || '-') + '</span></div>' +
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
                (actionsHtml ? '<div class="d-flex flex-wrap gap-2 pt-2 border-top">' + actionsHtml + '</div>' : '<div class="small text-muted border-top pt-2">Status pesanan sudah final.</div>');
        } catch (err) {
            bodyEl.innerHTML = '<div class="alert alert-danger small">Terjadi kesalahan jaringan.</div>';
        }
    }

    // Delegated Order Actions
    document.addEventListener('click', async (e) => {
        const viewBtn = e.target.closest('.pb-view-order-btn');
        if (viewBtn) {
            openOrderDetail(viewBtn.getAttribute('data-order-id'));
            return;
        }

        const payBtn = e.target.closest('.pb-mark-paid-btn');
        if (payBtn) {
            const oid = payBtn.getAttribute('data-order-id');
            if (!confirm('Tandai pembayaran pesanan ini menjadi Lunas? Status Lunas akan terkunci.')) return;
            payBtn.disabled = true;
            const res = await adminPost('/admin/api/orders/' + oid + '/pay', {});
            if (!res) return;
            if (!res.ok) {
                showAdminToast(res.data.message || 'Gagal menandai Lunas.', 'danger');
                payBtn.disabled = false;
                return;
            }
            showAdminToast('Pembayaran berhasil ditandai Lunas.', 'success');
            setTimeout(() => window.location.reload(), 450);
            return;
        }

        const statusBtn = e.target.closest('.pb-status-btn');
        if (statusBtn) {
            const oid = statusBtn.getAttribute('data-order-id');
            const target = statusBtn.getAttribute('data-target-status');
            if (target === 'Dibatalkan' && !confirm('Batalkan pesanan ini? Status Dibatalkan bersifat final dan nomor antrean tidak dipakai ulang.')) {
                return;
            }
            statusBtn.disabled = true;
            const res = await adminPost('/admin/api/orders/' + oid + '/status', { order_status: target });
            if (!res) return;
            if (!res.ok) {
                showAdminToast(res.data.message || 'Gagal mengubah status pesanan.', 'danger');
                statusBtn.disabled = false;
                return;
            }
            showAdminToast('Status pesanan diperbarui menjadi ' + target + '.', 'success');
            setTimeout(() => window.location.reload(), 450);
            return;
        }
    });

    // Module 5: Inventory Availability Switch (Tersedia / Sold Out ONLY)
    document.querySelectorAll('.pb-inv-switch').forEach((sw) => {
        sw.addEventListener('change', async () => {
            const pid = sw.getAttribute('data-product-id');
            const availability = sw.checked ? 'Tersedia' : 'Sold Out';
            sw.disabled = true;
            const res = await adminPost('/admin/api/inventory/' + pid + '/availability', { availability });
            sw.disabled = false;
            if (!res || !res.ok) {
                sw.checked = !sw.checked;
                showAdminToast((res && res.data && res.data.message) || 'Gagal mengubah ketersediaan.', 'danger');
                return;
            }
            const pill = document.getElementById('invStatusPill-' + pid);
            if (pill) {
                pill.textContent = availability;
                pill.className = 'pb-avail-pill ' + (availability === 'Tersedia' ? 'is-avail' : 'is-soldout');
            }
            const lbl = sw.nextElementSibling;
            if (lbl) lbl.textContent = availability;
            if (res.data.counts) {
                const avBadge = document.getElementById('invAvailBadge');
                const soBadge = document.getElementById('invSoldOutBadge');
                if (avBadge) avBadge.textContent = 'Tersedia: ' + res.data.counts.available_count;
                if (soBadge) soBadge.textContent = 'Sold Out: ' + res.data.counts.sold_out_count;
            }
            showAdminToast('Status diperbarui menjadi ' + availability + '.', 'success');
        });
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

    // Module 4: Owner Menu CRUD Modals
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

    const btnAddProduct = document.getElementById('pbBtnAddProduct');
    if (btnAddProduct && prodModal) {
        btnAddProduct.addEventListener('click', () => {
            const form = document.getElementById('pbProductForm');
            form.action = apiUrl('/admin/menu/products/create');
            form.reset();
            document.getElementById('pmTitle').textContent = 'Tambah Produk Baru';
            document.getElementById('pmImage').required = true;
            document.getElementById('pmImageHint').textContent = 'Wajib unggah file foto lokal (JPG/PNG/WEBP, maks 2MB).';
            document.querySelectorAll('.pm-label-check').forEach((c) => { c.checked = false; });
            syncAddedSugarFieldVisibility();
            prodModal.show();
        });
    }

    document.querySelectorAll('.pb-edit-product-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!prodModal) return;
            const p = JSON.parse(btn.getAttribute('data-product') || '{}');
            const form = document.getElementById('pbProductForm');
            form.action = apiUrl('/admin/menu/products/' + p.id + '/update');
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
            document.getElementById('pmImage').required = false;
            document.getElementById('pmImageHint').textContent = 'Biarkan kosong bila tetap menggunakan foto lokal saat ini.';
            const selectedLabels = new Set((p.label_ids || []).map(Number));
            document.querySelectorAll('.pm-label-check').forEach((c) => {
                c.checked = selectedLabels.has(Number(c.value));
            });
            syncAddedSugarFieldVisibility();
            prodModal.show();
        });
    });

    const catModalEl = document.getElementById('pbCategoryModal');
    const catModal = catModalEl ? new bootstrap.Modal(catModalEl) : null;
    const btnAddCat = document.getElementById('pbBtnAddCategory');
    if (btnAddCat && catModal) {
        btnAddCat.addEventListener('click', () => {
            const form = document.getElementById('pbCategoryForm');
            form.action = apiUrl('/admin/menu/categories/create');
            form.reset();
            document.getElementById('cmTitle').textContent = 'Tambah Kategori';
            catModal.show();
        });
    }
    document.querySelectorAll('.pb-edit-category-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!catModal) return;
            const c = JSON.parse(btn.getAttribute('data-category') || '{}');
            const form = document.getElementById('pbCategoryForm');
            form.action = apiUrl('/admin/menu/categories/' + c.id + '/update');
            document.getElementById('cmTitle').textContent = 'Edit Kategori';
            document.getElementById('cmName').value = c.name || '';
            document.getElementById('cmSort').value = c.sort_order ?? 0;
            document.getElementById('cmIsBeverage').checked = Number(c.is_beverage) === 1;
            catModal.show();
        });
    });

    const lblModalEl = document.getElementById('pbLabelModal');
    const lblModal = lblModalEl ? new bootstrap.Modal(lblModalEl) : null;
    const btnAddLbl = document.getElementById('pbBtnAddLabel');
    if (btnAddLbl && lblModal) {
        btnAddLbl.addEventListener('click', () => {
            const form = document.getElementById('pbLabelForm');
            form.action = apiUrl('/admin/menu/labels/create');
            form.reset();
            document.getElementById('lmTitle').textContent = 'Tambah Label';
            lblModal.show();
        });
    }
    document.querySelectorAll('.pb-edit-label-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!lblModal) return;
            const l = JSON.parse(btn.getAttribute('data-label') || '{}');
            const form = document.getElementById('pbLabelForm');
            form.action = apiUrl('/admin/menu/labels/' + l.id + '/update');
            document.getElementById('lmTitle').textContent = 'Edit Label';
            document.getElementById('lmName').value = l.name || '';
            lblModal.show();
        });
    });
})();
