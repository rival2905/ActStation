@php
    $inPanel = $usePanelLayout ?? false;
    $isVerified = $verified ?? false;
@endphp
@extends($inPanel ? 'layouts.panel' : 'layouts.guest')
@section('title', 'Konfirmasi Email Sekolah')
@section('content')
<div class="{{ $inPanel ? '' : 'container py-4' }}">
    <div class="{{ $inPanel ? '' : 'row justify-content-center' }}">
        <div class="{{ $inPanel ? '' : 'col-lg-8 col-xl-7' }}">
            <div class="card shadow-sm">
                <div class="card-header bg-body-tertiary py-3">
                    <h5 class="mb-0">Konfirmasi Email Resmi Sekolah</h5>
                </div>
                <div class="card-body p-4">
                    @if(! $inPanel && $errors->any())
                        <div class="alert alert-danger fs-10 py-2">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="bg-body-tertiary border rounded p-3 mb-4 fs-10">
                        <div class="row mb-1">
                            <div class="col-sm-4 fw-bold">Sekolah</div>
                            <div class="col-sm-8">{{ $registration->community?->name ?? 'Sekolah Terdaftar' }} (NPSN: {{ $registration->npsn }})</div>
                        </div>
                        <div class="row mb-1">
                            <div class="col-sm-4 fw-bold">Pendaftar</div>
                            <div class="col-sm-8">{{ $registration->user?->name ?? '-' }}</div>
                        </div>
                        <div class="row">
                            <div class="col-sm-4 fw-bold">Email Resmi Sekolah</div>
                            <div class="col-sm-8 fw-semibold text-primary text-break">{{ $registration->contact_email }}</div>
                        </div>
                    </div>

                    @if($isVerified)
                        <div class="alert alert-success mb-3" role="alert">
                            <strong>Email resmi sekolah berhasil dikonfirmasi.</strong>
                            Pendaftaran sekolah kini menunggu pemeriksaan bukti kewenangan oleh admin. Konfirmasi email ini tidak otomatis memberikan hak akses pengelola kepada siapa pun.
                        </div>
                        @if($inPanel)
                            <a href="{{ route('panel.profile.show') }}" class="btn btn-primary btn-sm">Kembali ke Panel</a>
                        @else
                            <a href="{{ route('panel.login') }}" class="btn btn-primary btn-sm">Masuk ke Panel</a>
                        @endif
                    @else
                        <p class="fs-10 text-muted mb-3">
                            Membuka tautan ini belum mengubah status pendaftaran. Konfirmasikan bahwa Anda mengakses inbox resmi sekolah
                            <strong>{{ $registration->contact_email }}</strong> dan menyetujui penggunaannya untuk pendaftaran sekolah oleh
                            <strong>{{ $registration->user?->name ?? 'pendaftar' }}</strong>.
                        </p>
                        <form method="POST" action="{{ request()->fullUrl() }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ request('token') }}">
                            <div class="form-check mb-3">
                                <input id="school-email-consent" class="form-check-input" name="consent" type="checkbox" value="1" required>
                                <label class="form-check-label fs-10" for="school-email-consent">Saya mengonfirmasi email resmi sekolah ini.</label>
                            </div>
                            <button type="submit" class="btn btn-primary">Konfirmasi Email</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
