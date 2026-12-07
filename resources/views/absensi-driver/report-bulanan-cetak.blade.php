<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Upah Presensi Bulanan{{ isset($driver) && $driver ? ' - ' . $driver->nama_kry : '' }}</title>
<style>
    * { box-sizing: border-box; }
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        font-size: 11px;
        color: #111827;
        margin: 0;
        padding: 16px 20px;
    }
    .toolbar {
        display: flex;
        gap: .5rem;
        justify-content: flex-end;
        margin-bottom: 14px;
    }
    .btn {
        display: inline-block;
        padding: .4rem 1rem;
        font-size: .8rem;
        font-weight: 600;
        border-radius: 6px;
        border: 1px solid #1a56db;
        background: #1a56db;
        color: #fff;
        cursor: pointer;
        text-decoration: none;
    }
    .btn.secondary {
        background: #fff;
        color: #374151;
        border-color: #d1d5db;
    }

    /* ---- Kop ---- */
    table.kop-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 14px;
        font-size: 12px;
    }
    table.kop-table td {
        border: 1.5px solid #111827;
        padding: 6px 10px;
        vertical-align: middle;
    }
    table.kop-table .kop-title {
        width: 24%;
        text-align: center;
        font-weight: 700;
        font-size: 13px;
        text-transform: uppercase;
    }
    table.kop-table .kop-blank { width: 6%; }

    /* ---- Presensi table ---- */
    table.tbl-presensi {
        width: 100%;
        border-collapse: collapse;
        font-size: 9.5px;
        margin-bottom: 16px;
    }
    .tbl-presensi th, .tbl-presensi td {
        border: 1px solid #9ca3af;
        padding: 4px 5px;
        text-align: center;
    }
    .tbl-presensi thead th {
        background: #e5e7eb !important;
        color: #111827 !important;
        font-weight: 700;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .tbl-presensi .text-left-cell { text-align: left; }
    .tbl-presensi tfoot td { font-weight: 700; background: #f3f4f6 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .row-libur td, .row-lembur-libur td { color: #92400e; }
    .row-kosong td { color: #6b7280; }
    .row-libur-nasional { background: #dcfce7; }
    .row-libur-nasional td { color: #15803d; }

    /* ---- Perhitungan Lembur / Jalan Dinas (kosong untuk diisi manual) ---- */
    .lembur-box {
        border: 1.5px solid #111827;
        border-radius: 4px;
        padding: 10px 12px;
        height: 100%;
    }
    .lembur-box-title {
        font-weight: 700;
        font-size: 11px;
        text-transform: uppercase;
        text-align: center;
        margin-bottom: 8px;
    }
    .lembur-cols { display: flex; gap: 16px; }
    .lembur-col { flex: 1; min-width: 0; }
    .lembur-col-divider { border-left: 1px dashed #9ca3af; padding-left: 16px; }
    .lembur-col-title {
        font-weight: 600;
        font-size: 10px;
        margin-bottom: 4px;
    }
    .lembur-row {
        font-size: 9.5px;
        padding: 7px 0;
        border-bottom: 1px dashed #d1d5db;
        line-height: 1.6;
    }
    .lembur-row .nama { display: block; font-weight: 600; margin-bottom: 2px; }
    .lembur-row .formula { white-space: nowrap; }
    .blank-line {
        display: inline-block;
        border-bottom: 1px solid #111827;
        min-width: 42px;
        height: 12px;
        vertical-align: bottom;
    }
    .blank-line.wide { min-width: 85px; }
    .lembur-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 6px;
        padding-top: 6px;
        border-top: 2px solid #111827;
        font-weight: 700;
        font-size: 10px;
    }
    .lembur-grand-total {
        text-align: right;
        font-weight: 700;
        font-size: 10.5px;
        margin-top: 10px;
        padding-top: 8px;
        border-top: 2px solid #111827;
    }
    .row-boxes { display: flex; gap: 16px; margin-bottom: 18px; }
    .row-boxes > div { flex: 1; min-width: 0; }

    /* ---- Signature ---- */
    .sign-section {
        display: flex;
        justify-content: space-between;
        gap: 20px;
        margin-top: 30px;
        page-break-inside: avoid;
    }
    .sign-box {
        flex: 1;
        text-align: center;
        font-size: 11px;
    }
    .sign-label { margin-bottom: 55px; font-weight: 600; }
    .sign-name-blank {
        width: 100%;
        height: 40px;
        border-bottom: 1px solid #111827;
    }
    .sign-role { margin-top: 4px; font-size: 10px; color: #4b5563; }

    @media print {
        .no-print { display: none !important; }
        body { padding: 0; }
        @page { size: A4 landscape; margin: 10mm; }
    }
</style>
</head>
<body>

    <div class="toolbar no-print">
        <a href="{{ route('absensi.report.bulanan', request()->query()) }}" class="btn secondary">&larr; Kembali</a>
        <button type="button" class="btn" onclick="window.print()">
            🖨️ Cetak / Simpan sebagai PDF
        </button>
    </div>

    @if($driver && count($rows))
    @php
        $bulanNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                       7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $fmtTgl = fn ($c) => $c->format('d') . ' ' . $bulanNames[$c->month];
        $periodeText = $pakaiRentang
            ? ($fmtTgl($periodeAwal) . ' s/d ' . $fmtTgl($periodeAkhir))
            : ('01 ' . $bulanNames[$bulan] . ' s/d ' . $periodeAkhir->format('d') . ' ' . $bulanNames[$bulan]);
        $tahunKop = $periodeAkhir->year;
    @endphp

    {{-- ========= KOP ========= --}}
    <table class="kop-table">
        <tr>
            <td class="kop-title" rowspan="2">PRESENSI DRIVER</td>
            <td colspan="2">Periode&nbsp; : &nbsp;{{ $periodeText }}</td>
            <td class="kop-blank"></td>
            <td class="kop-blank"></td>
            <td>Tahun&nbsp; : &nbsp;{{ $tahunKop }}</td>
        </tr>
        <tr>
            <td colspan="5">Nama&nbsp; : &nbsp;{{ $driver->nama_kry }}</td>
        </tr>
    </table>

    {{-- ========= PRESENSI TABLE ========= --}}
    <table class="tbl-presensi">
        <thead>
            <tr>
                <th rowspan="2" style="width:28px">No</th>
                <th rowspan="2" style="width:62px">Tanggal</th>
                <th rowspan="2" style="width:52px">Hari</th>
                <th rowspan="2" style="width:62px">Jenis</th>
                <th colspan="3">Jam Efektif</th>
                <th colspan="3">Jam Lembur</th>
                <th rowspan="2" style="width:55px">Total Jam</th>
                <th rowspan="2" style="width:70px">Upah Lembur</th>
                <th rowspan="2" style="width:70px">Upah Dinas</th>
                <th rowspan="2" style="min-width:90px">Keterangan</th>
            </tr>
            <tr>
                <th style="width:44px">Masuk</th>
                <th style="width:44px">Pulang</th>
                <th style="width:42px">Jumlah</th>
                <th style="width:44px">Mulai</th>
                <th style="width:44px">Selesai</th>
                <th style="width:42px">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @php
                $fmtJam = fn ($menit) => $menit > 0
                    ? sprintf('%dj %02dm', intdiv($menit, 60), $menit % 60)
                    : '00.00';
            @endphp
            @foreach($rows as $i => $row)
            @php
                $efektifJam = $fmtJam($row['efektif_menit']);
                $lemburJam  = $fmtJam($row['lembur_menit']);
                $totalMenit = $row['efektif_menit'] + $row['lembur_menit'];
                $totalJam   = $fmtJam($totalMenit);

                $absEfektifJam = $fmtJam($row['absensi_efektif_menit']);
                $absLemburJam  = $fmtJam($row['absensi_lembur_menit']);
                $absTotalMenit = $row['absensi_efektif_menit'] + $row['absensi_lembur_menit'];
                $absTotalJam   = $fmtJam($absTotalMenit);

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

                $splitBaris = $row['has_absensi'];
            @endphp
            <tr class="{{ $rowClass }}">
                <td rowspan="{{ $splitBaris ? 2 : 1 }}">{{ $i + 1 }}</td>
                <td rowspan="{{ $splitBaris ? 2 : 1 }}">{{ $row['tanggal'] }}</td>
                <td rowspan="{{ $splitBaris ? 2 : 1 }}">{{ $row['hari'] }}</td>

                <td>{{ $splitBaris ? 'Absensi' : '—' }}</td>
                <td>{{ $row['absensi_masuk'] ?? '00.00' }}</td>
                <td>{{ $row['absensi_pulang'] ?? ($splitBaris ? '...' : '00.00') }}</td>
                <td>{{ $absEfektifJam }}</td>

                <td>{{ $row['absensi_lembur_mulai'] ?? '00.00' }}</td>
                <td>{{ $row['absensi_lembur_selesai'] ?? '00.00' }}</td>
                <td>{{ $absLemburJam }}</td>

                <td>{{ $absTotalJam }}</td>

                <td>
                    @if($row['absensi_upah_lembur'] > 0)
                        Rp {{ number_format($row['absensi_upah_lembur'], 0, ',', '.') }}
                    @else
                        Rp 0
                    @endif
                </td>

                <td rowspan="{{ $splitBaris ? 2 : 1 }}">
                    @if($row['upah_dinas'] > 0)
                        Rp {{ number_format($row['upah_dinas'], 0, ',', '.') }}
                    @else
                        Rp 0
                    @endif
                </td>

                <td class="text-left-cell" rowspan="{{ $splitBaris ? 2 : 1 }}">
                    @if(!$row['is_hari_kerja'] && $row['has_absensi'])
                        Lembur Hari Libur
                        @if($row['keterangan'])
                            &nbsp;&middot; {{ $row['keterangan'] }}
                        @endif
                    @else
                        {{ $row['keterangan'] ?: ($row['has_absensi'] ? '' : '—') }}
                    @endif
                </td>
            </tr>
            @if($splitBaris)
            <tr class="{{ $rowClass }}">
                <td>Kegiatan</td>
                <td>{{ $row['kegiatan_mulai'] ?? '00.00' }}</td>
                <td>{{ $row['kegiatan_selesai'] ?? '...' }}</td>
                <td>{{ $efektifJam }}</td>

                <td>{{ $row['lembur_mulai'] ?? '00.00' }}</td>
                <td>{{ $row['lembur_selesai'] ?? '00.00' }}</td>
                <td>{{ $lemburJam }}</td>

                <td>{{ $totalJam }}</td>

                <td>
                    @if($row['upah_lembur'] > 0)
                        Rp {{ number_format($row['upah_lembur'], 0, ',', '.') }}
                    @else
                        Rp 0
                    @endif
                </td>
            </tr>
            @endif
            @endforeach
        </tbody>
        <tfoot>
            @php
                $sumEfJam  = $summary['efektif_menit'] > 0 ? sprintf('%dj %02dm', intdiv($summary['efektif_menit'], 60), $summary['efektif_menit'] % 60) : '00.00';
                $sumLemJam = $summary['lembur_menit']  > 0 ? sprintf('%dj %02dm', intdiv($summary['lembur_menit'], 60), $summary['lembur_menit'] % 60) : '00.00';
                $sumTotJam = $summary['total_menit']   > 0 ? sprintf('%dj %02dm', intdiv($summary['total_menit'], 60), $summary['total_menit'] % 60) : '00.00';
            @endphp
            <tr>
                <td colspan="4" class="text-left-cell">TOTAL</td>
                <td colspan="2">—</td>
                <td>{{ $sumEfJam }}</td>
                <td colspan="2">—</td>
                <td>{{ $sumLemJam }}</td>
                <td>{{ $sumTotJam }}</td>
                <td>Rp {{ number_format($summary['upah_lembur'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($summary['upah_dinas'], 0, ',', '.') }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    {{-- ========= PERHITUNGAN LEMBUR & JALAN DINAS (kosong, diisi manual) ========= --}}
    <div class="row-boxes">
        <div>
            <div class="lembur-box">
                <div class="lembur-box-title">Perhitungan Lembur</div>
                <div class="lembur-cols">
                    <div class="lembur-col">
                        <div class="lembur-col-title">Lembur Per Jam</div>
                        @forelse($rincianLemburPerJam as $r)
                        <div class="lembur-row">
                            <span class="nama">{{ $r['nama'] }}</span>
                            <span class="formula">
                                Rp {{ number_format($r['nominal'], 0, ',', '.') }}
                                &times; <span class="blank-line"></span>
                                = Rp <span class="blank-line wide"></span>
                            </span>
                        </div>
                        @empty
                        <div class="lembur-row">Belum ada master data Lembur Per Jam.</div>
                        @endforelse
                        <div class="lembur-total">
                            <span>TOTAL</span>
                            <span>Rp <span class="blank-line wide"></span></span>
                        </div>
                    </div>
                    <div class="lembur-col lembur-col-divider">
                        <div class="lembur-col-title">Lembur Hari Libur</div>
                        @forelse($rincianLemburHariLibur as $r)
                        <div class="lembur-row">
                            <span class="nama">{{ $r['nama'] }}</span>
                            <span class="formula">
                                Rp {{ number_format($r['nominal'], 0, ',', '.') }}
                                &times; <span class="blank-line"></span>
                                = Rp <span class="blank-line wide"></span>
                            </span>
                        </div>
                        @empty
                        <div class="lembur-row">Belum ada master data Lembur Hari Libur.</div>
                        @endforelse
                        <div class="lembur-total">
                            <span>TOTAL</span>
                            <span>Rp <span class="blank-line wide"></span></span>
                        </div>
                    </div>
                </div>
                <div class="lembur-grand-total">
                    TOTAL KESELURUHAN LEMBUR &nbsp;:&nbsp; Rp <span class="blank-line wide"></span>
                </div>
            </div>
        </div>
        <div>
            <div class="lembur-box">
                <div class="lembur-box-title">Perhitungan Jalan Dinas</div>
                <div class="lembur-cols">
                    <div class="lembur-col">
                        <div class="lembur-col-title">Jalan Dinas</div>
                        @forelse($rincianJalanDinas ?? [] as $r)
                        <div class="lembur-row">
                            <span class="nama">{{ $r['nama'] }}</span>
                            <span class="formula">
                                Rp {{ number_format($r['nominal'], 0, ',', '.') }}
                                &times; <span class="blank-line"></span>
                                = Rp <span class="blank-line wide"></span>
                            </span>
                        </div>
                        @empty
                        <div class="lembur-row">Belum ada master data Jalan Dinas.</div>
                        @endforelse
                        <div class="lembur-total">
                            <span>TOTAL</span>
                            <span>Rp <span class="blank-line wide"></span></span>
                        </div>
                    </div>
                </div>
                <div class="lembur-grand-total">
                    TOTAL KESELURUHAN JALAN DINAS &nbsp;:&nbsp; Rp <span class="blank-line wide"></span>
                </div>
            </div>
        </div>
    </div>

    {{-- ========= SIGNATURE =========
         Catatan: tanda tangan resmi sekarang dilakukan lewat alur Pengajuan
         Approval (TTE/barcode per tahap), bukan diisi manual di sini. Bagian
         ini cuma placeholder garis kosong kalau dokumen ini dicetak terpisah
         sebelum diajukan approval. --}}
    <div class="sign-section">
        <div class="sign-box">
            <div class="sign-label">Driver,</div>
            <div class="sign-name-blank"></div>
            <div class="sign-role">{{ $driver->nama_kry }}</div>
        </div>
        <div class="sign-box">
            <div class="sign-label">&nbsp;</div>
            <div class="sign-name-blank"></div>
            <div class="sign-role">General Affair</div>
        </div>
        <div class="sign-box">
            <div class="sign-label">&nbsp;</div>
            <div class="sign-name-blank"></div>
            <div class="sign-role">Manajer Kesekretariatan</div>
        </div>
    </div>

    @else
    <div style="text-align:center;padding:60px 0;color:#6b7280">
        Tidak ada data untuk dicetak. Pilih driver dan periode terlebih dahulu.
    </div>
    @endif

</body>
</html>
