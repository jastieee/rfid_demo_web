<template>
    <div class="pos-root">
        <div class="scanline-overlay"></div>

        <!-- DS9908R HID input — always focused, visually hidden -->
        <input
            ref="hidInput"
            v-model="hidBuffer"
            class="hid-hidden-input"
            type="text"
            autocomplete="off"
            autocorrect="off"
            autocapitalize="off"
            spellcheck="false"
            inputmode="none"
            @keydown.enter.prevent="handleHidScan"
            @keydown.tab.prevent="handleHidScan"
            @focus="hidFocused = true"
            @blur="onHidBlur"
        />

        <!-- ── TOP BAR ── -->
        <header class="pos-header">
            <div class="pos-header__brand">
                <span class="brand-icon">⬡</span>
                <div>
                    <span class="brand-name">RFID POS</span>
                    <span class="brand-sub">Cashier Station</span>
                </div>
            </div>

            <div class="pos-header__clock">
                <span class="clock-time">{{ localTime }}</span>
                <span class="clock-date">{{ localDate }}</span>
            </div>

            <div class="pos-header__status">
                <a href="/retail" class="header-btn">← Retail</a>

                <div
                    class="ws-badge"
                    :class="wsConnected ? 'ws-badge--live' : 'ws-badge--off'"
                >
                    <span class="ws-dot"></span>
                    FX9600 {{ wsConnected ? "LIVE" : "…" }}
                </div>

                <div
                    class="ws-badge"
                    :class="hidFocused ? 'ws-badge--live' : 'ws-badge--hid'"
                    @click="focusHid"
                    style="cursor: pointer"
                >
                    <span class="ws-dot"></span>
                    DS9908R {{ hidFocused ? "READY" : "CLICK TO ARM" }}
                </div>

                <button class="header-btn" @click="showHistory = true">
                    📋 History
                </button>
            </div>
        </header>

        <!-- ── MAIN SPLIT ── -->
        <main class="pos-body">
            <!-- ═══════════ LEFT — CART ═══════════ -->
            <section class="cart-panel">
                <div class="panel-head">
                    <div class="panel-head__left">
                        <span class="panel-title">CART</span>
                        <span
                            class="cart-badge"
                            :class="cart.length ? 'cart-badge--active' : ''"
                        >
                            {{ cart.length }} item{{
                                cart.length !== 1 ? "s" : ""
                            }}
                        </span>
                    </div>
                    <div class="panel-head__right">
                        <button
                            v-if="cart.length"
                            class="btn-clear-cart"
                            @click="confirmClearCart"
                        >
                            ✕ Clear
                        </button>
                    </div>
                </div>

                <!-- Last-scan flash card -->
                <transition name="scan-flash">
                    <div
                        v-if="lastScanItem"
                        class="last-scan-flash"
                        :key="lastScanFlashKey"
                        :class="
                            lastScanItem.source === 'barcode'
                                ? 'flash--barcode'
                                : lastScanItem.source === 'hid'
                                  ? 'flash--hid'
                                  : ''
                        "
                    >
                        <div class="flash-check">✓</div>
                        <div class="flash-content">
                            <span class="flash-name">{{
                                lastScanItem.item_name
                            }}</span>
                            <span class="flash-sku"
                                >{{ lastScanItem.sku }}
                                <span
                                    class="flash-source-badge"
                                    v-if="lastScanItem.source === 'barcode'"
                                    >BARCODE</span
                                >
                                <span
                                    class="flash-source-badge flash-source-badge--hid"
                                    v-else-if="lastScanItem.source === 'hid'"
                                    >HID RFID</span
                                >
                                <span
                                    class="flash-source-badge flash-source-badge--ws"
                                    v-else
                                    >FX9600</span
                                >
                            </span>
                        </div>
                        <div class="flash-price">
                            ₱{{ fmt(lastScanItem.price) }}
                        </div>
                    </div>
                </transition>

                <!-- Scan error flash -->
                <transition name="scan-flash">
                    <div
                        v-if="scanError"
                        class="last-scan-flash flash--error"
                        :key="scanErrorKey"
                    >
                        <div class="flash-check flash-check--error">✕</div>
                        <div class="flash-content">
                            <span class="flash-name">{{ scanError }}</span>
                        </div>
                    </div>
                </transition>

                <!-- Cart items -->
                <div class="cart-list" ref="cartList">
                    <div v-if="cart.length === 0" class="cart-empty">
                        <div class="scanner-pulse">
                            <span class="pulse-ring"></span>
                            <span class="pulse-ring r2"></span>
                            <span class="pulse-icon">📡</span>
                        </div>
                        <p class="empty-label">Scanner is listening…</p>
                        <p class="empty-hint">
                            Present RFID tags or scan barcodes
                        </p>
                    </div>

                    <transition-group name="cart-row" tag="div">
                        <div
                            v-for="(item, idx) in cart"
                            :key="item.uid"
                            class="cart-row"
                            :class="{ 'cart-row--new': item.isNew }"
                        >
                            <div class="cart-row__num">
                                {{ cart.length - idx }}
                            </div>
                            <div class="cart-row__info">
                                <span class="cart-row__name">{{
                                    item.item_name
                                }}</span>
                                <div class="cart-row__meta">
                                    <span class="meta-sku">{{ item.sku }}</span>
                                    <span
                                        v-if="item.category"
                                        class="meta-cat"
                                        >{{ item.category }}</span
                                    >
                                    <span
                                        v-if="item.antenna_no"
                                        class="meta-antenna"
                                        >A{{ item.antenna_no }}</span
                                    >
                                    <span
                                        class="meta-source"
                                        :class="
                                            item.source === 'barcode'
                                                ? 'meta-source--barcode'
                                                : item.source === 'hid'
                                                  ? 'meta-source--hid'
                                                  : 'meta-source--ws'
                                        "
                                    >
                                        {{
                                            item.source === "barcode"
                                                ? "▦ BC"
                                                : item.source === "hid"
                                                  ? "⬡ HID"
                                                  : "📡 WS"
                                        }}
                                    </span>
                                    <span class="meta-time">{{
                                        item.readAt
                                    }}</span>
                                </div>
                            </div>
                            <div class="cart-row__price">
                                {{ item.price ? "₱" + fmt(item.price) : "—" }}
                            </div>
                            <button
                                class="cart-row__remove"
                                @click="removeFromCart(item.uid)"
                                title="Remove"
                            >
                                ✕
                            </button>
                        </div>
                    </transition-group>
                </div>

                <!-- Cart footer totals -->
                <div class="cart-footer" v-if="cart.length">
                    <div class="cart-footer__row">
                        <span>Subtotal</span>
                        <span>₱{{ fmt(subtotal) }}</span>
                    </div>
                    <div
                        class="cart-footer__row cart-footer__row--discount"
                        v-if="discountAmount > 0"
                    >
                        <span>Discount</span>
                        <span class="discount-val"
                            >−₱{{ fmt(discountAmount) }}</span
                        >
                    </div>
                    <div class="cart-footer__total">
                        <span>TOTAL</span>
                        <span>₱{{ fmt(grandTotal) }}</span>
                    </div>
                </div>
            </section>

            <!-- ═══════════ RIGHT — CHECKOUT ═══════════ -->
            <section class="checkout-panel">
                <!-- Discount -->
                <div class="checkout-block">
                    <div class="checkout-block__label">DISCOUNT</div>
                    <div class="discount-row">
                        <input
                            v-model="promoInput"
                            class="pos-input"
                            placeholder="Promo code or %"
                            @keyup.enter="applyDiscount"
                            :disabled="discountApplied"
                        />
                        <button
                            v-if="!discountApplied"
                            class="btn-apply"
                            @click="applyDiscount"
                            :disabled="!promoInput || applyingDiscount"
                        >
                            {{ applyingDiscount ? "…" : "Apply" }}
                        </button>
                        <button
                            v-else
                            class="btn-remove-discount"
                            @click="removeDiscount"
                        >
                            ✕
                        </button>
                    </div>
                    <div v-if="discountError" class="discount-error">
                        {{ discountError }}
                    </div>
                    <div v-if="discountApplied" class="discount-ok">
                        ✓ {{ discountLabel }} applied — saving ₱{{
                            fmt(discountAmount)
                        }}
                    </div>
                </div>

                <div class="checkout-divider"></div>

                <!-- Grand total display -->
                <div class="total-display">
                    <div class="total-display__label">TOTAL DUE</div>
                    <div class="total-display__amount">
                        ₱{{ fmt(grandTotal) }}
                    </div>
                </div>

                <!-- Cash tendered -->
                <div class="checkout-block">
                    <div class="checkout-block__label">CASH TENDERED</div>
                    <input
                        v-model.number="cashTendered"
                        type="number"
                        class="pos-input pos-input--cash"
                        placeholder="₱ 0.00"
                        min="0"
                        @focus="hidFocused = false"
                        @blur="focusHid"
                    />
                    <div class="denom-grid">
                        <button
                            v-for="d in denoms"
                            :key="d.label"
                            class="denom-btn"
                            :class="{
                                'denom-btn--active': cashTendered === d.value,
                            }"
                            @click="setCash(d.value)"
                        >
                            {{ d.label }}
                        </button>
                    </div>
                </div>

                <!-- Change -->
                <div
                    class="change-display"
                    :class="
                        change >= 0
                            ? 'change-display--ok'
                            : 'change-display--short'
                    "
                >
                    <span class="change-display__label">CHANGE</span>
                    <span class="change-display__amount">
                        {{
                            cashTendered > 0
                                ? change >= 0
                                    ? "₱" + fmt(change)
                                    : "SHORT ₱" + fmt(Math.abs(change))
                                : "—"
                        }}
                    </span>
                </div>

                <div class="checkout-divider"></div>

                <!-- Charge button -->
                <button
                    class="btn-charge"
                    :class="{
                        'btn-charge--ready': canCharge,
                        'btn-charge--disabled': !canCharge,
                    }"
                    :disabled="!canCharge || charging"
                    @click="charge"
                >
                    <span v-if="charging" class="charge-spinner"></span>
                    <span v-else>
                        {{
                            cart.length === 0
                                ? "Scan items first"
                                : cashTendered <= 0
                                  ? "Enter cash amount"
                                  : change < 0
                                    ? "Insufficient cash"
                                    : "⚡ Charge  ₱" + fmt(grandTotal)
                        }}
                    </span>
                </button>

                <!-- Session info -->
                <div class="session-info">
                    <div class="session-info__row">
                        <span>Session</span>
                        <code>{{ sessionId.slice(0, 20) }}…</code>
                    </div>
                    <div class="session-info__row">
                        <span>Antenna</span>
                        <span>{{ antennaLabel }}</span>
                    </div>
                </div>
            </section>
        </main>

        <!-- ══════════════════════════════════════════
             RECEIPT MODAL
        ══════════════════════════════════════════ -->
        <div
            v-if="showReceipt"
            class="modal-backdrop"
            @click.self="closeReceipt"
        >
            <div class="receipt-modal">
                <div class="receipt-paper">
                    <div class="receipt-teeth receipt-teeth--top"></div>
                    <div class="receipt-body">
                        <div class="receipt-store">⬡ RFID RETAIL</div>
                        <div class="receipt-tagline">Official Receipt</div>
                        <div class="receipt-date">
                            {{ completedReceipt.date }}
                        </div>
                        <div class="receipt-tx">
                            TX# {{ completedReceipt.txId }}
                        </div>
                        <div class="receipt-rule">
                            - - - - - - - - - - - - - - - - -
                        </div>
                        <div class="receipt-cols">
                            <span>ITEM</span><span>QTY</span><span>PRICE</span>
                        </div>
                        <div class="receipt-rule">
                            - - - - - - - - - - - - - - - - -
                        </div>
                        <div
                            v-for="(item, i) in completedReceipt.items"
                            :key="i"
                            class="receipt-item"
                        >
                            <div class="receipt-item__main">
                                <span class="receipt-item__name">{{
                                    item.item_name
                                }}</span>
                                <span class="receipt-item__qty">1</span>
                                <span class="receipt-item__price">{{
                                    item.price ? "₱" + fmt(item.price) : "—"
                                }}</span>
                            </div>
                            <div class="receipt-item__sku">{{ item.sku }}</div>
                        </div>
                        <div class="receipt-rule">
                            - - - - - - - - - - - - - - - - -
                        </div>
                        <div class="receipt-summary-row">
                            <span>Subtotal</span
                            ><span>₱{{ fmt(completedReceipt.subtotal) }}</span>
                        </div>
                        <div
                            class="receipt-summary-row"
                            v-if="completedReceipt.discount > 0"
                        >
                            <span
                                >Discount ({{
                                    completedReceipt.discountLabel
                                }})</span
                            >
                            <span>−₱{{ fmt(completedReceipt.discount) }}</span>
                        </div>
                        <div class="receipt-summary-row">
                            <span>Cash tendered</span
                            ><span
                                >₱{{ fmt(completedReceipt.cashTendered) }}</span
                            >
                        </div>
                        <div class="receipt-rule">
                            = = = = = = = = = = = = = = = = =
                        </div>
                        <div class="receipt-grand">
                            <span>TOTAL</span
                            ><span>₱{{ fmt(completedReceipt.total) }}</span>
                        </div>
                        <div class="receipt-grand receipt-grand--change">
                            <span>CHANGE</span
                            ><span>₱{{ fmt(completedReceipt.change) }}</span>
                        </div>
                        <div class="receipt-rule">
                            - - - - - - - - - - - - - - - - -
                        </div>
                        <div class="receipt-thank">*** THANK YOU ***</div>
                        <div class="receipt-session">
                            {{ completedReceipt.sessionId }}
                        </div>
                    </div>
                    <div class="receipt-teeth receipt-teeth--bottom"></div>
                </div>
                <div class="receipt-actions">
                    <button class="btn-save-receipt" @click="saveReceipt">
                        ⬇ Save Receipt
                    </button>
                    <button class="btn-new-tx" @click="newTransaction">
                        ⚡ New Transaction
                    </button>
                </div>
            </div>
        </div>

        <!-- ══════════════════════════════════════════
             HISTORY DRAWER
        ══════════════════════════════════════════ -->
        <transition name="drawer">
            <div v-if="showHistory" class="history-drawer">
                <div class="drawer-head">
                    <span class="drawer-title">Transaction History</span>
                    <button class="drawer-close" @click="showHistory = false">
                        ✕
                    </button>
                </div>
                <div class="drawer-body">
                    <div v-if="loadingHistory" class="drawer-loading">
                        Loading…
                    </div>
                    <div
                        v-else-if="transactions.length === 0"
                        class="drawer-empty"
                    >
                        No transactions yet.
                    </div>
                    <div v-for="tx in transactions" :key="tx.id" class="tx-row">
                        <div class="tx-row__top">
                            <span class="tx-row__id">TX#{{ tx.id }}</span>
                            <span class="tx-row__total"
                                >₱{{ fmt(tx.total) }}</span
                            >
                        </div>
                        <div class="tx-row__meta">
                            {{ tx.items_count }} items
                            <span v-if="tx.discount > 0">
                                · −₱{{ fmt(tx.discount) }} off</span
                            >
                            · {{ tx.completed_at }}
                        </div>
                    </div>
                </div>
            </div>
        </transition>
        <div
            v-if="showHistory"
            class="drawer-backdrop"
            @click="showHistory = false"
        ></div>
    </div>
