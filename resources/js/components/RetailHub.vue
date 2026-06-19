<template>
    <div class="hub-root">
        <div class="bg-grid"></div>
        <div class="hub-wrap">
            <!-- Header -->
            <header class="hub-header">
                <a href="/dashboard" class="back-btn">← Dashboard</a>
                <div class="hub-header__title">
                    <div class="header-icon">🛒</div>
                    <div>
                        <h1 class="hub-title">Retail Management</h1>
                        <p class="hub-sub">Select a process to continue</p>
                    </div>
                </div>
                <div class="stat-pill">
                    <span class="stat-dot"></span>
                    <span>System Online</span>
                </div>
            </header>

            <!-- Process Flow Indicator -->
            <div class="flow-bar">
                <div class="flow-step" v-for="(step, i) in flow" :key="i">
                    <span class="flow-icon">{{ step.icon }}</span>
                    <span class="flow-label">{{ step.label }}</span>
                    <span class="flow-arrow" v-if="i < flow.length - 1">→</span>
                </div>
            </div>

            <!-- Cards Grid -->
            <div class="hub-grid">
                <button
                    v-for="module in modules"
                    :key="module.id"
                    class="hub-card"
                    :class="'hub-card--' + module.color"
                    @click="go(module.route)"
                >
                    <div class="hub-card__glow"></div>
                    <div class="hub-card__icon">{{ module.icon }}</div>
                    <div class="hub-card__content">
                        <h2 class="hub-card__title">{{ module.title }}</h2>
                        <p class="hub-card__desc">{{ module.description }}</p>
                    </div>
                    <div class="hub-card__tags">
                        <span
                            v-for="tag in module.tags"
                            :key="tag"
                            class="tag"
                            >{{ tag }}</span
                        >
                    </div>
                    <div class="hub-card__step">{{ module.step }}</div>
                    <div class="hub-card__arrow">→</div>
                </button>
            </div>

            <!-- Footer -->
            <footer class="hub-footer">
                <span>🛒 Retail Management</span>
                <a href="/setup" class="footer-link">⚙️ Antenna Setup</a>
            </footer>
        </div>
    </div>
</template>

<script>
export default {
    name: "RetailHub",
    data() {
        return {
            flow: [
                { icon: "🗂", label: "Product Catalogue" },
                { icon: "📡", label: "EPC Registration" },
                { icon: "🗂", label: "Shelf Mgmt" },
                { icon: "⚡", label: "POS Checkout" },
                { icon: "🔄", label: "Returns" },
            ],
            modules: [
                {
                    id: "items",
                    step: "Step 1",
                    title: "Product Catalogue",
                    description:
                        "Master SKU data — import from Excel/CSV or add manually. One SKU = one product definition.",
                    icon: "🗂",
                    color: "blue",
                    tags: ["SKU", "Import", "Barcode", "WMS"],
                    route: "/retail/catalogue",
                },
                {
                    id: "receive",
                    step: "Step 2",
                    title: "EPC Tag Registration",
                    description:
                        "Link physical RFID tags (EPC) to SKUs. In production: print & encode. POC: scan to register.",
                    icon: "📥",
                    color: "purple",
                    tags: ["EPC", "Print & Encode", "RFID"],
                    route: "/retail/epc-registration",
                },
                {
                    id: "shelf",
                    step: "Step 3",
                    title: "Shelf Management",
                    description:
                        "Assign registered tags to shelf locations. Know exactly where every item is.",
                    icon: "🗂",
                    color: "amber",
                    tags: ["Location", "Shelves", "Slots"],
                    route: "/retail/shelf",
                },
                {
                    id: "pos",
                    step: "Step 4",
                    title: "POS Checkout",
                    description:
                        "Cashier station for RFID-powered checkout. Scan items, apply discounts and process payments.",
                    icon: "⚡",
                    color: "green",
                    tags: ["Checkout", "Payment", "Receipt"],
                    route: "/retail/pos",
                },
                {
                    id: "returns",
                    step: "Step 5",
                    title: "Returns & Repairs",
                    description:
                        "Process customer returns and re-register items back into inventory stock.",
                    icon: "🔄",
                    color: "red",
                    tags: ["Returns", "Repairs", "Restock"],
                    route: "/retail/returns",
                },
            ],
        };
    },
    methods: {
        go(route) {
            window.location.href = route;
        },
    },
};
</script>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Syne:wght@600;700;800&family=Inter:wght@400;500;600&display=swap");

