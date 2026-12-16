import * as T from 'three';
import {
    tau, clamp, navy, lime, silver, black, ice, steel, flat, paint, mesh, group, box, disc, cylinder, sphere,
    plane, hoop, pipe, surface, label, glow, shade,
} from './shapes.js';

function optics(body, chrome, rubber, green) {
    const barrel = group(body, -.27, .39, .94);
    disc(barrel, rubber, 0, 0, 0, 1.075, .14);
    disc(barrel, chrome, 0, 0, .1, 1.035, .14);
    const lens = group(barrel);
    disc(lens, paint(steel, .83, .24), 0, 0, .29, 1, .32);
    disc(lens, rubber, 0, 0, .48, .943, .15);
    for (const z of [.23, .32, .405]) hoop(lens, rubber, 0, 0, z, .995, .022);
    hoop(lens, green, 0, 0, .545, .912, .021);
    hoop(lens, chrome, 0, 0, .55, .657, .023);
    const map = surface(640, 640, ctx => {
        ctx.translate(320, 320);
        ctx.fillStyle = '#ecf6ff';
        ctx.textAlign = 'center';
        ctx.font = 'bold 24px monospace';
        const legend = 'ACTSTATION    •    STUDIO LENS    •    35 MM     1 : 1.8    •    AS / 01    •    ';
        for (const c of legend) {
            ctx.fillText(c, 0, -235);
            ctx.rotate(tau / legend.length);
        }
    });
    plane(lens, flat(0xffffff, { map, transparent: true }), 0, 0, .558, 1.92, 1.92);
    for (let i = 0; i < 4; i++) hoop(lens, rubber, 0, 0, .56 + i * .018, .6 - i * .052, .033);
    const glass = sphere(lens, paint(0x122058, .66, .12), 0, 0, .566, .575);
    glass.scale.z = .25;
    disc(lens, paint(0x030519, .65, .14), 0, 0, .697, .335, .027);
    hoop(lens, paint(0x23b7c5, .6, .2), 0, 0, .696, .37, .009);
    sphere(lens, paint(0x0b1021, .52, .15), 0, 0, .716, .23).scale.z = .22;
    sphere(lens, flat(ice), -.112, .15, .764, .07).scale.set(1.5, .65, .12);
    glow(lens, 0x36ddff, -.2, .13, .8, .6, .35);
    sphere(lens, flat(0x9886ff), .2, -.2, .718, .034);
    return lens;
}

function chassis(body, chrome, rubber, green) {
    box(body, rubber, 0, -.025, -.13, 4.19, 3.65, 1.87, .345);
    box(body, chrome, 0, 0, .36, 4.24, 3.7, 1.15, .33);
    box(body, paint(0xe9eee7, .24, .26), 0, .447, .57, 4.19, 2.79, .85, .295);
    box(body, paint(navy, .4, .36), 0, -1.246, .56, 4.15, 1.16, .92, .237);
    for (const side of [-1, 1]) {
        for (const z of [-.56, .49]) cylinder(body, rubber, side * 1.45, -1.89, z, .31, .15);
        disc(body, chrome, side * 1.79, -1.266, 1.025, .083, .038);
        box(body, rubber, side * 1.79, -1.266, 1.046, .09, .019, .01).rotation.z = .75 * side;
        for (let i = 0; i < 5; i++) box(body, rubber, side * 2.125, -.31 + i * .179, .297, .014, .071, .61);
    }
    cylinder(body, rubber, 1.35, 1.88, .2, .456, .153);
    cylinder(body, chrome, 1.35, 2, .2, .411, .158);
    cylinder(body, green, 1.35, 2.09, .2, .346, .039);
    box(body, rubber, 1.35, 2.112, .398, .057, .007, .2);
    for (let i = 0; i < 3; i++) {
        box(body, i === 1 ? green : rubber, -1.784 + i * .14, -.377, 1.001, .095, .326, .02)
            .rotation.z = -.343;
    }
    // Flexible carrying strap, with its own ferrule and retaining clip.
    const clip = cylinder(body, chrome, -2.16, .81, -.19, .155, .34);
    clip.rotation.z = Math.PI / 2;
    pipe(body, paint(0x94ba23), [[-2.3,.81,-.19],[-2.61,.6,-.1],[-2.81,-.72,.22],[-2.45,-1.4,.42],[-2.29,-.1,.14],[-2.3,.81,-.19]], .065);
    box(body, rubber, -2.4, .469, .013, .297, .344, .329, .05).rotation.z = -.157;
    box(body, rubber, -1.481, 1.22, .997, .942, .58, .142, .066);
    box(body, flat(0xe8efff), -1.481, 1.22, 1.068, .776, .412, .02);
    for (let i = 0; i < 7; i++) box(body, flat(0xbfc6cd), -1.8 + i * .105, 1.22, 1.082, .033, .386, .011);
    box(body, rubber, 1.33, .66, 1, 1.12, 1.141, .15, .07);
    label(body, 'ActStation', .948, 1.525, 1.005, 1.648, '#121824', .354);
    label(body, 'INSTANT  /  01', -1.61, .585, 1.002, .734, '#121824', .124);
    box(body, chrome, 0, -1.267, 1.027, 3.132, .371, .064, .031);
    box(body, flat(black), 0, -1.267, 1.067, 3.012, .256, .034, .012);
    box(body, green, 0, -1.163, 1.085, 2.666, .019, .012);
    label(body, 'P H O T O    •    O U T', 0, -1.575, 1.025, 1.314, '#c3cede', .144);
}

