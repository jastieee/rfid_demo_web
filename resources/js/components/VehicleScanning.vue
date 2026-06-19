<template>
    <div class="tv">
        <!-- Slim header -->
        <header class="bar">
            <div class="brand">
                <span class="logo">🅿️</span>
                <h1>Vehicle Parking Board</h1>
            </div>
            <div class="counters">
                <span class="ct"
                    ><b class="c-park">{{ summary.inside }}</b> Parked</span
                >
                <span class="ct"
                    ><b class="c-in">{{ summary.today_in }}</b> In Today</span
                >
                <span class="ct"
                    ><b class="c-out">{{ summary.today_out }}</b> Out
                    Today</span
                >
            </div>
            <div class="right">
                <span class="search"
                    ><input v-model="q" placeholder="🔍 Search plate / name…"
                /></span>
                <span class="clock">{{ clock }}</span>
                <span class="status" :class="wsConnected ? 'on' : 'off'"
                    ><i></i>{{ wsConnected ? "LIVE" : "OFFLINE" }}</span
                >
            </div>
        </header>

        <!-- Toast -->
        <transition name="pop"
            ><div
                v-if="alertText"
                class="toast"
                :class="lastMessage?.direction"
            >
                <span>{{ toastIcon }}</span
                ><span>{{ alertText }}</span>
            </div></transition
        >

        <!-- Table -->
        <main class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th class="c-st" @click="sortBy('status')">
                            Status <span class="ar">{{ arrow("status") }}</span>
                        </th>
                        <th @click="sortBy('plate')">
                            Plate <span class="ar">{{ arrow("plate") }}</span>
                        </th>
                        <th @click="sortBy('name')">
                            Vehicle <span class="ar">{{ arrow("name") }}</span>
                        </th>
                        <th @click="sortBy('type')">
                            Type <span class="ar">{{ arrow("type") }}</span>
                        </th>
                        <th @click="sortBy('time')">
                            Time <span class="ar">{{ arrow("time") }}</span>
                        </th>
                        <th @click="sortBy('dur')">
                            Duration <span class="ar">{{ arrow("dur") }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="rows.length === 0">
                        <td colspan="6" class="empty">
                            No vehicles to show 🌙
                        </td>
                    </tr>
                    <tr v-for="r in rows" :key="r.key" :class="r.status">
                        <td class="c-st">
                            <span class="pill" :class="r.status">{{
                                r.status === "in" ? "🅿️ IN" : "🛣️ OUT"
                            }}</span>
                        </td>
                        <td class="plate">{{ r.car }} {{ r.plate }}</td>
                        <td class="name">{{ r.name }}</td>
                        <td class="type">{{ r.type }}</td>
                        <td class="time">{{ r.timeText }}</td>
                        <td class="dur">{{ r.durText }}</td>
                    </tr>
                </tbody>
            </table>
        </main>
    </div>
</template>

<script>
export default {
    name: "VehicleScanning",
    data() {
        return {
            ws: null,
            wsConnected: false,
            summary: { inside: 0, today_in: 0, today_out: 0 },
            inside: [],
            logs: [],
            lastMessage: null,
            pollTimer: null,
            toastTimer: null,
            clockTimer: null,
            clock: "",
            q: "",
            sortKey: "time",
            sortDir: "desc",
        };
    },
    computed: {
        rows() {
            const today = new Date().toDateString();
            const parked = this.inside.map((x) => ({
                key: "in-" + x.log_id,
                status: "in",
                plate: x.vehicle?.plate_number || "—",
                name:
                    x.vehicle?.vehicle_name ||
                    x.vehicle?.vehicle_type ||
                    "Vehicle",
                type: x.vehicle?.vehicle_type || "—",
                car: this.carIcon(x.vehicle?.vehicle_type),
                ts: new Date(x.logged_at).getTime(),
                timeText: this.fmtTime(x.logged_at),
                durText: x.elapsed,
                durSort: Date.now() - new Date(x.logged_at).getTime(),
            }));
            const out = this.logs
                .filter(
                    (l) =>
                        l.direction === "out" &&
                        new Date(l.logged_at).toDateString() === today,
                )
                .map((l) => ({
                    key: "out-" + l.id,
                    status: "out",
                    plate: l.vehicle?.plate_number || "—",
                    name:
                        l.vehicle?.vehicle_name ||
                        l.vehicle?.vehicle_type ||
                        "Vehicle",
                    type: l.vehicle?.vehicle_type || "—",
                    car: this.carIcon(l.vehicle?.vehicle_type),
                    ts: new Date(l.logged_at).getTime(),
                    timeText: this.fmtTime(l.logged_at),
                    durText: l.duration || "—",
                    durSort: 0,
                }));
            let all = [...parked, ...out];

            const q = this.q.trim().toLowerCase();
            if (q)
                all = all.filter((r) =>
                    (r.plate + " " + r.name + " " + r.type)
                        .toLowerCase()
                        .includes(q),
                );

            const k = this.sortKey,
                dir = this.sortDir === "asc" ? 1 : -1;
            all.sort((a, b) => {
                let av, bv;
                if (k === "status") {
                    av = a.status;
                    bv = b.status;
                } else if (k === "plate") {
                    av = a.plate;
                    bv = b.plate;
                } else if (k === "name") {
                    av = a.name;
                    bv = b.name;
                } else if (k === "type") {
                    av = a.type;
                    bv = b.type;
                } else if (k === "dur") {
                    av = a.durSort;
                    bv = b.durSort;
                } else {
                    av = a.ts;
                    bv = b.ts;
                }
                if (av < bv) return -1 * dir;
                if (av > bv) return 1 * dir;
                return 0;
            });
            return all;
        },
        alertText() {
            const m = this.lastMessage;
            if (!m) return "";
            const plate = m.vehicle?.plate_number,
                dir = m.direction ? m.direction.toUpperCase() : "";
            if (plate && dir) return `${plate} scanned ${dir}`;
            return m.message || "";
        },
        toastIcon() {
            const m = this.lastMessage;
            if (!m) return "📡";
            if (m.direction === "in") return "⬇️";
            if (m.direction === "out") return "⬆️";
            return "📡";
        },
    },
    mounted() {
        this.tick();
        this.clockTimer = setInterval(this.tick, 1000);
        this.loadAll();
        this.pollTimer = setInterval(this.loadAll, 3000);
        this.connectWs();
    },
    beforeUnmount() {
        if (this.ws) this.ws.close();
        [this.pollTimer, this.toastTimer, this.clockTimer].forEach(
            (t) => t && clearInterval(t),
        );
    },
    methods: {
        tick() {
            this.clock = new Date().toLocaleTimeString([], {
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit",
            });
        },
        sortBy(k) {
            if (this.sortKey === k) {
                this.sortDir = this.sortDir === "asc" ? "desc" : "asc";
            } else {
                this.sortKey = k;
                this.sortDir = k === "time" ? "desc" : "asc";
            }
        },
        arrow(k) {
            return this.sortKey === k
                ? this.sortDir === "asc"
                    ? "▲"
                    : "▼"
                : "";
        },
        async loadAll() {
            try {
                const [s, i, l] = await Promise.all([
                    axios.get("/api/attendance/vehicles/summary"),
                    axios.get("/api/attendance/vehicles/inside"),
                    axios.get("/api/attendance/vehicles"),
                ]);
                this.summary = s.data;
                this.inside = i.data;
                this.logs = l.data;
            } catch (e) {}
        },
        connectWs() {
            try {
                this.ws = new WebSocket(
                    `ws://${window.location.hostname}:${window.WS_PORT || 8888}`,
                );
                this.ws.onopen = () => {
                    this.wsConnected = true;
                    this.ws.send(
                        JSON.stringify({
                            type: "subscribe",
                            channel: "vehicle",
                        }),
                    );
                };
                this.ws.onclose = () => {
                    this.wsConnected = false;
                    setTimeout(this.connectWs, 2000);
                };
                this.ws.onerror = () => {
                    try {
                        this.ws.close();
                    } catch (_) {}
                };
                this.ws.onmessage = (e) => {
                    this.handleWsMessage(e.data);
                };
            } catch (e) {
                this.wsConnected = false;
            }
        },
        async handleWsMessage(raw) {
            let data = raw;
            if (typeof Blob !== "undefined" && raw instanceof Blob) {
                try {
                    data = await raw.text();
                } catch (_) {
                    return;
                }
            }
            let payload;
            try {
                payload = JSON.parse(data);
            } catch (_) {
                return;
            }
            if (payload.type && payload.type !== "vehicle_event") return;
            const ev = payload.event || payload;
            // POC: only show real logged scans; ignore unregistered + anything without a direction.
            if (!ev || ev.status !== "logged" || !ev.vehicle || !ev.direction)
                return;
            this.showToast(ev);
            this.loadAll();
        },
        showToast(ev) {
            this.lastMessage = ev;
            if (this.toastTimer) clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => {
                this.lastMessage = null;
            }, 4000);
        },
        carIcon(type) {
            const t = (type || "").toLowerCase();
            if (t.includes("truck")) return "🚚";
            if (t.includes("motor")) return "🏍️";
            if (t.includes("van")) return "🚐";
            if (t.includes("bus")) return "🚌";
            return "🚗";
        },
        fmtTime(v) {
            return v
                ? new Date(v).toLocaleTimeString([], {
                      hour: "2-digit",
                      minute: "2-digit",
                  })
                : "";
        },
    },
};
</script>