</template>

<script>
function generateSessionId() {
    return "sess_" + Date.now() + "_" + Math.random().toString(36).slice(2, 9);
}

function playBeep() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.frequency.setValueAtTime(880, ctx.currentTime);
        osc.frequency.setValueAtTime(1200, ctx.currentTime + 0.08);
        gain.gain.setValueAtTime(0.25, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.25);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.25);
    } catch (e) {}
}

function playError() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.frequency.setValueAtTime(300, ctx.currentTime);
        osc.frequency.setValueAtTime(200, ctx.currentTime + 0.1);
        gain.gain.setValueAtTime(0.2, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.3);
    } catch (e) {}
}

export default {
    name: "RetailPOS",

    data() {
        return {
            // clock
            localTime: "",
            localDate: "",
            clockInterval: null,

            // items registry (for EPC lookup)
            items: [],

            // cart
            cart: [],
            scannedEpcs: new Set(),
            sessionId: generateSessionId(),
            lastScanItem: null,
            lastScanFlashKey: 0,

            // scan error flash
            scanError: null,
            scanErrorKey: 0,
            scanErrorTimer: null,

            // DS9908R HID
            hidBuffer: "",
            hidFocused: false,

            // discount
            promoInput: "",
            discountApplied: false,
            discountType: null,
            discountValue: 0,
            discountLabel: "",
            discountError: "",
            applyingDiscount: false,

            // payment
            cashTendered: null,
            denoms: [
                { label: "₱20", value: 20 },
                { label: "₱50", value: 50 },
                { label: "₱100", value: 100 },
                { label: "₱200", value: 200 },
                { label: "₱500", value: 500 },
                { label: "₱1k", value: 1000 },
                { label: "₱5k", value: 5000 },
                { label: "Exact", value: null },
            ],

            // checkout state
            charging: false,
            showReceipt: false,
            completedReceipt: null,

            // history
            showHistory: false,
            transactions: [],
            loadingHistory: false,

            // websocket
            ws: null,
            wsConnected: false,
            wsReconnectTimer: null,
        };
    },

    computed: {
        subtotal() {
            return this.cart.reduce(
                (s, i) => s + (i.price ? parseFloat(i.price) : 0),
                0,
            );
        },
        discountAmount() {
            if (!this.discountApplied) return 0;
            if (
                this.discountType === "percent" ||
                this.discountType === "inline_percent"
            ) {
                return (
                    Math.round(
                        ((this.subtotal * this.discountValue) / 100) * 100,
                    ) / 100
                );
            }
            return Math.min(this.discountValue, this.subtotal);
        },
        grandTotal() {
            return Math.max(0, this.subtotal - this.discountAmount);
        },
        change() {
            if (!this.cashTendered) return 0;
            return (
                Math.round((this.cashTendered - this.grandTotal) * 100) / 100
            );
        },
        canCharge() {
            return (
                this.cart.length > 0 &&
                this.cashTendered > 0 &&
                this.change >= 0
            );
        },
        antennaLabel() {
            const antennas = [
                ...new Set(this.cart.map((i) => i.antenna_no).filter(Boolean)),
            ];
            return antennas.length
                ? antennas.map((a) => "A" + a).join(", ")
                : "—";
        },
    },

    watch: {
        showHistory(val) {
            if (val) this.loadHistory();
        },
    },

    mounted() {
        this.tickClock();
        this.clockInterval = setInterval(this.tickClock, 1000);
        this.loadItems();
        this.connectWebSocket();
        this.focusHid();
        window.addEventListener("click", this.onWindowClick);
    },

    beforeUnmount() {
        clearInterval(this.clockInterval);
        clearTimeout(this.wsReconnectTimer);
        clearTimeout(this.scanErrorTimer);
        window.removeEventListener("click", this.onWindowClick);
        if (this.ws) this.ws.close();
    },

    methods: {
        // ── CLOCK ──────────────────────────────────────────────────
        tickClock() {
            const now = new Date();
            this.localTime = now.toLocaleTimeString("en-US", {
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit",
                hour12: true,
            });
            this.localDate = now.toLocaleDateString("en-US", {
                weekday: "short",
                year: "numeric",
                month: "short",
                day: "numeric",
            });
        },
        nowStamp() {
            return new Date().toLocaleTimeString("en-US", {
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit",
                hour12: true,
            });
        },
        fmt(val) {
            return Number(val || 0).toLocaleString("en-PH", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        },

        // ── WEBSOCKET (FX9600) ──────────────────────────────────────
        connectWebSocket() {
            const wsUrl = `ws://${window.location.hostname}:${window.WS_PORT || 8888}`;
            this.ws = new WebSocket(wsUrl);
            this.ws.onopen = () => {
                this.wsConnected = true;
                clearTimeout(this.wsReconnectTimer);
                this.ws.send(
                    JSON.stringify({ type: "subscribe", channel: "retail" }),
                );
            };
            this.ws.onmessage = (e) => {
                try {
                    const msg = JSON.parse(e.data);
                    if (msg.type === "tags" && Array.isArray(msg.tags)) {
                        this.handleTags(msg.tags);
                    }
                } catch (err) {}
            };
            this.ws.onclose = () => {
                this.wsConnected = false;
                this.wsReconnectTimer = setTimeout(
                    () => this.connectWebSocket(),
                    3000,
                );
            };
            this.ws.onerror = () => this.ws.close();
        },

        // FX9600 WebSocket tags
        handleTags(tags) {
            const itemMap = {};
            this.items.forEach((i) => {
                if (!i.epc_tag) return;
                itemMap[i.epc_tag.trim().toLowerCase()] = i;
            });
            tags.forEach((tag) => {
                const epc = tag.idHex.toLowerCase();
                const matched = itemMap[epc];
                if (!matched) return;
                this.addToCartByEpc(epc, matched, "ws");
            });
        },

        // ── DS9908R HID ─────────────────────────────────────────────
        focusHid() {
            this.$nextTick(() => {
                const el = this.$refs.hidInput;
                if (el && document.activeElement !== el) el.focus();
            });
        },
        onHidBlur() {
            this.hidFocused = false;
            setTimeout(() => {
                const active = document.activeElement;
                const isInteractive =
                    active &&
                    ["BUTTON", "INPUT", "SELECT", "A", "TEXTAREA"].includes(
                        active.tagName,
                    );
                if (!isInteractive) this.focusHid();
            }, 150);
        },
        onWindowClick(e) {
            const tag = e.target?.tagName;
            if (["BUTTON", "SELECT", "A", "INPUT", "TEXTAREA"].includes(tag))
                return;
            this.focusHid();
        },
        handleHidScan() {
            const raw = this.hidBuffer.trim();
            this.hidBuffer = "";
            if (!raw) return;

            // Pure numeric 8–13 digits → barcode
            const isBarcode = /^\d{8,13}$/.test(raw);
            // Hex 16–24 chars → RFID EPC
            const isEpc = /^[0-9a-fA-F]{16,24}$/.test(raw);

            if (isBarcode) {
                this.handleBarcodeInput(raw);
            } else if (isEpc) {
                // Look up from loaded items registry first
                const epc = raw.toLowerCase();
                const matched = this.items.find((i) => i.epc_tag === epc);
                if (matched) {
                    this.addToCartByEpc(epc, matched, "hid");
                } else {
                    this.showScanError("RFID tag not registered");
                }
            } else {
                this.showScanError("Unrecognized scan: " + raw.slice(0, 20));
            }

            this.focusHid();
        },
        async handleBarcodeInput(barcode) {
            try {
                const { data } = await axios.get(
                    `/api/retail/tags/by-barcode/${barcode}`,
                );
                this.addToCartByEpc(data.epc_tag, data, "barcode");
            } catch (e) {
                if (e.response?.status === 404) {
                    this.showScanError("Barcode not found: " + barcode);
                } else {
                    this.showScanError("Barcode lookup failed");
                }
                playError();
            }
        },
        showScanError(msg) {
            this.scanError = msg;
            this.scanErrorKey++;
            clearTimeout(this.scanErrorTimer);
            this.scanErrorTimer = setTimeout(() => {
                this.scanError = null;
            }, 3000);
        },

        // ── SHARED CART ADD ─────────────────────────────────────────
        // source: 'ws' | 'hid' | 'barcode'
        addToCartByEpc(epc, itemData, source = "ws") {
            epc = epc.toLowerCase();
            if (this.scannedEpcs.has(epc)) return;

            if (!itemData) {
                this.showScanError("Item not found for EPC");
                return;
            }

            this.scannedEpcs.add(epc);

            const row = {
                uid: `${epc}-${Date.now()}`,
                epc_tag: epc,
                item_name: itemData.item_name,
                sku: itemData.sku,
                category: itemData.category ?? null,
                price: itemData.price ?? null,
                antenna_no: null,
                readAt: this.nowStamp(),
                isNew: true,
                source,
            };

            this.cart.unshift(row);
            this.lastScanItem = row;
            this.lastScanFlashKey++;
            playBeep();

            setTimeout(() => {
                row.isNew = false;
            }, 1400);

            axios
                .post("/api/retail/scans", {
                    session_id: this.sessionId,
                    epc_tag: epc,
                    antenna_no: row.antenna_no,
                })
                .catch(() => {});
        },

        // ── ITEMS ───────────────────────────────────────────────────
        async loadItems() {
            try {
                const { data } = await axios.get("/api/retail/tags");
                this.items = data.map((tag) => ({
                    epc_tag: tag.epc_tag,
                    item_name: tag.item_name,
                    sku: tag.sku,
                    category: tag.category ?? null,
                    price: tag.price ?? null,
                }));
            } catch (e) {
                console.error(e);
            }
        },

        // ── CART ────────────────────────────────────────────────────
        removeFromCart(uid) {
            const idx = this.cart.findIndex((i) => i.uid === uid);
            if (idx === -1) return;
            const epc = this.cart[idx].epc_tag;
            this.cart.splice(idx, 1);
            this.scannedEpcs.delete(epc);
        },
        confirmClearCart() {
            if (!confirm("Clear all items from cart?")) return;
            this.cart = [];
            this.scannedEpcs.clear();
            this.lastScanItem = null;
            this.cashTendered = null;
            this.removeDiscount();
        },

        // ── DISCOUNT ────────────────────────────────────────────────
        async applyDiscount() {
            this.discountError = "";
            const raw = this.promoInput.trim();
            if (!raw) return;

            const pctMatch = raw.match(/^(\d+(?:\.\d+)?)%?$/);
            if (pctMatch) {
                const pct = parseFloat(pctMatch[1]);
                if (pct > 0 && pct <= 100) {
                    this.discountType = "inline_percent";
                    this.discountValue = pct;
                    this.discountLabel = `${pct}% off`;
                    this.discountApplied = true;
                    return;
                }
                this.discountError = "Enter a percentage between 1–100";
                return;
            }

            this.applyingDiscount = true;
            try {
                const { data } = await axios.post(
                    "/api/retail/promo/validate",
                    { code: raw },
                );
                if (data.valid) {
                    this.discountType = data.discount_type;
                    this.discountValue = data.discount_value;
                    this.discountLabel = `${raw} (${data.discount_type === "percent" ? data.discount_value + "%" : "₱" + data.discount_value} off)`;
                    this.discountApplied = true;
                } else {
                    this.discountError = data.message || "Invalid promo code";
                }
            } catch (e) {
                this.discountError = "Could not validate code";
            } finally {
                this.applyingDiscount = false;
            }
        },
        removeDiscount() {
            this.discountApplied = false;
            this.discountType = null;
            this.discountValue = 0;
            this.discountLabel = "";
            this.discountError = "";
            this.promoInput = "";
        },

        // ── PAYMENT ─────────────────────────────────────────────────
        setCash(val) {
            this.cashTendered = val === null ? this.grandTotal : val;
        },

        // ── CHARGE ──────────────────────────────────────────────────
        async charge() {
            if (!this.canCharge || this.charging) return;
            this.charging = true;
            try {
                const payload = {
                    session_id: this.sessionId,
                    subtotal: this.subtotal,
                    discount: this.discountAmount,
                    discount_label: this.discountLabel || null,
                    total: this.grandTotal,
                    cash_tendered: this.cashTendered,
                    change: this.change,
                    items: this.cart.map((i) => ({
                        epc_tag: i.epc_tag,
                        item_name: i.item_name,
                        sku: i.sku,
                        price: i.price,
                    })),
                };
                const { data } = await axios.post(
                    "/api/retail/checkout",
                    payload,
                );

                this.completedReceipt = {
                    txId: data.transaction_id,
                    date: new Date().toLocaleString("en-PH"),
                    sessionId: this.sessionId,
                    items: [...this.cart],
                    subtotal: this.subtotal,
                    discount: this.discountAmount,
                    discountLabel: this.discountLabel,
                    total: this.grandTotal,
                    cashTendered: this.cashTendered,
                    change: this.change,
                };
                this.showReceipt = true;
            } catch (e) {
                alert("Checkout failed. Please try again.");
            } finally {
                this.charging = false;
            }
        },

        // ── RECEIPT ─────────────────────────────────────────────────
        saveReceipt() {
            const r = this.completedReceipt;
            const lines = [
                "⬡ RFID RETAIL — Official Receipt",
                `TX#${r.txId}  |  ${r.date}`,
                "─".repeat(36),
                ...r.items.map(
                    (i) =>
                        `${i.item_name.padEnd(24)} ${i.price ? "₱" + this.fmt(i.price) : "—"}`,
                ),
                "─".repeat(36),
                `Subtotal:       ₱${this.fmt(r.subtotal)}`,
                r.discount > 0
                    ? `Discount:      -₱${this.fmt(r.discount)}`
                    : null,
                `TOTAL:          ₱${this.fmt(r.total)}`,
                `Cash tendered:  ₱${this.fmt(r.cashTendered)}`,
                `Change:         ₱${this.fmt(r.change)}`,
                "─".repeat(36),
                "*** THANK YOU ***",
                r.sessionId,
            ]
                .filter(Boolean)
                .join("\n");

            const blob = new Blob([lines], { type: "text/plain" });
            const a = document.createElement("a");
            a.href = URL.createObjectURL(blob);
            a.download = `receipt-TX${r.txId}.txt`;
            a.click();
        },
        closeReceipt() {},
        newTransaction() {
            this.showReceipt = false;
            this.cart = [];
            this.scannedEpcs.clear();
            this.lastScanItem = null;
            this.cashTendered = null;
            this.sessionId = generateSessionId();
            this.completedReceipt = null;
            this.removeDiscount();
            this.$nextTick(() => this.focusHid());
        },

        // ── HISTORY ─────────────────────────────────────────────────
        async loadHistory() {
            this.loadingHistory = true;
            try {
                const { data } = await axios.get("/api/retail/transactions");
                this.transactions = data;
            } catch (e) {
            } finally {
                this.loadingHistory = false;
            }
        },
    },
};
</script>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Syne:wght@700;800&family=Inter:wght@400;500;600&display=swap");

/* ── HIDDEN HID INPUT ── */
.hid-hidden-input {
    position: fixed;
    left: -9999px;
    top: -9999px;
    width: 1px;
    height: 1px;
    opacity: 0;
    pointer-events: none;
}

/* ── ROOT ── */
.pos-root {
    min-height: 100vh;
    background: #f0f6ff;
    font-family: "Inter", sans-serif;
    color: #0f172a;
    display: flex;
    flex-direction: column;
    position: relative;
    overflow: hidden;
}
.scanline-overlay {
    position: fixed;
    inset: 0;
    background-image:
        linear-gradient(rgba(14, 100, 200, 0.07) 1px, transparent 1px),
        linear-gradient(90deg, rgba(14, 100, 200, 0.07) 1px, transparent 1px);
    background-size: 48px 48px;
    pointer-events: none;
    z-index: 100;
}

/* ── HEADER ── */
.pos-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 28px;
    height: 60px;
    background: #ffffff;
    border-bottom: 1.5px solid #e2eaf5;
    flex-shrink: 0;
    gap: 16px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}
