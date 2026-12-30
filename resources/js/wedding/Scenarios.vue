<script setup>
import { ref, computed } from 'vue'
import { rupiah, sum } from './common'
const props = defineProps({ db: Object, send: Function, busy: Boolean, locked: Boolean })
const name = ref(''),
    amount = ref(props.db.event.details.budget || 0),
    guests = ref(props.db.event.details.count || 1)
const rules = computed(() => props.db.templates.filter((t) => t.kind === 'budget'))
const valid = computed(() => sum(rules.value, (t) => t.data.percent) === 100)
const groups = computed(() => {
    const entries = props.db.items.filter((i) => !i.deleted_at && i.kind === 'budget')
    return Array.from(new Set(entries.map((i) => i.data.scenario || 'Awal'))).map((s) => ({
        name: s,
        value: sum(
            entries.filter((i) => (i.data.scenario || 'Awal') === s),
            (i) => i.data.amount,
        ),
    }))
})
async function submit() {
    if (await props.send({ action: 'scenario', name: name.value, amount: amount.value })) name.value = ''
}
</script>
<template>
    <div class="card">
        <div class="card-header bg-body-tertiary"><h3>Bandingkan skenario anggaran</h3></div>
        <div class="card-body">
            <div class="wed-log wed-line" v-for="g in groups">
                <b>{{ g.name }}</b
                ><span>{{ rupiah(g.value) }}</span>
            </div>
            <form v-if="!locked" class="mt-3" @submit.prevent="submit">
                <div class="wed-form">
                    <label
                        >Nama skenario<input
                            class="form-control"
                            placeholder="Contoh, resepsi intim"
                            required
                            v-model="name"
                    /></label>
                    <label
                        >Jumlah tamu<input
                            class="form-control"
                            type="number"
                            required
                            min="1"
                            v-model.number="guests"
                    /></label>
                    <label class="wide"
                        >Total alokasi<input
                            class="form-control"
                            type="number"
                            min="1"
                            required
                            v-model.number="amount"
                    /></label>
                </div>
                <div class="my-3" v-for="r in rules">
                    <div class="wed-line fs-10">
                        <span>{{ r.name }} · {{ r.data.percent }}%</span
                        ><b>{{ rupiah(Math.floor((amount * r.data.percent) / 100)) }}</b>
                    </div>
                    <div class="progress mt-1" style="height: 5px">
                        <div class="progress-bar" :style="{ width: r.data.percent + '%' }"></div>
                    </div>
                </div>
                <p v-if="guests > 0">Biaya rata-rata per tamu · {{ rupiah(Math.ceil(amount / guests)) }}</p>
                <p v-if="!valid" class="text-danger">Alokasi template aktif belum mencapai total 100%.</p>
                <button class="btn btn-primary" :disabled="busy || !valid">Simpan simulasi</button>
                <small class="d-block mt-2"
                    >Skenario baru tidak mengubah batas anggaran atau nilai kontrak.</small
                >
            </form>
        </div>
    </div>
</template>
