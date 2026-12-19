<template>
  <div
    :id="'bracket-node-' + node.id"
    class="bracket-match-card card border shadow-sm position-relative bg-body"
    :class="{
      'border-primary': isFinished,
      'border-warning': isLive,
      'opacity-75': isBye
    }"
    style="width: 264px; min-height: 112px;"
  >
    <div class="card-header py-1 px-2 bg-body-tertiary d-flex justify-content-between align-items-center fs-11 border-bottom">
      <span class="fw-bold text-700 text-truncate me-1">
        {{ node.game?.match_label || `M#${node.match_order || node.id}` }}
      </span>
      <div class="d-flex align-items-center gap-1 flex-shrink-0">
        <span v-if="isFinished" class="badge rounded-pill badge-subtle-success py-0 px-2">Selesai</span>
        <span v-else-if="isLive" class="badge rounded-pill badge-subtle-warning py-0 px-2">Live</span>
        <span v-else-if="isBye" class="badge rounded-pill badge-subtle-secondary py-0 px-2">BYE</span>
        <span v-else class="badge rounded-pill badge-subtle-primary py-0 px-2">Jadwal</span>

        <button
          v-if="canEditSchedule"
          type="button"
          class="btn btn-falcon-default btn-xs py-0 px-1 fs-11 d-print-none"
          title="Atur jadwal & lapangan"
          aria-label="Atur jadwal & lapangan"
          @click.stop="$emit('edit-game', node.game)"
        >
          <span class="fas fa-calendar-alt" aria-hidden="true"></span>
        </button>

        <button
          v-if="canScore"
          type="button"
          class="btn btn-falcon-default btn-xs py-0 px-1 fs-11 d-print-none"
          title="Input atau edit skor"
          aria-label="Input atau edit skor"
          @click.stop="$emit('open-score', node.game)"
        >
          <span class="fas fa-edit" aria-hidden="true"></span>
        </button>
      </div>
    </div>

    <div class="card-body p-2 d-flex flex-column justify-content-center gap-1">
      <div
        class="d-flex justify-content-between align-items-center py-1 px-2 rounded"
        :class="isTeamAWinner ? 'bg-success-subtle fw-bold text-success' : (isSlotABye ? 'bg-body-tertiary text-500 fst-italic' : (isSlotBBye && game?.team_a_id ? 'bg-info-subtle fw-semi-bold text-900' : 'bg-body-tertiary text-900'))"
      >
        <div class="d-flex align-items-center text-truncate me-2">
          <span v-if="isTeamAWinner" class="fas fa-trophy text-warning fs-11 me-1" aria-hidden="true"></span>
          <span v-else-if="isSlotBBye && game?.team_a_id" class="fas fa-angle-double-right text-info fs-11 me-1" aria-hidden="true"></span>
          <span class="fs-10 text-truncate" :title="teamAName">
            {{ teamAName }}
          </span>
        </div>
        <span
          class="badge fs-10 px-2 py-1"
          :class="isTeamAWinner ? 'bg-success text-white' : (isSlotBBye ? 'badge-subtle-info' : 'bg-200 text-900')"
        >
          {{ isSlotABye && scoreADisplay === '-' ? '—' : (isSlotBBye && scoreADisplay === '-' ? 'BYE' : scoreADisplay) }}
        </span>
      </div>

      <div
        class="d-flex justify-content-between align-items-center py-1 px-2 rounded"
        :class="isTeamBWinner ? 'bg-success-subtle fw-bold text-success' : (isSlotBBye ? 'bg-body-tertiary text-500 fst-italic' : (isSlotABye && game?.team_b_id ? 'bg-info-subtle fw-semi-bold text-900' : 'bg-body-tertiary text-900'))"
      >
        <div class="d-flex align-items-center text-truncate me-2">
          <span v-if="isTeamBWinner" class="fas fa-trophy text-warning fs-11 me-1" aria-hidden="true"></span>
          <span v-else-if="isSlotABye && game?.team_b_id" class="fas fa-angle-double-right text-info fs-11 me-1" aria-hidden="true"></span>
          <span class="fs-10 text-truncate" :title="teamBName">
            {{ teamBName }}
          </span>
        </div>
        <span
          class="badge fs-10 px-2 py-1"
          :class="isTeamBWinner ? 'bg-success text-white' : (isSlotABye ? 'badge-subtle-info' : 'bg-200 text-900')"
        >
          {{ isSlotBBye && scoreBDisplay === '-' ? '—' : (isSlotABye && scoreBDisplay === '-' ? 'BYE' : scoreBDisplay) }}
        </span>
      </div>
    </div>

    <div v-if="node.game?.game_time || node.game?.venue_court" class="card-footer py-1 px-2 bg-body-tertiary border-top fs-11 text-600 d-flex justify-content-between gap-2">
      <span v-if="node.game?.venue_court" class="text-truncate">
        <span class="fas fa-map-marker-alt me-1" aria-hidden="true"></span>{{ node.game.venue_court.name }}
      </span>
      <span v-if="node.game?.game_time" class="text-nowrap ms-auto">
        <span class="fas fa-clock me-1" aria-hidden="true"></span>{{ formatDateTime(node.game.game_time) }}
      </span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { movable } from '../schedule';

