import "./bootstrap";
import { createApp } from "vue";

// Import Vue components
import FirstRunSetup from "./components/FirstRunSetup.vue";
import RfidMonitor from "./components/RfidMonitor.vue";

const app = createApp({});

// Register components globally
app.component("first-run-setup", FirstRunSetup);
app.component("rfid-monitor", RfidMonitor);

// Mount Vue app
app.mount("#app");
