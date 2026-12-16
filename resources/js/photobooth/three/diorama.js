import * as T from 'three';
import {
    tau, navy, lime, gold, ice, silver, black, steel, flat, paint, group, box, cylinder,
    sphere, plane, hoop, pipe, label, glow, shade, sparkles, disc,
} from './shapes.js';

function stadium(root) {
    const field = paint(0x208362);
    cylinder(root, field, 0, -1.415, 0, 2.36, .16);
    hoop(root, flat(0xffffff), 0, -1.32, 0, .74, .021).rotation.x = Math.PI / 2;
    box(root, flat(0xffffff), 0, -1.321, 0, .037, .01, 4.56);
    for (let i = 0; i <= 10; i++) {
        const angle = (i - 5) * .287;
        const stand = group(root, Math.sin(angle) * 2.06, -1.149, -Math.cos(angle) * 2.06);
        stand.rotation.y = -angle;
        box(stand, i % 2 ? 0x736dfc : 0x5665b8, 0, .191, 0, .595, .826, .427, .038).rotation.x = -.487;
        box(stand, flat(lime), 0, .627, -.219, .643, .055, .16);
        box(stand, navy, 0, 0, .36, .532, .334, .102);
    }
    for (const side of [-1, 1]) {
        cylinder(root, steel, side * 1.874, .267, -.848, .06, 3);
        box(root, steel, side * 1.874, 1.705, -.848, 1.008, .621, .172, .065);
        box(root, flat(ice), side * 1.874, 1.705, -.754, .878, .44, .022);
        glow(root, ice, side * 1.874, 1.705, -.684, 1.862);
    }
    return { floor: -1.306 };
}

function podium(root) {
    const medal = paint(gold, .71, .213);
    hoop(root, medal, 0, .578, -.954, 1.623, .11);
    hoop(root, flat(0xffdc7c), 0, .578, -.961, 1.91, .021);
    for (const [x, h, color, place] of [[-1.471, .624, silver, '2'], [1.471, .368, 0xed835c, '3'], [0, 1, medal, '1']]) {
        box(root, color, x, -1.487 + h / 2, .073, 1.418, h, 1.863, .071);
        label(root, place, x, -1.478 + h / 2, 1.01, .741, '#101629', h * .81);
    }
    return { floor: -.482, height: 2.465 };
}

function toy(root) {
    box(root, 0xc34524, 0, .444, -1.02, 3.69, 4.232, .314, .111);
    for (const side of [-1, 1]) box(root, 0xff6a38, side * 1.758, .532, 0, .179, 4.043, 2.356, .074);
    box(root, 0xff7137, 0, 2.362, 0, 3.694, .537, 2.356, .092);
    box(root, 0xf8eed7, 0, -1.076, 0, 3.694, .849, 2.356, .084);
    label(root, 'STUDIO   /   FIG. 01', 0, 2.357, 1.186, 3.132, '#241927', .456);
    label(root, 'COLLECTIBLE', 0, -1.079, 1.19, 2.835, '#21131c', .584);
    const window = paint(ice, .66, .122);
    Object.assign(window, { transparent: true, opacity: .102, depthWrite: false });
    plane(root, window, 0, .671, 1.1, 3.421, 3.06);
    return { floor: -.631, height: 2.564 };
}

function globe(root) {
    const glass = paint(ice, .85, .135);
    Object.assign(glass, { transparent: true, opacity: .177, depthWrite: false });
    sphere(root, glass, 0, .289, 0, 2.329);
    cylinder(root, paint(silver, .74, .271), 0, -1.141, 0, 1.888, .682, 2.054);
    sphere(root, 0xffffff, 0, -.807, 0, 1.979).scale.y = .131;
    for (const side of [-1, 1]) {
        for (let i = 0; i < 3; i++) {
            cylinder(root, i === 2 ? 0xffffff : 0x217285, side * 1.281, -.577 + i * .361, -.246, .016, .879, .55 - i * .061, 8);
        }
    }
    const snow = sparkles(root, 168, 1.819, 0xffffff, .083);
    return {
        floor: -.56, height: 2.403,
        animate(t) {
            snow.rotation.y = t * .387;
            snow.position.y = .43 + Math.sin(t) * .3;
        },
    };
}

