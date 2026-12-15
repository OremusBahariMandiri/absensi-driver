@extends('layouts.app')

@section('title', 'Upah Presensi Bulanan Driver')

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

    /* ---- Export PDF panel ---- */
    .export-pdf-panel {
        border: 1px solid #e5e7eb; border-radius: 10px; padding: .9rem 1.1rem; background: #f8fafc;
    }
    .export-pdf-title { font-weight: 700; font-size: .88rem; color: #1f2937; }
    .export-pdf-hint { font-size: .78rem; color: #6b7280; margin-bottom: .6rem; }
    .export-pdf-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: .4rem .8rem;
    }
    .export-pdf-grid .form-check { display: flex; align-items: center; gap: .4rem; font-size: .85rem; }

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

    /* Total row */
    .tbl-presensi tfoot td {
        padding: 8px 7px;
        font-weight: 700;
        border: 1px solid #d1d5db;
        background: #f9fafb;
        text-align: center;
    }

    /* Summary cards at bottom */
    .summary-cards {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        margin-top: 1.25rem;
    }
    .summary-card {
        flex: 1;
        min-width: 150px;
        background: #f8fafc;
        border-radius: 8px;
        padding: .9rem 1rem;
        border-left: 4px solid #1a56db;
    }
    .summary-card .label { font-size: .72rem; color: #6b7280; font-weight: 500; }
    .summary-card .value { font-size: 1.05rem; font-weight: 700; color: #111827; margin-top: .15rem; }
    .summary-card.sc-lembur  { border-left-color: #f59e0b; }
    .summary-card.sc-dinas   { border-left-color: #8b5cf6; }
    .summary-card.sc-total   { border-left-color: #10b981; background: #f0fdf4; }

    /* ---- Perhitungan Lembur (seperti form manual HRD, 1 kartu kiri-kanan) ---- */
    .lembur-box {
        border: 2px solid #111827;
        border-radius: 6px;
        padding: 1rem 1.1rem;
    }
    .lembur-box-title {
        font-weight: 700;
        font-size: .9rem;
        text-transform: uppercase;
        margin-bottom: .8rem;
        text-align: center;
    }
    .lembur-cols {
        display: flex;
        gap: 1.5rem;
        flex-wrap: wrap;
    }
    .lembur-col {
        flex: 1;
        min-width: 260px;
    }
    .lembur-col-divider {
        border-left: 1px dashed #d1d5db;
        padding-left: 1.5rem;
    }
    @media (max-width: 576px) {
        .lembur-col-divider {
            border-left: none;
            padding-left: 0;
            border-top: 1px dashed #d1d5db;
            padding-top: 1rem;
        }
    }
    .lembur-col-title {
        font-weight: 600;
        font-size: .8rem;
        color: #374151;
        margin-bottom: .4rem;
    }
    .lembur-row {
        display: grid;
        grid-template-columns: 1fr auto auto;
        gap: .5rem 1rem;
        align-items: center;
        font-size: .8rem;
        padding: .3rem 0;
        border-bottom: 1px dashed #e5e7eb;
    }
    .lembur-label { color: #374151; }
    .lembur-calc  { color: #6b7280; white-space: nowrap; }
    .lembur-amount { font-weight: 600; text-align: right; white-space: nowrap; }
    .lembur-total {
        border-top: 2px solid #111827;
        border-bottom: none;
        margin-top: .3rem;
        padding-top: .5rem;
        font-weight: 700;
    }
    .lembur-grand-total {
        text-align: right;
        font-weight: 700;
        font-size: .95rem;
        margin-top: 1rem;
        padding-top: .8rem;
        border-top: 2px solid #111827;
        color: #065f46;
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
    .sign-box .sign-role { color: #6b7280; font-size: .75rem; margin-top: .25rem; }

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
</style>
@endpush

@section('content')
<div class="report-wrap px-3 py-4">

    {{-- ========= FILTER FORM ========= --}}
    <div class="filter-card">
        <form method="GET" action="{{ route('absensi.report.bulanan') }}" class="row g-3 align-items-end">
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
                <select name="bulan" class="form-select form-select-sm" {{ ($pakaiRentang ?? false) ? 'disabled' : '' }}>
                    @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" @selected($m === $bulan)>
                        {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') ?: \Carbon\Carbon::create()->month($m)->format('F') }}
                    </option>
                    @endforeach
                </select>
                @if($pakaiRentang ?? false)
                    <input type="hidden" name="bulan" value="{{ $bulan }}">
                @endif
            </div>
            <div class="col-sm-3 col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Tahun</label>
                <select name="tahun" class="form-select form-select-sm" {{ ($pakaiRentang ?? false) ? 'disabled' : '' }}>
                    @foreach(range(now()->year - 2, now()->year) as $y)
                    <option value="{{ $y }}" @selected($y === $tahun)>{{ $y }}</option>
                    @endforeach
                </select>
                @if($pakaiRentang ?? false)
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                @endif
            </div>

            <div class="col-12">
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" id="pakaiRentangChk" name="pakai_rentang" value="1"
                        {{ ($pakaiRentang ?? false) ? 'checked' : '' }}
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

            <div id="rentangTanggalWrap" class="col-12 row g-3 {{ ($pakaiRentang ?? false) ? '' : 'd-none' }}">
                <div class="col-sm-4 col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" class="form-control form-control-sm"
                        value="{{ isset($periodeAwal) ? $periodeAwal->format('Y-m-d') : '' }}"
                        {{ ($pakaiRentang ?? false) ? '' : 'disabled' }}>
                </div>
                <div class="col-sm-4 col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" class="form-control form-control-sm"
                        value="{{ isset($periodeAkhir) ? $periodeAkhir->format('Y-m-d') : '' }}"
                        {{ ($pakaiRentang ?? false) ? '' : 'disabled' }}>
                </div>
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm px-4">
                    <i class="bi bi-search me-1"></i> Tampilkan
                </button>
            </div>
            @if($driver && count($rows))
            <div class="col-auto ms-auto d-flex gap-2">
                <a href="{{ route('absensi.report.bulanan.cetak', request()->query()) }}" target="_blank"
                    class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-printer me-1"></i> Cetak
                </a>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#exportPdfPanel">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                </button>
            </div>
            @endif
        </form>

        @if($driver && count($rows))
        <div class="collapse mt-3" id="exportPdfPanel">
            <form method="GET" action="{{ route('absensi.report.bulanan.pdf') }}" target="_blank" class="export-pdf-panel">
                @foreach(request()->except('_token') as $k => $v)
                    @if(!is_null($v))
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endif
                @endforeach
                <div class="export-pdf-title">
                    <i class="bi bi-file-earmark-pdf"></i> Pilih Data yang DIKECUALIKAN dari Export PDF
                </div>
                <div class="export-pdf-hint">Dicentang = bagian tersebut TIDAK ikut diexport.</div>
                <div class="export-pdf-grid">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="exclude_absensi" value="1">
                        <span class="form-check-label">Jenis Absensi</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="exclude_kegiatan" value="1">
                        <span class="form-check-label">Jenis Kegiatan</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="exclude_upah_lembur" value="1">
                        <span class="form-check-label">Upah Lembur</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="exclude_upah_dinas" value="1">
                        <span class="form-check-label">Upah Dinas</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="exclude_lembur_section" value="1">
                        <span class="form-check-label">Section Perhitungan Lembur</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="exclude_jaldis_section" value="1">
                        <span class="form-check-label">Section Perhitungan Jalan Dinas</span>
                    </label>
                </div>
                <button type="submit" class="btn btn-primary btn-sm mt-2">
                    <i class="bi bi-download me-1"></i> Unduh PDF
                </button>
            </form>
        </div>
        @endif
    </div>

    {{-- ================================================================
         MODE REKAP SEMUA DRIVER
    ================================================================ --}}
    @if(isset($rekapSemua))
    @php
        $bulanNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                       7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $grandEfektif = collect($rekapSemua)->sum('efektif_menit');
        $grandLembur  = collect($rekapSemua)->sum('lembur_menit');
        $grandTotal   = collect($rekapSemua)->sum('total_menit');
        $grandUpahL   = collect($rekapSemua)->sum('upah_lembur');
        $grandUpahD   = collect($rekapSemua)->sum('upah_dinas');
        $grandUpah    = collect($rekapSemua)->sum('total_upah');
        $fmtMenit = fn(int $m) => $m > 0 ? sprintf('%dj %02dm', intdiv($m, 60), $m % 60) : '—';
    @endphp
    <div class="report-card">

        <div class="report-header">
            <div class="company-name">OREMUS Group</div>
            <h4>REKAP UPAH PRESENSI BULANAN DRIVER</h4>
            <div class="sub">Periode: @if($pakaiRentang){{ $periodeAwal->format('d/m/Y') }} &ndash; {{ $periodeAkhir->format('d/m/Y') }}@else{{ $bulanNames[$bulan] }} {{ $tahun }}@endif</div>
        </div>

        <div class="table-responsive mt-3">
            <table class="tbl-presensi">
                <thead>
                    <tr>
                        <th rowspan="2" style="width:36px">No</th>
                        <th rowspan="2" style="min-width:140px;text-align:left">Nama Driver</th>
                        <th rowspan="2" style="width:72px">Hari<br>Hadir</th>
                        <th colspan="2" style="background:#1648c0">Jam Kerja</th>
                        <th rowspan="2" style="width:88px">Total Jam</th>
                        <th rowspan="2" style="width:110px;background:#92400e">Upah Lembur</th>
                        <th rowspan="2" style="width:110px;background:#6d28d9">Upah Dinas</th>
                        <th rowspan="2" style="width:120px;background:#065f46">Total Upah</th>
                    </tr>
                    <tr class="sub-head">
                        <th style="width:85px;background:#1e40af">Efektif</th>
                        <th style="width:85px;background:#1e40af">Lembur</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rekapSemua as $i => $item)
                    @php $drv = $item['driver']; @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td style="text-align:left;font-weight:600">
                            {{ $drv->nama_kry }}
                            <br><small class="text-muted fw-normal" style="font-size:.7rem">{{ $drv->nrk_kry ?? '' }}</small>
                        </td>
                        <td>{{ $item['hari_hadir'] }} hari</td>
                        <td class="col-efektif">{{ $fmtMenit($item['efektif_menit']) }}</td>
                        <td class="col-lembur">{{ $fmtMenit($item['lembur_menit']) }}</td>
                        <td class="fw-semibold">{{ $fmtMenit($item['total_menit']) }}</td>
                        <td>
                            @if($item['upah_lembur'] > 0)
                                Rp {{ number_format($item['upah_lembur'], 0, ',', '.') }}
                            @else
                                Rp 0
                            @endif
                        </td>
                        <td style="color:#7c3aed;font-weight:600">
                            @if($item['upah_dinas'] > 0)
                                Rp {{ number_format($item['upah_dinas'], 0, ',', '.') }}
                            @else
                                Rp 0
                            @endif
                        </td>
                        <td style="color:#065f46;font-weight:700">
                            @if($item['total_upah'] > 0)
                                Rp {{ number_format($item['total_upah'], 0, ',', '.') }}
                            @else —
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada driver terdaftar.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr style="background:#1e3a5f;color:#fff">
                        <td colspan="2" style="text-align:left;background:#1e3a5f;color:#fff;border-color:#2d4d7a">
                            <strong>GRAND TOTAL</strong>
                        </td>
                        <td style="background:#1e3a5f;color:#fff;border-color:#2d4d7a">
                            {{ collect($rekapSemua)->sum('hari_hadir') }} hari
                        </td>
                        <td style="background:#1e3a5f;color:#fff;border-color:#2d4d7a">{{ $fmtMenit($grandEfektif) }}</td>
                        <td style="background:#1e3a5f;color:#fff;border-color:#2d4d7a">{{ $fmtMenit($grandLembur) }}</td>
                        <td style="background:#1e3a5f;color:#fff;border-color:#2d4d7a">{{ $fmtMenit($grandTotal) }}</td>
                        <td style="background:#1e3a5f;color:#fff;border-color:#2d4d7a">
                            Rp {{ number_format($grandUpahL, 0, ',', '.') }}
                        </td>
                        <td style="background:#1e3a5f;color:#fff;border-color:#2d4d7a">
                            Rp {{ number_format($grandUpahD, 0, ',', '.') }}
                        </td>
                        <td style="background:#0d2d1c;color:#6ee7b7;font-size:.88rem;border-color:#2d4d7a">
                            Rp {{ number_format($grandUpah, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Summary cards --}}
        <div class="summary-cards mt-4">
            <div class="summary-card">
                <div class="label">Total Jam Efektif</div>
                <div class="value">{{ $fmtMenit($grandEfektif) }}</div>
            </div>
            <div class="summary-card sc-lembur">
                <div class="label">Total Jam Lembur</div>
                <div class="value">{{ $fmtMenit($grandLembur) }}</div>
            </div>
            <div class="summary-card">
                <div class="label">Total Jam Kerja</div>
                <div class="value">{{ $fmtMenit($grandTotal) }}</div>
            </div>
            <div class="summary-card sc-lembur">
                <div class="label">Total Upah Lembur</div>
                <div class="value">Rp {{ number_format($grandUpahL, 0, ',', '.') }}</div>
            </div>
            <div class="summary-card sc-dinas">
                <div class="label">Total Upah Dinas</div>
                <div class="value">Rp {{ number_format($grandUpahD, 0, ',', '.') }}</div>
            </div>
            <div class="summary-card sc-total">
                <div class="label">Total Upah Keseluruhan</div>
                <div class="value">Rp {{ number_format($grandUpah, 0, ',', '.') }}</div>
            </div>
        </div>

        {{-- Signature --}}
        <div class="sign-section">
            <div class="sign-box">
                <div class="sign-label">Diperiksa,</div>
                <div class="sign-name">( _____________________ )</div>
            </div>
            <div class="sign-box">
                <div class="sign-label">Mengetahui,</div>
                <div class="sign-name">( _____________________ )</div>
            </div>
            <div class="sign-box" style="text-align:right">
                <div class="sign-label">{{ $bulanNames[$bulan] }} {{ $tahun }}</div>
                <div class="sign-name">HRD / Administrasi</div>
            </div>
        </div>

    </div><!-- /.report-card rekap -->

    {{-- ================================================================
         MODE DETAIL SATU DRIVER
    ================================================================ --}}
    @elseif($driver && count($rows))
    <div class="report-card">

        {{-- ========= REPORT HEADER ========= --}}
        <div class="report-header">
            <div class="company-name">OREMUS Group</div>
            <h4>LAPORAN UPAH PRESENSI BULANAN DRIVER</h4>
            @php
                $namaBulan = \Carbon\Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y');
                // fallback for untranslated
                $bulanNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                               7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
            @endphp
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

        {{-- ========= SUMMARY CARDS (di atas tabel) ========= --}}
        @php
            $sumEfJam = $summary['efektif_menit'] > 0
                ? sprintf('%dj %02dm', intdiv($summary['efektif_menit'], 60), $summary['efektif_menit'] % 60) : '00.00';
            $sumLemJam = $summary['lembur_menit'] > 0
                ? sprintf('%dj %02dm', intdiv($summary['lembur_menit'], 60), $summary['lembur_menit'] % 60) : '00.00';
            $sumTotJam = $summary['total_menit'] > 0
                ? sprintf('%dj %02dm', intdiv($summary['total_menit'], 60), $summary['total_menit'] % 60) : '00.00';
        @endphp
        <div class="summary-cards mb-4">
            <div class="summary-card">
                <div class="label">Total Jam Efektif</div>
                <div class="value">{{ $sumEfJam }}</div>
            </div>
            <div class="summary-card sc-lembur">
                <div class="label">Total Jam Lembur</div>
                <div class="value">{{ $sumLemJam }}</div>
            </div>
            <div class="summary-card">
                <div class="label">Total Jam Kerja</div>
                <div class="value">{{ $sumTotJam }}</div>
            </div>
            <div class="summary-card sc-lembur">
                <div class="label">Total Upah Lembur</div>
                <div class="value">Rp {{ number_format($summary['upah_lembur'], 0, ',', '.') }}</div>
            </div>
            <div class="summary-card sc-dinas">
                <div class="label">Total Upah Dinas</div>
                <div class="value">Rp {{ number_format($summary['upah_dinas'], 0, ',', '.') }}</div>
            </div>
            <div class="summary-card sc-total">
                <div class="label">Total Upah Keseluruhan</div>
                <div class="value">Rp {{ number_format($summary['total_upah'], 0, ',', '.') }}</div>
            </div>
        </div>

        {{-- ========= PRESENSI TABLE ========= --}}
        <div class="table-responsive">
            <table class="tbl-presensi">
                <thead>
                    <tr>
                        <th rowspan="2" style="width:32px">No</th>
                        <th rowspan="2" style="width:80px">Tanggal</th>
                        <th rowspan="2" style="width:68px">Hari</th>
                        <th rowspan="2" style="width:80px">Jenis</th>
                        <th colspan="3" style="background:#1648c0">Jam Efektif</th>
                        <th colspan="3" style="background:#b45309">Jam Lembur</th>
                        <th rowspan="2" style="width:70px">Total Jam</th>
                        <th rowspan="2" style="width:90px">Upah Lembur</th>
                        <th rowspan="2" style="width:90px">Upah Dinas</th>
                        <th rowspan="2" style="min-width:120px">Keterangan</th>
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
                        $absEfektifJam = $fmtJam($row['absensi_efektif_menit']);
                        $absLemburJam  = $fmtJam($row['absensi_lembur_menit']);
                        $absTotalMenit = $row['absensi_efektif_menit'] + $row['absensi_lembur_menit'];
                        $absTotalJam   = $fmtJam($absTotalMenit);

                        // Baris "Keg Tambahan" (basis: wktu_mul_keg/wktu_sel_keg milik
                        // sesi absensi tambahan saja)
                        $kegTEfektifJam = $fmtJam($row['keg_tambahan_efektif_menit']);
                        $kegTLemburJam  = $fmtJam($row['keg_tambahan_lembur_menit']);
                        $kegTTotalMenit = $row['keg_tambahan_efektif_menit'] + $row['keg_tambahan_lembur_menit'];

                        // Baris "Abs Tambahan" (basis: wktu_mul_abs/wktu_sel_abs milik
                        // sesi absensi tambahan saja)
                        $absTEfektifJam = $fmtJam($row['abs_tambahan_efektif_menit']);
                        $absTLemburJam  = $fmtJam($row['abs_tambahan_lembur_menit']);
                        $absTTotalMenit = $row['abs_tambahan_efektif_menit'] + $row['abs_tambahan_lembur_menit'];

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
                        // hari itu ada sesi absensi tambahan. Upah Lembur/Dinas &
                        // Keterangan tetap 1 nilai per hari (rowspan).
                        $splitBaris  = $row['has_absensi'];
                        $adaTambahan = $row['has_absensi_tambahan'];
                        $jumlahBaris = $splitBaris ? ($adaTambahan ? 4 : 2) : 1;
                    @endphp
                    <tr class="{{ $rowClass }}">
                        <td rowspan="{{ $jumlahBaris }}">{{ $i + 1 }}</td>
                        <td rowspan="{{ $jumlahBaris }}">{{ $row['tanggal'] }}</td>
                        <td rowspan="{{ $jumlahBaris }}">{{ $row['hari'] }}</td>

                        {{-- Baris 1: Absensi (check-in / check-out) --}}
                        <td style="color:#1648c0;font-weight:600">{{ $splitBaris ? 'Absensi' : '—' }}</td>
                        <td class="col-efektif">{{ $row['absensi_masuk'] ?? '00.00' }}</td>
                        <td class="col-efektif">{{ $row['absensi_pulang'] ?? ($splitBaris ? '...' : '00.00') }}</td>
                        <td class="col-efektif fw-semibold">{{ $absEfektifJam }}</td>

                        {{-- Jam Lembur (basis Absensi) --}}
                        <td class="col-lembur">{{ $row['absensi_lembur_mulai'] ?? '00.00' }}</td>
                        <td class="col-lembur">{{ $row['absensi_lembur_selesai'] ?? '00.00' }}</td>
                        <td class="col-lembur fw-semibold">{{ $absLemburJam }}</td>

                        {{-- Total Jam (basis Absensi). Kalau ada Abs Tambahan, sel
                             ini digabung (rowspan 2) dgn baris Abs Tambahan &
                             dijumlahkan (Absensi + Abs Tambahan). --}}
                        <td class="fw-semibold" rowspan="{{ $adaTambahan ? 2 : 1 }}">
                            @if($adaTambahan)
                                {{ $fmtJam($absTotalMenit + $absTTotalMenit) }}
                                <div class="fw-normal" style="font-size:.68rem;color:#6b7280">{{ $absTotalJam }} + {{ $fmtJam($absTTotalMenit) }}</div>
                            @else
                                {{ $absTotalJam }}
                            @endif
                        </td>

                        {{-- Upah Lembur (basis Absensi) — sudah dihitung gabungan
                             (normal + tambahan) dari 1 master lembur yang sama,
                             jadi sel ini digabung (rowspan 2) dgn Abs Tambahan. --}}
                        <td rowspan="{{ $adaTambahan ? 2 : 1 }}">
                            @if($row['absensi_upah_lembur'] > 0)
                                Rp {{ number_format($row['absensi_upah_lembur'], 0, ',', '.') }}
                            @else
                                Rp 0
                            @endif
                        </td>

                        {{-- Upah Dinas (1 nilai per hari) --}}
                        <td rowspan="{{ $jumlahBaris }}">
                            @if($row['upah_dinas'] > 0)
                                <span style="color:#7c3aed;font-weight:600">
                                    Rp {{ number_format($row['upah_dinas'], 0, ',', '.') }}
                                </span>
                            @else
                                <span style="color:#7c3aed;font-weight:600">Rp 0</span>
                            @endif
                        </td>

                        {{-- Keterangan (1 nilai per hari) --}}
                        <td class="text-left-cell" style="color:#374151" rowspan="{{ $jumlahBaris }}">
                            @if(!$row['has_absensi'] && $row['is_izin'])
                                <span style="color:#c2410c;font-weight:600">Izin</span>
                                &nbsp;· {{ $row['izin_alasan'] }}
                            @elseif(!$row['is_hari_kerja'] && $row['has_absensi'])
                                <span style="color:#b45309">Lembur Hari Libur</span>
                                @if($row['keterangan'])
                                    &nbsp;· {{ $row['keterangan'] }}
                                @endif
                            @else
                                {{ $row['keterangan'] ?: ($row['has_absensi'] ? '' : '—') }}
                            @endif
                            @if($adaTambahan && $row['keterangan_tambahan'])
                                <br><span style="color:#0f766e;font-weight:600">Tambahan</span>
                                &nbsp;· {{ $row['keterangan_tambahan'] }}
                            @endif
                        </td>
                    </tr>
                    @if($adaTambahan)
                    {{-- Baris 2: Abs Tambahan (check-in / check-out sesi tambahan) --}}
                    <tr class="{{ $rowClass }}">
                        <td style="color:#0f766e;font-weight:600">Abs Tambahan</td>
                        <td class="col-efektif">{{ $row['abs_tambahan_masuk'] ?? '00.00' }}</td>
                        <td class="col-efektif">{{ $row['abs_tambahan_pulang'] ?? '...' }}</td>
                        <td class="col-efektif fw-semibold">{{ $absTEfektifJam }}</td>

                        <td class="col-lembur">{{ $row['abs_tambahan_lembur_mulai'] ?? '00.00' }}</td>
                        <td class="col-lembur">{{ $row['abs_tambahan_lembur_selesai'] ?? '00.00' }}</td>
                        <td class="col-lembur fw-semibold">{{ $absTLemburJam }}</td>
                        {{-- Total Jam & Upah Lembur digabung ke baris Absensi di atas --}}
                    </tr>
                    @endif
                    @if($splitBaris)
                    {{-- Baris 3: Kegiatan (mulai / selesai kerja) --}}
                    <tr class="{{ $rowClass }}">
                        <td style="color:#92400e;font-weight:600">Kegiatan</td>
                        <td class="col-efektif">{{ $row['kegiatan_mulai'] ?? '00.00' }}</td>
                        <td class="col-efektif">{{ $row['kegiatan_selesai'] ?? '...' }}</td>
                        <td class="col-efektif fw-semibold">{{ $efektifJam }}</td>

                        {{-- Jam Lembur (basis Kegiatan) --}}
                        <td class="col-lembur">{{ $row['lembur_mulai'] ?? '00.00' }}</td>
                        <td class="col-lembur">{{ $row['lembur_selesai'] ?? '00.00' }}</td>
                        <td class="col-lembur fw-semibold">{{ $lemburJam }}</td>

                        {{-- Total Jam (basis Kegiatan). Kalau ada Keg Tambahan,
                             sel ini digabung (rowspan 2) & dijumlahkan (Kegiatan
                             + Keg Tambahan). --}}
                        <td class="fw-semibold" rowspan="{{ $adaTambahan ? 2 : 1 }}">
                            @if($adaTambahan)
                                {{ $fmtJam($totalMenit + $kegTTotalMenit) }}
                                <div class="fw-normal" style="font-size:.68rem;color:#6b7280">{{ $totalJam }} + {{ $fmtJam($kegTTotalMenit) }}</div>
                            @else
                                {{ $totalJam }}
                            @endif
                        </td>

                        {{-- Upah Lembur (basis Kegiatan, RESMI) — sudah dihitung
                             gabungan (normal + tambahan) dari 1 master lembur yg
                             sama, jadi sel ini digabung (rowspan 2) dgn Keg
                             Tambahan supaya tidak terlihat seolah dobel. --}}
                        <td rowspan="{{ $adaTambahan ? 2 : 1 }}">
                            @if($row['upah_lembur'] > 0)
                                Rp {{ number_format($row['upah_lembur'], 0, ',', '.') }}
                            @else
                                Rp 0
                            @endif
                        </td>
                    </tr>
                    @endif
                    @if($adaTambahan)
                    {{-- Baris 4: Keg Tambahan (mulai / selesai kerja sesi tambahan) --}}
                    <tr class="{{ $rowClass }}">
                        <td style="color:#0f766e;font-weight:600">Keg Tambahan</td>
                        <td class="col-efektif">{{ $row['keg_tambahan_mulai'] ?? '00.00' }}</td>
                        <td class="col-efektif">{{ $row['keg_tambahan_selesai'] ?? '...' }}</td>
                        <td class="col-efektif fw-semibold">{{ $kegTEfektifJam }}</td>

                        <td class="col-lembur">{{ $row['keg_tambahan_lembur_mulai'] ?? '00.00' }}</td>
                        <td class="col-lembur">{{ $row['keg_tambahan_lembur_selesai'] ?? '00.00' }}</td>
                        <td class="col-lembur fw-semibold">{{ $kegTLemburJam }}</td>
                        {{-- Total Jam & Upah Lembur digabung ke baris Kegiatan di atas --}}
                    </tr>
                    @endif
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-left-cell">TOTAL</td>
                        <td class="col-efektif" colspan="2">—</td>
                        <td class="col-efektif">{{ $sumEfJam }}</td>
                        <td class="col-lembur" colspan="2">—</td>
                        <td class="col-lembur">{{ $sumLemJam }}</td>
                        <td>{{ $sumTotJam }}</td>
                        <td>Rp {{ number_format($summary['upah_lembur'], 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($summary['upah_dinas'], 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- ========= PERHITUNGAN LEMBUR & JALAN DINAS ========= --}}
        @php
            $totalRincianPerJam     = collect($rincianLemburPerJam)->sum('subtotal');
            $totalRincianHariLibur  = collect($rincianLemburHariLibur)->sum('subtotal');
            $grandTotalLembur       = $totalRincianPerJam + $totalRincianHariLibur;
            $totalRincianJalanDinas = collect($rincianJalanDinas ?? [])->sum('subtotal');
        @endphp
        <div class="row g-3 mt-4">
            <div class="col-md-6">
                <div class="lembur-box h-100">
                    <div class="lembur-box-title">Perhitungan Lembur</div>

                    <div class="lembur-cols">
                        <div class="lembur-col">
                            <div class="lembur-col-title">Lembur Per Jam</div>
                            @forelse($rincianLemburPerJam as $r)
                            <div class="lembur-row">
                                <span class="lembur-label">{{ $r['nama'] }}</span>
                                <span class="lembur-calc">
                                    Rp {{ number_format($r['nominal'], 0, ',', '.') }} &times; {{ $r['jumlah'] }}
                                </span>
                                <span class="lembur-amount">Rp {{ number_format($r['subtotal'], 0, ',', '.') }}</span>
                            </div>
                            @empty
                            <div class="lembur-row text-muted"><span>Belum ada master data Lembur Per Jam.</span></div>
                            @endforelse
                            <div class="lembur-row lembur-total">
                                <span class="lembur-label">TOTAL</span>
                                <span></span>
                                <span class="lembur-amount">Rp {{ number_format($totalRincianPerJam, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div class="lembur-col lembur-col-divider">
                            <div class="lembur-col-title">Lembur Hari Libur</div>
                            @forelse($rincianLemburHariLibur as $r)
                            <div class="lembur-row">
                                <span class="lembur-label">{{ $r['nama'] }}</span>
                                <span class="lembur-calc">
                                    Rp {{ number_format($r['nominal'], 0, ',', '.') }} &times; {{ $r['jumlah'] }}
                                </span>
                                <span class="lembur-amount">Rp {{ number_format($r['subtotal'], 0, ',', '.') }}</span>
                            </div>
                            @empty
                            <div class="lembur-row text-muted"><span>Belum ada master data Lembur Hari Libur.</span></div>
                            @endforelse
                            <div class="lembur-row lembur-total">
                                <span class="lembur-label">TOTAL</span>
                                <span></span>
                                <span class="lembur-amount">Rp {{ number_format($totalRincianHariLibur, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="lembur-grand-total">
                        TOTAL KESELURUHAN LEMBUR &nbsp; : &nbsp; Rp {{ number_format($grandTotalLembur, 0, ',', '.') }}
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="lembur-box h-100">
                    <div class="lembur-box-title">Perhitungan Jalan Dinas</div>

                    <div class="lembur-cols">
                        <div class="lembur-col">
                            <div class="lembur-col-title">Jalan Dinas</div>
                            @forelse($rincianJalanDinas ?? [] as $r)
                            <div class="lembur-row">
                                <span class="lembur-label">{{ $r['nama'] }}</span>
                                <span class="lembur-calc">
                                    Rp {{ number_format($r['nominal'], 0, ',', '.') }} &times; {{ $r['jumlah'] }}
                                </span>
                                <span class="lembur-amount">Rp {{ number_format($r['subtotal'], 0, ',', '.') }}</span>
                            </div>
                            @empty
                            <div class="lembur-row text-muted"><span>Belum ada master data Jalan Dinas.</span></div>
                            @endforelse
                            <div class="lembur-row lembur-total">
                                <span class="lembur-label">TOTAL</span>
                                <span></span>
                                <span class="lembur-amount">Rp {{ number_format($totalRincianJalanDinas, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="lembur-grand-total">
                        TOTAL KESELURUHAN JALAN DINAS &nbsp; : &nbsp; Rp {{ number_format($totalRincianJalanDinas, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>

        {{-- ========= LEGEND ========= --}}
        <div class="d-flex flex-wrap gap-3 mt-3" style="font-size:.75rem;color:#6b7280">
            <span><span style="display:inline-block;width:14px;height:14px;background:#fff7ed;border:1px solid #d97706;border-radius:2px;vertical-align:middle"></span> Hari Libur</span>
            <span><span style="display:inline-block;width:14px;height:14px;background:#fefce8;border:1px solid #ca8a04;border-radius:2px;vertical-align:middle"></span> Lembur Hari Libur</span>
            <span><span style="display:inline-block;width:14px;height:14px;background:#fff;border:1px solid #d1d5db;border-radius:2px;vertical-align:middle;opacity:.5"></span> Tidak Hadir</span>
        </div>

        {{-- ========= SIGNATURE ========= --}}
        <div class="sign-section">
            <div class="sign-box">
                <div class="sign-label">Driver,</div>
                <div class="sign-name">{{ $driver->nama_kry }}</div>
                <div class="sign-role">Driver</div>
            </div>
            <div class="sign-box">
                <div class="sign-label">&nbsp;</div>
                <div class="sign-name">( _____________________ )</div>
                <div class="sign-role">General Affair</div>
            </div>
            <div class="sign-box">
                <div class="sign-label">&nbsp;</div>
                <div class="sign-name">( _____________________ )</div>
                <div class="sign-role">Manajer Kesekretariatan</div>
            </div>
        </div>
        <div class="text-muted small mt-2">
            <i class="bi bi-info-circle me-1"></i> Gunakan tombol "Cetak / Export PDF" di atas untuk versi cetak yang bisa diisi nama penandatangan.
        </div>

    </div><!-- /.report-card detail -->

    @elseif(!isset($rekapSemua) && $driver && !count($rows))
    <div class="report-card text-center py-5 text-muted">
        <i class="bi bi-calendar-x" style="font-size:2.5rem;opacity:.4"></i>
        <p class="mt-2 mb-0">Tidak ada data absensi untuk periode ini.</p>
    </div>

    @elseif(!isset($rekapSemua) && !$driver)
    <div class="report-card text-center py-5 text-muted">
        <i class="bi bi-person-badge" style="font-size:2.5rem;opacity:.4"></i>
        <p class="mt-2 mb-0">Pilih driver dan periode untuk menampilkan laporan.</p>
    </div>
    @endif

</div>
@endsection
