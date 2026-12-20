<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <!-- PWA -->
    <meta name="theme-color" content="#2563eb">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="OREVA">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192x192.png">
    <title>Login - OREVA</title>
    <link href="https://fonts.bunny.net/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-blue: #2563eb;
            --primary-blue-dark: #1d4ed8;
            --light-blue: #eff6ff;
            --text-dark: #1f2937;
            --text-light: #6b7280;
            --border-color: #e5e7eb;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            min-height: 100dvh;
            background: #eaf2ff;
            background-image:
                radial-gradient(circle at 10% 10%, #dbeafe 0%, transparent 45%),
                radial-gradient(circle at 90% 85%, #e0e7ff 0%, transparent 45%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            color: var(--text-dark);
        }

        /* ===== Tombol refresh (PWA tidak punya tombol refresh browser) ===== */
        .page-refresh-btn {
            position: fixed;
            top: calc(16px + env(safe-area-inset-top, 0px));
            right: 16px;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #ffffff;
            border: 1px solid #d6e4ff;
            color: var(--primary-blue-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            cursor: pointer;
            box-shadow: 0 6px 16px -4px rgba(37, 99, 235, .18);
            transition: all .2s ease;
            z-index: 10;
        }

        .page-refresh-btn:hover { background: var(--light-blue); transform: translateY(-1px); }

        .page-refresh-btn.is-refreshing i { animation: loginRefreshSpin .7s linear infinite; }

        @keyframes loginRefreshSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .login-wrap {
            width: 100%;
            max-width: 400px;
        }

        /* ===== Kartu login (header brand ikut "dibungkus" di dalam kartu) ===== */
        .login-card {
            background: #ffffff;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 45px -15px rgba(17, 24, 39, .18), 0 2px 10px rgba(17,24,39,.05);
            border: 1px solid #eef2ff;
            animation: fadeInUp .5s ease forwards;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ---- Header brand, menyatu di dalam kartu ---- */
        .login-card-header {
            background: linear-gradient(135deg, var(--light-blue), #e0e7ff 70%);
            padding: 2rem 1.75rem 1.6rem;
            text-align: center;
            border-bottom: 1px solid #e5edff;
        }

        .login-brand-logo {
            width: 64px;
            height: 64px;
            border-radius: 18px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 9px;
            box-shadow: 0 10px 22px -8px rgba(37, 99, 235, .35);
            margin: 0 auto .85rem;
        }

        .login-brand-logo img { width: 100%; height: 100%; object-fit: contain; }

        .login-brand-title {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--primary-blue-dark);
            letter-spacing: .03em;
        }

        .login-brand-sub {
            font-size: .78rem;
            color: var(--text-light);
            margin-top: .2rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        /* ---- Body form ---- */
        .login-card-body {
            padding: 1.75rem 1.75rem 2rem;
        }

        .login-card-body h1 {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: .15rem;
        }

        .login-card-body .sub {
            font-size: .83rem;
            color: var(--text-light);
            margin-bottom: 1.5rem;
        }

        .field-group { margin-bottom: 1.1rem; }

        .field-label {
            display: block;
            font-size: .8rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: .4rem;
        }

        .field-input-wrap { position: relative; }

        .field-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: .9rem;
            pointer-events: none;
        }

        .field-input {
            width: 100%;
            padding: .8rem 1rem .8rem 2.6rem;
            border: 1.5px solid var(--border-color);
            border-radius: 13px;
            font-size: .92rem;
            background: #f9fafb;
            transition: all .2s ease;
            color: var(--text-dark);
        }

        .field-input:focus {
            outline: none;
            border-color: var(--primary-blue);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, .12);
        }

        .field-input.is-invalid { border-color: #ef4444; }

        .field-toggle-pw {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-light);
            cursor: pointer;
            font-size: .9rem;
            padding: 4px 6px;
        }

        .invalid-feedback {
            display: block;
            color: #dc2626;
            font-size: .76rem;
            margin-top: .35rem;
        }

        .btn-login {
            width: 100%;
            padding: .85rem 1rem;
            border: none;
            border-radius: 13px;
            font-size: .95rem;
            font-weight: 700;
            color: #fff;
            cursor: pointer;
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-blue-dark));
            box-shadow: 0 10px 20px -8px rgba(37, 99, 235, .55);
            transition: all .2s ease;
            margin-top: .4rem;
            position: relative;
            overflow: hidden;
        }

        .btn-login:hover { transform: translateY(-1px); box-shadow: 0 14px 24px -8px rgba(37, 99, 235, .6); }
        .btn-login:active { transform: translateY(0); }

        .btn-login::after {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(255,255,255,.18);
            transform: translateX(-100%);
            transition: transform .6s ease;
        }
        .btn-login:hover::after { transform: translateX(100%); }

        .btn-sso {
            display: block;
            margin-top: .85rem;
            padding: .8rem 1rem;
            border: 1.5px solid #d6e4ff;
            border-radius: 13px;
            font-size: .9rem;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            color: var(--primary-blue-dark);
            transition: background .2s ease;
        }

        .btn-sso:hover { background: var(--light-blue); }

        .login-footer-note {
            text-align: center;
            font-size: .74rem;
            color: var(--text-light);
            margin-top: 1.5rem;
        }

        @media (max-width: 380px) {
            .login-card-header { padding: 1.6rem 1.25rem 1.25rem; }
            .login-card-body { padding: 1.5rem 1.25rem 1.75rem; }
        }
    </style>
