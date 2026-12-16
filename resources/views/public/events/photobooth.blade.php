@php
    $boothTitle = $event?->title ?? 'Every Moment Deserves a Spotlight.';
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
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#101d2c">
    <title>ActStation Studio — {{ $boothTitle }} · ActStation</title>
    <link rel="stylesheet" href="{{ asset('assets/css/event-photobooth.css') }}?v={{ filemtime(public_path('assets/css/event-photobooth.css')) }}">
    <script src="{{ asset('assets/js/event-photobooth-frames.js') }}?v={{ filemtime(public_path('assets/js/event-photobooth-frames.js')) }}" defer></script>
    <script src="{{ asset('assets/js/event-photobooth-export.js') }}?v={{ filemtime(public_path('assets/js/event-photobooth-export.js')) }}" defer></script>
    <script src="{{ asset('assets/js/event-photobooth.js') }}?v={{ filemtime(public_path('assets/js/event-photobooth.js')) }}" defer></script>
    @php
        $photoboothStudioEntry = 'resources/js/photobooth/studio.js';
        $hasPhotoboothStudioVite = file_exists(public_path('hot'));
        if (! $hasPhotoboothStudioVite && file_exists(public_path('build/manifest.json'))) {
            $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true) ?: [];
            $hasPhotoboothStudioVite = isset($manifest[$photoboothStudioEntry]);
        }
    @endphp
    @if($hasPhotoboothStudioVite)
        @vite('resources/js/photobooth/studio.js')
    @endif
