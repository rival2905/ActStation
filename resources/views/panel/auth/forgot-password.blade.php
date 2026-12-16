@extends('layouts.guest')

@section('title', 'Lupa Password - ' . config('app.name', 'ActStation'))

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
                                    <h4 class="text-white fw-bold mb-2">Pemulihan Akun</h4>
                                    <p class="opacity-75 text-white">Masukkan alamat email terdaftar dan selesaikan verifikasi keamanan untuk menerima tautan atur ulang password.</p>
                                </div>
                            </div>
                            <div class="mt-3 mb-4 mt-md-4 mb-md-5" data-bs-theme="light">
                                <p class="mb-0 fs-10 fw-semi-bold text-white opacity-75">&copy; {{ date('Y') }} {{ config('app.name', 'ActStation') }}</p>
                            </div>
                        </div>
                        <div class="col-md-7 d-flex flex-center">
                            <div class="p-4 p-md-5 flex-grow-1">
                                <div class="mb-4">
                                    <h3 class="mb-1">Lupa Password?</h3>
                                    <p class="fs-10 text-600 mb-0">Kami akan mengirimkan tautan atur ulang password ke email akun Anda (berlaku 60 menit).</p>
                                </div>

                                <x-flash-alert />

                                @if($errors->has('verification') || $errors->has('sports_challenge'))
                                    <div class="alert alert-danger fs-10 py-2 px-3" role="alert">
                                        {{ $errors->first('verification') ?: $errors->first('sports_challenge') }}
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('panel.password.email') }}">
                                    @csrf

                                    <div class="mb-3">
                                        <label class="form-label" for="email">Alamat Email</label>
                                        <input class="form-control @error('email') is-invalid @enderror" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@domain.com" />
                                        @error('email')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <x-auth-spam-protection action="forgot-password" />

                                    <div class="mb-3">
                                        <button class="btn btn-primary d-block w-100 mb-2" type="submit">
                                            <span class="fas fa-paper-plane me-1"></span>Kirim Tautan Atur Ulang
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
