<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name'))</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --bs-primary: #45a8ed;
            --bs-primary-rgb: 69, 168, 237;
            --bs-link-color: #79c4ff;
            --bs-link-hover-color: #b2ddff;
            --bs-body-color: #e5f1ff;
            --bs-body-bg: #071629;
            --bs-border-color: #29445f;
            --sky-blue: #238bd0;
            --sky-blue-dark: #14649d;
            --space-panel: #10243b;
            --space-panel-raised: #142d49;
            --space-border: #29445f;
        }
        body { min-height: 100vh; background: radial-gradient(ellipse at 12% 0%, rgba(35, 139, 208, .2), transparent 36%), radial-gradient(ellipse at 90% 30%, rgba(31, 82, 145, .2), transparent 32%), linear-gradient(145deg, #06101f 0%, #091b31 48%, #0c2743 100%); background-attachment: fixed; color: #e5f1ff; }
        .hero { background: linear-gradient(120deg, #0b1c33 0%, #103d65 55%, #176a9f 100%); color: #f2f8ff; border: 1px solid rgba(126, 190, 240, .18); }
        .app-nav { background: #071629; border-bottom: 1px solid #1b3049; }
        .app-nav .navbar-brand { letter-spacing: .08em; font-size: .95rem; }
        .brand-mark { display: inline-flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border: 1px solid #378ce0; border-radius: .65rem; background: linear-gradient(145deg, #173b64, #0d2541); color: #a9d9ff; box-shadow: 0 0 18px rgba(69, 168, 237, .15); }
        .brand-logo-image { width: 100%; height: 100%; object-fit: cover; border-radius: inherit; }
        .welcome-mark { width: 8rem; height: 8rem; border-radius: 2rem; box-shadow: 0 0 42px rgba(69, 168, 237, .4); }
        .brand-accent { color: #62adf5; }
        .product-card { border: 1px solid var(--space-border); border-radius: 18px; overflow: hidden; background: linear-gradient(145deg, #142b45, #0e2036); color: #e5f1ff; }
        .product-image { width: 100%; aspect-ratio: 1 / 1; object-fit: contain; background: #0b1a2c; }
        .product-image-placeholder { display: flex; align-items: center; justify-content: center; padding: 1rem; color: #a9bfd5; text-align: center; }
        .product-photo-preview { display: flex; align-items: center; justify-content: center; width: 100%; max-width: 320px; aspect-ratio: 1 / 1; padding: 1rem; border: 1px dashed #42617f; border-radius: 1rem; background: #0b1a2c; color: #a9bfd5; text-align: center; }
        .product-photo-preview img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .admin-product-thumbnail { width: 72px; height: 72px; object-fit: contain; border-radius: .5rem; background: #0b1a2c; }
        .status-pill { display: inline-block; padding: .35rem .8rem; border-radius: 999px; font-size: .8rem; font-weight: 600; white-space: nowrap; }
        .status-open { background: #dcfce7; color: #166534; }
        .status-closed { background: #fee2e2; color: #991b1b; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .nav-card, .card { background: linear-gradient(145deg, #122941, #0d2036); color: #e5f1ff; border-color: var(--space-border) !important; }
        .app-nav .btn { white-space: nowrap; }
        .btn-dark { --bs-btn-color: #fff; --bs-btn-bg: var(--sky-blue); --bs-btn-border-color: var(--sky-blue); --bs-btn-hover-color: #fff; --bs-btn-hover-bg: var(--sky-blue-dark); --bs-btn-hover-border-color: var(--sky-blue-dark); --bs-btn-active-bg: #185981; --bs-btn-active-border-color: #185981; --bs-btn-disabled-bg: var(--sky-blue); --bs-btn-disabled-border-color: var(--sky-blue); }
        .btn-outline-dark { --bs-btn-color: #a9d9ff; --bs-btn-border-color: #4a8fbd; --bs-btn-hover-color: #fff; --bs-btn-hover-bg: var(--sky-blue); --bs-btn-hover-border-color: var(--sky-blue); --bs-btn-active-bg: var(--sky-blue-dark); --bs-btn-active-border-color: var(--sky-blue-dark); }
        .text-bg-dark { color: #fff !important; background-color: var(--sky-blue-dark) !important; }
        .text-muted { color: #a9bfd5 !important; }
        .text-dark { color: #e5f1ff !important; }
        .btn-light { color: #10243b; }
        .bg-white, .bg-light { background-color: #142d49 !important; }
        .border, .border-top, .border-bottom, .border-start, .border-end { border-color: var(--space-border) !important; }
        .table { --bs-table-color: #e5f1ff; --bs-table-bg: transparent; --bs-table-border-color: var(--space-border); --bs-table-hover-color: #fff; --bs-table-hover-bg: rgba(91, 166, 224, .1); }
        .form-control, .form-select, .input-group-text { color: #e5f1ff; background-color: #0b1a2c; border-color: #35516e; }
        .form-control::placeholder { color: #829ab3; }
        .form-control:focus, .form-select:focus { color: #f2f8ff; background-color: #10243b; border-color: #45a8ed; box-shadow: 0 0 0 .25rem rgba(69, 168, 237, .2); }
        .form-select option { color: #e5f1ff; background-color: #10243b; }
        .form-check-input { background-color: #0b1a2c; border-color: #55718e; }
        .form-check-input:checked { background-color: var(--sky-blue); border-color: var(--sky-blue); }
        .back-bar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
        .icon-heading { display: inline-flex; align-items: center; gap: .6rem; }
        .payment-qr-frame { display: inline-block; max-width: 300px; padding: .65rem; border-radius: 1rem; background: #fff; }
        .payment-qr-frame img { display: block; width: 100%; height: auto; }
        .admin-layout { display: flex; min-height: 100vh; background: #f3f6fb; color: #1b2b43; }
        .admin-sidebar { display: flex; flex: 0 0 254px; flex-direction: column; width: 254px; background: #081629; color: #e5f1ff; border-right: 1px solid #1b3049; transition: width .2s ease, flex-basis .2s ease, transform .2s ease; }
        .admin-sidebar-header { display: flex; align-items: center; min-height: 68px; padding: .85rem 1.25rem; border-bottom: 1px solid #1b3049; }
        .admin-brand { display: flex; align-items: center; gap: .7rem; color: #f2f8ff; text-decoration: none; font-size: .9rem; font-weight: 700; letter-spacing: .08em; white-space: nowrap; }
        .admin-sidebar-nav { display: grid; align-content: start; gap: .4rem; flex: 1; padding: 1.25rem .75rem; }
        .admin-sidebar-link { display: flex; align-items: center; gap: .8rem; min-height: 46px; padding: .65rem .8rem; color: #a9bfd5; text-decoration: none; border-radius: .65rem; white-space: nowrap; }
        .admin-sidebar-link:hover, .admin-sidebar-link.active { color: #fff; background: #194f83; box-shadow: inset 3px 0 #62adf5; }
        .admin-sidebar-link i { width: 1.25rem; text-align: center; font-size: 1.1rem; }
        .admin-sidebar-footer { display: flex; align-items: center; gap: .7rem; padding: 1rem; border-top: 1px solid #1b3049; }
        .admin-avatar { display: inline-flex; flex: 0 0 2.25rem; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: .65rem; background: #2874bd; color: #fff; font-size: .8rem; font-weight: 700; }
        .admin-profile-copy { min-width: 0; flex: 1; }
        .admin-profile-copy strong, .admin-profile-copy small { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .admin-profile-copy small { color: #829ab3; }
        .admin-logout { padding: .25rem; color: #a9bfd5; background: transparent; border: 0; }
        .admin-logout:hover { color: #fff; }
        .admin-content { flex: 1; min-width: 0; }
        .admin-topbar-left { min-width: 0; }
        .admin-topbar { position: sticky; z-index: 1020; top: 0; display: flex; align-items: center; justify-content: space-between; min-height: 68px; gap: 1rem; padding: .75rem 1.5rem; background: #fff; border-bottom: 1px solid #e0e8f1; }
        .admin-topbar-breadcrumb { display: flex; align-items: center; gap: .75rem; min-width: 0; color: #91a0b4; font-size: .875rem; }
        .admin-topbar-breadcrumb a { color: #718198; text-decoration: none; }
        .admin-topbar-breadcrumb strong { overflow: hidden; color: #233750; text-overflow: ellipsis; white-space: nowrap; }
        .admin-menu-toggle { display: inline-flex; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; color: #52657e; background: #fff; border: 1px solid #dce5ef; border-radius: .65rem; font-size: 1.15rem; }
        .admin-menu-toggle:hover { background: #f3f6fb; }
        .admin-topbar-actions { display: flex; align-items: center; gap: 1rem; }
        .admin-topbar-actions a { color: #3278c4; font-size: .875rem; font-weight: 600; text-decoration: none; white-space: nowrap; }
        .admin-content > .container-fluid { max-width: 1600px; }
        .admin-content .card, .admin-content .nav-card { color: #1b2b43; background: #fff; border: 1px solid #dfe7f1 !important; border-radius: .9rem; box-shadow: 0 6px 20px rgba(20, 40, 70, .04); }
        .admin-content .card-header { color: #1b2b43; background: #fff !important; border-bottom-color: #e4ebf3 !important; }
        .admin-content .text-muted { color: #718198 !important; }
        .admin-content .text-dark { color: #1b2b43 !important; }
        .admin-content .bg-white, .admin-content .bg-light { background: #f3f6fb !important; }
        .admin-content .border, .admin-content .border-top, .admin-content .border-bottom, .admin-content .border-start, .admin-content .border-end { border-color: #dfe7f1 !important; }
        .admin-content .table { --bs-table-color: #304259; --bs-table-bg: transparent; --bs-table-border-color: #e4ebf3; --bs-table-hover-color: #1b2b43; --bs-table-hover-bg: #f5f8fc; }
        .admin-content .form-control, .admin-content .form-select, .admin-content .input-group-text { color: #253752; background-color: #fff; border-color: #d6e0ec; }
        .admin-content .form-control::placeholder { color: #93a1b3; }
        .admin-content .form-control:focus, .admin-content .form-select:focus { color: #1b2b43; background-color: #fff; border-color: #438ce0; box-shadow: 0 0 0 .25rem rgba(67, 140, 224, .15); }
        .admin-content .form-select option { color: #1b2b43; background: #fff; }
        .admin-content .form-check-input { background-color: #fff; border-color: #aebdce; }
        .admin-content .btn-outline-dark { --bs-btn-color: #286ab2; --bs-btn-border-color: #b6d2f3; --bs-btn-hover-color: #fff; --bs-btn-hover-bg: #2878c8; --bs-btn-hover-border-color: #2878c8; }
        .admin-content .admin-product-thumbnail { background: #f3f6fb; }
        .admin-sidebar-collapsed .admin-sidebar { width: 76px; flex-basis: 76px; }
        .admin-sidebar-collapsed .admin-sidebar-header { justify-content: center; padding-inline: .5rem; }
        .admin-sidebar-collapsed .admin-brand-text, .admin-sidebar-collapsed .admin-sidebar-link span, .admin-sidebar-collapsed .admin-profile-copy { display: none; }
        .admin-sidebar-collapsed .admin-sidebar-link { justify-content: center; padding-inline: .5rem; }
        .admin-sidebar-collapsed .admin-sidebar-link i { font-size: 1.25rem; }
        .admin-sidebar-collapsed .admin-sidebar-footer { justify-content: center; flex-wrap: wrap; gap: .5rem; padding-inline: .25rem; }
        .admin-sidebar-collapsed .admin-logout { display: inline-flex; }
        .admin-sidebar-overlay { display: none; }
        @media (max-width: 767.98px) {
            .admin-sidebar { position: fixed; z-index: 1045; inset: 0 auto 0 0; width: min(84vw, 300px); flex-basis: min(84vw, 300px); transform: translateX(-105%); box-shadow: 0 0 24px rgba(0, 0, 0, .2); }
            .admin-sidebar.is-open { transform: translateX(0); }
            .admin-sidebar-collapsed .admin-sidebar { width: min(84vw, 300px); flex-basis: min(84vw, 300px); }
            .admin-sidebar-collapsed .admin-sidebar-header { justify-content: space-between; padding-inline: 1.25rem; }
            .admin-sidebar-collapsed .admin-brand-text, .admin-sidebar-collapsed .admin-sidebar-link span, .admin-sidebar-collapsed .admin-profile-copy { display: inline; }
            .admin-sidebar-collapsed .admin-sidebar-link { justify-content: flex-start; padding-inline: .8rem; }
            .admin-sidebar-collapsed .admin-sidebar-link i { font-size: 1.1rem; }
            .admin-sidebar-collapsed .admin-sidebar-footer { justify-content: flex-start; flex-wrap: nowrap; gap: .7rem; padding-inline: 1rem; }
            .admin-sidebar-overlay.is-visible { display: block; position: fixed; z-index: 1040; inset: 0; background: rgba(17, 24, 39, .48); }
            .admin-content > .container-fluid { padding-inline: 1rem; }
            .admin-topbar { padding-inline: 1rem; }
        }
        @media (max-width: 575.98px) {
            .admin-topbar-breadcrumb a, .admin-topbar-breadcrumb i { display: none; }
            .admin-topbar-actions { gap: .5rem; }
        }
    </style>
</head>
<body>
    @php
        $isAdminPage = request()->routeIs('admin.*') && ! request()->routeIs('admin.login');
        $backUrl = route('home');
        if ($isAdminPage) {
            if (request()->routeIs('admin.products.create', 'admin.products.edit')) {
                $backUrl = route('admin.products.index');
            } elseif (request()->routeIs('admin.periods.create', 'admin.periods.edit')) {
                $backUrl = route('admin.periods.index');
            } elseif (request()->routeIs('admin.orders.show', 'admin.orders.payment-proof')) {
                $backUrl = route('admin.orders.index');
            } elseif (request()->routeIs('admin.products.*', 'admin.periods.*', 'admin.orders.*')) {
                $backUrl = route('admin.dashboard');
            }
        } elseif (request()->routeIs('public.po.checkout', 'public.po.payment', 'public.po.payment.proof')) {
            $backUrl = route('public.po.home', request()->route('slug'));
        }
        $cartCount = collect(session('po_cart', []))->sum('quantity');
        $backUrl = trim($__env->yieldContent('backUrl')) ?: $backUrl;
    @endphp
    @unless ($isAdminPage)
        <nav class="navbar navbar-expand-lg navbar-dark app-nav">
            <div class="container-fluid px-3 px-lg-4 py-2">
                <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="{{ route('home') }}">
                    <span class="brand-mark p-0 overflow-hidden"><img class="brand-logo-image" src="{{ asset('images/qyra-studio-logo.jpeg') }}" alt=""></span>
                    <span>ART <span class="brand-accent">MARKET</span></span>
                </a>
            <div class="ms-auto d-flex gap-2 align-items-center">
                <a class="btn btn-outline-light btn-sm" href="{{ route('public.po.status') }}">
                    <i class="bi bi-receipt me-1" aria-hidden="true"></i><span class="d-none d-sm-inline">Cek Pesanan</span>
                </a>
                @if (request()->routeIs('public.po.*') && request()->route('slug'))
                    <a class="btn btn-outline-light btn-sm" href="{{ route('public.po.cart.show', request()->route('slug')) }}">
                        <i class="bi bi-bag me-1" aria-hidden="true"></i><span class="d-none d-sm-inline">Keranjang</span>
                        <span class="badge rounded-pill bg-primary ms-1" aria-label="{{ $cartCount }} item">{{ $cartCount }}</span>
                    </a>
                @endif
                @auth
                    <a class="btn btn-light btn-sm" href="{{ route('admin.dashboard') }}">
                        <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i><span class="d-none d-sm-inline">Dashboard</span>
                    </a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="btn btn-light btn-sm" type="submit">
                            <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i><span class="d-none d-sm-inline">Logout</span>
                        </button>
                    </form>
                @else
                    <a class="btn btn-light btn-sm" href="{{ route('admin.login') }}">
                        <i class="bi bi-person-circle me-1" aria-hidden="true"></i>Login
                    </a>
                @endauth
            </div>
            </div>
        </nav>
    @endunless

    @if ($isAdminPage)
        <div class="admin-layout" id="admin-layout">
            <aside class="admin-sidebar" id="admin-sidebar" aria-label="Navigasi admin">
                <div class="admin-sidebar-header">
                    <a class="admin-brand" href="{{ route('home') }}">
                        <span class="brand-mark"><i class="bi bi-stars" aria-hidden="true"></i></span>
                        <span class="admin-brand-text">ART <span class="brand-accent">MARKET</span></span>
                    </a>
                </div>
                <nav class="admin-sidebar-nav">
                    <a class="admin-sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" aria-label="Dashboard" title="Dashboard" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                        <i class="bi bi-speedometer2" aria-hidden="true"></i><span>Dashboard</span>
                    </a>
                    <a class="admin-sidebar-link {{ request()->routeIs('admin.periods.*') ? 'active' : '' }}" href="{{ route('admin.periods.index') }}" aria-label="Periode PO" title="Periode PO" @if (request()->routeIs('admin.periods.*')) aria-current="page" @endif>
                        <i class="bi bi-calendar2-week" aria-hidden="true"></i><span>Periode PO</span>
                    </a>
                    <a class="admin-sidebar-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}" aria-label="Produk" title="Produk" @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>
                        <i class="bi bi-box-seam" aria-hidden="true"></i><span>Produk</span>
                    </a>
                    <a class="admin-sidebar-link {{ request()->routeIs('admin.orders.index') || (request()->routeIs('admin.orders.show') && request('from') !== 'history') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}" aria-label="Pesanan" title="Pesanan" @if (request()->routeIs('admin.orders.index') || (request()->routeIs('admin.orders.show') && request('from') !== 'history')) aria-current="page" @endif>
                        <i class="bi bi-receipt" aria-hidden="true"></i><span>Pesanan</span>
                    </a>
                    <a class="admin-sidebar-link {{ request()->routeIs('admin.orders.history') || (request()->routeIs('admin.orders.show') && request('from') === 'history') ? 'active' : '' }}" href="{{ route('admin.orders.history') }}" aria-label="Riwayat Pesanan" title="Riwayat Pesanan" @if (request()->routeIs('admin.orders.history') || (request()->routeIs('admin.orders.show') && request('from') === 'history')) aria-current="page" @endif>
                        <i class="bi bi-archive" aria-hidden="true"></i><span>Riwayat Pesanan</span>
                    </a>
                    <a class="admin-sidebar-link {{ request()->routeIs('admin.production-summary') ? 'active' : '' }}" href="{{ route('admin.production-summary') }}" aria-label="Rekap Produksi" title="Rekap Produksi" @if (request()->routeIs('admin.production-summary')) aria-current="page" @endif>
                        <i class="bi bi-clipboard-data" aria-hidden="true"></i><span>Rekap Produksi</span>
                    </a>
                </nav>
                <div class="admin-sidebar-footer">
                    <span class="admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <div class="admin-profile-copy">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>Administrator</small>
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="admin-logout" type="submit" aria-label="Logout">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            </aside>
            <button type="button" class="admin-sidebar-overlay" id="admin-sidebar-overlay" aria-label="Tutup menu admin"></button>
            <div class="admin-content">
                <header class="admin-topbar">
                    <div class="admin-topbar-left d-flex align-items-center gap-3">
                        <button class="admin-menu-toggle" type="button" id="admin-menu-toggle" aria-label="Ciutkan atau buka menu" aria-controls="admin-sidebar" aria-expanded="true">
                            <i class="bi bi-list" aria-hidden="true"></i>
                        </button>
                        <div class="admin-topbar-breadcrumb">
                            <a href="{{ route('admin.dashboard') }}">Art Market</a>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                            <strong>@yield('title', 'Dashboard')</strong>
                        </div>
                    </div>
                    <div class="admin-topbar-actions">
                        <a href="{{ route('home') }}">Lihat Toko <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                    </div>
                </header>
                <main class="container-fluid py-4 px-3 px-lg-4">
                    @include('layouts._page-content')
                </main>
            </div>
        </div>
    @else
        <main class="container py-4">
            @include('layouts._page-content')
        </main>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
    <script>
        (() => {
            const backButton = document.getElementById('page-back');
            let hasUnsavedChanges = false;

            document.querySelectorAll('form').forEach((form) => {
                form.addEventListener('input', () => { hasUnsavedChanges = true; });
                form.addEventListener('change', () => { hasUnsavedChanges = true; });
                form.addEventListener('submit', () => { hasUnsavedChanges = false; });
            });

            window.addEventListener('beforeunload', (event) => {
                if (hasUnsavedChanges) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });

            backButton?.addEventListener('click', () => {
                if (hasUnsavedChanges && !window.confirm('Perubahan yang belum disimpan akan hilang. Tetap kembali?')) {
                    return;
                }

                hasUnsavedChanges = false;
                const referrerIsSameOrigin = document.referrer && new URL(document.referrer).origin === window.location.origin;
<<<<<<< HEAD
                if (referrerIsSameOrigin && backButton.dataset.backAction !== 'fallback') {
=======
                if (referrerIsSameOrigin) {
>>>>>>> 297422705371bda51c8492070b2259212dfb05ff
                    window.history.back();
                } else {
                    window.location.assign(backButton.dataset.fallbackUrl);
                }
            });

            const sidebar = document.getElementById('admin-sidebar');
            if (!sidebar) {
                return;
            }

            const root = document.documentElement;
            const menuToggle = document.getElementById('admin-menu-toggle');
            const overlay = document.getElementById('admin-sidebar-overlay');
            const savedState = localStorage.getItem('admin-sidebar-collapsed');
            root.classList.toggle('admin-sidebar-collapsed', savedState === 'true');
            menuToggle.setAttribute('aria-expanded', String(
                ! window.matchMedia('(max-width: 767.98px)').matches && savedState !== 'true',
            ));

            const closeMobileMenu = () => {
                sidebar.classList.remove('is-open');
                overlay.classList.remove('is-visible');
                menuToggle.setAttribute('aria-expanded', 'false');
            };

            menuToggle.addEventListener('click', () => {
                if (window.matchMedia('(max-width: 767.98px)').matches) {
                    const isOpen = sidebar.classList.toggle('is-open');
                    overlay.classList.toggle('is-visible', isOpen);
                    menuToggle.setAttribute('aria-expanded', String(isOpen));
                    return;
                }

                const collapsed = root.classList.toggle('admin-sidebar-collapsed');
                menuToggle.setAttribute('aria-expanded', String(!collapsed));
                localStorage.setItem('admin-sidebar-collapsed', String(collapsed));
            });
            overlay.addEventListener('click', closeMobileMenu);
            sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
                if (window.matchMedia('(max-width: 767.98px)').matches) {
                    closeMobileMenu();
                }
            }));
        })();
    </script>
</body>
</html>
