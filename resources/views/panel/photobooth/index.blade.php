@extends('layouts.panel')

@section('title', 'Photobooth — ActStation')

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <h1 class="h5">Photobooth</h1>
        <p class="text-body-secondary">Aktifkan frame kenangan untuk event milik Anda. Penonton bisa membukanya tanpa login; foto tidak dikirim ke server.</p>
        <a class="btn btn-outline-primary" style="min-height:44px" href="{{ route('panel.photobooth.demo') }}"><span class="fas fa-camera me-2" aria-hidden="true"></span>Coba tanpa event</a>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <h2 class="h6">Event Publik Saya</h2>
        <p class="small text-body-secondary">Setelah aktif, tombol Buat Foto Kenangan muncul di halaman event. Untuk QR di venue, gunakan alamat HTTPS yang bisa dibuka pengunjung, bukan localhost.</p>
        <p class="visually-hidden" role="status" id="photobooth-tools-status"></p>
        @forelse($events as $event)
            <article class="border-top py-3">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                    <div>
                        <h3 class="h6 text-break mb-1">{{ $event->title }}</h3>
                        <span class="badge {{ $event->photobooth_enabled ? 'bg-success' : 'bg-secondary' }}">{{ $event->photobooth_enabled ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <form method="POST" action="{{ route($event->photobooth_enabled ? 'panel.photobooth.disable' : 'panel.photobooth.enable', $event->id) }}">
                        @csrf
                        @method($event->photobooth_enabled ? 'DELETE' : 'PUT')
                        <button class="btn {{ $event->photobooth_enabled ? 'btn-outline-danger' : 'btn-primary' }} btn-sm" style="min-height:44px" type="submit">{{ $event->photobooth_enabled ? 'Nonaktifkan' : 'Aktifkan' }}<span class="visually-hidden"> Photobooth {{ $event->title }}</span></button>
                    </form>
                </div>
                @if($event->photobooth_enabled)
                    <label class="form-label" for="photobooth-url-{{ $event->id }}">Link publik<span class="visually-hidden"> {{ $event->title }}</span></label>
                    <input id="photobooth-url-{{ $event->id }}" class="form-control mb-2" style="min-height:44px" readonly value="{{ route('events.photobooth', $event->slug) }}">
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-outline-primary btn-sm d-inline-flex align-items-center" style="min-height:44px" href="{{ route('events.photobooth', $event->slug) }}">Buka Booth</a>
                        <button class="btn btn-outline-secondary btn-sm" style="min-height:44px" type="button" data-photobooth-copy="photobooth-url-{{ $event->id }}">Salin Link</button>
                        <button class="btn btn-outline-secondary btn-sm" style="min-height:44px" type="button" data-photobooth-qr="photobooth-url-{{ $event->id }}">Unduh QR</button>
                    </div>
                @endif
            </article>
        @empty
            <p class="mb-0">Belum ada event publik milik Anda. Demo tetap bisa dicoba.</p>
        @endforelse
        {{ $events->links() }}
    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/photobooth-tools.js')
@endpush
