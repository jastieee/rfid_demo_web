<template>
    <div class="dashboard-root">
        <!-- Animated background grid -->
        <div class="bg-grid"></div>

        <div class="dashboard-wrap">
            <!-- Header -->
            <header class="dash-header">
                <div class="header-signal">
                    <span class="signal-ring"></span>
                    <span class="signal-ring ring-2"></span>
                    <span class="signal-dot"></span>
                </div>
                <div>
                    <h1 class="dash-title">RFID Control Center</h1>
                    <p class="dash-sub">Select a monitoring mode to continue</p>
                </div>
                <div class="header-stats">
                    <div class="stat-pill">
                        <span class="stat-dot"></span>
                        <span>System Online</span>
                    </div>
                </div>
            </header>

            <!-- Mode Cards Grid -->
            <div class="modes-grid">
                <button
                    v-for="mode in modes"
                    :key="mode.id"
                    class="mode-card"
                    :class="'mode-card--' + mode.color"
                    @click="selectMode(mode)"
                >
                    <div class="mode-card__glow"></div>
                    <div class="mode-card__icon">
                        <span v-html="mode.icon"></span>
                    </div>
                    <div class="mode-card__content">
                        <h2 class="mode-card__title">{{ mode.title }}</h2>
                        <p class="mode-card__desc">{{ mode.description }}</p>
                    </div>
                    <div class="mode-card__tags">
                        <span v-for="tag in mode.tags" :key="tag" class="tag">{{
                            tag
                        }}</span>
                    </div>
                    <div class="mode-card__arrow">→</div>
                </button>
            </div>

            <!-- Footer -->
            <footer class="dash-footer">
                <span>📡 RFID Monitor</span>
                <a href="/setup" class="footer-link">⚙️ Antenna Setup</a>
            </footer>
        </div>
    </div>
</template>

<script>
export default {
    name: "Dashboard",
    data() {
        return {
            modes: [
                {
                    id: "basic",
                    title: "Basic Reading",
                    description:
                        "Raw RFID tag scan log. View all incoming tag reads with antenna info and timestamps in real time.",
                    icon: "&#x1F4E1;",
                    color: "blue",
                    tags: ["All Tags", "Live Feed", "Raw Data"],
                    route: "/monitor/basic",
                },
                {
                    id: "retail",
                    title: "Retail Reading",
                    description:
                        "Track inventory and product movement across retail zones. Ideal for stock monitoring and shelf management.",
                    icon: "&#x1F6D2;",
                    color: "purple",
                    tags: ["Inventory", "Products", "Zones"],
                    route: "/monitor/retail",
                },
                {
                    id: "vehicle",
                    title: "Vehicle Entry",
                    description:
                        "Monitor vehicle access and gate control. Log entry and exit events for parking or fleet management.",
                    icon: "&#x1F697;",
                    color: "amber",
                    tags: ["Entry", "Exit", "Gate Control"],
                    route: "/monitor/vehicle",
                },
                {
                    id: "attendance",
                    title: "Person Attendance",
                    description:
                        "Record and manage attendance of individuals. Track check-in and check-out times automatically.",
                    icon: "&#x1F465;",
                    color: "green",
                    tags: ["Check-In", "Check-Out", "Records"],
                    route: "/monitor/attendance",
                },
                {
                    id: "location",
                    title: "Person Location",
                    description:
                        "Real-time positioning of tagged individuals across zones. Know where each person is at any moment.",
                    icon: "&#x1F4CD;",
                    color: "red",
                    tags: ["Real-Time", "Zones", "Tracking"],
                    route: "/monitor/location",
                },
                {
                    id: "pos",
                    title: "Retail POS",
                    description:
                        "Cashier station for RFID-powered checkout. Scan items, apply discounts, and process payments.",
                    icon: "&#x26A1;",
                    color: "green",
                    tags: ["Checkout", "Payment", "Receipt"],
                    route: "/monitor/retail/pos",
                },
            ],
        };
    },
    methods: {
        selectMode(mode) {
            // Navigate to the selected monitoring mode
            window.location.href = mode.route;
        },
    },
};
</script>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Syne:wght@600;700;800&family=Inter:wght@400;500;600&display=swap");

