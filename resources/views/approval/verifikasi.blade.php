<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verifikasi Tanda Tangan Elektronik</title>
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
        border-radius: 14px;
        box-shadow: 0 2px 14px rgba(0,0,0,.08);
        max-width: 420px;
        width: 100%;
        overflow: hidden;
    }
    .brand {
        display: flex; align-items: center; justify-content: center; gap: 8px;
        padding: 16px; border-bottom: 1px solid #e5e7eb;
    }
    .brand img { width: 24px; height: 24px; border-radius: 6px; }
    .brand span { font-size: 12px; font-weight: 700; color: #475569; letter-spacing: .03em; }

    .body-pad { padding: 24px; }

    .result-banner {
        display: flex; align-items: center; gap: 10px;
        border-radius: 10px; padding: 14px 16px; margin-bottom: 20px;
    }
    .result-banner.ok { background: #dcfce7; }
    .result-banner.fail { background: #fee2e2; }
    .result-banner i { font-size: 22px; }
    .result-banner.ok i { color: #15803d; }
    .result-banner.fail i { color: #b91c1c; }
    .result-banner .title { font-size: 14.5px; font-weight: 700; margin: 0; }
    .result-banner.ok .title { color: #15803d; }
    .result-banner.fail .title { color: #b91c1c; }
    .result-banner .sub { font-size: 12px; margin: 2px 0 0; }
    .result-banner.ok .sub { color: #166534; }
    .result-banner.fail .sub { color: #991b1b; }

    .statement {
        font-size: 13px; color: #334155; line-height: 1.55; margin-bottom: 20px;
    }
    .statement b { color: #0f172a; }

    .info-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    .info-table td { padding: 7px 0; font-size: 13px; vertical-align: top; }
    .info-table td.label { color: #64748b; width: 42%; }
    .info-table td.value { color: #0f172a; font-weight: 600; text-align: right; }
    .info-table tr + tr td { border-top: 1px solid #f1f5f9; }

    .qr-wrap { text-align: center; margin-bottom: 18px; }
    .qr-wrap img { width: 110px; height: 110px; border-radius: 8px; border: 1px solid #e5e7eb; padding: 4px; }
    .qr-caption { font-size: 11px; color: #94a3b8; margin-top: 6px; }

    .kode-box {
        background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;
        padding: 10px 12px; text-align: center; margin-bottom: 6px;
    }
    .kode-box .label { font-size: 10.5px; color: #94a3b8; text-transform: uppercase; letter-spacing: .04em; }
    .kode-box .kode { font-family: monospace; font-size: 13px; color: #334155; font-weight: 700; word-break: break-all; }

    .checked-at { text-align: center; font-size: 11px; color: #94a3b8; margin-top: 14px; }

    .fail-wrap { text-align: center; }
    .fail-wrap .icon { font-size: 46px; color: #ef4444; margin-bottom: 10px; }
    .fail-wrap h2 { margin: 0 0 6px; font-size: 16px; color: #0f172a; }
    .fail-wrap .sub { color: #6b7280; font-size: 13px; line-height: 1.5; }
    .fail-wrap .kode-inline { font-family: monospace; background: #f3f4f6; padding: 2px 6px; border-radius: 4px; }
</style>
</head>
<body>
    <div class="card">
        <div class="brand">
            <img src="{{ asset('images/logo-obm.webp') }}" alt="Logo">
            <span>OREMUS GROUP</span>
        </div>

        <div class="body-pad">
            @if($tahap)
                <div class="result-banner ok">
                    <i class="fas fa-circle-check"></i>
                    <div>
                        <p class="title">Tanda Tangan Elektronik Sah &amp; Valid</p>
                        <p class="sub">Dokumen ini telah disetujui dan terverifikasi oleh sistem</p>
                    </div>
                </div>

                <div class="statement">
                    Sistem menyatakan bahwa persetujuan pada tahap ini <b>resmi dan sah</b>, tercatat secara elektronik, serta tidak dapat diubah atau dipalsukan. Keaslian dapat diperiksa kembali kapan saja melalui kode verifikasi di bawah ini.
                </div>

                <table class="info-table">
                    <tr>
                        <td class="label">Nama Pengajuan</td>
                        <td class="value">{{ $tahap->pengajuan->nama_pengajuan ?: 'Pengajuan Approval' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Tahap Persetujuan</td>
                        <td class="value">Tahap {{ $tahap->urutan }} - {{ $tahap->label_jabatan }}</td>
                    </tr>
                    <tr>
                        <td class="label">Disetujui Oleh</td>
                        <td class="value">{{ $tahap->approver->nama_kry ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Tanggal &amp; Waktu Persetujuan</td>
                        <td class="value">{{ $tahap->waktu_aksi?->translatedFormat('d F Y, H:i') }} WIB</td>
                    </tr>
                </table>

                <div class="qr-wrap">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&ecc=H&margin=6&data={{ urlencode(route('approval.verifikasi', $tahap->kode_verifikasi)) }}" alt="QR Verifikasi">
                    <div class="qr-caption">Pindai untuk memverifikasi ulang keabsahan tanda tangan ini</div>
                </div>

                <div class="kode-box">
                    <div class="label">Kode Verifikasi</div>
                    <div class="kode">{{ $tahap->kode_verifikasi }}</div>
                </div>

                <div class="checked-at">Pengecekan dilakukan pada {{ now()->translatedFormat('d F Y, H:i') }} WIB</div>
            @else
                <div class="fail-wrap">
                    <div class="icon"><i class="fas fa-circle-xmark"></i></div>
                    <h2>Kode Tidak Ditemukan</h2>
                    <div class="sub">
                        Kode verifikasi <span class="kode-inline">{{ $kode }}</span> tidak valid, tidak terdaftar, atau belum disetujui di sistem. Dokumen dengan kode ini tidak dapat dinyatakan sah.
                    </div>
                    <div class="checked-at">Pengecekan dilakukan pada {{ now()->translatedFormat('d F Y, H:i') }} WIB</div>
                </div>
            @endif
        </div>
    </div>
</body>
</html>
