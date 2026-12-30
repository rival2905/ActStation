@extends($workspace === 'admin' ? 'layouts.app' : 'layouts.panel')

@section('title', 'Bantu Lengkapi Draft — ' . ($payload['team_name'] ?? 'Tim') . ' — ' . $event->title)

@section('content')
<div class="card mb-3 border-primary-subtle">
    <div class="card-body py-3">
        <div class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-2">
            <div class="d-flex align-items-start gap-2 min-w-0">
                <a href="{{ route($workspaceRoutePrefix.'teams.index', ['event' => $event->id, 'tab' => 'drafts']) }}" class="btn btn-sm btn-falcon-default flex-shrink-0 mt-1" aria-label="Kembali ke daftar draft">
                    <span class="fas fa-arrow-left"></span>
                </a>
                <div class="min-w-0">
                    <div class="text-primary fs-11 fw-bold text-uppercase">Mode Bantuan Panitia &bull; Draft #{{ substr((string) $draft->id, 0, 8) }}</div>
                    <h1 class="fs-7 mb-1 text-break">{{ $payload['team_name'] ?? 'Tanpa Nama' }}</h1>
                    <p class="text-muted fs-10 mb-0 text-break">
                        <strong>{{ $draft->category?->name ?? '-' }}</strong> &bull;
                        {{ $community?->name ?? 'Komunitas #'.$draft->community_id }} &bull;
                        Pendaftar: {{ $draft->user?->name ?? '-' }} ({{ $draft->user?->email ?? '-' }})
                    </p>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                @if($draft->isExpired())
                    <span class="badge badge-subtle-danger fs-10 py-2 px-3">Draft Kedaluwarsa</span>
                @else
                    <span class="badge badge-subtle-warning fs-10 py-2 px-3">Aktif s/d {{ $draft->expires_at?->format('d M Y H:i') }}</span>
                @endif
                <a href="{{ route($workspaceRoutePrefix.'teams.inspection.show', ['event' => $event->id, 'kind' => 'draft', 'id' => $draft->id]) }}" class="btn btn-sm btn-falcon-default flex-shrink-0">
                    <span class="fas fa-eye me-1"></span>Halaman Periksa
                </a>
            </div>
        </div>
    </div>
</div>

<x-flash-alert />

@if($errors->any())
    <div class="alert alert-danger fs-10 mb-3">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Real-time Checklist Banner --}}
@if(empty($missingChecklist))
    <div class="alert alert-success d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2 mb-3">
        <div class="fs-10">
            <span class="fas fa-check-circle me-1"></span>
            <strong>Semua persyaratan dasar sudah lengkap!</strong> Tim ini sudah siap didaftarkan langsung ke daftar Tim Terdaftar.
        </div>
        <form method="POST" class="flex-shrink-0" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.submit', [$event->id, $draft->id]) }}" onsubmit="return confirm('Daftarkan tim ini sekarang atas nama peserta? Tindakan ini tercatat di audit log.')">
            @csrf
            <button type="submit" class="btn btn-success btn-sm fw-bold w-100 w-sm-auto">
                <span class="fas fa-paper-plane me-1"></span>Daftarkan Tim Sekarang
            </button>
        </form>
    </div>
