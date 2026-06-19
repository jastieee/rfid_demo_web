<template>
    <div class="page-root">
        <div class="bg-grid"></div>
        <div class="page-wrap">
            <!-- Top Bar -->
            <header class="top-bar">
                <div class="top-bar__left">
                    <a href="/retail" class="back-btn">← Retail</a>
                    <div class="page-title-group">
                        <div class="title-icon">📦</div>
                        <div>
                            <h1 class="page-title">Item Registry</h1>
                            <p class="page-sub">
                                Register and manage your SKU product catalog
                            </p>
                        </div>
                    </div>
                </div>
                <div class="live-clock">
                    <span class="clock-label">LOCAL TIME</span>
                    <span class="clock-time">{{ localTime }}</span>
                    <span class="clock-date">{{ localDate }}</span>
                </div>
            </header>

            <!-- Register / Edit Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="card-title">
                        ➕ {{ editingItem ? "Edit Item" : "Register Item" }}
                    </h2>
                    <span class="form-hint"
                        >One SKU = one product. Assign EPC tags in Receive
                        Items.</span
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
                                :class="{ error: formErrors.sku }"
                            />
                            <span class="form-hint-small"
                                >{{ skuTagCount }} tag(s) registered with this
                                SKU</span
                            >
                            <span v-if="formErrors.sku" class="form-error">{{
                                formErrors.sku
                            }}</span>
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
                                <td class="item-name">{{ item.item_name }}</td>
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
    </div>
</template>

<script>
export default {
    name: "RetailItems",
    data() {
        return {
            items: [],
            categories: [],
            search: "",
            skuCountMap: {},
            form: { item_name: "", sku: "", category: "", price: "" },
            formErrors: {},
            editingItem: null,
            saving: false,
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
        skuCounts() {
            return this.skuCountMap;
        },
        skuTagCount() {
            if (!this.form.sku) return 0;
            return this.skuCountMap[this.form.sku] || 0;
        },
    },
    mounted() {
        this.tickClock();
        this.clockInterval = setInterval(this.tickClock, 1000);
        this.loadItems();
        this.loadCategories();
    },
    beforeUnmount() {
        clearInterval(this.clockInterval);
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
        async loadItems() {
            try {
                const [itemsRes, tagsRes] = await Promise.all([
                    axios.get("/api/retail/items"),
                    axios.get("/api/retail/tags"),
                ]);
                this.items = itemsRes.data;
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
        cancelEdit() {
            this.editingItem = null;
            this.resetForm();
        },
        resetForm() {
            this.editingItem = null;
            this.form = { item_name: "", sku: "", category: "", price: "" };
            this.formErrors = {};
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
    },
};
</script>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Syne:wght@700;800&family=Inter:wght@400;500;600&display=swap");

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
.form-hint-small {
    font-size: 0.68rem;
    color: #64748b;
    margin-top: 2px;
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
.tag-count-badge {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-family: "DM Mono", monospace;
    font-size: 0.68rem;
    padding: 2px 8px;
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
</style>
