@extends(($personal ?? false) ? 'layouts.public' : 'layouts.panel')
@section('title', 'Konsol Scoreboard - ActStation')
@section('content')
@include('panel.scoreboard.console-tools-style')
<link rel="stylesheet" href="{{ asset('assets/css/scoreboard-console.css') }}?v={{ filemtime(public_path('assets/css/scoreboard-console.css')) }}">
<div id="scoreboard-page" class="sb-console" data-session="{{ $session->id }}" data-community="{{ $community->id }}" data-view="{{ $viewMode }}" data-mode="{{ $session->mode }}" data-personal="{{ ($personal ?? false) ? 'true' : 'false' }}">
@include('panel.scoreboard.personal-tools')
<header class="sbc-header">
    <div class="text-break">
        <a class="fs-10" href="{{ route(($personal ?? false) ? 'scoreboard.public.index' : 'panel.scoreboard.index') }}">← Kembali ke Scoreboard</a>
        <h1 class="h4 my-1">{{ $viewMode === 'shot' ? 'Konsol Shot Clock' : 'Konsol Utama' }}</h1>
        <div class="fs-10">{{ $community->name }} · {{ ($personal ?? false) ? 'Main Cepat pribadi' : ($session->mode === 'quick' ? 'Main Cepat' : 'Pertandingan Tercatat') }} · Latihan</div>
    </div>
    <div class="sbc-links">
        <a class="btn btn-primary" href="{{ ($personal ?? false) ? route('scoreboard.public.show', ['session'=>$session->id, 'focus'=>1]) : route('panel.scoreboard.show', ['session' => $session->id, 'focus' => 1, 'console' => $viewMode === 'shot' ? 'shot' : 'main']) }}">Mode Fokus HP</a>
        @unless($personal ?? false)
            <a class="btn btn-falcon-default" href="{{ route('panel.scoreboard.show', ['session' => $session->id, 'console' => $viewMode === 'shot' ? 'main' : 'shot']) }}">{{ $viewMode === 'shot' ? 'Konsol Utama' : 'Konsol Shot Clock' }}</a>
        @endunless
        <button id="btnToggleFullscreen" type="button" class="btn btn-falcon-default">Layar penuh</button>
    </div>
</header>
<div class="sbc-status">
    <span id="connectionStatusBadge" class="badge bg-secondary">Menyinkronkan</span>
    <span id="commandStatusBadge" class="badge bg-secondary">Menunggu snapshot</span>
    <span id="sbc-notice" role="status"></span>
</div>

<div class="sb-board sbc-grid" dir="ltr">
    @foreach(['home' => 'Home · Kiri', 'away' => 'Away · Kanan'] as $team => $title)
        @php($side = ucfirst($team))
        <div class="sbc-side sbc-{{ $team }}">
            <div class="sbc-caption">{{ $title }} <span id="possession{{ $side }}" style="visibility:hidden" aria-label="Possession {{ $side }}">{{ $team === 'home' ? '◀' : '▶' }}</span></div>
            <h2 id="display{{ $side }}Name" dir="auto">{{ $side }}</h2>
            <div id="display{{ $side }}Score" class="sbc-points">0</div>
            <div>Foul <strong id="display{{ $side }}Fouls">0</strong></div>
            <div>Timeout terpakai</div>
            <div id="{{ $team }}TimeoutDots">— / 5</div>
        </div>
    @endforeach
    <div class="sbc-center">
        <div id="displayPeriod" class="sbc-caption">PERIOD 1</div>
        <div>Game <span id="gameClockStatusBadge" class="badge bg-secondary">STOP</span></div>
        @if($viewMode !== 'shot')
            <button type="button" class="clock-reset" data-focus-open="sb-time" aria-label="Buka pengaturan waktu"><span id="displayGameClock">--:--</span></button>
        @else
            <div id="displayGameClock">--:--</div>
        @endif
        <div>Shot <span id="shotClockStatusBadge" class="badge bg-secondary">STOP</span></div>
        <div id="displayShotClock">--</div>
        <div class="sbc-timeout"><span class="visually-hidden">Timeout countdown</span>Timeout <strong id="displayTimeoutClock">0</strong></div>
    </div>
