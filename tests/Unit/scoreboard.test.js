/**
 * Unit tests for scoreboard.js
 * Run with: node --test tests/Unit/scoreboard.test.js
 */

import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import { scoreShortcut } from '../../resources/js/scoreboard-operator.js';

it('operator shortcuts target the correct side and ignore unassigned keys', () => {
  for (const delta of [1, 2, 3]) {
    assert.deepEqual(scoreShortcut('Digit' + delta), {team:'home', delta});
    assert.deepEqual(scoreShortcut('Numpad' + (delta + 6)), {team:'away', delta});
  }
  assert.equal(scoreShortcut('Digit0'), null);
  assert.equal(scoreShortcut('KeyA'), null);
});

import {
  generateUuid,
  formatGameClock,
  formatShotClock,
  formatTimeoutClock,
  interpolateClock,
  buildScoreboardCommand,
  buildFinishPayload,
  ScoreboardSignalManager,
  ScoreboardClient,
  initScoreboardConsole,
  initScoreboardDisplay
} from '../../resources/js/scoreboard.js';

it('stops a spectator display after cancellation without treating it as a network failure', async (t) => {
  t.mock.method(globalThis, 'fetch', async () => ({ok: false, status: 410}));
  const client = new ScoreboardClient({snapshotUrl: '/display-snapshot'});
  let notice;
  client.on('expiry', event => { notice = event.message; });
  client.startPolling();
  try {
    await client.fetchLatestSnapshot();
    assert.equal(client.pollIntervalId, null);
    assert.equal(client.isFinished(), true);
    assert.equal(notice, 'Sesi dibatalkan.');
    assert.equal(client.isOffline, false);
  } finally {
    client.stopPolling();
  }
});

it('horns use distinct sustained dual tones for game and shot expiry without clipping', () => {
  const manager = new ScoreboardSignalManager();
  manager.audioEnabled = true;
  const oscillators = [], gains = [];
  const param = () => ({events:[], setValueAtTime(value,time) {this.events.push(['set',value,time]);}, linearRampToValueAtTime(value,time) {this.events.push(['ramp',value,time]);}});
  manager.audioContext = {currentTime:10,destination:{},
    createOscillator() {const o={frequency:param(),connect(){},start(){},stop(time){this.stopped=time;}};oscillators.push(o);return o;},
    createGain() {const g={gain:param(),connect(){}};gains.push(g);return g;}
  };
  manager.processSignal({signal_id:'game',kind:'game_expired',duration_ms:2000,expires_at_ms:5000},1000);
  const game = oscillators.splice(0);
  const gameEnd = game[0].stopped;
  manager.processSignal({signal_id:'shot',kind:'shot_expired',duration_ms:2000,expires_at_ms:5000},1000);
  const shot = oscillators.splice(0);
  assert.equal(game.length,2); assert.equal(shot.length,2);
  assert.ok(game[0].frequency.events[0][1] > shot[0].frequency.events[0][1]);
  assert.ok(gameEnd > shot[0].stopped);
  assert.ok(gains.every(g=>Math.max(...g.gain.events.map(e=>e[1])) <= 0.45));
  assert.ok(gains.every(g=>g.gain.events.some(e=>e[0]==='set' && e[1]>0 && e[2]>10.1)), 'horn sustains before release');
});

it('personal client uses personal API and retains authoritative trial metadata', async () => {
  const saved = globalThis.fetch;
  const client = new ScoreboardClient({sessionId:'trial', personal:true, silent:true});
  globalThis.fetch = async (url, options) => {
    assert.equal(url, '/api/v1/scoreboard/personal/sessions/trial');
    assert.equal(options.credentials, 'same-origin');
    return {ok:true,json:async()=>({data:{id:'trial',status:'active',server_time_ms:Date.now(),state:{revision:0},trial:{limited:true,starts_remaining:0}}})};
  };
  try { await client.fetchLatestSnapshot(); assert.equal(client.session.trial.starts_remaining, 0); }
  finally {globalThis.fetch=saved;}
});

