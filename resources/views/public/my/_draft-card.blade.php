@php
    $tasks = $draft->tasks ?? [];
    $totalTasks = count($tasks);
    $uploadedCount = collect($tasks)->where('exists', true)->count();
    $verifiedCount = collect($tasks)->where('status', 'verified')->count();
    $percent = $totalTasks > 0 ? round(($uploadedCount / $totalTasks) * 100) : 100;

    $teamName = $draft->payload['team_name'] ?? 'Tim';
    $eventTitle = $draft->event?->title ?? 'Turnamen';
    $eventSlug = $draft->event?->slug;
    $categoryName = $draft->category?->name ?? 'Kategori Umum';
    $venueName = $draft->event?->venue?->name ?? 'Venue Terjadwal';
    $startDate = $draft->event?->starts_at?->format('d M Y');
    $expiresAt = $draft->expires_at ? $draft->expires_at->diffForHumans() : null;
    $userRoles = $draft->user_roles ?? [];
    $isAthlete = (bool) ($draft->is_athlete ?? true);
    $isDraftOwner = (int) $draft->user_id === (int) auth()->id();
@endphp

<div class="card mb-3 border border-200 shadow-none overflow-hidden" id="draft-{{ $draft->id }}">
    <div class="card-header bg-body-tertiary border-bottom border-200 py-3">
        <div class="row align-items-center g-2">
            <div class="col-12 col-md">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge rounded-pill badge-subtle-info fs-11">
                        <span class="fas fa-spinner fa-spin me-1"></span>Pendaftaran berjalan
                    </span>
                    <span class="badge badge-subtle-primary">
                        <span class="fas fa-users me-1"></span>{{ $teamName }}
                    </span>
                    <span class="badge badge-subtle-secondary">
                        <span class="fas fa-layer-group me-1"></span>{{ $categoryName }}
                    </span>
                    @foreach($userRoles as $roleBadge)
                        <span class="badge badge-subtle-warning">
                            <span class="fas fa-user-tag me-1" aria-hidden="true"></span>{{ $roleBadge }}
                        </span>
                    @endforeach
                </div>
                <h4 class="mb-0 fs-9 fw-bold">
                    @if($eventSlug)
                        <a href="{{ route('events.show', $eventSlug) }}" class="text-900 text-decoration-none hover-primary">
                            {{ $eventTitle }}
                        </a>
                    @else
                        {{ $eventTitle }}
                    @endif
                </h4>
            </div>
            <div class="col-12 col-md-auto text-md-end">
                <div class="text-600 fs-11">
                    @if($venueName)
                        <span class="d-inline-block me-3"><span class="fas fa-map-marker-alt text-danger me-1"></span>{{ $venueName }}</span>
                    @endif
                    @if($startDate)
                        <span class="d-inline-block me-3"><span class="fas fa-calendar-alt text-primary me-1"></span>{{ $startDate }}</span>
                    @endif
                    @if($expiresAt)
                        <span class="d-inline-block text-warning"><span class="fas fa-hourglass-half me-1"></span>Batas draft: {{ $expiresAt }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div class="card-body p-3 p-md-4">
        @if($isAthlete)
            @if(! empty($draft->athlete_pending_approval))
                @php
                    $picName = $draft->pic_name ?? 'Pengurus / Pelatih Tim';
                    $picPhone = $draft->pic_phone ?? null;
                    $waDigits = $picPhone ? preg_replace('/[^0-9]/', '', $picPhone) : '';
                    if ($waDigits !== '' && str_starts_with($waDigits, '0')) {
                        $waDigits = '62'.substr($waDigits, 1);
                    }
                    $waText = rawurlencode("Halo {$picName}, saya sudah mendaftar lewat Link Roster untuk tim {$teamName} di {$eventTitle}. Mohon dibantu ACC (Setujui Masuk Tim) ya. Terima kasih!");
                @endphp
                <div class="alert alert-warning border-0 d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 mb-3 fs-10 rounded" role="alert">
                    <div class="d-flex align-items-start gap-2">
                        <span class="fas fa-user-clock text-warning fs-8 mt-1 flex-shrink-0" aria-hidden="true"></span>
                        <div>
                            <strong>Menunggu ACC Masuk Tim:</strong> Anda belum disetujui masuk roster oleh pendaftar tim (<strong>{{ $picName }}</strong>{{ $picPhone ? ' · '.$picPhone : '' }}).
                            Silakan hubungi pendaftar tim Anda agar segera klik <strong>Setujui Masuk Tim</strong>. Sambil menunggu, Anda tetap bisa melengkapi berkas di bawah.
                        </div>
                    </div>
                    @if($waDigits !== '')
                        <a href="https://wa.me/{{ $waDigits }}?text={{ $waText }}" target="_blank" rel="noopener" class="btn btn-sm btn-success flex-shrink-0">
                            <span class="fab fa-whatsapp me-1" aria-hidden="true"></span>Hubungi Pendaftar Tim
                        </a>
                    @endif
                </div>
            @endif
            {{-- Explanatory notification --}}
            <div class="alert alert-subtle-warning border-0 d-flex align-items-start p-3 mb-3 fs-10 rounded" role="alert">
                <span class="fas fa-info-circle text-warning fs-8 me-2 mt-1"></span>
                <div>
                    <strong>Status Roster Draft:</strong> Anda masuk roster draft sebagai atlet, belum peserta resmi. Lengkapi dokumen pribadi berikut sesuai kategori.
                </div>
            </div>

            {{-- Progress Bar --}}
            @if($totalTasks > 0)
            <div class="mb-3 p-3 bg-body-tertiary rounded border border-200">
                <div class="d-flex justify-content-between align-items-center mb-1 fs-11 fw-semi-bold">
                    <span class="text-700">
                        <span class="fas fa-tasks text-primary me-1"></span> Kelengkapan Berkas Atlet Anda
                    </span>
                    <span class="{{ $percent === 100 ? 'text-success' : 'text-primary' }}">
                        {{ $uploadedCount }} dari {{ $totalTasks }} Berkas Terunggah ({{ $percent }}%)
                    </span>
                </div>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar {{ $percent === 100 ? 'bg-success' : 'bg-primary' }} progress-bar-striped progress-bar-animated" role="progressbar" style="width: {{ $percent }}%" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
            @endif

            {{-- Documents Checklist --}}
            <h6 class="fs-10 fw-bold mb-2 text-700 text-uppercase">
                <span class="fas fa-file-alt text-primary me-1"></span> Berkas Persyaratan Kategori:
            </h6>
            @include('public.my._athlete-documents', ['registration' => $draft, 'kind' => 'draft'])
        @else
            <div class="alert alert-subtle-info border-0 d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 mb-0 fs-10 rounded" role="status">
                <div>
                    <span class="fas fa-user-tie text-info me-1" aria-hidden="true"></span>
                    <strong>Peran Anda: {{ implode(', ', $userRoles ?: ['Tenaga Pendukung']) }}.</strong>
                    Anda terdaftar pada draft tim ini dan tidak perlu mengunggah berkas atlet pribadi.
                </div>
                @if($isDraftOwner && $eventSlug)
                    <a href="{{ route('panel.community-events.create', ['slug' => $eventSlug, 'draft_id' => $draft->id, 'step' => 'roster']) }}" class="btn btn-sm btn-primary flex-shrink-0">
                        <span class="fas fa-edit me-1" aria-hidden="true"></span>Lanjutkan Pendaftaran Tim
                    </a>
                @endif
            </div>
        @endif

        @if(! empty($draft->license_slots))
            <div class="mt-3 pt-3 border-top">
                <h6 class="fs-10 fw-bold mb-2 text-700 text-uppercase">
                    <span class="fas fa-id-card text-primary me-1" aria-hidden="true"></span> Foto Lisensi Pelatih (Opsional):
                </h6>
                <div class="d-flex flex-column gap-2">
                    @foreach($draft->license_slots as $slot)
                        <div class="border rounded bg-body-tertiary p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                            <div class="fs-10">
                                <div class="fw-semi-bold">{{ $slot['role_name'] }} — Foto Lisensi</div>
                                @if($slot['uploaded'])
                                    <div class="text-success fs-11 mt-1">
                                        <span class="fas fa-check-circle me-1" aria-hidden="true"></span>
                                        Tersimpan: <strong>{{ $slot['uploaded']['name'] ?? 'Lisensi' }}</strong> ({{ round(($slot['uploaded']['size'] ?? 0) / 1024) }} KB)
                                    </div>
                                @else
                                    <div class="text-muted fs-11 mt-1">Belum diunggah (Opsional · JPG, PNG, WebP · Maks. 1 MB).</div>
                                @endif
                            </div>
                            @if(! empty($draft->can_upload_license))
                                <form method="POST" action="{{ route('my-events.personnel-license.upload', [$draft->id, $slot['role_id']]) }}" enctype="multipart/form-data" class="d-flex flex-wrap align-items-center gap-2">
                                    @csrf
                                    <input type="file" name="license" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm" style="max-width: 230px;" required aria-label="Unggah foto lisensi {{ $slot['role_name'] }}">
                                    <button type="submit" class="btn btn-sm btn-outline-primary flex-shrink-0">
                                        <span class="fas fa-upload me-1" aria-hidden="true"></span>{{ $slot['uploaded'] ? 'Ganti Lisensi' : 'Unggah Lisensi' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
