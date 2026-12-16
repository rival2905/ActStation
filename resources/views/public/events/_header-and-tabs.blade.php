@php
    $activeTab = $activeTab ?? 'show';
    $h1Class = $h1Class ?? ($activeTab === 'show' ? 'h2 fw-bolder mb-2' : 'h2 fw-bolder mb-1');
    $subtitle = $subtitle ?? null;
    $showLegalNotice = $showLegalNotice ?? ($activeTab === 'show');
    $athleteSummary = $athleteSummary ?? ['event_ids' => [], 'action_event_ids' => []];

    $event->loadMissing(['sportCategory', 'user', 'documents', 'categories']);

    $sportSlug = strtolower((string) ($event->sportCategory?->slug ?? ''));
    $federationName = match ($sportSlug) {
        'basketball' => 'PERBASI',
        'badminton' => 'PBSI',
        'sepak-bola' => 'PSSI',
        'futsal' => 'FFI / PSSI',
        'bola-voli' => 'PBVSI',
        default => ($event->sportCategory ? $event->sportCategory->name : 'Induk Cabor'),
    };
    $docFedVerified = $event->documents->first(
        fn ($d) => in_array($d->category, ['federation_recommendation', 'perbasi_recommendation'], true) && $d->status === 'verified'
    );
    $registrationStillOpen = $event->registration_open
        && $event->status === 'published'
        && (! $event->registration_deadline || $event->registration_deadline->isFuture());

    $eventTabs = [
        [
            'key' => 'show',
            'label' => 'Deskripsi',
            'icon' => 'fas fa-info-circle',
            'url' => route('events.show', $event->slug),
        ],
        [
            'key' => 'activities',
            'label' => 'Kegiatan Pendamping',
            'icon' => 'fas fa-puzzle-piece',
            'url' => route('events.activities.index', $event->slug),
        ],
        [
            'key' => 'tournament',
            'label' => 'Bagan',
            'icon' => 'fas fa-sitemap',
            'url' => route('events.tournament', $event->slug),
        ],
        [
            'key' => 'schedule',
            'label' => 'Jadwal',
            'icon' => 'fas fa-calendar-alt',
            'url' => route('events.schedule', $event->slug),
        ],
        [
            'key' => 'results',
            'label' => 'Hasil & Klasemen',
            'icon' => 'fas fa-trophy',
            'url' => route('events.results', $event->slug),
        ],
        [
            'key' => 'tickets',
            'label' => 'Tiket',
            'icon' => 'fas fa-ticket-alt',
            'url' => route('events.tickets', $event->slug),
        ],
    ];
@endphp

@if($showLegalNotice)
    @if($docFedVerified)
        <div class="alert np-legal-alert is-verified mb-4" role="alert">
            <div class="d-flex align-items-start gap-2 gap-sm-3">
                <span class="fas fa-check-circle fs-7 fs-md-5 text-success mt-1 flex-shrink-0"></span>
                <div class="fs-10">
                    <h6 class="alert-heading fw-bold mb-1 text-success fs-10 fs-sm-9">Turnamen Resmi &amp; Terverifikasi</h6>
                    <span class="d-none d-sm-inline">Turnamen ini telah mengantongi surat rekomendasi resmi dari induk cabang olahraga ({{ $federationName }}). Segala urusan regulasi, teknis pertandingan, dan perizinan non-platform menjadi tanggung jawab penuh pihak penyelenggara.</span>
                    <span class="d-inline d-sm-none">Telah memiliki rekomendasi resmi {{ $federationName }}. Regulasi &amp; perizinan non-platform menjadi tanggung jawab penyelenggara.</span>
                </div>
            </div>
        </div>
    @else
        <div class="alert np-legal-alert is-independent mb-4" role="alert">
            <div class="d-flex align-items-start gap-2 gap-sm-3">
                <span class="fas fa-shield-alt fs-7 fs-md-5 text-warning mt-1 flex-shrink-0"></span>
                <div class="fs-10">
                    <h6 class="alert-heading fw-bold mb-1 np-alert-title fs-10 fs-sm-9">Informasi Penyelenggaraan</h6>
                    <span class="d-none d-sm-inline">Turnamen ini diselenggarakan secara mandiri dan belum menyertakan surat rekomendasi resmi induk cabang olahraga ({{ $federationName }}). Segala urusan regulasi, teknis pertandingan, dan perizinan non-platform menjadi tanggung jawab penuh pihak penyelenggara. Seluruh dana registrasi dan tiket dijamin 100% aman dalam rekening bersama (Escrow) platform ActStation.</span>
                    <span class="d-inline d-sm-none">Turnamen mandiri, belum ada rekomendasi {{ $federationName }}. Regulasi &amp; perizinan tanggung jawab penyelenggara. Dana dijamin 100% aman via Escrow ActStation.</span>
                </div>
            </div>
        </div>
    @endif
@endif

