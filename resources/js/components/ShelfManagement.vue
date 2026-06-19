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
                            <h1 class="page-title">Shelf Management</h1>
                            <p class="page-sub">
                                Inventory visibility — know where every tagged
                                item is at all times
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

            <!-- Mode Toggle -->
            <div class="mode-toggle-wrap">
                <div class="mode-toggle">
                    <button
                        class="mode-btn"
                        :class="{ active: mode === 'rfid' }"
                        @click="mode = 'rfid'"
                    >
                        📡 RFID Mode
                        <span class="mode-sub"
                            >Antenna-driven zone tracking</span
                        >
                    </button>
                    <button
                        class="mode-btn"
                        :class="{ active: mode === 'inventory' }"
                        @click="mode = 'inventory'"
                    >
                        📋 Inventory Mode
                        <span class="mode-sub">Manual location assignment</span>
                    </button>
                    <button
                        class="mode-btn"
                        :class="{ active: mode === 'setup' }"
                        @click="mode = 'setup'"
                    >
                        ⚙️ Zone Setup
                        <span class="mode-sub">Manage zones & locations</span>
                    </button>
                </div>
            </div>

            <!-- ═══════════════════════════════════════════════ -->
            <!-- RFID MODE                                       -->
            <!-- ═══════════════════════════════════════════════ -->
            <template v-if="mode === 'rfid'">
                <div class="poc-banner">
                    <div class="poc-icon">📡</div>
                    <div class="poc-body">
                        <strong>RFID Mode — Antenna Zone Tracking</strong>
                        Tags are placed into zones automatically based on which
                        antenna detected them. Each antenna is mapped to a zone
                        in <strong>Zone Setup</strong>. Click
                        <strong>Sync from Reader</strong> to pull the latest
                        reads from your RFID antenna. In production this updates
                        continuously in real time.
                    </div>
                </div>

                <!-- Zone Cards -->
                <div class="zone-grid">
                    <div
                        v-for="zone in zones"
                        :key="zone.id"
                        class="zone-card"
                        :style="{
                            borderTopColor: zone.color,
                            boxShadow:
                                filterZoneId === zone.id
                                    ? '0 0 0 2px ' + zone.color
                                    : '',
                        }"
                        @click="
                            filterZoneId =
                                filterZoneId === zone.id ? null : zone.id
                        "
                    >
                        <div class="zone-card__icon">{{ zone.icon }}</div>
                        <div class="zone-card__count">{{ zone.count }}</div>
                        <div class="zone-card__label">{{ zone.name }}</div>
                        <div class="zone-card__sub">
                            <span v-if="zone.antenna_no" class="antenna-chip"
                                >Ant. {{ zone.antenna_no }}</span
                            >
                            <span v-else class="antenna-chip antenna-chip--none"
                                >No antenna</span
                            >
                        </div>
                    </div>
                    <div
                        class="zone-card zone-card--stale"
                        :style="
                            filterStale ? 'box-shadow: 0 0 0 2px #ef4444' : ''
                        "
                        @click="
                            filterStale = !filterStale;
                            filterZoneId = null;
                        "
                    >
                        <div class="zone-card__icon">⚠️</div>
                        <div class="zone-card__count">{{ staleCount }}</div>
                        <div class="zone-card__label">Stale / Unknown</div>
                        <div class="zone-card__sub">not seen 24h+</div>
                    </div>
                    <div
                        class="zone-card zone-card--unplaced"
                        :style="
                            filterUnplaced
                                ? 'box-shadow: 0 0 0 2px #94a3b8'
                                : ''
                        "
                        @click="
                            filterUnplaced = !filterUnplaced;
                            filterZoneId = null;
                        "
                    >
                        <div class="zone-card__icon">❓</div>
                        <div class="zone-card__count">{{ unplacedCount }}</div>
                        <div class="zone-card__label">Unplaced</div>
                        <div class="zone-card__sub">no zone assigned</div>
                    </div>
                </div>

                <!-- Controls -->
                <div class="card mb-4">
                    <div class="card-body controls-row">
                        <div class="controls-left">
                            <input
                                v-model="search"
                                class="search-input"
                                placeholder="Search EPC, SKU, item name…"
                            />
                            <select
                                v-model="filterZoneId"
                                class="filter-select"
                                @change="
                                    filterStale = false;
                                    filterUnplaced = false;
                                "
                            >
                                <option :value="null">All Zones</option>
                                <option
                                    v-for="z in zones"
                                    :key="z.id"
                                    :value="z.id"
                                >
                                    {{ z.icon }} {{ z.name }}
                                </option>
                            </select>
                        </div>
                        <div class="controls-right">
                            <div v-if="selected.length" class="bulk-bar">
                                <span class="bulk-count"
                                    >{{ selected.length }} selected</span
                                >
                                <select
                                    v-model="bulkZoneId"
                                    class="filter-select"
                                >
                                    <option :value="null">Move to zone…</option>
                                    <option
                                        v-for="z in zones"
                                        :key="z.id"
                                        :value="z.id"
                                    >
                                        {{ z.icon }} {{ z.name }}
                                    </option>
                                </select>
                                <button
                                    class="btn-assign"
                                    :disabled="!bulkZoneId || assigning"
                                    @click="assignBulk"
                                >
                                    {{ assigning ? "Moving…" : "📍 Assign" }}
                                </button>
                                <button
                                    class="btn-clear"
                                    @click="clearSelection"
                                >
                                    ✕
                                </button>
                            </div>
                            <button
                                class="btn-sync"
                                :disabled="syncing"
                                @click="syncFromReader"
                            >
                                <span :class="syncing ? 'spin-inline' : ''">{{
                                    syncing ? "⏳" : "📡"
                                }}</span>
                                {{ syncing ? "Syncing…" : "Sync from Reader" }}
                            </button>
                            <button
                                class="btn-refresh"
                                @click="load"
                                :disabled="loading"
                            >
                                🔄
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sync Toast -->
                <div
                    v-if="syncResult"
                    class="sync-toast"
                    :class="
                        syncResult.status === 'ok' ? 'toast-ok' : 'toast-err'
                    "
                >
                    <span v-if="syncResult.status === 'ok'"
                        >✅ {{ syncResult.message }}
                        <span v-if="syncResult.unknown_epcs"
                            >{{ syncResult.unknown_epcs }} unregistered EPC(s)
                            ignored.</span
                        ></span
                    >
                    <span v-else>❌ {{ syncResult.message }}</span>
                    <button class="toast-close" @click="syncResult = null">
                        ✕
                    </button>
                </div>

                <!-- RFID Tag Table -->
                <div class="card">
                    <div class="card-header flex-between">
                        <h2 class="card-title">
                            📋 Tag Inventory
                            <span class="item-count"
                                >({{ rfidFiltered.length }})</span
                            >
                        </h2>
                        <span class="select-hint" v-if="!selected.length"
                            >Click rows to select for bulk zone assignment</span
                        >
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width: 36px">
                                        <input
                                            type="checkbox"
                                            @change="toggleAll"
                                            :checked="allSelected"
                                        />
                                    </th>
                                    <th>Item</th>
                                    <th>SKU</th>
                                    <th>EPC Tag</th>
                                    <th>Zone</th>
                                    <th>Last Seen</th>
                                    <th>Antenna</th>
                                    <th>Source</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="loading">
                                    <td colspan="8" class="empty-cell">
                                        Loading…
                                    </td>
                                </tr>
                                <tr v-else-if="rfidFiltered.length === 0">
                                    <td colspan="8" class="empty-cell">
                                        No tags match your filter.
                                    </td>
                                </tr>
                                <tr
                                    v-for="tag in rfidFiltered"
                                    :key="tag.id"
                                    class="data-row"
                                    :class="{
                                        'row-selected': selected.includes(
                                            tag.epc_tag,
                                        ),
                                        'row-stale': tag.stale,
                                    }"
                                    @click="toggleSelect(tag.epc_tag)"
                                >
                                    <td @click.stop>
                                        <input
                                            type="checkbox"
                                            :value="tag.epc_tag"
                                            v-model="selected"
                                        />
                                    </td>
                                    <td class="item-name">
                                        <div>
                                            {{ tag.item?.item_name || "—" }}
                                        </div>
                                        <div
                                            v-if="tag.item?.brand"
                                            class="item-sub"
                                        >
                                            {{ tag.item.brand }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="sku-badge">{{
                                            tag.item?.sku || "—"
                                        }}</span>
                                    </td>
                                    <td>
                                        <span class="epc-badge">{{
                                            tag.epc_tag
                                        }}</span>
                                    </td>
                                    <td>
                                        <span
                                            v-if="tag.zone_name"
                                            class="zone-pill"
                                            :style="{
                                                background:
                                                    tag.zone_color + '18',
                                                color: tag.zone_color,
                                                border:
                                                    '1px solid ' +
                                                    tag.zone_color +
                                                    '44',
                                            }"
                                        >
                                            {{ tag.zone_icon }}
                                            {{ tag.zone_name }}
                                        </span>
                                        <span
                                            v-else
                                            class="zone-pill zone-pill--none"
                                            >❓ Unplaced</span
                                        >
                                        <span
                                            v-if="tag.stale"
                                            class="stale-flag"
                                            >⚠ stale</span
                                        >
                                    </td>
                                    <td class="time-cell">
                                        {{ tag.last_seen_at || "—" }}
                                    </td>
                                    <td>
                                        <span
                                            v-if="tag.antenna_no"
                                            class="antenna-chip"
                                            >Ant. {{ tag.antenna_no }}</span
                                        ><span v-else class="text-muted"
                                            >—</span
                                        >
                                    </td>
                                    <td>
                                        <span
                                            class="source-badge"
                                            :class="'source--' + tag.updated_by"
                                            >{{
                                                tag.updated_by === "rfid_scan"
                                                    ? "📡 RFID"
                                                    : "✏️ Manual"
                                            }}</span
                                        >
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>

            <!-- ═══════════════════════════════════════════════ -->
            <!-- INVENTORY MODE                                  -->
            <!-- ═══════════════════════════════════════════════ -->
            <template v-if="mode === 'inventory'">
                <div class="poc-banner poc-banner--blue">
                    <div class="poc-icon">📋</div>
                    <div class="poc-body">
                        <strong
                            >Inventory Mode — Manual Location Assignment</strong
                        >
                        Assign each tagged item to a specific
                        <strong>Zone → Location</strong>
                        (e.g. Sales Floor → Glass Display Case). Use this for
                        planogram management, cycle counts, and knowing exactly
                        where on the floor each item sits. No RFID reader
                        required.
                    </div>
                </div>

                <!-- Location Tree Summary -->
                <div class="location-tree-grid">
                    <div
                        v-for="zone in zones"
                        :key="zone.id"
                        class="location-zone-card"
                    >
                        <div
                            class="lz-header"
                            :style="{ borderLeftColor: zone.color }"
                        >
                            <span class="lz-icon">{{ zone.icon }}</span>
                            <span class="lz-name">{{ zone.name }}</span>
                            <span class="lz-count">{{ zone.count }} items</span>
                        </div>
                        <div class="lz-locations">
                            <div
                                v-for="loc in zone.locations"
                                :key="loc.id"
                                class="lz-loc-row"
                                @click="
                                    filterInventoryZone = zone.id;
                                    filterInventoryLocation = loc.id;
                                "
                            >
                                <span class="lz-loc-name">{{ loc.name }}</span>
                                <span class="lz-loc-count">{{
                                    loc.count
                                }}</span>
                            </div>
                            <div v-if="!zone.locations.length" class="lz-empty">
                                No locations set
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Inventory Controls -->
                <div class="card mb-4">
                    <div class="card-body controls-row">
                        <div class="controls-left">
                            <input
                                v-model="invSearch"
                                class="search-input"
                                placeholder="Search EPC, SKU, item…"
                            />
                            <select
                                v-model="filterInventoryZone"
                                class="filter-select"
                                @change="filterInventoryLocation = null"
                            >
                                <option :value="null">All Zones</option>
                                <option
                                    v-for="z in zones"
                                    :key="z.id"
                                    :value="z.id"
                                >
                                    {{ z.icon }} {{ z.name }}
                                </option>
                            </select>
                            <select
                                v-model="filterInventoryLocation"
                                class="filter-select"
                                :disabled="!filterInventoryZone"
                            >
                                <option :value="null">All Locations</option>
                                <option
                                    v-for="l in locationsForSelectedZone"
                                    :key="l.id"
                                    :value="l.id"
                                >
                                    {{ l.name }}
                                </option>
                            </select>
                        </div>
                        <div class="controls-right">
                            <div v-if="invSelected.length" class="bulk-bar">
                                <span class="bulk-count"
                                    >{{ invSelected.length }} selected</span
                                >
                                <select
                                    v-model="invBulkZoneId"
                                    class="filter-select"
                                    @change="invBulkLocationId = null"
                                >
                                    <option :value="null">Zone…</option>
                                    <option
                                        v-for="z in zones"
                                        :key="z.id"
                                        :value="z.id"
                                    >
                                        {{ z.icon }} {{ z.name }}
                                    </option>
                                </select>
                                <select
                                    v-model="invBulkLocationId"
                                    class="filter-select"
                                    :disabled="!invBulkZoneId"
                                >
                                    <option :value="null">Location…</option>
                                    <option
                                        v-for="l in locationsForBulkZone"
                                        :key="l.id"
                                        :value="l.id"
                                    >
                                        {{ l.name }}
                                    </option>
                                </select>
                                <button
                                    class="btn-assign"
                                    :disabled="!invBulkZoneId || assigning"
                                    @click="assignInventory"
                                >
                                    {{
                                        assigning
                                            ? "Assigning…"
                                            : "📍 Assign Location"
                                    }}
                                </button>
                                <button
                                    class="btn-clear"
                                    @click="invSelected = []"
                                >
                                    ✕
                                </button>
                            </div>
                            <button
                                class="btn-refresh"
                                @click="load"
                                :disabled="loading"
                            >
                                🔄
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Inventory Table -->
                <div class="card">
                    <div class="card-header flex-between">
                        <h2 class="card-title">
                            📦 Item Locations
                            <span class="item-count"
                                >({{ invFiltered.length }})</span
                            >
                        </h2>
                        <span class="select-hint" v-if="!invSelected.length"
                            >Select items to assign a location</span
                        >
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width: 36px">
                                        <input
                                            type="checkbox"
                                            @change="toggleAllInv"
                                            :checked="allInvSelected"
                                        />
                                    </th>
                                    <th>Item</th>
                                    <th>SKU</th>
                                    <th>EPC Tag</th>
                                    <th>Zone</th>
                                    <th>Location</th>
                                    <th>Last Updated</th>
                                    <th>Quick Assign</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="loading">
                                    <td colspan="8" class="empty-cell">
                                        Loading…
                                    </td>
                                </tr>
                                <tr v-else-if="invFiltered.length === 0">
                                    <td colspan="8" class="empty-cell">
                                        No items match your filter.
                                    </td>
                                </tr>
                                <tr
                                    v-for="tag in invFiltered"
                                    :key="tag.id"
                                    class="data-row"
                                    :class="{
                                        'row-selected': invSelected.includes(
                                            tag.epc_tag,
                                        ),
                                    }"
                                    @click="toggleInvSelect(tag.epc_tag)"
                                >
                                    <td @click.stop>
                                        <input
                                            type="checkbox"
                                            :value="tag.epc_tag"
                                            v-model="invSelected"
                                        />
                                    </td>
                                    <td class="item-name">
                                        <div>
                                            {{ tag.item?.item_name || "—" }}
                                        </div>
                                        <div
                                            v-if="tag.item?.brand"
                                            class="item-sub"
                                        >
                                            {{ tag.item.brand }} ·
                                            {{ tag.item.category }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="sku-badge">{{
                                            tag.item?.sku || "—"
                                        }}</span>
                                    </td>
                                    <td>
                                        <span class="epc-badge">{{
                                            tag.epc_tag
                                        }}</span>
                                    </td>
                                    <td>
                                        <span
                                            v-if="tag.zone_name"
                                            class="zone-pill"
                                            :style="{
                                                background:
                                                    tag.zone_color + '18',
                                                color: tag.zone_color,
                                                border:
                                                    '1px solid ' +
                                                    tag.zone_color +
                                                    '44',
                                            }"
                                        >
                                            {{ tag.zone_icon }}
                                            {{ tag.zone_name }}
                                        </span>
                                        <span
                                            v-else
                                            class="zone-pill zone-pill--none"
                                            >❓ Unassigned</span
                                        >
                                    </td>
                                    <td>
                                        <span
                                            v-if="tag.location_name"
                                            class="loc-badge"
                                            >📍 {{ tag.location_name }}</span
                                        >
                                        <span v-else class="text-muted">—</span>
                                    </td>
                                    <td class="time-cell">
                                        {{ tag.last_seen_at || "—" }}
                                    </td>
                                    <td @click.stop>
                                        <div class="quick-assign-row">
                                            <select
                                                class="quick-select"
                                                v-model="
                                                    quickZones[tag.epc_tag]
                                                "
                                                @change="
                                                    quickLocationReset(
                                                        tag.epc_tag,
                                                    )
                                                "
                                            >
                                                <option :value="null">
                                                    Zone…
                                                </option>
                                                <option
                                                    v-for="z in zones"
                                                    :key="z.id"
                                                    :value="z.id"
                                                >
                                                    {{ z.name }}
                                                </option>
                                            </select>
                                            <select
                                                class="quick-select"
                                                v-model="
                                                    quickLocations[tag.epc_tag]
                                                "
                                                :disabled="
                                                    !quickZones[tag.epc_tag]
                                                "
                                            >
                                                <option :value="null">
                                                    Loc…
                                                </option>
                                                <option
                                                    v-for="l in locationsForQuickZone(
                                                        tag.epc_tag,
                                                    )"
                                                    :key="l.id"
                                                    :value="l.id"
                                                >
                                                    {{ l.name }}
                                                </option>
                                            </select>
                                            <button
                                                class="btn-assign-sm"
                                                :disabled="
                                                    !quickZones[tag.epc_tag]
                                                "
                                                @click="
                                                    quickAssign(tag.epc_tag)
                                                "
                                            >
                                                ✓
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>

            <!-- ═══════════════════════════════════════════════ -->
            <!-- ZONE SETUP                                      -->
            <!-- ═══════════════════════════════════════════════ -->
            <template v-if="mode === 'setup'">
                <div class="poc-banner poc-banner--green">
                    <div class="poc-icon">⚙️</div>
                    <div class="poc-body">
                        <strong>Zone & Location Setup</strong>
                        Define your store's zones and the specific locations
                        within each zone. For RFID Mode, map each zone to an
                        antenna number so the reader can automatically place
                        tags into the correct zone when detected.
                    </div>
                </div>

                <!-- Add Zone -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="card-title">➕ Add Zone</h2>
                    </div>
                    <div class="card-body">
                        <div class="form-grid form-grid--5">
                            <div class="form-group">
                                <label class="form-label"
                                    >Zone Name
                                    <span class="required">*</span></label
                                >
                                <input
                                    v-model="newZone.name"
                                    class="form-input"
                                    placeholder="e.g. Sales Floor"
                                />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Icon</label>
                                <input
                                    v-model="newZone.icon"
                                    class="form-input"
                                    placeholder="🛍"
                                    maxlength="4"
                                />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Color</label>
                                <div class="color-row">
                                    <input
                                        type="color"
                                        v-model="newZone.color"
                                        class="color-picker"
                                    />
                                    <input
                                        v-model="newZone.color"
                                        class="form-input"
                                        placeholder="#6366f1"
                                    />
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Antenna No.</label>
                                <input
                                    v-model.number="newZone.antenna_no"
                                    type="number"
                                    class="form-input"
                                    placeholder="e.g. 1"
                                />
                                <span class="form-hint-small"
                                    >Maps RFID antenna to this zone</span
                                >
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <input
                                    v-model="newZone.description"
                                    class="form-input"
                                    placeholder="Optional"
                                />
                            </div>
                        </div>
                        <div class="form-actions">
                            <button
                                class="btn-primary"
                                @click="addZone"
                                :disabled="savingZone || !newZone.name"
                            >
                                {{ savingZone ? "Saving…" : "➕ Add Zone" }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Zone List with Locations -->
                <div v-for="zone in zones" :key="zone.id" class="card mb-4">
                    <div class="card-header setup-zone-header">
                        <div class="setup-zone-left">
                            <span
                                class="setup-zone-icon"
                                :style="{
                                    background: zone.color + '22',
                                    border: '1.5px solid ' + zone.color + '55',
                                }"
                                >{{ zone.icon }}</span
                            >
                            <div>
                                <div class="setup-zone-name">
                                    {{ zone.name }}
                                </div>
                                <div class="setup-zone-meta">
                                    <span
                                        v-if="zone.antenna_no"
                                        class="antenna-chip"
                                        >📡 Antenna {{ zone.antenna_no }}</span
                                    >
                                    <span class="setup-zone-count"
                                        >{{ zone.count }} tagged items</span
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="setup-zone-actions">
                            <button
                                class="btn-edit"
                                @click="startEditZone(zone)"
                            >
                                ✏️ Edit
                            </button>
                            <button
                                class="btn-delete"
                                @click="deleteZone(zone.id)"
                            >
                                🗑
                            </button>
                        </div>
                    </div>

                    <!-- Edit Zone Inline -->
                    <div
                        v-if="editingZone?.id === zone.id"
                        class="edit-zone-panel"
                    >
                        <div class="form-grid form-grid--5">
                            <div class="form-group">
                                <label class="form-label">Zone Name</label>
                                <input
                                    v-model="editingZone.name"
                                    class="form-input"
                                />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Icon</label>
                                <input
                                    v-model="editingZone.icon"
                                    class="form-input"
                                    maxlength="4"
                                />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Color</label>
                                <div class="color-row">
                                    <input
                                        type="color"
                                        v-model="editingZone.color"
                                        class="color-picker"
                                    />
                                    <input
                                        v-model="editingZone.color"
                                        class="form-input"
                                    />
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Antenna No.</label>
                                <input
                                    v-model.number="editingZone.antenna_no"
                                    type="number"
                                    class="form-input"
                                />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <input
                                    v-model="editingZone.description"
                                    class="form-input"
                                />
                            </div>
                        </div>
                        <div class="form-actions">
                            <button
                                class="btn-secondary"
                                @click="editingZone = null"
                            >
                                Cancel
                            </button>
                            <button class="btn-primary" @click="saveZone">
                                💾 Save Zone
                            </button>
                        </div>
                    </div>

                    <!-- Locations List -->
                    <div class="card-body">
                        <div class="loc-list">
                            <div
                                v-for="loc in zone.locations"
                                :key="loc.id"
                                class="loc-row"
                            >
                                <span
                                    class="loc-dot"
                                    :style="{ background: zone.color }"
                                ></span>
                                <span class="loc-name">{{ loc.name }}</span>
                                <span class="loc-count-sm"
                                    >{{ loc.count }} items</span
                                >
                                <button
                                    class="btn-del-sm"
                                    @click="deleteLocation(loc.id)"
                                >
                                    🗑
                                </button>
                            </div>
                            <div
                                v-if="!zone.locations.length"
                                class="loc-empty"
                            >
                                No locations yet.
                            </div>
                        </div>

                        <!-- Add Location -->
                        <div class="add-loc-row">
                            <input
                                v-model="newLocName[zone.id]"
                                class="form-input add-loc-input"
                                :placeholder="
                                    'Add location in ' + zone.name + '…'
                                "
                                @keyup.enter="addLocation(zone.id)"
                            />
                            <input
                                v-model="newLocDesc[zone.id]"
                                class="form-input add-loc-desc"
                                placeholder="Description (optional)"
                            />
                            <button
                                class="btn-add-loc"
                                @click="addLocation(zone.id)"
                                :disabled="!newLocName[zone.id]"
                            >
                                ➕ Add
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>

