<script setup>
import { ref, computed } from 'vue'
const props = defineProps({ admin: Boolean, send: Function, busy: Boolean })
const paste = ref('')
const rows = computed(() =>
    paste.value
        .split(/\r?\n/)
        .filter((l) => l.trim())
        .map((line) => {
            if (props.admin) {
                const [name, category, price, qty, url, store, affiliate, ...extra] = line
                    .split('\t')
                    .map((s) => s.trim())
                return {
                    name,
                    category,
                    price: price ? Number(price) : null,
                    qty: Number(qty || 1),
                    url,
                    store,
                    affiliate: ['ya', '1', 'true'].includes(affiliate?.toLowerCase()),
                    extra,
                }
            }
            const [name, session, quota, group, seat, contact, ...extra] = line
                .split('\t')
                .map((s) => s.trim())
            return { name, session, quota: Number(quota), group, seat, contact, extra }
        }),
)
const invalid = computed(() =>
    props.admin
        ? rows.value.length > 200 ||
          rows.value.some(
              (p) =>
                  !p.name ||
                  !p.category ||
                  !Number.isInteger(p.price) ||
                  p.price < 0 ||
                  p.qty < 1 ||
                  p.extra.length,
          )
        : rows.value.some(
              (g) =>
                  !g.name ||
                  !g.session ||
                  g.extra.length ||
                  !Number.isInteger(g.quota) ||
                  g.quota < 1 ||
                  g.quota > 10000,
          ) || rows.value.length > 300,
)
async function submit() {
    const data = rows.value.map(({ extra, ...g }) => g)
    if (await props.send({ action: props.admin ? 'products' : 'guestImport', rows: data })) paste.value = ''
}
</script>
<template>
    <details class="card wed-box">
        <summary>Impor dari Excel atau Google Sheets</summary>
        <div v-if="admin">
            <p class="mt-2">
                Salin hingga 200 baris tanpa judul kolom. Produk masuk sebagai draf. Isi harga dengan angka,
                dan kolom afiliasi dengan “Ya” untuk link afiliasi.
            </p>
            <p class="fw-semi-bold">Nama · Kategori · Harga · Jumlah · URL · Toko · Afiliasi</p>
            <div v-for="p in rows.slice(0, 4)">
                {{ p.name }} · {{ p.category }} · {{ p.price }} {{ p.affiliate ? '· Afiliasi' : '' }}
            </div>
        </div>
        <template v-else
            ><p class="mt-2">
                Salin hingga 300 baris tanpa judul kolom. Urutkan kolom sesuai contoh. Tiga kolom pertama
                wajib diisi.
            </p>
            <div class="table-responsive">
                <table class="table table-sm fs-10">
                    <thead class="bg-body-tertiary">
                        <tr>
                            <th>Nama</th>
                            <th>Sesi</th>
                            <th>Kuota</th>
                            <th>Kelompok</th>
                            <th>Meja</th>
                            <th>Kontak</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!rows.length">
                            <td>Rani</td>
                            <td>Resepsi</td>
                            <td>2</td>
                            <td>Keluarga</td>
                            <td>7</td>
                            <td>—</td>
                        </tr>
                        <tr v-for="g in rows.slice(0, 4)">
                            <td>{{ g.name }}</td>
                            <td>{{ g.session }}</td>
                            <td>{{ g.quota }}</td>
                            <td>{{ g.group }}</td>
                            <td>{{ g.seat }}</td>
                            <td>{{ g.contact }}</td>
                        </tr>
                    </tbody>
                </table>
            </div></template
        >
        <textarea class="form-control" rows="4" placeholder="Tempel baris di sini" v-model="paste"></textarea>
        <p v-if="invalid" class="text-danger">Periksa jumlah baris, letak kolom dan angka.</p>
        <button class="btn btn-primary mt-3" :disabled="invalid || !rows.length || busy" @click="submit">
            Impor {{ rows.length }} {{ admin ? 'produk' : 'undangan' }}
        </button>
    </details>
</template>