.pos-header__brand {
    display: flex;
    align-items: center;
    gap: 12px;
}
.brand-icon {
    font-size: 1.4rem;
    color: #0ea5e9;
    line-height: 1;
}
.brand-name {
    font-family: "Syne", sans-serif;
    font-size: 0.95rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.02em;
    display: block;
    line-height: 1;
}
.brand-sub {
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
    color: #64748b;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    display: block;
    line-height: 1.5;
}
.pos-header__clock {
    text-align: center;
}
.clock-time {
    display: block;
    font-family: "DM Mono", monospace;
    font-size: 1.3rem;
    color: #0f172a;
    letter-spacing: 0.05em;
    line-height: 1;
}
.clock-date {
    display: block;
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
    color: #94a3b8;
    margin-top: 2px;
    letter-spacing: 0.06em;
}
.pos-header__status {
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Status pills */
.ws-badge {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 5px 10px;
    border-radius: 100px;
    font-family: "DM Mono", monospace;
    font-size: 0.6rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
    white-space: nowrap;
}
.ws-badge--live {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1d4ed8;
}
.ws-badge--off {
    background: #fee2e2;
    border: 1px solid #fecaca;
    color: #dc2626;
}
.ws-badge--hid {
    background: #fefce8;
    border: 1px solid #fef08a;
    color: #a16207;
}
.ws-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
    animation: blink 1.4s ease-in-out infinite;
}
@keyframes blink {
    0%,
    100% {
        opacity: 1;
    }
    50% {
        opacity: 0.2;
    }
}