<div class="card np-event-hero-card mb-3 overflow-hidden border">
    @if($event->banner_image && $activeTab === 'show')
        <img src="{{ asset('storage/' . $event->banner_image) }}" class="card-img-top" alt="{{ $event->title }}" style="max-height: 280px; object-fit: cover;">
    @endif
    <div class="card-body p-3 p-sm-4">
        <div class="row align-items-center g-3">
            <div class="col-12 col-lg-8">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge badge-subtle-primary fs-11 px-2 py-1">
                        <span class="{{ $event->sportCategory?->icon ?? 'fas fa-trophy' }} me-1"></span>{{ $event->sportCategory?->name ?? 'Multi-Cabor' }}
                    </span>
                    <span class="badge badge-subtle-success fs-11 px-2 py-1">
                        {{ $event->status === 'published' ? 'Pendaftaran Dibuka' : ucfirst((string) $event->status) }}
                    </span>
                </div>

                <h1 class="{{ $h1Class }}">{{ $event->title }}</h1>

                @if($subtitle)
                    <p class="text-muted fs-10 mb-2">{{ $subtitle }}</p>
                @endif

                <div class="d-flex flex-wrap gap-2 gap-sm-3 text-muted fs-10">
                    <span><span class="fas fa-calendar-alt text-primary me-1"></span>{{ $event->starts_at?->format('d M Y') }} s.d. {{ $event->ends_at?->format('d M Y') }}</span>
                    <span><span class="fas fa-hand-holding-heart text-success me-1"></span>{{ $event->registrationPriceLabel() }}</span>
                    <span><span class="fas fa-user-tie text-info me-1"></span>{{ $event->user?->name ?? 'Panitia' }}</span>
                </div>
            </div>

            <div class="col-12 col-lg-4 text-lg-end">
                <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                    @if($activeTab === 'register')
                        <a href="{{ route('events.show', $event->slug) }}" class="btn btn-outline-secondary btn-sm flex-fill flex-lg-grow-0">
                            <span class="fas fa-arrow-left me-1"></span>Kembali ke Detail Event
                        </a>
                        <button type="button" class="btn btn-outline-primary btn-sm flex-fill flex-lg-grow-0" data-bs-toggle="modal" data-bs-target="#eventRegistrationGuideModal">
                            <span class="fas fa-book-open me-1" aria-hidden="true"></span>Panduan Daftar
                        </button>
                    @else
                        @if(in_array((int) $event->id, $athleteSummary['event_ids'], true))
                            <a href="{{ route('my-events.index') }}" class="btn btn-primary btn-sm flex-fill flex-lg-grow-0">
                                {{ in_array((int) $event->id, $athleteSummary['action_event_ids'], true) ? 'Lengkapi Berkas' : 'Lihat Tim Saya' }}
                            </a>
                        @endif
                        @if($registrationStillOpen)
                            <a href="{{ route('events.register', $event->slug) }}" class="btn btn-primary btn-sm flex-fill flex-lg-grow-0">
                                <span class="fas fa-clipboard-check me-1"></span>Daftar Sekarang
                            </a>
                        @endif
                        <button type="button" class="btn btn-outline-primary btn-sm flex-fill flex-lg-grow-0" data-bs-toggle="modal" data-bs-target="#eventRegistrationGuideModal">
                            <span class="fas fa-book-open me-1" aria-hidden="true"></span>Panduan Daftar
                        </button>
                        @if($event->ticketSalesAreOpen() && $activeTab !== 'tickets')
                            <a href="{{ route('events.tickets', $event->slug) }}" class="btn btn-outline-success btn-sm flex-fill flex-lg-grow-0">
                                <span class="fas fa-ticket-alt me-1"></span>Beli Tiket
                            </a>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Unified Event Navigation Tabs -->
<nav class="np-event-tabs-shell mb-4" aria-label="Navigasi halaman turnamen">
    <ul class="nav np-event-tabs flex-nowrap" id="npEventTabsList">
        @foreach($eventTabs as $tab)
            @php $isActive = $activeTab === $tab['key']; @endphp
            <li class="nav-item">
                <a
                    class="nav-link np-event-tab-link {{ $isActive ? 'active' : '' }}"
                    href="{{ $tab['url'] }}"
                    @if($isActive) aria-current="page" @endif
                >
                    <span class="{{ $tab['icon'] }} np-event-tab-icon" aria-hidden="true"></span>
                    <span>{{ $tab['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>

@once
@php
    $guideIpKey = 'event_guide_seen_ip:' . hash('sha256', (string) request()->ip());
    $autoOpenGuide = request()->isMethod('get')
        && ! request()->expectsJson()
        && \Illuminate\Support\Facades\Cache::add($guideIpKey, true, now()->addDays(30));
@endphp
@include('public.events._registration-guide', ['event' => $event, 'registrationStillOpen' => $registrationStillOpen, 'autoOpenGuide' => $autoOpenGuide])
@push('scripts')
<script>
(function () {
    var centerActiveTab = function () {
        var shell = document.querySelector('.np-event-tabs-shell');
        var activeTab = document.querySelector('#npEventTabsList .np-event-tab-link.active');
        if (!shell || !activeTab) return;
        var targetLeft = activeTab.offsetLeft - (shell.clientWidth - activeTab.offsetWidth) / 2;
        shell.scrollLeft = Math.max(0, Math.min(targetLeft, shell.scrollWidth - shell.clientWidth));
    };
    document.addEventListener('DOMContentLoaded', function () {
        centerActiveTab();
        requestAnimationFrame(centerActiveTab);
    });
    window.addEventListener('load', function () {
        centerActiveTab();
        setTimeout(centerActiveTab, 120);
    });
})();
</script>
@endpush
@endonce
