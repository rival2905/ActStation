<script setup>
import { computed } from 'vue'
import { sum, rupiah, dateText, giftCost, labels } from './common'
const props = defineProps({ db: Object, admin: Boolean, items: Array })
defineEmits(['go'])
const rows = (k) => props.items.filter((r) => r.kind === k)
const d = computed(() => props.db.event?.details || {})
const money = computed(() => {
    const bills = sum(rows('bill'), (i) => i.data.amount),
        paid = sum(rows('payment'), (i) => i.data.amount)
    const gifts = sum(rows('gift'), (i) => giftCost(i, true))
    const spent = sum(
        rows('gift').filter((g) => g.data.paid),
        (i) => giftCost(i, true),
    )
    const savings =
        Number(d.value.opening || 0) +
        sum(rows('saving'), (i) => i.data.amount * (i.data.type === 'Penarikan' ? -1 : 1))
    return {
        bills,
        paid,
        gifts,
        spent,
        savings,
        rest: d.value.budget == null ? null : d.value.budget - bills - gifts,
    }
})
const days = computed(() => {
    const date = props.db.event.date
    if (!date) return null
    const now = new Date().toLocaleDateString('sv-SE', { timeZone: d.value.zone })
    return Math.round((Date.parse(date) - Date.parse(now)) / 86400000)
})
const due = computed(() =>
    rows('bill')
        .filter(
            (b) =>
                b.data.date &&
                b.data.amount >
                    sum(
                        rows('payment').filter((p) => p.data.bill === b.id),
                        (p) => p.data.amount,
                    ),
        )
        .sort((a, b) => a.data.date.localeCompare(b.data.date))
        .slice(0, 3),
)
const next = computed(() =>
    rows('task')
        .filter((t) => t.data.status !== 'Selesai')
        .sort((a, b) => (a.data.date || 'z').localeCompare(b.data.date || 'z'))
        .slice(0, 4),
)
const cards = computed(() => {
    if (props.admin) {
        const events = props.db.events
        return [
            ['Pernikahan', events.length, 'weddings'],
            ['Undangan terbit', events.filter((e) => e.published && !e.suspension).length, 'weddings'],
            ['Perlu verifikasi', props.db.partners.filter((p) => p.status === 'pending').length, 'partners'],
            [
                'Produk aktif',
                props.db.templates.filter((i) => i.kind === 'product' && i.active).length,
                'product',
            ],
            ['Klik tercatat', sum(props.db.templates, (i) => i.clicks), 'product'],
            [
                'Undangan tamu',
                sum(
                    props.db.stats.filter((s) => s.kind === 'guest'),
                    (s) => s.total,
                ),
                'weddings',
            ],
        ]
    }
    return [
        [
            'Tugas selesai',
            rows('task').filter((t) => t.data.status === 'Selesai').length + ' / ' + rows('task').length,
            'task',
        ],
        ['Konfirmasi hadir', sum(rows('guest'), (g) => g.data.attending) + ' orang', 'guest'],
        ['Kehadiran', sum(rows('guest'), (g) => g.data.checked) + ' orang', 'scanner'],
        ['Tabungan', rupiah(money.value.savings), 'saving'],
        ['Sisa tagihan', rupiah(money.value.bills - money.value.paid), 'bill'],
        ['Total dibayar', rupiah(money.value.paid + money.value.spent), 'payment'],
    ]
})
const alloc = computed(() => {
    const grouped = {}
    for (const i of rows('budget')) {
        const key = i.data.scenario || 'Awal'
        if (!Object.hasOwn(grouped, key))
            Object.defineProperty(grouped, key, { value: 0, writable: true, enumerable: true })
        grouped[key] += Number(i.data.amount)
    }
    return grouped
})
</script>
<template>
    <div class="wed-box" v-if="!admin">
        <small>Hari pernikahan</small>
        <h3>
            {{
                days == null
                    ? 'Tentukan tanggal bersama'
                    : days === 0
                      ? 'Hari ini'
                      : days > 0
                        ? days + ' hari lagi'
                        : Math.abs(days) + ' hari lalu'
            }}
        </h3>
        <div>
            {{
                [d.venue, d.city, d.concept].filter(Boolean).join(' · ') ||
                'Lokasi dan konsep bisa diisi di Pengaturan'
            }}
        </div>
        <progress
            v-if="rows('task').length"
            :max="rows('task').length"
            :value="rows('task').filter((t) => t.data.status === 'Selesai').length"
        />
    </div>
    <div class="row g-3">
        <div class="col-6 col-lg-4" v-for="([title, value, page], n) in cards">
            <button class="card border-0 h-100 text-start w-100" @click="$emit('go', page)">
                <div class="card-header pb-0 pe-2">
                    <h6 class="mb-0 mt-1 fs-10">{{ title }}</h6>
                </div>
                <div class="card-body pt-2 d-flex flex-column justify-content-end">
                    <div class="fs-7 fw-normal font-sans-serif lh-1 mb-2 text-800">{{ value }}</div>
                    <span
                        class="badge rounded-pill fs-11 align-self-start"
                        :class="['badge-subtle-primary', 'badge-subtle-success', 'badge-subtle-info'][n % 3]"
                        >{{ labels[page] }} ↗</span
                    >
                </div>
            </button>
        </div>
    </div>
    <template v-if="admin">
        <section class="card overflow-hidden py-0">
            <div class="card-header"><h3>Performa rekomendasi</h3></div>
            <div class="table-responsive">
                <table class="table table-sm table-hover fs-10 mb-0">
                    <thead class="bg-body-tertiary">
                        <tr>
                            <th class="ps-3">Produk</th>
                            <th>Dipilih</th>
                            <th>Klik</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="p in db.templates
                                .filter((t) => t.kind === 'product')
                                .sort((a, b) => b.clicks - a.clicks)
                                .slice(0, 8)"
                        >
                            <td class="ps-3 fw-semi-bold">{{ p.name }}</td>
                            <td>{{ db.stats.find((s) => s.template_id === p.id)?.total || 0 }}</td>
                            <td>{{ p.clicks }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-body-tertiary">
                <small
                    >Klik hanya tercatat untuk link melalui ActStation. Penjualan dan komisi tidak dihitung
                    dari klik.</small
                >
            </div>
        </section></template
    >
    <template v-else>
        <section class="wed-box">
            <div class="wed-line">
                <h3>Arus dana</h3>
                <a href="#profile">Atur anggaran</a>
            </div>
            <div
                v-for="[title, value] in [
                    ['Batas biaya', d.budget],
                    ['Nilai kontrak', money.bills],
                    ['Seserahan termasuk rencana', money.gifts],
                    ['Sisa anggaran', money.rest],
                    ['Kekurangan tabungan', d.goal == null ? null : Math.max(0, d.goal - money.savings)],
                ]"
                class="wed-log wed-line"
            >
                <span>{{ title }}</span
                ><b :class="{ 'text-danger': value < 0 }">{{
                    value == null ? 'Belum diatur' : rupiah(value)
                }}</b>
            </div>
            <div v-if="days > 0 && money.savings < d.goal" class="wed-log wed-line">
                <span>Target setoran per bulan</span
                ><b>{{ rupiah(Math.ceil((d.goal - money.savings) / Math.ceil(days / 30))) }}</b
                ><small>Perkiraan per 30 hari sampai tanggal acara</small>
            </div>
            <div class="wed-log wed-line" v-for="b in due">
                <a href="#bill">{{ b.name }}</a
                ><span>Jatuh tempo · {{ dateText(b.data.date) }}</span>
            </div>
            <div class="wed-log wed-line" v-for="(amount, key) in alloc">
                <a href="#budget">Skenario {{ key }}</a
                >{{ rupiah(amount) }}
            </div>
            <small
                >Alokasi skenario hanya untuk perbandingan. Tabungan mengikuti setoran dan penarikan yang
                dicatat.</small
            >
        </section>
        <section class="wed-box">
            <div class="wed-line">
                <h3>Tugas terdekat</h3>
                <a href="#task">Semua tugas →</a>
            </div>
            <div class="wed-log wed-line" v-for="task in next">
                {{ task.name }}<small>{{ dateText(task.data.date) }}</small>
            </div>
            <p v-if="!next.length">Tidak ada tugas tertunda.</p>
        </section>
    </template>
</template>