.header-btn {
    background: #f1f5f9;
    border: 1px solid #e2eaf5;
    color: #475569;
    padding: 6px 14px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-family: "Inter", sans-serif;
    cursor: pointer;
    transition: all 0.15s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}
.header-btn:hover {
    background: #e2eaf5;
    color: #0f172a;
}

/* ── BODY ── */
.pos-body {
    flex: 1;
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 0;
    overflow: hidden;
    min-height: 0;
}

/* ── CART PANEL ── */
.cart-panel {
    display: flex;
    flex-direction: column;
    border-right: 1.5px solid #e2eaf5;
    background: #ffffff;
    overflow: hidden;
    min-height: 0;
}
.panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 24px;
    border-bottom: 1px solid #f1f5f9;
    flex-shrink: 0;
    background: #fafbff;
}
.panel-head__left {
    display: flex;
    align-items: center;
    gap: 10px;
}
.panel-title {
    font-family: "Syne", sans-serif;
    font-size: 0.75rem;
    letter-spacing: 0.1em;
    color: #0f172a;
    font-weight: 700;
}
.cart-badge {
    font-size: 0.72rem;
    padding: 2px 10px;
    border-radius: 100px;
    background: #f1f5f9;
    border: 1px solid #e2eaf5;
    color: #475569;
    font-family: "DM Mono", monospace;
    transition: all 0.2s;
}
.cart-badge--active {
    background: #0f172a;
    border-color: #0f172a;
    color: #fff;
}
.btn-clear-cart {
    font-size: 0.72rem;
    padding: 4px 10px;
    background: #fee2e2;
    border: 1px solid #fecaca;
    color: #dc2626;
    border-radius: 6px;
    cursor: pointer;
    font-family: "Inter", sans-serif;
    font-weight: 600;
}
.btn-clear-cart:hover {
    background: #fca5a5;
}

