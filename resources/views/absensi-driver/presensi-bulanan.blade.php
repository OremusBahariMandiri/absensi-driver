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
                <select name="bulan" class="form-select form-select-sm">
                    @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" @selected($m === $bulan)>
                        {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') ?: \Carbon\Carbon::create()->month($m)->format('F') }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-3 col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Tahun</label>
                <select name="tahun" class="form-select form-select-sm">
                    @foreach(range(now()->year - 2, now()->year) as $y)
                    <option value="{{ $y }}" @selected($y === $tahun)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm px-4">
                    <i class="bi bi-search me-1"></i> Tampilkan
                </button>
            </div>
            @if($driver && count($rows))
            <div class="col-auto ms-auto">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Cetak
                </button>
            </div>
            @endif
        </form>
    </div>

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
            <div class="sub">Periode: {{ $bulanNames[$bulan] }} {{ $tahun }}</div>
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
                        <th colspan="3" style="background:#1648c0">Jam Efektif</th>
                        <th colspan="3" style="background:#b45309">Jam Lembur</th>
                        <th rowspan="2" style="width:70px">Total Jam</th>
                        <th rowspan="2" style="min-width:160px">Keterangan</th>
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
                        $efektifJam = $row['efektif_menit'] > 0
                            ? sprintf('%dj %02dm', intdiv($row['efektif_menit'], 60), $row['efektif_menit'] % 60)
                            : '00.00';
                        $lemburJam = $row['lembur_menit'] > 0
                            ? sprintf('%dj %02dm', intdiv($row['lembur_menit'], 60), $row['lembur_menit'] % 60)
                            : '00.00';
                        $totalMenit = $row['efektif_menit'] + $row['lembur_menit'];
                        $totalJam   = $totalMenit > 0
                            ? sprintf('%dj %02dm', intdiv($totalMenit, 60), $totalMenit % 60)
                            : '00.00';

                        // Row styling
                        $rowClass = '';
                        if (!$row['is_hari_kerja'] && !$row['has_absensi']) {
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

                        {{-- Jam Efektif --}}
                        <td class="col-efektif">
                            {{ $row['efektif_masuk'] ?? '—' }}
                        </td>
                        <td class="col-efektif">
                            {{ $row['efektif_pulang'] ?? '—' }}
                        </td>
                        <td class="col-efektif fw-semibold">
                            {{ $row['efektif_menit'] > 0 ? $efektifJam : '—' }}
                        </td>

                        {{-- Jam Lembur --}}
                        <td class="col-lembur">
                            {{ $row['lembur_mulai'] ?? '—' }}
                        </td>
                        <td class="col-lembur">
                            {{ $row['lembur_selesai'] ?? '—' }}
                        </td>
                        <td class="col-lembur fw-semibold">
                            {{ $row['lembur_menit'] > 0 ? $lemburJam : '—' }}
                        </td>

                        {{-- Total Jam --}}
                        <td class="fw-semibold">
                            {{ $totalMenit > 0 ? $totalJam : '—' }}
                        </td>

                        {{-- Keterangan --}}
                        <td class="text-left-cell" style="color:#374151">
                            @if(!$row['is_hari_kerja'] && !$row['has_absensi'])
                                <span style="color:#d97706;font-weight:600">
                                    <i class="bi bi-moon-stars-fill me-1" style="font-size:.7rem"></i>
                                    {{ $row['keterangan'] }}
                                </span>
                            @elseif(!$row['is_hari_kerja'] && $row['has_absensi'])
                                <span style="color:#b45309">Lembur Hari Libur</span>
                                @if($row['keterangan'])
                                    &nbsp;· {{ $row['keterangan'] }}
                                @endif
                            @else
                                {{ $row['keterangan'] ?: ($row['has_absensi'] ? '' : '—') }}
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    @php
                        $sumEfJam = $summary['efektif_menit'] > 0
                            ? sprintf('%dj %02dm', intdiv($summary['efektif_menit'], 60), $summary['efektif_menit'] % 60) : '—';
                        $sumLemJam = $summary['lembur_menit'] > 0
                            ? sprintf('%dj %02dm', intdiv($summary['lembur_menit'], 60), $summary['lembur_menit'] % 60) : '—';
                        $sumTotJam = $summary['total_menit'] > 0
                            ? sprintf('%dj %02dm', intdiv($summary['total_menit'], 60), $summary['total_menit'] % 60) : '—';
                    @endphp
                    <tr>
                        <td colspan="3" class="text-left-cell">TOTAL</td>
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

</div>
@endsection
