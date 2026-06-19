<template>
    <div class="page-root">
        <div class="bg-grid"></div>
        <div class="page-wrap">
            <!-- POC Note -->
            <div class="poc-banner">
                <div class="poc-icon">⚠️</div>
                <div class="poc-body">
                    <strong>POC Mode — Manual Scan</strong>
                    In production, this step should be a
                    <strong>Print &amp; Encode</strong> workflow: the operator
                    selects a SKU, clicks Print, and the RFID printer
                    simultaneously encodes the EPC onto the tag and registers it
                    in the system — no manual scan needed. For this
                    proof-of-concept, scanning is used to simulate that
                    registration.
                </div>
            </div>

            <!-- Top Bar -->
            <header class="top-bar">
                <div class="top-bar__left">
                    <a href="/retail" class="back-btn">← Retail</a>
                    <div class="page-title-group">
                        <div class="title-icon">📥</div>
                        <div>
                            <h1 class="page-title">EPC Tag Registration</h1>
                            <p class="page-sub">
                                Scan to link RFID tags (EPC) to SKUs from the
                                Product Catalogue
                            </p>
                        </div>
                    </div>
                </div>
                <div class="live-clock">
                    <span class="clock-label">LOCAL TIME</span>
                    <span class="clock-time">{{ localTime }}</span>
                    <span class="clock-date">{{ localDate }}</span>
                </div>
                <div class="top-bar__right">
                    <!-- FX9600 WebSocket Status -->
                    <div
                        class="stat-pill"
                        :class="wsConnected ? 'pill-live' : 'pill-disconnected'"
                        title="FX9600 WebSocket"
                    >
                        <span class="stat-dot"></span>
                        <span>FX9600 {{ wsConnected ? "LIVE" : "…" }}</span>
                    </div>
                    <!-- DS9908R HID Status -->
                    <div
                        class="stat-pill"
                        :class="hidFocused ? 'pill-live' : 'pill-hid-idle'"
                        title="DS9908R HID Scanner"
                    >
                        <span class="stat-dot hid-dot"></span>
                        <span
                            >DS9908R
                            {{ hidFocused ? "READY" : "CLICK TO ARM" }}</span
                        >
                    </div>
                </div>
            </header>

            <!-- EPC Registration Card -->
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="card-title">📡 EPC Tag Registration</h2>
                    <span class="form-hint"
                        >Select a SKU then scan tags via FX9600 or DS9908R</span
                    >
                </div>
                <div class="card-body">
                    <div class="form-group mb-3">
                        <label class="form-label">
                            Select SKU to assign tags to
                            <span class="required">*</span>
                        </label>
                        <select v-model="selectedItemId" class="form-input">
                            <option value="">
                                — Choose a registered item —
                            </option>
                            <option
                                v-for="item in items"
                                :key="item.id"
                                :value="item.id"
                            >
                                {{ item.sku }} — {{ item.item_name }} ({{
                                    item.price
                                        ? "₱" + Number(item.price).toFixed(2)
                                        : "no price"
                                }})
                            </option>
                        </select>
                    </div>

                    <!-- Scanner Status Bar — click to arm HID -->
                    <div
                        class="scan-status-bar"
                        :class="selectedItemId ? 'status-ready' : 'status-idle'"
                        @click="focusHidRfidInput"
                        style="cursor: pointer"
                    >
                        <div class="scanner-anim" v-if="selectedItemId">
                            <span class="scanner-ring"></span>
                            <span class="scanner-ring r2"></span>
                            <span class="scanner-dot-icon">📡</span>
                        </div>
                        <div v-if="!selectedItemId">
                            ⬆ Select a SKU above to start scanning
                        </div>
                        <div v-else class="scanner-labels">
                            <span class="scanner-label-row">
                                <span class="scanner-badge fx">FX9600</span>
                                WebSocket RFID — scanning automatically
                            </span>
                            <span class="scanner-label-row">
                                <span class="scanner-badge hid">DS9908R</span>
                                HID input
                                {{
                                    hidFocused
                                        ? "armed ✓ — scan now"
                                        : "— click here to arm"
                                }}
                            </span>
                        </div>
                    </div>

                    <!--
                        DS9908R HID RFID/Barcode scanner support.
                        Visually hidden but always focused when a SKU is selected.
                        Configure the DS9908R to send ENTER after every scan.
                        Supports both RFID EPC tags and barcodes (for lookup).
                    -->
                    <input
                        ref="hidRfidInput"
                        v-model="hidRfidBuffer"
                        class="hid-rfid-input"
                        type="text"
                        autocomplete="off"
                        autocorrect="off"
                        autocapitalize="off"
                        spellcheck="false"
                        inputmode="none"
                        @keydown.enter.prevent="handleHidRfidScan"
                        @keydown.tab.prevent="handleHidRfidScan"
                        @focus="hidFocused = true"
                        @blur="onHidBlur"
                    />

                    <div v-if="pendingTags.length" class="pending-wrap">
                        <div class="pending-header">
                            <span class="pending-title">
                                📋 Pending — {{ pendingTags.length }} tag(s) to
                                save
                            </span>
                            <button
                                class="btn-clear-pending"
                                @click="clearPending"
                            >
                                ✕ Clear
                            </button>
                        </div>
                        <div class="pending-list">
                            <div
                                v-for="tag in pendingTags"
                                :key="tag.epc_tag"
                                class="pending-row"
                            >
                                <div class="pending-row-left">
                                    <span
                                        class="pending-source-badge"
                                        :class="
                                            tag.source === 'hid'
                                                ? 'badge-hid'
                                                : 'badge-fx'
                                        "
                                    >
                                        {{
                                            tag.source === "hid"
                                                ? "DS9908R"
                                                : "FX9600"
                                        }}
                                    </span>
                                    <code class="epc-code">{{
                                        tag.epc_tag
                                    }}</code>
                                </div>
                                <span class="pending-time">{{
                                    tag.scanned_at
                                }}</span>
                            </div>
                        </div>
                        <div class="pending-actions">
                            <button
                                class="btn-save-tags"
                                :disabled="savingTags"
                                @click="savePendingTags"
                            >
                                {{
                                    savingTags
                                        ? "Saving…"
                                        : "💾 Save " +
                                          pendingTags.length +
                                          " Tag(s)"
                                }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Registered Tags Table -->
            <div class="card" v-if="selectedItemId">
                <div class="card-header flex-between">
                    <h2 class="card-title">
                        🏷 Tags registered to:
                        <span class="sku-badge">{{ selectedItemLabel }}</span>
                    </h2>
                    <span class="form-hint"
                        >{{ registeredTags.length }} tag(s)</span
                    >
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>EPC Tag</th>
                                <th>Registered At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="registeredTags.length === 0">
                                <td colspan="3" class="empty-cell">
                                    No tags registered yet for this SKU.
                                </td>
                            </tr>
                            <tr
                                v-for="tag in registeredTags"
                                :key="tag.id"
                                class="data-row"
                            >
                                <td>
                                    <code class="epc-code">{{
                                        tag.epc_tag
                                    }}</code>
                                </td>
                                <td>{{ tag.received_at ?? "—" }}</td>
                                <td>
                                    <button
                                        @click="deleteTag(tag.id)"
                                        class="btn-delete"
                                    >
                                        🗑
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: "EpcTagRegistration",
    data() {
        return {
            items: [],
            selectedItemId: "",
            registeredTags: [],
            pendingTags: [],
            hidRfidBuffer: "",
            hidFocused: false,
            savingTags: false,
            scannedThisSession: new Set(),
            ws: null,
            wsConnected: false,
            wsReconnectTimer: null,
            localTime: "",
            localDate: "",
            clockInterval: null,
        };
    },
    computed: {
        selectedItemLabel() {
            const item = this.items.find((i) => i.id == this.selectedItemId);
            return item ? `${item.sku} — ${item.item_name}` : "";
        },
    },
    watch: {
        selectedItemId(val) {
            if (val) {
                this.loadRegisteredTags();
                this.$nextTick(() => this.focusHidRfidInput());
            } else {
                this.registeredTags = [];
            }
            this.scannedThisSession.clear();
            this.pendingTags = [];
            this.hidRfidBuffer = "";
        },
    },
    mounted() {
        this.tickClock();
        this.clockInterval = setInterval(this.tickClock, 1000);
        this.loadItems();
        this.connectWebSocket();
        this.$nextTick(() => this.focusHidRfidInput());

        // Re-arm HID on any click in the page
        window.addEventListener("click", this.onWindowClick);
    },
    beforeUnmount() {
        clearInterval(this.clockInterval);
        clearTimeout(this.wsReconnectTimer);
        window.removeEventListener("click", this.onWindowClick);
        if (this.ws) this.ws.close();
    },
    methods: {
        // ─── Clock ────────────────────────────────────────────────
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

        // ─── WebSocket (FX9600) ───────────────────────────────────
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
            this.ws.onmessage = (event) => {
                try {
                    const msg = JSON.parse(event.data);
                    if (msg.type === "tags" && Array.isArray(msg.tags)) {
                        this.handleWsTags(msg.tags);
                    }
                } catch (e) {}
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
        handleWsTags(tags) {
            if (!this.selectedItemId) return;
            tags.forEach((tag) => {
                this.addPendingEpc(tag.idHex, "fx9600");
            });
        },

        // ─── HID Input (DS9908R) ──────────────────────────────────
        focusHidRfidInput() {
            if (!this.selectedItemId) return;
            this.$nextTick(() => {
                const el = this.$refs.hidRfidInput;
                if (el && document.activeElement !== el) {
                    el.focus();
                }
            });
        },
        onHidBlur() {
            this.hidFocused = false;
            // Re-focus after a short delay unless user clicked a button/select
            setTimeout(() => {
                const active = document.activeElement;
                const isInteractive =
                    active &&
                    (active.tagName === "BUTTON" ||
                        active.tagName === "SELECT" ||
                        active.tagName === "A" ||
                        active.tagName === "INPUT");
                if (!isInteractive && this.selectedItemId) {
                    this.focusHidRfidInput();
                }
            }, 150);
        },
        onWindowClick(e) {
            // Don't steal focus from real interactive elements
            const tag = e.target?.tagName;
            if (tag === "BUTTON" || tag === "SELECT" || tag === "A") return;
            this.focusHidRfidInput();
        },
        handleHidRfidScan() {
            const raw = this.hidRfidBuffer.trim();
            this.hidRfidBuffer = "";

            if (!raw) return;

            // DS9908R may send multiple tags in one burst (newline/comma separated)
            String(raw)
                .split(/[\r\n,;]+/)
                .map((x) => x.trim())
                .filter(Boolean)
                .forEach((epc) => this.addPendingEpc(epc, "hid"));

            this.focusHidRfidInput();
        },

        // ─── Shared EPC logic ─────────────────────────────────────
        normalizeEpc(value) {
            return String(value || "")
                .trim()
                .replace(/\s+/g, "")
                .toLowerCase();
        },
        addPendingEpc(raw, source = "fx9600") {
            const epc = this.normalizeEpc(raw);
            if (!epc || !this.selectedItemId) return;
            if (this.scannedThisSession.has(epc)) return;
            if (this.registeredTags.some((t) => t.epc_tag === epc)) return;
            if (this.pendingTags.some((t) => t.epc_tag === epc)) return;

            this.scannedThisSession.add(epc);
            this.pendingTags.push({
                epc_tag: epc,
                scanned_at: this.nowStamp(),
                source, // 'hid' or 'fx9600' — shown as badge in pending list
            });
        },

        // ─── API calls ────────────────────────────────────────────
        async loadItems() {
            try {
                const res = await axios.get("/api/retail/items");
                this.items = res.data;
            } catch (e) {
                console.error(e);
            }
        },
        async loadRegisteredTags() {
            if (!this.selectedItemId) return;
            try {
                const { data } = await axios.get(
                    `/api/retail/tags?item_id=${this.selectedItemId}`,
                );
                this.registeredTags = data;
            } catch (e) {
                console.error(e);
            }
        },
        async savePendingTags() {
            if (!this.pendingTags.length || this.savingTags) return;
            this.savingTags = true;
            try {
                await Promise.all(
                    this.pendingTags.map((tag) =>
                        axios.post("/api/retail/tags", {
                            epc_tag: tag.epc_tag,
                            item_id: this.selectedItemId,
                        }),
                    ),
                );
                this.pendingTags = [];
                this.scannedThisSession.clear();
                await this.loadRegisteredTags();
            } catch (e) {
                const msg =
                    e.response?.data?.errors?.epc_tag?.[0] ??
                    e.response?.data?.message ??
                    "Failed to save RFID tags.";
                alert("❌ " + msg);
            } finally {
                this.savingTags = false;
                this.focusHidRfidInput();
            }
        },
        clearPending() {
            this.pendingTags = [];
            this.scannedThisSession.clear();
        },
        async deleteTag(id) {
            if (!confirm("Delete this EPC tag registration?")) return;
            try {
                await axios.delete(`/api/retail/tags/${id}`);
                await this.loadRegisteredTags();
            } catch (e) {
                alert(
                    "❌ " +
                        (e.response?.data?.message ??
                            "Cannot delete this tag."),
                );
            }
        },
    },
};
</script>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Syne:wght@700;800&family=Inter:wght@400;500;600&display=swap");

/* ── Hidden HID input ─────────────────────────────────────────── */
.hid-rfid-input {
    position: fixed;
    left: -9999px;
    top: -9999px;
    width: 1px;
    height: 1px;
    opacity: 0;
    pointer-events: none;
}

/* ── Layout ───────────────────────────────────────────────────── */
.page-root {
    min-height: 100vh;
    background: #f0f6ff;
    font-family: "Inter", sans-serif;
    position: relative;
    overflow-x: hidden;
}
.bg-grid {
    position: fixed;
    inset: 0;
    background-image:
        linear-gradient(rgba(14, 100, 200, 0.07) 1px, transparent 1px),
        linear-gradient(90deg, rgba(14, 100, 200, 0.07) 1px, transparent 1px);
    background-size: 48px 48px;
    pointer-events: none;
    z-index: 0;
}
.page-wrap {
    position: relative;
    z-index: 1;
    max-width: 1280px;
    margin: 0 auto;
    padding: 36px 24px 48px;
}
.mb-4 {
    margin-bottom: 20px;
}
.mb-3 {
    margin-bottom: 14px;
}

/* ── Top bar ──────────────────────────────────────────────────── */
.top-bar {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}
.top-bar__left {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
}
.top-bar__right {
    display: flex;
    align-items: center;
    gap: 8px;
}
.back-btn {
    font-size: 0.8rem;
    font-weight: 600;
    color: #64748b;
    text-decoration: none;
    padding: 6px 12px;
    background: #fff;
    border: 1px solid #e2eaf5;
    border-radius: 8px;
    white-space: nowrap;
    transition:
        color 0.15s,
        border-color 0.15s;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}
.back-btn:hover {
    color: #0ea5e9;
    border-color: #7dd3fc;
}
.page-title-group {
    display: flex;
    align-items: center;
    gap: 12px;
}
.title-icon {
    font-size: 2rem;
    line-height: 1;
}
.page-title {
    font-family: "Syne", sans-serif;
    font-size: 1.6rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.03em;
    margin: 0 0 2px;
    line-height: 1;
}
.page-sub {
    font-size: 0.78rem;
    color: #64748b;
    margin: 0;
}

/* ── Clock ────────────────────────────────────────────────────── */
.live-clock {
    display: flex;
    flex-direction: column;
    align-items: center;
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 14px;
    padding: 10px 22px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    gap: 1px;
}
.clock-label {
    font-family: "DM Mono", monospace;
    font-size: 0.6rem;
    color: #94a3b8;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}
.clock-time {
    font-family: "DM Mono", monospace;
    font-size: 1.45rem;
    font-weight: 500;
    color: #0f172a;
    letter-spacing: 0.04em;
    line-height: 1.1;
}
.clock-date {
    font-family: "DM Mono", monospace;
    font-size: 0.68rem;
    color: #64748b;
}

/* ── Status pills ─────────────────────────────────────────────── */
.stat-pill {
    display: flex;
    align-items: center;
    gap: 7px;
    background: #fff;
    font-size: 0.68rem;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 100px;
    font-family: "DM Mono", monospace;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
    white-space: nowrap;
}
.pill-live {
    border: 1px solid rgba(34, 197, 94, 0.3);
    color: #16a34a;
}
.pill-disconnected {
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #dc2626;
}
.pill-hid-idle {
    border: 1px solid rgba(250, 204, 21, 0.4);
    color: #a16207;
}

.stat-dot {
    width: 7px;
    height: 7px;
    background: #22c55e;
    border-radius: 50%;
    animation: blink 1.4s ease-in-out infinite;
}
.hid-dot {
    background: #eab308;
}
.pill-live .hid-dot {
    background: #22c55e;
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

/* ── Cards ────────────────────────────────────────────────────── */
.card {
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    margin-bottom: 20px;
}
.card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 24px;
    border-bottom: 1px solid #f1f5f9;
    background: #fafbff;
}
.flex-between {
    justify-content: space-between;
}
.card-title {
    font-family: "Syne", sans-serif;
    font-size: 1rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}
.card-body {
    padding: 24px;
}
.form-hint {
    font-size: 0.72rem;
    color: #94a3b8;
    margin-left: auto;
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.form-label {
    font-size: 0.78rem;
    font-weight: 600;
    color: #374151;
}
.required {
    color: #ef4444;
}
.form-input {
    padding: 9px 12px;
    border: 1.5px solid #e2eaf5;
    border-radius: 10px;
    font-size: 0.875rem;
    color: #0f172a;
    background: #fff;
    transition: border-color 0.15s;
    outline: none;
}
.form-input:focus {
    border-color: #7dd3fc;
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
}

/* ── Scan status bar ──────────────────────────────────────────── */
.scan-status-bar {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 18px;
    border-radius: 12px;
    font-size: 0.85rem;
    font-weight: 500;
    margin-bottom: 14px;
    margin-top: 12px;
    transition:
        border-color 0.2s,
        background 0.2s;
}
.status-idle {
    background: #f8fafc;
    border: 1.5px dashed #e2eaf5;
    color: #94a3b8;
}
.status-ready {
    background: #f0fdf4;
    border: 1.5px solid #86efac;
    color: #16a34a;
}
.scanner-labels {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.scanner-label-row {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.8rem;
}
.scanner-badge {
    font-family: "DM Mono", monospace;
    font-size: 0.62rem;
    font-weight: 600;
    padding: 2px 7px;
    border-radius: 4px;
    letter-spacing: 0.04em;
    flex-shrink: 0;
}
.scanner-badge.fx {
    background: #dbeafe;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
}
.scanner-badge.hid {
    background: #fef9c3;
    color: #854d0e;
    border: 1px solid #fef08a;
}

/* ── Scanner animation ────────────────────────────────────────── */
.scanner-anim {
    position: relative;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.scanner-dot-icon {
    position: relative;
    z-index: 2;
    font-size: 1.2rem;
    line-height: 1;
}
.scanner-ring {
    position: absolute;
    border: 2px solid rgba(14, 165, 233, 0.3);
    border-radius: 50%;
    animation: radar 2s ease-out infinite;
    width: 28px;
    height: 28px;
}
.scanner-ring.r2 {
    width: 42px;
    height: 42px;
    animation-delay: 0.7s;
}
@keyframes radar {
    0% {
        opacity: 1;
        transform: scale(0.35);
    }
    100% {
        opacity: 0;
        transform: scale(1);
    }
}

/* ── Pending list ─────────────────────────────────────────────── */
.pending-wrap {
    margin-top: 14px;
    border: 1.5px solid #e2eaf5;
    border-radius: 14px;
    overflow: hidden;
}
.pending-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 18px;
    background: #fafbff;
    border-bottom: 1px solid #f1f5f9;
}
.pending-title {
    font-family: "DM Mono", monospace;
    font-size: 0.78rem;
    font-weight: 600;
    color: #0f172a;
}
.btn-clear-pending {
    background: #fee2e2;
    border: 1px solid #fecaca;
    color: #dc2626;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 0.72rem;
    cursor: pointer;
}
.pending-list {
    max-height: 240px;
    overflow-y: auto;
    padding: 8px 0;
}
.pending-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 18px;
    border-bottom: 1px solid #f8faff;
    gap: 12px;
}
.pending-row:last-child {
    border-bottom: none;
}
.pending-row-left {
    display: flex;
    align-items: center;
    gap: 8px;
}
.pending-source-badge {
    font-family: "DM Mono", monospace;
    font-size: 0.6rem;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 4px;
    flex-shrink: 0;
}
.badge-hid {
    background: #fef9c3;
    color: #854d0e;
    border: 1px solid #fef08a;
}
.badge-fx {
    background: #dbeafe;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
}
.pending-time {
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
    color: #94a3b8;
    flex-shrink: 0;
}
.pending-actions {
    padding: 14px 18px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    justify-content: flex-end;
}
.btn-save-tags {
    background: #0f172a;
    color: #fff;
    border: none;
    padding: 10px 24px;
    border-radius: 10px;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s;
}
.btn-save-tags:hover:not(:disabled) {
    background: #1e293b;
}
.btn-save-tags:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* ── Table ────────────────────────────────────────────────────── */
.table-wrap {
    overflow-x: auto;
    max-height: 480px;
    overflow-y: auto;
}
.data-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.data-table thead {
    background: #0f172a;
    position: sticky;
    top: 0;
    z-index: 2;
}
.data-table thead th {
    padding: 13px 16px;
    text-align: left;
    font-family: "DM Mono", monospace;
    font-size: 0.66rem;
    font-weight: 500;
    color: #94a3b8;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    white-space: nowrap;
}
.data-row td {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}
.data-row:hover td {
    background: #f8faff;
}
.data-row:last-child td {
    border-bottom: none;
}
.epc-code {
    font-family: "DM Mono", monospace;
    font-size: 0.78rem;
    background: #f1f5f9;
    color: #0f172a;
    padding: 3px 8px;
    border-radius: 6px;
}
.sku-badge {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    padding: 2px 10px;
    border-radius: 100px;
}
.empty-cell {
    padding: 52px 24px;
    text-align: center;
    color: #94a3b8;
    font-size: 0.875rem;
}
.btn-delete {
    background: #fee2e2;
    color: #dc2626;
    border: 1px solid #fecaca;
    padding: 5px 10px;
    border-radius: 8px;
    font-size: 0.78rem;
    cursor: pointer;
}

/* POC Note Banner */
.poc-banner {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    background: #fffbeb;
    border: 1.5px solid #fcd34d;
    border-radius: 14px;
    padding: 14px 20px;
    margin-bottom: 20px;
    font-size: 0.82rem;
    color: #92400e;
    line-height: 1.65;
}
.poc-icon {
    font-size: 1.4rem;
    flex-shrink: 0;
    margin-top: 1px;
}
.poc-body strong {
    color: #78350f;
}
</style>