/* Scan flash */
.last-scan-flash {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 24px;
    background: #f0fdf4;
    border-bottom: 1px solid #bbf7d0;
    flex-shrink: 0;
}
.flash--barcode {
    background: #eff6ff;
    border-bottom-color: #bfdbfe;
}
.flash--hid {
    background: #fefce8;
    border-bottom-color: #fef08a;
}
.flash--error {
    background: #fef2f2;
    border-bottom-color: #fecaca;
}
.flash-check {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #dcfce7;
    color: #16a34a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.85rem;
    flex-shrink: 0;
}
.flash-check--error {
    background: #fee2e2;
    color: #dc2626;
}
.flash-content {
    flex: 1;
    min-width: 0;
}
.flash-name {
    display: block;
    font-size: 0.85rem;
    font-weight: 600;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.flash-sku {
    display: flex;
    align-items: center;
    gap: 6px;
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
    color: #16a34a;
}
.flash-source-badge {
    font-size: 0.55rem;
    font-weight: 700;
    padding: 1px 5px;
    border-radius: 3px;
    background: #dbeafe;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
}
.flash-source-badge--hid {
    background: #fef9c3;
    color: #854d0e;
    border-color: #fef08a;
}
.flash-source-badge--ws {
    background: #dcfce7;
    color: #15803d;
    border-color: #bbf7d0;
}
.flash-price {
    font-size: 1rem;
    font-weight: 800;
    color: #16a34a;
    font-family: "Syne", sans-serif;
    flex-shrink: 0;
}
.scan-flash-enter-active {
    animation: flashIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.scan-flash-leave-active {
    transition: opacity 0.3s;
}
.scan-flash-leave-to {
    opacity: 0;
}
@keyframes flashIn {
    from {
        transform: translateY(-8px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

/* Cart list */
.cart-list {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 8px 0;
}
.cart-list::-webkit-scrollbar {
    width: 4px;
}
.cart-list::-webkit-scrollbar-track {
    background: transparent;
}
.cart-list::-webkit-scrollbar-thumb {
    background: #e2eaf5;
    border-radius: 2px;
}

.cart-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    padding: 48px 24px;
    color: #94a3b8;
}
.scanner-pulse {
    position: relative;
    width: 80px;
    height: 80px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 20px;
}
.pulse-icon {
    font-size: 2rem;
    position: relative;
    z-index: 2;
    color: #cbd5e1;
}
.pulse-ring {
    position: absolute;
    border: 1.5px solid rgba(14, 165, 233, 0.2);
    border-radius: 50%;
    width: 50px;
    height: 50px;
    animation: radar 2.2s ease-out infinite;
}
.pulse-ring.r2 {
    width: 78px;
    height: 78px;
    animation-delay: 0.8s;
}
@keyframes radar {
    0% {
        opacity: 1;
        transform: scale(0.4);
    }
    100% {
        opacity: 0;
        transform: scale(1);
    }
}
.empty-label {
    font-family: "Syne", sans-serif;
    font-size: 1rem;
    color: #64748b;
    margin: 0 0 4px;
    font-weight: 700;
}
.empty-hint {
    font-size: 0.75rem;
    color: #94a3b8;
    margin: 0;
}

/* Cart rows */
.cart-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 24px;
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s;
}
.cart-row:hover {
    background: #f8faff;
}
.cart-row--new {
    animation: rowFlash 1.4s ease-out;
}
@keyframes rowFlash {
    0% {
        background: #dbeafe;
    }
    100% {
        background: transparent;
    }
}
.cart-row-enter-active {
    animation: rowIn 0.25s ease-out;
}
@keyframes rowIn {
    from {
        transform: translateX(-8px);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}
.cart-row__num {
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
    color: #94a3b8;
    width: 20px;
    flex-shrink: 0;
    text-align: right;
}
.cart-row__info {
    flex: 1;
    min-width: 0;
}
.cart-row__name {
    display: block;
    font-size: 0.9rem;
    font-weight: 600;
    color: #1e293b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 3px;
}
.cart-row__meta {
    display: flex;
    gap: 6px;
    align-items: center;
    flex-wrap: wrap;
}
.meta-sku {
    font-family: "DM Mono", monospace;
    font-size: 0.62rem;
    color: #1d4ed8;
    background: #eff6ff;
    padding: 1px 6px;
    border-radius: 4px;
    border: 1px solid #bfdbfe;
}
.meta-cat,
.meta-antenna,
.meta-time {
    font-size: 0.65rem;
    color: #64748b;
}
.meta-source {
    font-family: "DM Mono", monospace;
    font-size: 0.58rem;
    font-weight: 600;
    padding: 1px 5px;
    border-radius: 3px;
}
.meta-source--barcode {
    background: #dbeafe;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
}
.meta-source--hid {
    background: #fef9c3;
    color: #854d0e;
    border: 1px solid #fef08a;
}
.meta-source--ws {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
}
.cart-row__price {
    font-family: "DM Mono", monospace;
    font-size: 0.9rem;
    font-weight: 700;
    color: #0f172a;
    flex-shrink: 0;
}
.cart-row__remove {
    background: none;
    border: none;
    color: #94a3b8;
    cursor: pointer;
    font-size: 0.75rem;
    padding: 4px;
    border-radius: 4px;
    flex-shrink: 0;
    transition: color 0.15s;
}
.cart-row__remove:hover {
    color: #ef4444;
}

/* Cart footer */
.cart-footer {
    border-top: 1.5px solid #e2eaf5;
    padding: 14px 24px;
    background: #ffffff;
    flex-shrink: 0;
}
.cart-footer__row {
    display: flex;
    justify-content: space-between;
    font-size: 0.82rem;
    color: #64748b;
    margin-bottom: 4px;
}
.cart-footer__row--discount .discount-val {
    color: #16a34a;
}
.cart-footer__total {
    display: flex;
    justify-content: space-between;
    font-size: 1.15rem;
    font-weight: 800;
    color: #0f172a;
    margin-top: 8px;
    padding-top: 8px;
    border-top: 1px solid #f1f5f9;
    font-family: "Syne", sans-serif;
}

/* ── CHECKOUT PANEL ── */
.checkout-panel {
    display: flex;
    flex-direction: column;
    padding: 20px 22px;
    gap: 14px;
    overflow-y: auto;
    background: #ffffff;
}
.checkout-panel::-webkit-scrollbar {
    width: 4px;
}
.checkout-panel::-webkit-scrollbar-thumb {
    background: #e2eaf5;
    border-radius: 2px;
}
.checkout-block {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.checkout-block__label {
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
    letter-spacing: 0.1em;
    color: #94a3b8;
    font-weight: 600;
    text-transform: uppercase;
}
.checkout-divider {
    height: 1px;
    background: #f1f5f9;
    margin: 2px 0;
}

.pos-input {
    width: 100%;
    padding: 10px 14px;
    background: #ffffff;
    border: 1.5px solid #e2eaf5;
    border-radius: 10px;
    color: #0f172a;
    font-family: "Inter", sans-serif;
    font-size: 0.9rem;
    outline: none;
    box-sizing: border-box;
    transition: all 0.15s;
}
.pos-input:focus {
    border-color: #7dd3fc;
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
}
.pos-input--cash {
    font-family: "DM Mono", monospace;
    font-size: 1.15rem;
    font-weight: 700;
    text-align: right;
}
.pos-input:disabled {
    opacity: 0.5;
    background: #f8fafc;
}

.discount-row {
    display: flex;
    gap: 8px;
}
.discount-row .pos-input {
    flex: 1;
}
.btn-apply {
    padding: 10px 16px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1d4ed8;
    border-radius: 10px;
    font-size: 0.82rem;
    font-family: "Inter", sans-serif;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.15s;
}
.btn-apply:hover:not(:disabled) {
    background: #dbeafe;
}
.btn-apply:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}
.btn-remove-discount {
    padding: 10px 14px;
    background: #fee2e2;
    border: 1px solid #fecaca;
    color: #dc2626;
    border-radius: 10px;
    font-size: 0.82rem;
    cursor: pointer;
}
.discount-error {
    font-size: 0.72rem;
    color: #dc2626;
}
.discount-ok {
    font-size: 0.72rem;
    color: #16a34a;
}

.total-display {
    background: #fafbff;
    border: 1.5px solid #e2eaf5;
    border-radius: 14px;
    padding: 14px 18px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}
.total-display__label {
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
    letter-spacing: 0.1em;
    color: #0ea5e9;
    font-weight: 700;
    margin-bottom: 4px;
    text-transform: uppercase;
}
.total-display__amount {
    font-family: "Syne", sans-serif;
    font-size: 2.2rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.04em;
}

.denom-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 6px;
}
.denom-btn {
    padding: 8px 0;
    background: #ffffff;
    border: 1.5px solid #e2eaf5;
    color: #64748b;
    border-radius: 8px;
    font-size: 0.75rem;
    font-family: "DM Mono", monospace;
    cursor: pointer;
    transition: all 0.15s;
}
.denom-btn:hover {
    border-color: #7dd3fc;
    color: #0284c7;
    background: #f0f9ff;
}
.denom-btn--active {
    background: #0f172a;
    border-color: #0f172a;
    color: #fff;
}

.change-display {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 16px;
    border-radius: 10px;
    border: 1.5px solid transparent;
    transition: all 0.2s;
}
.change-display--ok {
    background: #f0fdf4;
    border-color: #bbf7d0;
}
.change-display--short {
    background: #fef2f2;
    border-color: #fecaca;
}
.change-display__label {
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
    letter-spacing: 0.12em;
    color: #64748b;
    text-transform: uppercase;
}
.change-display__amount {
    font-family: "DM Mono", monospace;
    font-size: 1.1rem;
    font-weight: 700;
    color: #0f172a;
}
.change-display--ok .change-display__amount {
    color: #16a34a;
}
.change-display--short .change-display__amount {
    color: #dc2626;
}

.btn-charge {
    width: 100%;
    padding: 16px;
    border-radius: 12px;
    border: none;
    font-family: "Inter", sans-serif;
    font-size: 0.85rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.btn-charge--ready {
    background: #0f172a;
    color: #fff;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
}
.btn-charge--ready:hover {
    background: #1e293b;
    transform: translateY(-1px);
}
.btn-charge--ready:active {
    transform: translateY(0);
}
.btn-charge--disabled {
    background: #f1f5f9;
    color: #94a3b8;
    cursor: not-allowed;
    border: 1px solid #e2eaf5;
}
.charge-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-top-color: #fff;
    border-radius: 50%;
    animation: spin 0.7s linear infinite;
}
@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

.session-info {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-top: 4px;
}
.session-info__row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.7rem;
    color: #94a3b8;
}
.session-info__row code {
    font-family: "DM Mono", monospace;
    font-size: 0.62rem;
    color: #64748b;
}

/* ── RECEIPT MODAL ── */
.modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 200;
    backdrop-filter: blur(4px);
}
.receipt-modal {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    max-height: 92vh;
    overflow-y: auto;
    padding: 8px;
}
.receipt-paper {
    background: #fffef5;
    width: 320px;
    box-shadow:
        0 20px 60px rgba(0, 0, 0, 0.15),
        4px 0 0 #f5f0dc,
        -4px 0 0 #f5f0dc;
    border-radius: 2px;
}
.receipt-teeth--top {
    height: 10px;
    background: radial-gradient(
            circle at 6px -2px,
            transparent 7px,
            #fffef5 8px
        )
        repeat-x;
    background-size: 12px 10px;
    margin-bottom: -2px;
}
.receipt-teeth--bottom {
    height: 10px;
    background: radial-gradient(
            circle at 6px 12px,
            transparent 7px,
            #fffef5 8px
        )
        repeat-x;
    background-size: 12px 10px;
    margin-top: 2px;
}
.receipt-body {
    padding: 4px 28px 8px;
    font-family: "DM Mono", monospace;
    color: #1a1a1a;
}
.receipt-store {
    font-size: 1rem;
    font-weight: 700;
    text-align: center;
    letter-spacing: 0.12em;
    margin-bottom: 2px;
}
.receipt-tagline {
    font-size: 0.68rem;
    text-align: center;
    color: #888;
    letter-spacing: 0.08em;
    margin-bottom: 4px;
}
.receipt-date {
    font-size: 0.65rem;
    color: #aaa;
    text-align: center;
}
.receipt-tx {
    font-size: 0.65rem;
    color: #aaa;
    text-align: center;
    margin-bottom: 6px;
}
.receipt-rule {
    font-size: 0.65rem;
    color: #ccc;
    text-align: center;
    margin: 4px 0;
    user-select: none;
}
.receipt-cols {
    display: flex;
    justify-content: space-between;
    font-size: 0.62rem;
    font-weight: 700;
    color: #888;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    padding: 2px 0;
}
.receipt-item {
    padding: 5px 0;
    border-bottom: 1px dashed #eee;
}
.receipt-item__main {
    display: flex;
    align-items: baseline;
    gap: 4px;
}
.receipt-item__name {
    flex: 1;
    font-size: 0.78rem;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.receipt-item__qty {
    font-size: 0.65rem;
    color: #888;
    min-width: 20px;
    text-align: center;
}
.receipt-item__price {
    font-size: 0.78rem;
    font-weight: 700;
    min-width: 70px;
    text-align: right;
}
.receipt-item__sku {
    font-size: 0.6rem;
    color: #aaa;
    margin-top: 1px;
}
.receipt-summary-row {
    display: flex;
    justify-content: space-between;
    font-size: 0.72rem;
    color: #555;
    padding: 2px 0;
}
.receipt-grand {
    display: flex;
    justify-content: space-between;
    font-size: 1.05rem;
    font-weight: 800;
    padding: 3px 0;
    color: #0f172a;
}
.receipt-grand--change {
    color: #16a34a;
}
.receipt-thank {
    text-align: center;
    font-size: 0.68rem;
    color: #888;
    letter-spacing: 0.15em;
    margin: 6px 0 2px;
}
.receipt-session {
    text-align: center;
    font-size: 0.55rem;
    color: #bbb;
    margin-bottom: 4px;
}
.receipt-actions {
    display: flex;
    gap: 10px;
}
.btn-save-receipt {
    padding: 10px 20px;
    background: #fff;
    border: 1.5px solid #e2eaf5;
    color: #64748b;
    border-radius: 10px;
    font-family: "Inter", sans-serif;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.btn-save-receipt:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
}
.btn-new-tx {
    padding: 10px 20px;
    background: #0f172a;
    border: none;
    color: #fff;
    border-radius: 10px;
    font-family: "Inter", sans-serif;
    font-size: 0.82rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s;
}
.btn-new-tx:hover {
    background: #1e293b;
}

/* ── HISTORY DRAWER ── */
.drawer-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.4);
    z-index: 150;
    backdrop-filter: blur(2px);
}
.history-drawer {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    width: 380px;
    background: #fff;
    border-left: 1.5px solid #e2eaf5;
    z-index: 160;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: -4px 0 20px rgba(0, 0, 0, 0.05);
}
.drawer-enter-active,
.drawer-leave-active {
    transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}
