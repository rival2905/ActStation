<template>
  <div class="pool-stage">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 d-print-none">
      <small class="text-600">{{ phase.name }} · {{ pools.length }} grup · {{ locked ? 'Urutan mengikuti klasemen.' : 'Seret baris atau pakai tombol panah untuk atur unggulan.' }}</small>
      <button v-if="!locked" type="button" class="btn btn-xs btn-outline-danger" @click="$emit('reset-phase', phase.id)">Kosongkan grup</button>
    </div>
    <div class="row g-3">
      <div v-for="pool in pools" :key="pool.id" class="col-12">
        <div class="card h-100 shadow-sm border">
          <div class="card-header bg-body-tertiary py-2 px-3 d-flex justify-content-between align-items-center border-bottom">
            <h6 class="mb-0 fw-bold text-primary d-flex align-items-center fs-10">
              <span class="badge bg-primary text-white me-2">{{ pool.name }}</span>
              <span>Klasemen</span>
            </h6>
            <span class="badge rounded-pill badge-subtle-secondary fs-11">{{ (pool.teams || pool.pool_teams || []).length }} Tim</span>
          </div>

          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-sm table-striped table-hover mb-0 align-middle fs-10">
                <thead class="bg-200 text-800">
                  <tr>
                    <th style="width: 44px;" class="text-center">{{ locked ? 'Pos.' : 'Seed' }}</th>
                    <th>Tim Peserta</th>
                    <th style="width: 34px;" class="text-center" title="Main">M</th>
                    <th style="width: 34px;" class="text-center" title="Menang">W</th>
                    <th style="width: 34px;" class="text-center" title="Seri">D</th>
                    <th style="width: 34px;" class="text-center" title="Kalah">L</th>
                    <th style="width: 40px;" class="text-center" title="Poin Memasukkan">PF</th>
                    <th style="width: 40px;" class="text-center" title="Poin Kemasukan">PA</th>
                    <th style="width: 44px;" class="text-center" title="Selisih Poin">DIFF</th>
                    <th style="width: 48px;" class="text-center fw-bold text-primary" title="Poin Klasemen">PTS</th>
                    <th v-if="!locked" style="width: 76px;" class="text-center d-print-none">Atur</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="(team, idx) in (pool.teams || pool.pool_teams || [])"
                    :key="team.id || team.event_participant_id"
                    :draggable="!locked"
                    @dragstart="onDragStart($event, team, pool)"
                    @dragover.prevent="onDragOver($event)"
                    @drop="onDrop($event, team, pool)"
                    :class="{ 'table-active': draggedTeam && draggedTeam.id === team.id }"
                    :style="{ cursor: locked ? 'default' : 'grab' }"
                    title="Seret untuk menukar seed tim ini"
                  >
                    <td class="text-center fw-bold text-600">
                      <span class="badge bg-200 text-900 py-1 px-2">#{{ locked ? (team.rank || '–') : (team.seed || (idx + 1)) }}</span>
                    </td>

                    <td>
                      <div class="fw-bold text-900 text-truncate" style="max-width: 200px;" :title="getTeamName(team)">
                        <span v-if="!locked" class="fas fa-grip-vertical text-400 me-1 d-print-none fs-11" aria-hidden="true"></span>
                        {{ getTeamName(team) }}
                      </div>
                    </td>

                    <td class="text-center">{{ (team.wins || 0) + (team.draws || 0) + (team.losses || 0) }}</td>
                    <td class="text-center text-success fw-bold">{{ team.wins || 0 }}</td>
                    <td class="text-center text-600">{{ team.draws || 0 }}</td>
                    <td class="text-center text-danger">{{ team.losses || 0 }}</td>
                    <td class="text-center">{{ team.points_for || 0 }}</td>
                    <td class="text-center">{{ team.points_against || 0 }}</td>
                    <td class="text-center fw-bold" :class="(team.point_differential || 0) >= 0 ? 'text-success' : 'text-danger'">
                      {{ (team.point_differential || 0) > 0 ? '+' : '' }}{{ team.point_differential || 0 }}
                    </td>
                    <td class="text-center fw-bold fs-9 text-primary bg-primary-subtle">
                      {{ team.pool_points || 0 }}
                    </td>

                    <td v-if="!locked" class="text-center d-print-none">
                      <div class="btn-group btn-group-sm" role="group" aria-label="Pindah seed">
                        <button
                          type="button"
                          class="btn btn-falcon-default py-0 px-1"
                          :disabled="idx === 0"
                          title="Pindah seed ke atas"
                          aria-label="Pindah seed ke atas"
                          @click.stop="moveSeed(pool, idx, -1)"
                        >
                          <span class="fas fa-chevron-up fs-11" aria-hidden="true"></span>
                        </button>
                        <button
                          type="button"
                          class="btn btn-falcon-default py-0 px-1"
                          :disabled="idx === (pool.teams || pool.pool_teams || []).length - 1"
                          title="Pindah seed ke bawah"
                          aria-label="Pindah seed ke bawah"
                          @click.stop="moveSeed(pool, idx, 1)"
                        >
                          <span class="fas fa-chevron-down fs-11" aria-hidden="true"></span>
                        </button>
                      </div>
                    </td>
                  </tr>

                  <tr v-if="!(pool.teams || pool.pool_teams || []).length">
                    <td colspan="11" class="text-center py-3 text-600">
                      Belum ada tim yang ditempatkan di grup ini.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div v-if="getPoolGames(pool).length > 0" class="border-top p-3 bg-body-tertiary">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold fs-11 text-700 text-uppercase">Pertandingan {{ pool.name }}</span>
                <span class="badge rounded-pill badge-subtle-secondary fs-11">{{ getPoolGames(pool).length }} Laga</span>
              </div>

              <div class="row g-2">
                <div v-for="game in getPoolGames(pool)" :key="game.id" class="col-12 col-md-6 col-xl-4">
                  <div class="card border shadow-none bg-body p-2 h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2 fs-11 mb-2">
                      <div class="min-w-0">
                        <span class="text-primary fw-bold d-block text-truncate">{{ game.match_label || 'Laga ' + game.id }}</span>
                        <span v-if="game.game_time || game.venue_court?.name" class="text-600 d-block text-truncate">
                          <span v-if="game.venue_court?.name">{{ game.venue_court.name }} · </span>
                          <span v-if="game.game_time">{{ game.game_time.slice(0, 16).replace('T', ' ') }} WIB</span>
                        </span>
                      </div>
                      <span v-if="game.game_status === 'finished'" class="badge rounded-pill badge-subtle-success py-0 px-2 flex-shrink-0">Selesai</span>
                      <span v-else-if="['live', 'ongoing'].includes(game.game_status)" class="badge rounded-pill badge-subtle-warning py-0 px-2 flex-shrink-0">Live</span>
                      <span v-else class="badge rounded-pill badge-subtle-secondary py-0 px-2 flex-shrink-0">Jadwal</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center gap-2 fs-10 mt-auto">
                      <div class="min-w-0 flex-grow-1">
                        <div :class="{ 'fw-bold text-success': game.score_a > game.score_b }" class="text-truncate text-900">
                          {{ game.team_a?.team_name || game.team_a_label || 'Tim A' }}
                        </div>
                        <div :class="{ 'fw-bold text-success': game.score_b > game.score_a }" class="text-truncate text-900">
                          {{ game.team_b?.team_name || game.team_b_label || 'Tim B' }}
                        </div>
                      </div>

                      <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                        <span class="badge bg-200 text-900 fs-10">
                          {{ game.score_a !== null ? game.score_a : '-' }} : {{ game.score_b !== null ? game.score_b : '-' }}
                        </span>
                        <div class="d-flex gap-1 d-print-none">
                          <button
                            v-if="movable(game)"
                            type="button"
                            class="btn btn-xs btn-falcon-default px-2"
                            title="Atur jadwal & lapangan"
                            @click="$emit('edit-game', game)"
                          >
                            Jadwal
                          </button>
                          <button
                            type="button"
                            class="btn btn-xs btn-outline-primary px-2"
                            :disabled="game.game_status === 'cancelled'"
                            @click="$emit('open-score', game)"
                          >
                            Skor
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { movable } from '../schedule';

