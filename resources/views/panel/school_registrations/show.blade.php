@extends('layouts.panel')
@section('title', 'Kewenangan Sekolah')

@section('content')
<div class="card mb-3">
    <div class="card-header bg-body-tertiary">
        <h5 class="mb-0">Kewenangan Sekolah</h5>
    </div>
    <div class="card-body">
        @if($registration->community)
            <div class="d-flex flex-wrap align-items-start gap-3 mb-3 pb-3 border-bottom">
                <div class="flex-shrink-0">
                    @if(! empty($hasValidLogo))
                        <img
                            id="schoolLogoPreviewImg"
                            src="{{ Storage::url($registration->community->logo) }}"
                            alt="Logo {{ $registration->community->name }}"
                            class="rounded border bg-white p-1"
                            style="width: 72px; height: 72px; object-fit: contain;"
                        >
                    @else
                        <div
                            id="schoolLogoPlaceholder"
                            class="rounded border bg-body-tertiary d-flex flex-column align-items-center justify-content-center text-muted"
                            style="width: 72px; height: 72px; border-style: dashed !important;"
                            title="Logo sekolah belum tersedia"
                        >
                            <span class="fas fa-school fs-7 opacity-50" aria-hidden="true"></span>
                            <span class="fs-11 mt-1">No Logo</span>
                        </div>
                        <img
                            id="schoolLogoPreviewImg"
                            src=""
                            alt="Preview Logo {{ $registration->community->name }}"
                            class="rounded border bg-white p-1 d-none"
                            style="width: 72px; height: 72px; object-fit: contain;"
                        >
                    @endif
                </div>

                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h6 class="fw-bold mb-0">{{ $registration->community->name }}</h6>
                            @if($registration->npsn)
                                <div class="text-muted fs-11 mt-1">NPSN: {{ $registration->npsn }}</div>
                            @endif
                        </div>

                        @if(! empty($hasValidLogo))
                            <button
                                type="button"
                                class="btn btn-outline-secondary btn-sm"
                                data-bs-toggle="collapse"
                                data-bs-target="#schoolLogoUploadBox"
                                aria-expanded="{{ $errors->has('logo') ? 'true' : 'false' }}"
                            >
                                <span class="fas fa-image me-1" aria-hidden="true"></span>Ganti Logo
                            </button>
                        @endif
                    </div>

                    @if(empty($hasValidLogo))
                        <div class="mt-2">
                            <span class="badge badge-subtle-warning fs-11">
                                <span class="fas fa-exclamation-circle me-1" aria-hidden="true"></span>Logo sekolah belum diunggah atau tidak ditemukan. Silakan unggah ulang di bawah ini.
                            </span>
                        </div>
                    @endif

                    <div
                        id="schoolLogoUploadBox"
                        class="collapse mt-2 {{ empty($hasValidLogo) || $errors->has('logo') ? 'show' : '' }}"
                    >
                        <form
                            method="POST"
                            action="{{ route('panel.school-registrations.logo', $registration->id) }}"
                            enctype="multipart/form-data"
                            class="border rounded p-2 bg-body-tertiary"
                        >
                            @csrf
                            <label for="school_logo_input" class="form-label fs-11 fw-bold mb-1">
                                {{ empty($hasValidLogo) ? 'Unggah Logo Sekolah' : 'Unggah Logo Baru' }} <span class="text-danger">*</span>
                            </label>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <input
                                    id="school_logo_input"
                                    type="file"
                                    name="logo"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="form-control form-control-sm @error('logo') is-invalid @enderror"
                                    style="max-width: 320px;"
                                    required
                                    onchange="previewSchoolRegistrationLogo(this)"
                                >
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <span class="fas fa-upload me-1" aria-hidden="true"></span>Simpan Logo
                                </button>
                            </div>
                            @error('logo')
                                <div class="text-danger fs-11 mt-1">{{ $message }}</div>
                            @enderror
                            <div class="form-text fs-11 mb-0">Format: JPG, PNG, WEBP (maksimal 2 MB).</div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        @php
            $authorityStatusMap = [
                'approved' => ['label' => 'Disetujui', 'class' => 'badge-subtle-success'],
                'pending' => ['label' => 'Menunggu pemeriksaan', 'class' => 'badge-subtle-warning'],
                'rejected' => ['label' => 'Ditolak', 'class' => 'badge-subtle-danger'],
            ];
            $currentAuth = $authorityStatusMap[$registration->status] ?? [
                'label' => ucfirst((string) $registration->status),
                'class' => 'badge-subtle-secondary',
            ];

            $communityStatusKey = $registration->community?->status ?? 'draft';
            $communityStatusMap = [
                'draft' => ['label' => 'Draft', 'class' => 'badge-subtle-secondary'],
                'verified' => ['label' => 'Terverifikasi', 'class' => 'badge-subtle-success'],
                'pending' => ['label' => 'Menunggu pemeriksaan', 'class' => 'badge-subtle-warning'],
                'rejected' => ['label' => 'Ditolak', 'class' => 'badge-subtle-danger'],
            ];
            $currentCommStatus = $communityStatusMap[$communityStatusKey] ?? [
                'label' => ucfirst((string) $communityStatusKey),
                'class' => 'badge-subtle-secondary',
            ];
        @endphp

        @if($registration->status === 'approved')
            <div class="alert alert-success mb-3" role="alert">
                Kewenangan sekolah telah disetujui.
            </div>
        @elseif($registration->email_verified_at)
            <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="status">
                <div class="fs-10">
                    <span class="fas fa-unlock-alt me-1" aria-hidden="true"></span>
                    <strong>Sekolah tersimpan — email terverifikasi, seluruh fitur panel komunitas kini terbuka!</strong><br>
                    Anda sudah dapat mengelola profil sekolah, pengurus, pelatih, roster atlet, dan pendaftaran turnamen secara penuh.
                </div>
                <a href="{{ $resumeUrl ?: route('panel.community-events.index') }}" class="btn btn-primary btn-sm flex-shrink-0">
                    <span class="fas fa-arrow-right me-1" aria-hidden="true"></span>{{ $resumeUrl ? 'Lanjut Daftar Event' : 'Lanjut Kelola & Turnamen' }}
                </a>
            </div>
            <div class="alert alert-warning d-flex align-items-start gap-2 mb-3" role="alert">
                <span class="fas fa-exclamation-triangle mt-1 flex-shrink-0" aria-hidden="true"></span>
                <div class="fs-10">
                    <strong>Berkas kewenangan sekolah belum diverifikasi admin.</strong>
                    @if($registration->evidence_path)
                        Bukti kewenangan (SK / surat tugas) sudah diunggah dan sedang menunggu pemeriksaan admin.
                    @else
                        Harap unggah bukti kewenangan sekolah (SK atau surat tugas) di bawah ini agar status kewenangan dapat diverifikasi admin.
                    @endif
                </div>
            </div>
        @else
            <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="status">
                <div class="fs-10">
                    <strong>Sekolah tersimpan — verifikasi email sekolah untuk membuka seluruh fitur panel!</strong><br>
                    Anda tetap dapat menyiapkan draft tim sekarang sambil memverifikasi email resmi sekolah.
                </div>
                <a href="{{ $resumeUrl ?: route('panel.community-events.index') }}" class="btn btn-primary btn-sm flex-shrink-0">
                    <span class="fas fa-arrow-right me-1" aria-hidden="true"></span>{{ $resumeUrl ? 'Lanjut Daftar Event' : 'Lanjut Siapkan Tim & Turnamen' }}
                </a>
            </div>
        @endif

        @if(! $registration->email_verified_at)
            <div class="alert alert-warning d-flex align-items-start gap-2 mb-3" role="alert">
                <span class="fas fa-exclamation-triangle mt-1 flex-shrink-0" aria-hidden="true"></span>
                <div class="fs-10">
                    <strong>Email resmi sekolah belum diverifikasi</strong> ({{ $registration->contact_email }}).
                    Silakan klik tautan verifikasi di inbox email tersebut, atau klik <strong>Ubah Email</strong> di bawah jika alamat email keliru.
                </div>
            </div>
        @endif

        @if($registration->rejection_reason)
            <div class="alert alert-danger mb-3" role="alert">
                <strong>Alasan Penolakan:</strong> {{ $registration->rejection_reason }}
            </div>
        @endif

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="border rounded p-3 h-100 bg-body-tertiary">
                    <div class="text-muted small">Status Kewenangan</div>
                    <div class="mt-1">
                        <span class="badge {{ $currentAuth['class'] }}">{{ $currentAuth['label'] }}</span>
                    </div>

                    <div class="text-muted small mt-3">Konfirmasi Email Sekolah</div>
                    <div class="mt-1">
                        @if($registration->email_verified_at)
                            <span class="badge badge-subtle-success">Terkonfirmasi</span>
                        @else
                            <span class="badge badge-subtle-warning">Belum terkonfirmasi</span>
                        @endif
                    </div>

                    <div class="text-muted small mt-3">Status Legalitas Komunitas</div>
                    <div class="mt-1">
                        <span class="badge {{ $currentCommStatus['class'] }}">{{ $currentCommStatus['label'] }}</span>
                    </div>
                    @if(($canRequestLegalityVerification ?? $canTransfer) && in_array($communityStatusKey, ['draft', 'rejected'], true))
                        <form method="POST" action="{{ route('panel.school-registrations.request-verification', $registration->id) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">{{ $communityStatusKey === 'rejected' ? 'Ajukan Ulang Verifikasi Legalitas' : 'Ajukan Verifikasi Legalitas' }}</button>
                        </form>
                        <div class="form-text">Profil dan dokumen legalitas wajib lengkap. Pengajuan tidak otomatis menyetujui legalitas.</div>
                    @elseif($communityStatusKey === 'pending')
                        <p class="small text-muted mt-2 mb-0">Legalitas sedang diperiksa admin.</p>
                    @endif
                </div>
            </div>

            <div class="col-md-6">
                <div class="border rounded p-3 h-100 bg-body-tertiary">
                    <div class="text-muted small">Penanggung Jawab Utama</div>
                    <div class="fw-semibold mt-1">
                        {{ $registration->user->name ?? '-' }}
                    </div>

                    <div class="text-muted small mt-3">Email Resmi Sekolah</div>
                    <div class="fw-semibold mt-1 d-flex flex-wrap align-items-center gap-2">
                        <span class="text-break">{{ $registration->contact_email }}</span>
                        @if($registration->status === 'approved')
                            <a href="{{ route('panel.profile.show') }}#school-official-email" class="small">Ubah di Profil</a>
                        @else
                            <button type="button" class="btn btn-link btn-sm p-0 small" data-bs-toggle="collapse" data-bs-target="#edit-pending-school-email" aria-expanded="{{ $errors->has('contact_email') ? 'true' : 'false' }}">
                                Ubah Email
                            </button>
                        @endif
                    </div>
                    @if(in_array($registration->status, ['pending', 'rejected'], true))
                        <div id="edit-pending-school-email" class="collapse mt-2 {{ $errors->has('contact_email') ? 'show' : '' }}">
                            <form method="POST" action="{{ route('panel.school-registrations.update-email', $registration->id) }}" class="border rounded p-2 bg-body">
                                @csrf
                                @method('PUT')
                                <label for="pending_contact_email" class="form-label fs-11 fw-bold mb-1">Email Resmi Sekolah Baru <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <input id="pending_contact_email" type="email" name="contact_email" class="form-control @error('contact_email') is-invalid @enderror" required value="{{ old('contact_email', $registration->contact_email) }}" placeholder="email@sekolah.sch.id">
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                </div>
                                @error('contact_email')
                                    <div class="text-danger fs-11 mt-1">{{ $message }}</div>
                                @enderror
                                <div class="form-text fs-11">Menyimpan email baru akan langsung mengirim ulang tautan verifikasi.</div>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if(!$registration->email_verified_at && $registration->status === 'pending')
            <form method="POST" action="{{ route('panel.school-registrations.resend', $registration->id) }}" class="mb-3">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-sm">Kirim Ulang Verifikasi Email</button>
            </form>
        @endif

        @if(in_array($registration->status, ['pending', 'rejected']))
            <div class="border rounded p-3 mb-3 bg-body-tertiary">
                <form method="POST" enctype="multipart/form-data" action="{{ route('panel.school-registrations.evidence', $registration->id) }}">
                    @csrf
                    <div class="mb-2">
                        <label for="evidence" class="form-label fw-semibold">Bukti kewenangan sekolah (SK atau surat tugas) <span class="text-danger">*</span></label>
                        <input id="evidence" name="evidence" type="file" accept="application/pdf,image/png,image/jpeg" class="form-control" required>
                        <div class="form-text fs-11">PDF, PNG, JPEG; maksimal 5 MB. Disimpan privat untuk pemeriksaan admin.</div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Bukti Kewenangan</button>
                </form>
            </div>
        @endif

        @if($resumeUrl)
            <div class="mb-3">
                <a href="{{ $resumeUrl }}" class="btn btn-success"><span class="fas fa-arrow-right me-1"></span>Lanjut Daftar Event</a>
            </div>
        @else
            <div class="mb-3">
                <a href="{{ route('panel.community-events.index') }}" class="btn btn-outline-primary btn-sm"><span class="fas fa-trophy me-1"></span>Lihat &amp; Daftar Turnamen</a>
            </div>
        @endif

        @if($pendingChange)
            @php
                $isEmailOnly = ((string) $pendingChange->target_user_id === (string) $pendingChange->requested_by)
                    && ($pendingChange->target_email === $pendingChange->new_email);
            @endphp
            <div class="alert alert-warning mb-3" role="alert">
                <h6 class="alert-heading fw-bold mb-1">Permintaan Sedang Berjalan</h6>
                <p class="mb-1">
                    @if($isEmailOnly)
                        Permintaan perubahan email resmi sekolah ke <strong>{{ $pendingChange->new_email }}</strong> sedang menunggu konfirmasi.
                    @else
                        Permintaan pengalihan tanggung jawab ke <strong>{{ $pendingChange->target_email }}</strong> sedang menunggu konfirmasi.
                    @endif
                </p>
                @if(!empty($pendingChange->expires_at))
                    <p class="mb-1 small">
                        Batas waktu konfirmasi: {{ \Carbon\Carbon::parse($pendingChange->expires_at)->translatedFormat('d M Y H:i') }}
                    </p>
                @endif
                <p class="mb-0 small text-muted">Mengirim permintaan baru akan membatalkan permintaan sebelumnya secara otomatis.</p>
            </div>
        @endif

        @if($canTransfer)
            <hr class="my-4">
            <details @if($errors->has('target_email') || $errors->has('current_password')) open @endif>
                <summary class="fw-bold fs-10 text-700" style="cursor: pointer;">Pengaturan Lanjutan: Serahkan Tanggung Jawab Sekolah</summary>
                <div class="mt-3">
                    <p class="small text-muted">Penanggung jawab lama tetap aktif sampai penerima menerima secara sah, dan email resmi sekolah tidak berubah.</p>
                    <form method="POST" action="{{ route('panel.school-registrations.authority', $registration->id) }}">
                        @csrf
                        <div class="mb-3">
                            <label for="authority-target-email" class="form-label">Email Penanggung Jawab Baru <span class="text-danger">*</span></label>
                            <input id="authority-target-email" type="email" name="target_email" required class="form-control" placeholder="nama@sekolah.sch.id" value="{{ old('target_email') }}">
                        </div>
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Kata Sandi Akun Anda <span class="text-danger">*</span></label>
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="form-control" required placeholder="Masukkan kata sandi untuk konfirmasi">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Serahkan Tanggung Jawab</button>
                    </form>
                </div>
            </details>
        @endif

        <p class="mt-4 mb-0 small text-muted">Aktivasi pengurus tidak menggantikan pemeriksaan legalitas komunitas atau persyaratan event.</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
function previewSchoolRegistrationLogo(input) {
    var img = document.getElementById('schoolLogoPreviewImg');
    var placeholder = document.getElementById('schoolLogoPlaceholder');
    if (!img || !input.files || !input.files[0]) {
        return;
    }
    var reader = new FileReader();
    reader.onload = function (e) {
        img.src = e.target.result;
        img.classList.remove('d-none');
        if (placeholder) {
            placeholder.classList.add('d-none');
        }
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
@endpush
