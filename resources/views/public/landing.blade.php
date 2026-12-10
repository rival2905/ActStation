@extends('layouts.public')

@section('title', 'ActStation — Gerakan & Ekosistem Pembinaan Olahraga Akar Rumput Terbuka')
@section('meta_description', 'Inisiatif ekosistem olahraga akar rumput terbuka lintas cabang untuk sekolah, klub lokal, dan panitia komunitas dengan transparansi rekening bersama Escrow 100% serta verifikasi atlet yang adil.')
@section('meta_keywords', 'gerakan olahraga komunitas, pembinaan atlet muda, kompetisi multi-cabor, transparansi dana turnamen, rekening bersama escrow, arsip digital atlet, actstation')
@section('og_title', 'ActStation — Gerakan & Ekosistem Pembinaan Olahraga Akar Rumput Terbuka')
@section('og_description', 'Ruang tumbuh yang adil bagi atlet muda lintas cabang olahraga dengan tata kelola terbuka, transparansi dana komunitas, dan verifikasi usia jujur.')
@section('og_image', asset('assets/img/nonprofit/hero-community-sports-3d.jpg'))

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    chr(64) . 'context' => 'https://schema.org',
    chr(64) . 'graph' => [
        [
            chr(64) . 'type' => 'WebSite',
            chr(64) . 'id' => url('/') . '#website',
            'url' => url('/'),
            'name' => 'ActStation',
            'description' => 'Inisiatif Ekosistem Pembinaan Olahraga Akar Rumput Terbuka Multi-Cabor',
            'inLanguage' => 'id-ID',
            'potentialAction' => [
                chr(64) . 'type' => 'SearchAction',
                'target' => route('events.index') . '?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ],
        [
            chr(64) . 'type' => 'SportsOrganization',
            chr(64) . 'id' => url('/') . '#organization',
            'name' => 'ActStation',
            'url' => url('/'),
            'logo' => asset('assets/img/logo_fav.png'),
            'description' => 'Gerakan dan ekosistem pembinaan olahraga akar rumput terbuka dengan transparansi dana rekening bersama Escrow 100% dan arsip verifikasi atlet yang adil.',
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('is_landing', 'true')

@section('content')
    <!-- ============================================ -->
    <!-- Hero Editorial Section                       -->
    <!-- ============================================ -->
    <section class="np-hero" id="banner">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="np-eyebrow">
                        <span class="np-eyebrow-dot" aria-hidden="true"></span>
                        Gerakan Pembinaan Olahraga Akar Rumput
                    </span>

                    <h1 class="np-hero-title">
                        Ruang Tumbuh yang Adil bagi Setiap <em>Atlet Muda</em> di Seluruh Negeri.
                    </h1>

                    <p class="np-hero-lead mb-4">
                        ActStation adalah inisiatif ekosistem olahraga terbuka yang menghubungkan sekolah, klub lokal, panitia relawan, dan keluarga lintas cabang olahraga—agar setiap ajang pembinaan berlangsung aman, jujur usia, dan transparan dananya.
                    </p>

                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <a class="np-btn-accent" href="{{ route('events.index') }}">
                            Jelajahi Kompetisi Aktif <span class="fas fa-arrow-right"></span>
                        </a>
                        <a class="np-btn-outline-teal" href="{{ route('scoreboard.public.index') }}">
                            <span class="fas fa-stopwatch"></span> Coba Scoreboard
                        </a>
                    </div>

                    <div class="mt-3">
                        @auth
                            @if(Auth::user()->hasRole('organizer') || Auth::user()->hasRole('superadmin'))
                                <a class="np-role-link pt-1" href="{{ route('panel.organizer.events.create') }}">
                                    Selenggarakan program kompetisi komunitas <span class="fas fa-arrow-right"></span>
                                </a>
                            @else
                                <a class="np-role-link pt-1" href="{{ route('panel.organizer.apply') }}">
                                    Ajukan diri sebagai penyelenggara komunitas <span class="fas fa-arrow-right"></span>
                                </a>
                            @endif
                        @else
                            <a class="np-role-link pt-1" href="{{ route('register') }}">
                                Daftarkan sekolah, klub, atau komunitas Anda secara gratis <span class="fas fa-arrow-right"></span>
                            </a>
                        @endauth
                    </div>

                    <div class="np-trust-list">
                        <div class="np-trust-item">
                            <span class="fas fa-shield-alt"></span>
                            <span>100% Transparansi Rekening Bersama</span>
                        </div>
                        <div class="np-trust-item">
                            <span class="fas fa-balance-scale"></span>
                            <span>Verifikasi Usia Atlet Jujur</span>
                        </div>
                        <div class="np-trust-item">
                            <span class="fas fa-hands-helping"></span>
                            <span>Terbuka Lintas Cabang Olahraga</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="np-hero-media">
                        <div class="np-hero-backdrop-shape" aria-hidden="true"></div>
                        <div class="np-hero-frame-wrap">
                            <div class="np-hero-frame">
                                <img
                                    src="{{ asset('assets/img/nonprofit/hero-community-sports-3d.webp') }}"
                                    alt="Diorama 3D atlet muda di lapangan komunitas dengan bola basket, bola sepak, dan raket"
                                    width="1280" height="960"
                                    fetchpriority="high"
                                />
                            </div>
                            <div class="np-floating-pledge">
                                <div class="np-pledge-icon" aria-hidden="true">
                                    <span class="fas fa-hand-holding-heart"></span>
                                </div>
                                <div>
                                    <div class="fw-bold" style="color: var(--np-heading); font-size: 0.92rem;">Janji Akuntabilitas Dana Komunitas</div>
                                    <div style="color: var(--np-muted); font-size: 0.8rem; line-height: 1.45;">
                                        Iuran peserta &amp; akses tribun dijaga di rekening bersama hingga izin lapangan dan pertandingan benar-benar tuntas.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- Active Community Programs / Competitions     -->
    <!-- ============================================ -->
    <section class="np-section np-section-sand" id="kompetisi-aktif">
        <div class="container">
            <div class="row justify-content-between align-items-end g-3 mb-5">
                <div class="col-lg-8">
                    <span class="np-eyebrow">Agenda &amp; Kompetisi Terbuka</span>
                    <h2 class="np-section-title mb-2">Kompetisi &amp; Kejuaraan</h2>
                    <p class="np-section-subtitle mb-0">
                        Jelajahi ajang pembinaan lintas cabang olahraga yang terbuka bagi sekolah, klub binaan, maupun peserta mandiri.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a class="np-btn-outline-teal np-btn-accent-sm" href="{{ route('events.index') }}">
                        Lihat Semua Kompetisi <span class="fas fa-arrow-right"></span>
                    </a>
                </div>
            </div>

            @php
                $singleFeaturedEvent = $featuredEvents->count() === 1;
                $eventColClass = match ($featuredEvents->count()) {
                    1 => 'col-12',
                    2 => 'col-md-6',
                    default => 'col-md-6 col-lg-4',
                };
            @endphp
            <div class="row g-4">
                @forelse($featuredEvents as $event)
                    <div class="{{ $eventColClass }}">
                        @php
                            $registrationOpen = $event->status === 'published' && $event->registration_open
                                && (! $event->registration_deadline || $event->registration_deadline->isFuture())
                                && (! $event->ends_at || $event->ends_at->gte(today()));
                        @endphp
                        <article @class(['np-event-card', 'np-event-card-featured' => $singleFeaturedEvent])>
                            <div class="np-event-media">
                                @if($event->banner_image)
                                    <img
                                        src="{{ asset('storage/' . $event->banner_image) }}"
                                        alt="{{ $event->title }}"
                                        loading="lazy"
                                    />
                                @else
                                    <div class="np-event-media-placeholder">
                                        <span class="{{ $event->sportCategory?->icon ?? 'fas fa-medal' }} fa-3x" style="color: #27bcfd;"></span>
                                        <span class="small fw-semibold opacity-75">{{ $event->sportCategory?->name ?? 'Kompetisi Komunitas' }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <span class="np-badge-sport">{{ $event->sportCategory?->name ?? 'Multi-Cabor' }}</span>
                                    <span class="np-badge-status">{{ match (true) {
                                        $registrationOpen => 'Pendaftaran Dibuka',
                                        $event->status === 'ongoing' => 'Sedang Berlangsung',
                                        $event->status === 'completed' => 'Selesai',
                                        default => 'Pendaftaran Tidak Dibuka',
                                    } }}</span>
                                </div>

                                <h3 class="h5 fw-bold mb-2" style="line-height: 1.35;">
                                    <a href="{{ route('events.show', $event->slug) }}" class="text-decoration-none" style="color: var(--np-heading);">
                                        {{ $event->title }}
                                    </a>
                                </h3>

                                <div class="small mb-2 d-flex align-items-center gap-2" style="color: var(--np-muted);">
                                    <span class="fas fa-calendar-alt" style="color: var(--np-primary);"></span>
                                    <span>{{ $event->starts_at?->format('d M Y') }} s.d. {{ $event->ends_at?->format('d M Y') }}</span>
                                </div>

                                <div class="small mb-3 d-flex align-items-center gap-2" style="color: var(--np-muted);">
                                    <span class="fas fa-hand-holding-heart" style="color: var(--np-success-emphasis);"></span>
                                    <span>Kontribusi: <strong style="color: var(--np-heading);">{{ $event->registrationPriceLabel() }}</strong></span>
                                </div>

                                @if($event->categories->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1 mb-4">
                                        @foreach($event->categories->take(3) as $c)
                                            <span class="np-event-chip">{{ $c->name }}</span>
                                        @endforeach
                                        @if($event->categories->count() > 3)
                                            <span class="np-event-chip">+{{ $event->categories->count() - 3 }} kategori</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="mt-auto d-flex flex-wrap gap-2">
                                    <a href="{{ route('events.schedule', $event->slug) }}" class="np-btn-outline-teal np-btn-accent-sm">
                                        Lihat Jadwal
                                    </a>
                                    @if($registrationOpen)
                                        <a href="{{ route('events.register', $event->slug) }}" class="np-btn-accent np-btn-accent-sm">
                                            Daftar
                                        </a>
                                    @endif
                                    @if($event->ticketSalesAreOpen())
                                        <a href="{{ route('events.tickets', $event->slug) }}" class="np-btn-accent np-btn-accent-sm">
                                            Beli Tiket
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="np-role-card text-center align-items-center py-5">
                            <div class="np-role-icon primary mb-3">
                                <span class="fas fa-calendar-alt"></span>
                            </div>
                            <h3 class="h5 fw-bold mb-2">Belum Ada Agenda Kompetisi Aktif</h3>
                            <p class="np-section-subtitle mb-4" style="max-width: 520px;">
                                Jadwal kompetisi komunitas berikutnya sedang disiapkan. Anda juga dapat menginisiasi turnamen pembinaan bersama komunitas Anda.
                            </p>
                            <a href="{{ route('panel.organizer.apply') }}" class="np-btn-accent np-btn-accent-sm">
                                Ajukan Program Kompetisi
                            </a>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- Live Community Impact & Open Multi-Sport     -->
    <!-- ============================================ -->
    <section class="np-impact-section">
        <div class="container">
            <div class="np-impact-card">
                <div class="row g-4 align-items-start">
                    <div class="col-6 col-lg-3">
                        <div class="np-stat-number is-primary">{{ number_format($impactStats['athletes'] ?? 0, 0, ',', '.') }}</div>
                        <div class="np-stat-label">Atlet Binaan Terdaftar</div>
                        <p class="np-stat-desc">Tercatat dalam arsip komunitas &amp; siap bertanding secara adil.</p>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="np-stat-number is-success">{{ number_format($impactStats['communities'] ?? 0, 0, ',', '.') }}</div>
                        <div class="np-stat-label">Klub &amp; Komunitas Aktif</div>
                        <p class="np-stat-desc">Sekolah, klub binaan daerah, dan kolektif olahraga lokal.</p>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="np-stat-number is-info">{{ number_format($impactStats['sports'] ?? 0, 0, ',', '.') }}</div>
                        <div class="np-stat-label">Cabang Olahraga Terbuka</div>
                        <p class="np-stat-desc">Ekosistem inklusif tanpa dikunci pada satu cabang tertentu.</p>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="np-stat-number is-warning">100%</div>
                        <div class="np-stat-label">Komitmen Transparansi</div>
                        <p class="np-stat-desc">Pencairan dana panitia bertahap berbasis bukti lapangan.</p>
                    </div>
                </div>

                @if(($activeSportCategories ?? collect())->isNotEmpty())
                    <div class="np-sports-strip">
                        <div class="small fw-semibold text-uppercase" style="letter-spacing: 0.08em; color: #9da9bb;">
                            Ruang Pembinaan Lintas Cabang:
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($activeSportCategories as $sport)
                                <a class="np-sport-pill" href="{{ route('events.index', ['sport_category_id' => $sport->id]) }}">
                                    <span class="{{ $sport->icon ?: 'fas fa-medal' }}" style="color: #27bcfd;"></span>
                                    <span>{{ $sport->name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- Mission & 3 Pillars of Governance            -->
    <!-- ============================================ -->
    <section class="np-section" id="escrow-protection">
        <div class="container" id="misi-transparansi">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="np-eyebrow">Akuntabilitas &amp; Keadilan Kompetisi</span>
                    <h2 class="np-section-title">Mengapa Komunitas Mempercayai Ruang Bersama Ini</h2>
                    <p class="np-section-subtitle mb-0">
                        Kami membangun tata kelola kompetisi akar rumput yang terbuka agar orang tua, pelatih, sekolah, dan panitia relawan dapat fokus membina generasi muda—tanpa khawatir kecurangan dana maupun manipulasi usia.
                    </p>
                </div>
            </div>

            <!-- Pilar 01: Transparansi Dana -->
            <div class="row align-items-center g-4 g-lg-5 py-4">
                <div class="col-lg-6">
                    <div class="np-pillar-photo">
                        <img
                            src="{{ asset('assets/img/nonprofit/pillar-transparency-3d.webp') }}"
                            alt="Diorama 3D brankas dan koin yang menggambarkan perlindungan rekening bersama"
                            width="1280" height="960"
                            loading="lazy"
                        />
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="np-pillar-index">
                        <span>01</span> Transparansi Dana Komunitas
                    </div>
                    <h3 class="np-display fs-5 fw-bold mb-3">Perlindungan Rekening Bersama Berbasis Tahapan</h3>
                    <p class="np-section-subtitle mb-3">
                        Iuran pendaftaran tim dan kontribusi akses tribun disimpan aman pada Rekening Bersama (Escrow). Dana baru disalurkan kepada panitia secara bertahap seiring bukti kesiapan di lapangan—mencegah risiko turnamen fiktif dan melindungi dana orang tua maupun sekolah.
                    </p>
                    <div class="np-milestone-grid">
                        <div class="np-milestone-step">
                            <div class="np-milestone-pct">30%</div>
                            <p class="np-milestone-text">Saat izin resmi lapangan &amp; legalitas panitia terverifikasi.</p>
                        </div>
                        <div class="np-milestone-step">
                            <div class="np-milestone-pct">40%</div>
                            <p class="np-milestone-text">Saat hari pertama pertandingan benar-benar berjalan di venue.</p>
                        </div>
                        <div class="np-milestone-step">
                            <div class="np-milestone-pct">30%</div>
                            <p class="np-milestone-text">Setelah seluruh laga tuntas dan hak peserta terpenuhi.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pilar 02: Keadilan Usia -->
            <div class="row align-items-center g-4 g-lg-5 py-4 mt-2">
                <div class="col-lg-6 order-lg-2">
                    <div class="np-pillar-photo">
                        <img
                            src="{{ asset('assets/img/nonprofit/pillar-youth-vault-3d.webp') }}"
                            alt="Diorama 3D kartu identitas atlet dengan perisai verifikasi"
                            width="1280" height="960"
                            loading="lazy"
                        />
                    </div>
                </div>
                <div class="col-lg-6 order-lg-1">
                    <div class="np-pillar-index is-info">
                        <span>02</span> Keadilan Pembinaan Usia Dini
                    </div>
                    <h3 class="np-display fs-5 fw-bold mb-3">Arsip Digital Atlet &amp; Roster Binaan yang Jujur</h3>
                    <p class="np-section-subtitle mb-2">
                        Setiap anak berhak bertanding melawan teman sebayanya. Melalui Digital Document Vault, klub dan sekolah cukup menyimpan berkas legal atlet (Akta Lahir, KK, pengenal pelajar/akademik) sekali saja secara privat dan terenkripsi.
                    </p>
                    <ul class="np-check-list">
                        <li>
                            <span class="fas fa-check-circle"></span>
                            <span>Menghentikan praktik pencurian umur pada kelompok usia dini, remaja, pelajar, hingga senior.</span>
                        </li>
                        <li>
                            <span class="fas fa-check-circle"></span>
                            <span>Memangkas birokrasi cetak berkas berulang bagi pelatih dan pengurus komunitas lokal.</span>
                        </li>
                        <li>
                            <span class="fas fa-check-circle"></span>
                            <span>Privasi berkas identitas tetap terlindungi dan tidak pernah dibuka ke publik.</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Pilar 03: Ruang Bermain Aman -->
            <div class="row align-items-center g-4 g-lg-5 py-4 mt-2">
                <div class="col-lg-6">
                    <div class="np-pillar-photo">
                        <img
                            src="{{ asset('assets/img/nonprofit/pillar-safe-venues-3d.webp') }}"
                            alt="Diorama 3D gelanggang komunitas dengan tribun dan tanda verifikasi"
                            width="1280" height="960"
                            loading="lazy"
                        />
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="np-pillar-index is-success">
                        <span>03</span> Ruang Bermain yang Aman &amp; Layak
                    </div>
                    <h3 class="np-display fs-5 fw-bold mb-3">Verifikasi Gelanggang &amp; Pendampingan Penyelenggara</h3>
                    <p class="np-section-subtitle mb-2">
                        Sebelum sebuah kompetisi dibuka bagi masyarakat, tim verifikator memeriksa kelayakan dokumen kegiatan, kejelasan penanggung jawab panitia, serta izin penggunaan gelanggang atau lapangan resmi.
                    </p>
                    <ul class="np-check-list">
                        <li>
                            <span class="fas fa-check-circle"></span>
                            <span>Mendukung rekomendasi induk cabang olahraga, izin venue, panduan teknis, dan kesiapan medis.</span>
                        </li>
                        <li>
                            <span class="fas fa-check-circle"></span>
                            <span>Pemetaan jadwal dan lapangan yang tertib agar tidak terjadi bentrok laga yang melelahkan atlet.</span>
                        </li>
                        <li>
                            <span class="fas fa-check-circle"></span>
                            <span>Pengawasan pintu masuk penonton berbasis pindai untuk menjaga ketertiban tribun keluarga.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- Ways to Get Involved / Ecosystem Roles       -->
    <!-- ============================================ -->
    <section class="np-section" id="features">
        <div class="container" id="cara-terlibat">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="np-eyebrow">Ruang Kolaborasi Terbuka</span>
                    <h2 class="np-section-title">Setiap Peran Membantu Olahraga Akar Rumput Tumbuh</h2>
                    <p class="np-section-subtitle mb-0">
                        Dirancang untuk meringankan kerja panitia relawan, pengurus klub sekolah, atlet muda, hingga keluarga pendukung di tribun.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="np-role-card">
                        <div class="np-role-icon primary" aria-hidden="true">
                            <span class="fas fa-hands-helping"></span>
                        </div>
                        <h3 class="h5 fw-bold mb-2">Panitia &amp; Penyelenggara Komunitas</h3>
                        <p class="np-section-subtitle small mb-0">
                            Bangun ajang pembinaan yang tertib dalam hitungan menit: kelola pendaftaran tim, bagan kompetisi, jadwal anti-bentrok, papan skor publik, hingga pemindaian masuk penonton yang rapi.
                        </p>
                        @auth
                            <a class="np-role-link" href="{{ Auth::user()->hasRole('organizer') || Auth::user()->hasRole('superadmin') ? route('panel.organizer.events.create') : route('panel.organizer.apply') }}">
                                Mulai menyelenggarakan program <span class="fas fa-arrow-right"></span>
                            </a>
                        @else
                            <a class="np-role-link" href="{{ route('register') }}">
                                Daftar sebagai penyelenggara <span class="fas fa-arrow-right"></span>
                            </a>
                        @endauth
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="np-role-card">
                        <div class="np-role-icon success" aria-hidden="true">
                            <span class="fas fa-users"></span>
                        </div>
                        <h3 class="h5 fw-bold mb-2">Sekolah, Klub &amp; Pelatih Binaan</h3>
                        <p class="np-section-subtitle small mb-0">
                            Kelola satu basis data atlet binaan lintas cabang olahraga. Daftarkan satu atau beberapa tim ke berbagai kompetisi tanpa mengulang pengumpulan berkas fisik yang merepotkan.
                        </p>
                        <a class="np-role-link" href="{{ auth()->check() ? route('panel.profile.show') : route('register') }}">
                            Kelola komunitas &amp; roster <span class="fas fa-arrow-right"></span>
                        </a>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="np-role-card">
                        <div class="np-role-icon warning" aria-hidden="true">
                            <span class="fas fa-heart"></span>
                        </div>
                        <h3 class="h5 fw-bold mb-2">Atlet Mandiri, Orang Tua &amp; Pendukung</h3>
                        <p class="np-section-subtitle small mb-0">
                            Ikuti kategori mandiri, pantau jadwal tanding dan skor secara langsung dari ponsel, serta hadir langsung memberi semangat bagi generasi muda di arena dengan akses tribun yang tertib.
                        </p>
                        <a class="np-role-link" href="{{ route('events.index') }}">
                            Temukan jadwal &amp; kompetisi <span class="fas fa-arrow-right"></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- Voices from the Grassroots Community         -->
    <!-- ============================================ -->
    <section class="np-section np-section-sand" id="cerita-komunitas">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <span class="np-eyebrow">Suara dari Lapangan</span>
                    <h2 class="np-section-title">Cerita Nyata dari Pelatih, Panitia &amp; Pengawas</h2>
                    <p class="np-section-subtitle mb-0">
                        Bagaimana tata kelola yang jujur dan transparan menghadirkan ketenangan bagi ekosistem olahraga daerah.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-4">
                    <blockquote class="np-quote-card mb-0">
                        <div class="np-quote-mark" aria-hidden="true">&ldquo;</div>
                        <p class="np-quote-body">
                            Rekening bersama memberi rasa tenang bagi orang tua murid. Mereka yakin iuran pembinaan tim benar-benar terjaga dan turnamen terlaksana sesuai jadwal di gelanggang resmi.
                        </p>
                        <footer class="np-quote-author">
                            <span class="np-avatar-initials" aria-hidden="true">CH</span>
                            <div>
                                <div class="fw-bold small" style="color: var(--np-heading);">Coach Hendra</div>
                                <div style="font-size: 0.78rem; color: var(--np-muted);">Pembina Klub Olahraga Pelajar</div>
                            </div>
                        </footer>
                    </blockquote>
                </div>

                <div class="col-lg-4">
                    <blockquote class="np-quote-card mb-0">
                        <div class="np-quote-mark" aria-hidden="true">&ldquo;</div>
                        <p class="np-quote-body">
                            Sebagai panitia relawan di tingkat daerah, penjadwalan otomatis dan papan skor publik sangat menghemat tenaga kami. Orang tua dan pendukung pun bisa memantau laga dengan transparan.
                        </p>
                        <footer class="np-quote-author">
                            <span class="np-avatar-initials" aria-hidden="true">DP</span>
                            <div>
                                <div class="fw-bold small" style="color: var(--np-heading);">Dimas Pratama</div>
                                <div style="font-size: 0.78rem; color: var(--np-muted);">Ketua Pelaksana Kejuaraan Komunitas</div>
                            </div>
                        </footer>
                    </blockquote>
                </div>

                <div class="col-lg-4">
                    <blockquote class="np-quote-card mb-0">
                        <div class="np-quote-mark" aria-hidden="true">&ldquo;</div>
                        <p class="np-quote-body">
                            Arsip Digital Atlet memangkas tumpukan fotokopi di meja pendaftaran. Pemeriksaan kelompok usia jauh lebih adil, sehingga anak-anak bisa bertanding sehat dengan penuh sportivitas.
                        </p>
                        <footer class="np-quote-author">
                            <span class="np-avatar-initials" aria-hidden="true">AW</span>
                            <div>
                                <div class="fw-bold small" style="color: var(--np-heading);">Arya Wibowo</div>
                                <div style="font-size: 0.78rem; color: var(--np-muted);">Pengawas Pertandingan Multi-Cabor</div>
                            </div>
                        </footer>
                    </blockquote>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- Warm Community Call-to-Action                -->
    <!-- ============================================ -->
    <section class="np-cta-wrapper">
        <div class="container">
            <div class="np-cta-box">
                <span class="np-eyebrow mb-3" style="background: rgba(44, 123, 229, 0.22); color: #9fc5ff; border-color: rgba(105, 167, 255, 0.35);">
                    Mari Tumbuh Bersama
                </span>
                <h2 class="mb-3">Wujudkan Kompetisi yang Jujur, Aman, dan Terbuka bagi Generasi Muda</h2>
                <p class="mb-4">
                    Mulai bangun profil klub atau sekolah Anda tanpa biaya pendaftaran awal, atau pelajari panduan terbuka bagi panitia relawan dan penyelenggara komunitas.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    @auth
                        <a class="np-btn-accent" href="{{ route('panel.profile.show') }}">
                            Buka Ruang Komunitas <span class="fas fa-arrow-right"></span>
                        </a>
                    @else
                        <a class="np-btn-accent" href="{{ route('register') }}">
                            Gabung Komunitas Sekarang <span class="fas fa-arrow-right"></span>
                        </a>
                    @endauth
                    <a class="np-btn-outline-ivory" href="{{ route('panduan.event') }}">
                        Pelajari Panduan Terbuka
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
