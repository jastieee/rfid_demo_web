<template>
    <div class="min-h-screen bg-gray-50 py-8 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            <!-- Port Settings Card -->
            <div class="card mb-8">
                <div class="card-header">
                    <h3 class="text-xl font-semibold">
                        ⚙️ Antenna Port Configuration
                    </h3>
                </div>
                <div class="card-body">
                    <!-- Add New Port Form -->
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-6">
                        <div class="md:col-span-3">
                            <input
                                v-model.number="newPort.antenna"
                                type="number"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="Antenna Number"
                                min="1"
                            />
                        </div>
                        <div class="md:col-span-6">
                            <input
                                v-model="newPort.name"
                                type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="Port Name (e.g., Main Entrance, Exit Door)"
                                @keyup.enter="addPort"
                            />
                        </div>
                        <div class="md:col-span-3">
                            <button @click="addPort" class="btn-primary w-full">
                                ➕ Add Antenna
                            </button>
                        </div>
                    </div>

                    <!-- Existing Ports Table -->
                    <div
                        class="overflow-x-auto rounded-lg border border-gray-200"
                    >
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-1/5"
                                    >
                                        Antenna #
                                    </th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-2/5"
                                    >
                                        Port Name
                                    </th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-2/5"
                                    >
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-if="ports.length === 0">
                                    <td
                                        colspan="3"
                                        class="px-6 py-8 text-center text-gray-500"
                                    >
                                        <em
                                            >No antenna ports configured yet.
                                            Add one above!</em
                                        >
                                    </td>
                                </tr>
                                <tr
                                    v-for="port in ports"
                                    :key="port.antenna_no"
                                    class="hover:bg-gray-50"
                                >
                                    <td class="px-6 py-4">
                                        <span
                                            class="font-semibold text-gray-900"
                                            >{{ port.antenna_no }}</span
                                        >
                                    </td>
                                    <td class="px-6 py-4">
                                        <input
                                            v-model="port.port_name"
                                            type="text"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                        />
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex space-x-2">
                                            <button
                                                @click="savePort(port)"
                                                class="btn-success text-sm"
                                            >
                                                💾 Save
                                            </button>
                                            <button
                                                @click="
                                                    deletePort(port.antenna_no)
                                                "
                                                class="btn-danger text-sm"
                                            >
                                                🗑️ Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- RFID Readings Card -->
            <div class="card">
                <div class="card-header flex justify-between items-center">
                    <h3 class="text-xl font-semibold">📊 RFID Tag Readings</h3>
                    <div class="flex items-center space-x-3">
                        <span class="inline-flex items-center">
                            <span
                                class="animate-pulse-slow inline-block w-2 h-2 bg-green-400 rounded-full mr-2"
                            ></span>
                            <span class="text-green-300 font-semibold text-sm"
                                >LIVE</span
                            >
                        </span>
                        <span class="text-gray-300 text-sm"
                            >Auto-refresh: 2s</span
                        >
                    </div>
                </div>
                <div class="card-body">
                    <!-- Table -->
                    <div
                        class="overflow-x-auto rounded-lg border border-gray-200"
                    >
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-800 sticky top-0">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider w-[8%]"
                                    >
                                        #
                                    </th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider w-[30%]"
                                    >
                                        Tag ID (HEX)
                                    </th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider w-[12%]"
                                    >
                                        Antenna #
                                    </th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider w-[25%]"
                                    >
                                        Port Name
                                    </th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider w-[25%]"
                                    >
                                        Timestamp
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-if="loading && tags.length === 0">
                                    <td
                                        colspan="5"
                                        class="px-6 py-8 text-center text-gray-500"
                                    >
                                        <div
                                            class="flex items-center justify-center"
                                        >
                                            <div
                                                class="animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600 mr-3"
                                            ></div>
                                            <em>Loading RFID data...</em>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-else-if="tags.length === 0">
                                    <td
                                        colspan="5"
                                        class="px-6 py-8 text-center text-gray-500"
                                    >
                                        <em
                                            >No RFID readings yet. Waiting for
                                            data...</em
                                        >
                                    </td>
                                </tr>
                                <tr
                                    v-for="tag in tags"
                                    :key="tag.no"
                                    class="hover:bg-gray-50"
                                >
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        {{ tag.no }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <code
                                            class="text-sm bg-gray-100 px-2 py-1 rounded font-mono"
                                            >{{ tag.idHex }}</code
                                        >
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800"
                                        >
                                            {{ tag.antenna_no }}
                                        </span>
                                    </td>
                                    <td
                                        class="px-6 py-4 text-sm font-medium text-gray-900"
                                    >
                                        {{ tag.port }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        {{ tag.time }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Stats Footer -->
                    <div
                        class="mt-6 flex justify-between items-center text-sm text-gray-600 border-t border-gray-200 pt-4"
                    >
                        <div>
                            <strong class="text-gray-900"
                                >Total Readings:</strong
                            >
                            <span class="ml-2 font-semibold text-blue-600">{{
                                tags.length
                            }}</span>
                        </div>
                        <div>
                            <strong class="text-gray-900">Last Update:</strong>
                            <span class="ml-2 font-mono">{{ lastUpdate }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: "RfidMonitor",
    data() {
        return {
            ports: [],
            tags: [],
            newPort: {
                antenna: "",
                name: "",
            },
            loading: true,
            lastUpdate: "-",
            refreshInterval: null,
        };
    },
    mounted() {
        this.loadPorts();
        this.loadTags();

        // Auto-refresh RFID data every 2 seconds
        this.refreshInterval = setInterval(() => {
            this.loadTags();
        }, 2000);

        // Refresh ports every 30 seconds
        setInterval(() => {
            this.loadPorts();
        }, 30000);

        console.log("✅ RFID Monitor initialized successfully!");
    },
    beforeUnmount() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
        }
    },
    methods: {
        async loadPorts() {
            try {
                const response = await axios.get("/api/antenna-ports");
                this.ports = response.data;
            } catch (error) {
                console.error("Error loading ports:", error);
            }
        },

        async loadTags() {
            try {
                const response = await axios.get("/api/rfid/tags");
                this.tags = response.data;
                this.lastUpdate = new Date().toLocaleTimeString();
                this.loading = false;
            } catch (error) {
                console.error("Error loading RFID data:", error);
                this.loading = false;
            }
        },

        async addPort() {
            if (!this.newPort.antenna || !this.newPort.name) {
                alert("⚠️ Please enter both antenna number and port name");
                return;
            }

            try {
                const response = await axios.post("/api/antenna-ports", {
                    antenna: parseInt(this.newPort.antenna),
                    name: this.newPort.name,
                });

                if (response.data.status === "saved") {
                    this.newPort.antenna = "";
                    this.newPort.name = "";
                    await this.loadPorts();
                    await this.loadTags();
                    alert("✅ Antenna port added successfully!");
                }
            } catch (error) {
                console.error("Error adding port:", error);
                alert("❌ Error adding port. Check console.");
            }
        },

        async savePort(port) {
            try {
                const response = await axios.post(
                    `/api/antenna-ports/${port.antenna_no}`,
                    {
                        antenna: port.antenna_no,
                        name: port.port_name,
                    },
                );

                if (
                    response.data.status === "updated" ||
                    response.data.status === "saved"
                ) {
                    await this.loadTags();
                    alert("✅ Port updated successfully!");
                }
            } catch (error) {
                console.error("Error saving port:", error);
                alert("❌ Error saving port.");
            }
        },

        async deletePort(antennaNo) {
            if (
                !confirm(
                    "⚠️ Are you sure you want to delete this antenna port?",
                )
            ) {
                return;
            }

            try {
                await axios.delete(`/api/antenna-ports/${antennaNo}`);
                await this.loadPorts();
                await this.loadTags();
                alert("✅ Antenna port deleted successfully!");
            } catch (error) {
                console.error("Error deleting port:", error);
                alert("❌ Error deleting port.");
            }
        },
    },
};
</script>