/* ── Root & Background ─────────────────────────────── */
.dashboard-root {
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

/* Soft radial bloom in the center */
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

.dashboard-wrap {
    position: relative;
    z-index: 1;
    max-width: 1200px;
    margin: 0 auto;
    padding: 52px 24px 36px;
}

/* ── Header ─────────────────────────────────────────── */
.dash-header {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 52px;
}

.header-signal {
    position: relative;
    width: 52px;
    height: 52px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.signal-dot {
    position: absolute;
    width: 11px;
    height: 11px;
    background: #0ea5e9;
    border-radius: 50%;
    box-shadow: 0 0 10px rgba(14, 165, 233, 0.6);
}

.signal-ring {
    position: absolute;
    border: 2px solid rgba(14, 165, 233, 0.45);
    border-radius: 50%;
    animation: radar 2s ease-out infinite;
    width: 32px;
    height: 32px;
}

.signal-ring.ring-2 {
    width: 52px;
    height: 52px;
    animation-delay: 0.65s;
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

.dash-title {
    font-family: "Syne", sans-serif;
    font-size: 2rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.03em;
    margin: 0 0 4px;
    line-height: 1;
}

.dash-sub {
    font-size: 0.875rem;
    color: #64748b;
    margin: 0;
    letter-spacing: 0.01em;
}

.header-stats {
    margin-left: auto;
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

/* ── Mode Cards Grid ─────────────────────────────────── */
.modes-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.modes-grid > *:nth-child(4) {
    grid-column: 1 / 2;
}
.modes-grid > *:nth-child(5) {
    grid-column: 2 / 3;
}

/* ── Mode Card Base ──────────────────────────────────── */
.mode-card {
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
    box-shadow:
        0 2px 8px rgba(0, 0, 0, 0.04),
        0 0 0 0 transparent;
}

.mode-card:hover {
    transform: translateY(-5px);
}

/* Top-left corner accent stripe */
.mode-card::before {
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

.mode-card:hover::before {
    opacity: 1;
}

.mode-card__glow {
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

.mode-card:hover .mode-card__glow {
    opacity: 0.18;
}

/* ── Color Variants ──────────────────────────────────── */
/* Blue */
.mode-card--blue:hover {
    border-color: #7dd3fc;
    box-shadow: 0 10px 36px rgba(14, 165, 233, 0.14);
}
.mode-card--blue::before {
    background: #0ea5e9;
}
.mode-card--blue .mode-card__glow {
    background: #38bdf8;
}
.mode-card--blue .mode-card__icon {
    color: #0284c7;
    background: #e0f2fe;
}
.mode-card--blue .mode-card__title {
    color: #0c4a6e;
}
.mode-card--blue .mode-card__arrow {
    color: #0ea5e9;
}
.mode-card--blue .tag {
    background: #e0f2fe;
    color: #0369a1;
    border-color: #bae6fd;
}

/* Purple */
.mode-card--purple:hover {
    border-color: #c4b5fd;
    box-shadow: 0 10px 36px rgba(139, 92, 246, 0.13);
}
.mode-card--purple::before {
    background: #8b5cf6;
}
.mode-card--purple .mode-card__glow {
    background: #a78bfa;
}
.mode-card--purple .mode-card__icon {
    color: #7c3aed;
    background: #ede9fe;
}
.mode-card--purple .mode-card__title {
    color: #3b0764;
}
.mode-card--purple .mode-card__arrow {
    color: #8b5cf6;
}
.mode-card--purple .tag {
    background: #ede9fe;
    color: #6d28d9;
    border-color: #ddd6fe;
}

/* Amber */
.mode-card--amber:hover {
    border-color: #fcd34d;
    box-shadow: 0 10px 36px rgba(245, 158, 11, 0.13);
}
.mode-card--amber::before {
    background: #f59e0b;
}
.mode-card--amber .mode-card__glow {
    background: #fbbf24;
}
.mode-card--amber .mode-card__icon {
    color: #b45309;
    background: #fef3c7;
}
.mode-card--amber .mode-card__title {
    color: #451a03;
}
.mode-card--amber .mode-card__arrow {
    color: #d97706;
}
.mode-card--amber .tag {
    background: #fef3c7;
    color: #92400e;
    border-color: #fde68a;
}

/* Green */
.mode-card--green:hover {
    border-color: #86efac;
    box-shadow: 0 10px 36px rgba(34, 197, 94, 0.13);
}
.mode-card--green::before {
    background: #22c55e;
}
.mode-card--green .mode-card__glow {
    background: #4ade80;
}
.mode-card--green .mode-card__icon {
    color: #15803d;
    background: #dcfce7;
}
.mode-card--green .mode-card__title {
    color: #052e16;
}
.mode-card--green .mode-card__arrow {
    color: #22c55e;
}
.mode-card--green .tag {
    background: #dcfce7;
    color: #166534;
    border-color: #bbf7d0;
}

/* Red */
.mode-card--red:hover {
    border-color: #fca5a5;
    box-shadow: 0 10px 36px rgba(239, 68, 68, 0.12);
}
.mode-card--red::before {
    background: #ef4444;
}
.mode-card--red .mode-card__glow {
    background: #f87171;
}
.mode-card--red .mode-card__icon {
    color: #b91c1c;
    background: #fee2e2;
}
.mode-card--red .mode-card__title {
    color: #450a0a;
}
.mode-card--red .mode-card__arrow {
    color: #ef4444;
}
.mode-card--red .tag {
    background: #fee2e2;
    color: #991b1b;
    border-color: #fecaca;
}

/* ── Card Inner Elements ─────────────────────────────── */
.mode-card__icon {
    width: 54px;
    height: 54px;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.65rem;
    flex-shrink: 0;
}

.mode-card__content {
    flex: 1;
}

.mode-card__title {
    font-family: "Syne", sans-serif;
    font-size: 1.15rem;
    font-weight: 700;
    margin: 0 0 8px;
    letter-spacing: -0.02em;
}

.mode-card__desc {
    font-size: 0.825rem;
    color: #64748b;
    margin: 0;
    line-height: 1.65;
}

.mode-card__tags {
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

.mode-card__arrow {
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

.mode-card:hover .mode-card__arrow {
    opacity: 1;
    transform: translateX(0);
}

/* ── Footer ──────────────────────────────────────────── */
.dash-footer {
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

/* ── Responsive ──────────────────────────────────────── */
@media (max-width: 900px) {
    .modes-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .modes-grid > *:nth-child(4),
    .modes-grid > *:nth-child(5) {
        grid-column: auto;
    }
}

@media (max-width: 560px) {
    .modes-grid {
        grid-template-columns: 1fr;
    }
    .dash-header {
        flex-wrap: wrap;
    }
    .header-stats {
        margin-left: 0;
    }
}
</style>
