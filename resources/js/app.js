import "./bootstrap";
import { createApp } from "vue";
import axios from "axios";
window.axios = axios;

import FirstRunSetup from "./components/FirstRunSetup.vue";
import RfidMonitor from "./components/RfidMonitor.vue";
import Dashboard from "./components/Dashboard.vue";
import BasicReading from "./components/BasicReading.vue";
import RetailPOS from "./components/RetailPOS.vue";
import RetailHub from "./components/RetailHub.vue";

// ── Retail (renamed) ──────────────────────────────────────────
import ProductCatalogue from "./components/ProductCatalogue.vue"; // was RetailItems
import EpcTagRegistration from "./components/EpcTagRegistration.vue"; // was RetailReceive
import ShelfManagement from "./components/ShelfManagement.vue";

// ── Attendance ────────────────────────────────────────────────
import AttendanceHub from "./components/AttendanceHub.vue";
import AttendancePeopleHub from "./components/AttendancePeopleHub.vue";
import AttendanceVehicleHub from "./components/AttendanceVehicleHub.vue";
import PeopleRegistry from "./components/PeopleRegistry.vue";
import PeopleScanning from "./components/PeopleScanning.vue";
import PeopleLogs from "./components/PeopleLogs.vue";
import VehicleRegistry from "./components/VehicleRegistry.vue";
import VehicleScanning from "./components/VehicleScanning.vue";
import VehicleLogs from "./components/VehicleLogs.vue";
import VehicleThreshold from "./components/VehicleThreshold.vue";

const mounts = {
    "first-run-mount": FirstRunSetup,
    "dashboard-mount": Dashboard,
    "retail-hub-mount": RetailHub,

    // New mount IDs matching the new blade views
    "retail-catalogue-mount": ProductCatalogue,
    "retail-epc-registration-mount": EpcTagRegistration,

    "retail-shelf-mount": ShelfManagement,
    "retail-pos-mount": RetailPOS,
    "basic-reading-mount": BasicReading,
    "rfid-monitor-mount": RfidMonitor,

    "attendance-hub-mount": AttendanceHub,
    "attendance-people-hub-mount": AttendancePeopleHub,
    "attendance-vehicle-hub-mount": AttendanceVehicleHub,
    "people-registry-mount": PeopleRegistry,
    "people-scanning-mount": PeopleScanning,
    "people-logs-mount": PeopleLogs,
    "vehicle-registry-mount": VehicleRegistry,
    "vehicle-scanning-mount": VehicleScanning,
    "vehicle-logs-mount": VehicleLogs,
    "vehicle-threshold-mount": VehicleThreshold,
};

Object.entries(mounts).forEach(([id, component]) => {
    const el = document.getElementById(id);
    if (el) {
        const app = createApp(component);
        app.config.globalProperties.axios = axios;
        app.mount(el);
    }
});
