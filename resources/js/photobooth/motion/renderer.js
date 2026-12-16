import { sceneAt } from './timeline.js';

const clamp = n => Math.min(1, Math.max(0, n));
const ease = n => 1 - (1 - clamp(n)) ** 3;
const serif = ['dust', 'love', 'cap', 'issue', 'slow'];
const mono = ['cam', 'print', 'film'];
const tape = ['stamp', 'scribble', 'love', 'map'];

function rect(c, x, y, w, h, color) {
    c.fillStyle = color;
    c.fillRect(x, y, w, h);
}

function type(c, text, x, y, size, color, width, align = 'center', family = 'Arial, sans-serif') {
    c.fillStyle = color;
    c.textAlign = align;
    c.font = 'bold ' + size + 'px ' + family;
    c.fillText(text, x, y, width);
}

function picture(c, photo, x, y, w, h, pan = 0) {
    const ratio = Math.min(photo.width / w, photo.height / h);
    const sw = w * ratio, sh = h * ratio;
    c.drawImage(photo, (photo.width - sw) * (0.5 + pan), (photo.height - sh) * 0.5, sw, sh, x, y, w, h);
}

function rails(c, w, h, accent, t) {
    for (let y = (t * 110 % 60) - 60; y < h; y += 60) {
        rect(c, 10, y, 26, 33, accent);
        rect(c, w - 36, y, 26, 33, accent);
    }
}

function motif(c, w, h, score, t) {
    const { motif: key, accent, base } = score;
    c.save();
    switch (key) {
        case 'speed':
            c.transform(1, 0, -0.32, 1, 0, 0);
            for (let i = 0; i < 4; i++) rect(c, ((t * 360 + i * 55) % (w + 700)), 0, 30, h, accent);
            break;
        case 'film':
            rails(c, w, h, accent, t);
            break;
        case 'dust':
        case 'slow': {
            const x = w * (Math.sin(t * 0.7) * 0.5 + 0.5);
            const leak = c.createRadialGradient(x, 0, 0, x, 0, 850);
            leak.addColorStop(0, '#ff9c4988');
            leak.addColorStop(1, '#ff9c4900');
            rect(c, 0, 0, w, h, leak);
            if (key === 'dust') {
                for (let i = 1; i < 420; i++) {
                    rect(c, (i * 717 + 5 * t) % w, (i * 211 + 18 * t) % h, i % 8, i % 4, '#fffa');
                }
            }
            break;
        }
        case 'news':
            rect(c, 0, h * 0.87, w, 66, accent);
            for (let i = -1; i < 4; i++) type(c, 'HIBURAN   /   ACTSTATION   •', i * 560 - t * 190 % 560, h * 0.87 + 44, 34, base, 530, 'left');
            break;
        case 'pitch':
            c.strokeStyle = accent;
            c.lineWidth = 6;
            c.strokeRect(35, 35, w - 70, h - 70);
            c.beginPath();
            c.arc(w / 2, h / 2, 470 + 37 * Math.sin(3 * t), 0, 2 * Math.PI);
            c.stroke();
            rect(c, 0, h / 2, w, 6, accent);
            break;
        case 'map':
        case 'scribble':
            c.lineWidth = 9;
            c.setLineDash(key === 'map' ? [30, 20] : []);
            c.lineDashOffset = -t * 80;
            c.strokeStyle = accent;
            c.beginPath();
            c.moveTo(-60, h * 0.35);
            c.bezierCurveTo(w * 0.65, h * (1.6 + 0.25 * Math.sin(t)), w * 0.25, -h * 0.35, w + 60, h * 0.6);
            c.stroke();
            break;
        case 'foil': {
            const x = (t * 550 % (w + 900)) - 900;
            const sheen = c.createLinearGradient(x, 0, x + 700, 180);
            ['#8cf7fe00', '#8cf7fe55', '#ffb8e366', '#ffffef88', '#8cf7fe00'].forEach((color, i) => sheen.addColorStop(i / 4, color));
            rect(c, 0, 0, w, h, sheen);
            break;
        }
        case 'stamp':
        case 'love':
        case 'cap':
        case 'confetti':
            for (let i = 1; i < 35; i++) {
                c.save();
                c.translate(i * 347 % w, ((i * 317 + t * 144) % (h + 150)) - 75);
                c.rotate(0.75 * Math.sin(i + t * 2));
                const color = i % 2 ? accent : '#fff';
                if (key === 'cap') {
                    c.rotate(Math.PI / 4);
                    rect(c, -19, -19, 38, 38, color);
                    rect(c, 15, 15, 3, 45, color);
                } else if (key === 'confetti') {
                    rect(c, -13, -25, 26 * Math.cos(t * 4 + i), 50, color);
                } else type(c, key === 'love' ? '♥' : '✦', 0, 0, 30 + i % 17, color, 60);
                c.restore();
            }
            break;
        case 'cam':
            c.strokeStyle = accent;
            c.lineWidth = 7;
            c.strokeRect(w / 2 - 70, h / 2 - 70, 140, 140);
            if (t % 1 < 0.7) type(c, '● REC', w - 90, h * 0.18, 42, '#ff928b', 200, 'right', 'monospace');
            break;
        case 'print':
            rect(c, 0, (t * 440) % h, w, 12, accent);
            break;
        case 'issue':
            for (let i = 0; i < 40; i++) rect(c, w - 293 + i * 5, h * 0.86, 1 + (i * 7) % 4, 57, accent);
            break;
    }
    c.restore();
}

