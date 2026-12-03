@extends('layouts.app')

@section('content')
<div class="container-fluid px-2 px-md-4 pb-5">

    @php
        $isOwner    = $pekerjaan->absensiDriver->id_kode_a01 === auth()->user()->id_kode;
        $isAdmin    = in_array(auth()->user()->role, ['admin', 'superadmin']);
        $canManage  = $isOwner || $isAdmin;
        $selesai    = $pekerjaan->wktu_sel_keg !== null;
        $mulKeg     = $pekerjaan->wktu_mul_keg;
        $selKeg     = $pekerjaan->wktu_sel_keg;
        $durMin     = ($mulKeg && $selKeg) ? $selKeg->diffInMinutes($mulKeg) : null;
        $durJ       = $durMin !== null ? floor($durMin / 60) : null;
        $durM       = $durMin !== null ? ($durMin % 60) : null;
    @endphp

    {{-- ───── HEADER ───── --}}
    <div class="d-flex align-items-center justify-content-between mt-3 mb-3">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('pekerjaan.index') }}" class="btn btn-sm btn-light border">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h5 class="mb-0 fw-bold">Laporan Harian</h5>
                <small class="text-muted">
                    {{ $mulKeg ? $mulKeg->format('l, d M Y') : '-' }}
                    &nbsp;·&nbsp;
                    @if($selesai)
                        <span class="text-success fw-semibold">● Selesai</span>
                    @else
                        <span class="text-warning fw-semibold">● Sedang Berjalan</span>
                    @endif
                </small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if(!$selesai && $canManage)
            <a href="{{ route('pekerjaan.complete_view', $pekerjaan->id) }}" class="btn btn-warning btn-sm fw-semibold">
                <i class="fas fa-check-circle me-1"></i> Selesaikan
            </a>
            @endif
            @if($isAdmin)
            <form action="{{ route('pekerjaan.destroy', $pekerjaan->id) }}" method="POST"
                  onsubmit="return confirm('Hapus laporan ini beserta seluruh kegiatan dan datanya? Tindakan ini tidak bisa dibatalkan.');">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold" title="Hapus Laporan">
                    <i class="fas fa-trash me-1"></i> Hapus
                </button>
            </form>
            @endif
        </div>
    </div>

    {{-- Alert --}}
    @foreach(['success','error','info'] as $t)
    @if(session($t))
    <div class="alert alert-{{ $t === 'error' ? 'danger' : $t }} alert-dismissible fade show py-2">
        {{ session($t) }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @endforeach
    @if($errors->any())
    <div class="alert alert-danger py-2">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
    @endif

    {{-- ───── RINGKASAN (hanya setelah selesai) ───── --}}
    @if($selesai)
    @php
        $totalKm    = $pekerjaan->kondisiKendaraan->sum(fn($k) => max(0, ($k->km_akhir ?? 0) - ($k->km_awal ?? 0)));
        $etollUsed  = $pekerjaan->kondisiKendaraan->sum(fn($k) => max(0, ($k->saldo_awal_etoll ?? 0) - ($k->saldo_akhir_etoll ?? 0)));
        $kasUsed    = $pekerjaan->kondisiKendaraan->sum(fn($k) => max(0, ($k->saldo_kas_awal ?? 0) - ($k->saldo_kas_akhir ?? 0)));
        $jumlahKend = $pekerjaan->kondisiKendaraan->count();
    @endphp
    <div class="card mb-3 border-0" style="background:linear-gradient(135deg,#1e3a5f,#2d6a9f);">
        <div class="card-body p-3">
            <div class="row g-2 text-white text-center">
                <div class="col-6 col-md-3">
                    <div class="bg-white bg-opacity-10 rounded-3 p-2">
                        <i class="fas fa-clock fa-lg mb-1 text-warning"></i>
                        <div class="fw-bold">{{ $durJ }}j {{ $durM }}m</div>
                        <div style="font-size:11px;opacity:.75">Durasi Kerja</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bg-white bg-opacity-10 rounded-3 p-2">
                        <i class="fas fa-route fa-lg mb-1 text-info"></i>
                        <div class="fw-bold">{{ number_format($totalKm, 1) }} km</div>
                        <div style="font-size:11px;opacity:.75">Total Jarak</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bg-white bg-opacity-10 rounded-3 p-2">
                        <i class="fas fa-credit-card fa-lg mb-1 text-success"></i>
                        <div class="fw-bold">Rp {{ number_format($etollUsed) }}</div>
                        <div style="font-size:11px;opacity:.75">E-Toll Terpakai</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bg-white bg-opacity-10 rounded-3 p-2">
                        <i class="fas fa-list-check fa-lg mb-1 text-warning"></i>
                        <div class="fw-bold">{{ $pekerjaan->kegiatan->count() }} Kegiatan</div>
                        <div style="font-size:11px;opacity:.75">{{ $jumlahKend }} Kendaraan</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ───── BAGIKAN LAPORAN (link publik, tanpa login) ───── --}}
    @if($selesai && $pekerjaan->share_token)
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-3">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="d-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary"
                     style="width:34px;height:34px;flex-shrink:0">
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
    </div>
    @endif

    {{-- ───── INFO LAPORAN ───── --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-2">
            <span class="fw-semibold"><i class="fas fa-info-circle me-1 text-primary"></i> Info Laporan</span>
            @if(!$selesai && $canManage)
            <a href="{{ route('pekerjaan.edit', $pekerjaan->id) }}" class="btn btn-sm btn-outline-secondary py-1">
                <i class="fas fa-edit me-1"></i> Edit
            </a>
            @endif
        </div>
        <div class="card-body py-3 px-4">
            {{-- Baris 1: Driver, Tanggal --}}
            <div class="row mb-3">
                <div class="col-sm-6">
                    <div class="text-muted small mb-1">Driver</div>
                    <div class="fw-semibold">{{ $pekerjaan->absensiDriver->user->nama_kry ?? '-' }}</div>
                </div>
                <div class="col-sm-6">
                    <div class="text-muted small mb-1">Tanggal</div>
                    <div class="fw-semibold">{{ $mulKeg?->format('d M Y') ?? '-' }}</div>
                </div>
            </div>
            {{-- Baris 2: Waktu masuk, selesai, durasi --}}
            <div class="row mb-3">
                <div class="col-4">
                    <div class="text-muted small mb-1">Waktu Mulai</div>
                    <div class="fw-bold text-success" style="font-size:1.1rem;">{{ $mulKeg?->format('H:i') ?? '-' }}</div>
                </div>
                <div class="col-4">
                    <div class="text-muted small mb-1">Waktu Selesai</div>
                    <div class="fw-bold {{ $selesai ? 'text-danger' : 'text-muted' }}" style="font-size:1.1rem;">
                        {{ $selesai ? $selKeg->format('H:i') : '—' }}
                    </div>
                </div>
                @if($durMin !== null)
                <div class="col-4">
                    <div class="text-muted small mb-1">Durasi</div>
                    <div class="fw-semibold">{{ $durJ }}j {{ $durM }}m</div>
                </div>
                @endif
            </div>
            {{-- Lokasi & catatan (opsional) --}}
            @if($pekerjaan->lok_mul_keg || $pekerjaan->lok_sel_keg)
            <hr class="my-2">
            <div class="row">
                <div class="col-sm-6">
                    <div class="text-muted small mb-1">Lokasi Awal</div>
                    <div>{{ $pekerjaan->lok_mul_keg ?: '-' }}</div>
                </div>
                <div class="col-sm-6">
                    <div class="text-muted small mb-1">Lokasi Akhir</div>
                    <div>{{ $pekerjaan->lok_sel_keg ?: '-' }}</div>
                </div>
            </div>
            @endif
            @if($pekerjaan->catatan_awal_keg || $pekerjaan->catatan_akhir_keg)
            <hr class="my-2">
            @if($pekerjaan->catatan_awal_keg)
            <div class="mb-2">
                <div class="text-muted small mb-1">Catatan Awal</div>
                <div class="text-muted">{{ $pekerjaan->catatan_awal_keg }}</div>
            </div>
            @endif
            @if($pekerjaan->catatan_akhir_keg)
            <div>
                <div class="text-muted small mb-1">Catatan Akhir</div>
                <div class="text-muted">{{ $pekerjaan->catatan_akhir_keg }}</div>
            </div>
            @endif
            @endif
        </div>
    </div>

    {{-- ───── KONDISI KENDARAAN (tabel awal / akhir / selisih) ───── --}}
    @if($selesai && $pekerjaan->kondisiKendaraan->isNotEmpty())
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-bottom py-2">
            <span class="fw-semibold"><i class="fas fa-car me-1 text-primary"></i> Kondisi Kendaraan</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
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
                            $bbmSel     = max(0, ($kondisi->bbm_awal ?? 0) - ($kondisi->bbm_akhir ?? 0));
                            $etollSel   = max(0, ($kondisi->saldo_awal_etoll ?? 0) - ($kondisi->saldo_akhir_etoll ?? 0));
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
                            {{-- Odometer --}}
                            <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ number_format($kondisi->km_awal ?? 0, 0, ',', '.') }}</td>
                            <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ number_format($kondisi->km_akhir ?? 0, 0, ',', '.') }}</td>
                            <td class="text-center small fw-bold text-primary" style="border-right:2px solid #dee2e6;">{{ number_format($kmSel, 1, ',', '.') }} km</td>
                            {{-- BBM --}}
                            <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ $kondisi->bbm_awal ?? 0 }}%</td>
                            <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ $kondisi->bbm_akhir ?? 0 }}%</td>
                            <td class="text-center small fw-bold" style="border-right:2px solid #dee2e6; color:{{ $bbmSel > 0 ? '#854d0e' : '#aaa' }};">
                                {{ $bbmSel > 0 ? '-' . $bbmSel . '%' : '—' }}
                            </td>
                            {{-- E-Toll --}}
                            <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ number_format($kondisi->saldo_awal_etoll ?? 0, 0, ',', '.') }}</td>
                            <td class="text-center small text-muted" style="border-right:1px solid #f0f0f0;">{{ number_format($kondisi->saldo_akhir_etoll ?? 0, 0, ',', '.') }}</td>
                            <td class="text-center small fw-bold" style="border-right:{{ $hasKas ? '2px solid #dee2e6' : '0' }}; color:{{ $etollSel > 0 ? '#9f1239' : '#aaa' }};">
                                {{ $etollSel > 0 ? 'Rp ' . number_format($etollSel, 0, ',', '.') : '—' }}
                            </td>
                            {{-- Kas (opsional) --}}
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
                            <td colspan="{{ $hasKas ? 13 : 10 }}" class="small text-muted py-1 ps-3" style="background:#fafafa; border-top:0;">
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
                                                <a href="{{ asset('storage/'.$kondisi->{$field}) }}" target="_blank" rel="noopener" title="{{ $label }}">
                                                    <img src="{{ asset('storage/'.$kondisi->{$field}) }}" alt="{{ $label }}"
                                                        style="width:56px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb">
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
                                                <a href="{{ asset('storage/'.$kondisi->{$field}) }}" target="_blank" rel="noopener" title="{{ $label }}">
                                                    <img src="{{ asset('storage/'.$kondisi->{$field}) }}" alt="{{ $label }}"
                                                        style="width:56px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb">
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
        </div>
    </div>
    @endif

    {{-- ───── DAFTAR KEGIATAN ───── --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-2">
            <span class="fw-semibold">
                <i class="fas fa-list-check me-1 text-primary"></i> Daftar Kegiatan
                <span class="text-muted small ms-1">({{ $pekerjaan->kegiatan->count() }})</span>
            </span>
            @if(!$selesai && $canManage)
            <button class="btn btn-sm btn-success py-1" data-bs-toggle="modal" data-bs-target="#modalKegiatan">
                <i class="fas fa-plus me-1"></i> Tambah
            </button>
            @endif
        </div>

        @if($pekerjaan->kegiatan->isEmpty())
        <div class="card-body text-center py-5 text-muted">
            <i class="fas fa-inbox fa-3x mb-3 d-block opacity-25"></i>
            Belum ada kegiatan.<br>
            @if(!$selesai)
            <small>Klik <strong>Tambah</strong> untuk mencatat pekerjaan hari ini.</small>
            @endif
        </div>
        @else
        <div class="card-body p-0">
            <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle" style="border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:2px solid #e5e7eb; background:#f9fafb;">
                        <th class="text-center ps-3 py-2 text-muted fw-normal small" style="width:44px;">No</th>
                        <th class="py-2 fw-semibold small" style="min-width:120px;">Kendaraan</th>
                        <th class="py-2 fw-semibold small" style="min-width:140px;">Layanan</th>
                        <th class="py-2 fw-semibold small">Keterangan</th>
                        <th class="text-center py-2 fw-semibold small" style="width:100px;">Jenis</th>
                        @if(!$selesai && $canManage)
                        <th class="text-center py-2 pe-3 fw-semibold small" style="width:80px;"></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($pekerjaan->kegiatan as $i => $keg)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td class="text-center ps-3 text-muted small py-3">{{ $i + 1 }}</td>
                        <td class="py-3">
                            <div class="fw-semibold small">{{ $keg->kendaraan?->nopol_kend ?? '-' }}</div>
                            <div class="text-muted" style="font-size:.75rem;">{{ $keg->kendaraan?->merk_kend }}</div>
                        </td>
                        <td class="small py-3">{{ $keg->layanan?->nama_layanan ?? '-' }}</td>
                        <td class="small text-muted py-3">{{ $keg->ket_kegiatan }}</td>
                        <td class="text-center py-3">
                            @if($keg->is_jalan_dinas)
                                <span class="fw-semibold small" style="color:#d97706;">● Jalan Dinas</span>
                            @else
                                <span class="text-secondary small">—</span>
                            @endif
                        </td>
                        @if(!$selesai && $canManage)
                        <td class="text-center pe-3 py-3 text-nowrap">
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-1"
                                data-bs-toggle="modal" data-bs-target="#editKegiatanModal{{ $keg->id }}" title="Edit">
                                <i class="fas fa-pen"></i>
                            </button>
                            @if($isAdmin)
                            <form action="{{ route('pekerjaan.kegiatan.destroy', [$pekerjaan->id, $keg->id]) }}"
                                  method="POST" class="d-inline" onsubmit="return confirm('Hapus kegiatan ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm py-0 px-1" title="Hapus (admin)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </div>

        @if(!$selesai && $canManage && $pekerjaan->kegiatan->isNotEmpty())
        <div class="card-footer bg-white border-top p-2">
            <a href="{{ route('pekerjaan.complete_view', $pekerjaan->id) }}" class="btn btn-warning w-100 fw-semibold">
                <i class="fas fa-check-circle me-1"></i> Selesaikan Laporan & Isi Data Kendaraan
            </a>
        </div>
        @endif
        @endif
    </div>

</div>

{{-- Modal Tambah Kegiatan --}}
@if(!$selesai && $canManage)
<div class="modal fade" id="modalKegiatan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-plus me-1"></i> Tambah Kegiatan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pekerjaan.kegiatan.store', $pekerjaan->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Kendaraan <span class="text-danger">*</span></label>
                            <select class="form-select" name="id_kode_a03" required>
                                <option value="" disabled selected>-- Pilih --</option>
                                @foreach($kendaraans as $k)
                                <option value="{{ $k->id_kode }}">{{ $k->nopol_kend }} - {{ $k->merk_kend }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Layanan <span class="text-danger">*</span></label>
                            <select class="form-select" name="id_kode_a04" required>
                                <option value="" disabled selected>-- Pilih --</option>
                                @foreach($layanans as $l)
                                <option value="{{ $l->id_kode }}">{{ $l->nama_layanan }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Keterangan <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="ket_kegiatan" rows="2" required
                                placeholder="Deskripsi kegiatan / tujuan perjalanan"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch"
                                    id="modal_jalan_dinas" name="is_jalan_dinas" value="1">
                                <label class="form-check-label" for="modal_jalan_dinas">
                                    <i class="fas fa-road me-1 text-warning"></i> Ini adalah Jalan Dinas
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-plus me-1"></i> Tambahkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal edit per kegiatan --}}
@foreach($pekerjaan->kegiatan as $keg)
<div class="modal fade" id="editKegiatanModal{{ $keg->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-pen me-1"></i> Edit Kegiatan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pekerjaan.kegiatan.update', [$pekerjaan->id, $keg->id]) }}" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Kendaraan <span class="text-danger">*</span></label>
                            <select class="form-select" name="id_kode_a03" required>
                                @foreach($kendaraans as $k)
                                <option value="{{ $k->id_kode }}" @selected($k->id_kode === $keg->id_kode_a03)>
                                    {{ $k->nopol_kend }} - {{ $k->merk_kend }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Layanan <span class="text-danger">*</span></label>
                            <select class="form-select" name="id_kode_a04" required>
                                @foreach($layanans as $l)
                                <option value="{{ $l->id_kode }}" @selected($l->id_kode === $keg->id_kode_a04)>
                                    {{ $l->nama_layanan }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Keterangan <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="ket_kegiatan" rows="2" required>{{ $keg->ket_kegiatan }}</textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch"
                                    id="edit_jalan_dinas_pk_{{ $keg->id }}" name="is_jalan_dinas" value="1"
                                    @checked($keg->is_jalan_dinas)>
                                <label class="form-check-label" for="edit_jalan_dinas_pk_{{ $keg->id }}">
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

@endsection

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
</script>
@endpush
