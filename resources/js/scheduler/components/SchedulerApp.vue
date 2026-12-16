<template>
  <div class="scheduler-app" :aria-busy="busy">
    <div class="card mb-3 d-print-none">
      <div class="card-body p-3">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
          <div class="t-choice d-flex gap-2 flex-wrap align-items-center">
            <label for="t-category" class="fw-semibold mb-0">Kategori</label>
            <select id="t-category" class="form-select w-auto" :value="state.selectedCategoryId" :disabled="busy" @change="choose(Number($event.target.value))">
              <option v-if="!state.categories.length" disabled>Belum ada kategori</option>
              <option v-for="cat in state.categories" :key="cat.id" :value="cat.id">{{ cat.name }}{{ gender[cat.gender] && !/putra|putri|campuran/i.test(cat.name) ? ' · '+gender[cat.gender] : '' }}</option>
            </select>
            <button class="btn btn-falcon-default" title="Perbarui data" aria-label="Perbarui data" :disabled="busy" @click="reload"><span class="fas fa-sync-alt"></span></button>
          </div>
          <div class="d-flex gap-2 flex-wrap">
            <button class="btn btn-falcon-default" @click="openSettings" :disabled="busy">Lapangan & waktu</button>
            <button class="btn btn-primary" :disabled="busy || !activeCategory" @click="openConfig">+ Atur babak</button>
          </div>
        </div>
        <div v-if="activeCategory" class="t-stats mt-3">
          <button @click="tab='teams'"><strong>{{ eligible.length }}</strong>Tim tersedia</button>
          <button @click="showSchedule('all')"><strong>{{ playable.length }}</strong>Pertandingan</button>
          <button @click="showSchedule('pending')"><strong :class="pending ? 'text-warning' : ''">{{ pending }}</strong>Belum terjadwal</button>
          <button @click="showSchedule('finished')"><strong class="text-success">{{ finished }}</strong>Selesai</button>
        </div>
        <div v-if="playable.length" class="progress mt-2" style="height:5px" role="progressbar" :aria-valuenow="finished" :aria-valuemax="playable.length" aria-label="Pertandingan selesai">
          <div class="progress-bar bg-success" :style="{width: finished/playable.length*100+'%'}"></div>
        </div>
        <div v-if="state.error || state.successMessage" :class="['alert mt-3 mb-0 py-2', state.error?'alert-danger':'alert-success']" role="alert">
          {{ state.error || state.successMessage }} <button class="btn-close float-end" aria-label="Tutup" @click="clearMessages"></button>
        </div>
        <nav class="t-navigation nav nav-pills mt-3 gap-1" aria-label="Tampilan turnamen" v-if="activeCategory">
          <button v-for="(label,key) in tabs" :key="key" class="nav-link" :class="{active:tab===key}" :aria-pressed="tab===key" @click="tab=key">{{ label }}</button>
        </nav>
      </div>
    </div>
    <div v-if="state.loading" class="card card-body text-center" role="status">Memuat turnamen…</div>
    <div v-else-if="!activeCategory" class="card card-body text-center">Buka menu Kategori untuk menambahkan kategori kompetisi.</div>
    <template v-else>
      <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-3">
        <div><h2 class="h5 mb-1">{{ tabs[tab] }} · {{ activeCategory.name }}</h2>
          <span class="fs-10">{{ state.courts.length }} lapangan aktif · {{ state.settings.start_time?.slice(0,5) }}–{{ state.settings.end_time_daily?.slice(0,5) }} WIB · Jeda {{ state.settings.break_between_games }} menit</span>
        </div>
        <div class="d-print-none d-flex flex-wrap gap-2">
          <button v-if="tab==='schedule'" class="btn btn-outline-primary" @click="confirmRecalculateSchedule" :disabled="busy || !state.courts.length || !state.games.some(movable)">Susun ulang jadwal</button>
          <button v-if="tab==='bracket' && bracketNodes.length" class="btn btn-outline-primary" :disabled="busy || knockoutLocked" @click="openSeed">Tempatkan tim</button>
          <a v-if="tab==='pools' && pools.length" :href="apiBase+'/export/standings-csv?phase_id='+poolPhase.id" class="btn btn-falcon-default" download>Unduh klasemen</a>
          <button v-if="state.games.length" class="btn btn-falcon-default" @click="printView">Cetak</button>
        </div>
      </div>
      <StandingsStrip v-if="tab==='pools'||tab==='bracket'" :pools="pools" :final-node="finalNode" :third-place-node="thirdPlaceNode" />
      <div v-if="tab==='teams'" class="card card-body">
        <p v-if="!state.participants.length" class="mb-0">Belum ada tim. Periksa pendaftaran peserta untuk kategori ini.</p>
        <div v-for="p in state.participants" :key="p.id" class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom py-2">
          <strong class="text-break">{{ p.team_name }}</strong><span class="badge" :class="eligible.includes(p)?'bg-primary-subtle text-primary':'bg-secondary'">{{ statuses[p.status] || p.status }}</span>
        </div>
      </div>
      <BracketCanvas v-else-if="tab==='bracket' && bracketNodes.length" :nodes="bracketNodes" @open-score="openScore" />
      <PoolStage v-else-if="tab==='pools' && pools.length" :phase="poolPhase" :games="state.games"
        @open-score="openScore" @swap-seeds="({poolId,teamIdA,teamIdB})=>swapSeeds(poolId,teamIdA,teamIdB)" @reset-phase="confirmPhaseReset" />
      <ScheduleBoard v-else-if="tab==='schedule'" v-model:filter="filter" :games="state.games" :courts="state.courts" :busy="busy"
        @edit="editGame" @score="openScore" @settings="openSettings" />
      <div v-else class="card card-body text-center py-4">
        <h3 class="h5">{{ tab==='bracket'?'Belum ada bagan gugur':'Belum ada pembagian grup' }}</h3>
        <p>{{ eligible.length }} tim tersedia di kategori ini. Atur babak untuk menyusun pertandingan.</p>
        <button class="btn btn-primary align-self-center" @click="openConfig">Atur babak</button>
      </div>
      <div v-if="state.phases.length" class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2 d-print-none">
        <small>{{ protectedResults ? 'Hasil atau laga berjalan mengunci penghapusan bagan.' : 'Penghapusan hanya berlaku untuk kategori terpilih.' }}</small>
        <button class="btn btn-sm btn-outline-danger" @click="confirmReset" :disabled="busy || protectedResults || !state.games.length">Hapus bagan kategori</button>
      </div>
    </template>

    <ConfigPanel v-if="modal==='config'" :loading="busy" :error="state.error" :total-participants="eligible.length" :initial-type="tab==='bracket'?'knockout':'pool'" @close="close" @submit="configure" />
    <ScoreInput v-if="modal==='score'" :show="true" :game="game" :error="state.error" :loading="busy" :is-knockout="game.tournament_phase_id!==poolPhase?.id" @close="close" @submit="saveScore" />

    <dialog ref="dialog" class="t-dialog" aria-label="Pengaturan turnamen" @cancel="busy ? $event.preventDefault() : close()">
      <form @submit.prevent="submitDialog">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="h5 m-0">{{ dialogTitle }}</h2>
          <button class="btn-close" type="button" aria-label="Tutup" @click="close" :disabled="busy"></button>
        </div>
        <div v-if="modal==='game'">
          <p class="fw-semibold">{{ game.match_label }} · {{ teamName(game,'a') }} vs {{ teamName(game,'b') }}</p>
          <label class="form-label" for="t-court">Lapangan</label>
          <select class="form-select mb-3" id="t-court" v-model="courtId">
            <option :value="null">Belum ditentukan</option>
            <option v-for="c in state.courts" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
          <label class="form-label" for="t-time">Tanggal dan waktu (WIB)</label>
          <input id="t-time" type="datetime-local" class="form-control" v-model="gameTime">
        </div>
        <div v-if="modal==='seed'">
          <p>Urutkan tim dari unggulan pertama. Slot kosong di akhir menjadi bye. Isi minimal {{ Math.floor(seeds.length/2)+1 }} tim.</p>
          <div v-for="(_,i) in seeds" :key="i" class="d-flex gap-2 align-items-center mb-2">
            <label :for="'seed-'+i">#{{ i+1 }}</label>
            <select class="form-select" :id="'seed-'+i" v-model="seeds[i]">
              <option :value="null">Kosong</option>
              <option v-for="p in eligible" :key="p.id" :value="p.id" :disabled="seeds.includes(p.id) && seeds[i]!==p.id">{{ p.team_name }}</option>
            </select>
          </div>
        </div>
        <div v-if="modal==='settings'">
          <p class="alert alert-info py-2">Lapangan, jam bermain, dan istirahat berlaku untuk semua kategori event.</p>
          <h3 class="h6">Lapangan aktif</h3>
          <div v-if="!allCourts.length">Tambahkan lapangan dari menu venue event.</div>
          <label class="d-block mb-2" v-for="c in allCourts" :key="c.id"><input type="checkbox" class="form-check-input me-2" v-model="settings.venue_court_ids" :value="c.id">{{ c.name }}</label>
          <div class="row g-2 my-3">
            <label class="col-6">Mulai (WIB)<input class="form-control" type="time" v-model="settings.start_time" required></label>
            <label class="col-6">Selesai (WIB)<input class="form-control" type="time" v-model="settings.end_time_daily" required></label>
            <label class="col-6">Jeda (menit)<input class="form-control" type="number" min="0" max="1440" v-model.number="settings.break_between_games" required></label>
            <label v-for="(name,key) in durations" class="col-6" :key="key">{{ name }} (menit)<input class="form-control" type="number" min="1" max="1440" v-model.number="settings.durations[key]" required></label>
          </div>
          <h3 class="h6">Istirahat</h3>
          <div v-for="b in state.breaks" :key="b.id" class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-1">
            <span>{{ b.label || 'Istirahat' }} · {{ b.date }} · {{ b.start_time.slice(0,5) }}–{{ b.end_time.slice(0,5) }}</span>
            <button type="button" class="btn btn-link text-danger" :disabled="busy" @click="removeBreak(b)">Hapus</button>
          </div>
          <div class="row g-2 my-2">
            <label class="col-sm-6">Nama<input class="form-control" v-model="pause.label" placeholder="Istirahat"></label>
            <label class="col-sm-6">Tanggal<input class="form-control" type="date" v-model="pause.date"></label>
            <label class="col-6">Mulai<input class="form-control" type="time" v-model="pause.start_time"></label>
            <label class="col-6">Selesai<input class="form-control" type="time" v-model="pause.end_time"></label>
          </div>
          <button type="button" class="btn btn-outline-primary" :disabled="busy || !pause.date || !pause.start_time || !pause.end_time" @click="addBreak">Simpan istirahat sekarang</button>
        </div>
        <p v-if="state.error" class="alert alert-danger mt-2" role="alert">{{ state.error }}</p>
        <div class="d-flex justify-content-end gap-2 mt-3">
          <button type="button" class="btn btn-falcon-default" @click="close" :disabled="busy">Tutup</button>
          <button class="btn btn-primary" :disabled="busy">{{ busy?'Menyimpan…':'Simpan' }}</button>
        </div>
      </form>
    </dialog>
  </div>
