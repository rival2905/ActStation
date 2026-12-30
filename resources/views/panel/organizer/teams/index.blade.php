@php
    $workspace ??= 'organizer';
    $workspaceRoutePrefix = $workspace === 'admin' ? 'admin.events.workspace.' : 'panel.organizer.';
    $manageRoute = $workspace === 'admin' ? $workspaceRoutePrefix.'manage' : $workspaceRoutePrefix.'events.manage';
    $filters ??= [];
    $draftSort ??= 'created_at';
    $draftDirection ??= 'desc';
    $statusCounts = $event->participants()
        ->selectRaw('status, COUNT(*) as aggregate')
        ->groupBy('status')
        ->pluck('aggregate', 'status');
    $pendingReviewCount = (int) ($statusCounts['registered'] ?? 0);
    $confirmedCount = (int) ($statusCounts['confirmed'] ?? 0) + (int) ($statusCounts['attended'] ?? 0);
    $needsAttentionCount = (int) ($statusCounts['revision_needed'] ?? 0) + (int) ($statusCounts['pending_payment'] ?? 0);
    $totalRegisteredCount = (int) $statusCounts->sum();
    $hasActiveRegisteredFilter = ! empty($filters['search']) || request()->filled('category_id') || request()->filled('status');
    $formatWaDigits = static function (?string $phone): string {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        return $digits;
    };
@endphp
@extends($workspace === 'admin' ? 'layouts.app' : 'layouts.panel')

@section('title', 'Pemeriksaan & Manajemen Tim — ' . $event->title)

@section('content')
<div class="card mb-3 border-primary-subtle">
    <div class="card-body py-3">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <div class="d-flex align-items-start gap-2 min-w-0">
                <a href="{{ route($manageRoute, $event->id) }}" class="btn btn-sm btn-falcon-default flex-shrink-0 mt-1" aria-label="Kembali ke workspace event">
                    <span class="fas fa-arrow-left"></span>
                </a>
                <div class="min-w-0">
                    <div class="text-primary fs-11 fw-semi-bold text-uppercase">Pemeriksaan Tim &amp; Roster</div>
                    <h1 class="fs-7 mb-1 text-break">{{ $event->title }}</h1>
                    <p class="text-muted fs-10 mb-0">Verifikasi berkas &amp; kelayakan tim, minta revisi, konfirmasi pembayaran, dan kunci susunan pemain.</p>
                </div>
            </div>
            @php
                $exportBaseQuery = array_filter([
                    'event' => $event->id,
                    'tab' => $activeTab,
                    'category_id' => request('category_id'),
                    'status' => request('status'),
                    'search' => request('search'),
                ], fn ($v) => $v !== null && $v !== '');
            @endphp
            <div class="dropdown flex-shrink-0 w-100 w-md-auto">
                <button
                    class="btn btn-falcon-primary btn-sm dropdown-toggle w-100 w-md-auto"
                    type="button"
                    id="btnExportTeamsDropdown"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                >
                    <span class="fas fa-file-export me-1"></span>Export Registrasi Ulang
                </button>
                <ul class="dropdown-menu dropdown-menu-end fs-10" aria-labelledby="btnExportTeamsDropdown">
                    @if($activeTab === 'drafts')
                        <li class="px-3 py-2 border-bottom bg-body-tertiary" onclick="event.stopPropagation();">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="exportExcludeExpired">
                                <label class="form-check-label fs-11 fw-semi-bold text-800" for="exportExcludeExpired">
                                    Kecualikan draft kedaluwarsa
                                </label>
                            </div>
                        </li>
                        <li>
                            <a class="dropdown-item draft-export-link" data-export-scope="summary" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'summary']) }}">
                                <span class="fas fa-file-excel text-success me-2"></span>Export Excel / CSV (Daftar Draft)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item fw-semi-bold draft-export-link" data-export-scope="complete" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'complete']) }}">
                                <span class="fas fa-file-archive text-warning me-2"></span>Paket Lengkap Draft + Dokumen Atlet (ZIP)
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item fw-semi-bold draft-export-link" data-export-scope="prepare" target="_blank" rel="noopener" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'prepare']) }}">
                                <span class="fas fa-clipboard-check text-success me-2"></span>Lembar Prepare &amp; Absensi Pemain (PDF)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item fw-semi-bold draft-export-link" data-export-scope="recap" target="_blank" rel="noopener" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'recap']) }}">
                                <span class="fas fa-file-pdf text-danger me-2"></span>Rekapitulasi Lengkap Draft &amp; Atlet (PDF / Cetak)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item fw-semi-bold draft-export-link" data-export-scope="report" target="_blank" rel="noopener" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'report']) }}">
                                <span class="fas fa-id-badge text-info me-2"></span>Rekap Laporan Draft &amp; Foto Atlet (PDF / Cetak)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item draft-export-link" data-export-scope="print" target="_blank" rel="noopener" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'print']) }}">
                                <span class="fas fa-print text-primary me-2"></span>Cetak Daftar Follow-Up Draft (PDF)
                            </a>
                        </li>
                    @else
                        <li>
                            <a class="dropdown-item" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'summary']) }}">
                                <span class="fas fa-file-excel text-success me-2"></span>Export Excel / CSV (Ringkasan Tim)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'roster']) }}">
                                <span class="fas fa-users text-info me-2"></span>Export Excel / CSV (Detail Roster Pemain)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item fw-semi-bold" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'complete']) }}">
                                <span class="fas fa-file-archive text-warning me-2"></span>Paket Lengkap Tim + Atlet + Dokumen (ZIP)
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item fw-semi-bold" target="_blank" rel="noopener" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'prepare']) }}">
                                <span class="fas fa-clipboard-check text-success me-2"></span>Lembar Prepare &amp; Absensi Pemain (PDF)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item fw-semi-bold" target="_blank" rel="noopener" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'recap']) }}">
                                <span class="fas fa-file-pdf text-danger me-2"></span>Rekapitulasi Lengkap Tim &amp; Atlet (PDF / Cetak)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item fw-semi-bold" target="_blank" rel="noopener" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'report']) }}">
                                <span class="fas fa-id-badge text-info me-2"></span>Rekap Laporan Tim &amp; Foto Atlet (PDF / Cetak)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" target="_blank" rel="noopener" href="{{ route($workspaceRoutePrefix.'teams.export', $exportBaseQuery + ['scope' => 'print']) }}">
                                <span class="fas fa-print text-primary me-2"></span>Cetak Daftar Hadir Ringkas TM (PDF)
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show fs-10" role="alert">
    <span class="fas fa-check-circle me-1"></span>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@include('events._workspace_nav', ['event' => $event, 'workspace' => $workspace, 'activeTab' => 'teams'])

{{-- Ringkasan KPI Interaktif --}}
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3">
        <a href="{{ route($workspaceRoutePrefix.'teams.index', ['event' => $event->id, 'tab' => 'registered', 'status' => 'registered']) }}" class="card h-100 text-decoration-none border {{ ($activeTab === 'registered' && request('status') === 'registered') ? 'border-primary' : '' }}">
            <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar avatar-l bg-subtle-primary rounded d-flex align-items-center justify-content-center flex-shrink-0">
                        <span class="fas fa-clipboard-list text-primary fs-9"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="fs-11 text-600 text-truncate">Menunggu Pemeriksaan</div>
                        <div class="fs-6 fw-bold text-900 lh-1 mt-1">{{ $pendingReviewCount }}</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route($workspaceRoutePrefix.'teams.index', ['event' => $event->id, 'tab' => 'registered', 'status' => 'confirmed']) }}" class="card h-100 text-decoration-none border {{ ($activeTab === 'registered' && request('status') === 'confirmed') ? 'border-success' : '' }}">
            <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar avatar-l bg-subtle-success rounded d-flex align-items-center justify-content-center flex-shrink-0">
                        <span class="fas fa-check-circle text-success fs-9"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="fs-11 text-600 text-truncate">Terkonfirmasi / Terkunci</div>
                        <div class="fs-6 fw-bold text-900 lh-1 mt-1">{{ $confirmedCount }}</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route($workspaceRoutePrefix.'teams.index', ['event' => $event->id, 'tab' => 'registered', 'status' => 'revision_needed']) }}" class="card h-100 text-decoration-none border {{ ($activeTab === 'registered' && request('status') === 'revision_needed') ? 'border-danger' : '' }}">
            <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar avatar-l bg-subtle-danger rounded d-flex align-items-center justify-content-center flex-shrink-0">
                        <span class="fas fa-exclamation-circle text-danger fs-9"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="fs-11 text-600 text-truncate">Perlu Revisi / Bayar</div>
                        <div class="fs-6 fw-bold text-900 lh-1 mt-1">{{ $needsAttentionCount }}</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route($workspaceRoutePrefix.'teams.index', ['event' => $event->id, 'tab' => 'drafts']) }}" class="card h-100 text-decoration-none border {{ $activeTab === 'drafts' ? 'border-warning' : '' }}">
            <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar avatar-l bg-subtle-warning rounded d-flex align-items-center justify-content-center flex-shrink-0">
                        <span class="fas fa-file-pen text-warning fs-9"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="fs-11 text-600 text-truncate">Draft Pendaftaran</div>
                        <div class="fs-6 fw-bold text-900 lh-1 mt-1">{{ $drafts->total() }}</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="alert alert-subtle-info d-flex align-items-start gap-2 py-2 px-3 mb-3 fs-10" role="note">
    <span class="fas fa-info-circle text-info mt-1 flex-shrink-0"></span>
    <div><strong>Periksa tim yang sudah dikirim.</strong> Klik <strong>Periksa</strong> pada baris tim untuk meninjau berkas, roster, dan jawaban pertanyaan secara lengkap. Draft Pendaftaran masih diisi pengurus dan belum menjadi peserta resmi; konfirmasi pembayaran tidak menggantikan pemeriksaan kelayakan.</div>