const props = defineProps({
  node: {
    type: Object,
    required: true,
  },
  byeLabelA: {
    type: String,
    default: '',
  },
  byeLabelB: {
    type: String,
    default: '',
  },
});

defineEmits(['open-score', 'edit-game']);

const game = computed(() => props.node.game || null);

const isFinished = computed(() => game.value?.game_status === 'finished');
const isLive = computed(() => ['live', 'ongoing'].includes(game.value?.game_status));
const isBye = computed(() => props.node.node_type === 'bye' || Boolean(game.value?.is_bye) || game.value?.game_status === 'bye');
const isSlotABye = computed(() => isBye.value && !game.value?.team_a_id && (Boolean(game.value?.team_b_id) || game.value?.team_a_label === 'BYE'));
const isSlotBBye = computed(() => isBye.value && !isSlotABye.value);
const canEditSchedule = computed(() => Boolean(game.value) && movable(game.value));
const canScore = computed(() => Boolean(game.value?.team_a_id && game.value?.team_b_id && !isBye.value && game.value?.game_status !== 'cancelled'));

const teamAName = computed(() => {
  if (game.value?.team_a?.team_name) return game.value.team_a.team_name;
  if (isSlotABye.value) return 'BYE (Lolos otomatis)';
  return props.byeLabelA || game.value?.team_a_label || props.node.source_label || 'TBD (Slot A)';
});

const teamBName = computed(() => {
  if (game.value?.team_b?.team_name) return game.value.team_b.team_name;
  if (isSlotBBye.value) return 'BYE (Lolos otomatis)';
  return props.byeLabelB || game.value?.team_b_label || 'TBD (Slot B)';
});

const scoreADisplay = computed(() => {
  return (game.value?.score_a !== null && game.value?.score_a !== undefined) ? game.value.score_a : '-';
});

const scoreBDisplay = computed(() => {
  return (game.value?.score_b !== null && game.value?.score_b !== undefined) ? game.value.score_b : '-';
});

const isTeamAWinner = computed(() => {
  if (!isFinished.value || game.value?.score_a === null || game.value?.score_b === null) return false;
  return game.value.score_a > game.value.score_b;
});

const isTeamBWinner = computed(() => {
  if (!isFinished.value || game.value?.score_a === null || game.value?.score_b === null) return false;
  return game.value.score_b > game.value.score_a;
});

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const formatDateTime = (value) => {
  if (!value || typeof value !== 'string') return '';
  const datePart = value.slice(0, 10);
  const timePart = value.length >= 16 ? value.slice(11, 16) : '';
  const parts = datePart.split('-');
  if (parts.length === 3) {
    const monthLabel = MONTHS[Number(parts[1]) - 1] || parts[1];
    const day = Number(parts[2]);
    return timePart ? `${day} ${monthLabel} · ${timePart} WIB` : `${day} ${monthLabel}`;
  }
  return timePart ? `${timePart} WIB` : value;
};
</script>

<style scoped>
.bracket-match-card {
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.bracket-match-card:hover {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1) !important;
}
</style>