</template>

<script setup>
import {computed, nextTick, onMounted, ref} from 'vue';
import {useScheduler} from '../composables/useScheduler';
import {movable, teamName, unscheduled} from '../schedule';
import ScheduleBoard from './ScheduleBoard.vue';
import BracketCanvas from './BracketCanvas.vue';
import PoolStage from './PoolStage.vue';
import StandingsStrip from './StandingsStrip.vue';
import ConfigPanel from './ConfigPanel.vue';
import ScoreInput from './ScoreInput.vue';

const props = defineProps({apiBase:String, eventId:[Number,String]});
const {state, activeCategory, pools, poolPhase, knockoutPhase, bracketNodes, clearMessages, loadConfig, setup, swapSeeds, seed, resetPhase, resetAll, recalculateSchedule, updateGame, finalizeGame, saveSettings, storeBreak, destroyBreak} = useScheduler(props.apiBase,props.eventId);
const tabs = {teams:'Peserta',pools:'Grup & klasemen',bracket:'Bagan gugur',schedule:'Jadwal & lapangan'};
const statuses = {registered:'Terdaftar',verified:'Terverifikasi',confirmed:'Terkonfirmasi',attended:'Hadir',cancelled:'Batal',waiting_list:'Daftar tunggu',rejected:'Ditolak',revision_needed:'Perlu revisi',pending_payment:'Menunggu pembayaran'};
const gender = {male:'Putra',female:'Putri',mixed:'Campuran'};
const durations = {pool:'Grup',knockout:'Gugur',placement:'Peringkat'};
const tab = ref('teams');
const filter = ref('all');
const modal = ref('');
const dialog = ref(null);
const game = ref(null);
const gameTime = ref('');
const courtId = ref(null);
const settings = ref({});
const pause = ref({});
const seeds = ref([]);
const allCourts = computed(()=>state.allCourts.length ? state.allCourts : state.courts);
const busy = computed(()=>state.loading || state.actionLoading);
const eligible = computed(()=>state.participants.filter(p=>!['cancelled','rejected','revision_needed','waiting_list'].includes(p.status)));
const playable = computed(()=>state.games.filter(g=>!g.is_bye && !['cancelled','bye'].includes(g.game_status)));
const pending = computed(()=>playable.value.filter(unscheduled).length);
const finished = computed(()=>playable.value.filter(g=>g.game_status==='finished').length);
const isProtected = g=>['ongoing','live','finished'].includes(g.game_status);
const protectedResults = computed(()=>state.games.some(isProtected));
const knockoutLocked = computed(()=>state.games.some(g=>g.tournament_phase_id===knockoutPhase.value?.id && isProtected(g)));
const finalNode = computed(()=>bracketNodes.value.find(n=>n.phase==='knockout' && !n.next_node_id));
const thirdPlaceNode = computed(()=>bracketNodes.value.find(n=>n.phase==='third_place'));
const dialogTitle = computed(()=>({settings:'Lapangan & waktu event',game:'Atur jadwal pertandingan',seed:'Unggulan babak gugur'})[modal.value]);
const printView = ()=>window.print();

