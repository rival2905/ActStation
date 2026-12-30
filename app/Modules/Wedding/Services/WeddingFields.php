<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Services;

use Illuminate\Validation\Rule;

class WeddingFields
{
    // Label, input type, required, choices. Server rules and the panel use one list.
    public static function profile(): array
    {
        return ['reminders' => ['Pengingat jatuh tempo lewat email pemilik', 'check'], 'date' => ['Tanggal pernikahan', 'date'], 'city' => ['Kota'], 'venue' => ['Lokasi'], 'zone' => ['Zona waktu', 'select', true, ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura']], 'concept' => ['Konsep'], 'count' => ['Target tamu', 'qty'], 'budget' => ['Anggaran total', 'money'], 'giftBudget' => ['Anggaran seserahan', 'money'], 'goal' => ['Target tabungan', 'money'], 'opening' => ['Saldo awal', 'money'], 'theme' => ['Tema', 'theme'], 'story' => ['Cerita pasangan', 'textarea'], 'greeting' => ['Salam undangan', 'textarea'], 'dress' => ['Dress code'], 'map' => ['Tautan peta', 'url'], 'deadline' => ['Batas RSVP', 'date'], 'cover' => ['Foto sampul (URL publik)', 'url']];
    }

    public static function items(): array
    {
        $money = ['Nominal', 'money', true];
        $date = ['Tanggal', 'date'];
        $pic = ['Penanggung jawab'];
        $finish = ['Status', 'select', true, ['Belum', 'Proses', 'Menunggu', 'Selesai']];
        $list = [
            'gift' => ['category' => ['Kategori', 'category', true], 'qty' => ['Jumlah', 'qty', true], 'price' => ['Estimasi satuan', 'money', true], 'actual' => ['Harga aktual total', 'money'], 'paid' => ['Sudah dibayar', 'check'], 'shipping' => ['Ongkir dan kemasan', 'money'], 'discount' => ['Diskon', 'money'], 'url' => ['Link pribadi', 'url'], 'manual' => ['Tanpa tautan bawaan', 'check'], 'photo' => ['Foto (URL)', 'url'], 'box' => ['Nomor atau nama box'], 'pic' => $pic, 'status' => ['Status', 'select', true, ['Belum', 'Keranjang', 'Dipesan', 'Dikirim', 'Diterima', 'Dikemas', 'Siap']], 'decision' => ['Pilihan', 'select', false, ['Favorit', 'Disetujui', 'Diskusikan', 'Cari alternatif']]],
            'task' => ['start' => ['Mulai', 'date'], 'date' => ['Tenggat', 'date'], 'pic' => $pic, 'priority' => ['Prioritas', 'select', false, ['Normal', 'Tinggi', 'Rendah']], 'status' => $finish],
            'event' => ['date' => ['Tanggal', 'date', true], 'time' => ['Jam', 'time', true], 'place' => ['Lokasi'], 'public' => ['Tampilkan di undangan', 'check']],
            'budget' => ['amount' => ['Alokasi', 'money', true], 'scenario' => ['Skenario']],
            'vendor' => ['category' => ['Kategori'], 'contact' => ['Kontak'], 'url' => ['Portofolio', 'url'], 'price' => ['Penawaran', 'money'], 'date' => $date, 'status' => ['Status', 'select', true, ['Kandidat', 'Negosiasi', 'Dipilih', 'Selesai']]],
            'bill' => ['amount' => ['Nilai kontrak', 'money', true], 'date' => ['Jatuh tempo', 'date'], 'category' => ['Kategori']],
            'payment' => ['bill' => ['Tagihan', 'bill', true], 'amount' => $money, 'date' => ['Tanggal bayar', 'date', true]],
            'saving' => ['type' => ['Jenis', 'select', true, ['Setoran', 'Penarikan']], 'amount' => $money, 'date' => ['Tanggal', 'date', true], 'pic' => ['Kontributor']],
            'guest' => ['group' => ['Kelompok keluarga'], 'session' => ['Sesi / lokasi', 'text', true], 'quota' => ['Kuota', 'qty', true], 'seat' => ['Meja / kursi'], 'contact' => ['Kontak']],
            'run' => ['time' => ['Mulai', 'time', true], 'minutes' => ['Durasi (menit)', 'qty', true], 'pic' => $pic, 'session' => ['Sesi']],
            'song' => ['artist' => ['Artis'], 'moment' => ['Momen'], 'url' => ['Tautan', 'url']],
            'document' => ['date' => ['Tenggat', 'date'], 'status' => $finish, 'shared' => ['Bagikan berkas dengan pasangan', 'check']],
            'board' => ['url' => ['Referensi', 'url'], 'category' => ['Kategori']],
            'album' => ['url' => ['Tautan album', 'url'], 'date' => $date],
            'present' => ['amount' => ['Nominal', 'money'], 'detail' => ['Hadiah'], 'thanks' => ['Sudah mengucapkan terima kasih', 'check']],
            'review' => ['date' => $date, 'pic' => $pic],
        ];
        foreach ($list as &$fields) {
            $fields['note'] = ['Catatan', 'textarea'];
        }

        return $list;
    }

    public static function templates(): array
    {
        return [
            'category' => [],
            'product' => ['category' => ['Kategori', 'category', true], 'brand' => ['Merek'], 'price' => ['Estimasi satuan', 'money', true], 'qty' => ['Jumlah', 'qty', true], 'photo' => ['Foto (URL)', 'url'], 'store' => ['Toko utama'], 'url' => ['Tautan utama', 'url'], 'alternative' => ['Tautan alternatif', 'url'], 'affiliate' => ['Tautan afiliasi', 'check'], 'direct' => ['Buka langsung tanpa pelacakan', 'check'], 'note' => ['Deskripsi', 'textarea']],
            'package' => ['products' => ['Produk', 'products', true], 'price' => ['Target anggaran', 'money']],
            'task' => ['offset' => ['Hari relatif terhadap acara', 'offset', true]],
            'run' => ['time' => ['Jam', 'time', true], 'minutes' => ['Durasi menit', 'qty', true], 'pic' => ['Penanggung jawab']],
            'document' => ['url' => ['Referensi', 'url']],
            'budget' => ['percent' => ['Persentase', 'percent', true]],
            'theme' => ['color' => ['Warna tema', 'color', true]],
            'plan' => ['price' => ['Harga', 'money', true], 'note' => ['Fasilitas', 'textarea', true]],
        ];
    }

    public static function business(): array
    {
        return ['category' => ['Jenis layanan', 'text', true], 'city' => ['Wilayah layanan', 'text', true], 'contact' => ['Kontak publik', 'text', true], 'url' => ['Portofolio', 'url'], 'price' => ['Harga mulai', 'money', true], 'note' => ['Paket dan layanan', 'textarea', true]];
    }

    public static function rules(array $fields): array
    {
        $rules = ['data' => [$fields ? 'required' : 'nullable', 'array'.($fields ? ':'.implode(',', array_keys($fields)) : '')]];
        foreach ($fields as $key => $field) {
            $rules['data.'.$key] = [($field[2] ?? false) ? 'required' : 'nullable', ...match ($field[1] ?? 'text') {
                'date' => ['date_format:Y-m-d', 'after:1900-01-01', 'before:2200-01-01'],
                'time' => ['date_format:H:i'],
                'money' => ['integer', 'between:0,999999999999'],
                'qty' => ['integer', 'between:1,10000'],
                'offset' => ['integer', 'between:-1825,1825'],
                'percent' => ['integer', 'between:0,100'],
                'theme','bill' => ['integer', 'min:1'],
                'products' => ['array', 'max:300', 'min:1'],
                'check' => ['boolean'],
                'url' => ['string', 'max:2048', 'url:https', 'not_regex:/^https:\/\/[^\/]*@/i'],
                'color' => ['string', 'regex:/^#[0-9a-f]{6}$/i'],
                'select' => ['string', Rule::in($field[3])],
                'textarea' => ['string', 'max:1800'],
                default => ['string', 'max:150'],
            }];
        }
        if (isset($fields['products'])) {
            $rules['data.products.*'] = ['integer', 'distinct', 'min:1'];
        }

        return $rules;
    }
}
