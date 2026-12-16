@extends('layouts.panel')

@section('title', 'Pelatih & Tenaga Pendukung - ' . config('app.name', 'ActStation'))

@section('content')
@php
    $activeCoachesCount = $coaches->where('status', 'active')->count();
    $pendingCoaches = $coaches->where('status', 'pending')->whereNull('ended_at')->values();
    $primaryCoachLink = ($coachInviteLinks ?? collect())->first();
    $primaryCoachUrl = $primaryCoachLink?->invitation_url ?: session('invite_url');
@endphp

{{-- Hero Header --}}
<div class="card mb-3 border-primary-subtle">
    <div class="card-body py-3">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <div class="d-flex align-items-start gap-2">
                <span class="avatar avatar-l bg-subtle-warning rounded d-flex align-items-center justify-content-center flex-shrink-0">
                    <span class="fas fa-chalkboard-teacher text-warning fs-9"></span>
                </span>
                <div>
                    <h1 class="fs-7 mb-1">Pelatih &amp; Tenaga Pendukung</h1>
                    <p class="text-muted fs-10 mb-0">Kelola coach, asisten pelatih, manajer, dan official untuk <strong>{{ $community->name }}</strong>.</p>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#modalAddCoach">
                    <span class="fas fa-envelope me-1"></span>Tambah via Email Akun
                </button>
            </div>
        </div>
    </div>
</div>

