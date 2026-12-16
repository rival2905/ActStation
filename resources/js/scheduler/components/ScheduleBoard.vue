<template>
  <div class="card card-body mb-3">
    <div v-if="!courts.length" class="alert alert-warning">Belum ada lapangan aktif. <button class="btn btn-sm btn-falcon-default" @click="emit('settings')">Pilih lapangan</button></div>
    <div class="d-flex flex-wrap gap-2 mb-3 d-print-none">
      <input class="form-control flex-fill" type="search" placeholder="Cari tim, laga, atau tanggal" aria-label="Cari pertandingan" v-model="query">
      <select class="form-select" aria-label="Status pertandingan" v-model="filter">
        <option value="all">Semua laga</option><option value="pending">Belum terjadwal</option><option value="finished">Selesai</option>
      </select>
      <select class="form-select" aria-label="Filter lapangan" v-model="court">
        <option value="">Semua lapangan</option><option v-for="c in courts" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
    </div>
    <p class="fs-10 d-print-none">Pilih Atur jadwal atau seret laga ke lapangan, lalu periksa waktu sebelum menyimpan. Laga yang sudah berjalan terkunci.</p>
    <div class="lanes">
      <div v-for="lane in lanes" :key="lane.id" class="lane" :class="{over:target===lane.id && dragged}"
        @dragover.prevent="target=lane.id" @dragleave="target=null" @drop.prevent="drop(lane)">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
          <h3 class="h6 mb-0">{{ lane.name }}</h3><span class="badge bg-secondary">{{ lane.games.length }}</span>
        </div>
        <div v-for="g in lane.games" :key="g.id" class="match" :draggable="movable(g) && !busy" @dragstart="dragged=g" @dragend="dragged=target=null">
          <div class="d-flex flex-wrap justify-content-between gap-1 mb-2">
            <span class="text-primary fw-semibold">{{ g.match_label || 'Laga '+g.id }}</span>
            <span>{{ unscheduled(g) ? 'Belum lengkap' : labels[g.game_status] || g.game_status }}</span>
          </div>
          <div v-for="side in ['a','b']" :key="side" class="team">
            <strong>{{ teamName(g,side) }}</strong><strong>{{ g['score_'+side] ?? '–' }}</strong>
          </div>
          <div class="mt-2" :class="{'text-warning':unscheduled(g)}">{{ gameTime(g.game_time) }} {{ g.game_time ? 'WIB' : '' }}</div>
          <div class="d-flex flex-wrap gap-2 mt-2 d-print-none">
            <button class="btn btn-sm btn-falcon-default" v-if="movable(g)" :disabled="busy" @click="emit('edit',g)">Atur jadwal</button>
            <button class="btn btn-sm btn-outline-primary" v-if="g.team_a_id && g.team_b_id && !g.is_bye && !['bye','cancelled'].includes(g.game_status)" :disabled="busy" @click="emit('score',g)">Skor</button>
          </div>
        </div>
        <div v-if="!lane.games.length" class="text-center py-3 fs-10">Tidak ada laga</div>
      </div>
    </div>
  </div>
</template>
<script setup>
import {computed,ref} from 'vue';
import {filterGames,gameTime,teamName,movable,unscheduled} from '../schedule';
const props=defineProps({games:Array,courts:Array,busy:Boolean});
const filter=defineModel('filter');
const emit=defineEmits(['edit','score','settings']);
const labels={scheduled:'Terjadwal',live:'Berlangsung',ongoing:'Berlangsung',finished:'Selesai',cancelled:'Batal',bye:'Bye'};
const query=ref('');
const court=ref('');
const dragged=ref(null);
const target=ref(null);
const lanes=computed(()=>{
  const list=filterGames(props.games,query.value,filter.value);
  const options=[{id:0,name:'Tanpa lapangan'},...props.courts];
  return options.filter(c=>!court.value || c.id===court.value).map(c=>({...c,games:list.filter(g=>c.id ? g.venue_court_id===c.id : !props.courts.some(item=>item.id===g.venue_court_id))}));
});
function drop(lane){
  if (dragged.value && !props.busy) emit('edit',dragged.value,lane.id || null);
  dragged.value=target.value=null;
}
</script>
<style scoped>
.form-control,.form-select{flex:1 1 11rem;min-width:0}
.lanes {display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,15rem),1fr));gap:.7rem}
.lane {border-radius:.6rem;padding:.75rem;background:var(--falcon-tertiary-bg,#839cb715);border:1px solid var(--falcon-border-color,#d6dfe9)}
.lane.over {outline:2px solid #2c7be5}
.match {background:var(--falcon-body-bg,white);border-radius:.45rem;padding:.8rem;font-size:.8rem;break-inside:avoid}
.match[draggable=true] {cursor:grab}
.match + .match {margin-top:.6rem}
.team {display:flex;gap:.4rem;justify-content:space-between;font-size:.95rem}
@media(max-width:767px){.btn {min-height:42px}}
</style>
