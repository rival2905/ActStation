<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#142a36">
    <title>Jelajah Continent · ActStation</title>
    <link rel="stylesheet" href="/assets/continent/recap.css">
</head>
<body>
    <main class="dashboard">
        <header class="intro">
            <p class="eyebrow">ACTSTATION CONTINENT</p>
            <h1>Jelajah Continent</h1>
            <p>Lihat pertumbuhan warga dan tahap berikutnya.</p>
        </header>
        <div class="cards">
            <section class="glass total" aria-labelledby="total-heading">
                <svg class="island" aria-hidden="true" viewBox="0 0 270 172" fill="none">
                    <path d="m19 110 122-57 109 52-109 56z" fill="#123642"/>
                    <path d="m19 94 122-57 109 52-109 57z" fill="#a3d9b4"/>
                    <path d="m19 94 122 52v15L19 110zm122 52 109-57v16l-109 56z" fill="#5c9f87"/>
                    <path d="m98 93 60-31 56 27-60 31z" fill="#f0e3bd"/>
                    <path d="m104 54 42 20v32l-42-20z" fill="#efaa87"/>
                    <path d="m146 74 48-25v32l-48 25z" fill="#fff1d2"/>
                    <path d="m94 54 48-25 13-24-49 25zm48-25 54 20-50 26-52-21z" fill="#dd7e71"/>
                    <path d="m142 29 13-24 41 44z" fill="#b85b55"/>
                    <path d="m160 80 12-6v18l-12 6z" fill="#85665d"/>
                    <ellipse cx="72" cy="101" rx="14" ry="6" fill="#72b295"/>
                    <path d="M72 100v-24" stroke="#855e51" stroke-width="4"/>
                    <circle cx="72" cy="76" r="16" fill="#44977c"/>
                    <circle cx="66" cy="72" r="9" fill="#79c49a"/>
                </svg>
                <h2 id="total-heading">Total warga aktif</h2>
                <p class="count" id="continent-total">{{ $snapshot['total'] === null ? '—' : number_format($snapshot['total'], 0, ',', '.') }}</p>
                <p>Warga yang sudah diterima di Continent.</p>
                @if($snapshot['observed_at'])
                    <p class="freshness">Data per <time datetime="{{ $snapshot['observed_at'] }}">{{ Illuminate\Support\Carbon::parse($snapshot['observed_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time></p>
                    @if($snapshot['status'] === 'stale')
                        <p class="notice">Menunggu pembaruan. Ini angka terakhir yang tersedia.</p>
                    @endif
                @elseif($snapshot['status'] === 'unavailable')
                    <p class="notice">Rekap sementara tidak tersedia.</p>
                @else
                    <p class="notice">Belum ada sinkronisasi dari Office.</p>
                @endif
            </section>
            <section class="glass breakdown" aria-labelledby="breakdown-heading">
                <h2 id="breakdown-heading">Persebaran warga</h2>
                <p>Jumlah warga aktif menurut platform asal.</p>
                @if(!empty($snapshot['by_platform']))
                    <dl class="platform-totals">
                        @foreach(['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'other' => 'Lainnya'] as $platform => $label)
                            <div>
                                <dt>{{ $label }}</dt>
                                <dd>{{ number_format($snapshot['by_platform'][$platform], 0, ',', '.') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="notice">Rincian per platform belum tersedia.</p>
                @endif
            </section>
            @if(!empty($publicAudience))
                <section class="glass directory" aria-labelledby="audience-heading">
                    <h2 id="audience-heading">Target subscriber dan follower</h2>
                    <dl class="platform-totals">
                        @foreach($publicAudience as $ref => $row)
                            <div>
                                <dt>{{ str_starts_with($ref, 'sircuan') ? 'SirCuan' : 'ActStation Continent' }} · {{ ['youtube' => 'YouTube', 'instagram' => 'Instagram', 'tiktok' => 'TikTok'][$row['platform']] }}</dt>
                                <dd>{{ $row['count'] === null ? 'Belum tersinkron' : number_format($row['count'], 0, ',', '.') }}{{ $row['target'] === null ? '' : ' / '.number_format($row['target'], 0, ',', '.') }}</dd>
                                <dd>{{ $row['unlocked'] ? 'Target terbuka' : 'Target terkunci' }}</dd>
                                @if($row['at'])
                                    <dd class="freshness"><time datetime="{{ $row['at']->toIso8601String() }}">{{ $row['at']->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time>{{ $row['fresh'] ? '' : ' · Perlu pembaruan' }}</dd>
                                @endif
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif
            <section class="glass directory" aria-labelledby="directory-heading">
                <h2 id="directory-heading">Daftar username warga</h2>
                <p id="directory-note">Hanya username yang disetujui untuk publikasi yang tampil, dengan tiga karakter terakhir disamarkan. Jumlah dalam daftar dapat berbeda dari rekap warga aktif.</p>
                @if(($directory['published'] ?? false) === true)
                    @foreach(['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'] as $platform => $label)
                        @php
                            $entries = array_filter($directory['entries'], fn (array $entry): bool => $entry['platform'] === $platform);
                        @endphp
                        <details class="platform-directory">
                            <summary aria-describedby="directory-note">{{ $label }} <span class="directory-count">{{ number_format(count($entries), 0, ',', '.') }} username</span></summary>
                            @if($entries)
                                <ul class="usernames">
                                    @foreach($entries as $entry)
                                        <li>{{ '@'.$entry['username'] }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="freshness directory-empty">Belum ada username publik yang disetujui untuk platform ini.</p>
                            @endif
                        </details>
                    @endforeach
                @else
                    <p class="notice">Daftar username belum dipublikasikan.</p>
                @endif
            </section>
        </div>
    </main>
</body>
</html>