</head>
<body>
<div id="photobooth" data-event-title="{{ $boothTitle }}" data-event-meta="{{ $boothMeta }}" data-studio="{{ json_encode($studio ?? []) }}"
     @if($event) data-public-booth="{{ route('events.photobooth', $event->slug, false) }}" @endif>
    <header class="topbar">
        <div class="brand"><svg viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="12" fill="currentColor"/><path d="M6 31 19 9h7l8 22h-8l-2-6H15l4-6h3l-1-3-8 15Z" fill="#101222"/><path d="M31 5l1 4 4 1-4 1-1 4-1-4-4-1 4-1Z" fill="#101222"/></svg><h1>ActStation <em>Studio</em></h1></div>
        <span class="event-label">{{ ($studio['preview'] ?? false) ? 'Pratinjau · ' : '' }}{{ $boothTitle }}</span>
        <div class="row history">
            <button id="undo" class="icon" data-icon="undo" aria-label="Urungkan" title="Urungkan" disabled></button>
            <button id="redo" class="icon" data-icon="redo" aria-label="Ulangi" title="Ulangi" disabled></button>
        </div>
        <button class="ghost" id="privacy" data-icon="lock" aria-label="Privasi foto"><span>Foto lokal</span></button>
        <button class="primary" data-icon="download" id="open-export">Ekspor</button>
    </header>
    <main id="workspace">
        <aside class="library" id="library">
            <div class="row"><h2>Template <small id="total"></small></h2>
                <button id="random" class="icon push" title="Template acak" data-icon="shuffle" aria-label="Template acak"></button>
                <button class="icon mobile" data-close data-icon="down" aria-label="Tutup katalog"></button>
            </div>
            <div class="row"><label class="search" data-icon="search"><input id="frame-search" type="search" placeholder="Cari template atau gaya" aria-label="Cari template"></label>
                <button id="toggle-filters" class="icon" data-icon="tune" aria-label="Filter katalog" aria-expanded="false"></button>
            </div>
            <div id="filters" hidden>
                <select id="frame-category" aria-label="Kategori"></select>
                <div class="row"><select id="pose-filter" aria-label="Filter pose"></select><select id="ratio-filter" aria-label="Filter rasio"></select></div>
            </div>
            <nav class="row shelf" aria-label="Koleksi">
                <button data-shelf="all" aria-pressed="true">Semua</button><button data-shelf="picks">Pilihan</button><button data-shelf="likes">Favorit</button><button data-shelf="recent">Terakhir</button>
            </nav>
            <div class="scroll"><div id="frame-grid"></div><p id="frame-empty" hidden>Tidak ada template yang cocok. Coba koleksi atau filter lain.</p></div>
        </aside>
        <section class="stage" id="booth-panel-2" aria-label="Studio">
            <div class="row toolbar">
                <div class="row modes" aria-label="Tampilan">
                    <button data-mode="flat" aria-pressed="true" data-icon="frame">Desain</button>
                    <button data-mode="machine" data-icon="box">Booth 3D</button>
                    <button data-mode="card">Kartu</button>
                    <button data-mode="diorama">Diorama</button>
                </div>
                <button class="icon" id="fullscreen-preview" data-icon="expand" aria-label="Perbesar pratinjau" title="Layar penuh"></button>
            </div>
            <div id="artboard">
                <canvas id="strip-preview" width="1080" height="1350" aria-label="Desain aktif"></canvas>
                <canvas id="world" width="960" height="1080" hidden aria-label="Studio 3D interaktif"></canvas>
                <div id="timeline" hidden></div>
                <div id="live" hidden>
                    <video id="camera-preview" autoplay muted playsinline></video>
                    <canvas id="overlay"></canvas><div id="grid" hidden></div>
                    <span id="countdown" hidden></span>
                </div>
            </div>
            <div class="row stage-tools">
                <strong id="frame-name"></strong><span class="mono" id="size"></span>
                <button id="favorite" class="icon" data-icon="heart" aria-label="Favorit" title="Favorit"></button>
                <button id="print" hidden>Cetak 3D</button><button id="flip" hidden>Balik</button>
                <select id="scene" aria-label="Adegan 3D" hidden></select>
            </div>
            <div class="session">
                <div class="row">
                    <div id="photo-slots" role="group" aria-label="Pose dalam sesi"></div>
                    <div class="progress-info"><b id="photo-count"></b><small>POSE</small></div>
                    <button class="icon" id="remove-photo" data-icon="trash" aria-label="Hapus foto" title="Hapus foto" disabled></button>
                    <button class="icon" id="duplicate" data-icon="copy" aria-label="Duplikat pose" title="Duplikat ke slot kosong"></button>
                    <button class="mobile primary" id="quick" data-icon="camera">Foto</button>
                </div>
                <div class="row" id="live-actions" hidden><button id="camera-stop">Stop</button><button id="capture-photo" class="primary" disabled>Ambil foto</button><button id="capture-all" disabled>Semua</button></div>
                <p id="booth-status" role="status">Menyiapkan studio…</p>
                <p id="booth-error" role="alert" hidden></p>
            </div>
        </section>
        <aside class="inspector" id="inspector">
            <nav class="tools" aria-label="Alat studio">
                <button class="mobile" data-tab="catalog" data-icon="frame">Template</button>
                <button data-tab="photos" data-icon="camera">Foto</button>
                <button data-tab="edit" data-icon="tune">Edit</button>
                <button data-tab="layers" data-icon="layers">Layer</button>
                <button data-tab="motion" data-icon="movie">Reels</button>
            </nav>
            <div class="pane" id="pane">
                <button class="icon mobile collapse" data-close data-icon="down" aria-label="Tutup pengaturan"></button>
                <section id="photos" data-panel>
                    <h2>Isi fotomu</h2>
                    <div class="row sources"><button class="primary" id="choose-photo" data-icon="gallery">Galeri</button><button id="camera-settings" data-icon="camera" aria-expanded="false">Kamera</button></div>
                    <input type="file" id="photo-file" accept="image/jpeg,image/png,image/webp" multiple hidden>
                    <div id="camera" hidden>
                        <label class="check"><input type="checkbox" id="camera-consent" aria-describedby="privacy-note" @checked($event === null)><span>{{ $event === null ? 'Izinkan kamera untuk demo. Kamera menyala setelah tombol Nyalakan kamera ditekan.' : 'Saya setuju menyalakan kamera untuk mengambil foto.' }}</span></label>
                        <button id="camera-toggle" class="primary" disabled>Nyalakan kamera</button>
                        <select id="device" aria-label="Kamera"><option value="">Kamera otomatis</option></select>
                        <div class="row"><select id="timer-seconds" aria-label="Timer"><option value="0">Tanpa timer</option><option value="3" selected>3 detik</option><option value="5">5 detik</option><option value="10">10 detik</option></select><button id="flip-camera">Balik kamera</button></div>
                        <div class="row wrap"><label><input type="checkbox" id="mirror-camera" checked>Cermin</label><label><input type="checkbox" id="sound-on" checked>Suara</label><label><input type="checkbox" id="show-grid">Kisi</label></div>
                        <label>Filter wajah lokal<select id="ar"><option value="">Tanpa filter AR</option></select></label>
                        <label><input type="checkbox" id="group">Pose bersama</label>
                        <button id="challenge" data-icon="shuffle">Acak tantangan pose</button>
                        <p id="guide"></p>
                        <button id="fullscreen-camera">Layar penuh kamera</button>
                    </div>
                    <button class="demo" id="demo-poses" data-icon="spark">Coba pose demo</button>
                    <small>JPG, PNG, WebP · hingga 12 MB per foto</small>
                    <hr>
                    <h3>Pengaturan desain</h3>
                    <label>Jumlah pose<select id="pose-count"></select></label>
                    <div id="personal"></div>
                    <label>Caption<input id="frame-caption" maxlength="50" placeholder="Tulis pesan singkat"></label>
                    <label id="logo-field" hidden>Logo tim<input type="file" id="team-logo" accept="image/jpeg,image/png,image/webp"></label>
                    <small id="fan" hidden>Kartu hiburan buatan sendiri. Bukan penghargaan atau statistik resmi.</small>
                </section>
                <section id="edit" data-panel hidden>
                    <h2>Atur foto</h2>
                    <p id="need-photo">Isi pose yang dipilih dahulu.</p>
                    <div id="adjustments"></div>
                    <div id="pose-tools" class="row"><button id="earlier">Geser kiri</button><button id="later">Geser kanan</button></div>
                    <details id="background-tools"><summary>Potong latar dengan AI</summary>
                        <p>Pemrosesan lokal. Unduh model saat pertama dipakai.</p>
                        <label>Latar<select id="background"></select></label>
                        <input type="color" id="bg-color" aria-label="Warna latar" value="#bafe55" hidden>
                        <input type="file" id="bg-file" aria-label="Gambar latar" accept="image/jpeg,image/png,image/webp" hidden>
                        <label>Perhalus tepi<input id="smooth" type="range" min="0" max="10" value="3"></label>
                        <label><input type="checkbox" id="shadow">Bayangan</label>
                        <label><input type="checkbox" id="outline">Garis stiker</label>
                        <label><input type="checkbox" id="refine">Rapikan manual sebelum menerapkan</label>
                        <div class="row"><button id="segment" class="primary">Terapkan</button><button id="restore">Foto asli</button></div>
                    </details>
                </section>
                <section id="layers" data-panel hidden><h2>Teks & stiker</h2><div id="layer-controls"></div></section>
                <section id="motion" data-panel hidden><h2>Cinematic Reels</h2><div id="motion-controls"></div></section>
                <section id="effects"><hr><h3>Material & efek</h3>
                    <label>Efek<select id="effect"></select></label>
                    <label>Intensitas<input type="range" id="intensity" min="0" max="100" value="65"></label>
                    <label><input type="checkbox" id="tilt">Ikuti kemiringan perangkat</label>
                    <label><input type="checkbox" id="save-style">Ingat template & efek</label>
                </section>
            </div>
        </aside>
    </main>
    <noscript>Aktifkan JavaScript untuk memakai studio.</noscript>
    <dialog id="privacy-dialog"><div class="dialog-heading"><h2>Privasi foto</h2><form method="dialog"><button>Tutup</button></form></div>
        <p id="privacy-note">Foto dan pelacakan wajah diproses di perangkatmu. Foto hilang saat halaman dimuat ulang atau ditutup. Favorit, riwayat template dan preferensi desain tersimpan lokal tanpa foto. Berbagi hanya berjalan atas pilihanmu.</p>
        @if($eventUrl)<a href="{{ $eventUrl }}">Kembali ke event</a>@endif
        @if($resultsUrl)<a href="{{ $resultsUrl }}">Jadwal & hasil</a>@endif
    </dialog>
    <dialog id="mask-editor">
        <h2>Rapikan potongan</h2>
        <p>Usap area foto untuk menghapus latar atau mengembalikan detail yang terpotong.</p>
        <canvas id="mask-canvas" aria-label="Sunting potongan foto"></canvas>
        <div class="row"><select id="brush" aria-label="Kuas"><option value="erase">Hapus</option><option value="restore">Pulihkan</option></select>
            <input type="range" aria-label="Ukuran kuas" id="brush-size" min="1" max="20" value="6"></div>
        <form method="dialog" class="row"><button value="cancel">Batal</button><button class="primary" value="save">Simpan potongan</button></form>
    </dialog>
    <dialog id="export"><div class="dialog-heading"><h2>Ekspor & bagikan</h2><form method="dialog"><button>Tutup</button></form></div>
        <p id="export-note" role="status"></p>
        <div class="downloads">
            <button class="primary" id="download-strip">PNG</button><button id="download-story">Story PNG</button>
            <button id="download-gif">GIF</button><button id="download-video">Video</button>
        </div>
        <button id="cancel-export" hidden>Batalkan ekspor</button>
        <div class="row"><select id="share-format" aria-label="Format berbagi"><option value="strip">PNG</option><option value="story">Story</option><option value="gif">GIF</option><option value="video">Video</option></select><button id="preview-output">Pratinjau</button><button id="share-output">Bagikan</button></div>
        <small>Video MP4 atau WebM sesuai browser. Jika menu berbagi tidak tersedia, file diunduh.</small>
        <button id="combine-open" data-icon="layers">Gabungkan beberapa strip</button>
        <hr><h3>Buat versi kamu</h3><p>Link hanya membuka template, tanpa foto atau teks pribadi.
            @if(!$event) Link demo memerlukan akses panel.
            @elseif($studio['preview'] ?? false) Link publik tersedia saat booth aktif sesuai jadwal.
            @endif
        </p>
        <div class="row"><button id="copy-link">Salin link</button><button id="qr">QR template</button><a id="remix">Buat versi kamu</a></div>
        <div id="qr-result" hidden></div>
        <textarea id="social" rows="3" maxlength="500" aria-label="Caption berbagi"></textarea>
        <div class="row"><button id="preset">Ide caption</button><button id="copy-caption">Salin caption</button></div>
        <button id="new-session">Mulai sesi baru</button>
    </dialog>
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
