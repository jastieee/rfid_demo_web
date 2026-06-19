<template>
  <div class="hub-root">
    <div class="bg-grid"></div>
    <div class="hub-wrap">
      <header class="hub-header">
        <a href="/dashboard" class="back-btn">← Dashboard</a>
        <div class="hub-title-wrap"><div class="header-icon">🚘</div><div><h1>Vehicle Entry Management</h1><p>Isolated modules for registry, live gate scan, threshold, and people attendance.</p></div></div>
        <span class="status-pill">System Online</span>
      </header>

      <section class="stats-grid">
        <div class="stat"><b>{{ vehicleSummary.registered }}</b><span>Registered Vehicles</span></div>
        <div class="stat"><b>{{ vehicleSummary.inside }}</b><span>Vehicles Inside</span></div>
        <div class="stat"><b>{{ vehicleSummary.today_in }}</b><span>Vehicle IN Today</span></div>
        <div class="stat"><b>{{ attendanceSummary.inside }}</b><span>People Inside</span></div>
      </section>

      <section class="flow-bar">
        <span>1 Register Tag</span><span>→</span><span>2 Scan Gate</span><span>→</span><span>3 Threshold Check</span><span>→</span><span>4 Attendance</span>
      </section>

      <section class="hub-grid">
        <button v-for="m in modules" :key="m.title" class="hub-card" @click="go(m.route)">
          <div class="icon">{{ m.icon }}</div><h2>{{ m.title }}</h2><p>{{ m.desc }}</p><div class="tags"><span v-for="t in m.tags" :key="t">{{ t }}</span></div><strong>Open →</strong>
        </button>
      </section>
    </div>
  </div>
</template>

<script>
export default {
  name: 'VehicleHub',
  data() {
    return {
      vehicleSummary: { registered: 0, inside: 0, today_in: 0, today_out: 0, threshold_minutes: 3 },
      attendanceSummary: { registered: 0, inside: 0, today_in: 0, today_out: 0 },
      modules: [
        { icon: '📝', title: 'Vehicle Registry', desc: 'Register plate number, vehicle type, and assigned RFID EPC.', route: '/vehicle/registry', tags: ['Plate', 'EPC', 'Masterfile'] },
        { icon: '📡', title: 'Gate Scanning', desc: 'Live IN/OUT RFID scanning with current inside list and history.', route: '/vehicle/scanning', tags: ['Live', 'IN/OUT', 'Logs'] },
        { icon: '⏱️', title: 'Threshold Rules', desc: 'Vehicle cannot be OUT until 3 minutes after the IN scan.', route: '/vehicle/threshold', tags: ['3 minutes', 'Anti duplicate'] },
        { icon: '👥', title: 'People Attendance', desc: 'Register people tags and track people IN/OUT attendance.', route: '/vehicle/attendance', tags: ['People', 'Attendance'] },
      ]
    }
  },
  mounted() { this.loadSummary(); setInterval(this.loadSummary, 5000); },
  methods: {
    go(route) { window.location.href = route; },
    async loadSummary() {
      try { this.vehicleSummary = (await axios.get('/api/vehicle-logs/summary')).data; } catch(e) {}
      try { this.attendanceSummary = (await axios.get('/api/attendance/summary')).data; } catch(e) {}
    }
  }
}
</script>

<style scoped>
.hub-root{min-height:100vh;background:#f0f6ff;font-family:Inter,Arial,sans-serif;position:relative}.bg-grid{position:fixed;inset:0;background-image:linear-gradient(rgba(14,100,200,.07) 1px,transparent 1px),linear-gradient(90deg,rgba(14,100,200,.07) 1px,transparent 1px);background-size:48px 48px}.hub-wrap{position:relative;max-width:1180px;margin:auto;padding:46px 22px}.hub-header{display:flex;align-items:center;gap:18px;margin-bottom:28px}.back-btn,.status-pill{background:white;border:1px solid #dbeafe;border-radius:999px;padding:9px 14px;text-decoration:none;color:#334155;font-weight:700}.hub-title-wrap{display:flex;align-items:center;gap:14px;flex:1}.header-icon{font-size:38px}.hub-title-wrap h1{margin:0;color:#0f172a;font-size:34px}.hub-title-wrap p{margin:5px 0 0;color:#64748b}.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px}.stat{background:white;border:1px solid #e2e8f0;border-radius:20px;padding:20px;box-shadow:0 10px 25px rgba(15,23,42,.06)}.stat b{display:block;font-size:30px;color:#0ea5e9}.stat span{color:#64748b;font-weight:700;font-size:13px}.flow-bar{background:white;border:1px solid #e2e8f0;border-radius:18px;padding:14px 18px;margin-bottom:22px;display:flex;gap:14px;align-items:center;color:#475569;font-weight:800;flex-wrap:wrap}.hub-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}.hub-card{text-align:left;border:1px solid #e2e8f0;border-radius:24px;background:white;padding:24px;cursor:pointer;min-height:245px;box-shadow:0 14px 35px rgba(15,23,42,.08);transition:.18s}.hub-card:hover{transform:translateY(-4px);border-color:#38bdf8}.icon{font-size:42px}.hub-card h2{margin:12px 0 8px;color:#0f172a}.hub-card p{color:#64748b;min-height:58px}.tags{display:flex;gap:6px;flex-wrap:wrap;margin:14px 0}.tags span{background:#e0f2fe;color:#0369a1;border-radius:999px;padding:5px 9px;font-size:12px;font-weight:800}@media(max-width:900px){.stats-grid,.hub-grid{grid-template-columns:1fr 1fr}.hub-header{align-items:flex-start;flex-direction:column}}@media(max-width:560px){.stats-grid,.hub-grid{grid-template-columns:1fr}.hub-title-wrap h1{font-size:26px}}
</style>
