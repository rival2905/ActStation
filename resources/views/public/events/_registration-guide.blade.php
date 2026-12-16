<div class="modal fade" id="eventRegistrationGuideModal" tabindex="-1" aria-labelledby="eventRegistrationGuideModalLabel" aria-hidden="true" data-auto-open="{{ ! empty($autoOpenGuide) ? '1' : '0' }}">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header bg-body-tertiary">
                <div>
                    <h5 class="modal-title fs-8 fw-bold mb-0" id="eventRegistrationGuideModalLabel">
                        <span class="fas fa-book-open me-2 text-primary" aria-hidden="true"></span>Panduan Pendaftaran Event
                    </h5>
                    <small class="text-muted fs-11">Alur terbaru dari 0 sampai tim resmi terdaftar — 7 tahap ringkas dengan screenshot.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-3">
        <div class="alert alert-subtle-info fs-10 py-2 px-3 mb-3">
            <strong>Ringkas:</strong> Pengurus/PIC membuat akun (dan memverifikasi email akun), membentuk sekolah/komunitas, lalu membuat draft tim dan membagikan <strong>Link Roster Atlet</strong> serta <strong>Link Roster Pelatih</strong>. Atlet &amp; coach <strong>tidak perlu membuat sekolah/komunitas baru</strong> — cukup gabung lewat link dan lengkapi berkas di <a href="{{ route('my-events.index') }}" class="fw-semi-bold">Turnamen Saya</a>.
        </div>

        <div class="accordion" id="eventRegistrationGuideAccordion">
            {{-- Tahap 1 --}}
            <div class="accordion-item">
                <h2 class="accordion-header" id="guideHeading1">
                    <button class="accordion-button fs-10 fw-bold py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse1" aria-expanded="true" aria-controls="guideCollapse1">
                        1. Buat Akun PIC / Pengurus Tim &amp; Verifikasi Email Akun
                    </button>
                </h2>
                <div id="guideCollapse1" class="accordion-collapse collapse show" aria-labelledby="guideHeading1" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <ol class="ps-3 mb-3">
                            <li>Buka halaman pendaftaran akun di <a href="{{ route('register') }}" class="fw-semi-bold">{{ url('/register') }}</a>.</li>
                            <li>Isi <strong>Nama Lengkap</strong>, <strong>Alamat Email aktif</strong>, <strong>Nomor WhatsApp aktif</strong> (contoh: <code>081234567890</code>), dan <strong>Password</strong> (minimal 8 karakter kombinasi huruf &amp; angka).</li>
                            <li>Klik <strong>Daftar Akun Sekarang</strong> — akun langsung aktif dan otomatis masuk. <em>(Jika sudah punya akun, masuk lewat <a href="{{ route('panel.login') }}">{{ url('/panel/login') }}</a>; tersedia fitur <strong>Lupa password?</strong> bila lupa kata sandi.)</em></li>
                            <li><strong>Verifikasi Email Akun:</strong> buka kotak masuk / folder spam email Anda lalu klik tautan verifikasi. Anda tetap bisa mengisi draft tim sebelum verifikasi, namun <strong>email akun wajib terverifikasi sebelum klik kirim final (Tahap 4)</strong>.</li>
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
                        2. Bentuk Komunitas / Sekolah &amp; Verifikasi Email Resmi (Cukup Sekali)
                    </button>
                </h2>
                <div id="guideCollapse2" class="accordion-collapse collapse" aria-labelledby="guideHeading2" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <ol class="ps-3 mb-3">
                            <li>Masuk ke menu <strong>Buat Komunitas</strong> (otomatis diarahkan saat pertama kali mendaftar tim dari halaman event).</li>
                            <li><strong>Sub-tipe Komunitas</strong> otomatis menyesuaikan kategori event yang dipilih (mis. <em>Sekolah</em>, <em>Kampus</em>, atau <em>Klub Olahraga</em>) dan masih dapat diubah bila perlu.</li>
                            <li>Khusus <strong>Sekolah</strong>: ketik nama sekolah (mis. <em>SMAN 1 Cipeundeuy</em> / <em>SMA Negeri 1 Padalarang</em>) atau <strong>NPSN</strong> pada kolom pencarian, lalu pilih sekolah Anda — NPSN, Nama Sekolah, Alamat, Provinsi, dan Kota/Kabupaten terisi otomatis.</li>
                            <li>Lengkapi data <strong>Penanggung Jawab (PIC)</strong> lalu simpan. Setelah tersimpan, Anda <strong>langsung bisa klik Lanjut Daftar Event</strong> tanpa harus menunggu ACC admin!</li>
                            <li><strong>Buka Seluruh Fitur Panel:</strong> konfirmasi tautan pada <strong>email resmi sekolah</strong> (bisa diubah lewat tombol <strong>Ubah Email</strong> jika keliru) agar seluruh menu panel komunitas langsung terbuka. Tetap unggah berkas bukti kewenangan (SK/Surat Tugas) untuk pemeriksaan admin.</li>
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
                        4. Simpan Identitas Tim &amp; Susun Roster (Langkah 1 &amp; 2 Wizard)
                    </button>
                </h2>
                <div id="guideCollapse4" class="accordion-collapse collapse" aria-labelledby="guideHeading4" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <ol class="ps-3 mb-3">
                            <li>Pada <strong>Langkah 1 (Kategori &amp; Informasi Tim)</strong>, pilih kategori kompetisi, isi <strong>Nama Tim</strong>, <strong>Nama PIC</strong>, dan <strong>WhatsApp PIC</strong>, lalu klik <strong>Simpan &amp; Daftarkan Tim</strong>.</li>
                            <li>Lanjut ke <strong>Langkah 2 (Roster &amp; Dokumen)</strong>:
                                <ul class="ps-3 mt-1">
                                    <li><strong>Dokumen Wajib Tim:</strong> unggah berkas wajib tim sesuai kategori (mis. <em>Surat Keterangan Sekolah untuk Tim</em>).</li>
                                    <li><strong>Roster Atlet:</strong> klik <strong>Link Roster Atlet</strong> → <strong>Salin Link</strong> → kirim ke WhatsApp pemain (link tetap tersimpan walau halaman di-refresh). Setelah pemain mengisi, klik <strong>Setujui Masuk Tim</strong> langsung di halaman ini, lalu lengkapi <strong>Nomor Punggung</strong>, <strong>Posisi</strong>, dan pilih <strong>1 Kapten</strong>.</li>
                                    <li><strong>Pelatih (Coach) &amp; Tenaga Pendukung:</strong> pilih dari anggota aktif atau bagikan <strong>Link Roster Pelatih &amp; Tenaga Pendukung</strong>. Pengajuan coach yang masuk dapat langsung disetujui lewat tombol <strong>Setujui &amp; Masuk Roster</strong> di halaman yang sama.</li>
                                </ul>
                            </li>
                        </ol>
                        <figure class="mb-0">
                            <a href="{{ asset('assets/img/panduan/05-wizard-tim.png') }}" target="_blank" rel="noopener">
                                <img src="{{ asset('assets/img/panduan/05-wizard-tim.png') }}" alt="Tampilan wizard pendaftaran tim langkah 1" class="img-fluid rounded border shadow-sm w-100" loading="lazy">
                            </a>
                            <figcaption class="fs-11 text-muted mt-1">Wizard pendaftaran tim: isi identitas tim, simpan draft, lalu lengkapi dokumen, roster atlet, dan pelatih.</figcaption>
                        </figure>
                    </div>
                </div>
            </div>

            {{-- Tahap 5 --}}
            <div class="accordion-item">
                <h2 class="accordion-header" id="guideHeading5">
                    <button class="accordion-button collapsed fs-10 fw-bold py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse5" aria-expanded="false" aria-controls="guideCollapse5">
                        5. Atlet &amp; Coach Bergabung ke Tim Lewat Link Roster
                    </button>
                </h2>
                <div id="guideCollapse5" class="accordion-collapse collapse" aria-labelledby="guideHeading5" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <p class="mb-2">Atlet maupun coach cukup membuka <strong>Link Roster</strong> yang dibagikan pengurus tim:</p>
                        <ul class="ps-3 mb-3">
                            <li><strong>Belum punya akun (daftar dari 0):</strong> isi Email, Tanggal Lahir, dan Jenis Kelamin → klik <strong>Periksa Kesesuaian</strong> → lengkapi Data Akun &amp; Data Pelajar/Atlet (NISN 10 digit untuk sekolah, NIM untuk kampus, atau NIK untuk umum) → klik <strong>Kirim Pendaftaran</strong>. Akun otomatis login dan masuk daftar tim.</li>
                            <li><strong>Sudah punya akun:</strong> klik tombol <strong>Masuk &amp; Lanjutkan</strong>, login seperti biasa (otomatis kembali ke halaman undangan), cek kesesuaian data, lalu kirim pengajuan gabung tim.</li>
                        </ul>
                        <figure class="mb-0">
                            <a href="{{ asset('assets/img/panduan/03-link-roster-atlet.png') }}" target="_blank" rel="noopener">
                                <img src="{{ asset('assets/img/panduan/03-link-roster-atlet.png') }}" alt="Tampilan halaman Link Roster Atlet untuk gabung tim" class="img-fluid rounded border shadow-sm w-100" loading="lazy">
                            </a>
                            <figcaption class="fs-11 text-muted mt-1">Halaman Link Roster: tersedia jalur Masuk (sudah punya akun) dan daftar baru sekaligus cek kesesuaian kategori.</figcaption>
                        </figure>
                    </div>
                </div>
            </div>

            {{-- Tahap 6 --}}
            <div class="accordion-item">
                <h2 class="accordion-header" id="guideHeading6">
                    <button class="accordion-button collapsed fs-10 fw-bold py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse6" aria-expanded="false" aria-controls="guideCollapse6">
                        6. Atlet &amp; Coach Lengkapi Berkas di “Turnamen Saya”
                    </button>
                </h2>
                <div id="guideCollapse6" class="accordion-collapse collapse" aria-labelledby="guideHeading6" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <ol class="ps-3 mb-3">
                            <li>Setelah gabung lewat Link Roster, atlet &amp; coach membuka <a href="{{ route('my-events.index') }}" class="fw-semi-bold">{{ url('/my-events') }}</a> (<strong>Turnamen Saya</strong>).</li>
                            <li><strong>Untuk Atlet:</strong> unggah seluruh berkas persyaratan kategori (mis. KTP/KIA, Pasfoto, Kartu Pelajar, Raport/NISN) dalam format PDF/JPG/PNG hingga progres mencapai <strong>100% lengkap</strong>.</li>
                            <li>Jika masih muncul peringatan kuning <strong>Menunggu ACC Masuk Tim</strong>, atlet dapat langsung klik tombol <strong>Hubungi Pendaftar Tim</strong> (WhatsApp) agar pengurus mengklik <strong>Setujui Masuk Tim</strong>.</li>
                            <li><strong>Untuk Coach / Pelatih:</strong> dapat memantau turnamen yang diikuti dan mengunggah <strong>Foto Lisensi Pelatih (Opsional)</strong> langsung dari kartu turnamen.</li>
                        </ol>
                        <figure class="mb-0">
                            <a href="{{ asset('assets/img/panduan/06-berkas-atlet.png') }}" target="_blank" rel="noopener">
                                <img src="{{ asset('assets/img/panduan/06-berkas-atlet.png') }}" alt="Tampilan halaman Turnamen Saya untuk unggah berkas atlet" class="img-fluid rounded border shadow-sm w-100" loading="lazy">
                            </a>
                            <figcaption class="fs-11 text-muted mt-1">Halaman Turnamen Saya menampilkan status ACC masuk tim dan progres kelengkapan berkas masing-masing atlet.</figcaption>
                        </figure>
                    </div>
                </div>
            </div>

            {{-- Tahap 7 --}}
            <div class="accordion-item">
                <h2 class="accordion-header" id="guideHeading7">
                    <button class="accordion-button collapsed fs-10 fw-bold py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#guideCollapse7" aria-expanded="false" aria-controls="guideCollapse7">
                        7. Informasi Tambahan, Kirim Final, &amp; Status Resmi Terdaftar
                    </button>
                </h2>
                <div id="guideCollapse7" class="accordion-collapse collapse" aria-labelledby="guideHeading7" data-bs-parent="#eventRegistrationGuideAccordion">
                    <div class="accordion-body fs-10">
                        <ol class="ps-3 mb-0">
                            <li><strong>Langkah 3 (Informasi Tambahan — jika ada):</strong> jawab pertanyaan wajib dari panitia (termasuk pertanyaan lanjutan yang muncul otomatis), lalu klik <strong>Simpan Informasi Tambahan</strong>.</li>
                            <li><strong>Langkah 4 (Tinjau, Kirim &amp; Pemeriksaan):</strong> pastikan <strong>email akun pendaftar sudah terverifikasi</strong> agar tombol <strong>Daftarkan Tim Ini</strong> aktif. Periksa ringkasan tim, roster, pelatih, dan dokumen, lalu klik <strong>Daftarkan Tim Ini</strong> → <strong>Ya, Kirim Pendaftaran</strong>.</li>
                            <li><strong>Pemeriksaan Panitia &amp; Revisi:</strong> tim masuk status <strong>Menunggu Pemeriksaan</strong>. Jika ada berkas perlu diperbaiki, pengurus cukup memperbaiki sesuai catatan revisi tanpa mengulang dari awal.</li>
                            <li><strong>Pembayaran (khusus event berbayar):</strong> setelah berkas lolos, selesaikan pembayaran sesuai instruksi checkout. <em>(Untuk event gratis pendaftaran, tahap ini dilewati.)</em></li>
                            <li><strong>Resmi Terdaftar (Terkonfirmasi):</strong> setelah disetujui panitia, status tim berubah menjadi <strong>Terkonfirmasi</strong> (roster terkunci) dan tim resmi masuk jadwal &amp; bagan pertandingan.</li>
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
