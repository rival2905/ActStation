@php
    $workspaceRoutePrefix = $workspace === 'admin' ? 'admin.events.workspace.' : 'panel.organizer.';
    $roleLabels = [
        'player' => 'Atlet',
        'coach' => 'Coach',
        'head_coach' => 'Head Coach',
        'assistant_coach' => 'Assistant Coach',
        'manager' => 'Manajer',
        'official' => 'Official',
        'medical' => 'Tenaga Medis',
        'physio' => 'Fisioterapis',
        'staff' => 'Staf',
    ];
    $teamStatusBadge = match($team['status']) {
        'draft' => ['label' => 'Draft Pendaftaran', 'color' => 'secondary'],
        'registered' => ['label' => 'Menunggu Pemeriksaan', 'color' => 'primary'],
        'verified' => ['label' => 'Lolos Pemeriksaan', 'color' => 'info'],
        'confirmed' => ['label' => 'Terkonfirmasi · Terkunci', 'color' => 'success'],
        'attended' => ['label' => 'Hadir', 'color' => 'success'],
        'pending_payment' => ['label' => 'Menunggu Pembayaran', 'color' => 'warning'],
        'revision_needed' => ['label' => 'Perlu Revisi', 'color' => 'danger'],
        'waiting_list' => ['label' => 'Daftar Tunggu', 'color' => 'info'],
        'cancelled' => ['label' => 'Dibatalkan', 'color' => 'secondary'],
        default => ['label' => ucfirst(str_replace('_', ' ', (string) $team['status'])), 'color' => 'secondary'],
    };
    $isFreeCategory = (float) ($team['category_fee'] ?? 0) <= 0;
    $paymentChannelLabel = match($team['payment_channel'] ?? null) {
        'manual_organizer' => 'Transfer Manual',
        'gateway', 'midtrans', 'xendit', 'qris' => 'Payment Gateway',
        default => $isFreeCategory ? 'Gratis' : ucfirst(str_replace('_', ' ', (string) ($team['payment_channel'] ?: '-'))),
    };
    $waDigits = preg_replace('/[^0-9]/', '', (string) ($team['contact_phone'] ?? ''));
    if ($waDigits !== '' && str_starts_with($waDigits, '0')) {
        $waDigits = '62'.substr($waDigits, 1);
    }
    $firstAttentionIndex = collect($members)->search(function (array $m): bool {
        $ds = $m['doc_summary'] ?? ['pending' => 0, 'rejected' => 0, 'missing' => 0];

        return ($ds['rejected'] ?? 0) > 0 || ($ds['missing'] ?? 0) > 0 || ($ds['pending'] ?? 0) > 0;
    });
    $defaultOpenIndex = $firstAttentionIndex !== false ? $firstAttentionIndex : 0;
    $canApproveTeam = $kind === 'participant' && $canReview && (
        (in_array($team['status'], ['registered', 'revision_needed', 'waiting_list'], true)
            && ($team['category_fee'] ?? 0) > 0
            && ($team['registration_flow'] ?? 'screening_first') === 'screening_first')
        || in_array($team['status'], ['registered', 'revision_needed', 'verified'], true)
        || ($team['status'] === 'waiting_list' && ($team['registration_flow'] ?? '') === 'screening_first')
    );
    $isScreeningFee = ($team['category_fee'] ?? 0) > 0 && ($team['registration_flow'] ?? 'screening_first') === 'screening_first'
        && in_array($team['status'], ['registered', 'revision_needed', 'waiting_list'], true);
    $canShowRevisionBtn = $kind === 'participant' && ($canRequestRevision ?? false) && ! in_array($team['status'], ['confirmed', 'attended', 'cancelled'], true);
    $canShowManualPayBtn = $kind === 'participant' && ($canConfirmManualPayment ?? false)
        && ($team['payment_channel'] ?? null) === 'manual_organizer'
        && $team['status'] === 'pending_payment'
        && ! empty($team['payment_proof']);
    $teamDocsSummary = $summary['team_docs'] ?? ['total' => count($documents), 'verified' => 0, 'pending' => 0, 'rejected' => 0, 'missing' => 0];
@endphp
@extends($workspace === 'admin' ? 'layouts.app' : 'layouts.panel')

@section('title', 'Detail Tim — '.$team['name'])

@section('content')
@include('events._workspace_nav', ['event' => $event, 'workspace' => $workspace, 'activeTab' => 'teams'])

