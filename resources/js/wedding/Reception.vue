<script setup>
import { ref, computed, onBeforeUnmount } from 'vue'
import { sum } from './common'
const props = defineProps({
    db: Object,
    guests: Array,
    scanner: Boolean,
    busy: Boolean,
    send: Function,
    locked: Boolean,
})
const query = ref(''),
    video = ref(null),
    issue = ref(''),
    count = ref(1),
    souvenir = ref(false),
    running = ref(false)
const found = computed(() =>
    props.guests.filter(
        (g) =>
            [g.name, g.data.session, g.data.seat]
                .join(' ')
                .toLowerCase()
                .includes(query.value.toLowerCase()) || query.value === g.data.admission,
    ),
)
let stream, tick
function stop() {
    clearTimeout(tick)
    stream?.getTracks().forEach((t) => t.stop())
    running.value = false
}
onBeforeUnmount(stop)
async function scan() {
    issue.value = ''
    if (!window.BarcodeDetector || !navigator.mediaDevices) {
        issue.value = 'Pemindai kamera tidak tersedia. Cari nama atau masukkan kode dari pemindai eksternal.'
        return
    }
    try {
        const reader = new BarcodeDetector({ formats: ['qr_code'] })
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
        running.value = true
        video.value.srcObject = stream
        await video.value.play()
        async function frame() {
            if (!running.value) return
            try {
                const [code] = await reader.detect(video.value)
                if (code) {
                    query.value = code.rawValue
                    if (!props.guests.some((g) => g.data.admission === query.value))
                        issue.value = 'Kode tidak dikenali untuk sesi ini.'
                    stop()
                } else tick = setTimeout(frame, 250)
            } catch {
                stop()
                issue.value = 'Pemindaian terhenti. Gunakan pencarian nama.'
            }
        }
        frame()
    } catch {
        stop()
        issue.value = 'Kamera tidak tersedia. Gunakan pencarian nama.'
    }
}
async function arrive(g) {
    if (
        !confirm(
            'Catat ' +
                count.value +
                ' orang untuk ' +
                g.name +
                (souvenir.value ? ' dan pengambilan suvenir' : '') +
                '?',
        )
    )
        return
    if (
        await props.send({
            action: 'checkin',
            pass: g.data.admission,
            count: count.value,
            souvenir: souvenir.value,
        })
    ) {
        count.value = 1
        souvenir.value = false
        query.value = ''
    }
}
</script>
<template>
    <div class="wed-box">
        <div class="wed-meta">
            <div
                v-for="[label, value] in [
                    ['Undangan', guests.length],
                    ['Kuota', sum(guests, (g) => g.data.quota)],
                    ['RSVP hadir', db.role === 'gate' ? null : sum(guests, (g) => g.data.attending)],
                    ['Hadir', sum(guests, (g) => g.data.checked)],
                    ['Suvenir', guests.filter((g) => g.data.souvenir).length],
                ]"
                v-show="value !== null"
            >
                <small>{{ label }}</small>
                <h3>{{ value }}</h3>
            </div>
        </div>
    </div>
    <template v-if="scanner">
        <p v-if="db.event.status !== 'live' || locked">
            Penerimaan tamu dibuka saat acara berstatus Berlangsung.
        </p>
        <template v-else>
            <div class="wed-box">
                <div class="wed-line">
                    <h3>{{ db.scope || 'Semua sesi' }}</h3>
                    <button class="btn btn-primary" @click="running ? stop() : scan()">
                        {{ running ? 'Matikan kamera' : 'Pindai QR' }}
                    </button>
                </div>
                <video
                    v-show="running"
                    style="width: 100%; max-height: 320px"
                    ref="video"
                    playsinline
                    muted
                ></video>
                <p role="alert" v-if="issue">{{ issue }}</p>
                <input
                    class="form-control my-3"
                    v-model.trim="query"
                    placeholder="Nama, sesi, meja atau kode QR"
                />
                <div class="wed-form">
                    <label
                        >Tambahan orang hadir<input
                            v-model.number="count"
                            type="number"
                            min="0"
                            class="form-control"
                    /></label>
                    <label class="check"><input type="checkbox" v-model="souvenir" /> Ambil suvenir</label>
                </div>
            </div>
            <div class="wed-box wed-line" v-for="g in found" :key="g.id">
                <div>
                    <h3>{{ g.name }}</h3>
                    {{ g.data.session }} · {{ g.data.seat }} · Hadir {{ g.data.checked || 0 }} /
                    {{ g.data.quota }} {{ g.data.souvenir ? '· Suvenir diambil' : '' }}
                </div>
                <button class="btn btn-primary" :disabled="busy" @click="arrive(g)">Catat</button>
            </div>
            <p v-if="!found.length">Tidak ada undangan yang sesuai.</p>
        </template>
    </template>
</template>