it('personal commands and finish never call community APIs', async () => {
  const saved = globalThis.fetch;
  const calls = [];
  const snapshot = {id:'trial',status:'active',server_time_ms:Date.now(),state:{revision:0,authority_epoch:1,schema_version:'basketball.v1'}};
  const client = new ScoreboardClient({sessionId:'trial',personal:true,initialSession:snapshot,silent:true});
  globalThis.fetch = async (url, options) => {
    calls.push(url);
    assert.ok(url.startsWith('/api/v1/scoreboard/personal/sessions/trial/'));
    const payload = JSON.parse(options.body);
    if (url.endsWith('/commands')) return {ok:true,json:async()=>({data:{status:'applied',snapshot:{...snapshot,state:{...snapshot.state,revision:1}}}})};
    assert.equal(payload.record_result, false);
    return {ok:true,json:async()=>({data:{...snapshot,status:'finished',state:{revision:2}}})};
  };
  try {
    await client.sendCommand('game_clock.stop');
    await client.finishSession({recordResult:false});
    assert.equal(calls.length, 2); assert.equal(client.isFinished(), true);
  } finally {globalThis.fetch=saved;}
});

it('Horn click activates audio before command and updates audio button', async () => {
  const saved = {document:globalThis.document,window:globalThis.window,requestAnimationFrame:globalThis.requestAnimationFrame,cancelAnimationFrame:globalThis.cancelAnimationFrame};
  const handlers = {};
  const audio = {addEventListener(type, fn){handlers.audio=fn;}, innerHTML:'',className:''};
  const horn = {getAttribute(name){return name==='data-scoreboard-cmd'?'horn.trigger':null;},addEventListener(type,fn){handlers.horn=fn;}};
  let resumed=0, binding;
  globalThis.window = {AudioContext:class {constructor(){this.state='suspended';} resume(){resumed++;this.state='running';return Promise.resolve();}}};
  globalThis.document = {getElementById:id=>id==='btnEnableAudio'?audio:null,querySelectorAll:selector=>selector==='[data-scoreboard-cmd]'?[horn]:[],querySelector:()=>null};
  globalThis.requestAnimationFrame=()=>1;globalThis.cancelAnimationFrame=()=>{};
  try {
    binding=initScoreboardConsole({sessionId:'horn'});
    let sent=0;
    binding.client.sendCommand=async type=>{assert.equal(type,'horn.trigger');assert.equal(binding.client.signalManager.isAudioActive(),true);assert.equal(resumed,1);sent++;};
    await handlers.horn();
    assert.equal(sent,1);assert.match(audio.innerHTML,/Audio Aktif/);
  } finally {binding?.destroy();Object.assign(globalThis,saved);}
});

it('client without confirmed snapshot never enables commands', () => {
  assert.equal(new ScoreboardClient({sessionId:'demo'}).canAcceptCommands(), false);
});

it('display polling uses signed snapshot URL without login credentials', async () => {
  const saved = globalThis.fetch;
  const url = '/api/v1/scoreboard/sessions/demo/display-snapshot?signature=test';
  const client = new ScoreboardClient({sessionId:'demo', snapshotUrl:url, silent:true});
  globalThis.fetch = async (target, options) => {
    assert.equal(target, url);
    assert.equal(options.credentials, 'omit');
    assert.equal(options.cache, 'no-store');
    return {ok:true, json:async () => ({data:{id:'demo', status:'active', server_time_ms:Date.now(), state:{revision:0}}})};
  };
  try { await client.fetchLatestSnapshot(); assert.equal(client.session?.id, 'demo'); assert.equal(client.isOffline, false); }
  finally { globalThis.fetch = saved; }
});

it('slow snapshot requests never overlap across polling and manual refresh', async () => {
  const saved = globalThis.fetch;
  let release;
  let calls = 0;
  const client = new ScoreboardClient({sessionId:'demo'});
  globalThis.fetch = () => { calls++; return new Promise(resolve => { release = resolve; }); };
  try {
    const first = client.fetchLatestSnapshot();
    const second = client.fetchLatestSnapshot();
    assert.equal(calls, 1);
    assert.equal(first, second);
    release({ok:true, json:async () => ({data:{id:'demo', status:'active', state:{revision:0}}})});
    await Promise.all([first, second]);
    const next = client.fetchLatestSnapshot();
    assert.equal(calls, 2);
    release({ok:false});
    await next;
    assert.equal(client.isOffline, true);
  } finally { globalThis.fetch = saved; }
});