@else
    <div class="alert alert-warning mb-3 fs-10">
        <div class="fw-bold mb-1"><span class="fas fa-clipboard-list me-1"></span>Yang Masih Perlu Dilengkapi:</div>
        <ul class="mb-0 ps-3">
            @foreach($missingChecklist as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-3 mb-3">
    {{-- 1. Info Tim & PIC --}}
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-body-tertiary py-2 px-3">
                <h6 class="mb-0 fw-bold fs-10"><span class="fas fa-info-circle text-primary me-1"></span>1. Informasi Tim, PIC &amp; Masa Aktif Draft</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.info', [$event->id, $draft->id]) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-2">
                        <label class="form-label fs-11 fw-bold mb-1" for="assist_team_name">Nama Tim <span class="text-danger">*</span></label>
                        <input id="assist_team_name" type="text" name="team_name" class="form-control form-control-sm" required value="{{ old('team_name', $payload['team_name'] ?? '') }}">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-12 col-sm-6">
                            <label class="form-label fs-11 fw-bold mb-1" for="assist_pic">Nama PIC <span class="text-danger">*</span></label>
                            <input id="assist_pic" type="text" name="contact_person" class="form-control form-control-sm" required value="{{ old('contact_person', $payload['contact_person'] ?? $draft->user?->name ?? '') }}">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label fs-11 fw-bold mb-1" for="assist_phone">No. HP / WhatsApp <span class="text-danger">*</span></label>
                            <input id="assist_phone" type="text" name="contact_phone" class="form-control form-control-sm" required value="{{ old('contact_phone', $payload['contact_phone'] ?? $draft->user?->phone_number ?? '') }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fs-11 fw-bold mb-1" for="assist_extend">Perpanjang Masa Aktif Draft (Opsional)</label>
                        <select id="assist_extend" name="extend_days" class="form-select form-select-sm">
                            <option value="">Jangan ubah (kecuali sudah kedaluwarsa)</option>
                            <option value="7">Perpanjang +7 hari dari sekarang</option>
                            <option value="14">Perpanjang +14 hari dari sekarang</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100 w-sm-auto">
                        <span class="fas fa-save me-1"></span>Simpan Info Tim
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- 2. Dokumen Tim Wajib --}}
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-body-tertiary py-2 px-3">
                <h6 class="mb-0 fw-bold fs-10"><span class="fas fa-file-alt text-primary me-1"></span>2. Dokumen Tim Wajib</h6>
            </div>
            <div class="card-body">
                @forelse($applicableTeamDocs as $code => $label)
                    @php
                        $staged = $stagedTeamDocs[$code] ?? null;
                        $hasFile = ! empty($staged['staged_path']);
                    @endphp
                    <div class="border rounded p-2 mb-2 bg-body-tertiary">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div class="fw-semi-bold fs-10 text-break">{{ $label }}</div>
                            @if($hasFile)
                                <span class="badge badge-subtle-success fs-11 flex-shrink-0"><span class="fas fa-check me-1"></span>Sudah Diunggah</span>
                            @else
                                <span class="badge badge-subtle-danger fs-11 flex-shrink-0">Belum Diunggah</span>
                            @endif
                        </div>
                        @if($hasFile && ! empty($staged['original_name']))
                            <div class="fs-11 text-muted mb-2 text-break">File saat ini: <code>{{ $staged['original_name'] }}</code></div>
                        @endif
                        <form method="POST" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.team-document', [$event->id, $draft->id]) }}" enctype="multipart/form-data" class="row g-2 align-items-center">
                            @csrf
                            <input type="hidden" name="doc_code" value="{{ $code }}">
                            <div class="col-12 col-sm">
                                <input
                                    type="file"
                                    id="teamDocInput_{{ $code }}"
                                    name="document_file"
                                    class="form-control form-control-sm"
                                    accept=".pdf,.jpg,.jpeg,.png,image/*"
                                    required
                                    onchange="previewPickedFile(this, 'teamDocPreview_{{ $code }}')"
                                >
                            </div>
                            <div class="col-6 col-sm-auto">
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary btn-sm w-100"
                                    title="Ambil foto langsung dari kamera"
                                    onclick="openCameraCapture('teamDocInput_{{ $code }}', 'teamDocPreview_{{ $code }}', '{{ addslashes($label) }}', 'environment')"
                                >
                                    <span class="fas fa-camera me-1"></span>Kamera
                                </button>
                            </div>
                            <div class="col-6 col-sm-auto">
                                <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                                    <span class="fas fa-upload me-1"></span>{{ $hasFile ? 'Ganti' : 'Unggah' }}
                                </button>
                            </div>
                            <div id="teamDocPreview_{{ $code }}" class="col-12 d-none mt-1">
                                <img src="" alt="Preview" class="img-fluid rounded border" style="max-height: 120px;">
                            </div>
                        </form>
                    </div>
                @empty
                    <p class="text-muted fs-10 mb-0">Kategori ini tidak mewajibkan dokumen tingkat tim.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- 3. Roster Atlet & Dokumen Atlet --}}
