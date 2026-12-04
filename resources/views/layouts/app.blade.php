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
    <meta name="apple-mobile-web-app-title" content="AbsensiDriver">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192x192.png">
    <title>Dashboard - Absensi Driver</title>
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
            --light-blue: #eff6ff;
            --text-dark: #1f2937;
            --text-light: #6b7280;
            --border-color: #e5e7eb;
            --sidebar-width: 280px;
            --sidebar-collapsed-width: 60px;
            --navbar-height: 70px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            color: var(--text-dark);
        }

        /* Navbar Styles */
        .modern-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: calc(var(--navbar-height) + env(safe-area-inset-top, 0px));
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: env(safe-area-inset-top, 0px) 2rem 0;
        }

        .navbar-brand {
            color: white !important;
            font-size: 1.5rem;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .navbar-brand:hover {
            color: #e0e7ff !important;
        }

        .navbar-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 0.5rem;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sidebar-toggle:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .user-dropdown {
            position: relative;
        }

        .user-menu-btn {
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            transition: background-color 0.2s;
        }

        .user-menu-btn:hover {
            background-color: rgba(255, 255, 255, 0.2);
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
            top: calc(100% + 0.5rem);
            background: white;
            border-radius: 0.5rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            min-width: 200px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.2s;
            border: 1px solid var(--border-color);
            z-index: 1000;
        }

        .dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-item {
            display: block;
            padding: 0.75rem 1rem;
            color: var(--text-dark);
            text-decoration: none;
            border-bottom: 1px solid #f3f4f6;
            transition: background-color 0.2s;
        }

        .dropdown-item:last-child {
            border-bottom: none;
        }

        .dropdown-item:hover {
            background-color: var(--light-blue);
            color: var(--primary-blue);
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: calc(var(--navbar-height) + env(safe-area-inset-top, 0px));
            left: 0;
            width: var(--sidebar-width);
            height: calc(100vh - var(--navbar-height) - env(safe-area-inset-top, 0px));
            background: white;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            z-index: 900;
            overflow-y: auto;
            transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .sidebar-content {
            padding: 1.5rem 0;
            height: 100%;
            overflow-y: auto;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu-item {
            margin-bottom: 0.25rem;
            position: relative;
        }

        .sidebar-menu-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: var(--text-light);
            text-decoration: none;
            transition: all 0.2s;
            border-right: 3px solid transparent;
            cursor: pointer;
        }

        .sidebar-menu-link:hover,
        .sidebar-menu-link.active {
            background-color: var(--light-blue);
            color: var(--primary-blue);
            border-right-color: var(--primary-blue);
        }

        .sidebar-menu-link i {
            width: 20px;
            margin-right: 0.75rem;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .sidebar-menu-text {
            white-space: nowrap;
            overflow: hidden;
            opacity: 1;
            transition: opacity 0.2s ease;
            flex: 1;
        }

        /* Dropdown Menu Styles */
        .menu-dropdown-icon {
            margin-left: auto;
            font-size: 0.75rem;
            transition: transform 0.3s ease;
        }

        .sidebar-menu-item.has-dropdown>.sidebar-menu-link.open .menu-dropdown-icon {
            transform: rotate(180deg);
        }

        .sidebar-submenu {
            list-style: none;
            padding: 0;
            margin: 0;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background-color: #f8fafc;
        }

        .sidebar-submenu.open {
            max-height: 500px;
        }

        .sidebar-submenu-item {
            margin: 0;
        }

        .sidebar-submenu-link {
            display: flex;
            align-items: center;
            padding: 0.625rem 1.5rem 0.625rem 3.25rem;
            color: var(--text-light);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.9rem;
        }

        .sidebar-submenu-link:hover,
        .sidebar-submenu-link.active {
            background-color: var(--light-blue);
            color: var(--primary-blue);
        }

        .sidebar-submenu-link i {
            width: 16px;
            margin-right: 0.75rem;
            font-size: 0.875rem;
        }

        /* Main Content */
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
            border-radius: 0.75rem;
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
                padding: 0.75rem;
                justify-content: center;
                position: relative;
            }

            .sidebar.collapsed .sidebar-menu-link i {
                margin-right: 0;
                font-size: 1.25rem;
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
                left: calc(var(--sidebar-collapsed-width) + 15px);
                top: 50%;
                transform: translateY(-50%);
                background: rgba(17, 24, 39, 0.9);
                color: white;
                padding: 0.5rem 0.75rem;
                border-radius: 0.5rem;
                font-size: 0.875rem;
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
                border-right-color: rgba(17, 24, 39, 0.9);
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

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            .modern-navbar {
                padding: env(safe-area-inset-top, 0px) 1rem 0;
            }

            .navbar-brand {
                font-size: 1.25rem;
            }

            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.mobile-open {
                transform: translateX(0);
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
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
                background: rgba(0, 0, 0, 0.5);
                z-index: 850;
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s ease;
            }

            .sidebar-overlay.show {
                opacity: 1;
                visibility: visible;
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
                <i class="fas fa-car"></i>
                Absensi & Pekerjaan
            </a>
        </div>

        <div class="navbar-right">
            <div class="user-dropdown">
                <button class="user-menu-btn" onclick="toggleUserMenu()">
                    <i class="fas fa-user-circle"></i>
                    <span class="user-menu-text">
                        <span class="user-menu-name">{{ auth()->user()->nama_kry }}</span>
                        <span class="user-menu-role">{{ auth()->user()->roleData->nama_role ?? auth()->user()->role }}</span>
                    </span>
                    <i class="fas fa-chevron-down" style="font-size: 0.75rem;"></i>
                </button>

                <div class="dropdown-menu" id="userDropdown">
                    <a class="dropdown-item" href="#"
                        onclick="event.preventDefault(); handleLogout();">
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
                        var finish = function () {
                            document.getElementById('logout-form').submit();
                        };

                        if ('caches' in window) {
                            caches.keys()
                                .then(function (keys) {
                                    return Promise.all(keys.map(function (key) {
                                        return caches.delete(key);
                                    }));
                                })
                                .catch(function () {})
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

                    <!-- Absensi Driver (halaman tunggal, absensi + pekerjaan sudah digabung) -->
                    @if (auth()->user()->isSuperAdmin() ||
                            auth()->user()->hasAccess('absensi-driver') ||
                            auth()->user()->hasAccess('pekerjaan-driver'))
                        <li class="sidebar-menu-item" data-tooltip="Absensi Driver">
                            <a href="{{ route('absensi.index') }}"
                                class="sidebar-menu-link {{ request()->is('absensi-driver*') || request()->is('pekerjaan-driver*') ? 'open' : '' }}">
                                <i class="fas fa-clipboard-list"></i>
                                <span class="sidebar-menu-text">Absensi & Pekerjaan</span>
                            </a>
                        </li>
                    @endif
                @endauth

                    <!-- Laporan Dropdown -->
                    @auth
                    @if (auth()->user()->isSuperAdmin() ||
                            auth()->user()->hasAccess('absensi-report') ||
                            auth()->user()->hasAccess('presensi-bulanan') ||
                            auth()->user()->hasAccess('upah-lembur'))
                        <li class="sidebar-menu-item has-dropdown" data-tooltip="Laporan">
                            <a class="sidebar-menu-link {{ request()->is('absensi-report*') || request()->is('absensi/report-bulanan*') || request()->is('absensi/presensi-bulanan*') ? 'open' : '' }}"
                                onclick="toggleSubmenu(this)">
                                <i class="fas fa-chart-bar"></i>
                                <span class="sidebar-menu-text">Laporan</span>
                                <i class="fas fa-chevron-down menu-dropdown-icon"></i>
                            </a>
                            <ul class="sidebar-submenu {{ request()->is('absensi-report*') || request()->is('absensi/report-bulanan*') || request()->is('absensi/presensi-bulanan*') ? 'open' : '' }}">
                                @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('absensi-report'))
                                <li class="sidebar-submenu-item">
                                    <a href="{{ route('absensi.report') }}"
                                        class="sidebar-submenu-link {{ request()->is('absensi-report*') ? 'active' : '' }}">
                                        <i class="fas fa-calendar-check"></i>
                                        <span>Rekap Absensi</span>
                                    </a>
                                </li>
                                @endif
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
                            </ul>
                        </li>
                    @endif
                    @endauth

                    <!-- Pengajuan Approval -->
                    @auth
                    @if (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('approval'))
                    <li class="sidebar-menu-item" data-tooltip="Pengajuan Approval">
                        <a href="{{ route('approval.index') }}"
                            class="sidebar-menu-link {{ request()->is('approval*') ? 'active' : '' }}">
                            <i class="fas fa-file-signature"></i>
                            <span class="sidebar-menu-text">Pengajuan Approval</span>
                        </a>
                    </li>
                    @endif
                    @endauth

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
</body>

</html>
