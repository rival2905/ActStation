export const movable = game => game.game_status === 'scheduled' && !game.is_bye;
export const unscheduled = game => movable(game) && (!game.game_time || !game.venue_court_id);
export const teamName = (game, side) => game['team_' + side]?.team_name || game['team_' + side + '_label'] || 'Belum ditentukan';

// The organizer workspace stores event wall-clock values and labels them WIB.
export const gameTime = value => value ? value.slice(0, 16).replace('T', ' ') : 'Tanpa waktu';

export function filterGames(games, query, filter) {
    const term = query.trim().toLowerCase();
    return games.filter(game => {
        if (filter === 'pending' && !unscheduled(game)) return false;
        if (filter === 'scheduled' && (unscheduled(game) || game.game_status !== 'scheduled')) return false;
        if (filter === 'finished' && game.game_status !== 'finished') return false;
        return [game.match_label, game.round_label, teamName(game, 'a'), teamName(game, 'b'), game.game_time].join(' ').toLowerCase().includes(term);
    }).sort((a, b) => (a.game_time || 'z').localeCompare(b.game_time || 'z') || a.sort_order - b.sort_order || a.id - b.id);
}

const WEEKDAYS_ID = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

export function parseClock(hhmm) {
    if (!hhmm || typeof hhmm !== 'string') return null;
    const match = hhmm.trim().match(/^(\d{1,2}):(\d{2})/);
    if (!match) return null;
    const h = Number(match[1]);
    const m = Number(match[2]);
    if (h < 0 || h > 23 || m < 0 || m > 59) return null;
    return h * 60 + m;
}

export function formatClock(minutes) {
    const clamped = Math.max(0, Math.min(23 * 60 + 59, Math.round(minutes)));
    const h = String(Math.floor(clamped / 60)).padStart(2, '0');
    const m = String(clamped % 60).padStart(2, '0');
    return `${h}:${m}`;
}

export const gameDate = iso => (iso && typeof iso === 'string' && iso.length >= 10) ? iso.slice(0, 10) : '';
export const gameClock = iso => (iso && typeof iso === 'string' && iso.length >= 16) ? iso.slice(11, 16) : '';

export function formatDayLabel(dateStr) {
    if (!dateStr || typeof dateStr !== 'string') return '';
    const parts = dateStr.slice(0, 10).split('-').map(Number);
    if (parts.length !== 3 || parts.some(Number.isNaN)) return dateStr;
    const dt = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
    const dayName = WEEKDAYS_ID[dt.getUTCDay()] || '';
    const monthName = MONTHS_ID[parts[1] - 1] || parts[1];
    return `${dayName}, ${parts[2]} ${monthName}`;
}

export function formatTimeRange(iso, durationMin = 60) {
    const clock = gameClock(iso);
    if (!clock) return 'Tanpa waktu';
    const startMin = parseClock(clock);
    if (startMin === null) return `${clock} WIB`;
    const endMin = Math.min(23 * 60 + 59, startMin + Math.max(1, Number(durationMin || 60)));
    return `${clock}–${formatClock(endMin)} WIB`;
}

export function gameDuration(game, phases = [], settings = {}) {
    const durations = settings?.durations;
    if (typeof durations === 'number' && Number.isFinite(durations)) {
        return Math.max(1, durations);
    }
    if (durations && typeof durations === 'object') {
        const phase = (phases || []).find(p => Number(p.id) === Number(game?.tournament_phase_id));
        const phaseType = phase?.phase_type;
        if (phaseType && durations[phaseType] !== undefined && durations[phaseType] !== null) {
            return Math.max(1, Number(durations[phaseType]));
        }
        if (durations.default !== undefined) return Math.max(1, Number(durations.default));
        if (durations.game !== undefined) return Math.max(1, Number(durations.game));
    }
    return 60;
}

export function eventDays(event = {}, games = []) {
    const set = new Set();
    const startStr = gameDate(event?.starts_at);
    const endStr = gameDate(event?.ends_at) || startStr;

    if (startStr) {
        const [sy, sm, sd] = startStr.split('-').map(Number);
        const [ey, em, ed] = (endStr || startStr).split('-').map(Number);
        if (![sy, sm, sd, ey, em, ed].some(Number.isNaN)) {
            const cursor = new Date(Date.UTC(sy, sm - 1, sd));
            const end = new Date(Date.UTC(ey, em - 1, ed));
            let guard = 0;
            while (cursor <= end && guard++ < 31) {
                set.add(cursor.toISOString().slice(0, 10));
                cursor.setUTCDate(cursor.getUTCDate() + 1);
            }
        }
    }

    for (const g of games || []) {
        const d = gameDate(g?.game_time);
        if (d) set.add(d);
    }

    if (set.size === 0) {
        set.add(new Date().toISOString().slice(0, 10));
    }

    return [...set].sort();
}

