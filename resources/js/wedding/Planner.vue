<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue'
import Editor from './Editor.vue'
import Calendar from './Calendar.vue'
import Overview from './Overview.vue'
import Gifts from './Gifts.vue'
import Scenarios from './Scenarios.vue'
import Views from './Views.vue'
import Operations from './Operations.vue'
import GuestImport from './GuestImport.vue'
import Reception from './Reception.vue'
import { request, labels, rupiah, dateText, exportRows, sum } from './common'
import './wedding.css'

const props = defineProps({ admin: Boolean, id: String })
const db = ref(null),
    busy = ref(false),
    error = ref(''),
    notice = ref(''),
    editor = ref(null),
    search = ref(''),
    tab = ref('home')
const base = props.admin ? '/admin' : props.id ? '/' + props.id : ''
const w = computed(() => db.value?.event)
const owner = computed(() => db.value?.role === 'owner')
const couple = computed(() => owner.value || db.value?.role === 'partner')
const locked = computed(() => !!w.value?.archived_at || w.value?.status === 'cancelled')
const statusNames = ['draft', 'planning', 'ready', 'live', 'completed', 'postponed', 'cancelled']
const status = ref(''),
    slug = ref(''),
    team = ref({ role: 'partner' }),
    time = ref(Date.now())
