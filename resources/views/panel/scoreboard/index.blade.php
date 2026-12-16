@extends('layouts.panel')
@section('title', 'Scoreboard - ActStation')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/scoreboard-panel.css') }}?v={{ filemtime(public_path('assets/css/scoreboard-panel.css')) }}">
@endpush

@section('content')
@php
    $catalog = collect($sports)->keyBy('id');
    $available = $catalog->firstWhere('supported', true);
    $filtered = $search !== '' || request()->filled('sport_category_id');
    $panel = route('panel.scoreboard.index');
    $filters = request()->only(['sport_category_id', 'q', 'active_page']);
    $historyUrl = route('panel.scoreboard.index', $filters).'#hasil';
    $archiveUrl = route('panel.scoreboard.index', $filters + ['archive' => 1]).'#hasil';
@endphp
<div class="scoreboard-panel">
    <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 pt-2">
        <div class="text-break">
            <h1 class="h3 mb-1">Scoreboard</h1>
            <div class="fs-10"><span class="fas fa-users me-1" aria-hidden="true"></span> {{ $community->name }}</div>
        </div>
        <nav class="sbp-shortcuts d-flex gap-2 flex-wrap align-items-center" aria-label="Pintasan scoreboard">
            <a class="btn btn-falcon-default btn-sm" href="#sesi-aktif">Sesi aktif <span class="badge bg-primary ms-1">{{ $activeSessions->total() }}</span></a>
            <a class="btn btn-falcon-default btn-sm" href="#hasil">{{ $showArchive ? 'Arsip' : 'Riwayat' }} <span class="badge bg-secondary ms-1">{{ $history->total() }}</span></a>
        </nav>
    </header>

    <form id="scoreboard-create" class="card mb-3" data-create-url="{{ route('scoreboard.sessions.store') }}" data-show-base="{{ url('/panel/scoreboard/sessions') }}">
        <input type="hidden" name="panel_community_id" value="{{ $community->id }}">
        <div class="card-body sbp-setup">
            <div>
                <h2 class="h5 mb-3">Sesi baru</h2>
                <div class="row g-2">
                    <div class="col-7">
                        <label for="sport-create" class="form-label">Cabang olahraga</label>
                        <select id="sport-create" name="sport_category_id" class="form-select" required>
                            @foreach($sports as $sport)
                                <option value="{{ $sport['id'] }}" @disabled(!$sport['supported']) @selected($sport['supported'] && (string)request('sport_category_id') === (string)$sport['id'])>{{ $sport['name'] }}{{ $sport['supported'] ? '' : ' — Belum tersedia' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-5">
                        <label for="period-minutes" class="form-label">Durasi periode</label>
                        <div class="input-group">
                            <input id="period-minutes" class="form-control" type="number" inputmode="numeric" min="1" max="99" name="period_minutes" value="{{ $defaultPeriodMinutes }}" required aria-label="Durasi per periode dalam menit">
                            <span class="input-group-text px-2">menit</span>
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="session-mode" class="form-label">Pencatatan hasil</label>
                        <select id="session-mode" name="mode" class="form-select" aria-describedby="mode-help">
                            <option value="quick">Main Cepat</option>
                            <option value="recorded">Pertandingan Tercatat</option>
                        </select>
                        <div class="form-text mt-1" id="mode-help">Pilih simpan atau lewati saat sesi selesai.</div>
                    </div>
                    <div class="col-12 sbp-teams">
                        <div>
                            <label for="home-name" class="form-label"><span class="sbp-dot"></span>Home<span data-required hidden> *</span></label>
                            <input id="home-name" name="home_name" class="form-control" maxlength="40" placeholder="Home" dir="auto">
                        </div>
                        <button type="button" class="btn btn-falcon-default" id="swap-teams" aria-label="Tukar posisi tim" title="Tukar posisi tim"><span class="fas fa-exchange-alt" aria-hidden="true"></span></button>
                        <div>
                            <label for="away-name" class="form-label"><span class="sbp-dot sbp-away"></span>Away<span data-required hidden> *</span></label>
                            <input id="away-name" name="away_name" class="form-control" maxlength="40" placeholder="Away" dir="auto">
                        </div>
                    </div>
                    <div class="col-6">
                        <label for="session-kind" class="form-label">Jenis sesi</label>
                        <select id="session-kind" name="kind" class="form-select">
                            <option value="practice">Latihan internal</option>
                            <option value="friendly">Latih tanding</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="session-location" class="form-label">Lokasi (opsional)</label>
                        <input id="session-location" name="location" class="form-control" maxlength="150" placeholder="Lapangan">
                    </div>
                </div>
            </div>
            <div class="d-flex flex-column">
                <div class="sbp-preview" role="group" aria-label="Pratinjau papan skor">
                    <div class="sbp-caption"><span>Pratinjau</span><span id="preview-sport"></span></div>
                    <div class="sbp-board">
                        <div><span class="sbp-side">Home</span><strong id="preview-home" dir="auto">Home</strong><b>00</b></div>
                        <div class="sbp-clock"><span>Periode 1</span><b id="preview-time">{{ sprintf('%02d:00', $defaultPeriodMinutes) }}</b></div>
                        <div class="sbp-away"><span class="sbp-side">Away</span><strong id="preview-away" dir="auto">Away</strong><b>00</b></div>
                    </div>
                    <div class="sbp-hint"><span class="fas fa-pause me-1" aria-hidden="true"></span> Jam dimulai dari konsol</div>
                </div>
                @if($available)
                    <div class="form-check form-switch my-3">
                        <input type="checkbox" class="form-check-input" id="open-focus">
                        <label for="open-focus" class="form-check-label">Buka langsung di Mode Fokus HP</label>
                    </div>
                @else
                    <p class="alert alert-warning my-2">Belum ada cabang olahraga yang mendukung scoreboard.</p>
                @endif
                <p id="scoreboard-create-error" role="alert" class="text-danger fs-10"></p>
                <button class="btn btn-primary w-100 py-2" type="submit" @disabled(!$available)>
                    <span class="fas fa-play me-2" aria-hidden="true"></span><span data-submit-label>Mulai Scoreboard</span>
                </button>
            </div>
        </div>
        <div class="card-footer fs-10 py-2">
            Preset latihan untuk hasil nonresmi. Data sesi tetap tersimpan untuk sinkronisasi, termasuk Main Cepat tanpa pencatatan.
        </div>
    </form>

    <form class="sbp-filters mb-3" method="get" action="{{ $panel }}#daftar" id="daftar" role="search">
        @if($showArchive)<input type="hidden" name="archive" value="1">@endif
        <input type="search" class="form-control" name="q" aria-label="Cari tim atau lokasi" placeholder="Cari tim atau lokasi" maxlength="150" value="{{ $search }}">
        <select id="sport-filter" name="sport_category_id" class="form-select" aria-label="Filter cabang olahraga">
            <option value="">Semua cabor</option>
            @foreach($sports as $sport)
                <option value="{{ $sport['id'] }}" @selected((string)request('sport_category_id') === (string)$sport['id'])>{{ $sport['name'] }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-falcon-default"><span class="fas fa-search me-1" aria-hidden="true"></span> Cari</button>
        @if($filtered)<a class="btn btn-link" href="{{ $panel }}{{ $showArchive ? '?archive=1' : '' }}#daftar">Hapus filter</a>@endif
    </form>

    <section class="card mb-3" id="sesi-aktif" aria-labelledby="active-title">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h2 id="active-title" class="h5 mb-1">Sesi aktif ({{ $activeSessions->total() }})</h2>
                <div class="fs-10">Skor dan waktu per {{ $asOf->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</div>
            </div>
            <span id="refresh-status" class="fs-10" role="status"></span>
            <button type="button" class="btn btn-sm btn-falcon-default" id="refresh-sessions"><span class="fas fa-sync-alt me-1" aria-hidden="true"></span> Perbarui</button>
        </div>
        <div class="card-body pt-0">
            <div role="status" class="sbp-feedback"></div>
            <div class="sbp-active">
                @forelse($activeSessions as $item)
                    @php
                        $state = $item->state;
                        $timeout = $state['timeout_clock']['running'];
                        $running = $state['game_clock']['running'];
                        $seconds = (int) ceil($state[$timeout ? 'timeout_clock' : 'game_clock']['remaining_ms'] / 1000);
                        $label = $timeout ? 'Timeout' : ($running ? 'Berjalan' : ($seconds === 0 ? 'Waktu habis' : 'Jam berhenti'));
                        $console = route('panel.scoreboard.show', $item->id);
                    @endphp
                    <article class="sbp-match">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 fs-10">
                            <span class="fw-semi-bold {{ $running && !$timeout ? 'text-success' : '' }}">
                                {{ $label }} · {{ sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60) }}
                            </span>
                            <span>{{ $state['period']['type'] === 'overtime' ? 'OT' : 'Periode' }} {{ $state['period']['number'] }}</span>
                        </div>
                        <h3 class="sbp-score">
                            <bdi>{{ $item->home_name }}</bdi>
                            <strong>{{ $state['home']['score'] }} – {{ $state['away']['score'] }}</strong>
                            <bdi>{{ $item->away_name }}</bdi>
                        </h3>
                        <div class="fs-10 text-center text-break mb-3">
                            {{ $catalog->get($item->sport_category_id)['name'] ?? 'Sesi' }} · {{ $item->mode === 'quick' ? 'Main Cepat' : 'Tercatat' }}
                            <br>{{ $item->started_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB @if($item->location) · {{ $item->location }} @endif
                        </div>
                        <div class="sbp-actions mt-auto">
                            <a class="btn btn-primary btn-sm" href="{{ $console }}">Konsol</a>
                            <a class="btn btn-falcon-default btn-sm" href="{{ $console }}?focus=1">Mode Fokus</a>
                            <a class="btn btn-falcon-default btn-sm" target="_blank" rel="noopener noreferrer" href="{{ \Illuminate\Support\Facades\URL::signedRoute('panel.scoreboard.display', ['session' => $item->id, 'viewMode' => 'main']) }}" title="Buka layar penonton di tab baru">Penonton <span class="fas fa-external-link-alt ms-1" aria-hidden="true"></span></a>
                        </div>
                        <button type="button" class="btn btn-sm btn-link text-danger align-self-center mt-2" data-manage="cancel"
                            data-url="{{ route('scoreboard.sessions.manage', ['session' => $item->id, 'action' => 'cancel']) }}"
                            data-revision="{{ $state['revision'] }}">
                            <span class="fas fa-ban me-1" aria-hidden="true"></span> Batalkan sesi
                        </button>
                    </article>
                @empty
                    <div class="sbp-empty">
                        @if($activeSessions->total())
                            <a href="{{ $activeSessions->url(1) }}">Lihat sesi aktif di halaman pertama</a>
                        @else
                            {{ $filtered ? 'Tidak ada sesi aktif yang cocok.' : 'Belum ada sesi aktif. Mulai sesi di atas untuk membuka konsol.' }}
                        @endif
                    </div>
                @endforelse
            </div>
            @if($activeSessions->hasPages())<div class="mt-3 overflow-auto">{{ $activeSessions->links('pagination::simple-bootstrap-5') }}</div>@endif
        </div>
    </section>

    <section class="card mb-3" id="hasil" aria-labelledby="results-title">
        <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
            <div>
                <h2 class="h5 mb-1" id="results-title">{{ $showArchive ? 'Arsip hasil' : 'Riwayat hasil' }} ({{ $history->total() }})</h2>
                <div class="fs-10"><span class="fas fa-lock me-1" aria-hidden="true"></span> Privat untuk komunitas · Hasil nonresmi</div>
            </div>
            @if($showArchive)
                <a class="btn btn-sm btn-falcon-default" href="{{ $historyUrl }}"><span class="fas fa-arrow-left me-1" aria-hidden="true"></span> Riwayat ({{ $historyCount }})</a>
            @else
                <a class="btn btn-sm btn-falcon-default" href="{{ $archiveUrl }}"><span class="fas fa-archive me-1" aria-hidden="true"></span> Arsip ({{ $archiveCount }})</a>
            @endif
        </div>
        <div class="card-body pt-0">
            <div role="status" class="sbp-feedback"></div>
            @forelse($history as $item)
                @php
                    $result = $item->result;
                    $action = $showArchive ? 'restore' : 'archive';
                    $unallocated = $result['unallocated_score'] ?? ['home' => 0, 'away' => 0];
                @endphp
                <details class="sbp-result">
                    <summary>
                        <span class="fs-10 text-break">{{ $item->finished_at?->timezone('Asia/Jakarta')->format('d M Y · H:i') }} WIB
                            <span class="d-block">{{ $catalog->get($item->sport_category_id)['name'] ?? 'Sesi' }} · {{ $item->kind === 'friendly' ? 'Latih tanding' : 'Latihan internal' }} @if($item->location) · {{ $item->location }} @endif</span>
                        </span>
                        <span class="sbp-score"><bdi>{{ $item->home_name }}</bdi><strong>{{ $result['home']['score'] }} – {{ $result['away']['score'] }}</strong><bdi>{{ $item->away_name }}</bdi></span>
                        <span class="sbp-toggle"><span class="visually-hidden">Rincian hasil</span><span class="fas fa-chevron-down" aria-hidden="true"></span></span>
                    </summary>
                    <div class="p-3 pt-0">
                        @if(!empty($result['period_history']))
                            <table class="table table-sm text-center fs-10 sbp-recap">
                                <caption class="visually-hidden">Skor per periode</caption>
                                <thead><tr><th scope="col">Periode</th><th scope="col">{{ $item->home_name }}</th><th scope="col">{{ $item->away_name }}</th></tr></thead>
                                <tbody>
                                    @foreach($result['period_history'] as $row)
                                        <tr><th scope="row">{{ $row['period']['type'] === 'overtime' ? 'OT ' : '' }}{{ $row['period']['number'] }}</th><td>{{ $row['home']['score'] }}</td><td>{{ $row['away']['score'] }}</td></tr>
                                    @endforeach
                                    @if($unallocated['home'] || $unallocated['away'])
                                        <tr><th scope="row">Tanpa periode</th><td>{{ $unallocated['home'] }}</td><td>{{ $unallocated['away'] }}</td></tr>
                                    @endif
                                </tbody>
                            </table>
                        @else
                            <p class="fs-10">Rincian per periode belum tersedia untuk sesi ini.</p>
                        @endif
                        <div class="d-flex gap-2 flex-wrap justify-content-end">
                            <button type="button" class="btn btn-sm btn-falcon-default me-auto" data-manage="{{ $action }}"
                                data-url="{{ route('scoreboard.sessions.manage', ['session' => $item->id, 'action' => $action]) }}"
                                data-revision="{{ $item->state['revision'] }}">
                                <span class="fas {{ $showArchive ? 'fa-undo' : 'fa-archive' }} me-1" aria-hidden="true"></span>
                                {{ $showArchive ? 'Pulihkan' : 'Arsipkan' }}
                            </button>
                            <a href="{{ route('panel.scoreboard.show', $item->id) }}" class="btn btn-sm btn-falcon-default">Buka sesi</a>
                            @if(!$showArchive && ($catalog->get($item->sport_category_id)['supported'] ?? false))
                                <button type="button" class="btn btn-sm btn-outline-primary" data-rematch
                                    data-sport="{{ $item->sport_category_id }}" data-home="{{ $item->home_name }}" data-away="{{ $item->away_name }}"
                                    data-kind="{{ $item->kind }}" data-location="{{ $item->location }}"
                                    data-minutes="{{ (int) ceil(data_get($item->state, 'ruleset.period_ms', $defaultPeriodMinutes * 60000) / 60000) }}">
                                    Main lagi
                                </button>
                            @endif
                        </div>
                    </div>
                </details>
            @empty
                <div class="sbp-empty">
                    @if($history->total())
                        <a href="{{ $history->url(1) }}">Lihat hasil di halaman pertama</a>
                    @elseif($filtered)
                        Tidak ada hasil yang cocok.
                    @elseif($showArchive)
                        Belum ada hasil yang diarsipkan.
                    @else
                        Belum ada hasil tercatat. Sesi Main Cepat muncul di sini jika hasilnya disimpan.
                    @endif
                </div>
            @endforelse
            @if($history->hasPages())<div class="mt-3 overflow-auto">{{ $history->links('pagination::simple-bootstrap-5') }}</div>@endif
        </div>
    </section>

    <dialog id="session-dialog" aria-labelledby="session-title" aria-describedby="session-match session-effect">
        <h2 class="h5" id="session-title"></h2>
        <p class="fw-bold text-break my-3" id="session-match"></p>
        <p id="session-effect"></p>
        <p class="text-danger" role="alert" id="session-error"></p>
        <div class="d-flex gap-2 justify-content-end flex-wrap">
            <button type="button" class="btn btn-falcon-default" data-dismiss-session autofocus>Kembali</button>
            <button type="button" class="btn btn-primary" data-confirm-session></button>
        </div>
    </dialog>
</div>
@endsection
@push('scripts')
<script type="module">
    import { initScoreboardPage } from '{{ asset('assets/js/scoreboard.js') }}?v={{ filemtime(public_path('assets/js/scoreboard.js')) }}';
    initScoreboardPage();
</script>
@endpush
