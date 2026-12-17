@extends('layouts.app')

@section('title', 'Soundboard & Musik Pertandingan — Admin')

@section('content')
<div class="row gy-3 mb-3">
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4 class="mb-1 text-900 fw-bold">Soundboard &amp; Musik Pertandingan</h4>
            <p class="text-600 fs-10 mb-0">Kelola kategori deck per cabang olahraga dan unggah lagu/efek pertandingan untuk digunakan di panel Alat Soundboard.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if(\Illuminate\Support\Facades\Route::has('panel.soundboard.index'))
                <a href="{{ route('panel.soundboard.index') }}" class="btn btn-falcon-default btn-sm" target="_blank" rel="noopener">
                    <span class="fas fa-external-link-alt me-1"></span>Buka Player Panel
                </a>
            @endif
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddCategory">
                <span class="fas fa-folder-plus me-1"></span>Tambah Kategori / Deck
            </button>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddTrack" {{ $allCategories->isEmpty() ? 'disabled' : '' }}>
                <span class="fas fa-upload me-1"></span>Upload Lagu
            </button>
        </div>
    </div>
</div>

<x-flash-alert />

{{-- Filter Bar --}}
<div class="card mb-3">
    <div class="card-body py-2 px-3">
        <form method="GET" action="{{ route('admin.soundboard.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label fs-11 fw-bold mb-1" for="filter_sport">Cabang Olahraga</label>
                <select name="sport_category_id" id="filter_sport" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Cabor</option>
                    @foreach($sportCategories as $sport)
                        <option value="{{ $sport->id }}" {{ (int) $selectedSportId === (int) $sport->id ? 'selected' : '' }}>{{ $sport->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fs-11 fw-bold mb-1" for="filter_category">Kategori / Deck</label>
                <select name="category_id" id="filter_category" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach($allCategories as $cat)
                        <option value="{{ $cat->id }}" {{ (int) $selectedCategoryId === (int) $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }} ({{ $sportMap->get($cat->sport_category_id)?->name ?? 'Umum' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fs-11 fw-bold mb-1" for="filter_search">Cari Lagu</label>
                <input type="search" name="search" id="filter_search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Judul lagu...">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('admin.soundboard.index') }}" class="btn btn-falcon-default btn-sm" title="Reset">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Section 1: Categories / Decks --}}
<div class="card mb-3">
    <div class="card-header bg-body-tertiary py-2 px-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">Kategori / Deck Soundboard ({{ $categories->count() }})</h6>
        <a href="{{ route('admin.sport-categories.index') }}" class="fs-11">Kelola Master Cabor &rarr;</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 fs-10">
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Urutan</th>
                        <th>Nama Kategori / Deck</th>
                        <th>Cabang Olahraga</th>
                        <th>Jumlah Lagu</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td class="ps-3 text-muted">{{ $category->sort_order }}</td>
                            <td>
                                <span class="badge bg-{{ $category->accent_color }} me-1">&nbsp;</span>
                                <span class="fw-bold text-900">{{ $category->name }}</span>
                                @if($category->description)
                                    <div class="fs-11 text-muted">{{ $category->description }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-subtle-info">{{ $sportMap->get($category->sport_category_id)?->name ?? 'Belum diatur' }}</span>
                            </td>
                            <td>
                                <a href="{{ route('admin.soundboard.index', ['category_id' => $category->id]) }}" class="fw-semi-bold">
                                    {{ $category->tracks_count }} lagu
                                </a>
                            </td>
                            <td>
                                @if($category->is_active)
                                    <span class="badge badge-subtle-success">Aktif</span>
                                @else
                                    <span class="badge badge-subtle-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <button
                                    type="button"
                                    class="btn btn-falcon-default btn-xs"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditCategory{{ $category->id }}"
                                >
                                    <span class="fas fa-edit me-1"></span>Edit
                                </button>
                                <form method="POST" action="{{ route('admin.soundboard.categories.destroy', $category) }}" class="d-inline" onsubmit="return confirm('Hapus kategori {{ addslashes($category->name) }} beserta seluruh lagunya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-xs">
                                        <span class="fas fa-trash"></span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Belum ada kategori soundboard.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Section 2: Tracks --}}
<div class="card">
    <div class="card-header bg-body-tertiary py-2 px-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">Daftar Lagu &amp; Klip Audio ({{ $tracks->total() }})</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 fs-10">
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3">Urutan</th>
                        <th>Judul Lagu</th>
                        <th>Kategori / Cabor</th>
                        <th>Hotkey</th>
                        <th>Durasi</th>
                        <th>Pratinjau</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tracks as $track)
                        <tr>
                            <td class="ps-3 text-muted">{{ $track->sort_order }}</td>
                            <td class="fw-semi-bold text-900">{{ $track->title }}</td>
                            <td>
                                <div>{{ $track->category?->name ?? '—' }}</div>
                                <div class="fs-11 text-muted">{{ $sportMap->get($track->category?->sport_category_id)?->name ?? 'Umum' }}</div>
                            </td>
                            <td>
                                @if($track->hotkey)
                                    <kbd>{{ $track->hotkey }}</kbd>
                                @else
                                    <span class="text-muted">Auto</span>
                                @endif
                            </td>
                            <td class="text-muted">{{ $track->formattedDuration() }}</td>
                            <td style="min-width: 210px;">
                                <audio controls preload="none" style="height: 30px; width: 200px;">
                                    <source src="{{ \Illuminate\Support\Facades\Storage::url($track->audio_path) }}">
                                </audio>
                            </td>
                            <td>
                                @if($track->is_active)
                                    <span class="badge badge-subtle-success">Aktif</span>
                                @else
                                    <span class="badge badge-subtle-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <button
                                    type="button"
                                    class="btn btn-falcon-default btn-xs"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditTrack{{ $track->id }}"
                                >
                                    <span class="fas fa-edit me-1"></span>Edit
                                </button>
                                <form method="POST" action="{{ route('admin.soundboard.tracks.destroy', $track) }}" class="d-inline" onsubmit="return confirm('Hapus lagu {{ addslashes($track->title) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-xs">
                                        <span class="fas fa-trash"></span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Belum ada lagu soundboard.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($tracks->hasPages())
        <div class="card-footer py-2">
            {{ $tracks->links() }}
        </div>
    @endif
</div>

{{-- Modal: Add Category --}}
<div class="modal fade" id="modalAddCategory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.soundboard.categories.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fs-9 fw-bold">Tambah Kategori / Deck Soundboard</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Cabang Olahraga <span class="text-danger">*</span></label>
                    <select name="sport_category_id" class="form-select form-select-sm" required>
                        @foreach($sportCategories as $sport)
                            <option value="{{ $sport->id }}" {{ (int) $selectedSportId === (int) $sport->id ? 'selected' : '' }}>{{ $sport->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Nama Kategori / Deck <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" required maxlength="120" placeholder="Contoh: DJ DBL 15 / Efek Futsal">
                </div>
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Deskripsi</label>
                    <textarea name="description" class="form-control form-control-sm" rows="2" maxlength="500"></textarea>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fs-10 fw-bold">Warna Aksen</label>
                        <select name="accent_color" class="form-select form-select-sm">
                            @foreach($accentColors as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fs-10 fw-bold">Urutan</label>
                        <input type="number" name="sort_order" class="form-control form-control-sm" min="0" value="0">
                    </div>
                </div>
                <div class="form-check form-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addCatActive" checked>
                    <label class="form-check-label fs-10" for="addCatActive">Aktifkan kategori ini di Panel</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-falcon-default btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

{{-- Modals: Edit Category --}}
@foreach($categories as $category)
<div class="modal fade" id="modalEditCategory{{ $category->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.soundboard.categories.update', $category) }}" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fs-9 fw-bold">Edit Kategori: {{ $category->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Cabang Olahraga <span class="text-danger">*</span></label>
                    <select name="sport_category_id" class="form-select form-select-sm" required>
                        @foreach($sportCategories as $sport)
                            <option value="{{ $sport->id }}" {{ (int) $category->sport_category_id === (int) $sport->id ? 'selected' : '' }}>{{ $sport->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Nama Kategori / Deck <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" required maxlength="120" value="{{ $category->name }}">
                </div>
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Deskripsi</label>
                    <textarea name="description" class="form-control form-control-sm" rows="2" maxlength="500">{{ $category->description }}</textarea>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fs-10 fw-bold">Warna Aksen</label>
                        <select name="accent_color" class="form-select form-select-sm">
                            @foreach($accentColors as $key => $label)
                                <option value="{{ $key }}" {{ $category->accent_color === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fs-10 fw-bold">Urutan</label>
                        <input type="number" name="sort_order" class="form-control form-control-sm" min="0" value="{{ $category->sort_order }}">
                    </div>
                </div>
                <div class="form-check form-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editCatActive{{ $category->id }}" {{ $category->is_active ? 'checked' : '' }}>
                    <label class="form-check-label fs-10" for="editCatActive{{ $category->id }}">Aktifkan kategori ini di Panel</label>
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

{{-- Modal: Add Track --}}
<div class="modal fade" id="modalAddTrack" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.soundboard.tracks.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fs-9 fw-bold">Upload Lagu / Klip Soundboard</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Kategori / Deck <span class="text-danger">*</span></label>
                    <select name="soundboard_category_id" class="form-select form-select-sm" required>
                        @foreach($allCategories as $cat)
                            <option value="{{ $cat->id }}" {{ (int) $selectedCategoryId === (int) $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }} ({{ $sportMap->get($cat->sport_category_id)?->name ?? 'Umum' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Judul Lagu / Efek <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="addTrackTitle" class="form-control form-control-sm" required maxlength="150" placeholder="Contoh: Defense Chant / Airhorn / Timeout Hype">
                </div>
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">File Audio (MP3/WAV/OGG/M4A) <span class="text-danger">*</span></label>
                    <input type="file" name="audio_file" id="addTrackFile" class="form-control form-control-sm" accept=".mp3,.wav,.ogg,.m4a,.aac,audio/*" required onchange="detectAudioDuration(this, 'addTrackDuration', 'addTrackTitle')">
                    <div class="form-text fs-11">Maksimal 15 MB. Durasi otomatis terdeteksi saat file dipilih.</div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <label class="form-label fs-10 fw-bold">Hotkey</label>
                        <input type="text" name="hotkey" class="form-control form-control-sm" maxlength="10" placeholder="Auto (1-9)">
                    </div>
                    <div class="col-4">
                        <label class="form-label fs-10 fw-bold">Durasi (detik)</label>
                        <input type="number" name="duration_seconds" id="addTrackDuration" class="form-control form-control-sm" min="1" max="3600">
                    </div>
                    <div class="col-4">
                        <label class="form-label fs-10 fw-bold">Urutan</label>
                        <input type="number" name="sort_order" class="form-control form-control-sm" min="0" value="0">
                    </div>
                </div>
                <div class="form-check form-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addTrackActive" checked>
                    <label class="form-check-label fs-10" for="addTrackActive">Tampilkan di Soundboard Panel</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-falcon-default btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Upload Lagu</button>
            </div>
        </form>
    </div>
</div>

{{-- Modals: Edit Track --}}
@foreach($tracks as $track)
<div class="modal fade" id="modalEditTrack{{ $track->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.soundboard.tracks.update', $track) }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fs-9 fw-bold">Edit Lagu: {{ $track->title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Kategori / Deck <span class="text-danger">*</span></label>
                    <select name="soundboard_category_id" class="form-select form-select-sm" required>
                        @foreach($allCategories as $cat)
                            <option value="{{ $cat->id }}" {{ (int) $track->soundboard_category_id === (int) $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }} ({{ $sportMap->get($cat->sport_category_id)?->name ?? 'Umum' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Judul Lagu / Efek <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control form-control-sm" required maxlength="150" value="{{ $track->title }}">
                </div>
                <div class="mb-3">
                    <label class="form-label fs-10 fw-bold">Ganti File Audio (Opsional)</label>
                    <input type="file" name="audio_file" class="form-control form-control-sm" accept=".mp3,.wav,.ogg,.m4a,.aac,audio/*" onchange="detectAudioDuration(this, 'editTrackDuration{{ $track->id }}')">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <label class="form-label fs-10 fw-bold">Hotkey</label>
                        <input type="text" name="hotkey" class="form-control form-control-sm" maxlength="10" value="{{ $track->hotkey }}">
                    </div>
                    <div class="col-4">
                        <label class="form-label fs-10 fw-bold">Durasi (detik)</label>
                        <input type="number" name="duration_seconds" id="editTrackDuration{{ $track->id }}" class="form-control form-control-sm" min="1" max="3600" value="{{ $track->duration_seconds }}">
                    </div>
                    <div class="col-4">
                        <label class="form-label fs-10 fw-bold">Urutan</label>
                        <input type="number" name="sort_order" class="form-control form-control-sm" min="0" value="{{ $track->sort_order }}">
                    </div>
                </div>
                <div class="form-check form-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editTrackActive{{ $track->id }}" {{ $track->is_active ? 'checked' : '' }}>
                    <label class="form-check-label fs-10" for="editTrackActive{{ $track->id }}">Tampilkan di Soundboard Panel</label>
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
@endsection

@push('scripts')
<script>
function detectAudioDuration(input, durationInputId, titleInputId) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    if (titleInputId) {
        const titleEl = document.getElementById(titleInputId);
        if (titleEl && !titleEl.value.trim()) {
            titleEl.value = file.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ');
        }
    }
    const url = URL.createObjectURL(file);
    const audio = new Audio(url);
    audio.addEventListener('loadedmetadata', function () {
        const durEl = document.getElementById(durationInputId);
        if (durEl && Number.isFinite(audio.duration) && audio.duration > 0) {
            durEl.value = Math.max(1, Math.round(audio.duration));
        }
        URL.revokeObjectURL(url);
    });
}
</script>
@endpush
