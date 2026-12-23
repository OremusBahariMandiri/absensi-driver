<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Approval - {{ $pengajuan->nama_pengajuan ?: ($pengajuan->driver->nama_kry ?? '-') }}</title>
<style>
    * { box-sizing: border-box; }
    body {
        font-family: 'DejaVu Sans', sans-serif;
        color: #111827;
        font-size: 10.5px;
        margin: 0;
    }

    /* ---- Letterhead ---- */
    .letterhead { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    .letterhead td { vertical-align: middle; padding: 0; }
    .letterhead .logo-cell { width: 54px; }
    .letterhead .logo-cell img { width: 48px; height: 48px; }
    .letterhead .co-name { font-size: 15px; font-weight: 700; color: #1a56db; letter-spacing: .02em; }
    .letterhead .co-sub { font-size: 9.5px; color: #475569; }
    .letterhead .doc-meta { text-align: right; font-size: 9px; color: #64748b; line-height: 1.5; }
    .hr-thick { border-top: 2.5px solid #1a56db; border-bottom: 1px solid #94a3b8; height: 0; font-size: 0; margin: 0 0 10px; }

    .doc-title { text-align: center; font-size: 13.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #0f172a; margin: 2px 0 10px; }
    .verified-note { text-align: center; font-size: 9px; color: #059669; font-weight: 700; margin: -6px 0 10px; }

    /* ---- Kop info table ---- */
    .kop-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .kop-table td { border: 1px solid #cbd5e1; padding: 5px 8px; font-size: 10px; }
    .kop-table .lbl { background: #f1f5f9; font-weight: 700; color: #334155; width: 110px; }
    .kop-table .val { width: 280px; }

    /* ---- Stat summary table ---- */
    .stat-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .stat-table td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: center; }
    .stat-table .lbl { font-size: 8px; color: #64748b; font-weight: 700; text-transform: uppercase; }
    .stat-table .val { font-size: 11px; font-weight: 700; color: #0f172a; padding-top: 2px; }

    /* ---- Presensi table ---- */
    .section-title { font-size: 11px; font-weight: 700; color: #1a56db; text-transform: uppercase; margin: 12px 0 5px; padding-bottom: 3px; border-bottom: 1px solid #cbd5e1; }
    .tbl-presensi { width: 100%; border-collapse: collapse; font-size: 8.7px; margin-bottom: 4px; }
    .tbl-presensi th, .tbl-presensi td { border: 1px solid #94a3b8; padding: 3px 3px; text-align: center; vertical-align: middle; }
    .tbl-presensi thead th { background: #1a56db; color: #fff; font-weight: 700; }
    .tbl-presensi thead tr.sub-head th { background: #2563eb; }
    .tbl-presensi tfoot td { background: #e2e8f0; font-weight: 700; }
    .tbl-presensi .text-left-cell { text-align: left; }
    .tbl-presensi .col-efektif { background: #eff6ff; }
    .tbl-presensi .col-lembur { background: #fffbeb; }
    /* Warna disamakan dengan halaman share-report.blade.php (HTML) & Presensi Bulanan */
    .tbl-presensi tr.row-libur td { background: #fff7ed; color: #92400e; }
    .tbl-presensi tr.row-lembur-libur td { background: #fefce8; }
    .tbl-presensi tr.row-libur-nasional td { background: #dcfce7; color: #15803d; }
    .tbl-presensi tr.row-kosong td { color: #9ca3af; }

    /* ---- Lembur / Jaldis calculation ---- */
    .calc-outer { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    .calc-outer > tr > td { vertical-align: top; width: 50%; padding: 0 4px 0 0; }
    .calc-outer > tr > td:last-child { padding: 0 0 0 4px; }
    .calc-box { border: 1px solid #cbd5e1; border-radius: 0; width: 100%; }
    .calc-box-title { background: #1e293b; color: #fff; font-weight: 700; font-size: 9.5px; padding: 5px 8px; text-transform: uppercase; }
    .calc-table { width: 100%; border-collapse: collapse; font-size: 9px; }
    .calc-table td { border-bottom: 1px solid #e2e8f0; padding: 3px 8px; }
    .calc-table td.a { color: #334155; }
    .calc-table td.b { text-align: center; color: #64748b; white-space: nowrap; }
    .calc-table td.c { text-align: right; font-weight: 700; white-space: nowrap; }
    .calc-table tr.total td { background: #f1f5f9; font-weight: 700; border-top: 1.5px solid #94a3b8; }
    .calc-grand { background: #1a56db; color: #fff; font-weight: 700; font-size: 9.5px; padding: 5px 8px; text-align: right; }

    /* ---- Signature / TTE ---- */
    .sign-table { width: 100%; border-collapse: collapse; }
    .sign-table td { border: 1px solid #cbd5e1; padding: 8px 6px; text-align: center; vertical-align: top; width: 33.33%; }
    .sign-role { font-weight: 700; font-size: 9.5px; color: #1a56db; margin-bottom: 2px; }
    .sign-person { font-size: 10px; font-weight: 700; color: #0f172a; margin-bottom: 5px; }
    .sign-verified { color: #059669; font-weight: 700; font-size: 8.7px; margin-top: 3px; }
    .sign-time { font-size: 8.3px; color: #64748b; margin-top: 1px; }
    .sign-table td.is-ok { background: #f0fdf4; }

    .doc-footer { margin-top: 14px; padding-top: 6px; border-top: 1px solid #cbd5e1; font-size: 8px; color: #94a3b8; text-align: center; }

    .page-break { page-break-before: always; }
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

    // Logo di-embed sebagai data URI (lebih aman untuk dompdf daripada memanggil asset()/URL publik).
    $logoDataUri = null;
    try {
        $logoPath = public_path('images/logo-obm.webp');
        if (is_file($logoPath) && function_exists('imagecreatefromwebp')) {
            $im = @imagecreatefromwebp($logoPath);
            if ($im) {
                ob_start();
                imagepng($im);
                $png = ob_get_clean();
                imagedestroy($im);
                $logoDataUri = 'data:image/png;base64,' . base64_encode($png);
            }
        }
    } catch (\Throwable $e) {
        $logoDataUri = null;
    }
@endphp

{{-- ========= KOP SURAT / LETTERHEAD ========= --}}
<table class="letterhead">
    <tr>
        @if($logoDataUri)
        <td class="logo-cell"><img src="{{ $logoDataUri }}" alt="Logo"></td>
        @endif
        <td>
            <div class="co-name">OREMUS GROUP</div>
            <div class="co-sub">Laporan Approval Presensi &amp; Upah Driver</div>
        </td>
        <td class="doc-meta">
            No. Pengajuan: {{ $pengajuan->id_kode }}<br>
            Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB
        </td>
    </tr>
</table>
<div class="hr-thick"></div>

<div class="doc-title">Laporan Approval Presensi Driver</div>
<div class="verified-note">&#10003; Seluruh tahap approval telah disetujui (ACC) secara elektronik</div>

{{-- ========= KOP INFO ========= --}}
<table class="kop-table">
    <tr>
        <td class="lbl">Nama Driver</td>
        <td class="val">{{ $snap['driver_nama'] }} @if($snap['driver_nrk'] ?? null) ({{ $snap['driver_nrk'] }}) @endif</td>
        <td class="lbl">Periode</td>
        <td class="val">{{ $periodeText }}</td>
    </tr>
    <tr>
        <td class="lbl">Nama Pengajuan</td>
        <td class="val">{{ $pengajuan->nama_pengajuan ?: '-' }}</td>
        <td class="lbl">Tahun</td>
        <td class="val">{{ $periodeAkhirC->year }}</td>
    </tr>
</table>

{{-- ========= RINGKASAN STATISTIK ========= --}}
<table class="stat-table">
    <tr>
        <td><div class="lbl">Jam Efektif Absensi</div><div class="val">{{ $fmtJam($snap['total_absensi_efektif_menit'] ?? 0) }}</div></td>
        <td><div class="lbl">Jam Lembur Absensi</div><div class="val">{{ $fmtJam($snap['total_absensi_lembur_menit'] ?? 0) }}</div></td>
        <td><div class="lbl">Jam Efektif Kegiatan</div><div class="val">{{ $fmtJam($snap['summary']['efektif_menit'] ?? 0) }}</div></td>
        <td><div class="lbl">Jam Lembur Kegiatan</div><div class="val">{{ $fmtJam($snap['summary']['lembur_menit'] ?? 0) }}</div></td>
        @if(array_key_exists('total_km_tempuh', $snap))
        <td><div class="lbl">Jarak Tempuh</div><div class="val">{{ number_format($snap['total_km_tempuh'], 1, ',', '.') }} km</div></td>
        @endif
        @if(array_key_exists('total_bbm_terpakai', $snap))
        <td><div class="lbl">Pemakaian BBM</div><div class="val">{{ $snap['total_bbm_terpakai'] }}%</div></td>
        @endif
        @if(array_key_exists('total_etoll_terpakai', $snap))
        <td><div class="lbl">Pemakaian E-Toll</div><div class="val">{{ $fmtRp($snap['total_etoll_terpakai']) }}</div></td>
        @endif
        @if(array_key_exists('jumlah_izin', $snap))
        <td><div class="lbl">Jumlah Izin</div><div class="val">{{ $snap['jumlah_izin'] }} hari</div></td>
        @endif
        @if(array_key_exists('jumlah_jaldis', $snap))
        <td><div class="lbl">Jumlah Jaldis</div><div class="val">{{ $snap['jumlah_jaldis'] }} kali</div></td>
        @endif
    </tr>
</table>

{{-- ========= TABEL PRESENSI ========= --}}
<div class="section-title">Rincian Presensi Harian</div>
<table class="tbl-presensi">
    <thead>
        <tr>
            <th rowspan="2" style="width:20px">No</th>
            <th rowspan="2" style="width:50px">Tanggal</th>
            <th rowspan="2" style="width:40px">Hari</th>
            <th colspan="3">Jam Efektif</th>
            <th colspan="3">Jam Lembur</th>
            <th rowspan="2" style="width:44px">Total Jam</th>
            <th rowspan="2" style="width:56px">Upah Lembur</th>
            <th rowspan="2" style="width:56px">Upah Dinas</th>
            <th rowspan="2">Keterangan</th>
        </tr>
        <tr class="sub-head">
            <th style="width:34px">Masuk</th>
            <th style="width:34px">Pulang</th>
            <th style="width:32px">Jumlah</th>
            <th style="width:34px">Mulai</th>
            <th style="width:34px">Selesai</th>
            <th style="width:32px">Jumlah</th>
        </tr>
    </thead>
    <tbody>
        @foreach($snap['rows'] as $i => $row)
        @php
            // 1 baris per hari, mengikuti basis yang sudah diverifikasi di
            // Presensi Bulanan ($row['basis_perhitungan']).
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

            <td class="text-left-cell">
                @if(!$row['is_hari_kerja'] && $row['has_absensi'])
                    <span style="color:#b45309">Lembur Hari Libur</span>@if($row['keterangan']) &middot; {{ $row['keterangan'] }}@endif
                @else
                    {{ $row['keterangan'] ?: ($row['has_absensi'] ? '' : '—') }}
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

{{-- ========= LEGEND WARNA ========= --}}
<table style="width:100%;border-collapse:collapse;margin:3px 0 8px;font-size:7.5px;color:#6b7280;">
    <tr>
        <td style="border:none;padding:1px 4px;white-space:nowrap;">
            <span style="display:inline-block;width:8px;height:8px;background:#fff7ed;border:1px solid #d97706;"></span>
            Hari Libur (tidak masuk)
        </td>
        <td style="border:none;padding:1px 4px;white-space:nowrap;">
            <span style="display:inline-block;width:8px;height:8px;background:#fefce8;border:1px solid #ca8a04;"></span>
            Lembur Hari Libur
        </td>
        <td style="border:none;padding:1px 4px;white-space:nowrap;">
            <span style="display:inline-block;width:8px;height:8px;background:#dcfce7;border:1px solid #16a34a;"></span>
            Hari Libur Nasional
        </td>
        <td style="border:none;padding:1px 4px;white-space:nowrap;">
            <span style="display:inline-block;width:8px;height:8px;background:#fee2e2;border:1px solid #dc2626;"></span>
            Izin
        </td>
        <td style="border:none;padding:1px 4px;white-space:nowrap;">
            <span style="display:inline-block;width:8px;height:8px;background:#fff;border:1px solid #d1d5db;"></span>
            Tidak Hadir
        </td>
    </tr>
</table>

{{-- ========= PERHITUNGAN LEMBUR & JALAN DINAS ========= --}}
<div class="section-title">Perhitungan Lembur &amp; Jalan Dinas</div>
<table class="calc-outer">
    <tr>
        <td>
            <table class="calc-box">
                <tr><td class="calc-box-title">Perhitungan Lembur</td></tr>
                <tr><td>
                    <table class="calc-table">
                        @forelse($snap['rincian_lembur_per_jam'] ?? [] as $r)
                        <tr>
                            <td class="a">{{ $r['nama'] }}</td>
                            <td class="b">Rp {{ number_format($r['nominal'], 0, ',', '.') }} &times; {{ $r['jumlah'] }}</td>
                            <td class="c">Rp {{ number_format($r['subtotal'], 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" style="color:#94a3b8">Tidak ada data lembur per jam.</td></tr>
                        @endforelse
                        <tr class="total">
                            <td class="a">Subtotal Lembur Per Jam</td><td class="b"></td>
                            <td class="c">Rp {{ number_format($totalRincianPerJam, 0, ',', '.') }}</td>
                        </tr>
                        @forelse($snap['rincian_lembur_hari_libur'] ?? [] as $r)
                        <tr>
                            <td class="a">{{ $r['nama'] }}</td>
                            <td class="b">Rp {{ number_format($r['nominal'], 0, ',', '.') }} &times; {{ $r['jumlah'] }}</td>
                            <td class="c">Rp {{ number_format($r['subtotal'], 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" style="color:#94a3b8">Tidak ada data lembur hari libur.</td></tr>
                        @endforelse
                        <tr class="total">
                            <td class="a">Subtotal Lembur Hari Libur</td><td class="b"></td>
                            <td class="c">Rp {{ number_format($totalRincianHariLibur, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td></tr>
                <tr><td class="calc-grand">TOTAL KESELURUHAN LEMBUR&nbsp; : &nbsp;Rp {{ number_format($grandTotalLembur, 0, ',', '.') }}</td></tr>
            </table>
        </td>
        <td>
            <table class="calc-box">
                <tr><td class="calc-box-title">Perhitungan Jalan Dinas</td></tr>
                <tr><td>
                    <table class="calc-table">
                        @forelse($snap['rincian_jalan_dinas'] ?? [] as $r)
                        <tr>
                            <td class="a">{{ $r['nama'] }}</td>
                            <td class="b">Rp {{ number_format($r['nominal'], 0, ',', '.') }} &times; {{ $r['jumlah'] }}</td>
                            <td class="c">Rp {{ number_format($r['subtotal'], 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" style="color:#94a3b8">Tidak ada data jalan dinas.</td></tr>
                        @endforelse
                        <tr class="total">
                            <td class="a">Subtotal Jalan Dinas</td><td class="b"></td>
                            <td class="c">Rp {{ number_format($totalRincianJalanDinas, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td></tr>
                <tr><td class="calc-grand">TOTAL KESELURUHAN JALAN DINAS&nbsp; : &nbsp;Rp {{ number_format($totalRincianJalanDinas, 0, ',', '.') }}</td></tr>
            </table>
        </td>
    </tr>
</table>

{{-- ========= TAHAP APPROVAL / TTE ========= --}}
<div class="section-title">Status Approval &amp; Tanda Tangan Elektronik</div>
<table class="sign-table">
    <tr>
        @foreach($pengajuan->tahap as $t)
        <td class="{{ $t->status === 'disetujui' ? 'is-ok' : '' }}">
            <div class="sign-role">{{ $t->urutan }}. {{ $t->label_jabatan }}</div>
            <div class="sign-person">{{ $t->approver->nama_kry ?? '-' }}</div>
            @if($t->status === 'disetujui')
                @php
                    $qrDataUri = null;
                    try {
                        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&ecc=H&margin=6&data=' . urlencode(route('approval.verifikasi', $t->kode_verifikasi));
                        $qrData = @file_get_contents($qrUrl);
                        if ($qrData) {
                            $qrDataUri = 'data:image/png;base64,' . base64_encode($qrData);
                        }
                    } catch (\Throwable $e) {
                        $qrDataUri = null;
                    }
                @endphp
                @if($qrDataUri)
                <img src="{{ $qrDataUri }}" alt="QR Verifikasi" width="56" height="56">
                @endif
                <div class="sign-verified">&#10003; Terverifikasi Sistem</div>
                <div class="sign-time">{{ $t->waktu_aksi?->format('d/m/Y H:i') }} WIB</div>
                <div class="sign-time">Kode: {{ $t->kode_verifikasi }}</div>
            @else
                <div class="sign-time">Belum diproses</div>
            @endif
        </td>
        @endforeach
    </tr>
</table>

<div class="doc-footer">
    Dokumen ini dihasilkan secara elektronik oleh sistem aplikasi Absensi Driver Oremus Group dan sah tanpa tanda tangan basah.<br>
    Keabsahan dapat diverifikasi melalui kode QR pada masing-masing tahap persetujuan di atas. &mdash; Supported by IT, HRD, Secretariat Departemen.
</div>

</body>
</html>
