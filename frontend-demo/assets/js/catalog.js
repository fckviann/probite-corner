(function () {
    'use strict';

    // DEMO: static build. Catalog comes from window.DemoData (data/catalog.json); checkout is simulated locally.
    const {
        escapeHtml,
        formatRupiah,
        showToast,
        readCart,
        writeCart,
        syncHeaderCartBadge,
    } = window.ProbiteUI;
    const cfg = window.PROBITE_CONFIG || { isOpen: true, taxRate: 0.10, csrfToken: '' };

    const SVG_MINUS = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14"/></svg>';
    const SVG_PLUS = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>';
    const SVG_BAG = '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>';

    let productsMap = new Map();
    let cart = [];
    let activeCategory = 'all';
    let activeCategoryLabel = 'All dishes';
    let searchTerm = '';
    let isRestaurantOpen = Boolean(cfg.isOpen);
    let isSubmitting = false;

    function loadInitialProducts() {
        window.DemoData.products.forEach((p) => productsMap.set(Number(p.id), p));
    }

    const SVG_PLUS_LG = '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';

    // Replaces the server-rendered markup of order.php (same classes / structure).
    function renderCategoryPills() {
        const bar = document.getElementById('pbCategoryFilterBar');
        if (!bar) return;
        bar.innerHTML =
            '<button type="button" class="pb-filter-pill active" data-category-id="all" data-category-label="All dishes">All</button>' +
            window.DemoData.categories.map((c) =>
                '<button type="button" class="pb-filter-pill" data-category-id="' + c.id + '" data-category-slug="' + escapeHtml(c.slug) + '" data-category-label="' + escapeHtml(c.name) + '">' +
                    escapeHtml(c.name) +
                '</button>'
            ).join('');
    }

    function renderProductGrid() {
        const grid = document.getElementById('pbOrderGrid');
        if (!grid) return;
        const list = Array.from(productsMap.values());
        grid.innerHTML = list.map((p) => {
            const isSoldOut = p.availability === 'Sold Out';
            const nut = window.DemoData.formatCardNutrition(p);
            const labels = (p.labels && p.labels.length)
                ? '<div class="food-card-badges">' + p.labels.map((l) => '<span class="pb-global-label">' + escapeHtml(l.name) + '</span>').join('') + '</div>'
                : '';
            return (
                '<article class="food-card pb-product-col ' + (isSoldOut ? 'sold-out' : '') + '" data-product-id="' + p.id + '" data-category-id="' + p.category_id + '" data-product-name="' + escapeHtml(p.name.toLowerCase()) + '">' +
                    '<div class="food-image pb-open-detail" role="button" tabindex="0" data-product-id="' + p.id + '">' +
                        '<img src="' + escapeHtml(p.image_url) + '" alt="' + escapeHtml(p.name) + '" loading="lazy">' +
                        labels +
                        (isSoldOut ? '<span class="sold-label">Sold out</span>' : '') +
                        '<span class="food-qty-badge tabular-nums d-none" data-card-qty="' + p.id + '"></span>' +
                    '</div>' +
                    '<div class="food-info">' +
                        '<span class="category">' + escapeHtml(p.category_name) + '</span>' +
                        '<h3 class="pb-open-detail" role="button" tabindex="0" data-product-id="' + p.id + '">' + escapeHtml(p.name) + '</h3>' +
                        '<div class="food-bottom">' +
                            '<div>' +
                                '<strong class="tabular-nums">' + formatRupiah(p.price) + '</strong>' +
                                (nut ? '<small>' + escapeHtml(nut) + '</small>' : '') +
                            '</div>' +
                            '<button type="button" class="food-add-btn pb-add-btn" data-product-id="' + p.id + '" ' + (isSoldOut || !isRestaurantOpen ? 'disabled' : '') + ' aria-label="Add ' + escapeHtml(p.name) + '">' + SVG_PLUS_LG + '</button>' +
                        '</div>' +
                    '</div>' +
                '</article>'
            );
        }).join('');
    }

    function saveCart() {
        writeCart(cart);
    }

    function getCartItem(productId) {
        return cart.find((it) => it.product_id === Number(productId)) || null;
    }

    function addToCart(productId) {
        if (!isRestaurantOpen) {
            showToast('Kitchen is currently closed.', 'warning');
            return;
        }
        const prod = productsMap.get(Number(productId));
        if (!prod || prod.availability !== 'Tersedia') {
            showToast('This dish is currently sold out.', 'warning');
            return;
        }
        const existing = getCartItem(productId);
        if (existing) {
            existing.quantity += 1;
            existing.cached_name = prod.name;
            existing.cached_price = prod.price;
        } else {
            cart.push({
                product_id: prod.id,
                quantity: 1,
                note: '',
                cached_name: prod.name,
                cached_price: prod.price,
            });
        }
        saveCart();
        renderAllCartSurfaces();
    }

    function changeQty(productId, delta) {
        if (!isRestaurantOpen) return;
        const idx = cart.findIndex((it) => it.product_id === Number(productId));
        if (idx === -1) return;
        const prod = productsMap.get(Number(productId));
        if (delta > 0 && (!prod || prod.availability !== 'Tersedia')) {
            showToast('This dish is sold out.', 'warning');
            return;
        }
        cart[idx].quantity += delta;
        if (cart[idx].quantity <= 0) {
            cart.splice(idx, 1);
        }
        saveCart();
        renderAllCartSurfaces();
    }

    function removeFromCart(productId) {
        cart = cart.filter((it) => it.product_id !== Number(productId));
        saveCart();
        renderAllCartSurfaces();
    }

    function updateNote(productId, noteValue) {
        const item = getCartItem(productId);
        if (!item) return;
        item.note = String(noteValue || '').slice(0, 255);
        saveCart();
    }

    function evaluateCart() {
        let totalQty = 0;
        let subtotal = 0;
        let hasUnavailable = false;
        let priceUpdated = false;

        const enriched = cart.map((item) => {
            const prod = productsMap.get(item.product_id);
            const isDeleted = !prod;
            const isSoldOut = prod ? prod.availability !== 'Tersedia' : true;
            const name = prod ? prod.name : (item.cached_name || 'Unavailable dish');
            const unitPrice = prod ? Number(prod.price) : Number(item.cached_price || 0);
            const imageUrl = prod ? prod.image_url : '';

            if (prod && item.cached_price && Number(item.cached_price) !== unitPrice) {
                priceUpdated = true;
                item.cached_price = unitPrice;
                item.cached_name = prod.name;
            }

            if (isDeleted || isSoldOut) {
                hasUnavailable = true;
            }
            const lineSubtotal = unitPrice * item.quantity;
            totalQty += item.quantity;
            subtotal += lineSubtotal;

            return {
                ...item,
                name,
                image_url: imageUrl,
                unit_price: unitPrice,
                line_subtotal: lineSubtotal,
                is_deleted: isDeleted,
                is_sold_out: isSoldOut,
            };
        });

        if (priceUpdated) {
            saveCart();
        }

        const taxRate = Number(cfg.taxRate || 0.10);
        const taxAmount = Math.round(subtotal * taxRate);
        const total = subtotal + taxAmount;

        return { enriched, totalQty, subtotal, taxRate, taxAmount, total, hasUnavailable };
    }

    function renderCardBadges() {
        document.querySelectorAll('.pb-product-col').forEach((card) => {
            const pid = Number(card.getAttribute('data-product-id'));
            const prod = productsMap.get(pid);
            const addBtn = card.querySelector('.pb-add-btn');
            const qtyBadge = card.querySelector('[data-card-qty]');

            if (prod) {
                const isSoldOut = prod.availability !== 'Tersedia';
                card.classList.toggle('sold-out', isSoldOut);
                if (addBtn) {
                    addBtn.disabled = isSoldOut || !isRestaurantOpen;
                }
            }

            if (qtyBadge) {
                const item = getCartItem(pid);
                if (item && item.quantity > 0) {
                    qtyBadge.textContent = item.quantity + ' in cart';
                    qtyBadge.classList.remove('d-none');
                } else {
                    qtyBadge.classList.add('d-none');
                }
            }
        });
    }

    function buildCartItemsHtml(enriched) {
        if (enriched.length === 0) {
            return (
                '<div class="cart-empty">' +
                    SVG_BAG +
                    '<p>Your cart is empty</p>' +
                    '<span>Add a dish to get started.</span>' +
                '</div>'
            );
        }

        return enriched.map((it) => {
            const invalidFlag = it.is_deleted || it.is_sold_out;
            const alertLine = it.is_deleted
                ? '<div class="cart-item-alert">Removed from menu — delete to continue</div>'
                : (it.is_sold_out ? '<div class="cart-item-alert">Sold out — remove to checkout</div>' : '');
            const thumbHtml = it.image_url
                ? '<img src="' + escapeHtml(it.image_url) + '" alt="">'
                : '<div style="width:64px;height:64px;background:var(--muted);"></div>';

            return (
                '<div class="cart-item ' + (invalidFlag ? 'is-invalid' : '') + '">' +
                    thumbHtml +
                    '<div class="cart-item-body">' +
                        '<strong>' + escapeHtml(it.name) + '</strong>' +
                        '<span class="tabular-nums">' + formatRupiah(it.unit_price) + '</span>' +
                        alertLine +
                        '<div class="cart-item-controls">' +
                            '<div class="quantity">' +
                                '<button type="button" class="pb-qty-dec" data-product-id="' + it.product_id + '" ' + (!isRestaurantOpen ? 'disabled' : '') + ' aria-label="Decrease quantity">' + SVG_MINUS + '</button>' +
                                '<span class="tabular-nums">' + it.quantity + '</span>' +
                                '<button type="button" class="pb-qty-inc" data-product-id="' + it.product_id + '" ' + (!isRestaurantOpen || invalidFlag ? 'disabled' : '') + ' aria-label="Increase quantity">' + SVG_PLUS + '</button>' +
                            '</div>' +
                            '<button type="button" class="cart-remove-btn pb-remove-item" data-product-id="' + it.product_id + '">Remove</button>' +
                        '</div>' +
                        '<input type="text" class="cart-note-input pb-note-input" data-note-product-id="' + it.product_id + '" maxlength="255" placeholder="Note (optional, e.g. sauce on side)" value="' + escapeHtml(it.note) + '" ' + (!isRestaurantOpen ? 'disabled' : '') + '>' +
                    '</div>' +
                '</div>'
            );
        }).join('');
    }

    function buildTotalsHtml(summary) {
        if (summary.totalQty === 0) return '';
        return (
            '<div class="totals tabular-nums">' +
                '<div><span>Subtotal</span><span>' + formatRupiah(summary.subtotal) + '</span></div>' +
                '<div><span>Tax</span><span>' + formatRupiah(summary.taxAmount) + '</span></div>' +
                '<div class="total"><strong>Total</strong><strong>' + formatRupiah(summary.total) + '</strong></div>' +
            '</div>'
        );
    }

    function renderAllCartSurfaces() {
        const summary = evaluateCart();
        const itemsHtml = buildCartItemsHtml(summary.enriched);
        const totalsHtml = buildTotalsHtml(summary);
        const canCheckout = isRestaurantOpen && summary.totalQty > 0 && !summary.hasUnavailable;
        const itemLabel = summary.totalQty === 1 ? '1 item' : summary.totalQty + ' items';

        const dBody = document.getElementById('pbDesktopCartBody');
        const mBody = document.getElementById('pbMobileCartBody');
        const dTotals = document.getElementById('pbDesktopCartTotals');
        const mTotals = document.getElementById('pbMobileCartTotals');
        const dCount = document.getElementById('pbDesktopCartCount');
        const mCount = document.getElementById('pbMobileCartCount');
        const mTotal = document.getElementById('pbMobileCartTotal');
        const mBar = document.getElementById('pbMobileCartBar');
        const dAlert = document.getElementById('pbDesktopCartAlert');
        const mAlert = document.getElementById('pbMobileCartAlert');
        const dBtn = document.getElementById('pbDesktopCheckoutBtn');
        const mBtn = document.getElementById('pbMobileCheckoutBtn');
        const coTotal = document.getElementById('coTotalDue');

        if (dBody) dBody.innerHTML = itemsHtml;
        if (mBody) mBody.innerHTML = itemsHtml;
        if (dTotals) dTotals.innerHTML = totalsHtml;
        if (mTotals) mTotals.innerHTML = totalsHtml;
        if (dCount) dCount.textContent = itemLabel;
        if (mCount) mCount.textContent = itemLabel;
        if (mTotal) mTotal.textContent = 'View cart · ' + formatRupiah(summary.total);
        if (coTotal) coTotal.textContent = formatRupiah(summary.total);

        if (mBar) {
            mBar.classList.toggle('d-none', summary.totalQty === 0);
        }

        [dAlert, mAlert].forEach((al) => {
            if (!al) return;
            if (summary.hasUnavailable) {
                al.textContent = 'One or more items in your cart are sold out. Remove them to proceed to checkout.';
                al.classList.remove('d-none');
            } else {
                al.classList.add('d-none');
            }
        });

        [dBtn, mBtn].forEach((btn) => {
            if (!btn) return;
            btn.disabled = !canCheckout;
            btn.textContent = 'Checkout · ' + formatRupiah(summary.total);
        });

        syncHeaderCartBadge();
        renderCardBadges();
    }

    function applyCatalogFilters() {
        const q = searchTerm.trim().toLowerCase();
        let totalVisible = 0;

        document.querySelectorAll('#pbOrderGrid .pb-product-col').forEach((card) => {
            const cId = card.getAttribute('data-category-id');
            const pName = card.getAttribute('data-product-name') || '';
            const matchesCat = activeCategory === 'all' || String(activeCategory) === String(cId);
            const matchesSearch = q === '' || pName.includes(q);
            const show = matchesCat && matchesSearch;
            card.classList.toggle('d-none', !show);
            if (show) totalVisible += 1;
        });

        const titleEl = document.getElementById('pbResultTitle');
        const countEl = document.getElementById('pbResultCount');
        const emptyEl = document.getElementById('pbCatalogEmpty');

        if (titleEl) titleEl.textContent = activeCategoryLabel;
        if (countEl) countEl.textContent = totalVisible === 1 ? '1 item' : totalVisible + ' items';
        if (emptyEl) emptyEl.classList.toggle('d-none', totalVisible > 0);
    }

    // Demo: the catalog is static (data/catalog.json); nothing to sync.
    async function syncCatalogFromServer() {}

    // Mobile Cart Drawer
    const drawerBackdrop = document.getElementById('pbMobileDrawerBackdrop');
    const drawerClose = document.getElementById('pbMobileDrawerClose');
    const mobileBar = document.getElementById('pbMobileCartBar');
    const headerCartLink = document.getElementById('pbHeaderCartLink');

    function setMobileDrawerOpen(open) {
        if (!drawerBackdrop) return;
        drawerBackdrop.classList.toggle('d-none', !open);
    }

    if (mobileBar) {
        mobileBar.addEventListener('click', () => setMobileDrawerOpen(true));
    }
    if (drawerClose) {
        drawerClose.addEventListener('click', () => setMobileDrawerOpen(false));
    }
    if (drawerBackdrop) {
        drawerBackdrop.addEventListener('click', (e) => {
            if (e.target === drawerBackdrop) setMobileDrawerOpen(false);
        });
    }
    if (headerCartLink) {
        headerCartLink.addEventListener('click', (e) => {
            if (window.innerWidth <= 960) {
                e.preventDefault();
                setMobileDrawerOpen(true);
            }
        });
    }

    // Product Detail Modal
    const detailModalEl = document.getElementById('pbProductDetailModal');
    const detailCloseBtn = document.getElementById('pbDetailCloseBtn');
    const detailAddBtn = document.getElementById('pbDetailAddBtn');
    let detailProductId = null;

    function closeDetailModal() {
        if (detailModalEl) detailModalEl.classList.add('d-none');
    }

    function openProductDetail(productId) {
        const prod = productsMap.get(Number(productId));
        if (!prod || !detailModalEl) return;
        detailProductId = prod.id;

        document.getElementById('pbDetailCat').textContent = prod.category_name;
        document.getElementById('pbDetailImg').src = prod.image_url;
        document.getElementById('pbDetailImg').alt = prod.name;
        document.getElementById('pbDetailName').textContent = prod.name;
        document.getElementById('pbDetailDesc').textContent = prod.description || '';

        const lblWrap = document.getElementById('pbDetailLabels');
        lblWrap.innerHTML = (prod.labels || []).map((l) => '<span class="pb-global-label">' + escapeHtml(l.name) + '</span>').join('');

        const nutWrap = document.getElementById('pbDetailNutrition');
        nutWrap.innerHTML = (prod.nutrition || []).map((n) => '<span>' + escapeHtml(n.text) + '</span>').join('');

        const isSoldOut = prod.availability !== 'Tersedia';
        detailAddBtn.disabled = isSoldOut || !isRestaurantOpen;
        detailAddBtn.textContent = isSoldOut
            ? 'Sold out'
            : (!isRestaurantOpen ? 'Kitchen closed' : 'Add to order · ' + formatRupiah(prod.price));

        detailModalEl.classList.remove('d-none');
    }

    if (detailCloseBtn) detailCloseBtn.addEventListener('click', closeDetailModal);
    if (detailModalEl) {
        detailModalEl.addEventListener('click', (e) => {
            if (e.target === detailModalEl) closeDetailModal();
        });
    }
    if (detailAddBtn) {
        detailAddBtn.addEventListener('click', () => {
            if (detailProductId) {
                addToCart(detailProductId);
                closeDetailModal();
                showToast('Added to your order.', 'success');
            }
        });
    }

    // Checkout Modal
    const checkoutModalEl = document.getElementById('pbCheckoutModal');
    const checkoutCloseBtn = document.getElementById('pbCheckoutCloseBtn');
    const checkoutForm = document.getElementById('pbCheckoutForm');
    const checkoutError = document.getElementById('pbCheckoutError');
    const submitBtn = document.getElementById('pbConfirmSubmitBtn');

    function closeCheckoutModal() {
        if (checkoutModalEl && !isSubmitting) {
            checkoutModalEl.classList.add('d-none');
        }
    }

    async function openCheckoutModal() {
        await syncCatalogFromServer();
        const summary = evaluateCart();
        if (!isRestaurantOpen) {
            showToast('Kitchen is currently closed.', 'warning');
            return;
        }
        if (summary.totalQty === 0) {
            showToast('Your cart is empty.', 'warning');
            return;
        }
        if (summary.hasUnavailable) {
            showToast('Remove sold-out items from your cart first.', 'warning');
            return;
        }
        setMobileDrawerOpen(false);
        checkoutError.classList.add('d-none');
        document.getElementById('coTotalDue').textContent = formatRupiah(summary.total);
        checkoutModalEl.classList.remove('d-none');
        const firstOption = checkoutForm.querySelector('input[name="payment_method"]');
        if (firstOption) firstOption.focus();
    }

    if (checkoutCloseBtn) checkoutCloseBtn.addEventListener('click', closeCheckoutModal);
    if (checkoutModalEl) {
        checkoutModalEl.addEventListener('click', (e) => {
            if (e.target === checkoutModalEl) closeCheckoutModal();
        });
    }

    if (checkoutForm) {
        checkoutForm.addEventListener('submit', (e) => {
            e.preventDefault();
            if (isSubmitting) return;
            checkoutError.classList.add('d-none');

            const pmInput = checkoutForm.querySelector('input[name="payment_method"]:checked');
            const paymentMethod = pmInput ? pmInput.value : '';
            if (paymentMethod !== 'Bayar di Kasir' && paymentMethod !== 'Bayar di Tempat') {
                checkoutError.textContent = 'Please select a payment method.';
                checkoutError.classList.remove('d-none');
                return;
            }

            const summary = evaluateCart();
            if (summary.totalQty === 0 || summary.hasUnavailable) {
                checkoutError.textContent = 'Please review your cart (one or more items are unavailable).';
                checkoutError.classList.remove('d-none');
                return;
            }

            isSubmitting = true;
            submitBtn.disabled = true;
            try {
                // Demo: order is stored in this browser only (localStorage). No payment, no server.
                const order = window.DemoData.createLocalOrder(summary.enriched, paymentMethod);
                if (!order) {
                    checkoutError.textContent = 'Unable to place the demo order.';
                    checkoutError.classList.remove('d-none');
                    return;
                }
                try {
                    localStorage.setItem('probite_last_order_today', JSON.stringify({
                        date: order.order_date,
                        queue: order.queue_number,
                        code: order.order_code,
                    }));
                } catch (err) { /* ignore */ }
                cart = [];
                saveCart();
                window.location.href = '/receipt/' + encodeURIComponent(order.order_code);
            } finally {
                isSubmitting = false;
                submitBtn.disabled = false;
            }
        });
    }

    // Escape key closes open modals/drawers
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeDetailModal();
            closeCheckoutModal();
            setMobileDrawerOpen(false);
        }
    });

    // Delegated clicks for catalog & cart controls
    document.addEventListener('click', (e) => {
        const addBtn = e.target.closest('.pb-add-btn');
        if (addBtn) {
            addToCart(addBtn.getAttribute('data-product-id'));
            return;
        }
        const incBtn = e.target.closest('.pb-qty-inc');
        if (incBtn) {
            changeQty(incBtn.getAttribute('data-product-id'), 1);
            return;
        }
        const decBtn = e.target.closest('.pb-qty-dec');
        if (decBtn) {
            changeQty(decBtn.getAttribute('data-product-id'), -1);
            return;
        }
        const rmBtn = e.target.closest('.pb-remove-item');
        if (rmBtn) {
            removeFromCart(rmBtn.getAttribute('data-product-id'));
            return;
        }
        const detailTrigger = e.target.closest('.pb-open-detail');
        if (detailTrigger) {
            openProductDetail(detailTrigger.getAttribute('data-product-id'));
            return;
        }
        const openCo = e.target.closest('.pb-open-checkout-btn');
        if (openCo) {
            openCheckoutModal();
        }
    });

    document.addEventListener('input', (e) => {
        const noteEl = e.target.closest('.pb-note-input');
        if (noteEl) {
            updateNote(noteEl.getAttribute('data-note-product-id'), noteEl.value);
        }
    });

    const searchInput = document.getElementById('pbCatalogSearch');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            searchTerm = searchInput.value || '';
            applyCatalogFilters();
        });
    }

    function bindCategoryBar() {
        const catBar = document.getElementById('pbCategoryFilterBar');
        if (!catBar) return;
        catBar.addEventListener('click', (e) => {
            const pill = e.target.closest('.pb-filter-pill');
            if (!pill) return;
            catBar.querySelectorAll('.pb-filter-pill').forEach((p) => p.classList.remove('active'));
            pill.classList.add('active');
            activeCategory = pill.getAttribute('data-category-id') || 'all';
            activeCategoryLabel = pill.getAttribute('data-category-label') || 'All dishes';
            applyCatalogFilters();
        });

        // Support deep-link hash e.g. #cat-steak
        if (window.location.hash && window.location.hash.startsWith('#cat-')) {
            const slug = window.location.hash.replace('#cat-', '');
            const targetPill = catBar.querySelector('[data-category-slug="' + CSS.escape(slug) + '"]');
            if (targetPill) targetPill.click();
        }
    }

    // Boot (after demo data is loaded)
    window.DemoData.ready.then(() => {
        loadInitialProducts();
        renderCategoryPills();
        renderProductGrid();
        cart = readCart();
        applyCatalogFilters();
        renderAllCartSurfaces();
        bindCategoryBar();
    }).catch(() => {
        const empty = document.getElementById('pbCatalogEmpty');
        if (empty) {
            empty.textContent = 'Demo data could not be loaded. Please refresh the page.';
            empty.classList.remove('d-none');
        }
    });
})();
