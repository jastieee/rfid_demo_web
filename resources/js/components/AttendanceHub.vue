<template>
  <div class="hub-root">
    <div class="wrap">
      <header class="header"><a href="/dashboard">← Dashboard</a><h1>RFID Attendance</h1><p>Separate attendance modules for people and vehicles.</p></header>
      <section class="cards">
        <button class="card" @click="go('/attendance/people')"><div class="icon">👥</div><h2>People Attendance</h2><p>Employee/personnel RFID IN and OUT monitoring.</p><span>Open →</span></button>
        <button class="card" @click="go('/attendance/vehicles')"><div class="icon">🚘</div><h2>Vehicle Attendance</h2><p>Vehicle gate IN and OUT monitoring with 3-minute OUT threshold.</p><span>Open →</span></button>
      </section>
    </div>
  </div>
</template>
<script>export default{name:'AttendanceHub',methods:{go(r){window.location.href=r}}}</script>
<style scoped>.hub-root{min-height:100vh;background:#f8fafc;padding:32px;font-family:Inter,Arial}.wrap{max-width:1100px;margin:auto}.header{margin-bottom:24px}.header a{font-weight:800;color:#0369a1;text-decoration:none}.header h1{font-size:38px;margin:14px 0 6px;color:#0f172a}.header p{color:#64748b}.cards{display:grid;grid-template-columns:1fr 1fr;gap:18px}.card{text-align:left;background:white;border:1px solid #e2e8f0;border-radius:24px;padding:26px;box-shadow:0 12px 30px rgba(15,23,42,.08);cursor:pointer}.card:hover{transform:translateY(-2px)}.icon{font-size:42px}.card h2{margin:12px 0 8px;color:#0f172a}.card p{color:#64748b}.card span{font-weight:900;color:#0284c7}@media(max-width:800px){.cards{grid-template-columns:1fr}}</style>