it('polling does not compete with an in-flight command', async () => {
  const savedFetch = globalThis.fetch;
  const savedInterval = globalThis.setInterval;
  const savedClear = globalThis.clearInterval;
  let tick;
  let calls = 0;
  const client = new ScoreboardClient({sessionId:'demo'});
  globalThis.setInterval = callback => { tick = callback; return 1; };
  globalThis.clearInterval = () => {};
  globalThis.fetch = async () => { calls++; return {ok:false}; };
  try {
    client.startPolling();
    client.inFlight = true;
    await tick();
    assert.equal(calls, 0);
    client.inFlight = false;
    await tick();
    assert.equal(calls, 1);
  } finally {
    client.stopPolling();
    globalThis.fetch = savedFetch;
    globalThis.setInterval = savedInterval;
    globalThis.clearInterval = savedClear;
  }
});

it('console and display present identical asymmetric teams timeouts periods and clock states', () => {
  const saved = {document:globalThis.document, requestAnimationFrame:globalThis.requestAnimationFrame, cancelAnimationFrame:globalThis.cancelAnimationFrame};
  const element = () => ({textContent:'', innerHTML:'', style:{}, classList:{add(){}, remove(){}}, setAttribute(key,value){ this[key]=value; }});
  const ids = Object.fromEntries(['displayHomeScore','displayAwayScore','displayHomeName','displayAwayName','displayHomeFouls','displayAwayFouls','displayPeriod','possessionHome','possessionAway','homeTimeoutDots','awayTimeoutDots','displayHomeTimeouts','displayAwayTimeouts','gameClockStatusBadge','shotClockStatusBadge','displayTimeoutClock'].map(id => [id,element()]));
  const selectors = Object.fromEntries(['home-score','away-score','home-name','away-name','home-fouls','away-fouls','period','possession-home','possession-away','game-status','shot-status','timeout-clock'].map(name => ['.display-'+name,element()]));
  globalThis.document = {getElementById:id => ids[id] || null, querySelectorAll:selector => selectors[selector] ? [selectors[selector]] : [], querySelector:()=>null};
  const frames = [];
  const renderClocks = () => { frames.splice(0).forEach(frame => frame()); };
  globalThis.requestAnimationFrame = frame => { frames.push(frame); return 1; };
  globalThis.cancelAnimationFrame = () => {};
  let consoleBinding, displayBinding;
  try {
    consoleBinding = initScoreboardConsole({sessionId:'fixture'});
    displayBinding = initScoreboardDisplay({sessionId:'fixture'});
    const snapshot = {id:'fixture',status:'active',server_time_ms:Date.now(),state:{revision:1,period:{type:'regulation',number:3},possession:'away',home:{name:'Tim A',score:17,team_fouls:2,timeouts_used:1},away:{name:'Tim B',score:8,team_fouls:4,timeouts_used:3},game_clock:{remaining_ms:90000,running:false},shot_clock:{remaining_ms:14000,running:false,display_enabled:true},timeout_clock:{remaining_ms:0,running:false}}};
    consoleBinding.client.absorbSnapshot(snapshot);
    displayBinding.client.absorbSnapshot(snapshot);
    renderClocks();
    for (const [id,selector] of [['displayHomeScore','home-score'],['displayAwayScore','away-score'],['displayHomeName','home-name'],['displayAwayName','away-name'],['displayHomeFouls','home-fouls'],['displayAwayFouls','away-fouls'],['displayPeriod','period']]) {
      assert.equal(ids[id].textContent, selectors['.display-'+selector].textContent);
    }
    assert.equal(ids.homeTimeoutDots.innerHTML, ids.displayHomeTimeouts.innerHTML);
    assert.equal(ids.awayTimeoutDots.innerHTML, ids.displayAwayTimeouts.innerHTML);
    assert.match(ids.displayHomeTimeouts.innerHTML, /1 \/ 5/);
    assert.match(ids.displayAwayTimeouts.innerHTML, /3 \/ 5/);
    assert.match(ids.displayHomeTimeouts.innerHTML, /background:/);
    assert.equal(selectors['.display-game-status'].textContent, 'STOP');
    assert.equal(selectors['.display-shot-status'].textContent, 'STOP');
    assert.equal(selectors['.display-timeout-clock'].textContent, '0');
    assert.equal(ids.possessionHome.style.visibility, selectors['.display-possession-home'].style.visibility);
    assert.equal(ids.possessionAway.style.visibility, 'visible');
    const live = structuredClone(snapshot);
    live.state.revision++;
    live.state.period = {type:'overtime',number:1};
    live.state.game_clock.running = true;
    live.state.timeout_clock = {remaining_ms:30000,running:true};
    for (const binding of [consoleBinding,displayBinding]) binding.client.absorbSnapshot(live);
    renderClocks();
    assert.equal(ids.displayPeriod.textContent, 'OT 1');
    assert.equal(selectors['.display-period'].textContent, 'OT 1');
    assert.equal(selectors['.display-game-status'].textContent, 'RUN');
    assert.equal(selectors['.display-timeout-clock'].textContent, '30');
    live.state.revision++;
    live.state.shot_clock.display_enabled = false;
    displayBinding.client.absorbSnapshot(live);
    renderClocks();
    assert.equal(selectors['.display-shot-status'].textContent, 'BLANK');
  } finally {
    consoleBinding?.destroy(); displayBinding?.destroy();
    Object.assign(globalThis,saved);
  }
});