.hub-root {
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

.hub-wrap {
    position: relative;
    z-index: 1;
    max-width: 1200px;
    margin: 0 auto;
    padding: 52px 24px 36px;
}

/* ── Header ── */
.hub-header {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 36px;
}

.back-btn {
    font-size: 0.8rem;
    font-weight: 600;
    color: #64748b;
    text-decoration: none;
    padding: 6px 14px;
    background: #fff;
    border: 1px solid #e2eaf5;
    border-radius: 8px;
    white-space: nowrap;
    transition:
        color 0.15s,
        border-color 0.15s;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    flex-shrink: 0;
}
.back-btn:hover {
    color: #0ea5e9;
    border-color: #7dd3fc;
}

.hub-header__title {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
}

.header-icon {
    font-size: 2.2rem;
    line-height: 1;
}

.hub-title {
    font-family: "Syne", sans-serif;
    font-size: 2rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.03em;
    margin: 0 0 4px;
    line-height: 1;
}

.hub-sub {
    font-size: 0.875rem;
    color: #64748b;
    margin: 0;
}

.stat-pill {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #fff;
    border: 1px solid rgba(34, 197, 94, 0.3);
    color: #16a34a;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 7px 16px;
    border-radius: 100px;
    font-family: "DM Mono", monospace;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06);
    flex-shrink: 0;
}

.stat-dot {
    width: 7px;
    height: 7px;
    background: #22c55e;
    border-radius: 50%;
    animation: blink 1.5s ease-in-out infinite;
}

@keyframes blink {
    0%,
    100% {
        opacity: 1;
    }
    50% {
        opacity: 0.25;
    }
}

/* ── Flow Bar ── */
.flow-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 16px;
    padding: 14px 24px;
    margin-bottom: 32px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    overflow-x: auto;
}

.flow-step {
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}

.flow-icon {
    font-size: 1rem;
}

.flow-label {
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    font-weight: 500;
    color: #475569;
}

.flow-arrow {
    font-size: 0.75rem;
    color: #cbd5e1;
    margin-left: 8px;
}

/* ── Cards Grid ── */
.hub-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

/* ── Card Base ── */
.hub-card {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 16px;
    background: #ffffff;
    border: 1.5px solid #e2eaf5;
    border-radius: 22px;
    padding: 28px 26px 24px;
    cursor: pointer;
    text-align: left;
    overflow: hidden;
    transition:
        transform 0.22s ease,
        border-color 0.22s ease,
        box-shadow 0.22s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

.hub-card:hover {
    transform: translateY(-5px);
}

.hub-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    border-radius: 22px 0 0 22px;
    opacity: 0;
    transition: opacity 0.22s ease;
}

.hub-card:hover::before {
    opacity: 1;
}

.hub-card__glow {
    position: absolute;
    top: -80px;
    left: -80px;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none;
    filter: blur(55px);
}

.hub-card:hover .hub-card__glow {
    opacity: 0.18;
}

/* Step badge */
.hub-card__step {
    position: absolute;
    top: 20px;
    right: 22px;
    font-family: "DM Mono", monospace;
    font-size: 0.62rem;
    font-weight: 600;
    color: #94a3b8;
    letter-spacing: 0.06em;
}

/* ── Color Variants ── */
.hub-card--blue:hover {
    border-color: #7dd3fc;
    box-shadow: 0 10px 36px rgba(14, 165, 233, 0.14);
}
.hub-card--blue::before {
    background: #0ea5e9;
}
.hub-card--blue .hub-card__glow {
    background: #38bdf8;
}
.hub-card--blue .hub-card__icon {
    color: #0284c7;
    background: #e0f2fe;
}
.hub-card--blue .hub-card__title {
    color: #0c4a6e;
}
.hub-card--blue .hub-card__arrow {
    color: #0ea5e9;
}
.hub-card--blue .tag {
    background: #e0f2fe;
    color: #0369a1;
    border-color: #bae6fd;
}

