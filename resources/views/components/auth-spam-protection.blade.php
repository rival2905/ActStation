@props(['action'])

<div hidden aria-hidden="true">
    <input type="text" name="contact_website" value="" tabindex="-1" autocomplete="off" aria-label="Jangan diisi">
</div>

@php($sports = app(\App\Services\AuthSportsChallenge::class))
@if($sports->required(request(), $action))
    @php($challenge = $sports->present(request(), $action))
    @if($challenge['kind'] === 'rotation')
        <fieldset class="border rounded p-3 mb-3" data-sports-rotation>
            <legend class="float-none w-auto px-1 fs-10 fw-bold mb-0">Verifikasi keamanan · Putar Gambar</legend>
            <p class="small mb-2" id="auth-rotation-help">Geser slider atau gunakan tombol panah sampai gambar lapangan olahraga tegak.</p>
            <div class="mx-auto overflow-hidden rounded-circle mb-2" style="width: min(100%, 208px); aspect-ratio: 1;">
                <img class="d-block w-100 h-100" src="data:image/png;base64,{{ $sports->rotatedImage($challenge['target']) }}"
                     width="208" height="208" alt="Diorama lapangan olahraga dalam posisi diputar">
            </div>
            <input type="hidden" name="rotation_id" value="{{ $challenge['id'] }}">
            <label class="small fw-semibold" for="auth-rotation">Putar gambar</label>
            <input class="form-range" type="range" min="0" max="359" value="0" id="auth-rotation"
                   name="rotation_answer" autocomplete="off" aria-describedby="auth-rotation-help auth-rotation-alternative" style="min-height: 44px;">
            <p class="small text-muted mb-0" id="auth-rotation-alternative">Tidak bisa menggunakan puzzle? Tunggu satu menit, lalu coba kirim formulir lagi.</p>
        </fieldset>
        <script src="{{ asset('assets/js/auth-sports-rotation.js') }}" defer></script>
    @else
        <fieldset class="border rounded p-3 mb-3" data-auth-basketball data-tolerance="{{ $sports::RIM_TOLERANCE }}">
            <legend class="float-none w-auto px-1 fs-10 fw-bold mb-0">Verifikasi keamanan · Tembakan Basket</legend>
            <p class="small mb-2" id="auth-shot-help">Seret bola ke arah ring lalu lepas. Bisa juga atur arah dengan slider atau tombol panah, lalu pilih Tembak Bola.</p>
            <svg class="d-block w-100 rounded mb-2" viewBox="0 0 320 180" aria-hidden="true" style="touch-action: none;">
                <defs>
                    <linearGradient id="auth-shot-sky" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop stop-color="#c9f2e4"/><stop offset="1" stop-color="#91cabc"/>
                    </linearGradient>
                    <linearGradient id="auth-shot-court" x2="0" y2="1" gradientUnits="objectBoundingBox">
                        <stop stop-color="#f5b98a"/><stop offset="1" stop-color="#f49765"/>
                    </linearGradient>
                    <radialGradient id="auth-shot-ball" cx="30%" cy="25%" r="70%">
                        <stop stop-color="#ffbd64"/><stop offset="1" stop-color="#d95826"/>
                    </radialGradient>
                </defs>
                <rect width="320" height="180" fill="url(#auth-shot-sky)"/>
                <circle cx="265" cy="33" r="20" fill="#fff3b8"/>
                <path d="M0 109L45 82H262L320 111V180H0Z" fill="url(#auth-shot-court)"/>
                <path d="M0 142L54 92H253L320 140M32 180L93 93M292 180L222 93M0 154H320"
                      fill="none" stroke="#fff4d8" stroke-width="2" opacity=".62"/>
                <ellipse cx="160" cy="151" rx="61" ry="14" fill="none" stroke="#fff4d8" stroke-width="2" opacity=".65"/>
                <g data-hoop transform="translate({{ $challenge['target'] * 3.2 }} 0)">
                    <ellipse cx="14" cy="105" rx="31" ry="7" fill="#934431" opacity=".15"/>
                    <rect x="9" y="40" width="7" height="64" rx="3.5" fill="#3a6b72"/>
                    <path d="M-17 68l8 21h18l8-21M-9 69L0 89l9-20M-12 79H12" stroke="#fff9e8" stroke-width="2" fill="none"/>
                    <rect x="-30" y="29" width="60" height="34" rx="7" fill="#73a7a5"/>
                    <rect x="-33" y="25" width="60" height="34" rx="7" fill="#fff4db" stroke="#40676f" stroke-width="2"/>
                    <rect x="-13" y="40" width="24" height="15" rx="2" fill="none" stroke="#cc623d" stroke-width="2"/>
                    <ellipse cx="0" cy="67" rx="22" ry="5" fill="#704137" stroke="#ce5e38" stroke-width="3"/>
                    <path d="M-22 67a22 5 0 0 0 44 0" stroke="#ff9e56" stroke-width="2.5" fill="none"/>
                </g>
                <path data-aim-path fill="none" stroke="#355160" stroke-width="2" stroke-dasharray="2 6" stroke-linecap="round"/>
                <ellipse cx="160" cy="165" rx="16" ry="4" fill="#934431" opacity=".23"/>
                <g data-ball transform="translate(160 145)">
                    <circle r="12" fill="url(#auth-shot-ball)" stroke="#873d2a" stroke-width="1.3"/>
                    <path d="M-11 -2Q0 4 11 -2M-7 -9Q-2 0 -7 9M5 -11Q0 0 7 9" fill="none" stroke="#873d2a" stroke-width="1.25"/>
                </g>
                <circle data-drag-ball cx="160" cy="145" r="28" fill="transparent" style="touch-action: none; cursor: grab;"/>
            </svg>
            <input type="hidden" name="shot_id" value="{{ $challenge['id'] }}">
            <input type="hidden" name="shot_aim" value="">
            <label class="small fw-semibold" for="auth-shot-aim">Arah tembakan</label>
            <input class="form-range mb-2" type="range" min="0" max="100" value="50" id="auth-shot-aim"
                   autocomplete="off" aria-describedby="auth-shot-help auth-shot-alternative" style="min-height: 44px;">
            <button type="button" class="btn btn-outline-primary w-100" data-shoot style="min-height: 44px;">Tembak Bola</button>
            <p class="small fw-semibold my-2" role="status" data-shot-status></p>
            <p class="small text-muted mb-0" id="auth-shot-alternative">Tidak bisa bermain? Tunggu satu menit, lalu coba kirim formulir lagi.</p>
        </fieldset>
        <script src="{{ asset('assets/js/auth-basketball.js') }}" defer></script>
    @endif
@endif

@if(config('services.turnstile.enabled'))
    <div class="mb-3">
        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"
             data-action="{{ $action }}" data-size="compact" data-language="id" data-refresh-expired="auto"></div>
        <noscript><p class="text-danger mb-0">Aktifkan JavaScript untuk menyelesaikan verifikasi keamanan.</p></noscript>
    </div>
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
@endif