function island(root) {
    cylinder(root, 0x7657af, 0, -1.567, 0, 2.173, 1.854, .381, 9);
    cylinder(root, 0x7de497, 0, -.626, 0, 2.195, .404, 2.039, 9);
    for (const side of [-1, 1]) {
        cylinder(root, 0xa86648, side * 1.509, .014, -.421, .092, .98);
        sphere(root, 0x269b81, side * 1.509, .66, -.421, .505).scale.y = 1.457;
        for (let i = 0; i < 3; i++) sphere(root, 0xfcf4ff, side * (1.6 + .373 * i), 1.846 - side * .356, -1, i === 1 ? .47 : .326);
    }
    const moon = sphere(root, flat(0xffc364), .318, 1.541, -1.657, .816);
    glow(root, 0xffaa6b, .318, 1.541, -1.638, 4.643);
    return { floor: -.412, height: 2.364, animate(t) { moon.position.y = 1.541 + Math.sin(t) * .206; } };
}

function arcade(root) {
    box(root, 0x4c2da0, 0, .412, -.418, 3.551, 4.006, 1.505, .151);
    box(root, black, 0, .69, .304, 3.183, 2.533, .341, .158);
    box(root, 0xff5988, 0, 2.162, .246, 3.563, .623, .76, .094);
    label(root, 'P L A Y    !', 0, 2.174, .644, 2.873, '#fff1bb', .477);
    box(root, 0x7451f7, 0, -1.004, .511, 3.548, .818, 1.439, .084);
    label(root, 'INSERT  COIN', 0, -1.007, 1.241, 1.906, '#ffdd4e', .316);
    cylinder(root, silver, -1, -.391, .945, .047, .546);
    sphere(root, 0xff3244, -1, -.152, .945, .17);
    for (const i of [0, 1, 2]) cylinder(root, [lime, gold, 0xf13378][i], .42 + i * .418, -.572, .94, .165, .115);
    return { floor: -.505, height: 2.265, z: .492 };
}

function concert(root) {
    for (const side of [-1, 1]) {
        box(root, black, side * 1.818, -.29, -.37, 1.014, 2.392, .875, .082);
        for (const y of [-.82, .184]) {
            disc(root, steel, side * 1.818, y, .088, .396, .106);
            hoop(root, flat(0xef63fa), side * 1.818, y, .141, .358, .026);
            sphere(root, black, side * 1.818, y, .093, .228);
        }
        cylinder(root, steel, side * 1.953, .389, -.873, .06, 3.941);
    }
    box(root, silver, 0, 2.352, -.879, 4.279, .102, .127);
    const lamps = [];
    for (let i = -2; i <= 2; i++) {
        const color = i % 2 ? 0xff35be : 0x33e7ff;
        cylinder(root, black, i * .856, 2.117, -.874, .134, .39, .234);
        lamps.push(glow(root, color, i * .856, 1.916, -.828, 1.846));
    }
    return { floor: -1.462, animate(t) { lamps.forEach((lamp, i) => lamp.material.opacity = .69 + .3 * Math.cos(i + t * 4)); } };
}

function trophies(root) {
    box(root, 0x32213a, 0, .377, -1.517, 4.216, 3.771, .279, .127);
    label(root, 'HALL   OF   FAME', 0, 1.793, -1.36, 3.628, '#ffd193', .446);
    const metal = paint(gold, .75, .193);
    for (const side of [-1, 1]) {
        const stand = group(root, side * 1.596, -1.48, -.111);
        cylinder(stand, 0x302236, 0, .469, 0, .45, .94, .528);
        cylinder(stand, metal, 0, .99, 0, .46, .115);
        cylinder(stand, metal, 0, 1.316, 0, .071, .596, .104);
        cylinder(stand, metal, 0, 1.878, 0, .412, .726, .108);
        for (const sign of [-1, 1]) pipe(stand, metal, [[sign * .322,2.081,0],[sign * .561,2.064,0],[sign * .48,1.793,0],[sign * .166,1.645,0]], .037);
        glow(stand, gold, 0, 2.329, -.415, 2.167, .43);
    }
    return { floor: -1.461 };
}

