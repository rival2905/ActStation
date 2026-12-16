@php
    $workspace ??= 'organizer';
    $workspaceRoutePrefix = $workspace === 'admin' ? 'admin.events.workspace.' : 'panel.organizer.';
    $manageRoute = $workspace === 'admin' ? $workspaceRoutePrefix.'manage' : $workspaceRoutePrefix.'events.manage';
    $filters ??= [];
    $draftSort ??= 'created_at';
    $draftDirection ??= 'desc';
@endphp
@extends($workspace === 'admin' ? 'layouts.app' : 'layouts.panel')

@section('title', 'Pemeriksaan & Manajemen Tim — ' . $event->title)

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <div class="row flex-between-center">
            <div class="col-md">
                <div class="d-flex align-items-center">
                    <a href="{{ route($manageRoute, $event->id) }}" class="btn btn-sm btn-outline-secondary me-3">
                        <span class="fas fa-arrow-left"></span>
                    </a>
                    <div>
                        <h5 class="mb-0">Pemeriksaan Tim & Roster: {{ $event->title }}</h5>
                        <small class="text-muted">Verifikasi kelengkapan berkas, minta revisi, rekonsiliasi transfer manual, dan kunci susunan pemain (Roster Lock).</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@include('events._workspace_nav', ['event' => $event, 'workspace' => $workspace, 'activeTab' => 'teams'])

<div class="alert alert-light border fs-10" role="note"><strong>Periksa tim yang sudah dikirim.</strong> Draft Pendaftaran masih diisi pengurus dan belum menjadi peserta resmi. Buka pemeriksaan tim untuk melihat berkas; konfirmasi pembayaran tidak menggantikan pemeriksaan kelayakan.</div>

<ul class="nav nav-tabs mb-3" id="teamManagementTabs">
    <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'registered' ? 'active fw-bold' : '' }}" href="{{ route($workspaceRoutePrefix.'teams.index', array_merge(['event' => $event->id], request()->only('category_id'), ['tab' => 'registered'])) }}">
            <span class="fas fa-users me-1"></span>Tim Terdaftar
            <span class="badge bg-primary ms-1">{{ $participants->total() }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'drafts' ? 'active fw-bold' : '' }}" href="{{ route($workspaceRoutePrefix.'teams.index', array_merge(['event' => $event->id], request()->only('category_id'), ['tab' => 'drafts'])) }}">
            <span class="fas fa-file-pen me-1"></span>Draft Pendaftaran
            <span class="badge {{ $drafts->total() > 0 ? 'bg-warning text-dark' : 'bg-secondary' }} ms-1" id="draftsTabBadge">{{ $drafts->total() }}</span>
        </a>
    </li>
</ul>

