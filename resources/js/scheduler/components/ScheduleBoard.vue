<template>
  <div class="card shadow-sm border mb-3">
    <!-- Top Controls & View Switcher -->
    <div class="card-header bg-body-tertiary py-2 px-3 border-bottom d-print-none">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <div class="btn-group btn-group-sm" role="group" aria-label="Mode tampilan jadwal">
            <button
              type="button"
              class="btn"
              :class="viewMode === 'matrix' ? 'btn-primary' : 'btn-falcon-default'"
              :disabled="!courts.length"
              @click="viewMode = 'matrix'"
            >
              <span class="fas fa-th me-1" aria-hidden="true"></span>Matriks Waktu
            </button>
            <button
              type="button"
              class="btn"
              :class="viewMode === 'board' ? 'btn-primary' : 'btn-falcon-default'"
              @click="viewMode = 'board'"
            >
              <span class="fas fa-columns me-1" aria-hidden="true"></span>Papan Lapangan
            </button>
            <button
              type="button"
              class="btn"
              :class="viewMode === 'list' ? 'btn-primary' : 'btn-falcon-default'"
              @click="viewMode = 'list'"
            >
              <span class="fas fa-list me-1" aria-hidden="true"></span>Daftar Tabel
            </button>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-1 fs-11">
            <span class="badge rounded-pill badge-subtle-success">{{ scheduledCount }} Terjadwal</span>
            <span v-if="unscheduledList.length" class="badge rounded-pill badge-subtle-warning">{{ unscheduledList.length }} Belum terjadwal</span>
            <span v-if="conflictCount" class="badge rounded-pill badge-subtle-danger">
              <span class="fas fa-exclamation-triangle me-1" aria-hidden="true"></span>{{ conflictCount }} Bentrok
            </span>
          </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-1">
          <button
            type="button"
            class="btn btn-xs btn-primary"
            :disabled="busy || !courts.length || !games.some(movable)"
            @click="emit('recalculate')"
          >
            <span class="fas fa-magic me-1" aria-hidden="true"></span>Susun Otomatis
          </button>
          <button type="button" class="btn btn-xs btn-falcon-default" @click="emit('settings')">
            <span class="fas fa-cog me-1" aria-hidden="true"></span>Lapangan &amp; Waktu
          </button>
        </div>
      </div>

      <!-- Search & Filter Toolbar -->
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm" style="max-width: 17rem;">
          <span class="input-group-text bg-body text-600"><span class="fas fa-search fs-11" aria-hidden="true"></span></span>
          <input class="form-control shadow-none" type="search" placeholder="Cari tim, laga, tanggal..." aria-label="Cari pertandingan" v-model="query">
        </div>
        <select class="form-select form-select-sm w-auto" aria-label="Status pertandingan" v-model="filter">
          <option value="all">Semua laga</option>
          <option value="pending">Belum terjadwal</option>
          <option value="scheduled">Sudah terjadwal</option>
          <option value="finished">Selesai</option>
        </select>
        <select v-if="courts.length && viewMode !== 'matrix'" class="form-select form-select-sm w-auto" aria-label="Filter lapangan" v-model="courtFilter">
          <option value="">Semua lapangan</option>
          <option v-for="c in courts" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
      </div>
    </div>

    <div class="card-body p-3">
      <!-- Empty Courts Banner -->
      <div v-if="!courts.length" class="alert alert-subtle-warning d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 fs-10">
        <div>
          <span class="fas fa-exclamation-triangle me-1" aria-hidden="true"></span>
          Belum ada lapangan aktif untuk event ini. Pilih lapangan terlebih dahulu untuk mengaktifkan Matriks Waktu dan penjadwalan otomatis.
        </div>
        <div class="d-flex flex-wrap gap-1">
          <button type="button" class="btn btn-xs btn-warning text-dark fw-semi-bold" @click="emit('settings')">Pilih Lapangan</button>
          <a v-if="venuesUrl" :href="venuesUrl" class="btn btn-xs btn-falcon-default">Kelola Venue</a>
        </div>
      </div>

      <!-- Conflict Alert Banner -->
      <div v-if="conflictCount" class="alert alert-subtle-danger d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 fs-10">
        <div>
          <span class="fas fa-exclamation-circle me-1" aria-hidden="true"></span>
          Terdeteksi <strong>{{ conflictCount }}</strong> laga dengan bentrok jadwal (lapangan, tim bertanding berdekatan, atau masuk waktu istirahat). Periksa lencana merah pada kartu laga.
        </div>
      </div>

      <!-- VIEW 1: MATRIKS WAKTU × LAPANGAN -->
      <div v-if="viewMode === 'matrix' && courts.length">
        <!-- Day Tabs -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 d-print-none">
          <div class="d-flex flex-wrap gap-1" role="tablist" aria-label="Pilih hari pertandingan">
            <button
              v-for="(day, idx) in days"
              :key="day"
              type="button"
              role="tab"
              :aria-selected="selectedDay === day"
              class="btn btn-xs d-inline-flex align-items-center gap-1"
              :class="selectedDay === day ? 'btn-primary' : 'btn-falcon-default'"
              @click="selectedDay = day"
            >
              <span>Hari {{ idx + 1 }} · {{ formatDayLabel(day) }}</span>
              <span class="badge rounded-pill fs-11" :class="selectedDay === day ? 'bg-white text-primary' : 'badge-subtle-secondary'">
                {{ dayGameCount(day) }}
              </span>
            </button>
          </div>
          <span class="fs-11 text-600">
            Seret laga ke slot kosong atau klik <strong>+ Kosong</strong> untuk menempatkan.
          </span>
        </div>

        <div class="row g-3 align-items-start">
          <!-- Left Sticky Queue: Unscheduled Games -->
          <div v-if="unscheduledList.length" class="col-12 col-xl-3 d-print-none">
            <div class="border rounded bg-body-tertiary p-2 position-xl-sticky" style="top: 4.75rem;">
              <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                <span class="fs-10 fw-bold text-900">Belum Terjadwal</span>
                <span class="badge rounded-pill badge-subtle-warning fs-11">{{ unscheduledList.length }}</span>
              </div>
              <div class="d-flex flex-column gap-2 overflow-y-auto" style="max-height: 62vh;">
                <div
                  v-for="g in unscheduledList"
                  :key="g.id"
                  class="card border shadow-none bg-body p-2 match-draggable"
                  :draggable="movable(g) && !busy"
                  @dragstart="dragged = g"
                  @dragend="clearDrag"
                >
                  <div class="d-flex justify-content-between align-items-center gap-1 fs-11 mb-1">
                    <span class="text-primary fw-bold text-truncate">{{ g.match_label || 'Laga #' + g.id }}</span>
                    <span class="badge badge-subtle-secondary fs-11">{{ durationOf(g) }}m</span>
                  </div>
                  <div class="fs-11 fw-semi-bold text-900 text-truncate" :title="teamName(g, 'a')">{{ teamName(g, 'a') }}</div>
                  <div class="fs-11 fw-semi-bold text-900 text-truncate mb-2" :title="teamName(g, 'b')">{{ teamName(g, 'b') }}</div>
                  <div class="d-flex justify-content-between align-items-center gap-1">
                    <span class="fs-11 text-600"><span class="fas fa-grip-vertical me-1" aria-hidden="true"></span>Seret</span>
                    <button type="button" class="btn btn-xs btn-falcon-default py-0 px-2" :disabled="busy" @click="emit('edit', g)">
                      Atur
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Right Time × Court Grid -->
          <div :class="unscheduledList.length ? 'col-12 col-xl-9' : 'col-12'">
            <div class="table-responsive border rounded">
              <table class="table table-sm table-bordered mb-0 align-middle fs-10 matrix-table">
                <thead class="bg-200 text-900">
                  <tr>
                    <th style="width: 118px; min-width: 110px;" class="ps-3 py-2">Waktu (WIB)</th>
                    <th v-for="c in courts" :key="c.id" style="min-width: 220px;" class="py-2 px-2">
                      <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="text-truncate">{{ c.name }}</span>
                        <span class="badge rounded-pill badge-subtle-primary fs-11">{{ courtDayGameCount(c.id, selectedDay) }}</span>
                      </div>
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <template v-for="row in matrixRows" :key="row.key">
                    <!-- Break Row -->
                    <tr v-if="row.type === 'break'" class="bg-warning-subtle">
                      <td class="ps-3 py-2 fw-bold text-warning-emphasis text-nowrap fs-11">
                        {{ row.start }}–{{ row.end }}
                      </td>
                      <td :colspan="courts.length" class="py-2 px-3 fw-semi-bold text-warning-emphasis fs-11">
                        <span class="fas fa-coffee me-1" aria-hidden="true"></span>
                        {{ row.label }} ({{ row.start }}–{{ row.end }} WIB)
                      </td>
                    </tr>

                    <!-- Time Slot Row -->
                    <tr v-else>
                      <td class="ps-3 py-2 bg-body-tertiary text-nowrap align-top">
                        <div class="fw-bold text-900 fs-10">{{ row.start }}</div>
                        <div class="fs-11 text-600">s.d. {{ row.end }}</div>
                        <span v-if="row.isCustom" class="badge badge-subtle-info fs-11 mt-1">Kustom</span>
                      </td>
                      <td
                        v-for="c in courts"
                        :key="c.id"
                        class="p-2 align-top matrix-cell"
                        :class="{ 'matrix-cell-over': dropCellKey === `${row.start}:${c.id}` && dragged }"
                        @dragover.prevent="dropCellKey = `${row.start}:${c.id}`"
                        @dragleave="dropCellKey === `${row.start}:${c.id}` && (dropCellKey = null)"
                        @drop.prevent="dropOnMatrixCell(selectedDay, row.start, c.id)"
                      >
                        <!-- Matches in this slot + court -->
                        <div v-if="gamesAt(selectedDay, row.start, c.id).length" class="d-flex flex-column gap-2">
                          <div
                            v-for="g in gamesAt(selectedDay, row.start, c.id)"
                            :key="g.id"
                            class="card border shadow-none bg-body p-2"
                            :class="[
                              gameBorderClass(g),
                              movable(g) && !busy ? 'match-draggable' : ''
                            ]"
                            :draggable="movable(g) && !busy"
                            @dragstart="dragged = g"
                            @dragend="clearDrag"
                          >
                            <div class="d-flex justify-content-between align-items-center gap-1 fs-11 mb-1">
                              <span class="text-primary fw-bold text-truncate">{{ g.match_label || 'Laga #' + g.id }}</span>
                              <span class="badge rounded-pill fs-11" :class="statusBadgeClass(g)">{{ statusLabel(g) }}</span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center fs-11 text-900">
                              <span class="fw-semi-bold text-truncate me-1" :title="teamName(g, 'a')">{{ teamName(g, 'a') }}</span>
                              <span class="badge bg-200 text-900">{{ g.score_a ?? '–' }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center fs-11 text-900 mt-1">
                              <span class="fw-semi-bold text-truncate me-1" :title="teamName(g, 'b')">{{ teamName(g, 'b') }}</span>
                              <span class="badge bg-200 text-900">{{ g.score_b ?? '–' }}</span>
                            </div>

                            <div v-if="conflicts[g.id]?.length" class="mt-1">
                              <span
                                v-for="conf in conflicts[g.id]"
                                :key="conf.code"
                                class="badge badge-subtle-danger fs-11 d-inline-block text-wrap text-start me-1"
                              >
                                <span class="fas fa-exclamation-triangle me-1" aria-hidden="true"></span>{{ conf.label }}
                              </span>
                            </div>

                            <div class="d-flex flex-wrap gap-1 mt-2 pt-1 border-top d-print-none">
                              <button v-if="movable(g)" type="button" class="btn btn-xs btn-falcon-default py-0 px-2" :disabled="busy" @click="emit('edit', g)">
                                <span class="fas fa-calendar-alt me-1" aria-hidden="true"></span>Atur
                              </button>
                              <button
                                v-if="canScore(g)"
                                type="button"
                                class="btn btn-xs btn-outline-primary py-0 px-2"
                                :disabled="busy"
                                @click="emit('score', g)"
                              >
                                Skor
                              </button>
                            </div>
                          </div>
                        </div>

                        <!-- Empty Slot -->
                        <button
                          v-else
                          type="button"
                          class="btn btn-sm w-100 h-100 py-3 border border-dashed text-600 fs-11 empty-slot-btn d-print-none"
                          :disabled="busy || (!unscheduledList.length && !dragged)"
                          @click="emit('edit', null, c.id, `${selectedDay}T${row.start}`)"
                        >
                          <span class="fas fa-plus me-1" aria-hidden="true"></span>
                          {{ dragged ? 'Lepas di sini' : (unscheduledList.length ? 'Kosong' : 'Kosong') }}
                        </button>
                      </td>
                    </tr>
                  </template>

                  <tr v-if="!matrixRows.length">
                    <td :colspan="courts.length + 1" class="text-center py-4 text-600 fs-10">
                      Rentang jam bermain belum mencukupi durasi laga. Periksa pengaturan <strong>Lapangan &amp; Waktu</strong>.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- VIEW 2: PAPAN LAPANGAN (KANBAN GROUPED BY DAY) -->
      <div v-else-if="viewMode === 'board'">
        <p class="fs-11 text-600 mb-3 d-print-none">
          Klik <strong>Atur jadwal</strong> atau seret kartu laga ke kolom lapangan yang diinginkan. Laga berjalan atau selesai terkunci.
        </p>

        <div class="lanes">
          <div
            v-for="lane in boardLanes"
            :key="lane.id"
            class="lane"
            :class="{ over: targetCourtId === lane.id && dragged }"
            @dragover.prevent="targetCourtId = lane.id"
            @dragleave="targetCourtId === lane.id && (targetCourtId = null)"
            @drop.prevent="dropOnBoardLane(lane)"
          >
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
              <h3 class="fs-10 fw-bold text-900 mb-0 text-truncate">{{ lane.name }}</h3>
              <span class="badge rounded-pill badge-subtle-secondary fs-11">{{ lane.games.length }}</span>
            </div>

            <div v-for="group in lane.dayGroups" :key="group.date" class="mb-3">
              <div class="fs-11 fw-bold text-600 text-uppercase border-bottom pb-1 mb-2">
                {{ group.date ? formatDayLabel(group.date) : 'Belum Ada Tanggal' }}
              </div>

              <div
                v-for="g in group.games"
                :key="g.id"
                class="match border"
                :class="gameBorderClass(g)"
                :draggable="movable(g) && !busy"
                @dragstart="dragged = g"
                @dragend="clearDrag"
              >
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                  <span class="text-primary fw-bold fs-11">{{ g.match_label || 'Laga ' + g.id }}</span>
                  <span class="badge rounded-pill fs-11" :class="statusBadgeClass(g)">
                    {{ statusLabel(g) }}
                  </span>
                </div>

                <div v-for="side in ['a', 'b']" :key="side" class="team text-900">
                  <span class="fw-semi-bold text-truncate">{{ teamName(g, side) }}</span>
                  <span class="badge bg-200 text-900 ms-2">{{ g['score_' + side] ?? '–' }}</span>
                </div>

                <div class="mt-2 fs-11" :class="unscheduled(g) ? 'text-warning fw-semi-bold' : 'text-600'">
                  <span class="fas fa-clock me-1" aria-hidden="true"></span>{{ formatTimeRange(g.game_time, durationOf(g)) }}
                </div>

                <div v-if="conflicts[g.id]?.length" class="mt-1">
                  <span
                    v-for="conf in conflicts[g.id]"
                    :key="conf.code"
                    class="badge badge-subtle-danger fs-11 d-inline-block text-wrap text-start me-1"
                  >
                    <span class="fas fa-exclamation-triangle me-1" aria-hidden="true"></span>{{ conf.label }}
                  </span>
                </div>

                <div class="d-flex flex-wrap gap-1 mt-2 pt-2 border-top d-print-none">
                  <button class="btn btn-xs btn-falcon-default" v-if="movable(g)" :disabled="busy" @click="emit('edit', g)">
                    <span class="fas fa-calendar-alt me-1" aria-hidden="true"></span>Atur jadwal
                  </button>
                  <button
                    class="btn btn-xs btn-outline-primary"
                    v-if="canScore(g)"
                    :disabled="busy"
                    @click="emit('score', g)"
                  >
                    <span class="fas fa-edit me-1" aria-hidden="true"></span>Skor
                  </button>
                </div>
              </div>
            </div>

            <div v-if="!lane.games.length" class="text-center py-4 fs-11 text-600">Tidak ada laga</div>
          </div>
        </div>
      </div>

      <!-- VIEW 3: DAFTAR KRONOLOGIS / CETAK -->
      <div v-else>
        <div v-for="group in listDayGroups" :key="group.date || 'unscheduled'" class="mb-3">
          <div class="fw-bold fs-10 text-900 bg-body-tertiary border rounded-top px-3 py-2 d-flex justify-content-between align-items-center">
            <span>{{ group.date ? formatDayLabel(group.date) : 'Belum Terjadwal' }}</span>
            <span class="badge rounded-pill badge-subtle-secondary fs-11">{{ group.games.length }} laga</span>
          </div>
          <div class="table-responsive border border-top-0 rounded-bottom">
            <table class="table table-sm table-hover align-middle fs-10 mb-0">
              <thead class="bg-200 text-800">
                <tr>
                  <th class="ps-3">Waktu</th>
                  <th>Lapangan</th>
                  <th>Laga</th>
                  <th>Pertandingan</th>
                  <th class="text-center">Skor</th>
                  <th class="text-center">Status</th>
                  <th class="text-end pe-3 d-print-none">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="g in group.games" :key="g.id">
                  <td class="ps-3 text-nowrap fw-semi-bold">{{ formatTimeRange(g.game_time, durationOf(g)) }}</td>
                  <td class="text-nowrap">{{ courtName(g) }}</td>
                  <td class="text-primary fw-semi-bold text-nowrap">{{ g.match_label || 'Laga #' + g.id }}</td>
                  <td>
                    <span class="fw-semi-bold text-900">{{ teamName(g, 'a') }}</span>
                    <span class="text-600 mx-1">vs</span>
                    <span class="fw-semi-bold text-900">{{ teamName(g, 'b') }}</span>
                    <div v-if="conflicts[g.id]?.length" class="mt-1">
                      <span v-for="conf in conflicts[g.id]" :key="conf.code" class="badge badge-subtle-danger fs-11 me-1">{{ conf.label }}</span>
                    </div>
                  </td>
                  <td class="text-center fw-bold text-nowrap">{{ g.score_a ?? '–' }} : {{ g.score_b ?? '–' }}</td>
                  <td class="text-center text-nowrap">
                    <span class="badge rounded-pill fs-11" :class="statusBadgeClass(g)">{{ statusLabel(g) }}</span>
                  </td>
                  <td class="text-end pe-3 text-nowrap d-print-none">
                    <div class="d-inline-flex gap-1">
                      <button v-if="movable(g)" type="button" class="btn btn-xs btn-falcon-default" :disabled="busy" @click="emit('edit', g)">Atur</button>
                      <button v-if="canScore(g)" type="button" class="btn btn-xs btn-outline-primary" :disabled="busy" @click="emit('score', g)">Skor</button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div v-if="!listDayGroups.length" class="text-center py-4 text-600 fs-10">
          Tidak ada pertandingan yang cocok dengan filter ini.
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import {
  buildDailySlots,
  detectScheduleConflicts,
  eventDays,
  filterGames,
  formatClock,
  formatDayLabel,
  formatTimeRange,
  gameClock,
  gameDate,
  gameDuration,
  movable,
  parseClock,
  teamName,
  unscheduled,
} from '../schedule';

const props = defineProps({
  games: { type: Array, default: () => [] },
  courts: { type: Array, default: () => [] },
  phases: { type: Array, default: () => [] },
  settings: { type: Object, default: () => ({}) },
  breaks: { type: Array, default: () => [] },
  event: { type: Object, default: () => ({}) },
  busy: Boolean,
  venuesUrl: { type: String, default: '' },
});

const filter = defineModel('filter');
const emit = defineEmits(['edit', 'quick-schedule', 'score', 'settings', 'recalculate']);

const labels = {
  scheduled: 'Terjadwal',
  live: 'Berlangsung',
  ongoing: 'Berlangsung',
  finished: 'Selesai',
  cancelled: 'Batal',
  bye: 'Bye',
};

const viewMode = ref(props.courts.length > 0 ? 'matrix' : 'board');
const query = ref('');
const courtFilter = ref('');
const selectedDay = ref('');
const dragged = ref(null);
const targetCourtId = ref(null);
const dropCellKey = ref(null);

const days = computed(() => eventDays(props.event, props.games));

watch(days, (list) => {
  if (!list.includes(selectedDay.value)) {
    selectedDay.value = list[0] || '';
  }
}, { immediate: true });

watch(() => props.courts.length, (len, prev) => {
  if (prev === 0 && len > 0) viewMode.value = 'matrix';
  if (len === 0 && viewMode.value === 'matrix') viewMode.value = 'board';
});

const playableGames = computed(() => props.games.filter(g => !g.is_bye && !['cancelled', 'bye'].includes(g.game_status)));
const filteredGames = computed(() => filterGames(props.games, query.value, filter.value).filter(g => !g.is_bye && g.game_status !== 'bye'));
const unscheduledList = computed(() => props.games.filter(unscheduled));
const scheduledCount = computed(() => playableGames.value.filter(g => !unscheduled(g)).length);
const conflicts = computed(() => detectScheduleConflicts(props.games, props.phases, props.settings, props.breaks));
const conflictCount = computed(() => Object.keys(conflicts.value).length);

const baseDuration = computed(() => {
  const firstPlayable = playableGames.value[0];
  return firstPlayable ? gameDuration(firstPlayable, props.phases, props.settings) : 60;
});

const durationOf = g => gameDuration(g, props.phases, props.settings);
const canScore = g => Boolean(g.team_a_id && g.team_b_id && !g.is_bye && !['bye', 'cancelled'].includes(g.game_status));
const courtName = g => g.venue_court?.name || props.courts.find(c => Number(c.id) === Number(g.venue_court_id))?.name || 'Belum ditentukan';

const dayGameCount = day => filteredGames.value.filter(g => gameDate(g.game_time) === day && g.venue_court_id).length;
const courtDayGameCount = (courtId, day) => filteredGames.value.filter(g => Number(g.venue_court_id) === Number(courtId) && gameDate(g.game_time) === day).length;

const matrixRows = computed(() => {
  if (!selectedDay.value) return [];
  const slots = buildDailySlots(selectedDay.value, props.settings, props.breaks, baseDuration.value)
    .map(s => ({ ...s, key: `${s.type}-${s.start}`, isCustom: false }));

  const slotStartSet = new Set(slots.filter(s => s.type === 'slot').map(s => s.start));
  const dayGames = filteredGames.value.filter(g => gameDate(g.game_time) === selectedDay.value && g.venue_court_id);

  for (const g of dayGames) {
    const clock = gameClock(g.game_time);
    if (!clock || slotStartSet.has(clock)) continue;
    slotStartSet.add(clock);
    const startMin = parseClock(clock) ?? 0;
    const dur = durationOf(g);
    slots.push({
      type: 'slot',
      key: `custom-${clock}`,
      start: clock,
      end: formatClock(startMin + dur),
      startMin,
      endMin: startMin + dur,
      isCustom: true,
    });
  }

  return slots.sort((a, b) => a.startMin - b.startMin || (a.type === 'break' ? -1 : 1));
});

const gamesAt = (day, clock, courtId) => {
  return filteredGames.value.filter(g =>
    gameDate(g.game_time) === day
    && gameClock(g.game_time) === clock
    && Number(g.venue_court_id) === Number(courtId)
  );
};

const groupByDay = (list) => {
  const map = new Map();
  for (const g of list) {
    const d = gameDate(g.game_time) || '';
    if (!map.has(d)) map.set(d, []);
    map.get(d).push(g);
  }
  return [...map.entries()]
    .sort(([a], [b]) => {
      if (!a && !b) return 0;
      if (!a) return 1;
      if (!b) return -1;
      return a.localeCompare(b);
    })
    .map(([date, games]) => ({ date, games }));
};

const boardLanes = computed(() => {
  const options = [{ id: 0, name: 'Belum Terjadwal' }, ...props.courts];
  return options
    .filter(c => !courtFilter.value || Number(c.id) === Number(courtFilter.value))
    .map(c => {
      const laneGames = filteredGames.value.filter(g =>
        c.id ? Number(g.venue_court_id) === Number(c.id) : !props.courts.some(item => Number(item.id) === Number(g.venue_court_id))
      );
      return {
        ...c,
        games: laneGames,
        dayGroups: groupByDay(laneGames),
      };
    })
    .filter(lane => {
      if (lane.id !== 0) return true;
      if (props.courts.length === 0) return true;
      return lane.games.length > 0 || Boolean(dragged.value);
    });
});

const listDayGroups = computed(() => {
  const list = filteredGames.value.filter(g => !courtFilter.value || Number(g.venue_court_id) === Number(courtFilter.value));
  return groupByDay(list);
});

function statusLabel(g) {
  if (unscheduled(g)) return 'Belum lengkap';
  return labels[g.game_status] || g.game_status;
}

function statusBadgeClass(g) {
  if (unscheduled(g)) return 'badge-subtle-warning';
  return {
    scheduled: 'badge-subtle-primary',
    live: 'badge-subtle-warning',
    ongoing: 'badge-subtle-warning',
    finished: 'badge-subtle-success',
    cancelled: 'badge-subtle-danger',
    bye: 'badge-subtle-secondary',
  }[g.game_status] || 'badge-subtle-secondary';
}

function gameBorderClass(g) {
  if (conflicts.value[g.id]?.length) return 'border-danger';
  if (g.game_status === 'finished') return 'border-success';
  if (['live', 'ongoing'].includes(g.game_status)) return 'border-warning';
  return '';
}

function clearDrag() {
  dragged.value = null;
  targetCourtId.value = null;
  dropCellKey.value = null;
}

function dropOnMatrixCell(dateStr, startClock, courtId) {
  const g = dragged.value;
  clearDrag();
  if (!g || props.busy || !movable(g)) return;
  emit('quick-schedule', {
    gameId: g.id,
    venue_court_id: courtId,
    game_time: `${dateStr}T${startClock}`,
  });
}

function dropOnBoardLane(lane) {
  const g = dragged.value;
  clearDrag();
  if (!g || props.busy || !movable(g)) return;
  emit('edit', g, lane.id || null);
}
</script>

<style scoped>
.lanes {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr));
  gap: .75rem;
}
.lane {
  border-radius: .6rem;
  padding: .75rem;
  background: var(--falcon-tertiary-bg, rgba(131, 156, 183, 0.08));
  border: 1px solid var(--falcon-border-color, #d8e2ef);
}
.lane.over,
.matrix-cell-over {
  outline: 2px dashed #2c7be5;
  background: rgba(44, 123, 229, 0.08) !important;
}
.match {
  background: var(--falcon-body-bg, #ffffff);
  border-radius: .5rem;
  padding: .75rem;
  font-size: .82rem;
  break-inside: avoid;
}
.match[draggable=true],
.match-draggable {
  cursor: grab;
}
.match + .match {
  margin-top: .55rem;
}
.team {
  display: flex;
  gap: .4rem;
  align-items: center;
  justify-content: space-between;
  font-size: .86rem;
}
.team + .team {
  margin-top: .25rem;
}
.empty-slot-btn {
  border-style: dashed !important;
  background: transparent;
}
.empty-slot-btn:not(:disabled):hover {
  border-color: #2c7be5 !important;
  color: #2c7be5 !important;
  background: rgba(44, 123, 229, 0.05);
}
@media (max-width: 767px) {
  .btn { min-height: 36px; }
}
</style>
