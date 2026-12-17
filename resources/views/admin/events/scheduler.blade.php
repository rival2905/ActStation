@php
    $isAdminWorkspace = request()->routeIs('admin.*');
    $workspaceRoutePrefix = $isAdminWorkspace ? 'admin.events.workspace.' : 'panel.organizer.';
    $backRoute = $isAdminWorkspace ? route('admin.events.show', $event) : route('panel.organizer.events.manage', $event);
    $venuesUrl = route($workspaceRoutePrefix.'venues.edit', $event);
@endphp
@extends($isAdminWorkspace ? 'layouts.app' : 'layouts.panel')

@section('title', 'Bagan & Pertandingan: ' . $event->title . ' - ActStation')

@push('styles')
<style>
#scheduler-app + .footer {position:static}
main.main .assistant-chat-launcher {position:static;display:block;margin:0 1rem 1rem auto}
</style>
@endpush

@section('content')
<div class="card mb-3 border-primary-subtle d-print-none">
    <div class="card-body py-3">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <div class="d-flex align-items-start gap-2 min-w-0">
                <a href="{{ $backRoute }}" class="btn btn-sm btn-falcon-default flex-shrink-0 mt-1" aria-label="Kembali ke workspace event">
                    <span class="fas fa-arrow-left" aria-hidden="true"></span>
                </a>
                <div class="min-w-0">
                    <div class="text-primary fs-11 fw-semi-bold text-uppercase">Bagan &amp; Pertandingan</div>
                    <h1 class="fs-7 mb-1 text-break">{{ $event->title }}</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 fs-11">
                            <li class="breadcrumb-item"><a href="{{ $isAdminWorkspace ? route('admin.dashboard') : route('panel.organizer.events.index') }}">{{ $isAdminWorkspace ? 'Dashboard' : 'Event Saya' }}</a></li>
                            <li class="breadcrumb-item"><a href="{{ $backRoute }}">{{ $event->title }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Bagan pertandingan</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <a href="{{ $venuesUrl }}" class="btn btn-sm btn-falcon-default">
                    <span class="fas fa-map-marked-alt me-1" aria-hidden="true"></span>Venue &amp; Lapangan
                </a>
                <a href="{{ $backRoute }}" class="btn btn-sm btn-falcon-default">
                    <span class="fas fa-arrow-left me-1" aria-hidden="true"></span>Kembali ke Detail Event
                </a>
            </div>
        </div>
    </div>
</div>

@include('events._workspace_nav', [
    'event' => $event,
    'workspace' => $isAdminWorkspace ? 'admin' : 'organizer',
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
    <div id="scheduler-app" data-api-base="{{ $apiBase }}" data-event="{{ $event->id }}" data-venues-url="{{ $venuesUrl }}"></div>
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
