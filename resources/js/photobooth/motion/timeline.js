// A short score for each reel: visual direction, typography, transition and synth root.
export const scores = [
    ['Cinematic Sports', 'speed', 'GAME TIME', '#0c1423', '#d8ff52', 'Iris', 196],
    ['Korean Photobooth', 'stamp', 'OUR DAY', '#ffe6eb', '#782546', 'Kilau', 392],
    ['Vintage Memories', 'dust', 'Once upon a time', '#ecd9b3', '#5c3219', 'Pudar', 261.63],
    ['Bestie Recap', 'scribble', 'THE US EDIT', '#2e1650', '#ffbbde', 'Geser', 440],
    ['Couple Memories', 'love', 'Together', '#f3dfd8', '#95232f', 'Pudar', 329.63],
    ['Graduation Day', 'cap', 'THE NEXT CHAPTER', '#0f254a', '#f7d68a', 'Tirai', 293.66],
    ['Matchday Hype', 'pitch', 'MATCHDAY', '#092e27', '#dbfa63', 'Geser', 220],
    ['Victory Celebration', 'confetti', 'CELEBRATE', '#281708', '#ffc552', 'Kilau', 392],
    ['Breaking News', 'news', 'BREAKING NEWS', '#190f1b', '#ff665c', 'Geser', 246.94],
    ['Magazine Reveal', 'issue', 'ÉDITION', '#e9e2d7', '#241919', 'Tirai', 293.66],
    ['Holographic Card Reveal', 'foil', 'COLLECTIBLE', '#10101e', '#8cf7fe', 'Iris', 493.88],
    ['Photo Printing Experience', 'print', 'FRESH PRINT', '#1c2532', '#cde5ef', 'Tirai', 261.63],
    ['Film Roll', 'film', 'CONTACT SHEET', '#161416', '#f8a045', 'Geser', 220],
    ['Y2K Camera', 'cam', 'DIGI CAM', '#241e56', '#d2f0fe', 'Kilau', 523.25],
    ['Travel Memories', 'map', 'WANDER', '#fce0a4', '#104685', 'Iris', 329.63],
    ['Slow Motion Memories', 'slow', 'Hold this moment', '#122636', '#fce7ce', 'Pudar', 174.61],
    ['Studio Orbit', 'orbit', 'STUDIO', '#0c1423', '#d8ff52', 'Pudar', 196],
].map(([name, motif, title, base, accent, transition, root]) => ({ name, motif, title, base, accent, transition, root }));

// Snap cuts to nearby energy onsets, leaving scene lengths intact on quiet tracks.
export function cutsFor(duration, buffer, sync) {
    const cuts = Array.from({ length: 7 }, (_, i) => duration * i / 6);
    if (!sync || !buffer) return cuts;
    const data = buffer.getChannelData(0);
    const rate = buffer.sampleRate;
    const step = Math.floor(rate / 50);
    return cuts.map((cut, i) => {
        if (!i || i === 6) return cut;
        let time = cut;
        let best = 0.025;
        for (let offset = -7; offset <= 7; offset++) {
            const start = Math.floor((cut + offset / 50) * rate);
            let delta = 0;
            for (let j = start; j < start + step; j += 4) {
                delta += Math.abs(data[j % data.length]) - Math.abs(data[(j - step) % data.length]);
            }
            const score = delta * 4 / step - Math.abs(offset) * 0.004;
            if (score > best) {
                best = score;
                time = cut + offset / 50;
            }
        }
        return time;
    });
}

export function sceneAt(cuts, seconds) {
    const index = Math.min(5, cuts.filter(time => time <= seconds).length - 1);
    const progress = (seconds - cuts[index]) / (cuts[index + 1] - cuts[index]);
    return { index, progress };
}
