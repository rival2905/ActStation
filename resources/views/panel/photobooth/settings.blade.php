@extends('layouts.panel')

@section('title', 'Desain Studio — ActStation')

@section('content')
@php
    $options = $event->photobooth_studio ?? [];
    $allowed = old('templates', $design['templates']);
@endphp
<a href="{{ route('panel.photobooth.index') }}" class="fs-10"><span class="fas fa-arrow-left me-1"></span>Semua photobooth</a>
<h1 class="fs-6 mt-2 mb-1 text-break">{{ $event->title }}</h1>
<p class="fs-10 text-body-secondary">Atur desain dan jadwal ActStation Studio. {{ $event->photobooth_enabled ? 'Perubahan yang disimpan langsung berlaku di booth aktif.' : 'Booth belum aktif. Periksa hasilnya sebelum mengaktifkan booth dari daftar event.' }}</p>
@if ($errors->any())
    <div role="alert" class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
@endif
<form method="POST" action="{{ route('panel.photobooth.update', $event->id) }}" enctype="multipart/form-data" class="row g-3" id="studio-settings">
    @csrf
    @method('PUT')
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-body">
            <h2 class="fs-8 mb-3">Bingkai event</h2>
            <div class="row g-3">
                <div class="col-sm-8">
                    <label for="template" class="form-label">Bingkai pembuka</label>
                    <select class="form-select" name="template" id="template" required>
                        @foreach ($catalog as $id => $name)
                            <option value="{{ $id }}" @selected(old('template', $design['template']) === $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-4">
                    <label for="color" class="form-label">Warna tema</label>
                    <input type="color" id="color" name="color" class="form-control form-control-color w-100" value="{{ old('color', $design['color'] ?? '#d8ff42') }}">
                </div>
                <div class="col-sm-8">
                    <label for="caption" class="form-label">Pesan awal</label>
                    <input class="form-control" id="caption" name="caption" maxlength="50" value="{{ old('caption', $design['caption']) }}">
                </div>
                <div class="col-sm-4">
                    <label for="hashtag" class="form-label">Tagar</label>
                    <input class="form-control" id="hashtag" name="hashtag" maxlength="60" placeholder="#HariKita" value="{{ old('hashtag', $design['hashtag']) }}">
                </div>
            </div>
            <details class="mt-3" @if($errors->has('templates*')) open @endif>
                <summary class="fw-semi-bold fs-10 py-2">Koleksi eksklusif <span id="studio-selection" class="text-muted ms-1"></span></summary>
                <p class="fs-10 mb-2">Centang bingkai yang boleh dipilih pengunjung, termasuk bingkai pembuka. Kosongkan untuk menyediakan semua bingkai.</p>
                <input type="search" class="form-control form-control-sm mb-2" id="studio-search" aria-label="Cari bingkai" placeholder="Cari nama bingkai">
                <div class="row g-0 overflow-auto" style="max-height:16rem">
                    @foreach ($catalog as $id => $name)
                        <label class="col-md-6 fs-10 mb-0 py-2" data-studio-option>
                            <input class="form-check-input me-1" name="templates[]" value="{{ $id }}" type="checkbox" @checked(is_array($allowed) && in_array($id, $allowed, true))>
                            {{ $name }}
                        </label>
                    @endforeach
                </div>
            </details>
        </div></div>
        <div class="card mb-3"><div class="card-body">
            <h2 class="fs-8 mb-2">Identitas visual</h2>
            <p class="fs-10 text-muted">Gunakan aset yang Anda berhak publikasikan. Gambar tersedia melalui URL publik setelah disimpan. JPG, PNG atau WebP hingga 2 MB dan 2.560 piksel per sisi.</p>
            @foreach (['logo' => 'Logo event', 'sponsor' => 'Logo sponsor', 'background' => 'Latar event'] as $field => $name)
                <div class="mb-3">
                    <label class="form-label" for="{{ $field }}">{{ $name }}</label>
                    <input class="form-control" type="file" id="{{ $field }}" name="{{ $field }}" accept="image/png,image/jpeg,image/webp">
                    @if($design[$field])
                        <img class="me-2 mt-2 rounded object-fit-contain" src="{{ $design[$field] }}" width="72" height="56" alt="{{ $name }}">
                        <label class="fs-10"><input type="checkbox" class="form-check-input me-1" name="remove_{{ $field }}" value="1">Hapus {{ strtolower($name) }}</label>
                    @endif
                </div>
            @endforeach
            <label class="form-label" for="placement">Posisi sponsor</label>
            <select class="form-select" id="placement" name="placement">
                @foreach (['top-left'=>'Kiri atas','top-right'=>'Kanan atas','bottom-left'=>'Kiri bawah','bottom-right'=>'Kanan bawah'] as $key => $label)
                    <option value="{{ $key }}" @selected(old('placement', $design['placement']) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div></div>
        <div class="card"><div class="card-body">
            <h2 class="fs-8 mb-2">Jam buka booth</h2>
            <p class="fs-10 text-muted">Kosongkan kedua waktu agar booth tersedia selama diaktifkan.</p>
            <div class="row g-3">
                @foreach (['start'=>'Mulai (WIB)', 'end'=>'Selesai (WIB)'] as $key => $label)
                    <div class="col-sm-6">
                        <label for="{{ $key }}" class="form-label">{{ $label }}</label>
                        <input type="datetime-local" class="form-control" id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $options[$key] ?? '') }}">
                    </div>
                @endforeach
            </div>
            <label class="fs-10 mt-3">
                <input type="checkbox" class="form-check-input me-1" name="count_views" value="1" @checked(old('count_views', $options['count_views'] ?? false))>
                Hitung pembukaan halaman publik, termasuk muat ulang. Hanya total yang disimpan, tanpa identitas pengunjung atau foto.
            </label>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card position-sticky" style="top:5rem"><div class="card-body">
            <h2 class="fs-9">Contoh bingkai pembuka</h2>
            <canvas id="studio-sample" class="bg-dark rounded w-100 object-fit-contain" style="height:clamp(12rem,38vh,25rem)" aria-label="Contoh bingkai"></canvas>
            <p class="fs-10 mt-2 text-muted">Simpan untuk melihat semua logo dan pengaturan di Studio. Semua kartu dibuat untuk hiburan.</p>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">Simpan desain &amp; jadwal</button>
                <a class="btn btn-falcon-default" target="_blank" rel="noopener" href="{{ route('panel.photobooth.preview', $event->id) }}">Pratinjau desain tersimpan</a>
            </div>
        </div></div>
    </div>
</form>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/event-photobooth-frames.js') }}?v={{ filemtime(public_path('assets/js/event-photobooth-frames.js')) }}"></script>
@php
    $photoboothToolsEntry = 'resources/js/photobooth-tools.js';
    $hasPhotoboothToolsVite = file_exists(public_path('hot'));
    if (! $hasPhotoboothToolsVite && file_exists(public_path('build/manifest.json'))) {
        $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true) ?: [];
        $hasPhotoboothToolsVite = isset($manifest[$photoboothToolsEntry]);
    }
@endphp
@if($hasPhotoboothToolsVite)
    @vite('resources/js/photobooth-tools.js')
@endif
@endpush