<div class="card mb-3">
    <div class="card-header bg-body-tertiary py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h6 class="mb-0 fw-bold fs-10"><span class="fas fa-users text-primary me-1"></span>3. Roster Atlet &amp; Dokumen Wajib ({{ $rosterRows->count() }} / min {{ (int) ($draft->category?->min_roster ?? 0) }} atlet)</h6>
                @if($rosterRows->isNotEmpty())
                    <span class="badge badge-subtle-secondary fs-11 fw-normal">Belum lengkap di atas</span>
                @endif
            </div>
            <div class="fs-11 text-muted">Unggah dokumen atlet yang kurang langsung di baris masing-masing atlet, atau tambahkan anggota aktif komunitas ke roster.</div>
        </div>
    </div>
    <div class="card-body">
        {{-- Add Athlete from Community Active Roster --}}
        @if($availableAthletes->isNotEmpty())
            <form method="POST" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.members.add', [$event->id, $draft->id]) }}" class="border rounded p-2 px-3 bg-body-tertiary mb-3">
                @csrf
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-5">
                        <label class="form-label fs-11 fw-bold mb-1">Tambah Atlet dari Anggota Komunitas</label>
                        <select name="user_id" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Atlet Tersedia ({{ $availableAthletes->count() }}) --</option>
                            @foreach($availableAthletes as $avail)
                                <option value="{{ $avail->userId }}">{{ $avail->name }} ({{ $avail->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-bold mb-1">No. Punggung</label>
                        <input type="text" name="jersey_number" inputmode="numeric" maxlength="3" class="form-control form-control-sm" placeholder="mis. 7">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label fs-11 fw-bold mb-1">Posisi</label>
                        <input type="text" name="position" class="form-control form-control-sm" maxlength="30" placeholder="PG / SG / SF / PF / C">
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <span class="fas fa-user-plus me-1"></span>Tambah
                        </button>
                    </div>
                </div>
            </form>
        @endif

        {{-- Mobile Card List (Roster) --}}
        <div class="d-md-none">
            @forelse($rosterRows as $athlete)
                @php
                    $hasDupJersey = ! empty($athlete['has_duplicate_jersey']);
                    $hasIssue = ($athlete['missing_count'] ?? 0) > 0 || $hasDupJersey;
                    $isComplete = ! $hasIssue && count($applicableAthleteDocs) > 0;
                @endphp
                <div class="border rounded p-3 mb-2 bg-body {{ $isComplete ? 'opacity-75 border-success-subtle' : ($hasDupJersey ? 'border-danger-subtle' : '') }}">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge {{ $isComplete ? 'badge-subtle-success' : 'badge-subtle-primary' }} fs-11 flex-shrink-0">#{{ $athlete['no'] }}</span>
                                <span class="fw-bold text-900 fs-10 text-break">{{ $athlete['name'] }}</span>
                                @if($hasDupJersey)
                                    <span class="badge rounded-pill badge-subtle-danger fs-11 flex-shrink-0">No. #{{ $athlete['jersey_number'] }} duplikat</span>
                                @endif
                                @if(count($applicableAthleteDocs) > 0)
                                    @if(($athlete['missing_count'] ?? 0) === 0 && ! $hasDupJersey)
                                        <span class="badge rounded-pill badge-subtle-success fs-11 flex-shrink-0">Lengkap</span>
                                    @elseif(($athlete['missing_count'] ?? 0) > 0)
                                        <span class="badge rounded-pill badge-subtle-danger fs-11 flex-shrink-0">Kurang {{ $athlete['missing_count'] }}</span>
                                    @endif
                                @endif
                            </div>
                            <div class="fs-11 text-muted text-break mt-1">{{ $athlete['email'] }}@if($athlete['age'] !== null) &bull; {{ $athlete['age'] }} th @endif</div>
                        </div>
                        <form method="POST" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.members.remove', [$event->id, $draft->id, $athlete['user_id']]) }}" onsubmit="return confirm('Keluarkan {{ addslashes($athlete['name']) }} dari draft?')" class="flex-shrink-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Keluarkan dari draft" aria-label="Keluarkan {{ $athlete['name'] }} dari draft">
                                <span class="fas fa-times"></span>
                            </button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.members.update', [$event->id, $draft->id, $athlete['user_id']]) }}" class="row g-2 align-items-center mb-2">
                        @csrf
                        @method('PUT')
                        <div class="col-4">
                            <input type="text" name="jersey_number" inputmode="numeric" maxlength="3" value="{{ $athlete['jersey_number'] }}" class="form-control form-control-sm {{ $hasDupJersey ? 'is-invalid' : '' }}" placeholder="No." aria-label="No. Punggung">
                        </div>
                        <div class="col-5">
                            <input type="text" name="position" value="{{ $athlete['position'] }}" class="form-control form-control-sm" placeholder="Posisi" aria-label="Posisi">
                        </div>
                        <div class="col-3 d-flex align-items-center justify-content-end gap-2">
                            <div class="form-check mb-0" title="Kapten">
                                <input type="checkbox" class="form-check-input" name="is_captain" value="1" id="cap_mobile_{{ $athlete['user_id'] }}" {{ $athlete['is_captain'] ? 'checked' : '' }}>
                                <label class="form-check-label fs-11" for="cap_mobile_{{ $athlete['user_id'] }}">C</label>
                            </div>
                            <button type="submit" class="btn btn-falcon-primary btn-sm" title="Simpan nomor & posisi" aria-label="Simpan nomor dan posisi">
                                <span class="fas fa-check"></span>
                            </button>
                        </div>
                    </form>

                    @if(count($applicableAthleteDocs))
                        <div class="border-top pt-2 mt-2">
                            @foreach($applicableAthleteDocs as $code => $docLabel)
                                @php
                                    $st = $athlete['doc_states'][$code] ?? ['present' => false, 'status' => 'missing'];
                                @endphp
                                <div class="d-flex align-items-center justify-content-between gap-2 py-1">
                                    <div class="min-w-0">
                                        <div class="fs-11 fw-semi-bold text-800 text-break">{{ $docLabel }}</div>
                                        @if($st['present'])
                                            <span class="badge badge-subtle-success fs-11"><span class="fas fa-check me-1"></span>Ada</span>
                                        @else
                                            <span class="badge badge-subtle-danger fs-11">Belum</span>
                                        @endif
                                    </div>
                                    <button
                                        type="button"
                                        class="btn btn-sm {{ $st['present'] ? 'btn-falcon-default' : 'btn-outline-primary' }} flex-shrink-0"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalUploadAthleteDoc"
                                        onclick="openAthleteDocUpload({{ $athlete['user_id'] }}, '{{ addslashes($athlete['name']) }}', '{{ $code }}', '{{ addslashes($docLabel) }}')"
                                    >
                                        <span class="fas fa-upload me-1"></span>{{ $st['present'] ? 'Ganti' : 'Unggah' }}
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="text-center py-4 text-muted fs-10">Belum ada atlet di roster draft ini.</div>
            @endforelse
        </div>

        <div class="table-responsive d-none d-md-block">
            <table class="table table-sm table-hover align-middle mb-0 fs-10">
                <thead class="bg-200 text-900">
                    <tr>
                        <th>#</th>
                        <th>Atlet</th>
                        <th style="min-width: 220px;">No. Punggung / Posisi / Kapten</th>
                        @foreach($applicableAthleteDocs as $docLabel)
                            <th>{{ $docLabel }}</th>
                        @endforeach
                        <th class="text-end">Hapus</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rosterRows as $athlete)
                        @php
                            $hasDupJersey = ! empty($athlete['has_duplicate_jersey']);
                            $hasIssue = ($athlete['missing_count'] ?? 0) > 0 || $hasDupJersey;
                            $isComplete = ! $hasIssue && count($applicableAthleteDocs) > 0;
                        @endphp
                        <tr class="{{ $isComplete ? 'opacity-75 bg-body-tertiary' : '' }}">
                            <td class="text-muted">{{ $athlete['no'] }}</td>
                            <td>
                                <div class="fw-bold text-900">{{ $athlete['name'] }}</div>
                                <div class="fs-11 text-muted">{{ $athlete['email'] }}@if($athlete['age'] !== null) &bull; {{ $athlete['age'] }} th @endif</div>
                                @if($hasDupJersey)
                                    <span class="badge rounded-pill badge-subtle-danger fs-11 mt-1">No. #{{ $athlete['jersey_number'] }} duplikat</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.members.update', [$event->id, $draft->id, $athlete['user_id']]) }}" class="d-flex flex-wrap align-items-center gap-1">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="jersey_number" inputmode="numeric" maxlength="3" value="{{ $athlete['jersey_number'] }}" class="form-control form-control-sm {{ $hasDupJersey ? 'is-invalid' : '' }}" style="width: 56px;" placeholder="No." title="No. Punggung">
                                    <input type="text" name="position" value="{{ $athlete['position'] }}" class="form-control form-control-sm" style="width: 68px;" placeholder="Posisi" title="Posisi">
                                    <div class="form-check form-check-inline mb-0 ms-1" title="Kapten">
                                        <input type="checkbox" class="form-check-input" name="is_captain" value="1" id="cap_{{ $athlete['user_id'] }}" {{ $athlete['is_captain'] ? 'checked' : '' }}>
                                        <label class="form-check-label fs-11" for="cap_{{ $athlete['user_id'] }}">C</label>
                                    </div>
                                    <button type="submit" class="btn btn-falcon-default btn-xs" title="Simpan nomor & posisi"><span class="fas fa-check"></span></button>
                                </form>
                            </td>
                            @foreach($applicableAthleteDocs as $code => $docLabel)
                                @php
                                    $st = $athlete['doc_states'][$code] ?? ['present' => false, 'status' => 'missing'];
                                @endphp
                                <td>
                                    @if($st['present'])
                                        <span class="badge badge-subtle-success fs-11 d-inline-block mb-1"><span class="fas fa-check me-1"></span>Ada</span>
                                    @else
                                        <span class="badge badge-subtle-danger fs-11 d-inline-block mb-1">Belum</span>
                                    @endif
                                    <div>
                                        <button
                                            type="button"
                                            class="btn btn-link btn-xs p-0 fs-11 text-decoration-none"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalUploadAthleteDoc"
                                            onclick="openAthleteDocUpload({{ $athlete['user_id'] }}, '{{ addslashes($athlete['name']) }}', '{{ $code }}', '{{ addslashes($docLabel) }}')"
                                        >
                                            <span class="fas fa-upload me-1"></span>{{ $st['present'] ? 'Ganti' : 'Unggah' }}
                                        </button>
                                    </div>
                                </td>
                            @endforeach
                            <td class="text-end">
                                <form method="POST" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.members.remove', [$event->id, $draft->id, $athlete['user_id']]) }}" onsubmit="return confirm('Keluarkan {{ addslashes($athlete['name']) }} dari draft?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-xs" title="Keluarkan dari draft">
                                        <span class="fas fa-times"></span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 4 + count($applicableAthleteDocs) }}" class="text-center py-4 text-muted">Belum ada atlet di roster draft ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- 4. Pelatih & Ofisial --}}
