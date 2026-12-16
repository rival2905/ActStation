const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const window = {};
vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../public/assets/js/event-photobooth-frames.js'), 'utf8'), { window });
global.window = window;
const { frames, boxes, effects } = require('../resources/js/photobooth/templates/index.js');
const originals = window.ActStationBoothFrames.frames;
const additions = frames.filter((frame) => frame.collection === 'share');
const studio = frames.filter((frame) => frame.collection === 'studio');
const manifest = require('../resources/js/photobooth/templates/manifest.json');
assert.deepEqual(Object.fromEntries(frames.map(({ id, name }) => [id, name])), manifest,
    'The organizer template allowlist must match the renderer');
const cards = studio.filter((frame) => frame.card);
assert.equal(originals.length, 45);
assert.equal(originals.reduce((total, frame) => total + frame.layouts.length, 0), 92);
assert.equal(frames.length, 100);
assert.equal(studio.length, 55);
assert.equal(cards.length, 11);
assert.equal(new Set(cards.map((frame) => frame.pattern)).size, cards.length);
assert.equal(new Set(frames.map((frame) => frame.id)).size, frames.length);
assert.equal(frames[0].id, 'court-lime', 'Existing default and opening layout remain unchanged');
assert.equal(additions.length, 20);
assert.deepEqual([...new Set(additions.map((frame) => frame.composition))].sort(), ['cards', 'collage', 'cover', 'editorial']);
assert.ok(additions.every(({ layouts, caption }) => layouts.includes(3) && layouts.includes(4) && caption));
const categories = [
    'Korean Photobooth', 'Japanese Purikura', 'Y2K', 'Retro Film', 'Analog Camera', 'Polaroid',
    'Scrapbook', 'Minimalist', 'Luxury', 'Holographic', 'Chrome', 'Glass', 'Neon', 'Cyberpunk',
    'Pixel Art', 'Comic', 'Streetwear', 'Magazine', 'Graduation', 'Birthday', 'Wedding', 'Couple',
    'Best Friends', 'Family', 'School', 'Campus', 'Travel', 'Nusantara', 'Festival', 'Sports',
    'Esports', 'Championship', 'Victory', 'Supporter',
];
for (const category of categories) assert.ok(studio.some((frame) => frame.category === category), category);
for (const id of [
    'friendship-id', 'breaking-news', 'wanted-poster', 'memory-receipt', 'boarding-pass', 'music-player',
    'magazine-cover', 'friendship-report', 'memory-dump', 'before-after', 'starter-pack', 'character-card',
]) assert.ok(Object.keys(frames.find(frame => frame.id === id).fields).length > 0, id);
assert.equal(new Set(effects).size, 23);
let combinations = 0;
const counts = new Set();
for (const frame of frames) {
    const { id, width, height, layouts, ratio } = frame;
    const [w, h] = ratio.split(':').map(Number);
    assert.equal(width * h, height * w, id);
    assert.ok(frame.name && frame.category && frame.pattern && frame.thumbnail && frame.accent, id);
    assert.match(id, /^[a-z0-9-]+$/);
    assert.ok(effects.includes(frame.effect), id);
    assert.equal(layouts.length, new Set(layouts).size);
    for (const n of layouts) {
        counts.add(n);
        combinations++;
        const slots = boxes(frame, n);
        assert.equal(slots.length, n, id);
        for (const slot of slots) {
            assert.ok(slot.x >= 0 && slot.y >= 0 && slot.w >= 128 && slot.h >= 128, id);
            assert.ok(slot.x + slot.w <= width && slot.y + slot.h <= height, id);
        }
    }
}
assert.deepEqual([...counts].sort(), [1, 2, 3, 4, 5, 6]);
assert.equal(combinations, 154);
console.log(`ActStation Studio: ${frames.length} unique frames, ${combinations} layouts, ${cards.length} collectible designs, 21 materials.`);
