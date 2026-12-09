@extends('layouts.app')

@section('content')
<div class="ad-page ad-page-wide">

    @php
        $isOwner    = $pekerjaan->absensiDriver->id_kode_a01 === auth()->user()->id_kode;
        $isAdmin    = in_array(auth()->user()->role, ['admin', 'superadmin']);
        $isDriverViewer = auth()->user()->isDriver();
        // Role lain (bukan driver/admin) yang diberi permission RBAC pada
        // menu "pekerjaan-driver" juga boleh mengelola laporan driver
        // manapun — tidak dibatasi kepemilikan ataupun tempo 2 hari, karena
        // bukan driver yang bersangkutan.
        $bolehRbacUbah  = !$isDriverViewer && auth()->user()->hasAccess('pekerjaan-driver', 'ubah');
        $bolehRbacHapus = !$isDriverViewer && auth()->user()->hasAccess('pekerjaan-driver', 'hapus');
        $canManage  = $isOwner || $isAdmin || $bolehRbacUbah || $bolehRbacHapus;
        $selesai    = $pekerjaan->wktu_sel_keg !== null;
        // Laporan (selesai ataupun belum) masih boleh diubah selama dalam
        // tempo 2 hari sejak absen pulang, DAN role Driver memang diberi hak
        // akses 'ubah' pada menu "pekerjaan-driver" — menu ini SENGAJA
        // terpisah dari "absensi-driver" (Edit Absensi/jam masuk-pulang)
        // karena "Edit Laporan Pekerjaan" adalah fitur berbeda yang perlu
        // bisa diatur independen. Admin & role RBAC lain (staff/IT dll)
        // selalu boleh kapan saja, tidak dibatasi tempo.
        $canEditLaporan = $isAdmin || $bolehRbacUbah || (
            $isOwner
            && $pekerjaan->absensiDriver->boleh_edit_laporan
            && auth()->user()->hasAccess('pekerjaan-driver', 'ubah')
        );
        $canHapusKegiatan = $isAdmin || $bolehRbacHapus || (
            $isOwner
            && $pekerjaan->absensiDriver->boleh_edit_laporan
            && auth()->user()->hasAccess('pekerjaan-driver', 'hapus')
        );
        $mulKeg     = $pekerjaan->wktu_mul_keg;
        $selKeg     = $pekerjaan->wktu_sel_keg;
        $durMin     = ($mulKeg && $selKeg) ? $selKeg->diffInMinutes($mulKeg) : null;
        $durJ       = $durMin !== null ? floor($durMin / 60) : null;
        $durM       = $durMin !== null ? ($durMin % 60) : null;

        $mulaiAbs   = $pekerjaan->absensiDriver->wktu_mul_abs;
        $selesaiAbs = $pekerjaan->absensiDriver->wktu_sel_abs;
        $durAbsMin  = ($mulaiAbs && $selesaiAbs) ? $selesaiAbs->diffInMinutes($mulaiAbs) : null;
        $durAbsJ    = $durAbsMin !== null ? floor($durAbsMin / 60) : null;
        $durAbsM    = $durAbsMin !== null ? ($durAbsMin % 60) : null;
    @endphp

    {{-- ===== Header ===== --}}
    <div class="ad-header">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('absensi.show', $pekerjaan->absensiDriver->id) }}" class="ad-icon-btn" title="Kembali">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="ad-title" style="font-size:1.3rem;">Laporan Harian</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 ad-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('absensi.index') }}">Absensi Driver</a></li>
                        <li class="breadcrumb-item active">Laporan</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if($selesai)
                <span class="chip chip-success chip-lg">Selesai</span>
            @else
                <span class="chip chip-warning chip-lg">Berjalan</span>
            @endif
            @if($isOwner && !$isAdmin && $pekerjaan->absensiDriver->wktu_sel_abs)
                @if($pekerjaan->absensiDriver->boleh_edit_laporan)
                    <span class="chip chip-warning chip-lg countdown-badge"
                          data-deadline="{{ $pekerjaan->absensiDriver->batas_laporan->toIso8601String() }}"
                          title="Batas waktu mengubah laporan & data kendaraan">
                        <i class="fas fa-hourglass-half me-1"></i>menghitung...
                    </span>
                @else
                    <span class="chip chip-danger chip-lg" title="Batas waktu mengubah laporan & data kendaraan sudah lewat">
                        <i class="fas fa-lock me-1"></i>Lewat Tempo — Terkunci
                    </span>
                @endif
            @endif
        </div>
    </div>

    {{-- Alert --}}
    @foreach(['success','error','info'] as $t)
    @if(session($t))
    <div class="alert alert-{{ $t === 'error' ? 'danger' : $t }} alert-dismissible fade show ad-alert" role="alert">
        {{ session($t) }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @endforeach
    @if($errors->any())
    <div class="alert alert-danger ad-alert">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
    @endif

    {{-- ===== RINGKASAN (hanya setelah selesai) ===== --}}
    @if($selesai)
    @php
        $totalKm       = $pekerjaan->kondisiKendaraan->sum(fn($k) => max(0, ($k->km_akhir ?? 0) - ($k->km_awal ?? 0)));
        $etollHeroDiff = $pekerjaan->kondisiKendaraan->sum(fn($k) => ($k->saldo_akhir_etoll ?? 0) - ($k->saldo_awal_etoll ?? 0));
        $jumlahKend    = $pekerjaan->kondisiKendaraan->count();
    @endphp
    <div class="ad-hero mb-3">
        <div class="ad-hero-grid">
            <div class="ad-hero-tile">
                <i class="fas fa-clock"></i>
                <div class="ad-hero-value">{{ $durJ }}j {{ $durM }}m</div>
                <div class="ad-hero-label">Durasi Kerja</div>
            </div>
            <div class="ad-hero-tile">
                <i class="fas fa-route"></i>
                <div class="ad-hero-value">{{ number_format($totalKm, 1) }} km</div>
                <div class="ad-hero-label">Total Jarak</div>
            </div>
            <div class="ad-hero-tile">
                <i class="fas fa-credit-card"></i>
                <div class="ad-hero-value">
                    @if($etollHeroDiff > 0)
                        +Rp {{ number_format($etollHeroDiff) }}
                    @else
                        Rp {{ number_format(abs($etollHeroDiff)) }}
                    @endif
                </div>
                <div class="ad-hero-label">E-Toll Terpakai</div>
            </div>
            <div class="ad-hero-tile">
                <i class="fas fa-list-check"></i>
                <div class="ad-hero-value">{{ $pekerjaan->kegiatan->count() }}</div>
                <div class="ad-hero-label">{{ $jumlahKend }} Kendaraan</div>
            </div>
        </div>
    </div>
    @endif

    {{-- ===== BAGIKAN LAPORAN ===== --}}
    @if($selesai && $pekerjaan->share_token)
    <div class="ad-section mb-3">
        <div class="d-flex align-items-center gap-2 mb-2">
            <div class="ad-icon-btn" style="background:var(--light-blue,#eff6ff);color:var(--primary-blue,#2563eb);pointer-events:none;">
                <i class="fas fa-share-nodes"></i>
            </div>
            <div>
                <div class="fw-semibold" style="font-size:.88rem">Bagikan Laporan</div>
                <div class="text-muted" style="font-size:.76rem">Link ini bisa dibuka siapa saja tanpa login, berisi kegiatan hari ini.</div>
            </div>
        </div>
        <div class="input-group">
            <input type="text" class="form-control form-control-sm" id="shareLinkInput"
                value="{{ $pekerjaan->share_url }}" readonly onclick="this.select()">
            <button class="btn btn-primary btn-sm" type="button" id="btnCopyShareLink">
                <i class="fas fa-copy me-1"></i> Salin
            </button>
            <a class="btn btn-success btn-sm" target="_blank" rel="noopener"
               href="https://wa.me/?text={{ urlencode('Laporan kegiatan hari ini: ' . $pekerjaan->share_url) }}">
                <i class="fab fa-whatsapp me-1"></i> WhatsApp
            </a>
        </div>
    </div>
    @endif

    {{-- ===== INFO LAPORAN ===== --}}
    <div class="ad-section mb-3">
        <div class="ad-section-header">
            <h2><i class="fas fa-info-circle me-2 text-primary"></i>Info Laporan</h2>
            @if($canEditLaporan)
            <a href="{{ route('pekerjaan.edit', $pekerjaan->id) }}" class="ad-link-btn ad-link-btn-soft">
                <i class="fas fa-edit me-1"></i> Edit
            </a>
            @endif
        </div>

        <div class="ad-stat-row mb-2">
            <div class="ad-stat-tile">
                <div class="ad-stat-label">Driver</div>
                <div class="ad-stat-value" style="font-size:.95rem;">{{ $pekerjaan->absensiDriver->user->nama_kry ?? '-' }}</div>
            </div>
            <div class="ad-stat-tile">
                <div class="ad-stat-label">Tanggal</div>
                <div class="ad-stat-value" style="font-size:.95rem;">{{ $mulKeg?->format('d M Y') ?? '-' }}</div>
            </div>
        </div>

        <div class="ad-stat-group-label"><i class="fas fa-fingerprint me-1"></i>Absensi</div>
        <div class="ad-stat-row">
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-sign-in-alt text-success me-1"></i>Masuk</div>
                <div class="ad-stat-value">{{ $mulaiAbs?->format('H:i') ?? '-' }}</div>
            </div>
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-sign-out-alt text-danger me-1"></i>Pulang</div>
                <div class="ad-stat-value {{ !$selesaiAbs ? 'text-muted' : '' }}">{{ $selesaiAbs ? $selesaiAbs->format('H:i') : '—' }}</div>
            </div>
            @if($durAbsMin !== null)
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-hourglass-half text-primary me-1"></i>Durasi</div>
                <div class="ad-stat-value">{{ $durAbsJ }}j {{ $durAbsM }}m</div>
            </div>
            @endif
        </div>

        <hr class="my-3">
        <div class="ad-stat-group-label"><i class="fas fa-list-check me-1"></i>Kegiatan</div>
        <div class="ad-stat-row">
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-play text-success me-1"></i>Mulai</div>
                <div class="ad-stat-value">{{ $mulKeg?->format('H:i') ?? '-' }}</div>
            </div>
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-stop text-danger me-1"></i>Selesai</div>
                <div class="ad-stat-value {{ $selesai ? '' : 'text-muted' }}">{{ $selesai ? $selKeg->format('H:i') : '—' }}</div>
            </div>
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-hourglass-half text-primary me-1"></i>Durasi</div>
                @if($durMin !== null)
                <div class="ad-stat-value">{{ $durJ }}j {{ $durM }}m</div>
                @else
                <div class="ad-stat-value text-muted" style="font-size:.95rem;">Belum selesai</div>
                @endif
            </div>
        </div>

        @if(!$isDriverViewer && ($pekerjaan->lok_mul_keg || $pekerjaan->lok_sel_keg))
        <hr class="my-3">
        <div class="row g-2">
            <div class="col-sm-6">
                <div class="ad-stat-label mb-1">Lokasi Awal</div>
                <div class="small">{{ $pekerjaan->lok_mul_keg ?: '-' }}</div>
            </div>
            <div class="col-sm-6">
                <div class="ad-stat-label mb-1">Lokasi Akhir</div>
                <div class="small">{{ $pekerjaan->lok_sel_keg ?: '-' }}</div>
            </div>
        </div>
        @endif
        @if($pekerjaan->catatan_awal_keg || $pekerjaan->catatan_akhir_keg)
        <hr class="my-3">
        @if($pekerjaan->catatan_awal_keg)
        <div class="mb-2">
            <div class="ad-stat-label mb-1">Catatan Awal</div>
            <div class="text-muted small" style="white-space: pre-line;">{{ $pekerjaan->catatan_awal_keg }}</div>
        </div>
        @endif
        @if($pekerjaan->catatan_akhir_keg)
        <div>
            <div class="ad-stat-label mb-1">Catatan Akhir</div>
            <div class="text-muted small" style="white-space: pre-line;">{{ $pekerjaan->catatan_akhir_keg }}</div>
        </div>
        @endif
        @endif
    </div>

    {{-- ===== KONDISI KENDARAAN ===== --}}
    @if($selesai && $pekerjaan->kondisiKendaraan->isNotEmpty())
    <div class="ad-section mb-3">
        <div class="ad-section-header">
            <h2><i class="fas fa-car me-2 text-primary"></i>Kondisi Kendaraan</h2>
        </div>

        {{-- Desktop: tabel --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover table-sm mb-0 align-middle" style="border-collapse:separate; border-spacing:0;">
                <thead>
                    <tr class="text-center">
                        <th rowspan="2" class="align-middle" style="min-width:130px; border-bottom:2px solid #dee2e6; border-right:2px solid #dee2e6; background:#f8f9fa;">Kendaraan</th>
                        <th colspan="3" style="background:#dcfce7; border-bottom:0; border-left:0; border-right:2px solid #dee2e6;">Odometer (km)</th>
                        <th colspan="3" style="background:#fef9c3; border-bottom:0; border-left:0; border-right:2px solid #dee2e6;">BBM (%)</th>
                        <th colspan="3" style="background:#ffe4e6; border-bottom:0; border-left:0; border-right:{{ $pekerjaan->kondisiKendaraan->whereNotNull('saldo_kas_awal')->isNotEmpty() ? '2px solid #dee2e6' : '0' }};">E-Toll (Rp)</th>
                        @if($pekerjaan->kondisiKendaraan->whereNotNull('saldo_kas_awal')->isNotEmpty())
                        <th colspan="3" style="background:#f3e8ff; border-bottom:0; border-left:0;">Kas (Rp)</th>
                        @endif
                    </tr>
                    <tr class="text-center small text-muted">
                        <th style="background:#f0fdf4; border-right:1px solid #e5e7eb; font-weight:400;">Awal</th>
                        <th style="background:#f0fdf4; border-right:1px solid #e5e7eb; font-weight:400;">Akhir</th>
                        <th style="background:#f0fdf4; border-right:2px solid #dee2e6; font-weight:700; color:#166534;">Selisih</th>
                        <th style="background:#fefce8; border-right:1px solid #e5e7eb; font-weight:400;">Awal</th>
                        <th style="background:#fefce8; border-right:1px solid #e5e7eb; font-weight:400;">Akhir</th>
                        <th style="background:#fefce8; border-right:2px solid #dee2e6; font-weight:700; color:#854d0e;">Terpakai</th>
                        <th style="background:#fff1f2; border-right:1px solid #e5e7eb; font-weight:400;">Awal</th>
                        <th style="background:#fff1f2; border-right:1px solid #e5e7eb; font-weight:400;">Akhir</th>
                        <th style="background:#fff1f2; border-right:{{ $pekerjaan->kondisiKendaraan->whereNotNull('saldo_kas_awal')->isNotEmpty() ? '2px solid #dee2e6' : '0' }}; font-weight:700; color:#9f1239;">Terpakai</th>
                        @if($pekerjaan->kondisiKendaraan->whereNotNull('saldo_kas_awal')->isNotEmpty())
                        <th style="background:#faf5ff; border-right:1px solid #e5e7eb; font-weight:400;">Awal</th>
                        <th style="background:#faf5ff; border-right:1px solid #e5e7eb; font-weight:400;">Akhir</th>
                        <th style="background:#faf5ff; font-weight:700; color:#6b21a8;">Terpakai</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($pekerjaan->kondisiKendaraan as $kondisi)
                    @php
                        $kmSel      = max(0, ($kondisi->km_akhir ?? 0) - ($kondisi->km_awal ?? 0));
                        $bbmSelDiff = ($kondisi->bbm_akhir ?? 0) - ($kondisi->bbm_awal ?? 0);
                        $etollSelDiff = ($kondisi->saldo_akhir_etoll ?? 0) - ($kondisi->saldo_awal_etoll ?? 0);
                        $etollSel   = abs($etollSelDiff);
                        $kasAwal    = $kondisi->saldo_kas_awal ?? null;
                        $kasAkhir   = $kondisi->saldo_kas_akhir ?? null;
                        $kasSel     = ($kasAwal !== null && $kasAkhir !== null) ? max(0, $kasAwal - $kasAkhir) : null;
                        $hasKas     = $pekerjaan->kondisiKendaraan->whereNotNull('saldo_kas_awal')->isNotEmpty();
                    @endphp
                    <tr>
                        <td style="border-right:2px solid #dee2e6;">
                            <div class="fw-semibold small">{{ $kondisi->kendaraan?->nopol_kend ?? '-' }}</div>
                            <div class="text-muted" style="font-size:.75rem;">{{ $kondisi->kendaraan?->merk_kend }}</div>
                        </td>
                        <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ number_format($kondisi->km_awal ?? 0, 0, ',', '.') }}</td>
                        <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ number_format($kondisi->km_akhir ?? 0, 0, ',', '.') }}</td>
                        <td class="text-center small fw-bold text-primary" style="border-right:2px solid #dee2e6;">{{ number_format($kmSel, 1, ',', '.') }} km</td>
                        <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ $kondisi->bbm_awal ?? 0 }}%</td>
                        <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ $kondisi->bbm_akhir ?? 0 }}%</td>
                        <td class="text-center small fw-bold" style="border-right:2px solid #dee2e6; color:{{ $bbmSelDiff != 0 ? '#854d0e' : '#aaa' }};">
                            @if($bbmSelDiff > 0) +{{ $bbmSelDiff }}%
                            @elseif($bbmSelDiff < 0) -{{ abs($bbmSelDiff) }}%
                            @else — @endif
                        </td>
                        <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ number_format($kondisi->saldo_awal_etoll ?? 0, 0, ',', '.') }}</td>
                        <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ number_format($kondisi->saldo_akhir_etoll ?? 0, 0, ',', '.') }}</td>
                        <td class="text-center small fw-bold" style="border-right:{{ $hasKas ? '2px solid #dee2e6' : '0' }}; color:{{ $etollSelDiff != 0 ? '#9f1239' : '#aaa' }};">
                            @if($etollSelDiff > 0) +Rp {{ number_format($etollSel, 0, ',', '.') }}
                            @else Rp {{ number_format($etollSel, 0, ',', '.') }}
                            @endif
                        </td>
                        @if($hasKas)
                        <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ $kasAwal !== null ? number_format($kasAwal, 0, ',', '.') : '—' }}</td>
                        <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ $kasAkhir !== null ? number_format($kasAkhir, 0, ',', '.') : '—' }}</td>
                        <td class="text-center small fw-bold" style="color:{{ ($kasSel !== null && $kasSel > 0) ? '#6b21a8' : '#aaa' }};">
                            {{ ($kasSel !== null && $kasSel > 0) ? 'Rp ' . number_format($kasSel, 0, ',', '.') : '—' }}
                        </td>
                        @endif
                    </tr>
                    @if($kondisi->kebersihan_akhir || $kondisi->catatan_akhir)
                    <tr>
                        <td colspan="{{ $hasKas ? 13 : 10 }}" class="small text-muted py-1 ps-3" style="background:#fafafa; border-top:0; white-space: pre-line;">
                            @if($kondisi->kebersihan_akhir)
                                <i class="fas fa-broom me-1 text-secondary"></i>Kebersihan: {{ $kondisi->kebersihan_akhir }}
                            @endif
                            @if($kondisi->catatan_akhir)
                                &nbsp;·&nbsp;<i class="fas fa-comment me-1 text-secondary"></i>{{ $kondisi->catatan_akhir }}
                            @endif
                        </td>
                    </tr>
                    @endif
                    @php
                        $fotoAwal = ['foto_msk_1' => 'Kendaraan', 'foto_msk_2' => 'Saldo E-Toll', 'foto_msk_3' => 'Odometer'];
                        $fotoAkhir = ['foto_plg_1' => 'Kendaraan', 'foto_plg_2' => 'Saldo E-Toll', 'foto_plg_3' => 'Odometer'];
                        $adaFotoAwal  = collect($fotoAwal)->keys()->contains(fn($f) => !empty($kondisi->{$f}));
                        $adaFotoAkhir = collect($fotoAkhir)->keys()->contains(fn($f) => !empty($kondisi->{$f}));
                    @endphp
                    @if($adaFotoAwal || $adaFotoAkhir)
                    <tr>
                        <td colspan="{{ $hasKas ? 13 : 10 }}" class="py-2 ps-3" style="background:#fafafa; border-top:0;">
                            <div class="d-flex flex-wrap gap-3">
                                @if($adaFotoAwal)
                                <div>
                                    <div class="text-muted" style="font-size:.68rem;font-weight:600">FOTO AWAL</div>
                                    <div class="d-flex gap-2 mt-1">
                                        @foreach($fotoAwal as $field => $label)
                                            @if(!empty($kondisi->{$field}))
                                            <a href="javascript:void(0)" onclick="bukaFotoPreview('{{ asset('storage/'.$kondisi->{$field}) }}', '{{ $label }}')" title="{{ $label }}">
                                                <img src="{{ asset('storage/'.$kondisi->{$field}) }}" alt="{{ $label }}"
                                                    style="width:56px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;cursor:zoom-in">
                                            </a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                                @if($adaFotoAkhir)
                                <div>
                                    <div class="text-muted" style="font-size:.68rem;font-weight:600">FOTO AKHIR</div>
                                    <div class="d-flex gap-2 mt-1">
                                        @foreach($fotoAkhir as $field => $label)
                                            @if(!empty($kondisi->{$field}))
                                            <a href="javascript:void(0)" onclick="bukaFotoPreview('{{ asset('storage/'.$kondisi->{$field}) }}', '{{ $label }}')" title="{{ $label }}">
                                                <img src="{{ asset('storage/'.$kondisi->{$field}) }}" alt="{{ $label }}"
                                                    style="width:56px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;cursor:zoom-in">
                                            </a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endif
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: card list --}}
        <div class="d-block d-md-none">
            @foreach($pekerjaan->kondisiKendaraan as $kondisi)
            @php
                $kmSel2    = max(0, ($kondisi->km_akhir ?? 0) - ($kondisi->km_awal ?? 0));
                $bbmSel2Diff = ($kondisi->bbm_akhir ?? 0) - ($kondisi->bbm_awal ?? 0);
                $etollSel2Diff = ($kondisi->saldo_akhir_etoll ?? 0) - ($kondisi->saldo_awal_etoll ?? 0);
                $etollSel2 = abs($etollSel2Diff);
            @endphp
            <div class="keg-card">
                <div class="keg-card-kendaraan mb-2">
                    <i class="fas fa-truck me-1 text-primary"></i>
                    {{ $kondisi->kendaraan?->nopol_kend ?? '-' }}
                    <span class="text-muted fw-normal">— {{ $kondisi->kendaraan?->merk_kend }}</span>
                </div>
                <div class="ad-stat-row">
                    <div class="ad-stat-tile">
                        <div class="ad-stat-label">Odometer</div>
                        <div class="ad-stat-value" style="font-size:.95rem;">{{ number_format($kmSel2, 1) }} km</div>
                    </div>
                    <div class="ad-stat-tile">
                        <div class="ad-stat-label">BBM Terpakai</div>
                        <div class="ad-stat-value" style="font-size:.95rem;">
                            @if($bbmSel2Diff > 0) +{{ $bbmSel2Diff }}%
                            @elseif($bbmSel2Diff < 0) -{{ abs($bbmSel2Diff) }}%
                            @else — @endif
                        </div>
                    </div>
                    <div class="ad-stat-tile">
                        <div class="ad-stat-label">E-Toll</div>
                        <div class="ad-stat-value" style="font-size:.95rem;">
                            @if($etollSel2Diff > 0) +Rp {{ number_format($etollSel2, 0, ',', '.') }}
                            @else Rp {{ number_format($etollSel2, 0, ',', '.') }}
                            @endif
                        </div>
                    </div>
                </div>
                @if($kondisi->kebersihan_akhir || $kondisi->catatan_akhir)
                <div class="keg-card-ket mt-2">
                    @if($kondisi->kebersihan_akhir)<i class="fas fa-broom me-1"></i>{{ $kondisi->kebersihan_akhir }}@endif
                    @if($kondisi->catatan_akhir)&nbsp;·&nbsp;{{ $kondisi->catatan_akhir }}@endif
                </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ===== DAFTAR KEGIATAN ===== --}}
    <div class="ad-section mb-3">
        <div class="ad-section-header">
            <h2>
                <i class="fas fa-list-check me-2 text-primary"></i> Daftar Kegiatan
                <span class="text-muted fw-normal" style="font-size:.85rem;">({{ $pekerjaan->kegiatan->count() }})</span>
            </h2>
            @if($canEditLaporan)
            <button type="button" class="ad-link-btn" style="background:linear-gradient(135deg,#22c55e,#16a34a);" onclick="toggleFormTambahKegiatan()">
                <i class="fas fa-plus me-1"></i> Tambah
            </button>
            @endif
        </div>

        {{-- ===== Form Tambah Kegiatan (inline, bukan modal) ===== --}}
        @if($canEditLaporan)
        <div id="formTambahKegiatan" class="ad-inline-form mb-3" style="display:{{ $errors->any() ? 'block' : 'none' }};">
            <form action="{{ route('pekerjaan.kegiatan.store', $pekerjaan->id) }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <label class="form-label fw-semibold">Kendaraan <span class="text-danger">*</span></label>
                        <select class="form-select" name="id_kode_a03" required>
                            <option value="" disabled selected>-- Pilih --</option>
                            @foreach($kendaraans as $k)
                            <option value="{{ $k->id_kode }}" @selected(old('id_kode_a03') === $k->id_kode)>{{ $k->nopol_kend }} - {{ $k->merk_kend }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label fw-semibold">
                            Layanan <span class="text-danger">*</span>
                            <span class="text-muted fw-normal" style="font-size:.78rem;">(bisa pilih lebih dari satu)</span>
                        </label>
                        <div class="ad-layanan-check-group">
                            @foreach($layanans as $l)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="id_kode_a04[]"
                                    id="layanan_{{ $l->id_kode }}" value="{{ $l->id_kode }}"
                                    @checked(is_array(old('id_kode_a04')) && in_array($l->id_kode, old('id_kode_a04')))>
                                <label class="form-check-label" for="layanan_{{ $l->id_kode }}">{{ $l->nama_layanan }}</label>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Keterangan <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="ket_kegiatan" rows="2" required
                            placeholder="Deskripsi kegiatan / tujuan perjalanan">{{ old('ket_kegiatan') }}</textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch"
                                id="inline_jalan_dinas" name="is_jalan_dinas" value="1" @checked(old('is_jalan_dinas'))>
                            <label class="form-check-label" for="inline_jalan_dinas">
                                <i class="fas fa-road me-1 text-warning"></i> Ini adalah Jalan Dinas
                            </label>
                        </div>
                    </div>
                    <div class="col-12 d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-secondary" onclick="toggleFormTambahKegiatan()">Batal</button>
                        <button type="submit" class="btn btn-success"><i class="fas fa-plus me-1"></i> Tambahkan</button>
                    </div>
                </div>
            </form>
        </div>
        @endif

        @if($pekerjaan->kegiatan->isEmpty())
        <div class="ad-empty">
            <i class="fas fa-inbox"></i>
            <p>Belum ada kegiatan.</p>
            @if($canEditLaporan)
            <small>Klik <strong>Tambah</strong> untuk mencatat pekerjaan hari ini.</small>
            @endif
        </div>
        @else
        {{-- Desktop: tabel --}}
        <div class="table-responsive d-none d-md-block">
        <table class="table table-hover mb-0 align-middle" style="border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:2px solid #e5e7eb; background:#f9fafb;">
                    <th class="text-center ps-3 py-2 text-muted fw-normal small" style="width:44px;">No</th>
                    <th class="py-2 fw-semibold small" style="min-width:120px;">Kendaraan</th>
                    <th class="py-2 fw-semibold small" style="min-width:140px;">Layanan</th>
                    <th class="py-2 fw-semibold small">Keterangan</th>
                    @if($canEditLaporan)
                    <th class="text-center py-2 pe-3 fw-semibold small" style="width:80px;"></th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @php $kegiatanPerKendaraan = $pekerjaan->kegiatan->groupBy('id_kode_a03'); @endphp
                @foreach($kegiatanPerKendaraan as $idKendaraan => $kegList)
                @php
                    $jumlahBarisGrup = $kegList->count();
                    $keteranganGabungan = $kegList->pluck('ket_kegiatan')->filter()->unique()->implode("\n");
                @endphp
                @foreach($kegList as $keg)
                <tr style="border-bottom:1px solid #f3f4f6;">
                    @if($loop->first)
                    <td class="text-center ps-3 text-muted small py-3" rowspan="{{ $jumlahBarisGrup }}">{{ $loop->parent->index + 1 }}</td>
                    <td class="py-3" rowspan="{{ $jumlahBarisGrup }}">
                        <div class="fw-semibold small">{{ $keg->kendaraan?->nopol_kend ?? '-' }}</div>
                        <div class="text-muted" style="font-size:.75rem;">{{ $keg->kendaraan?->merk_kend }}</div>
                    </td>
                    @endif
                    <td class="small py-3">
                        {{ $keg->layanan?->nama_layanan ?? '-' }}
                        @if($keg->is_jalan_dinas)
                            <span class="fw-semibold small ms-1" style="color:#d97706;">● Jalan Dinas</span>
                        @endif
                    </td>
                    @if($loop->first)
                    <td class="small text-muted py-3" style="white-space: pre-line;" rowspan="{{ $jumlahBarisGrup }}">{{ $keteranganGabungan }}</td>
                    @endif
                    @if(($canEditLaporan || $canHapusKegiatan) && $loop->first)
                    <td class="text-center pe-3 py-3 text-nowrap" rowspan="{{ $jumlahBarisGrup }}">
                        <div class="d-flex justify-content-center gap-1">
                            @if($canEditLaporan)
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-1"
                                data-bs-toggle="modal" data-bs-target="#editKegiatanGroupModal{{ $idKendaraan }}" title="Edit">
                                <i class="fas fa-pen"></i>
                            </button>
                            @endif
                            @if($canHapusKegiatan)
                            <form action="{{ route('pekerjaan.kegiatan.destroyGroup', [$pekerjaan->id, $idKendaraan]) }}"
                                  method="POST" class="d-inline" onsubmit="event.preventDefault(); bukaModalKonfirmasiHapus(this, 'Hapus semua kegiatan kendaraan ini? Tindakan ini tidak bisa dibatalkan.'); return false;">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm py-0 px-1" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                    @endif
                </tr>
                @endforeach
                @endforeach
            </tbody>
        </table>
        </div>

        {{-- Mobile: card list (di-group per kendaraan, 1 kendaraan = 1 card) --}}
        <div class="d-block d-md-none">
            @php $kegiatanPerKendaraanMobile = $pekerjaan->kegiatan->groupBy('id_kode_a03'); @endphp
            @foreach($kegiatanPerKendaraanMobile as $idKendaraan => $kegList)
            @php
                $kegPertama = $kegList->first();
                $keteranganGabunganMobile = $kegList->pluck('ket_kegiatan')->filter()->unique()->implode("\n");
            @endphp
            <div class="keg-card">
                <div class="keg-card-top">
                    <span class="keg-card-no">#{{ $loop->iteration }}</span>
                </div>
                <div class="keg-card-kendaraan">
                    <i class="fas fa-truck me-1 text-primary"></i>
                    {{ $kegPertama->kendaraan?->nopol_kend ?? '-' }}
                    <span class="text-muted fw-normal">— {{ $kegPertama->kendaraan?->merk_kend }}</span>
                </div>
                @if($keteranganGabunganMobile)
                <div class="keg-card-ket">{{ $keteranganGabunganMobile }}</div>
                @endif

                @foreach($kegList as $keg)
                <div class="keg-card-item">
                    <div class="keg-card-layanan">
                        <i class="fas fa-concierge-bell me-1 text-muted"></i>
                        {{ $keg->layanan?->nama_layanan ?? '-' }}
                        @if($keg->is_jalan_dinas)
                            <span class="keg-chip-dinas ms-1"><i class="fas fa-road me-1"></i>Dinas</span>
                        @endif
                    </div>
                </div>
                @endforeach
                @if($canEditLaporan || $canHapusKegiatan)
                <div class="keg-card-actions mt-2">
                    @if($canEditLaporan)
                    <button type="button" class="btn btn-outline-primary btn-sm"
                        data-bs-toggle="modal" data-bs-target="#editKegiatanGroupModal{{ $idKendaraan }}">
                        <i class="fas fa-pen me-1"></i> Edit
                    </button>
                    @endif
                    @if($canHapusKegiatan)
                    <form action="{{ route('pekerjaan.kegiatan.destroyGroup', [$pekerjaan->id, $idKendaraan]) }}"
                          method="POST" class="d-inline" onsubmit="event.preventDefault(); bukaModalKonfirmasiHapus(this, 'Hapus semua kegiatan kendaraan ini? Tindakan ini tidak bisa dibatalkan.'); return false;">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm">
                            <i class="fas fa-trash me-1"></i> Hapus
                        </button>
                    </form>
                    @endif
                </div>
                @endif
            </div>
            @endforeach
        </div>

        @if($canEditLaporan && $pekerjaan->kegiatan->isNotEmpty())
        <div class="mt-3">
            @if($selesai)
            <a href="{{ route('pekerjaan.complete_view', $pekerjaan->id) }}" class="ad-link-btn w-100 justify-content-center" style="background:linear-gradient(135deg,#2563eb,#1d4ed8); padding:.75rem 1rem;">
                <i class="fas fa-pen me-1"></i> Edit Laporan & Data Kendaraan
            </a>
            @else
            <a href="{{ route('pekerjaan.complete_view', $pekerjaan->id) }}" class="ad-link-btn w-100 justify-content-center" style="background:linear-gradient(135deg,#f59e0b,#d97706); padding:.75rem 1rem;">
                <i class="fas fa-check-circle me-1"></i> Selesaikan Laporan & Isi Data Kendaraan
            </a>
            @endif
        </div>
        @endif
        @endif
    </div>

</div>

{{-- Modal edit per kendaraan (digabung: 1 kendaraan = 1 aksi edit utk semua layanannya) --}}
@if($canEditLaporan)
@php $kegiatanPerKendaraanModal = $pekerjaan->kegiatan->groupBy('id_kode_a03'); @endphp
@foreach($kegiatanPerKendaraanModal as $idKendaraan => $kegGrup)
@php
    $kegContoh      = $kegGrup->first();
    $layananTerpilih = $kegGrup->pluck('id_kode_a04')->unique();
    $grupJalanDinas  = $kegGrup->contains(fn($k) => $k->is_jalan_dinas);
    $ketGrup         = $kegGrup->pluck('ket_kegiatan')->filter()->unique()->implode("\n");
@endphp
<div class="modal fade" id="editKegiatanGroupModal{{ $idKendaraan }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-pen me-1"></i> Edit Kegiatan — {{ $kegContoh->kendaraan?->nopol_kend ?? '-' }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pekerjaan.kegiatan.updateGroup', [$pekerjaan->id, $idKendaraan]) }}" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Kendaraan <span class="text-danger">*</span></label>
                            <select class="form-select" name="id_kode_a03" required>
                                @foreach($kendaraans as $k)
                                <option value="{{ $k->id_kode }}" @selected($k->id_kode === $idKendaraan)>
                                    {{ $k->nopol_kend }} - {{ $k->merk_kend }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">
                                Layanan <span class="text-danger">*</span>
                                <span class="text-muted fw-normal" style="font-size:.78rem;">(bisa pilih lebih dari satu)</span>
                            </label>
                            <div class="ad-layanan-check-group">
                                @foreach($layanans as $l)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="id_kode_a04[]"
                                        id="editgrp_layanan_{{ $idKendaraan }}_{{ $l->id_kode }}" value="{{ $l->id_kode }}"
                                        @checked($layananTerpilih->contains($l->id_kode))>
                                    <label class="form-check-label" for="editgrp_layanan_{{ $idKendaraan }}_{{ $l->id_kode }}">{{ $l->nama_layanan }}</label>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Keterangan <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="ket_kegiatan" rows="2" required>{{ $ketGrup }}</textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch"
                                    id="edit_jalan_dinas_grp_{{ $idKendaraan }}" name="is_jalan_dinas" value="1"
                                    @checked($grupJalanDinas)>
                                <label class="form-check-label" for="edit_jalan_dinas_grp_{{ $idKendaraan }}">
                                    <i class="fas fa-road me-1 text-warning"></i> Ini adalah Jalan Dinas
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endif

@include('partials.modal-konfirmasi-hapus')

{{-- Modal preview foto (dipakai oleh semua foto kondisi kendaraan di atas,
     supaya buka foto tidak pindah ke tab baru) --}}
<div class="foto-preview-overlay" id="fotoPreviewOverlay" onclick="tutupFotoPreview(event)"
     style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.85); z-index:2000; align-items:center; justify-content:center; padding:1.5rem;">
    <button type="button" class="foto-preview-close" onclick="tutupFotoPreview(event)"
            style="position:absolute; top:1rem; right:1.2rem; color:#fff; font-size:1.6rem; line-height:1; background:rgba(255,255,255,.12); border:none; width:40px; height:40px; border-radius:50%; cursor:pointer;">&times;</button>
    <img id="fotoPreviewImg" src="" alt="" style="max-width:100%; max-height:85vh; border-radius:10px; box-shadow:0 10px 40px rgba(0,0,0,.5);">
    <div id="fotoPreviewCaption" style="position:absolute; bottom:1.5rem; left:0; right:0; text-align:center; color:#fff; font-size:.8rem; font-weight:600;"></div>
</div>
@endsection

@push('styles')
<style>
    .ad-page { padding: 0 .25rem 2rem; max-width: 900px; margin: 0 auto; }
    .ad-page-wide { max-width: 1100px; }

    .ad-header {
        display: flex; flex-wrap: wrap; gap: .75rem;
        justify-content: space-between; align-items: center;
        margin: 1rem 0 1.25rem;
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
    }
    .ad-title { font-weight: 700; color: var(--text-dark, #1f2937); margin: 0 0 .1rem; }
    .ad-breadcrumb { font-size: .8rem; }
    .ad-alert { border-radius: 14px; border: none; }

    .ad-icon-btn {
        width: 38px; height: 38px; display: flex; align-items: center; justify-content: center;
        border-radius: 10px; background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb);
        border: none; text-decoration: none; font-size: .9rem; cursor: pointer; flex-shrink: 0;
    }
    .ad-icon-btn-danger { background: #fee2e2; color: #b91c1c; }

    .chip {
        display: inline-flex; align-items: center; padding: .28rem .7rem; border-radius: 999px;
        font-size: .75rem; font-weight: 600; white-space: nowrap;
    }
    .chip-lg { padding: .4rem .9rem; font-size: .8rem; }
    .chip-success { background: #dcfce7; color: #15803d; }
    .chip-warning { background: #fef3c7; color: #b45309; }
    .chip-danger  { background: #fee2e2; color: #b91c1c; }

    .ad-hero {
        background: linear-gradient(135deg,#1e3a5f,#2d6a9f); border-radius: 18px; padding: 1rem 1.1rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.08);
    }
    .ad-hero-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: .6rem; }
    @media (min-width: 768px) { .ad-hero-grid { grid-template-columns: repeat(4, 1fr); } }
    .ad-hero-tile { background: rgba(255,255,255,.1); border-radius: 12px; padding: .7rem; text-align: center; color: #fff; }
    .ad-hero-tile i { font-size: 1.15rem; margin-bottom: .3rem; color: #fbbf24; display: block; }
    .ad-hero-value { font-weight: 700; font-size: .98rem; }
    .ad-hero-label { font-size: .68rem; opacity: .78; margin-top: 2px; }

    .ad-section { background: #fff; border-radius: 18px; border: 1px solid var(--border-color, #e5e7eb);
        box-shadow: 0 2px 10px rgba(17,24,39,.05); padding: 1.1rem 1.1rem 1.25rem; }
    .ad-section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: .9rem; flex-wrap: wrap; gap: .5rem; }
    .ad-section-header h2 { font-size: 1.02rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0; }

    .ad-stat-row { display: flex; gap: .6rem; flex-wrap: wrap; }
    .ad-stat-tile { flex: 1 1 100px; background: #f9fafb; border-radius: 14px; padding: .7rem .8rem; text-align: center; }
    .ad-stat-label { font-size: .72rem; color: var(--text-light, #6b7280); font-weight: 600; margin-bottom: .25rem; }
    .ad-stat-group-label {
        font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
        color: var(--primary-blue, #2563eb); margin-bottom: .5rem;
    }
    .ad-stat-value { font-size: 1.02rem; font-weight: 700; color: var(--text-dark, #1f2937); }

    .ad-link-btn {
        display: inline-flex; align-items: center; padding: .5rem 1rem; border-radius: 999px;
        background: var(--primary-blue, #2563eb); color: #fff; font-weight: 600; font-size: .85rem;
        text-decoration: none; border: none; cursor: pointer;
    }
    .ad-link-btn:hover { color: #fff; opacity: .92; }
    .ad-link-btn-soft { background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb); }

    .ad-empty { text-align: center; padding: 2.5rem 1rem; color: var(--text-light, #6b7280); }
    .ad-empty i { font-size: 2rem; opacity: .35; margin-bottom: .6rem; display: block; }

    /* Card kegiatan / kondisi kendaraan (tampilan mobile) */
    .keg-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: .75rem .9rem; margin-bottom: .6rem; }
    .keg-card-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: .4rem; }
    .keg-card-no { font-size: .72rem; font-weight: 700; color: #9ca3af; }
    .keg-chip-dinas { font-size: .68rem; font-weight: 600; color: #b45309; background: #fef3c7; padding: .15rem .5rem; border-radius: 999px; }
    .keg-card-kendaraan { font-size: .88rem; font-weight: 700; color: #111827; margin-bottom: .15rem; }
    .keg-card-layanan { font-size: .8rem; color: #374151; margin-bottom: .15rem; }
    .keg-card-ket { font-size: .78rem; color: #6b7280; margin-top: .2rem; white-space: pre-line; }
    .keg-card-actions { display: flex; gap: .4rem; margin-top: .6rem; padding-top: .5rem; border-top: 1px solid #f1f2f4; }
    .keg-card-actions .btn { flex: 1; }
    .keg-card-item { padding-top: .6rem; margin-top: .6rem; border-top: 1px dashed #e5e7eb; }
    .keg-card-item:first-of-type { border-top: 1px solid #e5e7eb; }

    /* Form Tambah Kegiatan (inline, bukan modal) */
    .ad-inline-form {
        background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 14px;
        padding: 1rem 1.1rem;
    }
    .ad-layanan-check-group {
        border: 1px solid #e5e7eb; border-radius: 10px; background: #fff;
        padding: .6rem .8rem; max-height: 180px; overflow-y: auto;
    }
    .ad-layanan-check-group .form-check { margin-bottom: .3rem; }
    .ad-layanan-check-group .form-check:last-child { margin-bottom: 0; }
</style>
@endpush

@push('scripts')
<script>
document.getElementById('btnCopyShareLink')?.addEventListener('click', function () {
    const input = document.getElementById('shareLinkInput');
    const btn = this;
    input.select();
    input.setSelectionRange(0, 99999);

    const done = () => {
        const original = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check me-1"></i> Tersalin';
        setTimeout(() => { btn.innerHTML = original; }, 1500);
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(input.value).then(done).catch(() => document.execCommand('copy') && done());
    } else {
        document.execCommand('copy');
        done();
    }
});

function toggleFormTambahKegiatan() {
    var el = document.getElementById('formTambahKegiatan');
    if (!el) return;
    el.style.display = (el.style.display === 'none' || !el.style.display) ? 'block' : 'none';
}

// Modal preview foto kondisi kendaraan (buka di overlay, bukan tab baru)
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

// Countdown 2 hari batas edit laporan & data kendaraan (chip di header)
(function () {
    function renderCountdowns() {
        document.querySelectorAll('.countdown-badge').forEach(function (el) {
            var deadline = new Date(el.getAttribute('data-deadline')).getTime();
            var diff = deadline - Date.now();

            if (diff <= 0) {
                el.innerHTML = '<i class="fas fa-lock me-1"></i>Lewat Tempo';
                el.classList.remove('chip-warning');
                el.classList.add('chip-danger');
                return;
            }

            var d = Math.floor(diff / 86400000);
            var h = Math.floor((diff % 86400000) / 3600000);
            var m = Math.floor((diff % 3600000) / 60000);
            var s = Math.floor((diff % 60000) / 1000);

            var label = '<i class="fas fa-hourglass-half me-1"></i>Sisa waktu edit: ';
            if (d > 0) label += d + 'h ' + h + 'j';
            else if (h > 0) label += h + 'j ' + m + 'm';
            else label += m + 'm ' + s + 'd';

            el.innerHTML = label;

            if (diff < 6 * 3600000) {
                el.classList.remove('chip-warning');
                el.classList.add('chip-danger');
            }
        });
    }
    renderCountdowns();
    setInterval(renderCountdowns, 1000);
})();
</script>
@endpush
