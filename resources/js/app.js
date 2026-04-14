import "./bootstrap";
import { createApp } from "vue";
import axios from "axios";
window.axios = axios; // ensure it's global before any component mounts

import FirstRunSetup from "./components/FirstRunSetup.vue";
import RfidMonitor from "./components/RfidMonitor.vue";
import Dashboard from "./components/Dashboard.vue";
import BasicReading from "./components/BasicReading.vue";
import RetailReading from "./components/RetailReading.vue";
import RetailPOS from "./components/RetailPOS.vue";
import VehicleEntry from "./components/VehicleEntry.vue";

const mounts = {
    "first-run-mount": FirstRunSetup,
    "rfid-monitor-mount": RfidMonitor,
    "dashboard-mount": Dashboard,
    "basic-reading-mount": BasicReading,
    "retail-reading-mount": RetailReading,
    "retail-pos-mount": RetailPOS,
    "vehicle-entry-mount": VehicleEntry,
};

Object.entries(mounts).forEach(([id, component]) => {
    const el = document.getElementById(id);
    if (el) {
        const app = createApp(component);
        app.config.globalProperties.axios = axios; // ← makes axios available in all components
        app.mount(el);
    }
});
