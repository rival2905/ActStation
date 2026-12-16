@extends(request()->routeIs('panel.organizer.*') ? 'layouts.panel' : 'layouts.app')

@section('title', 'Bagan & Pertandingan: ' . $event->title . ' - ActStation')

@push('styles')
<style>
#scheduler-app + .footer {position:static}
main.main .assistant-chat-launcher {position:static;display:block;margin:0 1rem 1rem auto}
</style>
@endpush
@section('content')
<div class="row gy-3 mb-3 d-print-none">
    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4 class="mb-1 text-900 fw-bold">Bagan & Pertandingan · {{ $event->title }}</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 fs-11">
                    <li class="breadcrumb-item"><a href="{{ request()->routeIs('panel.organizer.*') ? route('panel.organizer.events.index') : route('admin.dashboard') }}">{{ request()->routeIs('panel.organizer.*') ? 'Event Saya' : 'Dashboard' }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ request()->routeIs('panel.organizer.*') ? route('panel.organizer.events.manage', $event) : route('admin.events.show', $event) }}">{{ $event->title }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Bagan pertandingan</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ request()->routeIs('panel.organizer.*') ? route('panel.organizer.events.manage', $event) : route('admin.events.show', $event) }}" class="btn btn-sm btn-falcon-default">
                <span class="fas fa-arrow-left me-1"></span> Kembali ke Detail Event
            </a>
        </div>
    </div>
</div>

@include('events._workspace_nav', [
    'event' => $event,
    'workspace' => request()->routeIs('admin.*') ? 'admin' : 'organizer',
    'activeTab' => 'tournament'
])

@php
    $schedulerEntry = 'resources/js/scheduler/main.js';
    $hasSchedulerVite = file_exists(public_path('hot'));
    if (! $hasSchedulerVite && file_exists(public_path('build/manifest.json'))) {
        $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true) ?: [];
        $hasSchedulerVite = isset($manifest[$schedulerEntry]);
    }
@endphp

@if($hasSchedulerVite)
    <div id="scheduler-app" data-api-base="{{ $apiBase }}" data-event="{{ $event->id }}"></div>
@else
    <div class="alert alert-warning mt-3">
        Aset frontend Scheduler belum ter-build (<code>public/build/manifest.json</code> tidak ditemukan). Jalankan <code>npm run build</code> atau unggah folder <code>public/build/</code> ke server.
    </div>
@endif
@endsection

@push('scripts')
@if($hasSchedulerVite)
    @vite('resources/js/scheduler/main.js')
@endif
@endpush
