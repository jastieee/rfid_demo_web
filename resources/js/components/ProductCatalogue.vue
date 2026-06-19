<template>
    <div class="page-root">
        <div class="bg-grid"></div>
        <div class="page-wrap">
            <!-- Top Bar -->
            <header class="top-bar">
                <div class="top-bar__left">
                    <a href="/retail" class="back-btn">← Retail</a>
                    <div class="page-title-group">
                        <div class="title-icon">🗂</div>
                        <div>
                            <h1 class="page-title">Product Catalogue</h1>
                            <p class="page-sub">
                                Master SKU data — one SKU = one product
                                definition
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

            <!-- Import Banner -->
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="card-title">📥 Import from Excel / CSV</h2>
                    <a
                        href="/download/product_catalogue_sample.xlsx"
                        class="btn-download"
                        @click.prevent="downloadSample"
                    >
                        ⬇ Download Sample Template
                    </a>
                </div>
                <div class="card-body">
                    <div
                        class="drop-zone"
                        :class="{
                            'drop-zone--over': dragOver,
                            'drop-zone--done': importResult,
                        }"
                        @dragover.prevent="dragOver = true"
                        @dragleave="dragOver = false"
                        @drop.prevent="onDrop"
                        @click="$refs.fileInput.click()"
                    >
                        <input
                            ref="fileInput"
                            type="file"
                            accept=".xlsx,.xls,.csv"
                            class="hidden-input"
                            @change="onFileChange"
                        />
                        <div
                            v-if="!importing && !importResult"
                            class="drop-content"
                        >
                            <div class="drop-icon">📂</div>
                            <p class="drop-label">
                                Drag & drop your <strong>.xlsx</strong> or
                                <strong>.csv</strong> here
                            </p>
                            <p class="drop-sub">
                                or click to browse — max 10MB
                            </p>
                            <p class="drop-cols">
                                Required columns: <code>sku</code>,
                                <code>item_name</code> &nbsp;|&nbsp; Optional:
                                <code>category</code> <code>brand</code>
                                <code>price</code> <code>cost_price</code>
                                <code>unit</code> <code>supplier</code>
                                <code>description</code>
                            </p>
                        </div>
                        <div v-else-if="importing" class="drop-content">
                            <div class="drop-icon spin">⏳</div>
                            <p class="drop-label">
                                Importing <strong>{{ importFileName }}</strong
                                >…
                            </p>
                        </div>
                        <div v-else-if="importResult" class="drop-content">
                            <div class="drop-icon">✅</div>
                            <p class="drop-label">Import complete</p>
                            <div class="import-stats">
                                <span class="stat-chip stat-chip--green"
                                    >{{ importResult.inserted }} inserted</span
                                >
                                <span class="stat-chip stat-chip--gray"
                                    >{{ importResult.skipped }} skipped</span
                                >
                            </div>
                            <p
                                v-if="importResult.warnings?.length"
                                class="drop-sub warn-text"
                            >
                                {{ importResult.warnings.length }} warning(s) —
                                check console for details
                            </p>
                            <button
                                class="btn-secondary mt-2"
                                @click.stop="resetImport"
                            >
                                Import another file
                            </button>
                        </div>
                    </div>
                    <p v-if="importError" class="import-error">
                        {{ importError }}
                    </p>
                </div>
            </div>

            <!-- Register / Edit Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="card-title">
                        ➕ {{ editingItem ? "Edit Product" : "Add Product" }}
                    </h2>
                    <span class="form-hint"
                        >Assign EPC tags in EPC Tag Registration after adding
                        here.</span
                    >
                </div>
                <div class="card-body">
                    <!-- Row 1: Required -->
                    <div class="form-grid form-grid--4">
                        <div class="form-group">
                            <label class="form-label"
                                >SKU / Product Code
                                <span class="required">*</span></label
                            >
                            <input
                                v-model="form.sku"
                                class="form-input"
                                :class="{ error: formErrors.sku }"
                                placeholder="e.g. NIKE-AM-10-BLK"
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
                                :class="{ error: formErrors.item_name }"
                                placeholder="e.g. Nike Air Max Size 10 Black"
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
                            <label class="form-label">Brand</label>
                            <input
                                v-model="form.brand"
                                class="form-input"
                                placeholder="e.g. Nike"
                                list="brand-list"
                            />
                            <datalist id="brand-list">
                                <option
                                    v-for="b in brands"
                                    :key="b"
                                    :value="b"
                                />
                            </datalist>
                        </div>
                    </div>
                    <!-- Row 2: Pricing + IDs -->
                    <div class="form-grid form-grid--4"></div>
                    <!-- Row 3: Supplier + Description -->
                    <div class="form-grid form-grid--2">
                        <div class="form-group">
                            <label class="form-label">Supplier / Vendor</label>
                            <input
                                v-model="form.supplier"
                                class="form-input"
                                placeholder="e.g. Nike Philippines"
                            />
                        </div>
                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <input
                                v-model="form.description"
                                class="form-input"
                                placeholder="Short product description"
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
                                      ? "💾 Update Product"
                                      : "➕ Add Product"
                            }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Catalogue Table -->
            <div class="card">
                <div class="card-header flex-between">
                    <h2 class="card-title">
                        📋 Catalogue
                        <span class="item-count"
                            >({{ filteredItems.length }})</span
                        >
                    </h2>
                    <div class="table-controls">
                        <select v-model="filterCategory" class="filter-select">
                            <option value="">All Categories</option>
                            <option v-for="c in categories" :key="c" :value="c">
                                {{ c }}
                            </option>
                        </select>
                        <input
                            v-model="search"
                            class="search-input"
                            placeholder="Search SKU, name, brand, supplier…"
                        />
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>SKU</th>
                                <th>Category</th>
                                <th>Brand</th>
                                <th>Price</th>
                                <th>Cost</th>
                                <th>Unit</th>
                                <th>Tags</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="filteredItems.length === 0">
                                <td colspan="10" class="empty-cell">
                                    <span v-if="search || filterCategory"
                                        >No products match your filter</span
                                    >
                                    <span v-else
                                        >No products yet. Add one above or
                                        import from Excel/CSV.</span
                                    >
                                </td>
                            </tr>
                            <tr
                                v-for="item in filteredItems"
                                :key="item.id"
                                class="data-row"
                            >
                                <td class="item-name">
                                    <div>{{ item.item_name }}</div>
                                    <div
                                        v-if="item.supplier"
                                        class="item-supplier"
                                    >
                                        {{ item.supplier }}
                                    </div>
                                </td>
                                <td>
                                    <span class="sku-badge">{{
                                        item.sku
                                    }}</span>
                                </td>
                                <td>{{ item.category || "—" }}</td>
                                <td>{{ item.brand || "—" }}</td>
                                <td class="price-cell">
                                    {{
                                        item.price
                                            ? "₱" +
                                              Number(item.price).toLocaleString(
                                                  "en-PH",
                                                  { minimumFractionDigits: 2 },
                                              )
                                            : "—"
                                    }}
                                </td>
                                <td class="price-cell cost-cell">
                                    {{
                                        item.cost_price
                                            ? "₱" +
                                              Number(
                                                  item.cost_price,
                                              ).toLocaleString("en-PH", {
                                                  minimumFractionDigits: 2,
                                              })
                                            : "—"
                                    }}
                                </td>
                                <td>
                                    <span class="unit-badge">{{
                                        item.unit || "pcs"
                                    }}</span>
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
    name: "ProductCatalogue",
    data() {
        return {
            items: [],
            categories: [],
            brands: [],
            search: "",
            filterCategory: "",
            skuCountMap: {},

            form: {
                item_name: "",
                sku: "",
                category: "",
                brand: "",
                price: "",
                cost_price: "",
                unit: "pcs",
                supplier: "",
                description: "",
            },
            formErrors: {},
            editingItem: null,
            saving: false,

            // Import
            dragOver: false,
            importing: false,
            importFileName: "",
            importResult: null,
            importError: "",

            // Clock
            localTime: "",
            localDate: "",
            clockInterval: null,
        };
    },
    computed: {
        filteredItems() {
            let list = this.items;
            if (this.filterCategory) {
                list = list.filter((i) => i.category === this.filterCategory);
            }
            if (this.search) {
                const q = this.search.toLowerCase();
                list = list.filter(
                    (i) =>
                        i.item_name.toLowerCase().includes(q) ||
                        i.sku.toLowerCase().includes(q) ||
                        (i.brand || "").toLowerCase().includes(q) ||
                        (i.category || "").toLowerCase().includes(q),
                );
            }
            return list;
        },
        skuTagCount() {
            if (!this.form.sku) return 0;
            return this.skuCountMap[this.form.sku] || 0;
        },
        skuCounts() {
            return this.skuCountMap;
        },
    },
    mounted() {
        this.tickClock();
        this.clockInterval = setInterval(this.tickClock, 1000);
        this.loadAll();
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

        async loadAll() {
            try {
                const [itemsRes, tagsRes, catsRes, brandsRes] =
                    await Promise.all([
                        axios.get("/api/retail/items"),
                        axios.get("/api/retail/tags"),
                        axios.get("/api/retail/items/categories"),
                        axios.get("/api/retail/items/brands"),
                    ]);
                this.items = itemsRes.data;
                this.categories = catsRes.data;
                this.brands = brandsRes.data;
                const counts = {};
                tagsRes.data.forEach((tag) => {
                    counts[tag.sku] = (counts[tag.sku] || 0) + 1;
                });
                this.skuCountMap = counts;
            } catch (e) {
                console.error(e);
            }
        },

        async saveItem() {
            this.formErrors = {};
            this.saving = true;
            try {
                const payload = { ...this.form };
                const res = this.editingItem
                    ? await axios.put(
                          `/api/retail/items/${this.editingItem.id}`,
                          payload,
                      )
                    : await axios.post("/api/retail/items", payload);
                if (["created", "updated"].includes(res.data.status)) {
                    this.resetForm();
                    await this.loadAll();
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
                brand: item.brand || "",
                price: item.price || "",
                cost_price: item.cost_price || "",
                unit: item.unit || "pcs",
                supplier: item.supplier || "",
                description: item.description || "",
            };
            window.scrollTo({ top: 0, behavior: "smooth" });
        },

        cancelEdit() {
            this.editingItem = null;
            this.resetForm();
        },

        resetForm() {
            this.editingItem = null;
            this.form = {
                item_name: "",
                sku: "",
                category: "",
                brand: "",
                price: "",
                cost_price: "",
                unit: "pcs",
                supplier: "",
                description: "",
            };
            this.formErrors = {};
        },

        async deleteItem(id) {
            if (!confirm("Delete this product from the catalogue?")) return;
            try {
                await axios.delete(`/api/retail/items/${id}`);
                await this.loadAll();
            } catch (e) {
                console.error(e);
            }
        },

        // ── Import ────────────────────────────────────────────────
        onDrop(e) {
            this.dragOver = false;
            const file = e.dataTransfer.files[0];
            if (file) this.uploadFile(file);
        },
        onFileChange(e) {
            const file = e.target.files[0];
            if (file) this.uploadFile(file);
            e.target.value = "";
        },
        async uploadFile(file) {
            this.importError = "";
            this.importResult = null;
            this.importFileName = file.name;
            this.importing = true;

            const formData = new FormData();
            formData.append("file", file);

            try {
                const res = await axios.post(
                    "/api/retail/items/import",
                    formData,
                    {
                        headers: { "Content-Type": "multipart/form-data" },
                    },
                );
                this.importResult = res.data;
                await this.loadAll();
            } catch (e) {
                this.importError =
                    e.response?.data?.message ||
                    "Import failed. Check the file format.";
            } finally {
                this.importing = false;
            }
        },
        resetImport() {
            this.importResult = null;
            this.importError = "";
            this.importFileName = "";
        },
        downloadSample() {
            // Direct link to the sample files you put in public/
            window.open("/sample/product_catalogue_sample.xlsx", "_blank");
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
    max-width: 1400px;
    margin: 0 auto;
    padding: 36px 24px 48px;
}
.mb-4 {
    margin-bottom: 20px;
}
.mt-2 {
    margin-top: 10px;
}

/* Top Bar */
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

/* Cards */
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
.item-count {
    font-family: "DM Mono", monospace;
    font-size: 0.75rem;
    font-weight: 400;
    color: #94a3b8;
}

/* Drop zone */
.drop-zone {
    border: 2px dashed #c7d2fe;
    border-radius: 14px;
    padding: 36px 24px;
    text-align: center;
    cursor: pointer;
    background: #fafaff;
    transition: all 0.2s;
}
.drop-zone:hover,
.drop-zone--over {
    border-color: #6366f1;
    background: #eef2ff;
}
.drop-zone--done {
    border-color: #86efac;
    background: #f0fdf4;
    cursor: default;
}
.hidden-input {
    display: none;
}
.drop-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
}
.drop-icon {
    font-size: 2.4rem;
    line-height: 1;
}
.drop-icon.spin {
    animation: spin 1.2s linear infinite;
}
@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}
.drop-label {
    font-size: 0.95rem;
    font-weight: 600;
    color: #1e293b;
    margin: 0;
}
.drop-label strong {
    color: #4f46e5;
}
.drop-sub {
    font-size: 0.75rem;
    color: #94a3b8;
    margin: 0;
}
.drop-cols {
    font-size: 0.7rem;
    color: #64748b;
    margin: 4px 0 0;
}
.drop-cols code {
    background: #f1f5f9;
    padding: 1px 5px;
    border-radius: 4px;
    font-family: "DM Mono", monospace;
}
.import-stats {
    display: flex;
    gap: 8px;
    margin-top: 6px;
}
.stat-chip {
    padding: 3px 12px;
    border-radius: 100px;
    font-size: 0.78rem;
    font-weight: 600;
}
.stat-chip--green {
    background: #dcfce7;
    color: #166534;
}
.stat-chip--gray {
    background: #f1f5f9;
    color: #475569;
}
.warn-text {
    color: #d97706;
}
.import-error {
    color: #dc2626;
    font-size: 0.78rem;
    margin-top: 8px;
}
.btn-download {
    font-size: 0.78rem;
    font-weight: 600;
    color: #4f46e5;
    background: #eef2ff;
    border: 1px solid #c7d2fe;
    padding: 6px 14px;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
}
.btn-download:hover {
    background: #e0e7ff;
}

