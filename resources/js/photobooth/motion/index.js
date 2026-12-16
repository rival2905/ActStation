import { scores, cutsFor } from './timeline.js';
import { paintReel } from './renderer.js';
import { soundtrack, decodeTrack } from './audio.js';

const dimensions = { '9:16': [1080, 1920], '1:1': [1080, 1080], '16:9': [1920, 1080] };
const choices = values => values.map(value => '<option>' + value + '</option>').join('');
const cancelled = () => new DOMException('Ekspor dibatalkan.', 'AbortError');

function controls() {
    return `
        <label>Preset<select id="reel-score">${choices(scores.map(s => s.name))}</select></label>
        <label>Durasi (detik)<select id="reel-duration">${choices([6, 10, 12, 15])}</select></label>
        <label>Rasio video &amp; GIF<select id="reel-ratio">${choices(Object.keys(dimensions))}</select></label>
        <label>Transisi<select id="reel-transition">${choices(['Otomatis', 'Geser', 'Kilau', 'Pudar', 'Tirai', 'Iris'])}</select></label>
        <label>Intensitas gerak<input id="reel-motion" type="range" min="0" max="100" value="${matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 80}"></label>
        <label>Linimasa <output id="reel-time">0.0 / 12 dtk</output><input type="range" id="reel-seek" min="0" max="12" value="0" step="0.01"></label>
        <div class="motion-actions">
            <button type="button" id="reel-play">Putar</button>
            <button type="button" id="reel-restart">Ulangi</button>
            <button type="button" id="reel-close" hidden>Tutup</button>
        </div>
        <label><input type="checkbox" id="reel-mute"> Senyap</label>
        <label><input type="checkbox" id="video-sound" checked> Efek suara</label>
        <label>Volume<input id="reel-volume" type="range" min="0" max="100" value="60"></label>
        <label>Musik milikmu · maks. 8 MB, 5 menit<input type="file" id="reel-music" accept="audio/*"></label>
        <button type="button" id="reel-clear" hidden>Hapus musik</button>
        <label hidden><input type="checkbox" id="reel-beat" checked> Ikuti ketukan</label>
        <small>Musik diputar dari awal. GIF tanpa suara. Pilih Studio Orbit untuk merekam tampilan desain atau orbit 3D sepanjang video.</small>`;
}

