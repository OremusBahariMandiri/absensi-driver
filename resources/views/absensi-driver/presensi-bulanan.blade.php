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
                        <th rowspan="2" style="width:80px">Jenis</th>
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
                    @endphp
                    <tr class="{{ $rowClass }}">
                        <td rowspan="{{ $jumlahBaris }}">{{ $i + 1 }}</td>
                        <td rowspan="{{ $jumlahBaris }}">{{ $row['tanggal'] }}</td>
                        <td rowspan="{{ $jumlahBaris }}">{{ $row['hari'] }}</td>

                        {{-- Baris 1: Absensi (check-in / check-out) --}}
                        <td style="color:#1648c0;font-weight:600">{{ $splitBaris ? 'Absensi' : '—' }}</td>
                        <td class="col-efektif">{{ $row['absensi_masuk'] ?? '00.00' }}</td>
                        <td class="col-efektif">{{ $row['absensi_pulang'] ?? ($splitBaris ? '...' : '00.00') }}</td>

                        <td class="col-efektif fw-semibold">
                            {{ $absEfektifJam }}
                        </td>

                        {{-- Jam Lembur (basis Absensi) --}}
                        <td class="col-lembur">
                            {{ $row['absensi_lembur_mulai'] ?? '00.00' }}
                        </td>
                        <td class="col-lembur">
                            {{ $row['absensi_lembur_selesai'] ?? '00.00' }}
                        </td>
                        <td class="col-lembur fw-semibold">
                            {{ $absLemburJam }}
                        </td>

                        {{-- Total Jam (basis Absensi). Kalau ada Abs Tambahan,
                             sel ini digabung (rowspan 2) dengan baris Abs
                             Tambahan di bawah dan nilainya dijumlahkan
                             (Absensi + Abs Tambahan) jadi 1 Total Jam saja. --}}
                        <td class="fw-semibold" rowspan="{{ $adaTambahan ? 2 : 1 }}">
                            @if($adaTambahan)
                                {{ $fmtJam($absTotalMenit + $absTTotalMenit) }}
                                <div class="fw-normal" style="font-size:.68rem;color:#6b7280">{{ $absTotalJam }} + {{ $absTTotalJam }}</div>
                            @else
                                {{ $absTotalJam }}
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
                        {{-- Total Jam digabung ke baris Absensi di atas --}}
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
                             sel ini digabung (rowspan 2) dengan baris Keg
                             Tambahan di bawah dan nilainya dijumlahkan
                             (Kegiatan + Keg Tambahan) jadi 1 Total Jam saja. --}}
                        <td class="fw-semibold" rowspan="{{ $adaTambahan ? 2 : 1 }}">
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
                        <td style="color:#0f766e;font-weight:600">Keg Tambahan</td>
                        <td class="col-efektif">{{ $row['keg_tambahan_mulai'] ?? '00.00' }}</td>
                        <td class="col-efektif">{{ $row['keg_tambahan_selesai'] ?? '...' }}</td>
                        <td class="col-efektif fw-semibold">{{ $kegTEfektifJam }}</td>

                        <td class="col-lembur">{{ $row['keg_tambahan_lembur_mulai'] ?? '00.00' }}</td>
                        <td class="col-lembur">{{ $row['keg_tambahan_lembur_selesai'] ?? '00.00' }}</td>
                        <td class="col-lembur fw-semibold">{{ $kegTLemburJam }}</td>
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
                        <td colspan="4" class="text-left-cell">TOTAL</td>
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
