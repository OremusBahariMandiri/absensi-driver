<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <!-- PWA -->
    <meta name="theme-color" content="#2563eb">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="OREVA">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192x192.png">
    <title>Dashboard - OREVA</title>
    <link href="https://fonts.bunny.net/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Scripts -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js', 'resources/css/layout.css'])
    <style>
        :root {
            --primary-blue: #2563eb;
            --primary-blue-dark: #1d4ed8;
            --primary-blue-light: #3b82f6;
            --secondary-blue: #1e40af;
            --accent-purple: #7c3aed;
            --light-blue: #eff6ff;
            --text-dark: #1f2937;
            --text-light: #6b7280;
            --border-color: #e5e7eb;
            --sidebar-width: 272px;
            --sidebar-collapsed-width: 72px;
            --navbar-height: 68px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f1f5f9;
            color: var(--text-dark);
        }

        /* Custom scrollbar (sidebar & general) */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* ============ Navbar ============ */
        .modern-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: calc(var(--navbar-height) + env(safe-area-inset-top, 0px));
            background: #eaf2ff;
            box-shadow: 0 2px 12px -4px rgba(37, 99, 235, .15);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: env(safe-area-inset-top, 0px) 1.5rem 0;
            border-bottom: 1px solid #d6e4ff;
        }

        .navbar-brand {
            color: var(--primary-blue-dark) !important;
            font-size: 1.25rem;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            letter-spacing: .02em;
        }

        .navbar-brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            color: var(--primary-blue);
            box-shadow: inset 0 0 0 1px rgba(37, 99, 235, .15);
            transition: transform .25s ease;
            overflow: hidden;
            padding: 4px;
        }

        .navbar-brand-logo {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .navbar-brand:hover .navbar-brand-icon {
            transform: rotate(-8deg) scale(1.05);
        }

        .navbar-brand:hover {
            color: var(--primary-blue) !important;
        }

        .navbar-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .sidebar-toggle {
            background: #ffffff;
            border: 1px solid #d6e4ff;
            color: var(--primary-blue-dark);
            font-size: 1.1rem;
            cursor: pointer;
            width: 40px;
            height: 40px;
            border-radius: 11px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sidebar-toggle:hover {
            background-color: var(--light-blue);
            transform: translateY(-1px);
        }

        .navbar-refresh-btn {
            background: #ffffff;
            border: 1px solid #d6e4ff;
            color: var(--primary-blue-dark);
            font-size: 1rem;
            cursor: pointer;
            width: 40px;
            height: 40px;
            border-radius: 11px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .navbar-refresh-btn:hover {
            background-color: var(--light-blue);
            transform: translateY(-1px);
        }

        .navbar-refresh-btn:active i,
        .navbar-refresh-btn.is-refreshing i {
            animation: navbarRefreshSpin .7s linear infinite;
        }

        @keyframes navbarRefreshSpin {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        .user-dropdown {
            position: relative;
        }

        .user-menu-btn {
            background: #ffffff;
            border: 1px solid #d6e4ff;
            color: var(--text-dark);
            padding: 0.4rem 0.9rem 0.4rem 0.4rem;
            border-radius: 999px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.875rem;
            font-weight: 500;
            transition: background-color 0.2s;
        }

        .user-menu-btn:hover {
            background-color: var(--light-blue);
        }

        .user-menu-avatar {
            width: 30px;
            height: 30px;
            min-width: 30px;
            border-radius: 50%;
            background: var(--primary-blue);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: .8rem;
        }

        .user-menu-text {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            line-height: 1.2;
            text-align: left;
        }

        .user-menu-name {
            font-size: 0.875rem;
            font-weight: 600;
        }

        .user-menu-role {
            font-size: 0.7rem;
            font-weight: 400;
            opacity: 0.8;
            text-transform: capitalize;
        }

        .dropdown-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 0.65rem);
            background: white;
            border-radius: 1rem;
            box-shadow: 0 20px 40px -12px rgba(17, 24, 39, .22);
            min-width: 220px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px) scale(.98);
            transition: all 0.2s ease;
            border: 1px solid var(--border-color);
            z-index: 1000;
            overflow: hidden;
        }

        .dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0) scale(1);
        }

        .dropdown-menu-header {
            padding: .9rem 1rem;
            background: linear-gradient(120deg, var(--light-blue), #f5f3ff);
            border-bottom: 1px solid var(--border-color);
        }

        .dropdown-menu-header .u-name {
            font-weight: 700;
            font-size: .85rem;
            color: var(--text-dark);
        }

        .dropdown-menu-header .u-role {
            font-size: .72rem;
            color: var(--text-light);
            text-transform: capitalize;
        }

        .dropdown-item {
            display: block;
            padding: 0.75rem 1rem;
            color: var(--text-dark);
            text-decoration: none;
            transition: background-color 0.2s;
            font-size: .875rem;
        }

        .dropdown-item:hover {
            background-color: #fef2f2;
            color: #dc2626;
        }

        /* ============ Sidebar ============ */
        .sidebar {
            position: fixed;
            top: calc(var(--navbar-height) + env(safe-area-inset-top, 0px));
            left: 0;
            width: var(--sidebar-width);
            height: calc(100vh - var(--navbar-height) - env(safe-area-inset-top, 0px));
            background: #ffffff;
            box-shadow: 2px 0 16px rgba(17, 24, 39, .05);
            border-right: 1px solid var(--border-color);
            z-index: 900;
            overflow-y: auto;
            transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .sidebar-content {
            padding: 1.1rem .75rem 1.5rem;
            height: 100%;
            overflow-y: auto;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu-item {
            margin-bottom: 0.3rem;
            position: relative;
        }

        .sidebar-menu-link {
            display: flex;
            align-items: center;
            padding: 0.65rem 0.9rem;
            color: var(--text-light);
            text-decoration: none;
            transition: all 0.2s ease;
            border-radius: 12px;
            cursor: pointer;
        }

        .sidebar-menu-link:hover {
            background-color: var(--light-blue);
            color: var(--primary-blue);
            transform: translateX(3px);
        }

        .sidebar-menu-link.active {
            background: linear-gradient(120deg, var(--primary-blue), var(--secondary-blue));
            color: #fff;
            box-shadow: 0 6px 14px -4px rgba(37, 99, 235, .45);
        }

        .sidebar-menu-link.active:hover {
            transform: none;
        }

        .sidebar-menu-link i {
            width: 32px;
            height: 32px;
            margin-right: 0.75rem;
            font-size: .92rem;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: var(--light-blue);
            color: var(--primary-blue);
            transition: all .2s ease;
        }

        .sidebar-menu-link.active i {
            background: rgba(255, 255, 255, .2);
            color: #fff;
        }

        .sidebar-menu-link:hover i {
            background: #dbeafe;
        }

        .sidebar-menu-link.active:hover i {
            background: rgba(255, 255, 255, .2);
        }

        .sidebar-menu-text {
            white-space: nowrap;
            overflow: hidden;
            opacity: 1;
            transition: opacity 0.2s ease;
            flex: 1;
            font-size: .88rem;
            font-weight: 500;
        }

        /* Dropdown Menu Styles */
        .menu-dropdown-icon {
            margin-left: auto;
            font-size: 0.7rem;
            transition: transform 0.3s ease;
            background: none !important;
            width: auto !important;
            height: auto !important;
        }

        .sidebar-menu-item.has-dropdown>.sidebar-menu-link.open .menu-dropdown-icon {
            transform: rotate(180deg);
        }

        .sidebar-submenu {
            list-style: none;
            padding: 0;
            margin: .2rem 0 0;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: transparent;
            border-left: 2px solid var(--light-blue);
            margin-left: 1.1rem;
        }

        .sidebar-submenu.open {
            max-height: 600px;
        }

        .sidebar-submenu-item {
            margin: 0 0 .15rem;
        }

        .sidebar-submenu-link {
            display: flex;
            align-items: center;
            padding: 0.55rem .75rem 0.55rem 1rem;
            margin-left: .4rem;
            color: var(--text-light);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.83rem;
            border-radius: 10px;
        }

        .sidebar-submenu-link:hover,
        .sidebar-submenu-link.active {
            background-color: var(--light-blue);
            color: var(--primary-blue);
        }

        .sidebar-submenu-link.active {
            font-weight: 600;
        }

        .sidebar-submenu-link i {
            width: 16px;
            margin-right: 0.6rem;
            font-size: 0.8rem;
        }

        /* ============ Main Content ============ */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: calc(var(--navbar-height) + env(safe-area-inset-top, 0px));
            min-height: calc(100vh - var(--navbar-height) - env(safe-area-inset-top, 0px));
            padding: 2rem;
            transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .content-header {
            background: white;
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
        }

        .page-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: var(--text-light);
            font-size: 1rem;
        }

        /* Desktop Collapsed State */
        @media (min-width: 769px) {
            .sidebar.collapsed {
                width: var(--sidebar-collapsed-width);
            }

            .sidebar.collapsed .sidebar-menu-link {
                padding: 0.6rem;
                justify-content: center;
                position: relative;
            }

            .sidebar.collapsed .sidebar-menu-link i {
                margin-right: 0;
                font-size: 1.05rem;
            }

            .sidebar.collapsed .sidebar-menu-text,
            .sidebar.collapsed .menu-dropdown-icon {
                opacity: 0;
                position: absolute;
                visibility: hidden;
            }

            .sidebar.collapsed .sidebar-submenu {
                display: none;
            }

            .main-content.sidebar-collapsed {
                margin-left: var(--sidebar-collapsed-width);
            }

            /* Tooltip */
            .sidebar.collapsed .sidebar-menu-item::before {
                content: attr(data-tooltip);
                position: absolute;
                left: calc(var(--sidebar-collapsed-width) + 14px);
                top: 50%;
                transform: translateY(-50%);
                background: rgba(17, 24, 39, 0.92);
                color: white;
                padding: 0.5rem 0.85rem;
                border-radius: .6rem;
                font-size: 0.8rem;
                font-weight: 500;
                white-space: nowrap;
                z-index: 1000;
                opacity: 0;
                visibility: hidden;
                transition: all 0.2s ease;
                pointer-events: none;
            }

            .sidebar.collapsed .sidebar-menu-item::after {
                content: '';
                position: absolute;
                left: var(--sidebar-collapsed-width);
                top: 50%;
                transform: translateY(-50%);
                border: 6px solid transparent;
                border-right-color: rgba(17, 24, 39, 0.92);
                z-index: 1000;
                opacity: 0;
                visibility: hidden;
                transition: all 0.2s ease;
            }

            .sidebar.collapsed .sidebar-menu-item:hover::before,
            .sidebar.collapsed .sidebar-menu-item:hover::after {
                opacity: 1;
                visibility: visible;
            }
        }

        /* ============ Mobile Responsiveness ============ */
        @media (max-width: 768px) {
            .modern-navbar {
                padding: env(safe-area-inset-top, 0px) 1rem 0;
            }

            .navbar-brand span:last-child {
                font-size: 1.05rem;
            }

            .user-menu-text {
                display: none;
            }

            .user-menu-btn .fa-chevron-down {
                display: none;
            }

            .user-menu-btn {
                padding: .3rem;
            }

            .sidebar {
                width: min(82vw, 300px);
                transform: translateX(-100%);
                border-radius: 0 20px 20px 0;
            }

            .sidebar.mobile-open {
                transform: translateX(0);
                box-shadow: 10px 0 30px rgba(0, 0, 0, 0.18);
            }

            .main-content {
                margin-left: 0 !important;
                padding: 1rem;
            }

            .sidebar-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(15, 23, 42, 0.55);
                backdrop-filter: blur(2px);
                z-index: 850;
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s ease;
            }

            .sidebar-overlay.show {
                opacity: 1;
                visibility: visible;
            }

            .sidebar-menu-link,
            .sidebar-submenu-link {
                padding-top: 0.78rem;
                padding-bottom: 0.78rem;
            }
        }

        /* Demo Cards */
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-blue);
        }

        .stat-card h3 {
            color: var(--text-light);
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .stat-card .value {
            color: var(--primary-blue);
            font-size: 2rem;
            font-weight: 700;
        }
    </style>

    {{-- ===================================================================
         Global: animasi loading pada tombol saat form/aksi sedang diproses
         server, supaya user tidak bisa spam-klik (dipakai di semua modul,
         termasuk absensi & pekerjaan). Lihat window.AppLoading di script
         sebelum @stack('scripts') untuk cara pakainya.
    =================================================================== --}}
    <style>
        .btn-loading-spinner {
            display: inline-block;
            width: 0.9em;
            height: 0.9em;
            margin-right: 0.5em;
            vertical-align: -0.125em;
            border: 2px solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: btn-loading-spin 0.6s linear infinite;
        }

        @keyframes btn-loading-spin {
            to {
                transform: rotate(360deg);
            }
        }

        button.disabled,
        button:disabled {
            cursor: not-allowed;
        }
    </style>
    @stack('styles')
</head>

<body>
    <!-- Navbar -->
    <nav class="modern-navbar">
        <div style="display: flex; align-items: center; gap: 1rem;">
            <button class="sidebar-toggle" id="sidebarToggleBtn" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <a class="navbar-brand" href="#">
                <span class="navbar-brand-icon"><img src="{{ asset('images/oreva-logo.png') }}" alt="OREVA"
                        class="navbar-brand-logo"></span>
                <span>OREVA</span>
            </a>
        </div>

        <div class="navbar-right">
            <button class="navbar-refresh-btn" id="navbarRefreshBtn" onclick="refreshApp()" title="Muat ulang halaman">
                <i class="fas fa-rotate-right"></i>
            </button>
            <div class="user-dropdown">
                <button class="user-menu-btn" onclick="toggleUserMenu()">
                    <span class="user-menu-avatar">{{ strtoupper(substr(auth()->user()->nama_kry, 0, 1)) }}</span>
                    <span class="user-menu-text">
                        <span class="user-menu-name">{{ auth()->user()->nama_kry }}</span>
                        <span
                            class="user-menu-role">{{ auth()->user()->roleData->nama_role ?? auth()->user()->role }}</span>
                    </span>
                    <i class="fas fa-chevron-down" style="font-size: 0.75rem;"></i>
                </button>

                <div class="dropdown-menu" id="userDropdown">
                    <div class="dropdown-menu-header">
                        <div class="u-name">{{ auth()->user()->nama_kry }}</div>
                        <div class="u-role">{{ auth()->user()->roleData->nama_role ?? auth()->user()->role }}</div>
                    </div>
                    <a class="dropdown-item" href="#" onclick="event.preventDefault(); handleLogout();">
                        <i class="fas fa-sign-out-alt" style="margin-right: 0.5rem;"></i>
                        Logout
                    </a>
                </div>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
                <script>
                    // Pastikan saat logout, semua cache PWA (service worker) milik
                    // user sebelumnya ikut dibersihkan sebelum sesi baru dimulai.
                    function handleLogout() {
                        var finish = function() {
                            document.getElementById('logout-form').submit();
                        };

                        if ('caches' in window) {
                            caches.keys()
                                .then(function(keys) {
                                    return Promise.all(keys.map(function(key) {
                                        return caches.delete(key);
                                    }));
                                })
                                .catch(function() {})
                                .finally(finish);
                        } else {
                            finish();
                        }
                    }
                </script>
            </div>
        </div>
    </nav>

    <!-- Sidebar Overlay (Mobile) -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeMobileSidebar()"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-content">
            <ul class="sidebar-menu">
                <!-- Dashboard -->
                <li class="sidebar-menu-item" data-tooltip="Dashboard">
                    <a href="{{ auth()->user()->isDriver() ? route('dashboarddriver') : route('home') }}"
                        class="sidebar-menu-link {{ request()->is('/') || request()->is('home') || request()->is('dashboard') || request()->is('index.php') || request()->fullUrlIs(url('/')) || request()->is('dashboarddriver') ? 'active' : '' }}">
                        <i class="fas fa-tachometer-alt"></i>
                        <span class="sidebar-menu-text">Dashboard</span>
                    </a>
                </li>

                @auth
                    <!-- Data Master Dropdown -->
                    @if (auth()->user()->isSuperAdmin() ||
                            auth()->user()->hasAccess('pengguna') ||
                            auth()->user()->hasAccess('kendaraan') ||
                            auth()->user()->hasAccess('layanan') ||
                            auth()->user()->hasAccess('jam-lembur') ||
                            auth()->user()->hasAccess('role') ||
                            auth()->user()->hasAccess('permission'))
                        <li class="sidebar-menu-item has-dropdown" data-tooltip="Data Master">
                            <a class="sidebar-menu-link {{ request()->is('users*') || request()->is('kendaraan*') || request()->is('layanan*') || request()->is('jam-lembur*') || request()->is('roles*') || request()->is('permissions*') ? 'open' : '' }}"
                                onclick="toggleSubmenu(this)">
                                <i class="fas fa-database"></i>
                                <span class="sidebar-menu-text">Data Master</span>
                                <i class="fas fa-chevron-down menu-dropdown-icon"></i>
                            </a>
                            <ul
                                class="sidebar-submenu {{ request()->is('users*') || request()->is('kendaraan*') || request()->is('layanan*') || request()->is('jam-lembur*') || request()->is('roles*') || request()->is('permissions*') ? 'open' : '' }}">
                                @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('pengguna'))
                                    <li class="sidebar-submenu-item">
                                        <a href="{{ route('users.index') }}"
                                            class="sidebar-submenu-link {{ request()->is('users*') ? 'active' : '' }}">
                                            <i class="fas fa-user-friends"></i>
                                            <span>Pengguna</span>
                                        </a>
                                    </li>
                                @endif

                                @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('layanan'))
                                    <li class="sidebar-submenu-item">
                                        <a href="{{ route('layanan.index') }}"
                                            class="sidebar-submenu-link {{ request()->is('layanan*') ? 'active' : '' }}">
                                            <i class="fas fa-concierge-bell"></i>
                                            <span>Layanan</span>
                                        </a>
                                    </li>
                                @endif

                                @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('kendaraan'))
                                    <li class="sidebar-submenu-item">
                                        <a href="{{ route('kendaraan.index') }}"
                                            class="sidebar-submenu-link {{ request()->is('kendaraan*') ? 'active' : '' }}">
                                            <i class="fas fa-truck"></i>
                                            <span>Kendaraan</span>
                                        </a>
                                    </li>
                                @endif

                                @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('jam-lembur'))
                                    <li class="sidebar-submenu-item">
                                        <a href="{{ route('jam-lembur.index') }}"
                                            class="sidebar-submenu-link {{ request()->is('jam-lembur*') ? 'active' : '' }}">
                                            <i class="fas fa-clock"></i>
                                            <span>Data Lembur</span>
                                        </a>
                                    </li>
                                @endif

                                @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('role') || auth()->user()->hasAccess('permission'))
                                    <li class="sidebar-submenu-item">
                                        <a href="{{ route('roles.index') }}"
                                            class="sidebar-submenu-link {{ request()->is('roles*') || request()->is('permissions*') ? 'active' : '' }}">
                                            <i class="fas fa-user-shield"></i>
                                            <span>Role & Hak Akses</span>
                                        </a>
                                    </li>
                                @endif

                            </ul>
                        </li>
                    @endif

                    <!-- Driver Dropdown: Absensi & Pekerjaan + Monitoring Driver -->
                    @if (auth()->user()->isSuperAdmin() ||
                            auth()->user()->hasAccess('absensi-driver') ||
                            auth()->user()->hasAccess('pekerjaan-driver') ||
                            auth()->user()->hasAccess('monitoring-driver'))
                        @php
                            $driverActive = request()->is('absensi-driver*') || request()->is('pekerjaan-driver*') || request()->is('monitoring-driver*');
                        @endphp
                        <li class="sidebar-menu-item has-dropdown" data-tooltip="Driver">
                            <a class="sidebar-menu-link {{ $driverActive ? 'open' : '' }}" onclick="toggleSubmenu(this)">
                                <i class="fas fa-id-card-clip"></i>
                                <span class="sidebar-menu-text">Driver</span>
                                <i class="fas fa-chevron-down menu-dropdown-icon"></i>
                            </a>
                            <ul class="sidebar-submenu {{ $driverActive ? 'open' : '' }}">
                                @if (auth()->user()->isSuperAdmin() ||
                                        auth()->user()->hasAccess('absensi-driver') ||
                                        auth()->user()->hasAccess('pekerjaan-driver'))
                                    <li class="sidebar-submenu-item">
                                        <a href="{{ route('absensi.index') }}"
                                            class="sidebar-submenu-link {{ request()->is('absensi-driver*') || request()->is('pekerjaan-driver*') ? 'active' : '' }}">
                                            <i class="fas fa-clipboard-list"></i>
                                            <span>Absensi & Pekerjaan</span>
                                        </a>
                                    </li>
                                @endif

                                @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('monitoring-driver'))
                                    <li class="sidebar-submenu-item">
                                        <a href="{{ route('monitoring-driver.index') }}"
                                            class="sidebar-submenu-link {{ request()->is('monitoring-driver*') ? 'active' : '' }}">
                                            <i class="fas fa-user-check"></i>
                                            <span>Monitoring Driver</span>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                @endauth

                <!-- Laporan & Approval Dropdown (rekap presensi/lembur + alur pengajuan approval) -->
                @auth
                    @php
                        $laporanActive = request()->is('absensi-report*') || request()->is('absensi/report-bulanan*') || request()->is('absensi/presensi-bulanan*') || request()->is('approval*');
                    @endphp
                    @if (auth()->user()->isSuperAdmin() ||
                            auth()->user()->hasAccess('absensi-report') ||
                            auth()->user()->hasAccess('presensi-bulanan') ||
                            auth()->user()->hasAccess('upah-lembur') ||
                            auth()->user()->hasAccess('approval'))
                        <li class="sidebar-menu-item has-dropdown" data-tooltip="Laporan & Approval">
                            <a class="sidebar-menu-link {{ $laporanActive ? 'open' : '' }}"
                                onclick="toggleSubmenu(this)">
                                <i class="fas fa-chart-bar"></i>
                                <span class="sidebar-menu-text">Laporan & Approval</span>
                                <i class="fas fa-chevron-down menu-dropdown-icon"></i>
                            </a>
                            <ul class="sidebar-submenu {{ $laporanActive ? 'open' : '' }}">
                                {{-- @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('absensi-report'))
                                    <li class="sidebar-submenu-item">
                                        <a href="{{ route('absensi.report') }}"
                                            class="sidebar-submenu-link {{ request()->is('absensi-report*') ? 'active' : '' }}">
                                            <i class="fas fa-calendar-check"></i>
                                            <span>Rekap Absensi</span>
                                        </a>
                                    </li>
                                @endif --}}
                                @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('presensi-bulanan'))
                                    <li class="sidebar-submenu-item">
                                        <a href="{{ route('absensi.presensi.bulanan') }}"
                                            class="sidebar-submenu-link {{ request()->is('absensi/presensi-bulanan*') ? 'active' : '' }}">
                                            <i class="fas fa-calendar-week"></i>
                                            <span>Presensi Bulanan</span>
                                        </a>
                                    </li>
                                @endif
                                @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('upah-lembur'))
                                    <li class="sidebar-submenu-item">
                                        <a href="{{ route('absensi.report.bulanan') }}"
                                            class="sidebar-submenu-link {{ request()->is('absensi/report-bulanan*') ? 'active' : '' }}">
                                            <i class="fas fa-file-invoice-dollar"></i>
                                            <span>Upah Lembur Bulanan</span>
                                        </a>
                                    </li>
                                @endif
                                @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('approval'))
                                    <li class="sidebar-submenu-item">
                                        <a href="{{ route('approval.index') }}"
                                            class="sidebar-submenu-link {{ request()->is('approval*') ? 'active' : '' }}">
                                            <i class="fas fa-file-signature"></i>
                                            <span>Pengajuan & Persetujuan</span>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                @endauth
                <!-- Developer Dropdown (pengaturan teknis level sistem) -->
                @if (auth()->user()->isSuperAdmin() ||
                        auth()->user()->hasAccess('pengaturan-smtp') ||
                        auth()->user()->hasAccess('pengaturan-notifikasi-absensi') ||
                        auth()->user()->hasAccess('log-aktivitas'))
                    @php
                        $devActive =
                            request()->is('pengaturan-smtp*') ||
                            request()->is('pengaturan-notifikasi-absensi*') ||
                            request()->is('log-aktivitas*');
                    @endphp
                    <li class="sidebar-menu-item has-dropdown" data-tooltip="Developer">
                        <a class="sidebar-menu-link {{ $devActive ? 'open' : '' }}" onclick="toggleSubmenu(this)">
                            <i class="fas fa-code"></i>
                            <span class="sidebar-menu-text">Developer</span>
                            <i class="fas fa-chevron-down menu-dropdown-icon"></i>
                        </a>
                        <ul class="sidebar-submenu {{ $devActive ? 'open' : '' }}">
                            @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('pengaturan-smtp'))
                                <li class="sidebar-submenu-item">
                                    <a href="{{ route('pengaturan-smtp.index') }}"
                                        class="sidebar-submenu-link {{ request()->is('pengaturan-smtp*') ? 'active' : '' }}">
                                        <i class="fas fa-envelope"></i>
                                        <span>Pengaturan SMTP</span>
                                    </a>
                                </li>
                            @endif
                            @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('pengaturan-notifikasi-absensi'))
                                <li class="sidebar-submenu-item">
                                    <a href="{{ route('pengaturan-notifikasi-absensi.index') }}"
                                        class="sidebar-submenu-link {{ request()->is('pengaturan-notifikasi-absensi*') ? 'active' : '' }}">
                                        <i class="fas fa-bell"></i>
                                        <span>Notifikasi Absensi</span>
                                    </a>
                                </li>
                            @endif
                            @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('log-aktivitas'))
                                <li class="sidebar-submenu-item">
                                    <a href="{{ route('log-aktivitas.index') }}"
                                        class="sidebar-submenu-link {{ request()->is('log-aktivitas*') ? 'active' : '' }}">
                                        <i class="fas fa-clock-rotate-left"></i>
                                        <span>Log Aktivitas</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif

                <li class="sidebar-menu-item" data-tooltip="setting">
                    <a href="{{ route('setting.index') }}" class="sidebar-menu-link">
                        <i class="fas fa-gear"></i>
                        <span class="sidebar-menu-text">Pengaturan</span>
                    </a>
                </li>
            </ul>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        @yield('content')
    </main>

    <script>
        class SidebarManager {
            constructor() {
                this.sidebar = document.getElementById('sidebar');
                this.mainContent = document.getElementById('mainContent');
                this.overlay = document.getElementById('sidebarOverlay');
                this.toggleBtn = document.getElementById('sidebarToggleBtn');
                this.isCollapsed = false;
                this.isMobile = window.innerWidth <= 768;

                this.init();
            }

            init() {
                this.loadState();
                this.setupEventListeners();
                this.checkScreenSize();
                this.updateToggleButton();
            }

            setupEventListeners() {
                window.addEventListener('resize', () => {
                    this.checkScreenSize();
                });

                document.addEventListener('click', (event) => {
                    const userDropdown = document.getElementById('userDropdown');
                    const userMenuBtn = document.querySelector('.user-menu-btn');

                    if (userDropdown &&
                        !userMenuBtn?.contains(event.target) &&
                        !userDropdown.contains(event.target)) {
                        userDropdown.classList.remove('show');
                    }
                });
            }

            checkScreenSize() {
                const wasMobile = this.isMobile;
                this.isMobile = window.innerWidth <= 768;

                if (wasMobile !== this.isMobile) {
                    if (this.isMobile) {
                        this.sidebar.classList.remove('collapsed');
                        this.mainContent.classList.remove('sidebar-collapsed');
                        this.closeMobileSidebar();
                        this.updateToggleButton();
                    } else {
                        this.sidebar.classList.remove('mobile-open');
                        this.overlay.classList.remove('show');
                        this.loadState();
                        this.updateToggleButton();
                    }
                }
            }

            toggle() {
                if (this.isMobile) {
                    this.toggleMobile();
                } else {
                    this.toggleDesktop();
                }
                this.updateToggleButton();
            }

            toggleMobile() {
                const isOpen = this.sidebar.classList.contains('mobile-open');

                if (isOpen) {
                    this.closeMobileSidebar();
                } else {
                    this.openMobileSidebar();
                }
            }

            openMobileSidebar() {
                this.sidebar.classList.add('mobile-open');
                this.overlay.classList.add('show');
                document.body.style.overflow = 'hidden';
            }

            closeMobileSidebar() {
                this.sidebar.classList.remove('mobile-open');
                this.overlay.classList.remove('show');
                document.body.style.overflow = '';
            }

            toggleDesktop() {
                this.isCollapsed = !this.isCollapsed;

                if (this.isCollapsed) {
                    this.sidebar.classList.add('collapsed');
                    this.mainContent.classList.add('sidebar-collapsed');
                    // Close all submenus when collapsing
                    document.querySelectorAll('.sidebar-submenu').forEach(submenu => {
                        submenu.classList.remove('open');
                    });
                    document.querySelectorAll('.sidebar-menu-link').forEach(link => {
                        link.classList.remove('open');
                    });
                } else {
                    this.sidebar.classList.remove('collapsed');
                    this.mainContent.classList.remove('sidebar-collapsed');
                }

                this.saveState();
            }

            updateToggleButton() {
                if (this.toggleBtn) {
                    if (!this.isMobile && this.isCollapsed) {
                        this.toggleBtn.classList.add('collapsed');
                    } else {
                        this.toggleBtn.classList.remove('collapsed');
                    }
                }
            }

            saveState() {
                if (!this.isMobile) {
                    localStorage.setItem('sidebarCollapsed', this.isCollapsed);
                }
            }

            loadState() {
                if (!this.isMobile) {
                    const savedState = localStorage.getItem('sidebarCollapsed');
                    if (savedState !== null) {
                        this.isCollapsed = savedState === 'true';

                        if (this.isCollapsed) {
                            this.sidebar.classList.add('collapsed');
                            this.mainContent.classList.add('sidebar-collapsed');
                        } else {
                            this.sidebar.classList.remove('collapsed');
                            this.mainContent.classList.remove('sidebar-collapsed');
                        }
                    }
                }
            }
        }

        let sidebarManager;

        document.addEventListener('DOMContentLoaded', () => {
            sidebarManager = new SidebarManager();
        });

        function toggleSidebar() {
            sidebarManager?.toggle();
        }

        function closeMobileSidebar() {
            sidebarManager?.closeMobileSidebar();
        }

        function toggleUserMenu() {
            const dropdown = document.getElementById('userDropdown');
            dropdown?.classList.toggle('show');
        }

        // Tombol refresh manual di navbar — dibutuhkan khusus untuk mode PWA
        // (saat dibuka sebagai aplikasi terpasang di HP, biasanya tidak ada
        // tombol/gesture refresh browser sama sekali). Selain reload halaman,
        // cache service worker ikut dibersihkan dulu supaya versi terbaru
        // aplikasi (bukan versi lama yang ke-cache) yang dimuat ulang.
        function refreshApp() {
            const btn = document.getElementById('navbarRefreshBtn');
            btn?.classList.add('is-refreshing');

            const reloadNow = () => window.location.reload();

            if ('caches' in window) {
                caches.keys()
                    .then(keys => Promise.all(keys.map(key => caches.delete(key))))
                    .catch(() => {})
                    .finally(reloadNow);
            } else {
                reloadNow();
            }
        }

        function toggleSubmenu(element) {
            const submenu = element.nextElementSibling;
            const isOpen = submenu.classList.contains('open');

            // Close all other submenus
            document.querySelectorAll('.sidebar-submenu').forEach(menu => {
                if (menu !== submenu) {
                    menu.classList.remove('open');
                }
            });

            document.querySelectorAll('.sidebar-menu-link').forEach(link => {
                if (link !== element) {
                    link.classList.remove('open');
                }
            });

            // Toggle current submenu
            if (isOpen) {
                submenu.classList.remove('open');
                element.classList.remove('open');
            } else {
                submenu.classList.add('open');
                element.classList.add('open');
            }
        }
    </script>

    {{-- ===================================================================
         Global: cegah user spam-klik tombol saat form sedang dikirim ke
         server — tombol otomatis dikunci + menampilkan animasi loading
         begitu form benar-benar submit (dipakai di semua modul, termasuk
         absensi-driver & pekerjaan-driver).

         Cara pakai:
         - Form submit BIASA (tanpa validasi JS async) → otomatis tertangani,
           tidak perlu kode tambahan apa pun.
         - Form yang punya alur submit manual/async sendiri (mis. menunggu
           geolocation dulu sebelum submit, seperti di absensi-driver/
           create.blade.php) → beri atribut data-no-auto-loading di <form>,
           lalu panggil AppLoading.lock(tombol) / AppLoading.unlock(tombol)
           sendiri di titik yang tepat.
         - Aksi lewat tombol biasa (bukan submit form langsung, mis. tombol
           hapus yang buka modal konfirmasi dulu) → panggil
           AppLoading.lock(tombol) sesaat sebelum aksi sesungguhnya dijalankan.
    =================================================================== --}}
    <script>
        window.AppLoading = {
            lock: function(btn, label) {
                if (!btn || btn.dataset.loadingLocked === '1') return;
                btn.dataset.loadingLocked = '1';
                btn.dataset.loadingOriginalHtml = btn.innerHTML;
                btn.dataset.loadingOriginalWidth = btn.offsetWidth;
                btn.style.minWidth = btn.offsetWidth + 'px';
                btn.disabled = true;
                btn.classList.add('disabled');
                btn.innerHTML = '<span class="btn-loading-spinner"></span>' + (label || 'Memproses...');
            },
            unlock: function(btn) {
                if (!btn || btn.dataset.loadingLocked !== '1') return;
                btn.disabled = false;
                btn.classList.remove('disabled');
                if (btn.dataset.loadingOriginalHtml !== undefined) {
                    btn.innerHTML = btn.dataset.loadingOriginalHtml;
                }
                btn.style.minWidth = '';
                delete btn.dataset.loadingLocked;
                delete btn.dataset.loadingOriginalHtml;
                delete btn.dataset.loadingOriginalWidth;
            }
        };

        // Auto-wiring untuk form submit biasa (non-AJAX, tanpa alur
        // validasi async sendiri): kunci tombol submit-nya begitu event
        // "submit" benar-benar lolos (tidak dibatalkan oleh validasi JS
        // lain di halaman, mis. cek odometer / modal konfirmasi hapus).
        // Listener ini sengaja didaftarkan di document (bubble phase) agar
        // selalu berjalan SETELAH semua handler submit lain di halaman,
        // sehingga e.defaultPrevented sudah pasti final saat dicek di sini.
        document.addEventListener('submit', function(e) {
            var form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (form.hasAttribute('data-no-auto-loading')) return;
            if (e.defaultPrevented) return;

            var tombolSubmit = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            var tombolDiklik = e.submitter || tombolSubmit[0];

            tombolSubmit.forEach(function(b) {
                if (b === tombolDiklik) {
                    window.AppLoading.lock(b);
                } else {
                    b.disabled = true;
                    b.classList.add('disabled');
                }
            });
        }, false);
    </script>
    @stack('scripts')

    <!-- PWA Service Worker -->
    <script>
        if ("serviceWorker" in navigator) {
            window.addEventListener("load", () => {
                navigator.serviceWorker.register("/sw.js")
                    .then(reg => console.log("[SW] Registered:", reg.scope))
                    .catch(err => console.warn("[SW] Registration failed:", err));
            });
        }
    </script>

    @auth
        {{-- ===== Minta izin lokasi 1x di awal (setelah login pertama kali di
         device ini), supaya nanti pas check-in/check-out browser tidak lagi
         menampilkan prompt izin (sudah diingat browsernya). Transparan ke
         driver — dijelaskan dulu alasannya, bukan diam-diam. Hanya tampil
         sekali per device (ditandai lewat localStorage), tidak tiap login. ===== --}}
        <div class="modal fade" id="izinLokasiModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-door-open me-2 text-primary"></i>Selamat Datang</h5>
                    </div>
                    <div class="modal-body">
                        <p>Aplikasi ini di buat untuk melakukan <strong>Aktivitas Absensi Driver</strong> PT. Oremus Group.
                        </p>
                        <p class="text-muted mb-0">Jika mengalami kesulitan dalam penggunaan aplikasi atau menemukan error
                            / bug dapat menghubungi Tim Kesekretariatan (Agil) / IT Support (Afandi).</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary w-100" id="btnIzinkanLokasi">
                            <i class="fas fa-check me-1"></i> Mengerti
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            (function() {
                var KEY_IZIN_LOKASI = 'izin_lokasi_pernah_diminta_v1';

                if (!navigator.geolocation) return;
                if (localStorage.getItem(KEY_IZIN_LOKASI)) return;

                // Kalau browser mendukung Permissions API, cek dulu statusnya —
                // supaya tidak menampilkan modal ini kalau user sudah pernah
                // mengizinkan/menolak dari sesi lain (mis. localStorage-nya ke-
                // clear tapi browser-nya tetap ingat keputusan sebelumnya).
                function tampilkanModalIzinLokasi() {
                    var modalEl = document.getElementById('izinLokasiModal');
                    if (!modalEl || typeof bootstrap === 'undefined') return;
                    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                    modal.show();

                    document.getElementById('btnIzinkanLokasi').addEventListener('click', function() {
                        navigator.geolocation.getCurrentPosition(
                            function() {
                                localStorage.setItem(KEY_IZIN_LOKASI, '1');
                            },
                            function() {
                                localStorage.setItem(KEY_IZIN_LOKASI, '1');
                            }, {
                                enableHighAccuracy: true,
                                timeout: 15000
                            }
                        );
                        modal.hide();
                    }, {
                        once: true
                    });
                }

                if (navigator.permissions && navigator.permissions.query) {
                    navigator.permissions.query({
                        name: 'geolocation'
                    }).then(function(status) {
                        if (status.state === 'granted' || status.state === 'denied') {
                            // Sudah pernah diputuskan sebelumnya — tidak perlu modal lagi.
                            localStorage.setItem(KEY_IZIN_LOKASI, '1');
                            return;
                        }
                        tampilkanModalIzinLokasi();
                    }).catch(function() {
                        tampilkanModalIzinLokasi();
                    });
                } else {
                    tampilkanModalIzinLokasi();
                }
            })
            ();
        </script>
    @endauth
</body>

</html>
