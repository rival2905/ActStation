export const labels = {
    tickets: 'Bantuan',
    settings: 'Pengaturan layanan',
    calendar: 'Kalender',
    home: 'Ringkasan',
    weddings: 'Data pernikahan',
    team: 'Kolaborasi',
    activity: 'Aktivitas',
    plans: 'Pernikahan saya',
    directory: 'Cari mitra',
    business: 'Usaha saya',
    orders: 'Penawaran',
    partners: 'Verifikasi mitra',
    category: 'Kategori',
    product: 'Produk & afiliasi',
    package: 'Paket seserahan',
    plan: 'Paket layanan',
    theme: 'Tema undangan',
    task: 'Timeline',
    event: 'Rangkaian acara',
    gift: 'Seserahan',
    budget: 'Alokasi',
    bill: 'Tagihan',
    payment: 'Pembayaran',
    saving: 'Tabungan',
    vendor: 'Vendor',
    guest: 'Tamu & RSVP',
    run: 'Rundown',
    song: 'Playlist',
    document: 'Dokumen',
    board: 'Moodboard',
    album: 'Album',
    present: 'Hadiah',
    review: 'Evaluasi',
    invitation: 'Undangan',
    profile: 'Pengaturan',
    scanner: 'Penerima tamu',
    owner: 'Pemilik',
    partner: 'Pasangan',
    wo: 'Wedding Organizer',
    family: 'Keluarga',
    gate: 'Penerima tamu',
    draft: 'Draf',
    planning: 'Persiapan',
    ready: 'Siap',
    live: 'Berlangsung',
    completed: 'Selesai',
    postponed: 'Ditunda',
    cancelled: 'Dibatalkan',
    archive: 'Arsipkan',
    restore: 'Pulihkan',
    pending: 'Menunggu',
    approved: 'Disetujui',
    rejected: 'Ditolak',
    suspended: 'Ditangguhkan',
    requested: 'Diminta',
    offered: 'Ditawarkan',
    booked: 'Disepakati',
    declined: 'Dibatalkan',
    start: 'Mulai',
    pause: 'Jeda',
    finish: 'Selesai',
    skip: 'Dilewati',
    reset: 'Atur ulang',
}
export const rupiah = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID')
export const dateText = (d) =>
    d
        ? new Date(d.slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
          })
        : 'Belum ditentukan'
export const sum = (rows, fn) => rows.reduce((n, r) => n + Number(fn(r) || 0), 0)
export const giftCost = (r, actual = false) => {
    const d = r.data
    const base = actual ? (d.actual ?? d.price * d.qty) : d.price * d.qty
    return Math.max(0, Number(base) + Number(d.shipping || 0) - Number(d.discount || 0))
}
export const bought = (r) => ['Dipesan', 'Dikirim', 'Diterima', 'Dikemas', 'Siap'].includes(r.data.status)
export function exportRows(rows, title) {
    const clean = (v) =>
        '"' +
        String(v ?? '')
            .replace(/^([\s]*[=@+\-])/, "'$1")
            .replaceAll('"', '""') +
        '"'
    const columns = [...new Set(rows.flatMap((r) => Object.keys(r.data)))].filter((k) => k !== 'admission')
    const text = [['Nama', ...columns], ...rows.map((r) => [r.name, ...columns.map((k) => r.data[k])])]
        .map((row) => row.map(clean).join(';'))
        .join('\r\n')
    const a = document.createElement('a')
    a.href = URL.createObjectURL(new Blob(['\uFEFF' + text], { type: 'text/csv;charset=utf-8;' }))
    a.download = title + '.csv'
    a.click()
    setTimeout(() => URL.revokeObjectURL(a.href), 1000)
}
export async function request(path, body) {
    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
    }
    let payload
    if (body?.file) {
        payload = new FormData()
        for (const [k, v] of Object.entries(body)) {
            if (k === 'data')
                for (const [key, value] of Object.entries(v)) {
                    if (value != null)
                        payload.append(
                            'data[' + key + ']',
                            typeof value === 'boolean' ? Number(value) : value,
                        )
                }
            else if (v != null) payload.append(k, v)
        }
    } else if (body) {
        headers['Content-Type'] = 'application/json'
        payload = JSON.stringify(body)
    }
    const response = await fetch('/api/v1/weddings' + path, {
        method: body ? 'POST' : 'GET',
        headers,
        body: payload,
        cache: 'no-store',
    })
    const result = await response.json().catch(() => ({}))
    if (!response.ok)
        throw new Error(
            Object.values(result.errors || {})
                .flat()
                .join(' ') ||
                result.message ||
                'Tidak dapat memuat data. Coba masuk kembali.',
        )
    return result.data
}
