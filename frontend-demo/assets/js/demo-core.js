/*
 * Probite Corner — static demo data layer (browser only, no backend).
 * Single source of truth for catalog, orders and dashboard used by every demo page.
 * Sources: /data/catalog.json, /data/demo-orders.json, /data/dashboard.json
 * Browser storage: localStorage (cart, locally generated demo orders), sessionStorage (demo admin login).
 */
(function () {
    'use strict';

    const LOCAL_ORDERS_KEY = 'probite_demo_orders_v1';
    const ADMIN_SESSION_KEY = 'probite_demo_admin_v1';
    const TZ = 'Asia/Jakarta';

    // Demo-only accounts. NOT real authentication; nothing is sent to a server.
    const DEMO_ACCOUNTS = [
        { id: 1, display_name: 'Demo Owner', role: 'Owner', pin: '246810' },
        { id: 2, display_name: 'Demo Staff', role: 'Staff', pin: '135790' },
    ];

    function todayJakarta() {
        // en-CA gives YYYY-MM-DD
        return new Intl.DateTimeFormat('en-CA', { timeZone: TZ, year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
    }

    function nowTimeJakarta() {
        return new Intl.DateTimeFormat('en-GB', { timeZone: TZ, hour: '2-digit', minute: '2-digit', hour12: false }).format(new Date());
    }

    function formatNumber(v) {
        if (v === null || v === undefined || v === '') return '-';
        const f = Number(v);
        return Number.isInteger(f) ? String(f) : String(parseFloat(f.toFixed(2)));
    }

    // Same wording as Helpers::formatCardNutrition()
    function formatCardNutrition(p) {
        const parts = [];
        if (p.protein_g !== null && p.protein_g !== undefined) parts.push(formatNumber(p.protein_g) + ' g protein');
        if (p.calories_kcal !== null && p.calories_kcal !== undefined) parts.push(Number(p.calories_kcal) + ' kcal');
        if (p.is_beverage && p.added_sugar_g !== null && p.added_sugar_g !== undefined) parts.push(formatNumber(p.added_sugar_g) + ' g added sugar');
        return parts.join(' · ');
    }

    function readLocalOrders() {
        try {
            const parsed = JSON.parse(localStorage.getItem(LOCAL_ORDERS_KEY) || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function writeLocalOrders(list) {
        try { localStorage.setItem(LOCAL_ORDERS_KEY, JSON.stringify(list)); } catch (e) { /* ignore */ }
    }

    function buildOrder(raw, id, today, productsByCode, taxRate) {
        const items = (raw.items || []).map((it) => {
            const p = productsByCode.get(it.code);
            const unit = p ? p.price : 0;
            const qty = Number(it.quantity) || 0;
            return {
                product_id: p ? p.id : 0,
                product_code_snapshot: it.code,
                product_name_snapshot: p ? p.name : it.code,
                unit_price_snapshot: unit,
                quantity: qty,
                note: it.note || null,
                line_subtotal: unit * qty,
            };
        });
        const subtotal = items.reduce((s, it) => s + it.line_subtotal, 0);
        const taxAmount = Math.round(subtotal * taxRate);
        return {
            id,
            order_code: today.replace(/-/g, '') + '-' + raw.queue_number,
            order_date: today,
            queue_number: raw.queue_number,
            customer_name: raw.customer_name,
            whatsapp: null,
            subtotal,
            tax_rate: taxRate,
            tax_amount: taxAmount,
            total: subtotal + taxAmount,
            payment_method: raw.payment_method,
            payment_status: raw.payment_status,
            order_status: raw.order_status,
            created_at: today + ' ' + raw.time + ':00',
            total_items: items.reduce((s, it) => s + it.quantity, 0),
            is_local: Boolean(raw.is_local),
            items,
        };
    }

    const state = { catalog: null, orders: [], dashboard: null, today: todayJakarta() };

    async function getJson(path) {
        const res = await fetch(path, { headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error('Failed to load ' + path);
        return res.json();
    }

    function rebuildOrders() {
        const taxRate = state.catalog.tax_rate;
        const byCode = new Map(state.catalog.products.map((p) => [p.code, p]));
        const seed = state._seedOrders;
        const local = readLocalOrders().filter((o) => o.order_date === state.today);
        const raws = seed.map((o) => ({ ...o })).concat(local.map((o) => ({ ...o, is_local: true })));
        state.orders = raws.map((raw, i) => buildOrder(raw, i + 1, state.today, byCode, taxRate));
    }

    const ready = (async function () {
        const [catalog, seedOrders, dashboard] = await Promise.all([
            getJson('/data/catalog.json'),
            getJson('/data/demo-orders.json'),
            getJson('/data/dashboard.json'),
        ]);
        state.catalog = catalog;
        state._seedOrders = seedOrders.orders;
        state.dashboard = dashboard;
        rebuildOrders();
        return DemoData;
    })();

    function productsAsStorefront() {
        return state.catalog.products.map((p) => ({ ...p, image_url: '/' + p.image_path }));
    }

    function normalizeQueue(input) {
        const digits = String(input || '').replace(/\D/g, '').replace(/^0+/, '');
        if (!digits) return null;
        return digits.padStart(3, '0');
    }

    // Mirrors OrderModel::findTodayForCustomerByQueue / findByCodeWithItems (cancelled orders are hidden from customers)
    function findCustomerOrder(query) {
        const q = String(query || '').trim();
        if (!q) return null;
        let order = state.orders.find((o) => o.order_code === q) || null;
        if (!order) {
            const queue = normalizeQueue(q);
            if (queue) order = state.orders.find((o) => o.queue_number === queue) || null;
        }
        if (!order || order.order_status === 'Dibatalkan') return null;
        return order;
    }

    function findOrderById(id) {
        return state.orders.find((o) => o.id === Number(id)) || null;
    }

    // Local-only demo checkout. No payment, no server. Status is fixed at "Baru".
    function createLocalOrder(cartItems, paymentMethod) {
        const byId = new Map(state.catalog.products.map((p) => [p.id, p]));
        const items = [];
        cartItems.forEach((it) => {
            const p = byId.get(Number(it.product_id));
            if (!p || p.availability !== 'Tersedia') return;
            items.push({ code: p.code, quantity: Number(it.quantity), note: it.note || '' });
        });
        if (items.length === 0) return null;
        const maxQueue = state.orders.reduce((m, o) => Math.max(m, Number(o.queue_number)), 0);
        const raw = {
            queue_number: String(maxQueue + 1).padStart(3, '0'),
            time: nowTimeJakarta(),
            customer_name: 'Demo Guest',
            payment_method: paymentMethod,
            payment_status: 'Belum Dibayar',
            order_status: 'Baru',
            order_date: state.today,
            items,
        };
        const local = readLocalOrders().filter((o) => o.order_date === state.today);
        local.push(raw);
        writeLocalOrders(local);
        rebuildOrders();
        return state.orders.find((o) => o.queue_number === raw.queue_number);
    }

    function queueSummary() {
        const active = state.dashboard.metrics.active_statuses;
        const ready = state.orders.filter((o) => o.order_status === 'Siap').map((o) => Number(o.queue_number));
        const latest = state.orders.map((o) => Number(o.queue_number));
        return {
            date: state.today,
            last_ready_queue: ready.length ? String(Math.max(...ready)).padStart(3, '0') : '-',
            last_issued_queue: latest.length ? String(Math.max(...latest)).padStart(3, '0') : '-',
            active_queue_count: state.orders.filter((o) => active.includes(o.order_status)).length,
        };
    }

    function availabilityCounts() {
        const ps = state.catalog.products;
        return {
            total_active: ps.length,
            available_count: ps.filter((p) => p.availability === 'Tersedia').length,
            sold_out_count: ps.filter((p) => p.availability === 'Sold Out').length,
        };
    }

    // Mirrors DashboardService::getTodayMetrics (Owner gets revenue + average)
    function dashboardMetrics(role) {
        const cfg = state.dashboard.metrics;
        const avail = availabilityCounts();
        const served = state.orders.filter((o) => o.order_status === cfg.revenue_status);
        const queue = queueSummary();
        const m = {
            date: state.today,
            current_order_number: queue.last_issued_queue,
            active_orders: queue.active_queue_count,
            completed_transactions: served.length,
            available_menus: avail.available_count,
            total_active_menus: avail.total_active,
        };
        if (role === 'Owner') {
            m.revenue = served.reduce((s, o) => s + o.total, 0);
            m.avg_transaction = served.length ? Math.round(m.revenue / served.length) : 0;
        }
        return m;
    }

    // ---- Demo admin session (sessionStorage only) ----
    function adminLogin(userId, pin) {
        const acc = DEMO_ACCOUNTS.find((a) => a.id === Number(userId));
        if (!acc || acc.pin !== String(pin)) return null;
        const user = { id: acc.id, display_name: acc.display_name, role: acc.role };
        try { sessionStorage.setItem(ADMIN_SESSION_KEY, JSON.stringify(user)); } catch (e) { return null; }
        return user;
    }

    function adminUser() {
        try {
            const u = JSON.parse(sessionStorage.getItem(ADMIN_SESSION_KEY) || 'null');
            return u && u.role ? u : null;
        } catch (e) {
            return null;
        }
    }

    function adminLogout() {
        try { sessionStorage.removeItem(ADMIN_SESSION_KEY); } catch (e) { /* ignore */ }
    }

    const DemoData = {
        ready,
        state,
        accounts: DEMO_ACCOUNTS.map((a) => ({ id: a.id, display_name: a.display_name, role: a.role })),
        todayJakarta,
        formatCardNutrition,
        formatNumber,
        get taxRate() { return state.catalog.tax_rate; },
        get categories() { return state.catalog.categories; },
        get labels() { return state.catalog.labels; },
        get products() { return productsAsStorefront(); },
        get orders() { return state.orders; },
        get dashboard() { return state.dashboard; },
        findCustomerOrder,
        findOrderById,
        createLocalOrder,
        queueSummary,
        availabilityCounts,
        dashboardMetrics,
        adminLogin,
        adminUser,
        adminLogout,
    };

    window.DemoData = DemoData;
})();