@if($activeTab === 'drafts')
<div class="card mb-3" id="draftTeamsTableContainer">
    <div class="card-header">
        <div class="row flex-between-center g-2">
            <div class="col-12 col-md-auto d-flex align-items-center pe-0">
                <h5 class="fs-9 mb-0 text-nowrap py-1">Daftar Tim Status Draft (<span id="draftsCountHeader">{{ $drafts->total() }}</span> Tim)</h5>
            </div>
            <div class="col-12 col-md-auto ms-auto text-end ps-0">
                <div class="d-flex flex-wrap align-items-center justify-content-end gap-1 gap-sm-2">
                    <form class="d-inline-block" onsubmit="return false;">
                        <div class="input-group input-group-sm" style="width: 13.5rem;">
                            <input class="form-control shadow-none search border-end-0" type="search" id="draftSearchInput" placeholder="Cari tim, PIC, komunitas..." aria-label="search" value="{{ $filters['search'] ?? '' }}" autocomplete="off" />
                            <span class="input-group-text bg-white border-start-0 text-600"><span class="fa fa-search fs-10"></span></span>
                        </div>
                    </form>
                    <select class="form-select form-select-sm" id="draftCategoryFilter" aria-label="Filter kategori" style="max-width: 10.5rem;">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}" {{ ($filters['category_id'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <select class="form-select form-select-sm" id="draftStatusFilter" aria-label="Filter status" style="max-width: 10.5rem;">
                        <option value="">Semua Status Draft</option>
                        <option value="draft_active" {{ ($filters['status'] ?? '') === 'draft_active' ? 'selected' : '' }}>Sedang Mengisi (Aktif)</option>
                        <option value="draft_expired" {{ ($filters['status'] ?? '') === 'draft_expired' ? 'selected' : '' }}>Kadaluarsa</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body p-0 position-relative">
        <div id="draftLoadingOverlay" class="position-absolute top-0 start-0 w-100 h-100 d-none justify-content-center align-items-center bg-white bg-opacity-75 z-2" style="min-height: 200px;">
            <div class="spinner-border spinner-border-sm text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 overflow-hidden" id="draftTeamsTable">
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
                        $teamName = $d->payload['team_name'] ?? 'Tanpa Nama';
                        $comm = $draftCommunities[$d->community_id] ?? null;
                        $contactPerson = $d->payload['contact_person'] ?? $d->user?->name ?? '-';
                        $contactPhone = $d->payload['contact_phone'] ?? $d->user?->phone_number ?? '-';
                        $members = $d->payload['members'] ?? [];
                        $isExpired = $d->isExpired();
                        $waDigits = ($contactPhone && $contactPhone !== '-') ? preg_replace('/[^0-9]/', '', $contactPhone) : '';
                    @endphp
                    <tr class="btn-reveal-trigger">
                        <td class="align-middle ps-3">
                            <a class="fw-semi-bold d-block text-decoration-none" href="{{ route($workspaceRoutePrefix.'teams.inspection.show', ['event' => $event->id, 'kind' => 'draft', 'id' => $d->id]) }}">{{ $teamName }}</a>
                            <small class="text-600 fs-11">Draft: {{ substr($d->id, 0, 8) }}...</small>
                        </td>
                        <td class="align-middle text-nowrap">{{ $d->category?->name ?? '-' }}</td>
                        <td class="align-middle">
                            <div class="fw-semi-bold">{{ $comm?->name ?? 'Komunitas #' . $d->community_id }}</div>
                            <small class="text-600 fs-11">{{ $d->user?->name ?? '-' }}@if($d->user?->email) ({{ $d->user->email }})@endif</small>
                        </td>
                        <td class="align-middle text-nowrap">
                            <div class="fw-semi-bold">{{ $contactPerson }}</div>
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
                            @if($waDigits !== '')
                                <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Halo ' . $contactPerson . ', kami dari panitia ' . $event->title . ' ingin menanyakan kelanjutan pendaftaran tim ' . $teamName . '.') }}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-falcon-default text-success" title="Hubungi PIC via WhatsApp">
                                    <span class="fab fa-whatsapp me-1"></span>Hubungi PIC
                                </a>
                            @else
                                <span class="text-400">-</span>
                            @endif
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
    <div class="card-footer d-flex align-items-center justify-content-between border-top py-2">
        <p class="mb-0 fs-10">
            <span class="d-none d-sm-inline-block" id="draftListInfo">
                Menampilkan {{ $drafts->firstItem() ?? 0 }} sampai {{ $drafts->lastItem() ?? 0 }} dari {{ number_format($drafts->total(), 0, ',', '.') }} draft tim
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
</div>
@else
<div class="card mb-3" id="registeredTeamsTableContainer">
    <div class="card-header">
        <div class="row flex-between-center g-2">
            <div class="col-12 col-md-auto d-flex align-items-center pe-0">
                <h5 class="fs-9 mb-0 text-nowrap py-1">Daftar Tim Pendaftar ({{ $participants->total() }} Tim)</h5>
            </div>
            <div class="col-12 col-md-auto ms-auto text-end ps-0">
                <form method="GET" action="{{ route($workspaceRoutePrefix.'teams.index', $event->id) }}" class="d-flex flex-wrap align-items-center justify-content-end gap-1 gap-sm-2">
                    <input type="hidden" name="tab" value="registered">
                    <div class="input-group input-group-sm" style="width: 13.5rem;">
                        <input class="form-control shadow-none search border-end-0" type="search" name="search" placeholder="Cari tim, PIC, kategori..." aria-label="search" value="{{ $filters['search'] ?? '' }}" autocomplete="off" />
                        <button class="input-group-text bg-white border-start-0 text-600" type="submit" title="Cari"><span class="fa fa-search fs-10"></span></button>
                    </div>
                    <select class="form-select form-select-sm" aria-label="Filter kategori" name="category_id" onchange="this.form.submit()" style="max-width: 10.5rem;">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}" {{ request('category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <select class="form-select form-select-sm" aria-label="Filter status" name="status" onchange="this.form.submit()" style="max-width: 11.5rem;">
                        <option value="">Semua Status</option>
                        <option value="registered" {{ request('status') === 'registered' ? 'selected' : '' }}>Menunggu pemeriksaan</option>
                        <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Terkonfirmasi · roster terkunci</option>
                        <option value="pending_payment" {{ request('status') === 'pending_payment' ? 'selected' : '' }}>Menunggu pembayaran</option>
                        <option value="revision_needed" {{ request('status') === 'revision_needed' ? 'selected' : '' }}>Perlu revisi</option>
                        <option value="waiting_list" {{ request('status') === 'waiting_list' ? 'selected' : '' }}>Daftar tunggu</option>
                    </select>
                </form>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 overflow-hidden">
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="pe-1 align-middle white-space-nowrap ps-3">Nama Tim</th>
                        <th class="pe-1 align-middle white-space-nowrap">Kategori</th>
                        <th class="pe-1 align-middle white-space-nowrap">PIC &amp; WhatsApp</th>
                        <th class="pe-1 align-middle white-space-nowrap">Roster Pemain</th>
                        <th class="pe-1 align-middle white-space-nowrap">Metode Bayar</th>
                        <th class="pe-1 align-middle white-space-nowrap text-center">Status</th>
                        <th class="text-end pe-3 align-middle white-space-nowrap">Aksi Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="list">
                    @forelse($participants as $p)
                    <tr class="btn-reveal-trigger">
                        <td class="align-middle ps-3">
                            <a class="fw-semi-bold d-block text-decoration-none" href="{{ route($workspaceRoutePrefix.'teams.inspection.show', ['event' => $event->id, 'kind' => 'participant', 'id' => $p->id]) }}">{{ $p->team_name }}</a>
                            <small class="text-600 fs-11">{{ strtoupper($p->registrant_type) }}</small>
                        </td>
                        <td class="align-middle text-nowrap">{{ $p->category?->name ?? '-' }}</td>
                        <td class="align-middle text-nowrap">
                            <div class="fw-semi-bold">{{ $p->contact_person }}</div>
                            <small class="text-600 fs-11"><span class="fab fa-whatsapp text-success me-1"></span>{{ $p->contact_phone }}</small>
                        </td>
                        <td class="align-middle">
                            <span class="badge rounded-pill badge-subtle-dark">{{ $p->members->count() }} Pemain</span>
                            @php $captain = $p->members->firstWhere('is_captain', true); @endphp
                            @if($captain)
                                <div class="fs-11 text-600 mt-1">C: {{ $captain->user?->name ?? 'User #' . $captain->user_id }} (#{{ $captain->jersey_number }})</div>
                            @endif
                        </td>
                        <td class="align-middle text-nowrap">
                            <span class="badge rounded-pill bg-100 text-dark border">{{ strtoupper(str_replace('_', ' ', $p->payment_channel)) }}</span>
                            @if($p->payment_proof)
                                <a href="{{ asset('storage/' . $p->payment_proof) }}" target="_blank" class="d-block fs-11 text-primary mt-1">
                                    <span class="fas fa-file-image me-1"></span>Lihat Bukti Transfer
                                </a>
                            @endif
                        </td>
                        <td class="align-middle text-center text-nowrap">
                            @php
                                $badgeClass = match($p->status) {
                                    'confirmed' => 'success',
                                    'pending_payment' => 'warning',
                                    'waiting_list' => 'info',
                                    'revision_needed' => 'danger',
                                    'cancelled' => 'secondary',
                                    default => 'primary',
                                };
                            @endphp
                            <span class="badge rounded-pill badge-subtle-{{ $badgeClass }}">{{ strtoupper(str_replace('_', ' ', $p->status)) }}</span>
                            @if($p->status === 'waiting_list')
                                <small class="text-600 d-block fs-11">#{{ $p->waiting_list_order }}</small>
                            @endif
                        </td>
                        <td class="align-middle text-end pe-3">
                            @php
                                $isPaid = in_array($p->id, $paidParticipantIds ?? [], true) || ! empty($p->payment_verified_at);
                                $committeeAccess = app(\App\Modules\Event\Services\EventCommitteeAccess::class);
                                $canReviewTeams = $workspace === 'admin' || $committeeAccess->allows($event, auth()->user(), 'teams.review');
                                $canConfirmPayment = $workspace === 'admin' || $committeeAccess->allows($event, auth()->user(), 'payments.confirm');
                                $canDeleteTeam = $workspace === 'admin' || $committeeAccess->owner($event, auth()->user());
                            @endphp
                            <div class="d-inline-flex gap-1 align-items-center">
                                @if($canReviewTeams)
                                @if(in_array($p->status, ['registered', 'revision_needed', 'waiting_list'], true) && (float) ($p->category?->registration_fee ?? 0) > 0 && ($p->category?->registration_flow ?? 'screening_first') === 'screening_first')
                                <form action="{{ route($workspaceRoutePrefix.'teams.verify', [$event->id, $p->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-primary" onclick="return confirm('Loloskan berkas tim ini dan terbitkan invoice tagihan pembayaran?')">
                                        <span class="fas fa-file-invoice-dollar me-1"></span>Loloskan &amp; Terbitkan Tagihan
                                    </button>
                                </form>
                                @elseif(in_array($p->status, ['registered', 'revision_needed', 'verified'], true) || ($p->status === 'waiting_list' && $p->category?->registration_flow === 'screening_first'))
                                <form action="{{ route($workspaceRoutePrefix.'teams.verify', [$event->id, $p->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-success" onclick="return confirm('Verifikasi sah tim ini dan kunci roster (Roster Lock)?')">
                                        <span class="fas fa-check me-1"></span>Verifikasi Sah
                                    </button>
                                </form>
                                @endif
                                @endif
                                @if($canConfirmPayment && $p->payment_channel === 'manual_organizer' && $p->status === 'pending_payment' && $p->payment_proof)
                                <form action="{{ route($workspaceRoutePrefix.'teams.confirmManualPayment', [$event->id, $p->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-warning text-dark" onclick="return confirm('Konfirmasi bahwa transfer bank manual telah masuk ke rekening panitia?')">
                                        Verifikasi Lunas
                                    </button>
                                </form>
                                @endif

                                @if(isset($participantDocuments) && isset($participantDocuments[$p->id]))
                                <button type="button" class="btn btn-xs btn-outline-info" data-bs-toggle="modal" data-bs-target="#modalDocs-{{ $p->id }}" title="Lihat dan unduh berkas turnamen tim">
                                    <span class="fas fa-folder-open me-1"></span>Berkas ({{ $participantDocuments[$p->id]->count() }})
                                </button>
                                @endif

                                @if($canReviewTeams)
                                <button type="button" class="btn btn-xs btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalRevision-{{ $p->id }}">
                                    Minta Revisi
                                </button>
                                @endif
                                @if($canDeleteTeam && ! $isPaid && $p->status !== 'attended')
                                <form action="{{ route($workspaceRoutePrefix.'teams.destroy', [$event->id, $p->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tim [{{ $p->team_name }}]? Tim yang belum bayar akan dihapus dan tagihannya dibatalkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger" title="Hapus Tim (Belum Bayar)">
                                        <span class="fas fa-trash-alt me-1"></span>Hapus
                                    </button>
                                </form>
                                @else
                                <span class="badge rounded-pill badge-subtle-success fs-11" title="Tim sudah bayar lunas atau hadir, tidak dapat dihapus">
                                    <span class="fas fa-lock me-1"></span>Lunas
                                </span>
                                @endif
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
                        <td colspan="7" class="text-center py-4 text-600">
                            <span class="fas fa-users fs-6 d-block mb-2 text-400"></span>
                            Belum ada tim yang mendaftar pada filter ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer d-flex align-items-center justify-content-between border-top py-2">
        <p class="mb-0 fs-10">
            <span class="d-none d-sm-inline-block">
                Menampilkan {{ $participants->firstItem() ?? 0 }} sampai {{ $participants->lastItem() ?? 0 }} dari {{ number_format($participants->total(), 0, ',', '.') }} tim
            </span>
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
        if (!tbody) return;
        if (!items || items.length === 0) {
            tbody.innerHTML = `
                <tr class="empty-row">
                    <td colspan="8" class="text-center py-4 text-600">
                        <span class="fas fa-file-pen fs-6 d-block mb-2 text-400"></span>
                        Belum ada tim dengan status draft pada filter ini.
                    </td>
                </tr>
            `;
            return;
        }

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

            const followUpHtml = d.wa_follow_up_url
                ? `<a href="${escapeHtml(d.wa_follow_up_url)}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-falcon-default text-success" title="Hubungi PIC via WhatsApp"><span class="fab fa-whatsapp me-1"></span>Hubungi PIC</a>`
                : '<span class="text-400">-</span>';

            return `
                <tr class="btn-reveal-trigger">
                    <td class="align-middle ps-3">
                        <a class="fw-semi-bold d-block text-decoration-none" href="${escapeHtml(d.inspection_url)}">${escapeHtml(d.team_name)}</a>
                        <small class="text-600 fs-11">Draft: ${escapeHtml(d.id_short)}...</small>
                    </td>
                    <td class="align-middle text-nowrap">${escapeHtml(d.category_name)}</td>
                    <td class="align-middle">
                        <div class="fw-semi-bold">${escapeHtml(d.community_name)}</div>
                        <small class="text-600 fs-11">${userMeta}</small>
                    </td>
                    <td class="align-middle text-nowrap">
                        <div class="fw-semi-bold">${escapeHtml(d.contact_person)}</div>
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
                    <td class="align-middle text-end pe-3 text-nowrap">${followUpHtml}</td>
                </tr>
            `;
        }).join('');
    }

    function syncBrowserUrl() {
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

    renderPagination();
    updateHeaderSortIcons();
});
</script>
@endpush
@endif
