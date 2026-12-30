<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue'
import { labels } from './common'
const props = defineProps({ items: Array })
const emit = defineEmits(['go'])
const target = ref()
let calendar
function entries() {
    return props.items
        .filter((i) => i.data.date && ['event', 'task', 'bill', 'document', 'vendor'].includes(i.kind))
        .map((i) => ({
            title: labels[i.kind] + ' · ' + i.name,
            start: i.data.date + (i.data.time ? 'T' + i.data.time : ''),
            extendedProps: { tab: i.kind },
            color: i.data.status === 'Selesai' ? '#00864e' : i.kind === 'bill' ? '#c35b0c' : '#2c7be5',
        }))
}
onMounted(() => {
    const events = entries()
    calendar = new window.FullCalendar.Calendar(target.value, {
        events,
        locale: 'id',
        allDayText: 'Seharian',
        height: 'auto',
        initialDate: events.map((e) => e.start).sort()[0] || new Date(),
        initialView: target.value.clientWidth < 540 ? 'listMonth' : 'dayGridMonth',
        headerToolbar: { left: 'prev,next', center: 'title', right: 'dayGridMonth,listMonth' },
        buttonText: { month: 'Bulan', list: 'Daftar' },
        noEventsText: 'Belum ada agenda',
        eventClick: ({ event }) => emit('go', event.extendedProps.tab),
    })
    calendar.render()
})
watch(
    () => props.items,
    () => {
        calendar.removeAllEvents()
        calendar.addEventSource(entries())
    },
)
onBeforeUnmount(() => calendar?.destroy())
</script>
<template>
    <div class="card">
        <div class="card-body"><div ref="target" class="wed-calendar"></div></div>
    </div>
</template>
<style>
.wed-calendar .fc-toolbar {
    flex-wrap: wrap;
    gap: 8px;
}
.wed-calendar .fc-toolbar-title {
    font-size: 1rem;
}
.wed-calendar .fc-event {
    cursor: pointer;
}
.wed-calendar .fc-button {
    font-size: 0.8rem;
}
@media (max-width: 540px) {
    .wed-calendar .fc-toolbar-chunk:nth-child(2) {
        width: 100%;
        order: -1;
    }
}
</style>
