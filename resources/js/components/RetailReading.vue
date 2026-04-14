<template>
    <div class="page-root">
        <div class="bg-grid"></div>
        <div class="page-wrap">
            <!-- ── Top Bar ── -->
            <header class="top-bar">
                <div class="top-bar__left">
                    <a href="/dashboard" class="back-btn">← Dashboard</a>
                    <a
                        href="/monitor/retail/pos"
                        class="back-btn"
                        style="
                            background: #0f172a;
                            color: #fff;
                            border-color: #0f172a;
                        "
                    >
                        ⚡ Open POS
                    </a>
                    <div class="page-title-group">
                        <div class="title-icon">🛒</div>
                        <div>
                            <h1 class="page-title">Retail Reading</h1>
                            <p class="page-sub">
                                Item registry &amp; RFID tag scanning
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
                    <div
                        class="stat-pill"
                        :class="wsConnected ? 'pill-live' : 'pill-disconnected'"
                    >
                        <span class="stat-dot"></span>
                        <span>{{ wsConnected ? "LIVE" : "CONNECTING…" }}</span>
                    </div>
                </div>
            </header>

            <!-- ── Tabs ── -->
            <div class="tabs">
                <button
                    class="tab-btn"
                    :class="{ active: activeTab === 'items' }"
                    @click="activeTab = 'items'"
                >
                    📦 Item Registry
                    <span class="tab-count">{{ items.length }}</span>
                </button>
                <button
                    class="tab-btn"
                    :class="{ active: activeTab === 'scan' }"
                    @click="activeTab = 'scan'"
                >
                    📥 Receive Items
                    <span
                        class="tab-count"
                        :class="registeredTags.length ? 'count-green' : ''"
                    >
                        {{ registeredTags.length }}
                    </span>
                </button>
            </div>

            <!-- ══ TAB 1 — ITEM REGISTRY ══ -->
            <div v-if="activeTab === 'items'">
                <!-- Register / Edit Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="card-title">
                            ➕ {{ editingItem ? "Edit Item" : "Register Item" }}
                        </h2>
                        <span class="form-hint"
                            >One SKU = one product. Assign EPC tags in the
                            Receive Items tab.</span
                        >
                    </div>
                    <div class="card-body">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label"
                                    >SKU / Product Code
                                    <span class="required">*</span></label
                                >
                                <input
                                    v-model="form.sku"
                                    class="form-input"
                                    placeholder="e.g. NIKE-AM-10"
                                    list="sku-list"
                                    :class="{ error: formErrors.sku }"
                                />
                                <datalist id="sku-list">
                                    <option
                                        v-for="s in existingSkus"
                                        :key="s"
                                        :value="s"
                                    />
                                </datalist>
                                <span class="form-hint-small">
                                    {{ skuTagCount }} tag(s) registered with
                                    this SKU
                                </span>
                                <span
                                    v-if="formErrors.sku"
                                    class="form-error"
                                    >{{ formErrors.sku }}</span
                                >
                            </div>
                            <div class="form-group">
                                <label class="form-label"
                                    >Item Name
                                    <span class="required">*</span></label
                                >
                                <input
                                    v-model="form.item_name"
                                    class="form-input"
                                    placeholder="e.g. Nike Air Max Size 10"
                                    :class="{ error: formErrors.item_name }"
                                />
                                <span
                                    v-if="formErrors.item_name"
                                    class="form-error"
                                    >{{ formErrors.item_name }}</span
                                >
                            </div>
                            <div class="form-group">
                                <label class="form-label">Category</label>
                                <input
                                    v-model="form.category"
                                    class="form-input"
                                    placeholder="e.g. Footwear"
                                    list="category-list"
                                />
                                <datalist id="category-list">
                                    <option
                                        v-for="c in categories"
                                        :key="c"
                                        :value="c"
                                    />
                                </datalist>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Price</label>
                                <input
                                    v-model="form.price"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="form-input"
                                    placeholder="0.00"
                                />
                            </div>
                        </div>
                        <div class="form-actions">
                            <button
                                v-if="editingItem"
                                @click="cancelEdit"
                                class="btn-secondary"
                            >
                                Cancel
                            </button>
                            <button
                                @click="saveItem"
                                class="btn-primary"
                                :disabled="saving"
                            >
                                {{
                                    saving
                                        ? "Saving…"
                                        : editingItem
                                          ? "💾 Update Item"
                                          : "➕ Register Item"
                                }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="card">
                    <div class="card-header flex-between">
                        <h2 class="card-title">📋 Registered Items</h2>
                        <div class="search-wrap">
                            <input
                                v-model="search"
                                class="search-input"
                                placeholder="Search by name, SKU, category…"
                            />
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>SKU</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Tags Registered</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="filteredItems.length === 0">
                                    <td colspan="6" class="empty-cell">
                                        <span v-if="search"
                                            >No items match "{{ search }}"</span
                                        >
                                        <span v-else
                                            >No items registered yet. Add one
                                            above!</span
                                        >
                                    </td>
                                </tr>
                                <tr
                                    v-for="item in filteredItems"
                                    :key="item.id"
                                    class="data-row"
                                >
                                    <td class="item-name">
                                        {{ item.item_name }}
                                    </td>
                                    <td>
                                        <span class="sku-badge">{{
                                            item.sku
                                        }}</span>
                                    </td>
                                    <td>{{ item.category || "—" }}</td>
                                    <td>
                                        {{
                                            item.price
                                                ? "₱" +
                                                  Number(item.price).toFixed(2)
                                                : "—"
                                        }}
                                    </td>
                                    <td>
                                        <span class="tag-count-badge"
                                            >{{
                                                skuCounts[item.sku] || 0
                                            }}
                                            tag(s)</span
                                        >
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            <button
                                                @click="editItem(item)"
                                                class="btn-edit"
                                            >
                                                ✏️ Edit
                                            </button>
                                            <button
                                                @click="deleteItem(item.id)"
                                                class="btn-delete"
                                            >
                                                🗑
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ══ TAB 2 — RECEIVE ITEMS (EPC Registration) ══ -->
            <div v-if="activeTab === 'scan'">
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="card-title">📡 EPC Tag Registration</h2>
                        <span class="form-hint"
                            >Select a SKU then scan physical tags to register
                            them</span
                        >
                    </div>
                    <div class="card-body">
                        <!-- SKU Selector -->
                        <div class="form-group mb-3">
                            <label class="form-label"
                                >Select SKU to assign tags to
                                <span class="required">*</span></label
                            >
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
                                            ? "₱" +
                                              Number(item.price).toFixed(2)
                                            : "no price"
                                    }})
                                </option>
                            </select>
                        </div>

                        <!-- Scanner Status -->
                        <div
                            class="scan-status-bar"
                            :class="
                                selectedItemId ? 'status-ready' : 'status-idle'
                            "
                        >
                            <div class="scanner-anim" v-if="selectedItemId">
                                <span class="scanner-ring"></span>
                                <span class="scanner-ring r2"></span>
                                <span class="scanner-dot">📡</span>
                            </div>
                            <span v-if="!selectedItemId"
                                >⬆ Select a SKU above to start scanning</span
                            >
                            <span v-else
                                >Scanner is listening — present tags to register
                                them</span
                            >
                        </div>

                        <!-- Pending Tags List -->
                        <div v-if="pendingTags.length" class="pending-wrap">
                            <div class="pending-header">
                                <span class="pending-title"
                                    >📋 Pending —
                                    {{ pendingTags.length }} tag(s) to
                                    save</span
                                >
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
                                    <code class="epc-code">{{
                                        tag.epc_tag
                                    }}</code>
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

                <!-- Registered Tags Table for selected SKU -->
                <div class="card" v-if="selectedItemId">
                    <div class="card-header flex-between">
                        <h2 class="card-title">
                            🏷 Tags registered to:
                            <span class="sku-badge">{{
                                selectedItemLabel
                            }}</span>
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
    </div>
