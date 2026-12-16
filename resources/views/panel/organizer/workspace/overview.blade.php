@php
    $workspace ??= 'organizer';
    $isAdmin = $workspace === 'admin';
    $creator = $event->user;
    $canViewCreatorAccount = $isAdmin && $creator && auth()->user()?->can('user.view');
    $workspaceRoutePrefix = $isAdmin ? 'admin.events.workspace.' : 'panel.organizer.';
    $categoriesRoute = $isAdmin ? 'admin.events.categories.index' : 'panel.organizer.categories.index';
    $canEditEvent = $isAdmin ? auth()->user()?->can('event.update') : app(\App\Modules\Event\Services\EventCommitteeAccess::class)->owner($event, auth()->user());
    $canViewTeams = ! $isAdmin || auth()->user()?->can('event-participant.view');
    $canViewCategories = ! $isAdmin || auth()->user()?->can('event-category.view');
    $canViewFinance = ! $isAdmin || auth()->user()?->can('transaction.view');
    $editEventUrl = route($isAdmin ? 'admin.events.edit' : 'panel.organizer.events.edit', $event);
    $statusLabel = ['draft' => 'Draf', 'pending_approval' => 'Menunggu persetujuan', 'published' => 'Dipublikasikan', 'ongoing' => 'Sedang berlangsung', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$event->status] ?? ucfirst(str_replace('_', ' ', $event->status));
    $statusColor = ['draft' => 'secondary', 'pending_approval' => 'warning', 'published' => 'primary', 'ongoing' => 'success', 'completed' => 'info', 'cancelled' => 'danger'][$event->status] ?? 'secondary';
    $publicAvailable = in_array($event->status, ['published', 'ongoing', 'completed']);
    $datesReady = $event->starts_at && $event->ends_at && $event->starts_at->lt($event->ends_at);
    $categoriesReady = $event->categories->isNotEmpty();
    $deadlinePassed = $event->registration_deadline?->isPast() ?? false;
    $kycLabel = ['verified' => 'Identitas penyelenggara terverifikasi', 'pending' => 'Menunggu pemeriksaan identitas', 'rejected' => 'Identitas perlu diperbaiki'][$event->user?->kyc_status] ?? 'Identitas belum terverifikasi';
    $docLabels = ['federation_recommendation' => 'Rekomendasi induk cabor', 'perbasi_recommendation' => 'Rekomendasi induk cabor', 'technical_handbook' => 'Buku panduan teknis', 'police_permit' => 'Izin keramaian', 'venue_approval' => 'Izin tempat', 'medical_permit' => 'Layanan medis', 'insurance_policy' => 'Asuransi', 'other' => 'Dokumen pendukung'];
