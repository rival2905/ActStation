import * as T from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';

export const tau = 2 * Math.PI;
export const clamp = T.MathUtils.clamp;
export const navy = 0x11172a;
export const lime = 0xc5ff30;
export const gold = 0xffbf58;
export const ice = 0xb8faff;
export const silver = 0xc4cedc;
export const black = 0x090c15;
export const steel = 0x374155;

export function paint(color, metalness = .08, roughness = .43) {
    return new T.MeshStandardMaterial({ color, metalness, roughness });
}

export function flat(color, config = {}) {
    return new T.MeshBasicMaterial({ color, ...config });
}

export function add(parent, item, x, y, z) {
    item.position.set(x, y, z);
    parent.add(item);
    return item;
}

export function group(parent, x = 0, y = 0, z = 0) {
    return add(parent, new T.Group(), x, y, z);
}

export function mesh(parent, geometry, material, x, y, z) {
    const object = new T.Mesh(geometry, material.isMaterial ? material : paint(material));
    object.castShadow = object.receiveShadow = !!object.material.isMeshStandardMaterial && !object.material.transparent;
    return add(parent, object, x, y, z);
}

export function box(parent, mat, x, y, z, w, h, d, r = 0) {
    return mesh(parent, r ? new RoundedBoxGeometry(w, h, d, 3, r) : new T.BoxGeometry(w, h, d), mat, x, y, z);
}

export function plane(parent, mat, x, y, z, w, h) {
    return mesh(parent, new T.PlaneGeometry(w, h), mat, x, y, z);
}

export function cylinder(parent, mat, x, y, z, radius, height, bottom = radius, sides = 48) {
    return mesh(parent, new T.CylinderGeometry(radius, bottom, height, sides), mat, x, y, z);
}

export function disc(parent, mat, x, y, z, radius, height) {
    const item = cylinder(parent, mat, x, y, z, radius, height);
    item.rotation.x = Math.PI / 2;
    return item;
}

export function sphere(parent, mat, x, y, z, radius) {
    return mesh(parent, new T.SphereGeometry(radius, 32, 20), mat, x, y, z);
}

export function hoop(parent, mat, x, y, z, radius, thickness) {
    return mesh(parent, new T.TorusGeometry(radius, thickness, 10, 64), mat, x, y, z);
}

export function pipe(parent, mat, points, radius) {
    const spline = new T.CatmullRomCurve3(points.map(xyz => new T.Vector3(...xyz)));
    return mesh(parent, new T.TubeGeometry(spline, points.length * 8, radius, 10), mat, 0, 0, 0);
}

export function surface(width, height, draw) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    draw(canvas.getContext('2d'), width, height);
    const texture = new T.CanvasTexture(canvas);
    texture.colorSpace = T.SRGBColorSpace;
    return texture;
}

export function label(parent, text, x, y, z, width, color = '#f1f5ff', height = .16) {
    const map = surface(768, 128, (ctx, w, h) => {
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = color;
        ctx.font = '900 104px Arial, sans-serif';
        ctx.fillText(text, w / 2, h / 2, w - 8);
    });
    return plane(parent, flat(0xffffff, { map, transparent: true, depthWrite: false }), x, y, z, width, height);
}

export function glow(parent, color, x, y, z, size, strength = .75) {
    const map = surface(128, 128, ctx => {
        const gradient = ctx.createRadialGradient(64, 64, 0, 64, 64, 64);
        gradient.addColorStop(0, '#fff');
        gradient.addColorStop(.25, '#ffffff70');
        gradient.addColorStop(1, '#ffffff00');
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, 128, 128);
    });
    const sprite = new T.Sprite(new T.SpriteMaterial({
        color, map, opacity: strength, blending: T.AdditiveBlending, transparent: true, depthWrite: false,
    }));
    sprite.scale.set(size, size, 1);
    return add(parent, sprite, x, y, z);
}

// Grounding shadow used even when adaptive quality disables GPU shadow maps.
export function shade(parent, x, y, z, width, depth) {
    const map = surface(128, 128, ctx => {
        const gradient = ctx.createRadialGradient(64, 64, 0, 64, 64, 64);
        gradient.addColorStop(0, '#02030add');
        gradient.addColorStop(.45, '#02030a99');
        gradient.addColorStop(1, '#02030a00');
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, 128, 128);
    });
    plane(parent, flat(0xffffff, { map, transparent: true, depthWrite: false }), x, y, z, width, depth)
        .rotation.x = -Math.PI / 2;
}

export function sparkles(parent, count, radius, color, size = .06) {
    const positions = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
        const angle = i * 2.39996;
        const distance = radius * (.48 + .51 * Math.abs(Math.sin(i * 15.8)));
        positions.set([Math.cos(angle) * distance, Math.sin(i * 36.08) * radius, Math.sin(angle) * distance], i * 3);
    }
    const geometry = new T.BufferGeometry();
    geometry.setAttribute('position', new T.BufferAttribute(positions, 3));
    const map = surface(64, 64, ctx => {
        ctx.fillStyle = 'white';
        ctx.beginPath();
        ctx.moveTo(32, 0);
        for (const xy of [[37, 26], [64, 32], [37, 38], [32, 64], [27, 38], [0, 32], [27, 26]]) ctx.lineTo(...xy);
        ctx.fill();
    });
    return add(parent, new T.Points(geometry, new T.PointsMaterial({
        color, map, size, transparent: true, blending: T.AdditiveBlending, depthWrite: false,
    })), 0, 0, 0);
}