{{-- 3 KPI Ringkas --}}
<div class="row g-2 mb-3">
    <div class="col-4">
        <div class="card h-100">
            <div class="card-body py-2 px-3">
                <div class="fs-11 text-600">Aktif</div>
                <div class="fs-6 fw-bold text-success">{{ $activeCoachesCount }}</div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card h-100">
            <div class="card-body py-2 px-3">
                <div class="fs-11 text-600">Menunggu ACC</div>
                <div class="fs-6 fw-bold text-warning">{{ $pendingCoaches->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card h-100">
            <div class="card-body py-2 px-3">
                <div class="fs-11 text-600">Link Undangan Aktif</div>
                <div class="fs-6 fw-bold text-primary">{{ ($coachInviteLinks ?? collect())->count() }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Card Utama: Undang via URL (Cara Termudah) --}}
<div class="card mb-3 border border-primary-subtle">
    <div class="card-header bg-subtle-primary py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="fw-bold fs-10 text-primary">
            <span class="fas fa-link me-1"></span>Undang Pelatih &amp; Tenaga Pendukung lewat Link (Cara Termudah)
        </div>
        @if(! $primaryCoachUrl)
            <form method="POST" action="{{ route('panel.invitations.store') }}" class="m-0">
                @csrf
                <input type="hidden" name="panel_community_id" value="{{ $community->id }}">
                <input type="hidden" name="invite_type" value="coach">
                <input type="hidden" name="is_global" value="1">
                <input type="hidden" name="expires_days" value="30">
                <button type="submit" class="btn btn-sm btn-primary">
                    <span class="fas fa-magic me-1"></span>Buat Link Undangan Pelatih
                </button>
            </form>
        @endif
    </div>
    <div class="card-body py-3">
        @if($primaryCoachUrl)
            <p class="fs-10 text-700 mb-2">Bagikan link ini ke pelatih/official melalui WhatsApp. Mereka bisa login atau daftar akun sendiri tanpa perlu Anda menanyakan ID pengguna — setelah mengajukan, cukup klik <strong>Setujui</strong> di bawah.</p>
            <div class="input-group input-group-sm mb-2">
                <input type="url" class="form-control bg-body fw-semi-bold" id="coachGlobalInviteUrl" value="{{ $primaryCoachUrl }}" readonly aria-label="Link undangan pelatih">
                <button type="button" class="btn btn-primary" onclick="copyTextValue('coachGlobalInviteUrl', this)">
                    <span class="fas fa-copy me-1"></span>Salin Link
                </button>
                <a href="https://wa.me/?text={{ urlencode('Halo, silakan klik link berikut untuk bergabung sebagai Pelatih / Tenaga Pendukung di ' . $community->name . ' (ActStation): ' . $primaryCoachUrl) }}" target="_blank" rel="noopener noreferrer" class="btn btn-success">
                    <span class="fab fa-whatsapp me-1"></span>Bagikan WA
                </a>
            </div>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 fs-11 text-600">
                <div>
                    @if($primaryCoachLink)
                        Dipakai: <strong>{{ $primaryCoachLink->registrations_count }}x</strong>
                        @if($primaryCoachLink->expires_at)
                            · Berlaku s/d {{ $primaryCoachLink->expires_at->format('d M Y') }}
                        @endif
                    @endif
                </div>
                @if($primaryCoachLink)
                    <form method="POST" action="{{ route('panel.invitations.revoke', $primaryCoachLink) }}" class="m-0" onsubmit="return confirm('Cabut link undangan pelatih ini? Link lama tidak akan bisa dipakai lagi.');">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="panel_community_id" value="{{ $community->id }}">
                        <button type="submit" class="btn btn-xs btn-outline-danger">
                            <span class="fas fa-ban me-1"></span>Cabut Link
                        </button>
                    </form>
                @endif
            </div>
        @else
            <p class="fs-10 text-muted mb-0">Klik <strong>Buat Link Undangan Pelatih</strong> di atas untuk membuat tautan undangan khusus {{ $community->name }} yang siap dibagikan ke WhatsApp pelatih &amp; official.</p>
        @endif
    </div>
</div>

{{-- Banner Pending Approval jika ada --}}
@if($pendingCoaches->isNotEmpty())
<div class="alert alert-warning mb-3" role="status">
    <div class="fw-bold fs-10 mb-2"><span class="fas fa-user-clock me-1"></span>Menunggu Persetujuan Anda ({{ $pendingCoaches->count() }})</div>
    <div class="d-flex flex-column gap-2">
        @foreach($pendingCoaches as $pending)
            <div class="border rounded bg-body p-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="fs-10">
                    <span class="fw-bold text-900">{{ $pending->user?->name ?? 'User #' . $pending->user_id }}</span>
                    <span class="badge badge-subtle-primary ms-1">{{ $pending->personnelRole?->name ?? 'Coach' }}</span>
                    <div class="fs-11 text-600">{{ $pending->user?->email ?? '-' }} @if($pending->license) · Lisensi: {{ $pending->license }} @endif</div>
                </div>
                <form method="POST" action="{{ route('panel.coaches.decide', $pending) }}" class="d-flex gap-1 m-0">
                    @csrf
                    <input type="hidden" name="panel_community_id" value="{{ $community->id }}">
                    <button type="submit" name="action" value="approve" class="btn btn-xs btn-success"><span class="fas fa-check me-1"></span>Setujui</button>
                    <button type="submit" name="action" value="reject" class="btn btn-xs btn-outline-danger"><span class="fas fa-times me-1"></span>Tolak</button>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- Tabel Daftar Pelatih & Tenaga Pendukung --}}