@endphp
@extends($isAdmin ? 'layouts.app' : 'layouts.panel')
@section('title', 'Workspace Event: '.$event->title)
@section('content')
<div class="card mb-3 overflow-hidden" id="event-workspace-overview">
    <div class="card-body p-3 p-lg-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div class="flex-grow-1" style="min-width:0">
                <a class="fs-10 text-decoration-none" href="{{ route($isAdmin ? 'admin.events.show' : 'panel.organizer.events.index', $isAdmin ? $event : []) }}"><span class="fas fa-arrow-left me-1" aria-hidden="true"></span>{{ $isAdmin ? 'Detail admin' : 'Semua event saya' }}</a>
                <div class="d-flex align-items-center flex-wrap gap-2 mt-3 mb-2">
                    <span class="text-primary fw-semi-bold fs-10">WORKSPACE EVENT</span>
                    <span class="badge badge-subtle-{{ $statusColor }}">{{ $statusLabel }}</span>
                </div>
                <h1 class="fs-6 mb-2 text-break">{{ $event->title }}</h1>
                <div class="text-body-secondary fs-10 d-flex flex-wrap gap-3">
                    <span><span class="fas fa-trophy me-1" aria-hidden="true"></span>{{ $event->sportCategory?->name ?? 'Cabang olahraga belum diatur' }}</span>
                    <span><span class="fas fa-calendar-alt me-1" aria-hidden="true"></span>{{ $event->starts_at?->format('d M Y') ?? 'Tanggal belum diatur' }} — {{ $event->ends_at?->format('d M Y') ?? 'Belum diatur' }}</span>
                    <span><span class="fas fa-map-marker-alt me-1" aria-hidden="true"></span>{{ $event->venue?->name ?? 'Lokasi belum ditautkan' }}</span>
                </div>
                @if($isAdmin)
                    <div class="d-flex align-items-center flex-wrap gap-2 mt-3 fs-10">
                        <span class="text-body-secondary text-break"><span class="fas fa-user me-1" aria-hidden="true"></span>Dibuat oleh: <strong class="text-body">{{ $creator?->name ?? 'Akun pembuat tidak tersedia' }}</strong></span>
                        @if($canViewCreatorAccount)
                            <button class="btn btn-falcon-default py-2" type="button" data-bs-toggle="modal" data-bs-target="#eventCreatorModal" aria-haspopup="dialog">Detail akun</button>
                        @endif
                    </div>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if($canEditEvent)
                    <a href="{{ $editEventUrl }}" class="btn btn-falcon-default btn-sm"><span class="fas fa-cog me-1" aria-hidden="true"></span>Pengaturan event</a>
                @endif
                @if($publicAvailable)
                    <a href="{{ route('events.show', $event->slug) }}" target="_blank" rel="noopener" class="btn btn-falcon-primary btn-sm">Lihat halaman publik <span class="fas fa-external-link-alt ms-1" aria-hidden="true"></span><span class="visually-hidden">(tab baru)</span></a>
                @endif
            </div>
        </div>
        <div class="border-top mt-3 pt-3 d-flex flex-wrap justify-content-between gap-2 fs-10">
            <span>Pengaturan pendaftaran: <strong>{{ $event->registration_open ? 'Aktif' : 'Nonaktif' }}</strong></span>
            <span class="{{ $deadlinePassed ? 'text-danger' : 'text-body-secondary' }}">Batas pendaftaran: <strong>{{ $event->registration_deadline?->format('d M Y, H:i') ?? 'Belum diatur' }}</strong>{{ $deadlinePassed ? ' · Tenggat telah lewat' : '' }}</span>
        </div>
        <p class="fs-11 text-body-secondary mt-2 mb-0">Pendaftaran juga mengikuti status publikasi, jadwal, kapasitas, dan aturan setiap kategori.</p>
    </div>
</div>

@if($event->kyc_notes && $event->status === 'draft')
    <div class="alert alert-warning" role="alert"><h2 class="fs-9">Perbaikan dari admin</h2><p class="mb-0">{{ $event->kyc_notes }}</p></div>
@endif
@if($event->status === 'cancelled')
    <div class="alert alert-danger" role="status"><strong>Event dibatalkan.</strong> {{ $event->cancel_reason ?: 'Hubungi admin untuk penjelasan lebih lanjut.' }}</div>
@endif