{{-- Hero Header --}}
<div class="card mb-3 border-primary-subtle">
    <div class="card-body py-3">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div class="d-flex align-items-start gap-2 min-w-0">
                <a class="btn btn-sm btn-falcon-default flex-shrink-0 mt-1"
                    href="{{ route($workspaceRoutePrefix.'teams.index', ['event' => $event->id, 'tab' => $kind === 'draft' ? 'drafts' : 'registered']) }}"
                    title="Kembali ke daftar tim"
                    aria-label="Kembali ke daftar tim">
                    <span class="fas fa-arrow-left me-1" aria-hidden="true"></span>Kembali ke daftar tim
                </a>
                <div class="min-w-0">
                    <div class="text-primary fs-11 fw-semi-bold text-uppercase text-truncate">Pemeriksaan Tim &amp; Dokumen · {{ $event->title }}</div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                        <h1 class="fs-7 mb-0 text-break">{{ $team['name'] }}</h1>
                        <span class="badge rounded-pill badge-subtle-{{ $teamStatusBadge['color'] }}">{{ $teamStatusBadge['label'] }}</span>
                        @if($team['status'] === 'waiting_list' && ! empty($team['waiting_list_order']))
                            <span class="badge rounded-pill badge-subtle-secondary">#{{ $team['waiting_list_order'] }}</span>
                        @endif
                    </div>
                    <div class="text-muted fs-10 mt-1 d-flex flex-wrap align-items-center gap-2">
                        <span><span class="fas fa-tag me-1" aria-hidden="true"></span>{{ $team['category_name'] }}</span>
                        @if(! empty($team['community_name']))
                            <span>&middot;</span>
                            <span><span class="fas fa-users me-1" aria-hidden="true"></span>{{ $team['community_name'] }}</span>
                        @endif
                    </div>
                </div>
            </div>

            @if($kind === 'participant')
                <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                    @if($waDigits !== '')
                        <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Halo '.($team['contact_person'] ?: 'PIC').', kami dari panitia '.$event->title.' terkait pemeriksaan berkas tim '.$team['name'].'.') }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-sm btn-falcon-default text-success">
                            <span class="fab fa-whatsapp me-1" aria-hidden="true"></span>Hubungi PIC
                        </a>
                    @endif

                    @if($canShowRevisionBtn)
                        <button type="button" class="btn btn-sm btn-outline-warning text-dark" data-bs-toggle="modal" data-bs-target="#modalInspectionRevision">
                            <span class="fas fa-undo me-1" aria-hidden="true"></span>Minta Revisi
                        </button>
                    @endif

                    @if($canShowManualPayBtn)
                        <form action="{{ route($workspaceRoutePrefix.'teams.confirmManualPayment', [$event->id, $registration->id]) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-warning text-dark" onclick="return confirm('Konfirmasi bahwa transfer bank manual telah masuk ke rekening panitia?')">
                                <span class="fas fa-money-check-alt me-1" aria-hidden="true"></span>Verifikasi Lunas
                            </button>
                        </form>
                    @endif

                    @if($canApproveTeam)
                        <form action="{{ route($workspaceRoutePrefix.'teams.verify', [$event->id, $registration->id]) }}" method="POST" class="d-inline">
                            @csrf
                            @if($isScreeningFee)
                                <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Loloskan berkas tim ini dan terbitkan invoice tagihan pembayaran?')">
                                    <span class="fas fa-file-invoice-dollar me-1" aria-hidden="true"></span>Loloskan &amp; Tagihan
                                </button>
                            @else
                                <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Verifikasi sah tim ini dan kunci roster (Roster Lock)?')">
                                    <span class="fas fa-check-double me-1" aria-hidden="true"></span>Verifikasi Sah
                                </button>
                            @endif
                        </form>
                    @endif
                </div>
            @endif
        </div>

        @if(! empty($team['revision_notes']))
            <div class="alert alert-subtle-danger d-flex align-items-start gap-2 py-2 px-3 mt-3 mb-0 fs-10" role="note">
                <span class="fas fa-exclamation-triangle mt-1 flex-shrink-0" aria-hidden="true"></span>
                <div><strong>Catatan revisi terakhir:</strong> {{ $team['revision_notes'] }}</div>
            </div>
        @endif
    </div>
</div>