<div class="card mb-3">
    <div class="card-header bg-body-tertiary py-2 px-3">
        <h6 class="mb-0 fw-bold fs-10"><span class="fas fa-user-tie text-primary me-1"></span>4. Pelatih &amp; Ofisial Tim ({{ $personnelRows->count() }})</h6>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.personnel.add', [$event->id, $draft->id]) }}" class="border rounded p-2 px-3 bg-body-tertiary mb-3">
            @csrf
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-5">
                    <label class="form-label fs-11 fw-bold mb-1">Email Akun Pelatih / Ofisial <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control form-control-sm" required placeholder="email-pelatih@contoh.com">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fs-11 fw-bold mb-1">Jabatan / Peran <span class="text-danger">*</span></label>
                    <input type="text" name="role_name" class="form-control form-control-sm" required value="Head Coach" placeholder="Head Coach / Assistant Coach / Manager">
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                        <span class="fas fa-plus me-1"></span>Tambahkan Ofisial
                    </button>
                </div>
            </div>
        </form>

        @if($personnelRows->isNotEmpty())
            <div class="d-flex flex-wrap gap-2">
                @foreach($personnelRows as $p)
                    <div class="border rounded px-3 py-2 bg-body d-flex align-items-center justify-content-between gap-2 w-100 w-sm-auto">
                        <div class="min-w-0">
                            <div class="fw-semi-bold fs-10 text-break">{{ $p['name'] }}</div>
                            <div class="fs-11 text-muted text-break">{{ $p['role_name'] }} &bull; {{ $p['email'] }}</div>
                        </div>
                        <form method="POST" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.personnel.remove', [$event->id, $draft->id, $p['index']]) }}" onsubmit="return confirm('Hapus pelatih/ofisial ini dari draft?')" class="flex-shrink-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-xs"><span class="fas fa-times"></span></button>
                        </form>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-muted fs-10 mb-0">Belum ada pelatih / ofisial ditambahkan pada draft ini.</p>
        @endif
    </div>