<section class="card py-0 mb-3 border-start border-3 border-primary" aria-labelledby="workspace-next-title">
    <div class="card-body d-md-flex align-items-center justify-content-between gap-3">
        <div>
            <h2 class="fs-9 text-primary mb-2" id="workspace-next-title">Langkah berikutnya</h2>
            @if($event->status === 'draft')
                <h3 class="fs-8 mb-2">{{ ! $categoriesReady ? 'Buat kategori kompetisi pertama' : (! $datesReady ? 'Lengkapi tanggal pelaksanaan' : 'Tinjau persiapan sebelum mengajukan publikasi') }}</h3>
                <p class="fs-10 text-body-secondary mb-0">Minimal satu kategori dan tanggal mulai sebelum tanggal selesai diperlukan untuk pengajuan. Persetujuan tetap dilakukan admin.</p>
            @elseif($event->status === 'pending_approval')
                <h3 class="fs-8 mb-2">{{ $isAdmin ? 'Event ini menunggu persetujuan admin' : 'Pengajuan sedang diperiksa admin' }}</h3>
                <p class="fs-10 text-body-secondary mb-0">{{ $isAdmin ? 'Tinjau kelayakan event, dokumen, dan identitas penyelenggara sebelum menyetujui atau menolak publikasi.' : 'Tidak perlu mengajukan ulang. Periksa dokumen dan pembagian tugas panitia sambil menunggu keputusan.' }}</p>
            @elseif(in_array($event->status, ['completed', 'cancelled']))
                <h3 class="fs-8 mb-2">Tinjau hasil dan administrasi akhir</h3>
                <p class="fs-10 text-body-secondary mb-0">Periksa catatan peserta, hasil pertandingan, dan status dana melalui menu terkait.</p>
            @else
                <h3 class="fs-8 mb-2">{{ $pendingTeams > 0 ? $pendingTeams.' tim masih dalam proses' : 'Pantau peserta dan persiapan pertandingan' }}</h3>
                <p class="fs-10 text-body-secondary mb-0">Lihat status tiap tim sebelum memeriksa berkas atau mengonfirmasi pembayaran. Pembayaran saja bukan konfirmasi peserta.</p>
            @endif
        </div>
        <div class="mt-3 mt-md-0 flex-shrink-0">
            @if($event->status === 'draft' && ! $categoriesReady && $canViewCategories)
                <a class="btn btn-primary" href="{{ route($categoriesRoute, $event) }}">Atur kategori <span class="fas fa-arrow-right ms-1" aria-hidden="true"></span></a>
            @elseif($event->status === 'draft' && ! $datesReady && $canEditEvent)
                <a class="btn btn-primary" href="{{ $editEventUrl }}">Lengkapi tanggal</a>
            @elseif(! $isAdmin && $canEditEvent && $event->status === 'draft' && $categoriesReady && $datesReady)
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#submitEventReviewModal">Ajukan publikasi</button>
            @elseif($isAdmin && $event->status === 'pending_approval' && auth()->user()?->can('event.publish'))
                <div class="d-flex flex-wrap gap-2">
                    <form action="{{ route('admin.events.moderation.approve', $event->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-success" onclick="return confirm('Setujui publikasi event «{{ $event->title }}»? Event akan dipublikasikan dan terbuka untuk pendaftaran.')">
                            <span class="fas fa-check me-1" aria-hidden="true"></span>Setujui & Publikasikan
                        </button>
                    </form>
                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#adminRejectEventModal">
                        <span class="fas fa-times me-1" aria-hidden="true"></span>Tolak / Minta Revisi
                    </button>
                </div>
            @elseif($canViewTeams && $publicAvailable)
                <a class="btn btn-primary" href="{{ route($workspaceRoutePrefix.'teams.index', $event) }}">Lihat tim peserta</a>
            @else
                <a class="btn btn-falcon-default" href="#workspace-preparation">Lihat persiapan</a>
            @endif
        </div>
    </div>
</section>

<div class="row g-3 mb-3" aria-label="Ringkasan aktivitas event">
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body">
        <div class="fs-10 text-body-secondary mb-2">Tim terkonfirmasi</div><div class="fs-6 fw-bold">{{ $confirmedTeams }} <span class="fs-10 text-body-secondary fw-normal">/ {{ $totalTeams }}</span></div>
        <p class="fs-11 text-body-secondary mb-0">{{ $pendingTeams }} terdaftar / menunggu pembayaran · {{ $waitingListTeams }} daftar tunggu</p>
    </div></div></div>
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body">
        <div class="fs-10 text-body-secondary mb-2">Pertandingan selesai</div><div class="fs-6 fw-bold">{{ $finishedGames }} <span class="fs-10 text-body-secondary fw-normal">/ {{ $totalGames }}</span></div>
        <p class="fs-11 text-body-secondary mb-0">{{ $totalGames ? ($totalGames - $finishedGames).' belum selesai' : 'Belum ada pertandingan' }}</p>
    </div></div></div>
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body">
        <div class="fs-10 text-body-secondary mb-2">Tiket penonton terjual</div><div class="fs-6 fw-bold">{{ $ticketCount }}</div>
        <p class="fs-11 text-body-secondary mb-0">Penjualan tiket, bukan jumlah pengunjung masuk.</p>
    </div></div></div>
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body">
        <div class="fs-10 text-body-secondary mb-2">{{ $canViewFinance ? 'Dana tercatat dalam escrow' : 'Kategori kompetisi' }}</div>
        <div class="fs-8 fw-bold text-break">{{ $canViewFinance ? 'Rp '.number_format($escrowSummary['total_escrow'], 0, ',', '.') : $event->categories->count() }}</div>
        <p class="fs-11 text-body-secondary mb-0">{{ $canViewFinance ? 'Total transaksi dibayar yang masuk perhitungan escrow, bukan saldo siap cair.' : 'Aturan peserta mengikuti kategori.' }}</p>
    </div></div></div>
</div>

@include('events._workspace_nav', ['event' => $event, 'workspace' => $workspace, 'activeTab' => 'overview'])

