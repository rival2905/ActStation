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
                    <h1 class="fs-7 mb-1">Photobooth</h1>
                    <p class="text-muted fs-10 mb-0">Buat foto kenangan dengan frame olahraga untuk komunitas atau event Anda. Penonton bisa membukanya tanpa login; foto diproses langsung di perangkat dan tidak dikirim ke server.</p>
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
        <p class="fs-10 text-muted mb-3">Setelah aktif, tombol <strong>Buat Foto Kenangan</strong> muncul di halaman publik event. Untuk QR di venue, gunakan alamat HTTPS yang bisa dibuka pengunjung, bukan localhost.</p>
        <p class="visually-hidden" role="status" id="photobooth-tools-status"></p>
        @forelse($events as $event)
            <article class="border rounded p-3 bg-body-tertiary mb-3">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                    <div>
                        <h3 class="fs-9 fw-bold text-break mb-1">{{ $event->title }}</h3>
                        <span class="badge {{ $event->photobooth_enabled ? 'badge-subtle-success' : 'badge-subtle-secondary' }}">{{ $event->photobooth_enabled ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <form method="POST" action="{{ route($event->photobooth_enabled ? 'panel.photobooth.disable' : 'panel.photobooth.enable', $event->id) }}">
                        @csrf
                        @method($event->photobooth_enabled ? 'DELETE' : 'PUT')
                        <button class="btn {{ $event->photobooth_enabled ? 'btn-outline-danger' : 'btn-primary' }} btn-sm" style="min-height:40px" type="submit">{{ $event->photobooth_enabled ? 'Nonaktifkan' : 'Aktifkan' }}<span class="visually-hidden"> Photobooth {{ $event->title }}</span></button>
                    </form>
                </div>
                @if($event->photobooth_enabled)
                    <div class="mt-3 pt-3 border-top">
                        <label class="form-label fs-10 fw-semi-bold" for="photobooth-url-{{ $event->id }}">Link publik<span class="visually-hidden"> {{ $event->title }}</span></label>
                        <input id="photobooth-url-{{ $event->id }}" class="form-control form-control-sm bg-body mb-2" style="min-height:40px" readonly value="{{ route('events.photobooth', $event->slug) }}">
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-outline-primary btn-sm d-inline-flex align-items-center" style="min-height:38px" href="{{ route('events.photobooth', $event->slug) }}">
                                <span class="fas fa-external-link-alt me-1"></span>Buka Booth
                            </a>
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
    @vite('resources/js/photobooth-tools.js')
@endpush
