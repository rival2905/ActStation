<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { labels, rupiah } from './common'
const props = defineProps({ model: Object, db: Object, busy: Boolean, error: String })
const emit = defineEmits(['save', 'close'])
const dialog = ref()
const step = ref(0)
const form = props.model.value
const create = form.action === 'create'
const templates = (k) => (props.db.templates || []).filter((t) => t.kind === k)
const wizard = [
    ['city', 'date', 'venue', 'zone'],
    ['concept', 'count'],
    ['budget', 'giftBudget', 'goal', 'opening'],
    ['theme', 'cover', 'map', 'dress', 'deadline', 'greeting', 'story', 'reminders'],
    [],
]
const pages = ['Pasangan & tanggal', 'Konsep', 'Anggaran', 'Undangan', 'Seserahan']
const fields = computed(() =>
    Object.entries(props.model.fields || {}).filter(
        ([key]) =>
            (!create || wizard[step.value].includes(key)) &&
            (key !== 'reminders' || props.db.role !== 'partner'),
    ),
)
const pack = computed(() => templates('package').find((t) => t.id === form.package))
const options = (key, field) => {
    if (field[1] === 'bill') return props.db.items.filter((r) => r.kind === 'bill' && !r.deleted_at)
    if (field[1] === 'theme') return templates('theme')
    return field[3]?.map((name) => ({ id: name, name }))
}
function submit() {
    if (create && step.value < 4) {
        step.value++
        dialog.value.scrollTop = 0
        return
    }
    emit('save', form)
}
onMounted(() => dialog.value.showModal())
onBeforeUnmount(() => dialog.value?.close())
</script>
<template>
    <dialog ref="dialog" class="wed-dialog" @cancel.prevent="!busy && emit('close')">
        <form @submit.prevent="submit">
            <div class="wed-line">
                <h3>{{ model.title }}</h3>
                <button
                    type="button"
                    class="btn-close"
                    aria-label="Tutup"
                    :disabled="busy"
                    @click="emit('close')"
                ></button>
            </div>
            <div v-if="create" class="my-3">
                <ul class="nav justify-content-between nav-wizard">
                    <li class="nav-item" v-for="(page, n) in pages" :key="page">
                        <button
                            type="button"
                            :disabled="n > step"
                            @click="step = n"
                            class="nav-link"
                            :class="{ active: n === step, done: n < step }"
                            :aria-label="page"
                        >
                            <span class="nav-item-circle-parent"
                                ><span class="nav-item-circle">{{ n + 1 }}</span></span
                            >
                        </button>
                    </li>
                </ul>
                <div class="progress mb-2" style="height: 4px">
                    <div class="progress-bar" :style="{ width: (step + 1) * 20 + '%' }"></div>
                </div>
                <small class="fw-semi-bold">{{ step + 1 }} / 5 · {{ pages[step] }}</small>
            </div>
            <div class="wed-form">
                <label v-if="'name' in form && (!create || !step)" class="wide"
                    >{{ ['profile', 'create'].includes(form.action) ? 'Nama kedua pasangan' : 'Nama' }} *
                    <input
                        class="form-control"
                        required
                        v-model.trim="form.name"
                        maxlength="120"
                        :placeholder="create ? 'Contoh, Dara & Bima' : ''"
                /></label>
                <template v-for="[key, field] in fields" :key="key">
                    <label v-if="field[1] === 'check'" class="check"
                        ><input type="checkbox" v-model="form.data[key]" /> {{ field[0] }}</label
                    >
                    <fieldset v-else-if="field[1] === 'products'" class="wide">
                        <legend class="fs-9">Pilih produk · {{ form.data.products.length }} dipilih</legend>
                        <label class="check" v-for="t in templates('product')" :key="t.id"
                            ><input type="checkbox" v-model="form.data.products" :value="t.id" />
                            {{ t.name }} · {{ rupiah(t.data.price) }}
                            {{ t.active ? '' : '(nonaktif)' }}</label
                        >
                    </fieldset>
                    <label v-else :class="{ wide: ['url', 'textarea'].includes(field[1]) }"
                        >{{ field[0] }} {{ field[2] ? '*' : '' }}
                        <select
                            v-if="['theme', 'bill', 'select'].includes(field[1])"
                            class="form-select"
                            v-model="form.data[key]"
                            :required="field[2]"
                        >
                            <option :value="null">Pilih…</option>
                            <option v-for="o in options(key, field)" :key="o.id" :value="o.id">
                                {{ o.name }}
                            </option>
                        </select>
                        <textarea
                            v-else-if="field[1] === 'textarea'"
                            class="form-control"
                            rows="3"
                            v-model="form.data[key]"
                            :required="field[2]"
                            maxlength="1800"
                        ></textarea>
                        <input
                            v-else-if="['money', 'qty', 'percent', 'offset'].includes(field[1])"
                            class="form-control"
                            type="number"
                            :min="field[1] === 'offset' ? -1825 : field[1] === 'qty' ? 1 : 0"
                            :max="field[1] === 'percent' ? 100 : undefined"
                            v-model.number="form.data[key]"
                            :required="field[2]"
                        />
                        <input
                            v-else
                            class="form-control"
                            :type="field[1] === 'category' ? 'text' : field[1] || 'text'"
                            :list="field[1] === 'category' ? 'wed-categories' : null"
                            v-model="form.data[key]"
                            :required="field[2]"
                            :placeholder="field[1] === 'url' ? 'https://…' : ''"
                        />
                    </label>
                </template>
                <datalist id="wed-categories">
                    <option v-for="t in templates('category')" :key="t.id" :value="t.name" />
                </datalist>
                <template v-if="form.action === 'template'">
                    <label class="check"><input type="checkbox" v-model="form.active" /> Terbitkan</label>
                    <label v-if="form.kind === 'package'" class="check"
                        ><input type="checkbox" v-model="form.is_default" :disabled="!form.active" /> Paket
                        bawaan</label
                    >
                </template>
                <label
                    v-if="
                        form.action === 'item' &&
                        ['document', 'payment', 'bill', 'gift', 'album'].includes(form.kind)
                    "
                    class="wide"
                    >Lampiran privat · PDF atau gambar maks. 5 MB
                    <input
                        type="file"
                        class="form-control"
                        accept=".pdf,.png,.jpg,.jpeg,.webp"
                        @change="form.file = $event.target.files[0]"
                /></label>
                <template v-if="create && step === 4">
                    <label class="wide"
                        >Paket awal
                        <select class="form-select" v-model="form.package">
                            <option :value="0">Mulai tanpa barang</option>
                            <option v-for="p in templates('package')" :value="p.id" :key="p.id">
                                {{ p.name }} {{ p.is_default ? '· Bawaan' : '' }}
                            </option>
                        </select></label
                    >
                    <div v-if="pack" class="wide">
                        {{
                            templates('product')
                                .filter((p) => pack.data.products.includes(p.id))
                                .map((p) => p.name)
                                .join(' · ')
                        }}
                    </div>
                    <p class="wide">Acara akan disimpan sebagai draf pribadi. Semua pilihan dapat diubah.</p>
                </template>
                <p v-if="form.action === 'profile'" class="wide">
                    Perubahan tanggal menggeser tenggat bawaan yang belum selesai. Nama, foto dan detail
                    undangan akan terlihat saat terbit.
                </p>
                <p v-if="form.kind === 'gift'" class="wide">
                    Harga aktual untuk seluruh unit sebelum diskon dan ongkir. Link pribadi selalu diutamakan.
                </p>
            </div>
            <div v-if="error" role="alert" class="alert alert-danger mt-2">{{ error }}</div>
            <div class="wed-line mt-4">
                <button
                    type="button"
                    class="btn btn-falcon-default"
                    :disabled="busy"
                    @click="step ? step-- : emit('close')"
                >
                    {{ step ? 'Kembali' : 'Batal' }}
                </button>
                <button class="btn btn-primary" :disabled="busy">
                    {{
                        busy ? 'Menyimpan…' : create && step < 4 ? 'Lanjut' : create ? 'Buat draf' : 'Simpan'
                    }}
                </button>
            </div>
        </form>
    </dialog>
</template>
