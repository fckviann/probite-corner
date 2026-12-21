(function () {
    'use strict';

    const {
        apiUrl,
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
    let currentIdempotencyKey = null;
    let isSubmitting = false;

    function loadInitialProducts() {
        const scriptEl = document.getElementById('pbInitialCatalogData');
        if (!scriptEl) return;
        try {
            const list = JSON.parse(scriptEl.textContent || '[]');
            list.forEach((p) => productsMap.set(Number(p.id), p));
        } catch (e) {
            console.error('Failed parsing initial catalog', e);
        }
    }

    function saveCart() {
        writeCart(cart);
    }

    function generateIdempotencyKey() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return 'pb-' + window.crypto.randomUUID();
        }
        return 'pb-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12) + Math.random().toString(36).slice(2, 10);
    }

    function resetAttemptToken() {
        currentIdempotencyKey = null;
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
        resetAttemptToken();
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
        resetAttemptToken();
        saveCart();
        renderAllCartSurfaces();
    }

    function removeFromCart(productId) {
        cart = cart.filter((it) => it.product_id !== Number(productId));
        resetAttemptToken();
        saveCart();
        renderAllCartSurfaces();
    }

    function updateNote(productId, noteValue) {
        const item = getCartItem(productId);
        if (!item) return;
        item.note = String(noteValue || '').slice(0, 255);
        resetAttemptToken();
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

    async function syncCatalogFromServer() {
        try {
            const res = await fetch(apiUrl('/api/catalog'), { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!data.ok || !Array.isArray(data.products)) return;

            isRestaurantOpen = Boolean(data.restaurant_status && data.restaurant_status.is_open);
            const newMap = new Map();
            data.products.forEach((p) => newMap.set(Number(p.id), p));
            productsMap = newMap;
            renderAllCartSurfaces();
        } catch (e) {
            // Keep initial rendered catalog if offline
        }
    }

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
        document.getElementById('coCustomerName').focus();
    }

    if (checkoutCloseBtn) checkoutCloseBtn.addEventListener('click', closeCheckoutModal);
    if (checkoutModalEl) {
        checkoutModalEl.addEventListener('click', (e) => {
            if (e.target === checkoutModalEl) closeCheckoutModal();
        });
    }

    if (checkoutForm) {
        checkoutForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (isSubmitting) return;
            checkoutError.classList.add('d-none');

            const name = (document.getElementById('coCustomerName').value || '').trim();
            const waRaw = (document.getElementById('coWhatsapp').value || '').trim();
            const waNormalized = waRaw.replace(/[\s\-().]+/g, '').replace(/^\+628/, '628');
            const pmInput = checkoutForm.querySelector('input[name="payment_method"]:checked');
            const paymentMethod = pmInput ? pmInput.value : '';

            if (!name) {
                checkoutError.textContent = 'Please enter your name.';
                checkoutError.classList.remove('d-none');
                return;
            }
            if (waNormalized !== '' && !/^(08|628)[0-9]{8,13}$/.test(waNormalized)) {
                checkoutError.textContent = 'Invalid WhatsApp format. Use 08xxxxxxxxxx or 628xxxxxxxxxx (or leave blank).';
                checkoutError.classList.remove('d-none');
                return;
            }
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

            if (!currentIdempotencyKey) {
                currentIdempotencyKey = generateIdempotencyKey();
            }

            const payload = {
                idempotency_key: currentIdempotencyKey,
                customer_name: name,
                whatsapp: waNormalized,
                payment_method: paymentMethod,
                items: summary.enriched.map((it) => ({
                    product_id: it.product_id,
                    quantity: it.quantity,
                    note: it.note,
                })),
            };

            isSubmitting = true;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Placing order...';

            try {
                const res = await fetch(apiUrl('/api/checkout'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-Token': cfg.csrfToken || '',
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();

                if (!res.ok || !data.ok) {
                    checkoutError.textContent = data.message || 'Unable to place order.';
                    checkoutError.classList.remove('d-none');
                    if (data.code === 'ITEMS_UNAVAILABLE') {
                        await syncCatalogFromServer();
                    }
                    return;
                }

                // Clear cart and remember today's latest order for "My order" page
                if (data.order && data.order.queue_number) {
                    try {
                        localStorage.setItem('probite_last_order_today', JSON.stringify({
                            date: data.order.order_date || cfg.todayDate || '',
                            queue: data.order.queue_number,
                            code: data.order.order_code || '',
                        }));
                    } catch (e) { /* ignore */ }
                }
                cart = [];
                saveCart();
                resetAttemptToken();
                renderAllCartSurfaces();

                checkoutModalEl.classList.add('d-none');
                const workspace = document.getElementById('pbOrderWorkspace');
                const successSec = document.getElementById('pbOrderSuccessSection');
                if (workspace && successSec && data.order) {
                    document.getElementById('pbSuccessQueueNum').textContent = '#' + data.order.queue_number;
                    document.getElementById('pbSuccessOrderCode').textContent = 'Order ' + data.order.order_code;
                    document.getElementById('pbSuccessReceiptLink').href = data.receipt_url;
                    document.getElementById('pbSuccessTrackLink').href = apiUrl('/track?q=' + encodeURIComponent(data.order.queue_number));
                    workspace.classList.add('d-none');
                    successSec.classList.remove('d-none');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else if (data.receipt_url) {
                    window.location.href = data.receipt_url;
                }
            } catch (err) {
                checkoutError.textContent = 'Connection interrupted. Click Place order again to retry safely (no duplicate order).';
                checkoutError.classList.remove('d-none');
            } finally {
                isSubmitting = false;
                submitBtn.disabled = false;
                submitBtn.textContent = 'Place order';
            }
        });
    }

    const successBackBtn = document.getElementById('pbSuccessBackBtn');
    if (successBackBtn) {
        successBackBtn.addEventListener('click', () => {
            document.getElementById('pbOrderSuccessSection').classList.add('d-none');
            document.getElementById('pbOrderWorkspace').classList.remove('d-none');
            window.scrollTo({ top: 0, behavior: 'smooth' });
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

    const catBar = document.getElementById('pbCategoryFilterBar');
    if (catBar) {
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

    // Boot
    loadInitialProducts();
    cart = readCart();
    renderAllCartSurfaces();
    syncCatalogFromServer();
})();
