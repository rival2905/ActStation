/* Original ActStation artwork. Local Canvas only; no images, fonts or network requests. */
(() => {
    'use strict';

    const W = 720;
    const H = 1800;
    const frames = [
        ['court-lime', 'Court Lime', 'Olahraga', '#142c28', '#d8ff75', '#f6ffe9', 'court'],
        ['track-day', 'Track Day', 'Olahraga', '#cf5039', '#ffd7a8', '#fff4df', 'track'],
        ['match-point', 'Match Point', 'Olahraga', '#123f66', '#77e9f0', '#f0fcff', 'net'],
        ['podium-club', 'Podium Club', 'Olahraga', '#f2c846', '#253f84', '#252b49', 'podium'],
        ['analog-night', 'Analog Night', 'Retro', '#27252b', '#f7ad62', '#fff0d4', 'film'],
        ['disco-grid', 'Disco Grid', 'Retro', '#36275f', '#f5a6dc', '#fff0fb', 'disco'],
        ['sunset-radio', 'Sunset Radio', 'Retro', '#f5c999', '#b84750', '#623348', 'sunset'],
        ['diner-check', 'Diner Check', 'Retro', '#faf1dc', '#d4484e', '#533f41', 'checker'],
        ['confetti-hour', 'Confetti Hour', 'Perayaan', '#fff1ce', '#e65783', '#46375d', 'confetti'],
        ['birthday-orbit', 'Birthday Orbit', 'Perayaan', '#5248a4', '#fbc674', '#fffae7', 'balloons'],
        ['merah-putih', 'Merah Putih', 'Perayaan', '#fdf4e7', '#cf2f42', '#7c2337', 'ribbon'],
        ['midnight-spark', 'Midnight Spark', 'Perayaan', '#17274a', '#ecc78b', '#fff4d9', 'fireworks'],
        ['ivory-atelier', 'Ivory Atelier', 'Elegan', '#f5f0e7', '#b49969', '#4b4941', 'atelier'],
        ['noir-gala', 'Noir Gala', 'Elegan', '#181b20', '#c8af79', '#faf0d5', 'deco'],
        ['rose-letter', 'Rose Letter', 'Elegan', '#f2dfdf', '#a05a71', '#633b51', 'letter'],
        ['pearl-wave', 'Pearl Wave', 'Elegan', '#e4edf3', '#7298a9', '#344b65', 'pearl'],
        ['botanical-day', 'Botanical Day', 'Alam', '#e8eedd', '#668561', '#344938', 'leaves'],
        ['ocean-postcard', 'Ocean Postcard', 'Alam', '#dcf4ef', '#218c96', '#194b69', 'waves'],
        ['terracotta-bloom', 'Terracotta Bloom', 'Alam', '#bd644c', '#efc4a0', '#fff3df', 'flowers'],
        ['alpine-air', 'Alpine Air', 'Alam', '#e6eef2', '#547478', '#2f4f5e', 'mountains'],
        ['cobalt-cutout', 'Cobalt Cutout', 'Pop', '#234fd1', '#dfff7f', '#ffffff', 'cutout'],
        ['candy-doodle', 'Candy Doodle', 'Pop', '#f9dfea', '#a55dc3', '#663863', 'doodles'],
        ['pixel-party', 'Pixel Party', 'Pop', '#262541', '#68ebc0', '#f4edff', 'pixels'],
        ['memphis-mix', 'Memphis Mix', 'Pop', '#f9db5e', '#ed6e80', '#233c69', 'memphis'],
        ['chrome-bubble', 'Chrome Bubble', 'Pop', '#e9e7fa', '#7976c5', '#403d72', 'bubbles']
    ].map(([id, name, category, background, accent, ink, pattern]) => ({
        id, name, category, background, accent, ink, pattern,
        layouts: pattern === 'film' || pattern === 'pixels' ? [3, 4, 5] : [3, 4]
    }));
    frames.push(...[
        ['matchday-cover', 'Matchday Cover', 'Olahraga', '#112f41', '#cfff56', '#f5ffd8', 'halftone', 'cover', 'Hari pertandingan, versi kami.'],
        ['away-days', 'Away Days', 'Olahraga', '#f3d6a0', '#ac442d', '#40251e', 'ticket', 'cards', 'Satu tim, sejauh apa pun.'],
        ['extra-time', 'Extra Time', 'Olahraga', '#2d1c5c', '#d692ff', '#f7edff', 'speed', 'collage', 'Masih seru setelah peluit.'],
        ['sideline-press', 'Sideline Press', 'Olahraga', '#f4eed7', '#bd382e', '#28262a', 'news', 'editorial', 'Cerita dari pinggir lapangan.'],
        ['circle-kita', 'Circle Kita', 'Teman & Keluarga', '#47205b', '#ff92b6', '#fff1f6', 'orbit', 'collage', 'Yang penting orangnya.'],
        ['teman-sebangku', 'Teman Sebangku', 'Teman & Keluarga', '#fdf3c7', '#7061bc', '#392963', 'notebook', 'cards', 'Dulu sebangku, sekarang satu cerita.'],
        ['family-album', 'Family Album', 'Teman & Keluarga', '#f4e6d1', '#a36947', '#4c2b22', 'stitched', 'editorial', 'Buat album keluarga.'],
        ['weekend-recap', 'Weekend Recap', 'Teman & Keluarga', '#153755', '#82e4d6', '#edfffa', 'news', 'cover', 'Akhir pekan dalam beberapa foto.'],
        ['soft-launch', 'Soft Launch', 'Teman & Keluarga', '#412036', '#f4aab6', '#fff0f3', 'orbit', 'cover', 'Kita, pelan-pelan.'],
        ['pulang-kampung', 'Pulang Kampung', 'Nusantara', '#f3d5ab', '#a15738', '#4b2b23', 'woven', 'cards', 'Yang dirindukan akhirnya ketemu.'],
        ['pasar-malam', 'Pasar Malam', 'Nusantara', '#23224c', '#ffc362', '#fff1cf', 'marquee', 'cover', 'Ramai, terang, susah dilupa.'],
        ['senja-nusantara', 'Senja Nusantara', 'Nusantara', '#67264e', '#ffb68f', '#fff0d8', 'woven', 'editorial', 'Sepotong senja buat dibawa pulang.'],
        ['jawara-kampung', 'Jawara Kampung', 'Nusantara', '#163f39', '#e6c270', '#f9f2d8', 'stitched', 'collage', 'Dari sini, buat semua.'],
        ['after-class', 'After Class', 'Teman & Keluarga', '#dfecff', '#4d65cc', '#222a5e', 'notebook', 'collage', 'Absen terakhir, foto pertama.'],
        ['graduation-roll', 'Graduation Roll', 'Perayaan', '#292337', '#f3ce84', '#fff5e0', 'marquee', 'editorial', 'Bab baru dimulai.'],
        ['cake-cam', 'Cake Cam', 'Perayaan', '#fee0ed', '#a24e8a', '#62264e', 'halftone', 'cards', 'Lilin padam, fotonya tinggal.'],
        ['main-character', 'Main Character', 'Pop', '#202050', '#ff96d1', '#fff2fc', 'speed', 'cover', 'Hari ini giliran kita.'],
        ['plot-twist', 'Plot Twist', 'Pop', '#ffd74d', '#862b69', '#3d1648', 'halftone', 'collage', 'Niatnya cuma satu foto.'],
        ['neon-arcade', 'Neon Arcade', 'Retro', '#1a1740', '#55ebed', '#e2ffff', 'speed', 'cards', 'Satu ronde lagi.'],
        ['front-page', 'Front Page', 'Retro', '#f3ead7', '#557d7c', '#273d3c', 'news', 'editorial', 'Layak masuk halaman depan.'],
    ].map(([id, name, category, background, accent, ink, pattern, composition, caption]) => ({
        id, name, category, background, accent, ink, pattern, composition, caption, layouts: [3, 4], collection: 'share'
    })));

    const looks = {
        original: { name: 'Asli', filter: 'none' },
        mono: { name: 'Monokrom', filter: 'grayscale(1) contrast(1.08)' },
        retro: { name: 'Analog', filter: 'sepia(0.38) saturate(0.8) contrast(0.94)' },
        warm: { name: 'Hangat', filter: 'sepia(0.2) saturate(1.2) brightness(1.03)' },
        soft: { name: 'Lembut', filter: 'saturate(0.83) contrast(0.9) brightness(1.08)' }
    };
    const byId = new Map(frames.map(frame => [frame.id, frame]));
    const samples = new Map();
    const number = (value, fallback, min, max) => Number.isFinite(Number(value)) ? Math.min(max, Math.max(min, Number(value))) : fallback;

    function line(ctx, points, color, width = 3) {
        ctx.beginPath();
        points.forEach(([x, y], i) => i ? ctx.lineTo(x, y) : ctx.moveTo(x, y));
        ctx.strokeStyle = color;
        ctx.lineWidth = width;
        ctx.stroke();
    }

    function circle(ctx, x, y, radius, color, stroke = false) {
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, Math.PI * 2);
        if (stroke) { ctx.strokeStyle = color; ctx.stroke(); }
        else { ctx.fillStyle = color; ctx.fill(); }
    }

    function rounded(ctx, x, y, width, height, radius) {
        const r = Math.min(radius, width / 2, height / 2);
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.lineTo(x + width - r, y);
        ctx.quadraticCurveTo(x + width, y, x + width, y + r);
        ctx.lineTo(x + width, y + height - r);
        ctx.quadraticCurveTo(x + width, y + height, x + width - r, y + height);
        ctx.lineTo(x + r, y + height);
        ctx.quadraticCurveTo(x, y + height, x, y + height - r);
        ctx.lineTo(x, y + r);
        ctx.quadraticCurveTo(x, y, x + r, y);
        ctx.closePath();
    }

    function star(ctx, x, y, radius, color, points = 4) {
        ctx.beginPath();
        for (let i = 0; i < points * 2; i++) {
            const a = i * Math.PI / points - Math.PI / 2;
            const r = i % 2 ? radius * 0.3 : radius;
            const px = x + Math.cos(a) * r;
            const py = y + Math.sin(a) * r;
            if (i) ctx.lineTo(px, py); else ctx.moveTo(px, py);
        }
        ctx.closePath();
        ctx.fillStyle = color;
        ctx.fill();
    }

    function text(ctx, value, x, y, size, color, maxWidth, weight = 600, family = 'sans-serif') {
        let label = String(value ?? '').replace(/[\u0000-\u001f\u007f]/g, ' ').slice(0, 300);
        ctx.font = `${weight} ${size}px ${family}`;
        if (ctx.measureText(label).width > maxWidth) {
            while (label.length && ctx.measureText(`${label}…`).width > maxWidth) label = label.slice(0, -1);
            label += '…';
        }
        ctx.fillStyle = color;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(label, x, y, maxWidth);
    }

    function pattern(ctx, f) {
        const a = f.accent;
        const ink = f.ink;
        ctx.fillStyle = f.background;
        ctx.fillRect(0, 0, W, H);
        ctx.lineWidth = 3;
        switch (f.pattern) {
        case 'halftone':
            ctx.globalAlpha = 0.35;
            for (let y = 20; y < H; y += 26) for (let x = 14; x < W; x += 26) {
                circle(ctx, x + (y % 4 ? 8 : 0), y, 2 + 5 * Math.abs(Math.sin((x + y) / 175)), a);
            }
            ctx.globalAlpha = 1;
            for (const [x, y] of [[45, 125], [670, 210], [70, 1630], [654, 1555]]) star(ctx, x, y, 31, a, 6);
            break;
        case 'ticket':
            for (const x of [16, W - 16]) for (let y = 30; y < H; y += 52) circle(ctx, x, y, 12, a);
            ctx.strokeStyle = a;
            ctx.setLineDash([11, 8]);
            ctx.strokeRect(42, 25, 636, 1750);
            ctx.setLineDash([]);
            for (let i = 0; i < 39; i++) {
                ctx.fillStyle = ink;
                ctx.fillRect(244 + i * 6, 1735, 1 + (i % 5), 30);
            }
            break;
        case 'speed':
            ctx.globalAlpha = 0.28;
            for (let y = -100; y < H + 200; y += 90) {
                line(ctx, [[-80, y + 155], [310, y + 7]], a, 9);
                line(ctx, [[490, y + 155], [810, y + 31]], a, 4);
            }
            ctx.globalAlpha = 1;
            for (const x of [44, 674]) for (let y = 320; y < H; y += 395) star(ctx, x, y, 18, a);
            break;
        case 'news':
            ctx.globalAlpha = 0.20;
            for (let y = 25; y < H; y += 22) {
                line(ctx, [[20, y], [103 + (y % 4) * 10, y]], ink, 2);
                line(ctx, [[604, y], [700, y]], ink, 1);
            }
            ctx.globalAlpha = 1;
            for (const y of [22, 31, 1768, 1779]) line(ctx, [[22, y], [698, y]], a, 3);
            break;
        case 'orbit':
            ctx.globalAlpha = 0.28;
            for (let i = 0; i < 9; i++) circle(ctx, i % 2 ? W : 0, 75 + i * 205, 92 + i * 3, a, true);
            ctx.globalAlpha = 1;
            for (let i = 0; i < 14; i++) star(ctx, i % 2 ? 674 : 48, 52 + i * 127, 10 + (i % 3) * 4, a);
            break;
        case 'notebook':
            ctx.globalAlpha = 0.22;
            for (let y = 0; y < H; y += 35) line(ctx, [[0, y], [W, y]], a, 2);
            ctx.globalAlpha = 1;
            for (let y = 73; y < H; y += 81) circle(ctx, 29, y, 10, a);
            line(ctx, [[49, 0], [49, H]], a, 2);
            break;
        case 'stitched':
            ctx.strokeStyle = a;
            ctx.setLineDash([9, 7]);
            ctx.strokeRect(23, 22, 674, 1756);
            ctx.strokeRect(35, 34, 650, 1732);
            ctx.setLineDash([]);
            for (const x of [46, 674]) for (let y = 160; y < H; y += 230) star(ctx, x, y, 16, a, 4);
            break;
        case 'woven':
            ctx.globalAlpha = 0.6;
            for (const x of [24, 696]) for (let y = 36; y < H; y += 52) {
                line(ctx, [[x - 20, y], [x, y - 20], [x + 20, y], [x, y + 20], [x - 20, y]], a, 3);
                circle(ctx, x, y, 4, a);
            }
            ctx.globalAlpha = 1;
            break;
        case 'marquee':
            for (const x of [30, 690]) for (let y = 28; y < H; y += 50) {
                ctx.globalAlpha = 0.15;
                circle(ctx, x, y, 14, a);
                ctx.globalAlpha = 1;
                circle(ctx, x, y, 5, a);
            }
            ctx.strokeStyle = a;
            rounded(ctx, 48, 19, 624, 1762, 30); ctx.stroke();
            break;
        case 'court':
            ctx.strokeStyle = a;
            ctx.strokeRect(21, 20, 678, 1760);
            line(ctx, [[21, 900], [699, 900]], a, 2);
            circle(ctx, 360, 900, 160, a, true);
            for (const y of [20, 1560]) { ctx.strokeRect(226, y, 268, 220); circle(ctx, 360, y + 110, 65, a, true); }
            for (let y = 260; y < 1530; y += 66) line(ctx, [[28, y], [44, y - 20]], a, 5);
            break;
        case 'track':
            for (let i = 0; i < 5; i++) {
                rounded(ctx, -280 + i * 55, 40 + i * 45, 1000, 1800, 280);
                ctx.strokeStyle = a; ctx.lineWidth = 3; ctx.stroke();
            }
            for (let y = 240; y < 1500; y += 170) text(ctx, String((y - 240) / 170 + 1), 30, y, 23, a, 34, 800);
            break;
        case 'net':
            ctx.globalAlpha = 0.25;
            for (let x = 0; x < W; x += 36) line(ctx, [[x, 0], [x, H]], a, 1);
            for (let y = 0; y < H; y += 36) line(ctx, [[0, y], [W, y]], a, 1);
            ctx.globalAlpha = 1;
            for (const x of [30, 690]) for (let y = 270; y < 1550; y += 155) circle(ctx, x, y, 10, a);
            line(ctx, [[50, 1742], [670, 1742]], a, 9);
            break;
        case 'podium':
            for (let y = -100; y < H; y += 120) {
                line(ctx, [[-10, y + 90], [45, y + 35], [100, y + 90]], a, 12);
                line(ctx, [[620, y + 90], [675, y + 35], [730, y + 90]], a, 12);
            }
            for (let i = 0; i < 3; i++) star(ctx, 310 + i * 50, 1750, i === 1 ? 22 : 14, a, 5);
            break;
        case 'film':
            for (const x of [15, 680]) for (let y = 16; y < H; y += 58) {
                rounded(ctx, x, y, 25, 35, 5); ctx.fillStyle = '#e7dcc5'; ctx.fill();
            }
            for (let y = 250; y < 1550; y += 220) {
                ctx.save(); ctx.translate(54, y); ctx.rotate(-Math.PI / 2);
                text(ctx, 'AS 400 • 35MM', 0, 0, 12, a, 160, 500, 'monospace'); ctx.restore();
            }
            break;
        case 'disco':
            for (let y = 0; y < H; y += 52) for (const x of [0, 26, 668, 694]) {
                ctx.fillStyle = (y / 52 + x / 26) % 2 ? '#8d73b5' : a; ctx.fillRect(x, y, 23, 46);
            }
            for (const x of [90, 630]) { star(ctx, x, 110, 35, a); star(ctx, x, 1680, 31, '#f8d078'); }
            break;
        case 'sunset': {
            const colors = ['#df6c58', '#e78a5a', '#f0a966', '#f6bc79'];
            colors.forEach((color, i) => { ctx.fillStyle = color; ctx.fillRect(0, 1535 + i * 65, W, 65); });
            for (let i = 0; i < 4; i++) { ctx.strokeStyle = a; ctx.lineWidth = 9; ctx.beginPath(); ctx.arc(360, 1880, 240 + i * 38, Math.PI, Math.PI * 2); ctx.stroke(); }
            circle(ctx, 40, 100, 70, '#e79863'); circle(ctx, 680, 100, 70, '#e79863');
            break;
        }
        case 'checker':
            for (const base of [0, 660]) for (let y = 0; y < H; y += 30) for (let x = 0; x < 60; x += 30) {
                if ((x / 30 + y / 30) % 2 === 0) { ctx.fillStyle = a; ctx.fillRect(base + x, y, 30, 30); }
            }
            line(ctx, [[83, 178], [637, 178]], a, 2);
            star(ctx, 90, 1680, 25, a); star(ctx, 630, 1680, 25, a);
            break;
        case 'confetti':
            for (let i = 0; i < 100; i++) {
                const x = (i * 137 + 19) % W; const y = (i * 229 + 31) % H;
                ctx.save(); ctx.translate(x, y); ctx.rotate(i * 0.71);
                ctx.fillStyle = [a, '#65b4ac', '#ecad3e', '#9180ba'][i % 4];
                if (i % 3) ctx.fillRect(-4, -10, 8, 20); else circle(ctx, 0, 0, 7, ctx.fillStyle);
                ctx.restore();
            }
            break;
        case 'balloons':
            for (let i = 0; i < 12; i++) {
                const x = i % 2 ? 695 : 25; const y = 140 + Math.floor(i / 2) * 285;
                line(ctx, [[x, y], [x - 13, y + 70], [x + 8, y + 130]], '#c6bce6', 2);
                ctx.save(); ctx.translate(x, y); ctx.scale(0.8, 1); circle(ctx, 0, 0, 32, i % 3 ? a : '#e89dc1'); ctx.restore();
                star(ctx, x + (i % 2 ? -30 : 30), y + 82, 12, '#f2dfb0');
            }
            break;
        case 'ribbon':
            for (const x of [0, 664]) {
                ctx.fillStyle = a; ctx.fillRect(x, 0, 56, H);
                for (let y = 0; y < H; y += 190) line(ctx, [[x, y], [x + 56, y + 65], [x, y + 130]], '#fff8ed', 18);
            }
            line(ctx, [[155, 1760], [360, 1725], [565, 1760]], a, 10);
            break;
        case 'fireworks':
            for (let j = 0; j < 10; j++) {
                const x = j % 2 ? 700 : 20; const y = 100 + Math.floor(j / 2) * 390;
                for (let i = 0; i < 12; i++) {
                    const angle = i * Math.PI / 6;
                    line(ctx, [[x + Math.cos(angle) * 20, y + Math.sin(angle) * 20], [x + Math.cos(angle) * 63, y + Math.sin(angle) * 63]], j % 3 ? a : '#b4c7ff', 2);
                }
                circle(ctx, x, y, 4, a);
            }
            break;
        case 'atelier':
            ctx.strokeStyle = a; ctx.lineWidth = 1; ctx.strokeRect(25, 25, 670, 1750); ctx.strokeRect(36, 36, 648, 1728);
            for (const x of [36, 684]) for (const y of [36, 1764]) {
                circle(ctx, x, y, 12, a); line(ctx, [[x - 19, y], [x + 19, y]], f.background, 2);
            }
            line(ctx, [[280, 1730], [440, 1730]], a, 1);
            break;
        case 'deco':
            for (let i = 0; i < 4; i++) {
                const inset = 16 + i * 11;
                line(ctx, [[inset, 400], [inset, inset + 55], [inset + 55, inset], [W - inset - 55, inset], [W - inset, inset + 55], [W - inset, 400]], a, 1);
                line(ctx, [[inset, 1400], [inset, H - inset - 55], [inset + 55, H - inset], [W - inset - 55, H - inset], [W - inset, H - inset - 55], [W - inset, 1400]], a, 1);
            }
            break;
        case 'letter':
            for (let y = 35; y < H; y += 66) {
                line(ctx, [[15, y], [40, y + 14], [15, y + 28]], a, 1);
                line(ctx, [[705, y], [680, y + 14], [705, y + 28]], a, 1);
            }
            ctx.globalAlpha = 0.25; line(ctx, [[0, 1740], [360, 1560], [720, 1740]], a, 2); ctx.globalAlpha = 1;
            circle(ctx, 360, 1745, 21, a); text(ctx, 'AS', 360, 1745, 15, '#fff4ee', 36, 500, 'serif');
            break;
        case 'pearl':
            for (const x of [29, 691]) for (let y = 30; y < H; y += 33) {
                circle(ctx, x, y, 8, '#ffffff'); circle(ctx, x - 2, y - 2, 3, '#f9fcff');
            }
            for (let i = 0; i < 5; i++) { ctx.beginPath(); ctx.moveTo(60, 1740 + i * 7); ctx.bezierCurveTo(220, 1650, 510, 1810, 660, 1710 + i * 7); ctx.strokeStyle = a; ctx.lineWidth = 1; ctx.stroke(); }
            break;
        case 'leaves':
            for (const x of [23, 697]) {
                line(ctx, [[x, 0], [x, H]], a, 2);
                for (let y = 55; y < H; y += 92) for (const sign of [-1, 1]) {
                    ctx.beginPath(); ctx.moveTo(x, y); ctx.quadraticCurveTo(x + sign * 38, y - 42, x + sign * 29, y - 5); ctx.quadraticCurveTo(x + sign * 22, y + 13, x, y); ctx.fillStyle = a; ctx.fill();
                }
            }
            break;
        case 'waves':
            for (let j = 0; j < 24; j++) {
                ctx.beginPath(); ctx.moveTo(0, j * 82);
                for (let x = 0; x < W; x += 120) ctx.bezierCurveTo(x + 30, j * 82 - 25, x + 90, j * 82 + 25, x + 120, j * 82);
                ctx.strokeStyle = a; ctx.lineWidth = j % 3 ? 1 : 3; ctx.stroke();
            }
            break;
        case 'flowers':
            for (let i = 0; i < 14; i++) {
                const x = i % 2 ? 697 : 23; const y = 100 + Math.floor(i / 2) * 255;
                for (let p = 0; p < 6; p++) circle(ctx, x + Math.cos(p * Math.PI / 3) * 21, y + Math.sin(p * Math.PI / 3) * 21, 14, a);
                circle(ctx, x, y, 12, '#f8e8bd');
            }
            break;
        case 'mountains':
            for (let j = 0; j < 3; j++) {
                ctx.beginPath(); ctx.moveTo(0, H);
                for (let x = -80; x <= 800; x += 160) { ctx.lineTo(x, 1710 + j * 50); ctx.lineTo(x + 80, 1510 + j * 75 + (x % 3) * 20); }
                ctx.lineTo(W, H); ctx.closePath(); ctx.fillStyle = ['#b7cdd0', '#91afb2', a][j]; ctx.fill();
            }
            for (let y = 80; y < 1480; y += 160) { line(ctx, [[18, y + 20], [34, y], [50, y + 20]], a, 2); line(ctx, [[670, y + 20], [686, y], [702, y + 20]], a, 2); }
            break;
        case 'cutout':
            for (let i = 0; i < 12; i++) {
                ctx.save(); ctx.translate(i % 2 ? 696 : 24, 70 + Math.floor(i / 2) * 315); ctx.rotate(i * 0.4);
                if (i % 3) { ctx.fillStyle = a; ctx.fillRect(-18, -65, 36, 130); }
                else star(ctx, 0, 0, 62, '#f4afcf', 8);
                ctx.restore();
            }
            break;
        case 'doodles':
            for (let i = 0; i < 15; i++) {
                const x = i % 2 ? 694 : 26; const y = 50 + Math.floor(i / 2) * 240;
                if (i % 3 === 0) star(ctx, x, y, 25, a, 5);
                else if (i % 3 === 1) {
                    circle(ctx, x, y, 23, a, true); circle(ctx, x - 7, y - 5, 2, a); circle(ctx, x + 7, y - 5, 2, a);
                    ctx.beginPath(); ctx.arc(x, y + 1, 11, 0.2, Math.PI - 0.2); ctx.strokeStyle = a; ctx.stroke();
                } else line(ctx, [[x - 20, y], [x - 10, y - 12], [x, y + 12], [x + 10, y - 12], [x + 20, y]], '#e69b48', 4);
            }
            break;
        case 'pixels':
            for (let y = 0; y < H; y += 24) for (let x = 0; x < W; x += 24) {
                if ((x / 24 * 7 + y / 24 * 11) % 19 < 3) { ctx.fillStyle = (x + y) % 48 ? a : '#b898ef'; ctx.fillRect(x, y, 20, 20); }
            }
            break;
        case 'memphis':
            for (let i = 0; i < 22; i++) {
                const x = i % 2 ? 700 : 20; const y = 50 + Math.floor(i / 2) * 168;
                if (i % 3 === 0) circle(ctx, x, y, 28, a);
                else if (i % 3 === 1) line(ctx, [[x - 26, y - 22], [x + 24, y], [x - 26, y + 22], [x - 26, y - 22]], ink, 5);
                else for (let k = 0; k < 4; k++) line(ctx, [[x - 22 + k * 13, y - 20], [x - 38 + k * 13, y + 20]], '#618ac4', 4);
            }
            break;
        case 'bubbles':
            for (let i = 0; i < 22; i++) {
                const x = i % 2 ? 697 : 23; const y = 40 + Math.floor(i / 2) * 171; const r = 18 + i % 4 * 8;
                const gradient = ctx.createRadialGradient(x - r / 3, y - r / 3, 1, x, y, r);
                gradient.addColorStop(0, '#ffffff'); gradient.addColorStop(0.45, '#dddffb'); gradient.addColorStop(0.8, a); gradient.addColorStop(1, '#c6c5ed');
                circle(ctx, x, y, r, gradient); circle(ctx, x - r / 3, y - r / 3, r / 6, '#ffffff');
            }
            break;
        }
    }

    function placeholder(ctx, x, y, w, h, index, f) {
        ctx.fillStyle = f.background;
        ctx.fillRect(x, y, w, h);
        ctx.save();
        ctx.globalAlpha = 0.1; ctx.fillStyle = f.accent; ctx.fillRect(x, y, w, h);
        ctx.globalAlpha = 0.35;
        circle(ctx, x + w / 2, y + h * 0.38, Math.min(27, h * 0.12), f.ink, true);
        rounded(ctx, x + w / 2 - 47, y + h * 0.51, 94, Math.min(54, h * 0.2), 25); ctx.strokeStyle = f.ink; ctx.lineWidth = 2; ctx.stroke();
        ctx.restore();
        text(ctx, `FOTO ${index + 1}`, x + w / 2, y + h * 0.83, 17, f.ink, w - 30, 500);
    }

    function photo(ctx, image, edit, look, x, y, w, h) {
        if (!image || image.complete === false) return false;
        const iw = Number(image.naturalWidth ?? image.videoWidth ?? image.width);
        const ih = Number(image.naturalHeight ?? image.videoHeight ?? image.height);
        if (!Number.isFinite(iw) || !Number.isFinite(ih) || iw <= 0 || ih <= 0) return false;
        const scale = Math.max(w / iw, h / ih) * number(edit?.zoom, 1, 1, 4);
        const dw = iw * scale; const dh = ih * scale;
        // Pan uses available cover overflow: endpoints never expose empty image edges.
        const dx = x - (dw - w) / 2 + number(edit?.x, 0, -1, 1) * (dw - w) / 2;
        const dy = y - (dh - h) / 2 + number(edit?.y, 0, -1, 1) * (dh - h) / 2;
        ctx.save();
        ctx.filter = look.filter;
        let drawn = false;
        try { ctx.drawImage(image, dx, dy, dw, dh); drawn = true; }
        catch (error) { if (!(error instanceof Error) && !error?.name) throw error; }
        finally { ctx.restore(); }
        return drawn;
    }

    function photoBoxes(count, composition) {
        const gap = 24;
        const height = (1310 - gap * (count - 1)) / count;
        switch (composition) {
        case 'cover': {
            const width = (584 - gap * (count - 2)) / (count - 1);
            return [[68, 205, 584, 815], ...Array.from({ length: count - 1 }, (_, i) => [68 + i * (width + gap), 1044, width, 471])];
        }
        case 'collage':
            return count === 3
                ? [[68, 205, 280, 600], [372, 265, 280, 600], [150, 900, 420, 615]]
                : [[68, 205, 280, 600], [372, 260, 280, 600], [68, 829, 280, 600], [372, 884, 280, 600]];
        case 'cards':
            return Array.from({ length: count }, (_, i) => [i % 2 ? 115 : 68, 205 + i * (height + gap), 537, height]);
        case 'editorial': {
            const rowHeight = (656 - gap * (count - 2)) / (count - 1);
            return [[68, 205, 584, 630], ...Array.from({ length: count - 1 }, (_, i) => [108 + (i % 2) * 40, 859 + i * (rowHeight + gap), 464, rowHeight])];
        }
        default:
            return Array.from({ length: count }, (_, i) => [68, 205 + i * (height + gap), 584, height]);
        }
    }

    /** Render at caller-owned dimensions. Edits: zoom 1..4, pan x/y -1..1. */
    function render(canvas, options = {}) {
        if (!canvas || typeof canvas.getContext !== 'function') throw new TypeError('Canvas diperlukan.');
        const ctx = canvas.getContext('2d');
        if (!ctx) throw new Error('Canvas 2D tidak tersedia.');
        if (!canvas.width || !canvas.height) return canvas;
        const f = byId.get(options.frameId) || frames[0];
        const requested = Number(options.count);
        const count = f.layouts.includes(requested) ? requested : f.layouts[0];
        const photos = Array.isArray(options.photos) ? options.photos : [];
        const edits = Array.isArray(options.edits) ? options.edits : [];
        const look = Object.hasOwn(looks, options.look) ? looks[options.look] : looks.original;
        const elegant = f.category === 'Elegan';
        const radius = ['film', 'pixels', 'checker', 'deco'].includes(f.pattern) ? 0 : elegant ? 3 : 18;
        ctx.save();
        try {
            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.scale(canvas.width / W, canvas.height / H);
            ctx.globalAlpha = 1;
            ctx.globalCompositeOperation = 'source-over';
            ctx.filter = 'none';
            ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0; ctx.shadowOffsetX = 0; ctx.shadowOffsetY = 0;
            ctx.setLineDash([]);
            ctx.imageSmoothingEnabled = true;
            pattern(ctx, f);
            // Opaque title/footer mats keep arbitrary event text readable over every motif.
            ctx.fillStyle = f.background; ctx.fillRect(117, 35, 486, 139);
            text(ctx, 'A C T S T A T I O N', 360, 56, 17, f.ink, 470, 700);
            const serif = elegant || f.composition === 'editorial';
            const masthead = f.name.toUpperCase();
            const family = serif ? 'serif' : 'sans-serif';
            const weight = serif ? 600 : 850;
            const size = f.composition === 'cover' ? 46 : serif ? 33 : 37;
            ctx.font = `${weight} ${size}px ${family}`;
            const fittedSize = Math.floor(size * Math.min(1, 474 / ctx.measureText(masthead).width));
            text(ctx, masthead, 360, 105, fittedSize, f.ink, 475, weight, family);
            text(ctx, options.title || 'Your team. Your moment.', 360, 151, 22, f.ink, 470, 500);
            for (const [i, [x, y, w, h]] of photoBoxes(count, f.composition).entries()) {
                ctx.save();
                rounded(ctx, x - 5, y - 5, w + 10, h + 10, radius + 3);
                ctx.fillStyle = elegant ? f.accent : f.ink; ctx.fill();
                rounded(ctx, x, y, w, h, radius); ctx.clip();
                ctx.fillStyle = f.background; ctx.fillRect(x, y, w, h);
                if (!photo(ctx, photos[i], edits[i], look, x, y, w, h)) placeholder(ctx, x, y, w, h, i, f);
                ctx.restore();
                ctx.fillStyle = f.background; rounded(ctx, 604, y + h - 35, 37, 24, 5); ctx.fill();
                text(ctx, String(i + 1).padStart(2, '0'), 622, y + h - 23, 13, f.ink, 31, 700, 'monospace');
            }
            ctx.fillStyle = f.background; rounded(ctx, 117, 1551, 486, 161, elegant ? 0 : 12); ctx.fill();
            text(ctx, options.meta || 'SPORT • FRIENDS • GOOD TIMES', 360, 1584, 18, f.ink, 450, 600);
            text(ctx, options.caption || f.caption || 'Satu momen, banyak cerita.', 360, 1630, 25, f.ink, 450, elegant ? 400 : 600, elegant ? 'serif' : 'sans-serif');
            line(ctx, [[302, 1666], [418, 1666]], f.accent, 3);
            text(ctx, 'MADE WITH ACTSTATION', 360, 1690, 13, f.ink, 440, 600);
        } finally { ctx.restore(); }
        return canvas;
    }

    /** Synthetic local illustration, not a photo or a remotely sourced asset. */
    function demo(index = 0) {
        const n = Math.trunc(number(index, 0, 0, 100000)) % 5;
        if (samples.has(n)) return samples.get(n);
        const canvas = document.createElement('canvas');
        canvas.width = 720; canvas.height = 520;
        const ctx = canvas.getContext('2d');
        if (!ctx) throw new Error('Canvas 2D tidak tersedia.');
        const palettes = [
            ['#b8d8d1', '#477e73', '#f5bc87'], ['#d7c7eb', '#7976ac', '#edaa99'],
            ['#f2d5a4', '#ba7556', '#f6c39c'], ['#c4d9ed', '#4b76a6', '#dca780'],
            ['#f3c8d7', '#b16e8c', '#eabf95']
        ];
        const [sky, ground, skin] = palettes[n];
        ctx.fillStyle = sky; ctx.fillRect(0, 0, 720, 520);
        circle(ctx, 585 - n * 30, 100, 66, '#fff3cf');
        ctx.fillStyle = ground; ctx.beginPath(); ctx.moveTo(0, 330); ctx.bezierCurveTo(220, 210, 430, 390, 720, 250); ctx.lineTo(720, 520); ctx.lineTo(0, 520); ctx.closePath(); ctx.fill();
        line(ctx, [[0, 451], [720, 385]], '#ffffff80', 4);
        for (let i = 0; i < 3; i++) {
            const x = 170 + i * 190; const y = 192 + (i === 1 ? -22 : 18) + (n % 2 ? i * 9 : 0);
            const shirt = ['#fcf2d8', '#303d60', '#d57464'][(i + n) % 3];
            line(ctx, [[x - 53, y + 126], [x - 100, y + 75 - n * 4], [x - 115, y + 18]], skin, 23);
            line(ctx, [[x + 53, y + 126], [x + 102, y + 63], [x + 120, y + 4]], skin, 23);
            rounded(ctx, x - 63, y + 78, 126, 220, 45); ctx.fillStyle = shirt; ctx.fill();
            circle(ctx, x, y + 20, 49, '#30303b');
            circle(ctx, x, y + 32, 43, skin);
            ctx.fillStyle = '#30303b'; ctx.beginPath(); ctx.arc(x, y + 12, 46, Math.PI, Math.PI * 2); ctx.fill();
            circle(ctx, x - 14, y + 29, 3, '#453c3b'); circle(ctx, x + 14, y + 29, 3, '#453c3b');
            ctx.beginPath(); ctx.arc(x, y + 38, 15, 0.1, Math.PI - 0.1); ctx.strokeStyle = '#8f554d'; ctx.lineWidth = 3; ctx.stroke();
            text(ctx, String((i + 1) * 7), x, y + 154, 46, i === 1 ? '#f5d497' : '#39505a', 90, 800);
        }
        for (let i = 0; i < 6; i++) star(ctx, 50 + i * 125, 60 + (i % 2) * 60, 10, '#fff8df', 4);
        samples.set(n, canvas);
        return canvas;
    }

    window.ActStationBoothFrames = { frames, looks, render, demo, photoBoxes };
})();