/* Form */
.form-grid {
    display: grid;
    gap: 16px;
    margin-bottom: 16px;
}
.form-grid--4 {
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
}
.form-grid--2 {
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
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
.form-hint {
    font-size: 0.72rem;
    color: #94a3b8;
}
.form-hint-small {
    font-size: 0.68rem;
    color: #64748b;
    margin-top: 2px;
}
.form-error {
    font-size: 0.72rem;
    color: #dc2626;
}
.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 4px;
}

/* Table controls */
.table-controls {
    display: flex;
    gap: 10px;
    align-items: center;
}
.filter-select {
    padding: 7px 12px;
    border: 1.5px solid #e2eaf5;
    border-radius: 100px;
    font-size: 0.8rem;
    color: #0f172a;
    background: #fff;
    outline: none;
}
.search-input {
    padding: 7px 14px;
    border: 1.5px solid #e2eaf5;
    border-radius: 100px;
    font-size: 0.8rem;
    color: #0f172a;
    background: #fff;
    outline: none;
    width: 280px;
    transition: border-color 0.15s;
}
.search-input:focus {
    border-color: #7dd3fc;
}

/* Table */
.table-wrap {
    overflow-x: auto;
    max-height: 520px;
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
    padding: 13px 14px;
    text-align: left;
    font-family: "DM Mono", monospace;
    font-size: 0.64rem;
    font-weight: 500;
    color: #94a3b8;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    white-space: nowrap;
}
.data-row td {
    padding: 11px 14px;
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
.item-supplier {
    font-size: 0.7rem;
    color: #94a3b8;
    margin-top: 2px;
}
.price-cell {
    font-family: "DM Mono", monospace;
    font-size: 0.82rem;
    color: #1e293b;
}
.cost-cell {
    color: #64748b;
}
.text-muted {
    color: #cbd5e1;
    font-size: 0.78rem;
}
.empty-cell {
    padding: 52px 24px;
    text-align: center;
    color: #94a3b8;
    font-size: 0.875rem;
}

/* Badges */
.sku-badge {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-family: "DM Mono", monospace;
    font-size: 0.7rem;
    padding: 2px 10px;
    border-radius: 100px;
    white-space: nowrap;
}
.unit-badge {
    background: #fafaf9;
    color: #57534e;
    border: 1px solid #e7e5e4;
    font-size: 0.7rem;
    padding: 2px 8px;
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

/* Buttons */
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
    padding: 8px 18px;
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
