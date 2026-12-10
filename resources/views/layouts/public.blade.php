<!DOCTYPE html>
<html data-bs-theme="light" lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'ActStation — Gerakan & Ekosistem Pembinaan Olahraga Akar Rumput Terbuka')</title>
    <meta name="description" content="@yield('meta_description', 'ActStation adalah inisiatif ekosistem olahraga akar rumput terbuka lintas cabang yang menghadirkan kompetisi aman, jujur usia, dan transparan dana melalui rekening bersama Escrow.')">
    <meta name="keywords" content="@yield('meta_keywords', 'olahraga komunitas, pembinaan atlet muda, kompetisi multi-cabor, transparansi dana turnamen, rekening bersama escrow, arsip digital atlet, actstation')">
    <meta name="robots" content="@yield('meta_robots', 'index, follow')">
    <link rel="canonical" href="@yield('canonical_url', url()->current())">

    <!-- Open Graph / Facebook / WhatsApp -->
    <meta property="og:site_name" content="ActStation">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', View::getSection('title', 'ActStation — Gerakan & Ekosistem Pembinaan Olahraga Akar Rumput Terbuka'))">
    <meta property="og:description" content="@yield('og_description', View::getSection('meta_description', 'Inisiatif ekosistem olahraga akar rumput terbuka lintas cabang dengan transparansi rekening bersama dan verifikasi atlet yang adil.'))">
    <meta property="og:url" content="@yield('canonical_url', url()->current())">
    <meta property="og:image" content="@yield('og_image', asset('assets/img/nonprofit/hero-community-sports.jpg'))">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="@yield('twitter_card', 'summary_large_image')">
    <meta name="twitter:title" content="@yield('twitter_title', View::getSection('title', 'ActStation — Gerakan & Ekosistem Pembinaan Olahraga Akar Rumput Terbuka'))">
    <meta name="twitter:description" content="@yield('twitter_description', View::getSection('meta_description', 'Inisiatif ekosistem olahraga akar rumput terbuka lintas cabang dengan transparansi rekening bersama dan verifikasi atlet yang adil.'))">
    <meta name="twitter:image" content="@yield('og_image', asset('assets/img/nonprofit/hero-community-sports.jpg'))">
    
    {{-- google seo --}}
    <meta name="google-site-verification" content="Kjy7suA6fxu8FmyD_7ik-rI_rMNUb99m5YFdkit_dDg" />
    @stack('schema')

    <!-- Favicons -->
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/img/logo_fav.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/logo_fav.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/img/logo_fav.png') }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('assets/img/logo_fav.png') }}">
    <meta name="theme-color" content="#edf2f9">

    <script src="{{ asset('assets/js/config.js') }}"></script>
    <script src="{{ asset('assets/vendors/simplebar/simplebar.min.js') }}"></script>

    <!-- Fonts & Stylesheets (matching /admin/dashboard Falcon theme) -->
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,500,600,700%7cPoppins:300,400,500,600,700,800,900&amp;display=swap" rel="stylesheet">
    <link href="{{ asset('assets/vendors/simplebar/simplebar.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/theme.css') }}" rel="stylesheet" id="style-default">
    <link href="{{ asset('assets/css/user.css') }}" rel="stylesheet" id="user-style-default">
    <link href="{{ asset('assets/css/nonprofit-public.css') }}" rel="stylesheet">
    @stack('styles')
</head>