</div>

{{-- 5. Final Submit Card --}}
<div class="card border-success-subtle mb-5">
    <div class="card-body d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-3">
        <div>
            <h6 class="fw-bold mb-1 text-900"><span class="fas fa-paper-plane text-success me-1"></span>5. Daftarkan Tim Atas Nama Peserta</h6>
            <p class="fs-10 text-muted mb-0">Jika data tim, roster, dan dokumen wajib sudah lengkap, panitia dapat langsung menyerahkan draft ini menjadi tim terdaftar. Seluruh tindakan tercatat otomatis di audit log.</p>
        </div>
        <form method="POST" class="flex-shrink-0" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.submit', [$event->id, $draft->id]) }}" onsubmit="return confirm('Yakin mendaftarkan tim {{ addslashes($payload['team_name'] ?? 'ini') }} sekarang atas nama peserta?')">
            @csrf
            <button type="submit" class="btn btn-success fw-bold w-100 w-md-auto" {{ $canSubmitNow ? '' : 'disabled' }}>
                <span class="fas fa-check-circle me-1"></span>Daftarkan Tim Sekarang
            </button>
        </form>
    </div>
</div>
@endsection

@push('modals')
{{-- Modal Upload Athlete Document --}}
<div class="modal fade" id="modalUploadAthleteDoc" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route($workspaceRoutePrefix.'teams.drafts.assist.athlete-document', [$event->id, $draft->id]) }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <input type="hidden" name="user_id" id="modalAthleteUserId" value="">
            <input type="hidden" name="doc_code" id="modalAthleteDocCode" value="">
            <div class="modal-header">
                <h5 class="modal-title fs-9 fw-bold">Unggah Dokumen Atlet</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-subtle-primary py-2 px-3 fs-10 mb-3 text-break">
                    Atlet: <strong id="modalAthleteName">-</strong><br>
                    Jenis Berkas: <strong id="modalAthleteDocLabel">-</strong>
                </div>
                <div class="mb-2">
                    <label class="form-label fs-10 fw-bold">Pilih File atau Ambil Foto Kamera (PDF / JPG / PNG, maks 5 MB) <span class="text-danger">*</span></label>
                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <input
                            type="file"
                            id="modalAthleteFileInput"
                            name="document_file"
                            class="form-control form-control-sm flex-grow-1"
                            accept=".pdf,.jpg,.jpeg,.png,image/*"
                            required
                            onchange="previewPickedFile(this, 'modalAthleteFilePreview')"
                        >
                        <button
                            type="button"
                            class="btn btn-outline-primary btn-sm flex-shrink-0 w-100 w-sm-auto"
                            onclick="openCameraCapture('modalAthleteFileInput', 'modalAthleteFilePreview', document.getElementById('modalAthleteDocLabel').textContent, document.getElementById('modalAthleteDocCode').value === 'photo' ? 'user' : 'environment')"
                        >
                            <span class="fas fa-camera me-1"></span>Ambil Foto
                        </button>
                    </div>
                </div>
                <div id="modalAthleteFilePreview" class="mt-2 d-none">
                    <img src="" alt="Preview Foto" class="img-fluid rounded border p-1 bg-white" style="max-height: 160px;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-falcon-default btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Unggah Berkas</button>
            </div>
        </form>
    </div>
