<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Upah Presensi Bulanan - {{ $driver->nama_kry ?? '-' }}</title>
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

    .doc-title { text-align: center; font-size: 13.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #0f172a; margin: 2px 0 12px; }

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
    .tbl-presensi tr.row-libur td { background: #f1f5f9; color: #94a3b8; }
    .tbl-presensi tr.row-kosong td { background: #fef2f2; }
    .tbl-presensi tr.row-lembur-libur td { background: #fff7ed; }
    .tbl-presensi tr.row-libur-nasional td { background: #dcfce7; color: #15803d; }

    /* ---- Lembur / Jaldis calculation ---- */
    .calc-outer { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    .calc-outer > tr > td { vertical-align: top; width: 50%; padding: 0 4px 0 0; }
    .calc-outer > tr > td:last-child { padding: 0 0 0 4px; }
    .calc-outer.single > tr > td { width: 100%; padding: 0; }
    .calc-box { border: 1px solid #cbd5e1; border-radius: 0; width: 100%; }
    .calc-box-title { background: #1e293b; color: #fff; font-weight: 700; font-size: 9.5px; padding: 5px 8px; text-transform: uppercase; }
    .calc-table { width: 100%; border-collapse: collapse; font-size: 9px; }
    .calc-table td { border-bottom: 1px solid #e2e8f0; padding: 3px 8px; }
    .calc-table td.a { color: #334155; }
    .calc-table td.b { text-align: center; color: #64748b; white-space: nowrap; }
    .calc-table td.c { text-align: right; font-weight: 700; white-space: nowrap; }
    .calc-table tr.total td { background: #f1f5f9; font-weight: 700; border-top: 1.5px solid #94a3b8; }
    .calc-grand { background: #1a56db; color: #fff; font-weight: 700; font-size: 9.5px; padding: 5px 8px; text-align: right; }

    .doc-footer { margin-top: 14px; padding-top: 6px; border-top: 1px solid #cbd5e1; font-size: 8px; color: #94a3b8; text-align: center; }
</style>
</head>
<body>

@php
    $fmtRp = fn ($v) => 'Rp ' . number_format($v, 0, ',', '.');
    $fmtJam = fn ($menit) => $menit > 0 ? sprintf('%dj %02dm', intdiv($menit, 60), $menit % 60) : '00.00';

    $bulanNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                   7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $fmtTgl = fn ($c) => $c->format('d') . ' ' . $bulanNames[$c->month];
    $periodeText = ($pakaiRentang ?? false)
        ? ($fmtTgl($periodeAwal) . ' s/d ' . $fmtTgl($periodeAkhir))
        : ('01 ' . $bulanNames[$bulan] . ' s/d ' . $periodeAkhir->format('d') . ' ' . $bulanNames[$bulan]);
    $tahunKop = $periodeAkhir->year;

    $hideAbsensi       = $hideAbsensi ?? false;
    $hideKegiatan      = $hideKegiatan ?? false;
    $hideUpahLembur    = $hideUpahLembur ?? false;
    $hideUpahDinas     = $hideUpahDinas ?? false;
    $hideLemburSection = $hideLemburSection ?? false;
    $hideJaldisSection = $hideJaldisSection ?? false;

    $totalRincianPerJam    = collect($rincianLemburPerJam ?? [])->sum('subtotal');
    $totalRincianHariLibur = collect($rincianLemburHariLibur ?? [])->sum('subtotal');
    $grandTotalLembur      = $totalRincianPerJam + $totalRincianHariLibur;
    $totalRincianJalanDinas= collect($rincianJalanDinas ?? [])->sum('subtotal');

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
            <div class="co-sub">Upah Presensi Bulanan Driver</div>
        </td>
        <td class="doc-meta">
            Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB
        </td>
    </tr>
</table>
<div class="hr-thick"></div>

<div class="doc-title">Laporan Upah Presensi Bulanan</div>

{{-- ========= KOP INFO ========= --}}
<table class="kop-table">
    <tr>
        <td class="lbl">Nama Driver</td>
        <td class="val">{{ $driver->nama_kry }} @if($driver->nrk ?? null) ({{ $driver->nrk }}) @endif</td>
        <td class="lbl">Periode</td>
        <td class="val">{{ $periodeText }}</td>
    </tr>
    <tr>
        <td class="lbl">Tahun</td>
        <td class="val">{{ $tahunKop }}</td>
        <td class="lbl"></td>
        <td class="val"></td>
    </tr>
</table>

{{-- ========= RINGKASAN STATISTIK ========= --}}
<table class="stat-table">
    <tr>
        <td><div class="lbl">Jam Efektif</div><div class="val">{{ $fmtJam($summary['efektif_menit'] ?? 0) }}</div></td>
        <td><div class="lbl">Jam Lembur</div><div class="val">{{ $fmtJam($summary['lembur_menit'] ?? 0) }}</div></td>
        <td><div class="lbl">Total Jam</div><div class="val">{{ $fmtJam($summary['total_menit'] ?? 0) }}</div></td>
        @unless($hideUpahLembur)
        <td><div class="lbl">Upah Lembur</div><div class="val">{{ $fmtRp($summary['upah_lembur'] ?? 0) }}</div></td>
        @endunless
        @unless($hideUpahDinas)
        <td><div class="lbl">Upah Dinas</div><div class="val">{{ $fmtRp($summary['upah_dinas'] ?? 0) }}</div></td>
        @endunless
        @if(!$hideUpahLembur && !$hideUpahDinas)
        <td><div class="lbl">Total Upah</div><div class="val">{{ $fmtRp($summary['total_upah'] ?? 0) }}</div></td>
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
            <th rowspan="2" style="width:48px">Jenis</th>
            <th colspan="3">Jam Efektif</th>
            <th colspan="3">Jam Lembur</th>
            <th rowspan="2" style="width:44px">Total Jam</th>
            @unless($hideUpahLembur)
            <th rowspan="2" style="width:56px">Upah Lembur</th>
            @endunless
            @unless($hideUpahDinas)
            <th rowspan="2" style="width:56px">Upah Dinas</th>
            @endunless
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
        @foreach($rows as $i => $row)
        @php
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

            // Tentukan sub-baris mana yang tampil (Absensi / Kegiatan), dikontrol
            // oleh pilihan "jenis" yang dicentang untuk TIDAK diexport. Kalau
            // tidak ada data terpisah (has_absensi === false), selalu tampil
            // sebagai satu baris gabungan (toggle jenis diabaikan).
            $parts = [];
            if ($row['has_absensi']) {
                if (!$hideAbsensi)  $parts[] = 'absensi';
                if (!$hideKegiatan) $parts[] = 'kegiatan';
                if (empty($parts)) $parts[] = 'absensi'; // fallback: jangan sampai baris tanggal hilang total
            } else {
                $parts[] = 'absensi';
            }
            $rowSpanCount = count($parts);
        @endphp
        @foreach($parts as $pIdx => $part)
        <tr class="{{ $rowClass }}">
            @if($pIdx === 0)
            <td rowspan="{{ $rowSpanCount }}">{{ $i + 1 }}</td>
            <td rowspan="{{ $rowSpanCount }}">{{ $row['tanggal'] }}</td>
            <td rowspan="{{ $rowSpanCount }}">{{ $row['hari'] }}</td>
            @endif

            @if($part === 'absensi')
            <td>{{ $row['has_absensi'] ? 'Absensi' : '—' }}</td>
            <td class="col-efektif">{{ $row['absensi_masuk'] ?? '00.00' }}</td>
            <td class="col-efektif">{{ $row['absensi_pulang'] ?? ($row['has_absensi'] ? '...' : '00.00') }}</td>
            <td class="col-efektif">{{ $fmtJam($row['absensi_efektif_menit']) }}</td>
            <td class="col-lembur">{{ $row['absensi_lembur_mulai'] ?? '00.00' }}</td>
            <td class="col-lembur">{{ $row['absensi_lembur_selesai'] ?? '00.00' }}</td>
            <td class="col-lembur">{{ $fmtJam($row['absensi_lembur_menit']) }}</td>
            <td>{{ $fmtJam($row['absensi_efektif_menit'] + $row['absensi_lembur_menit']) }}</td>
            @unless($hideUpahLembur)
            <td>{{ $fmtRp($row['absensi_upah_lembur']) }}</td>
            @endunless
            @else
            <td>Kegiatan</td>
            <td class="col-efektif">{{ $row['kegiatan_mulai'] ?? '00.00' }}</td>
            <td class="col-efektif">{{ $row['kegiatan_selesai'] ?? '...' }}</td>
            <td class="col-efektif">{{ $fmtJam($row['efektif_menit']) }}</td>
            <td class="col-lembur">{{ $row['lembur_mulai'] ?? '00.00' }}</td>
            <td class="col-lembur">{{ $row['lembur_selesai'] ?? '00.00' }}</td>
            <td class="col-lembur">{{ $fmtJam($row['lembur_menit']) }}</td>
            <td>{{ $fmtJam($row['efektif_menit'] + $row['lembur_menit']) }}</td>
            @unless($hideUpahLembur)
            <td>{{ $fmtRp($row['upah_lembur']) }}</td>
            @endunless
            @endif

            @if($pIdx === 0)
            @unless($hideUpahDinas)
            <td rowspan="{{ $rowSpanCount }}">{{ $fmtRp($row['upah_dinas']) }}</td>
            @endunless
            <td class="text-left-cell" rowspan="{{ $rowSpanCount }}">
                @if(!$row['is_hari_kerja'] && $row['has_absensi'])
                    <span style="color:#b45309">Lembur Hari Libur</span>@if($row['keterangan']) &middot; {{ $row['keterangan'] }}@endif
                @else
                    {{ $row['keterangan'] ?: ($row['has_absensi'] ? '' : '—') }}
                @endif
            </td>
            @endif
        </tr>
        @endforeach
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="4" class="text-left-cell">TOTAL</td>
            <td colspan="2">—</td>
            <td>{{ $fmtJam($summary['efektif_menit']) }}</td>
            <td colspan="2">—</td>
            <td>{{ $fmtJam($summary['lembur_menit']) }}</td>
            <td>{{ $fmtJam($summary['total_menit']) }}</td>
            @unless($hideUpahLembur)
            <td>{{ $fmtRp($summary['upah_lembur']) }}</td>
            @endunless
            @unless($hideUpahDinas)
            <td>{{ $fmtRp($summary['upah_dinas']) }}</td>
            @endunless
            <td></td>
        </tr>
    </tfoot>
</table>

{{-- ========= PERHITUNGAN LEMBUR & JALAN DINAS ========= --}}
@if(!$hideLemburSection || !$hideJaldisSection)
<div class="section-title">Perhitungan Lembur &amp; Jalan Dinas</div>
<table class="calc-outer {{ ($hideLemburSection || $hideJaldisSection) ? 'single' : '' }}">
    <tr>
        @unless($hideLemburSection)
        <td>
            <table class="calc-box">
                <tr><td class="calc-box-title">Perhitungan Lembur</td></tr>
                <tr><td>
                    <table class="calc-table">
                        @forelse($rincianLemburPerJam ?? [] as $r)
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
                        @forelse($rincianLemburHariLibur ?? [] as $r)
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
        @endunless
        @unless($hideJaldisSection)
        <td>
            <table class="calc-box">
                <tr><td class="calc-box-title">Perhitungan Jalan Dinas</td></tr>
                <tr><td>
                    <table class="calc-table">
                        @forelse($rincianJalanDinas ?? [] as $r)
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
        @endunless
    </tr>
</table>
@endif

<div class="doc-footer">
    Dokumen ini dihasilkan secara elektronik oleh sistem aplikasi Absensi Driver Oremus Group. &mdash; Supported by IT, HRD, Secretariat Departemen.
</div>

</body>
</html>