<div class="row g-3">
    <section class="col-xl-7 py-0" id="workspace-preparation" aria-labelledby="preparation-title">
        <div class="card h-100">
            <div class="card-header border-bottom"><h2 class="fs-9 mb-1" id="preparation-title">Persiapan event</h2><p class="fs-10 text-body-secondary mb-0">Status tersimpan, bukan jaminan seluruh persyaratan sudah disetujui.</p></div>
            <div class="card-body">
                <div class="d-flex justify-content-between flex-wrap gap-2 pb-3 border-bottom">
                    <div><h3 class="fs-10 mb-1">Identitas penyelenggara</h3><span class="text-body-secondary fs-10">{{ $event->user?->name ?? 'Penyelenggara belum tersedia' }}</span></div>
                    <span class="fs-10 {{ $event->user?->kyc_status === 'verified' ? 'text-success' : 'text-warning' }}">{{ $kycLabel }}</span>
                </div>
                <div class="d-flex justify-content-between flex-wrap gap-2 py-3 border-bottom">
                    <div><h3 class="fs-10 mb-1">Tanggal pelaksanaan</h3><span class="text-body-secondary fs-10">{{ $datesReady ? 'Tanggal mulai dan selesai sudah tersusun.' : 'Isi tanggal mulai sebelum tanggal selesai.' }}</span></div>
                    @if($canEditEvent)<a class="fs-10" href="{{ $editEventUrl }}">Periksa tanggal</a>@endif
                </div>
                <div class="d-flex justify-content-between flex-wrap gap-2 py-3 border-bottom">
                    <div><h3 class="fs-10 mb-1">Kategori kompetisi</h3><span class="text-body-secondary fs-10">{{ $categoriesReady ? $event->categories->count().' kategori tersedia. Tinjau usia, gender, kuota, biaya, dan dokumen.' : 'Belum ada kategori' }}</span></div>
                    @if($canViewCategories)<a class="fs-10" href="{{ route($categoriesRoute, $event) }}">Atur kategori</a>@endif
                </div>
                <div class="d-flex justify-content-between flex-wrap gap-2 pt-3">
                    <div><h3 class="fs-10 mb-1">Dokumen legalitas &amp; teknis</h3><span class="text-body-secondary fs-10">{{ $event->documents->count() }} berkas · {{ $event->documents->where('status', 'verified')->count() }} terverifikasi · {{ $event->documents->where('status', 'rejected')->count() }} ditolak</span></div>
                    <a class="fs-10" href="{{ route($workspaceRoutePrefix.'documents.index', $event) }}">Periksa dokumen</a>
                </div>
            </div>
        </div>
    </section>
    <section class="col-xl-5 py-0" aria-labelledby="payment-settings-title">
        <div class="card h-100">
            <div class="card-header border-bottom"><h2 class="fs-9 mb-1" id="payment-settings-title">Pembayaran &amp; rekening</h2><p class="fs-10 text-body-secondary mb-0">Pisahkan transfer langsung dan dana dalam escrow.</p></div>
            <div class="card-body">
                <div class="d-flex justify-content-between gap-2 mb-2"><span class="fs-10">Transfer manual</span><span class="badge badge-subtle-{{ $event->allow_manual_payment ? 'warning' : 'secondary' }}">{{ $event->allow_manual_payment ? 'Diaktifkan' : 'Nonaktif' }}</span></div>
                <p class="fs-10 text-body-secondary">Transfer langsung ke penyelenggara tidak termasuk escrow platform.</p>
                @if($event->allow_manual_payment && $canEditEvent)
                    <details class="border rounded p-3 mb-3">
                        <summary class="text-primary fs-10">Lihat rekening tujuan transfer</summary>
                        <dl class="fs-10 mb-0 mt-3 text-break"><dt>Bank</dt><dd>{{ $event->manual_bank_name ?: 'Belum diisi' }}</dd><dt>Nomor rekening</dt><dd class="font-monospace">{{ $event->manual_bank_account_number ?: 'Belum diisi' }}</dd><dt>Atas nama</dt><dd>{{ $event->manual_bank_account_holder ?: 'Belum diisi' }}</dd><dt>Petunjuk pembayaran</dt><dd class="mb-0">{{ $event->manual_payment_instructions ?: 'Belum diisi' }}</dd></dl>
                    </details>
                @endif
                <div class="d-flex flex-wrap gap-2">
                    @if($canEditEvent)<a href="{{ $editEventUrl }}" class="btn btn-falcon-default btn-sm">Pengaturan rekening</a>@endif
                    @if($canViewFinance)<a href="{{ route($workspaceRoutePrefix.'payouts.index', $event) }}" class="btn btn-falcon-default btn-sm">Rincian dana &amp; pencairan</a>@endif
                </div>
                <p class="fs-11 text-body-secondary mt-3 mb-0">Pencairan mengikuti syarat event dan pemeriksaan admin, bukan transfer otomatis.</p>
            </div>
        </div>
    </section>