it('same revision older sample cannot rewind clocks', () => {
  const client = new ScoreboardClient({sessionId:'demo', initialSession:{id:'demo',server_time_ms:2000,status:'active',state:{revision:1,authority_epoch:1}}});
  assert.equal(client.absorbSnapshot({id:'demo',server_time_ms:1000,state:{revision:1,authority_epoch:1}}), false);
});

it('expired signals never play and first sync does not replay horn', () => {
  const manager = new ScoreboardSignalManager();
  manager.audioEnabled = true;
  let played = 0;
  manager.playHornPulse = () => played++;
  manager.processSignal({signal_id:'old',expires_at_ms:1000}, 2000);
  assert.equal(played, 0);
  const client = new ScoreboardClient({sessionId:'demo'});
  client.signalManager = manager;
  client.absorbSnapshot({id:'demo',server_time_ms:2000,state:{revision:1,signal:{signal_id:'initial',expires_at_ms:4000}}});
  assert.equal(played, 0);
  client.absorbSnapshot({id:'demo',server_time_ms:2100,state:{revision:2,signal:{signal_id:'live',expires_at_ms:4000}}});
  assert.equal(played, 1);
});

it('rejected ACK absorbs snapshot without reporting network failure', async () => {
  const saved = globalThis.fetch;
  const client = new ScoreboardClient({sessionId:'demo',initialSession:{id:'demo',status:'active',state:{revision:0}}});
  globalThis.fetch = async () => ({ok:true,json:async()=>({data:{status:'rejected',snapshot:{id:'demo',status:'finished',state:{revision:2}}}})});
  try { await client.sendCommand('horn.trigger'); assert.equal(client.revision,2); assert.equal(client.isFinished(),true); assert.equal(client.isOffline,false); }
  finally { globalThis.fetch = saved; }
});

it('HTTP validation rejection is not offline or lost ACK', async () => {
  const saved = globalThis.fetch;
  let calls = 0;
  const client = new ScoreboardClient({sessionId:'demo',initialSession:{id:'demo',status:'active',state:{revision:0}}});
  globalThis.fetch = async () => { calls++; return {ok:false,status:422,json:async()=>({message:'Invalid'})}; };
  try { await assert.rejects(client.sendCommand('horn.trigger'), /Invalid/); assert.equal(calls,1); assert.equal(client.isOffline,false); assert.equal(client.inFlight,false); }
  finally { globalThis.fetch = saved; }
});

it('finish recovers lost ACK from receipt without another mutation', async () => {
  const saved = globalThis.fetch;
  const calls = [];
  const client = new ScoreboardClient({sessionId:'demo',initialSession:{id:'demo',status:'active',state:{revision:0}}});
  globalThis.fetch = async (url, opts) => { calls.push([url,opts?.method]); if(opts?.method==='POST') throw new TypeError('Lost ACK'); return {ok:true,json:async()=>({data:{id:'demo',status:'finished',state:{revision:1}}})}; };
  try { const result = await client.finishSession({recordResult:true}); assert.equal(result.status,'finished'); assert.equal(calls.length,2); assert.match(calls[1][0],/\/commands\/[0-9a-f-]+$/); assert.equal(client.inFlight,false); }
  finally { globalThis.fetch = saved; }
});

