<script setup>
import { computed, ref } from 'vue'
import { dateText, sum } from './common'
const props = defineProps({ rows: Array, kind: String, write: Boolean })
const emit = defineEmits(['edit'])
const layout = ref('Daftar')
const choices =
    props.kind === 'task' ? ['Daftar', 'Kanban', 'Gantt'] : props.kind === 'guest' ? ['Daftar', 'Meja'] : []
const ranges = computed(() =>
    props.rows
        .filter((r) => r.data.date)
        .map((r) => ({ r, from: Date.parse(r.data.start || r.data.date), to: Date.parse(r.data.date) })),
)
const first = computed(() => Math.min(...ranges.value.map((r) => r.from)))
const last = computed(() => Math.max(...ranges.value.map((r) => r.to)))
function width(n) {
    return Math.max(0, Math.min(100, (n / (last.value - first.value + 86400000)) * 100)) + '%'
}
const seats = computed(() => {
    const all = new Map()
    for (const g of props.rows) {
        const key = [g.data.session, g.data.seat || 'Belum ada meja'].join(' · ')
        if (!all.has(key)) all.set(key, [])
        all.get(key).push(g)
    }
    return Array.from(all)
})
</script>
<template>
    <div v-if="choices.length" class="wed-actions">
        <button
            class="btn btn-sm"
            v-for="v in choices"
            :class="v === layout ? 'btn-primary' : 'btn-falcon-default'"
            @click="layout = v"
            :aria-pressed="v === layout"
        >
            {{ v }}
        </button>
    </div>
    <slot v-if="layout === 'Daftar'" />
    <div v-if="layout === 'Kanban'" class="wed-cards">
        <div class="card" v-for="s in ['Belum', 'Proses', 'Menunggu', 'Selesai']">
            <div class="card-header bg-body-tertiary">
                <h3>{{ s }}</h3>
            </div>
            <div class="card-body p-2">
                <button
                    class="btn btn-falcon-default w-100 mb-2 text-start"
                    v-for="t in rows.filter((r) => r.data.status === s)"
                    :disabled="!write"
                    @click="emit('edit', t)"
                >
                    {{ t.name }}<br /><small>{{ dateText(t.data.date) }} · {{ t.data.pic }}</small>
                </button>
            </div>
        </div>
    </div>
    <div class="card" v-if="layout === 'Gantt'">
        <div class="card-header bg-body-tertiary">
            Rentang pekerjaan · {{ ranges.length }} tugas bertanggal
        </div>
        <div class="card-body">
            <div class="wed-log" v-for="{ r, from, to } in ranges">
                <div class="wed-line">
                    <button class="btn btn-link p-0" :disabled="!write" @click="emit('edit', r)">
                        {{ r.name }}</button
                    ><small
                        >{{ r.data.start ? dateText(r.data.start) + ' – ' : ''
                        }}{{ dateText(r.data.date) }}</small
                    >
                </div>
                <div class="progress mt-1">
                    <div
                        class="progress-bar"
                        :class="{ 'bg-success': r.data.status === 'Selesai' }"
                        :style="{
                            marginLeft: width(from - first),
                            width: width(to - from + 86400000),
                            minWidth: '3px',
                        }"
                    ></div>
                </div>
            </div>
        </div>
    </div>
    <div v-if="layout === 'Meja'" class="wed-cards">
        <div class="card" v-for="[label, list] in seats">
            <div class="card-header bg-body-tertiary">
                <h3>{{ label }}</h3>
                <small
                    >Kuota {{ sum(list, (g) => g.data.quota) }} · Konfirmasi
                    {{ sum(list, (g) => g.data.attending) }}</small
                >
            </div>
            <div class="card-body">
                <button
                    class="btn btn-link px-0 d-block"
                    v-for="g in list"
                    :disabled="!write"
                    @click="emit('edit', g)"
                >
                    {{ g.name }} · {{ g.data.quota }}
                </button>
            </div>
        </div>
    </div>
</template>
