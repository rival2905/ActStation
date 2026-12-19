<template>
  <div
    id="bracket-canvas-container"
    ref="containerRef"
    class="bracket-canvas-container card shadow-sm border mb-3 overflow-hidden"
    :class="{ 'is-fullscreen': isFullscreen }"
  >
    <div class="card-header bg-body-tertiary py-2 px-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 d-print-none">
      <div class="min-w-0">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <h6 class="mb-0 fw-bold text-900 d-flex align-items-center gap-2">
            <span class="fas fa-sitemap text-primary" aria-hidden="true"></span>
            <span>Bagan Pertandingan (Knockout Bracket)</span>
          </h6>
          <div v-if="slotCapacity > 0" class="d-flex flex-wrap gap-1">
            <span class="badge rounded-pill badge-subtle-primary fs-11">{{ participantCount }} Tim</span>
            <span v-if="byeCount > 0" class="badge rounded-pill badge-subtle-info fs-11">{{ byeCount }} BYE</span>
            <span class="badge rounded-pill badge-subtle-secondary fs-11">{{ playableMatches }} Laga aktif</span>
          </div>
        </div>
        <div class="text-600 fs-11">Seret area untuk menggeser · Ctrl + scroll atau tombol untuk zoom</div>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-1">
        <button
          v-if="byeCount > 0"
          type="button"
          class="btn btn-sm px-2"
          :class="showByeCards ? 'btn-falcon-primary' : 'btn-falcon-default'"
          :aria-pressed="showByeCards"
          title="Tampilkan atau sembunyikan kartu BYE babak awal"
          @click="toggleByeCards"
        >
          <span class="fas me-1" :class="showByeCards ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></span>
          <span class="fs-11">{{ showByeCards ? 'Sembunyikan BYE' : `Tampilkan BYE (${byeCount})` }}</span>
        </button>

        <div class="btn-group btn-group-sm" role="group" aria-label="Kontrol zoom bagan">
          <button type="button" class="btn btn-falcon-default px-2" title="Perkecil (Zoom Out)" aria-label="Perkecil bagan" @click="zoomOut">
            <span class="fas fa-search-minus" aria-hidden="true"></span>
          </button>
          <span class="btn btn-falcon-default disabled fw-semi-bold fs-11 px-2" style="min-width: 50px;">
            {{ Math.round(scale * 100) }}%
          </span>
          <button type="button" class="btn btn-falcon-default px-2" title="Perbesar (Zoom In)" aria-label="Perbesar bagan" @click="zoomIn">
            <span class="fas fa-search-plus" aria-hidden="true"></span>
          </button>
        </div>

        <button type="button" class="btn btn-falcon-default btn-sm px-2" title="Sesuaikan ke layar" @click="fitToView">
          <span class="fas fa-expand-arrows-alt me-1" aria-hidden="true"></span>
          <span class="d-none d-md-inline fs-11">Sesuaikan</span>
        </button>

        <button type="button" class="btn btn-falcon-default btn-sm px-2" :title="isFullscreen ? 'Keluar Layar Penuh' : 'Layar Penuh'" aria-label="Layar penuh" @click="toggleFullscreen">
          <span :class="isFullscreen ? 'fas fa-compress' : 'fas fa-expand'" aria-hidden="true"></span>
        </button>

        <button type="button" class="btn btn-sm btn-primary px-2 px-sm-3 d-flex align-items-center gap-1" title="Cetak Bracket (A4 Landscape)" @click="printBracket">
          <span class="fas fa-print" aria-hidden="true"></span>
          <span class="d-none d-sm-inline">Cetak Bracket</span>
        </button>
      </div>
    </div>

    <div
      ref="viewportRef"
      class="canvas-viewport w-100 position-relative bg-body-tertiary overflow-hidden"
      :style="{ cursor: isPanning ? 'grabbing' : 'grab', height: isFullscreen ? 'calc(100vh - 58px)' : '640px' }"
      @mousedown="startPan"
      @mousemove="onPan"
      @mouseup="endPan"
      @mouseleave="endPan"
      @wheel="onWheel"
    >
      <div
        ref="boardRef"
        class="canvas-board position-absolute p-4 d-flex align-items-stretch gap-5"
        :style="{
          transform: `translate(${panX}px, ${panY}px) scale(${scale})`,
          transformOrigin: '0 0',
        }"
      >
        <svg
          class="connector-svg position-absolute top-0 start-0 w-100 h-100"
          style="z-index: 1; pointer-events: none; overflow: visible;"
        >
          <path
            v-for="(path, idx) in connectorPaths"
            :key="idx"
            :d="path.d"
            :stroke="path.highlight ? '#2c7be5' : (path.isBye ? '#27bcfd' : '#94a3b8')"
            :stroke-width="path.highlight ? 2.5 : 2"
            :stroke-dasharray="path.isBye ? '5 4' : undefined"
            fill="none"
            stroke-linecap="round"
          />
        </svg>

        <div
          v-for="round in roundColumns"
          :key="round.round"
          class="round-column d-flex flex-column align-items-center position-relative"
          style="z-index: 2; min-width: 268px;"
        >
          <div class="round-header mb-3 text-center">
            <span class="badge bg-body text-800 fw-bold px-3 py-2 fs-10 rounded-pill shadow-sm border">
              {{ (round.round === 1 && byeCount > 0 && !showByeCards) ? 'Babak Awal (Play-In)' : getRoundTitle(round.round, roundColumns.length) }}
            </span>
          </div>

          <div class="d-flex flex-column justify-content-around flex-grow-1 w-100 gap-3">
            <template v-for="node in round.nodes" :key="node.id">
              <div
                v-if="!showByeCards && isByeNode(node)"
                class="bracket-bye-spacer"
                style="width: 264px; min-height: 112px; visibility: hidden; pointer-events: none;"
                aria-hidden="true"
              ></div>
              <BracketMatchCard
                v-else
                :node="node"
                :bye-label-a="byeFeederLabels[`${node.id}:a`] || ''"
                :bye-label-b="byeFeederLabels[`${node.id}:b`] || ''"
                @open-score="$emit('open-score', $event)"
                @edit-game="$emit('edit-game', $event)"
              />
            </template>
          </div>
        </div>

        <div
          v-if="thirdPlaceNodes.length > 0"
          class="round-column d-flex flex-column align-items-center position-relative ms-4"
          style="z-index: 2; min-width: 268px;"
        >
          <div class="round-header mb-3 text-center">
            <span class="badge badge-subtle-warning fw-bold px-3 py-2 fs-10 rounded-pill shadow-sm border border-warning-subtle">
              Perebutan Juara 3
            </span>
          </div>
          <div class="d-flex flex-column justify-content-center flex-grow-1 w-100 gap-3">
            <BracketMatchCard
              v-for="node in thirdPlaceNodes"
              :key="node.id"
              :node="node"
              @open-score="$emit('open-score', $event)"
              @edit-game="$emit('edit-game', $event)"
            />
          </div>
        </div>

        <div v-if="roundColumns.length === 0" class="text-center py-5 w-100 text-600">
          <span class="fas fa-sitemap fs-4 mb-2 d-block" aria-hidden="true"></span>
          Belum ada bagan pertandingan knockout yang digenerate.
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick, watch } from 'vue';
import BracketMatchCard from './BracketMatchCard.vue';