<style scoped>
* {
    box-sizing: border-box;
}
.tv {
    height: 100vh;
    width: 100vw;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    background: #0a1a30;
    color: #e8f1ff;
    font-family: "Inter", system-ui, Arial;
}

.bar {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 12px 20px;
    background: #0b2545;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    flex-shrink: 0;
}
.brand {
    display: flex;
    align-items: center;
    gap: 10px;
}
.brand .logo {
    font-size: 24px;
}
.brand h1 {
    margin: 0;
    font-size: 1.15rem;
    font-weight: 900;
    white-space: nowrap;
}
.counters {
    display: flex;
    gap: 18px;
    font-size: 0.95rem;
    font-weight: 700;
    color: #9fc0e6;
}
.counters b {
    font-size: 1.4rem;
    font-weight: 900;
    margin-right: 4px;
}
.c-park {
    color: #38bdf8;
}
.c-in {
    color: #34d399;
}
.c-out {
    color: #fb923c;
}
.right {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 14px;
}
.search input {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: #e8f1ff;
    border-radius: 10px;
    padding: 8px 14px;
    font-size: 0.9rem;
    width: 220px;
    outline: none;
}
.search input::placeholder {
    color: #7da8d8;
}
.clock {
    font-size: 1.2rem;
    font-weight: 900;
    font-variant-numeric: tabular-nums;
    color: #cfe1f7;
}
.status {
    display: flex;
    align-items: center;
    gap: 7px;
    font-weight: 900;
    font-size: 0.8rem;
    padding: 7px 14px;
    border-radius: 999px;
}
.status i {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    display: inline-block;
}
.status.on {
    background: rgba(34, 197, 94, 0.18);
    color: #4ade80;
}
.status.on i {
    background: #22c55e;
    box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.25);
    animation: pulse 1.4s infinite;
}
.status.off {
    background: rgba(239, 68, 68, 0.18);
    color: #f87171;
}
.status.off i {
    background: #ef4444;
}
@keyframes pulse {
    50% {
        box-shadow: 0 0 0 9px rgba(34, 197, 94, 0);
    }
}