export function buildDailySlots(dateStr, settings = {}, breaks = [], durationMin = 60) {
    const startMin = parseClock(settings?.start_time || '08:00') ?? 8 * 60;
    const endMin = parseClock(settings?.end_time_daily || '21:00') ?? 21 * 60;
    const gap = Math.max(0, Number(settings?.break_between_games ?? 0));
    const dur = Math.max(1, Number(durationMin || 60));

    if (endMin <= startMin) return [];

    const dayBreaks = (breaks || [])
        .filter(b => gameDate(b?.date) === dateStr)
        .map(b => ({
            id: b.id,
            label: b.label || 'Istirahat',
            startMin: parseClock(b.start_time),
            endMin: parseClock(b.end_time),
        }))
        .filter(b => b.startMin !== null && b.endMin !== null && b.endMin > b.startMin)
        .sort((a, b) => a.startMin - b.startMin);

    const emittedBreaks = new Set();
    const items = [];
    let cursor = startMin;
    let guard = 0;

    while (cursor + dur <= endMin && guard++ < 200) {
        const hitBreak = dayBreaks.find(b => cursor < b.endMin && cursor + dur > b.startMin);
        if (hitBreak) {
            const key = `${hitBreak.startMin}-${hitBreak.endMin}`;
            if (!emittedBreaks.has(key)) {
                emittedBreaks.add(key);
                items.push({
                    type: 'break',
                    label: hitBreak.label,
                    start: formatClock(hitBreak.startMin),
                    end: formatClock(hitBreak.endMin),
                    startMin: hitBreak.startMin,
                    endMin: hitBreak.endMin,
                });
            }
            cursor = Math.max(cursor + 1, hitBreak.endMin);
            continue;
        }

        items.push({
            type: 'slot',
            start: formatClock(cursor),
            end: formatClock(cursor + dur),
            startMin: cursor,
            endMin: cursor + dur,
        });
        cursor += dur + gap;
    }

    for (const b of dayBreaks) {
        const key = `${b.startMin}-${b.endMin}`;
        if (!emittedBreaks.has(key) && b.startMin >= startMin && b.startMin < endMin) {
            emittedBreaks.add(key);
            items.push({
                type: 'break',
                label: b.label,
                start: formatClock(b.startMin),
                end: formatClock(b.endMin),
                startMin: b.startMin,
                endMin: b.endMin,
            });
        }
    }

    return items.sort((a, b) => a.startMin - b.startMin || (a.type === 'break' ? -1 : 1));
}

export function detectScheduleConflicts(games = [], phases = [], settings = {}, breaks = []) {
    const conflicts = {};
    const gap = Math.max(0, Number(settings?.break_between_games ?? 0));
    const addConflict = (gameId, code, label) => {
        if (!conflicts[gameId]) conflicts[gameId] = [];
        if (!conflicts[gameId].some(c => c.code === code)) {
            conflicts[gameId].push({ code, label });
        }
    };

    const timed = (games || [])
        .filter(g => !g.is_bye && !['cancelled', 'bye'].includes(g.game_status) && gameDate(g.game_time) && gameClock(g.game_time))
        .map(g => {
            const startMin = parseClock(gameClock(g.game_time));
            const dur = gameDuration(g, phases, settings);
            return {
                game: g,
                date: gameDate(g.game_time),
                startMin,
                endMin: startMin !== null ? startMin + dur : null,
            };
        })
        .filter(item => item.startMin !== null);

    for (const item of timed) {
        for (const b of breaks || []) {
            if (gameDate(b?.date) !== item.date) continue;
            const bStart = parseClock(b.start_time);
            const bEnd = parseClock(b.end_time);
            if (bStart !== null && bEnd !== null && item.startMin < bEnd && item.endMin > bStart) {
                addConflict(item.game.id, 'break_overlap', `Bentrok waktu istirahat (${b.label || 'Istirahat'})`);
            }
        }
    }

    for (let i = 0; i < timed.length; i++) {
        for (let j = i + 1; j < timed.length; j++) {
            const a = timed[i];
            const b = timed[j];
            if (a.date !== b.date) continue;

            const overlapsWithGap = a.startMin < (b.endMin + gap) && (a.endMin + gap) > b.startMin;
            if (!overlapsWithGap) continue;

            if (a.game.venue_court_id && b.game.venue_court_id && Number(a.game.venue_court_id) === Number(b.game.venue_court_id)) {
                addConflict(a.game.id, 'court_overlap', 'Bentrok lapangan dengan laga lain');
                addConflict(b.game.id, 'court_overlap', 'Bentrok lapangan dengan laga lain');
            }

            const aTeams = [a.game.team_a_id, a.game.team_b_id].filter(Boolean).map(Number);
            const bTeams = [b.game.team_a_id, b.game.team_b_id].filter(Boolean).map(Number);
            if (aTeams.some(id => bTeams.includes(id))) {
                addConflict(a.game.id, 'team_overlap', 'Tim bermain di dua laga berdekatan');
                addConflict(b.game.id, 'team_overlap', 'Tim bermain di dua laga berdekatan');
            }
        }
    }

    return conflicts;
}

export function suggestNextSlot(courtId, games = [], phases = [], settings = {}, breaks = [], event = {}, preferredDate = null, durationMin = 60, ignoreGameId = null) {
    if (!courtId) return null;
    const allDays = eventDays(event, games);
    const orderedDays = preferredDate
        ? [preferredDate, ...allDays.filter(d => d !== preferredDate)]
        : allDays;
    const gap = Math.max(0, Number(settings?.break_between_games ?? 0));
    const dur = Math.max(1, Number(durationMin || 60));

    for (const day of orderedDays) {
        const slots = buildDailySlots(day, settings, breaks, dur).filter(s => s.type === 'slot');
        const occupied = (games || [])
            .filter(g => Number(g.id) !== Number(ignoreGameId)
                && Number(g.venue_court_id) === Number(courtId)
                && gameDate(g.game_time) === day
                && !g.is_bye
                && !['cancelled', 'bye'].includes(g.game_status)
                && gameClock(g.game_time))
            .map(g => {
                const start = parseClock(gameClock(g.game_time));
                const gDur = gameDuration(g, phases, settings);
                return start !== null ? [start, start + gDur + gap] : null;
            })
            .filter(Boolean);

        for (const slot of slots) {
            const clash = occupied.some(([oStart, oEnd]) => slot.startMin < oEnd && (slot.endMin + gap) > oStart);
            if (!clash) {
                return {
                    date: day,
                    time: slot.start,
                    datetime: `${day}T${slot.start}`,
                };
            }
        }
    }

    return null;
}