<div class="card mb-3">
    <div class="card-header bg-body-tertiary d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <h6 class="mb-0 fs-10 fw-bold">Daftar Pelatih &amp; Tenaga Pendukung ({{ $coaches->count() }})</h6>
    </div>
    <div class="card-body p-0">
        @if($community->subtype === 'school')
            <nav class="p-3 border-bottom bg-body-tertiary" aria-label="Filter Ekskul">
                <div class="fs-11 fw-bold text-700 text-uppercase mb-2">Filter Ekskul</div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('panel.coaches.index') }}" class="btn btn-xs {{ $selectedExtracurricularId === null ? 'btn-primary' : 'btn-outline-primary' }}" @if($selectedExtracurricularId === null) aria-current="page" @endif>Semua Tenaga Pendukung <span class="badge badge-subtle-secondary ms-1">{{ $allCoachesCount }}</span></a>
                    @foreach($schoolExtracurricularUnits as $unit)
                        <a href="{{ route('panel.coaches.index', ['extracurricular_id' => $unit->id]) }}" class="btn btn-xs {{ $selectedExtracurricularId === (int) $unit->id ? 'btn-primary' : 'btn-outline-primary' }}" @if($selectedExtracurricularId === (int) $unit->id) aria-current="page" @endif>{{ $unit->sport_name }} <span class="badge badge-subtle-secondary ms-1">{{ $unit->member_count }}</span></a>
                    @endforeach
                </div>
                <p class="fs-11 text-muted mt-2 mb-0">Label mengikuti penugasan ekskul aktif sesuai peran. Satu orang dapat bertugas di beberapa ekskul. Pemilihan roster turnamen tidak otomatis membuat penugasan.</p>
                @can('update', $community)
                    @if($schoolExtracurricularUnits->isNotEmpty())
                        <div class="d-flex flex-wrap gap-3 mt-2">
                            @foreach($schoolExtracurricularUnits as $unit)
                                <a class="fs-11" href="{{ route('panel.schools.extracurriculars.personnel.index', [$community->id, $unit->id]) }}">Kelola personel {{ $unit->sport_name }}</a>
                            @endforeach
                        </div>
                    @endif
                @endcan
            </nav>
        @endif
        <div class="table-responsive">
            <table class="table table-sm table-hover fs-10 mb-0 align-middle">
                <thead class="bg-200 text-900">
                    <tr>
                        <th class="ps-3" style="width: 44px;">No</th>
                        <th>Nama</th>
                        <th>Peran</th>
                        @if($community->subtype === 'school')<th>Ekskul</th>@endif
                        <th>Lisensi</th>
                        <th>Kategori Gender</th>
                        <th>Status</th>
                        <th>Mulai</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="list">
                    @forelse($coaches as $index => $coach)
                    <tr>
                        <td class="ps-3 text-700">{{ $index + 1 }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar avatar-l me-2">
                                    <img class="rounded-circle" src="{{ $coach->user?->image ? asset('storage/' . $coach->user->image) : asset('assets/img/team/avatar.png') }}" alt="{{ $coach->user?->name ?? 'User' }}" />
                                </div>
                                <div class="flex-1">
                                    <h6 class="mb-0 text-900 fw-semi-bold fs-10">{{ $coach->user?->name ?? 'User #' . $coach->user_id }}</h6>
                                    <small class="text-600 fs-11">{{ $coach->user?->email ?? '-' }}</small>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-subtle-primary">{{ $coach->personnelRole?->name ?? 'Coach' }}</span></td>
                        @if($community->subtype === 'school')
                            <td>
                                @forelse($schoolExtracurricularsByCoach->get($coach->id, collect()) as $assignment)
                                    <span class="badge badge-subtle-info" data-coach-extracurricular>{{ $assignment->sport_name }}</span>
                                @empty
                                    <span class="text-500 fs-11">Belum ada penugasan ekskul</span>
                                @endforelse
                            </td>
                        @endif
                        <td>
                            @if($coach->license)
                                <span class="badge badge-subtle-info">{{ $coach->license }}</span>
                            @else
                                <span class="text-500">-</span>
                            @endif
                        </td>
                        <td>
                            @if($coach->gender_scope === 'male')
                                <span class="badge badge-subtle-primary">Putra</span>
                            @elseif($coach->gender_scope === 'female')
                                <span class="badge badge-subtle-warning">Putri</span>
                            @else
                                <span class="badge badge-subtle-secondary">Semua Gender</span>
                            @endif
                        </td>
                        <td>
                            @if($coach->status === 'active')
                                <span class="badge badge-subtle-success">Aktif</span>
                            @elseif($coach->status === 'pending')
                                <span class="badge badge-subtle-warning">Menunggu</span>
                            @elseif($coach->status === 'inactive')
                                <span class="badge badge-subtle-secondary">Nonaktif</span>
                            @else
                                <span class="badge badge-subtle-danger">Ditolak</span>
                            @endif
                        </td>
                        <td class="text-700">{{ $coach->started_at ? \Carbon\Carbon::parse($coach->started_at)->format('d/m/Y') : '-' }}</td>
                        <td class="text-end pe-3 text-nowrap">
                            @if($coach->status === 'pending' && $coach->ended_at === null)
                            <form method="POST" action="{{ route('panel.coaches.decide', $coach) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="panel_community_id" value="{{ $community->id }}">
                                <button type="submit" name="action" value="approve" class="btn btn-xs btn-success">Setujui</button>
                                <button type="submit" name="action" value="reject" class="btn btn-xs btn-outline-danger">Tolak</button>
                            </form>
                            @endif
                            <form method="POST" action="{{ route('panel.coaches.destroy', $coach) }}" class="d-inline" onsubmit="return confirm('Akhiri keanggotaan tenaga pendukung ini? Riwayat tetap tersimpan.');">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="panel_community_id" value="{{ $community->id }}">
                                <button class="btn btn-link text-danger p-0 ms-2" type="submit" title="Akhiri Keanggotaan">
                                    <span class="fas fa-trash-alt fs-10"></span>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $community->subtype === 'school' ? 9 : 8 }}" class="text-center py-4 text-600">
                            <span class="fas fa-chalkboard-teacher fs-5 d-block mb-2 text-400"></span>
                            Belum ada tenaga pendukung. Gunakan <strong>Link Undangan Pelatih</strong> di atas agar pelatih bisa bergabung sendiri.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Tenaga Pendukung via Email -->