const props = defineProps({
  nodes: {
    type: Array,
    default: () => [],
  },
  phase: {
    type: Object,
    default: null,
  },
});

defineEmits(['open-score', 'edit-game']);

const containerRef = ref(null);
const viewportRef = ref(null);
const boardRef = ref(null);

const scale = ref(0.85);
const panX = ref(24);
const panY = ref(20);
const isPanning = ref(false);
const startMouseX = ref(0);
const startMouseY = ref(0);
const startPanX = ref(0);
const startPanY = ref(0);

const isFullscreen = ref(false);
const showByeCards = ref(false);
const connectorPaths = ref([]);
let resizeObserver = null;

const isByeNode = (node) => node.node_type === 'bye' || Boolean(node.game?.is_bye) || node.game?.game_status === 'bye';

const roundColumns = computed(() => {
  const knockoutNodes = props.nodes.filter(n => n.phase === 'knockout' || !n.phase);
  if (knockoutNodes.length === 0) return [];

  const grouped = {};
  knockoutNodes.forEach((node) => {
    const r = node.round || 1;
    if (!grouped[r]) grouped[r] = [];
    grouped[r].push(node);
  });

  return Object.keys(grouped)
    .sort((a, b) => Number(a) - Number(b))
    .map((r) => ({
      round: Number(r),
      nodes: grouped[r].sort((a, b) => (a.match_order || 0) - (b.match_order || 0)),
    }));
});