</head>
<body>
    <button type="button" class="page-refresh-btn" id="pageRefreshBtn" onclick="refreshApp()" title="Muat ulang halaman">
        <i class="fas fa-rotate-right"></i>
    </button>

    <div class="login-wrap">
        <div class="login-card">
            <div class="login-card-header">
                <div class="login-brand-logo">
                    <img src="{{ asset('images/oreva-logo.png') }}" alt="OREVA">
                </div>
                <div class="login-brand-title">OREVA</div>
                <div class="login-brand-sub">Oremus Vehicle Attendance</div>
            </div>

            <div class="login-card-body">
                <h1>Selamat Datang 👋</h1>
                <p class="sub">Masuk dengan NRK untuk melanjutkan</p>

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="field-group">
                        <label class="field-label" for="nrk_kry">NRK Karyawan</label>
                        <div class="field-input-wrap">
                            <i class="fas fa-id-badge field-icon"></i>
                            <input id="nrk_kry" type="text"
                                   class="field-input @error('nrk_kry') is-invalid @enderror"
                                   name="nrk_kry" value="{{ old('nrk_kry') }}" required
                                   autocomplete="username" autofocus
                                   placeholder="Masukkan NRK Anda">
                        </div>
                        @error('nrk_kry')
                            <span class="invalid-feedback" role="alert">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field-group">
                        <label class="field-label" for="password">Password</label>
                        <div class="field-input-wrap">
                            <i class="fas fa-lock field-icon"></i>
                            <input id="password" type="password"
                                   class="field-input @error('password') is-invalid @enderror"
                                   name="password" required autocomplete="current-password"
                                   placeholder="Masukkan password"
                                   style="padding-right: 2.6rem;">
                            <button type="button" class="field-toggle-pw" id="togglePasswordBtn" tabindex="-1">
                                <i class="fas fa-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                        @error('password')
                            <span class="invalid-feedback" role="alert">{{ $message }}</span>
                        @enderror
                    </div>

                    <button type="submit" class="btn-login">
                        <i class="fas fa-arrow-right-to-bracket me-1"></i> Masuk
                    </button>
                </form>

                @if ($ssoUrl = \App\Services\SsoService::portalLoginUrl())
                    <a href="{{ $ssoUrl }}" class="btn-sso">
                        <i class="fas fa-building-user"></i> Masuk lewat Portal SSO
                    </a>
                @endif
            </div>
        </div>

        <p class="login-footer-note">
            &copy; 2026 OREMUS Group &middot; Lupa Password? Hubungi Tim IT Support.<br>
            Suport By IT, HRD, Secretariat Departement.
        </p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('nrk_kry')?.focus();

            var toggleBtn = document.getElementById('togglePasswordBtn');
            var pwInput = document.getElementById('password');
            var toggleIcon = document.getElementById('togglePasswordIcon');

            toggleBtn?.addEventListener('click', function () {
                var isHidden = pwInput.type === 'password';
                pwInput.type = isHidden ? 'text' : 'password';
                toggleIcon.classList.toggle('fa-eye', !isHidden);
                toggleIcon.classList.toggle('fa-eye-slash', isHidden);
            });
        });

        // Tombol refresh manual — dibutuhkan khusus untuk mode PWA (saat
        // dibuka sebagai aplikasi terpasang di HP biasanya tidak ada tombol/
        // gesture refresh browser sama sekali). Cache service worker ikut
        // dibersihkan dulu supaya versi terbaru halaman yang dimuat ulang.
        function refreshApp() {
            var btn = document.getElementById('pageRefreshBtn');
            btn?.classList.add('is-refreshing');

            var reloadNow = function () { window.location.reload(); };

            if ('caches' in window) {
                caches.keys()
                    .then(function (keys) { return Promise.all(keys.map(function (key) { return caches.delete(key); })); })
                    .catch(function () {})
                    .finally(reloadNow);
            } else {
                reloadNow();
            }
        }
    </script>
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