function controls(body, chrome, rubber, green) {
    const shutter = group(body, 1.337, -.432, 1.025);
    disc(shutter, rubber, 0, 0, 0, .436, .19);
    hoop(shutter, chrome, 0, 0, .109, .38, .036);
    const button = disc(shutter, green, 0, 0, .149, .33, .148);
    // Raised target embossed on the shutter.
    hoop(button, rubber, 0, .076, 0, .14, .019).rotation.x = Math.PI / 2;
    cylinder(button, rubber, 0, .076, 0, .06, .014);
    const flash = glow(body, 0xfffafa, -1.481, 1.22, 1.191, 10, 0);
    const led = disc(body, flat(lime), 1.791, 1.48, .999, .049, .021);
    const bloom = glow(body, lime, 1.791, 1.48, 1.061, .375);
    const map = surface(256, 256, () => {});
    plane(body, flat(0xffffff, { map }), 1.33, .66, 1.08, .943, .965);
    let last;
    return {
        button,
        update(text, pulse, light, press) {
            flash.material.opacity = light;
            bloom.material.opacity = text ? 1 : pulse;
            led.material.color.setHex(text ? 0xff4931 : lime);
            button.position.z = .149 - press * .087;
            if (text === last) return;
            last = text;
            const ctx = map.image.getContext('2d');
            ctx.fillStyle = '#0d1523';
            ctx.fillRect(0, 0, 256, 256);
            ctx.fillStyle = '#bcff2b';
            ctx.textAlign = 'center';
            ctx.font = 'bold 28px monospace';
            ctx.fillText(text ? 'S M I L E' : 'S T U D I O', 128, 48);
            ctx.font = text ? 'bold 136px monospace' : 'bold 60px monospace';
            ctx.fillText(text || 'READY', 128, text ? 187 : 153, 210);
            for (let i = 0; i < 20; i++) ctx.fillRect(21 + i * 11, 212, 7, 17);
            map.needsUpdate = true;
        },
    };
}