</div>

{{-- Native Mobile Camera Fallback Input --}}
<input type="file" id="nativeCameraFallbackInput" accept="image/*" capture="environment" class="d-none">

{{-- Modal Live Camera Capture --}}
<div class="modal fade" id="modalCameraCapture" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title fs-9 fw-bold text-break">
                    <span class="fas fa-camera text-primary me-1"></span>Ambil Foto: <span id="cameraCaptureTitle">Dokumen</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-2 bg-dark">
                <video id="cameraVideo" autoplay playsinline class="w-100 rounded" style="max-height: 360px; object-fit: contain;"></video>
                <canvas id="cameraCanvas" class="d-none"></canvas>
                <img id="cameraCapturedImg" src="" alt="Hasil Foto" class="w-100 rounded d-none" style="max-height: 360px; object-fit: contain;">
                <div id="cameraErrorMsg" class="alert alert-warning fs-11 m-2 d-none"></div>
            </div>
            <div class="modal-footer py-2 d-flex flex-wrap justify-content-between gap-2">
                <div class="d-flex flex-wrap gap-1">
                    <button type="button" id="btnSwitchCamera" class="btn btn-falcon-default btn-sm" title="Ganti kamera depan/belakang">
                        <span class="fas fa-sync-alt me-1"></span>Balik Kamera
                    </button>
                    <button type="button" id="btnNativeCameraFallback" class="btn btn-falcon-default btn-sm" title="Gunakan aplikasi kamera bawaan HP">
                        <span class="fas fa-mobile-alt me-1"></span>Kamera HP
                    </button>
                </div>
                <div class="d-flex flex-wrap gap-1">
                    <button type="button" id="btnSnapPhoto" class="btn btn-primary btn-sm fw-bold">
                        <span class="fas fa-camera me-1"></span>Jepret
                    </button>
                    <button type="button" id="btnRetakePhoto" class="btn btn-outline-secondary btn-sm d-none">
                        <span class="fas fa-redo me-1"></span>Ulangi
                    </button>
                    <button type="button" id="btnUsePhoto" class="btn btn-success btn-sm fw-bold d-none">
                        <span class="fas fa-check me-1"></span>Gunakan Foto
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
let cameraStream = null;
let cameraTargetInputId = '';
let cameraTargetPreviewId = '';
let cameraFacingMode = 'environment';
let capturedBlob = null;

