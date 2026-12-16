@extends('layouts.guest')

@section('title', 'Atur Ulang Password - ' . config('app.name', 'ActStation'))

@section('content')
<div class="container-fluid">
    <div class="row min-vh-100 flex-center g-0">
        <div class="col-lg-8 col-xxl-5 py-3 position-relative">
            <img class="bg-auth-circle-shape" src="{{ asset('assets/img/icons/spot-illustrations/bg-shape.png') }}" alt="" width="250">
            <img class="bg-auth-circle-shape-2" src="{{ asset('assets/img/icons/spot-illustrations/shape-1.png') }}" alt="" width="150">
            <div class="card overflow-hidden z-1">
                <div class="card-body p-0">
                    <div class="row g-0 h-100">
                        <div class="col-md-5 text-center bg-card-gradient">
                            <div class="position-relative p-4 pt-md-5 pb-md-7" data-bs-theme="light">
                                <div class="bg-holder bg-auth-card-shape" style="background-image:url({{ asset('assets/img/icons/spot-illustrations/half-circle.png') }});"></div>
                                <div class="z-1 position-relative">
                                    <div class="d-flex align-items-center justify-content-center mb-4">
                                        <span class="bg-white rounded-3 p-1 shadow-sm me-2 d-inline-flex align-items-center justify-content-center">
                                            <img src="{{ asset('assets/img/logo_fix.png') }}" alt="{{ config('app.name', 'ActStation') }}" width="38">
                                        </span>
                                        <span class="link-light font-sans-serif fs-6 fw-bolder">{{ config('app.name', 'ActStation') }}</span>
                                    </div>
                                    <h4 class="text-white fw-bold mb-2">Password Baru</h4>
                                    <p class="opacity-75 text-white">Gunakan kombinasi huruf dan angka minimal 8 karakter untuk menjaga keamanan akun Anda.</p>
                                </div>
                            </div>
                            <div class="mt-3 mb-4 mt-md-4 mb-md-5" data-bs-theme="light">
                                <p class="mb-0 fs-10 fw-semi-bold text-white opacity-75">&copy; {{ date('Y') }} {{ config('app.name', 'ActStation') }}</p>
                            </div>
                        </div>
                        <div class="col-md-7 d-flex flex-center">
                            <div class="p-4 p-md-5 flex-grow-1">
                                <div class="mb-4">
                                    <h3 class="mb-1">Atur Ulang Password</h3>
                                    <p class="fs-10 text-600 mb-0">Masukkan password baru untuk akun Anda.</p>
                                </div>

                                <x-flash-alert />

                                <form method="POST" action="{{ route('panel.password.update') }}">
                                    @csrf
                                    <input type="hidden" name="token" value="{{ $token }}">
                                    <div hidden aria-hidden="true">
                                        <input type="text" name="contact_website" value="" tabindex="-1" autocomplete="off" aria-label="Jangan diisi">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="email">Alamat Email</label>
                                        <input class="form-control @error('email') is-invalid @enderror" id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" placeholder="nama@domain.com" />
                                        @error('email')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="password">Password Baru</label>
                                        <input class="form-control @error('password') is-invalid @enderror" id="password" type="password" name="password" required autofocus autocomplete="new-password" placeholder="Minimal 8 karakter (huruf & angka)" />
                                        @error('password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label" for="password_confirmation">Konfirmasi Password Baru</label>
                                        <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Ulangi password baru" />
                                    </div>

                                    <div class="mb-3">
                                        <button class="btn btn-primary d-block w-100 mb-2" type="submit">
                                            <span class="fas fa-key me-1"></span>Simpan Password Baru
                                        </button>
                                        <a class="btn btn-falcon-default d-block w-100" href="{{ route('panel.login') }}">
                                            <span class="fas fa-arrow-left me-1"></span>Kembali ke Halaman Login
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