export function machine(root, front, capture) {
    const body = group(root);
    const chrome = paint(silver, .79, .219);
    const rubber = paint(black, .12, .475);
    const green = paint(lime, .23, .257);
    chassis(body, chrome, rubber, green);
    const lens = optics(body, chrome, rubber, green);
    const panel = controls(body, chrome, rubber, green);
    shade(body, 0, -1.982, -.38, 6.9, 3.17);

    const geometry = new T.PlaneGeometry(1, 1, 1, 40);
    const { position, uv } = geometry.attributes;
    const paper = mesh(root, geometry, flat(0xffffff, { map: front, side: T.DoubleSide }), 0, 0, 0);
    paper.frustumCulled = false;
    paper.visible = false;
    let start = -Infinity, flash = -Infinity, press = -Infinity, now = 0;
    let pull = 0, focus = 0, selected = false, dragged = false, zoom = 1, twist = 0, tilt = 0;
    let lastShape = '';
    function print() {
        start = now;
        selected = false;
        pull = focus = tilt = twist = 0;
        zoom = 1;
    }
    function feed(t, dt, still) {
        const progress = still ? 1 : clamp((t - start) / 2, 0, 1);
        // The leading edge shows the bottom of the photo first, like a real reverse-feed printer.
        const shown = clamp(progress + .009 * Math.sin(12 * Math.PI * progress) + pull, 0, 1);
        const ratio = front.userData.ratio;
        const h = Math.min(2.18, 2.4 / ratio);
        const w = h * ratio;
        const shift = .5 * h * shown;
        focus = T.MathUtils.damp(focus, Number(selected), 8, dt);
        body.position.set(0, shift + focus * .15, -shift - focus * 3);
        body.rotation.y = -.173 * (1 - shown);
        paper.visible = shown > 0;
        const key = [shown, ratio, focus].join('/');
        if (lastShape !== key) {
            for (let i = 0; i < position.count; i++) {
                const v = Math.floor(i / 2) / 40;
                const distance = v * shown * h;
                const curl = (.257 * (1 - Math.exp(-distance * 5)) + .081 * distance * distance) * (1 - focus);
                position.setXYZ(i, (i % 2 - .5) * w, shift - distance, curl);
                uv.setY(i, shown * (1 - v));
            }
            uv.needsUpdate = position.needsUpdate = true;
            geometry.computeBoundingSphere();
            lastShape = key;
        }
        paper.position.set(0, (-1.264 - pull * .395) * (1 - focus), 1.128 - shift + focus * 2);
        paper.rotation.set(tilt * focus, twist * focus, Math.sin(t * 4) * .019 * (1 - progress));
        paper.scale.setScalar(T.MathUtils.lerp(1, zoom * 3.36 / Math.max(w, h), focus));
    }
    return {
        size: [5.87, 6.03],
        targets: [paper, panel.button],
        down(hit) {
            dragged = false;
            if (hit === panel.button) {
                press = now;
                capture?.();
            }
        },
        move(hit, dx, dy) {
            if (hit !== paper) return false;
            dragged = true;
            if (selected) {
                twist = clamp(twist + dx * 4, -1.24, 1.24);
                tilt = clamp(tilt + dy * 4, -.81, .81);
            } else pull = clamp(pull + dy * 3.6, 0, 1);
            return true;
        },
        up(hit) {
            if (hit !== paper) return;
            if (!dragged) selected = !selected;
            else if (pull > .12) selected = true;
            pull = selected ? 1 : 0;
        },
        zoom(factor) {
            if (!selected) return false;
            zoom = clamp(zoom * factor, .58, 2);
            return true;
        },
        flash() { flash = now; },
        print,
        update(t, dt, { countdown, reducedMotion }) {
            if (t < now) {
                if (Number.isFinite(start)) start = t;
                flash = press = -Infinity;
            }
            now = t;
            const trigger = clamp(1 - Math.abs((t - press) * 6 - 1), 0, 1);
            const light = reducedMotion ? 0 : clamp(1 - (t - flash) * 4.7, 0, 1);
            panel.update(String(countdown || ''), .57 + .39 * Math.sin(t * 3), light, trigger);
            lens.position.z = countdown ? .119 + .062 * Math.sin(t * 8) : .011 * Math.sin(t * 2);
            lens.rotation.z = countdown ? .14 * Math.sin(t * 3) : 0;
            if (Number.isFinite(start)) feed(t, dt, reducedMotion);
            else body.rotation.y = -.213;
        },
    };
}
