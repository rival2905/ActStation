@php
    $boothTitle = $event?->title ?? 'Your team. Your moment.';
    $boothSport = $event?->sportCategory?->name ?? 'Semua cabang olahraga';
    $boothDates = $event?->starts_at?->format('d M Y');
    if ($event?->ends_at && $event->ends_at->format('Y-m-d') !== $event?->starts_at?->format('Y-m-d')) {
        $boothDates = trim(($boothDates ? $boothDates . ' — ' : '') . $event->ends_at->format('d M Y'));
    }
    $boothMeta = $boothSport . ($boothDates ? ' · ' . $boothDates : '');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#101d2c">
    <title>Photobooth — {{ $boothTitle }} · ActStation</title>
    <link rel="stylesheet" href="{{ asset('assets/css/event-photobooth.css') }}?v={{ filemtime(public_path('assets/css/event-photobooth.css')) }}">
    <script src="{{ asset('assets/js/event-photobooth-frames.js') }}?v={{ filemtime(public_path('assets/js/event-photobooth-frames.js')) }}" defer></script>
    <script src="{{ asset('assets/js/event-photobooth-export.js') }}?v={{ filemtime(public_path('assets/js/event-photobooth-export.js')) }}" defer></script>
    <script src="{{ asset('assets/js/event-photobooth.js') }}?v={{ filemtime(public_path('assets/js/event-photobooth.js')) }}" defer></script>
