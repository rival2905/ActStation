<script setup>
import { computed, ref } from 'vue'
import { rupiah, giftCost, bought, sum, exportRows } from './common'
const props = defineProps({ db: Object, gifts: Array, locked: Boolean, busy: Boolean, send: Function })
defineEmits(['edit', 'remove'])
const chosen = ref([]),
    pack = ref(''),
    search = ref(''),
    view = ref('list'),
    category = ref(''),
    psearch = ref('')
const products = computed(() => props.db.templates.filter((t) => t.kind === 'product'))
const packs = computed(() => props.db.templates.filter((t) => t.kind === 'package'))
const existing = (p) => props.gifts.some((i) => i.template_id === p.id)
const available = computed(() =>
    products.value.filter(
        (p) =>
            (!pack.value || packs.value.find((t) => t.id === pack.value)?.data.products.includes(p.id)) &&
            [p.name, p.data.category, p.data.brand]
                .join(' ')
                .toLowerCase()
                .includes(psearch.value.toLowerCase()),
    ),
)
const visible = computed(() =>
    props.gifts.filter(
        (g) =>
            (!category.value || g.data.category === category.value) &&
            [g.name, g.data.pic, g.data.box, g.data.status]
                .join(' ')
                .toLowerCase()
                .includes(search.value.toLowerCase()),
    ),
)
const cost = computed(() => sum(props.gifts, (g) => giftCost(g, true)))
const boughtRows = computed(() => props.gifts.filter(bought))
const remaining = computed(() => Number(props.db.event.details.giftBudget || 0) - cost.value)
const product = (g) => products.value.find((p) => p.id === g.template_id)
const source = (g) => (g.data.url || g.data.manual ? null : product(g)?.data)
const href = (g, slot) =>
    source(g).direct
        ? source(g)[slot]
        : '/api/v1/weddings/' + props.db.event.id + '/products/' + g.id + '/' + slot
