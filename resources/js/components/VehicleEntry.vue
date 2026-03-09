<template>
    <div class="page-root">
        <div class="bg-grid"></div>
        <div class="page-wrap">
            <!-- ── Top Bar ──────────────────────────────────── -->
            <header class="top-bar">
                <div class="top-bar__left">
                    <a href="/dashboard" class="back-btn">← Dashboard</a>
                    <div class="page-title-group">
                        <div class="title-icon">🚗</div>
                        <div>
                            <h1 class="page-title">Vehicle Entry</h1>
                            <p class="page-sub">
                                Gate monitoring — in &amp; out tracking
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
                        <span
                            class="stat-dot"
                            :class="wsConnected ? '' : 'dot-red'"
                        ></span>
                        <span>{{ wsConnected ? "LIVE" : "CONNECTING…" }}</span>
                    </div>
                </div>
            </header>

            <!-- ── Tabs ─────────────────────────────────────── -->
            <div class="tabs">
                <button
                    class="tab-btn"
                    :class="{ active: activeTab === 'vehicles' }"
                    @click="activeTab = 'vehicles'"
                >
                    🚘 Vehicles
                    <span class="tab-count">{{ vehicles.length }}</span>
                </button>
                <button
                    class="tab-btn"
                    :class="{ active: activeTab === 'gate' }"
                    @click="activeTab = 'gate'"
                >
                    🚦 Gate Monitor
                    <span
                        class="tab-count"
                        :class="insideVehicles.length ? 'count-green' : ''"
                    >
                        {{ insideVehicles.length }} inside
                    </span>
                </button>
                <button
                    class="tab-btn"
                    :class="{ active: activeTab === 'logs' }"
                    @click="
                        activeTab = 'logs';
                        loadHistory();
                    "
                >
                    📋 Log History
                </button>
            </div>

            <!-- ══════════════ TAB 1 — VEHICLE REGISTRY ══════════════ -->
            <div v-if="activeTab === 'vehicles'">
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="card-title">
                            {{
                                editingVehicle
                                    ? "✏️ Edit Vehicle"
                                    : "➕ Register Vehicle"
                            }}
                        </h2>
                    </div>
                    <div class="card-body">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label"
                                    >EPC Tag
                                    <span class="required">*</span></label
                                >
                                <input
                                    v-model="form.epc_tag"
                                    class="form-input"
                                    placeholder="e.g. E20040…"
                                    :class="{ error: formErrors.epc_tag }"
                                />
                                <span
                                    v-if="formErrors.epc_tag"
                                    class="form-error"
                                    >{{ formErrors.epc_tag }}</span
                                >
                            </div>
                            <div class="form-group">
                                <label class="form-label"
                                    >Plate Number
                                    <span class="required">*</span></label
                                >
                                <input
                                    v-model="form.plate_number"
                                    class="form-input"
                                    placeholder="e.g. ABC 1234"
                                    :class="{ error: formErrors.plate_number }"
                                    style="text-transform: uppercase"
                                />
                                <span
                                    v-if="formErrors.plate_number"
                                    class="form-error"
                                    >{{ formErrors.plate_number }}</span
                                >
                            </div>
                            <div class="form-group">
                                <label class="form-label">Vehicle Name</label>
                                <input
                                    v-model="form.vehicle_name"
                                    class="form-input"
                                    placeholder="e.g. Toyota Innova"
                                />
                            </div>
                            <div class="form-group">
                                <label class="form-label"
                                    >Vehicle Type
                                    <span class="required">*</span></label
                                >
                                <select
                                    v-model="form.vehicle_type"
                                    class="form-input"
                                    :class="{ error: formErrors.vehicle_type }"
                                >
                                    <option value="">— Select type —</option>
                                    <option
                                        v-for="t in vehicleTypes"
                                        :key="t"
                                        :value="t"
                                    >
                                        {{ t }}
                                    </option>
                                </select>
                                <span
                                    v-if="formErrors.vehicle_type"
                                    class="form-error"
                                    >{{ formErrors.vehicle_type }}</span
                                >
                            </div>
                        </div>
                        <div class="form-actions">
                            <button
                                v-if="editingVehicle"
                                @click="cancelEdit"
                                class="btn-secondary"
                            >
                                Cancel
                            </button>
                            <button
                                @click="saveVehicle"
                                class="btn-primary"
                                :disabled="saving"
                            >
                                {{
                                    saving
                                        ? "Saving…"
                                        : editingVehicle
                                          ? "💾 Update"
                                          : "➕ Register"
                                }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header flex-between">
                        <h2 class="card-title">🚘 Registered Vehicles</h2>
                        <input
                            v-model="search"
                            class="search-input"
                            placeholder="Search plate, name, type…"
                        />
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>EPC Tag</th>
                                    <th>Plate</th>
                                    <th>Vehicle Name</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="filteredVehicles.length === 0">
                                    <td colspan="6" class="empty-cell">
                                        No vehicles registered yet.
                                    </td>
                                </tr>
                                <tr
                                    v-for="v in filteredVehicles"
                                    :key="v.id"
                                    class="data-row"
                                >
                                    <td>
                                        <code class="epc-code">{{
                                            v.epc_tag
                                        }}</code>
                                    </td>
                                    <td>
                                        <span class="plate-badge">{{
                                            v.plate_number
                                        }}</span>
                                    </td>
                                    <td class="item-name">
                                        {{ v.vehicle_name || "—" }}
                                    </td>
                                    <td>
                                        <span class="type-badge">{{
                                            v.vehicle_type
                                        }}</span>
                                    </td>
                                    <td>
                                        <span
                                            class="status-badge"
                                            :class="
                                                v.is_inside
                                                    ? 'status-in'
                                                    : 'status-out'
                                            "
                                        >
                                            {{
                                                v.is_inside
                                                    ? "🟢 INSIDE"
                                                    : "🔴 OUTSIDE"
                                            }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            <button
                                                @click="editVehicle(v)"
                                                class="btn-edit"
                                            >
                                                ✏️ Edit
                                            </button>
                                            <button
                                                @click="deleteVehicle(v.id)"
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

            <!-- ══════════════ TAB 2 — GATE MONITOR ══════════════ -->
            <div v-if="activeTab === 'gate'">
                <div class="gate-stats">
                    <div class="gstat gstat--blue">
                        <span class="gstat-num">{{ todayEntries }}</span
                        ><span class="gstat-lbl">Entries Today</span>
                    </div>
                    <div class="gstat gstat--red">
                        <span class="gstat-num">{{ todayExits }}</span
                        ><span class="gstat-lbl">Exits Today</span>
                    </div>
                    <div class="gstat gstat--green">
                        <span class="gstat-num">{{
                            insideVehicles.length
                        }}</span
                        ><span class="gstat-lbl">Currently Inside</span>
                    </div>
                    <div class="gstat gstat--purple">
                        <span class="gstat-num">{{
                            todayEntries + todayExits
                        }}</span
                        ><span class="gstat-lbl">Total Events Today</span>
                    </div>
                </div>

                <div class="gate-grid">
                    <!-- Last Event Card -->
                    <div class="gate-event-card" :class="lastEventClass">
                        <div class="gate-card-label">LAST EVENT</div>
                        <div v-if="!lastEvent" class="gate-idle">
                            <div class="scanner-anim">
                                <span class="scanner-ring"></span>
                                <span class="scanner-ring r2"></span>
                                <span class="scanner-dot">🚗</span>
                            </div>
                            <p class="gate-idle-text">Gate is active</p>
                            <p class="gate-idle-sub">Waiting for vehicle…</p>
                        </div>
                        <div
                            v-else
                            class="gate-hit"
                            :class="
                                lastEvent.direction === 'in'
                                    ? 'gate-hit--in'
                                    : 'gate-hit--out'
                            "
                        >
                            <div class="gate-hit-dir">
                                <span class="dir-arrow">{{
                                    lastEvent.direction === "in" ? "▼" : "▲"
                                }}</span>
                                <span class="dir-word">{{
                                    lastEvent.direction === "in"
                                        ? "ENTRY"
                                        : "EXIT"
                                }}</span>
                            </div>
                            <div class="gate-hit-plate">
                                {{ lastEvent.vehicle?.plate_number }}
                            </div>
                            <div class="gate-hit-name">
                                {{
                                    lastEvent.vehicle?.vehicle_name ||
                                    lastEvent.vehicle?.vehicle_type
                                }}
                            </div>
                            <span class="type-badge" style="margin-top: 6px">{{
                                lastEvent.vehicle?.vehicle_type
                            }}</span>
                            <div
                                v-if="
                                    lastEvent.direction === 'out' &&
                                    lastEvent.duration
                                "
                                class="gate-hit-duration"
                            >
                                ⏱ {{ lastEvent.duration }}
                            </div>
                            <div class="gate-hit-time">
                                {{ formatTime(lastEvent.logged_at) }}
                            </div>
                        </div>
                    </div>

                    <!-- Currently Inside Card -->
                    <div class="inside-card">
                        <div class="inside-card-header">
                            <span>🅿️ Currently Inside</span>
                            <span class="inside-count-badge">{{
                                insideVehicles.length
                            }}</span>
                        </div>
                        <div
                            v-if="insideVehicles.length === 0"
                            class="inside-empty"
                        >
                            No vehicles inside
                        </div>
                        <div
                            v-for="iv in insideVehicles"
                            :key="iv.log_id"
                            class="inside-row"
                        >
                            <div class="inside-row-left">
                                <span class="plate-badge plate-badge--sm">{{
                                    iv.vehicle?.plate_number
                                }}</span>
                                <div class="inside-row-info">
                                    <span class="inside-row-name">{{
                                        iv.vehicle?.vehicle_name ||
                                        iv.vehicle?.vehicle_type
                                    }}</span>
                                    <span class="inside-row-type">{{
                                        iv.vehicle?.vehicle_type
                                    }}</span>
                                </div>
                            </div>
                            <span class="inside-elapsed"
                                >⏱ {{ iv.elapsed }}</span
                            >
                        </div>
                    </div>

                    <!-- Live Gate Log -->
                    <div class="gate-log-card">
                        <div class="gate-log-header">
                            <span>📋 Live Gate Log</span>
                            <span class="live-badge"
                                ><span class="stat-dot"></span> LIVE</span
                            >
                        </div>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Dir</th>
                                        <th>Plate</th>
                                        <th>Vehicle</th>
                                        <th>Type</th>
                                        <th>Time</th>
                                        <th>Duration</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="liveLog.length === 0">
                                        <td colspan="7" class="empty-cell">
                                            No events yet…
                                        </td>
                                    </tr>
                                    <tr
                                        v-for="(entry, i) in liveLog"
                                        :key="entry.id"
                                        class="data-row"
                                        :class="{ 'row-new': entry.isNew }"
                                    >
                                        <td class="col-no">{{ i + 1 }}</td>
                                        <td>
                                            <span
                                                class="dir-badge"
                                                :class="
                                                    entry.direction === 'in'
                                                        ? 'dir-in'
                                                        : 'dir-out'
                                                "
                                            >
                                                {{
                                                    entry.direction === "in"
                                                        ? "▼ IN"
                                                        : "▲ OUT"
                                                }}
                                            </span>
                                        </td>
                                        <td>
                                            <span
                                                class="plate-badge plate-badge--sm"
                                                >{{
                                                    entry.vehicle?.plate_number
                                                }}</span
                                            >
                                        </td>
                                        <td class="item-name">
                                            {{
                                                entry.vehicle?.vehicle_name ||
                                                "—"
                                            }}
                                        </td>
                                        <td>
                                            <span class="type-badge">{{
                                                entry.vehicle?.vehicle_type
                                            }}</span>
                                        </td>
                                        <td>
                                            <span class="timestamp">{{
                                                formatTime(entry.logged_at)
                                            }}</span>
                                        </td>
                                        <td>
                                            <span
                                                v-if="entry.duration"
                                                class="duration-tag"
                                                >⏱ {{ entry.duration }}</span
                                            >
                                            <span
                                                v-else-if="
                                                    entry.direction === 'in'
                                                "
                                                class="still-inside"
                                                >still inside</span
                                            >
                                            <span v-else class="text-muted"
                                                >—</span
                                            >
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ══════════════ TAB 3 — LOG HISTORY ══════════════ -->
            <div v-if="activeTab === 'logs'">
                <div class="card">
                    <div class="card-header flex-between">
                        <h2 class="card-title">📋 Full Log History</h2>
                        <div class="log-filters">
                            <input
                                v-model="logSearch"
                                class="search-input"
                                placeholder="Search plate…"
                            />
                            <input
                                v-model="logDate"
                                type="date"
                                class="form-input date-input"
                                @change="loadHistory"
                            />
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Dir</th>
                                    <th>Plate</th>
                                    <th>Vehicle</th>
                                    <th>Type</th>
                                    <th>Antenna</th>
                                    <th>Time</th>
                                    <th>Duration</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="filteredHistory.length === 0">
                                    <td colspan="8" class="empty-cell">
                                        No records found.
                                    </td>
                                </tr>
                                <tr
                                    v-for="(log, i) in filteredHistory"
                                    :key="log.id"
                                    class="data-row"
                                >
                                    <td class="col-no">{{ i + 1 }}</td>
                                    <td>
                                        <span
                                            class="dir-badge"
                                            :class="
                                                log.direction === 'in'
                                                    ? 'dir-in'
                                                    : 'dir-out'
                                            "
                                        >
                                            {{
                                                log.direction === "in"
                                                    ? "▼ IN"
                                                    : "▲ OUT"
                                            }}
                                        </span>
                                    </td>
                                    <td>
                                        <span
                                            class="plate-badge plate-badge--sm"
                                            >{{
                                                log.vehicle?.plate_number
                                            }}</span
                                        >
                                    </td>
                                    <td class="item-name">
                                        {{ log.vehicle?.vehicle_name || "—" }}
                                    </td>
                                    <td>
                                        <span class="type-badge">{{
                                            log.vehicle?.vehicle_type
                                        }}</span>
                                    </td>
                                    <td>
                                        <span class="ant-badge">{{
                                            log.antenna_no ?? "?"
                                        }}</span>
                                    </td>
                                    <td>
                                        <span class="timestamp">{{
                                            formatTime(log.logged_at)
                                        }}</span>
                                    </td>
                                    <td>
                                        <span
                                            v-if="log.duration"
                                            class="duration-tag"
                                            >⏱ {{ log.duration }}</span
                                        >
                                        <span
                                            v-else-if="log.direction === 'in'"
                                            class="still-inside"
                                            >still inside</span
                                        >
                                        <span v-else>—</span>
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
function playBeep(direction) {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        if (direction === "in") {
            osc.frequency.setValueAtTime(660, ctx.currentTime);
            osc.frequency.setValueAtTime(880, ctx.currentTime + 0.12);
        } else {
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.setValueAtTime(550, ctx.currentTime + 0.12);
        }
        gain.gain.setValueAtTime(0.3, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.35);
    } catch (e) {}
}

export default {
    name: "VehicleEntry",
    data() {
        return {
            activeTab: "vehicles",
            vehicles: [],
            vehicleTypes: ["Car", "Truck", "Motorcycle", "Van", "Bus", "Other"],
            search: "",
            form: {
                epc_tag: "",
                plate_number: "",
                vehicle_name: "",
                vehicle_type: "",
            },
            formErrors: {},
            editingVehicle: null,
            saving: false,

            // Gate monitor
            liveLog: [],
            lastEvent: null,
            lastEventClass: "",
            insideVehicles: [],
            todayEntries: 0,
            todayExits: 0,

            // History
            history: [],
            logSearch: "",
            logDate: "",

            // WebSocket
            wsConnected: false,
            ws: null,
            wsReconnectTimer: null,

            // Intervals
            insideInterval: null,
            clockInterval: null,
            localTime: "",
            localDate: "",
        };
    },

    computed: {
        filteredVehicles() {
            if (!this.search) return this.vehicles;
            const q = this.search.toLowerCase();
            return this.vehicles.filter(
                (v) =>
                    v.plate_number.toLowerCase().includes(q) ||
                    (v.vehicle_name || "").toLowerCase().includes(q) ||
                    v.vehicle_type.toLowerCase().includes(q) ||
                    v.epc_tag.toLowerCase().includes(q),
            );
        },
        filteredHistory() {
            if (!this.logSearch) return this.history;
            const q = this.logSearch.toLowerCase();
            return this.history.filter(
                (l) =>
                    (l.vehicle?.plate_number || "").toLowerCase().includes(q) ||
                    (l.vehicle?.vehicle_name || "").toLowerCase().includes(q),
            );
        },
    },

    mounted() {
        this.tickClock();
        this.clockInterval = setInterval(this.tickClock, 1000);
        this.loadVehicles();
        this.loadInsideVehicles();
        this.loadTodayStats();
        this.loadInitialLog();
        this.connectWebSocket();
        // Keep elapsed times fresh
        this.insideInterval = setInterval(this.loadInsideVehicles, 15000);
    },

    beforeUnmount() {
        clearInterval(this.clockInterval);
        clearInterval(this.insideInterval);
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
        formatTime(ts) {
            if (!ts) return "—";
            const d = new Date(ts);
            return (
                d.toLocaleDateString("en-US", {
                    month: "2-digit",
                    day: "2-digit",
                    year: "numeric",
                }) +
                " " +
                d.toLocaleTimeString("en-US", {
                    hour: "2-digit",
                    minute: "2-digit",
                    second: "2-digit",
                    hour12: true,
                })
            );
        },

        connectWebSocket() {
            const wsUrl = `ws://${window.location.hostname}:${window.WS_PORT || 8888}`;
            this.ws = new WebSocket(wsUrl);

            this.ws.onopen = () => {
                this.wsConnected = true;
                clearTimeout(this.wsReconnectTimer);
                this.ws.send(
                    JSON.stringify({ type: "subscribe", channel: "vehicle" }),
                );
                console.log(
                    "[VehicleEntry] WebSocket connected, subscribed to 'vehicle'",
                );
            };

            this.ws.onmessage = (event) => {
                try {
                    const msg = JSON.parse(event.data);
                    // Node.js sends vehicle_event after calling Laravel /api/vehicle-logs/process
                    if (msg.type === "vehicle_event" && msg.event) {
                        this.handleVehicleEvent(msg.event);
                    }
                } catch (e) {
                    console.error("[VehicleEntry] WS message error:", e);
                }
            };

            this.ws.onclose = () => {
                this.wsConnected = false;
                console.warn(
                    "[VehicleEntry] WebSocket closed, reconnecting in 3s…",
                );
                this.wsReconnectTimer = setTimeout(
                    () => this.connectWebSocket(),
                    3000,
                );
            };

            this.ws.onerror = () => this.ws.close();
        },

        /**
         * Called when Node.js broadcasts a vehicle_event.
         * msg.event is the response from Laravel /api/vehicle-logs/process
         */
        handleVehicleEvent(event) {
            if (!event.log) return;

            const entry = { ...event.log, isNew: true };

            this.liveLog.unshift(entry);
            this.lastEvent = entry;
            this.lastEventClass =
                entry.direction === "in" ? "panel--in" : "panel--out";

            playBeep(entry.direction);

            if (entry.direction === "in") this.todayEntries++;
            else this.todayExits++;

            // Refresh inside list after any gate event
            this.loadInsideVehicles();
            this.loadVehicles();

            setTimeout(() => {
                entry.isNew = false;
            }, 1500);
        },

        async loadInitialLog() {
            try {
                const res = await axios.get("/api/vehicle-logs", {
                    params: { limit: 50 },
                });
                const rows = res.data;
                if (rows.length > 0) {
                    this.liveLog = rows;
                    this.lastEvent = rows[0];
                    this.lastEventClass =
                        rows[0].direction === "in" ? "panel--in" : "panel--out";
                }
            } catch (e) {
                console.error("loadInitialLog:", e);
            }
        },

        async loadTodayStats() {
            try {
                const today = new Date().toISOString().split("T")[0];
                const res = await axios.get("/api/vehicle-logs", {
                    params: { date: today, limit: 500 },
                });
                this.todayEntries = res.data.filter(
                    (l) => l.direction === "in",
                ).length;
                this.todayExits = res.data.filter(
                    (l) => l.direction === "out",
                ).length;
            } catch (e) {}
        },

        async loadInsideVehicles() {
            try {
                const res = await axios.get("/api/vehicle-logs/inside");
                this.insideVehicles = res.data;
            } catch (e) {
                console.error(e);
            }
        },

        async loadHistory() {
            try {
                const params = { limit: 500 };
                if (this.logDate) params.date = this.logDate;
                const res = await axios.get("/api/vehicle-logs", { params });
                this.history = res.data;
            } catch (e) {
                console.error(e);
            }
        },

        async loadVehicles() {
            try {
                const res = await axios.get("/api/vehicles");
                this.vehicles = res.data;
            } catch (e) {
                console.error(e);
            }
        },

        async saveVehicle() {
            this.formErrors = {};
            this.saving = true;
            try {
                const payload = {
                    ...this.form,
                    plate_number: this.form.plate_number.toUpperCase(),
                };
                const res = this.editingVehicle
                    ? await axios.put(
                          `/api/vehicles/${this.editingVehicle.id}`,
                          payload,
                      )
                    : await axios.post("/api/vehicles", payload);
                if (["created", "updated"].includes(res.data.status)) {
                    this.resetForm();
                    await this.loadVehicles();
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

        editVehicle(v) {
            this.editingVehicle = v;
            this.form = {
                epc_tag: v.epc_tag,
                plate_number: v.plate_number,
                vehicle_name: v.vehicle_name || "",
                vehicle_type: v.vehicle_type,
            };
            window.scrollTo({ top: 0, behavior: "smooth" });
        },
        cancelEdit() {
            this.editingVehicle = null;
            this.resetForm();
        },
        resetForm() {
            this.editingVehicle = null;
            this.form = {
                epc_tag: "",
                plate_number: "",
                vehicle_name: "",
                vehicle_type: "",
            };
            this.formErrors = {};
        },

        async deleteVehicle(id) {
            if (
                !confirm(
                    "Delete this vehicle? All its logs will also be removed.",
                )
            )
                return;
            try {
                await axios.delete(`/api/vehicles/${id}`);
                await this.loadVehicles();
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
    max-width: 1400px;
    margin: 0 auto;
    padding: 36px 24px 48px;
}
.mb-4 {
    margin-bottom: 20px;
}
.text-muted {
    color: #94a3b8;
    font-size: 0.78rem;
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
    display: inline-block;
    flex-shrink: 0;
}
.dot-red {
    background: #ef4444 !important;
}
.live-badge {
    display: flex;
    align-items: center;
    gap: 6px;
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
    font-weight: 700;
    color: #16a34a;
    letter-spacing: 0.1em;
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
    flex-wrap: wrap;
}
.tab-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 12px;
    border: 1.5px solid #e2eaf5;
    background: #fff;
    font-size: 0.875rem;
    font-weight: 600;
    color: #64748b;
    cursor: pointer;
    transition: all 0.18s;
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
.date-input {
    width: auto;
}
.search-input {
    padding: 7px 14px;
    border: 1.5px solid #e2eaf5;
    border-radius: 100px;
    font-size: 0.8rem;
    color: #0f172a;
    background: #fff;
    outline: none;
    width: 220px;
    transition: border-color 0.15s;
}
.search-input:focus {
    border-color: #7dd3fc;
}
.log-filters {
    display: flex;
    gap: 8px;
    align-items: center;
}

.table-wrap {
    overflow-x: auto;
    max-height: 500px;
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
    padding: 12px 16px;
    text-align: left;
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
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
    animation: flashRow 1.5s ease-out forwards;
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
    font-size: 0.75rem;
}
.item-name {
    font-weight: 500;
    color: #1e293b;
}
.empty-cell {
    padding: 52px 24px;
    text-align: center;
    color: #94a3b8;
    font-size: 0.875rem;
}
.timestamp {
    font-family: "DM Mono", monospace;
    font-size: 0.75rem;
    color: #475569;
    white-space: nowrap;
}
.epc-code {
    font-family: "DM Mono", monospace;
    font-size: 0.78rem;
    background: #f1f5f9;
    color: #0f172a;
    padding: 3px 8px;
    border-radius: 6px;
}
.plate-badge {
    background: #0f172a;
    color: #f1f5f9;
    font-family: "DM Mono", monospace;
    font-size: 0.82rem;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 6px;
    letter-spacing: 0.08em;
    white-space: nowrap;
    display: inline-block;
}
.plate-badge--sm {
    font-size: 0.72rem;
    padding: 2px 9px;
}
.type-badge {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-size: 0.72rem;
    padding: 2px 10px;
    border-radius: 100px;
    white-space: nowrap;
    display: inline-block;
}
.ant-badge {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    padding: 2px 10px;
    border-radius: 100px;
}
.status-badge {
    font-size: 0.72rem;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 100px;
}
.status-in {
    background: #dcfce7;
    color: #15803d;
}
.status-out {
    background: #fee2e2;
    color: #b91c1c;
}
.dir-badge {
    font-family: "DM Mono", monospace;
    font-size: 0.7rem;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
}
.dir-in {
    background: #dcfce7;
    color: #15803d;
}
.dir-out {
    background: #fee2e2;
    color: #b91c1c;
}
.duration-tag {
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    color: #7c3aed;
    background: #ede9fe;
    padding: 2px 8px;
    border-radius: 100px;
    white-space: nowrap;
}
.still-inside {
    font-size: 0.72rem;
    color: #16a34a;
    font-style: italic;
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
    transition: background 0.15s;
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

.gate-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
    margin-bottom: 20px;
}
.gstat {
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 16px;
    padding: 20px 22px;
    display: flex;
    flex-direction: column;
    gap: 4px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
}
.gstat-num {
    font-family: "Syne", sans-serif;
    font-size: 2.2rem;
    font-weight: 800;
    line-height: 1;
}
.gstat-lbl {
    font-size: 0.72rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.06em;
}
.gstat--blue {
    border-top: 3px solid #0ea5e9;
}
.gstat--blue .gstat-num {
    color: #0284c7;
}
.gstat--blue .gstat-lbl {
    color: #7dd3fc;
}
.gstat--red {
    border-top: 3px solid #ef4444;
}
.gstat--red .gstat-num {
    color: #dc2626;
}
.gstat--red .gstat-lbl {
    color: #fca5a5;
}
.gstat--green {
    border-top: 3px solid #22c55e;
}
.gstat--green .gstat-num {
    color: #16a34a;
}
.gstat--green .gstat-lbl {
    color: #86efac;
}
.gstat--purple {
    border-top: 3px solid #8b5cf6;
}
.gstat--purple .gstat-num {
    color: #7c3aed;
}
.gstat--purple .gstat-lbl {
    color: #c4b5fd;
}

.gate-grid {
    display: grid;
    grid-template-columns: 260px 260px 1fr;
    gap: 16px;
    align-items: start;
}
.gate-event-card {
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 20px;
    min-height: 310px;
    display: flex;
    flex-direction: column;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    transition:
        border-color 0.4s,
        box-shadow 0.4s;
}
.gate-event-card.panel--in {
    border-color: #86efac;
    box-shadow: 0 4px 28px rgba(34, 197, 94, 0.2);
}
.gate-event-card.panel--out {
    border-color: #fca5a5;
    box-shadow: 0 4px 28px rgba(239, 68, 68, 0.18);
}
.gate-card-label {
    padding: 12px 18px;
    background: #fafbff;
    border-bottom: 1px solid #f1f5f9;
    font-family: "DM Mono", monospace;
    font-size: 0.6rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    color: #94a3b8;
    text-transform: uppercase;
}
.gate-idle {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 32px 20px;
    text-align: center;
}
.gate-idle-text {
    margin: 10px 0 4px;
    font-size: 0.875rem;
    color: #64748b;
}
.gate-idle-sub {
    font-size: 0.72rem;
    color: #cbd5e1;
    margin: 0;
}
.scanner-anim {
    position: relative;
    width: 64px;
    height: 64px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.scanner-dot {
    position: relative;
    z-index: 2;
    font-size: 1.6rem;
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
.gate-hit {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 24px 16px;
    text-align: center;
    animation: popIn 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
    gap: 5px;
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
.gate-hit-dir {
    display: flex;
    align-items: center;
    gap: 8px;
}
.dir-arrow {
    font-size: 1.4rem;
}
.dir-word {
    font-family: "DM Mono", monospace;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.2em;
}
.gate-hit--in .dir-arrow,
.gate-hit--in .dir-word {
    color: #16a34a;
}
.gate-hit--out .dir-arrow,
.gate-hit--out .dir-word {
    color: #dc2626;
}
.gate-hit-plate {
    font-family: "DM Mono", monospace;
    font-size: 1.6rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: 0.1em;
}
.gate-hit-name {
    font-size: 0.82rem;
    color: #64748b;
}
.gate-hit-duration {
    font-family: "DM Mono", monospace;
    font-size: 0.82rem;
    color: #7c3aed;
    background: #ede9fe;
    padding: 3px 12px;
    border-radius: 100px;
}
.gate-hit-time {
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
    color: #94a3b8;
}

.inside-card {
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
}
.inside-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 18px;
    background: #fafbff;
    border-bottom: 1px solid #f1f5f9;
    font-family: "Syne", sans-serif;
    font-size: 0.875rem;
    font-weight: 700;
    color: #0f172a;
}
.inside-count-badge {
    background: #dcfce7;
    color: #15803d;
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    font-weight: 700;
    padding: 2px 10px;
    border-radius: 100px;
}
.inside-empty {
    padding: 28px 18px;
    text-align: center;
    font-size: 0.78rem;
    color: #94a3b8;
    font-style: italic;
}
.inside-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 18px;
    border-bottom: 1px solid #f8fafc;
}
.inside-row:last-child {
    border-bottom: none;
}
.inside-row-left {
    display: flex;
    align-items: center;
    gap: 10px;
}
.inside-row-info {
    display: flex;
    flex-direction: column;
}
.inside-row-name {
    font-size: 0.78rem;
    font-weight: 600;
    color: #1e293b;
}
.inside-row-type {
    font-size: 0.68rem;
    color: #94a3b8;
}
.inside-elapsed {
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    color: #7c3aed;
    background: #ede9fe;
    padding: 2px 8px;
    border-radius: 100px;
    white-space: nowrap;
}
.gate-log-card {
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
}
.gate-log-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 18px;
    background: #fafbff;
    border-bottom: 1px solid #f1f5f9;
    font-family: "Syne", sans-serif;
    font-size: 0.875rem;
    font-weight: 700;
    color: #0f172a;
}

@media (max-width: 1024px) {
    .gate-grid {
        grid-template-columns: 1fr 1fr;
    }
    .gate-log-card {
        grid-column: 1 / -1;
    }
}
@media (max-width: 768px) {
    .gate-grid {
        grid-template-columns: 1fr;
    }
    .gate-stats {
        grid-template-columns: repeat(2, 1fr);
    }
    .live-clock {
        display: none;
    }
    .form-grid {
        grid-template-columns: 1fr;
    }
}
</style>
