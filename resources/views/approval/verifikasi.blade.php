<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verifikasi TTE</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
    * { box-sizing: border-box; }
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #f3f4f6;
        margin: 0;
        padding: 30px 16px;
        display: flex;
        justify-content: center;
    }
    .card {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 2px 14px rgba(0,0,0,.08);
        max-width: 380px;
        width: 100%;
        padding: 28px 24px;
        text-align: center;
    }
    .brand { display: flex; align-items: center; justify-content: center; gap: 8px; margin-bottom: 18px; }
    .brand img { width: 26px; height: 26px; border-radius: 6px; }
    .brand span { font-size: 12px; font-weight: 700; color: #475569; letter-spacing: .03em; }

    .tahap-badge {
        display: inline-block; background: #1e293b; color: #fff; font-size: 11px; font-weight: 700;
        padding: 4px 14px; border-radius: 999px; margin-bottom: 14px;
    }
    .jabatan { font-size: 17px; font-weight: 700; color: #0f172a; margin-bottom: 2px; }
    .nama-approver { font-size: 13px; color: #64748b; margin-bottom: 14px; }

    .status-chip {
        display: inline-flex; align-items: center; gap: 6px;
        font-size: 13px; font-weight: 700; padding: 6px 16px; border-radius: 999px; margin-bottom: 18px;
    }
    .status-chip.ok { background: #dcfce7; color: #15803d; }
    .status-chip.fail { background: #fee2e2; color: #b91c1c; }

    .qr-wrap { margin: 0 auto 14px; width: 120px; height: 120px; position: relative; }
    .qr-wrap img { width: 100%; height: 100%; border-radius: 8px; }
    .qr-logo {
        position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
        width: 22px; height: 22px; background: #fff; border-radius: 5px;
        display: flex; align-items: center; justify-content: center; box-shadow: 0 0 0 3px #fff;
    }
    .qr-logo img { width: 14px; height: 14px; border-radius: 3px; }

    .nama-pengajuan {
        font-size: 13.5px; color: #334155; font-weight: 600; margin-bottom: 4px;
    }
    .waktu { color: #94a3b8; font-size: 12.5px; }

    .icon.fail-icon { font-size: 48px; color: #ef4444; margin-bottom: 10px; }
    h2 { margin: 0 0 4px; font-size: 17px; color: #0f172a; }
    .sub { color: #6b7280; font-size: 13px; }
    .kode { font-family: monospace; background: #f3f4f6; padding: 2px 6px; border-radius: 4px; }
</style>
</head>
<body>
    <div class="card">
        <div class="brand">
            <img src="{{ asset('images/logo-obm.webp') }}" alt="Logo">
            <span>OREMUS GROUP</span>
        </div>

        @if($tahap)
            <div class="tahap-badge">Tahap {{ $tahap->urutan }}</div>
            <div class="jabatan">{{ $tahap->label_jabatan }}</div>
            <div class="nama-approver">{{ $tahap->approver->nama_kry ?? '-' }}</div>

            <div class="status-chip ok"><i class="fas fa-circle-check"></i> Disetujui</div>

            <div class="qr-wrap">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&ecc=H&margin=6&data={{ urlencode(route('approval.verifikasi', $tahap->kode_verifikasi)) }}" alt="QR Verifikasi">
                <span class="qr-logo"><img src="{{ asset('images/logo-obm.webp') }}" alt="Logo"></span>
            </div>

            <div class="nama-pengajuan">{{ $tahap->pengajuan->nama_pengajuan ?: 'Pengajuan Approval' }}</div>
            <div class="waktu">Disetujui {{ $tahap->waktu_aksi?->format('d/m/Y H:i') }}</div>
        @else
            <div class="icon fail-icon"><i class="fas fa-circle-xmark"></i></div>
            <h2>Kode Tidak Ditemukan</h2>
            <div class="sub">Kode verifikasi <span class="kode">{{ $kode }}</span> tidak valid atau belum disetujui di sistem.</div>
        @endif
    </div>
</body>
</html>
