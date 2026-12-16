export function scoreShortcut(code) {
  const key = /^(?:Digit|Numpad)([123789])$/.exec(code);
  if (!key) return null;
  const n = Number(key[1]);
  return n < 4 ? {team: 'home', delta: n} : {team: 'away', delta: n - 6};
}

export function initOperator({ client }) {
  const root = document.querySelector('.sb-console');
  const byId = id => document.getElementById(id);
  const notice = byId('sbc-notice');
  const report = message => { notice.textContent = message; };
  const assistant = document.querySelector('.assistant-chat-launcher');
  if (assistant) root.querySelector('.sbc-utilities').append(assistant);
  const buttons = [...root.querySelectorAll('[data-scoreboard-cmd]')].map(button => ({
    button, type: button.dataset.scoreboardCmd, payload: JSON.parse(button.dataset.scoreboardPayload || '{}')
  }));
  const find = (type, payload = {}) => buttons.find(item =>
    item.type === type && Object.keys(payload).every(k => item.payload[k] === payload[k]))?.button;
  const shot = [...root.querySelectorAll('[data-shot-quick]')];
  for (const button of shot) {
    const key = button.dataset.shotQuick;
    const target = Number(key) ? find('shot_clock.reset', {duration_ms: Number(key) * 1000}) : find('shot_clock.' + key);
    button.addEventListener('click', () => { if (client.canAcceptCommands()) target?.click(); });
  }

  const audio = byId('sbc-audio');
  audio?.addEventListener('click', () => {
    byId('btnEnableAudio').click();
    audio.textContent = client.signalManager.audioEnabled ? 'Audio aktif' : 'Aktifkan audio';
  });
  const keys = byId('sbc-keys');
  function toggleKeys(enabled) {
    if (!keys) return;
    keys.setAttribute('aria-pressed', String(enabled));
    keys.textContent = enabled ? 'Pintasan aktif' : 'Pintasan keyboard';
    byId('sbc-guide').hidden = !enabled;
  }
  keys?.addEventListener('click', () => {
    toggleKeys(keys.getAttribute('aria-pressed') !== 'true');
    keys.blur();
  });
  window.addEventListener('blur', () => toggleKeys(false));
  document.addEventListener('keydown', event => {
    if (keys?.getAttribute('aria-pressed') !== 'true' || event.defaultPrevented || event.isComposing ||
        event.ctrlKey || event.metaKey || event.altKey || event.shiftKey || document.querySelector('dialog[open],.modal.show,.offcanvas.show') ||
        event.target.closest('input,textarea,select,[contenteditable]')) return;
    if (event.code === 'Escape') return toggleKeys(false);
    const score = scoreShortcut(event.code);
    if (!score && event.code !== 'Space') return;
    if (event.code === 'Space' && event.target.closest('button,a') && !event.target.closest('#sb-control-fields') && event.target.matches(':focus-visible')) return;
    event.preventDefault();
    if (event.repeat || !client.canAcceptCommands()) return;
    if (score) find('score.adjust', score)?.click();
    else find(client.state.game_clock.running ? 'game_clock.stop' : 'game_clock.start')?.click();
  });

  let renderedRevision = -1;
  client.on('update', ({state}) => {
    if (renderedRevision === state.revision) return;
    renderedRevision = state.revision;
    for (const el of root.querySelectorAll('[data-control-name]')) el.textContent = state[el.dataset.controlName].name;
    root.querySelector('.sbc-timeout').classList.toggle('is-running', state.timeout_clock.running);
    const rows = [...(state.period_history || []), state.period_active].filter(Boolean);
    byId('sbc-periods').replaceChildren(...rows.map(row => {
      const span = document.createElement('span');
      span.textContent = (row.period.type === 'overtime' ? 'OT' : 'P') + row.period.number + ' · ' + row.home.score + ' – ' + row.away.score;
      return span;
    }));
    if (client.isFinished()) {
      toggleKeys(false);
      root.querySelector('.sbc-displays')?.toggleAttribute('hidden', client.sessionStatus === 'cancelled');
    }
  });
  client.on('status', status => {
    const s = client.state;
    if (!s) return;
    const ready = client.canAcceptCommands();
    if (byId('sbc-finish')) byId('sbc-finish').disabled = !ready;
    if (status.lastAck?.status==='applied') byId('commandStatusBadge').textContent = 'Diterima';
    if (client.isFinished()) {
      byId('commandStatusBadge').textContent = client.sessionStatus === 'cancelled' ? 'Dibatalkan' : 'Selesai';
    }
    for (const {button, type, payload} of buttons) {
      if (button.closest('dialog')) continue;
      if (type === 'game_clock.start') button.disabled = !ready || s.game_clock.running || s.timeout_clock.running || !s.game_clock.remaining_ms;
      if (type === 'game_clock.stop') button.disabled = !ready || !(s.game_clock.running || s.shot_clock.running);
      if (type === 'timeout_clock.stop') button.disabled = !ready || !s.timeout_clock.running;
      if (type === 'timeout_clock.start') button.disabled = !ready || s.timeout_clock.running;
      if (payload.delta === -1) {
        const field = type.split('.')[0];
        const value = s.period_active?.[payload.team]?.[field] ?? s[payload.team][field];
        button.disabled = !ready || !value;
      }
      if (type === 'timeouts_used.adjust' && payload.delta === 1) button.disabled = !ready || s[payload.team].timeouts_used >= s.ruleset.timeouts_max;
    }
    for (const button of shot) {
      const key = button.dataset.shotQuick;
      button.disabled = !ready || (key === 'start' && (!s.game_clock.running || s.shot_clock.running || !s.shot_clock.remaining_ms))
        || (key === 'stop' && !s.shot_clock.running);
    }
    if (status.lastAck?.status === 'applied') report('Tersimpan · ' + s.home.name + ' ' + s.home.score + ' – ' + s.away.score + ' ' + s.away.name);
    if (audio && client.signalManager.audioEnabled) audio.textContent = 'Audio aktif';
  });
  new MutationObserver(() => report(byId('sb-message').textContent)).observe(byId('sb-message'), {childList: true});
  byId('sbc-copy')?.addEventListener('click', async () => {
    const url = root.querySelector('[data-screen="main"]').href;
    try {
      await navigator.clipboard.writeText(url);
      report('Tautan layar penonton disalin.');
      byId('sbc-copy').textContent = 'Tersalin ✓';
    } catch {
      const input = byId('sbc-link');
      input.hidden = false;
      input.value = url;
      input.select();
      report('Salin tautan yang dipilih.');
    }
  });
}
