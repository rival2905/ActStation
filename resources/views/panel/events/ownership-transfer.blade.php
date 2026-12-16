@extends('layouts.panel')

@section('title', 'Konfirmasi Transfer Kepemilikan Event — ' . ($transfer->event?->title ?? 'Event'))

@section('content')
@php
    $statusMap = [
        'pending' => ['label' => 'Menunggu Persetujuan', 'class' => 'badge-subtle-warning'],
        'accepted' => ['label' => 'Disetujui & Berpindah', 'class' => 'badge-subtle-success'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'badge-subtle-danger'],
        'cancelled' => ['label' => 'Dibatalkan', 'class' => 'badge-subtle-secondary'],
        'expired' => ['label' => 'Kedaluwarsa', 'class' => 'badge-subtle-secondary'],
    ];
    $effectiveStatus = ($transfer->status === 'pending' && $transfer->isExpired()) ? 'expired' : $transfer->status;
    $statusInfo = $statusMap[$effectiveStatus] ?? ['label' => ucfirst($effectiveStatus), 'class' => 'badge-subtle-secondary'];
@endphp

<div class="card mb-3">
    <div class="card-header bg-body-tertiary d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h5 mb-1">Konfirmasi Transfer Kepemilikan Event</h1>
            <p class="fs-10 text-body-secondary mb-0">Tinjau detail penyerahan kepemilikan sebelum mengambil keputusan.</p>
        </div>
        <span class="badge {{ $statusInfo['class'] }}">{{ $statusInfo['label'] }}</span>
    </div>
    <div class="card-body">
        <div class="border rounded p-3 mb-3 bg-body-tertiary">
            <div class="text-body-secondary fs-11">Event</div>
            <h2 class="h6 fw-bold mb-2">{{ $transfer->event?->title ?? 'Event tidak ditemukan' }}</h2>
            <div class="row g-2 fs-10">
                <div class="col-md-6">
                    <span class="text-body-secondary">Pemilik Saat Ini:</span><br>
                    <strong>{{ $transfer->fromUser?->name ?? '-' }}</strong> ({{ $transfer->fromUser?->email ?? '-' }})
                </div>
                <div class="col-md-6">
                    <span class="text-body-secondary">Calon Pemilik Baru:</span><br>
                    <strong>{{ $transfer->toUser?->name ?? '-' }}</strong> ({{ $transfer->toUser?->email ?? '-' }})
                </div>
                <div class="col-md-6">
                    <span class="text-body-secondary">Diajukan Pada:</span><br>
                    {{ $transfer->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                </div>
                <div class="col-md-6">
                    <span class="text-body-secondary">Batas Konfirmasi:</span><br>
                    {{ $transfer->expires_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                </div>
            </div>
            @if($transfer->note)
                <div class="mt-3 pt-2 border-top fs-10">
                    <span class="text-body-secondary">Catatan dari pemilik:</span>
                    <p class="mb-0 mt-1">{{ $transfer->note }}</p>
                </div>
            @endif
        </div>

        @if($effectiveStatus === 'pending' && $isRecipient)
            <div class="alert alert-info fs-10 mb-3">
                <strong>Apa yang terjadi jika Anda menyetujui?</strong>
                <ul class="mb-0 mt-1 ps-3">
                    <li>Anda akan menjadi pemilik penuh event ini (akses pengaturan event, panitia, peserta, jadwal, tiket, dan pencairan dana).</li>
                    <li>Akun Anda akan otomatis mendapatkan akses <strong>Organizer</strong> jika belum memilikinya.</li>
                    <li>Pemilik lama tidak lagi menjadi pemilik utama event ini, dan penyerahan dicatat pada riwayat event.</li>
                </ul>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <form method="POST" action="{{ route('panel.event-ownership-transfers.accept', $transfer->token) }}" onsubmit="return confirm('Anda yakin ingin menerima kepemilikan penuh atas event ini?')">
                    @csrf
                    <button type="submit" class="btn btn-primary py-2">
                        <span class="fas fa-check me-1" aria-hidden="true"></span>Terima Kepemilikan Event
                    </button>
                </form>
                <form method="POST" action="{{ route('panel.event-ownership-transfers.reject', $transfer->token) }}" onsubmit="return confirm('Tolak permintaan transfer kepemilikan event ini?')">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger py-2">
                        <span class="fas fa-times me-1" aria-hidden="true"></span>Tolak Permintaan
                    </button>
                </form>
            </div>
        @elseif($effectiveStatus === 'accepted')
            <div class="alert alert-success fs-10 mb-3">
                Kepemilikan event telah resmi berpindah pada {{ $transfer->decided_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB.
            </div>
            @if($isRecipient && $transfer->event)
                <a href="{{ route('panel.organizer.events.manage', $transfer->event) }}" class="btn btn-primary">Buka Workspace Event</a>
            @endif
        @elseif($effectiveStatus === 'rejected')
            <div class="alert alert-danger fs-10 mb-0">
                Permintaan transfer ini telah ditolak pada {{ $transfer->decided_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB.
            </div>
        @elseif($effectiveStatus === 'cancelled')
            <div class="alert alert-secondary fs-10 mb-0">
                Permintaan transfer ini telah dibatalkan oleh pemilik event.
            </div>
        @elseif($effectiveStatus === 'expired')
            <div class="alert alert-secondary fs-10 mb-0">
                Permintaan transfer ini sudah melewati batas waktu konfirmasi. Minta pemilik event membuat permintaan baru jika masih diperlukan.
            </div>
        @endif
    </div>
</div>
@endsection