function transition(c, w, h, key, progress, accent) {
    if (progress >= 1) return;
    if (key === 'Kilau') {
        c.globalAlpha = (1 - progress) * 0.68;
        rect(c, 0, 0, w, h, '#fff');
        return;
    }
    if (key === 'Pudar') {
        c.globalAlpha = 1 - progress;
        rect(c, 0, 0, w, h, '#101623');
        return;
    }
    if (key === 'Iris') {
        c.beginPath();
        c.rect(0, 0, w, h);
        c.arc(w / 2, h / 2, Math.hypot(w, h) * progress / 2, 0, Math.PI * 2);
        c.fillStyle = accent;
        c.fill('evenodd');
    } else if (key === 'Geser') {
        c.transform(1, 0, -0.25, 1, (w + h / 4) * progress, 0);
        rect(c, 0, 0, w + h / 4, h, accent);
    } else {
        rect(c, 0, 0, w, h * (1 - progress) / 2, accent);
        rect(c, 0, h, w, -h * (1 - progress) / 2, accent);
    }
}

function montage(c, photos, w, h, p, movement) {
    const cols = Math.min(photos.length, w > h || photos.length > 4 && w === h ? 3 : 2);
    const rows = Math.ceil(photos.length / cols);
    const tw = w * 0.84 / cols, th = h * 0.69 / rows;
    photos.forEach((photo, i) => {
        const row = Math.floor(i / cols);
        const count = Math.min(cols, photos.length - row * cols);
        const fall = movement * (1 - ease((p - i * 0.066) * 2.1));
        c.save();
        c.translate(w / 2 + (i % cols - (count - 1) / 2) * tw, h / 2 + (row - (rows - 1) / 2) * th + fall * h);
        c.rotate((i % 2 ? -1 : 1) * (0.038 + 0.21 * fall));
        rect(c, -tw / 2, -th / 2, tw, th, '#faf9f5');
        picture(c, photo, -tw / 2 + 14, -th / 2 + 14, tw - 28, th - 48);
        c.restore();
    });
}