</div>

<div class="card mb-3" id="{{ $activeTab === 'drafts' ? 'draftTeamsTableContainer' : 'registeredTeamsTableContainer' }}">
    <div class="card-header bg-body pb-0 border-bottom px-2 px-sm-3">
        <ul class="nav nav-tabs border-bottom-0 flex-nowrap overflow-auto" id="teamManagementTabs" style="scrollbar-width: none;">
            <li class="nav-item flex-shrink-0">
                <a class="nav-link px-2 px-sm-3 fs-10 {{ $activeTab === 'registered' ? 'active fw-bold' : 'text-600' }}" href="{{ route($workspaceRoutePrefix.'teams.index', array_merge(['event' => $event->id], request()->only('category_id'), ['tab' => 'registered'])) }}">
                    <span class="fas fa-users me-1"></span>Tim Terdaftar
                    <span class="badge {{ $activeTab === 'registered' ? 'badge-subtle-primary' : 'badge-subtle-secondary' }} ms-1">{{ $totalRegisteredCount }}</span>
                </a>
            </li>
            <li class="nav-item flex-shrink-0">
                <a class="nav-link px-2 px-sm-3 fs-10 {{ $activeTab === 'drafts' ? 'active fw-bold' : 'text-600' }}" href="{{ route($workspaceRoutePrefix.'teams.index', array_merge(['event' => $event->id], request()->only('category_id'), ['tab' => 'drafts'])) }}">
                    <span class="fas fa-file-pen me-1"></span>Draft Pendaftaran
                    <span class="badge {{ $drafts->total() > 0 ? 'badge-subtle-warning' : 'badge-subtle-secondary' }} ms-1" id="draftsTabBadge">{{ $drafts->total() }}</span>
                </a>
            </li>
        </ul>
    </div>