.toast {
    display: flex;
    align-items: center;
    gap: 12px;
    background: rgba(56, 189, 248, 0.16);
    padding: 10px 20px;
    font-weight: 900;
    font-size: 1.05rem;
    border-left: 6px solid #38bdf8;
    flex-shrink: 0;
}
.toast.in {
    border-left-color: #22c55e;
    background: rgba(34, 197, 94, 0.16);
}
.toast.out {
    border-left-color: #fb923c;
    background: rgba(251, 146, 60, 0.16);
}
.pop-enter-active,
.pop-leave-active {
    transition: all 0.3s ease;
}
.pop-enter-from,
.pop-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}

.tbl-wrap {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
}
.tbl-wrap::-webkit-scrollbar {
    width: 10px;
}
.tbl-wrap::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.18);
    border-radius: 8px;
}
.tbl {
    width: 100%;
    border-collapse: collapse;
    font-size: 1.05rem;
}
.tbl thead th {
    position: sticky;
    top: 0;
    background: #11315a;
    color: #9fc0e6;
    text-align: left;
    font-weight: 800;
    font-size: 0.82rem;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 14px 18px;
    cursor: pointer;
    user-select: none;
    white-space: nowrap;
    border-bottom: 2px solid rgba(255, 255, 255, 0.12);
}
.tbl thead th:hover {
    color: #e8f1ff;
}
.tbl .ar {
    color: #38bdf8;
    font-size: 0.7rem;
}
.tbl tbody td {
    padding: 13px 18px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    white-space: nowrap;
}
.tbl tbody tr:nth-child(even) {
    background: rgba(255, 255, 255, 0.025);
}
.tbl tbody tr.in {
    background: rgba(56, 189, 248, 0.05);
}
.tbl tbody tr.out {
    opacity: 0.78;
}
.tbl tbody tr:hover {
    background: rgba(56, 189, 248, 0.12);
}
.plate {
    font-weight: 900;
    font-size: 1.15rem;
    letter-spacing: 0.03em;
}
.name {
    color: #cfe1f7;
    font-weight: 600;
}
.type {
    color: #9fc0e6;
}
.time,
.dur {
    font-variant-numeric: tabular-nums;
    color: #cfe1f7;
    font-weight: 700;
}
.pill {
    font-weight: 900;
    font-size: 0.82rem;
    padding: 6px 12px;
    border-radius: 999px;
    letter-spacing: 0.04em;
}
.pill.in {
    background: rgba(56, 189, 248, 0.2);
    color: #7dd3fc;
}
.pill.out {
    background: rgba(251, 146, 60, 0.2);
    color: #fdba74;
}
.empty {
    text-align: center;
    color: #7da8d8;
    font-weight: 800;
    font-size: 1.3rem;
    padding: 60px;
}

@media (max-width: 900px) {
    .counters {
        display: none;
    }
    .search input {
        width: 140px;
    }
    .tbl {
        font-size: 0.92rem;
    }
}
</style>
