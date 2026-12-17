import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
import {
    buildDailySlots,
    detectScheduleConflicts,
    eventDays,
    filterGames,
    formatDayLabel,
    formatTimeRange,
    gameTime,
    movable,
    suggestNextSlot,
} from '../../resources/js/scheduler/schedule.js';
import {useScheduler} from '../../resources/js/scheduler/composables/useScheduler.js';

test('search and schedule filters preserve locked games and event wall time', () => {
    const first = {id:1,game_status:'scheduled',team_a:{team_name:'Satria'}};
    const second = {id:2,game_status:'finished',team_b_label:'Satria',game_time:'2027-01-03T09:10:00+00:00'};
    assert.deepEqual(filterGames([first,second],'satRIA','all'),[second,first]);
    assert.deepEqual(filterGames([first,second],'','pending'),[first]);
    assert.equal(gameTime(second.game_time),'2027-01-03 09:10');
    for (const game_status of ['live','finished','cancelled','bye']) assert.equal(movable({game_status}),false);
    assert.equal(movable({...first,is_bye:true}),false);
});

test('late category responses cannot overwrite another category or its saved breaks', async t => {
    const previous = globalThis.document;
    globalThis.document = {querySelector:()=>null,cookie:''};
    t.after(()=>{globalThis.document=previous;});
    const pending = [];
    t.mock.method(globalThis,'fetch',()=>new Promise(resolve=>pending.push(resolve)));
    const {state,loadConfig} = useScheduler('/api',1);
    const first = loadConfig(1);
    const second = loadConfig(2);
    const response = id=>Response.json({data:{active_category_id:id,categories:[{id:1},{id:2}],
        games:[{event_category_id:1},{event_category_id:2}],schedule_settings:{break_between_games:12},schedule_breaks:[{id}]}});
    pending[1](response(2));
    await second;
    pending[0](response(1));
    await first;
    assert.equal(state.selectedCategoryId,2);
    assert.equal(state.games.length,1);
    assert.equal(state.games[0].event_category_id,2);
    assert.equal(state.settings.break_between_games,12);
    assert.equal(state.breaks[0].id,2);
});

const composable = fs.readFileSync(new URL('../../resources/js/scheduler/composables/useScheduler.js', import.meta.url), 'utf8');

const source = fs.readFileSync(new URL('../../resources/js/scheduler/components/SchedulerApp.vue', import.meta.url), 'utf8');

test('scheduler uses venue court IDs rather than event selection row IDs', () => {
    const assignment = composable.match(/state\.courts = .*;/)[0];
    const context = { state: {}, data: { courts: [{ id: 9999, venue_court_id: 17, name: 'GOR A — 1' }] } };
    vm.runInNewContext(assignment, context);
    assert.equal(context.state.courts[0].id, 17);
    assert.equal(context.state.courts[0].name, 'GOR A — 1');
});

test('schedule recalculation requires explicit confirmation before mutation', async () => {
    const body = source.match(/const confirmRecalculateSchedule = async \(\) => \{([\s\S]*?)\n\};/);
    assert.ok(body, 'production confirmation handler exists');
    for (const accepted of [false, true]) {
        let calls = 0;
        const context = { confirm: () => accepted, recalculateSchedule: async () => calls++ };
        await vm.runInNewContext(`(async () => {${body[1]} })()`, context);
        assert.equal(calls, accepted ? 1 : 0);
    }
    assert.match(source, /@click="confirmRecalculateSchedule"/);
});

test('eventDays and buildDailySlots generate chronological wall-clock slots skipping breaks', () => {
    const days = eventDays({ starts_at: '2026-12-20T00:00:00+00:00', ends_at: '2026-12-22T00:00:00+00:00' });
    assert.deepEqual(days, ['2026-12-20', '2026-12-21', '2026-12-22']);
    assert.equal(formatDayLabel('2026-12-20'), 'Min, 20 Des');
    assert.equal(formatTimeRange('2026-12-20T09:00:00+00:00', 60), '09:00–10:00 WIB');

    const slots = buildDailySlots(
        '2026-12-20',
        { start_time: '08:00:00', end_time_daily: '13:00:00', break_between_games: 10 },
        [{ id: 1, date: '2026-12-20', start_time: '10:15:00', end_time: '11:00:00', label: 'Istirahat' }],
        60
    );

    assert.deepEqual(
        slots.map(s => `${s.type}:${s.start}-${s.end}`),
        ['slot:08:00-09:00', 'slot:09:10-10:10', 'break:10:15-11:00', 'slot:11:00-12:00']
    );
});

test('detectScheduleConflicts flags court, team, and break overlaps and suggestNextSlot avoids occupied slots', () => {
    const settings = { start_time: '08:00', end_time_daily: '12:00', break_between_games: 15, durations: { knockout: 60 } };
    const phases = [{ id: 1, phase_type: 'knockout' }];
    const breaks = [{ id: 1, date: '2026-12-20', start_time: '10:00', end_time: '10:30', label: 'Ishoma' }];
    const games = [
        { id: 1, tournament_phase_id: 1, venue_court_id: 1, game_status: 'scheduled', team_a_id: 10, team_b_id: 11, game_time: '2026-12-20T08:00:00+00:00' },
        { id: 2, tournament_phase_id: 1, venue_court_id: 1, game_status: 'scheduled', team_a_id: 12, team_b_id: 13, game_time: '2026-12-20T09:05:00+00:00' },
        { id: 3, tournament_phase_id: 1, venue_court_id: 2, game_status: 'scheduled', team_a_id: 10, team_b_id: 14, game_time: '2026-12-20T08:30:00+00:00' },
        { id: 4, tournament_phase_id: 1, venue_court_id: 2, game_status: 'scheduled', team_a_id: 15, team_b_id: 16, game_time: '2026-12-20T09:50:00+00:00' },
    ];

    const conflicts = detectScheduleConflicts(games, phases, settings, breaks);
    assert.ok(conflicts[1].some(c => c.code === 'court_overlap'));
    assert.ok(conflicts[1].some(c => c.code === 'team_overlap'));
    assert.ok(conflicts[2].some(c => c.code === 'court_overlap'));
    assert.ok(conflicts[3].some(c => c.code === 'team_overlap'));
    assert.ok(conflicts[4].some(c => c.code === 'break_overlap'));

    const next = suggestNextSlot(1, games, phases, settings, breaks, { starts_at: '2026-12-20', ends_at: '2026-12-20' }, '2026-12-20', 60);
    assert.deepEqual(next, { date: '2026-12-20', time: '10:30', datetime: '2026-12-20T10:30' });
});