</template>

<script>
function playBeep(type = "match") {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        if (type === "match") {
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.setValueAtTime(1100, ctx.currentTime + 0.1);
            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(
                0.001,
                ctx.currentTime + 0.3,
            );
            osc.start(ctx.currentTime);
            osc.stop(ctx.currentTime + 0.3);
        }
    } catch (e) {}
}

function generateSessionId() {
    return "sess_" + Date.now() + "_" + Math.random().toString(36).slice(2, 9);
}

export default {
    name: "RetailReading",

    data() {
        return {
            activeTab: "items",
            items: [],
            categories: [],
            search: "",
            form: {
                item_name: "",
                sku: "",
                category: "",
                price: "",
            },
            formErrors: {},
            editingItem: null,
            saving: false,
            // existing data stays, add:
            existingSkus: [],
            scans: [],
            scannedEpcs: new Set(), // per-session dedup
            sessionId: generateSessionId(),
            lastScan: null,
            selectedItemId: "",
            registeredTags: [],
            lastTagResult: null,
            lastTagKey: 0,
            scannedThisSession: new Set(), // prevent double-fire per WS burst
            skuCountMap: {}, // ← ADD THIS
            pendingTags: [], // scanned but not yet saved
            savingTags: false, // loading state for save button

            wsConnected: false,
            ws: null,
            wsReconnectTimer: null,

            localTime: "",
            localDate: "",
            clockInterval: null,
        };
    },

    computed: {
        filteredItems() {
            if (!this.search) return this.items;
            const q = this.search.toLowerCase();
            return this.items.filter(
                (i) =>
                    i.item_name.toLowerCase().includes(q) ||
                    i.sku.toLowerCase().includes(q) ||
                    (i.category || "").toLowerCase().includes(q),
            );
        },
        subtotal() {
            return this.scans.reduce(
                (sum, s) =>
                    sum + (s.item?.price ? parseFloat(s.item.price) : 0),
                0,
            );
        },
        skuCounts() {
            return this.skuCountMap;
        },
        existingSkus() {
            return [...new Set(this.items.map((i) => i.sku))];
        },
        skuTagCount() {
            if (!this.form.sku) return 0;
            return this.skuCountMap[this.form.sku] || 0;
        },
        autofillFromSku() {
            // When user picks an existing SKU, autofill item_name, category, price
            const match = this.items.find((i) => i.sku === this.form.sku);
            if (match && !this.editingItem) {
                this.form.item_name = match.item_name;
                this.form.category = match.category || "";
                this.form.price = match.price || "";
            }
        },

        selectedItemLabel() {
            const item = this.items.find((i) => i.id == this.selectedItemId);
            return item ? `${item.sku} — ${item.item_name}` : "";
        },
    },

    watch: {
        selectedItemId(val) {
            if (val) this.loadRegisteredTags();
            else this.registeredTags = [];
            this.scannedThisSession.clear();
            this.lastTagResult = null;
        },
    },

    mounted() {
        this.tickClock();
        this.clockInterval = setInterval(this.tickClock, 1000);
        this.loadItems();
        this.loadCategories();
        this.connectWebSocket();
    },

    beforeUnmount() {
        clearInterval(this.clockInterval);
        clearTimeout(this.wsReconnectTimer);
        if (this.ws) this.ws.close();
    },

    methods: {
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
            const now = new Date();
            const d = now.toLocaleDateString("en-US", {
                month: "2-digit",
                day: "2-digit",
                year: "numeric",
            });
            const t = now.toLocaleTimeString("en-US", {
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit",
                hour12: true,
            });
            return `${d} ${t}`;
        },

        connectWebSocket() {
            const wsUrl = `ws://${window.location.hostname}:${window.WS_PORT || 8888}`;
            this.ws = new WebSocket(wsUrl);

            this.ws.onopen = () => {
                this.wsConnected = true;
                clearTimeout(this.wsReconnectTimer);
                this.ws.send(
                    JSON.stringify({ type: "subscribe", channel: "retail" }),
                );
                console.log(
                    "[RetailReading] WebSocket connected, subscribed to 'retail'",
                );
            };

            this.ws.onmessage = (event) => {
                try {
                    const msg = JSON.parse(event.data);
                    if (
                        msg.type === "tags" &&
                        Array.isArray(msg.tags) &&
                        this.activeTab === "scan"
                    ) {
                        this.handleTags(msg.tags);
                    }
                } catch (e) {
                    console.error("[RetailReading] WS message error:", e);
                }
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

        handleTags(tags) {
            if (this.activeTab === "items") return;
            if (this.activeTab === "scan") {
                if (!this.selectedItemId) return;

                tags.forEach(async (tag) => {
                    const epc = tag.idHex.trim().toLowerCase();

                    // Silently ignore if already in pending list
                    if (this.scannedThisSession.has(epc)) return;

                    // Silently ignore if already registered globally
                    const alreadyRegistered = this.registeredTags.some(
                        (t) => t.epc_tag === epc,
                    );
                    if (alreadyRegistered) return;

                    // Silently ignore if already in pending
                    const alreadyPending = this.pendingTags.some(
                        (t) => t.epc_tag === epc,
                    );
                    if (alreadyPending) return;

                    this.scannedThisSession.add(epc);

                    // Add to pending list
                    this.pendingTags.push({
                        epc_tag: epc,
                        scanned_at: this.nowStamp(),
                    });
                });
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
                await this.loadItems(); // refresh skuCountMap
            } catch (e) {
                console.error(e);
            } finally {
                this.savingTags = false;
            }
        },

        clearPending() {
            this.pendingTags = [];
            this.scannedThisSession.clear();
        },

        async loadItems() {
            try {
                const [itemsRes, tagsRes] = await Promise.all([
                    axios.get("/api/retail/items"),
                    axios.get("/api/retail/tags"),
                ]);
                this.items = itemsRes.data;

                // Build SKU count map from all tags
                const counts = {};
                tagsRes.data.forEach((tag) => {
                    counts[tag.sku] = (counts[tag.sku] || 0) + 1;
                });
                this.skuCountMap = counts;
            } catch (e) {
                console.error(e);
            }
        },
        async loadCategories() {
            try {
                const res = await axios.get("/api/retail/items/categories");
                this.categories = res.data;
            } catch (e) {
                console.error(e);
            }
        },

        async saveItem() {
            this.formErrors = {};
            this.saving = true;
            try {
                const res = this.editingItem
                    ? await axios.put(
                          `/api/retail/items/${this.editingItem.id}`,
                          this.form,
                      )
                    : await axios.post("/api/retail/items", this.form);
                if (["created", "updated"].includes(res.data.status)) {
                    this.resetForm();
                    await this.loadItems();
                    await this.loadCategories();
                }
            } catch (e) {
                if (e.response?.data?.errors) {
                    const errs = e.response.data.errors;
                    Object.keys(errs).forEach((k) => {
                        this.formErrors[k] = errs[k][0];
                    });
                }
            } finally {
                this.saving = false;
            }
        },

        editItem(item) {
            this.editingItem = item;
            this.form = {
                item_name: item.item_name,
                sku: item.sku,
                category: item.category || "",
                price: item.price || "",
            };
            window.scrollTo({ top: 0, behavior: "smooth" });
        },

        resetForm() {
            this.editingItem = null;
            this.form = {
                item_name: "",
                sku: "",
                category: "",
                price: "",
            };
            this.formErrors = {};
        },

        cancelEdit() {
            this.editingItem = null;
            this.resetForm();
        },

        async deleteItem(id) {
            if (!confirm("Delete this item?")) return;
            try {
                await axios.delete(`/api/retail/items/${id}`);
                await this.loadItems();
            } catch (e) {
                console.error(e);
            }
        },

        async resetSession() {
            if (
                !confirm(
                    "Reset this session? All current scan records will be cleared.",
                )
            )
                return;
            try {
                await axios.post("/api/retail/scans/reset", {
                    session_id: this.sessionId,
                });
                this.scans = [];
                this.scannedEpcs.clear();
                this.sessionId = generateSessionId();
                this.lastScan = null;
            } catch (e) {
                console.error(e);
            }
        },

        // ── ADD THESE AT THE END ──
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

        async deleteTag(id) {
            if (!confirm("Delete this EPC tag registration?")) return;
            try {
                await axios.delete(`/api/retail/tags/${id}`);
                await this.loadRegisteredTags();
            } catch (e) {
                const msg =
                    e.response?.data?.message ?? "Cannot delete this tag.";
                alert("❌ " + msg);
            }
        },
    },
};
</script>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Syne:wght@700;800&family=Inter:wght@400;500;600&display=swap");

.form-hint {
    font-size: 0.72rem;
    color: #94a3b8;
    margin-left: auto;
}
.form-hint-small {
    font-size: 0.68rem;
    color: #64748b;
    margin-top: 2px;
}
.tag-count-badge {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-family: "DM Mono", monospace;
    font-size: 0.68rem;
    padding: 2px 8px;
    border-radius: 100px;
}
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
.bg-grid::after {
    content: "";
    position: fixed;
    top: -20%;
    left: 50%;
    transform: translateX(-50%);
    width: 800px;
    height: 600px;
    background: radial-gradient(
        ellipse,
        rgba(99, 179, 255, 0.18) 0%,
        transparent 70%
    );
    pointer-events: none;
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
.top-bar__right {
    display: flex;
    align-items: center;
    gap: 10px;
}
.stat-pill {
    display: flex;
    align-items: center;
    gap: 7px;
    background: #fff;
    font-size: 0.72rem;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 100px;
    font-family: "DM Mono", monospace;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
}
.pill-live {
    border: 1px solid rgba(34, 197, 94, 0.3);
    color: #16a34a;
}
.pill-disconnected {
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #dc2626;
}
.stat-dot {
    width: 7px;
    height: 7px;
    background: #22c55e;
    border-radius: 50%;
    animation: blink 1.4s ease-in-out infinite;
}
.dot-red {
    background: #ef4444 !important;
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

.tabs {
    display: flex;
    gap: 8px;
    margin-bottom: 20px;
}
.tab-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 22px;
    border-radius: 12px;
    border: 1.5px solid #e2eaf5;
    background: #fff;
    font-size: 0.875rem;
    font-weight: 600;
    color: #64748b;
    cursor: pointer;
    transition: all 0.18s;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
}
.tab-btn:hover {
    border-color: #7dd3fc;
    color: #0284c7;
}
.tab-btn.active {
    background: #0f172a;
    border-color: #0f172a;
    color: #fff;
}
.tab-count {
    background: #f1f5f9;
    color: #475569;
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    padding: 2px 8px;
    border-radius: 100px;
}
.tab-btn.active .tab-count {
    background: rgba(255, 255, 255, 0.15);
    color: #fff;
}
.count-green {
    background: #dcfce7 !important;
    color: #16a34a !important;
}

.card {
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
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
.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 20px;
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
.form-input.error {
    border-color: #fca5a5;
}
.form-error {
    font-size: 0.72rem;
    color: #dc2626;
}
.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}
.search-wrap {
    flex-shrink: 0;
}
.search-input {
    padding: 7px 14px;
    border: 1.5px solid #e2eaf5;
    border-radius: 100px;
    font-size: 0.8rem;
    color: #0f172a;
    background: #fff;
    outline: none;
    width: 260px;
    transition: border-color 0.15s;
}
.search-input:focus {
    border-color: #7dd3fc;
}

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
.row-new td {
    animation: flashRow 1.2s ease-out forwards;
}
@keyframes flashRow {
    0% {
        background: #dbeafe;
    }
    100% {
        background: transparent;
    }
}
.epc-code {
    font-family: "DM Mono", monospace;
    font-size: 0.78rem;
    background: #f1f5f9;
    color: #0f172a;
    padding: 3px 8px;
    border-radius: 6px;
}
.item-name {
    font-weight: 500;
    color: #1e293b;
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
.btn-primary {
    background: #0f172a;
    color: #fff;
    border: none;
    padding: 9px 22px;
    border-radius: 10px;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
}
.btn-primary:hover:not(:disabled) {
    background: #1e293b;
}
.btn-primary:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.btn-secondary {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2eaf5;
    padding: 9px 18px;
    border-radius: 10px;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
}
.btn-edit {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    padding: 5px 12px;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    margin-right: 6px;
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
.row-actions {
    display: flex;
    align-items: center;
}

/* Scan Layout */
.scan-layout {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 20px;
    align-items: start;
}
.scan-left {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.last-scan-card {
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 20px;
    min-height: 240px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    transition:
        border-color 0.3s,
        box-shadow 0.3s;
}
.last-scan-card--active {
    border-color: #86efac;
    box-shadow: 0 4px 24px rgba(34, 197, 94, 0.15);
}
.last-scan-empty {
    text-align: center;
    padding: 32px 24px;
    color: #94a3b8;
}
.last-scan-empty p {
    margin: 8px 0 0;
    font-size: 0.875rem;
}
.scan-hint {
    font-size: 0.72rem !important;
    color: #cbd5e1 !important;
}
.scanner-anim {
    position: relative;
    width: 64px;
    height: 64px;
    margin: 0 auto 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.scanner-dot {
    position: relative;
    z-index: 2;
    font-size: 1.6rem;
    line-height: 1;
}
.scanner-ring {
    position: absolute;
    border: 2px solid rgba(14, 165, 233, 0.3);
    border-radius: 50%;
    animation: radar 2s ease-out infinite;
    width: 40px;
    height: 40px;
}
.scanner-ring.r2 {
    width: 64px;
    height: 64px;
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
.last-scan-hit {
    text-align: center;
    padding: 28px 20px;
    width: 100%;
    animation: popIn 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
}
@keyframes popIn {
    from {
        transform: scale(0.85);
        opacity: 0;
    }
    to {
        transform: scale(1);
        opacity: 1;
    }
}
.hit-check {
    width: 48px;
    height: 48px;
    background: #dcfce7;
    color: #16a34a;
    border-radius: 50%;
    font-size: 1.4rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 12px;
}
.hit-name {
    font-family: "Syne", sans-serif;
    font-size: 1.05rem;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 4px;
    line-height: 1.3;
}
.hit-sku {
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    color: #64748b;
    background: #f1f5f9;
    padding: 2px 10px;
    border-radius: 100px;
    display: inline-block;
    margin-bottom: 8px;
}
.hit-price {
    font-family: "Syne", sans-serif;
    font-size: 1.6rem;
    font-weight: 800;
    color: #16a34a;
    margin-bottom: 6px;
}
.hit-time {
    font-family: "DM Mono", monospace;
    font-size: 0.68rem;
    color: #94a3b8;
}
.session-card {
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 16px;
    padding: 16px 18px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.session-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.session-label {
    font-family: "DM Mono", monospace;
    font-size: 0.62rem;
    font-weight: 600;
    color: #94a3b8;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}
.session-id {
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    color: #475569;
}
.session-val {
    font-family: "Syne", sans-serif;
    font-size: 1.1rem;
    font-weight: 800;
    color: #0f172a;
}
.session-live {
    display: flex;
    align-items: center;
    gap: 6px;
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    color: #16a34a;
    font-weight: 600;
}
.w-full {
    width: 100%;
}
.btn-reset {
    background: #fff;
    border: 1.5px solid #fca5a5;
    color: #dc2626;
    padding: 8px 18px;
    border-radius: 10px;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s;
    white-space: nowrap;
}
.btn-reset:hover {
    background: #fee2e2;
}

/* Receipt */
.receipt-wrap {
    display: flex;
    justify-content: center;
}
.receipt {
    background: #fffef5;
    width: 100%;
    max-width: 480px;
    border-radius: 4px 4px 0 0;
    box-shadow:
        0 4px 6px rgba(0, 0, 0, 0.05),
        0 10px 40px rgba(0, 0, 0, 0.1),
        4px 0 0 0 #f5f0dc,
        -4px 0 0 0 #f5f0dc;
    font-family: "DM Mono", monospace;
    padding-bottom: 8px;
}
.receipt::before {
    content: "";
    display: block;
    height: 12px;
    background: radial-gradient(
            circle at 6px -2px,
            transparent 8px,
            #fffef5 9px
        )
        repeat-x;
    background-size: 12px 12px;
    margin-bottom: -2px;
}
.receipt::after {
    content: "";
    display: block;
    height: 12px;
    background: radial-gradient(
            circle at 6px 14px,
            transparent 8px,
            #fffef5 9px
        )
        repeat-x;
    background-size: 12px 12px;
    margin-top: 4px;
}
.receipt-header {
    padding: 8px 28px 0;
    text-align: center;
}
.receipt-logo {
    font-size: 1.8rem;
    margin-bottom: 4px;
}
.receipt-store {
    font-size: 0.9rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    color: #1a1a1a;
}
.receipt-sub {
    font-size: 0.7rem;
    color: #888;
    margin-top: 2px;
}
.receipt-date {
    font-size: 0.68rem;
    color: #aaa;
    margin-top: 4px;
    margin-bottom: 8px;
}
.receipt-divider {
    font-size: 0.72rem;
    color: #ccc;
    text-align: center;
    margin: 4px 0;
    user-select: none;
}
.receipt-col-heads {
    display: flex;
    justify-content: space-between;
    padding: 4px 0;
    font-size: 0.68rem;
    font-weight: 700;
    color: #888;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}
.receipt-empty {
    padding: 32px 28px;
    text-align: center;
    font-size: 0.78rem;
    color: #bbb;
    font-style: italic;
}
.receipt-line {
    padding: 7px 28px;
    border-bottom: 1px dashed #eee;
}
.receipt-line--new {
    animation: receiptFlash 1s ease-out forwards;
}
@keyframes receiptFlash {
    0% {
        background: #f0fdf4;
    }
    100% {
        background: transparent;
    }
}
.receipt-line__main {
    display: flex;
    align-items: baseline;
    gap: 6px;
}
.receipt-line__num {
    font-size: 0.68rem;
    color: #bbb;
    min-width: 18px;
    flex-shrink: 0;
}
.receipt-line__name {
    flex: 1;
    font-size: 0.82rem;
    color: #1a1a1a;
    font-weight: 500;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.receipt-line__qty {
    font-size: 0.72rem;
    color: #888;
    min-width: 24px;
    text-align: center;
}
.receipt-line__price {
    font-size: 0.82rem;
    color: #1a1a1a;
    font-weight: 600;
    text-align: right;
    min-width: 72px;
    flex-shrink: 0;
}
.receipt-line__meta {
    font-size: 0.65rem;
    color: #aaa;
    margin-top: 2px;
    padding-left: 24px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.receipt-line__time {
    color: #bbb;
}
.receipt-footer {
    padding: 4px 28px 8px;
}
.receipt-total-row {
    display: flex;
    justify-content: space-between;
    font-size: 0.78rem;
    color: #555;
    padding: 3px 0;
}
.receipt-grand-total {
    display: flex;
    justify-content: space-between;
    font-size: 1.05rem;
    font-weight: 800;
    color: #0f172a;
    padding: 6px 0;
}
.receipt-thank {
    text-align: center;
    font-size: 0.72rem;
    color: #888;
    letter-spacing: 0.15em;
    margin: 6px 0 2px;
}
.receipt-note {
    text-align: center;
    font-size: 0.62rem;
    color: #bbb;
}

@media (max-width: 900px) {
    .scan-layout {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 768px) {
    .live-clock {
        display: none;
    }
    .form-grid {
        grid-template-columns: 1fr;
    }
}
/* Tag Registration */
.mb-3 {
    margin-bottom: 14px;
}

.scan-status-bar {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 18px;
    border-radius: 12px;
    font-size: 0.85rem;
    font-weight: 500;
    margin-bottom: 14px;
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

.last-tag-flash {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 18px;
    border-radius: 12px;
    margin-top: 8px;
}
.flash-ok {
    background: #f0fdf4;
    border: 1px solid #86efac;
}
.flash-duplicate {
    background: #fefce8;
    border: 1px solid #fde68a;
}
.flash-sold {
    background: #fef2f2;
    border: 1px solid #fecaca;
}

.flash-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1rem;
    flex-shrink: 0;
}
.flash-ok .flash-icon {
    background: #dcfce7;
    color: #16a34a;
}
.flash-duplicate .flash-icon {
    background: #fef9c3;
    color: #ca8a04;
}
.flash-sold .flash-icon {
    background: #fee2e2;
    color: #dc2626;
}

.flash-body {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.flash-epc {
    font-family: "DM Mono", monospace;
    font-size: 0.78rem;
    color: #0f172a;
}
.flash-msg {
    font-size: 0.75rem;
    color: #64748b;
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
        transform: translateY(-6px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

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
</style>