async function choose(id) {
  if (await loadConfig(id)) {
    tab.value = pools.value.length ? 'pools' : bracketNodes.value.length ? 'bracket' : state.games.length ? 'schedule' : 'teams';
    filter.value = 'all';
  }
}
onMounted(()=>choose(null));
const reload = ()=>loadConfig();
const showSchedule = value=>{filter.value=value; tab.value='schedule';};
const close = ()=>{if (!busy.value) {modal.value=''; dialog.value?.close();}};
async function open(name) {
  clearMessages();
  modal.value=name;
  await nextTick();
  if (['settings','game','seed'].includes(name)) dialog.value.showModal();
}
const openConfig = ()=>open('config');
async function configure(payload) {
  const existing = state.phases.find(p=>p.phase_type===payload.phase_type);
  if (existing?.games?.length && !confirm('Susun ulang '+existing.name+'? Jadwal dan penempatan tim babak ini akan diganti.')) return;
  if (await setup(payload)) {
    close();
    tab.value = {pool:'pools',knockout:'bracket',placement:'schedule'}[payload.phase_type];
  }
}
function openScore(target) {
  if (!target.team_a_id || !target.team_b_id || target.is_bye || ['bye','cancelled'].includes(target.game_status)) {
    state.error='Pastikan kedua tim sudah ditempatkan dan laga tidak dibatalkan.';
    return;
  }
  game.value=target;
  open('score');
}
async function saveScore({gameId,scoreA,scoreB}) {
  if (await finalizeGame(gameId,scoreA,scoreB)) close();
}
function editGame(target,court) {
  if (!movable(target)) return;
  game.value=target;
  courtId.value=court === undefined ? target.venue_court_id ?? null : court;
  gameTime.value=target.game_time?.slice(0,16) || '';
  open('game');
}
function openSettings() {
  const data=state.settings;
  const defaults=data.durations?.default ?? data.durations?.game ?? 60;
  settings.value={start_time:data.start_time.slice(0,5), end_time_daily:data.end_time_daily.slice(0,5),
    break_between_games:data.break_between_games, venue_court_ids:state.courts.map(c=>c.id),
    durations:{pool:defaults,knockout:defaults,placement:defaults,...data.durations}};
  pause.value={label:'',date:state.event.starts_at?.slice(0,10)||'',start_time:'12:00',end_time:'13:00'};
  open('settings');
}
async function addBreak() {
  if (await storeBreak(pause.value)) pause.value.label='';
}
function removeBreak(b) {
  if (confirm('Hapus istirahat '+b.date+' untuk seluruh event?')) destroyBreak(b.id);
}
function openSeed() {
  const count=bracketNodes.value.filter(n=>n.phase==='knockout' && n.round===1).length*2;
  seeds.value=Array(count).fill(null);
  const ordered=bracketNodes.value.filter(n=>n.phase==='knockout' && n.round===1).sort((a,b)=>a.match_order-b.match_order);
  let slots=[1,2];
  while (slots.length<count) slots=slots.flatMap(n=>[n,slots.length*2+1-n]);
  ordered.forEach((node,i)=>{
    seeds.value[slots[i*2]-1]=node.game?.team_a_id ?? null;
    seeds.value[slots[i*2+1]-1]=node.game?.team_b_id ?? null;
  });
  if (!seeds.value.some(Boolean) && !pools.value.length && eligible.value.length<=count) {
    eligible.value.forEach((team,i)=>{seeds.value[i]=team.id;});
  }
  if (!seeds.value.some(Boolean) && pools.value.length*2===count && poolPhase.value.games.every(g=>g.game_status==='finished')) {
    const teams=pools.value.map(pool=>pool.teams.slice().sort((a,b)=>a.rank-b.rank));
    ordered.forEach((node,i)=>{
      const opposite=i % 2 ? i-1 : i+1;
      seeds.value[slots[i*2]-1]=teams[i][0]?.event_participant_id ?? null;
      seeds.value[slots[i*2+1]-1]=teams[opposite]?.[1]?.event_participant_id ?? null;
    });
  }
  open('seed');
}
async function submitDialog() {
  if (busy.value) return;
  if (modal.value==='seed') {
    const chosen=seeds.value.filter(Boolean);
    if (chosen.length<=seeds.value.length/2 || seeds.value.slice(0,chosen.length).includes(null)) {
      state.error='Isi unggulan secara berurutan hingga lebih dari setengah kapasitas bagan.';
      return;
    }
    if (!confirm('Terapkan urutan unggulan ke babak pertama?')) return;
    if (await seed(chosen)) close();
  } else if (modal.value==='settings') {
    if (await saveSettings(settings.value)) close();
  } else if (await updateGame(game.value.id,{venue_court_id:courtId.value,game_time:gameTime.value || null})) close();
}
const confirmRecalculateSchedule = async () => {
  if (confirm('Susun ulang jadwal kategori terpilih? Waktu dan lapangan laga yang belum dimulai dapat berubah.')) await recalculateSchedule();
};
function confirmReset() {
  if (confirm('Hapus bagan, grup, dan jadwal babak kategori '+activeCategory.value.name+'? Tindakan ini tidak bisa dibatalkan.')) resetAll();
}
function confirmPhaseReset(id) {
  if (confirm('Kosongkan grup dan jadwal babak ini? Tindakan ini tidak bisa dibatalkan.')) resetPhase(id);
}
</script>