<script>
export default {
    name: "ShelfManagement",
    data() {
        return {
            mode: "rfid", // 'rfid' | 'inventory' | 'setup'

            tags: [],
            zones: [],
            staleCount: 0,
            unplacedCount: 0,
            total: 0,
            loading: false,

            // RFID mode
            search: "",
            filterZoneId: null,
            filterStale: false,
            filterUnplaced: false,
            selected: [],
            bulkZoneId: null,
            assigning: false,
            syncing: false,
            syncResult: null,

            // Inventory mode
            invSearch: "",
            filterInventoryZone: null,
            filterInventoryLocation: null,
            invSelected: [],
            invBulkZoneId: null,
            invBulkLocationId: null,
            quickZones: {},
            quickLocations: {},

            // Setup
            newZone: {
                name: "",
                icon: "📍",
                color: "#6366f1",
                antenna_no: null,
                description: "",
            },
            editingZone: null,
            savingZone: false,
            newLocName: {},
            newLocDesc: {},

            localTime: "",
            localDate: "",
            clockInterval: null,
        };
    },
    computed: {
        rfidFiltered() {
            let list = this.tags;
            if (this.filterStale) list = list.filter((t) => t.stale);
            else if (this.filterUnplaced) list = list.filter((t) => !t.zone_id);
            else if (this.filterZoneId)
                list = list.filter((t) => t.zone_id === this.filterZoneId);
            if (this.search) {
                const q = this.search.toLowerCase();
                list = list.filter(
                    (t) =>
                        t.epc_tag.toLowerCase().includes(q) ||
                        (t.item?.item_name || "").toLowerCase().includes(q) ||
                        (t.item?.sku || "").toLowerCase().includes(q),
                );
            }
            return list;
        },
        invFiltered() {
            let list = this.tags;
            if (this.filterInventoryZone)
                list = list.filter(
                    (t) => t.zone_id === this.filterInventoryZone,
                );
            if (this.filterInventoryLocation)
                list = list.filter(
                    (t) => t.location_id === this.filterInventoryLocation,
                );
            if (this.invSearch) {
                const q = this.invSearch.toLowerCase();
                list = list.filter(
                    (t) =>
                        t.epc_tag.toLowerCase().includes(q) ||
                        (t.item?.item_name || "").toLowerCase().includes(q) ||
                        (t.item?.sku || "").toLowerCase().includes(q),
                );
            }
            return list;
        },
        allSelected() {
            return (
                this.rfidFiltered.length > 0 &&
                this.rfidFiltered.every((t) =>
                    this.selected.includes(t.epc_tag),
                )
            );
        },
        allInvSelected() {
            return (
                this.invFiltered.length > 0 &&
                this.invFiltered.every((t) =>
                    this.invSelected.includes(t.epc_tag),
                )
            );
        },
        locationsForSelectedZone() {
            if (!this.filterInventoryZone) return [];
            return (
                this.zones.find((z) => z.id === this.filterInventoryZone)
                    ?.locations || []
            );
        },
        locationsForBulkZone() {
            if (!this.invBulkZoneId) return [];
            return (
                this.zones.find((z) => z.id === this.invBulkZoneId)
                    ?.locations || []
            );
        },
    },
    mounted() {
        this.tickClock();
        this.clockInterval = setInterval(this.tickClock, 1000);
        this.load();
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
        async load() {
            this.loading = true;
            try {
                const res = await axios.get("/api/retail/shelf");
                this.tags = res.data.tags;
                this.zones = res.data.zones;
                this.staleCount = res.data.stale;
                this.unplacedCount = res.data.unplaced;
                this.total = res.data.total;
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        },

        // ── RFID Mode ─────────────────────────────────────
        async syncFromReader() {
            this.syncing = true;
            this.syncResult = null;
            try {
                const res = await axios.post("/api/retail/shelf/sync");
                this.syncResult = res.data;
                await this.load();
            } catch (e) {
                this.syncResult = {
                    status: "error",
                    message: e.response?.data?.message || "Sync failed.",
                };
            } finally {
                this.syncing = false;
                setTimeout(() => {
                    this.syncResult = null;
                }, 7000);
            }
        },
        async assignBulk() {
            if (!this.bulkZoneId || !this.selected.length) return;
            this.assigning = true;
            try {
                await axios.post("/api/retail/shelf/assign", {
                    epc_tags: this.selected,
                    zone_id: this.bulkZoneId,
                    location_id: null,
                });
                this.clearSelection();
                await this.load();
            } catch (e) {
                console.error(e);
            } finally {
                this.assigning = false;
            }
        },
        clearSelection() {
            this.selected = [];
            this.bulkZoneId = null;
        },
        toggleSelect(epc) {
            const i = this.selected.indexOf(epc);
            i === -1 ? this.selected.push(epc) : this.selected.splice(i, 1);
        },
        toggleAll(e) {
            this.selected = e.target.checked
                ? this.rfidFiltered.map((t) => t.epc_tag)
                : [];
        },

        // ── Inventory Mode ────────────────────────────────
        async assignInventory() {
            if (!this.invBulkZoneId || !this.invSelected.length) return;
            this.assigning = true;
            try {
                await axios.post("/api/retail/shelf/assign", {
                    epc_tags: this.invSelected,
                    zone_id: this.invBulkZoneId,
                    location_id: this.invBulkLocationId,
                });
                this.invSelected = [];
                this.invBulkZoneId = null;
                this.invBulkLocationId = null;
                await this.load();
            } catch (e) {
                console.error(e);
            } finally {
                this.assigning = false;
            }
        },
        async quickAssign(epc) {
            const zoneId = this.quickZones[epc];
            const locId = this.quickLocations[epc] || null;
            if (!zoneId) return;
            try {
                await axios.post("/api/retail/shelf/assign", {
                    epc_tags: [epc],
                    zone_id: zoneId,
                    location_id: locId,
                });
                delete this.quickZones[epc];
                delete this.quickLocations[epc];
                await this.load();
            } catch (e) {
                console.error(e);
            }
        },
        quickLocationReset(epc) {
            this.quickLocations[epc] = null;
        },
        locationsForQuickZone(epc) {
            const zoneId = this.quickZones[epc];
            if (!zoneId) return [];
            return this.zones.find((z) => z.id === zoneId)?.locations || [];
        },
        toggleInvSelect(epc) {
            const i = this.invSelected.indexOf(epc);
            i === -1
                ? this.invSelected.push(epc)
                : this.invSelected.splice(i, 1);
        },
        toggleAllInv(e) {
            this.invSelected = e.target.checked
                ? this.invFiltered.map((t) => t.epc_tag)
                : [];
        },

        // ── Zone Setup ────────────────────────────────────
        async addZone() {
            if (!this.newZone.name) return;
            this.savingZone = true;
            try {
                await axios.post("/api/retail/shelf/zones", this.newZone);
                this.newZone = {
                    name: "",
                    icon: "📍",
                    color: "#6366f1",
                    antenna_no: null,
                    description: "",
                };
                await this.load();
            } catch (e) {
                console.error(e);
            } finally {
                this.savingZone = false;
            }
        },
        startEditZone(zone) {
            this.editingZone = { ...zone };
        },
        async saveZone() {
            try {
                await axios.put(
                    `/api/retail/shelf/zones/${this.editingZone.id}`,
                    this.editingZone,
                );
                this.editingZone = null;
                await this.load();
            } catch (e) {
                console.error(e);
            }
        },
        async deleteZone(id) {
            if (
                !confirm(
                    "Delete this zone? All tag locations in this zone will be unassigned.",
                )
            )
                return;
            try {
                await axios.delete(`/api/retail/shelf/zones/${id}`);
                await this.load();
            } catch (e) {
                console.error(e);
            }
        },
        async addLocation(zoneId) {
            const name = this.newLocName[zoneId];
            if (!name) return;
            try {
                await axios.post("/api/retail/shelf/locations", {
                    zone_id: zoneId,
                    name,
                    description: this.newLocDesc[zoneId] || "",
                });
                this.newLocName[zoneId] = "";
                this.newLocDesc[zoneId] = "";
                await this.load();
            } catch (e) {
                console.error(e);
            }
        },
        async deleteLocation(id) {
            if (!confirm("Delete this location?")) return;
            try {
                await axios.delete(`/api/retail/shelf/locations/${id}`);
                await this.load();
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
    max-width: 1400px;
    margin: 0 auto;
    padding: 36px 24px 48px;
}
.mb-4 {
    margin-bottom: 20px;
}

/* Top bar */
.top-bar {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 20px;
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

/* Mode Toggle */
.mode-toggle-wrap {
    display: flex;
    justify-content: center;
    margin-bottom: 24px;
}
.mode-toggle {
    display: flex;
    gap: 2px;
    background: #e2e8f0;
    border-radius: 16px;
    padding: 4px;
}
.mode-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    padding: 12px 28px;
    border: none;
    border-radius: 13px;
    background: transparent;
    cursor: pointer;
    font-family: "Inter", sans-serif;
    font-size: 0.88rem;
    font-weight: 600;
    color: #64748b;
    transition: all 0.15s;
    white-space: nowrap;
}
.mode-btn .mode-sub {
    font-size: 0.65rem;
    font-weight: 400;
    color: #94a3b8;
}
.mode-btn.active {
    background: #fff;
    color: #0f172a;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}
.mode-btn.active .mode-sub {
    color: #64748b;
}

/* POC Banner */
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
.poc-banner--blue {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1e40af;
}
.poc-banner--green {
    background: #f0fdf4;
    border-color: #86efac;
    color: #166534;
}
.poc-icon {
    font-size: 1.4rem;
    flex-shrink: 0;
    margin-top: 1px;
}
.poc-body strong {
    color: inherit;
}

/* Zone Cards */
.zone-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(155px, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.zone-card {
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-top: 3px solid #6366f1;
    border-radius: 16px;
    padding: 20px 16px 16px;
    cursor: pointer;
    transition: all 0.15s;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}
.zone-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.09);
}
.zone-card--stale {
    border-top-color: #ef4444;
}
.zone-card--unplaced {
    border-top-color: #94a3b8;
}
.zone-card__icon {
    font-size: 2rem;
    line-height: 1;
    margin-bottom: 8px;
}
.zone-card__count {
    font-family: "DM Mono", monospace;
    font-size: 2.2rem;
    font-weight: 500;
    color: #0f172a;
    line-height: 1;
}
.zone-card__label {
    font-size: 0.78rem;
    font-weight: 600;
    color: #374151;
    margin-top: 4px;
}
.zone-card__sub {
    font-size: 0.68rem;
    color: #94a3b8;
    margin-top: 4px;
}
.antenna-chip {
    display: inline-block;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-family: "DM Mono", monospace;
    font-size: 0.64rem;
    padding: 1px 7px;
    border-radius: 100px;
}
.antenna-chip--none {
    background: #f8fafc;
    color: #94a3b8;
    border-color: #e2e8f0;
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
    padding: 16px 24px;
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
    padding: 20px 24px;
}
.item-count {
    font-family: "DM Mono", monospace;
    font-size: 0.75rem;
    font-weight: 400;
    color: #94a3b8;
}
.select-hint {
    font-size: 0.72rem;
    color: #94a3b8;
}

/* Controls */
.controls-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    padding: 14px 24px;
}
.controls-left {
    display: flex;
    gap: 10px;
    align-items: center;
    flex: 1;
    flex-wrap: wrap;
}
.controls-right {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}
.search-input {
    padding: 8px 14px;
    border: 1.5px solid #e2eaf5;
    border-radius: 100px;
    font-size: 0.82rem;
    color: #0f172a;
    outline: none;
    width: 240px;
    transition: border-color 0.15s;
}
.search-input:focus {
    border-color: #7dd3fc;
}
.filter-select {
    padding: 8px 12px;
    border: 1.5px solid #e2eaf5;
    border-radius: 100px;
    font-size: 0.82rem;
    color: #0f172a;
    outline: none;
    background: #fff;
    cursor: pointer;
}
.filter-select:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}
.bulk-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #eff6ff;
    border: 1.5px solid #bfdbfe;
    border-radius: 100px;
    padding: 4px 10px 4px 14px;
}
.bulk-count {
    font-size: 0.78rem;
    font-weight: 600;
    color: #1d4ed8;
    white-space: nowrap;
}
.btn-assign {
    background: #1d4ed8;
    color: #fff;
    border: none;
    padding: 6px 14px;
    border-radius: 100px;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
}
.btn-assign:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.btn-assign-sm {
    background: #1d4ed8;
    color: #fff;
    border: none;
    padding: 5px 10px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
}
.btn-assign-sm:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}
.btn-clear {
    background: none;
    border: none;
    color: #64748b;
    font-size: 0.78rem;
    cursor: pointer;
    padding: 4px 6px;
}
.btn-sync {
    background: #0f172a;
    color: #fff;
    border: none;
    padding: 8px 18px;
    border-radius: 100px;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
}
.btn-sync:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.btn-refresh {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2eaf5;
    padding: 8px 12px;
    border-radius: 100px;
    font-size: 0.82rem;
    cursor: pointer;
}
.spin-inline {
    display: inline-block;
    animation: spin 1s linear infinite;
}
@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