.drawer-enter-from,
.drawer-leave-to {
    transform: translateX(100%);
}
.drawer-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 22px;
    border-bottom: 1px solid #f1f5f9;
    flex-shrink: 0;
    background: #fafbff;
}
.drawer-title {
    font-family: "Syne", sans-serif;
    font-size: 0.85rem;
    font-weight: 700;
    color: #0f172a;
}
.drawer-close {
    background: #f1f5f9;
    border: none;
    color: #64748b;
    cursor: pointer;
    font-size: 1rem;
    padding: 4px 10px;
    border-radius: 8px;
}
.drawer-close:hover {
    color: #ef4444;
    background: #fee2e2;
}
.drawer-body {
    flex: 1;
    overflow-y: auto;
    padding: 12px 0;
}
.drawer-loading,
.drawer-empty {
    padding: 32px 22px;
    font-size: 0.82rem;
    color: #94a3b8;
    text-align: center;
}
.tx-row {
    padding: 12px 22px;
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.12s;
    cursor: default;
}
.tx-row:hover {
    background: #f8faff;
}
.tx-row__top {
    display: flex;
    justify-content: space-between;
    margin-bottom: 4px;
}
.tx-row__id {
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    color: #1d4ed8;
}
.tx-row__total {
    font-family: "DM Mono", monospace;
    font-size: 0.82rem;
    font-weight: 700;
    color: #0f172a;
}
.tx-row__meta {
    font-size: 0.7rem;
    color: #64748b;
}

/* ── RESPONSIVE ── */
@media (max-width: 900px) {
    .pos-body {
        grid-template-columns: 1fr;
        grid-template-rows: 1fr auto;
    }
    .cart-panel {
        border-right: none;
        border-bottom: 1.5px solid #e2eaf5;
        max-height: 55vh;
    }
    .checkout-panel {
        max-height: 45vh;
    }
}
</style>
