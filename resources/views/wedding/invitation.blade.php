<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>Undangan · {{ $name }}</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:clamp(12px,4vw,48px);background:#f4efe6;color:#293a34;font:16px/1.65 system-ui;text-align:center;overflow-wrap:anywhere}
main{max-width:670px;margin:auto;background:#fffdf7;box-shadow:0 12px 44px #57481e12;border-radius:200px 200px 8px 8px;overflow:hidden}
header{background:{{ $color }};color:white;position:relative;padding:110px 24px 68px;isolation:isolate}
header img,header:after{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:-2}
header:after{content:'';background:#111c1d65;z-index:-1}h1,h2{font:normal clamp(38px,7vw,65px)/1.1 Georgia;margin:16px 0}
h2{font-size:31px}small{letter-spacing:.2em}section{margin:26px auto;padding:0 7%}hr{border:0;border-top:1px solid #d8d4c8;width:60%}
a,button{display:inline-block;border:none;border-radius:28px;background:#203e37;color:white;padding:12px 22px;text-decoration:none;font:inherit;cursor:pointer}
input,textarea{border:1px solid #cdc5ba;border-radius:9px;padding:12px;width:100%;font:inherit;margin:6px 0 12px}label{display:block;text-align:left}#wedding-pass img{width:195px;max-width:100%;image-rendering:pixelated}p{white-space:pre-line}
</style>
</head>
<body><main>
<header>
@if(!empty($profile['cover']))<img src="{{ $profile['cover'] }}" alt="">@endif
<small>UNDANGAN PERNIKAHAN</small>
<h1>{{ $name }}</h1>
@if($date){{ \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('l, j F Y') }}@endif
</header>
<section>
@if($guest)<small>KEPADA YTH.</small><h2>{{ $guest->name }}</h2>@endif
<p>{{ $profile['greeting'] ?? 'Dengan bahagia kami mengundang Anda untuk merayakan hari pernikahan kami.' }}</p>
<p>{{ $profile['story'] ?? '' }}</p>
<hr>
<h2>{{ $profile['venue'] ?? 'Lokasi acara' }}</h2>
<p>{{ $profile['city'] ?? '' }}</p>
@if(!empty($profile['map']))<a href="{{ $profile['map'] }}" rel="noreferrer">Lihat peta</a>@endif
@foreach($events as $event)
<h2>{{ $event->name }}</h2>
{{ \Carbon\Carbon::parse($event->data['date'])->locale('id')->translatedFormat('j F Y') }} · {{ $event->data['time'] }} {{ ['Asia/Jakarta'=>'WIB','Asia/Makassar'=>'WITA','Asia/Jayapura'=>'WIT'][$profile['zone']] }}
<div>{{ $event->data['place'] ?? '' }}</div>
@endforeach
@if(!empty($profile['dress']))<p>Busana · {{ $profile['dress'] }}</p>@endif
</section>
@if($guest)
<hr>
<section>
<h2>Konfirmasi kehadiran</h2>
<p>{{ $guest->data['session'] }} · {{ $guest->data['quota'] }} orang @if(!empty($guest->data['seat'])) · {{ $guest->data['seat'] }} @endif</p>
@if(session('wedding_reply'))<p role="status">{{ session('wedding_reply') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@if(isset($guest->data['attending']))<p>Jumlah hadir yang dikonfirmasi · {{ $guest->data['attending'] }}</p>@endif
@if($open)
<form method="POST">
@csrf
<label>Jumlah hadir (isi 0 jika berhalangan)<input name="attending" type="number" required min="0" max="{{ $guest->data['quota'] }}" value="{{ $guest->data['attending'] ?? '' }}"></label>
<label>Pesan untuk pasangan<textarea name="wish" maxlength="500">{{ $guest->data['wish'] ?? '' }}</textarea></label>
<button>Simpan konfirmasi</button>
</form>
@else<p>RSVP sudah ditutup.</p>@endif
</section>
<section><h2>Kode masuk</h2>
<div id="wedding-pass" data-code="{{ $guest->data['admission'] }}"></div>
Tunjukkan kode ini kepada petugas. Simpan undangan ini untuk Anda sendiri.
</section>
@vite('resources/js/wedding/main.js')
@endif
<section><small>ACTSTATION WEDDING</small></section>
</main></body></html>