@if($kind === 'draft')
    <div class="alert alert-subtle-info d-flex align-items-start gap-2 py-2 px-3 mb-3 fs-10" role="note">
        <span class="fas fa-info-circle text-info mt-1 flex-shrink-0" aria-hidden="true"></span>
        <div>Draft hanya dapat dilihat. Verifikasi tersedia setelah pendaftaran dikirim. Data masih dapat berubah selama pengisian.</div>
    </div>
@elseif($canReview)
    <div class="alert alert-subtle-info d-flex align-items-start gap-2 py-2 px-3 mb-3 fs-10" role="note">
        <span class="fas fa-info-circle text-info mt-1 flex-shrink-0" aria-hidden="true"></span>
        <div>Verifikasi dokumen tidak menyetujui pendaftaran atau mengunci roster. Status dokumen vault pribadi dipakai bersama; perubahan juga terlihat pada pemakaian dokumen yang sama.</div>
    </div>
@endif

{{-- KPI Progress Strip --}}
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card h-100 border">
            <div class="card-body py-2 px-3">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fs-11 text-600">Progres Dokumen</span>
                    <span class="fs-11 fw-bold text-primary" data-kpi-percent>{{ $summary['progress_percent'] }}%</span>
                </div>
                <div class="fs-6 fw-bold text-900 lh-1 mt-1">
                    <span data-kpi-verified>{{ $summary['verified_docs'] }}</span> / <span data-kpi-total>{{ $summary['total_docs'] }}</span>
                </div>
                <div class="progress mt-2" style="height: 5px;">
                    <div class="progress-bar bg-success" role="progressbar" data-kpi-progress-bar style="width: {{ $summary['progress_percent'] }}%" aria-valuenow="{{ $summary['progress_percent'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <button type="button" class="card h-100 w-100 text-start border btn-reveal-trigger bg-body" data-athlete-filter-trigger="pending">
            <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar avatar-l bg-subtle-warning rounded d-flex align-items-center justify-content-center flex-shrink-0">
                        <span class="fas fa-hourglass-half text-warning fs-9" aria-hidden="true"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="fs-11 text-600 text-truncate">Menunggu Pemeriksaan</div>
                        <div class="fs-6 fw-bold text-900 lh-1 mt-1" data-kpi-pending>{{ $summary['pending_docs'] }}</div>
                    </div>
                </div>
            </div>
        </button>
    </div>
    <div class="col-6 col-lg-3">
        <button type="button" class="card h-100 w-100 text-start border btn-reveal-trigger bg-body" data-athlete-filter-trigger="issues">
            <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar avatar-l bg-subtle-danger rounded d-flex align-items-center justify-content-center flex-shrink-0">
                        <span class="fas fa-exclamation-circle text-danger fs-9" aria-hidden="true"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="fs-11 text-600 text-truncate">Ditolak / Belum Ada</div>
                        <div class="fs-10 fw-bold text-900 mt-1">
                            <span class="text-danger"><span data-kpi-rejected>{{ $summary['rejected_docs'] }}</span> ditolak</span>
                            &middot;
                            <span class="text-600"><span data-kpi-missing>{{ $summary['missing_docs'] }}</span> kurang</span>
                        </div>
                    </div>
                </div>
            </div>
        </button>
    </div>
    <div class="col-6 col-lg-3">
        <button type="button" class="card h-100 w-100 text-start border btn-reveal-trigger bg-body" data-athlete-filter-trigger="all">
            <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar avatar-l bg-subtle-primary rounded d-flex align-items-center justify-content-center flex-shrink-0">
                        <span class="fas fa-users text-primary fs-9" aria-hidden="true"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="fs-11 text-600 text-truncate">Roster &amp; Pendukung</div>
                        <div class="fs-6 fw-bold text-900 lh-1 mt-1">
                            {{ count($members) }} Atlet
                            @if(! empty($team['min_roster']) || ! empty($team['max_roster']))
                                <span class="fs-11 fw-normal text-600">({{ $team['min_roster'] ?? 0 }}–{{ $team['max_roster'] ?? '∞' }})</span>
                            @endif
                        </div>
                        <div class="fs-11 text-600 mt-1">{{ count($personnel ?? []) }} Pendukung</div>
                    </div>
                </div>
            </div>
        </button>
    </div>
</div>

