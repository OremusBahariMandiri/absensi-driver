<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lihat Laporan Approval</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
    * { box-sizing: border-box; }
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        margin: 0;
        min-height: 100vh;
        display: flex; align-items: center; justify-content: center;
        padding: 24px 16px;
        background: radial-gradient(circle at 15% 20%, #1e40af 0%, transparent 45%),
                    radial-gradient(circle at 85% 80%, #1d4ed8 0%, transparent 45%),
                    linear-gradient(145deg, #0f172a 0%, #1e293b 55%, #1e3a8a 100%);
        background-attachment: fixed;
    }

    .wrap { width: 100%; max-width: 420px; }

    .brand { text-align: center; margin-bottom: 22px; }
    .brand img { width: 56px; height: 56px; border-radius: 14px; box-shadow: 0 6px 18px rgba(0,0,0,.35); background: #fff; padding: 6px; }
    .brand .co { color: #e2e8f0; font-weight: 700; font-size: 1rem; margin-top: 10px; letter-spacing: .03em; }
    .brand .sub { color: #93c5fd; font-size: .78rem; margin-top: 2px; }

    .card {
        background: #fff;
        border-radius: 22px;
        box-shadow: 0 20px 50px rgba(2,6,23,.45), 0 2px 8px rgba(2,6,23,.15);
        padding: 36px 30px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .card::before {
        content: '';
        position: absolute; top: 0; left: 0; right: 0; height: 6px;
        background: linear-gradient(90deg, #3b82f6, #1d4ed8, #0891b2);
    }

    .icon-badge {
        width: 64px; height: 64px; border-radius: 50%; margin: 0 auto 16px;
        background: linear-gradient(135deg, #eff6ff, #dbeafe);
        display: flex; align-items: center; justify-content: center;
        box-shadow: inset 0 0 0 1px #bfdbfe;
    }
    .icon-badge i { font-size: 26px; color: #2563eb; }

    h2 { margin: 0 0 6px; font-size: 1.15rem; color: #0f172a; font-weight: 800; }
    .driver-pill {
        display: inline-flex; align-items: center; gap: 6px;
        background: #f1f5f9; color: #334155; font-weight: 700; font-size: .85rem;
        padding: 5px 14px; border-radius: 999px; margin: 6px 0 20px;
    }
    .sub { color: #64748b; font-size: .82rem; margin-bottom: 22px; line-height: 1.5; }

    label { display: block; text-align: left; font-size: .78rem; font-weight: 700; color: #334155; margin-bottom: 8px; letter-spacing: .04em; text-transform: uppercase; }
    .code-input-wrap { position: relative; }
    input[type="text"] {
        width: 100%; box-sizing: border-box; padding: 14px 16px; border-radius: 12px;
        border: 2px solid #e2e8f0; font-size: 22px; letter-spacing: 8px; text-align: center;
        font-weight: 800; color: #0f172a; background: #f8fafc;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    input[type="text"]:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 4px rgba(37,99,235,.12); background: #fff; }
    input[type="text"]::placeholder { letter-spacing: 4px; font-weight: 600; color: #cbd5e1; }

    .btn {
        width: 100%; margin-top: 18px; padding: 14px; border: none; border-radius: 12px;
        background: linear-gradient(135deg, #3b82f6, #1d4ed8); color: #fff; font-weight: 700; font-size: .95rem;
        cursor: pointer; box-shadow: 0 10px 24px rgba(37,99,235,.35);
        display: flex; align-items: center; justify-content: center; gap: 8px;
        transition: transform .1s ease, box-shadow .15s ease;
    }
    .btn:hover { transform: translateY(-1px); box-shadow: 0 12px 28px rgba(37,99,235,.42); }

    .err {
        background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 12px;
        padding: 11px 14px; font-size: .82rem; margin-bottom: 18px; text-align: left;
        display: flex; align-items: flex-start; gap: 8px;
    }
    .err i { margin-top: 2px; }

    .foot-note { text-align: center; color: #94a3b8; font-size: .72rem; margin-top: 22px; }
    .foot-note i { color: #475569; }
</style>
</head>
<body>
    <div class="wrap">
        <div class="brand">
            <img src="{{ asset('images/logo-obm.webp') }}" alt="Logo">
            <div class="co">OREMUS GROUP</div>
            <div class="sub">Sistem Approval Presensi &amp; Upah Driver</div>
        </div>

        <div class="card">
            <div class="icon-badge"><i class="fas fa-file-shield"></i></div>
            <h2>Laporan Approval Presensi</h2>
            <div class="driver-pill">
                <i class="fas fa-user"></i>
                {{ $pengajuan->nama_pengajuan ?: ($pengajuan->driver->nama_kry ?? '-') }}
            </div>
            <div class="sub">
                Laporan ini sudah disetujui lengkap melalui alur approval digital.
                Masukkan kode akses yang diberikan untuk membukanya.
            </div>

            @if($errors->any())
            <div class="err">
                <i class="fas fa-circle-exclamation"></i>
                <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            </div>
            @endif

            <form action="{{ route('approval.share.verify', $token) }}" method="POST">
                @csrf
                <label for="kode_akses">Kode Akses</label>
                <div class="code-input-wrap">
                    <input type="text" name="kode_akses" id="kode_akses" maxlength="10" autofocus required
                        inputmode="numeric" placeholder="••••••" value="{{ old('kode_akses') }}">
                </div>
                <button type="submit" class="btn"><i class="fas fa-lock-open"></i> Buka Laporan</button>
            </form>
        </div>

        <div class="foot-note"><i class="fas fa-shield-halved"></i> Akses ini bersifat rahasia &mdash; jangan sebarkan kode ke pihak yang tidak berkepentingan.</div>
    </div>
</body>
</html>
