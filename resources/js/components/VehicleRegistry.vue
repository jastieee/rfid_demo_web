<template>
  <div class="page"><a href="/attendance/vehicles" class="back">← Vehicle Main</a><h1>📝 Vehicle Registry</h1>
    <form class="form" @submit.prevent="save">
      <input v-model="form.epc_tag" placeholder="RFID EPC Tag" required>
      <input v-model="form.plate_number" placeholder="Plate Number" required>
      <input v-model="form.vehicle_name" placeholder="Vehicle Name / Owner">
      <select v-model="form.vehicle_type"><option v-for="t in types" :key="t">{{t}}</option></select>
      <button>{{ editing ? 'Update Vehicle' : 'Register Vehicle' }}</button><button type="button" v-if="editing" @click="reset">Cancel</button>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Plate</th><th>Name</th><th>Type</th><th>EPC</th><th>Status</th><th></th></tr></thead><tbody><tr v-for="v in vehicles" :key="v.id"><td><b>{{v.plate_number}}</b></td><td>{{v.vehicle_name || 'N/A'}}</td><td>{{v.vehicle_type}}</td><td class="mono">{{v.epc_tag}}</td><td><span :class="v.is_inside?'in':'out'">{{v.is_inside?'Inside':'Outside'}}</span></td><td><button @click="edit(v)">Edit</button><button class="danger" @click="remove(v.id)">Delete</button></td></tr></tbody></table></div>
  </div>
</template>
<script>
export default{name:'VehicleRegistry',data(){return{vehicles:[],types:['Car','Truck','Motorcycle','Van','Bus','Other'],editing:null,form:{epc_tag:'',plate_number:'',vehicle_name:'',vehicle_type:'Car'}}},mounted(){this.load()},methods:{async load(){this.vehicles=(await axios.get('/api/vehicles')).data},edit(v){this.editing=v.id;this.form={epc_tag:v.epc_tag,plate_number:v.plate_number,vehicle_name:v.vehicle_name,vehicle_type:v.vehicle_type}},reset(){this.editing=null;this.form={epc_tag:'',plate_number:'',vehicle_name:'',vehicle_type:'Car'}},async save(){if(this.editing)await axios.put('/api/vehicles/'+this.editing,this.form);else await axios.post('/api/vehicles',this.form);this.reset();this.load()},async remove(id){if(confirm('Delete this vehicle?')){await axios.delete('/api/vehicles/'+id);this.load()}}}}
</script>
<style scoped>.page{min-height:100vh;background:#f8fafc;padding:28px;font-family:Inter,Arial}.back{text-decoration:none;font-weight:800;color:#0369a1}.form{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;background:white;border:1px solid #e2e8f0;padding:18px;border-radius:18px;margin:18px 0;box-shadow:0 8px 24px rgba(15,23,42,.06)}input,select,button{padding:12px;border:1px solid #cbd5e1;border-radius:12px}button{background:#0ea5e9;color:white;font-weight:800;cursor:pointer;border:0}.danger{background:#ef4444}.table-wrap{overflow:auto;background:white;border-radius:18px;border:1px solid #e2e8f0}table{width:100%;border-collapse:collapse}th,td{padding:13px;border-bottom:1px solid #e2e8f0;text-align:left}.mono{font-family:monospace}.in,.out{border-radius:999px;padding:5px 9px;font-weight:800}.in{background:#dcfce7;color:#166534}.out{background:#fee2e2;color:#991b1b}@media(max-width:900px){.form{grid-template-columns:1fr}}</style>
