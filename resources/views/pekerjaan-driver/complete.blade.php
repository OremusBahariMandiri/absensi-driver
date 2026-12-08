@extends('layouts.app')

@section('title', 'Selesaikan Laporan Harian')

@push('styles')
<style>
    .cl-wrap { max-width: 860px; margin: 0 auto; padding-bottom: 90px; }

    /* ---- Top header ---- */
    .cl-header {
        display: flex;
        align-items: center;
        gap: .75rem;
        margin: 1rem 0 1.25rem;
        background: #fff;
        border-radius: 18px;
        padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06);
        border: 1px solid #e5e7eb;
    }
    .cl-header .btn-back {
        width: 38px; height: 38px;
        display: flex; align-items: center; justify-content: center;
        border-radius: 10px;
        background: #eff6ff;
        border: none;
        color: #2563eb;
        flex-shrink: 0;
    }
    .cl-header .btn-back:hover { background: #dbeafe; color: #1d4ed8; }

    .chip {
        display: inline-flex; align-items: center; padding: .28rem .7rem; border-radius: 999px;
        font-size: .75rem; font-weight: 600; white-space: nowrap;
    }
    .chip-lg { padding: .4rem .9rem; font-size: .8rem; }
    .chip-success { background: #dcfce7; color: #15803d; }
    .chip-warning { background: #fef3c7; color: #b45309; }
    .chip-danger  { background: #fee2e2; color: #b91c1c; }
    .ad-alert { border-radius: 14px; border: none; }

    .cl-header h1 {
        font-size: 1.05rem;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }
    .cl-header .cl-sub {
        font-size: .8rem;
        color: #6b7280;
    }

    /* ---- Generic card ---- */
    .cl-card {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 2px 10px rgba(17,24,39,.05);
        border: 1px solid #e5e7eb;
        margin-bottom: 1rem;
        overflow: hidden;
    }
    .cl-card-head {
        display: flex;
        align-items: center;
        gap: .55rem;
        padding: .85rem 1.1rem;
        border-bottom: 1px solid #f1f2f4;
    }
    .cl-card-head .cl-icon {
        width: 30px; height: 30px;
        border-radius: 9px;
        display: flex; align-items: center; justify-content: center;
        background: #eff4ff;
        color: #2563eb;
        font-size: .82rem;
        flex-shrink: 0;
    }
    .cl-card-head h2 {
        font-size: .9rem;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }
    .cl-card-head .cl-meta {
        margin-left: auto;
        font-size: .76rem;
        color: #9ca3af;
        font-weight: 500;
    }
    .cl-card-body { padding: 1.1rem; }

    /* ---- Ringkasan kegiatan list ---- */
    .kegiatan-item {
        display: flex;
        gap: .75rem;
        padding: .7rem 0;
    }
    .kegiatan-item + .kegiatan-item { border-top: 1px solid #f3f4f6; }
    .kegiatan-num {
        width: 24px; height: 24px;
        border-radius: 50%;
        background: #f3f4f6;
        color: #4b5563;
        font-size: .72rem;
        font-weight: 700;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .kegiatan-title {
        font-size: .85rem;
        font-weight: 600;
        color: #111827;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .4rem;
    }
    .kegiatan-title .sep { color: #d1d5db; }
    .kegiatan-title .layanan { color: #6b7280; font-weight: 500; }
    .kegiatan-kendaraan {
        font-size: .85rem;
        font-weight: 700;
        color: #111827;
        margin-bottom: .35rem;
    }
    .kegiatan-sub { margin-bottom: .5rem; }
    .kegiatan-sub:last-child { margin-bottom: 0; }
    .kegiatan-sub .kegiatan-title { font-weight: 500; }
    .kegiatan-sub .layanan { color: #111827; font-weight: 600; }
    .tag-dinas {
        display: inline-flex;
        align-items: center;
        gap: .25rem;
        font-size: .68rem;
        font-weight: 600;
        color: #b45309;
        background: #fffbeb;
        padding: .1rem .5rem;
        border-radius: 999px;
    }
    .kegiatan-desc {
        font-size: .78rem;
        color: #6b7280;
        margin-top: .15rem;
        white-space: pre-line;
    }

    /* ---- Section divider (kondisi awal/akhir) ---- */
    .cond-divider {
        display: flex;
        align-items: center;
        gap: .5rem;
        font-size: .78rem;
        font-weight: 700;
        padding: .45rem .7rem;
        border-radius: 9px;
        margin-bottom: 1rem;
    }
    .cond-divider.awal  { color: #047857; background: #ecfdf5; }
    .cond-divider.akhir { color: #b91c1c; background: #fef2f2; }

    /* ---- Form field spacing ---- */
    .cl-card-body .form-label {
        font-size: .8rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: .35rem;
    }
    .cl-card-body .form-label .opt { font-weight: 400; color: #9ca3af; }
    .cl-card-body .form-control,
    .cl-card-body .form-select,
    .cl-card-body .input-group-text {
        font-size: .88rem;
    }
    .cl-card-body .form-control,
    .cl-card-body .form-select {
        border-radius: 9px;
        border-color: #e5e7eb;
    }
    .cl-card-body .form-control:focus,
    .cl-card-body .form-select:focus {
        border-color: #93c5fd;
        box-shadow: 0 0 0 .18rem rgba(37,99,235,.12);
    }

    /* Foto upload tile */
    .photo-field { margin-bottom: .5rem; }
    .photo-field label {
        font-size: .72rem;
        color: #6b7280;
        font-weight: 600;
        margin-bottom: .25rem;
        display: block;
    }
    .photo-field input[type=file] {
        font-size: .76rem;
        border-radius: 9px;
    }
    .photo-preview-box:empty { display: none; }
    .photo-preview-box {
        margin-top: .35rem;
    }
    .photo-preview-box img {
        width: 100%;
        max-width: 140px;
        height: 90px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        display: block;
        cursor: pointer;
    }
    .foto-preview-close {
        position: absolute;
        top: -2.5rem;
        right: 0;
        opacity: 1;
        background-color: rgba(255,255,255,.9);
        border-radius: 50%;
        padding: .5rem;
    }
    #fotoPreviewModalImg { max-height: 80vh; }

    /* ---- Vehicle accordion ---- */
    .veh-accordion-item {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 2px 10px rgba(17,24,39,.05);
        border: 1px solid #e5e7eb;
        margin-bottom: 1rem;
        overflow: hidden;
    }
    .veh-accordion-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .6rem;
        padding: .9rem 1.1rem;
        cursor: pointer;
        background: linear-gradient(135deg, #1a56db, #2563eb);
        color: #fff;
    }
    .veh-accordion-head .veh-info {
        display: flex;
        align-items: center;
        gap: .6rem;
        min-width: 0;
    }
    .veh-accordion-head .veh-icon {
        width: 34px; height: 34px;
        border-radius: 10px;
        background: rgba(255,255,255,.18);
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }
    .veh-accordion-head .veh-plate {
        font-weight: 700;
        font-size: .92rem;
        line-height: 1.1;
    }
    .veh-accordion-head .veh-merk {
        font-size: .72rem;
        opacity: .8;
    }
    .veh-accordion-head .chevron {
        transition: transform .2s;
        flex-shrink: 0;
    }
    .veh-accordion-head[aria-expanded="true"] .chevron { transform: rotate(180deg); }

    /* Mini usage summary */
    .usage-summary {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: .5rem;
        background: #f9fafb;
        border: 1px solid #f1f2f4;
        border-radius: 10px;
        padding: .7rem .5rem;
        margin-top: .25rem;
    }
    .usage-summary .u-item { text-align: center; }
    .usage-summary .u-label { font-size: .68rem; color: #9ca3af; font-weight: 600; }
    .usage-summary .u-value { font-size: .82rem; font-weight: 700; color: #111827; }

    /* ---- Sticky action bar (mobile) ---- */
    .cl-actionbar {
        display: flex;
        gap: .6rem;
        margin-top: 1.25rem;
    }
    @media (max-width: 575.98px) {
        .cl-actionbar {
            position: fixed;
            left: 0; right: 0; bottom: 0;
            z-index: 1030;
            background: #fff;
            padding: .65rem .9rem calc(.65rem + env(safe-area-inset-bottom));
            box-shadow: 0 -2px 10px rgba(0,0,0,.08);
            margin-top: 0;
        }
        .cl-wrap { padding-bottom: 110px; }
    }
    .cl-actionbar { flex-wrap: wrap; }
    .cl-actionbar .btn { border-radius: 999px; font-weight: 600; }
    .cl-actionbar .btn-cancel { flex: 1 1 90px; }
    .cl-actionbar .btn-draft {
        flex: 1 1 150px; background: #fff; border: 1px solid #f59e0b; color: #b45309;
    }
    .cl-actionbar .btn-draft:hover { background: #fffbeb; color: #b45309; }
    .cl-actionbar .btn-submit { flex: 2 1 200px; background: linear-gradient(135deg, #22c55e, #16a34a); border: none; }

    /* ---- BBM Gauge common ---- */
    .bbm-gauge-container { user-select: none; touch-action: none; }

    /* ---- Digital gauge ---- */
    .gauge-digital { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 8px 0; }
    .gauge-digital .gauge-bar-track {
        width: 48px; height: 140px;
        background: #1a1a2e;
        border-radius: 8px;
        border: 2px solid #334155;
        position: relative;
        overflow: hidden;
        cursor: pointer;
        touch-action: none;
    }
    .gauge-digital .gauge-bar-fill {
        position: absolute; bottom: 0; left: 0; right: 0;
        background: linear-gradient(to top, #ef4444, #f59e0b, #22c55e);
        border-radius: 0 0 6px 6px;
        transition: height 0.2s;
    }
    .gauge-digital .gauge-bar-track .gauge-labels {
        position: absolute; top: 0; left: 0; right: 0; bottom: 0;
        display: flex; flex-direction: column; justify-content: space-between;
        padding: 4px 0; pointer-events: none;
    }
    .gauge-digital .gauge-labels span {
        font-size: 10px; color: rgba(255,255,255,0.6);
        text-align: center; line-height: 1; font-weight: 600;
    }
    .gauge-digital .gauge-drag-handle {
        position: absolute; left: -6px; right: -6px; height: 6px;
        background: #fff; border-radius: 3px; cursor: grab; z-index: 2;
        box-shadow: 0 0 6px rgba(255,255,255,0.8);
        touch-action: none;
    }
    .gauge-digital .gauge-drag-handle:active { cursor: grabbing; }
    .gauge-digital .gauge-value-label {
        font-size: 13px; font-weight: 700; color: #1e293b;
        background: #f1f5f9; border-radius: 6px; padding: 2px 10px;
    }
    .gauge-digital .gauge-liter-label { font-size: 11px; color: #64748b; }

    /* ---- Analog gauge ---- */
    .gauge-analog { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 4px 0; }
    .gauge-analog svg { overflow: visible; cursor: pointer; touch-action: none; }
    .gauge-analog .gauge-value-label {
        font-size: 13px; font-weight: 700; color: #1e293b;
        background: #f1f5f9; border-radius: 6px; padding: 2px 10px;
    }
    .gauge-analog .gauge-liter-label { font-size: 11px; color: #64748b; }
</style>
@endpush

@section('content')
<div class="cl-wrap px-2 px-md-0">

    @php
        $isAdmin = in_array(auth()->user()->role, ['admin', 'superadmin']);
    @endphp

    {{-- Header --}}
    <div class="cl-header flex-wrap">
        <a href="{{ route('pekerjaan.show', $pekerjaan->id) }}" class="btn-back">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div class="flex-grow-1">
            <h1>Selesaikan Laporan Harian</h1>
            <div class="cl-sub">{{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('d M Y') : '-' }}</div>
        </div>
        <span class="chip chip-warning chip-lg">Langkah Akhir</span>
        @if(!$isAdmin && $pekerjaan->absensiDriver->wktu_sel_abs)
            @if($pekerjaan->absensiDriver->boleh_edit_laporan)
                <span class="chip chip-warning chip-lg countdown-badge"
                      data-deadline="{{ $pekerjaan->absensiDriver->batas_laporan->toIso8601String() }}"
                      title="Batas waktu mengubah laporan & data kendaraan">
                    <i class="fas fa-hourglass-half me-1"></i>menghitung...
                </span>
            @else
                <span class="chip chip-danger chip-lg">
                    <i class="fas fa-lock me-1"></i>Lewat Tempo — Terkunci
                </span>
            @endif
        @endif
    </div>

    {{-- Flash messages --}}
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show ad-alert">
            <i class="fas fa-exclamation-circle me-1"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show ad-alert">
            <strong>Periksa isian:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Ringkasan Kegiatan --}}
    <div class="cl-card">
        <div class="cl-card-head">
            <div class="cl-icon"><i class="fas fa-list-check"></i></div>
            <h2>Ringkasan Kegiatan Hari Ini</h2>
            <span class="cl-meta">{{ $pekerjaan->kegiatan->count() }} kegiatan</span>
        </div>
        <div class="cl-card-body py-2">
            @php
                $kegiatanPerKendaraanRingkasan = $pekerjaan->kegiatan->groupBy('id_kode_a03');
            @endphp
            @foreach($kegiatanPerKendaraanRingkasan as $idKendaraan => $kegList)
            @php
                $kegPertamaRingkasan = $kegList->first();
                $keteranganGabunganRingkasan = $kegList->pluck('ket_kegiatan')->filter()->unique()->implode("\n");
            @endphp
            <div class="kegiatan-item">
                <div class="kegiatan-num">{{ $loop->iteration }}</div>
                <div class="flex-grow-1 min-w-0">
                    @if($kegPertamaRingkasan->kendaraan)
                        <div class="kegiatan-kendaraan">{{ $kegPertamaRingkasan->kendaraan->nopol_kend }}</div>
                    @endif
                    @foreach($kegList as $k)
                    <div class="kegiatan-sub">
                        <div class="kegiatan-title">
                            @if($k->layanan)
                                <span class="layanan">{{ $k->layanan->nama_layanan }}</span>
                            @endif
                            @if($k->is_jalan_dinas)
                                <span class="tag-dinas"><i class="fas fa-road"></i> Jalan Dinas</span>
                            @endif
                        </div>
                    </div>
                    @endforeach
                    @if($keteranganGabunganRingkasan)
                        <div class="kegiatan-desc">{{ $keteranganGabunganRingkasan }}</div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ route('pekerjaan.complete', $pekerjaan->id) }}" enctype="multipart/form-data">
        @csrf

        {{-- Data Laporan Umum --}}
        <div class="cl-card">
            <div class="cl-card-head">
                <div class="cl-icon"><i class="fas fa-clipboard"></i></div>
                <h2>Data Laporan Kegiatan</h2>
            </div>
            <div class="cl-card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label">Tanggal Kegiatan</label>
                        <input type="text" class="form-control bg-light" readonly disabled
                            value="{{ $pekerjaan->absensiDriver->wktu_mul_abs->translatedFormat('d F Y') }}">
                        <div class="form-text"><i class="fas fa-lock me-1"></i>Mengikuti tanggal absensi berangkat.</div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Jam Mulai Kegiatan <span class="text-danger">*</span></label>
                        <input type="time" class="form-control" name="wktu_mul_keg_jam"
                            value="{{ old('wktu_mul_keg_jam', optional($pekerjaan->wktu_mul_keg)->format('H:i')) }}" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Jam Selesai Kegiatan <span class="text-danger">*</span></label>
                        <input type="time" class="form-control" name="wktu_sel_keg_jam"
                            value="{{ old('wktu_sel_keg_jam', optional($pekerjaan->wktu_sel_keg)->format('H:i') ?? now()->format('H:i')) }}" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Lokasi Awal Kegiatan</label>
                        <input type="text" class="form-control" name="lok_mul_keg"
                            value="{{ old('lok_mul_keg', $pekerjaan->lok_mul_keg) }}" placeholder="Contoh: Kantor / Depo">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Lokasi Akhir Kegiatan</label>
                        <input type="text" class="form-control" name="lok_sel_keg"
                            value="{{ old('lok_sel_keg', $pekerjaan->lok_sel_keg) }}" placeholder="Contoh: Rumah Pak Albert">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Catatan Awal Kegiatan</label>
                        <textarea class="form-control" name="catatan_awal_keg" rows="2">{{ old('catatan_awal_keg', $pekerjaan->catatan_awal_keg) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Catatan Akhir Kegiatan</label>
                        <textarea class="form-control" name="catatan_akhir_keg" rows="2">{{ old('catatan_akhir_keg', $pekerjaan->catatan_akhir_keg) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kondisi Per Kendaraan --}}
        <div class="d-flex align-items-baseline justify-content-between mb-2 mt-1">
            <h2 class="h6 fw-bold mb-0"><i class="fas fa-car me-1 text-primary"></i>Kondisi Kendaraan</h2>
            <small class="text-muted">{{ $kendaraanUnik->count() }} kendaraan &middot; isi kondisi tiap kendaraan</small>
        </div>

        @foreach($kendaraanUnik as $i => $kend)
        @php
            $kid = $kend->id_kode;
            $slug = 'v' . $i . '-' . preg_replace('/[^A-Za-z0-9_-]/', '', $kid);
            $isFirst = ($i === 0);
            $existingKondisi = $pekerjaan->kondisiKendaraan->firstWhere('id_kode_a03', $kid);
        @endphp
        <div class="veh-accordion-item">
            {{-- Accordion header --}}
            <div class="veh-accordion-head" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $slug }}"
                 aria-expanded="{{ $isFirst ? 'true' : 'false' }}">
                <div class="veh-info">
                    <div class="veh-icon"><i class="fas fa-car-side"></i></div>
                    <div class="min-w-0">
                        <div class="veh-plate">{{ $kend->nopol_kend }}</div>
                        @if($kend->merk_kend)<div class="veh-merk">{{ $kend->merk_kend }}</div>@endif
                    </div>
                </div>
                <i class="fas fa-chevron-down chevron"></i>
            </div>

            <div id="collapse-{{ $slug }}" class="collapse {{ $isFirst ? 'show' : '' }}">
                <div class="cl-card-body">

                    {{-- KM + BBM Awal --}}
                    <div class="cond-divider awal"><i class="fas fa-play-circle"></i> Kondisi Awal (Berangkat)</div>
                    <div class="row g-3 mb-1">
                        <div class="col-6 col-md-4">
                            <label class="form-label">
                                KM Awal <span class="text-danger">*</span>
                                @if($kend->digit_odometer)
                                    <span class="text-muted fw-normal">({{ $kend->digit_odometer }} digit)</span>
                                @endif
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control km-odo-input km-awal-input @error("kondisi.{$kid}.km_awal") is-invalid @enderror"
                                    name="kondisi[{{ $kid }}][km_awal]"
                                    data-kid="{{ $kid }}"
                                    data-digit="{{ $kend->digit_odometer ?? '' }}"
                                    data-label="KM Awal"
                                    value="{{ old("kondisi.{$kid}.km_awal", $existingKondisi ? (int)$existingKondisi->km_awal : '') }}"
                                    step="0.1" min="0" placeholder="0">
                                <span class="input-group-text">km</span>
                            </div>
                            @error("kondisi.{$kid}.km_awal")<div class="invalid-feedback d-block server-feedback">{{ $message }}</div>@enderror
                            <div class="invalid-feedback digit-feedback"></div>
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label">Saldo E-Toll <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control rupiah-input @error("kondisi.{$kid}.saldo_awal_etoll") is-invalid @enderror"
                                    name="kondisi[{{ $kid }}][saldo_awal_etoll]"
                                    value="{{ old("kondisi.{$kid}.saldo_awal_etoll", $existingKondisi->saldo_awal_etoll ?? '') }}"
                                    placeholder="0">
                            </div>
                            @error("kondisi.{$kid}.saldo_awal_etoll")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">Kebersihan <span class="text-danger">*</span></label>
                            <select class="form-select @error("kondisi.{$kid}.kebersihan_awal") is-invalid @enderror"
                                name="kondisi[{{ $kid }}][kebersihan_awal]">
                                <option value="" disabled selected>-- Pilih --</option>
                                @foreach(['SANGAT BERSIH','BERSIH','NORMAL','KOTOR','SANGAT KOTOR'] as $opt)
                                <option value="{{ $opt }}" {{ old("kondisi.{$kid}.kebersihan_awal", $existingKondisi->kebersihan_awal ?? '') == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                            @error("kondisi.{$kid}.kebersihan_awal")<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label">Saldo Kas <span class="opt">(opsional)</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control rupiah-input"
                                    name="kondisi[{{ $kid }}][saldo_kas_awal]"
                                    value="{{ old("kondisi.{$kid}.saldo_kas_awal", $existingKondisi->saldo_kas_awal ?? '') }}"
                                    placeholder="0">
                            </div>
                        </div>

                        <div class="col-12 col-md-8">
                            <label class="form-label">BBM Awal <span class="text-danger">*</span>
                                <span class="opt">({{ $kend->jenis_spedo ?? 'digital' }} / {{ ($kend->kapasitas_bbm ?? 50) }}L)</span>
                            </label>
                            <input type="hidden" name="kondisi[{{ $kid }}][bbm_awal]"
                                id="bbm_awal_{{ $slug }}" value="{{ old("kondisi.{$kid}.bbm_awal", $existingKondisi->bbm_awal ?? 50) }}">
                            @error("kondisi.{$kid}.bbm_awal")<div class="text-danger small">{{ $message }}</div>@enderror
                            <div id="gauge-awal-{{ $slug }}" class="bbm-gauge-container">
                                <div class="gauge-loading text-muted small"><i class="fas fa-spinner fa-spin me-1"></i>Memuat gauge...</div>
                            </div>
                        </div>

                        {{-- Foto Awal --}}
                        <div class="col-12">
                            <small class="text-muted fw-semibold d-block mb-1">Foto Dokumentasi Awal <span class="text-danger">* wajib diisi</span></small>
                            <div class="row g-2">
                                <div class="col-12 col-sm-4 photo-field">
                                    <label>Foto Kendaraan <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control form-control-sm @error("kondisi.{$kid}.foto_msk_1") is-invalid @enderror"
                                        name="kondisi[{{ $kid }}][foto_msk_1]" accept="image/*"
                                        data-preview="preview_foto_msk_1_{{ $slug }}"
                                        {{ ($existingKondisi && $existingKondisi->foto_msk_1) ? '' : 'required' }}>
                                    @error("kondisi.{$kid}.foto_msk_1")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <div id="preview_foto_msk_1_{{ $slug }}" class="photo-preview-box">
                                        @if($existingKondisi && $existingKondisi->foto_msk_1)
                                            <img src="{{ asset('storage/'.$existingKondisi->foto_msk_1) }}" alt="Foto tersimpan" class="photo-preview-img">
                                            <div class="text-success" style="font-size:.7rem;margin-top:.2rem;"><i class="fas fa-check-circle"></i> Foto sudah ada (opsional ganti)</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-sm-4 photo-field">
                                    <label>Foto Saldo E-Toll <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control form-control-sm @error("kondisi.{$kid}.foto_msk_2") is-invalid @enderror"
                                        name="kondisi[{{ $kid }}][foto_msk_2]" accept="image/*"
                                        data-preview="preview_foto_msk_2_{{ $slug }}"
                                        {{ ($existingKondisi && $existingKondisi->foto_msk_2) ? '' : 'required' }}>
                                    @error("kondisi.{$kid}.foto_msk_2")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <div id="preview_foto_msk_2_{{ $slug }}" class="photo-preview-box">
                                        @if($existingKondisi && $existingKondisi->foto_msk_2)
                                            <img src="{{ asset('storage/'.$existingKondisi->foto_msk_2) }}" alt="Foto tersimpan" class="photo-preview-img">
                                            <div class="text-success" style="font-size:.7rem;margin-top:.2rem;"><i class="fas fa-check-circle"></i> Foto sudah ada (opsional ganti)</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-sm-4 photo-field">
                                    <label>Foto Odometer <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control form-control-sm @error("kondisi.{$kid}.foto_msk_3") is-invalid @enderror"
                                        name="kondisi[{{ $kid }}][foto_msk_3]" accept="image/*"
                                        data-preview="preview_foto_msk_3_{{ $slug }}"
                                        {{ ($existingKondisi && $existingKondisi->foto_msk_3) ? '' : 'required' }}>
                                    @error("kondisi.{$kid}.foto_msk_3")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <div id="preview_foto_msk_3_{{ $slug }}" class="photo-preview-box">
                                        @if($existingKondisi && $existingKondisi->foto_msk_3)
                                            <img src="{{ asset('storage/'.$existingKondisi->foto_msk_3) }}" alt="Foto tersimpan" class="photo-preview-img">
                                            <div class="text-success" style="font-size:.7rem;margin-top:.2rem;"><i class="fas fa-check-circle"></i> Foto sudah ada (opsional ganti)</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">

                    {{-- KM + BBM Akhir --}}
                    <div class="cond-divider akhir"><i class="fas fa-stop-circle"></i> Kondisi Akhir (Pulang)</div>
                    <div class="row g-3">
                        <div class="col-6 col-md-4">
                            <label class="form-label">
                                KM Akhir <span class="text-danger">*</span>
                                @if($kend->digit_odometer)
                                    <span class="text-muted fw-normal">({{ $kend->digit_odometer }} digit)</span>
                                @endif
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control km-odo-input km-akhir-input @error("kondisi.{$kid}.km_akhir") is-invalid @enderror"
                                    name="kondisi[{{ $kid }}][km_akhir]"
                                    data-kid="{{ $kid }}"
                                    data-digit="{{ $kend->digit_odometer ?? '' }}"
                                    data-label="KM Akhir"
                                    value="{{ old("kondisi.{$kid}.km_akhir", $existingKondisi ? (int)$existingKondisi->km_akhir : '') }}"
                                    step="0.1" min="0" placeholder="0">
                                <span class="input-group-text">km</span>
                            </div>
                            @error("kondisi.{$kid}.km_akhir")<div class="invalid-feedback d-block server-feedback">{{ $message }}</div>@enderror
                            <div class="invalid-feedback digit-feedback"></div>
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label">Saldo E-Toll <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control rupiah-input @error("kondisi.{$kid}.saldo_akhir_etoll") is-invalid @enderror"
                                    name="kondisi[{{ $kid }}][saldo_akhir_etoll]"
                                    value="{{ old("kondisi.{$kid}.saldo_akhir_etoll", $existingKondisi->saldo_akhir_etoll ?? '') }}"
                                    placeholder="0">
                            </div>
                            @error("kondisi.{$kid}.saldo_akhir_etoll")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">Kebersihan <span class="text-danger">*</span></label>
                            <select class="form-select @error("kondisi.{$kid}.kebersihan_akhir") is-invalid @enderror"
                                name="kondisi[{{ $kid }}][kebersihan_akhir]">
                                <option value="" disabled selected>-- Pilih --</option>
                                @foreach(['SANGAT BERSIH','BERSIH','NORMAL','KOTOR','SANGAT KOTOR'] as $opt)
                                <option value="{{ $opt }}" {{ old("kondisi.{$kid}.kebersihan_akhir", $existingKondisi->kebersihan_akhir ?? '') == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                            @error("kondisi.{$kid}.kebersihan_akhir")<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label">Saldo Kas <span class="opt">(opsional)</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control rupiah-input"
                                    name="kondisi[{{ $kid }}][saldo_kas_akhir]"
                                    value="{{ old("kondisi.{$kid}.saldo_kas_akhir", $existingKondisi->saldo_kas_akhir ?? '') }}"
                                    placeholder="0">
                            </div>
                        </div>

                        <div class="col-12 col-md-8">
                            <label class="form-label">BBM Akhir <span class="text-danger">*</span></label>
                            <input type="hidden" name="kondisi[{{ $kid }}][bbm_akhir]"
                                id="bbm_akhir_{{ $slug }}" value="{{ old("kondisi.{$kid}.bbm_akhir", $existingKondisi->bbm_akhir ?? 50) }}">
                            @error("kondisi.{$kid}.bbm_akhir")<div class="text-danger small">{{ $message }}</div>@enderror
                            <div id="gauge-akhir-{{ $slug }}" class="bbm-gauge-container">
                                <div class="gauge-loading text-muted small"><i class="fas fa-spinner fa-spin me-1"></i>Memuat gauge...</div>
                            </div>
                        </div>

                        {{-- Ringkasan otomatis --}}
                        <div class="col-12">
                            <div class="usage-summary" id="summary-{{ $slug }}" style="display:none;">
                                <div class="u-item">
                                    <div class="u-label">Jarak</div>
                                    <div class="u-value" id="km-usage-{{ $slug }}">--</div>
                                </div>
                                <div class="u-item">
                                    <div class="u-label">BBM</div>
                                    <div class="u-value" id="bbm-usage-{{ $slug }}">--</div>
                                </div>
                                <div class="u-item">
                                    <div class="u-label">E-Toll</div>
                                    <div class="u-value" id="etoll-usage-{{ $slug }}">--</div>
                                </div>
                                <div class="u-item">
                                    <div class="u-label">Kas</div>
                                    <div class="u-value" id="kas-usage-{{ $slug }}">--</div>
                                </div>
                            </div>
                        </div>

                        {{-- Foto Akhir --}}
                        <div class="col-12">
                            <small class="text-muted fw-semibold d-block mb-1">Foto Dokumentasi Akhir <span class="text-danger">* wajib diisi</span></small>
                            <div class="row g-2">
                                <div class="col-12 col-sm-4 photo-field">
                                    <label>Foto Kendaraan <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control form-control-sm @error("kondisi.{$kid}.foto_plg_1") is-invalid @enderror"
                                        name="kondisi[{{ $kid }}][foto_plg_1]" accept="image/*"
                                        data-preview="preview_foto_plg_1_{{ $slug }}"
                                        {{ ($existingKondisi && $existingKondisi->foto_plg_1) ? '' : 'required' }}>
                                    @error("kondisi.{$kid}.foto_plg_1")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <div id="preview_foto_plg_1_{{ $slug }}" class="photo-preview-box">
                                        @if($existingKondisi && $existingKondisi->foto_plg_1)
                                            <img src="{{ asset('storage/'.$existingKondisi->foto_plg_1) }}" alt="Foto tersimpan" class="photo-preview-img">
                                            <div class="text-success" style="font-size:.7rem;margin-top:.2rem;"><i class="fas fa-check-circle"></i> Foto sudah ada (opsional ganti)</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-sm-4 photo-field">
                                    <label>Foto Saldo E-Toll <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control form-control-sm @error("kondisi.{$kid}.foto_plg_2") is-invalid @enderror"
                                        name="kondisi[{{ $kid }}][foto_plg_2]" accept="image/*"
                                        data-preview="preview_foto_plg_2_{{ $slug }}"
                                        {{ ($existingKondisi && $existingKondisi->foto_plg_2) ? '' : 'required' }}>
                                    @error("kondisi.{$kid}.foto_plg_2")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <div id="preview_foto_plg_2_{{ $slug }}" class="photo-preview-box">
                                        @if($existingKondisi && $existingKondisi->foto_plg_2)
                                            <img src="{{ asset('storage/'.$existingKondisi->foto_plg_2) }}" alt="Foto tersimpan" class="photo-preview-img">
                                            <div class="text-success" style="font-size:.7rem;margin-top:.2rem;"><i class="fas fa-check-circle"></i> Foto sudah ada (opsional ganti)</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-sm-4 photo-field">
                                    <label>Foto Odometer <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control form-control-sm @error("kondisi.{$kid}.foto_plg_3") is-invalid @enderror"
                                        name="kondisi[{{ $kid }}][foto_plg_3]" accept="image/*"
                                        data-preview="preview_foto_plg_3_{{ $slug }}"
                                        {{ ($existingKondisi && $existingKondisi->foto_plg_3) ? '' : 'required' }}>
                                    @error("kondisi.{$kid}.foto_plg_3")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <div id="preview_foto_plg_3_{{ $slug }}" class="photo-preview-box">
                                        @if($existingKondisi && $existingKondisi->foto_plg_3)
                                            <img src="{{ asset('storage/'.$existingKondisi->foto_plg_3) }}" alt="Foto tersimpan" class="photo-preview-img">
                                            <div class="text-success" style="font-size:.7rem;margin-top:.2rem;"><i class="fas fa-check-circle"></i> Foto sudah ada (opsional ganti)</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Catatan Kendaraan <span class="opt">(opsional)</span></label>
                            <textarea class="form-control form-control-sm" rows="2"
                                name="kondisi[{{ $kid }}][catatan_akhir]"
                                placeholder="Contoh: ada kerusakan ban, bensin diisi...">{{ old("kondisi.{$kid}.catatan_akhir", $existingKondisi->catatan_akhir ?? '') }}</textarea>
                        </div>
                    </div>

                </div>{{-- cl-card-body --}}
            </div>{{-- collapse --}}
        </div>{{-- veh-accordion-item --}}
        @endforeach

        <div class="cl-actionbar">
            <a href="{{ route('pekerjaan.show', $pekerjaan->id) }}" class="btn btn-light border btn-cancel">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
            <button type="submit" name="action" value="draft" formnovalidate class="btn btn-draft">
                <i class="fas fa-save me-1"></i> Simpan Sementara
            </button>
            <button type="submit" name="action" value="selesai" class="btn btn-success btn-submit">
                <i class="fas fa-check-circle me-1"></i> Selesaikan Pekerjaan
            </button>
        </div>
    </form>

    {{-- Modal preview foto (dipakai bersama oleh semua thumbnail foto) --}}
    <div class="modal fade" id="fotoPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-transparent border-0">
                <div class="modal-body p-0 text-center position-relative">
                    <button type="button" class="btn-close btn-close-white foto-preview-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    <img id="fotoPreviewModalImg" src="" alt="Preview foto" class="img-fluid rounded">
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
/* ================================================================
   Preview foto dokumentasi — begitu driver memilih file baru, langsung
   ditampilkan sebagai thumbnail (menggantikan foto tersimpan sebelumnya
   kalau ada), tanpa perlu submit dulu.
   ================================================================ */
document.addEventListener('change', function (e) {
    const input = e.target;
    if (!(input.matches('input[type="file"][data-preview]'))) return;

    const box = document.getElementById(input.dataset.preview);
    if (!box) return;

    const file = input.files && input.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (ev) {
        box.innerHTML =
            '<img src="' + ev.target.result + '" alt="Preview foto baru" class="photo-preview-img">' +
            '<div class="text-primary" style="font-size:.7rem;margin-top:.2rem;">' +
            '<i class="fas fa-image"></i> Foto baru dipilih (belum disimpan)</div>';
    };
    reader.readAsDataURL(file);
});

/* ================================================================
   Lightbox sederhana untuk foto preview — supaya saat diakses dari HP
   (kamera langsung penuh layar), foto bisa dilihat besar lewat modal
   yang gampang ditutup, bukan buka tab baru.
   ================================================================ */
document.addEventListener('click', function (e) {
    const img = e.target.closest('.photo-preview-box img');
    if (!img) return;

    const modalImg = document.getElementById('fotoPreviewModalImg');
    if (!modalImg) return;

    modalImg.src = img.src;

    const modalEl = document.getElementById('fotoPreviewModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
});

/* ================================================================
   BBM Gauge Widget — mendukung banyak instance per halaman
   Setiap instance dibuat via: new BBMGauge(slug, jenis, kapasitas)
   ================================================================ */
class BBMGauge {
    constructor(slug, jenis, kapasitas) {
        this.slug     = slug;
        this.jenis    = jenis;
        this.kapasitas = parseFloat(kapasitas) || 50;
        this.init();
    }

    init() {
        const awalVal  = parseInt(document.getElementById('bbm_awal_'  + this.slug)?.value) || 50;
        const akhirVal = parseInt(document.getElementById('bbm_akhir_' + this.slug)?.value) || 50;
        this.renderGauge('awal',  awalVal);
        this.renderGauge('akhir', akhirVal);
    }

    pctToLabel(pct) {
        if (pct <= 2)  return 'Kosong (E)';
        if (pct <= 15) return '1/8';
        if (pct <= 30) return '1/4';
        if (pct <= 45) return '3/8';
        if (pct <= 55) return '1/2';
        if (pct <= 68) return '5/8';
        if (pct <= 80) return '3/4';
        if (pct <= 92) return '7/8';
        return 'Full (F)';
    }

    pctToLiters(pct) {
        return ((pct / 100) * this.kapasitas).toFixed(1);
    }

    renderGauge(which, initPct) {
        const container = document.getElementById('gauge-' + which + '-' + this.slug);
        if (!container) return;
        if (this.jenis === 'jarum') {
            this._renderAnalog(container, which, initPct);
        } else {
            this._renderDigital(container, which, initPct);
        }
    }

    _updateHidden(which, pct) {
        const el = document.getElementById('bbm_' + which + '_' + this.slug);
        if (el) el.value = pct;
        this._updateSummary();
    }

    _updateSummary() {
        const slug = this.slug;
        const kmAwal    = parseFloat(document.querySelector(`[name="kondisi[${this._getKid()}][km_awal]"]`)?.value) || 0;
        const kmAkhir   = parseFloat(document.querySelector(`[name="kondisi[${this._getKid()}][km_akhir]"]`)?.value) || 0;
        const rupiahToNumber = (v) => parseFloat((v || '').toString().replace(/[^0-9]/g, '')) || 0;
        const etollAwal  = rupiahToNumber(document.querySelector(`[name="kondisi[${this._getKid()}][saldo_awal_etoll]"]`)?.value);
        const etollAkhir = rupiahToNumber(document.querySelector(`[name="kondisi[${this._getKid()}][saldo_akhir_etoll]"]`)?.value);
        const kasAwal   = rupiahToNumber(document.querySelector(`[name="kondisi[${this._getKid()}][saldo_kas_awal]"]`)?.value);
        const kasAkhir  = rupiahToNumber(document.querySelector(`[name="kondisi[${this._getKid()}][saldo_kas_akhir]"]`)?.value);
        const bbmAwal   = parseFloat(document.getElementById('bbm_awal_'  + slug)?.value) || 0;
        const bbmAkhir  = parseFloat(document.getElementById('bbm_akhir_' + slug)?.value) || 0;

        const sumBox = document.getElementById('summary-' + slug);
        if (!sumBox) return;

        if (kmAwal > 0 && kmAkhir > 0) {
            const kmDiff = kmAkhir - kmAwal;
            const bbmDiffL = ((bbmAwal - bbmAkhir) / 100) * this.kapasitas;
            const etollDiff = etollAwal - etollAkhir;
            const kasDiff   = kasAwal - kasAkhir;

            document.getElementById('km-usage-'    + slug).textContent = kmDiff >= 0 ? kmDiff.toFixed(1) + ' km' : '⚠ Periksa';
            document.getElementById('bbm-usage-'   + slug).textContent = bbmDiffL > 0
                ? '≈ ' + bbmDiffL.toFixed(1) + ' L'
                : (bbmDiffL < 0 ? '+' + Math.abs(bbmDiffL).toFixed(1) + ' L' : '-');
            document.getElementById('etoll-usage-' + slug).textContent = 'Rp ' + etollDiff.toLocaleString('id-ID');
            document.getElementById('kas-usage-'   + slug).textContent = kasAwal > 0 ? 'Rp ' + kasDiff.toLocaleString('id-ID') : '-';
            sumBox.style.display = '';
        }
    }

    _getKid() {
        // slug di-generate dari id_kode dengan replace '/' dan ' ' → '-'
        // kita harus match input name sesuai kid aslinya
        // simpan kid di data attribute container
        const container = document.getElementById('gauge-awal-' + this.slug)
                       || document.getElementById('gauge-akhir-' + this.slug);
        return container?.dataset?.kid || this.slug;
    }

    /* ── Digital bar gauge ──────────────────────────── */
    _renderDigital(container, which, initPct) {
        const slug = this.slug;
        const id   = which + '-' + slug;
        container.innerHTML = `
        <div class="gauge-digital">
            <div class="gauge-bar-track" id="dg-track-${id}">
                <div class="gauge-bar-fill" id="dg-fill-${id}" style="height:${initPct}%"></div>
                <div class="gauge-drag-handle" id="dg-handle-${id}" style="bottom:calc(${initPct}% - 3px)"></div>
                <div class="gauge-labels">
                    <span>F</span><span>3/4</span><span>1/2</span><span>1/4</span><span>E</span>
                </div>
            </div>
            <div class="gauge-value-label" id="dg-label-${id}">${this.pctToLabel(initPct)}</div>
            <div class="gauge-liter-label" id="dg-liter-${id}">≈ ${this.pctToLiters(initPct)} L</div>
        </div>`;

        const track  = document.getElementById('dg-track-'  + id);
        const fill   = document.getElementById('dg-fill-'   + id);
        const handle = document.getElementById('dg-handle-' + id);
        let dragging = false;

        const updateFromY = (clientY) => {
            const rect = track.getBoundingClientRect();
            let pct = Math.round(((rect.bottom - clientY) / rect.height) * 100);
            pct = Math.max(0, Math.min(100, pct));
            fill.style.height   = pct + '%';
            handle.style.bottom = 'calc(' + pct + '% - 3px)';
            document.getElementById('dg-label-' + id).textContent = this.pctToLabel(pct);
            document.getElementById('dg-liter-' + id).textContent = '≈ ' + this.pctToLiters(pct) + ' L';
            this._updateHidden(which, pct);
        };

        handle.addEventListener('mousedown',  (e) => { dragging = true; e.preventDefault(); });
        handle.addEventListener('touchstart', (e) => { dragging = true; e.preventDefault(); }, { passive: false });
        document.addEventListener('mousemove', (e) => { if (dragging) updateFromY(e.clientY); });
        document.addEventListener('touchmove', (e) => { if (dragging) { e.preventDefault(); updateFromY(e.touches[0].clientY); } }, { passive: false });
        document.addEventListener('mouseup',  () => { dragging = false; });
        document.addEventListener('touchend', () => { dragging = false; });
        track.addEventListener('click', (e) => { if (!dragging) updateFromY(e.clientY); });
    }

    /* ── Analog needle gauge ────────────────────────── */
    _renderAnalog(container, which, initPct) {
        const slug = this.slug;
        const id   = which + '-' + slug;
        const W = 200, H = 120;
        const cx = 100, cy = 105, r = 80;
        const startDeg = -180, endDeg = 0;

        const degToXY  = (deg) => {
            const rad = (deg * Math.PI) / 180;
            return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) };
        };
        const needleDeg  = (pct) => startDeg + (pct / 100) * (endDeg - startDeg);
        const needlePath = (pct) => {
            const deg  = needleDeg(pct);
            const rad  = (deg * Math.PI) / 180;
            const tip  = { x: cx + (r-10)*Math.cos(rad), y: cy + (r-10)*Math.sin(rad) };
            const b1   = { x: cx + 7*Math.cos(rad+Math.PI/2), y: cy + 7*Math.sin(rad+Math.PI/2) };
            const b2   = { x: cx + 7*Math.cos(rad-Math.PI/2), y: cy + 7*Math.sin(rad-Math.PI/2) };
            return `M ${b1.x} ${b1.y} L ${tip.x} ${tip.y} L ${b2.x} ${b2.y} Z`;
        };
        const zonePath = (fromP, toP) => {
            const s = degToXY(needleDeg(fromP));
            const e = degToXY(needleDeg(toP));
            return `M ${s.x} ${s.y} A ${r} ${r} 0 0 1 ${e.x} ${e.y}`;
        };
        const ePos = degToXY(startDeg), fPos = degToXY(endDeg);

        container.innerHTML = `
        <div class="gauge-analog">
            <svg width="${W}" height="${H}" id="ag-svg-${id}" viewBox="0 0 ${W} ${H}">
                <path d="M ${cx-r} ${cy} A ${r} ${r} 0 1 1 ${cx+r} ${cy}" fill="none" stroke="#e2e8f0" stroke-width="12" stroke-linecap="round"/>
                <path d="${zonePath(0,25)}"   fill="none" stroke="#ef4444" stroke-width="12" stroke-linecap="round" opacity="0.85"/>
                <path d="${zonePath(25,60)}"  fill="none" stroke="#f59e0b" stroke-width="12" stroke-linecap="round" opacity="0.85"/>
                <path d="${zonePath(60,100)}" fill="none" stroke="#22c55e" stroke-width="12" stroke-linecap="round" opacity="0.85"/>
                <text x="${ePos.x+2}" y="${ePos.y+14}" font-size="11" fill="#ef4444" font-weight="700" text-anchor="middle">E</text>
                <text x="${fPos.x-2}" y="${fPos.y+14}" font-size="11" fill="#22c55e" font-weight="700" text-anchor="middle">F</text>
                <path d="${needlePath(initPct)}" id="ag-needle-${id}" fill="#1e293b"/>
                <circle cx="${cx}" cy="${cy}" r="6" fill="#334155"/>
                <circle cx="${cx}" cy="${cy}" r="2.5" fill="#94a3b8"/>
            </svg>
            <div class="gauge-value-label" id="ag-label-${id}">${this.pctToLabel(initPct)}</div>
            <div class="gauge-liter-label" id="ag-liter-${id}">≈ ${this.pctToLiters(initPct)} L</div>
        </div>`;

        const svg    = document.getElementById('ag-svg-' + id);
        const needle = document.getElementById('ag-needle-' + id);
        let dragging = false;

        const updateFromXY = (clientX, clientY) => {
            const rect = svg.getBoundingClientRect();
            const svgX = (clientX - rect.left) * (W / rect.width);
            const svgY = (clientY - rect.top)  * (H / rect.height);
            let angle  = Math.atan2(svgY - cy, svgX - cx) * 180 / Math.PI;
            if (angle > 0) angle = (svgX < cx) ? -180 : 0;
            const clamped = Math.max(startDeg, Math.min(endDeg, angle));
            let pct = Math.round(((clamped - startDeg) / (endDeg - startDeg)) * 100);
            pct = Math.max(0, Math.min(100, pct));
            needle.setAttribute('d', needlePath(pct));
            document.getElementById('ag-label-' + id).textContent = this.pctToLabel(pct);
            document.getElementById('ag-liter-' + id).textContent = '≈ ' + this.pctToLiters(pct) + ' L';
            this._updateHidden(which, pct);
        };

        svg.addEventListener('mousedown',  (e) => { dragging = true; updateFromXY(e.clientX, e.clientY); });
        svg.addEventListener('touchstart', (e) => { dragging = true; e.preventDefault(); updateFromXY(e.touches[0].clientX, e.touches[0].clientY); }, { passive: false });
        document.addEventListener('mousemove', (e) => { if (dragging) updateFromXY(e.clientX, e.clientY); });
        document.addEventListener('touchmove', (e) => { if (dragging) { e.preventDefault(); updateFromXY(e.touches[0].clientX, e.touches[0].clientY); } }, { passive: false });
        document.addEventListener('mouseup',  () => { dragging = false; });
        document.addEventListener('touchend', () => { dragging = false; });
    }
}

$(document).ready(function() {
    // Inisiasi BBMGauge per kendaraan
    // Data kendaraan diembed dari Blade
    const kendaraanData = [
        @foreach($kendaraanUnik as $__kend)
        {
            id_kode:     "{{ $__kend->id_kode }}",
            slug:        "{{ 'v' . $loop->index . '-' . preg_replace('/[^A-Za-z0-9_-]/', '', $__kend->id_kode) }}",
            jenis_spedo: "{{ $__kend->jenis_spedo ?? 'digital' }}",
            kapasitas:   {{ (float)($__kend->kapasitas_bbm ?? 50) }}
        }{{ !$loop->last ? ',' : '' }}
        @endforeach
    ];

    kendaraanData.forEach(function(kend) {
        try {
            const gauge = new BBMGauge(kend.slug, kend.jenis_spedo, kend.kapasitas);

            // Pasang data-kid pada container agar _getKid() bisa baca
            const awalEl  = document.getElementById('gauge-awal-'  + kend.slug);
            const akhirEl = document.getElementById('gauge-akhir-' + kend.slug);
            if (awalEl)  awalEl.dataset.kid  = kend.id_kode;
            if (akhirEl) akhirEl.dataset.kid = kend.id_kode;

            // Update ringkasan saat KM / etoll / kas berubah
            const kid = kend.id_kode;
            $(document).on('input', `[name="kondisi[${kid}][km_awal]"], [name="kondisi[${kid}][km_akhir]"], [name="kondisi[${kid}][saldo_awal_etoll]"], [name="kondisi[${kid}][saldo_akhir_etoll]"], [name="kondisi[${kid}][saldo_kas_awal]"], [name="kondisi[${kid}][saldo_kas_akhir]"]`, function() {
                gauge._updateSummary();
            });
        } catch(e) {
            console.error('[BBMGauge] Error init ' + kend.slug, e);
        }
    });

    // Validasi digit odometer secara realtime (sesuai digit_odometer yang
    // diset di master kendaraan) — langsung memberi tahu driver saat mengetik,
    // tidak perlu menunggu submit untuk tahu jumlah digitnya salah.
    document.querySelectorAll('.km-odo-input').forEach(function (input) {
        const digit = parseInt(input.dataset.digit || '', 10);
        const col = input.closest('.col-6, .col-md-4');
        const feedbackEl = col?.querySelector('.digit-feedback');
        // Pesan error dari validasi SERVER (redisplay setelah submit gagal) —
        // ini dirender statis oleh Blade dengan class "d-block" yang memaksa
        // selalu tampil, jadi kalau tidak ikut disembunyikan di sini pesannya
        // akan nyangkut terus walau input sudah diperbaiki di sisi client.
        const serverFeedbackEl = col?.querySelector('.server-feedback');
        const label = input.dataset.label || 'Odometer';

        // isFinal = true kalau dicek saat user SUDAH selesai mengisi (blur) —
        // baru di titik itu kekurangan digit ditandai sebagai error. Selama
        // masih fokus & ketik, kekurangan digit dianggap wajar (user belum
        // selesai mengetik), supaya tidak langsung merah di ketikan pertama.
        // Kelebihan digit tetap langsung ditandai kapan saja karena sudah
        // pasti salah, tidak mungkin "masih dalam proses mengetik".
        function cekDigit(isFinal) {
            if (!digit || !feedbackEl) return;

            const raw = (input.value || '').replace(/\D/g, '');

            const hideFeedback = function() {
                feedbackEl.classList.remove('d-block');
                feedbackEl.textContent = '';
                if (serverFeedbackEl) serverFeedbackEl.classList.remove('d-block');
            };
            const showFeedback = function(msg) {
                feedbackEl.textContent = msg;
                feedbackEl.classList.add('d-block');
                if (serverFeedbackEl) serverFeedbackEl.classList.remove('d-block');
            };

            if (raw.length === 0 || raw.length === digit) {
                input.classList.remove('is-invalid');
                hideFeedback();
                return;
            }

            if (raw.length > digit) {
                input.classList.add('is-invalid');
                showFeedback(label + ' kelebihan digit: harus ' + digit +
                    ' digit (saat ini ' + raw.length + ' digit).');
                return;
            }

            // raw.length < digit
            if (isFinal) {
                input.classList.add('is-invalid');
                showFeedback(label + ' harus ' + digit +
                    ' digit (baru ' + raw.length + ' digit).');
            } else {
                input.classList.remove('is-invalid');
                hideFeedback();
            }
        }

        input.addEventListener('input', function () { cekDigit(false); });
        input.addEventListener('blur', function () { cekDigit(true); });
        cekDigit(true);
    });

    // Validasi realtime: KM Akhir harus > KM Awal (per kendaraan)
    document.querySelectorAll('.km-akhir-input').forEach(function(akhirInput) {
        const kid = akhirInput.dataset.kid;
        const awalInput = document.querySelector('.km-awal-input[data-kid="' + kid + '"]');
        if (!awalInput) return;

        const col = akhirInput.closest('.col-6, .col-md-4');
        const feedbackEl = col?.querySelector('.digit-feedback');

        function cekKmUrutan(isFinal) {
            if (!feedbackEl) return;
            const awal  = parseFloat(awalInput.value);
            const akhir = parseFloat(akhirInput.value);

            // Kalau akhir belum diisi, skip (biarkan validasi digit yang kerja)
            if (!akhirInput.value || isNaN(akhir)) return;
            // Kalau awal belum diisi, skip juga
            if (!awalInput.value || isNaN(awal)) return;

            const digitOk = !feedbackEl.classList.contains('d-block');

            if (akhir <= awal) {
                akhirInput.classList.add('is-invalid');
                feedbackEl.textContent = 'KM Akhir harus lebih besar dari KM Awal (' + awal.toLocaleString('id-ID') + ' km).';
                feedbackEl.classList.add('d-block');
            } else {
                // Hanya hapus pesan urutan jika pesan yang aktif memang soal urutan
                if (feedbackEl.textContent.includes('lebih besar')) {
                    akhirInput.classList.remove('is-invalid');
                    feedbackEl.classList.remove('d-block');
                    feedbackEl.textContent = '';
                }
            }
        }

        akhirInput.addEventListener('input', function() { cekKmUrutan(false); });
        akhirInput.addEventListener('blur',  function() { cekKmUrutan(true); });

        // Saat KM Awal berubah, re-cek validasi KM Akhir
        awalInput.addEventListener('input', function() { cekKmUrutan(false); });
        awalInput.addEventListener('blur',  function() { cekKmUrutan(true); });
    });

    // Accordion chevron toggle — toggle manual via API Bootstrap supaya
    // tidak bergantung ke data-api (yang kadang tidak ke-bind untuk item
    // pertama karena sudah dalam kondisi "show" saat halaman dimuat).
    document.querySelectorAll('.veh-accordion-head[data-bs-toggle="collapse"]').forEach(function (el) {
        const target = document.querySelector(el.dataset.bsTarget);
        if (!target) return;

        target.addEventListener('shown.bs.collapse',  () => el.setAttribute('aria-expanded', 'true'));
        target.addEventListener('hidden.bs.collapse', () => el.setAttribute('aria-expanded', 'false'));

        el.addEventListener('click', function (e) {
            e.preventDefault();
            const instance = bootstrap.Collapse.getOrCreateInstance(target, { toggle: false });
            instance.toggle();
        });
    });

    // Format Rupiah (titik ribuan) untuk input Saldo E-Toll & Saldo Kas —
    // dipakai lagi supaya nilainya gampang dibaca (mis. "200.000"), dengan
    // label "Rp" di depan input supaya titik itu jelas maksudnya pemisah
    // ribuan, bukan koma desimal.
    //
    // Dipisah jadi 2 fungsi karena sumber nilainya beda bentuk:
    // - formatRupiahDisplay: dipakai SEKALI saat halaman dimuat, untuk nilai
    //   mentah dari database (kolom decimal, misal "200000.00") atau dari
    //   old(). parseFloat() membaca titik di situ sebagai desimal yang
    //   sesungguhnya (lalu dibulatkan), BUKAN ikut digabung sebagai digit —
    //   kalau strip-semua-non-digit kayak versi lama, "200000.00" malah
    //   kebaca "20000000" (nilainya melonjak sendiri padahal user tidak
    //   mengubah field ini sama sekali).
    // - formatRupiahInput: dipakai tiap kali user mengetik — di sini aman
    //   strip semua karakter non-digit karena inputnya murni angka berjalan,
    //   tidak ada titik desimal dari database.
    function formatRupiahDisplay(el) {
        const num = parseFloat(el.value);
        el.value = (!isNaN(num)) ? new Intl.NumberFormat('id-ID').format(Math.round(num)) : '';
    }
    function formatRupiahInput(el) {
        const digits = (el.value || '').replace(/\D/g, '');
        el.value = digits ? new Intl.NumberFormat('id-ID').format(parseInt(digits, 10)) : '';
    }
    document.querySelectorAll('.rupiah-input').forEach(function (el) {
        formatRupiahDisplay(el); // format nilai awal (dari DB atau old())
        el.addEventListener('input', function () { formatRupiahInput(el); });
    });
    // Sebelum form dikirim, balikkan ke angka polos (tanpa titik ribuan)
    document.querySelector('form')?.addEventListener('submit', function () {
        document.querySelectorAll('.rupiah-input').forEach(function (el) {
            el.value = (el.value || '').replace(/\D/g, '');
        });
    });

    // Cegah submit kalau masih ada odometer yang jumlah digitnya salah —
    // supaya driver tahu langsung tanpa harus menunggu respons server.
    document.querySelector('form')?.addEventListener('submit', function (e) {
        const invalidOdo = document.querySelector('.km-odo-input.is-invalid');
        if (invalidOdo) {
            e.preventDefault();
            invalidOdo.scrollIntoView({ behavior: 'smooth', block: 'center' });
            invalidOdo.focus();
        }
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
});
</script>
@endpush
