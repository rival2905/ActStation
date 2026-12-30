@include('layouts.partials.assistant-chat')
<!DOCTYPE html>
<html data-bs-theme="light" lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'ActStation Community Panel')</title>

    <!-- Favicons -->
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/img/logo_fav.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/logo_fav.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/img/logo_fav.png') }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('assets/img/logo_fav.png') }}">
    <meta name="theme-color" content="#ffffff">

    <script src="{{ asset('assets/js/config.js') }}"></script>
    <script src="{{ asset('assets/vendors/simplebar/simplebar.min.js') }}"></script>

    <!-- Stylesheets -->
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,500,600,700%7cPoppins:300,400,500,600,700,800,900&amp;display=swap" rel="stylesheet">
    <link href="{{ asset('assets/vendors/simplebar/simplebar.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/theme-rtl.css') }}" rel="stylesheet" id="style-rtl">
    <link href="{{ asset('assets/css/theme.css') }}" rel="stylesheet" id="style-default">
    <link href="{{ asset('assets/css/user-rtl.css') }}?v={{ filemtime(public_path('assets/css/user-rtl.css')) }}" rel="stylesheet" id="user-style-rtl">
    <link href="{{ asset('assets/css/user.css') }}?v={{ filemtime(public_path('assets/css/user.css')) }}" rel="stylesheet" id="user-style-default">
    <script>
        var isRTL = JSON.parse(localStorage.getItem('isRTL'));
        if (isRTL) {
            var linkDefault = document.getElementById('style-default');
            var userLinkDefault = document.getElementById('user-style-default');
            linkDefault.setAttribute('disabled', true);
            userLinkDefault.setAttribute('disabled', true);
            document.querySelector('html').setAttribute('dir', 'rtl');
        } else {
            var linkRTL = document.getElementById('style-rtl');
            var userLinkRTL = document.getElementById('user-style-rtl');
            linkRTL.setAttribute('disabled', true);
            userLinkRTL.setAttribute('disabled', true);
        }
    </script>
    @stack('styles')
</head>

<body>
    <!-- Main Content -->
    <main class="main" id="top">
        <div class="container" data-layout="container">
            <script>
                var isFluid = JSON.parse(localStorage.getItem('isFluid'));
                if (isFluid) {
                    var container = document.querySelector('[data-layout]');
                    container.classList.remove('container');
                    container.classList.add('container-fluid');
                }
            </script>

            @auth
                @include('layouts.partials.panel-sidebar')
            @endauth
            <div class="content {{ !auth()->check() ? 'w-100 ms-0 ps-0' : '' }}">
                @auth
                    @include('layouts.partials.panel-header')
                @endauth
                <x-flash-alert />
                @auth
                    @if(! request()->routeIs('panel.school-registrations.show', 'panel.school-registrations.verify', 'panel.school-registrations.consume'))
                        @php
                            $activeSchoolReg = \App\Modules\Community\Models\SchoolRegistration::query()
                                ->where('user_id', auth()->id())
                                ->whereIn('status', ['pending', 'approved'])
                                ->latest('id')
                                ->first();
                        @endphp
                        @if($activeSchoolReg && ! $activeSchoolReg->email_verified_at)
                            <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="alert">
                                <div class="fs-10">
                                    <span class="fas fa-exclamation-triangle me-1" aria-hidden="true"></span>
                                    <strong>Email resmi sekolah belum diverifikasi</strong> ({{ $activeSchoolReg->contact_email }}).
                                    Verifikasi email sekolah untuk membuka seluruh fitur panel komunitas.
                                </div>
                                <a href="{{ route('panel.school-registrations.show', $activeSchoolReg->id) }}" class="btn btn-sm btn-outline-dark flex-shrink-0">Verifikasi / Ubah Email</a>
                            </div>
                        @elseif($activeSchoolReg && $activeSchoolReg->email_verified_at && $activeSchoolReg->status !== 'approved')
                            <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="alert">
                                <div class="fs-10">
                                    <span class="fas fa-file-exclamation fas fa-exclamation-triangle me-1" aria-hidden="true"></span>
                                    <strong>Berkas kewenangan sekolah belum diverifikasi admin.</strong>
                                    @if($activeSchoolReg->evidence_path)
                                        Berkas bukti kewenangan sudah diunggah dan sedang menunggu pemeriksaan admin.
                                    @else
                                        Fitur panel komunitas sudah terbuka setelah verifikasi email, namun harap segera unggah bukti kewenangan sekolah (SK / surat tugas).
                                    @endif
                                </div>
                                <a href="{{ route('panel.school-registrations.show', $activeSchoolReg->id) }}" class="btn btn-sm btn-outline-dark flex-shrink-0">
                                    {{ $activeSchoolReg->evidence_path ? 'Lihat Status Berkas' : 'Unggah Berkas' }}
                                </a>
                            </div>
                        @endif
                    @endif
                    @php
                        $incomingEventTransfers = app(\App\Modules\Event\Services\EventOwnershipTransferService::class)->pendingIncomingForUser(auth()->user());
                    @endphp
                    @foreach($incomingEventTransfers as $incomingTransfer)
                        <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="status">
                            <div class="fs-10">
                                <span class="fas fa-exchange-alt me-1" aria-hidden="true"></span>
                                <strong>Permintaan Transfer Kepemilikan Event:</strong>
                                {{ $incomingTransfer->fromUser?->name ?? 'Pemilik Event' }} ingin menyerahkan kepemilikan event
                                <strong>{{ $incomingTransfer->event?->title }}</strong> kepada Anda.
                            </div>
                            <a href="{{ route('panel.event-ownership-transfers.show', $incomingTransfer->token) }}" class="btn btn-sm btn-primary flex-shrink-0">Tinjau &amp; Konfirmasi</a>
                        </div>
                    @endforeach
                @endauth
                @yield('content')
                @include('layouts.partials.panel-footer')
            </div>

            @yield('modal')
            @stack('modals')
        </div>
    </main>

    <!-- JavaScripts -->
    <script src="{{ asset('assets/vendors/popper/popper.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/bootstrap/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/anchorjs/anchor.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/is/is.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/fontawesome/all.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/lodash/lodash.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/list.js/list.min.js') }}"></script>
    <script src="{{ asset('assets/js/theme.js') }}"></script>

    @stack('scripts')
</body>
</html>
