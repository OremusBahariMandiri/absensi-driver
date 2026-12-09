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
            grid-template-columns: repeat(3, 1fr);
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

        /* Kegiatan list */
        .keg-item { display: flex; gap: .65rem; padding: .6rem 0; }
        .keg-item + .keg-item { border-top: 1px solid #f3f4f6; }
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
        $durMin  = ($mulKeg && $selKeg) ? $selKeg->diffInMinutes($mulKeg) : null;
        $durJ    = $durMin !== null ? intdiv($durMin, 60) : null;
        $durM    = $durMin !== null ? ($durMin % 60) : null;
        $totalKm      = $pekerjaan->kondisiKendaraan->sum(fn($k) => max(0, ($k->km_akhir ?? 0) - ($k->km_awal ?? 0)));
        // BBM & E-Toll: hitung SELISIH bersih (akhir - awal), bukan cuma yang
        // berkurang — supaya kalau BBM diisi ulang (akhir > awal) tetap
        // kelihatan sebagai penambahan ("+X%"), bukan hilang jadi "—".
        $totalBbmDiff   = $pekerjaan->kondisiKendaraan->sum(fn($k) => ($k->bbm_akhir ?? 0) - ($k->bbm_awal ?? 0));
        $totalEtollDiff = $pekerjaan->kondisiKendaraan->sum(fn($k) => ($k->saldo_akhir_etoll ?? 0) - ($k->saldo_awal_etoll ?? 0));
        $totalEtoll     = $totalEtollDiff < 0 ? abs($totalEtollDiff) : 0;
    @endphp

    {{-- Hero --}}
    <div class="hero-card">
        <span class="status-pill"><i class="fas fa-circle-check"></i> Laporan Selesai</span>
        <h1>{{ $driver->nama_kry ?? 'Driver' }}</h1>
        <div class="hero-sub">{{ $mulKeg ? $mulKeg->translatedFormat('l, d F Y') : '-' }}</div>

        <div class="hero-stats">
            <div class="hs-item">
                <div class="hs-value">{{ $durJ !== null ? $durJ.'j '.$durM.'m' : '-' }}</div>
                <div class="hs-label">Durasi Kerja</div>
            </div>
            <div class="hs-item">
                <div class="hs-value">{{ $pekerjaan->kegiatan->count() }}</div>
                <div class="hs-label">Kegiatan</div>
            </div>
            <div class="hs-item">
                <div class="hs-value">{{ number_format($totalKm, 0) }} km</div>
                <div class="hs-label">Jarak Tempuh</div>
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
                <div class="ig-item">
                    <div class="ig-label">Jam Mulai</div>
                    <div class="ig-value">{{ $mulKeg ? $mulKeg->format('H:i') : '-' }}</div>
                </div>
                <div class="ig-item">
                    <div class="ig-label">Jam Selesai</div>
                    <div class="ig-value">{{ $selKeg ? $selKeg->format('H:i') : '-' }}</div>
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
                    <div class="ug-value">Rp {{ number_format($totalEtoll, 0, ',', '.') }}</div>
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
            @forelse($pekerjaan->kegiatan as $k)
            <div class="keg-item">
                <div class="keg-num">{{ $k->urutan }}</div>
                <div class="flex-grow-1">
                    <div class="keg-title">
                        @if($k->kendaraan)<span>{{ $k->kendaraan->nopol_kend }}</span>@endif
                        @if($k->kendaraan && $k->layanan)<span class="sep">&middot;</span>@endif
                        @if($k->layanan)<span class="layanan">{{ $k->layanan->nama_layanan }}</span>@endif
                        @if($k->is_jalan_dinas)
                            <span class="tag-dinas"><i class="fas fa-road"></i> Jalan Dinas</span>
                        @endif
                    </div>
                    @if($k->ket_kegiatan)
                        <div class="keg-desc">{{ $k->ket_kegiatan }}</div>
                    @endif
                </div>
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
                $etollUsed = $etollDiff < 0 ? abs($etollDiff) : 0;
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
                            <td class="dt-strong">Rp {{ number_format($etollUsed, 0, ',', '.') }}</td>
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
                                <a href="{{ asset('storage/'.$kk->{$field}) }}" target="_blank" rel="noopener">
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
                                <a href="{{ asset('storage/'.$kk->{$field}) }}" target="_blank" rel="noopener">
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
</body>
</html>