it('interpolation freezes shot at earlier game deadline without changing authority state', () => {
  const client = new ScoreboardClient({sessionId:'demo',initialSession:{state:{revision:0,game_clock:{remaining_ms:1000,running:true},shot_clock:{remaining_ms:24000,running:true}}}});
  client.sampleLocalTime = performance.now() - 2000;
  assert.equal(client.getInterpolatedClocks().shot_clock_ms,23000);
  assert.equal(client.state.shot_clock.remaining_ms,24000);
});

it('stale display stops extrapolating after three seconds', () => {
  const client = new ScoreboardClient({sessionId:'demo',initialSession:{state:{revision:0,game_clock:{remaining_ms:10000,running:true}}}});
  client.sampleLocalTime = performance.now() - 5000;
  assert.equal(client.getInterpolatedClocks().game_clock_ms,7000);
});

describe('Scoreboard Pure Utilities', () => {
  it('generates a valid UUID v4', () => {
    const uuid = generateUuid();
    assert.match(uuid, /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i);
  });

  it('formats game clock with ceil to nearest whole second (MM:SS)', () => {
    assert.equal(formatGameClock(600000), '10:00');
    assert.equal(formatGameClock(599100), '10:00');
    assert.equal(formatGameClock(65000), '01:05');
    assert.equal(formatGameClock(5000), '00:05');
    assert.equal(formatGameClock(950), '00:01');
    assert.equal(formatGameClock(0), '00:00');
    assert.equal(formatGameClock(-500), '00:00');
  });

  it('formats shot clock with ceil to seconds and blank support', () => {
    assert.equal(formatShotClock(24000, true), '24');
    assert.equal(formatShotClock(23200, true), '24');
    assert.equal(formatShotClock(14000, true), '14');
    assert.equal(formatShotClock(100, true), '1');
    assert.equal(formatShotClock(0, true), '0');
    assert.equal(formatShotClock(24000, false), ''); // blank
  });

  it('formats timeout countdown in whole seconds', () => {
    assert.equal(formatTimeoutClock(60000), '60');
    assert.equal(formatTimeoutClock(30000), '30');
    assert.equal(formatTimeoutClock(15000), '15');
    assert.equal(formatTimeoutClock(0), '0');
  });

  it('interpolates stopped clocks without drift', () => {
    const clock = { remaining_ms: 300000, running: false };
    const remaining = interpolateClock(clock, 1000, 5000);
    assert.equal(remaining, 300000);
  });

  it('interpolates running clocks and clamps to zero', () => {
    const clock = { remaining_ms: 10000, running: true };
    // 3 seconds passed
    const remaining = interpolateClock(clock, 1000, 4000);
    assert.equal(remaining, 7000);

    // 15 seconds passed (expired)
    const expired = interpolateClock(clock, 1000, 16000);
    assert.equal(expired, 0);
  });
});

describe('Command and Finish Builders', () => {
  it('builds typed basketball.v1 command envelope with 5s TTL', () => {
    const fixedNow = 1730000000000;
    const cmd = buildScoreboardCommand({
      sessionId: '11111111-1111-4111-8111-111111111111',
      authorityEpoch: 2,
      expectedRevision: 5,
      type: 'score.adjust',
      payload: { team: 'home', delta: 2 },
      communityId: 42,
      ttlMs: 5000,
      serverEstimatedTimeMs: fixedNow
    });

    assert.equal(cmd.schema_version, 'basketball.v1');
    assert.equal(cmd.session_id, '11111111-1111-4111-8111-111111111111');
    assert.equal(cmd.authority_epoch, 2);
    assert.equal(cmd.expected_revision, 5);
    assert.equal(cmd.type, 'score.adjust');
    assert.deepEqual(cmd.payload, { team: 'home', delta: 2 });
    assert.equal(cmd.panel_community_id, 42);
    assert.equal(cmd.expires_at, new Date(fixedNow + 5000).toISOString());
    assert.match(cmd.command_id, /^[0-9a-f-]{36}$/i);
  });

  it('builds finish payload correctly for practice and friendly', () => {
    const finish = buildFinishPayload({
      commandId: 'cmd-test-123',
      expectedRevision: 10,
      recordResult: true,
      homeName: 'Warriors',
      awayName: 'Lakers',
      kind: 'friendly',
      location: 'GOR Soemantri',
      communityId: 42
    });

    assert.equal(finish.command_id, 'cmd-test-123');
    assert.equal(finish.expected_revision, 10);
    assert.equal(finish.record_result, true);
    assert.equal(finish.home_name, 'Warriors');
    assert.equal(finish.away_name, 'Lakers');
    assert.equal(finish.kind, 'friendly');
    assert.equal(finish.location, 'GOR Soemantri');
    assert.equal(finish.panel_community_id, 42);
  });
});