</head>
<body>
<div class="shell" id="photobooth" data-event-title="{{ $boothTitle }}" data-event-meta="{{ $boothMeta }}">
    <header class="topbar">
        <div class="brand" aria-label="ActStation Photobooth"><span class="brand-mark" aria-hidden="true">A</span><span>ActStation<small>PHOTO STUDIO</small></span></div>
        <div class="topbar-end"><span class="local-badge"><span aria-hidden="true"></span>100% lokal di perangkatmu</span>
            @if($eventUrl || $resultsUrl)
                <nav class="nav" aria-label="Navigasi event">
                    @if($eventUrl)<a href="{{ $eventUrl }}">Kembali ke event</a>@endif
                    @if($resultsUrl)<a href="{{ $resultsUrl }}">Jadwal & hasil</a>@endif
                </nav>
            @endif
        </div>
    </header>
    <main>
        <section class="hero" aria-labelledby="booth-heading">
            <div><p class="eyebrow">BEYOND THE GAME / ACTSTATION ORIGINALS</p><h1 id="booth-heading">MOMENMU.<br><em>PANGGUNGMU.</em></h1><p class="hero-copy">Dari pinggir lapangan sampai lingkar pertemanan. Pilih bingkai, bawa energimu, simpan ceritanya.</p></div>
            <div class="event-tag"><span class="event-tag-label">STUDIO SESSION</span><span class="event-name">{{ $boothTitle }}</span><span class="event-meta">{{ $boothMeta }}</span>@unless($event)<span class="demo-label">DEMO ORGANIZER · Bingkai contoh ActStation</span>@endunless</div>
        </section>
        <noscript><p class="error">Photobooth memerlukan JavaScript untuk memproses foto secara lokal. Aktifkan JavaScript lalu muat ulang halaman.</p></noscript>
        <nav class="steps" aria-label="Langkah photobooth">
            <button type="button" data-booth-step="1" aria-controls="booth-panel-1" aria-current="step"><span class="step-number">01</span><span><strong>Pilih bingkai</strong><small>Temukan gayamu</small></span></button>
            <button type="button" data-booth-step="2" aria-controls="booth-panel-2" disabled><span class="step-number">02</span><span><strong>Ambil momen</strong><small>Kamera atau galeri</small></span></button>
            <button type="button" data-booth-step="3" aria-controls="booth-panel-3" disabled><span class="step-number">03</span><span><strong>Racik & simpan</strong><small>Bawa pulang ceritamu</small></span></button>
        </nav>
        <div class="workspace">
            <section class="studio" aria-labelledby="studio-heading">
                <h2 id="studio-heading" class="sr-only">Ruang foto ActStation</h2>
                <section id="booth-panel-1" data-booth-panel="1" aria-labelledby="frame-heading">
                    <div class="section-heading"><div><p class="eyebrow">01 / YOUR FRAME</p><h2 id="frame-heading">Satu bingkai. Banyak cerita.</h2></div><span class="edition-tag">STUDIO COLLECTION</span></div>
                    <p class="section-copy">Pilih desain favoritmu. Pratinjau langsung mengikuti pilihanmu.</p>
                    <div class="frame-tools">
                        <label class="field" for="frame-search"><span>Cari bingkai</span><input id="frame-search" type="search" placeholder="Cari nama atau suasana…" autocomplete="off"></label>
                        <label class="field" for="frame-category"><span>Kategori</span><select id="frame-category"><option value="all">Semua kategori</option></select></label>
                    </div>
                    <div id="frame-grid" class="frame-grid" role="region" tabindex="0" aria-label="Koleksi bingkai foto"></div>
                    <p id="frame-empty" class="field-note" role="status" hidden>Tidak ada bingkai yang cocok. Coba kategori atau kata lain.</p>
                    <div class="panel-bottom"><label class="field pose-field" for="pose-count"><span>Jumlah pose</span><select id="pose-count" aria-describedby="pose-note"></select></label><p id="pose-note" class="field-note">Pilihan pose mengikuti bingkai.</p><button class="button" id="demo-from-frames" type="button" disabled>Coba pose demo</button><button class="button primary" id="use-frame" type="button" disabled>Pakai bingkai ini <span aria-hidden="true">↗</span></button></div>
                </section>
                <section id="booth-panel-2" data-booth-panel="2" aria-labelledby="capture-heading" hidden>
                    <div class="section-heading"><div><p class="eyebrow">02 / YOUR MOMENT</p><h2 id="capture-heading">Siap? Bawa energimu.</h2></div><span class="edition-tag">CAMERA / GALLERY</span></div>
                    <div class="stage">
                        <div class="stage-empty" id="stage-empty"><div class="court-icon" aria-hidden="true"><span>A</span></div><strong>Panggungnya sudah siap.</strong><p>Nyalakan kamera atau bawa foto dari galerimu.</p><span class="stage-stamp">REAL TEAM. REAL MOMENTS.</span></div>
                        <canvas id="selected-photo" width="1000" height="650" hidden role="img" aria-label="Foto pada slot terpilih"></canvas>
                        <video id="camera-preview" autoplay muted playsinline hidden aria-label="Pratinjau kamera"></video>
                        <span class="camera-label" id="camera-label" hidden>KAMERA AKTIF · CERMIN</span>
                        <div class="countdown" id="countdown" hidden aria-hidden="true"></div>
                    </div>
                    <label class="consent"><input type="checkbox" id="camera-consent" aria-describedby="privacy-note" @checked($event === null)><span>{{ $event === null ? 'Izinkan kamera untuk demo. Kamera menyala setelah tombol Nyalakan kamera ditekan.' : 'Saya setuju menyalakan kamera untuk mengambil foto.' }}</span></label>
                    <div class="actions capture-actions"><button class="button secondary" id="camera-toggle" type="button" disabled>Nyalakan kamera</button><button class="button primary" id="capture-photo" type="button" disabled>Ambil foto</button><button class="button" id="choose-photo" type="button" disabled>Pilih dari galeri</button></div>
                    <input class="sr-only" type="file" id="photo-file" accept="image/jpeg,image/png,image/webp" tabindex="-1" aria-label="Pilih satu foto JPG, PNG, atau WebP untuk slot terpilih">
                    <div class="camera-tools"><label class="field" for="timer-seconds"><span>Timer</span><select id="timer-seconds"><option value="0">Tanpa timer</option><option value="3" selected>3 detik</option><option value="5">5 detik</option><option value="10">10 detik</option></select></label><button class="button" id="flip-camera" type="button" disabled>Balik kamera</button><label class="check-field"><input id="mirror-camera" type="checkbox" checked>Cermin</label><label class="check-field"><input id="sound-on" type="checkbox" checked>Suara timer</label></div>
                    <div class="actions"><button class="button secondary" id="capture-all" type="button" disabled>Ambil semua pose</button><button class="button" id="fullscreen-camera" type="button" disabled>Kamera layar penuh</button><button class="button text-button" id="demo-poses" type="button" disabled>Coba pose demo</button></div>
                    <p class="slot-note">JPG, PNG, WebP · maks. 12 MB, 36 megapiksel, sisi 12.000 px. Kamera memerlukan HTTPS atau localhost. Pose demo bukan foto pribadimu.</p>
                    <div class="panel-bottom"><p class="field-note">Isi semua slot, lalu beri sentuhan terakhirmu.</p><button class="button primary" id="customize-photos" type="button" disabled>Racik hasil fotomu <span aria-hidden="true">↗</span></button></div>
                </section>
                <section id="booth-panel-3" data-booth-panel="3" aria-labelledby="customize-heading" hidden>
                    <div class="section-heading"><div><p class="eyebrow">03 / YOUR SIGNATURE</p><h2 id="customize-heading">Sedikit sentuhan. Khas kamu.</h2></div><span class="edition-tag">FINISHING ROOM</span></div>
                    <p class="section-copy">Pilih slot di bawah untuk mengatur potongan fotonya. Lihat hasilnya langsung di pratinjau.</p>
                    <div class="edit-card">
                        <label class="field" for="look-filter"><span>Nuansa foto</span><select id="look-filter"></select></label>
                        <div class="range-fields"><label class="field" for="photo-zoom"><span>Perbesar foto</span><input id="photo-zoom" type="range" min="1" max="3" step="0.05" value="1" disabled></label><label class="field" for="photo-x"><span>Geser kiri / kanan</span><input id="photo-x" type="range" min="-1" max="1" step="0.05" value="0" disabled></label><label class="field" for="photo-y"><span>Geser atas / bawah</span><input id="photo-y" type="range" min="-1" max="1" step="0.05" value="0" disabled></label></div>
                        <label class="field" for="frame-caption"><span>Pesan di bingkai <small>Opsional · maks. 50 karakter</small></span><input id="frame-caption" type="text" maxlength="50" placeholder="Satu tim. Seribu cerita." autocomplete="off"></label>
                    </div>
                    <div class="export-heading"><h3>Simpan momenmu</h3><p>Foto tetap lokal. Pilih format yang paling pas.</p></div>
                    <div class="download-actions"><button class="button primary" id="download-strip" type="button" disabled>Unduh strip PNG</button><button class="button secondary" id="download-story" type="button" disabled>Unduh Story PNG</button><button class="button" id="download-gif" type="button" disabled>Unduh GIF</button><button class="button" id="download-video" type="button" disabled>Unduh video</button></div>
                    <div class="share-row"><label class="field" for="share-format"><span>Format berbagi</span><select id="share-format"><option value="strip">Strip PNG</option><option value="story">Story PNG</option><option value="gif">GIF</option><option value="video">Video</option></select></label><button class="button" id="preview-output" type="button" aria-haspopup="dialog" disabled>Pratinjau format</button><button class="button secondary" id="share-output" type="button" disabled>Bagikan hasil</button></div>
                    <label class="check-field"><input id="video-sound" type="checkbox" checked>Efek suara untuk video (tanpa mikrofon)</label>
                    <p class="download-note">Dukungan GIF, video, dan berbagi bergantung pada browser. Jika berbagi tidak tersedia, simpan hasil lalu bagikan dari galeri perangkatmu.</p>
                </section>
                <div class="session-photos"><div class="section-heading compact"><h3>Pose dalam sesimu</h3><button class="button text-button danger" id="remove-photo" type="button" disabled>Hapus foto terpilih</button></div><div class="slots" id="photo-slots" role="group" aria-label="Pilih slot foto yang ingin diisi, diatur, atau diganti"></div><p class="slot-note">Pilih slot untuk mengatur atau mengganti foto. Ganti foto lewat langkah Ambil momen.</p></div>
                <div class="session-feedback"><p class="status" id="booth-status" role="status" aria-live="polite" aria-atomic="true">Menyiapkan photobooth…</p><p class="error" id="booth-error" role="alert" hidden></p></div>
            </section>
            <aside class="print-panel" aria-labelledby="print-heading">
                <div class="section-heading compact"><div><p class="eyebrow">LIVE PREVIEW</p><h2 id="print-heading">Cerita dalam bingkai.</h2></div><span class="live-dot" aria-hidden="true"></span></div>
                <div class="preview-toolbar"><p class="preview-label">ACTSTATION ORIGINAL FRAME</p><button class="button icon-button" id="fullscreen-preview" type="button" aria-label="Perbesar pratinjau" aria-haspopup="dialog">⛶</button></div>
                <div class="print-preview"><canvas id="strip-preview" width="720" height="1800" role="img" aria-label="Pratinjau strip foto dengan bingkai terpilih"></canvas></div>
                <p class="print-count" id="photo-count">0 dari 3 foto terisi</p>
                <button class="button outline combine-trigger" id="combine-open" type="button" aria-haspopup="dialog" disabled>Gabungkan beberapa strip <span aria-hidden="true">+</span></button><p class="download-note">Buat satu kolase dari strip sesimu atau gambar lokal.</p>
            </aside>
        </div>
        <div class="privacy-bar"><span class="privacy-symbol" aria-hidden="true">◇</span><div><strong>Kenanganmu, milikmu.</strong><p class="privacy" id="privacy-note">Privat di perangkatmu. Foto tidak diunggah, dikirim, atau disimpan di server maupun penyimpanan browser. Unduhan hanya tersimpan jika kamu memilihnya. Foto sesi hilang saat halaman dimuat ulang atau ditutup. Berbagi hanya berjalan atas pilihanmu.</p></div></div>
    </main>
    <footer class="footer"><span>ACTSTATION · PLAY. CONNECT. BELONG.</span><span>LOCAL PHOTOS. REAL MEMORIES.</span></footer>
    <dialog id="preview-dialog" class="preview-dialog" aria-labelledby="fullscreen-heading">
        <div class="dialog-heading"><h2 id="fullscreen-heading">Momenmu, lebih dekat.</h2><form method="dialog"><button class="button" type="submit" aria-label="Tutup pratinjau">Tutup <span aria-hidden="true">×</span></button></form></div>
        <div class="fullscreen-stage"><canvas id="fullscreen-canvas" width="720" height="1800" role="img" aria-label="Pratinjau besar strip foto"></canvas><img id="output-image" alt="Pratinjau hasil ekspor" hidden><video id="output-video" controls playsinline aria-label="Pratinjau video" hidden></video></div>
    </dialog>
    <dialog id="combine-dialog" class="combine-dialog" aria-labelledby="combine-heading">
        <div class="dialog-heading"><div><p class="eyebrow">BETTER TOGETHER</p><h2 id="combine-heading">Beda momen. Satu cerita.</h2></div><form method="dialog"><button class="button" type="submit" aria-label="Tutup penggabung strip">Tutup <span aria-hidden="true">×</span></button></form></div>
        <p class="section-copy">Gabungkan strip atau gambar pilihanmu. Semua diproses lokal di perangkat ini.</p>
        <div class="combine-controls"><button class="button secondary" id="combine-add-current" type="button">Tambah strip sesi ini</button><label class="field upload-field" for="combine-file"><span>Tambah gambar dari perangkat</span><input id="combine-file" type="file" accept="image/jpeg,image/png,image/webp" multiple></label><label class="field" for="combine-layout"><span>Tata letak kolase</span><select id="combine-layout"><option value="side-by-side">Berdampingan</option><option value="tilted">Miring / scrapbook</option><option value="stacked">Bertumpuk</option></select></label></div>
        <div id="combine-items" class="combine-items" role="group" aria-label="Gambar dalam kolase"></div>
        <div class="combine-preview-wrap"><canvas id="combine-preview" width="1200" height="1200" role="img" aria-label="Pratinjau kolase gabungan"></canvas></div>
        <p id="combine-status" class="status" role="status" aria-live="polite" aria-atomic="true"></p><p id="combine-error" class="error" role="alert" hidden></p>
        <div class="dialog-actions"><button class="button text-button danger" id="combine-clear" type="button">Kosongkan kolase</button><button class="button primary" id="combine-download" type="button" disabled>Unduh kolase PNG</button></div>
    </dialog>
</div>
</body>
</html>
