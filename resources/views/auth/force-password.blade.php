<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Ganti Password - AbsensiDriver</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1e88e5;
            --primary-dark: #1565c0;
            --background-color: #f0f5ff;
            --card-color: #ffffff;
            --text-primary: #333333;
            --text-secondary: #757575;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body {
            background: var(--background-color);
            background-image: linear-gradient(135deg, #e3f2fd, #bbdefb);
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            padding: 20px;
        }
        .container { width: 100%; max-width: 460px; margin: 0 auto; }
        .card { background: var(--card-color); border-radius: 12px; overflow: hidden; box-shadow: var(--shadow); }
        .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            padding: 30px; text-align: center; color: white;
        }
        .logo {
            width: 70px; height: 70px; background-color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; margin: 0 auto 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.1);
        }
        .logo i { font-size: 32px; color: var(--primary-color); }
        .card-header h2 { font-size: 22px; margin-bottom: 4px; font-weight: 600; }
        .card-header p { font-size: 13px; opacity: .9; }
        .card-body { padding: 28px 30px; }
        .notice {
            background: #fff8e1; border: 1px solid #ffe082; color: #92400e;
            border-radius: 8px; padding: 12px 14px; font-size: 13px; margin-bottom: 20px;
            display: flex; gap: 8px; align-items: flex-start;
        }
        .notice i { margin-top: 1px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 500; color: var(--text-primary); font-size: 13.5px; }
        .form-control {
            width: 100%; padding: 11px 14px; border: 1px solid #e1e5eb; border-radius: 8px;
            font-size: 14px; background-color: #f9fafc; transition: all .2s ease;
        }
        .form-control:focus {
            outline: none; border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(30,136,229,.2); background-color: #fff;
        }
        .invalid-feedback { display: block; color: #e53935; font-size: 12px; margin-top: 5px; }
        .btn-primary {
            width: 100%; padding: 12px 20px; border: none; border-radius: 8px;
            font-size: 15px; font-weight: 600; cursor: pointer; background-color: var(--primary-color);
            color: #fff; transition: all .2s ease;
        }
        .btn-primary:hover { background-color: var(--primary-dark); transform: translateY(-1px); }
        .hint { font-size: 12px; color: var(--text-secondary); margin-top: -10px; margin-bottom: 18px; }
        .logout-link { display: block; text-align: center; margin-top: 16px; font-size: 13px; color: var(--text-secondary); text-decoration: none; }
        .logout-link:hover { color: var(--primary-color); text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <div class="logo"><i class="fas fa-key"></i></div>
                <h2>Ganti Password</h2>
                <p>Wajib diisi sebelum melanjutkan</p>
            </div>
            <div class="card-body">
                <div class="notice">
                    <i class="fas fa-circle-info"></i>
                    <span>Akun Anda baru dibuat/di-reset oleh Administrator. Demi keamanan, silakan buat password baru terlebih dahulu sebelum bisa mengakses menu lainnya.</span>
                </div>

                <form method="POST" action="{{ route('password.force.update') }}">
                    @csrf

                    <div class="form-group">
                        <label for="current_password">Password Saat Ini</label>
                        <input id="current_password" type="password"
                               class="form-control @error('current_password') is-invalid @enderror"
                               name="current_password" required autocomplete="current-password"
                               placeholder="Password yang diberikan Administrator">
                        @error('current_password')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password_kry">Password Baru</label>
                        <input id="password_kry" type="password"
                               class="form-control @error('password_kry') is-invalid @enderror"
                               name="password_kry" required autocomplete="new-password"
                               placeholder="Minimal 8 karakter">
                        @error('password_kry')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password_kry_confirmation">Konfirmasi Password Baru</label>
                        <input id="password_kry_confirmation" type="password" class="form-control"
                               name="password_kry_confirmation" required autocomplete="new-password"
                               placeholder="Ulangi password baru">
                    </div>

                    <button type="submit" class="btn-primary">
                        <i class="fas fa-check me-1"></i> Simpan &amp; Lanjutkan
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="logout-link" style="background:none;border:none;width:100%;cursor:pointer;">
                        Keluar dari akun ini
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
