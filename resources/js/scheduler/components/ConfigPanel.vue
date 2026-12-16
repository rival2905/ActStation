<template>
  <dialog ref="dialog" class="phase-form" @cancel.prevent="!loading && emit('close')">
    <form @submit.prevent="submit">
      <header class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h5 mb-0">Atur babak</h2>
        <button class="btn-close" type="button" :disabled="loading" @click="emit('close')" aria-label="Tutup"></button>
      </header>
      <div class="d-flex flex-wrap gap-2 mb-3">
        <button v-for="(title,key) in types" :key="key" type="button" class="btn flex-fill" :aria-pressed="type===key" :class="type===key?'btn-primary':'btn-falcon-default'" @click="type=key; name=title">{{ title }}</button>
      </div>
      <label class="form-label" for="phaseName">Nama babak</label>
      <input id="phaseName" v-model.trim="name" maxlength="255" class="form-control mb-3" required>
      <div v-if="type==='pool'">
        <div class="row g-2">
          <label class="col-6">Jumlah grup<input id="poolCount" v-model.number="count" class="form-control" type="number" min="1" :max="maxGroups" required></label>
          <label class="col-6">Putaran<select class="form-select" v-model.number="rounds"><option :value="1">Sekali bertemu</option><option :value="2">Kandang & tandang</option></select></label>
        </div>
        <p class="alert alert-info mt-3" v-if="count>0 && count<=maxGroups && Number.isInteger(count)">
          {{ totalParticipants }} tim · {{ distribution }} tim per grup · <strong>{{ matches }} pertandingan</strong>
        </p>
        <p class="alert alert-warning mt-3" v-else>Setiap grup memerlukan minimal dua tim. Tersedia {{ totalParticipants }} tim.</p>
      </div>
      <div v-if="type==='knockout'">
        <label class="form-label" for="bracketSize">Kapasitas bagan</label>
        <select id="bracketSize" class="form-select mb-3" v-model.number="size">
          <option v-for="n in [2,4,8,16,32,64,128]" :key="n" :value="n">{{ n }} tim</option>
        </select>
        <label v-if="size>=4"><input class="form-check-input me-2" type="checkbox" v-model="third">Perebutan juara 3</label>
        <p class="form-text">Setelah bagan dibuat, pilih Tempatkan tim untuk mengisi unggulan dan memeriksa tim yang lolos.</p>
      </div>
      <div v-if="type==='placement'">
        <p>Perebutan peringkat 5–8 menggunakan tim yang kalah di perempat final.</p>
        <label><input type="checkbox" class="form-check-input me-2" v-model="seventh">Sertakan laga peringkat 7</label>
      </div>
      <p v-if="error" role="alert" class="alert alert-danger mt-2">{{ error }}</p>
      <div class="d-flex justify-content-end gap-2 mt-3">
        <button type="button" class="btn btn-falcon-default" :disabled="loading" @click="emit('close')">Batal</button>
        <button class="btn btn-primary" :disabled="loading || !name || (type==='pool' && maxGroups<1)">Susun babak</button>
      </div>
    </form>
  </dialog>
</template>
<script setup>
import {computed,onMounted,ref} from 'vue';
const props=defineProps({initialType:String,loading:Boolean,totalParticipants:Number,error:String});
const emit=defineEmits(['close','submit']);
const dialog=ref(null);
const types={pool:'Grup',knockout:'Gugur',placement:'Peringkat'};
const type=ref(props.initialType);
const name=ref(types[type.value]);
const maxGroups=computed(()=>Math.min(64,Math.floor(props.totalParticipants/2)));
const count=ref(Math.max(1,Math.ceil(props.totalParticipants/4)));
const rounds=ref(1);
const size=ref([2,4,8,16,32,64,128].find(n=>n>=props.totalParticipants)||128);
const third=ref(true);
const seventh=ref(true);
const distribution=computed(()=>[...new Set([Math.floor(props.totalParticipants/count.value),Math.ceil(props.totalParticipants/count.value)])].join('–'));
const matches=computed(()=>{
  const n=Math.floor(props.totalParticipants/count.value);
  return rounds.value*(count.value*n*(n-1)/2 + (props.totalParticipants%count.value)*n);
});
function submit(){
  const config=type.value==='pool'?{pool_count:count.value,round_robin_count:rounds.value,team_count:props.totalParticipants,point_win:2,point_draw:1,point_lose:0}:
    type.value==='knockout'?{bracket_size:size.value,third_place_match:size.value>=4 && third.value}:
    {positions:seventh.value?[5,7]:[5]};
  emit('submit',{phase_type:type.value,name:name.value,config});
}
onMounted(()=>dialog.value.showModal());
</script>
<style scoped>
.phase-form{color:inherit;border:0;border-radius:.8rem;padding:1.4rem;width:min(34rem,94vw);background:var(--falcon-body-bg,white)}
.phase-form::backdrop{background:#07172e99}
</style>