<body class="np-public-body">
    <main class="main" id="top">
        <nav class="navbar navbar-expand-xl fixed-top np-navbar @yield('navbar_class', '')" id="npPublicNavbar" @yield('navbar_attributes')>
            <div class="container">
                <a class="np-brand flex-shrink-0" href="{{ url('/') }}">
                    <span class="np-brand-mark" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="12" cy="12" r="9.25" stroke="#FFFFFF" stroke-width="1.8" stroke-opacity="0.38"/>
                            <path d="M5.5 15.5C7.6 10.6 10.6 7.4 15.8 6.2C14.7 10.8 12.2 14.3 7.8 16.9" stroke="#FFFFFF" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="16.2" cy="14.6" r="2.6" fill="#00D27A"/>
                        </svg>
                    </span>
                    <span>
                        <span class="np-brand-name">ActStation</span>
                        <span class="np-brand-sub d-none d-sm-block">Gerakan Olahraga Komunitas</span>
                    </span>
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPublic" aria-controls="navbarPublic" aria-expanded="false" aria-label="Buka menu navigasi">
                    <span class="fas fa-bars"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarPublic">
                    <ul class="navbar-nav mx-auto my-2 my-xl-0 gap-xl-1">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->is('events*') ? 'active' : '' }}" href="{{ route('events.index') }}">
                                Kompetisi
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ url('/#escrow-protection') }}">
                                Misi &amp; Transparansi
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ url('/#features') }}">
                                Cara Terlibat
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('panduan.event') ? 'active' : '' }}" href="{{ route('panduan.event') }}">
                                Panduan
                            </a>
                        </li>
                    </ul>

                    <ul class="navbar-nav ms-xl-2 align-items-xl-center gap-2 flex-shrink-0">
                        <li class="nav-item">
                            <div class="dropdown theme-control-dropdown">
                                <a class="nav-link d-flex align-items-center dropdown-toggle fa-icon-wait px-2" href="#" role="button" id="publicThemeSwitch" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Ganti tema tampilan">
                                    <span class="fas fa-sun" data-theme-dropdown-toggle-icon="light"></span>
                                    <span class="fas fa-moon" data-theme-dropdown-toggle-icon="dark"></span>
                                    <span class="fas fa-adjust" data-theme-dropdown-toggle-icon="auto"></span>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end dropdown-caret border py-0 mt-2" aria-labelledby="publicThemeSwitch">
                                    <div class="bg-white dark__bg-1000 rounded-2 py-2">
                                        <button class="dropdown-item d-flex align-items-center gap-2" type="button" value="light" data-theme-control="theme"><span class="fas fa-sun"></span>Light<span class="fas fa-check dropdown-check-icon ms-auto text-600"></span></button>
                                        <button class="dropdown-item d-flex align-items-center gap-2" type="button" value="dark" data-theme-control="theme"><span class="fas fa-moon"></span>Dark<span class="fas fa-check dropdown-check-icon ms-auto text-600"></span></button>
                                        <button class="dropdown-item d-flex align-items-center gap-2" type="button" value="auto" data-theme-control="theme"><span class="fas fa-adjust"></span>Auto<span class="fas fa-check dropdown-check-icon ms-auto text-600"></span></button>
                                    </div>
                                </div>
                            </div>
                        </li>
                        @auth
                            <li class="nav-item">
                                @if(Auth::user()->hasRole('organizer') || Auth::user()->hasRole('superadmin'))
                                    <a class="np-btn-outline-teal np-btn-accent-sm" href="{{ route('panel.organizer.events.create') }}">
                                        <span class="fas fa-plus"></span> Buat Program
                                    </a>
                                @else
                                    <a class="np-btn-outline-teal np-btn-accent-sm" href="{{ route('panel.organizer.apply') }}">
                                        <span class="fas fa-hands-helping"></span> Jadi Penyelenggara
                                    </a>
                                @endif
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <span class="fas fa-user-circle fa-lg text-muted"></span>
                                    <span class="text-truncate" style="max-width: 140px;">{{ Auth::user()->name }}</span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                                    <li><a class="dropdown-item" href="{{ route('my-events.index') }}">Turnamen Saya</a></li>
                                    <li><a class="dropdown-item" href="{{ route('my-tickets.index') }}">Tiket Saya</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="{{ route('panel.profile.show') }}">Panel Komunitas</a></li>
                                    @if(Auth::user()->hasRole('organizer') || Auth::user()->hasRole('superadmin'))
                                        <li><a class="dropdown-item" href="{{ route('panel.organizer.events.index') }}">Panel Organizer</a></li>
                                    @endif
                                    @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('superadmin'))
                                        <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">Admin Back-Office</a></li>
                                    @endif
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form method="POST" action="{{ route('panel.logout') }}">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-danger">Keluar</button>
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        @else
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('panel.login') }}">Masuk</a>
                            </li>
                            <li class="nav-item">
                                <a class="np-btn-accent np-btn-accent-sm" href="{{ route('register') }}">Gabung Gerakan</a>
                            </li>
                        @endauth
                    </ul>
                </div>
            </div>
        </nav>

        @if(View::hasSection('is_landing'))
            @yield('content')
        @else
            <div class="np-inner-main">
                <div class="container py-3">
                    @yield('content')
                </div>
            </div>
        @endif

        <footer class="np-footer">
            <div class="container">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-4">
                        <a class="d-inline-flex align-items-center gap-2 text-decoration-none mb-3" href="{{ url('/') }}">
                            <span class="np-brand-mark" style="box-shadow: none;" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="12" cy="12" r="9.25" stroke="#FFFFFF" stroke-width="1.8" stroke-opacity="0.4"/>
                                    <path d="M5.5 15.5C7.6 10.6 10.6 7.4 15.8 6.2C14.7 10.8 12.2 14.3 7.8 16.9" stroke="#FFFFFF" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="16.2" cy="14.6" r="2.6" fill="#00D27A"/>
                                </svg>
                            </span>
                            <span class="np-display fs-6 fw-bold text-white">ActStation</span>
                        </a>
                        <p class="np-footer-text mb-0">
                            Inisiatif ekosistem pembinaan olahraga akar rumput terbuka. Menghubungkan sekolah, klub lokal, panitia relawan, dan komunitas lintas cabang dalam ruang kompetisi yang aman, jujur usia, dan akuntabel.
                        </p>
                        <div class="np-footer-pledge">
                            <span class="fas fa-shield-alt" style="color: #00d27a;"></span>
                            <span>100% Dana Terjaga Rekening Bersama</span>
                        </div>
                    </div>

                    <div class="col-6 col-md-4 col-lg-2">
                        <h5 class="np-footer-heading">Program</h5>
                        <ul class="list-unstyled mb-0">
                            <li><a class="np-footer-link" href="{{ route('events.index') }}">Katalog Kompetisi</a></li>
                            <li><a class="np-footer-link" href="{{ route('scoreboard.public.index') }}">Papan Skor Publik</a></li>
                            <li><a class="np-footer-link" href="{{ route('panduan.event') }}">Panduan Terbuka</a></li>
                            <li><a class="np-footer-link" href="{{ url('/#escrow-protection') }}">Transparansi Dana</a></li>
                        </ul>
                    </div>

                    <div class="col-6 col-md-4 col-lg-3">
                        <h5 class="np-footer-heading">Keterlibatan</h5>
                        <ul class="list-unstyled mb-0">
                            <li><a class="np-footer-link" href="{{ route('register') }}">Gabung Komunitas</a></li>
                            <li><a class="np-footer-link" href="{{ route('panel.login') }}">Masuk Portal</a></li>
                            <li><a class="np-footer-link" href="{{ route('panel.profile.show') }}">Ruang Komunitas</a></li>
                            <li><a class="np-footer-link" href="{{ route('panel.organizer.events.index') }}">Ruang Penyelenggara</a></li>
                        </ul>
                    </div>

                    <div class="col-md-4 col-lg-3">
                        <h5 class="np-footer-heading">Komitmen Tata Kelola</h5>
                        <ul class="list-unstyled np-footer-text mb-0">
                            <li class="mb-2 d-flex align-items-start gap-2">
                                <span class="fas fa-check mt-1" style="color: #00d27a; font-size: 0.75rem;"></span>
                                <span>Pencairan dana panitia bertahap berbasis bukti lapangan (30% · 40% · 30%).</span>
                            </li>
                            <li class="mb-2 d-flex align-items-start gap-2">
                                <span class="fas fa-check mt-1" style="color: #00d27a; font-size: 0.75rem;"></span>
                                <span>Arsip Digital Atlet melindungi keadilan kelompok umur pelajar &amp; pemula.</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <span class="fas fa-check mt-1" style="color: #00d27a; font-size: 0.75rem;"></span>
                                <span>Terbuka untuk seluruh cabang olahraga komunitas di Indonesia.</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="np-footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 text-center text-md-start">
                    <p class="mb-0">ActStation &copy; {{ now()->year }} · Inisiatif Ekosistem Olahraga Akar Rumput Terbuka.</p>
                    <p class="mb-0">Inklusif Multi-Cabang Olahraga · Akuntabel &amp; Transparan</p>
                </div>
            </div>
        </footer>
    </main>

    <!-- JavaScripts -->
    <script src="{{ asset('assets/vendors/popper/popper.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/bootstrap/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/anchorjs/anchor.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/is/is.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/fontawesome/all.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/lodash/lodash.min.js') }}"></script>
    <script src="{{ asset('assets/js/theme.js') }}"></script>
    <script>
        (function () {
            var nav = document.getElementById('npPublicNavbar');
            if (!nav) return;
            var onScroll = function () {
                nav.classList.toggle('is-scrolled', window.scrollY > 12);
            };
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        })();
    </script>

    @stack('scripts')
</body>
</html>