@if($activeTab === 'drafts')
    <div class="bg-body-tertiary border-bottom px-3 py-2">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-xl-auto me-xl-auto fs-10 fw-semi-bold text-700">
                Daftar Tim Status Draft (<span id="draftsCountHeader">{{ $drafts->total() }}</span> Tim)
            </div>
            <div class="col-12 col-sm-6 col-md-4 col-xl-auto">
                <form onsubmit="return false;">
                    <div class="input-group input-group-sm">
                        <input class="form-control shadow-none search border-end-0 bg-body" type="search" id="draftSearchInput" placeholder="Cari tim, PIC, komunitas..." aria-label="search" value="{{ $filters['search'] ?? '' }}" autocomplete="off" />
                        <span class="input-group-text bg-body border-start-0 text-600"><span class="fa fa-search fs-10"></span></span>
                    </div>
                </form>
            </div>
            <div class="col-6 col-md-4 col-xl-auto">
                <select class="form-select form-select-sm bg-body" id="draftCategoryFilter" aria-label="Filter kategori">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" {{ ($filters['category_id'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-xl-auto">
                <select class="form-select form-select-sm bg-body" id="draftStatusFilter" aria-label="Filter status">
                    <option value="">Semua Status Draft</option>
                    <option value="draft_active" {{ ($filters['status'] ?? '') === 'draft_active' ? 'selected' : '' }}>Sedang Mengisi (Aktif)</option>
                    <option value="draft_expired" {{ ($filters['status'] ?? '') === 'draft_expired' ? 'selected' : '' }}>Kadaluarsa</option>
                </select>
            </div>
        </div>
    </div>
    <div class="card-body p-0 position-relative">
        <div id="draftLoadingOverlay" class="position-absolute top-0 start-0 w-100 h-100 d-none justify-content-center align-items-center bg-white bg-opacity-75 z-2" style="min-height: 200px;">
            <div class="spinner-border spinner-border-sm text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
        {{-- Mobile Card List (Drafts) --}}
        <div class="d-md-none" id="draftsMobileCards">
            @forelse($drafts as $d)
                @php
                    $draftPayload = $d->safePayload();
                    $teamName = $draftPayload['team_name'] ?? 'Tanpa Nama';
                    $comm = $draftCommunities[$d->community_id] ?? null;
                    $contactPerson = $draftPayload['contact_person'] ?? $d->user?->name ?? '-';
                    $contactPhone = $draftPayload['contact_phone'] ?? $d->user?->phone_number ?? '-';
                    $members = $draftPayload['members'] ?? [];
                    $isExpired = $d->isExpired();
                    $waDigits = $formatWaDigits($contactPhone !== '-' ? $contactPhone : null);
                    $committeeAccessDraft = app(\App\Modules\Event\Services\EventCommitteeAccess::class);
                    $canCancelDraft = $workspace === 'admin'
                        || $committeeAccessDraft->allows($event, auth()->user(), 'teams.review')
                        || $committeeAccessDraft->owner($event, auth()->user());
                @endphp
                <div class="border-bottom p-3">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <a class="fw-bold text-900 text-decoration-none d-block text-break" href="{{ route($workspaceRoutePrefix.'teams.inspection.show', ['event' => $event->id, 'kind' => 'draft', 'id' => $d->id]) }}">{{ $teamName }}</a>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                <span class="badge badge-subtle-secondary fs-11">{{ $d->category?->name ?? '-' }}</span>
                                <span class="badge rounded-pill badge-subtle-dark fs-11">{{ count($members) }} Pemain</span>
                            </div>
                        </div>
                        @if($isExpired)
                            <span class="badge rounded-pill badge-subtle-danger fs-11 flex-shrink-0">Kadaluarsa</span>
                        @else
                            <span class="badge rounded-pill badge-subtle-warning fs-11 flex-shrink-0">Sedang Mengisi</span>
                        @endif
                    </div>
                    <div class="fs-11 text-700 mt-2">
                        <div class="fw-semi-bold text-900">
                            {{ $comm?->name ?? 'Komunitas #' . $d->community_id }}
                            @if($comm === null)
                                <span class="badge badge-subtle-danger fs-11 ms-1">Tidak ditemukan</span>
                            @endif
                        </div>
                        <div class="text-600">PIC: {{ $contactPerson }}
                            @if($waDigits !== '')
                                &bull; <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" class="text-success text-decoration-none fw-semi-bold"><span class="fab fa-whatsapp me-1"></span>{{ $contactPhone }}</a>
                            @endif
                        </div>
                        <div class="text-600 mt-1">Dibuat: {{ $d->created_at?->format('d M Y H:i') ?? '-' }}@if($d->expires_at) &bull; Batas: {{ $d->expires_at->format('d M Y H:i') }}@endif</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-2 pt-2 border-top">
                        @if($canCancelDraft)
                            <a href="{{ route($workspaceRoutePrefix.'teams.drafts.assist.show', ['event' => $event->id, 'draft' => $d->id]) }}" class="btn btn-sm btn-falcon-primary flex-grow-1">
                                <span class="fas fa-hands-helping me-1"></span>Bantu Lengkapi
                            </a>
                        @endif
                        <a href="{{ route($workspaceRoutePrefix.'teams.inspection.show', ['event' => $event->id, 'kind' => 'draft', 'id' => $d->id]) }}" class="btn btn-sm btn-falcon-default">
                            <span class="fas fa-eye me-1"></span>Lihat
                        </a>
                        @if($waDigits !== '')
                            <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Halo ' . $contactPerson . ', kami dari panitia ' . $event->title . ' ingin menanyakan kelanjutan pendaftaran tim ' . $teamName . '.') }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-falcon-default text-success">
                                <span class="fab fa-whatsapp"></span>
                            </a>
                        @endif
                        @if($canCancelDraft)
                            <button type="button" class="btn btn-sm btn-outline-danger" data-cancel-draft-btn data-cancel-url="{{ route($workspaceRoutePrefix.'teams.drafts.destroy', ['event' => $event->id, 'draft' => $d->id]) }}" data-draft-name="{{ $teamName }}" data-bs-toggle="modal" data-bs-target="#modalCancelDraft" title="Batalkan draft">
                                <span class="fas fa-ban"></span>
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-4 text-600 fs-10">
                    <span class="fas fa-file-pen fs-6 d-block mb-2 text-400"></span>
                    Belum ada tim dengan status draft pada filter ini.
                </div>
            @endforelse
        </div>
        <div class="table-responsive scrollbar d-none d-md-block">
            <table class="table table-sm table-hover align-middle fs-10 mb-0 overflow-hidden" id="draftTeamsTable">
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="sort pe-1 align-middle white-space-nowrap ps-3" data-sort="team_name" style="cursor: pointer;">
                            Nama Tim <span class="sort-icon-container"><span class="fas fa-sort fs-11 text-400 ms-1"></span></span>
                        </th>
                        <th class="sort pe-1 align-middle white-space-nowrap" data-sort="category" style="cursor: pointer;">
                            Kategori <span class="sort-icon-container"><span class="fas fa-sort fs-11 text-400 ms-1"></span></span>
                        </th>
                        <th class="sort pe-1 align-middle white-space-nowrap" data-sort="community" style="cursor: pointer;">
                            Komunitas / Akun Pendaftar <span class="sort-icon-container"><span class="fas fa-sort fs-11 text-400 ms-1"></span></span>
                        </th>
                        <th class="pe-1 align-middle white-space-nowrap">
                            PIC &amp; WhatsApp
                        </th>
                        <th class="sort pe-1 align-middle white-space-nowrap text-center" data-sort="members_count" style="cursor: pointer;">
                            Roster <span class="sort-icon-container"><span class="fas fa-sort fs-11 text-400 ms-1"></span></span>
                        </th>
                        <th class="sort pe-1 align-middle white-space-nowrap text-center" data-sort="status" style="cursor: pointer;">
                            Status Draft <span class="sort-icon-container"><span class="fas fa-sort fs-11 text-400 ms-1"></span></span>
                        </th>
                        <th class="sort pe-1 align-middle white-space-nowrap" data-sort="created_at" style="cursor: pointer;">
                            Waktu Dibuat &amp; Batas <span class="sort-icon-container"><span class="fas fa-sort-down fs-11 text-primary ms-1"></span></span>
                        </th>
                        <th class="no-sort text-end pe-3 align-middle white-space-nowrap">Aksi / Follow Up</th>
                    </tr>
                </thead>
                <tbody class="list" id="table-drafts-body">
                    @forelse($drafts as $d)
                    @php
                        $draftPayload = $d->safePayload();
                        $teamName = $draftPayload['team_name'] ?? 'Tanpa Nama';
                        $comm = $draftCommunities[$d->community_id] ?? null;
                        $contactPerson = $draftPayload['contact_person'] ?? $d->user?->name ?? '-';
                        $contactPhone = $draftPayload['contact_phone'] ?? $d->user?->phone_number ?? '-';
                        $members = $draftPayload['members'] ?? [];
                        $isExpired = $d->isExpired();
                        $waDigits = $formatWaDigits($contactPhone !== '-' ? $contactPhone : null);
                        $committeeAccessDraft = app(\App\Modules\Event\Services\EventCommitteeAccess::class);
                        $canCancelDraft = $workspace === 'admin'
                            || $committeeAccessDraft->allows($event, auth()->user(), 'teams.review')
                            || $committeeAccessDraft->owner($event, auth()->user());
                    @endphp
                    <tr class="btn-reveal-trigger">
                        <td class="align-middle ps-3">
                            <a class="fw-semi-bold d-block text-decoration-none text-900" href="{{ route($workspaceRoutePrefix.'teams.inspection.show', ['event' => $event->id, 'kind' => 'draft', 'id' => $d->id]) }}">{{ $teamName }}</a>
                            <small class="text-600 fs-11">Draft: {{ substr($d->id, 0, 8) }}...</small>
                        </td>
                        <td class="align-middle text-nowrap">
                            <span class="badge badge-subtle-secondary">{{ $d->category?->name ?? '-' }}</span>
                        </td>
                        <td class="align-middle">
                            <div class="fw-semi-bold text-900">
                                {{ $comm?->name ?? 'Komunitas #' . $d->community_id }}
                                @if($comm === null)
                                    <span class="badge badge-subtle-danger fs-11 ms-1" title="Komunitas tidak lagi ditemukan di database">Komunitas tidak ditemukan</span>
                                @endif
                            </div>
                            <small class="text-600 fs-11">{{ $d->user?->name ?? '-' }}@if($d->user?->email) ({{ $d->user->email }})@endif</small>
                        </td>
                        <td class="align-middle text-nowrap">
                            <div class="fw-semi-bold text-900">{{ $contactPerson }}</div>
                            @if($waDigits !== '')
                                <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" class="text-success text-decoration-none fs-11">
                                    <span class="fab fa-whatsapp me-1"></span>{{ $contactPhone }}
                                </a>
                            @else
                                <small class="text-600 fs-11">-</small>
                            @endif
                        </td>
                        <td class="align-middle text-center text-nowrap">
                            <span class="badge rounded-pill badge-subtle-secondary">{{ count($members) }} Pemain</span>
                        </td>
                        <td class="align-middle text-center text-nowrap">
                            @if($isExpired)
                                <span class="badge rounded-pill badge-subtle-danger">Kadaluarsa</span>
                            @else
                                <span class="badge rounded-pill badge-subtle-warning">Sedang Mengisi</span>
                            @endif
                        </td>
                        <td class="align-middle text-nowrap">
                            <div>{{ $d->created_at?->format('d M Y H:i') ?? '-' }}</div>
                            @if($d->expires_at)
                                <small class="text-600 fs-11">Batas: {{ $d->expires_at->format('d M Y H:i') }}</small>
                            @endif
                        </td>
                        <td class="align-middle text-end pe-3 text-nowrap">
                            <div class="d-inline-flex gap-1 align-items-center">
                                @if($canCancelDraft)
                                    <a href="{{ route($workspaceRoutePrefix.'teams.drafts.assist.show', ['event' => $event->id, 'draft' => $d->id]) }}" class="btn btn-xs btn-falcon-primary" title="Bantu lengkapi data, berkas, roster & daftarkan tim">
                                        <span class="fas fa-hands-helping me-1"></span>Bantu Lengkapi
                                    </a>
                                @endif
                                <a href="{{ route($workspaceRoutePrefix.'teams.inspection.show', ['event' => $event->id, 'kind' => 'draft', 'id' => $d->id]) }}" class="btn btn-xs btn-falcon-default">
                                    <span class="fas fa-eye me-1"></span>Lihat
                                </a>
                                @if($waDigits !== '')
                                    <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Halo ' . $contactPerson . ', kami dari panitia ' . $event->title . ' ingin menanyakan kelanjutan pendaftaran tim ' . $teamName . '.') }}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-falcon-default text-success" title="Hubungi PIC via WhatsApp">
                                        <span class="fab fa-whatsapp me-1"></span>Hubungi PIC
                                    </a>
                                @endif
                                @if($canCancelDraft)
                                    <button type="button" class="btn btn-xs btn-outline-danger" data-cancel-draft-btn data-cancel-url="{{ route($workspaceRoutePrefix.'teams.drafts.destroy', ['event' => $event->id, 'draft' => $d->id]) }}" data-draft-name="{{ $teamName }}" data-bs-toggle="modal" data-bs-target="#modalCancelDraft" title="Batalkan draft tim ini">
                                        <span class="fas fa-ban me-1"></span>Batalkan
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr class="empty-row">
                        <td colspan="8" class="text-center py-4 text-600">
                            <span class="fas fa-file-pen fs-6 d-block mb-2 text-400"></span>
                            Belum ada tim dengan status draft pada filter ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 border-top py-2">
        <p class="mb-0 fs-10 text-center text-sm-start">
            <span id="draftListInfo">
                Menampilkan {{ $drafts->firstItem() ?? 0 }}–{{ $drafts->lastItem() ?? 0 }} dari {{ number_format($drafts->total(), 0, ',', '.') }} draft tim
            </span>
        </p>
        <div class="d-flex align-items-center">
            <button class="btn btn-sm btn-falcon-default me-1" type="button" title="Previous" id="draftPaginationPrev" {{ $drafts->onFirstPage() ? 'disabled' : '' }}>
                <span class="fas fa-chevron-left"></span>
            </button>
            <ul class="pagination mb-0" id="draftPaginationList"></ul>
            <button class="btn btn-sm btn-falcon-default ms-1" type="button" title="Next" id="draftPaginationNext" {{ !$drafts->hasMorePages() ? 'disabled' : '' }}>
                <span class="fas fa-chevron-right"></span>
            </button>
        </div>
    </div>
