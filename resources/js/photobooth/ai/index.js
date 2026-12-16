import { FaceLandmarker, ImageSegmenter } from '@mediapipe/tasks-vision';
import wasmLoaderPath from '@mediapipe/tasks-vision/vision_wasm_internal.js?url';
import wasmBinaryPath from '@mediapipe/tasks-vision/vision_wasm_internal.wasm?url';
import { decorate } from './landmarks.js';
import { composite } from './portrait.js';
export { filters, backgrounds } from './options.js';

const wasm = { wasmLoaderPath, wasmBinaryPath };
const models = new Map();
let loading = Promise.resolve();
let stopOverlay;
let masks = new WeakMap();

// MediaPipe's classic script loader uses a shared module factory. Initialize serially.
async function model(face) {
    if (!models.has(face)) {
        const load = loading.then(async () => {
            const name = face ? 'face_landmarker.task' : 'selfie_segmenter.tflite';
            const response = await fetch('/assets/studio-models/' + name, { credentials: 'omit', redirect: 'error' });
            if (!response.ok) throw new Error('Model tidak tersedia.');
            const baseOptions = { modelAssetBuffer: new Uint8Array(await response.arrayBuffer()), delegate: 'CPU' };
            if (face) return FaceLandmarker.createFromOptions(wasm, {
                baseOptions, runningMode: 'VIDEO', numFaces: navigator.hardwareConcurrency <= 4 ? 1 : 3,
            });
            return ImageSegmenter.createFromOptions(wasm, { baseOptions, runningMode: 'IMAGE', outputConfidenceMasks: true });
        });
        models.set(face, load);
        loading = load.catch(() => {
            if (models.get(face) === load) models.delete(face);
        });
    }
    try {
        const task = models.get(face);
        const ready = await task;
        if (task !== models.get(face)) throw new Error('Sesi berakhir.');
        return ready;
    } catch {
        throw new Error('Model lokal tidak tersedia di perangkat ini. Foto asli tetap aman.');
    }
}

// Suppress small disconnected islands while keeping multiple subjects.
function cleanMask(pixels, width, height) {
    const seen = new Uint8Array(width * height);
    const queue = new Int32Array(seen.length);
    const offsets = [-1, 1, -width, width];
    for (let seed=0; seed<seen.length; seed++) {
        if (seen[seed] || !pixels[seed*4+3]) continue;
        seen[seed]=1;
        queue[0]=seed;
        let end=1;
        for (let start=0; start<end; start++) {
            const i=queue[start];
            for (const offset of offsets) {
                const j=i+offset;
                if (j<0 || j>=seen.length || seen[j] || !pixels[j*4+3]) continue;
                if (Math.abs(j%width-i%width)>1) continue;
                seen[j]=1;
                queue[end++]=j;
            }
        }
        if (end < seen.length * .025) {
            for (let j=0; j<end; j++) pixels[queue[j]*4+3]=0;
        }
    }
}

export async function cutout(photo, options) {
    if (!masks.has(photo)) {
        const segmenter = await model(false);
        const scale = Math.min(1, 640 / Math.max(photo.width, photo.height));
        const source = document.createElement('canvas');
        source.width = Math.max(1, Math.round(photo.width * scale));
        source.height = Math.max(1, Math.round(photo.height * scale));
        source.getContext('2d').drawImage(photo, 0, 0, source.width, source.height);
        const result = segmenter.segment(source);
        try {
            const mask = result.confidenceMasks[0];
            const scores = mask.getAsFloat32Array();
            const layer = document.createElement('canvas');
            layer.width = mask.width;
            layer.height = mask.height;
            const ctx = layer.getContext('2d');
            const alpha = ctx.createImageData(mask.width, mask.height);
            let found = 0;
            for (let i = 0; i < scores.length; i++) {
                const t = Math.max(0, Math.min(1, (scores[i] - 0.4) / 0.48));
                alpha.data[i * 4 + 3] = Math.round(255 * t * t * (3 - 2 * t));
                if (t > 0.5) found++;
            }
            if (found < scores.length * 0.002) throw new Error('Subjek belum terdeteksi. Coba foto orang yang lebih jelas.');
            cleanMask(alpha.data, mask.width, mask.height);
            if (!alpha.data.some(v=>v>128)) throw new Error('Dekatkan subjek ke kamera, lalu coba lagi.');
            ctx.putImageData(alpha, 0, 0);
            masks.set(photo, layer);
        } finally {
            result.close();
            source.width = 0;
        }
    }
    if(options.refine){
        const mask=await options.refine(photo,masks.get(photo));
        if(!mask)return null;
        masks.set(photo,mask);
    }
    return composite(photo, masks.get(photo), options);
}

export async function startAR(video, overlay, filter, onError) {
    const tracker = await model(true);
    stopOverlay?.();
    let frame, lastTime = -1, lastRun = -Infinity;
    const ctx = overlay.getContext('2d');
    const stop = () => {
        cancelAnimationFrame(frame);
        if (stopOverlay !== stop) return;
        stopOverlay = null;
        ctx.clearRect(0, 0, overlay.width, overlay.height);
    };
    stopOverlay = stop;
    const interval = navigator.hardwareConcurrency <= 4 ? 105 : 55;
    const run = () => {
        const now = performance.now();
        if (!document.hidden && video.readyState >= 2 && video.currentTime !== lastTime && now - lastRun >= interval) {
            if (overlay.width !== video.videoWidth || overlay.height !== video.videoHeight) {
                overlay.width = video.videoWidth;
                overlay.height = video.videoHeight;
            }
            try {
                const result = tracker.detectForVideo(video, now);
                lastRun = now;
                lastTime = video.currentTime;
                ctx.clearRect(0, 0, overlay.width, overlay.height);
                for (const face of result.faceLandmarks) decorate(ctx, face, filter, now);
            } catch {
                stop();
                onError('Pelacakan AR terhenti. Kamera tetap dapat dipakai tanpa filter.');
                return;
            }
        }
        frame = requestAnimationFrame(run);
    };
    frame = requestAnimationFrame(run);
    return stop;
}

export function dispose() {
    stopOverlay?.();
    masks = new WeakMap();
    for (const task of models.values()) task.then(loaded => loaded.close()).catch(() => {});
    models.clear();
}
