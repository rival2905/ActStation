@extends('layouts.guest')

@section('title', 'Undangan Pelatih & Tenaga Pendukung — ' . $community->name)

@section('content')
<div class="container py-4 py-md-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <div class="card border-primary-subtle shadow-sm overflow-hidden">
                <div class="card-header bg-card-gradient text-white p-4" data-bs-theme="light">
                    <div class="d-flex align-items-center gap-3">
                        <span class="bg-white rounded-3 p-1 shadow-sm d-inline-flex align-items-center justify-content-center flex-shrink-0">
                            <img src="{{ asset('assets/img/logo_fix.png') }}" alt="{{ config('app.name', 'ActStation') }}" width="36">
                        </span>
                        <div>
                            <div class="fs-11 text-uppercase fw-semi-bold opacity-75">Undangan Pelatih &amp; Tenaga Pendukung</div>
                            <h1 class="fs-6 fw-bold text-white mb-0">{{ $community->name }}</h1>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">
                    <x-flash-alert />

                    @if($errors->any())
                        <div class="alert alert-danger fs-10" role="alert">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @auth
                        <div class="alert alert-subtle-info d-flex flex-wrap align-items-center justify-content-between gap-2 fs-10 mb-3">
                            <div>
                                Masuk sebagai <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }})
                            </div>
                            <a href="{{ route('my-events.index') }}" class="btn btn-xs btn-falcon-default">Turnamen Saya</a>
                        </div>

                        @if($existingMemberships->isNotEmpty())
                            <div class="alert alert-subtle-success fs-10 mb-3">
                                <strong>Status Anda di {{ $community->name }}:</strong>
                                <ul class="mb-0 ps-3 mt-1">
                                    @foreach($existingMemberships as $m)
                                        <li>
                                            <strong>{{ $m->personnelRole?->name ?? 'Coach' }}</strong> —
                                            <span class="badge {{ $m->status === 'active' ? 'badge-subtle-success' : 'badge-subtle-warning' }}">
                                                {{ $m->status === 'active' ? 'Aktif' : 'Menunggu Persetujuan Pengurus' }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('coach-invitations.public.join', $token) }}">
                            @csrf
                            <h6 class="fw-bold mb-3">Pilih Peran yang Diajukan</h6>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="sports_personnel_role_id">Peran <span class="text-danger">*</span></label>
                                    <select class="form-select" id="sports_personnel_role_id" name="sports_personnel_role_id" required>
                                        @foreach($personnelRoles as $role)
                                            <option value="{{ $role->id }}" @selected(old('sports_personnel_role_id') == $role->id)>{{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="gender_scope">Kategori Tim <span class="text-danger">*</span></label>
                                    <select class="form-select" id="gender_scope" name="gender_scope" required>
                                        <option value="all" @selected(old('gender_scope', 'all') === 'all')>Semua Tim (Putra &amp; Putri)</option>
                                        <option value="male" @selected(old('gender_scope') === 'male')>Tim Putra Saja</option>
                                        <option value="female" @selected(old('gender_scope') === 'female')>Tim Putri Saja</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="license">Lisensi Pelatih (Opsional)</label>
                                    <input class="form-control" type="text" id="license" name="license" value="{{ old('license') }}" placeholder="Contoh: Lisensi C PERBASI, FIBA Level 1">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <span class="fas fa-paper-plane me-1"></span>Ajukan Bergabung ke {{ $community->name }}
                            </button>
                        </form>
                    @else
                        <div class="alert alert-subtle-primary d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-4 fs-10">
                            <div>
                                <strong>Sudah punya akun ActStation?</strong>
                                <div class="text-700 fs-11">Masuk dulu agar tidak perlu membuat akun baru — Anda akan otomatis kembali ke halaman ini.</div>
                            </div>
                            <a href="{{ route('coach-invitations.public.login', $token) }}" class="btn btn-sm btn-primary flex-shrink-0">
                                <span class="fas fa-sign-in-alt me-1"></span>Masuk &amp; Lanjutkan
                            </a>
                        </div>

                        <h6 class="fw-bold mb-1">Belum Punya Akun? Daftar &amp; Gabung Sekaligus</h6>
                        <p class="fs-10 text-muted mb-3">Isi data di bawah ini untuk membuat akun ActStation sekaligus mengajukan diri sebagai pelatih/tenaga pendukung di <strong>{{ $community->name }}</strong>.</p>

                        <form method="POST" action="{{ route('coach-invitations.public.register', $token) }}">
                            @csrf
                            <div hidden aria-hidden="true">
                                <input type="text" name="contact_website" value="" tabindex="-1" autocomplete="off">
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="name">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input class="form-control" type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="Nama lengkap">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="phone_number">Nomor WhatsApp <span class="text-danger">*</span></label>
                                    <input class="form-control" type="tel" id="phone_number" name="phone_number" value="{{ old('phone_number') }}" required placeholder="08xxxxxxxxxx">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="email">Alamat Email <span class="text-danger">*</span></label>
                                    <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="nama@domain.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
                                    <input class="form-control" type="password" id="password" name="password" required placeholder="Min. 8 karakter (huruf & angka)">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="password_confirmation">Konfirmasi Password <span class="text-danger">*</span></label>
                                    <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required placeholder="Ulangi password">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="sports_personnel_role_id">Peran <span class="text-danger">*</span></label>
                                    <select class="form-select" id="sports_personnel_role_id" name="sports_personnel_role_id" required>
                                        @foreach($personnelRoles as $role)
                                            <option value="{{ $role->id }}" @selected(old('sports_personnel_role_id') == $role->id)>{{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="gender_scope">Kategori Tim <span class="text-danger">*</span></label>
                                    <select class="form-select" id="gender_scope" name="gender_scope" required>
                                        <option value="all" @selected(old('gender_scope', 'all') === 'all')>Semua Tim (Putra &amp; Putri)</option>
                                        <option value="male" @selected(old('gender_scope') === 'male')>Tim Putra Saja</option>
                                        <option value="female" @selected(old('gender_scope') === 'female')>Tim Putri Saja</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="license">Lisensi Pelatih (Opsional)</label>
                                    <input class="form-control" type="text" id="license" name="license" value="{{ old('license') }}" placeholder="Contoh: Lisensi C PERBASI, FIBA Level 1">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <span class="fas fa-user-plus me-1"></span>Daftar Akun &amp; Ajukan Bergabung
                            </button>
                        </form>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