</div>

<section class="card py-0 mt-3" aria-labelledby="workspace-documents-title">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 border-bottom">
        <div><h2 class="fs-9 mb-1" id="workspace-documents-title">Dokumen event</h2><p class="fs-10 text-body-secondary mb-0">Unggah, periksa catatan, dan atur akses di satu tempat.</p></div>
        <a class="btn btn-falcon-primary btn-sm" href="{{ route($workspaceRoutePrefix.'documents.index', $event) }}">Kelola dokumen</a>
    </div>
    <div class="card-body">
        @forelse($event->documents as $doc)
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 {{ ! $loop->last ? 'pb-3 mb-3 border-bottom' : '' }}">
                <div style="min-width:0"><h3 class="fs-10 mb-1 text-break">{{ $doc->name }}</h3><div class="fs-11 text-body-secondary">{{ $docLabels[$doc->category] ?? 'Dokumen pendukung' }} · {{ $doc->is_public ? 'Akses publik' : 'Akses internal' }}</div>@if($doc->notes)<p class="fs-10 text-danger mt-1 mb-0 text-break">{{ $doc->notes }}</p>@endif</div>
                <span class="badge badge-subtle-{{ $doc->status === 'verified' ? 'success' : ($doc->status === 'rejected' ? 'danger' : 'warning') }}">{{ $doc->status === 'verified' ? 'Terverifikasi' : ($doc->status === 'rejected' ? 'Perlu perbaikan' : 'Menunggu pemeriksaan') }}</span>
            </div>
        @empty
            <div class="text-center py-3"><span class="fas fa-folder-open fs-5 text-400 mb-3" aria-hidden="true"></span><h3 class="fs-9">Belum ada dokumen event</h3><p class="fs-10 text-body-secondary mb-0">Mulai dari rekomendasi induk cabor dan buku panduan teknis sesuai kebutuhan event. Berkas yang diunggah belum otomatis terverifikasi.</p></div>
        @endforelse
    </div>
</section>

@php
    $ownershipTransfers ??= collect();
    $canViewTransferEmails = $isAdmin ? $canViewCreatorAccount : $canEditEvent;
    $pendingOwnershipTransfer ??= null;
    $transferStatusMap = [
        'pending' => ['label' => 'Menunggu Persetujuan', 'class' => 'badge-subtle-warning'],
        'accepted' => ['label' => 'Diterima', 'class' => 'badge-subtle-success'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'badge-subtle-danger'],
        'cancelled' => ['label' => 'Dibatalkan', 'class' => 'badge-subtle-secondary'],
        'expired' => ['label' => 'Kedaluwarsa', 'class' => 'badge-subtle-secondary'],
    ];
