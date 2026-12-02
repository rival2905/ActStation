@extends('layouts.app')
@section('title', 'Jelajah Continent')
@section('content')
@php
    $platformLabels = ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'other' => 'Lainnya'];
    $directoryLines = [];
    foreach ($directory['entries'] as $entry) {
        $directoryLines[] = $entry['platform'].':@'.$entry['username'];
    }
    $sameRevision = old('revision') === $directory['revision'];
    $handles = $sameRevision ? old('handles', '') : implode("\n", $directoryLines);
    $handles = is_string($handles) ? $handles : '';
    $published = $sameRevision ? in_array(old('published'), [true, 1, '1'], true) : $directory['published'];
    $statusLabels = ['fresh' => 'Terkini', 'stale' => 'Perlu pembaruan', 'empty' => 'Belum ada data', 'unavailable' => 'Data tidak tersedia'];
    $statusColor = ['fresh' => 'success', 'stale' => 'warning', 'empty' => 'secondary', 'unavailable' => 'danger'][$snapshot['status']] ?? 'secondary';
    $totalImported = count($importedUsernames ?? []);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h1 class="h4 mb-1 text-900 fw-bold">Jelajah Continent</h1>
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb mb-0 fs-11">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Jelajah Continent</li>
            </ol>
        </nav>
    </div>
    <a href="{{ route('continent.recap') }}" class="btn btn-sm btn-falcon-default py-2"><span class="fas fa-globe me-1" aria-hidden="true"></span> Lihat dashboard publik</a>
</div>