function openAthleteDocUpload(userId, athleteName, docCode, docLabel) {
    document.getElementById('modalAthleteUserId').value = userId;
    document.getElementById('modalAthleteDocCode').value = docCode;
    document.getElementById('modalAthleteName').textContent = athleteName;
    document.getElementById('modalAthleteDocLabel').textContent = docLabel;
    const fileInput = document.getElementById('modalAthleteFileInput');
    if (fileInput) fileInput.value = '';
    const preview = document.getElementById('modalAthleteFilePreview');
    if (preview) preview.classList.add('d-none');
}

function previewPickedFile(input, previewContainerId) {
    const container = document.getElementById(previewContainerId);
    if (!container) return;
    const img = container.querySelector('img');
    const file = input.files && input.files[0];
    if (file && file.type && file.type.startsWith('image/') && img) {
        const reader = new FileReader();
        reader.onload = function (e) {
            img.src = e.target.result;
            container.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    } else {
        container.classList.add('d-none');
    }
}

function stopCameraStream() {
    if (cameraStream) {
        cameraStream.getTracks().forEach((t) => t.stop());
        cameraStream = null;
    }
}

async function startCameraStream() {
    stopCameraStream();
    const video = document.getElementById('cameraVideo');
    const img = document.getElementById('cameraCapturedImg');
    const errEl = document.getElementById('cameraErrorMsg');
    const btnSnap = document.getElementById('btnSnapPhoto');
    const btnRetake = document.getElementById('btnRetakePhoto');
    const btnUse = document.getElementById('btnUsePhoto');

    capturedBlob = null;
    img.classList.add('d-none');
    video.classList.remove('d-none');
    errEl.classList.add('d-none');
    btnSnap.classList.remove('d-none');
    btnRetake.classList.add('d-none');
    btnUse.classList.add('d-none');

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        errEl.textContent = 'Kamera browser tidak tersedia pada koneksi ini. Klik "Kamera HP" untuk membuka kamera bawaan perangkat.';
        errEl.classList.remove('d-none');
        btnSnap.classList.add('d-none');
        return;
    }

    try {
        cameraStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: cameraFacingMode }, width: { ideal: 1280 }, height: { ideal: 960 } },
            audio: false,
        });
        video.srcObject = cameraStream;
    } catch (err) {
        errEl.textContent = 'Tidak dapat mengakses kamera (' + (err.message || 'izin ditolak') + '). Klik "Kamera HP" sebagai alternatif.';
        errEl.classList.remove('d-none');
        btnSnap.classList.add('d-none');
    }
}

