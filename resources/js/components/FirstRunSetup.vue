<template>
    <div class="min-h-screen bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto">
            <!-- Welcome Card -->
            <div class="card mb-8">
                <div class="card-header bg-blue-600">
                    <h2 class="text-2xl font-bold">
                        👋 Welcome to RFID Monitor
                    </h2>
                </div>
                <div class="card-body">
                    <p class="text-lg text-gray-700 mb-3">
                        It looks like this is your first time running the
                        application.
                    </p>
                    <p class="text-gray-600">
                        Please configure your antenna ports below to get
                        started. You can modify these settings later from the
                        dashboard.
                    </p>
                </div>
            </div>

            <!-- Setup Form Card -->
            <div class="card">
                <div class="card-header">
                    <h3 class="text-xl font-semibold">
                        ⚙️ Configure Antenna Ports
                    </h3>
                </div>
                <div class="card-body">
                    <!-- Number of Ports Selection -->
                    <div class="mb-6">
                        <label
                            class="block text-sm font-bold text-gray-700 mb-2"
                        >
                            How many antenna ports do you want to configure?
                        </label>
                        <select
                            v-model="portCount"
                            @change="generatePorts"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        >
                            <option value="">
                                -- Select number of ports --
                            </option>
                            <option
                                v-for="num in portOptions"
                                :key="num"
                                :value="num"
                            >
                                {{ num }} {{ num === 1 ? "Port" : "Ports" }}
                            </option>
                        </select>
                    </div>

                    <!-- Dynamic Port Inputs -->
                    <div v-if="ports.length > 0" class="mb-6">
                        <label
                            class="block text-sm font-bold text-gray-700 mb-4"
                        >
                            Configure each antenna port:
                        </label>
                        <div class="overflow-x-auto">
                            <table
                                class="min-w-full divide-y divide-gray-200 border border-gray-200 rounded-lg"
                            >
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-1/3"
                                        >
                                            Antenna Number
                                        </th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-2/3"
                                        >
                                            Port Name / Location
                                        </th>
                                    </tr>
                                </thead>
                                <tbody
                                    class="bg-white divide-y divide-gray-200"
                                >
                                    <tr
                                        v-for="(port, index) in ports"
                                        :key="index"
                                        class="hover:bg-gray-50"
                                    >
                                        <td class="px-6 py-4">
                                            <input
                                                type="number"
                                                v-model.number="port.antenna"
                                                min="1"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                                required
                                            />
                                        </td>
                                        <td class="px-6 py-4">
                                            <input
                                                type="text"
                                                v-model="port.name"
                                                placeholder="e.g., Main Entrance, Exit Door, Loading Bay..."
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                                required
                                            />
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Error Message -->
                    <div
                        v-if="errorMessage"
                        class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg"
                    >
                        <p class="text-red-700 text-sm">
                            ⚠️ {{ errorMessage }}
                        </p>
                    </div>

                    <!-- Action Buttons -->
                    <div
                        v-if="ports.length > 0 && !loading"
                        class="flex justify-between items-center pt-4 border-t border-gray-200"
                    >
                        <button @click="resetForm" class="btn-secondary">
                            🔄 Reset
                        </button>
                        <button
                            @click="saveAllPorts"
                            class="btn-success text-lg px-8"
                        >
                            ✅ Save Configuration & Continue
                        </button>
                    </div>

                    <!-- Loading State -->
                    <div v-if="loading" class="text-center py-8">
                        <div
                            class="inline-block animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"
                        ></div>
                        <p class="mt-4 text-gray-600">
                            Saving configuration...
                        </p>
                    </div>
                </div>
            </div>

            <!-- Help Card -->
            <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
                <h4 class="font-semibold text-blue-900 mb-3">💡 Tips:</h4>
                <ul class="text-sm text-blue-800 space-y-2">
                    <li>
                        • Antenna numbers should match your RFID reader
                        configuration (e.g., 1, 2, 3, 4...)
                    </li>
                    <li>
                        • Port names help you identify locations (e.g., "Main
                        Entrance", "Exit Door", "Loading Bay")
                    </li>
                    <li>
                        • You can add more ports or modify these settings later
                        from the dashboard
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: "FirstRunSetup",
    data() {
        return {
            portCount: "",
            portOptions: [1, 2, 3, 4, 5, 6, 7, 8, 10, 12, 16],
            ports: [],
            loading: false,
            errorMessage: "",
        };
    },
    methods: {
        generatePorts() {
            if (!this.portCount) {
                this.ports = [];
                return;
            }

            this.ports = [];
            for (let i = 1; i <= this.portCount; i++) {
                this.ports.push({
                    antenna: i,
                    name: "",
                });
            }

            this.errorMessage = "";
        },

        validatePorts() {
            // Check if all fields are filled
            for (let i = 0; i < this.ports.length; i++) {
                if (!this.ports[i].antenna || !this.ports[i].name.trim()) {
                    this.errorMessage = `Please fill in both antenna number and port name for all ports`;
                    return false;
                }
            }

            // Check for duplicate antenna numbers
            const antennaNumbers = this.ports.map((p) => p.antenna);
            const duplicates = antennaNumbers.filter(
                (item, index) => antennaNumbers.indexOf(item) !== index,
            );

            if (duplicates.length > 0) {
                this.errorMessage = `Duplicate antenna numbers found: ${duplicates.join(", ")}. Please ensure each antenna number is unique.`;
                return false;
            }

            return true;
        },

        async saveAllPorts() {
            this.errorMessage = "";

            if (!this.validatePorts()) {
                return;
            }

            this.loading = true;

            try {
                let savedCount = 0;

                for (const port of this.ports) {
                    const response = await axios.post("/api/antenna-ports", {
                        antenna: port.antenna,
                        name: port.name.trim(),
                    });

                    if (response.data.status === "saved") {
                        savedCount++;
                    }
                }

                if (savedCount === this.ports.length) {
                    alert(
                        `✅ Successfully configured ${savedCount} antenna ports!\n\nRedirecting to dashboard...`,
                    );
                    window.location.href = "/dashboard";
                }
            } catch (error) {
                console.error("Error saving ports:", error);
                this.errorMessage =
                    "Error saving configuration. Please try again.";
                this.loading = false;
            }
        },

        resetForm() {
            if (confirm("⚠️ Are you sure you want to reset the form?")) {
                this.portCount = "";
                this.ports = [];
                this.errorMessage = "";
            }
        },
    },
};
</script>
