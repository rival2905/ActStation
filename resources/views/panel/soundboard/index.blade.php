@extends('layouts.panel')

@section('title', 'Soundboard & DJ Arena — ' . config('app.name', 'ActStation'))

@push('styles')
<style>
    .dj-pad {
        cursor: pointer;
        transition: transform 0.1s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        user-select: none;
        -webkit-tap-highlight-color: transparent;
        position: relative;
        overflow: hidden;
        min-height: 116px;
    }
    .dj-pad:hover {
        transform: translateY(-2px);
        box-shadow: 0 0.35rem 0.9rem rgba(15, 23, 42, 0.12);
    }
    .dj-pad:active {
        transform: scale(0.98);
    }
    .dj-pad.is-playing {
        border-width: 2px !important;
        box-shadow: 0 0 0 0.2rem rgba(44, 123, 229, 0.25);
        background: var(--falcon-subtle-primary-bg, rgba(44, 123, 229, 0.08));
    }
    .dj-pad-progress {
        position: absolute;
        left: 0;
        bottom: 0;
        height: 4px;
        width: 0%;
        transition: width 0.12s linear;
    }
    .dj-hotkey {
        min-width: 28px;
        height: 26px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.75rem;
        font-weight: 700;
        border-radius: 0.35rem;
        border: 1px solid var(--falcon-border-color);
        background: var(--falcon-body-bg);
    }
    .dj-pad-action {
        position: absolute;
        top: 8px;
        right: 8px;
        z-index: 3;
        width: 26px;
        height: 26px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }
    .dj-control-sticky {
        position: sticky;
        top: 4.4rem;
        z-index: 1010;
    }
</style>
@endpush

@section('content')
<x-flash-alert />

<div class="card mb-3 border-primary-subtle">
    <div class="card-body py-3">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-start gap-2">
                <span class="avatar avatar-l bg-subtle-primary rounded d-flex align-items-center justify-content-center flex-shrink-0">
                    <span class="fas fa-music text-primary fs-9"></span>
                </span>
                <div>
                    <h1 class="fs-7 mb-1 fw-bold text-1000">Soundboard &amp; DJ Arena</h1>
                    <p class="text-muted fs-10 mb-0">Putar musik hype, jingle timeout, dan efek pertandingan langsung dari browser. Anda juga bisa menyusun <strong>Playlist Pribadi</strong> dari lagu favorit Anda.</p>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCreatePlaylist">
                    <span class="fas fa-plus me-1"></span>Buat Playlist Saya
                </button>
                @if(auth()->user()?->hasAnyRole(['superadmin', 'admin']) && \Illuminate\Support\Facades\Route::has('admin.soundboard.index'))
                    <a href="{{ route('admin.soundboard.index') }}" class="btn btn-falcon-default btn-sm">
                        <span class="fas fa-sliders-h me-1"></span>Kelola Lagu (Admin)
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Sticky Master Console --}}
<div class="card mb-3 shadow-sm dj-control-sticky">
    <div class="card-body py-2 px-3">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-4 d-flex align-items-center gap-2">
                <button type="button" id="btnStopAll" class="btn btn-danger btn-sm fw-bold flex-shrink-0" title="Hentikan semua audio (Esc)">
                    <span class="fas fa-stop me-1"></span>STOP ALL <span class="d-none d-sm-inline opacity-75 ms-1">(Esc)</span>
                </button>
                <div class="min-w-0 flex-grow-1">
                    <div class="fs-11 text-muted text-uppercase fw-bold">Sedang Diputar</div>
                    <div id="nowPlayingLabel" class="fs-10 fw-semi-bold text-truncate text-900">Tidak ada audio aktif</div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-3 d-flex align-items-center gap-2">
                <span class="fas fa-volume-up text-600 fs-10" id="volumeIcon"></span>
                <input type="range" class="form-range mb-0" id="masterVolume" min="0" max="100" value="90" aria-label="Master Volume">
                <span class="fs-11 fw-bold text-700" id="volumeValue" style="min-width: 34px;">90%</span>
            </div>

            <div class="col-6 col-md-8 col-lg-5 d-flex flex-wrap justify-content-end align-items-center gap-2">
                <div class="btn-group btn-group-sm" role="group" aria-label="Mode Putar">
                    <input type="radio" class="btn-check" name="playMode" id="modeExclusive" value="exclusive" checked>
                    <label class="btn btn-outline-primary" for="modeExclusive" title="Menekan pad baru otomatis menghentikan lagu sebelumnya">
                        <span class="fas fa-exchange-alt me-1"></span>1 Lagu
                    </label>
                    <input type="radio" class="btn-check" name="playMode" id="modeOverlap" value="overlap">
                    <label class="btn btn-outline-primary" for="modeOverlap" title="Putar beberapa efek/lagu bersamaan (mix)">
                        <span class="fas fa-layer-group me-1"></span>Mix
                    </label>
                </div>

                <div class="form-check form-switch mb-0 ms-1">
                    <input class="form-check-input" type="checkbox" id="toggleLoop">
                    <label class="form-check-label fs-10 fw-semi-bold" for="toggleLoop">Loop</label>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Filter Cabor + Playlist Saya + Deck + Search --}}