const menu = computed(() => {
    if (props.admin)
        return {
            Platform: ['home', 'weddings', 'partners', 'tickets', 'settings', 'activity'],
            Seserahan: ['category', 'product', 'package'],
            Templat: ['task', 'budget', 'document', 'run', 'theme', 'plan'],
        }
    if (!props.id) return { 'Wedding Planner': ['plans', 'directory', 'business'] }
    const groups = {
        Persiapan: ['home', 'task', 'calendar', 'event', 'board', 'document', 'gift'],
        Keuangan: ['budget', 'bill', 'payment', 'saving', 'vendor', 'orders'],
        'Hari H': ['invitation', 'guest', 'scanner', 'run', 'song'],
        Kenangan: ['album', 'present', 'review'],
        Pengelolaan: ['team', 'profile', 'activity'],
    }
    if (owner.value) groups.Pengelolaan.push('tickets')
    if (!couple.value)
        return { 'Tugas saya': db.value.role === 'gate' ? ['scanner'] : Object.keys(db.value.fields) }
    return groups
})
const items = computed(() => db.value?.items?.filter((i) => !i.deleted_at) || [])
const rows = (k) => items.value.filter((i) => i.kind === k)
const templates = (k) => db.value?.templates?.filter((i) => i.kind === k) || []
const shown = computed(() => {
    let list = props.admin ? templates(tab.value) : rows(tab.value)
    if (search.value)
        list = list.filter((i) =>
            [i.name, ...Object.values(i.data)].join(' ').toLowerCase().includes(search.value.toLowerCase()),
        )
    if (!props.admin && ['task', 'event', 'run', 'payment', 'saving'].includes(tab.value))
        list.sort((a, b) =>
            ((a.data.date || 'z') + (a.data.time || '')).localeCompare(
                (b.data.date || 'z') + (b.data.time || ''),
            ),
        )
    return list
})
const writable = computed(() => props.admin || (!locked.value && !['vendor', 'gate'].includes(db.value.role)))
const collection = computed(() => db.value?.fields?.[tab.value])
const go = (t) => {
    location.hash = t
    tab.value = t
}
function navigate() {
    if (!db.value) return
    const tabs = Object.values(menu.value).flat()
    const hash = location.hash.substring(1)
    tab.value = tabs.includes(hash) ? hash : tabs[0]
}
watch(tab, () => {
    search.value = ''
    notice.value = ''
    error.value = ''
})
function sync(data) {
    db.value = data
    status.value = data.event?.status
    slug.value = data.event?.slug
    navigate()
}
async function load() {
    if (busy.value) return
    busy.value = true
    error.value = ''
    try {
        sync(await request(base))
    } catch (e) {
        error.value = e.message
    } finally {
        busy.value = false
    }
}
async function send(body, path = base) {
    if (busy.value) return
    error.value = ''
    if (
        body.action === 'item' &&
        body.kind === 'guest' &&
        !body.id &&
        rows('guest').some(
            (g) => g.name.toLowerCase() === body.name.toLowerCase() && g.data.session === body.data.session,
        ) &&
        !confirm('Nama ini sudah ada di sesi yang sama. Tetap tambahkan undangan lain?')
    )
        return false
    notice.value = ''
    busy.value = true
    try {
        const result = await request(path, w.value ? { revision: w.value.revision, ...body } : body)
        if (body.action === 'create') {
            location.assign('/panel/weddings/' + result.id)
            return
        }
        if (['accept', 'refuse'].includes(body.action)) {
            sync(await request(''))
        } else sync(result)
        editor.value = null
        team.value = { role: 'partner' }
        notice.value = 'Perubahan tersimpan.'
        return true
    } catch (e) {
        error.value = e.message
        return false
    } finally {
        busy.value = false
    }
}
const save = (form) => send(form, form.action === 'register' ? '/business' : base)
const ask = (message, body, path = base) => {
    if (confirm(message)) send(body, path)
}
function edit(row, kind = tab.value, action = props.admin ? 'template' : 'item') {
    const schema = ['create', 'profile'].includes(action)
        ? db.value.profile
        : action === 'register'
          ? db.value.businessFields
          : db.value.fields[kind]
    const data = {}
    for (const [k, f] of Object.entries(schema)) {
        data[k] =
            (Array.isArray(row?.data?.[k]) ? [...row.data[k]] : row?.data?.[k]) ??
            (f[1] === 'products'
                ? []
                : f[1] === 'qty'
                  ? 1
                  : f[1] === 'check'
                    ? false
                    : f[1] === 'color'
                      ? '#285b50'
                      : f[1] === 'select' && f[2]
                        ? f[3][0]
                        : null)
    }
    const value = { action, name: row?.name ?? '', data }
    if (['template', 'item', 'register'].includes(action)) value.kind = kind
    if (['template', 'item'].includes(action) && row) value.id = row.id
    if (action === 'template')
        Object.assign(value, {
            active: row?.active ?? true,
            is_default: row?.is_default ?? false,
            ...(row ? { version: row.version } : {}),
        })
    if (!row && db.value.role === 'family') data[kind === 'guest' ? 'group' : 'pic'] = db.value.scope
    if (action === 'item' && kind === 'guest' && !row && !data.session) data.session = 'Resepsi'
    if (action === 'create') value.package = templates('package').find((p) => p.is_default)?.id || 0
    editor.value = {
        value,
        fields: schema,
        title: action === 'create' ? 'Buat pernikahan' : (row ? 'Ubah ' : 'Tambah ') + labels[kind],
    }
    error.value = ''
}
function moderate(body) {
    const reason = prompt('Tuliskan alasan tindakan ini (tercatat di audit).')
    if (reason?.trim()) send({ ...body, reason })
}
function closeEditor() {
    editor.value = null
    error.value = ''
}
function changeStatus(s = status.value) {
    ask(
        ['cancelled', 'archive'].includes(s)
            ? 'Tutup undangan dan cabut akses tim selain pasangan? Data tetap tersimpan.'
            : 'Ubah status menjadi ' + labels[s] + '?',
        { action: 'status', status: s },
    )
}
async function copyGuest(i) {
    const url = location.origin + '/w/' + w.value.slug + '/' + i.pass
    try {
        await navigator.clipboard.writeText(url)
        notice.value = 'Tautan undangan disalin.'
    } catch {
        prompt('Salin tautan ini', url)
    }
}
function offer(lead) {
    const offer = prompt('Rincian penawaran untuk klien')
    if (!offer) return
    const price = prompt('Nilai penawaran (Rp)')
    if (price) send({ action: 'offer', id: lead.id, price, offer }, '/business')
}
function inquiry(p) {
    const date = prompt('Tanggal layanan (YYYY-MM-DD)', w.value.date || '')
    if (!date) return
    const message = prompt('Pesan dan kontak yang ingin Anda bagikan kepada ' + p.name)
    if (message) send({ action: 'request', date, message, id: p.id })
}
function display(i, key, field) {
    const val = i.data[key]
    if (field[1] === 'money') return rupiah(val)
    if (field[1] === 'date') return dateText(val)
    if (field[1] === 'check') return val ? 'Ya' : 'Tidak'
    if (field[1] === 'bill') return rows('bill').find((b) => b.id == val)?.name
    if (field[1] === 'products') return val.length + ' produk'
    return val
}
const timer = (i) => {
    const t =
        (i.data.elapsed || 0) +
        (i.data.started ? Math.max(0, Math.floor(time.value / 1000) - i.data.started) : 0)
    return Math.floor(t / 60) + ' m ' + (t % 60) + ' dtk'
}
let interval, refresh
onMounted(() => {
    load()
    window.addEventListener('hashchange', navigate)
    interval = setInterval(() => (time.value = Date.now()), 1000)
    refresh = setInterval(async () => {
        if (
            !props.id ||
            busy.value ||
            editor.value ||
            document.hidden ||
            !['home', 'run', 'scanner', 'guest'].includes(tab.value) ||
            error.value
        )
            return
        const rev = w.value?.revision
        try {
            const data = await request(base)
            if (!editor.value && !busy.value && w.value?.revision === rev && data.event.revision !== rev)
                sync(data)
        } catch (e) {
            if (!busy.value) {
                error.value = e.message
                db.value = null
            }
        }
    }, 15000)
})
onBeforeUnmount(() => {
    clearInterval(interval)
    clearInterval(refresh)
    window.removeEventListener('hashchange', navigate)
})
</script>
<template>
    <div class="wed">
        <header class="card overflow-hidden mb-3">
            <div
                class="bg-holder bg-card"
                style="background-image: url('/assets/img/icons/spot-illustrations/corner-4.png')"
            ></div>
            <div class="card-body position-relative wed-line py-3">
                <div>
                    <a v-if="id" href="/panel/weddings">‹ Pernikahan saya</a>
                    <small v-else class="text-primary fw-semi-bold"
                        >ACTSTATION &nbsp; / &nbsp; {{ admin ? 'ADMIN' : 'LIFESTYLE' }}</small
                    >
                    <h1 class="fs-6 my-1 text-900">
                        {{ w?.name || (admin ? 'Kelola Wedding' : 'Wedding Planner') }}
                    </h1>
                    <div v-if="w" class="fs-10">
                        {{ dateText(w.date) }}
                        <span class="badge rounded-pill badge-subtle-primary mx-1">{{
                            w.archived_at ? 'Diarsipkan' : labels[w.status]
                        }}</span>
                        {{ labels[db.role] }}
                    </div>
                    <div v-else>
                        {{
                            admin
                                ? 'Templat, mitra, dan publikasi undangan'
                                : 'Persiapan, anggaran, dan hari istimewa Anda'
                        }}
                    </div>
                </div>
                <button
                    v-if="db && !admin && !id"
                    class="btn btn-primary"
                    @click="edit(null, 'profile', 'create')"
                >
                    + Buat pernikahan
                </button>
                <button
                    v-else-if="db && owner && !locked && w.status === 'draft'"
                    class="btn btn-primary"
                    @click="send({ action: 'status', status: 'planning' })"
                >
                    Mulai persiapan
                </button>
                <img
                    v-else-if="db"
                    class="d-none d-sm-block me-3"
                    alt=""
                    height="76"
                    :src="'/assets/img/icons/spot-illustrations/gifts.png'"
                />
            </div>
        </header>
        <div v-if="error && !editor" role="alert" class="alert alert-danger">
            {{ error }} <button class="btn btn-sm btn-falcon-default" @click="load">Muat ulang</button>
        </div>
        <div v-if="notice" class="wed-toast" role="status">
            {{ notice }} <button class="btn-close ms-2" aria-label="Tutup" @click="notice = ''"></button>
        </div>
        <div v-if="!db && busy" class="card p-4">Memuat…</div>
        <div v-if="db" class="wed-layout">
            <nav class="wed-nav card" aria-label="Navigasi Wedding">
                <select
                    class="form-select"
                    aria-label="Halaman"
                    :value="tab"
                    @change="go($event.target.value)"
                >
                    <optgroup v-for="(tabs, group) in menu" :key="group" :label="group">
                        <option v-for="t in tabs" :key="t" :value="t">{{ labels[t] }}</option>
                    </optgroup>
                </select>
                <div v-for="(tabs, group) in menu" :key="group">
                    <small>{{ group }}</small>
                    <a v-for="t in tabs" :key="t" :href="'#' + t" :aria-current="t === tab ? 'page' : null">{{
                        labels[t]
                    }}</a>
                </div>
            </nav>
            <div class="wed-body">
                <div class="wed-line">
                    <h2>{{ labels[tab] }}</h2>
                    <button class="btn btn-sm btn-falcon-default" :disabled="busy" @click="load">
                        Perbarui
                    </button>
                </div>
                <p v-if="locked" class="alert alert-warning">
                    Mode baca. Pemilik dapat memulihkan acara melalui Pengaturan.
                </p>
                <Operations
                    v-if="['settings', 'tickets'].includes(tab)"
                    :db="db"
                    :admin="admin"
                    :tab="tab"
                    :busy="busy"
                    :locked="locked"
                    :send="send"
                />
                <Calendar v-if="tab === 'calendar'" :items="items" @go="go" />
                <Overview v-if="tab === 'home'" :db="db" :admin="admin" :items="items" @go="go" />
                <template v-if="tab === 'plans'">
                    <div v-if="!db.events.length" class="card wed-box empty align-items-center">
                        <img
                            class="mb-3"
                            width="145"
                            alt=""
                            :src="'/assets/img/icons/spot-illustrations/gifts.png'"
                        />
                        <h3>Mulai dari tanggal atau ide pertama</h3>
                        <p>Isi nama pasangan sekarang. Lokasi, tanggal dan anggaran bisa menyusul.</p>
                        <button class="btn btn-primary" @click="edit(null, 'profile', 'create')">
                            Buat draf pernikahan
                        </button>
                    </div>
                    <div class="wed-cards">
                        <article v-for="event in db.events" :key="event.id" class="card wed-box">
                            <small
                                >{{ labels[event.role] }} ·
                                {{
                                    event.pending
                                        ? 'Undangan kolaborasi'
                                        : event.archived_at
                                          ? 'Arsip'
                                          : labels[event.status]
                                }}</small
                            >
                            <h3 class="mt-2">{{ event.name }}</h3>
                            <p>{{ dateText(event.date) }}</p>
                            <div v-if="event.pending" class="wed-actions">
                                <button
                                    v-for="a in ['accept', 'refuse']"
                                    class="btn btn-falcon-default"
                                    @click="send({ action: a, revision: event.revision }, '/' + event.id)"
                                >
                                    {{ a === 'accept' ? 'Terima' : 'Tolak' }}
                                </button>
                            </div>
                            <a v-else class="btn btn-primary" :href="'/panel/weddings/' + event.id"
                                >Buka pernikahan →</a
                            >
                        </article>
                    </div>
                    <article v-for="p in templates('plan')" class="card wed-box">
                        <b>{{ p.name }} · {{ rupiah(p.data.price) }}</b>
                        <div>{{ p.data.note }}</div>
                    </article>
                </template>
                <template v-if="tab === 'weddings'">
                    <input class="form-control" placeholder="Cari ID acara" v-model="search" />
                    <article
                        class="card wed-box flex-row wed-line"
                        v-for="event in db.events.filter((e) => e.id.includes(search))"
                    >
                        <div>
                            <small>{{ event.id }}</small>
                            <h3>
                                {{ dateText(event.date) }} ·
                                {{ event.archived_at ? 'Arsip' : labels[event.status] }}
                            </h3>
                            {{ event.suspension || (event.published ? 'Terbit' : 'Privat') }}
                        </div>
                        <button
                            class="btn btn-falcon-default"
                            @click="
                                moderate({
                                    action: 'moderate',
                                    wedding: event.id,
                                    suspend: !event.suspension,
                                })
                            "
                        >
                            {{ event.suspension ? 'Pulihkan' : 'Tangguhkan' }} publikasi
                        </button>
                    </article>
                    <p v-if="!db.events.length">Belum ada acara.</p>
                </template>
                <template v-if="tab === 'activity'">
                    <article class="card wed-box">
                        <div class="wed-log" v-for="log in admin ? db.log : db.activity" :key="log.id">
                            <small>{{ log.created_at }} · Akun #{{ log.actor_id }}</small>
                            <div>{{ log.action }} {{ log.reason }}</div>
                        </div>
                        <p v-if="!(admin ? db.log : db.activity).length">Belum ada aktivitas.</p>
                    </article>
                </template>
                <template v-if="tab === 'profile'">
                    <section class="card wed-box">
                        <h3>Informasi acara</h3>
                        <p>
                            {{ w.name }} · {{ w.details.city }} · {{ dateText(w.date) }}<br /><small
                                >ID {{ w.id }}</small
                            >
                        </p>
                        <button
                            v-if="!locked"
                            class="btn btn-primary"
                            @click="edit({ name: w.name, data: w.details }, 'profile', 'profile')"
                        >
                            Ubah detail
                        </button>
                    </section>
                    <section v-if="owner" class="card wed-box">
                        <h3>Status acara</h3>
                        <div class="wed-actions mt-3" v-if="!w.archived_at">
                            <select class="form-select w-auto" v-model="status">
                                <option
                                    v-for="s in statusNames.filter(
                                        (s) => s !== 'draft' || w.status === 'draft',
                                    )"
                                    :value="s"
                                    :disabled="s === 'draft'"
                                >
                                    {{ labels[s] }}
                                </option>
                            </select>
                            <button
                                class="btn btn-primary"
                                :disabled="status === w.status"
                                @click="changeStatus()"
                            >
                                Simpan status
                            </button>
                            <button class="btn btn-falcon-default" @click="changeStatus('archive')">
                                Arsipkan
                            </button>
                        </div>
                        <button
                            v-else
                            class="btn btn-primary"
                            @click="send({ action: 'status', status: 'restore' })"
                        >
                            Pulihkan arsip
                        </button>
                        <p class="mt-3 mb-0">
                            Arsip dan pembatalan menutup undangan dan mencabut akses tim selain pasangan.
                            Kontrak dan pembayaran tetap tercatat.
                        </p>
                    </section>
                </template>
                <template v-if="tab === 'team'">
                    <form
                        v-if="owner && !locked"
                        class="card wed-box wed-form"
                        @submit.prevent="send({ ...team, action: 'invite' })"
                    >
                        <label
                            >Email akun ActStation<input
                                required
                                type="email"
                                class="form-control"
                                v-model="team.email"
                        /></label>
                        <label
                            >Peran<select class="form-select" v-model="team.role">
                                <option v-for="r in ['partner', 'wo', 'family', 'vendor', 'gate']" :value="r">
                                    {{ labels[r] }}
                                </option>
                            </select></label
                        >
                        <label v-if="['family', 'vendor', 'gate'].includes(team.role)" class="wide"
                            >{{
                                team.role === 'gate'
                                    ? 'Sesi / lokasi sesuai daftar tamu'
                                    : team.role === 'family'
                                      ? 'Nama kelompok keluarga dan penanggung jawab'
                                      : 'Nama penanggung jawab pada tugas dan rundown'
                            }}<input class="form-control" required v-model="team.scope"
                        /></label>
                        <p class="wide">
                            Undangan masuk ke menu Wedding Planner akun tujuan. Pasangan mendapat akses
                            bersama ke keuangan dan tamu. Berkas dokumen pribadi tetap dibatasi.
                        </p>
                        <button class="btn btn-primary" :disabled="busy">Undang di panel</button>
                    </form>
                    <div class="card wed-box flex-row wed-line" v-for="m in db.members">
                        <div>
                            {{ m.name }} · {{ labels[m.role] }} {{ m.scope }}<br /><small>{{
                                m.accepted_at ? 'Aktif' : 'Menunggu konfirmasi'
                            }}</small>
                        </div>
                        <button
                            v-if="owner && !locked"
                            class="btn btn-falcon-default"
                            @click="ask('Cabut akses anggota?', { action: 'revoke', id: m.id })"
                        >
                            Cabut akses
                        </button>
                    </div> </template
                ><template v-if="tab === 'invitation'">
                    <article class="card wed-box">
                        <small>{{ w.suspension ? 'Ditangguhkan' : w.published ? 'Terbit' : 'Privat' }}</small>
                        <h3>{{ w.name }}</h3>
                        <p>{{ w.details.greeting }}</p>
                        <p v-if="w.suspension">{{ w.suspension }}</p>
                        <p>
                            Nama, lokasi, cerita, sampul, peta, busana dan kegiatan yang ditandai publik akan
                            terlihat di undangan. RSVP menggunakan tautan pribadi tiap tamu.
                        </p>
                        <button
                            v-if="!locked"
                            class="btn btn-falcon-default mb-3"
                            @click="edit({ name: w.name, data: w.details }, 'profile', 'profile')"
                        >
                            Ubah isi dan tema
                        </button>
                        <form
                            v-if="owner && !locked"
                            @submit.prevent="
                                ask(
                                    w.published
                                        ? 'Tutup akses publik dan semua tautan RSVP?'
                                        : 'Terbitkan undangan di alamat ini?',
                                    { action: 'publish', published: !w.published, slug },
                                )
                            "
                        >
                            <label class="d-block"
                                >Alamat undangan <span>/w/</span
                                ><input
                                    required
                                    class="form-control"
                                    v-model="slug"
                                    :disabled="w.published"
                                    pattern="[a-z0-9]+(-[a-z0-9]+)*"
                            /></label>
                            <button class="btn btn-primary mt-2" :disabled="!!w.suspension && !w.published">
                                {{ w.published ? 'Tarik publikasi' : 'Terbitkan' }}
                            </button>
                        </form>
                        <a
                            v-if="w.published && !w.suspension"
                            class="btn btn-link"
                            target="_blank"
                            :href="'/w/' + w.slug"
                            >Buka undangan ↗</a
                        >
                    </article>
                </template>
                <template v-if="['partners', 'directory', 'business', 'orders'].includes(tab)">
                    <div v-if="tab === 'business'" class="wed-actions">
                        <button
                            v-for="kind in ['wo', 'vendor']"
                            class="btn btn-primary"
                            @click="
                                edit(
                                    db.mine.find((m) => m.kind === kind),
                                    kind,
                                    'register',
                                )
                            "
                        >
                            {{ db.mine.find((m) => m.kind === kind) ? 'Ubah' : 'Daftar' }} {{ labels[kind] }}
                        </button>
                        <small
                            >Perubahan profil diajukan kembali untuk verifikasi. Kontak dan paket yang
                            disetujui tampil di direktori.</small
                        >
                    </div>
                    <input
                        class="form-control"
                        v-model="search"
                        placeholder="Cari nama, kategori, atau kota"
                    />
                    <div class="wed-cards">
                        <article
                            v-for="p in (db.partners || (tab === 'business' ? db.mine : db.directory)).filter(
                                (p) =>
                                    [p.name, p.data.category, p.data.city]
                                        .join(' ')
                                        .toLowerCase()
                                        .includes(search.toLowerCase()),
                            )"
                            :key="p.id"
                            class="card wed-box"
                        >
                            <small
                                >{{ labels[p.kind] }} · {{ p.data.city }} ·
                                {{ labels[p.status] || 'Terverifikasi' }}</small
                            >
                            <h3 class="mt-2">{{ p.name }}</h3>
                            <p>
                                {{ p.data.category }} · Mulai {{ rupiah(p.data.price) }}<br />{{
                                    p.data.note
                                }}
                            </p>
                            <div>
                                {{ p.data.contact }}
                                <a v-if="p.data.url" :href="p.data.url" target="_blank" rel="noreferrer"
                                    >Portofolio ↗</a
                                >
                            </div>
                            <div v-if="p.reason" class="mt-2">{{ p.reason }}</div>
                            <div class="wed-actions mt-3" v-if="admin">
                                <button
                                    class="btn btn-sm btn-falcon-default"
                                    v-for="s in ['approved', 'rejected', 'suspended']"
                                    @click="moderate({ action: 'verify', status: s, id: p.id })"
                                >
                                    {{ labels[s] }}
                                </button>
                            </div>
                            <button v-if="owner && !locked" class="btn btn-primary mt-2" @click="inquiry(p)">
                                Minta penawaran
                            </button>
                        </article>
                    </div>
                    <p v-if="!(db.partners || (tab === 'business' ? db.mine : db.directory)).length">
                        Belum ada mitra di sini.
                    </p>
                    <template v-if="['orders', 'business'].includes(tab)">
                        <h3>{{ tab === 'orders' ? 'Permintaan saya' : 'Permintaan klien' }}</h3>
                        <p v-if="!(db.orders || db.leads).length">Belum ada permintaan.</p>
                        <article class="card wed-box" v-for="o in db.orders || db.leads" :key="o.id">
                            <small>#{{ o.id }} · {{ dateText(o.date) }} · {{ labels[o.status] }}</small>
                            <h3>
                                {{
                                    [...(db.mine || []), ...db.directory].find((p) => p.id === o.partner_id)
                                        ?.name || 'Mitra #' + o.partner_id
                                }}
                            </h3>
                            <p>{{ o.message }}</p>
                            <p v-if="o.offer">{{ rupiah(o.price) }} · {{ o.offer }}</p>
                            <div v-if="tab === 'business' && o.status === 'requested'" class="wed-actions">
                                <button class="btn btn-primary" @click="offer(o)">Kirim penawaran</button
                                ><button
                                    class="btn btn-falcon-default"
                                    @click="
                                        ask('Tolak permintaan?', { action: 'reject', id: o.id }, '/business')
                                    "
                                >
                                    Tolak
                                </button>
                            </div>
                            <div
                                v-if="owner && !locked && ['requested', 'offered'].includes(o.status)"
                                class="wed-actions"
                            >
                                <button
                                    class="btn btn-primary"
                                    v-if="o.status === 'offered'"
                                    @click="
                                        ask(
                                            'Sepakati jadwal dan buat tagihan ' +
                                                rupiah(o.price) +
                                                '? Tidak ada transfer uang otomatis.',
                                            { action: 'book', id: o.id },
                                        )
                                    "
                                >
                                    Sepakati penawaran
                                </button>
                                <button
                                    class="btn btn-falcon-default"
                                    @click="ask('Batalkan permintaan?', { action: 'decline', id: o.id })"
                                >
                                    Batalkan
                                </button>
                            </div>
                        </article>
                    </template>
                </template>
                <Scenarios
                    v-if="tab === 'budget' && !admin"
                    :db="db"
                    :send="send"
                    :busy="busy"
                    :locked="locked"
                />
                <GuestImport
                    v-if="(tab === 'guest' && couple && !locked) || (tab === 'product' && admin)"
                    :admin="admin"
                    :send="send"
                    :busy="busy"
                />
                <Reception
                    v-if="tab === 'scanner' || (!admin && tab === 'guest')"
                    :db="db"
                    :guests="rows('guest')"
                    :scanner="tab === 'scanner'"
                    :busy="busy"
                    :send="send"
                    :locked="locked"
                />
                <Gifts
                    v-if="tab === 'gift'"
                    :db="db"
                    :gifts="rows('gift')"
                    :locked="locked"
                    :send="send"
                    :busy="busy"
                    @edit="edit($event)"
                    @remove="ask('Hapus dari daftar pribadi?', { action: 'remove', id: $event })"
                />
                <template v-if="collection && tab !== 'gift'">
                    <div class="wed-actions">
                        <input
                            placeholder="Cari…"
                            aria-label="Cari"
                            class="form-control"
                            style="flex: 1; min-width: 120px"
                            v-model="search"
                        />
                        <button v-if="writable" class="btn btn-primary" @click="edit(null)">+ Tambah</button>
                        <button
                            v-if="shown.length && (admin || couple)"
                            class="btn btn-falcon-default"
                            @click="exportRows(shown, labels[tab])"
                        >
                            CSV
                        </button>
                    </div>
                    <p v-if="tab === 'product'">
                        Perubahan tautan bawaan berlaku untuk barang yang masih memakai rekomendasi. Tautan
                        pribadi tetap dipertahankan.
                    </p>
                    <p v-if="tab === 'package'">
                        Paket bawaan mengisi daftar awal pernikahan baru. Perubahan paket tidak menimpa daftar
                        lama.
                    </p>
                    <p v-if="tab === 'run' && !admin && w.status !== 'live'">
                        Kontrol waktu aktif saat status acara Berlangsung.
                    </p>
                    <p v-if="tab === 'bill'">
                        Catat kontrak di luar seserahan. Pembayaran dicatat per termin melalui menu
                        Pembayaran.
                    </p>
                    <p v-if="tab === 'document'">
                        Periksa persyaratan sesuai wilayah Anda. Lampiran pribadi hanya dibagikan bila Anda
                        mengizinkan.
                    </p>
                    <p v-if="tab === 'budget' && admin">
                        Total alokasi aktif ·
                        {{
                            sum(
                                templates('budget').filter((t) => t.active),
                                (i) => i.data.percent,
                            )
                        }}%
                    </p>
                    <div v-if="!shown.length" class="card wed-box empty">Belum ada data yang sesuai.</div>
                    <Views
                        :key="tab"
                        :rows="shown"
                        :kind="admin ? '' : tab"
                        :write="writable"
                        @edit="edit($event)"
                    >
                        <article class="card wed-box" v-for="i in shown" :key="i.id">
                            <div class="wed-line">
                                <div>
                                    <small v-if="admin"
                                        >{{ i.active ? 'Terbit' : 'Nonaktif' }} · v{{ i.version }}
                                        {{ i.is_default ? '· Bawaan' : '' }}</small
                                    >
                                    <small
                                        v-if="
                                            !admin &&
                                            tab === 'task' &&
                                            i.data.status !== 'Selesai' &&
                                            i.data.date &&
                                            i.data.date < new Date().toLocaleDateString('sv-SE')
                                        "
                                        class="text-danger"
                                        >Terlambat</small
                                    >
                                    <h3>{{ i.name }}</h3>
                                </div>
                                <div class="wed-actions">
                                    <a
                                        class="btn btn-sm btn-falcon-default"
                                        v-if="i.has_file"
                                        :href="'/api/v1/weddings/' + id + '/files/' + i.id"
                                        >Unduh</a
                                    >
                                    <template
                                        v-if="
                                            writable &&
                                            !(tab === 'document' && i.has_file && i.creator_id !== db.me)
                                        "
                                    >
                                        <button class="btn btn-sm btn-falcon-default" @click="edit(i)">
                                            Edit
                                        </button>
                                        <button
                                            v-if="!admin"
                                            class="btn btn-sm btn-outline-danger"
                                            @click="
                                                ask('Pindahkan ke daftar terhapus?', {
                                                    action: 'remove',
                                                    id: i.id,
                                                })
                                            "
                                        >
                                            Hapus
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <div class="wed-meta">
                                <template v-for="(field, key) in collection" :key="key"
                                    ><div v-if="i.data[key] != null && i.data[key] !== ''">
                                        <small>{{ field[0] }}</small
                                        ><br />
                                        <a
                                            v-if="field[1] === 'url'"
                                            :href="i.data[key]"
                                            target="_blank"
                                            rel="noreferrer"
                                            >Buka ↗</a
                                        >
                                        <span v-else>{{ display(i, key, field) }}</span>
                                    </div></template
                                >
                                <div v-if="tab === 'product'">
                                    <small>Terpilih · Klik</small>
                                    <div>
                                        {{ db.stats.find((s) => s.template_id === i.id)?.total || 0 }} ·
                                        {{ i.clicks }}
                                    </div>
                                </div>
                                <div v-if="tab === 'bill'">
                                    <small>Sisa tagihan</small>
                                    <div>
                                        {{
                                            rupiah(
                                                i.data.amount -
                                                    sum(
                                                        rows('payment').filter((r) => r.data.bill === i.id),
                                                        (r) => r.data.amount,
                                                    ),
                                            )
                                        }}
                                    </div>
                                </div>
                            </div>
                            <div v-if="tab === 'run' && !admin" class="wed-actions mt-3">
                                <b>{{ labels[i.data.mode] || 'Terjadwal' }} · {{ timer(i) }}</b>
                                <template v-if="w.status === 'live' && writable">
                                    <button
                                        v-for="mode in i.data.mode === 'start'
                                            ? ['pause', 'finish']
                                            : ['start', 'skip', 'reset']"
                                        class="btn btn-sm btn-falcon-default"
                                        @click="send({ action: 'control', id: i.id, mode })"
                                    >
                                        {{ labels[mode] }}
                                    </button>
                                </template>
                            </div>
                            <template v-if="tab === 'guest'">
                                <p class="mt-3">
                                    RSVP · {{ i.data.attending ?? 'Belum dijawab' }}　Hadir ·
                                    {{ i.data.checked || 0 }}　{{ i.data.souvenir ? 'Suvenir diambil' : '' }}
                                </p>
                                <div v-if="i.data.wish">{{ i.data.wish }}</div>
                                <div class="wed-actions" v-if="couple && w.published && !w.suspension">
                                    <a :href="'/w/' + w.slug + '/' + i.pass" target="_blank"
                                        >Undangan personal ↗</a
                                    >
                                    <button class="btn btn-falcon-default btn-sm" @click="copyGuest(i)">
                                        Salin tautan
                                    </button>
                                    <button
                                        class="btn btn-falcon-default btn-sm"
                                        @click="
                                            ask('Batalkan kode dan tautan lama?', {
                                                action: 'resetPass',
                                                id: i.id,
                                            })
                                        "
                                    >
                                        Ganti QR
                                    </button>
                                </div>
                            </template>
                        </article></Views
                    >
                </template>
                <details
                    v-if="
                        couple &&
                        !locked &&
                        collection &&
                        db.items.some((i) => i.deleted_at && i.kind === tab)
                    "
                    class="card wed-box"
                >
                    <summary>Terhapus</summary>
                    <div
                        class="wed-line mt-3"
                        v-for="i in db.items.filter((i) => i.deleted_at && i.kind === tab)"
                        :key="i.id"
                    >
                        {{ i.name
                        }}<button
                            class="btn btn-falcon-default"
                            @click="send({ action: 'restoreItem', id: i.id })"
                        >
                            Pulihkan
                        </button>
                    </div>
                </details>
            </div>
        </div>
        <Editor
            v-if="editor"
            :db="db"
            :model="editor"
            :error="error"
            :busy="busy"
            @close="closeEditor"
            @save="save"
        />
    </div>
</template>