describe('Scoreboard Signal Manager', () => {
  it('deduplicates signals to prevent replaying horn sound', () => {
    const manager = new ScoreboardSignalManager({ silent: true });
    const signal = {
      signal_id: 'sig-abc-123',
      kind: 'horn_manual',
      duration_ms: 2000
    };

    const first = manager.processSignal(signal);
    assert.equal(first.deduped, false);

    // Duplicate signal with same signal_id
    const duplicate = manager.processSignal(signal);
    assert.equal(duplicate.deduped, true);
    assert.equal(duplicate.played, false);
  });
});

describe('ScoreboardClient State & Safety', () => {
  const initialSession = {
    id: 'test-session-uuid',
    community_id: 10,
    status: 'active',
    mode: 'quick',
    kind: 'practice',
    state: {
      schema_version: 'basketball.v1',
      sport: 'basketball',
      session_id: 'test-session-uuid',
      revision: 4,
      authority_epoch: 1,
      authority: 'virtual_server',
      home: { name: 'HOME', score: 10, team_fouls: 2, timeouts_used: 1 },
      away: { name: 'AWAY', score: 8, team_fouls: 3, timeouts_used: 0 },
      period: { type: 'regulation', number: 2 },
      possession: 'home',
      game_clock: { remaining_ms: 450000, running: false },
      shot_clock: { remaining_ms: 20000, running: false, display_enabled: true },
      timeout_clock: { remaining_ms: 0, running: false },
      signal: null
    },
    server_time_ms: Date.now()
  };

  it('absorbs initial session and state', () => {
    const client = new ScoreboardClient({
      sessionId: initialSession.id,
      communityId: 10,
      initialSession
    });

    assert.equal(client.revision, 4);
    assert.equal(client.authorityEpoch, 1);
    assert.equal(client.state.home.score, 10);
    assert.equal(client.isStale(), false);
    assert.equal(client.canAcceptCommands(), true);
  });

  it('guards against out-of-order stale revision snapshots', () => {
    const client = new ScoreboardClient({
      sessionId: initialSession.id,
      communityId: 10,
      initialSession
    });

    const staleSnapshot = {
      ...initialSession,
      state: {
        ...initialSession.state,
        revision: 2, // Older revision than client.revision (4)
        home: { name: 'HOME', score: 2, team_fouls: 0, timeouts_used: 0 }
      }
    };

    const accepted = client.absorbSnapshot(staleSnapshot, Date.now());
    assert.equal(accepted, false);
    assert.equal(client.revision, 4);
    assert.equal(client.state.home.score, 10); // Not overwritten
  });

  it('marks client stale after 3000ms without fresh snapshot', () => {
    const client = new ScoreboardClient({
      sessionId: initialSession.id,
      communityId: 10,
      initialSession
    });

    client.lastFreshSnapshotTime = Date.now() - 3500; // 3.5 seconds ago
    assert.equal(client.isStale(), true);
    assert.equal(client.canAcceptCommands(), false);
  });

  it('prevents overlapping commands when one is in-flight', async () => {
    const client = new ScoreboardClient({
      sessionId: initialSession.id,
      communityId: 10,
      initialSession
    });

    client.inFlight = true;
    assert.equal(client.canAcceptCommands(), false);

    await assert.rejects(
      async () => {
        await client.sendCommand('score.adjust', { team: 'home', delta: 1 });
      },
      /Command in-flight/
    );
  });

  it('disallows commands when session is finished', async () => {
    const client = new ScoreboardClient({
      sessionId: initialSession.id,
      communityId: 10,
      initialSession: {
        ...initialSession,
        status: 'finished'
      }
    });

    assert.equal(client.isFinished(), true);
    assert.equal(client.canAcceptCommands(), false);

    await assert.rejects(
      async () => {
        await client.sendCommand('score.adjust', { team: 'home', delta: 1 });
      },
      /already finished/
    );
  });
});
