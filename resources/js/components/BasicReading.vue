<template>
    <div class="page-root">
        <div class="bg-grid"></div>

        <div class="page-wrap">
            <!-- ── Top Bar ────────────────────────────────────────── -->
            <header class="top-bar">
                <div class="top-bar__left">
                    <a href="/dashboard" class="back-btn">← Dashboard</a>
                    <div class="page-title-group">
                        <div class="header-signal">
                            <span class="signal-ring"></span>
                            <span class="signal-ring ring-2"></span>
                            <span class="signal-dot"></span>
                        </div>
                        <div>
                            <h1 class="page-title">Basic Reading</h1>
                            <p class="page-sub">
                                Raw RFID tag scan log — all antennas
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
                    <div class="count-pill">{{ tags.length }} reads</div>
                    <button class="clear-btn" @click="clearReadings">
                        🗑 Clear
                    </button>
                </div>
            </header>

            <!-- ── Readings Table ─────────────────────────────── -->
            <div class="table-card">
                <div class="table-wrap">
                    <table class="rfid-table">
                        <thead>
                            <tr>
                                <th class="col-no">#</th>
                                <th class="col-hex">Tag ID (HEX)</th>
                                <th class="col-ant">Antenna</th>
                                <th class="col-port">Port Name</th>
                                <th class="col-time">Read Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!wsConnected && tags.length === 0">
                                <td colspan="5" class="empty-cell">
                                    <div class="spinner"></div>
                                    <span>Connecting to WebSocket…</span>
                                </td>
                            </tr>
                            <tr v-else-if="tags.length === 0">
                                <td colspan="5" class="empty-cell">
                                    <span class="empty-icon">📡</span>
                                    <span
                                        >No tags read yet. Scanner is
                                        listening…</span
                                    >
                                </td>
                            </tr>
                            <tr
                                v-for="tag in tags"
                                :key="tag.uid"
                                :class="['data-row', { 'row-new': tag.isNew }]"
                            >
                                <td class="col-no">{{ tag.no }}</td>
                                <td class="col-hex">
                                    <code class="hex-code">{{
                                        tag.idHex
                                    }}</code>
                                </td>
                                <td class="col-ant">
                                    <span class="ant-badge">{{
                                        tag.antenna_no
                                    }}</span>
                                </td>
                                <td class="col-port">{{ tag.port }}</td>
                                <td class="col-time">
                                    <span class="timestamp">{{
                                        tag.readAt
                                    }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <span
                        >Total:
                        <strong>{{ tags.length }}</strong> readings</span
                    >
                    <span class="poll-note">
                        <span
                            class="ws-dot"
                            :class="wsConnected ? 'ws-dot--on' : 'ws-dot--off'"
                        ></span>
                        {{
                            wsConnected
                                ? "WebSocket connected · Real-time"
                                : "WebSocket disconnected"
                        }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: "BasicReading",

    data() {
        return {
            tags: [],
            seenKeys: new Set(),
            counter: 1,

            wsConnected: false,
            ws: null,
            wsReconnectTimer: null,

            clockInterval: null,
            localTime: "",
            localDate: "",
        };
    },

    mounted() {
        this.tickClock();
        this.clockInterval = setInterval(this.tickClock, 1000);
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
                // Subscribe to the 'basic' channel
                this.ws.send(
                    JSON.stringify({ type: "subscribe", channel: "basic" }),
                );
                console.log(
                    "[BasicReading] WebSocket connected, subscribed to 'basic'",
                );
            };

            this.ws.onmessage = (event) => {
                try {
                    const msg = JSON.parse(event.data);
                    if (msg.type === "tags" && Array.isArray(msg.tags)) {
                        this.handleTags(msg.tags);
                    }
                } catch (e) {
                    console.error("[BasicReading] WS message error:", e);
                }
            };

            this.ws.onclose = () => {
                this.wsConnected = false;
                console.warn(
                    "[BasicReading] WebSocket closed, reconnecting in 3s…",
                );
                this.wsReconnectTimer = setTimeout(
                    () => this.connectWebSocket(),
                    3000,
                );
            };

            this.ws.onerror = (err) => {
                console.error("[BasicReading] WebSocket error:", err);
                this.ws.close();
            };
        },

        handleTags(tags) {
            const newRows = [];

            tags.forEach((tag, i) => {
                const key = `${Date.now()}-${i}-${tag.idHex}`;
                // Basic reading shows every individual tag read — no dedup
                newRows.push({
                    uid: key,
                    no: 0,
                    idHex: tag.idHex,
                    antenna_no: tag.antenna_no ?? tag.antenna ?? "?",
                    port: tag.port ?? `Antenna ${tag.antenna_no}`,
                    readAt: this.nowStamp(),
                    isNew: true,
                });
            });

            if (newRows.length > 0) {
                this.tags = [...newRows.reverse(), ...this.tags];
                this.tags.forEach((t, i) => {
                    t.no = i + 1;
                });

                setTimeout(() => {
                    newRows.forEach((r) => {
                        const found = this.tags.find((t) => t.uid === r.uid);
                        if (found) found.isNew = false;
                    });
                }, 1200);
            }
        },

        clearReadings() {
            if (
                !confirm(
                    "Clear all displayed readings?\n(Database records are not deleted)",
                )
            )
                return;
            this.tags = [];
            this.seenKeys.clear();
            this.counter = 1;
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
    padding: 36px 24px 40px;
}

/* Top Bar */
.top-bar {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}
.top-bar__left {
    display: flex;
    align-items: center;
    gap: 20px;
    flex: 1;
    min-width: 0;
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
    gap: 14px;
}

.header-signal {
    position: relative;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
.signal-dot {
    position: absolute;
    width: 10px;
    height: 10px;
    background: #0ea5e9;
    border-radius: 50%;
    box-shadow: 0 0 8px rgba(14, 165, 233, 0.6);
}
.signal-ring {
    position: absolute;
    border: 2px solid rgba(14, 165, 233, 0.4);
    border-radius: 50%;
    animation: radar 2s ease-out infinite;
    width: 28px;
    height: 28px;
}
.signal-ring.ring-2 {
    width: 44px;
    height: 44px;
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
.pill-disconnected .stat-dot {
    background: #ef4444;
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

.count-pill {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1d4ed8;
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    font-weight: 500;
    padding: 6px 14px;
    border-radius: 100px;
}
.clear-btn {
    background: #fff;
    border: 1px solid #fca5a5;
    color: #dc2626;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 100px;
    cursor: pointer;
    transition:
        background 0.15s,
        border-color 0.15s;
}
.clear-btn:hover {
    background: #fee2e2;
    border-color: #ef4444;
}

/* Table Card */
.table-card {
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
}
.table-wrap {
    overflow-x: auto;
    max-height: calc(100vh - 260px);
    overflow-y: auto;
}
.rfid-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.rfid-table thead {
    background: #0f172a;
    position: sticky;
    top: 0;
    z-index: 2;
}
.rfid-table thead th {
    padding: 14px 18px;
    text-align: left;
    font-family: "DM Mono", monospace;
    font-size: 0.68rem;
    font-weight: 500;
    color: #94a3b8;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    white-space: nowrap;
}
.col-no {
    width: 6%;
}
.col-hex {
    width: 28%;
}
.col-ant {
    width: 12%;
}
.col-port {
    width: 24%;
}
.col-time {
    width: 30%;
}

.data-row td {
    padding: 13px 18px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    transition: background 0.15s;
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

.col-no {
    color: #94a3b8;
    font-family: "DM Mono", monospace;
    font-size: 0.78rem;
}
.hex-code {
    font-family: "DM Mono", monospace;
    font-size: 0.82rem;
    background: #f1f5f9;
    color: #0f172a;
    padding: 3px 9px;
    border-radius: 6px;
    letter-spacing: 0.05em;
}
.ant-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-family: "DM Mono", monospace;
    font-size: 0.75rem;
    font-weight: 500;
    padding: 2px 10px;
    border-radius: 100px;
}
.col-port {
    font-weight: 500;
    color: #1e293b;
}
.timestamp {
    font-family: "DM Mono", monospace;
    font-size: 0.78rem;
    color: #475569;
    white-space: nowrap;
}

.empty-cell {
    padding: 56px 24px;
    text-align: center;
    color: #94a3b8;
    font-size: 0.875rem;
}
.empty-cell .empty-icon {
    display: block;
    font-size: 2rem;
    margin-bottom: 10px;
}
.spinner {
    display: inline-block;
    width: 22px;
    height: 22px;
    border: 3px solid #e2e8f0;
    border-top-color: #0ea5e9;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
    margin-bottom: 10px;
}
@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

.table-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 20px;
    border-top: 1px solid #f1f5f9;
    background: #fafbff;
    font-size: 0.78rem;
    color: #64748b;
}
.table-footer strong {
    color: #0f172a;
}
.poll-note {
    font-family: "DM Mono", monospace;
    font-size: 0.7rem;
    color: #94a3b8;
    display: flex;
    align-items: center;
    gap: 6px;
}
.ws-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
}
.ws-dot--on {
    background: #22c55e;
}
.ws-dot--off {
    background: #ef4444;
}

@media (max-width: 768px) {
    .live-clock {
        display: none;
    }
}
</style>
