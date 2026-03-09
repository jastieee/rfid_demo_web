@extends('layouts.app')

@section('title', 'RFID Monitor Dashboard')

@section('content')
<div class="row">
    <div class="col-12">
        <!-- Port Settings Card -->
        <div class="card mb-4 shadow-sm">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">⚙️ Antenna Port Configuration</h5>
            </div>
            <div class="card-body">
                <!-- Add New Port Form -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <input 
                            type="number" 
                            id="newAnt" 
                            class="form-control" 
                            placeholder="Antenna Number (e.g., 1, 2, 3...)"
                            min="1"
                        >
                    </div>
                    <div class="col-md-5">
                        <input 
                            type="text" 
                            id="newName" 
                            class="form-control" 
                            placeholder="Port Name (e.g., Main Entrance, Exit Door)"
                        >
                    </div>
                    <div class="col-md-3">
                        <button onclick="addPort()" class="btn btn-primary w-100">
                            ➕ Add Antenna
                        </button>
                    </div>
                </div>

                <!-- Existing Ports Table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 20%;">Antenna #</th>
                                <th style="width: 50%;">Port Name</th>
                                <th style="width: 30%;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="portBody">
                            <tr>
                                <td colspan="3" class="text-center text-muted">
                                    <em>Loading ports...</em>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- RFID Readings Card -->
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">📊 RFID Tag Readings</h5>
                <div>
                    <span class="badge bg-success badge-pulse" id="liveIndicator">LIVE</span>
                    <small class="text-light ms-2">Auto-refresh: 2s</small>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead class="table-dark sticky-top">
                            <tr>
                                <th style="width: 8%;">#</th>
                                <th style="width: 30%;">Tag ID (HEX)</th>
                                <th style="width: 12%;">Antenna #</th>
                                <th style="width: 25%;">Port Name</th>
                                <th style="width: 25%;">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody id="rfidBody">
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    <div class="spinner-border spinner-border-sm me-2" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <em>Loading RFID data...</em>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Stats Footer -->
                <div class="mt-3 text-muted small">
                    <strong>Total Readings:</strong> <span id="totalReadings">0</span>
                    <span class="ms-3"><strong>Last Update:</strong> <span id="lastUpdate">-</span></span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// API Base URL
const API_URL = '/api';

// CSRF Token for Laravel
const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

// ========================================
// LOAD ANTENNA PORTS
// ========================================
function loadPorts() {
    fetch(`${API_URL}/antenna-ports`)
        .then(r => r.json())
        .then(data => {
            let html = "";

            if (data.length === 0) {
                html = `
                    <tr>
                        <td colspan="3" class="text-center text-muted">
                            <em>No antenna ports configured yet. Add one above!</em>
                        </td>
                    </tr>
                `;
            } else {
                data.forEach(p => {
                    html += `
                    <tr>
                        <td><strong>${p.antenna_no}</strong></td>
                        <td>
                            <input class="form-control form-control-sm"
                                id="port_${p.antenna_no}"
                                value="${p.port_name}">
                        </td>
                        <td>
                            <button class="btn btn-success btn-sm me-1"
                                onclick="savePort(${p.antenna_no})">
                                💾 Save
                            </button>
                            <button class="btn btn-danger btn-sm"
                                onclick="deletePort(${p.antenna_no})">
                                🗑️ Delete
                            </button>
                        </td>
                    </tr>
                    `;
                });
            }

            document.getElementById("portBody").innerHTML = html;
        })
        .catch(err => {
            console.error('Error loading ports:', err);
            document.getElementById("portBody").innerHTML = `
                <tr>
                    <td colspan="3" class="text-center text-danger">
                        ❌ Error loading ports. Check console for details.
                    </td>
                </tr>
            `;
        });
}

// ========================================
// ADD NEW ANTENNA PORT
// ========================================
function addPort() {
    const ant = document.getElementById("newAnt").value;
    const name = document.getElementById("newName").value;

    if (!ant || !name) {
        alert("⚠️ Please enter both antenna number and port name");
        return;
    }

    fetch(`${API_URL}/antenna-ports`, {  // Changed from /antenna-ports/${ant}
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrfToken
        },
        body: JSON.stringify({
            antenna: parseInt(ant),
            name: name
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'saved') {
            document.getElementById("newAnt").value = "";
            document.getElementById("newName").value = "";
            loadPorts();
            alert("✅ Antenna port added successfully!");
        }
    })
    .catch(err => {
        console.error('Error adding port:', err);
        alert("❌ Error adding port. Check console.");
    });
}


// ========================================
// SAVE EXISTING PORT
// ========================================
function savePort(ant) {
    const name = document.getElementById("port_" + ant).value;

    fetch(`${API_URL}/antenna-ports/${ant}`, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrfToken
        },
        body: JSON.stringify({
            antenna: ant,
            name: name
        })
    })
    .then(r => r.json())
    .then(() => {
        loadRFID();
        alert("✅ Port updated successfully!");
    })
    .catch(err => {
        console.error('Error saving port:', err);
        alert("❌ Error saving port.");
    });
}

// ========================================
// DELETE PORT
// ========================================
function deletePort(ant) {
    if (!confirm("⚠️ Are you sure you want to delete this antenna port?")) {
        return;
    }

    fetch(`${API_URL}/antenna-ports/${ant}`, {
        method: "DELETE",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrfToken
        },
        body: JSON.stringify({ antenna: ant })
    })
    .then(r => r.json())
    .then(() => {
        loadPorts();
        loadRFID();
        alert("✅ Antenna port deleted successfully!");
    })
    .catch(err => {
        console.error('Error deleting port:', err);
        alert("❌ Error deleting port.");
    });
}

// ========================================
// LOAD RFID TAG READINGS
// ========================================
function loadRFID() {
    fetch(`${API_URL}/rfid/tags`)
        .then(r => r.json())
        .then(data => {
            let html = "";

            if (data.length === 0) {
                html = `
                    <tr>
                        <td colspan="5" class="text-center text-muted">
                            <em>No RFID readings yet. Waiting for data...</em>
                        </td>
                    </tr>
                `;
            } else {
                data.forEach(row => {
                    html += `
                    <tr>
                        <td>${row.no}</td>
                        <td><code>${row.idHex}</code></td>
                        <td><span class="badge bg-primary">${row.antenna_no}</span></td>
                        <td><strong>${row.port}</strong></td>
                        <td><small>${row.time}</small></td>
                    </tr>
                    `;
                });
            }

            document.getElementById("rfidBody").innerHTML = html;
            document.getElementById("totalReadings").textContent = data.length;
            document.getElementById("lastUpdate").textContent = new Date().toLocaleTimeString();
        })
        .catch(err => {
            console.error('Error loading RFID data:', err);
            document.getElementById("rfidBody").innerHTML = `
                <tr>
                    <td colspan="5" class="text-center text-danger">
                        ❌ Error loading RFID data. Check console for details.
                    </td>
                </tr>
            `;
        });
}

// ========================================
// INITIALIZATION
// ========================================
// Load data on page load
loadPorts();
loadRFID();

// Auto-refresh RFID data every 2 seconds
setInterval(loadRFID, 2000);

// Also refresh ports every 30 seconds
setInterval(loadPorts, 30000);

console.log("✅ RFID Monitor initialized successfully!");
</script>
@endpush