{{-- 2-Column Workspace --}}
<div class="row g-3 align-items-start">
    {{-- Left Sticky Sidebar --}}
    <div class="col-12 col-xl-4">
        <div class="position-xl-sticky" style="top: 4.75rem;">
            {{-- Profil Tim & PIC --}}
            <div class="card mb-3">
                <div class="card-header bg-body-tertiary py-2 px-3">
                    <h6 class="mb-0 fs-10 fw-bold">Profil Tim &amp; Kontak PIC</h6>
                </div>
                <div class="card-body p-3 fs-10">
                    <dl class="row mb-0 g-2">
                        <dt class="col-5 text-600 fw-normal">Komunitas</dt>
                        <dd class="col-7 mb-0 fw-semi-bold text-900 text-break">{{ $team['community_name'] ?: '-' }}</dd>

                        <dt class="col-5 text-600 fw-normal">Kategori</dt>
                        <dd class="col-7 mb-0">
                            <div class="fw-semi-bold text-900">{{ $team['category_name'] ?: '-' }}</div>
                            @if(! empty($team['min_age']) || ! empty($team['max_age']) || ! empty($team['category_gender']))
                                <div class="fs-11 text-600">
                                    @if(! empty($team['category_gender']))
                                        {{ ['male' => 'Putra', 'female' => 'Putri', 'mixed' => 'Campuran'][$team['category_gender']] ?? $team['category_gender'] }}
                                    @endif
                                    @if(! empty($team['min_age']) || ! empty($team['max_age']))
                                        · Usia {{ $team['min_age'] ?? '0' }}–{{ $team['max_age'] ?? '∞' }} thn
                                    @endif
                                </div>
                            @endif
                        </dd>

                        <dt class="col-5 text-600 fw-normal">PIC</dt>
                        <dd class="col-7 mb-0 fw-semi-bold text-900">{{ $team['contact_person'] ?: '-' }}</dd>

                        <dt class="col-5 text-600 fw-normal">Telepon PIC</dt>
                        <dd class="col-7 mb-0">
                            <div>{{ $team['contact_phone'] ?: '-' }}</div>
                            @if($waDigits !== '')
                                <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" class="fs-11 text-success text-decoration-none">
                                    <span class="fab fa-whatsapp me-1" aria-hidden="true"></span>Chat WhatsApp
                                </a>
                            @endif
                        </dd>

                        <dt class="col-5 text-600 fw-normal">{{ $kind === 'draft' ? 'Dibuat' : 'Didaftarkan' }}</dt>
                        <dd class="col-7 mb-0 text-800">{{ $team['registered_at'] ?: '-' }}</dd>

                        @if($kind === 'participant')
                            <dt class="col-5 text-600 fw-normal">Pembayaran</dt>
                            <dd class="col-7 mb-0">
                                <span class="badge rounded-pill {{ $isFreeCategory ? 'badge-subtle-success' : 'bg-100 text-dark border' }}">{{ $paymentChannelLabel }}</span>
                                @if(! empty($team['payment_verified_at']))
                                    <span class="badge rounded-pill badge-subtle-success ms-1">Lunas</span>
                                @endif
                                @if(! empty($team['payment_proof']))
                                    <div class="mt-1">
                                        <a href="{{ asset('storage/'.$team['payment_proof']) }}" target="_blank" rel="noopener" class="fs-11 text-primary">
                                            <span class="fas fa-file-image me-1" aria-hidden="true"></span>Lihat Bukti Transfer
                                        </a>
                                    </div>
                                @endif
                            </dd>
                        @endif
                    </dl>
                </div>
            </div>

            {{-- Dokumen Tim --}}
            <div class="card mb-3">
                <div class="card-header bg-body-tertiary py-2 px-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fs-10 fw-bold">Dokumen Tim</h6>
                    <span class="badge rounded-pill {{ ($teamDocsSummary['verified'] === $teamDocsSummary['total'] && $teamDocsSummary['total'] > 0) ? 'badge-subtle-success' : 'badge-subtle-secondary' }} fs-11" data-team-docs-badge>
                        {{ $teamDocsSummary['verified'] }}/{{ $teamDocsSummary['total'] }} Terverifikasi
                    </span>
                </div>
                <div class="card-body p-3">
                    @include('events.teams._documents', [
                        'documents' => $documents,
                        'documentOwner' => 'Dokumen Tim',
                        'documentOwnerId' => 'team',
                        'compactGrid' => false,
                    ])
                </div>
            </div>

            {{-- Pelatih & Tenaga Pendukung --}}
            <div class="card mb-3">
                <div class="card-header bg-body-tertiary py-2 px-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fs-10 fw-bold">Pelatih &amp; Tenaga Pendukung</h6>
                    <span class="badge rounded-pill badge-subtle-secondary fs-11">{{ count($personnel ?? []) }}</span>
                </div>
                <ul class="list-group list-group-flush fs-10">
                    @forelse(($personnel ?? []) as $person)
                        <li class="list-group-item px-3 py-2 d-flex flex-wrap gap-2 justify-content-between align-items-center">
                            <div class="min-w-0">
                                <div class="fw-semi-bold text-900 text-break">{{ $person['name'] }}</div>
                                <span class="badge badge-subtle-info fs-11">{{ $person['role_name'] }}</span>
                            </div>
                            @if(! empty($person['license_url']))
                                <div data-inspection-documents data-document-owner="{{ $person['name'] }}" class="d-flex flex-wrap gap-1">
                                    <button type="button" class="btn btn-xs btn-falcon-info" data-document-preview data-document-name="Lisensi {{ $person['role_name'] }}" data-download-url="{{ $person['license_url'] }}" data-bs-toggle="modal" data-bs-target="#inspection-document-modal">
                                        <span class="fas fa-eye me-1" aria-hidden="true"></span>Lihat lisensi
                                    </button>
                                    <a href="{{ $person['license_url'] }}" class="btn btn-xs btn-falcon-default">Unduh Lisensi</a>
                                </div>
                            @elseif(! empty($person['has_license']))
                                <span class="badge badge-subtle-success"><span class="fas fa-check-circle me-1"></span>Lisensi Diunggah</span>
                            @else
                                <span class="text-muted fs-11">Tanpa lisensi</span>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item px-3 py-3 text-muted text-center">Belum ada tenaga pendukung.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    {{-- Right Main Workspace: Athlete Roster & Verification --}}
    <div class="col-12 col-xl-8">
        <div class="card mb-3">
            <div class="card-header bg-body-tertiary py-2 px-3">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h6 class="mb-0 fs-10 fw-bold">Atlet ({{ count($members) }})</h6>
                        @if(count($members))
                            <span class="badge badge-subtle-secondary fs-11 fw-normal">Belum lengkap di atas</span>
                        @endif
                        <span class="fs-11 text-600" data-athlete-visible-count></span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <div class="input-group input-group-sm" style="width: 13.5rem;">
                            <input type="search" id="inspection-athlete-search" class="form-control shadow-none" placeholder="Cari nama / no. jersey..." aria-label="Cari atlet">
                            <span class="input-group-text bg-body text-600"><span class="fas fa-search fs-11" aria-hidden="true"></span></span>
                        </div>
                        <button type="button" class="btn btn-xs btn-falcon-default" data-expand-all-athletes>Buka Semua</button>
                        <button type="button" class="btn btn-xs btn-falcon-default" data-collapse-all-athletes>Tutup Semua</button>
                    </div>
                </div>

                @if(count($members))
                    <div class="d-flex flex-wrap gap-1 mt-2" role="group" aria-label="Filter status berkas atlet">
                        <button type="button" class="btn btn-xs btn-primary" data-athlete-filter="all">
                            Semua (<span data-filter-count="all">{{ count($members) }}</span>)
                        </button>
                        <button type="button" class="btn btn-xs btn-falcon-default" data-athlete-filter="pending">
                            Menunggu (<span data-filter-count="pending">{{ $summary['athletes']['pending'] }}</span>)
                        </button>
                        <button type="button" class="btn btn-xs btn-falcon-default" data-athlete-filter="issues">
                            Ditolak / Kurang (<span data-filter-count="issues">{{ $summary['athletes']['issues'] }}</span>)
                        </button>
                        <button type="button" class="btn btn-xs btn-falcon-default" data-athlete-filter="complete">
                            Lengkap (<span data-filter-count="complete">{{ $summary['athletes']['complete'] }}</span>)
                        </button>
                    </div>
                @endif
            </div>

            <div class="card-body p-3">
                @if(count($members))
                    <div data-athlete-list>
                    @foreach($members as $member)
                        @php
                            $ds = $member['doc_summary'] ?? ['total' => count($member['documents']), 'verified' => 0, 'pending' => 0, 'rejected' => 0, 'missing' => 0];
                            $athleteState = ($ds['rejected'] > 0 || $ds['missing'] > 0) ? 'issues' : ($ds['pending'] > 0 ? 'pending' : 'complete');
                            $athletePriority = $ds['rejected'] > 0 ? 0 : ($ds['pending'] > 0 ? 1 : ($ds['missing'] > 0 ? 2 : 3));
                            $athletePillColor = match($athleteState) {
                                'issues' => 'danger',
                                'pending' => 'warning',
                                default => 'success',
                            };
                            $athletePillText = match(true) {
                                $ds['total'] === 0 => 'Tidak ada syarat berkas',
                                $ds['rejected'] > 0 => "{$ds['rejected']} Ditolak · {$ds['verified']}/{$ds['total']}",
                                $ds['missing'] > 0 => "{$ds['missing']} Kurang · {$ds['verified']}/{$ds['total']}",
                                $ds['pending'] > 0 => "{$ds['verified']}/{$ds['total']} Terverifikasi",
                                default => "{$ds['verified']}/{$ds['total']} Lengkap",
                            };
                            $ageOutOfRange = $member['age'] !== null && (
                                ($team['min_age'] !== null && $member['age'] < (int) $team['min_age'])
                                || ($team['max_age'] !== null && $member['age'] > (int) $team['max_age'])
                            );
                            $genderShort = ['male' => 'L', 'female' => 'P'][$member['gender']] ?? '-';
                        @endphp
                        <details id="inspection-athlete-{{ $member['user_id'] }}"
                            class="border rounded mb-2 bg-body {{ $athleteState === 'complete' ? 'opacity-75 border-success-subtle' : '' }}"
                            style="scroll-margin-top:6rem"
                            tabindex="-1"
                            data-athlete-card
                            data-athlete-id="{{ $member['user_id'] }}"
                            data-athlete-state="{{ $athleteState }}"
                            data-athlete-priority="{{ $athletePriority }}"
                            data-original-index="{{ $loop->index }}"
                            data-athlete-search="{{ mb_strtolower(trim($member['name'].' '.($member['jersey_number'] ?? '').' '.($member['position'] ?? ''))) }}"
                            @if($loop->index === $defaultOpenIndex) open @endif>
                            <summary class="p-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2 bg-body-tertiary rounded-top" style="cursor: pointer;">
                                <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
                                    <span class="badge {{ $athleteState === 'complete' ? 'badge-subtle-success' : 'badge-subtle-primary' }}" data-athlete-order-badge>Atlet {{ $loop->iteration }}</span>
                                    <span class="fw-semi-bold text-900 text-break">{{ $member['name'] }}</span>
                                <span class="badge bg-secondary">{{ $roleLabels[$member['role']] ?? str_replace('_', ' ', $member['role']) }}</span>
                                @if(! empty($member['is_captain']))
                                    <span class="badge badge-subtle-info fs-11">Kapten</span>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-1 fs-11">
                                @if($member['jersey_number'] !== null && $member['jersey_number'] !== '')
                                    <span class="badge bg-body text-800 border">#{{ $member['jersey_number'] }}</span>
                                @endif
                                @if($genderShort !== '-')
                                    <span class="badge bg-body text-800 border">{{ $genderShort }}</span>
                                @endif
                                @if($member['age'] !== null)
                                    <span class="badge {{ $ageOutOfRange ? 'badge-subtle-danger' : 'bg-body text-800 border' }}" @if($ageOutOfRange) title="Usia di luar rentang kategori" @endif>{{ $member['age'] }} thn</span>
                                @endif
                                <span class="badge rounded-pill badge-subtle-{{ $athletePillColor }}" data-athlete-status-badge>{{ $athletePillText }}</span>
                            </div>
                        </summary>

                        <div class="border-top p-3">
                            {{-- Bio Strip --}}
                            <div class="row g-2 bg-body-tertiary border rounded p-2 mb-3 fs-11">
                                <div class="col-6 col-md-4">
                                    <span class="text-600 d-block">Tanggal Lahir</span>
                                    <span class="fw-semi-bold text-900">
                                        {{ $member['birth_date'] ?: '-' }}
                                        @if($member['age'] !== null)
                                            <span class="{{ $ageOutOfRange ? 'text-danger fw-bold' : 'text-600' }}">({{ $member['age'] }} thn)</span>
                                        @endif
                                    </span>
                                </div>
                                <div class="col-6 col-md-4">
                                    <span class="text-600 d-block">Jenis Kelamin</span>
                                    <span class="fw-semi-bold text-900">{{ ['male' => 'Laki-laki', 'female' => 'Perempuan'][$member['gender']] ?? '-' }}</span>
                                </div>
                                <div class="col-6 col-md-4">
                                    <span class="text-600 d-block">Nomor Jersey &amp; Posisi</span>
                                    <span class="fw-semi-bold text-900">#{{ $member['jersey_number'] ?? '-' }} · {{ $member['position'] ?: '-' }}</span>
                                </div>
                                <div class="col-6 col-md-4">
                                    <span class="text-600 d-block">Email</span>
                                    <span class="fw-semi-bold text-900 text-break">{{ $member['email'] ?: '-' }}</span>
                                </div>
                                <div class="col-6 col-md-4">
                                    <span class="text-600 d-block">Telepon</span>
                                    <span class="fw-semi-bold text-900">{{ $member['phone'] ?: '-' }}</span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <h6 class="mb-0 fs-10 fw-bold">Dokumen {{ $member['name'] }}</h6>
                                @if($canReview && count($member['documents']))
                                    <form method="POST"
                                        action="{{ route($workspaceRoutePrefix.'teams.inspection.verify-all', [$event, $kind, $registration->id, $member['user_id']]) }}"
                                        class="d-inline"
                                        onsubmit="return confirm('Verifikasi semua dokumen atlet ini? Pastikan seluruh berkas sudah diperiksa.');">
                                        @csrf
                                        @foreach($member['documents'] as $document)
                                            <input type="hidden" name="documents[{{ $loop->index }}][code]" value="{{ $document['code'] }}">
                                            <input type="hidden" name="documents[{{ $loop->index }}][version]" value="{{ $document['version'] }}" data-verify-all-version="{{ $member['user_id'] }}:{{ $document['code'] }}">
                                        @endforeach
                                        <button type="submit" class="btn btn-xs btn-success" @disabled(collect($member['documents'])->contains(fn ($document) => ! $document['exists']))>
                                            <span class="fas fa-check-double me-1" aria-hidden="true"></span>Verifikasi semua dokumen
                                        </button>
                                    </form>
                                @endif
                            </div>

                            @include('events.teams._documents', [
                                'documents' => $member['documents'],
                                'documentOwner' => $member['name'],
                                'documentOwnerId' => $member['user_id'],
                                'compactGrid' => true,
                            ])
                        </div>
                    </details>
                    @endforeach
                    </div>
                @else
                    <p class="text-muted mb-0">Belum ada atlet, pelatih, atau tenaga olahraga pada roster tim ini.</p>
                @endif

                <div class="text-center py-4 text-600 fs-10 d-none" data-athlete-empty-filter>
                    <span class="fas fa-filter fs-6 d-block mb-2 text-400" aria-hidden="true"></span>
                    Tidak ada atlet yang cocok dengan filter atau pencarian ini.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('modals')
{{-- Split-Pane Document Preview & Instant Review Modal --}}
<div class="modal fade" id="inspection-document-modal" tabindex="-1" aria-labelledby="inspection-document-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-sm-down" style="max-width: min(1320px, 96vw);">
        <div class="modal-content">
            <div class="modal-header py-2 px-3 bg-body-tertiary">
                <div class="min-w-0">
                    <h5 class="modal-title fs-9 text-break mb-0" id="inspection-document-title">Dokumen</h5>
                    <span class="fs-11 text-600" data-preview-doc-subtitle></span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dokumen"></button>
            </div>
            <div class="modal-body p-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
                    <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                        <label for="inspection-document-select" class="visually-hidden">Pilih dokumen</label>
                        <select id="inspection-document-select" class="form-select form-select-sm" style="max-width: 18rem;"></select>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Navigasi dokumen">
                            <button type="button" class="btn btn-falcon-default" data-preview-previous title="Sebelumnya (Panah Kiri)">
                                <span class="fas fa-chevron-left me-1" aria-hidden="true"></span>Sebelumnya
                            </button>
                            <span class="btn btn-falcon-default disabled fw-semi-bold" data-preview-count role="status" aria-live="polite"></span>
                            <button type="button" class="btn btn-falcon-default" data-preview-next title="Berikutnya (Panah Kanan)">
                                Berikutnya<span class="fas fa-chevron-right ms-1" aria-hidden="true"></span>
                            </button>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <a data-preview-open target="_blank" rel="noopener" class="btn btn-sm btn-falcon-default">
                            <span class="fas fa-external-link-alt me-1" aria-hidden="true"></span>Tab Baru
                        </a>
                        <a data-preview-download class="btn btn-sm btn-falcon-default">
                            <span class="fas fa-download me-1" aria-hidden="true"></span>Unduh
                        </a>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="{{ ($kind === 'participant' && $canReview) ? 'col-12 col-lg-8' : 'col-12' }}" data-preview-pane>
                        <iframe data-preview-frame title="Pratinjau dokumen" class="w-100 border rounded bg-white" style="height: 70vh;" referrerpolicy="no-referrer"></iframe>
                        <p class="small text-muted mt-1 mb-0">PDF, PNG, dan JPEG dapat dilihat langsung. Gunakan tombol <strong>Tab Baru</strong> atau <strong>Unduh</strong> jika pratinjau tidak muncul.</p>
                    </div>

                    @if($kind === 'participant' && $canReview)
                        <div class="col-12 col-lg-4 d-flex flex-column gap-2" data-modal-review-pane>
                            <div class="border rounded p-3 bg-body-tertiary">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <div class="fs-11 text-600">Dokumen Aktif</div>
                                        <div class="fw-bold fs-10 text-900" data-modal-doc-name>-</div>
                                    </div>
                                    <span class="badge rounded-pill" data-modal-status-badge>-</span>
                                </div>

                                <div class="small text-danger bg-danger-subtle rounded px-2 py-1 mb-2 fs-11 d-none" data-modal-current-notes></div>
                                <div class="alert py-2 px-2 fs-11 mb-2 d-none" role="status" data-modal-feedback></div>

                                <button type="button" class="btn btn-success btn-sm w-100 mb-2" data-modal-verify-btn>
                                    <span class="fas fa-check me-1" aria-hidden="true"></span>Verifikasi Dokumen Ini
                                </button>

                                <div class="form-check fs-11 mb-3">
                                    <input class="form-check-input" type="checkbox" id="modal-auto-advance" data-modal-auto-advance checked>
                                    <label class="form-check-label text-700" for="modal-auto-advance">Otomatis lanjut ke berkas berikutnya</label>
                                </div>

                                <div class="border-top pt-2">
                                    <label for="modal-reject-notes" class="form-label fs-11 fw-semi-bold mb-1">Tolak Dokumen (wajib alasan)</label>
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        @foreach(['Foto buram / tidak terbaca', 'Data tidak sesuai identitas', 'Dokumen terpotong', 'Dokumen tidak berlaku'] as $preset)
                                            <button type="button" class="btn btn-xs btn-falcon-default fs-11 py-0 px-2" data-modal-preset="{{ $preset }}">{{ $preset }}</button>
                                        @endforeach
                                    </div>
                                    <textarea id="modal-reject-notes" class="form-control form-control-sm mb-2" rows="2" maxlength="2000" placeholder="Tulis alasan penolakan berkas..." data-modal-reject-notes></textarea>
                                    <button type="button" class="btn btn-outline-danger btn-sm w-100" data-modal-reject-btn>
                                        <span class="fas fa-times me-1" aria-hidden="true"></span>Tolak Dokumen Ini
                                    </button>
                                </div>
                            </div>

                            <div class="border rounded p-2 bg-body flex-grow-1 overflow-auto" style="max-height: 28vh;">
                                <div class="fs-11 fw-bold text-700 px-1 mb-1">Daftar Berkas Pemilik Ini</div>
                                <div class="list-group list-group-flush fs-11" data-modal-doc-list></div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@if($canShowRevisionBtn)
<div class="modal fade" id="modalInspectionRevision" tabindex="-1" aria-labelledby="modalInspectionRevisionLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route($workspaceRoutePrefix.'teams.requestRevision', [$event->id, $registration->id]) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title" id="modalInspectionRevisionLabel">Minta Revisi Berkas: {{ $team['name'] }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body fs-10">
                    <label class="form-label fw-bold" for="inspection-revision-notes">Catatan Kekurangan Berkas <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="revision_notes" id="inspection-revision-notes" rows="5" required maxlength="2000" placeholder="Sebutkan nama atlet atau dokumen yang harus diperbaiki..." data-revision-notes-textarea>{{ old('revision_notes', $summary['suggested_revision_notes'] ?? '') }}</textarea>
                    <div class="form-text fs-11">Otomatis dirangkum dari dokumen yang ditolak atau belum lengkap. Anda dapat menyesuaikan catatan sebelum mengirim.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-falcon-default" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-warning text-dark">Kirim Permintaan Revisi</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endpush

@push('scripts')
<script src="{{ asset('assets/js/team-inspection-preview.js') }}?v={{ filemtime(public_path('assets/js/team-inspection-preview.js')) }}" defer></script>
@endpush