function openCameraCapture(targetInputId, targetPreviewId, title, preferredFacing) {
    cameraTargetInputId = targetInputId;
    cameraTargetPreviewId = targetPreviewId;
    cameraFacingMode = preferredFacing || 'environment';
    const titleEl = document.getElementById('cameraCaptureTitle');
    if (titleEl) titleEl.textContent = title || 'Dokumen';

    const modalEl = document.getElementById('modalCameraCapture');
    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
    startCameraStream();
}

function assignFileToTargetInput(file) {
    const targetInput = document.getElementById(cameraTargetInputId);
    if (!targetInput) return;
    const dt = new DataTransfer();
    dt.items.add(file);
    targetInput.files = dt.files;
    previewPickedFile(targetInput, cameraTargetPreviewId);
}

document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalCameraCapture');
    const video = document.getElementById('cameraVideo');
    const canvas = document.getElementById('cameraCanvas');
    const img = document.getElementById('cameraCapturedImg');
    const btnSnap = document.getElementById('btnSnapPhoto');
    const btnRetake = document.getElementById('btnRetakePhoto');
    const btnUse = document.getElementById('btnUsePhoto');
    const btnSwitch = document.getElementById('btnSwitchCamera');
    const btnNative = document.getElementById('btnNativeCameraFallback');
    const nativeInput = document.getElementById('nativeCameraFallbackInput');

    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', stopCameraStream);
    }

    if (btnSwitch) {
        btnSwitch.addEventListener('click', function () {
            cameraFacingMode = cameraFacingMode === 'environment' ? 'user' : 'environment';
            startCameraStream();
        });
    }

    if (btnSnap) {
        btnSnap.addEventListener('click', function () {
            if (!video || !video.videoWidth) return;
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            canvas.toBlob(function (blob) {
                if (!blob) return;
                capturedBlob = blob;
                img.src = URL.createObjectURL(blob);
                video.classList.add('d-none');
                img.classList.remove('d-none');
                btnSnap.classList.add('d-none');
                btnRetake.classList.remove('d-none');
                btnUse.classList.remove('d-none');
                stopCameraStream();
            }, 'image/jpeg', 0.88);
        });
    }

    if (btnRetake) {
        btnRetake.addEventListener('click', startCameraStream);
    }

    if (btnUse) {
        btnUse.addEventListener('click', function () {
            if (!capturedBlob) return;
            const file = new File([capturedBlob], 'kamera-' + Date.now() + '.jpg', { type: 'image/jpeg' });
            assignFileToTargetInput(file);
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
        });
    }

    if (btnNative && nativeInput) {
        btnNative.addEventListener('click', function () {
            nativeInput.setAttribute('capture', cameraFacingMode);
            nativeInput.value = '';
            nativeInput.click();
        });
        nativeInput.addEventListener('change', function () {
            const file = nativeInput.files && nativeInput.files[0];
            if (file) {
                assignFileToTargetInput(file);
                if (modalEl && window.bootstrap) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                }
            }
        });
    }
});
</script>
@endpush