</div>
<div class="sbc-recap" aria-label="Skor tiap periode" id="sbc-periods"></div>
<fieldset id="sb-control-fields" disabled>
    <legend class="visually-hidden">Kontrol pertandingan</legend>
    @if($viewMode !== 'shot')
    <div class="sbc-grid sbc-controls">
        @foreach(['home'=>'Home','away'=>'Away'] as $team => $label)
            <div class="sbc-card sbc-{{ $team }}">
                <h2 class="sbc-caption" data-control-name="{{ $team }}" dir="auto">{{ $label }}</h2>
                <div class="sbc-adjust">
                    @foreach([1,2,3,-1] as $delta)
                        <button data-scoreboard-cmd="score.adjust" data-scoreboard-payload='@json(["team"=>$team,"delta"=>$delta])'
                            aria-label="Skor {{ $label }} {{ $delta }}" class="{{ $delta === -1 ? 'sbc-minus' : 'sbc-add' }}">{{ $delta > 0 ? '+' : '' }}{{ $delta }}</button>
                    @endforeach
                </div>
                @foreach(['team_fouls.adjust'=>'Foul','timeouts_used.adjust'=>'Timeout'] as $cmd=>$title)
                    <div class="sbc-counter">
                        <button data-scoreboard-cmd="{{ $cmd }}" data-scoreboard-payload='@json(["team"=>$team,"delta"=>-1])' aria-label="Kurangi {{ $title }} {{ $label }}">−</button>
                        <span>{{ $title }}</span>
                        <button data-scoreboard-cmd="{{ $cmd }}" data-scoreboard-payload='@json(["team"=>$team,"delta"=>1])' aria-label="Tambah {{ $title }} {{ $label }}">+</button>
                    </div>
                @endforeach
                <button class="attack" data-scoreboard-cmd="possession.set" data-scoreboard-payload='@json(["team"=>$team])'>Possession {{ $label }}</button>
            </div>
        @endforeach
        <div class="sbc-card sbc-center">
            <h2 class="sbc-caption">Game clock</h2>
            <div class="sbc-pair">
                <button class="sbc-start" data-scoreboard-cmd="game_clock.start">Mulai</button>
                <button class="sbc-stop" data-scoreboard-cmd="game_clock.stop">Stop + Shot</button>
            </div>
            <div class="sbc-caption mt-2">Shot clock</div>
            <div class="sbc-pair">
                <button data-shot-quick="start">Mulai shot</button>
                <button data-shot-quick="stop">Stop shot</button>
            </div>
            <div class="sbc-pair">
                @foreach([24,14] as $seconds)<button data-shot-quick="{{ $seconds }}">Reset {{ $seconds }}s</button>@endforeach
            </div>
            <button class="attack" data-scoreboard-cmd="possession.set" data-scoreboard-payload='{"team":"none"}'>Tanpa possession</button>
        </div>
    </div>
    <div class="sbc-strip">
        <strong>Timeout</strong>
        @foreach([60,30] as $seconds)<button data-scoreboard-cmd="timeout_clock.start" data-scoreboard-payload='@json(["duration_ms"=>$seconds*1000])'>{{ $seconds }} dtk</button>@endforeach
        <button data-scoreboard-cmd="timeout_clock.stop">Stop timeout</button>
        <span class="ms-auto fs-10">Timer terpisah dari jumlah timeout tim.</span>
    </div>
    @else
    <div class="sbc-strip">
        <h2 class="h5">Shot clock</h2><button class="btn btn-success" data-scoreboard-cmd="shot_clock.start">Start Shot</button> <button class="btn btn-warning" data-scoreboard-cmd="shot_clock.stop">Stop Shot</button>
        <div class="d-flex flex-wrap gap-2 mt-2">@foreach([24,14] as $seconds)<button class="btn btn-outline-primary" data-scoreboard-cmd="shot_clock.reset" data-scoreboard-payload='@json(["duration_ms"=>$seconds*1000])'>Reset {{ $seconds }}s</button>@endforeach</div>
    </div>
    @endif
</fieldset>
<div class="sbc-utilities">
    @if($viewMode !== 'shot')
        <button class="btn btn-falcon-default" id="sbc-audio" type="button">Aktifkan audio</button>
        <button class="btn btn-falcon-default" id="sbc-keys" aria-pressed="false" type="button">Pintasan keyboard</button>
        <button type="button" class="btn btn-outline-primary ms-auto" data-finish="{{ $session->mode === 'quick' ? 'choose' : 'record' }}" id="sbc-finish" disabled>Tinjau &amp; selesai</button>
    @endif
</div>
<div id="sbc-guide" class="alert alert-info fs-10 mb-2" hidden>
    <kbd>1</kbd> <kbd>2</kbd> <kbd>3</kbd> poin Home · <kbd>7</kbd> <kbd>8</kbd> <kbd>9</kbd> +1 / +2 / +3 Away · <kbd>Spasi</kbd> mulai / stop game · <kbd>Esc</kbd> nonaktifkan
</div>
@include('panel.scoreboard.console-tools')
@unless($personal ?? false)
    <div class="sbc-displays card card-body my-3">
        <h2 class="h6">Layar penonton</h2>
        <div class="sbc-links">
            @foreach(['main' => 'Papan Utama','shot-left' => 'Shot Kiri','shot-right' => 'Shot Kanan','demo' => 'Paket Demo'] as $key => $label)
                <a class="btn btn-falcon-default" target="_blank" rel="noopener noreferrer" data-screen="{{ $key }}" href="{{ \Illuminate\Support\Facades\URL::signedRoute('panel.scoreboard.display', ['session' => $session->id, 'viewMode' => $key]) }}">{{ $label }} ↗</a>
            @endforeach
            <button id="sbc-copy" class="btn btn-outline-primary" type="button">Salin link papan utama</button>
        </div>
        <small class="mt-2">Siapa pun yang memiliki tautan dapat melihat papan tanpa login. Gunakan alamat yang bisa dijangkau perangkat penonton.</small>
        <input type="url" class="form-control mt-2" id="sbc-link" readonly hidden aria-label="Tautan papan utama">
    </div>
@endunless
</div>
@endsection
@push('scripts')
<script type="module">
    import { initScoreboardPage } from '{{ asset('assets/js/scoreboard.js') }}?v={{ filemtime(public_path('assets/js/scoreboard.js')) }}';
    import { initFocusControls } from '{{ asset('assets/js/scoreboard-focus.js') }}?v={{ filemtime(public_path('assets/js/scoreboard-focus.js')) }}';
    import { initOperator } from '{{ asset('assets/js/scoreboard-operator.js') }}?v={{ filemtime(public_path('assets/js/scoreboard-operator.js')) }}';
    initOperator(initFocusControls(initScoreboardPage()));
</script>
@endpush
