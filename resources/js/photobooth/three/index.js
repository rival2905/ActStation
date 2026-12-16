import * as T from 'three';
import { machine } from './machine.js';
import { card } from './card.js';
import { diorama } from './diorama.js';
import { add, group, surface, clamp } from './shapes.js';

export { scenes } from './diorama.js';

// Procedural softboxes give the metal and glass defined reflections without HDR downloads.
function studio(scene, shadows) {
    const atlas = surface(512, 256, ctx => {
        ctx.fillStyle = '#424762';
        ctx.fillRect(0, 0, 512, 256);
        ctx.fillStyle = '#ccd3f1';
        ctx.fillRect(0, 0, 512, 76);
        ctx.fillStyle = '#ffffff';
        for (const x of [25, 148, 219, 263, 408]) ctx.fillRect(x, 62, 34, 123);
        ctx.fillStyle = '#c7ff59';
        ctx.fillRect(333, 72, 12, 88);
        ctx.fillStyle = '#acb6d3';
        ctx.fillRect(0, 179, 512, 42);
    });
    atlas.mapping = T.EquirectangularReflectionMapping;
    scene.environment = atlas;
    scene.background = surface(256, 256, ctx => {
        const wash = ctx.createRadialGradient(122, 96, 20, 122, 96, 161);
        wash.addColorStop(0, '#343d61');
        wash.addColorStop(.67, '#171e33');
        wash.addColorStop(1, '#0c1120');
        ctx.fillStyle = wash;
        ctx.fillRect(0, 0, 256, 256);
    });
    scene.add(new T.HemisphereLight(0xe6ebff, 0x7480b0, .79));
    const key = add(scene, new T.DirectionalLight(0xfff8ef, 2.135), -4, 6, 6);
    key.castShadow = shadows;
    key.shadow.bias = -.0005;
    key.shadow.normalBias = .025;
    key.shadow.radius = 3;
    add(scene, new T.DirectionalLight(0x91baff, 2.56), 4, 3, -4);
    return key;
}

function controls(canvas, camera, model) {
    const controller = new AbortController();
    const live = new Map();
    const ray = new T.Raycaster();
    const input = { yaw: 0, pitch: 0, x: 0, y: 0, zoom: 1 };
    let hit, moved, span;
    const previous = { touchAction: canvas.style.touchAction, cursor: canvas.style.cursor };
    canvas.style.touchAction = 'none';
    canvas.style.cursor = 'grab';
    const on = (event, action) => canvas.addEventListener(event, action, { signal: controller.signal });
    function coords(event) {
        const rect = canvas.getBoundingClientRect();
        return new T.Vector2(
            ((event.clientX - rect.left) / rect.width) * 2 - 1,
            1 - ((event.clientY - rect.top) / rect.height) * 2,
        );
    }
    function pick(point) {
        ray.setFromCamera(point, camera);
        const targets = model.targets || [];
        let hit = ray.intersectObjects(targets, true).find(item => item.object.visible)?.object;
        while (hit && !targets.includes(hit)) hit = hit.parent;
        return hit;
    }
    function zoom(factor) {
        if (!model.zoom?.(factor)) input.zoom = clamp(input.zoom * factor, .61, 2.28);
    }
    on('pointerdown', event => {
        const point = coords(event);
        canvas.setPointerCapture(event.pointerId);
        live.set(event.pointerId, point);
        if (live.size === 1) {
            hit = pick(point);
            moved = false;
            model.down?.(hit);
        } else {
            moved = true;
            span = null;
        }
    });
    on('pointermove', event => {
        const point = coords(event);
        const prev = live.get(event.pointerId);
        input.x = clamp(point.x, -1, 1);
        input.y = clamp(point.y, -1, 1);
        if (!prev) {
            canvas.style.cursor = pick(point) ? 'pointer' : 'grab';
            return;
        }
        live.set(event.pointerId, point);
        if (live.size > 1) {
            const [a, b] = live.values();
            const next = a.distanceTo(b);
            if (span && next) zoom(next / span);
            span = next;
            return;
        }
        const dx = (point.x - prev.x) / 2, dy = (prev.y - point.y) / 2;
        if (dx || dy) moved = true;
        if (model.move?.(hit, dx, dy)) return;
        input.yaw = clamp(input.yaw + dx * 3.3, -1.09, 1.09);
        input.pitch = clamp(input.pitch + dy * 2.56, -.59, .67);
    });
    on('wheel', event => {
        event.preventDefault();
        zoom(Math.exp(-.00174 * event.deltaY));
    });
    on('pointerleave', () => { input.x = input.y = 0; });
    on('pointerup', event => {
        if (live.delete(event.pointerId) && !live.size) model.up?.(hit, moved);
    });
    on('pointercancel', event => live.delete(event.pointerId));
    return {
        input, on,
        dispose() {
            controller.abort();
            Object.assign(canvas.style, previous);
            live.clear();
        },
    };
}

