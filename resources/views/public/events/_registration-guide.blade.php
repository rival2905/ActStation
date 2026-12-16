<div class="modal fade" id="eventRegistrationGuideModal" tabindex="-1" aria-labelledby="eventRegistrationGuideModalLabel" aria-hidden="true" data-auto-open="{{ ! empty($autoOpenGuide) ? '1' : '0' }}">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header bg-body-tertiary">
                <div>
                    <h5 class="modal-title fs-8 fw-bold mb-0" id="eventRegistrationGuideModalLabel">
                        <span class="fas fa-book-open me-2 text-primary" aria-hidden="true"></span>Panduan Pendaftaran Event
                    </h5>
                    <small class="text-muted fs-11">Dari 0 sampai tim resmi terdaftar — lengkap 7 tahap dengan screenshot.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-3">
        <div class="alert alert-subtle-info fs-10 py-2 px-3 mb-3">
            <strong>Ringkas:</strong> Pengurus/PIC membuat akun &amp; sekolah/komunitas lalu membuat draft tim dan membagikan <strong>Link Roster Atlet</strong>. Atlet <strong>tidak perlu membuat sekolah/komunitas baru</strong> — cukup gabung lewat Link Roster dan unggah berkas di <a href="{{ route('my-events.index') }}" class="fw-semi-bold">Turnamen Saya</a>.
        </div>

        <div class="accordion" id="eventRegistrationGuideAccordion">
            {{-- Tahap 1 --}}
            <div class="accordion-item">
                <h2 class="accordion-header" id="guideHeading1">
                    <button class="accordion-button fs-10 fw-bold py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse1" aria-expanded="true" aria-controls="guideCollapse1">
                        1. Buat Akun PIC / Pengurus Tim
                    </button>
                </h2>
                <div id="guideCollapse1" class="accordion-collapse collapse show" aria-labelledby="guideHeading1" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <ol class="ps-3 mb-3">
                            <li>Buka halaman pendaftaran akun di <a href="{{ route('register') }}" class="fw-semi-bold">{{ url('/register') }}</a>.</li>
                            <li>Isi <strong>Nama Lengkap</strong>, <strong>Alamat Email aktif</strong>, <strong>Nomor WhatsApp aktif</strong> (contoh: <code>081234567890</code>), dan <strong>Password</strong> (minimal 8 karakter).</li>
                            <li>Klik <strong>Daftar Akun Sekarang</strong> — akun langsung aktif dan otomatis masuk. <em>(Jika sudah punya akun, cukup masuk lewat <a href="{{ route('panel.login') }}">{{ url('/panel/login') }}</a>.)</em></li>
                        </ol>
                        <figure class="mb-0">
                            <a href="{{ asset('assets/img/panduan/01-daftar-akun.png') }}" target="_blank" rel="noopener">
                                <img src="{{ asset('assets/img/panduan/01-daftar-akun.png') }}" alt="Tampilan halaman daftar akun baru ActStation" class="img-fluid rounded border shadow-sm w-100" loading="lazy">
                            </a>
                            <figcaption class="fs-11 text-muted mt-1">Tampilan halaman Daftar Akun Baru. Klik gambar untuk memperbesar.</figcaption>
                        </figure>
                    </div>
                </div>
            </div>

            {{-- Tahap 2 --}}
            <div class="accordion-item">
                <h2 class="accordion-header" id="guideHeading2">
                    <button class="accordion-button collapsed fs-10 fw-bold py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse2" aria-expanded="false" aria-controls="guideCollapse2">
                        2. Bentuk Komunitas / Sekolah &amp; Lengkapi Kewenangan (Cukup Sekali)
                    </button>
                </h2>
                <div id="guideCollapse2" class="accordion-collapse collapse" aria-labelledby="guideHeading2" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <ol class="ps-3 mb-3">
                            <li>Masuk ke menu <strong>Buat Komunitas</strong> (otomatis diarahkan saat pertama kali mendaftar tim).</li>
                            <li>Pilih <strong>Sub-tipe Komunitas</strong> sesuai entitas Anda (mis. <em>SMA/SMK/MA</em>, <em>SMP</em>, <em>SD</em>, <em>Kampus</em>, atau <em>Klub Olahraga</em>).</li>
                            <li>Khusus <strong>Sekolah</strong>: ketik nama sekolah (mis. <em>SMA Negeri 1 Padalarang</em> atau <em>SMAN 1</em>) atau <strong>NPSN</strong> pada kolom pencarian, lalu klik sekolah Anda — NPSN, Nama Sekolah, Alamat, Provinsi, dan Kota/Kabupaten terisi otomatis.</li>
                            <li>Lengkapi data <strong>Penanggung Jawab (PIC resmi)</strong> lalu simpan. Untuk entitas sekolah, unggah bukti kewenangan (SK/Surat Tugas) dan ajukan verifikasi legalitas agar sekolah terverifikasi admin.</li>
                        </ol>
                        <figure class="mb-0">
                            <a href="{{ asset('assets/img/panduan/04-buat-komunitas.png') }}" target="_blank" rel="noopener">
                                <img src="{{ asset('assets/img/panduan/04-buat-komunitas.png') }}" alt="Tampilan formulir pendaftaran komunitas dan pencarian sekolah" class="img-fluid rounded border shadow-sm w-100" loading="lazy">
                            </a>
                            <figcaption class="fs-11 text-muted mt-1">Pencarian sekolah berdasarkan nama atau NPSN pada form Pendaftaran Komunitas Baru.</figcaption>
                        </figure>
                    </div>
                </div>
            </div>

            {{-- Tahap 3 --}}
            <div class="accordion-item">
                <h2 class="accordion-header" id="guideHeading3">
                    <button class="accordion-button collapsed fs-10 fw-bold py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse3" aria-expanded="false" aria-controls="guideCollapse3">
                        3. Buka Halaman Event &amp; Pilih Kategori Kompetisi
                    </button>
                </h2>
                <div id="guideCollapse3" class="accordion-collapse collapse" aria-labelledby="guideHeading3" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <ol class="ps-3 mb-3">
                            <li>Buka daftar turnamen di <a href="{{ route('events.index') }}" class="fw-semi-bold">{{ url('/events') }}</a> (atau menu <strong>Turnamen</strong> di panel).</li>
                            <li>Pilih event tujuan, baca detail syarat &amp; dokumen teknis (THB), lalu klik tombol <strong>Daftar Sekarang</strong> atau pilih kategori yang sesuai.</li>
                        </ol>
                        <figure class="mb-0">
                            <a href="{{ asset('assets/img/panduan/02-detail-event.png') }}" target="_blank" rel="noopener">
                                <img src="{{ asset('assets/img/panduan/02-detail-event.png') }}" alt="Tampilan halaman detail event dan kategori pendaftaran" class="img-fluid rounded border shadow-sm w-100" loading="lazy">
                            </a>
                            <figcaption class="fs-11 text-muted mt-1">Halaman detail event menampilkan jadwal, biaya, kategori, dan tombol pendaftaran.</figcaption>
                        </figure>
                    </div>
                </div>
            </div>

            {{-- Tahap 4 --}}
            <div class="accordion-item">
                <h2 class="accordion-header" id="guideHeading4">
                    <button class="accordion-button collapsed fs-10 fw-bold py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse4" aria-expanded="false" aria-controls="guideCollapse4">
                        4. Simpan Identitas Tim &amp; Siapkan Roster (Langkah 1 &amp; 2 Wizard)
                    </button>
                </h2>
                <div id="guideCollapse4" class="accordion-collapse collapse" aria-labelledby="guideHeading4" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <ol class="ps-3 mb-3">
                            <li>Pada <strong>Langkah 1 (Kategori &amp; Informasi Tim)</strong>, pilih kategori kompetisi, isi <strong>Nama Tim</strong>, <strong>Nama PIC</strong>, dan <strong>WhatsApp PIC</strong>, lalu klik <strong>Simpan &amp; Daftarkan Tim</strong>.</li>
                            <li>Lanjut ke <strong>Langkah 2 (Roster &amp; Dokumen)</strong>:
                                <ul class="ps-3 mt-1">
                                    <li>Klik <strong>Link Roster Atlet</strong> → <strong>Salin Link</strong> → kirim ke grup WhatsApp pemain.</li>
                                    <li>Tambahkan <strong>Pelatih (Coach) &amp; Official</strong> dari daftar anggota aktif atau melalui <strong>Link Roster Pelatih &amp; Tenaga Pendukung</strong>.</li>
                                    <li>Unggah <strong>Dokumen Tim</strong> yang diwajibkan kategori (mis. Surat Keterangan Sekolah / Surat Mandat).</li>
                                </ul>
                            </li>
                        </ol>
                        <figure class="mb-0">
                            <a href="{{ asset('assets/img/panduan/05-wizard-tim.png') }}" target="_blank" rel="noopener">
                                <img src="{{ asset('assets/img/panduan/05-wizard-tim.png') }}" alt="Tampilan wizard pendaftaran tim langkah 1" class="img-fluid rounded border shadow-sm w-100" loading="lazy">
                            </a>
                            <figcaption class="fs-11 text-muted mt-1">Wizard pendaftaran tim: isi identitas tim, simpan draft, lalu lengkapi roster &amp; dokumen.</figcaption>
                        </figure>
                    </div>
                </div>
            </div>

            {{-- Tahap 5 --}}
            <div class="accordion-item">
                <h2 class="accordion-header" id="guideHeading5">
                    <button class="accordion-button collapsed fs-10 fw-bold py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse5" aria-expanded="false" aria-controls="guideCollapse5">
                        5. Atlet Bergabung ke Tim Lewat “Link Roster Atlet”
                    </button>
                </h2>
                <div id="guideCollapse5" class="accordion-collapse collapse" aria-labelledby="guideHeading5" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <p class="mb-2">Atlet cukup membuka <strong>Link Roster Atlet</strong> yang dibagikan pelatih/pengurus:</p>
                        <ul class="ps-3 mb-3">
                            <li><strong>Belum punya akun (daftar dari 0):</strong> isi Email, Tanggal Lahir, dan Jenis Kelamin → klik <strong>Periksa Kesesuaian</strong> → lengkapi Data Akun &amp; Data Pelajar/Atlet (termasuk NISN/NIM/NIK) → klik <strong>Kirim Pendaftaran</strong>. Atlet otomatis login dan masuk ke daftar roster tim.</li>
                            <li><strong>Sudah punya akun:</strong> klik tombol <strong>Masuk &amp; Lanjutkan</strong>, login seperti biasa (otomatis kembali ke halaman undangan), klik <strong>Periksa Kesesuaian</strong>, lengkapi data yang kurang, lalu klik <strong>Ajukan Keanggotaan</strong>.</li>
                        </ul>
                        <figure class="mb-0">
                            <a href="{{ asset('assets/img/panduan/03-link-roster-atlet.png') }}" target="_blank" rel="noopener">
                                <img src="{{ asset('assets/img/panduan/03-link-roster-atlet.png') }}" alt="Tampilan halaman Link Roster Atlet untuk gabung tim" class="img-fluid rounded border shadow-sm w-100" loading="lazy">
                            </a>
                            <figcaption class="fs-11 text-muted mt-1">Halaman Link Roster Atlet: tersedia jalur Masuk (sudah punya akun) dan daftar baru sekaligus cek kesesuaian kategori.</figcaption>
                        </figure>
                    </div>
                </div>
            </div>

            {{-- Tahap 6 --}}
            <div class="accordion-item">
                <h2 class="accordion-header" id="guideHeading6">
                    <button class="accordion-button collapsed fs-10 fw-bold py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse6" aria-expanded="false" aria-controls="guideCollapse6">
                        6. Atlet Unggah Berkas Persyaratan di “Turnamen Saya”
                    </button>
                </h2>
                <div id="guideCollapse6" class="accordion-collapse collapse" aria-labelledby="guideHeading6" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <ol class="ps-3 mb-3">
                            <li>Setelah gabung lewat Link Roster, atlet langsung masuk ke <a href="{{ route('my-events.index') }}" class="fw-semi-bold">{{ url('/my-events') }}</a> (<strong>Turnamen Saya</strong>).</li>
                            <li>Unggah seluruh berkas persyaratan kategori yang diminta (mis. KTP/KIA, Pasfoto, Kartu Pelajar, Raport/NISN) dalam format PDF/JPG/PNG hingga progres mencapai <strong>100% lengkap</strong>.</li>
                            <li>Pengurus tim menyetujui pengajuan anggota atlet (jika masih menunggu) dan memastikan pemain tercentang pada roster tim.</li>
                        </ol>
                        <figure class="mb-0">
                            <a href="{{ asset('assets/img/panduan/06-berkas-atlet.png') }}" target="_blank" rel="noopener">
                                <img src="{{ asset('assets/img/panduan/06-berkas-atlet.png') }}" alt="Tampilan halaman Turnamen Saya untuk unggah berkas atlet" class="img-fluid rounded border shadow-sm w-100" loading="lazy">
                            </a>
                            <figcaption class="fs-11 text-muted mt-1">Halaman Turnamen Saya menampilkan progres kelengkapan berkas masing-masing atlet.</figcaption>
                        </figure>
                    </div>
                </div>
            </div>

            {{-- Tahap 7 --}}
            <div class="accordion-item">
                <h2 class="accordion-header" id="guideHeading7">
                    <button class="accordion-button collapsed fs-10 fw-bold py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse7" aria-expanded="false" aria-controls="guideCollapse7">
                        7. Isi Informasi Tambahan, Kirim Final, &amp; Status Resmi Terdaftar
                    </button>
                </h2>
                <div id="guideCollapse7" class="accordion-collapse collapse" aria-labelledby="guideHeading7" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <ol class="ps-3 mb-0">
                            <li><strong>Informasi Tambahan (jika ada):</strong> jawab pertanyaan wajib dari panitia lalu simpan.</li>
                            <li><strong>Tinjau &amp; Kirim Pendaftaran:</strong> periksa seluruh atlet, coach/official, dan berkas, lalu klik <strong>Kirim Pendaftaran</strong> → <strong>Ya, Kirim Pendaftaran</strong>.</li>
                            <li><strong>Pemeriksaan Panitia &amp; Revisi:</strong> panitia memverifikasi kelengkapan tim. Jika ada berkas perlu diperbaiki, pengurus cukup klik <strong>Revisi</strong> tanpa mengulang dari awal.</li>
                            <li><strong>Pembayaran (khusus event berbayar):</strong> setelah berkas lolos, selesaikan pembayaran sesuai instruksi checkout. <em>(Untuk event gratis pendaftaran, tahap ini dilewati.)</em></li>
                            <li><strong>Resmi Terdaftar (Terkonfirmasi):</strong> setelah disetujui panitia, status tim berubah menjadi <strong>Terkonfirmasi</strong> dan resmi masuk jadwal &amp; bagan pertandingan.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
            </div>
            <div class="modal-footer bg-body-tertiary d-flex flex-wrap justify-content-between gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                @if(! empty($registrationStillOpen))
                    <a href="{{ route('events.register', $event->slug) }}" class="btn btn-primary btn-sm">
                        <span class="fas fa-clipboard-check me-1" aria-hidden="true"></span>Mulai Daftar Sekarang
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@once
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var guideModal = document.getElementById('eventRegistrationGuideModal');
    if (guideModal && guideModal.dataset.autoOpen === '1' && window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(guideModal).show();
    }
});
</script>
@endpush
@endonce