// Preview, GIF and recorder draw the same score in logical pixels on the short axis.
export function paintReel(canvas, api, options, seconds) {
    const { score, cuts, movement, photos, title } = options;
    const { motif: key, base, accent } = score;
    const { index, progress: p } = sceneAt(cuts, seconds);
    const t = seconds * movement;
    const c = canvas.getContext('2d');
    const unit = Math.min(canvas.width, canvas.height) / 1080;
    const w = canvas.width / unit, h = canvas.height / unit;
    const family = serif.includes(key) ? 'Georgia, serif' : mono.includes(key) ? 'monospace' : 'Arial, sans-serif';
    const entering = (1 - ease(p * 2.5)) * movement;
    const photo = photos[Math.max(0, index - 1) % photos.length];
    c.save();
    try {
        c.scale(unit, unit);
        rect(c, 0, 0, w, h, base);
        if (key === 'orbit') {
            const design = api.getDesign(seconds, true);
            const fit = Math.min(w / design.width, h / design.height);
            c.drawImage(design, (w - design.width * fit) / 2, (h - design.height * fit) / 2, design.width * fit, design.height * fit);
            return;
        }
        if (index === 0) {
            c.globalAlpha = 0.3;
            picture(c, photo, 0, 0, w, h, movement * (p - 0.5) * 0.28);
            c.globalAlpha = 0.5;
            motif(c, w, h, score, t);
            c.globalAlpha = 1;
            rect(c, 70, h * 0.35, 170 + 220 * p * movement, 12, accent);
            type(c, score.title, 65 - entering * 120, h * 0.53, 172, accent, w - 130, 'left', family);
            type(c, title, 70, h * 0.61 + entering * 90, 55, accent, w - 140, 'left', family);
        } else if (index <= 3) {
            const paper = tape.includes(key);
            if (!['news', 'foil', 'dust', 'cam', 'slow'].includes(key)) motif(c, w, h, score, t);
            const pw = w * (paper ? 0.74 : 0.86), ph = h * (paper ? 0.61 : 0.69);
            c.save();
            c.translate(w / 2, h / 2 + (key === 'film' ? -1 : 1) * entering * h * 0.35);
            if (paper) {
                c.rotate(0.057 * (index % 2 ? -1 : 1) + entering * 0.17);
                rect(c, -pw / 2 - 24, -ph / 2 - 24, pw + 48, ph + 114, '#fffef6');
                type(c, title, 0, ph / 2 + 57, 35, '#242237', pw - 40, 'center', family);
                rect(c, -98, -ph / 2 - 49, 196, 60, '#fbdf8fda');
            }
            const zoom = 1 + movement * (key === 'slow' ? 0.025 : 0.075) * p;
            c.beginPath();
            c.rect(-pw / 2, -ph / 2, pw, ph);
            c.clip();
            c.scale(zoom, zoom);
            picture(c, photo, -pw / 2, -ph / 2, pw, ph, movement * (p - 0.5) * (index % 2 ? 0.35 : -0.35));
            c.restore();
            if (['news', 'foil', 'dust', 'cam', 'slow'].includes(key)) motif(c, w, h, score, t);
            rect(c, 70, h * 0.77, 142, 80, base);
            type(c, '0' + index, 141, h * 0.77 + 60, 62, accent, 136, 'center', family);
        } else if (index === 4) {
            motif(c, w, h, score, t);
            montage(c, photos, w, h, p, movement);
        } else {
            const design = api.getDesign(seconds, true);
            const fit = Math.min(0.9 * w / design.width, 0.8 * h / design.height);
            const dw = design.width * fit, dh = design.height * fit;
            const slot = (h - dh) / 2;
            if (key !== 'foil') motif(c, w, h, score, t);
            c.save();
            c.translate(w / 2, slot);
            if (key === 'print' || key === 'film') {
                rect(c, -dw / 2 - 26, -18, dw + 52, 23, accent);
                c.beginPath();
                c.rect(-dw / 2, 0, dw, dh);
                c.clip();
                c.translate(0, -dh * (1 - ease(p * 1.4)) * movement);
            } else {
                c.rotate(-0.08 * entering);
                c.scale(1 - 0.83 * entering, 1 - 0.12 * entering);
            }
            c.drawImage(design, -dw / 2, 0, dw, dh);
            c.restore();
            if (key === 'foil') motif(c, w, h, score, t);
        }
        type(c, key === 'news' ? 'HIBURAN' : 'ACTSTATION', 70, 74, 31, accent, w * 0.32, 'left', 'monospace');
        type(c, index === 0 ? '01 / 06' : score.title, w - 70, 74, 32, accent, w * 0.49, 'right', family);
        type(c, index === 0 ? score.name.toUpperCase() : title, 70, h - 45, 32, accent, w - 140, 'left', family);
        rect(c, 0, h - 10, w * seconds / cuts[6], 10, options.accent);
        if (index > 0 && movement > 0) transition(c, w, h, options.transition, ease(p * 3.7 / movement), accent);
    } finally {
        c.restore();
    }
}