const thirdPlaceNodes = computed(() => props.nodes.filter(n => n.phase === 'third_place'));
const roundOneNodes = computed(() => props.nodes.filter(n => (n.phase === 'knockout' || !n.phase) && n.round === 1));
const slotCapacity = computed(() => roundOneNodes.value.length * 2);
const byeCount = computed(() => roundOneNodes.value.filter(isByeNode).length);
const participantCount = computed(() => Number(props.phase?.config?.team_count) || Math.max(0, slotCapacity.value - byeCount.value));
const playableMatches = computed(() => props.nodes.filter(n => !isByeNode(n)).length);
const byeFeederLabels = computed(() => {
  const labels = {};
  roundOneNodes.value.forEach((feeder) => {
    if (!isByeNode(feeder) || !feeder.next_node_id) return;
    const slot = feeder.next_slot === 'b' ? 'b' : 'a';
    const teamName = feeder.game?.team_a?.team_name || feeder.game?.team_b?.team_name;
    const seedLabel = feeder.game?.team_a_label && feeder.game.team_a_label !== 'BYE'
      ? feeder.game.team_a_label
      : (feeder.game?.team_b_label && feeder.game.team_b_label !== 'BYE' ? feeder.game.team_b_label : '');
    const label = teamName || (seedLabel ? `${seedLabel} (BYE)` : 'Unggulan (BYE)');
    labels[`${feeder.next_node_id}:${slot}`] = label;
  });
  return labels;
});

const toggleByeCards = () => {
  showByeCards.value = !showByeCards.value;
  nextTick(() => fitToView());
};

const getRoundTitle = (round, totalRounds) => {
  const diff = totalRounds - round;
  if (diff === 0) return 'Final';
  if (diff === 1) return 'Semifinal';
  if (diff === 2) return 'Perempat Final (QF)';
  if (diff === 3) return 'Babak 16 Besar';
  if (diff === 4) return 'Babak 32 Besar';
  if (diff === 5) return 'Babak 64 Besar';
  if (diff === 6) return 'Babak 128 Besar';
  return `Babak ${round}`;
};

const zoomIn = () => {
  scale.value = Math.min(2.0, Number((scale.value + 0.12).toFixed(2)));
};

const zoomOut = () => {
  scale.value = Math.max(0.35, Number((scale.value - 0.12).toFixed(2)));
};

const fitToView = () => {
  if (!viewportRef.value || !boardRef.value || roundColumns.value.length === 0) {
    scale.value = 0.9;
    panX.value = 24;
    panY.value = 20;
    nextTick(calculateConnectors);
    return;
  }

  const vw = viewportRef.value.clientWidth || 800;
  const vh = viewportRef.value.clientHeight || 600;
  const bw = boardRef.value.scrollWidth || 800;
  const bh = boardRef.value.scrollHeight || 600;

  const padding = 24;
  const fitX = (vw - padding * 2) / bw;
  const fitY = (vh - padding * 2) / bh;
  const nextScale = Math.max(0.35, Math.min(1.0, Number(Math.min(fitX, fitY).toFixed(2))));

  scale.value = nextScale;
  panX.value = Math.max(16, Math.round((vw - bw * nextScale) / 2));
  panY.value = Math.max(16, Math.round((vh - bh * nextScale) / 2));

  nextTick(calculateConnectors);
};

const onWheel = (e) => {
  if (!e.ctrlKey && !e.metaKey) return;
  e.preventDefault();
  const zoomFactor = 0.08;
  if (e.deltaY < 0) {
    scale.value = Math.min(2.0, Number((scale.value + zoomFactor).toFixed(2)));
  } else {
    scale.value = Math.max(0.35, Number((scale.value - zoomFactor).toFixed(2)));
  }
};

const startPan = (e) => {
  if (e.target.closest('button, input, select, a')) return;
  isPanning.value = true;
  startMouseX.value = e.clientX;
  startMouseY.value = e.clientY;
  startPanX.value = panX.value;
  startPanY.value = panY.value;
};

const onPan = (e) => {
  if (!isPanning.value) return;
  panX.value = startPanX.value + (e.clientX - startMouseX.value);
  panY.value = startPanY.value + (e.clientY - startMouseY.value);
};

const endPan = () => {
  isPanning.value = false;
};