.hub-card--purple:hover {
    border-color: #c4b5fd;
    box-shadow: 0 10px 36px rgba(139, 92, 246, 0.13);
}
.hub-card--purple::before {
    background: #8b5cf6;
}
.hub-card--purple .hub-card__glow {
    background: #a78bfa;
}
.hub-card--purple .hub-card__icon {
    color: #7c3aed;
    background: #ede9fe;
}
.hub-card--purple .hub-card__title {
    color: #3b0764;
}
.hub-card--purple .hub-card__arrow {
    color: #8b5cf6;
}
.hub-card--purple .tag {
    background: #ede9fe;
    color: #6d28d9;
    border-color: #ddd6fe;
}

.hub-card--amber:hover {
    border-color: #fcd34d;
    box-shadow: 0 10px 36px rgba(245, 158, 11, 0.13);
}
.hub-card--amber::before {
    background: #f59e0b;
}
.hub-card--amber .hub-card__glow {
    background: #fbbf24;
}
.hub-card--amber .hub-card__icon {
    color: #b45309;
    background: #fef3c7;
}
.hub-card--amber .hub-card__title {
    color: #451a03;
}
.hub-card--amber .hub-card__arrow {
    color: #d97706;
}
.hub-card--amber .tag {
    background: #fef3c7;
    color: #92400e;
    border-color: #fde68a;
}

.hub-card--green:hover {
    border-color: #86efac;
    box-shadow: 0 10px 36px rgba(34, 197, 94, 0.13);
}
.hub-card--green::before {
    background: #22c55e;
}
.hub-card--green .hub-card__glow {
    background: #4ade80;
}
.hub-card--green .hub-card__icon {
    color: #15803d;
    background: #dcfce7;
}
.hub-card--green .hub-card__title {
    color: #052e16;
}
.hub-card--green .hub-card__arrow {
    color: #22c55e;
}
.hub-card--green .tag {
    background: #dcfce7;
    color: #166534;
    border-color: #bbf7d0;
}

.hub-card--red:hover {
    border-color: #fca5a5;
    box-shadow: 0 10px 36px rgba(239, 68, 68, 0.12);
}
.hub-card--red::before {
    background: #ef4444;
}
.hub-card--red .hub-card__glow {
    background: #f87171;
}
.hub-card--red .hub-card__icon {
    color: #b91c1c;
    background: #fee2e2;
}
.hub-card--red .hub-card__title {
    color: #450a0a;
}
.hub-card--red .hub-card__arrow {
    color: #ef4444;
}
.hub-card--red .tag {
    background: #fee2e2;
    color: #991b1b;
    border-color: #fecaca;
}

/* ── Card Inner Elements ── */
.hub-card__icon {
    width: 54px;
    height: 54px;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.65rem;
    flex-shrink: 0;
}

.hub-card__content {
    flex: 1;
}

.hub-card__title {
    font-family: "Syne", sans-serif;
    font-size: 1.15rem;
    font-weight: 700;
    margin: 0 0 8px;
    letter-spacing: -0.02em;
}

.hub-card__desc {
    font-size: 0.825rem;
    color: #64748b;
    margin: 0;
    line-height: 1.65;
}

.hub-card__tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.tag {
    font-family: "DM Mono", monospace;
    font-size: 0.68rem;
    font-weight: 500;
    padding: 3px 10px;
    border-radius: 100px;
    border: 1px solid;
    letter-spacing: 0.03em;
}

.hub-card__arrow {
    position: absolute;
    bottom: 24px;
    right: 26px;
    font-size: 1.05rem;
    font-weight: 600;
    opacity: 0;
    transform: translateX(-6px);
    transition:
        opacity 0.2s ease,
        transform 0.2s ease;
}

.hub-card:hover .hub-card__arrow {
    opacity: 1;
    transform: translateX(0);
}

/* ── Footer ── */
.hub-footer {
    margin-top: 48px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 20px;
    border-top: 1px solid #e2eaf5;
    color: #94a3b8;
    font-size: 0.8rem;
}

.footer-link {
    color: #94a3b8;
    text-decoration: none;
    transition: color 0.15s;
}
.footer-link:hover {
    color: #0ea5e9;
}

/* ── Responsive ── */
@media (max-width: 900px) {
    .hub-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 560px) {
    .hub-grid {
        grid-template-columns: 1fr;
    }
    .hub-header {
        flex-wrap: wrap;
    }
}
</style>
