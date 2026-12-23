@extends('layouts.app')

@section('title', 'Presensi Bulanan Driver')

@push('styles')
<style>
    .report-wrap {
        max-width: 1400px;
        margin: 0 auto;
    }

    /* ---- Filter card ---- */
    .filter-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 4px rgba(0,0,0,.08);
        padding: 1.25rem 1.5rem;
        margin-bottom: 1.5rem;
    }

    /* ---- Report card ---- */
    .report-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 4px rgba(0,0,0,.08);
        padding: 1.5rem;
    }

    /* ---- Header ---- */
    .report-header {
        text-align: center;
        margin-bottom: 1.25rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #1a56db;
    }
    .report-header .company-name {
        font-size: .75rem;
        font-weight: 600;
        letter-spacing: .05em;
        color: #6b7280;
        text-transform: uppercase;
    }
    .report-header h4 {
        font-size: 1.1rem;
        font-weight: 700;
        color: #111827;
        margin: .2rem 0;
    }
    .report-header .sub {
        font-size: .82rem;
        color: #374151;
    }

    /* ---- Driver info ---- */
    .driver-info {
        display: flex;
        gap: 2rem;
        flex-wrap: wrap;
        margin-bottom: 1rem;
        font-size: .85rem;
    }
    .driver-info dt { color: #6b7280; font-weight: 500; min-width: 110px; }
    .driver-info dd { color: #111827; font-weight: 600; margin: 0; }

    /* ---- Presensi table ---- */
    .tbl-presensi {
        font-size: .78rem;
        width: 100%;
        border-collapse: collapse;
    }
    .tbl-presensi thead tr th {
        background: #1a56db;
        color: #fff;
        padding: 7px 6px;
        text-align: center;
        vertical-align: middle;
        font-weight: 600;
        border: 1px solid #1648c0;
        white-space: nowrap;
    }
    .tbl-presensi thead tr.sub-head th {
        background: #2563eb;
        font-size: .72rem;
        font-weight: 500;
        padding: 5px 6px;
    }
    .tbl-presensi tbody td {
        padding: 6px 7px;
        border: 1px solid #e5e7eb;
        vertical-align: middle;
        text-align: center;
    }
    .tbl-presensi tbody td.text-left-cell {
        text-align: left;
    }

    /* Row types */
    .row-libur {
        background: #fff7ed;
        color: #92400e;
    }
    .row-libur td { color: #92400e; }

    .row-kosong td { color: #9ca3af; }

    .row-lembur-libur {
        background: #fefce8;
    }

    /* Izin (sakit/tidak masuk) — ditandai merah. */
    .row-izin {
        background: #fee2e2;
    }
    .row-izin td { color: #991b1b; }

    /* Hari Libur Nasional yang dicentang driver saat absen — ditandai hijau,
       prioritas lebih tinggi dari styling baris lainnya. */
    .row-libur-nasional {
        background: #dcfce7;
    }
    .row-libur-nasional td { color: #15803d; }

    /* Column highlights */
    .col-efektif { background: rgba(16,185,129,.04); }
    .col-lembur  { background: rgba(245,158,11,.04); }

    /* Basis perhitungan yang dipakai (Absensi/Kegiatan) — baris yang
       dipilih dicerahkan, baris yang tidak dipilih diredupkan. Hanya
       berlaku pada sel kolom "Jenis" s.d. "Keterangan", kolom
       No/Tanggal/Hari sengaja tidak terkena. */
    .basis-redup { opacity: .4; }
    .basis-sorot { background: rgba(37,99,235,.07); font-weight: 600; }
    /* Hilangkan "jejak" ring/outline/halo bawaan browser pada radio
       Absensi/Kegiatan — di SEMUA state (default/focus/focus-visible/active),
       bukan cuma :focus, supaya tidak ada lingkaran samar yang menempel
       setelah radio diklik/berpindah pilihan. */
    .tbl-presensi input[type="radio"].form-check-input,
    .tbl-presensi input[type="radio"].form-check-input:focus,
    .tbl-presensi input[type="radio"].form-check-input:focus-visible,
    .tbl-presensi input[type="radio"].form-check-input:active {
        outline: none !important;
        box-shadow: none !important;
        -webkit-tap-highlight-color: transparent;
    }

    /* Total row */
    .tbl-presensi tfoot td {
        padding: 8px 7px;
        font-weight: 700;
        border: 1px solid #d1d5db;
        background: #f9fafb;
        text-align: center;
    }

    /* Signature section */
    .sign-section {
        display: flex;
        justify-content: space-between;
        margin-top: 2.5rem;
        font-size: .82rem;
    }
    .sign-box {
        text-align: center;
        width: 180px;
    }
    .sign-box .sign-label { color: #374151; margin-bottom: 50px; }
    .sign-box .sign-name { border-top: 1px solid #374151; padding-top: 4px; font-weight: 600; }

    /* Print */
    @media print {
        body { background: #fff !important; }
        .filter-card, .btn, nav, header, aside, .sidebar { display: none !important; }
        .report-card {
            box-shadow: none !important;
            padding: 0 !important;
            border-radius: 0 !important;
        }
        .tbl-presensi { font-size: .7rem; }
        .sign-section { margin-top: 1.5rem; }
    }

    /* ===== Modal Detail Presensi — meniru style halaman Absensi/Laporan Pekerjaan (ad-*) ===== */
    .ad-section { background: #fff; border-radius: 14px; border: 1px solid var(--border-color, #e5e7eb);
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
@endpush

@section('content')
<div class="report-wrap px-3 py-4">

    {{-- ========= FILTER FORM ========= --}}
    <div class="filter-card">
        <form method="GET" action="{{ route('absensi.presensi.bulanan') }}" class="row g-3 align-items-end">
            @if(auth()->user()->role !== 'driver')
            <div class="col-sm-4 col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Driver</label>
                <select name="driver_id" class="form-select form-select-sm">
                    <option value="all" @selected($selectedDriverId === 'all')>— Semua Driver —</option>
                    @foreach($drivers as $d)
                    <option value="{{ $d->id_kode }}" @selected($d->id_kode === $selectedDriverId)>
                        {{ $d->nama_kry }}
                    </option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-sm-3 col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Bulan</label>
                <select name="bulan" class="form-select form-select-sm" {{ $pakaiRentang ? 'disabled' : '' }}>
                    @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" @selected($m === $bulan)>
                        {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') ?: \Carbon\Carbon::create()->month($m)->format('F') }}
                    </option>
                    @endforeach
                </select>
                @if($pakaiRentang)
                    <input type="hidden" name="bulan" value="{{ $bulan }}">
                @endif
            </div>
            <div class="col-sm-3 col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Tahun</label>
                <select name="tahun" class="form-select form-select-sm" {{ $pakaiRentang ? 'disabled' : '' }}>
                    @foreach(range(now()->year - 2, now()->year) as $y)
                    <option value="{{ $y }}" @selected($y === $tahun)>{{ $y }}</option>
                    @endforeach
                </select>
                @if($pakaiRentang)
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                @endif
            </div>

            <div class="col-12">
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" id="pakaiRentangChk" name="pakai_rentang" value="1"
                        {{ $pakaiRentang ? 'checked' : '' }}
                        onchange="var aktif = this.checked;
                                  document.getElementById('rentangTanggalWrap').classList.toggle('d-none', !aktif);
                                  document.querySelector('select[name=bulan]').disabled = aktif;
                                  document.querySelector('select[name=tahun]').disabled = aktif;
                                  document.querySelector('input[name=start_date]').disabled = !aktif;
                                  document.querySelector('input[name=end_date]').disabled = !aktif;">
                    <label class="form-check-label small fw-semibold text-secondary" for="pakaiRentangChk">
                        Filter rentang tanggal (mengganti Bulan/Tahun)
                    </label>
                </div>
            </div>

            <div id="rentangTanggalWrap" class="col-12 row g-3 {{ $pakaiRentang ? '' : 'd-none' }}">
                <div class="col-sm-4 col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" class="form-control form-control-sm"
                        value="{{ $periodeAwal->format('Y-m-d') }}" {{ $pakaiRentang ? '' : 'disabled' }}>
                </div>
                <div class="col-sm-4 col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" class="form-control form-control-sm"
                        value="{{ $periodeAkhir->format('Y-m-d') }}" {{ $pakaiRentang ? '' : 'disabled' }}>
                </div>
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm px-4">
                    <i class="bi bi-search me-1"></i> Tampilkan
                </button>
            </div>
            @if($driver && count($rows))
            <div class="col-auto ms-auto d-flex gap-2">
                <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalExportExcel">
                    <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Cetak
                </button>
            </div>
            @endif
        </form>
    </div>

    {{-- ========= MODAL OPSI EXPORT EXCEL ========= --}}
    @if($driver && count($rows))
    <div class="modal fade" id="modalExportExcel" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="GET" action="{{ route('absensi.presensi.bulanan.export') }}" class="modal-content" id="formExportExcel" data-no-auto-loading>
                <input type="hidden" name="driver_id" value="{{ $selectedDriverId }}">
                @if($pakaiRentang)
                    <input type="hidden" name="start_date" value="{{ $periodeAwal->format('Y-m-d') }}">
                    <input type="hidden" name="end_date" value="{{ $periodeAkhir->format('Y-m-d') }}">
                @else
                    <input type="hidden" name="bulan" value="{{ $bulan }}">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                @endif
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-file-earmark-excel text-success me-1"></i> Export Excel — Presensi Bulanan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label small fw-semibold text-secondary mb-2">Data yang akan diexport:</label>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="filter_export" id="filterExportSemua" value="semua" checked>
                        <label class="form-check-label" for="filterExportSemua">
                            <strong>Semua Data</strong>
                            <div class="small text-muted">Seluruh baris presensi pada periode ini, sudah diverifikasi maupun belum.</div>
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="filter_export" id="filterExportVerifikasi" value="terverifikasi">
                        <label class="form-check-label" for="filterExportVerifikasi">
                            <strong>Hanya yang Sudah Diverifikasi</strong>
                            <div class="small text-muted">Hanya hari yang basis perhitungannya (Absensi/Kegiatan) sudah dipilih/diverifikasi.</div>
                        </label>
                    </div>
                    <div class="small text-muted mt-3"><i class="bi bi-info-circle me-1"></i>Kolom "Verifikasi" tidak diikutkan di file Excel.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-download me-1"></i> Export</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        // Form export ini men-download FILE (bukan pindah halaman), jadi
        // listener loading global (AppLoading, lihat layouts/app.blade.php)
        // tidak pernah ter-unlock otomatis — makanya form ini diberi
        // data-no-auto-loading & dikunci/dibuka manual di sini. Karena
        // browser tidak kasih event pasti "download selesai" utk form
        // biasa, tombol dibuka lagi setelah jeda singkat (cukup utk request
        // selesai diproses server, lalu browser lanjut download di background).
        // Modal SENGAJA TIDAK ditutup otomatis di sini (bootstrap.Modal.hide()
        // lewat JS kadang bikin backdrop/overlay abu2 nyangkut kalau timing-nya
        // meleset) — biar user yang menutup modal sendiri lewat tombol Batal/X.
        (function () {
            var form = document.getElementById('formExportExcel');
            if (!form) return;
            form.addEventListener('submit', function () {
                var btn = form.querySelector('button[type="submit"]');
                window.AppLoading.lock(btn);
                setTimeout(function () {
                    window.AppLoading.unlock(btn);
                }, 2500);
            });
        })();
    </script>
    @endif

    {{-- ================================================================
         MODE DETAIL SATU DRIVER
    ================================================================ --}}
    @if($driver && count($rows))
    @php
        $bulanNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                       7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    @endphp
    <div class="report-card">

        {{-- ========= REPORT HEADER ========= --}}
        <div class="report-header">
            <div class="company-name">OREMUS Group</div>
            <h4>LAPORAN PRESENSI BULANAN DRIVER</h4>
            <div class="sub">Periode: @if($pakaiRentang){{ $periodeAwal->format('d/m/Y') }} &ndash; {{ $periodeAkhir->format('d/m/Y') }}@else{{ $bulanNames[$bulan] }} {{ $tahun }}@endif</div>
        </div>

        {{-- ========= DRIVER INFO ========= --}}
        <dl class="driver-info mb-3">
            <div class="d-flex gap-1">
                <dt>Nama Driver</dt>
                <dd>: &nbsp;{{ $driver->nama_kry }}</dd>
            </div>
            <div class="d-flex gap-1">
                <dt>NRK</dt>
                <dd>: &nbsp;{{ $driver->nrk_kry ?? '-' }}</dd>
            </div>
            <div class="d-flex gap-1">
                <dt>Jam Efektif</dt>
                <dd>: &nbsp;{{ $driver->jam_kerja_format }}</dd>
            </div>
            <div class="d-flex gap-1">
                <dt>Hari Kerja</dt>
                <dd>: &nbsp;{{ $driver->hari_kerja_label }}</dd>
            </div>
        </dl>

        {{-- ========= PRESENSI TABLE (tanpa kolom upah) ========= --}}
        <div class="table-responsive">
            <table class="tbl-presensi">
                <thead>
                    <tr>
                        <th rowspan="2" style="width:32px">No</th>
                        <th rowspan="2" style="width:80px">Tanggal</th>
                        <th rowspan="2" style="width:68px">Hari</th>
                        <th rowspan="2" style="width:64px">Verifikasi</th>
                        <th rowspan="2" style="width:80px">Jenis</th>
                        <th colspan="3" style="background:#1648c0">Jam Efektif</th>
                        <th colspan="3" style="background:#b45309">Jam Lembur</th>
                        <th rowspan="2" style="width:70px">Total Jam</th>
                        <th rowspan="2" style="width:46px">Info</th>
                    </tr>
                    <tr class="sub-head">
                        <th style="width:58px;background:#1e40af">Masuk</th>
                        <th style="width:58px;background:#1e40af">Pulang</th>
                        <th style="width:55px;background:#1e40af">Jumlah</th>
                        <th style="width:58px;background:#92400e">Mulai</th>
                        <th style="width:58px;background:#92400e">Selesai</th>
                        <th style="width:55px;background:#92400e">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $i => $row)
                    @php
                        $fmtJam = fn ($menit) => $menit > 0
                            ? sprintf('%dj %02dm', intdiv($menit, 60), $menit % 60)
                            : '00.00';

                        // Baris "Kegiatan" (basis resmi: wktu_mul_keg/wktu_sel_keg)
                        $efektifJam = $fmtJam($row['efektif_menit']);
                        $lemburJam  = $fmtJam($row['lembur_menit']);
                        $totalMenit = $row['efektif_menit'] + $row['lembur_menit'];
                        $totalJam   = $fmtJam($totalMenit);

                        // Baris "Absensi" (basis: wktu_mul_abs/wktu_sel_abs apa adanya)
                        $absEfektifJam   = $fmtJam($row['absensi_efektif_menit']);
                        $absLemburJam    = $fmtJam($row['absensi_lembur_menit']);
                        $absTotalMenit   = $row['absensi_efektif_menit'] + $row['absensi_lembur_menit'];
                        $absTotalJam     = $fmtJam($absTotalMenit);

                        // Baris "Keg Tambahan" (basis: wktu_mul_keg/wktu_sel_keg milik
                        // sesi absensi tambahan saja)
                        $kegTEfektifJam = $fmtJam($row['keg_tambahan_efektif_menit']);
                        $kegTLemburJam  = $fmtJam($row['keg_tambahan_lembur_menit']);
                        $kegTTotalMenit = $row['keg_tambahan_efektif_menit'] + $row['keg_tambahan_lembur_menit'];
                        $kegTTotalJam   = $fmtJam($kegTTotalMenit);

                        // Baris "Abs Tambahan" (basis: wktu_mul_abs/wktu_sel_abs milik
                        // sesi absensi tambahan saja)
                        $absTEfektifJam = $fmtJam($row['abs_tambahan_efektif_menit']);
                        $absTLemburJam  = $fmtJam($row['abs_tambahan_lembur_menit']);
                        $absTTotalMenit = $row['abs_tambahan_efektif_menit'] + $row['abs_tambahan_lembur_menit'];
                        $absTTotalJam   = $fmtJam($absTTotalMenit);

                        // Row styling
                        $rowClass = '';
                        if (!empty($row['is_hari_libur_nasional'])) {
                            $rowClass = 'row-libur-nasional';
                        } elseif (!$row['has_absensi'] && $row['is_izin']) {
                            $rowClass = 'row-izin';
                        } elseif (!$row['is_hari_kerja'] && !$row['has_absensi']) {
                            $rowClass = 'row-libur';
                        } elseif (!$row['is_hari_kerja'] && $row['has_absensi']) {
                            $rowClass = 'row-lembur-libur';
                        } elseif ($row['is_hari_kerja'] && !$row['has_absensi']) {
                            $rowClass = 'row-kosong';
                        }

                        // Kalau ada absensi, hari itu di-split jadi beberapa baris:
                        // "Absensi" (check-in/out) & "Kegiatan" (mulai/selesai
                        // kerja), ditambah "Abs Tambahan" & "Keg Tambahan" kalau
                        // hari itu ada sesi absensi tambahan — kolom lain (Jumlah,
                        // Lembur, Total Jam, Keterangan) tetap 1 nilai per hari,
                        // di-rowspan supaya menyatu untuk semua baris jenis itu.
                        $splitBaris   = $row['has_absensi'];
                        $adaTambahan  = $row['has_absensi_tambahan'];
                        $jumlahBaris  = $splitBaris ? ($adaTambahan ? 4 : 2) : 1;

                        // Kelas highlight/dim basis perhitungan (dipakai di sel kolom
                        // "Jenis" s.d. "Keterangan" saja, No/Tanggal/Hari tidak kena).
                        // Highlight/dim HANYA berdasarkan pilihan ASLI. Kalau belum pernah
                        // dipilih sama sekali (null), JANGAN redupkan keduanya (biar tidak
                        // samar/susah dibaca) — tampilkan normal sampai admin benar2 memilih.
                        $kelasBasisAbsensi  = $row['basis_perhitungan_asli'] === null ? '' : ($row['basis_perhitungan_asli'] === 'absensi'  ? 'basis-sorot' : 'basis-redup');
                        $kelasBasisKegiatan = $row['basis_perhitungan_asli'] === null ? '' : ($row['basis_perhitungan_asli'] === 'kegiatan' ? 'basis-sorot' : 'basis-redup');
                    @endphp
                    <tr class="{{ $rowClass }}">
                        <td rowspan="{{ $jumlahBaris }}">{{ $i + 1 }}</td>
                        <td rowspan="{{ $jumlahBaris }}">{{ $row['tanggal'] }}</td>
                        <td rowspan="{{ $jumlahBaris }}">{{ $row['hari'] }}</td>

                        {{-- Baris 1: Absensi (check-in / check-out) --}}
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="{{ $splitBaris ? $kelasBasisAbsensi : '' }}">
                            @if($splitBaris)
                            <form method="POST" action="{{ route('absensi.basisPerhitungan', $row['absensi_id']) }}" class="d-inline basis-switch-form">
                                @csrf
                                <input type="hidden" name="basis_perhitungan" value="absensi">
                                <input type="radio" class="form-check-input" name="basis_tampil_{{ $row['absensi_id'] }}" value="absensi"
                                    @checked($row['basis_perhitungan_asli'] === 'absensi')
                                    {{ $bolehUbahBasisPerhitungan ? '' : 'disabled' }}
                                    onclick="handleBasisRadioClick(this)" title="Pakai Absensi sebagai verifikasi perhitungan hari ini — klik lagi untuk batalkan">
                            </form>
                            @endif
                        </td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" style="color:#1648c0;font-weight:600" class="{{ $splitBaris ? $kelasBasisAbsensi : '' }}">{{ $splitBaris ? 'Absensi' : '—' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-efektif {{ $splitBaris ? $kelasBasisAbsensi : '' }}">{{ $row['absensi_masuk'] ?? '00.00' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-efektif {{ $splitBaris ? $kelasBasisAbsensi : '' }}">{{ $row['absensi_pulang'] ?? ($splitBaris ? '...' : '00.00') }}</td>

                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-efektif fw-semibold {{ $splitBaris ? $kelasBasisAbsensi : '' }}">
                            {{ $absEfektifJam }}
                        </td>

                        {{-- Jam Lembur (basis Absensi) --}}
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-lembur {{ $splitBaris ? $kelasBasisAbsensi : '' }}">
                            {{ $row['absensi_lembur_mulai'] ?? '00.00' }}
                        </td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-lembur {{ $splitBaris ? $kelasBasisAbsensi : '' }}">
                            {{ $row['absensi_lembur_selesai'] ?? '00.00' }}
                        </td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-lembur fw-semibold {{ $splitBaris ? $kelasBasisAbsensi : '' }}">
                            {{ $absLemburJam }}
                        </td>

                        {{-- Total Jam (basis Absensi). Kalau ada Abs Tambahan,
                             sel ini digabung (rowspan 2) dengan baris Abs
                             Tambahan di bawah dan nilainya dijumlahkan
                             (Absensi + Abs Tambahan) jadi 1 Total Jam saja. --}}
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="fw-semibold {{ $splitBaris ? $kelasBasisAbsensi : '' }}" rowspan="{{ $adaTambahan ? 2 : 1 }}">
                            @if($adaTambahan)
                                {{ $fmtJam($absTotalMenit + $absTTotalMenit) }}
                                <div class="fw-normal" style="font-size:.68rem;color:#6b7280">{{ $absTotalJam }} + {{ $absTTotalJam }}</div>
                            @else
                                {{ $absTotalJam }}
                            @endif
                        </td>

                        {{-- Keterangan (1 nilai per hari) — ringkas jadi tombol
                             icon info, detail lengkapnya tampil di modal. --}}
                        <td class="text-center" rowspan="{{ $jumlahBaris }}">
                            @if($row['has_absensi'] || $row['is_izin'])
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-circle p-0"
                                    style="width:26px;height:26px;line-height:1;"
                                    data-bs-toggle="modal" data-bs-target="#detailHari{{ $i }}"
                                    title="Lihat detail lengkap presensi hari ini">
                                <i class="fas fa-circle-info"></i>
                            </button>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                    @if($adaTambahan)
                    {{-- Baris 2: Abs Tambahan (check-in / check-out sesi tambahan) --}}
                    <tr class="{{ $rowClass }}">
                        <td></td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" style="color:#0f766e;font-weight:600" class="{{ $kelasBasisAbsensi }}">Abs Tambahan</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-efektif {{ $kelasBasisAbsensi }}">{{ $row['abs_tambahan_masuk'] ?? '00.00' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-efektif {{ $kelasBasisAbsensi }}">{{ $row['abs_tambahan_pulang'] ?? '...' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-efektif fw-semibold {{ $kelasBasisAbsensi }}">{{ $absTEfektifJam }}</td>

                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-lembur {{ $kelasBasisAbsensi }}">{{ $row['abs_tambahan_lembur_mulai'] ?? '00.00' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-lembur {{ $kelasBasisAbsensi }}">{{ $row['abs_tambahan_lembur_selesai'] ?? '00.00' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="absensi" class="col-lembur fw-semibold {{ $kelasBasisAbsensi }}">{{ $absTLemburJam }}</td>
                        {{-- Total Jam digabung ke baris Absensi di atas --}}
                    </tr>
                    @endif
                    @if($splitBaris)
                    {{-- Baris 3: Kegiatan (mulai / selesai kerja) --}}
                    <tr class="{{ $rowClass }}">
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="{{ $kelasBasisKegiatan }}">
                            <form method="POST" action="{{ route('absensi.basisPerhitungan', $row['absensi_id']) }}" class="d-inline basis-switch-form">
                                @csrf
                                <input type="hidden" name="basis_perhitungan" value="kegiatan">
                                <input type="radio" class="form-check-input" name="basis_tampil_{{ $row['absensi_id'] }}" value="kegiatan"
                                    @checked($row['basis_perhitungan_asli'] === 'kegiatan')
                                    {{ $bolehUbahBasisPerhitungan ? '' : 'disabled' }}
                                    onclick="handleBasisRadioClick(this)" title="Pakai Kegiatan sebagai verifikasi perhitungan hari ini — klik lagi untuk batalkan">
                            </form>
                        </td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" style="color:#92400e;font-weight:600" class="{{ $kelasBasisKegiatan }}">Kegiatan</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-efektif {{ $kelasBasisKegiatan }}">{{ $row['kegiatan_mulai'] ?? '00.00' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-efektif {{ $kelasBasisKegiatan }}">{{ $row['kegiatan_selesai'] ?? '...' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-efektif fw-semibold {{ $kelasBasisKegiatan }}">{{ $efektifJam }}</td>

                        {{-- Jam Lembur (basis Kegiatan) --}}
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-lembur {{ $kelasBasisKegiatan }}">{{ $row['lembur_mulai'] ?? '00.00' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-lembur {{ $kelasBasisKegiatan }}">{{ $row['lembur_selesai'] ?? '00.00' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-lembur fw-semibold {{ $kelasBasisKegiatan }}">{{ $lemburJam }}</td>

                        {{-- Total Jam (basis Kegiatan). Kalau ada Keg Tambahan,
                             sel ini digabung (rowspan 2) dengan baris Keg
                             Tambahan di bawah dan nilainya dijumlahkan
                             (Kegiatan + Keg Tambahan) jadi 1 Total Jam saja. --}}
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="fw-semibold {{ $kelasBasisKegiatan }}" rowspan="{{ $adaTambahan ? 2 : 1 }}">
                            @if($adaTambahan)
                                {{ $fmtJam($totalMenit + $kegTTotalMenit) }}
                                <div class="fw-normal" style="font-size:.68rem;color:#6b7280">{{ $totalJam }} + {{ $kegTTotalJam }}</div>
                            @else
                                {{ $totalJam }}
                            @endif
                        </td>
                    </tr>
                    @endif
                    @if($adaTambahan)
                    {{-- Baris 4: Keg Tambahan (mulai / selesai kerja sesi tambahan) --}}
                    <tr class="{{ $rowClass }}">
                        <td></td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" style="color:#0f766e;font-weight:600" class="{{ $kelasBasisKegiatan }}">Keg Tambahan</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-efektif {{ $kelasBasisKegiatan }}">{{ $row['keg_tambahan_mulai'] ?? '00.00' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-efektif {{ $kelasBasisKegiatan }}">{{ $row['keg_tambahan_selesai'] ?? '...' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-efektif fw-semibold {{ $kelasBasisKegiatan }}">{{ $kegTEfektifJam }}</td>

                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-lembur {{ $kelasBasisKegiatan }}">{{ $row['keg_tambahan_lembur_mulai'] ?? '00.00' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-lembur {{ $kelasBasisKegiatan }}">{{ $row['keg_tambahan_lembur_selesai'] ?? '00.00' }}</td>
                        <td data-basis-row="{{ $row['absensi_id'] }}" data-basis-type="kegiatan" class="col-lembur fw-semibold {{ $kelasBasisKegiatan }}">{{ $kegTLemburJam }}</td>
                        {{-- Total Jam digabung ke baris Kegiatan di atas --}}
                    </tr>
                    @endif
                    @endforeach
                </tbody>
                <tfoot>
                    @php
                        $sumEfJam = $summary['efektif_menit'] > 0
                            ? sprintf('%dj %02dm', intdiv($summary['efektif_menit'], 60), $summary['efektif_menit'] % 60) : '00.00';
                        $sumLemJam = $summary['lembur_menit'] > 0
                            ? sprintf('%dj %02dm', intdiv($summary['lembur_menit'], 60), $summary['lembur_menit'] % 60) : '00.00';
                        $sumTotJam = $summary['total_menit'] > 0
                            ? sprintf('%dj %02dm', intdiv($summary['total_menit'], 60), $summary['total_menit'] % 60) : '00.00';
                    @endphp
                    <tr>
                        <td colspan="5" class="text-left-cell">TOTAL</td>
                        <td class="col-efektif" colspan="2">—</td>
                        <td class="col-efektif">{{ $sumEfJam }}</td>
                        <td class="col-lembur" colspan="2">—</td>
                        <td class="col-lembur">{{ $sumLemJam }}</td>
                        <td>{{ $sumTotJam }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- ========= MODAL DETAIL PER HARI ========= --}}
        @foreach($rows as $i => $row)
            @continue(!$row['has_absensi'] && !$row['is_izin'])
            @include('absensi-driver.partials.modal-detail-presensi', ['row' => $row, 'i' => $i, 'showUpah' => false])
        @endforeach

        {{-- ========= LEGEND ========= --}}
        <div class="d-flex flex-wrap gap-3 mt-3" style="font-size:.75rem;color:#6b7280">
            <span><span style="display:inline-block;width:14px;height:14px;background:#fff7ed;border:1px solid #d97706;border-radius:2px;vertical-align:middle"></span> Hari Libur (tidak masuk)</span>
            <span><span style="display:inline-block;width:14px;height:14px;background:#fefce8;border:1px solid #ca8a04;border-radius:2px;vertical-align:middle"></span> Lembur Hari Libur (masuk di hari libur)</span>
            <span><span style="display:inline-block;width:14px;height:14px;background:#dcfce7;border:1px solid #16a34a;border-radius:2px;vertical-align:middle"></span> Hari Libur Nasional (dicentang driver saat absen)</span>
            <span><span style="display:inline-block;width:14px;height:14px;background:#fee2e2;border:1px solid #dc2626;border-radius:2px;vertical-align:middle"></span> Izin (sakit/tidak masuk dengan alasan)</span>
            <span><span style="display:inline-block;width:14px;height:14px;background:#fff;border:1px solid #d1d5db;border-radius:2px;vertical-align:middle;opacity:.5"></span> Tidak Hadir (tanpa keterangan)</span>
        </div>

    </div><!-- /.report-card detail -->

    @elseif($driver && !count($rows))
    <div class="report-card text-center py-5 text-muted">
        <i class="bi bi-calendar-x" style="font-size:2.5rem;opacity:.4"></i>
        <p class="mt-2 mb-0">Tidak ada data absensi untuk periode ini.</p>
    </div>

    @elseif(!$driver)
    <div class="report-card text-center py-5 text-muted">
        <i class="bi bi-person-badge" style="font-size:2.5rem;opacity:.4"></i>
        <p class="mt-2 mb-0">Pilih driver dan periode untuk menampilkan laporan.</p>
    </div>
    @endif

    {{-- Modal preview foto (dipakai oleh semua foto di modal detail presensi,
         supaya buka foto tidak pindah ke tab baru) --}}
    <div class="foto-preview-overlay" id="fotoPreviewOverlay" onclick="tutupFotoPreview(event)"
         style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.85); z-index:2000; align-items:center; justify-content:center; padding:1.5rem;">
        <button type="button" class="foto-preview-close" onclick="tutupFotoPreview(event)"
                style="position:absolute; top:1rem; right:1.2rem; color:#fff; font-size:1.6rem; line-height:1; background:rgba(255,255,255,.12); border:none; width:40px; height:40px; border-radius:50%; cursor:pointer;">&times;</button>
        <img id="fotoPreviewImg" src="" alt="" style="max-width:100%; max-height:85vh; border-radius:10px; box-shadow:0 10px 40px rgba(0,0,0,.5);">
        <div id="fotoPreviewCaption" style="position:absolute; bottom:1.5rem; left:0; right:0; text-align:center; color:#fff; font-size:.8rem; font-weight:600;"></div>
    </div>

</div>
@endsection

@push('scripts')
<script>
// Modal preview foto (buka di overlay, bukan tab baru)
function bukaFotoPreview(src, label) {
    var overlay = document.getElementById('fotoPreviewOverlay');
    if (!overlay) return;
    document.getElementById('fotoPreviewImg').src = src;
    document.getElementById('fotoPreviewCaption').textContent = label || '';
    overlay.style.display = 'flex';
}
function tutupFotoPreview(e) {
    if (e && e.target && e.target.tagName === 'IMG') return;
    var overlay = document.getElementById('fotoPreviewOverlay');
    if (!overlay) return;
    overlay.style.display = 'none';
    document.getElementById('fotoPreviewImg').src = '';
}
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') tutupFotoPreview();
});

// ===== Pilih Basis Perhitungan (Absensi/Kegiatan) — realtime via AJAX =====
// Supaya klik radio tidak reload halaman sama sekali (jadi tidak ada lompat
// scroll ke atas), dan cukup tampilkan toast mengambang "Berhasil memilih".
// Klik radio yang SUDAH terpilih lagi akan MEMBATALKAN pilihan (balik ke
// "belum dipilih" / basis_perhitungan = null) — radio HTML biasa tidak bisa
// di-uncheck sendiri, makanya pakai event "click" (bukan "change") supaya
// klik ulang pada radio yang sama tetap kedeteksi.
window.__basisState = window.__basisState || {};
document.querySelectorAll('.basis-switch-form input[type=radio]').forEach(function (r) {
    var m = r.name.match(/^basis_tampil_(.+)$/);
    if (!m) return;
    var rowId = m[1];
    if (r.checked) window.__basisState[rowId] = r.value;
    else if (!(rowId in window.__basisState)) window.__basisState[rowId] = null;
});

function handleBasisRadioClick(radio) {
    var m     = radio.name.match(/^basis_tampil_(.+)$/);
    var rowId = m ? m[1] : null;
    if (!rowId) return;

    var sudahDipilihIni = window.__basisState[rowId] === radio.value;
    if (sudahDipilihIni) {
        // Klik ulang radio yang sama → batalkan pilihan.
        radio.checked = false;
        kirimBasisAjax(rowId, null, radio);
    } else {
        kirimBasisAjax(rowId, radio.value, radio);
    }
}

function kirimBasisAjax(rowId, basisValue, triggerRadio) {
    // basisValue: 'absensi' | 'kegiatan' | null (null = batalkan/kosongkan)
    var allRadios = document.querySelectorAll('input[name="basis_tampil_' + rowId + '"]');

    if (triggerRadio.dataset.busy === '1') return;
    allRadios.forEach(function (r) { r.dataset.busy = '1'; });
    triggerRadio.blur(); // hilangkan ring fokus bawaan browser begitu diklik

    var form  = triggerRadio.form;
    var token = form.querySelector('input[name="_token"]').value;
    var body  = new FormData();
    body.append('_token', token);
    body.append('basis_perhitungan', basisValue || '');

    fetch(form.action, {
        method: 'POST',
        headers: { 'Accept': 'application/json' },
        body: body,
    })
    .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
            return { ok: res.ok, data: data };
        });
    })
    .then(function (result) {
        allRadios.forEach(function (r) { delete r.dataset.busy; });
        if (!result.ok || !result.data || !result.data.success) {
            var prev = window.__basisState[rowId];
            allRadios.forEach(function (r) { r.checked = (r.value === prev); });
            tampilkanToastBasis(false, (result.data && result.data.message) || 'Gagal menyimpan verifikasi.');
            return;
        }

        window.__basisState[rowId] = basisValue;

        // PENTING: radio Absensi & Kegiatan ada di <form> yang BERBEDA
        // (beda <tr>), jadi exclusivity radio bawaan HTML (same "name")
        // TIDAK berlaku lintas form — browser tidak otomatis meng-uncheck
        // radio lainnya. Makanya harus di-set manual di sini.
        allRadios.forEach(function (r) { r.checked = (basisValue !== null && r.value === basisValue); });

        ['absensi', 'kegiatan'].forEach(function (tipe) {
            document.querySelectorAll('[data-basis-row="' + rowId + '"][data-basis-type="' + tipe + '"]').forEach(function (el) {
                el.classList.remove('basis-sorot', 'basis-redup');
                if (basisValue !== null) {
                    el.classList.add(basisValue === tipe ? 'basis-sorot' : 'basis-redup');
                }
                // basisValue === null → tidak ada class apapun (tampilan normal, belum dipilih)
            });
        });

        if (basisValue === null) {
            tampilkanToastBasis(true, 'Verifikasi dibatalkan.');
        } else {
            tampilkanToastBasis(true, 'Berhasil memilih verifikasi: ' + (basisValue === 'absensi' ? 'Absensi' : 'Kegiatan'));
        }
    })
    .catch(function () {
        allRadios.forEach(function (r) { delete r.dataset.busy; });
        var prev = window.__basisState[rowId];
        allRadios.forEach(function (r) { r.checked = (r.value === prev); });
        tampilkanToastBasis(false, 'Gagal menghubungi server, periksa koneksi.');
    });
}

// Toast mengambang di pojok kanan atas
function tampilkanToastBasis(sukses, pesan) {
    var wrap = document.getElementById('basisToastWrap');
    if (!wrap) {
        wrap = document.createElement('div');
        wrap.id = 'basisToastWrap';
        wrap.style.cssText = 'position:fixed;top:1rem;right:1rem;z-index:3000;display:flex;flex-direction:column;gap:.5rem;';
        document.body.appendChild(wrap);
    }
    var toast = document.createElement('div');
    toast.style.cssText = 'min-width:240px;max-width:320px;padding:.7rem 1rem;border-radius:10px;' +
        'box-shadow:0 8px 24px rgba(0,0,0,.15);font-size:.85rem;font-weight:600;color:#fff;' +
        'display:flex;align-items:center;gap:.5rem;opacity:0;transform:translateX(20px);' +
        'transition:opacity .25s,transform .25s;' +
        (sukses ? 'background:#16a34a;' : 'background:#dc2626;');
    toast.innerHTML = '<i class="fas ' + (sukses ? 'fa-circle-check' : 'fa-circle-exclamation') + '"></i><span>' + pesan + '</span>';
    wrap.appendChild(toast);
    requestAnimationFrame(function () {
        toast.style.opacity = '1';
        toast.style.transform = 'translateX(0)';
    });
    setTimeout(function () {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(20px)';
        setTimeout(function () { toast.remove(); }, 250);
    }, 2500);
}
</script>
@endpush