@else
    <div class="bg-body-tertiary border-bottom px-3 py-2">
        <form method="GET" action="{{ route($workspaceRoutePrefix.'teams.index', $event->id) }}" class="row g-2 align-items-center">
            <input type="hidden" name="tab" value="registered">
            <div class="col-12 col-xl-auto me-xl-auto fs-10 fw-semi-bold text-700">
                Menampilkan {{ $participants->total() }} Tim Pendaftar
            </div>
            <div class="col-12 col-sm-6 col-md-4 col-xl-auto">
                <div class="input-group input-group-sm">
                    <input class="form-control shadow-none search border-end-0 bg-body" type="search" name="search" placeholder="Cari tim, PIC, kategori..." aria-label="search" value="{{ $filters['search'] ?? '' }}" autocomplete="off" />
                    <button class="input-group-text bg-body border-start-0 text-600" type="submit" title="Cari"><span class="fa fa-search fs-10"></span></button>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-auto">
                <select class="form-select form-select-sm bg-body" aria-label="Filter kategori" name="category_id" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" {{ request('category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-xl-auto">
                <select class="form-select form-select-sm bg-body" aria-label="Filter status" name="status" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="registered" {{ request('status') === 'registered' ? 'selected' : '' }}>Menunggu pemeriksaan</option>
                    <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Terkonfirmasi · roster terkunci</option>
                    <option value="pending_payment" {{ request('status') === 'pending_payment' ? 'selected' : '' }}>Menunggu pembayaran</option>
                    <option value="revision_needed" {{ request('status') === 'revision_needed' ? 'selected' : '' }}>Perlu revisi</option>
                    <option value="waiting_list" {{ request('status') === 'waiting_list' ? 'selected' : '' }}>Daftar tunggu</option>
                </select>
            </div>
            @if($hasActiveRegisteredFilter)
                <div class="col-12 col-xl-auto">
                    <a href="{{ route($workspaceRoutePrefix.'teams.index', ['event' => $event->id, 'tab' => 'registered']) }}" class="btn btn-sm btn-falcon-default w-100">
                        <span class="fas fa-times me-1"></span>Reset
                    </a>
                </div>
            @endif
        </form>
    </div>
    <div class="card-body p-0">
        {{-- Mobile Card List (Registered Teams) --}}
        <div class="d-md-none">
            @forelse($participants as $p)
                @php
                    $captain = $p->members->firstWhere('is_captain', true);
                    $waDigits = $formatWaDigits($p->contact_phone);
                    $badgeClass = match($p->status) {
                        'confirmed', 'attended' => 'success',
                        'pending_payment' => 'warning',
                        'waiting_list' => 'info',
                        'revision_needed' => 'danger',
                        'cancelled' => 'secondary',
                        default => 'primary',
                    };
                    $statusLabel = match($p->status) {
                        'registered' => 'Menunggu Pemeriksaan',
                        'verified' => 'Lolos Pemeriksaan',
                        'confirmed' => 'Terkonfirmasi',
                        'attended' => 'Hadir',
                        'pending_payment' => 'Menunggu Pembayaran',
                        'revision_needed' => 'Perlu Revisi',
                        'waiting_list' => 'Daftar Tunggu',
                        'cancelled' => 'Dibatalkan',
                        default => ucfirst(str_replace('_', ' ', (string) $p->status)),
                    };
                    $isFreeCategory = (float) ($p->category?->registration_fee ?? 0) <= 0;
                    $paymentChannelLabel = match($p->payment_channel) {
                        'manual_organizer' => 'Transfer Manual',
                        'gateway', 'midtrans', 'xendit', 'qris' => 'Payment Gateway',
                        default => $isFreeCategory ? 'Gratis' : ucfirst(str_replace('_', ' ', (string) ($p->payment_channel ?: '-'))),
                    };
                    $isPaid = in_array($p->id, $paidParticipantIds ?? [], true) || ! empty($p->payment_verified_at);
                    $committeeAccess = app(\App\Modules\Event\Services\EventCommitteeAccess::class);
                    $canReviewTeams = $workspace === 'admin' || $committeeAccess->allows($event, auth()->user(), 'teams.review');
                    $canConfirmPayment = $workspace === 'admin' || $committeeAccess->allows($event, auth()->user(), 'payments.confirm');
                    $canDeleteTeam = $workspace === 'admin' || $committeeAccess->owner($event, auth()->user());
                    $docsCount = isset($participantDocuments[$p->id]) ? $participantDocuments[$p->id]->count() : 0;
                @endphp
                <div class="border-bottom p-3">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <a class="fw-bold text-900 text-decoration-none d-block text-break" href="{{ route($workspaceRoutePrefix.'teams.inspection.show', ['event' => $event->id, 'kind' => 'participant', 'id' => $p->id]) }}">{{ $p->team_name }}</a>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                <span class="badge badge-subtle-primary fs-11">{{ $p->category?->name ?? '-' }}</span>
                                <span class="badge rounded-pill badge-subtle-dark fs-11">{{ $p->members->count() }} Pemain</span>
                                <span class="badge rounded-pill {{ $isFreeCategory ? 'badge-subtle-success' : 'bg-100 text-dark border' }} fs-11">{{ $paymentChannelLabel }}</span>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <span class="badge rounded-pill badge-subtle-{{ $badgeClass }} fs-11">{{ $statusLabel }}</span>
                            @if($isPaid)
                                <div class="mt-1"><span class="badge rounded-pill badge-subtle-success fs-11"><span class="fas fa-lock me-1"></span>Lunas</span></div>
                            @endif
                        </div>
                    </div>
                    <div class="fs-11 text-600 mt-2">
                        <div>PIC: <strong class="text-900">{{ $p->contact_person }}</strong>
                            @if($waDigits !== '')
                                &bull; <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Halo ' . $p->contact_person . ', kami dari panitia ' . $event->title . ' terkait pendaftaran tim ' . $p->team_name . '.') }}" target="_blank" rel="noopener noreferrer" class="text-success text-decoration-none fw-semi-bold"><span class="fab fa-whatsapp me-1"></span>{{ $p->contact_phone }}</a>
                            @endif
                        </div>
                        @if($captain)
                            <div>Kapten: {{ $captain->user?->name ?? 'User #' . $captain->user_id }} (#{{ $captain->jersey_number }})</div>
                        @endif
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-2 pt-2 border-top">
                        <a href="{{ route($workspaceRoutePrefix.'teams.inspection.show', ['event' => $event->id, 'kind' => 'participant', 'id' => $p->id]) }}" class="btn btn-sm btn-falcon-primary flex-grow-1">
                            <span class="fas fa-search me-1"></span>Periksa
                        </a>
                        @if($canReviewTeams)
                            @if(in_array($p->status, ['registered', 'revision_needed', 'waiting_list'], true) && (float) ($p->category?->registration_fee ?? 0) > 0 && ($p->category?->registration_flow ?? 'screening_first') === 'screening_first')
                                <form action="{{ route($workspaceRoutePrefix.'teams.verify', [$event->id, $p->id]) }}" method="POST" class="d-inline flex-grow-1">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary w-100" onclick="return confirm('Loloskan berkas tim ini dan terbitkan invoice tagihan pembayaran?')">
                                        <span class="fas fa-file-invoice-dollar me-1"></span>Loloskan
                                    </button>
                                </form>
                            @elseif(in_array($p->status, ['registered', 'revision_needed', 'verified'], true) || ($p->status === 'waiting_list' && $p->category?->registration_flow === 'screening_first'))
                                <form action="{{ route($workspaceRoutePrefix.'teams.verify', [$event->id, $p->id]) }}" method="POST" class="d-inline flex-grow-1">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success w-100" onclick="return confirm('Verifikasi sah tim ini dan kunci roster (Roster Lock)?')">
                                        <span class="fas fa-check me-1"></span>Verifikasi Sah
                                    </button>
                                </form>
                            @endif
                        @endif
                        @if($canConfirmPayment && $p->payment_channel === 'manual_organizer' && $p->status === 'pending_payment' && $p->payment_proof)
                            <form action="{{ route($workspaceRoutePrefix.'teams.confirmManualPayment', [$event->id, $p->id]) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-warning text-dark" onclick="return confirm('Konfirmasi bahwa transfer bank manual telah masuk ke rekening panitia?')">
                                    Verifikasi Lunas
                                </button>
                            </form>
                        @endif
                        <div class="dropdown">
                            <button class="btn btn-sm btn-falcon-default dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Lainnya
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end fs-10">
                                @if(isset($participantDocuments) && isset($participantDocuments[$p->id]))
                                    <li>
                                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalDocs-{{ $p->id }}">
                                            <span class="fas fa-folder-open text-info me-2"></span>Berkas ({{ $docsCount }})
                                        </button>
                                    </li>
                                @endif
                                @if($canReviewTeams)
                                    <li>
                                        <button type="button" class="dropdown-item text-warning" data-bs-toggle="modal" data-bs-target="#modalRevision-{{ $p->id }}">
                                            <span class="fas fa-undo me-2"></span>Minta Revisi
                                        </button>
                                    </li>
                                @endif
                                @if($canDeleteTeam && ! $isPaid && $p->status !== 'attended')
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route($workspaceRoutePrefix.'teams.destroy', [$event->id, $p->id]) }}" method="POST" onsubmit="return confirm('Hapus tim {{ addslashes($p->team_name) }} dari event ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger">
                                                <span class="fas fa-trash-alt me-2"></span>Hapus Tim
                                            </button>
                                        </form>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-4 text-600 fs-10">
                    <span class="fas fa-users fs-6 d-block mb-2 text-400"></span>
                    Belum ada tim yang mendaftar pada filter ini.
                </div>
            @endforelse
        </div>
        <div class="table-responsive scrollbar d-none d-md-block">
            <table class="table table-sm table-hover align-middle fs-10 mb-0">
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="pe-2 align-middle white-space-nowrap ps-3">Tim &amp; Kategori</th>
                        <th class="pe-2 align-middle white-space-nowrap">PIC &amp; WhatsApp</th>
                        <th class="pe-2 align-middle white-space-nowrap">Roster</th>
                        <th class="pe-2 align-middle white-space-nowrap">Pembayaran</th>
                        <th class="pe-2 align-middle white-space-nowrap text-center">Status</th>
                        <th class="text-end pe-3 align-middle white-space-nowrap">Aksi Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="list">
                    @forelse($participants as $p)
                    @php
                        $captain = $p->members->firstWhere('is_captain', true);
                        $waDigits = $formatWaDigits($p->contact_phone);
                        $badgeClass = match($p->status) {
                            'confirmed', 'attended' => 'success',
                            'pending_payment' => 'warning',
                            'waiting_list' => 'info',
                            'revision_needed' => 'danger',
                            'cancelled' => 'secondary',
                            default => 'primary',
                        };
                        $statusLabel = match($p->status) {
                            'registered' => 'Menunggu Pemeriksaan',
                            'verified' => 'Lolos Pemeriksaan',
                            'confirmed' => 'Terkonfirmasi',
                            'attended' => 'Hadir',
                            'pending_payment' => 'Menunggu Pembayaran',
                            'revision_needed' => 'Perlu Revisi',
                            'waiting_list' => 'Daftar Tunggu',
                            'cancelled' => 'Dibatalkan',
                            default => ucfirst(str_replace('_', ' ', (string) $p->status)),
                        };
                        $isFreeCategory = (float) ($p->category?->registration_fee ?? 0) <= 0;
                        $paymentChannelLabel = match($p->payment_channel) {
                            'manual_organizer' => 'Transfer Manual',
                            'gateway', 'midtrans', 'xendit', 'qris' => 'Payment Gateway',
                            default => $isFreeCategory ? 'Gratis' : ucfirst(str_replace('_', ' ', (string) ($p->payment_channel ?: '-'))),
                        };
                        $isPaid = in_array($p->id, $paidParticipantIds ?? [], true) || ! empty($p->payment_verified_at);
                        $committeeAccess = app(\App\Modules\Event\Services\EventCommitteeAccess::class);
                        $canReviewTeams = $workspace === 'admin' || $committeeAccess->allows($event, auth()->user(), 'teams.review');
                        $canConfirmPayment = $workspace === 'admin' || $committeeAccess->allows($event, auth()->user(), 'payments.confirm');
                        $canDeleteTeam = $workspace === 'admin' || $committeeAccess->owner($event, auth()->user());
                        $docsCount = isset($participantDocuments[$p->id]) ? $participantDocuments[$p->id]->count() : 0;
                    @endphp
                    <tr class="btn-reveal-trigger">
                        <td class="align-middle ps-3 py-2">
                            <a class="fw-bold d-block text-decoration-none text-900" href="{{ route($workspaceRoutePrefix.'teams.inspection.show', ['event' => $event->id, 'kind' => 'participant', 'id' => $p->id]) }}">{{ $p->team_name }}</a>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                <span class="badge badge-subtle-primary fs-11">{{ $p->category?->name ?? '-' }}</span>
                                <span class="text-600 fs-11">{{ $p->registrant_type === 'club' ? 'Klub' : 'Komunitas / Sekolah' }}</span>
                            </div>
                        </td>
                        <td class="align-middle text-nowrap py-2">
                            <div class="fw-semi-bold text-900">{{ $p->contact_person }}</div>
                            @if($waDigits !== '')
                                <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Halo ' . $p->contact_person . ', kami dari panitia ' . $event->title . ' terkait pendaftaran tim ' . $p->team_name . '.') }}" target="_blank" rel="noopener noreferrer" class="text-success text-decoration-none fs-11">
                                    <span class="fab fa-whatsapp me-1"></span>{{ $p->contact_phone }}
                                </a>
                            @else
                                <small class="text-600 fs-11">{{ $p->contact_phone ?: '-' }}</small>
                            @endif
                        </td>
                        <td class="align-middle py-2">
                            <span class="badge rounded-pill badge-subtle-dark">{{ $p->members->count() }} Pemain</span>
                            @if($captain)
                                <div class="fs-11 text-600 mt-1">Kapten: {{ $captain->user?->name ?? 'User #' . $captain->user_id }} (#{{ $captain->jersey_number }})</div>
                            @endif
                        </td>
                        <td class="align-middle text-nowrap py-2">
                            <span class="badge rounded-pill {{ $isFreeCategory ? 'badge-subtle-success' : 'bg-100 text-dark border' }}">{{ $paymentChannelLabel }}</span>
                            @if($p->payment_proof)
                                <a href="{{ asset('storage/' . $p->payment_proof) }}" target="_blank" class="d-block fs-11 text-primary mt-1">
                                    <span class="fas fa-file-image me-1"></span>Lihat Bukti Transfer
                                </a>
                            @endif
                        </td>
                        <td class="align-middle text-center text-nowrap py-2">
                            <span class="badge rounded-pill badge-subtle-{{ $badgeClass }}">{{ $statusLabel }}</span>
                            @if($p->status === 'waiting_list')
                                <small class="text-600 d-block fs-11">#{{ $p->waiting_list_order }}</small>
                            @endif
                            @if($isPaid)
                                <div class="mt-1">
                                    <span class="badge rounded-pill badge-subtle-success fs-11" title="Tim sudah bayar lunas atau hadir, tidak dapat dihapus">
                                        <span class="fas fa-lock me-1"></span>Lunas
                                    </span>
                                </div>
                            @endif
                        </td>
                        <td class="align-middle text-end pe-3 py-2 text-nowrap">
                            <div class="d-inline-flex flex-wrap gap-1 justify-content-end align-items-center">
                                <a href="{{ route($workspaceRoutePrefix.'teams.inspection.show', ['event' => $event->id, 'kind' => 'participant', 'id' => $p->id]) }}" class="btn btn-xs btn-falcon-primary" title="Buka halaman pemeriksaan lengkap tim">
                                    <span class="fas fa-search me-1"></span>Periksa
                                </a>

                                @if($canReviewTeams)
                                    @if(in_array($p->status, ['registered', 'revision_needed', 'waiting_list'], true) && (float) ($p->category?->registration_fee ?? 0) > 0 && ($p->category?->registration_flow ?? 'screening_first') === 'screening_first')
                                        <form action="{{ route($workspaceRoutePrefix.'teams.verify', [$event->id, $p->id]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-primary" onclick="return confirm('Loloskan berkas tim ini dan terbitkan invoice tagihan pembayaran?')">
                                                <span class="fas fa-file-invoice-dollar me-1"></span>Loloskan &amp; Tagihan
                                            </button>
                                        </form>
                                    @elseif(in_array($p->status, ['registered', 'revision_needed', 'verified'], true) || ($p->status === 'waiting_list' && $p->category?->registration_flow === 'screening_first'))
                                        <form action="{{ route($workspaceRoutePrefix.'teams.verify', [$event->id, $p->id]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-success" onclick="return confirm('Verifikasi sah tim ini dan kunci roster (Roster Lock)?')">
                                                <span class="fas fa-check me-1"></span>Verifikasi Sah
                                            </button>
                                        </form>
                                    @endif
                                @endif

                                @if($canConfirmPayment && $p->payment_channel === 'manual_organizer' && $p->status === 'pending_payment' && $p->payment_proof)
                                    <form action="{{ route($workspaceRoutePrefix.'teams.confirmManualPayment', [$event->id, $p->id]) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-warning text-dark" onclick="return confirm('Konfirmasi bahwa transfer bank manual telah masuk ke rekening panitia?')">
                                            Verifikasi Lunas
                                        </button>
                                    </form>
                                @endif

                                <div class="dropdown d-inline-block">
                                    <button class="btn btn-xs btn-falcon-default dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        Lainnya
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end fs-10">
                                        @if(isset($participantDocuments) && isset($participantDocuments[$p->id]))
                                            <li>
                                                <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalDocs-{{ $p->id }}">
                                                    <span class="fas fa-folder-open text-info me-2"></span>Berkas ({{ $docsCount }})
                                                </button>
                                            </li>
                                        @endif
                                        @if($canReviewTeams)
                                            <li>
                                                <button type="button" class="dropdown-item text-warning" data-bs-toggle="modal" data-bs-target="#modalRevision-{{ $p->id }}">
                                                    <span class="fas fa-undo me-2"></span>Minta Revisi
                                                </button>
                                            </li>
                                        @endif
                                        @if($canDeleteTeam && ! $isPaid && $p->status !== 'attended')
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="{{ route($workspaceRoutePrefix.'teams.destroy', [$event->id, $p->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tim [{{ $p->team_name }}]? Tim yang belum bayar akan dihapus dan tagihannya dibatalkan.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <span class="fas fa-trash-alt me-2"></span>Hapus Tim
                                                    </button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            @if($canReviewTeams)
                            <!-- Modal Minta Revisi -->
                            <div class="modal fade" id="modalRevision-{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog text-start">
                                    <form action="{{ route($workspaceRoutePrefix.'teams.requestRevision', [$event->id, $p->id]) }}" method="POST">
                                        @csrf
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h6 class="modal-title">Minta Revisi Berkas: {{ $p->team_name }}</h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body fs-10">
                                                <label class="form-label fw-bold" for="rev_notes_{{ $p->id }}">Catatan Kekurangan Berkas:</label>
                                                <textarea class="form-control form-control-sm" id="rev_notes_{{ $p->id }}" name="revision_notes" rows="3" required placeholder="Contoh: Foto kartu pelajar pemain no. 5 buram, mohon unggah ulang.">{{ $p->revision_notes }}</textarea>
                                                <small class="text-muted fs-11">Manajer tim akan menerima instruksi untuk memperbaiki berkas tanpa kehilangan antrean slot.</small>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-danger btn-sm">Kirim Permintaan Revisi</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            @endif
                            @if(isset($participantDocuments) && isset($participantDocuments[$p->id]))
                                @php
                                    $pDocs = $participantDocuments[$p->id];
                                    $pTeamDocs = $pDocs->where('documentable_type', \App\Modules\Event\Models\EventParticipant::class);
                                    $pAthleteDocs = $pDocs->where('documentable_type', \App\Models\User::class);
                                    $downloadRouteName = $workspace === 'admin' ? 'admin.events.workspace.teams.documents.download' : 'panel.organizer.teams.documents.download';
                                @endphp
                                <!-- Modal Berkas Pendaftaran -->
                                <div class="modal fade" id="modalDocs-{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg text-start">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h6 class="modal-title">
                                                    <span class="fas fa-folder-open text-primary me-2"></span>Berkas Pendaftaran: {{ $p->team_name }}
                                                </h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body fs-10">
                                                {{-- Dokumen Tim --}}
                                                <div class="mb-3">
                                                    <h6 class="fs-11 fw-bold text-success mb-2">
                                                        <span class="fas fa-users-cog me-1"></span>Dokumen Tim (1x per Tim)
                                                    </h6>
                                                    @if($pTeamDocs->isEmpty())
                                                        <p class="text-muted fs-11 fst-italic mb-0">Tidak ada dokumen tim yang dilampirkan.</p>
                                                    @else
                                                        <div class="list-group list-group-flush border rounded">
                                                            @foreach($pTeamDocs as $td)
                                                                <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                                                    <div>
                                                                        <span class="fw-bold text-dark">{{ $td->name }}</span>
                                                                        <span class="badge bg-100 text-dark border ms-1">{{ $td->category }}</span>
                                                                        <small class="text-muted d-block fs-11">Diunggah: {{ $td->created_at?->format('d/m/Y H:i') ?? '-' }}</small>
                                                                    </div>
                                                                    <a href="{{ route($downloadRouteName, [$event->id, $p->id, $td->id]) }}" class="btn btn-xs btn-outline-primary" target="_blank">
                                                                        <span class="fas fa-download me-1"></span>Unduh
                                                                    </a>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>

                                                {{-- Dokumen Atlet --}}
                                                <div>
                                                    <h6 class="fs-11 fw-bold text-primary mb-2">
                                                        <span class="fas fa-user-check me-1"></span>Dokumen Atlet Roster
                                                    </h6>
                                                    @if($pAthleteDocs->isEmpty())
                                                        <p class="text-muted fs-11 fst-italic mb-0">Tidak ada dokumen atlet yang tersaring.</p>
                                                    @else
                                                        <div class="list-group list-group-flush border rounded">
                                                            @foreach($pAthleteDocs as $ad)
                                                                @php
                                                                    $athleteMember = $p->members->firstWhere('user_id', $ad->documentable_id);
                                                                    $athleteName = $athleteMember?->user?->name ?? ('User #' . $ad->documentable_id);
                                                                @endphp
                                                                <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                                                    <div>
                                                                        <span class="fw-bold text-dark">{{ $ad->name }}</span>
                                                                        <span class="badge badge-subtle-primary ms-1">{{ $athleteName }}</span>
                                                                        @if($athleteMember?->jersey_number !== null)
                                                                            <span class="badge bg-200 text-dark">#{{ $athleteMember->jersey_number }}</span>
                                                                        @endif
                                                                        <small class="text-muted d-block fs-11">Status Vault: {{ ucfirst($ad->status) }}</small>
                                                                    </div>
                                                                    <a href="{{ route($downloadRouteName, [$event->id, $p->id, $ad->id]) }}" class="btn btn-xs btn-outline-primary" target="_blank">
                                                                        <span class="fas fa-download me-1"></span>Unduh
                                                                    </a>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr class="empty-row">
                        <td colspan="6" class="text-center py-4 text-600">
                            <span class="fas fa-users fs-6 d-block mb-2 text-400"></span>
                            Belum ada tim yang mendaftar pada filter ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 border-top py-2">
        <p class="mb-0 fs-10 text-center text-sm-start">
            Menampilkan {{ $participants->firstItem() ?? 0 }}–{{ $participants->lastItem() ?? 0 }} dari {{ number_format($participants->total(), 0, ',', '.') }} tim
        </p>
        @if($participants->hasPages())
        <div class="d-flex align-items-center">
            <a class="btn btn-sm btn-falcon-default me-1 {{ $participants->onFirstPage() ? 'disabled' : '' }}" href="{{ $participants->previousPageUrl() ?? '#' }}" title="Previous">
                <span class="fas fa-chevron-left"></span>
            </a>
            <span class="fs-10 text-600 px-2">Halaman {{ $participants->currentPage() }} / {{ $participants->lastPage() }}</span>
            <a class="btn btn-sm btn-falcon-default ms-1 {{ !$participants->hasMorePages() ? 'disabled' : '' }}" href="{{ $participants->nextPageUrl() ?? '#' }}" title="Next">
                <span class="fas fa-chevron-right"></span>
            </a>
        </div>
        @endif
    </div>
@endif
</div>

@if($activeTab === 'drafts')
<!-- Modal Konfirmasi Batalkan Draft -->
<div class="modal fade" id="modalCancelDraft" tabindex="-1" aria-labelledby="modalCancelDraftLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="cancelDraftForm" method="POST" action="#">
            @csrf
            @method('DELETE')
            <div class="modal-content">
                <div class="modal-header bg-body-tertiary">
                    <h5 class="modal-title fs-9 text-danger" id="modalCancelDraftLabel">
                        <span class="fas fa-ban me-2"></span>Batalkan Draft Pendaftaran Tim?
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body fs-10">
                    <p class="mb-2">Anda akan membatalkan draft tim <strong id="cancelDraftTeamName">-</strong>. Draft dan berkas sementara yang belum dikirim akan dihapus, serta kuota kategori komunitas akan kembali tersedia.</p>
                    <div>
                        <label class="form-label fw-semi-bold" for="cancelDraftReason">Alasan Pembatalan (Opsional)</label>
                        <textarea class="form-control form-control-sm" id="cancelDraftReason" name="reason" rows="2" maxlength="500" placeholder="Contoh: Komunitas tidak valid / tim mengundurkan diri sebelum submit."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-body-tertiary">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Kembali</button>
                    <button type="submit" class="btn btn-sm btn-danger">
                        <span class="fas fa-trash-alt me-1"></span>Ya, Batalkan Draft
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@if($activeTab === 'drafts')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('table-drafts-body');
    const searchInput = document.getElementById('draftSearchInput');
    const categoryFilter = document.getElementById('draftCategoryFilter');
    const statusFilter = document.getElementById('draftStatusFilter');
    const infoEl = document.getElementById('draftListInfo');
    const countHeaderEl = document.getElementById('draftsCountHeader');
    const tabBadgeEl = document.getElementById('draftsTabBadge');
    const prevBtn = document.getElementById('draftPaginationPrev');
    const nextBtn = document.getElementById('draftPaginationNext');
    const paginationList = document.getElementById('draftPaginationList');
    const loadingOverlay = document.getElementById('draftLoadingOverlay');
    const sortHeaders = document.querySelectorAll('#draftTeamsTable thead th.sort');

    let state = {
        page: {{ $drafts->currentPage() }},
        lastPage: {{ $drafts->lastPage() }},
        perPage: {{ $drafts->perPage() }},
        total: {{ $drafts->total() }},
        search: searchInput ? searchInput.value.trim() : '',
        category_id: categoryFilter ? categoryFilter.value : '',
        status: statusFilter ? statusFilter.value : '',
        sort: @json($draftSort),
        direction: @json($draftDirection)
    };

    let abortCtrl = null;
    let debounceTimer = null;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        const d = document.createElement('div');
        d.textContent = String(str);
        return d.innerHTML;
    }

    function renderPagination() {
        if (!paginationList) return;
        paginationList.innerHTML = '';

        const totalPages = state.lastPage;
        const current = state.page;
        if (totalPages <= 1) return;

        let startPage = Math.max(1, current - 2);
        let endPage = Math.min(totalPages, current + 2);

        if (current <= 3) {
            endPage = Math.min(totalPages, 5);
        }
        if (current >= totalPages - 2) {
            startPage = Math.max(1, totalPages - 4);
        }

        if (startPage > 1) {
            appendPageButton(1);
            if (startPage > 2) {
                appendEllipsis();
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            appendPageButton(i, i === current);
        }

        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                appendEllipsis();
            }
            appendPageButton(totalPages);
        }
    }

    function appendPageButton(pageNum, isActive = false) {
        const li = document.createElement('li');
        li.className = 'page-item' + (isActive ? ' active' : '');
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'page-link' + (isActive ? ' page' : '');
        btn.textContent = pageNum;
        btn.addEventListener('click', function () {
            if (state.page !== pageNum) {
                state.page = pageNum;
                fetchDrafts();
            }
        });
        li.appendChild(btn);
        paginationList.appendChild(li);
    }

    function appendEllipsis() {
        const li = document.createElement('li');
        li.className = 'page-item disabled';
        li.innerHTML = '<span class="page-link">&hellip;</span>';
        paginationList.appendChild(li);
    }

    function updateHeaderSortIcons() {
        sortHeaders.forEach(function (th) {
            const col = th.getAttribute('data-sort');
            const container = th.querySelector('.sort-icon-container');
            if (!container) return;
            if (col === state.sort) {
                container.innerHTML = (state.direction === 'desc')
                    ? '<span class="fas fa-sort-down fs-11 text-primary ms-1"></span>'
                    : '<span class="fas fa-sort-up fs-11 text-primary ms-1"></span>';
            } else {
                container.innerHTML = '<span class="fas fa-sort fs-11 text-400 ms-1"></span>';
            }
        });
    }

    function renderRows(items) {
        const mobileContainer = document.getElementById('draftsMobileCards');
        if (!tbody && !mobileContainer) return;
        if (!items || items.length === 0) {
            if (tbody) {
                tbody.innerHTML = `
                    <tr class="empty-row">
                        <td colspan="8" class="text-center py-4 text-600">
                            <span class="fas fa-file-pen fs-6 d-block mb-2 text-400"></span>
                            Belum ada tim dengan status draft pada filter ini.
                        </td>
                    </tr>
                `;
            }
            if (mobileContainer) {
                mobileContainer.innerHTML = `
                    <div class="text-center py-4 text-600 fs-10">
                        <span class="fas fa-file-pen fs-6 d-block mb-2 text-400"></span>
                        Belum ada tim dengan status draft pada filter ini.
                    </div>
                `;
            }
            return;
        }

        if (mobileContainer) {
            mobileContainer.innerHTML = items.map(function (d) {
                const missingBadgeHtml = d.community_missing
                    ? '<span class="badge badge-subtle-danger fs-11 ms-1">Tidak ditemukan</span>'
                    : '';
                const waInline = d.wa_url
                    ? ` &bull; <a href="${escapeHtml(d.wa_url)}" target="_blank" rel="noopener noreferrer" class="text-success text-decoration-none fw-semi-bold"><span class="fab fa-whatsapp me-1"></span>${escapeHtml(d.contact_phone)}</a>`
                    : '';
                const expiresInline = d.expires_at_formatted
                    ? ` &bull; Batas: ${escapeHtml(d.expires_at_formatted)}`
                    : '';
                const assistBtn = (d.can_assist && d.assist_url)
                    ? `<a href="${escapeHtml(d.assist_url)}" class="btn btn-sm btn-falcon-primary flex-grow-1"><span class="fas fa-hands-helping me-1"></span>Bantu Lengkapi</a>`
                    : '';
                const waBtn = d.wa_follow_up_url
                    ? `<a href="${escapeHtml(d.wa_follow_up_url)}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-falcon-default text-success"><span class="fab fa-whatsapp"></span></a>`
                    : '';
                const cancelBtn = (d.can_cancel && d.cancel_url)
                    ? `<button type="button" class="btn btn-sm btn-outline-danger" data-cancel-draft-btn data-cancel-url="${escapeHtml(d.cancel_url)}" data-draft-name="${escapeHtml(d.team_name)}" data-bs-toggle="modal" data-bs-target="#modalCancelDraft" title="Batalkan draft"><span class="fas fa-ban"></span></button>`
                    : '';

                return `
                    <div class="border-bottom p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div class="min-w-0">
                                <a class="fw-bold text-900 text-decoration-none d-block text-break" href="${escapeHtml(d.inspection_url)}">${escapeHtml(d.team_name)}</a>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <span class="badge badge-subtle-secondary fs-11">${escapeHtml(d.category_name)}</span>
                                    <span class="badge rounded-pill badge-subtle-dark fs-11">${escapeHtml(d.members_count)} Pemain</span>
                                </div>
                            </div>
                            <span class="badge rounded-pill badge-subtle-${escapeHtml(d.status_badge_type)} fs-11 flex-shrink-0">${escapeHtml(d.status_label)}</span>
                        </div>
                        <div class="fs-11 text-700 mt-2">
                            <div class="fw-semi-bold text-900">${escapeHtml(d.community_name)} ${missingBadgeHtml}</div>
                            <div class="text-600">PIC: ${escapeHtml(d.contact_person)}${waInline}</div>
                            <div class="text-600 mt-1">Dibuat: ${escapeHtml(d.created_at_formatted)}${expiresInline}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-2 pt-2 border-top">
                            ${assistBtn}
                            <a href="${escapeHtml(d.inspection_url)}" class="btn btn-sm btn-falcon-default"><span class="fas fa-eye me-1"></span>Lihat</a>
                            ${waBtn}
                            ${cancelBtn}
                        </div>
                    </div>
                `;
            }).join('');
        }

        if (!tbody) return;

        tbody.innerHTML = items.map(function (d) {
            const userMeta = d.user_email
                ? `${escapeHtml(d.user_name)} (${escapeHtml(d.user_email)})`
                : escapeHtml(d.user_name);

            const waPhoneHtml = d.wa_url
                ? `<a href="${escapeHtml(d.wa_url)}" target="_blank" rel="noopener noreferrer" class="text-success text-decoration-none fs-11"><span class="fab fa-whatsapp me-1"></span>${escapeHtml(d.contact_phone)}</a>`
                : '<small class="text-600 fs-11">-</small>';

            const expiresHtml = d.expires_at_formatted
                ? `<small class="text-600 fs-11">Batas: ${escapeHtml(d.expires_at_formatted)}</small>`
                : '';

            const missingBadgeHtml = d.community_missing
                ? '<span class="badge badge-subtle-danger fs-11 ms-1" title="Komunitas tidak lagi ditemukan di database">Komunitas tidak ditemukan</span>'
                : '';

            const followUpHtml = [
                (d.can_assist && d.assist_url)
                    ? `<a href="${escapeHtml(d.assist_url)}" class="btn btn-xs btn-falcon-primary" title="Bantu lengkapi data, berkas, roster & daftarkan tim"><span class="fas fa-hands-helping me-1"></span>Bantu Lengkapi</a>`
                    : '',
                `<a href="${escapeHtml(d.inspection_url)}" class="btn btn-xs btn-falcon-default"><span class="fas fa-eye me-1"></span>Lihat</a>`,
                d.wa_follow_up_url
                    ? `<a href="${escapeHtml(d.wa_follow_up_url)}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-falcon-default text-success" title="Hubungi PIC via WhatsApp"><span class="fab fa-whatsapp me-1"></span>Hubungi PIC</a>`
                    : '',
                (d.can_cancel && d.cancel_url)
                    ? `<button type="button" class="btn btn-xs btn-outline-danger" data-cancel-draft-btn data-cancel-url="${escapeHtml(d.cancel_url)}" data-draft-name="${escapeHtml(d.team_name)}" data-bs-toggle="modal" data-bs-target="#modalCancelDraft" title="Batalkan draft tim ini"><span class="fas fa-ban me-1"></span>Batalkan</button>`
                    : ''
            ].filter(Boolean).join(' ');

            return `
                <tr class="btn-reveal-trigger">
                    <td class="align-middle ps-3">
                        <a class="fw-semi-bold d-block text-decoration-none text-900" href="${escapeHtml(d.inspection_url)}">${escapeHtml(d.team_name)}</a>
                        <small class="text-600 fs-11">Draft: ${escapeHtml(d.id_short)}...</small>
                    </td>
                    <td class="align-middle text-nowrap"><span class="badge badge-subtle-secondary">${escapeHtml(d.category_name)}</span></td>
                    <td class="align-middle">
                        <div class="fw-semi-bold text-900">${escapeHtml(d.community_name)} ${missingBadgeHtml}</div>
                        <small class="text-600 fs-11">${userMeta}</small>
                    </td>
                    <td class="align-middle text-nowrap">
                        <div class="fw-semi-bold text-900">${escapeHtml(d.contact_person)}</div>
                        ${waPhoneHtml}
                    </td>
                    <td class="align-middle text-center text-nowrap">
                        <span class="badge rounded-pill badge-subtle-secondary">${escapeHtml(d.members_count)} Pemain</span>
                    </td>
                    <td class="align-middle text-center text-nowrap">
                        <span class="badge rounded-pill badge-subtle-${escapeHtml(d.status_badge_type)}">${escapeHtml(d.status_label)}</span>
                    </td>
                    <td class="align-middle text-nowrap">
                        <div>${escapeHtml(d.created_at_formatted)}</div>
                        ${expiresHtml}
                    </td>
                    <td class="align-middle text-end pe-3 text-nowrap"><div class="d-inline-flex gap-1 align-items-center">${followUpHtml}</div></td>
                </tr>
            `;
        }).join('');
    }

    function syncDraftExportLinks() {
        const excludeExpiredEl = document.getElementById('exportExcludeExpired');
        const excludeExpired = excludeExpiredEl ? excludeExpiredEl.checked : false;
        document.querySelectorAll('.draft-export-link').forEach(function (link) {
            const url = new URL(link.href, window.location.origin);
            url.searchParams.set('tab', 'drafts');
            if (state.search) url.searchParams.set('search', state.search); else url.searchParams.delete('search');
            if (state.category_id) url.searchParams.set('category_id', state.category_id); else url.searchParams.delete('category_id');
            if (state.status) url.searchParams.set('status', state.status); else url.searchParams.delete('status');
            if (excludeExpired) url.searchParams.set('exclude_expired', '1'); else url.searchParams.delete('exclude_expired');
            link.href = url.toString();
        });
    }

    const exportExcludeExpiredEl = document.getElementById('exportExcludeExpired');
    if (exportExcludeExpiredEl) {
        exportExcludeExpiredEl.addEventListener('change', syncDraftExportLinks);
    }

    function syncBrowserUrl() {
        syncDraftExportLinks();
        const url = new URL(window.location.href);
        url.searchParams.set('tab', 'drafts');
        if (state.search) url.searchParams.set('search', state.search); else url.searchParams.delete('search');
        if (state.category_id) url.searchParams.set('category_id', state.category_id); else url.searchParams.delete('category_id');
        if (state.status) url.searchParams.set('status', state.status); else url.searchParams.delete('status');
        if (state.sort && state.sort !== 'created_at') url.searchParams.set('sort', state.sort); else url.searchParams.delete('sort');
        if (state.direction && state.direction !== 'desc') url.searchParams.set('direction', state.direction); else url.searchParams.delete('direction');
        if (state.page > 1) url.searchParams.set('drafts_page', String(state.page)); else url.searchParams.delete('drafts_page');
        window.history.replaceState({}, '', url.toString());
    }

    function fetchDrafts() {
        if (abortCtrl) {
            abortCtrl.abort();
        }
        abortCtrl = new AbortController();

        if (loadingOverlay) {
            loadingOverlay.classList.remove('d-none');
            loadingOverlay.classList.add('d-flex');
        }

        const params = new URLSearchParams({
            tab: 'drafts',
            drafts_page: state.page,
            per_page: state.perPage,
            search: state.search,
            category_id: state.category_id,
            status: state.status,
            sort: state.sort,
            direction: state.direction
        });

        fetch('{{ route($workspaceRoutePrefix.'teams.index', $event->id) }}?' + params.toString(), {
            signal: abortCtrl.signal,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function (res) {
            if (!res.ok) throw new Error('Network error');
            return res.json();
        })
        .then(function (res) {
            state.total = res.total;
            state.lastPage = res.last_page;
            state.page = res.current_page;

            renderRows(res.data);

            const totalFormatted = new Intl.NumberFormat('id-ID').format(res.total);
            if (infoEl) {
                infoEl.textContent = `Menampilkan ${res.from || 0} sampai ${res.to || 0} dari ${totalFormatted} draft tim`;
            }
            if (countHeaderEl) {
                countHeaderEl.textContent = totalFormatted;
            }
            if (tabBadgeEl) {
                tabBadgeEl.textContent = totalFormatted;
            }

            if (prevBtn) {
                prevBtn.disabled = (state.page <= 1);
            }
            if (nextBtn) {
                nextBtn.disabled = (state.page >= state.lastPage);
            }

            renderPagination();
            updateHeaderSortIcons();
            syncBrowserUrl();
        })
        .catch(function (err) {
            if (err.name !== 'AbortError') {
                console.error('Fetch drafts error:', err);
            }
        })
        .finally(function () {
            if (loadingOverlay) {
                loadingOverlay.classList.add('d-none');
                loadingOverlay.classList.remove('d-flex');
            }
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function (e) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                state.search = e.target.value.trim();
                state.page = 1;
                fetchDrafts();
            }, 250);
        });
    }

    if (categoryFilter) {
        categoryFilter.addEventListener('change', function (e) {
            state.category_id = e.target.value;
            state.page = 1;
            fetchDrafts();
        });
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', function (e) {
            state.status = e.target.value;
            state.page = 1;
            fetchDrafts();
        });
    }

    sortHeaders.forEach(function (th) {
        th.addEventListener('click', function () {
            const col = th.getAttribute('data-sort');
            if (!col) return;
            if (state.sort === col) {
                state.direction = (state.direction === 'asc') ? 'desc' : 'asc';
            } else {
                state.sort = col;
                state.direction = 'asc';
            }
            state.page = 1;
            fetchDrafts();
        });
    });

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            if (state.page > 1) {
                state.page--;
                fetchDrafts();
            }
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            if (state.page < state.lastPage) {
                state.page++;
                fetchDrafts();
            }
        });
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-cancel-draft-btn]');
        if (!btn) return;
        const form = document.getElementById('cancelDraftForm');
        const nameEl = document.getElementById('cancelDraftTeamName');
        const reasonEl = document.getElementById('cancelDraftReason');
        if (form) form.setAttribute('action', btn.getAttribute('data-cancel-url') || '#');
        if (nameEl) nameEl.textContent = btn.getAttribute('data-draft-name') || 'Tanpa Nama';
        if (reasonEl) reasonEl.value = '';
    });

    renderPagination();
    updateHeaderSortIcons();
});
</script>
@endpush
@endif
