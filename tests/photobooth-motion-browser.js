import { setupMotion } from './index.js';

function assert(expression, message) {
    if (!expression) throw new Error(message);
}

function canvas(width, height) {
    const image = document.createElement('canvas');
    image.width = width;
    image.height = height;
    return image;
}

function sample(color, index) {
    const image = canvas(800, 1000);
    const ctx = image.getContext('2d');
    ctx.fillStyle = color;
    ctx.fillRect(0, 0, image.width, image.height);
    ctx.fillStyle = '#ffdb88';
    ctx.beginPath();
    ctx.arc(400, 500, 244, 0, Math.PI * 2);
    ctx.fill();
    ctx.font = '800 240px sans-serif';
    ctx.fillStyle = '#332948';
    ctx.fillText(index, 320, 575);
    return image;
}

function wav() {
    const bytes = new Uint8Array(44 + 16000);
    const data = new DataView(bytes.buffer);
    const tag = (offset, value) => bytes.set(new TextEncoder().encode(value), offset);
    tag(0, 'RIFF');
    data.setUint32(4, bytes.length - 8, true);
    tag(8, 'WAVEfmt ');
    data.setUint32(16, 16, true);
    data.setUint16(20, 1, true);
    data.setUint16(22, 1, true);
    data.setUint32(24, 8000, true);
    data.setUint32(28, 16000, true);
    data.setUint16(32, 2, true);
    data.setUint16(34, 16, true);
    tag(36, 'data');
    data.setUint32(40, 16000, true);
    for (let i = 0; i < 8000; i++) data.setInt16(44 + i * 2, Math.sin(2 * Math.PI * i * 440 / 8000) * 8000, true);
    return new File([bytes], 'studio-test.wav', { type: 'audio/wav' });
}

const el = id => document.getElementById('reel-' + id);
const input = (id, value) => {
    el(id).value = value;
    el(id).dispatchEvent(new Event('input', { bubbles: true }));
};
const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
const photos = ['#556dec', '#cb4673', '#41b198', '#517e92', '#832c49', '#328dbb'].map((color, i) => sample(color, i + 1));
const strip = canvas(720, 1800);
const card = strip.getContext('2d');
let preview;
let status;
let failure;
const motion = setupMotion(document.querySelector('main'), {
    getDesign(t) {
        card.fillStyle = '#ffd56c';
        card.fillRect(0, 0, 720, 1800);
        for (let i = 0; i < 3; i++) card.drawImage(photos[i], 30, 30 + i * 590, 660, 560);
        card.fillStyle = '#fff';
        card.fillRect(0, t * 770 % 1800, 720, 12);
        return strip;
    },
    getPhotos: () => photos,
    getTitle: () => 'Studio · Jakarta',
    getAccent: () => '#cbff72',
    status: message => { status = message; },
    error: message => { failure = message; },
    setTimeline: image => { preview = image; },
});

function populated(source) {
    const ctx = canvas(24, 24).getContext('2d');
    ctx.drawImage(source, 0, 0, 24, 24);
    const colors = new Set(new Uint32Array(ctx.getImageData(0, 0, 24, 24).data.buffer));
    return colors.size > 2;
}

export async function exercise() {
    const sheet = canvas(6 * 135, el('score').length * 160);
    const ctx = sheet.getContext('2d');
    input('duration', 6);
    for (const score of el('score').options) {
        input('score', score.value);
        for (let i = 0; i < 6; i++) {
            input('seek', i + 0.63);
            assert(!failure && populated(preview), score.value + ' ' + i + ' ' + failure);
            ctx.drawImage(preview, i * 135 + 23, score.index * 160, 90, 160);
        }
    }
    input('score', 'Cinematic Sports');
    el('restart').click();
    await wait(280);
    el('play').click();
    const position = el('seek').value;
    await wait(90);
    assert(position > 0 && el('seek').value === position, 'Play/pause');
    el('close').click();
    assert(!preview, 'Close timeline');
    const transfer = new DataTransfer();
    transfer.items.add(wav());
    el('music').files = transfer.files;
    el('music').dispatchEvent(new Event('change'));
    for (let i = 0; i < 100 && el('music').disabled; i++) await wait(50);
    assert(!el('clear').hidden && !failure, 'Load local audio ' + failure);
    for (const format of ['video', 'gif']) {
        const abort = new AbortController();
        setTimeout(() => abort.abort(), 100);
        const reason = await motion.file(format, abort.signal).then(() => 'failed', error => error.name);
        assert(reason === 'AbortError', 'Cancel ' + format + ' ' + reason);
    }
    return sheet.toDataURL();
}