@if(is_string(session('success')) && session('success') !== '')
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif
@if(!empty($audience))
<section id="audience" class="card mb-3" aria-labelledby="audience-title">
    <div class="card-body">
        <h2 id="audience-title" class="h5">Target subscriber dan follower</h2>
        <p>Mode selain Nonaktif menampilkan rekap di Jelajah Continent. Status target tidak mengubah akses, warga, atau dunia.</p>
        <div class="row g-3">
            @foreach($audience as $ref => $row)
                <div class="col-12 col-md-6 col-xl-4">
                    <form method="post" action="{{ route('admin.continent.audience.update') }}" class="border rounded p-3 h-100">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="account_ref" value="{{ $ref }}">
                        <input type="hidden" name="revision" value="{{ $row['revision'] }}">
                        <h3 class="h6">{{ str_starts_with($ref, 'sircuan') ? 'SirCuan' : 'ActStation Continent' }} · {{ $platformLabels[$row['platform']] }}</h3>
                        <p class="mb-2">{{ $row['count'] === null ? 'Belum tersinkron' : number_format($row['count'], 0, ',', '.') }}
                            @if($row['at'])
                                · <time datetime="{{ $row['at']->toIso8601String() }}">{{ $row['at']->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time>{{ $row['fresh'] ? '' : ' · Perlu pembaruan' }}
                            @endif
                        </p>
                        <p>{{ $row['mode'] === 'off' ? 'Nonaktif' : ($row['unlocked'] ? 'Target terbuka' : 'Target terkunci') }}</p>
                        <label class="form-label" for="audience-mode-{{ $ref }}">Mode</label>
                        <select class="form-select mb-2" id="audience-mode-{{ $ref }}" name="mode">
                            <option value="off" @selected($row['mode'] === 'off')>Nonaktif</option>
                            <option value="manual" @selected($row['mode'] === 'manual')>Manual</option>
                            <option value="auto" @selected($row['mode'] === 'auto')>Otomatis</option>
                        </select>
                        <label class="form-label" for="audience-target-{{ $ref }}">Target jumlah</label>
                        <input class="form-control mb-2" id="audience-target-{{ $ref }}" type="number" name="target" min="1" max="9007199254740991" value="{{ $row['target'] }}">
                        <input type="hidden" name="manual_unlocked" value="0">
                        <label class="d-block mb-2"><input type="checkbox" name="manual_unlocked" value="1" @checked($row['manual_unlocked'])> Buka target (mode Manual)</label>
                        <button class="btn btn-sm btn-falcon-primary" type="submit">Simpan target</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
@if(is_string(session('error')) && session('error') !== '')
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-2 mb-3">
    <div class="col-12 col-md-4">
        <x-card-stat title="Total warga" :value="isset($snapshot['total']) ? number_format($snapshot['total'], 0, ',', '.') : '—'" icon="fas fa-users" />
    </div>
    @foreach($platformLabels as $platform => $label)
        <div class="col-6 col-md-2">
            <div class="card h-100">
                <div class="card-body p-3">
                    <div class="text-secondary fs-11 fw-bold">{{ $label }}</div>
                    <div class="h5 mb-0">{{ isset($snapshot['by_platform'][$platform]) ? number_format($snapshot['by_platform'][$platform], 0, ',', '.') : '—' }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card mb-3" id="continent-warga">
    <div class="card-header border-bottom border-200">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="fs-8 mb-0 text-900">Daftar warga Office <span class="badge badge-subtle-secondary">Privat</span></h2>
            <span class="badge rounded-pill badge-subtle-{{ $statusColor }}">{{ $statusLabels[$snapshot['status']] ?? 'Tidak diketahui' }}</span>
        </div>
        <div class="text-body-secondary fs-10 mt-2">
            @if(isset($snapshot['observed_at']))
                Rekap terakhir: <time datetime="{{ $snapshot['observed_at'] }}">{{ \Illuminate\Support\Carbon::parse($snapshot['observed_at'])->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time>
            @else
                Waktu rekap belum tersedia
            @endif
        </div>
        @if($totalImported > 0)
            <div data-table-filters hidden>
                <div class="row g-2 mt-2 align-items-end">
                    <div class="col-12 col-md">
                        <label class="form-label fs-10" for="continent-search">Cari username atau bangunan</label>
                        <input class="form-control" type="search" id="continent-search" maxlength="255" placeholder="Contoh: @username atau Rumah kucing" autocomplete="off">
                    </div>
                    <div class="col col-md-4">
                        <label class="form-label fs-10" for="continent-platform">Platform</label>
                        <select class="form-select" id="continent-platform">
                            <option value="">Semua platform</option>
                            @foreach($platformLabels as $platform => $label)
                                <option value="{{ $platform }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto"><button class="btn btn-falcon-default" type="button" data-table-reset>Reset</button></div>
                </div>
            </div>
        @endif
    </div>
    @if($totalImported === 0)
        <div class="card-body text-center py-4">
            <span class="fas fa-users fs-6 text-secondary mb-2" aria-hidden="true"></span>
            <p class="fw-semibold mb-1">{{ $importedUsernames === null ? 'Daftar warga belum tersedia' : 'Tidak ada warga dalam impor terakhir' }}</p>
            <p class="text-body-secondary mb-0">Untuk memperbarui daftar, pilih “Sinkronkan sekarang” di Kenari, tab Calon warga.</p>
        </div>
    @else
        <div class="card-body p-0">
            <table class="table table-sm table-striped fs-10 mb-0" style="table-layout: fixed; overflow-wrap: anywhere;">
                <caption class="visually-hidden">Username, platform, bangunan, dan komentar pendaftaran warga dari impor Office terakhir</caption>
                <thead class="bg-200 text-900">
                    <tr>
                        <th scope="col" class="ps-3 py-2">Username</th>
                        <th scope="col" class="py-2">Bangunan</th>
                        <th scope="col" class="pe-3 py-2">Komentar</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($importedUsernames as $entry)
                        <tr data-warga-platform="{{ $entry['platform'] }}">
                            <td class="ps-3 py-2">
                                <span class="fw-semibold d-block" data-warga-search>{{ '@'.$entry['username'] }}</span>
                                <span class="badge badge-subtle-secondary">{{ $platformLabels[$entry['platform']] ?? 'Lainnya' }}</span>
                            </td>
                            <td class="py-2"><span data-warga-search>{{ $entry['building_name'] ?? '' }}</span>@empty($entry['building_name'])<span class="text-body-secondary">Belum ada</span>@endempty</td>
                            <td class="pe-3 py-2">
                                @if(($entry['admission_comment'] ?? '') !== '')
                                    <details>
                                        <summary class="link-primary py-1">Baca komentar</summary>
                                        <div class="mt-1" style="white-space: pre-wrap;">{{ $entry['admission_comment'] }}</div>
                                    </details>
                                @else
                                    <span class="text-body-secondary">Tidak tersedia</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr data-table-empty hidden><td colspan="3" class="text-center text-body-secondary py-4">Tidak ada warga yang cocok dengan filter.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer border-top py-2">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <p class="fs-10 text-body-secondary mb-0" data-table-count role="status">{{ number_format($totalImported, 0, ',', '.') }} username diimpor</p>
                <nav data-table-pages aria-label="Halaman daftar warga" hidden>
                    <button class="btn btn-sm btn-falcon-default" type="button" data-table-prev>Sebelumnya</button>
                    <button class="btn btn-sm btn-falcon-default" type="button" data-table-next>Berikutnya</button>
                </nav>
            </div>
        </div>
    @endif
</div>

<details class="card mb-3" @if($errors->any()) open @endif>
    <summary class="card-header fs-9 fw-semibold">
        Direktori publik <span class="badge ms-1 badge-subtle-{{ $directory['published'] ? 'success' : 'secondary' }}">{{ $directory['published'] ? 'Dipublikasikan' : 'Tidak dipublikasikan' }}</span>
    </summary>
    <div class="card-body">
        <p id="directory-help" class="text-muted">Impor Office tidak otomatis masuk direktori publik. Masukkan hanya username warga aktif yang memberi izin. Jika izin dicabut, hapus username atau sembunyikan direktori. Salinan yang sudah dibuat pengunjung tidak bisa ditarik kembali.</p>
        <form method="POST" action="{{ route('admin.continent.update') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="revision" value="{{ $directory['revision'] }}">
            <input type="hidden" name="published" value="0">
            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input @error('published') is-invalid @enderror" id="published" name="published" value="1" @checked($published) aria-describedby="publication-help">
                <label class="form-check-label" for="published">Publikasikan direktori warga</label>
                <div id="publication-help" class="form-text">Nonaktifkan untuk menyembunyikan direktori. Rekap agregat tetap tersedia untuk publik.</div>
                @error('published')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="handles">Akun warga (opsional)</label>
                <textarea class="form-control @error('handles') is-invalid @enderror" id="handles" name="handles" rows="10" maxlength="16000" aria-describedby="handles-help directory-help" spellcheck="false">{{ $handles }}</textarea>
                <div id="handles-help" class="form-text">Satu akun per baris: instagram:&#64;username, tiktok:&#64;username, atau youtube:&#64;username. Maksimal 200 akun.</div>
                @error('handles')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input @error('confirm_publication') is-invalid @enderror" id="confirm_publication" name="confirm_publication" value="1" aria-describedby="confirmation-help">
                <label class="form-check-label" for="confirm_publication">Saya memastikan semua akun milik warga aktif yang telah diterima dan memiliki izin untuk tampil secara publik.</label>
                <div id="confirmation-help" class="form-text">Konfirmasi wajib jika publikasi diaktifkan, termasuk saat memperbarui direktori yang sudah dipublikasikan. Tidak wajib saat publikasi dinonaktifkan.</div>
                @error('confirm_publication')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button type="submit" class="btn btn-primary" style="min-height: 44px;">Simpan direktori</button>
            <a href="{{ route('admin.continent.index') }}" class="btn btn-outline-secondary" style="min-height: 44px;">Muat ulang data tersimpan</a>
        </form>
    </div>
</details>
@endsection

@push('scripts')
    <script src="{{ asset('assets/continent/admin-warga.js') }}" defer></script>
@endpush