<div class="card mb-3">
    <div class="card-body py-3">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-lg-8">
                <div class="fs-11 text-muted fw-bold text-uppercase mb-2">Cabang Olahraga</div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($sportCategories as $sport)
                        @php
                            $isSelectedSport = (int) $selectedSportId === (int) $sport->id;
                            $hasTracksInSport = in_array((int) $sport->id, $sportIdsWithContent, true);
                        @endphp
                        <a
                            href="{{ route('panel.soundboard.index', ['sport_category_id' => $sport->id]) }}"
                            class="btn btn-sm {{ $isSelectedSport ? 'btn-primary' : 'btn-falcon-default' }}"
                        >
                            {{ $sport->name }}
                            @if(! $hasTracksInSport)
                                <span class="badge bg-secondary-subtle text-secondary ms-1 fs-11">Kosong</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <label for="soundboardSearch" class="form-label fs-11 text-muted fw-bold text-uppercase mb-1">Cari Judul Klip</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><span class="fas fa-search"></span></span>
                    <input type="search" id="soundboardSearch" class="form-control" placeholder="Ketik judul lagu atau efek...">
                </div>
            </div>
        </div>

        {{-- Playlist Saya Strip --}}
        <hr class="my-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="fs-11 text-primary fw-bold text-uppercase">
                <span class="fas fa-star me-1"></span>Playlist Saya ({{ $playlists->count() }})
            </div>
            <button type="button" class="btn btn-link btn-sm p-0 fs-11 text-decoration-none" data-bs-toggle="modal" data-bs-target="#modalCreatePlaylist">
                <span class="fas fa-plus-circle me-1"></span>Tambah Playlist Baru
            </button>
        </div>

        @if($playlists->isNotEmpty())
            <ul class="nav nav-pills gap-2 mb-3" id="playlistTabs" role="tablist">
                @foreach($playlists as $pl)
                    <li class="nav-item" role="presentation">
                        <button
                            type="button"
                            class="nav-link py-1 px-3 fs-10 {{ (int) $selectedPlaylistId === (int) $pl->id ? 'active' : '' }}"
                            data-deck-filter="playlist-{{ $pl->id }}"
                        >
                            <span class="fas fa-list-ul me-1"></span>{{ $pl->name }}
                            <span class="badge bg-white text-dark bg-opacity-75 ms-1">{{ $pl->tracks->count() }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="border rounded-2 p-2 px-3 bg-body-tertiary d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <span class="fs-11 text-muted">Belum punya playlist pribadi. Klik tombol <strong>+</strong> di sudut kanan atas pad lagu mana pun untuk menyusun playlist Anda sendiri.</span>
                <button type="button" class="btn btn-outline-primary btn-xs" data-bs-toggle="modal" data-bs-target="#modalCreatePlaylist">
                    <span class="fas fa-plus me-1"></span>Buat Playlist Pertama
                </button>
            </div>
        @endif

        @if($categories->isNotEmpty())
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="fs-11 text-muted fw-bold text-uppercase">Deck Resmi ({{ $totalTracks }} Klip)</div>
                <div class="fs-11 text-muted">Shortcut keyboard: <code>1-9</code>, <code>0</code>, <code>Q</code>, <code>W</code> &bull; <code>Esc</code> Stop All.</div>
            </div>
            <ul class="nav nav-pills gap-2" id="deckTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button
                        type="button"
                        class="nav-link py-1 px-3 fs-10 {{ $categories->count() > 1 ? '' : 'd-none' }}"
                        data-deck-filter="all"
                    >
                        Semua Deck ({{ $totalTracks }})
                    </button>
                </li>
                @foreach($categories as $deck)
                    <li class="nav-item" role="presentation">
                        <button
                            type="button"
                            class="nav-link py-1 px-3 fs-10 {{ $selectedPlaylistId === null && (int) $selectedCategoryId === (int) $deck->id ? 'active' : '' }}"
                            data-deck-filter="deck-{{ $deck->id }}"
                        >
                            {{ $deck->name }}
                            <span class="badge bg-white text-dark bg-opacity-75 ms-1">{{ $deck->activeTracks->count() }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

@php
    $defaultKeys = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', 'Q', 'W', 'E', 'R', 'T', 'Y'];
@endphp

{{-- Personal Playlist Decks --}}
@foreach($playlists as $pl)
    @php
        $plAccent = in_array($pl->accent_color, ['primary', 'success', 'warning', 'danger', 'info', 'dark'], true)
            ? $pl->accent_color
            : 'primary';
    @endphp
    <div
        class="card mb-3 deck-section border-{{ $plAccent }}-subtle {{ (int) $selectedPlaylistId === (int) $pl->id ? '' : 'd-none' }}"
        data-deck-id="playlist-{{ $pl->id }}"
        data-playlist-id="{{ $pl->id }}"
        data-usage-url="{{ route('panel.soundboard.playlists.usage', $pl) }}"
    >
        <div class="card-header bg-body-tertiary py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-0 fs-9 fw-bold text-1000">
                    <span class="fas fa-star text-{{ $plAccent }} me-2"></span>{{ $pl->name }}
                    <span class="badge badge-subtle-{{ $plAccent }} fs-11 ms-1">Playlist Saya</span>
                </h5>
                @if($pl->description)
                    <div class="fs-11 text-muted">{{ $pl->description }}</div>
                @endif
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge badge-subtle-secondary fs-11">{{ $pl->tracks->count() }} Lagu</span>
                <button type="button" class="btn btn-falcon-default btn-xs" data-bs-toggle="modal" data-bs-target="#modalEditPlaylist{{ $pl->id }}">
                    <span class="fas fa-edit me-1"></span>Edit
                </button>
                <form method="POST" action="{{ route('panel.soundboard.playlists.destroy', $pl) }}" class="d-inline" onsubmit="return confirm('Hapus playlist {{ addslashes($pl->name) }}?')">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="return_sport_id" value="{{ $selectedSportId }}">
                    <button type="submit" class="btn btn-outline-danger btn-xs" title="Hapus Playlist">
                        <span class="fas fa-trash"></span>
                    </button>
                </form>
            </div>
        </div>
        <div class="card-body">
            @if($pl->tracks->isEmpty())
                <div class="text-center py-4 text-muted">
                    <span class="fas fa-list-ul fs-5 d-block mb-2 text-400"></span>
                    <p class="fs-10 mb-1">Playlist ini masih kosong.</p>
                    <p class="fs-11 mb-0">Buka salah satu <strong>Deck Resmi</strong> di atas lalu klik ikon <strong>+</strong> pada lagu yang ingin dimasukkan ke playlist ini.</p>
                </div>
            @else
                <div class="row g-2 g-md-3">
                    @foreach($pl->tracks as $idx => $track)
                        @php
                            $padTitle = $track->pivot->custom_label ?: $track->title;
                            $hotkey = $track->pivot->custom_hotkey ?: ($defaultKeys[$idx] ?? '');
                            $audioUrl = \Illuminate\Support\Facades\Storage::url($track->audio_path);
                        @endphp
                        <div class="col-6 col-md-4 col-xl-3 pad-col" data-title="{{ mb_strtolower($padTitle) }}">
                            <div class="position-relative h-100">
                                <form method="POST" action="{{ route('panel.soundboard.playlists.tracks.detach', [$pl, $track]) }}" class="d-inline" onsubmit="return confirm('Keluarkan lagu ini dari playlist?')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="return_sport_id" value="{{ $selectedSportId }}">
                                    <button
                                        type="submit"
                                        class="btn btn-outline-danger dj-pad-action bg-body"
                                        title="Hapus dari playlist"
                                        onclick="event.stopPropagation();"
                                    >
                                        <span class="fas fa-times fs-11"></span>
                                    </button>
                                </form>

                                <button
                                    type="button"
                                    class="dj-pad card w-100 h-100 text-start border rounded-3 p-3 bg-body d-flex flex-column justify-content-between"
                                    style="border-top: 4px solid var(--falcon-{{ $plAccent }}, #2c7be5) !important;"
                                    data-track-id="pl-{{ $pl->id }}-{{ $track->id }}"
                                    data-playlist-id="{{ $pl->id }}"
                                    data-usage-url="{{ route('panel.soundboard.playlists.usage', $pl) }}"
                                    data-title="{{ $padTitle }}"
                                    data-url="{{ $audioUrl }}"
                                    data-hotkey="{{ strtoupper($hotkey) }}"
                                    aria-pressed="false"
                                >
                                    <div class="d-flex align-items-start justify-content-between gap-2 w-100 mb-2 pe-4">
                                        @if($hotkey !== '')
                                            <span class="dj-hotkey text-700">{{ strtoupper($hotkey) }}</span>
                                        @else
                                            <span class="badge badge-subtle-{{ $plAccent }} fs-11">#{{ $idx + 1 }}</span>
                                        @endif
                                        <span class="pad-icon text-{{ $plAccent }} fs-8">
                                            <span class="fas fa-play-circle"></span>
                                        </span>
                                    </div>

                                    <div class="w-100">
                                        <div class="fw-bold fs-10 text-1000 text-break lh-sm mb-1">{{ $padTitle }}</div>
                                        <div class="d-flex align-items-center justify-content-between fs-11 text-muted">
                                            <span class="pad-time">{{ $track->formattedDuration() }}</span>
                                            <span class="pad-state">Siap</span>
                                        </div>
                                    </div>

                                    <div class="dj-pad-progress bg-{{ $plAccent }}"></div>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endforeach

{{-- Official Soundboard Decks & Pads --}}
@forelse($categories as $deck)
    @php
        $accent = in_array($deck->accent_color, ['primary', 'success', 'warning', 'danger', 'info', 'dark'], true)
            ? $deck->accent_color
            : 'primary';
    @endphp
    <div
        class="card mb-3 deck-section {{ $selectedPlaylistId === null && (int) $selectedCategoryId === (int) $deck->id ? '' : 'd-none' }}"
        data-deck-id="deck-{{ $deck->id }}"
    >
        <div class="card-header bg-body-tertiary py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-0 fs-9 fw-bold text-1000">
                    <span class="fas fa-compact-disc text-{{ $accent }} me-2"></span>{{ $deck->name }}
                </h5>
                @if($deck->description)
                    <div class="fs-11 text-muted">{{ $deck->description }}</div>
                @endif
            </div>
            <span class="badge badge-subtle-{{ $accent }} fs-11">{{ $deck->activeTracks->count() }} Klip</span>
        </div>
        <div class="card-body">
            @if($deck->activeTracks->isEmpty())
                <div class="text-center py-4 text-muted fs-10">Belum ada klip audio aktif di deck ini.</div>
            @else
                <div class="row g-2 g-md-3">
                    @foreach($deck->activeTracks as $idx => $track)
                        @php
                            $hotkey = $track->hotkey ?: ($defaultKeys[$idx] ?? '');
                            $audioUrl = \Illuminate\Support\Facades\Storage::url($track->audio_path);
                        @endphp
                        <div class="col-6 col-md-4 col-xl-3 pad-col" data-title="{{ mb_strtolower($track->title) }}">
                            <div class="position-relative h-100">
                                <button
                                    type="button"
                                    class="btn btn-falcon-default dj-pad-action btn-add-to-playlist"
                                    title="Masukkan ke Playlist Saya"
                                    data-track-id="{{ $track->id }}"
                                    data-track-title="{{ $track->title }}"
                                >
                                    <span class="fas fa-plus fs-11 text-primary"></span>
                                </button>

                                <button
                                    type="button"
                                    class="dj-pad card w-100 h-100 text-start border rounded-3 p-3 bg-body d-flex flex-column justify-content-between"
                                    style="border-top: 4px solid var(--falcon-{{ $accent }}, #2c7be5) !important;"
                                    data-track-id="deck-{{ $track->id }}"
                                    data-deck-id="{{ $deck->id }}"
                                    data-title="{{ $track->title }}"
                                    data-url="{{ $audioUrl }}"
                                    data-hotkey="{{ strtoupper($hotkey) }}"
                                    aria-pressed="false"
                                >
                                    <div class="d-flex align-items-start justify-content-between gap-2 w-100 mb-2 pe-4">
                                        @if($hotkey !== '')
                                            <span class="dj-hotkey text-700">{{ strtoupper($hotkey) }}</span>
                                        @else
                                            <span class="badge badge-subtle-{{ $accent }} fs-11">#{{ $idx + 1 }}</span>
                                        @endif
                                        <span class="pad-icon text-{{ $accent }} fs-8">
                                            <span class="fas fa-play-circle"></span>
                                        </span>
                                    </div>

                                    <div class="w-100">
                                        <div class="fw-bold fs-10 text-1000 text-break lh-sm mb-1">{{ $track->title }}</div>
                                        <div class="d-flex align-items-center justify-content-between fs-11 text-muted">
                                            <span class="pad-time">{{ $track->formattedDuration() }}</span>
                                            <span class="pad-state">Siap</span>
                                        </div>
                                    </div>

                                    <div class="dj-pad-progress bg-{{ $accent }}"></div>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@empty
    @if($playlists->isEmpty())
    <div class="card">
        <div class="card-body text-center py-5">
            <span class="fas fa-music fs-4 text-400 d-block mb-2"></span>
            <h6 class="fw-bold text-800 mb-1">Belum ada paket musik untuk cabang olahraga ini</h6>
            <p class="fs-10 text-muted mb-3">Admin dapat menambahkan kategori &amp; mengunggah lagu pertandingan melalui menu Admin Soundboard.</p>
            @if(auth()->user()?->hasAnyRole(['superadmin', 'admin']) && \Illuminate\Support\Facades\Route::has('admin.soundboard.index'))
                <a href="{{ route('admin.soundboard.index') }}" class="btn btn-primary btn-sm">
                    <span class="fas fa-plus me-1"></span>Tambah Lagu di Admin
                </a>
            @endif
        </div>
    </div>
    @endif
@endforelse

{{-- Modal: Create Playlist --}}
<div class="modal fade" id="modalCreatePlaylist" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('panel.soundboard.playlists.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="sport_category_id" value="{{ $selectedSportId }}">
            <input type="hidden" name="return_sport_id" value="{{ $selectedSportId }}">
            <input type="hidden" name="initial_track_id" id="createPlaylistInitialTrackId" value="">
            <div class="modal-header">
                <h5 class="modal-title fs-9 fw-bold">Buat Playlist Pribadi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="createPlaylistInitialTrackBanner" class="alert alert-info py-2 px-3 fs-11 d-none mb-3">
                    Lagu <strong id="createPlaylistInitialTrackTitle"></strong> akan langsung dimasukkan ke playlist ini.
                </div>
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Nama Playlist <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" required maxlength="120" placeholder="Contoh: Final KBB 2026 / Hype Quarter 4">
                </div>
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Catatan / Deskripsi</label>
                    <textarea name="description" class="form-control form-control-sm" rows="2" maxlength="300" placeholder="Opsional: daftar lagu utama untuk meja panitia..."></textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label fs-10 fw-bold">Warna Pad</label>
                    <select name="accent_color" class="form-select form-select-sm">
                        @foreach($accentColors as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-falcon-default btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Playlist</button>
            </div>
        </form>
    </div>
</div>

{{-- Modals: Edit Playlist --}}
@foreach($playlists as $pl)
<div class="modal fade" id="modalEditPlaylist{{ $pl->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('panel.soundboard.playlists.update', $pl) }}" class="modal-content">
            @csrf
            @method('PUT')
            <input type="hidden" name="return_sport_id" value="{{ $selectedSportId }}">
            <div class="modal-header">
                <h5 class="modal-title fs-9 fw-bold">Edit Playlist: {{ $pl->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Nama Playlist <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" required maxlength="120" value="{{ $pl->name }}">
                </div>
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Catatan / Deskripsi</label>
                    <textarea name="description" class="form-control form-control-sm" rows="2" maxlength="300">{{ $pl->description }}</textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label fs-10 fw-bold">Warna Pad</label>
                    <select name="accent_color" class="form-select form-select-sm">
                        @foreach($accentColors as $key => $label)
                            <option value="{{ $key }}" {{ $pl->accent_color === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-falcon-default btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endforeach

{{-- Modal: Add Track to Playlist --}}
<div class="modal fade" id="modalAddToPlaylist" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="formAddToPlaylist" action="" class="modal-content">
            @csrf
            <input type="hidden" name="return_sport_id" value="{{ $selectedSportId }}">
            <input type="hidden" name="track_id" id="addToPlaylistTrackId" value="">
            <div class="modal-header">
                <h5 class="modal-title fs-9 fw-bold">Masukkan ke Playlist Saya</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-subtle-primary py-2 px-3 fs-10 mb-3">
                    <span class="fas fa-music me-1"></span><strong id="addToPlaylistTrackTitle">-</strong>
                </div>

                @if($playlists->isNotEmpty())
                    <div class="mb-3">
                        <label class="form-label fs-10 fw-bold">Pilih Playlist <span class="text-danger">*</span></label>
                        <select id="addToPlaylistSelect" class="form-select form-select-sm" required>
                            @foreach($playlists as $pl)
                                <option value="{{ route('panel.soundboard.playlists.tracks.attach', $pl) }}">{{ $pl->name }} ({{ $pl->tracks->count() }} lagu)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-8">
                            <label class="form-label fs-10 fw-bold">Label Khusus di Pad (Opsional)</label>
                            <input type="text" name="custom_label" id="addToPlaylistCustomLabel" class="form-control form-control-sm" maxlength="150" placeholder="Biarkan kosong untuk pakai judul asli">
                        </div>
                        <div class="col-4">
                            <label class="form-label fs-10 fw-bold">Hotkey</label>
                            <input type="text" name="custom_hotkey" class="form-control form-control-sm" maxlength="10" placeholder="Auto">
                        </div>
                    </div>
                @else
                    <p class="fs-10 text-muted mb-0">Anda belum memiliki playlist. Klik tombol di bawah untuk membuat playlist baru dan langsung memasukkan lagu ini.</p>
                @endif
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-link btn-sm p-0 fs-10 text-decoration-none" id="btnCreatePlaylistFromTrack">
                    <span class="fas fa-plus-circle me-1"></span>Buat Playlist Baru
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-falcon-default btn-sm" data-bs-dismiss="modal">Batal</button>
                    @if($playlists->isNotEmpty())
                        <button type="submit" class="btn btn-primary btn-sm">Tambahkan</button>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const players = new Map();
    const volumeInput = document.getElementById('masterVolume');
    const volumeValue = document.getElementById('volumeValue');
    const volumeIcon = document.getElementById('volumeIcon');
    const nowPlayingLabel = document.getElementById('nowPlayingLabel');
    const loopToggle = document.getElementById('toggleLoop');
    const stopAllBtn = document.getElementById('btnStopAll');
    const searchInput = document.getElementById('soundboardSearch');
    const allTabs = document.querySelectorAll('[data-deck-filter]');
    const deckSections = document.querySelectorAll('.deck-section');

    let currentVolume = (Number(volumeInput?.value || 90)) / 100;

    function getPlayMode() {
        const checked = document.querySelector('input[name="playMode"]:checked');
        return checked ? checked.value : 'exclusive';
    }

    function formatSeconds(sec) {
        if (!Number.isFinite(sec) || sec < 0) return '0:00';
        const s = Math.floor(sec);
        return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
    }

    function reportPlaylistUsage(entry) {
        if (!entry || !entry.usageUrl || !entry.startedAt) return;
        const elapsed = Math.round((Date.now() - entry.startedAt) / 1000);
        entry.startedAt = null;
        if (elapsed < 1) return;
        const clamped = Math.min(600, elapsed);
        fetch(entry.usageUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ seconds: clamped }),
            keepalive: true,
        }).catch(() => {});
    }

    function updateNowPlaying() {
        if (!nowPlayingLabel) return;
        const activeTitles = [];
        players.forEach((entry) => {
            if (!entry.audio.paused && !entry.audio.ended) {
                activeTitles.push(entry.title);
            }
        });
        if (activeTitles.length === 0) {
            nowPlayingLabel.textContent = 'Tidak ada audio aktif';
        } else if (activeTitles.length === 1) {
            nowPlayingLabel.textContent = activeTitles[0];
        } else {
            nowPlayingLabel.textContent = activeTitles.length + ' audio aktif: ' + activeTitles.join(' + ');
        }
    }

    function resetPadUI(pad, defaultDurationText) {
        pad.classList.remove('is-playing');
        pad.setAttribute('aria-pressed', 'false');
        const icon = pad.querySelector('.pad-icon');
        if (icon) icon.innerHTML = '<span class="fas fa-play-circle"></span>';
        const state = pad.querySelector('.pad-state');
        if (state) state.textContent = 'Siap';
        const bar = pad.querySelector('.dj-pad-progress');
        if (bar) bar.style.width = '0%';
        const timeEl = pad.querySelector('.pad-time');
        if (timeEl && defaultDurationText) timeEl.textContent = defaultDurationText;
    }

    function stopEntry(trackId) {
        const entry = players.get(trackId);
        if (!entry) return;
        reportPlaylistUsage(entry);
        entry.audio.pause();
        entry.audio.currentTime = 0;
        resetPadUI(entry.pad, entry.defaultDurationText);
    }

    function stopAll() {
        players.forEach((_, trackId) => stopEntry(trackId));
        updateNowPlaying();
    }

    function togglePad(pad) {
        const trackId = pad.dataset.trackId;
        const url = pad.dataset.url;
        const title = pad.dataset.title || 'Track';
        const usageUrl = pad.dataset.usageUrl || '';
        if (!trackId || !url) return;

        let entry = players.get(trackId);
        if (entry && !entry.audio.paused && !entry.audio.ended) {
            stopEntry(trackId);
            updateNowPlaying();
            return;
        }

        if (getPlayMode() === 'exclusive') {
            players.forEach((_, id) => {
                if (id !== trackId) stopEntry(id);
            });
        }

        if (!entry) {
            const audio = new Audio(url);
            audio.preload = 'auto';
            const timeEl = pad.querySelector('.pad-time');
            const defaultDurationText = timeEl ? timeEl.textContent : '—';
            entry = { audio, pad, title, defaultDurationText, usageUrl, startedAt: null };
            players.set(trackId, entry);

            audio.addEventListener('timeupdate', () => {
                const bar = pad.querySelector('.dj-pad-progress');
                if (bar && audio.duration > 0) {
                    const pct = Math.min(100, (audio.currentTime / audio.duration) * 100);
                    bar.style.width = pct.toFixed(1) + '%';
                }
                if (timeEl && audio.duration > 0) {
                    timeEl.textContent = formatSeconds(audio.currentTime) + ' / ' + formatSeconds(audio.duration);
                }
            });

            audio.addEventListener('ended', () => {
                reportPlaylistUsage(entry);
                if (!audio.loop) {
                    resetPadUI(pad, defaultDurationText);
                    updateNowPlaying();
                } else {
                    entry.startedAt = Date.now();
                }
            });

            audio.addEventListener('error', () => {
                entry.startedAt = null;
                resetPadUI(pad, defaultDurationText);
                const state = pad.querySelector('.pad-state');
                if (state) state.textContent = 'Gagal muat';
                updateNowPlaying();
            });
        }

        entry.audio.volume = currentVolume;
        entry.audio.loop = Boolean(loopToggle?.checked);
        entry.audio.currentTime = 0;

        pad.classList.add('is-playing');
        pad.setAttribute('aria-pressed', 'true');
        const icon = pad.querySelector('.pad-icon');
        if (icon) icon.innerHTML = '<span class="fas fa-stop-circle"></span>';
        const state = pad.querySelector('.pad-state');
        if (state) state.textContent = 'Diputar...';

        entry.audio.play().then(() => {
            entry.startedAt = Date.now();
            updateNowPlaying();
        }).catch(() => {
            entry.startedAt = null;
            resetPadUI(pad, entry.defaultDurationText);
            updateNowPlaying();
        });
    }

    // Add-to-playlist modal wiring
    const addToPlaylistModalEl = document.getElementById('modalAddToPlaylist');
    const createPlaylistModalEl = document.getElementById('modalCreatePlaylist');
    const addToPlaylistForm = document.getElementById('formAddToPlaylist');
    const addToPlaylistSelect = document.getElementById('addToPlaylistSelect');
    const addToPlaylistTrackId = document.getElementById('addToPlaylistTrackId');
    const addToPlaylistTrackTitle = document.getElementById('addToPlaylistTrackTitle');
    const addToPlaylistCustomLabel = document.getElementById('addToPlaylistCustomLabel');
    const btnCreatePlaylistFromTrack = document.getElementById('btnCreatePlaylistFromTrack');
    const createInitialTrackId = document.getElementById('createPlaylistInitialTrackId');
    const createInitialTrackBanner = document.getElementById('createPlaylistInitialTrackBanner');
    const createInitialTrackTitle = document.getElementById('createPlaylistInitialTrackTitle');

    let pendingTrackId = '';
    let pendingTrackTitle = '';

    function syncAttachFormAction() {
        if (addToPlaylistForm && addToPlaylistSelect && addToPlaylistSelect.value) {
            addToPlaylistForm.action = addToPlaylistSelect.value;
        }
    }
    if (addToPlaylistSelect) {
        addToPlaylistSelect.addEventListener('change', syncAttachFormAction);
        syncAttachFormAction();
    }

    if (btnCreatePlaylistFromTrack) {
        btnCreatePlaylistFromTrack.addEventListener('click', () => {
            if (addToPlaylistModalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(addToPlaylistModalEl).hide();
            }
            if (createInitialTrackId) createInitialTrackId.value = pendingTrackId;
            if (createInitialTrackTitle) createInitialTrackTitle.textContent = pendingTrackTitle;
            if (createInitialTrackBanner) createInitialTrackBanner.classList.toggle('d-none', !pendingTrackId);
            if (createPlaylistModalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(createPlaylistModalEl).show();
            }
        });
    }

    if (createPlaylistModalEl) {
        createPlaylistModalEl.addEventListener('hidden.bs.modal', () => {
            if (createInitialTrackId) createInitialTrackId.value = '';
            if (createInitialTrackBanner) createInitialTrackBanner.classList.add('d-none');
        });
    }

    document.addEventListener('click', (e) => {
        const addBtn = e.target.closest('.btn-add-to-playlist');
        if (addBtn) {
            e.preventDefault();
            e.stopPropagation();
            pendingTrackId = addBtn.dataset.trackId || '';
            pendingTrackTitle = addBtn.dataset.trackTitle || '';

            if (!addToPlaylistSelect) {
                if (createInitialTrackId) createInitialTrackId.value = pendingTrackId;
                if (createInitialTrackTitle) createInitialTrackTitle.textContent = pendingTrackTitle;
                if (createInitialTrackBanner) createInitialTrackBanner.classList.toggle('d-none', !pendingTrackId);
                if (createPlaylistModalEl && window.bootstrap) {
                    bootstrap.Modal.getOrCreateInstance(createPlaylistModalEl).show();
                }
                return;
            }

            if (addToPlaylistTrackId) addToPlaylistTrackId.value = pendingTrackId;
            if (addToPlaylistTrackTitle) addToPlaylistTrackTitle.textContent = pendingTrackTitle;
            if (addToPlaylistCustomLabel) addToPlaylistCustomLabel.value = '';
            syncAttachFormAction();

            if (addToPlaylistModalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(addToPlaylistModalEl).show();
            }
            return;
        }

        const pad = e.target.closest('.dj-pad');
        if (pad) {
            togglePad(pad);
        }
    });

    if (stopAllBtn) {
        stopAllBtn.addEventListener('click', stopAll);
    }

    if (volumeInput) {
        volumeInput.addEventListener('input', () => {
            const pct = Number(volumeInput.value);
            currentVolume = pct / 100;
            if (volumeValue) volumeValue.textContent = pct + '%';
            if (volumeIcon) {
                volumeIcon.className = pct === 0
                    ? 'fas fa-volume-mute text-danger fs-10'
                    : (pct < 50 ? 'fas fa-volume-down text-600 fs-10' : 'fas fa-volume-up text-600 fs-10');
            }
            players.forEach((entry) => {
                entry.audio.volume = currentVolume;
            });
        });
    }

    if (loopToggle) {
        loopToggle.addEventListener('change', () => {
            const shouldLoop = loopToggle.checked;
            players.forEach((entry) => {
                entry.audio.loop = shouldLoop;
            });
        });
    }

    // Tab switching across both Personal Playlists and Official Decks
    allTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const filter = tab.dataset.deckFilter;
            allTabs.forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');

            deckSections.forEach((sec) => {
                if (filter === 'all') {
                    sec.classList.toggle('d-none', !sec.dataset.deckId.startsWith('deck-'));
                } else {
                    sec.classList.toggle('d-none', sec.dataset.deckId !== filter);
                }
            });
        });
    });

    // Live search across visible pads
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.trim().toLowerCase();
            if (q !== '') {
                deckSections.forEach((sec) => sec.classList.remove('d-none'));
                allTabs.forEach((t) => t.classList.toggle('active', t.dataset.deckFilter === 'all'));
            }
            document.querySelectorAll('.pad-col').forEach((col) => {
                const title = col.dataset.title || '';
                col.classList.toggle('d-none', q !== '' && !title.includes(q));
            });
        });
    }

    // Report usage on page unload if any playlist track is still playing
    window.addEventListener('beforeunload', () => {
        players.forEach((entry) => {
            if (!entry.audio.paused && !entry.audio.ended) {
                reportPlaylistUsage(entry);
            }
        });
    });

    // Keyboard shortcuts: Esc = Stop All, hotkeys trigger visible pad
    document.addEventListener('keydown', (e) => {
        const tag = (e.target?.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.ctrlKey || e.metaKey || e.altKey) {
            return;
        }
        if (e.key === 'Escape') {
            e.preventDefault();
            stopAll();
            return;
        }
        const key = e.key.toUpperCase();
        if (key.length !== 1) return;

        const visibleSection = document.querySelector('.deck-section:not(.d-none)');
        if (!visibleSection) return;

        const pad = visibleSection.querySelector('.dj-pad[data-hotkey="' + CSS.escape(key) + '"]');
        if (pad) {
            e.preventDefault();
            togglePad(pad);
        }
    });
})();
</script>
@endpush