const props = defineProps({
  phase: {
    type: Object,
    required: true,
  },
  games: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['open-score', 'edit-game', 'swap-seeds', 'reset-phase']);

const draggedTeam = ref(null);
const draggedPool = ref(null);

const pools = computed(() => props.phase?.pools || []);
const locked = computed(() => props.games.some(g => g.tournament_phase_id === props.phase.id && ['live', 'finished', 'ongoing'].includes(g.game_status)));

const getTeamName = (team) => {
  return team.event_participant?.team_name || team.team?.team_name || team.team_name || `Tim #${team.seed || team.id}`;
};

const getPoolGames = (pool) => {
  if (!props.games || props.games.length === 0) return [];
  const poolTeamIds = new Set(
    (pool.teams || pool.pool_teams || []).map(t => t.event_participant_id || t.id)
  );
  return props.games.filter(g => g.tournament_phase_id === props.phase.id && poolTeamIds.has(g.team_a_id) && poolTeamIds.has(g.team_b_id));
};

const onDragStart = (event, team, pool) => {
  draggedTeam.value = team;
  draggedPool.value = pool;
  event.dataTransfer.effectAllowed = 'move';
  event.dataTransfer.setData('text/plain', String(team.event_participant_id || team.id));
};

const onDragOver = (event) => {
  event.dataTransfer.dropEffect = 'move';
};

const onDrop = (event, targetTeam, targetPool) => {
  if (!draggedTeam.value || !draggedPool.value) return;
  if (draggedPool.value.id !== targetPool.id) {
    draggedTeam.value = null;
    draggedPool.value = null;
    return;
  }
  const sourceId = draggedTeam.value.event_participant_id || draggedTeam.value.id;
  const targetId = targetTeam.event_participant_id || targetTeam.id;

  if (sourceId !== targetId) {
    emit('swap-seeds', {
      poolId: targetPool.id,
      teamIdA: sourceId,
      teamIdB: targetId,
    });
  }
  draggedTeam.value = null;
  draggedPool.value = null;
};

const moveSeed = (pool, currentIndex, direction) => {
  const teams = pool.teams || pool.pool_teams || [];
  const targetIndex = currentIndex + direction;
  if (targetIndex < 0 || targetIndex >= teams.length) return;

  const currentTeam = teams[currentIndex];
  const targetTeam = teams[targetIndex];

  emit('swap-seeds', {
    poolId: pool.id,
    teamIdA: currentTeam.event_participant_id || currentTeam.id,
    teamIdB: targetTeam.event_participant_id || targetTeam.id,
  });
};
</script>

<style scoped>
.pool-stage .table-responsive { max-width: 100%; }
.pool-stage .table th { white-space: nowrap; }
.pool-stage .table td, .pool-stage .table th { padding: .45rem; }
@media (max-width: 767px) {
  .pool-stage .btn { min-height: 38px; }
  .pool-stage .table-responsive { font-size: .78rem; }
}
</style>
