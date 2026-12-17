import { reactive, computed } from 'vue';
import { useApi } from './useApi.js';

export function useScheduler(apiBase, eventId) {
    const api = useApi(apiBase);
    const state = reactive({
        loading: false, actionLoading: false, error: null, validationErrors: {}, successMessage: null,
        event: { id: eventId }, categories: [], selectedCategoryId: null,
        phases: [], games: [], courts: [], allCourts: [], settings: {}, breaks: [], participants: [],
    });

    const activeCategory = computed(() => state.categories.find(c => c.id === state.selectedCategoryId));
    const poolPhase = computed(() => state.phases.find(p => p.phase_type === 'pool'));
    const knockoutPhase = computed(() => state.phases.find(p => p.phase_type === 'knockout'));
    const pools = computed(() => poolPhase.value?.pools || []);
    const bracketNodes = computed(() => knockoutPhase.value?.bracket_nodes || knockoutPhase.value?.nodes || []);
    const clearMessages = () => {
        state.error = null;
        state.validationErrors = {};
        state.successMessage = null;
    };
    const handleError = err => {
        state.validationErrors = err.errors || {};
        state.error = Object.values(state.validationErrors).flat()[0] || err.message || 'Koneksi terganggu. Coba lagi.';
    };

    let latest = 0;
    async function loadConfig(categoryId = state.selectedCategoryId) {
        const sequence = ++latest;
        clearMessages();
        state.loading = true;
        try {
            const res = await api.get('/config', categoryId ? {category_id: categoryId} : {});
            if (sequence !== latest) return false;
            const data = res.data ?? res;
            if (!Array.isArray(data.categories)) throw new Error('Muat ulang halaman untuk masuk kembali.');
            const selected = data.active_category_id ?? categoryId ?? data.categories[0]?.id ?? null;
            const inCategory = item => Number(item.event_category_id) === Number(selected);
            state.event = {id: data.id, title: data.title, starts_at: data.starts_at, ends_at: data.ends_at};
            state.categories = data.categories;
            state.selectedCategoryId = selected;
            state.courts = Array.isArray(data.courts) ? data.courts.map(court => ({ ...court, id: court.venue_court_id })) : [];
            state.allCourts = data.all_courts || [];
            const courtById = new Map();
            for (const c of state.allCourts) courtById.set(Number(c.id), { id: Number(c.id), name: c.name });
            for (const c of state.courts) courtById.set(Number(c.id), { id: Number(c.id), name: c.name });
            const attachCourt = g => (g && g.venue_court_id && !g.venue_court)
                ? { ...g, venue_court: courtById.get(Number(g.venue_court_id)) || null }
                : g;
            state.settings = data.schedule_settings || {start_time:'08:00',end_time_daily:'21:00',break_between_games:0};
            state.breaks = data.schedule_breaks || [];
            state.participants = (data.participants || []).filter(inCategory);
            state.phases = (data.phases || []).filter(inCategory).map(phase => ({
                ...phase,
                games: (phase.games || []).map(attachCourt),
                bracket_nodes: (phase.bracket_nodes || phase.nodes || []).map(n => n.game ? { ...n, game: attachCourt(n.game) } : n),
                nodes: (phase.nodes || phase.bracket_nodes || []).map(n => n.game ? { ...n, game: attachCourt(n.game) } : n),
            }));
            state.games = (data.games || []).filter(inCategory).map(attachCourt);
            for (const pool of pools.value) {
                pool.teams.sort((a,b) => (a.rank ?? a.seed) - (b.rank ?? b.seed));
            }
            return true;
        } catch (err) {
            if (sequence === latest) handleError(err);
            return false;
        } finally {
            if (sequence === latest) state.loading = false;
        }
    }

    async function change(send, message) {
        if (state.actionLoading || state.loading) return false;
        clearMessages();
        state.actionLoading = true;
        try {
            await send();
            if (await loadConfig()) state.successMessage = message;
            else state.error = 'Perubahan tersimpan. Muat ulang data sebelum melanjutkan.';
            return true;
        } catch (err) {
            handleError(err);
            return false;
        } finally {
            state.actionLoading = false;
        }
    }

    const setup = payload => change(() =>
        api.post('/phases', {...payload, event_category_id:state.selectedCategoryId, generate:true}),
        'Babak berhasil disusun.');

    const swapSeeds = (poolId, first, second) => {
        const ids = pools.value.find(pool => pool.id === poolId).teams.map(t => t.event_participant_id);
        const a = ids.indexOf(first);
        const b = ids.indexOf(second);
        if (a < 0 || b < 0 || a === b) return;
        [ids[a], ids[b]] = [ids[b], ids[a]];
        return change(() => api.post('/assign-teams', {phase_id:poolPhase.value.id, pool_id:poolId, teams:ids}), 'Urutan unggulan disimpan.');
    };

    return {
        state, activeCategory, poolPhase, knockoutPhase, pools, bracketNodes, clearMessages,
        loadConfig, setup, swapSeeds,
        seed: teams => change(() => api.post('/assign-teams', {phase_id:knockoutPhase.value.id, teams, cross_pool:false}), 'Tim ditempatkan di bagan gugur.'),
        resetPhase: id => change(() => api.post('/phases/' + id + '/reset'), 'Babak dikosongkan.'),
        resetAll: () => change(() => api.del('/reset-all?category_id=' + state.selectedCategoryId), 'Bagan kategori dikosongkan.'),
        recalculateSchedule: () => change(() => api.post('/schedule/recalculate', {category_id:state.selectedCategoryId}), 'Jadwal kategori disusun ulang.'),
        updateGame: (id, data) => change(() => api.put('/games/' + id, data), 'Jadwal pertandingan disimpan.'),
        finalizeGame: (id, a, b) => change(() => api.post('/finalize-game/' + id, {score_a:a, score_b:b}), 'Hasil pertandingan disimpan.'),
        saveSettings: data => change(() => api.post('/schedule-settings', data), 'Pengaturan event disimpan.'),
        storeBreak: data => change(() => api.post('/schedule-breaks', data), 'Istirahat ditambahkan.'),
        destroyBreak: id => change(() => api.del('/schedule-breaks/' + id), 'Istirahat dihapus.'),
    };
}