export function setupMotion(container, api) {
    container.innerHTML = controls();
    const el = key => container.querySelector('#reel-' + key);
    const duration = el('duration');
    duration.value = '12';
    const seek = el('seek');
    const play = el('play');
    const close = el('close');
    const preview = document.createElement('canvas');
    const events = new AbortController();
    let frame, audio, music, current, operation;
    let pending = false;

    function settings() {
        const photos = api.getPhotos().filter(Boolean);
        if (!photos.length) throw new Error('Tambahkan foto atau coba pose demo untuk melihat Reels.');
        const score = scores[el('score').selectedIndex];
        return {
            score, photos, music,
            accent: api.getAccent() || score.accent,
            title: api.getTitle() || 'Every Moment Deserves a Spotlight.',
            duration: +duration.value,
            cuts: cutsFor(+duration.value, music, el('beat').checked),
            movement: +el('motion').value / 100,
            sound: container.querySelector('#video-sound').checked,
            volume: el('mute').checked ? 0 : +el('volume').value / 100,
            transition: el('transition').selectedIndex ? el('transition').value : score.transition,
        };
    }

    function resize(canvas, max = 1920) {
        const [w, h] = dimensions[el('ratio').value];
        const scale = Math.min(1, max / Math.max(w, h));
        canvas.width = Math.round(w * scale);
        canvas.height = Math.round(h * scale);
    }

    function pause() {
        cancelAnimationFrame(frame);
        frame = null;
        audio?.close();
        audio = null;
        play.textContent = 'Putar';
    }

    function hide() {
        pause();
        if (!close.hidden) api.setTimeline(null);
        close.hidden = true;
        current = null;
    }

    function timeLabel() {
        el('time').textContent = Number(seek.value).toFixed(1) + ' / ' + duration.value + ' dtk';
    }

    function show(seconds, autoplay) {
        pause();
        if (operation || pending) return;
        try {
            current = settings();
            resize(preview, 864);
            if (autoplay && seconds >= current.duration) seconds = 0;
            const paint = time => {
                paintReel(preview, api, current, time);
                seek.value = time;
                timeLabel();
            };
            paint(seconds);
            api.setTimeline(preview);
            close.hidden = false;
            if (!autoplay) return;
            audio = soundtrack(current);
            audio?.play(seconds);
            play.textContent = 'Jeda';
            const start = performance.now();
            const step = () => {
                try {
                    const time = Math.min(current.duration, (performance.now() - start) / 1000 + seconds);
                    paint(time);
                    if (time < current.duration) frame = requestAnimationFrame(step);
                    else pause();
                } catch (error) {
                    hide();
                    api.error(error.message);
                }
            };
            frame = requestAnimationFrame(step);
        } catch (error) {
            hide();
            api.error(error.message);
        }
    }

    function changed() {
        operation?.abort();
        api.changed?.();
        if (current) show(+seek.value, !!frame);
    }

    function setMusic(buffer) {
        music = buffer;
        el('beat').parentElement.hidden = el('clear').hidden = !music;
        if (!music) el('music').value = '';
        changed();
    }

    play.onclick = () => frame ? pause() : show(+seek.value, true);
    el('restart').onclick = () => show(0, true);
    close.onclick = hide;
    seek.oninput = () => show(+seek.value, false);
    el('clear').onclick = () => setMusic(null);
    el('music').onchange = async function () {
        const file = this.files[0];
        if (!file) return setMusic(null);
        pause();
        this.disabled = pending = true;
        api.status('Menyiapkan musik di perangkat…');
        try {
            const buffer = await decodeTrack(file);
            if (events.signal.aborted) return;
            api.status('Musik siap.');
            pending = false;
            setMusic(buffer);
        } catch (error) {
            setMusic(null);
            api.error(error.message);
        } finally {
            this.disabled = pending = false;
        }
    };
    container.addEventListener('input', event => {
        if ([seek, el('music')].includes(event.target)) return;
        seek.max = duration.value;
        timeLabel();
        el('transition').disabled = scores[el('score').selectedIndex].motif === 'orbit';
        changed();
    }, { signal: events.signal });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            pause();
            operation?.abort();
        }
    }, { signal: events.signal });

    async function file(kind, signal) {
        if (signal?.aborted) throw cancelled();
        if (operation || pending) throw new Error('Tunggu hingga proses saat ini selesai.');
        hide();
        const opts = settings();
        const canvas = document.createElement('canvas');
        const video = kind === 'video';
        resize(canvas, video ? 1920 : 480);
        canvas.getContext('2d', { willReadFrequently: !video });
        const render = t => paintReel(canvas, api, opts, t);
        let percent = -1;
        const progress = value => {
            const next = Math.round(100 * value);
            if (next === percent) return;
            percent = next;
            api.status('Ekspor ' + (video ? 'video' : 'GIF') + ' · ' + next + '%');
        };
        const controller = operation = new AbortController();
        const abort = () => controller.abort();
        signal?.addEventListener('abort', abort, { once: true });
        try {
            const output = window.ActStationBoothExport;
            let blob;
            if (video) {
                blob = await output.video(canvas, {
                    signal: controller.signal, sound: false, soundtrack: soundtrack(opts, true),
                    render, progress, duration: opts.duration * 1000,
                });
            } else {
                const count = opts.duration * 10;
                function* frames() {
                    for (let i = 0; i < count; i++) {
                        render(i / 10);
                        yield canvas;
                    }
                }
                blob = await output.gif(frames(), { signal: controller.signal, delay: 10, progress: n => progress(n / count) });
            }
            if (controller.signal.aborted) throw cancelled();
            if (!blob.size) throw new Error('Hasil ekspor kosong.');
            const ext = video ? (blob.type.includes('mp4') ? 'mp4' : 'webm') : 'gif';
            return new File([blob], 'actstation-studio.' + ext, { type: blob.type.split(';')[0] });
        } finally {
            signal?.removeEventListener('abort', abort);
            canvas.width = 0;
            operation = null;
        }
    }

    function dispose() {
        hide();
        events.abort();
        operation?.abort();
        music = null;
        preview.width = 0;
        container.replaceChildren();
    }

    return { file, pause: hide, dispose };
}
