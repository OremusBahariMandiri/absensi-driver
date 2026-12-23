<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan Approval - {{ $pengajuan->nama_pengajuan ?: ($pengajuan->driver->nama_kry ?? '-') }}</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
{{-- Bootstrap dipakai di sini HANYA untuk modal "Detail Presensi" (lihat
     partial absensi-driver.partials.modal-detail-presensi) — halaman ini
     sendiri (share publik) sebelumnya berdiri sendiri tanpa Bootstrap. --}}
<style>
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #111827;
        background: radial-gradient(circle at 10% 10%, #1e40af 0%, transparent 40%),
                    radial-gradient(circle at 90% 90%, #0891b2 0%, transparent 40%),
                    linear-gradient(145deg, #0f172a 0%, #1e293b 60%, #1e3a8a 100%);
        min-height: 100vh;
        padding: 26px 16px 50px;
    }

    /* ---- Outer screen chrome (hidden when printing) ---- */
    .screen-wrap { max-width: 1250px; margin: 0 auto; }
    .screen-header {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
        margin-bottom: 18px;
    }
    .screen-brand { display: flex; align-items: center; gap: 12px; }
    .screen-brand img { width: 44px; height: 44px; border-radius: 12px; background: #fff; padding: 5px; box-shadow: 0 4px 12px rgba(0,0,0,.3); }
    .screen-brand .co { color: #fff; font-weight: 800; font-size: .95rem; }
    .screen-brand .sub { color: #93c5fd; font-size: .75rem; }
    .verified-badge {
        display: inline-flex; align-items: center; gap: 6px;
        background: linear-gradient(135deg, #10b981, #059669); color: #fff; font-weight: 700; font-size: .78rem;
        padding: 7px 16px; border-radius: 999px; box-shadow: 0 6px 16px rgba(5,150,105,.35);
    }
    .btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: .6rem 1.2rem; font-size: .85rem; font-weight: 700;
        border-radius: 10px; border: none; background: linear-gradient(135deg, #3b82f6, #1d4ed8); color: #fff;
        cursor: pointer; text-decoration: none; box-shadow: 0 8px 18px rgba(37,99,235,.35);
    }

    .doc-card {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 25px 60px rgba(2,6,23,.4);
        padding: 22px 26px;
    }

    /* ---- Kop (kartu) ---- */
    .kop-card {
        display: flex; gap: 0; border: 1px solid #dbeafe; border-radius: 12px; overflow: hidden;
        margin-bottom: 14px; box-shadow: 0 2px 8px rgba(30,64,175,.06);
    }
    .kop-card-title {
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px;
        background: linear-gradient(135deg, #1a56db, #1e3a8a); color: #fff; text-align: center;
        padding: 14px 16px; min-width: 110px; font-weight: 800; font-size: 11px; text-transform: uppercase; letter-spacing: .03em;
    }
    .kop-card-title i { font-size: 18px; opacity: .9; }
    .kop-card-info {
        flex: 1; display: flex; flex-wrap: wrap; gap: 10px 22px; padding: 12px 18px; background: #f8fafc; align-items: center;
    }
    .kop-card-item { display: flex; flex-direction: column; gap: 2px; }
    .kop-card-item-wide { flex: 1; min-width: 200px; }
    .kop-card-lbl { font-size: 9px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; display: flex; align-items: center; gap: 5px; }
    .kop-card-val { font-size: 12.5px; font-weight: 700; color: #0f172a; }

    /* ---- Ringkasan statistik ---- */
    .stat-row { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .stat-chip {
        flex: 1; min-width: 115px; border-radius: 10px; padding: 8px 10px 7px;
        border: 1px solid #e5e7eb; position: relative; overflow: hidden;
    }
    .stat-chip::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; }
    .stat-chip.c-blue::before   { background: #2563eb; } .stat-chip.c-blue   { background: #eff6ff; }
    .stat-chip.c-amber::before  { background: #d97706; } .stat-chip.c-amber  { background: #fffbeb; }
    .stat-chip.c-emerald::before{ background: #059669; } .stat-chip.c-emerald{ background: #ecfdf5; }
    .stat-chip.c-violet::before { background: #7c3aed; } .stat-chip.c-violet { background: #f5f3ff; }
    .stat-chip.c-rose::before   { background: #e11d48; } .stat-chip.c-rose   { background: #fff1f2; }
    .stat-chip.c-slate::before  { background: #475569; } .stat-chip.c-slate  { background: #f8fafc; }
    .stat-chip .lbl { font-size: 8.3px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; }
    .stat-chip .val { font-size: 14px; font-weight: 800; color: #0f172a; margin-top: 2px; }

    /* ---- Presensi table ---- */
    .tbl-presensi { width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 12px; min-width: 980px; }
    .tbl-presensi thead tr th {
        background: linear-gradient(135deg, #1a56db, #1648c0); color: #fff; padding: 7px 6px; text-align: center; vertical-align: middle;
        font-weight: 700; border: 1px solid #1648c0; white-space: nowrap;
    }
    .tbl-presensi thead tr.sub-head th { background: #2563eb; font-size: 11px; font-weight: 600; padding: 5px 6px; }
    .tbl-presensi tbody td { padding: 5px 6px; border: 1px solid #e5e7eb; vertical-align: middle; text-align: center; }
    .tbl-presensi tbody td.text-left-cell { text-align: left; }
    .row-libur { background: #fff7ed; color: #92400e; }
    .row-libur td { color: #92400e; }
    .row-kosong td { color: #9ca3af; }
    .row-lembur-libur { background: #fefce8; }
    .row-libur-nasional { background: #dcfce7; }
    .row-libur-nasional td { color: #15803d; }
    .col-efektif { background: rgba(16,185,129,.05); }
    .col-lembur  { background: rgba(245,158,11,.05); }
    .tbl-presensi tfoot td { padding: 7px 6px; font-weight: 700; border: 1px solid #d1d5db; background: #f1f5f9; text-align: center; }
    .tbl-presensi tfoot td.text-left-cell { text-align: left; }

    /* ---- Perhitungan Lembur & Jalan Dinas ---- */
    .row-boxes { display: flex; gap: 12px; margin-bottom: 14px; }
    .row-boxes > div { flex: 1; min-width: 0; }
    .lembur-box { border: 1px solid #e2e8f0; border-radius: 10px; padding: 9px 11px; height: 100%; background: #fbfcfe; }
    .lembur-box-title {
        font-weight: 800; text-align: center; margin-bottom: 7px; font-size: 10.5px; color: #1e3a8a;
        text-transform: uppercase; letter-spacing: .03em;
    }
    .lembur-cols { display: flex; gap: 14px; }
    .lembur-col { flex: 1; min-width: 0; }
    .lembur-col-divider { border-left: 1px dashed #9ca3af; padding-left: 14px; }
    .lembur-col-title { font-weight: 700; font-size: 9px; margin-bottom: 3px; color: #475569; }
    .lembur-row {
        font-size: 8.6px; display: flex; justify-content: space-between; gap: 4px;
        padding: 2.5px 0; border-bottom: 1px dashed #d1d5db;
    }
    .lembur-row .lembur-label { font-weight: 600; flex: 1.2; }
    .lembur-row .lembur-calc { flex: 1.3; text-align: center; color: #4b5563; }
    .lembur-row .lembur-amount { flex: 1; text-align: right; font-weight: 700; }
    .lembur-total { border-top: 2px solid #111827; border-bottom: none; margin-top: 2px; padding-top: 3px; font-size: 9px; }
    .lembur-grand-total {
        text-align: right; font-weight: 800; font-size: 9.5px; margin-top: 8px; padding-top: 6px; border-top: 2px solid #111827;
        color: #0f172a;
    }

    /* ---- Tahap TTE ---- */
    .sign-section-title {
        font-size: 10px; font-weight: 800; color: #1e293b; text-transform: uppercase; letter-spacing: .04em;
        margin: 4px 0 8px; display: flex; align-items: center; gap: 6px;
    }
    .sign-section { display: flex; justify-content: space-between; gap: 14px; }
    .sign-box {
        flex: 1; text-align: center; font-size: 9.3px; border-radius: 10px; padding: 10px 8px;
        border: 1px solid #e5e7eb; position: relative; overflow: hidden;
    }
    .sign-box.is-ok { background: #f0fdf4; border-color: #bbf7d0; }
    .sign-box::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: #cbd5e1; }
    .sign-box.is-ok::before { background: linear-gradient(90deg, #10b981, #059669); }
    .sign-role-title { font-weight: 800; margin-bottom: 2px; color: #0f172a; }
    .sign-person { color: #475569; margin-bottom: 4px; }
    .sign-verified { color: #047857; font-weight: 800; font-size: 8.8px; margin-top: 3px; }
    .sign-time { color: #6b7280; font-size: 8.2px; }
    .qr-wrap { position: relative; width: 68px; height: 68px; margin: 4px auto; }
    .qr-wrap img:first-child { width: 68px; height: 68px; display: block; }
    .qr-logo {
        position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
        width: 11px; height: 11px; background: #fff; border-radius: 3px;
        display: flex; align-items: center; justify-content: center;
    }
    .qr-logo img { width: 8px !important; height: 8px !important; max-width: 8px; max-height: 8px; object-fit: contain; }

    .doc-footer {
        margin-top: 14px; padding-top: 10px; border-top: 1px dashed #e2e8f0;
        display: flex; justify-content: space-between; align-items: center;
        font-size: 8.3px; color: #94a3b8;
    }

    .table-scroll { overflow-x: auto; margin-bottom: 12px; -webkit-overflow-scrolling: touch; }
    .table-scroll .tbl-presensi { margin-bottom: 0; }
    .table-scroll::-webkit-scrollbar { height: 8px; }
    .table-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }

    @media (max-width: 640px) {
        .row-boxes { flex-direction: column; }
        .kop-card { flex-direction: column; }
        .kop-card-title { flex-direction: row; min-width: 0; }
    }

    @media print {
        .no-print { display: none !important; }
        body { padding: 0; background: #fff !important; }
        .doc-card { box-shadow: none; border-radius: 0; padding: 0; }
        @page { size: A4 landscape; margin: 10mm; }
    }

    /* ===== Modal Detail Presensi — meniru style halaman Absensi/Laporan
       Pekerjaan (ad-*), disalin dari report-bulanan.blade.php supaya modal
       "Detail Presensi" tampil konsisten di halaman share publik ini juga. ===== */
    .ad-section { background: #fff; border-radius: 14px; border: 1px solid #e5e7eb;
                  padding: .9rem 1rem; }
    .ad-section + .ad-section { margin-top: .85rem; }
    .ad-section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: .7rem; flex-wrap: wrap; gap: .5rem; }
    .ad-section-header h2 { font-size: .85rem; font-weight: 700; color: #1f2937; margin: 0; text-transform: uppercase; letter-spacing: .03em; }
    .ad-section-header h2 i { color: #2563eb; }
    .ad-stat-row { display: flex; gap: .55rem; flex-wrap: wrap; }
    .ad-stat-tile { flex: 1 1 100px; background: #f9fafb; border-radius: 12px; padding: .6rem .7rem; text-align: center; }
    .ad-stat-label { font-size: .68rem; color: #6b7280; font-weight: 600; margin-bottom: .2rem; }
    .ad-stat-value { font-size: .92rem; font-weight: 700; color: #1f2937; }
    .ad-stat-group-label {
        font-size: .68rem; text-transform: uppercase; letter-spacing: .04em; color: #9ca3af;
        font-weight: 700; margin: .7rem 0 .4rem; display: flex; align-items: center; gap: .35rem;
    }
    .btn-info-detail {
        display: inline-flex; align-items: center; justify-content: center;
        width: 18px; height: 18px; border-radius: 50%; border: none;
        background: #2563eb; color: #fff; font-size: 10px; line-height: 1;
        padding: 0; box-shadow: none; cursor: pointer;
    }
    .btn-info-detail:hover { background: #1d4ed8; }
    .btn-info-detail:focus { outline: none; box-shadow: 0 0 0 2px rgba(37,99,235,.3); }
    .chip { display: inline-flex; align-items: center; padding: .2rem .6rem; border-radius: 999px; font-size: .68rem; font-weight: 700; }
    .chip-blue   { background: #dbeafe; color: #1d4ed8; }
    .chip-teal   { background: #ccfbf1; color: #0f766e; }
    .chip-purple { background: #ede9fe; color: #6d28d9; }
    .ad-empty { text-align: center; padding: 1.2rem 1rem; color: #9ca3af; font-size: .8rem; }

    .detail-session-box { border: none; border-radius: 0; padding: 0; background: transparent; }
    .detail-session-title {
        font-size: .88rem; font-weight: 700; margin-bottom: .6rem;
        display: flex; align-items: center; gap: .4rem;
    }
    .basis-pill {
        display: inline-block; padding: .25rem .7rem; border-radius: 999px;
        font-size: .72rem; font-weight: 700; text-transform: uppercase;
        background: #dbeafe; color: #1d4ed8;
    }

    .detail-photos { display: flex; gap: .6rem; flex-wrap: wrap; }
    .detail-photo-box { text-align: center; }
    .detail-photo-box img {
        width: 60px; height: 60px; object-fit: cover; border-radius: 10px; border: 1px solid #e5e7eb; cursor: zoom-in;
    }
    .detail-photo-box .dpb-lbl { font-size: .63rem; color: #6b7280; margin-top: .25rem; }
    .detail-pill {
        display: inline-flex; align-items: center; gap: .3rem;
        background: #eff6ff; color: #1d4ed8; border-radius: 999px;
        padding: .3rem .7rem; font-size: .74rem; font-weight: 600; text-decoration: none;
    }
    .detail-pill:hover { background: #dbeafe; color: #1d4ed8; }
    .detail-note-box {
        background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px;
        padding: .6rem .8rem; font-size: .82rem; color: #374151;
    }

    /* Kartu per trip (1 pekerjaan) di dalam Laporan Pekerjaan */
    .trip-card {
        background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 12px;
        padding: .7rem .85rem; margin-bottom: .6rem;
    }
    .trip-card:last-child { margin-bottom: 0; }
    .trip-card-time { font-size: .78rem; font-weight: 700; color: #1f2937; margin-bottom: .45rem; display:flex; align-items:center; gap:.35rem; }
    .trip-card-time i { color: #2563eb; }
    .trip-note-row { display: flex; gap: .5rem; font-size: .78rem; margin-bottom: .3rem; }
    .trip-note-row .tnr-label { flex: 0 0 90px; color: #6b7280; font-weight: 600; }
    .trip-note-row .tnr-value { color: #374151; white-space: pre-line; }
    .trip-keg-group {
        padding: .5rem 0; border-top: 1px dashed #e5e7eb;
    }
    .trip-keg-group .tkg-vehicle {
        font-size: .8rem; font-weight: 700; color: #1f2937; margin-bottom: .35rem;
    }
    .trip-keg-group .tkg-layanan-row {
        padding: .3rem 0 .3rem .9rem; border-left: 2px solid #e5e7eb; margin-bottom: .3rem;
    }
    .trip-keg-group .tkg-layanan-row:last-child { margin-bottom: 0; }
    .trip-keg-group .tkg-layanan { font-size: .78rem; font-weight: 600; color: #374151; }
    .trip-keg-group .tkg-ket { font-size: .78rem; color: #6b7280; margin-top: .15rem; white-space: pre-line; }

    /* Tabel Kondisi Kendaraan — meniru tabel di Laporan Pekerjaan */
    .cond-table-wrap { overflow-x: auto; margin-top: .5rem; }
    table.cond-table { width: 100%; font-size: .74rem; border-collapse: separate; border-spacing: 0; min-width: 560px; }
    table.cond-table th, table.cond-table td { padding: .35rem .5rem; text-align: center; white-space: nowrap; }
    table.cond-table thead th {
        font-weight: 400; color: #6b7280; border-bottom: 2px solid #e5e7eb;
    }
    table.cond-table thead tr:first-child th { font-weight: 700; color: #374151; }
    table.cond-table th.grp-kendaraan, table.cond-table td.cell-kendaraan { text-align: left; white-space: normal; min-width: 110px; }
    table.cond-table .grp-km    { background: #f0fdf4; }
    table.cond-table .grp-bbm   { background: #fefce8; }
    table.cond-table .grp-etoll { background: #fff1f2; }
    table.cond-table .grp-kas   { background: #faf5ff; }
    table.cond-table .sel-km    { font-weight: 700; color: #166534; }
    table.cond-table .sel-bbm   { font-weight: 700; color: #854d0e; }
    table.cond-table .sel-etoll { font-weight: 700; color: #9f1239; }
    table.cond-table .sel-kas   { font-weight: 700; color: #6b21a8; }
    table.cond-table tbody tr:not(:last-child) td { border-bottom: 1px solid #f3f4f6; }
</style>
</head>
<body>

    @php
        $snap = $pengajuan->data_snapshot;
        $fmtRp = fn ($v) => 'Rp ' . number_format($v, 0, ',', '.');
        $fmtJam = fn ($menit) => $menit > 0 ? sprintf('%dj %02dm', intdiv($menit, 60), $menit % 60) : '00.00';

        $periodeAwalC  = \Carbon\Carbon::parse($snap['periode_awal']);
        $periodeAkhirC = \Carbon\Carbon::parse($snap['periode_akhir']);
        $periodeText = $periodeAwalC->format('d/m/Y') . ' s/d ' . $periodeAkhirC->format('d/m/Y');

        $totalRincianPerJam     = collect($snap['rincian_lembur_per_jam'] ?? [])->sum('subtotal');
        $totalRincianHariLibur  = collect($snap['rincian_lembur_hari_libur'] ?? [])->sum('subtotal');
        $grandTotalLembur       = $totalRincianPerJam + $totalRincianHariLibur;
        $totalRincianJalanDinas = collect($snap['rincian_jalan_dinas'] ?? [])->sum('subtotal');
    @endphp

    <div class="screen-wrap no-print">
        <div class="screen-header">
            <div class="screen-brand">
                <img src="{{ asset('images/logo-obm.webp') }}" alt="Logo">
                <div>
                    <div class="co">OREMUS GROUP</div>
                    <div class="sub">Laporan Approval Presensi &amp; Upah Driver</div>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <span class="verified-badge"><i class="fas fa-circle-check"></i> Semua Tahap Disetujui</span>
                <button type="button" class="btn" onclick="window.print()"><i class="fas fa-print"></i> Cetak</button>
                <a href="{{ route('approval.share.report.pdf', $token) }}" class="btn"><i class="fas fa-file-pdf"></i> Unduh PDF</a>
            </div>
        </div>
    </div>

    <div class="screen-wrap">
    <div class="doc-card">

    {{-- ========= KOP ========= --}}
    <div class="kop-card">
        <div class="kop-card-title">
            <i class="fas fa-id-card"></i>
            <span>Presensi<br>Driver</span>
        </div>
        <div class="kop-card-info">
            <div class="kop-card-item">
                <span class="kop-card-lbl"><i class="fas fa-calendar-day"></i> Periode</span>
                <span class="kop-card-val">{{ $periodeText }}</span>
            </div>
            <div class="kop-card-item">
                <span class="kop-card-lbl"><i class="fas fa-calendar"></i> Tahun</span>
                <span class="kop-card-val">{{ $periodeAkhirC->year }}</span>
            </div>
            <div class="kop-card-item kop-card-item-wide">
                <span class="kop-card-lbl"><i class="fas fa-user"></i> Nama</span>
                <span class="kop-card-val">{{ $snap['driver_nama'] }} @if($snap['driver_nrk'] ?? null) ({{ $snap['driver_nrk'] }}) @endif</span>
            </div>
        </div>
    </div>

    {{-- ========= RINGKASAN STATISTIK (selalu lengkap) ========= --}}
    <div class="stat-row">
        <div class="stat-chip c-blue"><div class="lbl">Jam Efektif Absensi</div><div class="val">{{ $fmtJam($snap['total_absensi_efektif_menit'] ?? 0) }}</div></div>
        <div class="stat-chip c-amber"><div class="lbl">Jam Lembur Absensi</div><div class="val">{{ $fmtJam($snap['total_absensi_lembur_menit'] ?? 0) }}</div></div>
        <div class="stat-chip c-blue"><div class="lbl">Jam Efektif Kegiatan</div><div class="val">{{ $fmtJam($snap['summary']['efektif_menit'] ?? 0) }}</div></div>
        <div class="stat-chip c-amber"><div class="lbl">Jam Lembur Kegiatan</div><div class="val">{{ $fmtJam($snap['summary']['lembur_menit'] ?? 0) }}</div></div>
        @if(array_key_exists('total_km_tempuh', $snap))
        <div class="stat-chip c-emerald"><div class="lbl">Jarak Tempuh</div><div class="val">{{ number_format($snap['total_km_tempuh'], 1, ',', '.') }} km</div></div>
        @endif
        @if(array_key_exists('total_bbm_terpakai', $snap))
        <div class="stat-chip c-emerald"><div class="lbl">Pemakaian BBM</div><div class="val">{{ $snap['total_bbm_terpakai'] }}%</div></div>
        @endif
        @if(array_key_exists('total_etoll_terpakai', $snap))
        <div class="stat-chip c-violet"><div class="lbl">Pemakaian E-Toll</div><div class="val">{{ $fmtRp($snap['total_etoll_terpakai']) }}</div></div>
        @endif
        @if(array_key_exists('jumlah_izin', $snap))
        <div class="stat-chip c-rose"><div class="lbl">Jumlah Izin</div><div class="val">{{ $snap['jumlah_izin'] }} hari</div></div>
        @endif
        @if(array_key_exists('jumlah_jaldis', $snap))
        <div class="stat-chip c-slate"><div class="lbl">Jumlah Jaldis</div><div class="val">{{ $snap['jumlah_jaldis'] }} kali</div></div>
        @endif
    </div>

    {{-- ========= PRESENSI TABLE (lengkap, semua jenis & nominal) ========= --}}
    <div class="table-scroll">
    <table class="tbl-presensi">
        <thead>
            <tr>
                <th rowspan="2" style="width:24px">No</th>
                <th rowspan="2" style="width:58px">Tanggal</th>
                <th rowspan="2" style="width:48px">Hari</th>
                <th colspan="3">Jam Efektif</th>
                <th colspan="3">Jam Lembur</th>
                <th rowspan="2" style="width:50px">Total Jam</th>
                <th rowspan="2" style="width:62px">Upah Lembur</th>
                <th rowspan="2" style="width:62px">Upah Dinas</th>
                <th rowspan="2" style="width:34px">Ket.</th>
            </tr>
            <tr class="sub-head">
                <th style="width:40px">Masuk</th>
                <th style="width:40px">Pulang</th>
                <th style="width:38px">Jumlah</th>
                <th style="width:40px">Mulai</th>
                <th style="width:40px">Selesai</th>
                <th style="width:38px">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach($snap['rows'] as $i => $row)
            @php
                // 1 baris per hari, mengikuti basis yang sudah diverifikasi di
                // Presensi Bulanan ($row['basis_perhitungan']) — sama seperti
                // halaman approval.show, bukan lagi split 2 baris otomatis.
                $pakaiAbsensi = $row['has_absensi'] && ($row['basis_perhitungan'] ?? 'kegiatan') === 'absensi';
                $rowClass = '';
                if (!empty($row['is_hari_libur_nasional'])) {
                    $rowClass = 'row-libur-nasional';
                } elseif (!$row['is_hari_kerja'] && !$row['has_absensi']) {
                    $rowClass = 'row-libur';
                } elseif (!$row['is_hari_kerja'] && $row['has_absensi']) {
                    $rowClass = 'row-lembur-libur';
                } elseif ($row['is_hari_kerja'] && !$row['has_absensi']) {
                    $rowClass = 'row-kosong';
                }
            @endphp
            <tr class="{{ $rowClass }}">
                <td>{{ $i + 1 }}</td>
                <td>{{ $row['tanggal'] }}</td>
                <td>{{ $row['hari'] }}</td>

                @if($pakaiAbsensi)
                <td class="col-efektif">{{ $row['absensi_masuk'] ?? '00.00' }}</td>
                <td class="col-efektif">{{ $row['absensi_pulang'] ?? '...' }}</td>
                <td class="col-efektif">{{ $fmtJam($row['absensi_efektif_menit']) }}</td>
                <td class="col-lembur">{{ $row['absensi_lembur_mulai'] ?? '00.00' }}</td>
                <td class="col-lembur">{{ $row['absensi_lembur_selesai'] ?? '00.00' }}</td>
                <td class="col-lembur">{{ $fmtJam($row['absensi_lembur_menit']) }}</td>
                <td>{{ $fmtJam($row['absensi_efektif_menit'] + $row['absensi_lembur_menit']) }}</td>
                <td>{{ $fmtRp($row['absensi_upah_lembur']) }}</td>
                <td>{{ $fmtRp($row['upah_dinas']) }}</td>
                @else
                <td class="col-efektif">{{ $row['kegiatan_mulai'] ?? '00.00' }}</td>
                <td class="col-efektif">{{ $row['kegiatan_selesai'] ?? ($row['has_absensi'] ? '...' : '00.00') }}</td>
                <td class="col-efektif">{{ $fmtJam($row['efektif_menit']) }}</td>
                <td class="col-lembur">{{ $row['lembur_mulai'] ?? '00.00' }}</td>
                <td class="col-lembur">{{ $row['lembur_selesai'] ?? '00.00' }}</td>
                <td class="col-lembur">{{ $fmtJam($row['lembur_menit']) }}</td>
                <td>{{ $fmtJam($row['efektif_menit'] + $row['lembur_menit']) }}</td>
                <td>{{ $fmtRp($row['upah_lembur']) }}</td>
                <td>{{ $fmtRp($row['upah_dinas']) }}</td>
                @endif

                {{-- Keterangan diringkas jadi tombol icon info — detail
                     lengkapnya tampil di modal, sama seperti halaman
                     Presensi Bulanan. --}}
                <td class="text-center" style="padding:2px">
                    @if($row['has_absensi'] || ($row['is_izin'] ?? false))
                    <button type="button" class="btn-info-detail"
                            data-bs-toggle="modal" data-bs-target="#detailHari{{ $i }}"
                            title="Lihat detail lengkap presensi hari ini">
                        <i class="fas fa-circle-info"></i>
                    </button>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="text-left-cell">TOTAL</td>
                <td colspan="2">—</td>
                <td>{{ $fmtJam($snap['summary']['efektif_menit']) }}</td>
                <td colspan="2">—</td>
                <td>{{ $fmtJam($snap['summary']['lembur_menit']) }}</td>
                <td>{{ $fmtJam($snap['summary']['efektif_menit'] + $snap['summary']['lembur_menit']) }}</td>
                <td>{{ $fmtRp($snap['summary']['upah_lembur']) }}</td>
                <td>{{ $fmtRp($snap['summary']['upah_dinas']) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
    </div>

    {{-- ========= MODAL DETAIL PER HARI ========= --}}
    @foreach($snap['rows'] as $i => $row)
        @continue(!$row['has_absensi'] && !($row['is_izin'] ?? false))
        @include('absensi-driver.partials.modal-detail-presensi', ['row' => $row, 'i' => $i, 'showUpah' => true])
    @endforeach

    {{-- ========= LEGEND WARNA ========= --}}
    <div class="d-flex flex-wrap gap-3 mt-2 mb-3" style="font-size:.75rem;color:#6b7280">
        <span><span style="display:inline-block;width:14px;height:14px;background:#fff7ed;border:1px solid #d97706;border-radius:2px;vertical-align:middle"></span> Hari Libur (tidak masuk)</span>
        <span><span style="display:inline-block;width:14px;height:14px;background:#fefce8;border:1px solid #ca8a04;border-radius:2px;vertical-align:middle"></span> Lembur Hari Libur (masuk di hari libur)</span>
        <span><span style="display:inline-block;width:14px;height:14px;background:#dcfce7;border:1px solid #16a34a;border-radius:2px;vertical-align:middle"></span> Hari Libur Nasional (dicentang driver saat absen)</span>
        <span><span style="display:inline-block;width:14px;height:14px;background:#fee2e2;border:1px solid #dc2626;border-radius:2px;vertical-align:middle"></span> Izin (sakit/tidak masuk dengan alasan)</span>
        <span><span style="display:inline-block;width:14px;height:14px;background:#fff;border:1px solid #d1d5db;border-radius:2px;vertical-align:middle;opacity:.5"></span> Tidak Hadir (tanpa keterangan)</span>
    </div>

    {{-- ========= PERHITUNGAN LEMBUR & JALAN DINAS (lengkap, terisi) ========= --}}
    <div class="row-boxes">
        <div>
            <div class="lembur-box">
                <div class="lembur-box-title">Perhitungan Lembur</div>
                <div class="lembur-cols">
                    <div class="lembur-col">
                        <div class="lembur-col-title">Lembur Per Jam</div>
                        @forelse($snap['rincian_lembur_per_jam'] ?? [] as $r)
                        <div class="lembur-row">
                            <span class="lembur-label">{{ $r['nama'] }}</span>
                            <span class="lembur-calc">Rp {{ number_format($r['nominal'], 0, ',', '.') }} &times; {{ $r['jumlah'] }}</span>
                            <span class="lembur-amount">Rp {{ number_format($r['subtotal'], 0, ',', '.') }}</span>
                        </div>
                        @empty
                        <div class="lembur-row"><span>Tidak ada data.</span></div>
                        @endforelse
                        <div class="lembur-row lembur-total">
                            <span class="lembur-label">TOTAL</span><span></span>
                            <span class="lembur-amount">Rp {{ number_format($totalRincianPerJam, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="lembur-col lembur-col-divider">
                        <div class="lembur-col-title">Lembur Hari Libur</div>
                        @forelse($snap['rincian_lembur_hari_libur'] ?? [] as $r)
                        <div class="lembur-row">
                            <span class="lembur-label">{{ $r['nama'] }}</span>
                            <span class="lembur-calc">Rp {{ number_format($r['nominal'], 0, ',', '.') }} &times; {{ $r['jumlah'] }}</span>
                            <span class="lembur-amount">Rp {{ number_format($r['subtotal'], 0, ',', '.') }}</span>
                        </div>
                        @empty
                        <div class="lembur-row"><span>Tidak ada data.</span></div>
                        @endforelse
                        <div class="lembur-row lembur-total">
                            <span class="lembur-label">TOTAL</span><span></span>
                            <span class="lembur-amount">Rp {{ number_format($totalRincianHariLibur, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
                <div class="lembur-grand-total">TOTAL KESELURUHAN LEMBUR &nbsp;:&nbsp; Rp {{ number_format($grandTotalLembur, 0, ',', '.') }}</div>
            </div>
        </div>
        <div>
            <div class="lembur-box">
                <div class="lembur-box-title">Perhitungan Jalan Dinas</div>
                <div class="lembur-cols">
                    <div class="lembur-col">
                        <div class="lembur-col-title">Jalan Dinas</div>
                        @forelse($snap['rincian_jalan_dinas'] ?? [] as $r)
                        <div class="lembur-row">
                            <span class="lembur-label">{{ $r['nama'] }}</span>
                            <span class="lembur-calc">Rp {{ number_format($r['nominal'], 0, ',', '.') }} &times; {{ $r['jumlah'] }}</span>
                            <span class="lembur-amount">Rp {{ number_format($r['subtotal'], 0, ',', '.') }}</span>
                        </div>
                        @empty
                        <div class="lembur-row"><span>Tidak ada data.</span></div>
                        @endforelse
                        <div class="lembur-row lembur-total">
                            <span class="lembur-label">TOTAL</span><span></span>
                            <span class="lembur-amount">Rp {{ number_format($totalRincianJalanDinas, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
                <div class="lembur-grand-total">TOTAL KESELURUHAN JALAN DINAS &nbsp;:&nbsp; Rp {{ number_format($totalRincianJalanDinas, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>

    {{-- ========= TAHAP APPROVAL / TTE ========= --}}
    <div class="sign-section-title"><i class="fas fa-stamp"></i> Status Approval &amp; Tanda Tangan Elektronik</div>
    <div class="sign-section">
        @foreach($pengajuan->tahap as $t)
        <div class="sign-box {{ $t->status === 'disetujui' ? 'is-ok' : '' }}">
            <div class="sign-role-title">{{ $t->urutan }}. {{ $t->label_jabatan }}</div>
            <div class="sign-person">{{ $t->approver->nama_kry ?? '-' }}</div>
            @if($t->status === 'disetujui')
                <div class="qr-wrap">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=68x68&ecc=H&margin=6&data={{ urlencode(route('approval.verifikasi', $t->kode_verifikasi)) }}" alt="QR Verifikasi" width="68" height="68">
                    <span class="qr-logo"><img src="{{ asset('images/logo-obm.webp') }}" alt="Logo" width="8" height="8"></span>
                </div>
                <div class="sign-verified">Terverifikasi Sistem</div>
                <div class="sign-time">{{ $t->waktu_aksi?->format('d/m/Y H:i') }} WIB</div>
            @else
                <div class="sign-time">Belum diproses</div>
            @endif
        </div>
        @endforeach
    </div>

    <div class="doc-footer">
        <span>Dibuat oleh sistem aplikasi Absensi Driver Oremus Group. Supported by IT, HRD, Secretariat Departemen.</span>
    </div>

    </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