/* Toast */
.sync-toast {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 20px;
    border-radius: 12px;
    margin-bottom: 16px;
    font-size: 0.83rem;
    font-weight: 500;
}
.toast-ok {
    background: #f0fdf4;
    border: 1.5px solid #86efac;
    color: #166534;
}
.toast-err {
    background: #fef2f2;
    border: 1.5px solid #fca5a5;
    color: #991b1b;
}
.toast-close {
    background: none;
    border: none;
    cursor: pointer;
    color: inherit;
    font-size: 1rem;
    padding: 0 4px;
    opacity: 0.6;
}

/* Table */
.table-wrap {
    overflow-x: auto;
    max-height: 560px;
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
    cursor: pointer;
}
.data-row:hover td {
    background: #f8faff;
}
.data-row:last-child td {
    border-bottom: none;
}
.row-selected td {
    background: #eff6ff !important;
}
.row-stale td {
    background: #fff7ed;
}
.item-name {
    font-weight: 500;
    color: #1e293b;
}
.item-sub {
    font-size: 0.7rem;
    color: #94a3b8;
    margin-top: 2px;
}
.text-muted {
    color: #cbd5e1;
    font-size: 0.78rem;
}
.time-cell {
    font-family: "DM Mono", monospace;
    font-size: 0.72rem;
    color: #64748b;
    white-space: nowrap;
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
    font-size: 0.68rem;
    padding: 2px 10px;
    border-radius: 100px;
    white-space: nowrap;
}
.epc-badge {
    background: #f8fafc;
    color: #475569;
    border: 1px solid #e2e8f0;
    font-family: "DM Mono", monospace;
    font-size: 0.65rem;
    padding: 2px 8px;
    border-radius: 6px;
}
.zone-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 100px;
    font-size: 0.72rem;
    font-weight: 600;
    white-space: nowrap;
}
.zone-pill--none {
    background: #f8fafc;
    color: #94a3b8;
    border: 1px solid #e2e8f0;
}
.stale-flag {
    display: inline-block;
    margin-left: 6px;
    font-size: 0.65rem;
    color: #b45309;
    background: #fef3c7;
    border: 1px solid #fcd34d;
    padding: 1px 6px;
    border-radius: 100px;
}
.source-badge {
    font-size: 0.68rem;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 100px;
    white-space: nowrap;
}
.source--rfid_scan {
    background: #ecfdf5;
    color: #065f46;
    border: 1px solid #a7f3d0;
}
.source--manual {
    background: #f0f9ff;
    color: #075985;
    border: 1px solid #bae6fd;
}
.loc-badge {
    font-size: 0.72rem;
    color: #374151;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    padding: 2px 8px;
    border-radius: 6px;
}

