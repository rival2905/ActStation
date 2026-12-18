<template>
  <dialog ref="dialog" class="phase-form p-0 overflow-hidden" @cancel.prevent="!loading && emit('close')">
    <form @submit.prevent="submit" class="d-flex flex-column" style="max-height: 90dvh;">
      <header class="px-3 py-2 px-sm-4 py-sm-3 bg-body-tertiary border-bottom d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 min-w-0">
          <div class="bg-primary-subtle text-primary rounded d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
            <span class="fas fa-sliders-h" aria-hidden="true"></span>
          </div>
          <div class="min-w-0">
            <h2 class="h6 mb-0 fw-bold text-900">Atur Babak Kompetisi</h2>
            <div class="fs-11 text-600 text-truncate">{{ totalParticipants }} tim memenuhi syarat pada kategori ini</div>
          </div>
        </div>
        <button class="btn-close flex-shrink-0" type="button" :disabled="loading" @click="emit('close')" aria-label="Tutup"></button>
      </header>

      <div class="p-3 p-sm-4 overflow-y-auto flex-grow-1">
        <div class="mb-3">
          <label class="form-label fs-10 fw-semi-bold text-800 mb-2">Pilih Format Babak</label>
          <div class="row g-2">
            <div v-for="item in formatOptions" :key="item.key" class="col-12 col-sm-4">
              <button
                type="button"
                class="btn w-100 h-100 text-start p-2 border rounded-2 transition-base"
                :aria-pressed="type === item.key"
                :class="type === item.key ? 'border-primary bg-primary-subtle text-900 shadow-sm' : 'btn-falcon-default'"
                @click="selectType(item.key)"
              >
                <div class="d-flex align-items-center gap-2 mb-1">
                  <span :class="[item.icon, type === item.key ? 'text-primary' : 'text-600']" aria-hidden="true"></span>
                  <span class="fw-bold fs-10">{{ item.title }}</span>
                </div>
                <div class="fs-11 text-600 lh-sm">{{ item.desc }}</div>
              </button>
            </div>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label fs-10 fw-semi-bold" for="phaseName">Nama Babak <span class="text-danger">*</span></label>
          <input id="phaseName" v-model.trim="name" maxlength="255" class="form-control form-control-sm" required placeholder="Contoh: Penyisihan Grup / Babak Gugur">
        </div>

        <div v-if="type === 'pool'" class="border rounded p-3 bg-body-tertiary">
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label fs-10 fw-semi-bold" for="poolCount">Jumlah Grup</label>
              <input id="poolCount" v-model.number="count" class="form-control form-control-sm" type="number" min="1" :max="Math.max(1, maxGroups)" required>
            </div>
            <div class="col-6">
              <label class="form-label fs-10 fw-semi-bold" for="poolRounds">Putaran</label>
              <select id="poolRounds" class="form-select form-select-sm" v-model.number="rounds">
                <option :value="1">Sekali bertemu</option>
                <option :value="2">Kandang &amp; tandang</option>
              </select>
            </div>
          </div>

          <div class="alert alert-subtle-info py-2 px-3 mt-3 mb-0 fs-10" v-if="count > 0 && count <= maxGroups && Number.isInteger(count)">
            <span class="fas fa-info-circle me-1" aria-hidden="true"></span>
            <strong>{{ totalParticipants }}</strong> tim dibagi ke <strong>{{ count }}</strong> grup ({{ distribution }} tim/grup) · <strong>{{ matches }} pertandingan</strong>.
          </div>
          <div class="alert alert-subtle-warning py-2 px-3 mt-3 mb-0 fs-10" v-else>
            <span class="fas fa-exclamation-triangle me-1" aria-hidden="true"></span>
            Setiap grup memerlukan minimal 2 tim. Tersedia {{ totalParticipants }} tim (maksimal {{ Math.max(0, maxGroups) }} grup).
          </div>
        </div>

        <div v-if="type === 'knockout'" class="border rounded p-3 bg-body-tertiary">
          <div class="mb-2">
            <label class="form-label fs-10 fw-semi-bold" for="bracketSize">Jumlah Tim / Peserta Bagan (Bebas 2–128)</label>
            <div class="input-group input-group-sm">
              <input
                id="bracketSize"
                v-model.number="size"
                type="number"
                min="2"
                max="128"
                step="1"
                class="form-control"
                required
              >
              <span class="input-group-text">tim</span>
            </div>
            <div class="d-flex flex-wrap gap-1 mt-2">
              <button
                v-if="totalParticipants >= 2"
                type="button"
                class="btn btn-xs"
                :class="size === totalParticipants ? 'btn-primary' : 'btn-falcon-primary'"
                @click="size = Math.min(128, totalParticipants)"
              >
                Sesuai peserta ({{ totalParticipants }})
              </button>
              <button
                v-for="preset in [3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 16]"
                :key="preset"
                type="button"
                class="btn btn-xs"
                :class="size === preset ? 'btn-primary' : 'btn-falcon-default'"
                @click="size = preset"
              >
                {{ preset }}
              </button>
            </div>
          </div>

          <div v-if="validKnockoutSize" class="alert alert-subtle-info py-2 px-3 mt-2 mb-0 fs-10">
            <span class="fas fa-sitemap me-1" aria-hidden="true"></span>
            <template v-if="byeCount === 0">
              Bagan <strong>{{ clampedSize }} tim</strong> · {{ roundCount }} ronde · <strong>{{ playableCount }}</strong> pertandingan aktif · Tanpa BYE.
            </template>
            <template v-else>
              Bagan <strong>{{ clampedSize }} tim</strong> · <strong>{{ playableCount }}</strong> pertandingan aktif · <strong>{{ byeCount }} unggulan teratas</strong> (#1–#{{ byeCount }}) langsung masuk babak berikutnya (BYE).
            </template>
          </div>

          <div v-if="size >= 4" class="form-check mt-2">
            <input id="thirdPlaceMatch" class="form-check-input" type="checkbox" v-model="third">
            <label class="form-check-label fs-10" for="thirdPlaceMatch">Sertakan perebutan juara 3</label>
          </div>

          <div v-if="oversizedBracket" class="alert alert-subtle-warning py-2 px-3 mt-3 mb-0 fs-10">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
              <div>
                <span class="fas fa-exclamation-triangle me-1" aria-hidden="true"></span>
                Struktur <strong>{{ normalizedBracketSize }} slot</strong> butuh minimal <strong>{{ Math.floor(normalizedBracketSize / 2) + 1 }}</strong> tim agar dapat diisi. Saat ini tersedia <strong>{{ totalParticipants }}</strong> tim.
              </div>
              <button type="button" class="btn btn-xs btn-warning text-dark flex-shrink-0" @click="size = recommendedSize">
                Gunakan {{ recommendedSize }} tim
              </button>
            </div>
          </div>

          <p class="form-text fs-11 mt-2 mb-0">Setelah bagan dibuat, klik <strong>Tempatkan tim</strong> untuk mengatur unggulan atau biarkan urutan otomatis.</p>
        </div>

        <div v-if="type === 'placement'" class="border rounded p-3 bg-body-tertiary">
          <p class="fs-10 text-700 mb-2">Perebutan peringkat 5–8 menggunakan tim yang kalah pada babak perempat final (minimal bagan gugur 8 tim).</p>
          <div class="form-check">
            <input id="includeSeventh" type="checkbox" class="form-check-input" v-model="seventh">
            <label class="form-check-label fs-10" for="includeSeventh">Sertakan laga peringkat 7</label>
          </div>
        </div>

        <div v-if="error" role="alert" class="alert alert-danger py-2 px-3 mt-3 mb-0 fs-10">{{ error }}</div>
      </div>

      <footer class="px-3 py-2 px-sm-4 py-sm-3 bg-body-tertiary border-top d-flex justify-content-end gap-2">
        <button type="button" class="btn btn-sm btn-falcon-default" :disabled="loading" @click="emit('close')">Batal</button>
        <button type="submit" class="btn btn-sm btn-primary" :disabled="loading || !name || (type === 'pool' && (maxGroups < 1 || !Number.isInteger(count) || count < 1 || count > maxGroups)) || (type === 'knockout' && !validKnockoutSize)">
          <span v-if="loading" class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
          Susun Babak
        </button>
      </footer>
    </form>
  </dialog>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';

const props = defineProps({
  initialType: String,
  loading: Boolean,
  totalParticipants: Number,
  error: String,
});
const emit = defineEmits(['close', 'submit']);

const dialog = ref(null);
const formatOptions = [
  { key: 'pool', title: 'Grup', icon: 'fas fa-table', desc: 'Setengah/penuh kompetisi + klasemen' },
  { key: 'knockout', title: 'Gugur', icon: 'fas fa-sitemap', desc: 'Sistem eliminasi langsung' },
  { key: 'placement', title: 'Peringkat', icon: 'fas fa-medal', desc: 'Perebutan posisi 5–8' },
];
const types = { pool: 'Grup', knockout: 'Gugur', placement: 'Peringkat' };
const type = ref(props.initialType || 'knockout');
const name = ref(types[type.value] || 'Gugur');
const maxGroups = computed(() => Math.min(64, Math.floor((props.totalParticipants || 0) / 2)));
const count = ref(Math.max(1, Math.min(Math.max(1, Math.floor((props.totalParticipants || 0) / 2)), Math.ceil((props.totalParticipants || 0) / 4))));
const rounds = ref(1);
const recommendedSize = computed(() => Math.max(2, Math.min(128, props.totalParticipants || 2)));
const size = ref(Math.max(2, Math.min(128, props.totalParticipants || 8)));
const third = ref(true);
const seventh = ref(true);

const validKnockoutSize = computed(() => Number.isInteger(size.value) && size.value >= 2 && size.value <= 128);
const clampedSize = computed(() => (validKnockoutSize.value ? size.value : Math.max(2, Math.min(128, Math.floor(Number(size.value) || 2)))));
const normalizedBracketSize = computed(() => {
  let p = 2;
  while (p < clampedSize.value) p *= 2;
  return p;
});
const byeCount = computed(() => Math.max(0, normalizedBracketSize.value - clampedSize.value));
const roundCount = computed(() => Math.round(Math.log2(normalizedBracketSize.value)));
const playableCount = computed(() => Math.max(0, clampedSize.value - 1) + (clampedSize.value >= 4 && third.value ? 1 : 0));

const oversizedBracket = computed(() => {
  return (props.totalParticipants || 0) >= 2 && (props.totalParticipants || 0) <= Math.floor(normalizedBracketSize.value / 2);
});

const distribution = computed(() => [...new Set([Math.floor(props.totalParticipants / count.value), Math.ceil(props.totalParticipants / count.value)])].join('–'));
const matches = computed(() => {
  const n = Math.floor(props.totalParticipants / count.value);
  return rounds.value * (count.value * n * (n - 1) / 2 + (props.totalParticipants % count.value) * n);
});

function selectType(key) {
  type.value = key;
  name.value = types[key];
}

function submit() {
  const config = type.value === 'pool'
    ? { pool_count: count.value, round_robin_count: rounds.value, team_count: props.totalParticipants, point_win: 2, point_draw: 1, point_lose: 0 }
    : type.value === 'knockout'
      ? { bracket_size: size.value, team_count: size.value, third_place_match: size.value >= 4 && third.value }
      : { positions: seventh.value ? [5, 7] : [5] };
  emit('submit', { phase_type: type.value, name: name.value, config });
}

onMounted(() => dialog.value.showModal());
</script>

<style scoped>
.phase-form {
  color: inherit;
  border: 1px solid var(--falcon-border-color, #d8e2ef);
  border-radius: .75rem;
  width: min(38rem, 94vw);
  max-height: 90dvh;
  background: var(--falcon-body-bg, #ffffff);
  box-shadow: 0 1rem 2.5rem rgba(11, 23, 39, 0.22);
}
.phase-form::backdrop {
  background: rgba(7, 23, 46, 0.6);
}
</style>
