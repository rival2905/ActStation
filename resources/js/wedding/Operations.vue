<script setup>
import { ref, watch } from 'vue'
const props = defineProps({
    admin: Boolean,
    busy: Boolean,
    db: Object,
    tab: String,
    send: Function,
    locked: Boolean,
})
const toggles = {
    creation: 'Pernikahan baru',
    publishing: 'Penerbitan undangan baru',
    registration: 'Pendaftaran dan revisi profil mitra',
    reminders: 'Pengingat email untuk pemilik yang memilih ikut',
}
const settings = ref({})
const question = ref(''),
    replies = ref({})
watch(
    () => props.db.settings,
    (s) => {
        if (!s) return
        settings.value = { team_limit: s.team_limit }
        for (const k in toggles) settings.value[k] = !!s[k]
    },
    { immediate: true },
)
async function submit() {
    if (await props.send({ action: 'ticket', message: question.value })) question.value = ''
}
</script>
<template>
    <form v-if="tab === 'settings'" class="card" @submit.prevent="send({ action: 'settings', ...settings })">
        <div class="card-header bg-body-tertiary"><h3>Kontrol layanan</h3></div>
        <div class="card-body">
            <label class="form-check form-switch d-block mb-3" v-for="(label, key) in toggles"
                ><input class="form-check-input" type="checkbox" v-model="settings[key]" />{{ label }}</label
            >
            <label
                >Batas anggota per acara<input
                    class="form-control"
                    type="number"
                    required
                    v-model.number="settings.team_limit"
                    min="1"
                    max="500"
            /></label>
            <p class="fs-10 mt-3">
                Menutup pendaftaran atau publikasi baru tidak menonaktifkan acara yang sudah berjalan. Email
                memerlukan n8n dan penjadwal Laravel aktif.
            </p>
        </div>
        <div class="card-footer">
            <button class="btn btn-primary" :disabled="busy">Simpan pengaturan</button>
        </div>
    </form>
    <template v-else>
        <form v-if="!admin && !locked" class="card" @submit.prevent="submit">
            <div class="card-body">
                <label class="d-block"
                    >Kirim kendala ke admin<textarea
                        required
                        class="form-control"
                        v-model="question"
                        rows="4"
                        maxlength="1500"
                    ></textarea>
                </label>
                <p class="fs-10 mt-2">
                    Admin menerima ID acara dan pesan ini. Hindari data tamu, identitas atau informasi
                    keuangan.
                </p>
                <button class="btn btn-primary" :disabled="busy">Kirim tiket</button>
            </div>
        </form>
        <div class="card wed-box" v-for="t in db.tickets" :key="t.id">
            <small>#{{ t.id }} · {{ t.created_at }} · {{ t.wedding_id }}</small>
            <p class="my-2">{{ t.message }}</p>
            <div v-if="t.reply" class="alert alert-info mb-0">{{ t.reply }}</div>
            <form
                v-else-if="admin"
                @submit.prevent="send({ action: 'reply', id: t.id, reply: replies[t.id] })"
            >
                <textarea
                    v-model="replies[t.id]"
                    class="form-control"
                    placeholder="Jawaban untuk pemilik"
                    maxlength="1500"
                    required
                ></textarea>
                <button class="btn btn-primary mt-2" :disabled="busy">Jawab tiket</button>
            </form>
            <small v-else>Menunggu jawaban</small>
        </div>
        <p v-if="!db.tickets.length">Belum ada tiket bantuan.</p>
    </template>
</template>
