<main class="track-page shell">
    <section class="track-intro">
        <p class="kicker">Order status</p>
        <h1>Track your order</h1>
        <p>Enter today&rsquo;s queue number or the order code shown on your receipt.</p>
        <form id="pbTrackPageForm" novalidate>
            <input type="text"
                   id="pbTrackPageInput"
                   value="<?= Helpers::e($initialQuery ?? '') ?>"
                   maxlength="24"
                   required
                   placeholder="Queue number or order code">
            <button type="submit" class="button primary" id="pbTrackSubmitBtn">Track order</button>
        </form>
        <div id="pbTrackError" class="form-error-box d-none" style="margin-top: 16px; margin-bottom: 0;"></div>
    </section>

    <section class="tracking-card d-none" id="pbTrackingCard">
        <div class="tracking-top">
            <div>
                <span id="tkOrderMeta">Order</span>
                <h2 id="tkStatusTitle">Preparing your meal</h2>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px;">
                    <span class="pb-order-badge" id="tkOrderBadge" data-status="Baru">Baru</span>
                    <span class="pb-pay-badge" id="tkPayBadge" data-payment="Belum Dibayar">Belum Dibayar</span>
                </div>
            </div>
            <div class="tracking-queue-box tabular-nums">
                <small>Queue</small>
                <span id="tkQueueNumber">#001</span>
            </div>
        </div>

        <div class="progress">
            <span class="tk-dot done"></span>
            <span class="tk-dot"></span>
            <span class="tk-dot"></span>
            <span class="tk-dot"></span>
            <i id="tkProgressFill" style="width: 0%;"></i>
        </div>
        <div class="progress-labels">
            <span class="tk-label">Received</span>
            <span class="tk-label">Preparing</span>
            <span class="tk-label">Ready</span>
            <span class="tk-label">Served</span>
        </div>

        <div class="tracking-note">
            <?= Helpers::icon('clock') ?>
            <span>
                <strong id="tkNoteHeadline">Order received by kitchen</strong>
                <em style="font-style:normal;" id="tkNoteSub">Auto-updates every 7 seconds.</em>
            </span>
        </div>

        <div class="tracking-meta-list">
            <div class="tracking-meta-row">
                <span>Customer</span>
                <strong id="tkCustomerName">-</strong>
            </div>
            <div class="tracking-meta-row">
                <span>Payment method</span>
                <span id="tkPaymentMethod">-</span>
            </div>
            <div class="tracking-meta-row tabular-nums">
                <span>Total</span>
                <strong id="tkOrderTotal">Rp 0</strong>
            </div>
        </div>

        <div class="tracking-items-list" id="tkItemsList"></div>

        <div style="margin-top: 22px; padding-top: 16px; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; gap: 12px;">
            <span style="font-size: 11px; color: var(--subtle);">Live status sync enabled</span>
            <a id="tkReceiptLink" href="#" class="text-link arrow-link" style="font-size: 13px;">
                Open digital receipt <?= Helpers::icon('arrow', 16) ?>
            </a>
        </div>
    </section>
</main>
