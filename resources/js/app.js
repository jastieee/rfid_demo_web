import "./bootstrap";
import { createApp } from "vue";

// Import Vue components
import FirstRunSetup from "./components/FirstRunSetup.vue";
import RfidMonitor from "./components/RfidMonitor.vue";
import Dashboard from "./components/Dashboard.vue";
import BasicReading from "./components/BasicReading.vue";
import RetailReading from "./components/RetailReading.vue";
import VehicleEntry from "./components/VehicleEntry.vue";

const app = createApp({});

// Register components globally
app.component("first-run-setup", FirstRunSetup);
app.component("rfid-monitor", RfidMonitor);
app.component("dashboard", Dashboard);
app.component("basic-reading", BasicReading);
app.component("retail-reading", RetailReading);
app.component("vehicle-entry", VehicleEntry);

// Mount Vue app
app.mount("#app");