/* Quick assign */
.quick-assign-row {
    display: flex;
    gap: 4px;
    align-items: center;
}
.quick-select {
    padding: 4px 6px;
    border: 1.5px solid #e2eaf5;
    border-radius: 7px;
    font-size: 0.72rem;
    color: #0f172a;
    outline: none;
    background: #fff;
    max-width: 110px;
}
.quick-select:disabled {
    opacity: 0.4;
}

/* Location Tree */
.location-tree-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.location-zone-card {
    background: #fff;
    border: 1.5px solid #e2eaf5;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}
.lz-header {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 16px;
    border-left: 4px solid #6366f1;
    background: #fafbff;
}
.lz-icon {
    font-size: 1.3rem;
}
.lz-name {
    font-family: "Syne", sans-serif;
    font-size: 0.92rem;
    font-weight: 700;
    color: #0f172a;
    flex: 1;
}
.lz-count {
    font-family: "DM Mono", monospace;
    font-size: 0.7rem;
    color: #64748b;
    background: #f1f5f9;
    padding: 2px 8px;
    border-radius: 100px;
}
.lz-locations {
    padding: 8px 16px 14px;
}
.lz-loc-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 0;
    border-bottom: 1px solid #f8fafc;
    cursor: pointer;
}
.lz-loc-row:hover {
    color: #1d4ed8;
}
.lz-loc-row:last-child {
    border-bottom: none;
}
.lz-loc-name {
    font-size: 0.8rem;
    color: #374151;
}
.lz-loc-count {
    font-family: "DM Mono", monospace;
    font-size: 0.7rem;
    color: #94a3b8;
    background: #f8fafc;
    padding: 1px 7px;
    border-radius: 100px;
}
.lz-empty {
    font-size: 0.75rem;
    color: #94a3b8;
    padding: 8px 0;
}

