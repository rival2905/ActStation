// A separate destination records the score without playing it back through speakers.
export function soundtrack(options, recording = false) {
    const { music, sound, volume, duration, score, cuts } = options;
    if (!volume || (!music && !sound)) return null;
    const Audio = window.AudioContext || window.webkitAudioContext;
    if (!Audio) throw new Error('Audio tidak tersedia di browser ini. Aktifkan opsi Senyap.');
    const ctx = new Audio();
    const close = () => {
        if (ctx.state !== 'closed') ctx.close().catch(() => {});
    };
    try {
        const output = recording ? ctx.createMediaStreamDestination() : ctx.destination;
        const mix = ctx.createGain();
        mix.connect(output);
        if (ctx.state === 'suspended') ctx.resume().catch(() => {});
        return {
            close,
            stream: output.stream,
            play(from) {
                const now = ctx.currentTime;
                const end = now + duration - from;
                mix.gain.setValueAtTime(volume * 0.75, now);
                mix.gain.setValueAtTime(volume * 0.75, Math.max(now, end - 0.25));
                mix.gain.linearRampToValueAtTime(0, end);
                if (music) {
                    const track = ctx.createBufferSource();
                    track.buffer = music;
                    track.loop = true;
                    track.connect(mix);
                    track.start(now, from % music.duration);
                    track.stop(end);
                }
                if (!sound) return;
                cuts.slice(0, 6).forEach((cut, i) => {
                    if (cut < from) return;
                    const start = now + cut - from;
                    const tone = ctx.createOscillator();
                    const env = ctx.createGain();
                    const hz = score.root * [1, 1.25, 1.5, 1.25, 1.5, 2][i];
                    tone.frequency.setValueAtTime(hz * 2, start);
                    tone.frequency.exponentialRampToValueAtTime(hz, start + 0.055);
                    env.gain.setValueAtTime(0, start);
                    env.gain.linearRampToValueAtTime(0.2, start + 0.012);
                    env.gain.exponentialRampToValueAtTime(0.001, start + 0.42);
                    tone.connect(env).connect(mix);
                    tone.start(start);
                    tone.stop(start + 0.44);
                });
            },
        };
    } catch (error) {
        close();
        throw error;
    }
}

export async function decodeTrack(file) {
    if (!file?.type.startsWith('audio/') || file.size > 8 * 1024 * 1024) {
        throw new Error('Gunakan audio lokal hingga 8 MB.');
    }
    // Limit decoded time, channel count and retained memory independently of compression.
    const media = document.createElement('audio');
    const url = URL.createObjectURL(file);
    try {
        await new Promise((resolve, reject) => {
            media.preload = 'metadata';
            media.onloadedmetadata = resolve;
            media.onerror = () => reject(new Error('Browser tidak bisa membaca file audio ini.'));
            media.src = url;
        });
        if (!(media.duration > 0 && media.duration <= 300)) throw new Error('Pilih audio dengan durasi maksimal 5 menit.');
        const decoder = new OfflineAudioContext(2, 1, 24000);
        const track = await decoder.decodeAudioData(await file.arrayBuffer());
        const result = decoder.createBuffer(Math.min(2, track.numberOfChannels), Math.min(track.length, 15 * track.sampleRate), track.sampleRate);
        for (let i = 0; i < result.numberOfChannels; i++) result.copyToChannel(track.getChannelData(i).subarray(0, result.length), i);
        return result;
    } finally {
        media.removeAttribute('src');
        media.load();
        URL.revokeObjectURL(url);
    }
}