function city(root) {
    for (let i = -3; i <= 3; i++) {
        const height = 1.727 + Math.sin(i * 4.57) * .642 + Math.abs(i) * .294;
        const building = group(root, i * .653, -1.504, -1.065 + i * i * .118);
        box(building, i % 2 ? 0x244689 : 0x5736a8, 0, height / 2, 0, .62, height, .736);
        box(building, flat(i % 2 ? ice : 0xff84dc), 0, height, 0, .652, .074, .767);
        for (let j = .276; j < height - .18; j += .317) box(building, flat(j > 1.6 ? 0xffde81 : ice), 0, j, .37, .442, .088, .012);
    }
    box(root, black, 0, -1.475, 1.284, 3.643, .069, .741);
    for (let i = -3; i <= 3; i++) box(root, flat(0xffffff), i * .509, -1.435, 1.278, .258, .029, .065);
    return { floor: -1.471, z: .228 };
}

function gallery(root, photo) {
    const mobile = group(root);
    for (const i of [-2, -1, 1, 2]) {
        const frame = group(mobile, Math.sign(i) * (1.48 + .281 * Math.abs(i)), Math.abs(i) * 1.677 - 2.091, -.528);
        box(frame, 0xfff9e9, 0, 0, 0, 1.173, 1.384, .075, .027);
        const picture = plane(frame, flat(0xffffff, { map: photo, transparent: true }), 0, .092, .04, 1, 1);
        frame.userData.picture = picture;
        frame.rotation.z = i * .187;
        frame.rotation.y = i * -.247;
    }
    return {
        floor: -1.395,
        animate(t) {
            mobile.position.y = Math.cos(t * 1.315) * .219;
            const ratio = photo.userData.ratio;
            for (const item of mobile.children) {
                item.userData.picture.scale.set(Math.min(1, ratio), Math.min(1, 1 / ratio), 1);
            }
        },
    };
}

const sets = {
    'Miniature Stadium': stadium,
    'Champion Podium': podium,
    'Collectible Toy Box': toy,
    'Snow Globe': globe,
    'Floating Island': island,
    'Arcade Machine': arcade,
    'Music Stage': concert,
    'Trophy Room': trophies,
    'Mini City': city,
    'Floating Polaroid Gallery': gallery,
};
export const scenes = Object.keys(sets);

export function diorama(root, name, photo) {
    const build = Object.hasOwn(sets, name) ? sets[name] : stadium;
    if (build !== island) {
        cylinder(root, paint(steel, .55, .231), 0, -1.687, 0, 2.508, .374, 2.238);
        hoop(root, flat(build === trophies ? gold : ice), 0, -1.683, 0, 2.382, .037).rotation.x = tau / 4;
        shade(root, 0, -1.89, 0, 7, 6);
    }
    const { height = 2.986, floor, z = 0, animate } = build(root, photo);
    const actor = plane(root, flat(0xffffff, {
        map: photo, side: T.DoubleSide, transparent: true, alphaTest: .083,
    }), 0, 0, z, 1, 1);
    actor.castShadow = true;
    const stars = sparkles(root, 52, 2.405, build === trophies ? gold : ice, .084);
    shade(root, 0, floor + .009, z, 2.378, .882);
    return {
        size: [6.42, 6.72],
        update(t) {
            const ratio = photo.userData.ratio;
            const h = Math.min(height, 2.598 / ratio);
            actor.scale.set(h * ratio, h, 1);
            actor.position.y = floor + h * .5;
            stars.rotation.y = t * .157;
            stars.position.y = Math.sin(t) * .18;
            animate?.(t);
        },
    };
}
