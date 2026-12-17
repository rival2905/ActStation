<template>
  <div v-if="hasData" class="card shadow-sm border mb-3 bg-body-tertiary overflow-hidden">
    <div class="card-body p-3">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-2">
          <div class="bg-primary text-white rounded d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
            <span class="fas fa-medal" aria-hidden="true"></span>
          </div>
          <div>
            <div class="d-flex align-items-center gap-2">
              <h6 class="mb-0 fw-bold text-900">Klasemen &amp; Podium</h6>
              <span class="badge rounded-pill badge-subtle-success fs-11">Live</span>
            </div>
            <div class="fs-11 text-600">Peringkat akumulatif performa turnamen</div>
          </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
          <div v-if="firstPlace" class="d-flex align-items-center bg-body px-3 py-1 rounded shadow-sm border">
            <span class="fas fa-trophy text-warning fs-9 me-2" title="Juara 1" aria-hidden="true"></span>
            <div>
              <div class="fs-11 text-600 fw-bold text-uppercase">Juara 1</div>
              <div class="fw-bold fs-10 text-900 text-truncate" style="max-width: 150px;" :title="firstPlace.team_name || firstPlace.name">
                {{ firstPlace.team_name || firstPlace.name }}
              </div>
            </div>
          </div>

          <div v-if="secondPlace" class="d-flex align-items-center bg-body px-3 py-1 rounded shadow-sm border">
            <span class="fas fa-medal text-secondary fs-9 me-2" title="Juara 2" aria-hidden="true"></span>
            <div>
              <div class="fs-11 text-600 fw-bold text-uppercase">Juara 2</div>
              <div class="fw-bold fs-10 text-900 text-truncate" style="max-width: 150px;" :title="secondPlace.team_name || secondPlace.name">
                {{ secondPlace.team_name || secondPlace.name }}
              </div>
            </div>
          </div>

          <div v-if="thirdPlace" class="d-flex align-items-center bg-body px-3 py-1 rounded shadow-sm border">
            <span class="fas fa-medal fs-9 me-2" style="color: #cd7f32;" title="Juara 3" aria-hidden="true"></span>
            <div>
              <div class="fs-11 text-600 fw-bold text-uppercase">Juara 3</div>
              <div class="fw-bold fs-10 text-900 text-truncate" style="max-width: 150px;" :title="thirdPlace.team_name || thirdPlace.name">
                {{ thirdPlace.team_name || thirdPlace.name }}
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-if="poolLeaders.length > 0" class="d-flex flex-wrap gap-2 mt-2 pt-2 border-top fs-11">
        <span class="text-600 fw-bold align-self-center me-1">Pemuncak Grup:</span>
        <span
          v-for="leader in poolLeaders"
          :key="leader.pool_name"
          class="badge bg-body text-900 border px-2 py-1 shadow-sm d-inline-flex align-items-center gap-1"
        >
          <span class="text-primary fw-bold">{{ leader.pool_name }}:</span>
          <span class="text-truncate" style="max-width: 130px;">{{ leader.team_name }}</span>
          <span class="text-600">({{ leader.points }} pts)</span>
        </span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  standings: {
    type: Array,
    default: () => [],
  },
  pools: {
    type: Array,
    default: () => [],
  },
  finalNode: {
    type: Object,
    default: null,
  },
  thirdPlaceNode: {
    type: Object,
    default: null,
  },
});

const firstPlace = computed(() => {
  if (props.finalNode?.game?.game_status === 'finished') {
    const g = props.finalNode.game;
    if (g.score_a > g.score_b) return g.team_a;
    if (g.score_b > g.score_a) return g.team_b;
  }
  return props.standings[0]?.team || props.standings[0] || null;
});

const secondPlace = computed(() => {
  if (props.finalNode?.game?.game_status === 'finished') {
    const g = props.finalNode.game;
    if (g.score_a > g.score_b) return g.team_b;
    if (g.score_b > g.score_a) return g.team_a;
  }
  return props.standings[1]?.team || props.standings[1] || null;
});

const thirdPlace = computed(() => {
  if (props.thirdPlaceNode?.game?.game_status === 'finished') {
    const g = props.thirdPlaceNode.game;
    if (g.score_a > g.score_b) return g.team_a;
    if (g.score_b > g.score_a) return g.team_b;
  }
  return props.standings[2]?.team || props.standings[2] || null;
});

const poolLeaders = computed(() => {
  if (!props.pools || props.pools.length === 0) return [];
  const leaders = [];
  props.pools.forEach((pool) => {
    const teams = pool.teams || pool.pool_teams || [];
    if (teams.some(t => t.rank === 1) && teams.some(t => t.wins + t.draws + t.losses > 0)) {
      const top = teams.find(t => t.rank === 1);
      const teamObj = top.event_participant || top.team || top;
      leaders.push({
        pool_name: pool.name,
        team_name: teamObj.team_name || teamObj.name || `Tim #${top.seed || 1}`,
        points: top.pool_points ?? 0,
      });
    }
  });
  return leaders;
});

const hasData = computed(() => {
  return Boolean(firstPlace.value || secondPlace.value || thirdPlace.value || poolLeaders.value.length > 0);
});
</script>
