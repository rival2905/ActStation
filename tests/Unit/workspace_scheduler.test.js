import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
import {filterGames, movable, gameTime} from '../../resources/js/scheduler/schedule.js';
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
