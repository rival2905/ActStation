@extends('layouts.public')

@section('title', 'Kegiatan Pendamping — ' . $event->title . ' — ActStation')
@section('meta_description', 'Daftar kegiatan pendamping non-atlet pada ' . $event->title . ' di ActStation.')

@section('content')
@include('public.events._header-and-tabs', [
    'event' => $event,
    'activeTab' => 'activities',
    'h1Class' => 'h2 fw-bolder mb-1',
    'subtitle' => 'Kegiatan Pendamping — Individu atau tim non-atlet, tanpa memerlukan roster olahraga',
])

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
    <span class="fas fa-exclamation-circle me-1"></span>{{ $errors->first() }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
</div>
@endif

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show mb-4" role="status">
    <span class="fas fa-check-circle me-1"></span>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
</div>
@endif

<div class="card mb-4">
    <div class="card-header bg-body-tertiary d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h6 fw-bold mb-0"><span class="fas fa-puzzle-piece text-primary me-2"></span>Kegiatan Pendamping</h2>
            <p class="fs-11 text-muted mb-0 mt-1">Individu atau tim non-atlet. Tidak memerlukan roster olahraga. Pendaftaran tetap diperiksa panitia.</p>
        </div>
        <span class="badge badge-subtle-primary">{{ $activities->count() }} Kegiatan</span>
    </div>
    <div class="card-body">
        @forelse($activities as $activity)
        <section class="card border {{ !$loop->last ? 'mb-3' : 'mb-0' }}">
            <div class="card-body text-break">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <h3 class="h5 fw-bold mb-0">{{ $activity->name }}</h3>
                    <span class="badge {{ $activity->is_open ? 'badge-subtle-success' : 'badge-subtle-secondary' }}">
                        {{ $activity->is_open ? 'Pendaftaran Dibuka' : 'Belum Dibuka' }}
                    </span>
                </div>

                @if($activity->description)
                    <p class="fs-10 text-muted mb-2">{{ $activity->description }}</p>
                @endif

                @if($activity->requirements)
                    <p class="fs-10 mb-2"><strong>Persyaratan:</strong> {{ $activity->requirements }}</p>
                @endif

                <div class="d-flex flex-wrap gap-2 fs-11 text-muted mb-2">
                    <span class="badge bg-body-tertiary text-body border">
                        <span class="fas fa-clock text-primary me-1"></span>{{ $activity->starts_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? 'TBA' }} WIB
                    </span>
                    <span class="badge bg-body-tertiary text-body border">
                        <span class="fas fa-users text-info me-1"></span>{{ $activity->min_members }}–{{ $activity->max_members }} anggota
                    </span>
                    <span class="badge bg-body-tertiary text-body border">
                        Kuota {{ $activity->capacity }} pendaftaran
                    </span>
                </div>

                <p class="fs-10 mb-3">
                    <span class="badge badge-subtle-primary me-1">{{ ['separate' => 'Biaya terpisah', 'included_team' => 'Termasuk per tim olahraga', 'included_institution' => 'Termasuk per instansi (dibagi semua tim)'][$activity->fee_mode] }}</span>
                    <strong>Rp {{ number_format($activity->fee, 0, ',', '.') }}</strong>{{ $activity->fee_mode !== 'separate' ? ' untuk tambahan di luar jatah; paket termasuk Rp 0' : '' }}
                </p>

                @auth
                    <p class="fs-10 mb-3"><strong>Sasaran peserta:</strong> {{ ['all' => 'Semua peserta', 'academic' => 'Sekolah dan kampus', 'school' => 'Sekolah saja', 'university' => 'Kampus saja'][$activity->eligibility_scope ?? 'all'] }}</p>
                    @if(! $activity->is_open)
                        <div class="alert alert-subtle-info py-2 px-3 mb-0 fs-10 border-0">Pendaftaran kegiatan belum dibuka.</div>
                    @else
                        <details class="border rounded p-3 bg-body-tertiary">
                            <summary class="fw-bold text-primary fs-10" style="cursor: pointer;">Daftar kegiatan ini</summary>
                            <form class="mt-3" method="POST" action="{{ route('panel.activities.register', [$event, $activity]) }}">
                                @csrf
                                <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">

                                <div class="mb-3">
                                    <label class="form-label fs-10 fw-bold" for="team-{{ $activity->id }}">Nama peserta / tim</label>
                                    <input id="team-{{ $activity->id }}" class="form-control form-control-sm" name="team_name" maxlength="255" required value="{{ old('team_name', auth()->user()->name) }}">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fs-10 fw-bold" for="parent-{{ $activity->id }}">Tim olahraga dari instansi yang diwakili</label>
                                    <select id="parent-{{ $activity->id }}" name="parent_participant_id" class="form-select form-select-sm" @required($activity->fee_mode !== 'separate' || ($activity->eligibility_scope ?? 'all') !== 'all')>
                                        <option value="">{{ $activity->fee_mode !== 'separate' || ($activity->eligibility_scope ?? 'all') !== 'all' ? 'Pilih tim induk yang sesuai' : 'Tanpa paket / biaya terpisah' }}</option>
                                        @foreach($activity->eligibleParents as $parent)
                                            <option value="{{ $parent->id }}">{{ $parent->team_name }}</option>
                                        @endforeach
                                    </select>
                                    @if($activity->fee_mode === 'included_institution')
                                        <small class="text-muted d-block mt-1">Jatah gratis {{ $activity->included_slots }} tim kegiatan per instansi, bukan per tim olahraga. Beberapa tim olahraga dari sekolah yang sama tetap berbagi jatah ini.</small>
                                    @endif
                                </div>

                                <div class="mb-2">
                                    <label class="form-label fs-10 fw-bold" for="self-{{ $activity->id }}">Akun peserta (ID akun Anda: {{ auth()->id() }})</label>
                                    <input class="form-control form-control-sm" id="self-{{ $activity->id }}" type="number" min="1" name="members[]" value="{{ auth()->id() }}" required>
                                </div>

                                @for($i = 1; $i < $activity->max_members; $i++)
                                    <div class="mb-2">
                                        <label class="form-label fs-10 fw-bold" for="member-{{ $activity->id }}-{{ $i }}">ID akun anggota {{ $i + 1 }} {{ $i < $activity->min_members ? '(wajib)' : '(opsional)' }}</label>
                                        <input id="member-{{ $activity->id }}-{{ $i }}" class="form-control form-control-sm" type="number" min="1" name="members[]" @required($i < $activity->min_members)>
                                    </div>
                                @endfor

                                <p class="fs-11 text-muted mb-3">Anggota memakai akun sendiri. Minta ID akun dari anggota; nama/kontak akun asing tidak dicari atau ditampilkan. Anggota membuka halaman kegiatan event ini untuk menyetujui penunjukan.</p>

                                @if($activity->allow_extra)
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="use_extra" value="1" id="extra-{{ $activity->id }}">
                                        <label class="form-check-label fs-10" for="extra-{{ $activity->id }}">Setuju biaya tambahan jika jatah paket habis.</label>
                                    </div>
                                @endif

                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="consent" value="1" id="consent-{{ $activity->id }}" required>
                                    <label class="form-check-label fs-10" for="consent-{{ $activity->id }}">Saya menyetujui keikutsertaan saya. Anggota lain tetap memberi persetujuan sendiri.</label>
                                </div>

                                <button class="btn btn-primary btn-sm">Kirim pengajuan</button>
                            </form>
                        </details>
                    @endif
                @else
                    <a class="btn btn-primary btn-sm" href="{{ route('panel.login') }}">Masuk untuk mendaftar</a>
                @endauth
            </div>
        </section>
        @empty
            <div class="text-center py-4">
                <div class="mb-3"><span class="fas fa-puzzle-piece fa-3x text-muted"></span></div>
                <h5 class="fw-bold mb-1">Belum ada kegiatan pendamping tersedia</h5>
                <p class="text-muted fs-10 mb-0">Panitia belum membuka kegiatan pendamping untuk event ini.</p>
            </div>
        @endforelse
    </div>
</div>

@auth
<div class="card mb-4">
    <div class="card-header bg-body-tertiary">
        <h2 class="h6 fw-bold mb-0"><span class="fas fa-clipboard-list text-primary me-2"></span>Pendaftaran Kegiatan Saya</h2>
    </div>
    <div class="card-body">
        @forelse($myRegistrations as $registration)
        <div class="card border {{ !$loop->last ? 'mb-3' : 'mb-0' }}">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h3 class="h6 fw-bold mb-0">{{ $registration->team_name }}</h3>
                    <span class="badge badge-subtle-primary">{{ $registration->status }} · Rp {{ number_format($registration->amount, 0, ',', '.') }}</span>
                </div>

                @if($registration->is_escrow_waived)
                    <div class="alert alert-danger py-2 px-3 fs-10 fw-bold mb-2">NON-ESCROW — TRANSFER LANGSUNG KE PANITIA</div>
                @endif

                <div class="d-flex flex-wrap gap-2 mb-2">
                    @if($registration->amount > 0 && in_array($registration->status, ['pending_payment', 'confirmed']) && (int) $registration->user_id === (int) auth()->id())
                        <a class="btn btn-outline-primary btn-xs" href="{{ route('panel.activities.checkout', [$event, $registration]) }}">Lihat tagihan / pembayaran</a>
                    @endif
                    @foreach($registration->members->where('user_id', auth()->id()) as $member)
                        <a class="btn btn-outline-secondary btn-xs" href="{{ route('panel.event-questions.edit', [$event, 'participant', $member->id]) }}">Lengkapi pertanyaan peserta kegiatan</a>
                    @endforeach
                </div>

                @if($registration->members->contains(fn ($member) => (int) $member->user_id === (int) auth()->id() && ! $member->accepted_at))
                    <form class="mt-2 pt-2 border-top" method="POST" action="{{ route('panel.activities.accept', [$event, $registration->event_activity_id, $registration]) }}">
                        @csrf
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="consent" value="1" id="accept-{{ $registration->id }}" required>
                            <label class="form-check-label fs-10" for="accept-{{ $registration->id }}">Saya bersedia mengikuti kegiatan ini.</label>
                        </div>
                        <button class="btn btn-primary btn-sm">Setujui keikutsertaan saya</button>
                    </form>
                @endif
            </div>
        </div>
        @empty
            <p class="text-muted fs-10 mb-0">Belum ada pengajuan atau penunjukan kegiatan.</p>
        @endforelse
    </div>
</div>
@endauth
@endsection