export async function verify(kind, ratio, fallback = false) {
    input('ratio', ratio);
    const [w, h] = ratio.split(':').map(Number);
    const original = MediaRecorder.isTypeSupported;
    if (fallback) MediaRecorder.isTypeSupported = type => !type.includes('mp4') && original.call(MediaRecorder, type);
    const file = await motion.file(kind, new AbortController().signal);
    latest = file;
    MediaRecorder.isTypeSupported = original;
    assert(status.endsWith('100%'), 'Progress ' + status);
    const gif = kind === 'gif';
    const output = document.createElement(gif ? 'img' : 'video');
    const url = URL.createObjectURL(file);
    try {
        await new Promise((resolve, reject) => {
            output[gif ? 'onload' : 'onloadeddata'] = resolve;
            output.onerror = () => reject(new Error('Could not play ' + file.type));
            output.src = url;
        });
        if (!gif) {
            output.muted = true;
            await output.play();
            await new Promise(resolve => output.requestVideoFrameCallback(resolve));
            output.pause();
        }
        assert(populated(output), 'Blank first frame ' + file.type + ' ' + output.videoWidth + ' ' + output.currentTime + ' ' + output.readyState);
        const width = gif ? output.naturalWidth : output.videoWidth;
        const height = gif ? output.naturalHeight : output.videoHeight;
        const scale = gif ? 480 / Math.max(w, h) : 1080 / Math.min(w, h);
        assert(width === scale * w && height === scale * h, 'Resolution ' + width + ' / ' + height);
        const magic = Array.from(new Uint8Array(await file.slice(0, 8).arrayBuffer()));
        const ascii = String.fromCharCode(...magic);
        assert(gif ? ascii.startsWith('GIF89a') : file.type === 'video/mp4' ? ascii.endsWith('ftyp') : magic[0] === 26 && magic[1] === 69, 'Media header');
        if (gif && window.ImageDecoder) {
            const decoder = new ImageDecoder({ type: file.type, data: file.stream() });
            await decoder.completed;
            assert(decoder.tracks.selectedTrack.frameCount === 60, 'GIF frames');
            const { image } = await decoder.decode({ frameIndex: 59 });
            assert(populated(image), 'GIF final frame');
            image.close();
            decoder.close();
        }
        let duration = output.duration;
        if (!gif) {
            output.muted = true;
            output.playbackRate = 3;
            const done = new Promise(resolve => { output.onended = resolve; });
            await output.play();
            await Promise.race([done, wait(5000)]);
            duration = output.currentTime;
            assert(Math.abs(duration - 6) < 0.55 && populated(output), 'Video duration or final frame ' + duration);
        }
        return { type: file.type, width, height, duration, size: file.size, magic };
    } finally {
        URL.revokeObjectURL(url);
    }
}

let latest;
export function encoded() {
    const reader = new FileReader();
    return new Promise(resolve => {
        reader.onload = () => resolve(reader.result);
        reader.readAsDataURL(latest);
    });
}

export function removeMusic() {
    el('clear').click();
    el('mute').click();
}

export function cleanup() {
    motion.dispose();
    assert(!document.querySelector('main').childNodes.length, 'Dispose');
}