<style scoped>
.scheduler-app {min-width:0;overflow-wrap:anywhere;padding-bottom:3rem}
.t-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.6rem}
.t-stats button{text-align:left;padding:.75rem 1rem;border-radius:.5rem;background:var(--falcon-tertiary-bg,#839cb715);border:1px solid var(--falcon-border-color,#cdd8e5);color:inherit;font-size:.8rem}
.t-stats button:hover{border-color:#2c7be5}
.t-stats strong{display:block;font-size:1.45rem;font-variant-numeric:tabular-nums}
.scheduler-app .nav-link{font-size:.86rem;padding:.55rem .8rem}
.scheduler-app select{max-width:100%}
.t-dialog{border:0;border-radius:.8rem;padding:1.4rem;background:var(--falcon-body-bg,white);color:inherit;width:min(92vw,36rem);max-height:90dvh}
.t-dialog::backdrop{background:#07172e99}
.t-dialog label{font-size:.87rem;font-weight:600}
@media(max-width:767px){.t-stats{grid-template-columns:1fr 1fr}.t-stats button{padding:.55rem}.scheduler-app .t-navigation{display:grid!important;grid-template-columns:1fr 1fr;white-space:normal}.scheduler-app .nav-link{width:100%;font-size:.82rem;padding:.55rem .2rem}.t-choice{width:100%}.t-choice select{min-width:0;flex:1}.scheduler-app .btn{min-height:42px}}
@media print{.scheduler-app{padding-bottom:0}}
</style>