// Keep the GPU upload size stable. A different pose may have a different source
// ratio; scale the mesh to the source dimensions independently of the texture.
function mapped(source, limit) {
    const factor = Math.min(1, limit / Math.max(source.width, source.height));
    const map = surface(Math.max(1, Math.round(source.width * factor)), Math.max(1, Math.round(source.height * factor)), () => {});
    map.generateMipmaps = false;
    map.minFilter = T.LinearFilter;
    const ctx = map.image.getContext('2d');
    function copy(image) {
        map.userData.ratio = image.width / image.height;
        ctx.clearRect(0, 0, ctx.canvas.width, ctx.canvas.height);
        ctx.drawImage(image, 0, 0, ctx.canvas.width, ctx.canvas.height);
        map.needsUpdate = true;
    }
    copy(source);
    return { map, copy };
}

function release(scene, maps) {
    const resources = new Set([scene.background, scene.environment, ...maps]);
    scene.traverse(item => {
        if (item.geometry && !item.isSprite) resources.add(item.geometry);
        if (item.material) {
            resources.add(item.material);
            if (item.material.map) resources.add(item.material.map);
        }
        if (item.shadow) resources.add(item.shadow);
    });
    for (const resource of resources) resource?.dispose();
    scene.clear();
}

export function createWorld(canvas, { mode, scene: name, front, back, photo, onCapture, onError }) {
    const lite = (navigator.deviceMemory || 8) <= 4 || (navigator.hardwareConcurrency || 8) < 5;
    const context = canvas.getContext('webgl2', { antialias: !lite, alpha: false, preserveDrawingBuffer: true });
    if (!context) throw new Error('WebGL 2 tidak tersedia. Gunakan studio ringan.');
    // A reused WebGL canvas can retain the previous CanvasTexture unpack flags.
    context.pixelStorei(context.UNPACK_FLIP_Y_WEBGL, false);
    context.pixelStorei(context.UNPACK_PREMULTIPLY_ALPHA_WEBGL, false);
    const renderer = new T.WebGLRenderer({ canvas, context });
    const scene = new T.Scene();
    const root = group(scene);
    const camera = new T.PerspectiveCamera(28, 1, .1, 90);
    const shadows = !lite && mode !== 'card';
    renderer.shadowMap.enabled = shadows;
    renderer.shadowMap.type = T.PCFShadowMap;
    const key = studio(scene, shadows);
    const limit = lite ? 768 : 1536;
    const art = mapped(mode === 'diorama' && photo ? photo : front, mode === 'machine' ? 768 : limit);
    const reverse = mode === 'card' && back ? mapped(back, limit) : null;
    const model = mode === 'machine' ? machine(root, art.map, onCapture)
        : mode === 'card' ? card(root, art.map, reverse?.map)
        : diorama(root, name, art.map);
    const control = controls(canvas, camera, model);
    const { input } = control;
    let previous, updated = -Infinity, disposed = false;
    control.on('webglcontextlost', event => {
        event.preventDefault();
        onError?.(new Error('Koneksi GPU terputus. Gunakan studio ringan.'));
    });
    function draw(t, { orbit = false, countdown = '', pointer = 0, reducedMotion = false } = {}) {
        if (disposed || !canvas.width || !canvas.height) return;
        const dt = previous == null || reducedMotion || t < previous ? 1 : clamp(t - previous, 0, .12);
        previous = t;
        const { width, height } = canvas;
        renderer.setViewport(0, 0, width, height);
        camera.aspect = width / height;
        const [w, h] = model.size;
        camera.position.z = Math.max(w / camera.aspect, h) / (2 * Math.tan(camera.fov * Math.PI / 360));
        camera.zoom = input.zoom;
        camera.updateProjectionMatrix();
        if (reducedMotion || Math.abs(t - updated) >= 1 / (lite ? 8 : 16)) {
            if (mode !== 'diorama' || !photo) art.copy(front);
            if (reverse) reverse.copy(back);
            updated = t;
        }
        const axis = reducedMotion ? 0 : input.x || pointer;
        const motion = orbit && !reducedMotion;
        const drift = motion ? Math.sin(t * 1.23) * (mode === 'diorama' ? .67 : .225) : 0;
        const pitch = mode === 'diorama' ? .159 : mode === 'machine' ? .067 : 0;
        const elevation = motion ? .067 * Math.cos(t * 1.12) : 0;
        const tilt = reducedMotion ? 0 : -.126 * input.y;
        root.rotation.y = T.MathUtils.damp(root.rotation.y, input.yaw + axis * .216 + drift, 9, dt);
        root.rotation.x = T.MathUtils.damp(root.rotation.x, input.pitch + tilt + pitch + elevation, 9, dt);
        key.position.x = -4 + axis * 2;
        model.update(reducedMotion ? 0 : t, dt, { countdown, orbit: motion, pointer: axis, reducedMotion });
        renderer.render(scene, camera);
    }
    return {
        draw,
        print() { model.print?.(); },
        flip() { model.flip?.(); },
        flash() { model.flash?.(); },
        updatePhoto(image) {
            if (mode !== 'diorama' || disposed) return;
            photo = image;
            art.copy(photo || front);
        },
        dispose() {
            if (disposed) return;
            disposed = true;
            control.dispose();
            release(scene, [art.map, reverse?.map]);
            // A following scene shares this context. In particular, the stars use
            // additive blending, which must never carry over to opaque surfaces.
            renderer.resetState();
            renderer.dispose();
        },
    };
}
