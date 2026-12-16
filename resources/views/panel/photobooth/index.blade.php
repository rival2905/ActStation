@extends('layouts.panel')

@section('title', 'Photobooth — ActStation')

@section('content')
<div class="card mb-3 border-primary-subtle">
    <div class="card-body py-3">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-start gap-2">
                <span class="avatar avatar-l bg-subtle-primary rounded d-flex align-items-center justify-content-center flex-shrink-0">
                    <span class="fas fa-camera text-primary fs-9"></span>
                </span>
                <div>
                    <h1 class="fs-7 mb-1">ActStation Studio</h1>
                    <p class="text-muted fs-10 mb-0">Buat photobooth untuk komunitas atau event Anda. Pengunjung dapat membukanya tanpa login. Foto pengunjung tetap di perangkat mereka.</p>
                </div>
            </div>
            <div class="flex-shrink-0">
                <a class="btn btn-primary d-inline-flex align-items-center" style="min-height:44px" href="{{ route('panel.photobooth.demo') }}">
                    <span class="fas fa-camera me-2" aria-hidden="true"></span>Coba tanpa event
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-body-tertiary py-2 px-3 d-flex justify-content-between align-items-center">
        <h2 class="fs-9 mb-0">Event Publik Saya</h2>
        <span class="badge badge-subtle-secondary fs-11">{{ $events->total() }} Event</span>
    </div>
    <div class="card-body">
        <p class="fs-10 text-muted mb-3">Tombol <strong>Buat Foto Kenangan</strong> muncul selama booth aktif sesuai jadwal. Gunakan alamat HTTPS yang bisa dibuka pengunjung untuk QR di venue.</p>
        @unless ($configurable)
            <p class="alert alert-info fs-10">Pengaturan desain dan jadwal tersedia setelah pembaruan basis data Studio. Demo, aktivasi dan QR tetap tersedia.</p>
        @endunless
        <p class="visually-hidden" role="status" id="photobooth-tools-status"></p>
        @forelse($events as $event)
            <article class="border rounded p-3 bg-body-tertiary mb-3">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                    <div>
                        <h3 class="fs-9 fw-bold text-break mb-1">{{ $event->title }}</h3>
                        <span class="badge {{ $event->photoboothIsOpen() ? 'badge-subtle-success' : 'badge-subtle-secondary' }}">{{ $event->photoboothIsOpen() ? 'Aktif' : ($event->photobooth_enabled ? 'Di luar jadwal' : 'Nonaktif') }}</span>
                        @if($event->photobooth_studio['count_views'] ?? false)
                            <span class="ms-2 fs-10 text-muted">{{ number_format($event->photobooth_opens, 0, ',', '.') }} kali dibuka</span>
                        @endif
                    </div>
                    <form method="POST" action="{{ route($event->photobooth_enabled ? 'panel.photobooth.disable' : 'panel.photobooth.enable', $event->id) }}">
                        @csrf
                        @method($event->photobooth_enabled ? 'DELETE' : 'PUT')
                        <button class="btn {{ $event->photobooth_enabled ? 'btn-outline-danger' : 'btn-primary' }} btn-sm" style="min-height:40px" type="submit">{{ $event->photobooth_enabled ? 'Nonaktifkan' : 'Aktifkan' }}<span class="visually-hidden"> Photobooth {{ $event->title }}</span></button>
                    </form>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    @if($configurable)
                        <a class="btn btn-sm btn-falcon-default py-2" href="{{ route('panel.photobooth.settings', $event->id) }}"><span class="fas fa-palette me-1"></span>Desain &amp; jadwal</a>
                    @endif
                    <a class="btn btn-sm btn-link py-2" href="{{ route('panel.photobooth.preview', $event->id) }}">Pratinjau Studio</a>
                </div>
                @if($event->photobooth_enabled)
                    <div class="mt-3 pt-3 border-top">
                        <label class="form-label fs-10 fw-semi-bold" for="photobooth-url-{{ $event->id }}">Link publik<span class="visually-hidden"> {{ $event->title }}</span></label>
                        <input id="photobooth-url-{{ $event->id }}" class="form-control form-control-sm bg-body mb-2" style="min-height:40px" readonly value="{{ route('events.photobooth', $event->slug) }}">
                        <div class="d-flex flex-wrap gap-2">
                            @if($event->photoboothIsOpen())
                                <a class="btn btn-outline-primary btn-sm d-inline-flex align-items-center" style="min-height:38px" href="{{ route('events.photobooth', $event->slug) }}">
                                    <span class="fas fa-external-link-alt me-1"></span>Buka Booth
                                </a>
                            @endif
                            <button class="btn btn-outline-secondary btn-sm" style="min-height:38px" type="button" data-photobooth-copy="photobooth-url-{{ $event->id }}">
                                <span class="fas fa-copy me-1"></span>Salin Link
                            </button>
                            <button class="btn btn-outline-secondary btn-sm" style="min-height:38px" type="button" data-photobooth-qr="photobooth-url-{{ $event->id }}">
                                <span class="fas fa-qrcode me-1"></span>Unduh QR
                            </button>
                        </div>
                    </div>
                @endif
            </article>
        @empty
            <div class="text-center py-4 text-600">
                <span class="fas fa-camera-retro fs-6 d-block mb-2 text-400"></span>
                <p class="mb-2 fs-10">Belum ada event publik milik Anda. Demo tetap bisa dicoba.</p>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('panel.photobooth.demo') }}">
                    <span class="fas fa-camera me-1"></span>Buka Photobooth Sekarang
                </a>
            </div>
        @endforelse
        @if($events->hasPages())
            <div class="mt-3">{{ $events->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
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
@else
    <script>
    document.addEventListener('click', async function (event) {
        var button = event.target.closest('button[data-photobooth-copy]');
        if (!button) return;
        var input = document.getElementById(button.dataset.photoboothCopy);
        var status = document.getElementById('photobooth-tools-status');
        if (!input) return;
        try {
            await navigator.clipboard.writeText(input.value);
            button.textContent = 'Link disalin';
            if (status) status.textContent = 'Link disalin';
        } catch (e) {
            input.select();
            button.textContent = 'Salin manual';
            if (status) status.textContent = 'Salin manual';
        }
    });
    </script>
@endif
@endpush