const toggleFullscreen = async () => {
  if (!containerRef.value) return;
  try {
    if (!document.fullscreenElement) {
      await containerRef.value.requestFullscreen();
      isFullscreen.value = true;
    } else {
      await document.exitFullscreen();
      isFullscreen.value = false;
    }
  } catch {
    // ignore permission denial
  }
};

const onFullscreenChange = () => {
  isFullscreen.value = !!document.fullscreenElement;
  nextTick(() => fitToView());
};

const printBracket = () => {
  document.body.classList.add('printing-bracket');
  const cleanup = () => {
    document.body.classList.remove('printing-bracket');
    window.removeEventListener('afterprint', cleanup);
  };
  window.addEventListener('afterprint', cleanup);
  window.print();
  setTimeout(cleanup, 1000);
};

const calculateConnectors = () => {
  if (!boardRef.value || props.nodes.length === 0) {
    connectorPaths.value = [];
    return;
  }

  const boardRect = boardRef.value.getBoundingClientRect();
  const currentScale = scale.value || 1;
  const paths = [];

  props.nodes.forEach((node) => {
    if (!node.next_node_id) return;
    if (!showByeCards.value && isByeNode(node)) return;

    const fromEl = document.getElementById(`bracket-node-${node.id}`);
    const toEl = document.getElementById(`bracket-node-${node.next_node_id}`);

    if (fromEl && toEl) {
      const fromRect = fromEl.getBoundingClientRect();
      const toRect = toEl.getBoundingClientRect();

      const x1 = (fromRect.right - boardRect.left) / currentScale;
      const y1 = (fromRect.top + fromRect.height / 2 - boardRect.top) / currentScale;
      const x2 = (toRect.left - boardRect.left) / currentScale;
      const y2 = (toRect.top + toRect.height / 2 - boardRect.top) / currentScale;

      const cx1 = x1 + (x2 - x1) * 0.55;
      const cx2 = x2 - (x2 - x1) * 0.45;
      const isByeNodeValue = node.node_type === 'bye' || Boolean(node.game?.is_bye) || node.game?.game_status === 'bye';
      const isCompleted = node.game?.game_status === 'finished' || (isByeNodeValue && Boolean(node.game?.team_a_id || node.game?.team_b_id));

      paths.push({
        d: `M ${x1} ${y1} C ${cx1} ${y1}, ${cx2} ${y2}, ${x2} ${y2}`,
        highlight: isCompleted,
        isBye: isByeNodeValue,
      });
    }
  });

  connectorPaths.value = paths;
};

watch(
  () => props.nodes.length,
  () => {
    nextTick(() => fitToView());
  }
);

watch(
  () => [props.nodes, scale.value, showByeCards.value],
  () => {
    nextTick(calculateConnectors);
  },
  { deep: true }
);

onMounted(() => {
  document.addEventListener('fullscreenchange', onFullscreenChange);
  window.addEventListener('resize', calculateConnectors);
  if (typeof ResizeObserver !== 'undefined' && containerRef.value) {
    resizeObserver = new ResizeObserver(() => nextTick(calculateConnectors));
    resizeObserver.observe(containerRef.value);
  }
  nextTick(() => fitToView());
});

onUnmounted(() => {
  document.removeEventListener('fullscreenchange', onFullscreenChange);
  window.removeEventListener('resize', calculateConnectors);
  resizeObserver?.disconnect();
  document.body.classList.remove('printing-bracket');
});
</script>

<style scoped>
.bracket-canvas-container {
  user-select: none;
}
.bracket-canvas-container.is-fullscreen {
  height: 100vh !important;
  border-radius: 0 !important;
  border: none !important;
}
</style>

<style>
@media print {
  @page {
    size: A4 landscape;
    margin: 8mm;
  }

  body.printing-bracket * {
    visibility: hidden !important;
  }

  body.printing-bracket #bracket-canvas-container,
  body.printing-bracket #bracket-canvas-container * {
    visibility: visible !important;
  }

  body.printing-bracket #bracket-canvas-container {
    position: fixed !important;
    left: 0 !important;
    top: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    border: none !important;
    background: white !important;
    box-shadow: none !important;
    overflow: visible !important;
  }

  body.printing-bracket .canvas-viewport {
    height: auto !important;
    overflow: visible !important;
  }

  body.printing-bracket .canvas-board {
    transform: none !important;
    padding: 10px !important;
  }

  .d-print-none,
  .canvas-toolbar {
    display: none !important;
  }
}
</style>