<div class="modal fade" id="modalAddCoach" tabindex="-1" aria-labelledby="modalAddCoachLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('panel.coaches.store') }}">
                @csrf
                <input type="hidden" name="panel_community_id" value="{{ $community->id }}">
                <div class="modal-header bg-body-tertiary">
                    <div>
                        <h5 class="modal-title fs-9 mb-0" id="modalAddCoachLabel">Tambah Tenaga Pendukung via Email</h5>
                        <small class="text-muted fs-11">Khusus untuk pelatih/official yang sudah memiliki akun ActStation.</small>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body fs-10">
                    <div class="mb-3">
                        <label class="form-label" for="coach_email">Alamat Email Akun <span class="text-danger">*</span></label>
                        <input class="form-control @error('email') is-invalid @enderror" type="email" id="coach_email" name="email" value="{{ old('email') }}" placeholder="contoh: pelatih@gmail.com" required />
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="fs-11 text-600 mt-1">Belum punya akun? Tutup jendela ini lalu bagikan <strong>Link Undangan Pelatih</strong>.</div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="sports_personnel_role_id">Peran <span class="text-danger">*</span></label>
                            <select class="form-select" id="sports_personnel_role_id" name="sports_personnel_role_id" required>
                                @foreach($personnelRoles as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="gender_scope">Kategori Gender Tim <span class="text-danger">*</span></label>
                            <select class="form-select" id="gender_scope" name="gender_scope" required>
                                <option value="all">Semua Tim (Putra &amp; Putri)</option>
                                <option value="male">Tim Putra Saja</option>
                                <option value="female">Tim Putri Saja</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="license">Lisensi Pelatih (Opsional)</label>
                        <input class="form-control" type="text" id="license" name="license" placeholder="Contoh: Lisensi B Nasional, FIBA Level 1" />
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="development_level_id">Jenjang Pembinaan</label>
                            <select class="form-select" id="development_level_id" name="development_level_id">
                                <option value="">Semua Jenjang</option>
                                @foreach($developmentLevels ?? [] as $level)
                                    <option value="{{ $level->id }}">{{ $level->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="started_at">Mulai Melatih <span class="text-danger">*</span></label>
                            <input class="form-control" type="date" id="started_at" name="started_at" value="{{ date('Y-m-d') }}" required />
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-body-tertiary">
                    <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary btn-sm" type="submit"><span class="fas fa-save me-1"></span>Simpan Tenaga Pendukung</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function copyTextValue(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const orig = btn.innerHTML;
    const done = () => {
        btn.innerHTML = '<span class="fas fa-check me-1"></span>Tersalin!';
        setTimeout(() => { btn.innerHTML = orig; }, 2000);
    };
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(input.value).then(done).catch(() => { input.select(); document.execCommand('copy'); done(); });
    } else {
        input.select(); document.execCommand('copy'); done();
    }
}
@if($errors->has('email'))
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('modalAddCoach');
    if (modal && window.bootstrap) window.bootstrap.Modal.getOrCreateInstance(modal).show();
});
@endif
</script>
@endpush
