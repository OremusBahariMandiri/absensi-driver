<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>Laporan Kegiatan - {{ $pekerjaan->absensiDriver->user->nama_kry ?? 'Driver' }}</title>
    <link href="https://fonts.bunny.net/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background: #f3f4f6;
            color: #111827;
            -webkit-font-smoothing: antialiased;
        }
        .pub-wrap {
            max-width: 560px;
            margin: 0 auto;
            padding: 1.1rem 1rem 2.5rem;
        }

        /* ---- Top brand bar ---- */
        .pub-brand {
            display: flex;
            align-items: center;
            gap: .6rem;
            margin-bottom: 1rem;
        }
        .pub-brand .logo-dot {
            width: 34px; height: 34px;
            border-radius: 10px;
            background: linear-gradient(135deg, #1a56db, #2563eb);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: .95rem;
            flex-shrink: 0;
        }
        .pub-brand .brand-name { font-size: .82rem; font-weight: 700; color: #1f2937; }
        .pub-brand .brand-sub  { font-size: .7rem; color: #9ca3af; }

        /* ---- Hero card ---- */
        .hero-card {
            background: linear-gradient(135deg, #1a56db, #2563eb);
            color: #fff;
            border-radius: 18px;
            padding: 1.25rem 1.3rem;
            margin-bottom: .9rem;
            box-shadow: 0 8px 20px -8px rgba(37,99,235,.45);
        }
        .hero-card .status-pill {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            font-size: .68rem;
            font-weight: 700;
            background: rgba(255,255,255,.18);
            padding: .18rem .6rem;
            border-radius: 999px;
            margin-bottom: .6rem;
        }
        .hero-card h1 {
            font-size: 1.15rem;
            font-weight: 800;
            margin: 0 0 .1rem;
        }
        .hero-card .hero-sub {
            font-size: .78rem;
            opacity: .85;
        }
        .hero-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: .5rem;
            margin-top: 1rem;
        }
        .hero-stats .hs-item {
            background: rgba(255,255,255,.14);
            border-radius: 10px;
            padding: .5rem .4rem;
            text-align: center;
        }
        .hero-stats .hs-value { font-weight: 700; font-size: .86rem; }
        .hero-stats .hs-label { font-size: .64rem; opacity: .8; margin-top: .1rem; }

        /* ---- Waktu box (redesain, dulu ig-stack terlalu pudar) ---- */
        .waktu-box {
            background: #f8fafc;
            border: 1px solid #edf0f3;
            border-radius: 12px;
            padding: .7rem .8rem;
            height: 100%;
        }
        .waktu-box .wb-title {
            font-size: .64rem;
            font-weight: 700;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: .04em;
            margin-bottom: .45rem;
        }
        .waktu-box .wb-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: .4rem 0;
            gap: .5rem;
        }
        .waktu-box .wb-row + .wb-row { border-top: 1px dashed #e2e5e9; }
        .waktu-box .wb-row-label {
            display: flex;
            align-items: center;
            gap: .4rem;
            font-size: .72rem;
            font-weight: 600;
            color: #6b7280;
        }
        .waktu-box .wb-row-label i { font-size: .68rem; width: 1em; text-align: center; }
        .waktu-box .wb-row.is-abs .wb-row-label i { color: #2563eb; }
        .waktu-box .wb-row.is-keg .wb-row-label i { color: #059669; }
        .waktu-box .wb-row-value {
            font-size: 1.02rem;
            font-weight: 800;
            color: #111827;
            font-variant-numeric: tabular-nums;
        }
        .waktu-box .wb-row.is-abs .wb-row-value { color: #2563eb; }
        .waktu-box .wb-row.is-keg .wb-row-value { color: #059669; }

        /* ---- Card ---- */
        .pub-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,.05);
            border: 1px solid #f1f2f4;
            margin-bottom: .9rem;
            overflow: hidden;
        }
        .pub-card-head {
            display: flex;
            align-items: center;
            gap: .55rem;
            padding: .8rem 1rem;
            border-bottom: 1px solid #f3f4f6;
        }
        .pub-card-head .pc-icon {
            width: 28px; height: 28px;
            border-radius: 8px;
            background: #eff4ff;
            color: #2563eb;
            display: flex; align-items: center; justify-content: center;
            font-size: .76rem;
            flex-shrink: 0;
        }
        .pub-card-head h2 {
            font-size: .85rem;
            font-weight: 700;
            margin: 0;
        }
        .pub-card-body { padding: 1rem; }

        /* Info grid */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .8rem 1rem;
        }
        .info-grid .ig-item .ig-label { font-size: .68rem; color: #9ca3af; font-weight: 600; margin-bottom: .1rem; }
        .info-grid .ig-item .ig-value { font-size: .84rem; font-weight: 600; color: #111827; }
        .info-grid .ig-item.span-2 { grid-column: span 2; }
        .info-grid .ig-stack { display: flex; flex-direction: column; gap: .35rem; }
        .info-grid .ig-stack .ig-row { display: flex; align-items: baseline; justify-content: space-between; gap: .4rem; }
        .info-grid .ig-stack .ig-row-label { font-size: .62rem; color: #9ca3af; font-weight: 600; }
        .info-grid .ig-stack .ig-row-value { font-size: .8rem; font-weight: 600; color: #111827; }
        .info-grid .ig-stack .ig-row.is-abs .ig-row-value { color: #2563eb; }

        /* Kegiatan list */
        .keg-group + .keg-group { border-top: 1px solid #f3f4f6; margin-top: .4rem; padding-top: .4rem; }
        .keg-group-head {
            display: flex; align-items: center; gap: .4rem;
            font-size: .82rem; font-weight: 700; color: #111827;
            margin-bottom: .3rem;
        }
        .keg-group-head i { color: #6b7280; font-size: .78rem; }
        .keg-item { display: flex; gap: .65rem; padding: .45rem 0 .45rem 1.3rem; }
        .keg-item + .keg-item { border-top: 1px dashed #f3f4f6; }
        .keg-num {
            width: 22px; height: 22px;
            border-radius: 50%;
            background: #f3f4f6;
            color: #4b5563;
            font-size: .68rem;
            font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .keg-title {
            font-size: .83rem;
            font-weight: 600;
            color: #111827;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .35rem;
        }
        .keg-title .sep { color: #d1d5db; }
        .keg-title .layanan { color: #6b7280; font-weight: 500; }
        .keg-desc { font-size: .76rem; color: #6b7280; margin-top: .1rem; white-space: pre-line; }
        .keg-desc-group { margin-top: .3rem; padding-left: 1.3rem; }
        .tag-dinas {
            display: inline-flex;
            align-items: center;
            gap: .25rem;
            font-size: .64rem;
            font-weight: 600;
            color: #b45309;
            background: #fffbeb;
            padding: .08rem .45rem;
            border-radius: 999px;
        }

        /* Vehicle block */
        .veh-block + .veh-block { border-top: 1px solid #f3f4f6; margin-top: .9rem; padding-top: .9rem; }
        .veh-block-head {
            display: flex;
            align-items: center;
            gap: .5rem;
            margin-bottom: .6rem;
        }
        .veh-block-head .vb-icon {
            width: 30px; height: 30px;
            border-radius: 9px;
            background: #f3f4f6;
            color: #4b5563;
            display: flex; align-items: center; justify-content: center;
            font-size: .78rem;
            flex-shrink: 0;
        }
        .veh-block-head .vb-plate { font-weight: 700; font-size: .86rem; }
        .veh-block-head .vb-merk  { font-size: .7rem; color: #9ca3af; }
        .veh-metrics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(90px, 1fr));
            gap: .5rem;
        }

        /* Detail table (Odometer / BBM / E-Toll) */
        .detail-table { width: 100%; border-collapse: collapse; margin-top: .3rem; }
        .detail-table th {
            font-size: .62rem;
            font-weight: 700;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: .02em;
            text-align: center;
            padding: 0 .3rem .35rem;
        }
        .detail-table th:first-child { text-align: left; }
        .detail-table td {
            font-size: .78rem;
            text-align: center;
            padding: .4rem .3rem;
            border-top: 1px solid #f3f4f6;
            color: #374151;
        }
        .detail-table td.dt-label {
            text-align: left;
            font-weight: 600;
            color: #111827;
            white-space: nowrap;
        }
        .detail-table td.dt-label i { color: #9ca3af; width: 14px; margin-right: .3rem; }
        .detail-table td.dt-strong { font-weight: 700; color: #2563eb; }
        .veh-metrics .vm-item {
            background: #f9fafb;
            border-radius: 10px;
            padding: .5rem .4rem;
            text-align: center;
        }
        .veh-metrics .vm-value { font-size: .8rem; font-weight: 700; color: #111827; }
        .veh-metrics .vm-label { font-size: .64rem; color: #9ca3af; margin-top: .1rem; }

        /* Photo gallery */
        .photo-gallery { display: flex; flex-wrap: wrap; gap: .8rem; margin-top: .7rem; }
        .pg-label { font-size: .64rem; font-weight: 700; color: #9ca3af; margin-bottom: .3rem; letter-spacing: .02em; }
        .pg-row { display: flex; gap: .4rem; }
        .pg-row img {
            width: 54px; height: 54px;
            object-fit: cover;
            border-radius: 9px;
            border: 1px solid #e5e7eb;
            display: block;
        }

        /* Footer */
        .pub-footer {
            text-align: center;
            font-size: .72rem;
            color: #9ca3af;
            margin-top: 1.2rem;
            line-height: 1.6;
        }
        .pub-footer i { color: #cbd5e1; }

        /* Ringkasan penggunaan */
        .usage-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: .6rem;
        }
        .usage-grid .ug-item {
            text-align: center;
            background: #f9fafb;
            border-radius: 12px;
            padding: .7rem .4rem;
        }
        .usage-grid .ug-item i { color: #2563eb; font-size: .95rem; margin-bottom: .3rem; display: block; }
        .usage-grid .ug-value { font-size: .84rem; font-weight: 700; color: #111827; }
        .usage-grid .ug-label { font-size: .64rem; color: #9ca3af; margin-top: .1rem; }

        .empty-state {
            text-align: center;
            color: #9ca3af;
            font-size: .8rem;
            padding: 1rem 0;
        }

        /* ---- Foto preview modal ---- */
        .foto-preview-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.85);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .foto-preview-overlay.is-open { display: flex; }
        .foto-preview-overlay img {
            max-width: 100%;
            max-height: 85vh;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,.5);
        }
        .foto-preview-caption {
            position: absolute;
            bottom: 1.5rem;
            left: 0;
            right: 0;
            text-align: center;
            color: #fff;
            font-size: .8rem;
            font-weight: 600;
        }
        .foto-preview-close {
            position: absolute;
            top: 1rem;
            right: 1.2rem;
            color: #fff;
            font-size: 1.6rem;
            line-height: 1;
            background: rgba(255,255,255,.12);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
        }
        .photo-gallery img { cursor: zoom-in; }
    </style>
</head>
<body>
<div class="pub-wrap">

    {{-- Brand --}}
    <div class="pub-brand">
        <div class="logo-dot"><i class="fas fa-truck-fast"></i></div>
        <div>
            <div class="brand-name">OREMUS Group</div>
            <div class="brand-sub">Laporan Kegiatan Driver</div>
        </div>
    </div>

    @php
        $driver  = $pekerjaan->absensiDriver->user ?? null;
        $mulKeg  = $pekerjaan->wktu_mul_keg;
        $selKeg  = $pekerjaan->wktu_sel_keg;
        $mulAbs  = $pekerjaan->absensiDriver->wktu_mul_abs ?? null;
        $selAbs  = $pekerjaan->absensiDriver->wktu_sel_abs ?? null;
        $durMin  = ($mulKeg && $selKeg) ? $selKeg->diffInMinutes($mulKeg) : null;
        $durJ    = $durMin !== null ? intdiv($durMin, 60) : null;
        $durM    = $durMin !== null ? ($durMin % 60) : null;
        $durAbsMin = ($mulAbs && $selAbs) ? $selAbs->diffInMinutes($mulAbs) : null;
        $durAbsJ   = $durAbsMin !== null ? intdiv($durAbsMin, 60) : null;
        $durAbsM   = $durAbsMin !== null ? ($durAbsMin % 60) : null;
        $totalKm      = $pekerjaan->kondisiKendaraan->sum(fn($k) => max(0, ($k->km_akhir ?? 0) - ($k->km_awal ?? 0)));
        // BBM & E-Toll: hitung SELISIH bersih (akhir - awal), bukan cuma yang
        // berkurang — supaya kalau BBM diisi ulang (akhir > awal) tetap
        // kelihatan sebagai penambahan ("+X%"), bukan hilang jadi "—".
        $totalBbmDiff   = $pekerjaan->kondisiKendaraan->sum(fn($k) => ($k->bbm_akhir ?? 0) - ($k->bbm_awal ?? 0));
        $totalEtollDiff = $pekerjaan->kondisiKendaraan->sum(fn($k) => ($k->saldo_akhir_etoll ?? 0) - ($k->saldo_awal_etoll ?? 0));
        $totalEtoll     = abs($totalEtollDiff);
    @endphp

    {{-- Hero --}}
    <div class="hero-card">
        <span class="status-pill"><i class="fas fa-circle-check"></i> Laporan Selesai</span>
        <h1>{{ $driver->nama_kry ?? 'Driver' }}</h1>
        <div class="hero-sub">{{ $mulKeg ? $mulKeg->translatedFormat('l, d F Y') : '-' }}</div>

        <div class="hero-stats">
            <div class="hs-item">
                <div class="hs-value">{{ $durAbsJ !== null ? $durAbsJ.'j '.$durAbsM.'m' : '-' }}</div>
                <div class="hs-label">Durasi Absensi</div>
            </div>
            <div class="hs-item">
                <div class="hs-value">{{ $durJ !== null ? $durJ.'j '.$durM.'m' : '-' }}</div>
                <div class="hs-label">Durasi Kegiatan</div>
            </div>
            <div class="hs-item">
                <div class="hs-value">{{ number_format($totalKm, 0) }} km</div>
                <div class="hs-label">Jarak Tempuh</div>
            </div>
            <div class="hs-item">
                <div class="hs-value">{{ $pekerjaan->kegiatan->count() }}</div>
                <div class="hs-label">Kegiatan</div>
            </div>
        </div>
    </div>

    {{-- Info waktu & lokasi --}}
    <div class="pub-card">
        <div class="pub-card-head">
            <div class="pc-icon"><i class="fas fa-clock"></i></div>
            <h2>Waktu &amp; Lokasi</h2>
        </div>
        <div class="pub-card-body">
            <div class="info-grid">
                <div class="ig-item span-2" style="display:grid; grid-template-columns:1fr 1fr; gap:.6rem;">
                    <div class="waktu-box">
                        <div class="wb-title">Jam Mulai</div>
                        <div class="wb-row is-abs">
                            <span class="wb-row-label"><i class="fas fa-fingerprint"></i> Absensi (Masuk)</span>
                            <span class="wb-row-value">{{ $mulAbs ? $mulAbs->format('H:i') : '-' }}</span>
                        </div>
                        <div class="wb-row is-keg">
                            <span class="wb-row-label"><i class="fas fa-briefcase"></i> Kegiatan</span>
                            <span class="wb-row-value">{{ $mulKeg ? $mulKeg->format('H:i') : '-' }}</span>
                        </div>
                    </div>
                    <div class="waktu-box">
                        <div class="wb-title">Jam Selesai</div>
                        <div class="wb-row is-abs">
                            <span class="wb-row-label"><i class="fas fa-fingerprint"></i> Absensi (Pulang)</span>
                            <span class="wb-row-value">{{ $selAbs ? $selAbs->format('H:i') : '-' }}</span>
                        </div>
                        <div class="wb-row is-keg">
                            <span class="wb-row-label"><i class="fas fa-briefcase"></i> Kegiatan</span>
                            <span class="wb-row-value">{{ $selKeg ? $selKeg->format('H:i') : '-' }}</span>
                        </div>
                    </div>
                </div>
                @if($pekerjaan->lok_mul_keg)
                <div class="ig-item span-2">
                    <div class="ig-label">Lokasi Awal</div>
                    <div class="ig-value">{{ $pekerjaan->lok_mul_keg }}</div>
                </div>
                @endif
                @if($pekerjaan->lok_sel_keg)
                <div class="ig-item span-2">
                    <div class="ig-label">Lokasi Akhir</div>
                    <div class="ig-value">{{ $pekerjaan->lok_sel_keg }}</div>
                </div>
                @endif
                @if($pekerjaan->catatan_akhir_keg)
                <div class="ig-item span-2">
                    <div class="ig-label">Catatan</div>
                    <div class="ig-value" style="font-weight:500">{{ $pekerjaan->catatan_akhir_keg }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Ringkasan Penggunaan --}}
    @if($pekerjaan->kondisiKendaraan->isNotEmpty())
    <div class="pub-card">
        <div class="pub-card-head">
            <div class="pc-icon"><i class="fas fa-chart-simple"></i></div>
            <h2>Ringkasan Penggunaan</h2>
        </div>
        <div class="pub-card-body">
            <div class="usage-grid">
                <div class="ug-item">
                    <i class="fas fa-route"></i>
                    <div class="ug-value">{{ number_format($totalKm, 1) }} km</div>
                    <div class="ug-label">Total Jarak</div>
                </div>
                <div class="ug-item">
                    <i class="fas fa-gas-pump"></i>
                    <div class="ug-value">
                        @if($totalBbmDiff > 0) +{{ $totalBbmDiff }}%
                        @elseif($totalBbmDiff < 0) {{ abs($totalBbmDiff) }}%
                        @else — @endif
                    </div>
                    <div class="ug-label">BBM Terpakai</div>
                </div>
                <div class="ug-item">
                    <i class="fas fa-credit-card"></i>
                    <div class="ug-value">
                        @if($totalEtollDiff > 0) +Rp {{ number_format($totalEtoll, 0, ',', '.') }}
                        @else Rp {{ number_format($totalEtoll, 0, ',', '.') }}
                        @endif
                    </div>
                    <div class="ug-label">E-Toll Terpakai</div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Kegiatan --}}
    <div class="pub-card">
        <div class="pub-card-head">
            <div class="pc-icon"><i class="fas fa-list-check"></i></div>
            <h2>Kegiatan Hari Ini</h2>
        </div>
        <div class="pub-card-body py-1">
            @php
                $kegiatanByKendaraan = $pekerjaan->kegiatan
                    ->sortBy('urutan')
                    ->groupBy(fn($k) => $k->id_kode_a03 ?? 'no-vehicle');
            @endphp
            @forelse($kegiatanByKendaraan as $groupKey => $kegiatanGroup)
            <div class="keg-group">
                <div class="keg-group-head">
                    <i class="fas fa-car"></i>
                    @php $kendGroup = $kegiatanGroup->first()->kendaraan; @endphp
                    <span>{{ $kendGroup->nopol_kend ?? 'Tanpa Kendaraan' }}</span>
                </div>
                @foreach($kegiatanGroup as $k)
                <div class="keg-item">
                    <div class="keg-num">{{ $k->urutan }}</div>
                    <div class="flex-grow-1">
                        <div class="keg-title">
                            @if($k->layanan)<span class="layanan">{{ $k->layanan->nama_layanan }}</span>@endif
                            @if($k->is_jalan_dinas)
                                <span class="tag-dinas"><i class="fas fa-road"></i> Jalan Dinas</span>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
                @php
                    $catatanGroup = $kegiatanGroup->pluck('ket_kegiatan')->filter()->unique()->values();
                @endphp
                @if($catatanGroup->isNotEmpty())
                <div class="keg-desc keg-desc-group">{{ $catatanGroup->implode("\n") }}</div>
                @endif
            </div>
            @empty
            <div class="empty-state">Tidak ada kegiatan tercatat.</div>
            @endforelse
        </div>
    </div>

    {{-- Kendaraan --}}
    @if($pekerjaan->kondisiKendaraan->isNotEmpty())
    <div class="pub-card">
        <div class="pub-card-head">
            <div class="pc-icon"><i class="fas fa-car-side"></i></div>
            <h2>Kendaraan Digunakan</h2>
        </div>
        <div class="pub-card-body">
            @foreach($pekerjaan->kondisiKendaraan as $kk)
            @php
                $jarak     = max(0, ($kk->km_akhir ?? 0) - ($kk->km_awal ?? 0));
                $bbmDiff   = ($kk->bbm_akhir ?? 0) - ($kk->bbm_awal ?? 0);
                $etollDiff = ($kk->saldo_akhir_etoll ?? 0) - ($kk->saldo_awal_etoll ?? 0);
                $etollUsed = abs($etollDiff);
            @endphp
            <div class="veh-block">
                <div class="veh-block-head">
                    <div class="vb-icon"><i class="fas fa-car"></i></div>
                    <div>
                        <div class="vb-plate">{{ $kk->kendaraan->nopol_kend ?? '-' }}</div>
                        @if($kk->kendaraan && $kk->kendaraan->merk_kend)
                            <div class="vb-merk">{{ $kk->kendaraan->merk_kend }}</div>
                        @endif
                    </div>
                </div>

                <table class="detail-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Awal</th>
                            <th>Akhir</th>
                            <th>Terpakai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="dt-label"><i class="fas fa-gauge-high"></i> Odometer</td>
                            <td>{{ number_format($kk->km_awal ?? 0, 0, ',', '.') }}</td>
                            <td>{{ number_format($kk->km_akhir ?? 0, 0, ',', '.') }}</td>
                            <td class="dt-strong">{{ number_format($jarak, 1) }} km</td>
                        </tr>
                        <tr>
                            <td class="dt-label"><i class="fas fa-gas-pump"></i> BBM</td>
                            <td>{{ $kk->bbm_awal ?? 0 }}%</td>
                            <td>{{ $kk->bbm_akhir ?? 0 }}%</td>
                            <td class="dt-strong">
                                @if($bbmDiff > 0) +{{ $bbmDiff }}%
                                @elseif($bbmDiff < 0) -{{ abs($bbmDiff) }}%
                                @else — @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="dt-label"><i class="fas fa-credit-card"></i> E-Toll</td>
                            <td>{{ number_format($kk->saldo_awal_etoll ?? 0, 0, ',', '.') }}</td>
                            <td>{{ number_format($kk->saldo_akhir_etoll ?? 0, 0, ',', '.') }}</td>
                            <td class="dt-strong">
                                @if($etollDiff > 0) +Rp {{ number_format($etollUsed, 0, ',', '.') }}
                                @else Rp {{ number_format($etollUsed, 0, ',', '.') }}
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>

                @if($kk->kebersihan_awal || $kk->kebersihan_akhir)
                <div class="veh-metrics mt-2">
                    <div class="vm-item">
                        <div class="vm-value">{{ $kk->kebersihan_awal ?? '-' }}</div>
                        <div class="vm-label">Kebersihan Awal</div>
                    </div>
                    <div class="vm-item">
                        <div class="vm-value">{{ $kk->kebersihan_akhir ?? '-' }}</div>
                        <div class="vm-label">Kebersihan Akhir</div>
                    </div>
                </div>
                @endif

                @php
                    $fotoAwal = [
                        'foto_msk_1' => 'Kendaraan',
                        'foto_msk_2' => 'Saldo E-Toll',
                        'foto_msk_3' => 'Odometer',
                    ];
                    $fotoAkhir = [
                        'foto_plg_1' => 'Kendaraan',
                        'foto_plg_2' => 'Saldo E-Toll',
                        'foto_plg_3' => 'Odometer',
                    ];
                    $adaFotoAwal  = collect($fotoAwal)->keys()->contains(fn($f) => !empty($kk->{$f}));
                    $adaFotoAkhir = collect($fotoAkhir)->keys()->contains(fn($f) => !empty($kk->{$f}));
                @endphp
                @if($adaFotoAwal || $adaFotoAkhir)
                <div class="photo-gallery">
                    @if($adaFotoAwal)
                    <div class="pg-group">
                        <div class="pg-label">Foto Awal</div>
                        <div class="pg-row">
                            @foreach($fotoAwal as $field => $label)
                                @if(!empty($kk->{$field}))
                                <a href="javascript:void(0)" onclick="bukaFotoPreview('{{ asset('storage/'.$kk->{$field}) }}', '{{ $label }}')">
                                    <img src="{{ asset('storage/'.$kk->{$field}) }}" alt="{{ $label }}" title="{{ $label }}">
                                </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    @endif
                    @if($adaFotoAkhir)
                    <div class="pg-group">
                        <div class="pg-label">Foto Akhir</div>
                        <div class="pg-row">
                            @foreach($fotoAkhir as $field => $label)
                                @if(!empty($kk->{$field}))
                                <a href="javascript:void(0)" onclick="bukaFotoPreview('{{ asset('storage/'.$kk->{$field}) }}', '{{ $label }}')">
                                    <img src="{{ asset('storage/'.$kk->{$field}) }}" alt="{{ $label }}" title="{{ $label }}">
                                </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <div class="pub-footer">
        <i class="fas fa-shield-halved"></i> Laporan ini dibuat otomatis oleh sistem Absensi Driver OREMUS Group.<br>
        Dibagikan oleh {{ $driver->nama_kry ?? 'driver' }} &middot; tidak memerlukan login.
    </div>

</div>

{{-- Modal preview foto (dipakai oleh semua foto kondisi kendaraan di atas,
     supaya buka foto tidak pindah ke tab baru) --}}
<div class="foto-preview-overlay" id="fotoPreviewOverlay" onclick="tutupFotoPreview(event)">
    <button type="button" class="foto-preview-close" onclick="tutupFotoPreview(event)">&times;</button>
    <img id="fotoPreviewImg" src="" alt="">
    <div class="foto-preview-caption" id="fotoPreviewCaption"></div>
</div>
<script>
    function bukaFotoPreview(src, label) {
        var overlay = document.getElementById('fotoPreviewOverlay');
        document.getElementById('fotoPreviewImg').src = src;
        document.getElementById('fotoPreviewCaption').textContent = label || '';
        overlay.classList.add('is-open');
    }
    function tutupFotoPreview(e) {
        if (e && e.target && e.target.tagName === 'IMG') return;
        document.getElementById('fotoPreviewOverlay').classList.remove('is-open');
        document.getElementById('fotoPreviewImg').src = '';
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') tutupFotoPreview();
    });
</script>
</body>
</html>
