<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verifikasi TTE</title>
<style>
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
        box-shadow: 0 2px 10px rgba(0,0,0,.08);
        max-width: 420px;
        width: 100%;
        padding: 28px 24px;
        text-align: center;
    }
    .icon { font-size: 54px; margin-bottom: 10px; }
    .icon.ok { color: #10b981; }
    .icon.fail { color: #ef4444; }
    h2 { margin: 0 0 4px; font-size: 18px; }
    .sub { color: #6b7280; font-size: 13px; margin-bottom: 18px; }
    dl { text-align: left; font-size: 13px; margin: 0; }
    dl .row { display: flex; justify-content: space-between; padding: 7px 0; border-bottom: 1px dashed #e5e7eb; }
    dl .row span:first-child { color: #6b7280; }
    dl .row span:last-child { font-weight: 600; text-align: right; }
    .kode { font-family: monospace; background: #f3f4f6; padding: 2px 6px; border-radius: 4px; }
</style>
</head>
<body>
    <div class="card">
        @if($tahap)
            <div class="icon ok">&#9989;</div>
            <h2>Terverifikasi Sistem</h2>
            <div class="sub">Tanda tangan elektronik ini valid dan tercatat di sistem.</div>
            <dl>
                <div class="row"><span>Driver</span><span>{{ $tahap->pengajuan->driver->nama_kry ?? '-' }}</span></div>
                <div class="row"><span>Periode</span>
                    <span>{{ \Carbon\Carbon::parse($tahap->pengajuan->periode_awal)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($tahap->pengajuan->periode_akhir)->format('d/m/Y') }}</span>
                </div>
                <div class="row"><span>Tahap</span><span>{{ $tahap->urutan }}. {{ $tahap->label_jabatan }}</span></div>
                <div class="row"><span>Disetujui oleh</span><span>{{ $tahap->approver->nama_kry ?? '-' }}</span></div>
                <div class="row"><span>Waktu Persetujuan</span><span>{{ $tahap->waktu_aksi?->format('d/m/Y H:i') }} WIB</span></div>
                <div class="row"><span>Kode TTE</span><span class="kode">{{ $tahap->kode_verifikasi }}</span></div>
            </dl>
        @else
            <div class="icon fail">&#10060;</div>
            <h2>Kode Tidak Ditemukan</h2>
            <div class="sub">Kode verifikasi <span class="kode">{{ $kode }}</span> tidak valid atau belum disetujui di sistem.</div>
        @endif
    </div>
</body>
</html>