@endphp
<section class="card mb-3" id="workspace-ownership-transfer" aria-labelledby="workspace-ownership-title">
    <div class="card-header bg-body-tertiary d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="fs-9 mb-1" id="workspace-ownership-title">Kepemilikan Event &amp; Riwayat Penyerahan</h2>
            <p class="fs-11 text-body-secondary mb-0">
                Pemilik saat ini: <strong class="text-body">{{ $event->user?->name ?? '-' }}</strong>
                @if($canViewTransferEmails && $event->user?->email)
                    ({{ $event->user->email }})
                @endif
            </p>
        </div>
    </div>
    <div class="card-body">
        @if(! $isAdmin && $canEditEvent)
            @if($pendingOwnershipTransfer)
                @php $transferUrl = route('panel.event-ownership-transfers.show', $pendingOwnershipTransfer->token); @endphp
                <div class="alert alert-warning mb-3" role="status">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <h3 class="fs-10 fw-bold mb-1">Permintaan Transfer Sedang Menunggu Persetujuan</h3>
                            <p class="fs-10 mb-1">
                                Penerima: <strong>{{ $pendingOwnershipTransfer->toUser?->name }}</strong> ({{ $pendingOwnershipTransfer->toUser?->email }})
                            </p>
                            <p class="fs-11 mb-0">
                                Berlaku sampai {{ $pendingOwnershipTransfer->expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB.
                                Kepemilikan Anda tetap aktif sampai penerima menyetujui.
                            </p>
                            @if($pendingOwnershipTransfer->note)
                                <p class="fs-11 mt-1 mb-0">Catatan: <em>{{ $pendingOwnershipTransfer->note }}</em></p>
                            @endif
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-falcon-default" onclick="navigator.clipboard?.writeText('{{ $transferUrl }}').then(() => { this.textContent = 'Link Disalin!'; setTimeout(() => { this.textContent = 'Salin Link Konfirmasi'; }, 2000); })">
                                Salin Link Konfirmasi
                            </button>
                            <form method="POST" action="{{ route('panel.organizer.events.ownership-transfer.cancel', [$event, $pendingOwnershipTransfer]) }}" class="d-inline" onsubmit="return confirm('Batalkan permintaan transfer kepemilikan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Batalkan Permintaan</button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                <details class="border rounded p-3 mb-3 bg-body-tertiary" @if($errors->has('target_email') || $errors->has('current_password') || $errors->has('note')) open @endif>
                    <summary class="fw-semi-bold text-primary fs-10"><span class="fas fa-exchange-alt me-1" aria-hidden="true"></span>Transfer Kepemilikan Event ke Akun Lain</summary>
                    <div class="mt-3">
                        <div class="alert alert-info fs-11 py-2 mb-3">
                            <strong>Mekanisme 2 tahap:</strong> Pemilik lama tetap memegang kendali sampai penerima menyetujui permintaan. Jika penerima belum memiliki akses organizer, sistem otomatis memberikannya saat disetujui.
                        </div>
                        <form method="POST" action="{{ route('panel.organizer.events.ownership-transfer.store', $event) }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fs-10 fw-bold" for="transfer_target_email">Email Akun Penerima <span class="text-danger">*</span></label>
                                    <input type="email" id="transfer_target_email" name="target_email" class="form-control form-control-sm @error('target_email') is-invalid @enderror" required maxlength="255" value="{{ old('target_email') }}" placeholder="email.penerima@domain.com">
                                    @error('target_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text fs-11">Penerima harus sudah memiliki akun aktif di ActStation.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fs-10 fw-bold" for="transfer_current_password">Kata Sandi Akun Anda <span class="text-danger">*</span></label>
                                    <input type="password" id="transfer_current_password" name="current_password" class="form-control form-control-sm @error('current_password') is-invalid @enderror" required autocomplete="current-password" placeholder="Masukkan kata sandi untuk konfirmasi">
                                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-label fs-10 fw-bold" for="transfer_note">Catatan Penyerahan (Opsional)</label>
                                    <textarea id="transfer_note" name="note" rows="2" maxlength="500" class="form-control form-control-sm @error('note') is-invalid @enderror" placeholder="Contoh: Penyerahan kepemilikan ke ketua panitia pelaksana baru...">{{ old('note') }}</textarea>
                                    @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Kirim permintaan transfer kepemilikan event ini? Kepemilikan akan berpindah setelah penerima menyetujui.')">
                                    <span class="fas fa-paper-plane me-1" aria-hidden="true"></span>Kirim Permintaan Transfer
                                </button>
                            </div>
                        </form>
                    </div>
                </details>
            @endif
        @endif

        <h3 class="fs-10 fw-bold mb-2">Riwayat Penyerahan Kepemilikan</h3>
        @if($ownershipTransfers->isEmpty())
            <p class="fs-10 text-body-secondary mb-0">Belum ada riwayat transfer kepemilikan untuk event ini.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-striped fs-11 mb-0 align-middle">
                    <thead class="bg-200">
                        <tr>
                            <th>Tanggal Diajukan</th>
                            <th>Dari</th>
                            <th>Kepada</th>
                            <th>Status</th>
                            <th>Waktu Keputusan</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ownershipTransfers as $item)
                            @php $st = $transferStatusMap[$item->status] ?? ['label' => ucfirst($item->status), 'class' => 'badge-subtle-secondary']; @endphp
                            <tr>
                                <td class="text-nowrap">{{ $item->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                                <td>
                                    <div class="fw-semi-bold">{{ $item->fromUser?->name ?? '-' }}</div>
                                    @if($canViewTransferEmails)
                                        <div class="text-body-secondary">{{ $item->fromUser?->email ?? '' }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semi-bold">{{ $item->toUser?->name ?? '-' }}</div>
                                    @if($canViewTransferEmails)
                                        <div class="text-body-secondary">{{ $item->toUser?->email ?? '' }}</div>
                                    @endif
                                </td>
                                <td><span class="badge {{ $st['class'] }}">{{ $st['label'] }}</span></td>
                                <td class="text-nowrap">{{ $item->decided_at ? $item->decided_at->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB' : '-' }}</td>
                                <td class="text-break">{{ $item->note ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>

@if($canViewCreatorAccount)
<div class="modal fade" id="eventCreatorModal" tabindex="-1" aria-labelledby="eventCreatorTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-8" id="eventCreatorTitle">Akun pembuat event</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-3">
                    <div class="text-break">
                        <div class="fw-bold">{{ $creator->name }}</div>
                        <div class="fs-10 text-body-secondary">ID pengguna: {{ $creator->id }}</div>
                    </div>
                    <span class="badge badge-subtle-{{ $creator->is_active ? 'success' : 'secondary' }}">{{ $creator->is_active ? 'Akun aktif' : 'Akun nonaktif' }}</span>
                </div>
                <dl class="fs-10 mb-0 text-break">
                    <dt>Email</dt>
                    <dd>{{ $creator->email ?: 'Belum diisi' }}</dd>
                    <dt>Telepon / WhatsApp</dt>
                    <dd class="mb-0">{{ $creator->phone_number ?: 'Belum diisi' }}</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button class="btn btn-falcon-default" type="button" data-bs-dismiss="modal">Tutup</button>
                <a class="btn btn-falcon-primary" href="{{ route('admin.users.show', $creator) }}">Buka profil pengguna</a>
            </div>
        </div>
    </div>
</div>
@endif

@if(! $isAdmin && $canEditEvent && $event->status === 'draft' && $categoriesReady && $datesReady)
<div class="modal fade" id="submitEventReviewModal" tabindex="-1" aria-labelledby="submitEventReviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <form method="POST" action="{{ route('panel.organizer.events.submitReview', $event) }}">
            @csrf
            <div class="modal-header"><h2 class="modal-title fs-8" id="submitEventReviewTitle">Ajukan publikasi event?</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body"><p class="fw-semi-bold text-break">{{ $event->title }}</p><p class="fs-10">Admin akan memeriksa pengajuan. Tindakan ini belum langsung memublikasikan event atau membuka pendaftaran.</p><div class="form-check"><input class="form-check-input" id="confirmEventReview" type="checkbox" required><label class="form-check-label fs-10" for="confirmEventReview">Saya telah memeriksa tanggal, kategori, biaya, dan dokumen event.</label></div></div>
            <div class="modal-footer"><button class="btn btn-falcon-default" type="button" data-bs-dismiss="modal">Periksa lagi</button><button class="btn btn-primary" type="submit">Kirim pengajuan</button></div>
        </form>
    </div></div>
</div>
@endif

@if($isAdmin && $event->status === 'pending_approval' && auth()->user()?->can('event.publish'))
<div class="modal fade" id="adminRejectEventModal" tabindex="-1" aria-labelledby="adminRejectEventTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <form method="POST" action="{{ route('admin.events.moderation.reject', $event->id) }}">
            @csrf
            <div class="modal-header"><h2 class="modal-title fs-8" id="adminRejectEventTitle">Tolak / Kembalikan ke Draf</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <p class="fw-semi-bold text-break">{{ $event->title }}</p>
                <p class="fs-10 text-body-secondary">Event dikembalikan ke status draf agar penyelenggara memperbaiki kekurangan. Berikan catatan apa yang perlu direvisi.</p>
                <div class="mb-0">
                    <label class="form-label fs-10 fw-bold" for="rejectNotes">Catatan revisi <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="rejectNotes" name="notes" rows="4" required maxlength="1000" placeholder="Jelaskan alasan penolakan atau revisi yang diperlukan..."></textarea>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-falcon-default" type="button" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger" type="submit">Tolak & Kembalikan ke Draf</button></div>
        </form>
    </div></div>
</div>
@endif
@endsection
