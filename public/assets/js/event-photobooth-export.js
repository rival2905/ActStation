(() => {
    'use strict';

    const ink = '#101d2c';
    const paper = '#f5f6ed';
    const lime = '#d6fc72';
    const abortError = () => new DOMException('Ekspor dibatalkan.', 'AbortError');
    const unsupported = () => new DOMException('Browser belum mendukung ekspor video. Gunakan PNG atau GIF.', 'NotSupportedError');
    const checkAbort = (signal) => { if (signal?.aborted) throw abortError(); };
    const pause = () => new Promise((resolve) => setTimeout(resolve, 0));

    function validate(source) {
        if (!source || !Number.isInteger(source.width) || !Number.isInteger(source.height)
            || source.width < 1 || source.height < 1 || typeof source.getContext !== 'function') {
            throw new TypeError('Sumber harus berupa canvas berukuran positif.');
        }
    }

    function canvas(width, height) {
        const result = document.createElement('canvas');
        result.width = width;
        result.height = height;
        if (!result.getContext('2d')) throw new Error('Canvas 2D tidak tersedia.');
        return result;
    }

    function fit(ctx, source, x, y, width, height) {
        const scale = Math.min(width / source.width, height / source.height);
        const w = source.width * scale;
        const h = source.height * scale;
        ctx.drawImage(source, x + (width - w) / 2, y + (height - h) / 2, w, h);
    }

    function text(ctx, value, x, y, width, size) {
        const clean = String(value).replace(/[\u0000-\u001f\u007f]/g, ' ').slice(0, 500);
        ctx.font = `700 ${size}px system-ui, sans-serif`;
        let label = clean;
        while (label && ctx.measureText(label).width > width) label = label.slice(0, -1);
        if (label !== clean) {
            while (label && ctx.measureText(`${label}…`).width > width) label = label.slice(0, -1);
            label += '…';
        }
        ctx.fillText(label, x, y);
    }

    function story(stripCanvas, title = 'Your team. Your moment.', frame) {
        validate(stripCanvas);
        const result = canvas(1080, 1920);
        const ctx = result.getContext('2d');
        if (frame?.collection === 'studio') {
            if (stripCanvas.width === 1080 && stripCanvas.height === 1920) {
                ctx.drawImage(stripCanvas, 0, 0);
                return result;
            }
            ctx.fillStyle = frame.background;
            ctx.fillRect(0, 0, 1080, 1920);
            ctx.save();
            ctx.globalAlpha = 0.32;
            ctx.filter = 'blur(70px)';
            const scale = Math.max(1280 / stripCanvas.width, 2120 / stripCanvas.height);
            const w = stripCanvas.width * scale, h = stripCanvas.height * scale;
            ctx.drawImage(stripCanvas, (1080 - w) / 2, (1920 - h) / 2, w, h);
            ctx.restore();
            ctx.fillStyle = frame.accent;
            ctx.fillRect(60, 115, 62, 7);
            ctx.fillStyle = frame.ink;
            text(ctx, title, 60, 190, 960, 40);
            ctx.save();
            ctx.shadowColor = '#08091d55';
            ctx.shadowBlur = 52;
            ctx.shadowOffsetY = 22;
            fit(ctx, stripCanvas, 60, 232, 960, 1456);
            ctx.restore();
            text(ctx, frame.name, 60, 1778, 610, 30);
            text(ctx, 'Made with ActStation', 706, 1778, 314, 26);
            return result;
        }
        const themed = frame?.collection === 'share';
        ctx.fillStyle = themed ? frame.background : ink;
        ctx.fillRect(0, 0, 1080, 1920);
        ctx.fillStyle = themed ? frame.accent : lime;
        ctx.fillRect(64, 88, 64, 8);
        if (themed) {
            ctx.globalAlpha = 0.34;
            for (let i = 0; i < 9; i++) ctx.fillRect(50 + i * 122, 302, 4, 1395);
            ctx.globalAlpha = 1;
        }
        ctx.fillStyle = themed ? frame.ink : paper;
        text(ctx, 'ACTSTATION', 64, 156, 952, 36);
        text(ctx, title, 64, 240, 952, 48);
        if (!themed) {
            ctx.fillStyle = '#203346';
            ctx.fillRect(48, 300, 984, 1400);
        }
        fit(ctx, stripCanvas, 72, 324, 936, 1352);
        ctx.fillStyle = themed ? frame.ink : lime;
        text(ctx, themed ? frame.name : 'YOUR MOMENT. KEEP IT.', 64, 1810, 952, 28);
        ctx.fillStyle = themed ? frame.ink : paper;
        text(ctx, 'actstation', 64, 1866, 952, 24);
        return result;
    }

    function collage(sources, layout = 'side-by-side') {
        if (!Array.isArray(sources) || sources.length < 2 || sources.length > 3) {
            throw new TypeError('Kolase membutuhkan 2 atau 3 canvas.');
        }
        sources.forEach(validate);
        if (!['side-by-side', 'tilted', 'stacked'].includes(layout)) throw new TypeError('Layout kolase tidak dikenal.');
        const result = canvas(1080, 1440);
        const ctx = result.getContext('2d');
        ctx.fillStyle = ink;
        ctx.fillRect(0, 0, 1080, 1440);
        const stacked = layout === 'stacked';
        const gap = 24;
        const width = stacked ? 960 : (960 - gap * (sources.length - 1)) / sources.length;
        const height = stacked ? (1200 - gap * (sources.length - 1)) / sources.length : 1200;
        sources.forEach((source, index) => {
            const x = 60 + (stacked ? 0 : index * (width + gap));
            const y = 100 + (stacked ? index * (height + gap) : 0);
            ctx.save();
            ctx.translate(x + width / 2, y + height / 2);
            if (layout === 'tilted') ctx.rotate((index % 2 ? 1 : -1) * 0.045);
            // ponytail: contain each complete strip; no crop/editor state needed.
            ctx.fillStyle = paper;
            ctx.fillRect(-width / 2, -height / 2, width, height);
            fit(ctx, source, -width / 2 + 12, -height / 2 + 12, width - 24, height - 24);
            ctx.restore();
        });
        ctx.fillStyle = lime;
        text(ctx, 'ACTSTATION · YOUR MOMENT', 60, 1384, 960, 26);
        return result;
    }

    // GIF LZW: encoder's dictionary is one entry ahead of decoder until final code.
    function lzw(pixels) {
        const bytes = [];
        let buffer = 0;
        let occupied = 0;
        let bits = 9;
        let next = 258;
        let dictionary = new Map();
        const emit = (code) => {
            buffer |= code << occupied;
            occupied += bits;
            while (occupied >= 8) {
                bytes.push(buffer & 255);
                buffer >>>= 8;
                occupied -= 8;
            }
        };
        emit(256);
        let prefix = pixels[0];
        for (let i = 1; i < pixels.length; i++) {
            const pixel = pixels[i];
            const key = prefix * 256 + pixel;
            const found = dictionary.get(key);
            if (found !== undefined) { prefix = found; continue; }
            emit(prefix);
            if (next < 4096) {
                dictionary.set(key, next++);
                if (next > (1 << bits) && bits < 12) bits++;
            } else {
                emit(256);
                dictionary = new Map();
                bits = 9;
                next = 258;
            }
            prefix = pixel;
        }
        emit(prefix);
        if (next === (1 << bits) && bits < 12) bits++;
        emit(257);
        if (occupied) bytes.push(buffer & 255);
        return new Uint8Array(bytes);
    }

    async function gif(frames, { signal, delay = 50, progress } = {}) {
        checkAbort(signal);
        if (!frames?.[Symbol.iterator]) throw new TypeError('GIF membutuhkan minimal satu frame.');
        const header = [71, 73, 70, 56, 57, 97, 0, 0, 0, 0, 247, 0, 0];
        // Global RGB 3:3:2 palette; ordered dithering preserves photo gradients.
        for (let i = 0; i < 256; i++) header.push(Math.round((i >> 5) * 255 / 7), Math.round(((i >> 2) & 7) * 255 / 7), (i & 3) * 85);
        header.push(33, 255, 11, ...Array.from('NETSCAPE2.0', (char) => char.charCodeAt(0)), 3, 1, 0, 0, 0);
        const parts = [];
        let width, height;
        const dither = [0, 8, 2, 10, 12, 4, 14, 6, 3, 11, 1, 9, 15, 7, 13, 5];
        for (const frame of frames) {
            checkAbort(signal);
            validate(frame);
            if (!parts.length) {
                ({ width, height } = frame);
                if (width > 480 || height > 480) throw new TypeError('Sisi GIF maksimal 480 px.');
                header.splice(6, 4, width & 255, width >> 8, height & 255, height >> 8);
                parts.push(new Uint8Array(header));
            }
            if (width !== frame.width || height !== frame.height) throw new TypeError('Ukuran frame GIF harus sama.');
            const ctx = frame.getContext('2d', { willReadFrequently: true });
            if (!ctx) throw new Error('Canvas 2D tidak tersedia.');
            const rgba = ctx.getImageData(0, 0, width, height).data;
            const pixels = new Uint8Array(width * height);
            for (let y = 0; y < height; y++) {
                for (let x = 0; x < width; x++) {
                    const offset = (y * width + x) * 4;
                    const alpha = rgba[offset + 3] / 255;
                    const threshold = (dither[(y & 3) * 4 + (x & 3)] + 0.5) / 16 - 0.5;
                    const quantize = (value, levels) => Math.max(0, Math.min(levels, Math.round((value * alpha + 255 * (1 - alpha)) * levels / 255 + threshold)));
                    pixels[y * width + x] = (quantize(rgba[offset], 7) << 5) | (quantize(rgba[offset + 1], 7) << 2) | quantize(rgba[offset + 2], 3);
                }
            }
            const compressed = lzw(pixels);
            // Delay in hundredths of a second. Stream frames to reuse a single canvas.
            const data = [33, 249, 4, 4, delay & 255, delay >> 8, 0, 0, 44, 0, 0, 0, 0, ...header.slice(6, 10), 0, 8];
            for (let offset = 0; offset < compressed.length; offset += 255) {
                const block = compressed.subarray(offset, offset + 255);
                data.push(block.length, ...block);
            }
            data.push(0);
            parts.push(new Uint8Array(data));
            progress?.(parts.length - 1);
            await pause();
            checkAbort(signal);
        }
        if (!parts.length) throw new TypeError('GIF membutuhkan minimal satu frame.');
        parts.push(new Uint8Array([59]));
        return new Blob(parts, { type: 'image/gif' });
    }

    function video(storyCanvas, { signal, sound = true, duration = 4000, render, soundtrack, progress } = {}) {
        return new Promise((resolve, reject) => {
            let stream;
            let audioStream;
            let audio;
            let recorder;
            let tick;
            let stopTimer;
            let watchdog;
            let settled = false;
            const nodes = [];
            const chunks = [];
            const cleanup = () => {
                cancelAnimationFrame(tick);
                clearTimeout(stopTimer);
                clearTimeout(watchdog);
                signal?.removeEventListener('abort', onAbort);
                if (recorder) {
                    recorder.ondataavailable = recorder.onstop = recorder.onerror = null;
                    if (recorder.state !== 'inactive') { try { recorder.stop(); } catch (_) { /* already stopped */ } }
                }
                for (const media of [stream, audioStream]) media?.getTracks().forEach((track) => track.stop());
                nodes.forEach((node) => {
                    try { node.stop?.(); } catch (_) { /* oscillator already ended */ }
                    node.disconnect();
                });
                if (audio && audio.state !== 'closed') audio.close().catch(() => {});
                soundtrack?.close();
            };
            const finish = (error, blob) => {
                if (settled) return;
                settled = true;
                cleanup();
                if (error) reject(error); else resolve(blob);
            };
            const onAbort = () => finish(abortError());
            try {
                checkAbort(signal);
                validate(storyCanvas);
                const Recorder = window.MediaRecorder;
                const output = render ? storyCanvas : canvas(1080, 1920);
                if (!Recorder || typeof output.captureStream !== 'function') throw unsupported();
                const ctx = output.getContext('2d');
                const paint = (elapsed) => {
                    const position = Math.min(1, elapsed / duration);
                    progress?.(position);
                    if (render) return render(elapsed / 1000);
                    const zoom = 1 + 0.035 * Math.sin(position * Math.PI);
                    ctx.fillStyle = ink;
                    ctx.fillRect(0, 0, 1080, 1920);
                    ctx.save();
                    ctx.translate(540, 960);
                    ctx.scale(zoom, zoom);
                    fit(ctx, storyCanvas, -540, -960, 1080, 1920);
                    ctx.restore();
                    const flash = Math.max(0, 1 - elapsed / 200) * 0.65;
                    if (flash > 0) {
                        ctx.fillStyle = `rgba(255,255,255,${flash})`;
                        ctx.fillRect(0, 0, 1080, 1920);
                    }
                    ctx.fillStyle = lime;
                    ctx.fillRect(64, 1886, 952 * position, 5);
                };
                paint(0);
                stream = output.captureStream(30);
                if (!stream.getVideoTracks().length) throw unsupported();
                const Audio = window.AudioContext || window.webkitAudioContext;
                if (soundtrack) {
                    audioStream = soundtrack.stream;
                    audioStream.getAudioTracks().forEach((track) => stream.addTrack(track));
                } else if (sound && Audio) {
                    audio = new Audio();
                    const destination = audio.createMediaStreamDestination();
                    nodes.push(destination);
                    audioStream = destination.stream;
                    audioStream.getAudioTracks().forEach((track) => stream.addTrack(track));
                    // Synth only. Destination never connects to speakers or microphone.
                    [[0.04, 1200, 0.07], [0.15, 700, 0.05], [0.6, 523.25, 0.25], [0.85, 659.25, 0.3]].forEach(([delay, frequency, duration]) => {
                        const oscillator = audio.createOscillator();
                        nodes.push(oscillator);
                        const gain = audio.createGain();
                        nodes.push(gain);
                        const start = audio.currentTime + delay;
                        oscillator.type = 'sine';
                        oscillator.frequency.setValueAtTime(frequency, start);
                        gain.gain.setValueAtTime(0, start);
                        gain.gain.linearRampToValueAtTime(0.12, start + 0.008);
                        gain.gain.exponentialRampToValueAtTime(0.001, start + duration);
                        oscillator.connect(gain);
                        gain.connect(destination);
                        oscillator.start(start);
                        oscillator.stop(start + duration + 0.02);
                    });
                    if (audio.state === 'suspended') audio.resume().catch(() => {});
                }
                const hasAudio = stream.getAudioTracks().length > 0;
                const candidates = [hasAudio ? 'video/mp4;codecs=avc1.420028,mp4a.40.2' : 'video/mp4;codecs=avc1.420028', 'video/mp4',
                    hasAudio ? 'video/webm;codecs=vp9,opus' : 'video/webm;codecs=vp9', hasAudio ? 'video/webm;codecs=vp8,opus' : 'video/webm;codecs=vp8', 'video/webm'];
                let lastError;
                for (const mimeType of candidates) {
                    if (!Recorder.isTypeSupported(mimeType)) continue;
                    try {
                        recorder = new Recorder(stream, { mimeType, videoBitsPerSecond: 6000000, audioBitsPerSecond: 96000 });
                        break;
                    } catch (error) { lastError = error; }
                }
                if (!recorder) throw lastError || unsupported();
                recorder.ondataavailable = (event) => { if (event.data?.size) chunks.push(event.data); };
                recorder.onerror = (event) => finish(event.error || new Error('Perekaman video gagal.'));
                recorder.onstop = () => {
                    const mime = recorder.mimeType || chunks[0]?.type;
                    if (!chunks.length || !mime) return finish(new Error('Browser tidak menghasilkan video.'));
                    // Blob.type reports actual MP4/WebM container for caller's filename/UI.
                    finish(null, new Blob(chunks, { type: mime }));
                };
                signal?.addEventListener('abort', onAbort, { once: true });
                checkAbort(signal);
                watchdog = setTimeout(() => finish(new Error('Ekspor video melewati batas waktu.')), duration + 10000);
                recorder.start();
                soundtrack?.play(0);
                const start = performance.now();
                let next = 0;
                const animate = () => {
                    if (settled) return;
                    const elapsed = Math.min(duration, performance.now() - start);
                    if (elapsed >= next) {
                        try { paint(elapsed); } catch (error) { finish(error); return; }
                        next = (Math.floor(elapsed * 30 / 1000) + 1) * 1000 / 30;
                    }
                    tick = requestAnimationFrame(animate);
                };
                animate();
                stopTimer = setTimeout(() => {
                    if (settled) return;
                    cancelAnimationFrame(tick);
                    try {
                        paint(duration);
                        if (recorder.state !== 'inactive') recorder.stop();
                        else finish(new Error('Perekaman video berhenti sebelum selesai.'));
                    } catch (error) { finish(error); }
                }, duration);
            } catch (error) { finish(error); }
        });
    }

    window.ActStationBoothExport = { story, gif, video, collage };
})();
