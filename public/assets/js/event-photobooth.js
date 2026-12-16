(() => {
    'use strict';

    const root = document.getElementById('photobooth');
    if (!root) return;
    const el = (id) => document.getElementById(id);
    const video = el('camera-preview');
    const selectedPhoto = el('selected-photo');
    const preview = el('strip-preview');
    const status = el('booth-status');
    const error = el('booth-error');
    const cameraButton = el('camera-toggle');
    const captureButton = el('capture-photo');
    const chooseButton = el('choose-photo');
    const consent = el('camera-consent');
    const fileInput = el('photo-file');

    const catalog = window.ActStationBoothFrames;
    const output = window.ActStationBoothExport;
    const photos = Array(5).fill(null);
    const neutralEdit = () => ({ zoom: 1, x: 0, y: 0 });
    const edits = photos.map(neutralEdit);
    const downloads = new Map();
    const prepared = new Map();
    const collage = [];
    const frameButtons = new Map();
    const formats = ['strip', 'story', 'gif', 'video'];
    const stepButtons = [...root.querySelectorAll('[data-booth-step]')];
    const panels = [...root.querySelectorAll('[data-booth-panel]')];
    const complete = () => photos.slice(0, count).every(Boolean);
    let slots = [];
    let frame = catalog?.frames[0];
    let count = frame?.layouts[0] ?? 3;
    let step = 1;
    let facing = 'user';
    let look = 'original';
    let audio = null;
    let collageToken = 0;
    let collageBusy = false;
    let collageCanvas = null;
    let exportAbort = null;
    let previewUrl = null;
    let activeSlot = 0;
    let stream = null;
    let operation = 0;
    let revision = 0;
    let mode = 'idle';
    let exporting = false;
    let exportOperation = 0;
    let pickerSlot = 0;
    let ready = false;
    const title = (root.dataset.eventTitle || 'Your team. Your moment.').replace(/[\u0000-\u001f\u007f]/g, ' ').slice(0, 500);
    const meta = (root.dataset.eventMeta || 'ActStation Sports').replace(/[\u0000-\u001f\u007f]/g, ' ').slice(0, 500);

    function report(message) { status.textContent = message; }
    function fail(message) { error.textContent = message; error.hidden = false; }
    function clearError() { error.hidden = true; error.textContent = ''; }
    function context(canvas) {
        const ctx = canvas.getContext('2d');
        if (!ctx) throw new Error('Perangkat tidak mendukung Canvas. Coba browser terbaru.');
        return ctx;
    }

    function update() {
        const cameraLive = mode === 'live' || mode === 'countdown';
        cameraButton.disabled = !ready || (!cameraLive && mode !== 'starting' && !consent.checked);
        cameraButton.textContent = mode === 'starting' ? 'Batalkan kamera' : cameraLive ? 'Matikan kamera' : 'Nyalakan kamera';
        const seconds = Number(el('timer-seconds').value);
        captureButton.disabled = el('capture-all').disabled = !ready || mode !== 'live';
        captureButton.textContent = `${photos[activeSlot] ? 'Foto ulang' : 'Ambil foto'} ${activeSlot + 1}${seconds ? ` · ${seconds} detik` : ''}`;
        chooseButton.disabled = !ready;
        el('customize-photos').disabled = !complete();
        el('use-frame').disabled = !ready;
        el('demo-poses').disabled = el('demo-from-frames').disabled = !ready;
        el('fullscreen-preview').disabled = !ready;
        el('flip-camera').disabled = !ready || mode === 'countdown';
        el('fullscreen-camera').disabled = !cameraLive && !document.fullscreenElement;
        el('remove-photo').disabled = !photos[activeSlot];
        for (const key of ['zoom', 'x', 'y']) {
            const control = el(`photo-${key}`);
            control.disabled = !photos[activeSlot];
            control.value = edits[activeSlot][key];
        }
        for (const kind of formats) el(`download-${kind}`).disabled = !ready || !complete() || exporting;
        el('preview-output').disabled = el('share-output').disabled = !ready || !complete() || exporting;
        el('combine-open').disabled = !ready || exporting;
        for (const button of stepButtons) {
            button.disabled = !ready || (button.dataset.boothStep === '3' && !complete());
            if (Number(button.dataset.boothStep) === step) button.setAttribute('aria-current', 'step');
            else button.removeAttribute('aria-current');
        }
        video.style.transform = el('mirror-camera').checked ? 'scaleX(-1)' : 'none';
        el('camera-label').textContent = `KAMERA AKTIF${el('mirror-camera').checked ? ' · CERMIN' : ''}`;
        slots.forEach((button, index) => {
            button.disabled = !ready;
            button.setAttribute('aria-pressed', String(activeSlot === index));
            button.setAttribute('aria-label', `${photos[index] ? 'Ganti' : 'Isi'} foto ${index + 1}${activeSlot === index ? ', terpilih' : ''}`);
            button.querySelector('.slot-text').textContent = `${photos[index] ? 'Ganti' : 'Isi'} foto ${index + 1}`;
            const thumb = button.querySelector('canvas');
            thumb.hidden = !photos[index];
            if (photos[index]) drawPhoto(thumb, photos[index], edits[index]);
        });
        video.hidden = !cameraLive;
        el('camera-label').hidden = !cameraLive;
        selectedPhoto.hidden = cameraLive || !photos[activeSlot];
        el('stage-empty').hidden = cameraLive || Boolean(photos[activeSlot]);
        if (photos[activeSlot]) drawPhoto(selectedPhoto, photos[activeSlot], edits[activeSlot]);
        el('photo-count').textContent = `${photos.slice(0, count).filter(Boolean).length} dari ${count} foto terisi`;
    }

    function cancelPending() {
        operation++;
        el('countdown').hidden = true;
        if (mode === 'countdown') mode = stream ? 'live' : 'idle';
        if (mode === 'reading') mode = 'idle';
    }

    function stopCamera() {
        cancelPending();
        const oldStream = stream;
        stream = null;
        video.srcObject = null;
        if (oldStream) oldStream.getTracks().forEach((track) => track.stop());
        mode = 'idle';
        update();
    }

    function waitForVideo(token) {
        return new Promise((resolve, reject) => {
            const start = performance.now();
            function poll() {
                if (token !== operation) return resolve(false);
                if (video.readyState >= 2 && video.videoWidth > 0 && video.videoHeight > 0) return resolve(true);
                if (performance.now() - start > 10000) return reject(new Error('Kamera belum memberi gambar. Matikan kamera lalu coba lagi, atau gunakan galeri.'));
                setTimeout(poll, 100);
            }
            poll();
        });
    }

    async function startCamera() {
        clearError();
        if (!consent.checked) return fail('Centang persetujuan sebelum menyalakan kamera.');
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            fail('Kamera tidak tersedia. Gunakan HTTPS / localhost dan browser yang mendukung kamera, atau pilih foto dari galeri.');
            return;
        }
        stopCamera();
        const token = operation;
        mode = 'starting';
        update();
        report('Menunggu izin kamera. Kamu bisa membatalkan atau memilih foto dari galeri.');
        let acquired = null;
        try {
            acquired = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: facing }, width: { ideal: 1280 }, height: { ideal: 832 } }, audio: false });
            if (token !== operation || document.hidden || !consent.checked) {
                acquired.getTracks().forEach((track) => track.stop());
                return;
            }
            stream = acquired;
            stream.getVideoTracks().forEach((track) => track.addEventListener('ended', () => {
                if (stream !== acquired) return;
                stopCamera();
                report('Kamera berhenti. Foto yang sudah diambil tetap tersedia.');
            }, { once: true }));
            video.srcObject = stream;
            await video.play();
            if (token !== operation || !await waitForVideo(token)) return;
            mode = 'live';
            update();
            report('Kamera siap. Ambil satu foto atau isi semua slot kosong.');
        } catch (cause) {
            if (acquired && acquired !== stream) acquired.getTracks().forEach((track) => track.stop());
            if (token !== operation) return;
            stopCamera();
            const messages = {
                NotAllowedError: 'Izin kamera ditolak atau diblokir. Izinkan kamera melalui pengaturan browser, atau gunakan galeri.',
                NotFoundError: 'Kamera tidak ditemukan. Pilih foto dari galeri.',
                NotReadableError: 'Kamera sedang dipakai aplikasi lain atau tidak dapat dibuka. Tutup aplikasi itu atau gunakan galeri.',
                OverconstrainedError: 'Kamera tidak mendukung pengaturan ini. Gunakan galeri atau browser lain.',
                SecurityError: 'Browser memblokir kamera. Gunakan HTTPS / localhost, atau pilih foto dari galeri.'
            };
            fail(messages[cause.name] || cause.message || 'Kamera gagal dibuka. Gunakan galeri atau coba lagi.');
            report('Foto yang sudah ada tetap aman di sesi ini.');
        }
    }

    function cropped(source, width, height, mirrored = false) {
        const canvas = document.createElement('canvas');
        canvas.width = 1000;
        canvas.height = 650;
        const ctx = context(canvas);
        const scale = Math.max(canvas.width / width, canvas.height / height);
        ctx.fillStyle = '#101d2c';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        if (mirrored) { ctx.translate(canvas.width, 0); ctx.scale(-1, 1); }
        ctx.drawImage(source, (canvas.width - width * scale) / 2, (canvas.height - height * scale) / 2, width * scale, height * scale);
        return canvas;
    }

    function savePhoto(index, photo) {
        photos[index] = photo;
        edits[index] = neutralEdit();
        const visible = photos.slice(0, count);
        const nextEmpty = visible.findIndex((item, slot) => !item && slot > index);
        if (nextEmpty !== -1) activeSlot = nextEmpty;
        else if (!complete()) activeSlot = visible.findIndex((item) => !item);
        refresh();
        report(complete() ? 'Semua foto lengkap. Lanjut ke editor atau ganti pose yang diinginkan.' : `Foto ${index + 1} terisi. Lanjutkan ke foto ${activeSlot + 1}.`);
    }

    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    function beep(frequency) {
        if (!el('sound-on').checked || !audio || audio.state !== 'running') return;
        const oscillator = audio.createOscillator();
        const gain = audio.createGain();
        const time = audio.currentTime;
        oscillator.frequency.value = frequency;
        gain.gain.setValueAtTime(0.09, time);
        gain.gain.exponentialRampToValueAtTime(0.001, time + 0.13);
        oscillator.connect(gain).connect(audio.destination);
        oscillator.start(time);
        oscillator.stop(time + 0.14);
    }

    async function capture(all = false) {
        if (mode !== 'live' || !stream) return;
        const targets = all ? photos.slice(0, count).flatMap((photo, i) => photo ? [] : [i]) : [activeSlot];
        if (!targets.length) return report('Semua slot sudah terisi. Pilih slot untuk foto ulang.');
        clearError();
        try {
            const Audio = window.AudioContext || window.webkitAudioContext;
            if (Audio && el('sound-on').checked) {
                audio ??= new Audio();
                audio.resume().catch(() => {});
            }
        } catch { /* Capture remains available without sound. */ }
        const token = ++operation;
        const seconds = Number(el('timer-seconds').value);
        mode = 'countdown';
        update();
        try {
            for (const target of targets) {
                for (let left = seconds; left > 0; left--) {
                    if (token !== operation || document.hidden) return;
                    el('countdown').textContent = String(left);
                    el('countdown').hidden = false;
                    report(`Foto ${target + 1} dalam ${left} detik.`);
                    beep(480);
                    await sleep(1000);
                }
                if (token !== operation || document.hidden) return;
                if (video.readyState < 2 || !video.videoWidth || !video.videoHeight || !stream?.getVideoTracks().some((track) => track.readyState === 'live')) {
                    throw new Error('Gambar kamera belum siap. Coba lagi atau pilih foto dari galeri.');
                }
                beep(900);
                el('countdown').hidden = true;
                savePhoto(target, cropped(video, video.videoWidth, video.videoHeight, el('mirror-camera').checked));
                if (target !== targets.at(-1)) await sleep(650);
            }
        } catch (cause) {
            if (token === operation) fail(cause.message || 'Foto gagal diambil. Foto sebelumnya tetap tersedia.');
        } finally {
            if (token === operation) {
                mode = stream ? 'live' : 'idle';
                el('countdown').hidden = true;
                update();
            }
        }
    }

    // Read dimensions before decoder allocation; compressed files can hide huge images.
    function imageSize(buffer, mime) {
        const data = new DataView(buffer);
        const length = data.byteLength;
        const ascii = (offset, count) => {
            if (offset + count > length) return '';
            return String.fromCharCode(...new Uint8Array(buffer, offset, count));
        };
        if (mime === 'image/png' && length >= 33 && data.getUint32(0) === 0x89504e47 && data.getUint32(4) === 0x0d0a1a0a && data.getUint32(8) === 13 && ascii(12, 4) === 'IHDR') {
            return [data.getUint32(16), data.getUint32(20)];
        }
        if (mime === 'image/jpeg' && length >= 4 && data.getUint16(0) === 0xffd8) {
            let pos = 2;
            while (pos + 3 < length) {
                if (data.getUint8(pos++) !== 0xff) break;
                while (pos < length && data.getUint8(pos) === 0xff) pos++;
                if (pos >= length) break;
                const marker = data.getUint8(pos++);
                if (marker === 0xda || marker === 0xd9) break;
                if (marker === 0x01 || (marker >= 0xd0 && marker <= 0xd7)) continue;
                if (pos + 2 > length) break;
                const size = data.getUint16(pos);
                if (size < 2 || pos + size > length) break;
                if ([0xc0, 0xc1, 0xc2, 0xc3, 0xc5, 0xc6, 0xc7, 0xc9, 0xca, 0xcb, 0xcd, 0xce, 0xcf].includes(marker) && size >= 8) {
                    return [data.getUint16(pos + 5), data.getUint16(pos + 3)];
                }
                pos += size;
            }
        }
        if (mime === 'image/webp' && length >= 30 && ascii(0, 4) === 'RIFF' && ascii(8, 4) === 'WEBP' && data.getUint32(4, true) + 8 === length) {
            const kind = ascii(12, 4);
            if (kind === 'VP8X') {
                if (data.getUint32(16, true) !== 10 || (data.getUint8(20) & 2)) throw new Error('WebP animasi tidak didukung. Pilih foto statis.');
                const uint24 = (offset) => data.getUint8(offset) + (data.getUint8(offset + 1) << 8) + (data.getUint8(offset + 2) << 16);
                return [uint24(24) + 1, uint24(27) + 1];
            }
            if (kind === 'VP8 ' && ascii(23, 3) === '\x9d\x01\x2a') return [data.getUint16(26, true) & 0x3fff, data.getUint16(28, true) & 0x3fff];
            if (kind === 'VP8L' && data.getUint8(20) === 0x2f) {
                const bits = data.getUint32(21, true);
                return [(bits & 0x3fff) + 1, ((bits >>> 14) & 0x3fff) + 1];
            }
        }
        throw new Error('Isi berkas bukan JPG, PNG, atau WebP yang valid. Pilih foto lain.');
    }

    function checkSize(width, height) {
        if (!Number.isInteger(width) || !Number.isInteger(height) || width < 1 || height < 1) throw new Error('Ukuran foto tidak valid. Pilih foto lain.');
        if (width > 12000 || height > 12000 || width * height > 36000000) throw new Error('Foto terlalu besar: maksimum 36 megapiksel dan sisi 12.000 px. Perkecil foto lalu coba lagi.');
    }

    async function decodePhoto(file, valid) {
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) throw new Error('Format tidak didukung. Gunakan JPG, PNG, atau WebP, bukan HEIC / GIF.');
        if (!file.size || file.size > 12 * 1024 * 1024) throw new Error('Ukuran berkas harus lebih dari 0 dan maksimal 12 MB.');
        const buffer = await file.arrayBuffer();
        if (!valid()) return null;
        checkSize(...imageSize(buffer, file.type));
        let image = null;
        let url = null;
        try {
            if (typeof createImageBitmap === 'function') {
                image = await createImageBitmap(file, { imageOrientation: 'from-image' });
            } else {
                url = URL.createObjectURL(file);
                image = new Image();
                await new Promise((resolve, reject) => {
                    image.onload = resolve;
                    image.onerror = () => reject(new Error('Foto tidak dapat dibaca. Berkas mungkin rusak atau format tidak didukung browser.'));
                    image.src = url;
                });
            }
            if (!valid()) return null;
            const width = image.naturalWidth || image.width;
            const height = image.naturalHeight || image.height;
            checkSize(width, height);
            const canvas = document.createElement('canvas');
            const factor = Math.min(1, 1800 / Math.max(width, height));
            canvas.width = Math.max(1, Math.round(width * factor));
            canvas.height = Math.max(1, Math.round(height * factor));
            context(canvas).drawImage(image, 0, 0, canvas.width, canvas.height);
            return canvas;
        } finally {
            if (image && typeof image.close === 'function') image.close();
            if (url) URL.revokeObjectURL(url);
        }
    }

    async function readFile() {
        const file = fileInput.files?.[0];
        fileInput.value = '';
        if (!file) return;
        stopCamera();
        clearError();
        const token = operation;
        const target = pickerSlot;
        mode = 'reading';
        update();
        report(`Membaca foto untuk slot ${target + 1}… Foto sebelumnya tetap ada sampai foto baru siap.`);
        try {
            const photo = await decodePhoto(file, () => token === operation);
            if (token !== operation || !photo) return;
            mode = 'idle';
            savePhoto(target, photo);
        } catch (cause) {
            if (token !== operation) return;
            mode = 'idle';
            update();
            fail(cause.message || 'Foto gagal dibaca. Coba berkas lain.');
            report('Foto sebelumnya tidak berubah. Pilih foto lain atau nyalakan kamera.');
        }
    }

    function drawPhoto(canvas, photo, edit = neutralEdit()) {
        const ctx = context(canvas);
        const scale = Math.max(canvas.width / photo.width, canvas.height / photo.height) * edit.zoom;
        const w = photo.width * scale;
        const h = photo.height * scale;
        ctx.fillStyle = '#101d2c';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.save();
        ctx.filter = catalog.looks[look]?.filter || 'none';
        ctx.drawImage(photo, (canvas.width - w) * (1 - edit.x) / 2, (canvas.height - h) * (1 - edit.y) / 2, w, h);
        ctx.restore();
    }

    function paintStrip() {
        catalog.render(preview, { frameId: frame.id, count, photos, edits, look, title, meta, caption: el('frame-caption').value });
        const full = el('fullscreen-canvas');
        if (el('preview-dialog').open) {
            full.width = preview.width;
            full.height = preview.height;
            context(full).drawImage(preview, 0, 0);
        }
    }

    function stopExport() {
        exportOperation++;
        exportAbort?.abort();
        exportAbort = null;
        exporting = false;
    }

    function refresh() {
        stopExport();
        revision++;
        prepared.clear();
        update();
        paintStrip();
    }

    function toPng(canvas) {
        return new Promise((resolve, reject) => canvas.toBlob((blob) => blob ? resolve(blob) : reject(new Error('Browser gagal membuat PNG.')), 'image/png'));
    }

    function saveFile(file) {
        const url = URL.createObjectURL(file);
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = file.name;
        document.body.append(anchor);
        anchor.click();
        anchor.remove();
        downloads.set(url, setTimeout(() => { URL.revokeObjectURL(url); downloads.delete(url); }, 60000));
    }

    async function createFile(kind, signal) {
        let blob;
        if (kind === 'gif') {
            const frames = photos.slice(0, count).map((photo, i) => {
                const canvas = document.createElement('canvas');
                canvas.width = canvas.height = 480;
                drawPhoto(canvas, photo, edits[i]);
                const ctx = context(canvas);
                ctx.fillStyle = frame.background;
                ctx.fillRect(0, 0, 480, 35);
                ctx.fillRect(0, 435, 480, 45);
                ctx.fillStyle = frame.ink;
                ctx.font = 'bold 15px system-ui';
                ctx.fillText(`${frame.name} · ${i + 1}/${count}`, 14, 23, 452);
                ctx.fillText('ACTSTATION · ' + (el('frame-caption').value.trim() || title), 14, 463, 452);
                return canvas;
            });
            blob = await output.gif(frames, { signal });
        } else if (kind === 'video') {
            blob = await output.video(output.story(preview, title, frame), { signal, sound: el('video-sound').checked });
        } else {
            blob = await toPng(kind === 'story' ? output.story(preview, title, frame) : preview);
        }
        if (!blob?.size) throw new Error('Hasil kosong. Coba ulang atau pilih format lain.');
        const ext = kind === 'video' ? (blob.type.includes('mp4') ? 'mp4' : 'webm') : kind === 'gif' ? 'gif' : 'png';
        return new File([blob], `actstation-photobooth-${kind}.${ext}`, { type: blob.type });
    }

    function canShareFile(file) {
        try { return Boolean(navigator.share && navigator.canShare?.({ files: [file] })); }
        catch { return false; }
    }

    function clearPreview() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        for (const id of ['output-image', 'output-video']) {
            const media = el(id);
            media.pause?.();
            media.removeAttribute('src');
            media.hidden = true;
        }
        el('fullscreen-canvas').hidden = false;
    }

    function showOutput(file) {
        clearPreview();
        const media = el(file.type.startsWith('video/') ? 'output-video' : 'output-image');
        previewUrl = URL.createObjectURL(file);
        el('fullscreen-canvas').hidden = true;
        media.src = previewUrl;
        media.hidden = false;
        el('preview-dialog').showModal();
    }

    async function exportFile(kind, share = false, previewOnly = false) {
        if (exporting || !complete() || !formats.includes(kind)) return;
        clearError();
        const cached = prepared.get(kind);
        if (cached && previewOnly) return showOutput(cached);
        if (cached && share && canShareFile(cached)) {
            try {
                await navigator.share({ files: [cached], title: 'ActStation Photobooth' });
                report('File diteruskan ke menu berbagi.');
            } catch (cause) {
                if (cause.name !== 'AbortError') fail('Berbagi tidak tersedia. Gunakan tombol unduh.');
            }
            return;
        }
        if (cached) {
            saveFile(cached);
            report(share ? 'Berbagi file tidak didukung browser ini. File diunduh.' : 'File siap. Periksa unduhan perangkatmu.');
            return;
        }
        const token = ++exportOperation;
        const version = revision;
        exportAbort = new AbortController();
        exporting = true;
        update();
        report(kind === 'video' ? 'Merekam animasi. Biarkan tab ini tetap terbuka…' : 'Menyiapkan hasil di perangkatmu…');
        try {
            const file = await createFile(kind, exportAbort.signal);
            if (token !== exportOperation || version !== revision || document.hidden) return;
            prepared.set(kind, file);
            if (previewOnly) {
                showOutput(file);
                report('Pratinjau siap. Hasil belum diunduh.');
            } else if (share && canShareFile(file)) {
                report('File siap. Tekan Bagikan sekali lagi untuk membuka menu berbagi perangkat.');
            } else {
                saveFile(file);
                report(share ? 'Berbagi file tidak didukung browser ini. File diunduh.' : 'File siap. Periksa unduhan perangkatmu.');
            }
        } catch (cause) {
            if (token === exportOperation && cause.name !== 'AbortError') fail(cause.message || 'Ekspor gagal. Foto tetap tersedia; coba format lain.');
        } finally {
            if (token === exportOperation) { exportAbort = null; exporting = false; update(); }
        }
    }

    function go(next) {
        if (next === 3 && !complete()) return fail(`Lengkapi ${count} foto dulu.`);
        if (next !== 2) stopCamera();
        step = next;
        clearError();
        panels.forEach((panel) => { panel.hidden = Number(panel.dataset.boothPanel) !== step; });
        update();
        const heading = panels.find((panel) => Number(panel.dataset.boothPanel) === step)?.querySelector('h2');
        if (heading) {
            heading.tabIndex = -1;
            heading.focus();
        }
    }

    function selectSlot(index) {
        if (mode === 'starting') stopCamera();
        else cancelPending();
        activeSlot = index;
        clearError();
        update();
        report(`Slot ${index + 1} dipilih. ${photos[index] ? 'Foto lama tetap ada sampai pengganti berhasil.' : 'Ambil foto atau pilih dari galeri.'}`);
    }

    function buildSlots() {
        slots = Array.from({ length: count }, (_, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'slot';
            button.dataset.slot = index;
            const canvas = document.createElement('canvas');
            canvas.width = 160;
            canvas.height = 104;
            canvas.setAttribute('aria-hidden', 'true');
            const label = document.createElement('span');
            label.className = 'slot-text';
            const art = document.createElement('span');
            art.className = 'slot-art';
            art.setAttribute('aria-hidden', 'true');
            art.append(String(index + 1).padStart(2, '0'), canvas);
            button.append(art, label);
            button.addEventListener('click', () => selectSlot(index));
            return button;
        });
        el('photo-slots').replaceChildren(...slots);
    }

    function setFrame(next, requestedCount) {
        if (mode !== 'idle') stopCamera();
        const changedCount = count !== requestedCount;
        frame = next;
        count = requestedCount;
        activeSlot = Math.min(activeSlot, count - 1);
        el('pose-count').replaceChildren(...frame.layouts.map((n) => new Option(`${n} pose`, n)));
        el('pose-count').value = count;
        for (const [id, button] of frameButtons) button.setAttribute('aria-pressed', String(id === frame.id));
        if (changedCount || !slots.length) buildSlots();
        if (step === 3 && !complete()) go(2);
        refresh();
        report(`Frame ${frame.name} · ${count} pose. Foto yang sudah diambil tetap tersimpan di sesi ini.`);
    }

    function filterFrames() {
        const query = el('frame-search').value.trim().toLocaleLowerCase('id');
        const category = el('frame-category').value;
        let visible = 0;
        for (const entry of catalog.frames) {
            const button = frameButtons.get(entry.id);
            button.hidden = Boolean((category && category !== entry.category) || !`${entry.name} ${entry.category}`.toLocaleLowerCase('id').includes(query));
            if (!button.hidden) visible++;
        }
        const empty = el('frame-empty');
        if (empty) empty.hidden = visible > 0;
        else report(visible ? `${visible} frame tersedia.` : 'Tidak ada frame yang cocok. Coba kategori atau kata lain.');
    }

    function buildCatalog() {
        const sample = [0, 1, 2, 3, 4].map((index) => catalog.demo(index));
        const categories = [...new Set(catalog.frames.map((item) => item.category))];
        el('frame-category').replaceChildren(new Option('Semua kategori', ''), ...categories.map((name) => new Option(name, name)));
        const [first, ...rest] = catalog.frames;
        const ordered = [first, ...rest.filter((entry) => entry.collection === 'share'), ...rest.filter((entry) => entry.collection !== 'share')];
        for (const entry of ordered) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'frame-option';
            button.dataset.frame = entry.id;
            const thumbnail = document.createElement('canvas');
            thumbnail.width = 96;
            thumbnail.height = 240;
            thumbnail.setAttribute('aria-hidden', 'true');
            catalog.render(thumbnail, { frameId: entry.id, count: entry.layouts[0], photos: sample, title: 'Tim Kita', meta: entry.category });
            const name = document.createElement('strong');
            name.textContent = entry.name;
            const info = document.createElement('small');
            info.textContent = `${entry.layouts.join(' / ')} pose${entry.collection === 'share' ? ' · Baru' : ''}`;
            button.append(thumbnail, name, info);
            button.addEventListener('click', () => setFrame(entry, entry.layouts.includes(count) ? count : entry.layouts[0]));
            frameButtons.set(entry.id, button);
        }
        el('frame-grid').replaceChildren(...frameButtons.values());
        el('look-filter').replaceChildren(...Object.entries(catalog.looks).map(([id, treatment]) => new Option(treatment.name, id)));
        el('look-filter').value = look;
    }

    function combineMessage(message, isError = false) {
        const target = el(isError ? 'combine-error' : 'combine-status');
        if (!target) return isError ? fail(message) : report(message);
        target.textContent = message;
        target.hidden = !message;
    }

    function renderCollage() {
        const items = collage.map((source, index) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'button secondary';
            item.disabled = collageBusy;
            item.textContent = `Hapus strip ${index + 1}`;
            item.addEventListener('click', () => { collage.splice(index, 1); renderCollage(); });
            return item;
        });
        el('combine-items').replaceChildren(...items);
        el('combine-add-current').disabled = collageBusy || !complete() || collage.length >= 3;
        el('combine-file').disabled = collageBusy || collage.length >= 3;
        el('combine-download').disabled = collageBusy || collage.length < 2;
        const dest = el('combine-preview');
        collageCanvas = collage.length >= 2 ? output.collage(collage, el('combine-layout').value) : null;
        dest.hidden = !collageCanvas;
        if (collageCanvas) {
            dest.width = collageCanvas.width;
            dest.height = collageCanvas.height;
            context(dest).drawImage(collageCanvas, 0, 0);
        }
        combineMessage(`${collage.length} strip dipilih. Tambahkan 2–3 strip untuk mengunduh kolase.`);
    }

    function clearCollage() {
        ++collageToken;
        collageBusy = false;
        collage.length = 0;
        combineMessage('', true);
        renderCollage();
    }

    async function importCollage() {
        const input = el('combine-file');
        const files = [...input.files];
        input.value = '';
        const room = 3 - collage.length;
        const token = ++collageToken;
        const valid = () => token === collageToken && el('combine-dialog').open;
        collageBusy = true;
        combineMessage('', true);
        renderCollage();
        let failure = files.length > room ? 'Maksimal tiga strip; berkas selebihnya tidak dimasukkan.' : '';
        try {
            for (const file of files.slice(0, room)) {
                try {
                    const result = await decodePhoto(file, valid);
                    if (!valid()) return;
                    if (result) collage.push(result);
                } catch (cause) { failure = cause.message; }
            }
        } finally {
            if (valid()) {
                collageBusy = false;
                renderCollage();
                if (failure) combineMessage(failure, true);
            }
        }
    }

    cameraButton.addEventListener('click', () => {
        if (mode === 'starting' || mode === 'live' || mode === 'countdown') {
            stopCamera();
            report('Kamera dimatikan. Foto yang sudah diambil tetap tersedia.');
        } else startCamera();
    });
    consent.addEventListener('change', () => {
        if (!consent.checked) { stopCamera(); report('Persetujuan kamera dicabut. Kamera dimatikan; galeri tetap dapat digunakan.'); }
        update();
    });
    captureButton.addEventListener('click', () => capture());
    el('capture-all').addEventListener('click', () => capture(true));
    el('fullscreen-camera').addEventListener('click', async () => {
        try {
            const panel = el('booth-panel-2');
            if (document.fullscreenElement === panel) await document.exitFullscreen();
            else if (panel.requestFullscreen) await panel.requestFullscreen();
            else if (video.webkitEnterFullscreen) video.webkitEnterFullscreen();
            else fail('Layar penuh kamera tidak didukung browser ini. Kamera tetap bisa dipakai.');
        } catch { fail('Layar penuh tidak dapat dibuka. Kamera tetap bisa dipakai.'); }
    });
    document.addEventListener('fullscreenchange', () => {
        el('fullscreen-camera').textContent = document.fullscreenElement ? 'Keluar layar penuh' : 'Kamera layar penuh';
        update();
    });
    el('flip-camera').addEventListener('click', () => {
        facing = facing === 'user' ? 'environment' : 'user';
        el('flip-camera').textContent = facing === 'user' ? 'Pakai kamera belakang' : 'Pakai kamera depan';
        if (stream || mode === 'starting') startCamera();
        else report(facing === 'user' ? 'Kamera depan dipilih.' : 'Kamera belakang dipilih.');
    });
    el('mirror-camera').addEventListener('change', update);
    el('timer-seconds').addEventListener('change', update);
    el('video-sound').addEventListener('change', () => { prepared.delete('video'); stopExport(); update(); });
    chooseButton.addEventListener('click', () => {
        stopCamera();
        clearError();
        pickerSlot = activeSlot;
        report(`Pilih foto untuk slot ${pickerSlot + 1}. Kamera dimatikan. Membatalkan pilihan tidak mengubah foto.`);
        fileInput.click();
    });
    fileInput.addEventListener('change', readFile);
    for (const button of stepButtons) button.addEventListener('click', () => go(Number(button.dataset.boothStep)));
    el('use-frame').addEventListener('click', () => go(2));
    el('customize-photos').addEventListener('click', () => go(3));
    el('frame-search').addEventListener('input', filterFrames);
    el('frame-category').addEventListener('change', filterFrames);
    el('pose-count').addEventListener('change', () => setFrame(frame, Number(el('pose-count').value)));
    el('demo-poses').addEventListener('click', () => {
        stopCamera();
        const targets = photos.slice(0, count).flatMap((photo, index) => photo ? [] : [index]);
        if (!targets.length) return report('Slot sudah terisi. Demo tidak mengganti foto yang ada.');
        for (const index of targets) {
            photos[index] = catalog.demo(index);
            edits[index] = neutralEdit();
        }
        go(2);
        refresh();
        report('Pose contoh mengisi slot kosong. Kamu bisa menggantinya dengan foto sendiri.');
    });
    el('demo-from-frames').addEventListener('click', () => el('demo-poses').click());
    el('remove-photo').addEventListener('click', () => {
        stopCamera();
        photos[activeSlot] = null;
        edits[activeSlot] = neutralEdit();
        if (step === 3) go(2);
        refresh();
        report(`Foto ${activeSlot + 1} dihapus. Slot siap diisi ulang.`);
    });
    el('look-filter').addEventListener('change', () => { look = el('look-filter').value; refresh(); });
    el('frame-caption').addEventListener('input', refresh);
    for (const key of ['zoom', 'x', 'y']) el(`photo-${key}`).addEventListener('input', (event) => {
        if (!photos[activeSlot]) return;
        edits[activeSlot][key] = Number(event.target.value);
        refresh();
    });
    el('fullscreen-preview').addEventListener('click', () => { clearPreview(); el('preview-dialog').showModal(); paintStrip(); });
    el('preview-dialog').addEventListener('close', clearPreview);
    el('preview-output').addEventListener('click', () => exportFile(el('share-format').value, false, true));
    for (const kind of formats) el(`download-${kind}`).addEventListener('click', () => exportFile(kind));
    el('share-output').addEventListener('click', () => exportFile(el('share-format').value, true));
    el('combine-open').addEventListener('click', () => { stopCamera(); renderCollage(); el('combine-dialog').showModal(); });
    el('combine-add-current').addEventListener('click', () => {
        if (!complete() || collage.length >= 3) return;
        const snapshot = document.createElement('canvas');
        snapshot.width = preview.width;
        snapshot.height = preview.height;
        context(snapshot).drawImage(preview, 0, 0);
        collage.push(snapshot);
        renderCollage();
    });
    el('combine-file').addEventListener('change', importCollage);
    el('combine-layout').addEventListener('change', renderCollage);
    el('combine-clear').addEventListener('click', clearCollage);
    el('combine-dialog').addEventListener('close', () => { ++collageToken; collageBusy = false; });
    el('combine-download').addEventListener('click', async () => {
        if (!collageCanvas || collageBusy) return;
        const snapshot = collageCanvas;
        try {
            const blob = await toPng(snapshot);
            if (el('combine-dialog').open && collageCanvas === snapshot && !document.hidden) {
                saveFile(new File([blob], 'actstation-photobooth-kolase.png', { type: 'image/png' }));
                combineMessage('Kolase siap. Periksa unduhan perangkatmu.');
            }
        } catch (cause) { combineMessage(cause.message || 'Kolase gagal dibuat.', true); }
    });

    function pause() {
        stopExport();
        stopCamera();
        downloads.forEach((timer, url) => { clearTimeout(timer); URL.revokeObjectURL(url); });
        downloads.clear();
        update();
    }
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) return;
        pause();
        report('Sesi dijeda dan kamera dimatikan. Nyalakan lagi jika diperlukan; foto tetap tersedia selama halaman masih terbuka.');
    });
    window.addEventListener('pagehide', pause);
    window.addEventListener('beforeunload', pause);
    window.addEventListener('pageshow', () => update());

    try {
        if (!frame || !output) throw new Error('Aset studio belum termuat. Muat ulang halaman.');
        context(selectedPhoto);
        buildCatalog();
        ready = true;
        setFrame(frame, count);
        report('Pilih frame dan jumlah pose, atau coba dengan foto demo.');
    } catch (cause) {
        ready = false;
        fail(cause.message || 'Photobooth tidak didukung browser ini. Coba browser terbaru.');
        report('Photobooth belum dapat digunakan.');
    }
})();