async function add() {
    if (await props.send({ action: 'gifts', ids: chosen.value })) {
        chosen.value = []
        pack.value = ''
        psearch.value = ''
    }
}
</script>
<template>
    <div class="wed-box">
        <div class="wed-line">
            <h3>{{ boughtRows.length }} dari {{ gifts.length }} dipesan atau dibeli</h3>
            <b>{{ rupiah(cost) }}</b>
        </div>
        <progress :value="boughtRows.length" :max="gifts.length || 1" />
        <div class="wed-meta">
            <div><small>Alokasi</small><br />{{ rupiah(db.event.details.giftBudget) }}</div>
            <div>
                <small>Sudah dibayar</small><br />{{
                    rupiah(
                        sum(
                            gifts.filter((g) => g.data.paid),
                            (g) => giftCost(g, true),
                        ),
                    )
                }}
            </div>
            <div :class="{ 'text-danger': remaining < 0 && db.event.details.giftBudget != null }">
                <small>{{
                    db.event.details.giftBudget == null
                        ? 'Anggaran'
                        : remaining < 0
                          ? 'Melebihi anggaran'
                          : 'Sisa rencana'
                }}</small
                ><br />{{
                    db.event.details.giftBudget == null ? 'Belum diatur' : rupiah(Math.abs(remaining))
                }}
            </div>
        </div>
    </div>
    <details v-if="!locked" class="wed-box">
        <summary>Rekomendasi terbaru & paket</summary>
        <p class="mt-2">
            Pilih hanya yang dibutuhkan. Pilihan ini menambahkan barang tanpa mengganti daftar Anda.
        </p>
        <div class="wed-form">
            <select aria-label="Paket" class="form-select" v-model="pack" @change="chosen = []">
                <option value="">Semua produk</option>
                <option v-for="p in packs" :value="p.id">{{ p.name }}</option>
            </select>
            <input v-model="psearch" class="form-control" placeholder="Nama, kategori, atau merek" />
        </div>
        <button class="btn btn-link" @click="chosen = available.filter((p) => !existing(p)).map((p) => p.id)">
            Pilih semua yang tampil
        </button>
        <div v-for="p in available" class="wed-log wed-line">
            <label class="check"
                ><input type="checkbox" :disabled="existing(p)" v-model="chosen" :value="p.id" />
                {{ p.name }} · {{ rupiah(p.data.price) }} {{ existing(p) ? '✓' : '' }}</label
            >
            <small>{{ p.data.category }} {{ p.data.affiliate ? '· Afiliasi' : '' }}</small>
        </div>
        <button class="btn btn-primary mt-3" :disabled="busy || !chosen.length" @click="add">
            Tambahkan {{ chosen.length }} barang
        </button>
    </details>
    <div class="wed-actions">
        <button class="btn btn-primary" v-if="!locked" @click="$emit('edit', null)">+ Barang pribadi</button>
        <button class="btn btn-falcon-default" @click="view = view === 'grid' ? 'list' : 'grid'">
            {{ view === 'grid' ? 'Daftar' : 'Galeri' }}
        </button>
        <button
            class="btn btn-falcon-default"
            @click="exportRows(visible, 'Seserahan')"
            :disabled="!visible.length"
        >
            CSV
        </button>
    </div>
    <div class="wed-form">
        <input class="form-control" placeholder="Cari barang, status, PIC, atau box" v-model="search" />
        <select class="form-select" aria-label="Kategori" v-model="category">
            <option value="">Semua kategori</option>
            <option v-for="c in new Set(gifts.map((g) => g.data.category))">{{ c }}</option>
        </select>
    </div>
    <small v-if="gifts.some((g) => source(g)?.affiliate)"
        >ActStation dapat menerima komisi dari tautan bertanda afiliasi. Anda bebas mengganti atau menghapus
        tautan.</small
    >
    <div :class="view === 'grid' ? 'wed-cards' : 'wed-body'">
        <article class="wed-box" v-for="g in visible" :key="g.id">
            <img
                v-if="view === 'grid' && g.data.photo"
                :src="g.data.photo"
                loading="lazy"
                referrerpolicy="no-referrer"
                class="wed-img"
                alt=""
            />
            <div class="wed-line">
                <div>
                    <small
                        >{{ g.template_id ? 'Rekomendasi' : 'Pribadi' }} · {{ g.data.category }} ·
                        {{ g.data.status }} {{ g.data.paid ? '· Lunas' : '' }}</small
                    >
                    <h3>{{ g.name }}</h3>
                </div>
                <div>
                    <strong>{{ rupiah(giftCost(g, true)) }}</strong
                    ><br /><small>{{ g.data.qty }} × {{ rupiah(g.data.price) }} estimasi</small>
                </div>
            </div>
            <div class="mt-2">
                {{ [g.data.pic, g.data.box, g.data.decision, g.data.note].filter(Boolean).join(' · ') }}
            </div>
            <div class="wed-actions mt-2">
                <a v-if="g.data.url" :href="g.data.url" target="_blank" rel="noopener noreferrer"
                    >Link pribadi ↗</a
                >
                <template v-else-if="source(g)">
                    <template v-for="slot in ['url', 'alternative']"
                        ><a
                            v-if="source(g)[slot]"
                            :href="href(g, slot)"
                            target="_blank"
                            rel="sponsored noopener noreferrer"
                            >{{ slot === 'url' ? source(g).store || 'Lihat produk' : 'Alternatif' }}
                            {{ source(g).affiliate ? '· Afiliasi' : '' }} ↗</a
                        ></template
                    >
                </template>
                <a v-if="g.has_file" :href="'/api/v1/weddings/' + db.event.id + '/files/' + g.id">Bukti</a>
                <template v-if="!locked">
                    <button class="btn btn-sm btn-falcon-default" @click="$emit('edit', g)">Edit</button>
                    <button
                        class="btn btn-sm btn-falcon-default"
                        @click="
                            $emit('edit', {
                                name: g.name,
                                data: {
                                    ...g.data,
                                    status: 'Belum',
                                    actual: null,
                                    paid: false,
                                    discount: null,
                                    shipping: null,
                                },
                            })
                        "
                    >
                        Duplikat
                    </button>
                    <button class="btn btn-sm btn-outline-danger" @click="$emit('remove', g.id)">
                        Hapus
                    </button></template
                >
            </div>
        </article>
    </div>
    <div v-if="!visible.length" class="wed-box empty">Tidak ada barang yang sesuai.</div>
</template>