/* Setup */
.setup-zone-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.setup-zone-left {
    display: flex;
    align-items: center;
    gap: 12px;
}
.setup-zone-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    border-radius: 10px;
    font-size: 1.4rem;
}
.setup-zone-name {
    font-family: "Syne", sans-serif;
    font-size: 0.95rem;
    font-weight: 700;
    color: #0f172a;
}
.setup-zone-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 3px;
}
.setup-zone-count {
    font-size: 0.72rem;
    color: #64748b;
}
.setup-zone-actions {
    display: flex;
    gap: 8px;
}
.edit-zone-panel {
    padding: 16px 24px;
    background: #fafbff;
    border-bottom: 1px solid #f1f5f9;
}
.loc-list {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-bottom: 12px;
}
.loc-row {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 7px 10px;
    background: #f8fafc;
    border-radius: 8px;
}
.loc-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}
.loc-name {
    flex: 1;
    font-size: 0.82rem;
    color: #374151;
}
.loc-count-sm {
    font-family: "DM Mono", monospace;
    font-size: 0.68rem;
    color: #94a3b8;
}
.loc-empty {
    font-size: 0.78rem;
    color: #94a3b8;
    padding: 8px 0;
}
.btn-del-sm {
    background: #fee2e2;
    color: #dc2626;
    border: none;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 0.72rem;
    cursor: pointer;
}
.add-loc-row {
    display: flex;
    gap: 8px;
    align-items: center;
    margin-top: 8px;
    flex-wrap: wrap;
}
.add-loc-input {
    flex: 1;
    min-width: 200px;
}
.add-loc-desc {
    flex: 1;
    min-width: 180px;
}
.btn-add-loc {
    background: #0f172a;
    color: #fff;
    border: none;
    padding: 8px 16px;
    border-radius: 10px;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
}
.btn-add-loc:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

/* Form */
.form-grid {
    display: grid;
    gap: 14px;
    margin-bottom: 14px;
}
.form-grid--5 {
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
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
.form-hint-small {
    font-size: 0.68rem;
    color: #64748b;
    margin-top: 2px;
}
.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 8px;
}
.color-row {
    display: flex;
    gap: 8px;
    align-items: center;
}
.color-picker {
    width: 42px;
    height: 36px;
    border: 1.5px solid #e2eaf5;
    border-radius: 8px;
    cursor: pointer;
    padding: 2px;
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
</style>
