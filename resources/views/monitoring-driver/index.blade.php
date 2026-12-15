@extends('layouts.app')

@section('content')
<div class="hd-page">

    {{-- ===== Header ===== --}}
    <div class="hd-header-card mb-3">
        <div class="hd-header">
            <div class="hd-header-icon">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="flex-grow-1">
                <h1 class="hd-title">Monitoring Driver</h1>
                <p class="hd-subtitle">Pantau siapa saja driver yang terdaftar, status presensi hari ini &amp; laporan yang masih kurang</p>
            </div>
            <div class="hd-header-actions">
                <span class="hd-periode-badge">
                    <i class="fas fa-clock me-1"></i> {{ now()->translatedFormat('l, d M Y') }}
                </span>
                <a href="{{ route('monitoring-driver.index') }}" class="hd-btn hd-btn-soft">
                    <i class="fas fa-rotate-right me-1"></i> Refresh
                </a>
            </div>
        </div>
    </div>

    {{-- ===== KPI Ringkasan ===== --}}
    <div class="hd-kpi-grid mb-3">
        <div class="hd-kpi-card" style="--c1:#2563eb;--c2:#1d4ed8;">
            <i class="fas fa-id-badge hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ $ringkasan['total_driver'] }}</div>
            <div class="hd-kpi-label">Total Driver</div>
        </div>
        <div class="hd-kpi-card" style="--c1:#16a34a;--c2:#15803d;">
            <i class="fas fa-right-to-bracket hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ $ringkasan['sudah_checkin'] }}</div>
            <div class="hd-kpi-label">Sudah Check In</div>
        </div>
        <div class="hd-kpi-card" style="--c1:#dc2626;--c2:#b91c1c;">
            <i class="fas fa-circle-exclamation hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ $ringkasan['belum_checkin'] }}</div>
            <div class="hd-kpi-label">Belum Check In</div>
        </div>
        <div class="hd-kpi-card" style="--c1:#c2410c;--c2:#9a3412;">
            <i class="fas fa-file-shield hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ $ringkasan['izin_hari_ini'] }}</div>
            <div class="hd-kpi-label">Izin Hari Ini</div>
        </div>
        <div class="hd-kpi-card" style="--c1:#d97706;--c2:#b45309;">
            <i class="fas fa-right-from-bracket hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ $ringkasan['belum_checkout'] }}</div>
            <div class="hd-kpi-label">Belum Check Out</div>
        </div>
        <div class="hd-kpi-card" style="--c1:#7c3aed;--c2:#6d28d9;">
            <i class="fas fa-file-pen hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ $ringkasan['total_laporan_kurang'] }}</div>
            <div class="hd-kpi-label">Laporan Kurang</div>
        </div>
        <div class="hd-kpi-card" style="--c1:#e11d48;--c2:#be123c;">
            <i class="fas fa-triangle-exclamation hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ $ringkasan['total_laporan_terlambat'] }}</div>
            <div class="hd-kpi-label">Laporan Terlambat</div>
        </div>
    </div>

    {{-- ===== Filter ===== --}}
    <div class="hd-card mb-3">
        <div class="hd-card-header">
            <div><i class="fas fa-filter me-1 text-muted"></i> Filter</div>
        </div>
        <div class="hd-card-body">
            <form method="GET" action="{{ route('monitoring-driver.index') }}" class="row g-2 align-items-end">
                <div class="col-sm-6 col-md-4">
                    <label class="form-label small mb-1">Cari Nama / NRK</label>
                    <input type="text" name="cari" class="form-control form-control-sm hd-input" placeholder="Ketik nama atau NRK driver&hellip;" value="{{ $filterCari }}">
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label small mb-1">Wilayah Kerja</label>
                    <select name="wilker" class="form-select form-select-sm hd-input">
                        <option value="">Semua Wilayah</option>
                        @foreach($daftarWilker as $wilker)
                            <option value="{{ $wilker }}" @selected($filterWilker === $wilker)>{{ $wilker }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm hd-input">
                        <option value="">Semua Status</option>
                        <option value="belum_checkin" @selected($filterStatus === 'belum_checkin')>Belum Check In</option>
                        <option value="izin" @selected($filterStatus === 'izin')>Izin Hari Ini</option>
                        <option value="belum_checkout" @selected($filterStatus === 'belum_checkout')>Belum Check Out</option>
                        <option value="laporan_kurang" @selected($filterStatus === 'laporan_kurang')>Laporan Masih Kurang</option>
                    </select>
                </div>
                <div class="col-sm-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="hd-btn hd-btn-primary w-100">
                        <i class="fas fa-search me-1"></i> Cari
                    </button>
                    <a href="{{ route('monitoring-driver.index') }}" class="hd-btn hd-btn-soft" title="Reset filter">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== Daftar Driver ===== --}}
    <div class="hd-card">
        <div class="hd-card-header">
            <div><i class="fas fa-users me-1 text-muted"></i> Daftar Driver</div>
            <span class="hd-count-badge">{{ $daftarDriver->count() }} driver</span>
        </div>
        <div class="hd-card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 hd-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:50px;">No</th>
                            <th>Driver</th>
                            <th>Wilayah Kerja</th>
                            <th class="text-center">Check In</th>
                            <th class="text-center">Check Out</th>
                            <th class="text-center">Laporan Kegiatan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftarDriver as $d)
                        <tr>
                            <td class="text-center text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <div class="hd-person">
                                    <div class="hd-avatar">{{ strtoupper(substr($d->driver->nama_kry ?? '?', 0, 1)) }}</div>
                                    <div>
                                        <div class="hd-person-name">{{ $d->driver->nama_kry }}</div>
                                        <div class="hd-person-sub">{{ $d->driver->nrk_kry }} &bull; {{ $d->driver->jabatan_kry ?? '-' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted">{{ $d->driver->wilker_kry ?? '-' }}</td>
                            <td class="text-center">
                                @if($d->sudah_checkin)
                                    <span class="hd-pill hd-pill-success"><i class="fas fa-check-circle me-1"></i>{{ $d->jam_masuk->format('H:i') }}</span>
                                @elseif($d->izin_hari_ini)
                                    <span class="hd-pill hd-pill-izin" title="{{ $d->izin_alasan }}"><i class="fas fa-file-shield me-1"></i>Izin</span>
                                @else
                                    <span class="hd-pill hd-pill-danger"><i class="fas fa-xmark-circle me-1"></i>Belum Masuk</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if(!$d->sudah_checkin)
                                    <span class="hd-pill hd-pill-muted">&mdash;</span>
                                @elseif($d->sudah_checkout)
                                    <span class="hd-pill hd-pill-info"><i class="fas fa-check-circle me-1"></i>{{ $d->jam_pulang->format('H:i') }}</span>
                                @else
                                    @php
                                        $menitBerjalan  = $d->jam_masuk->diffInMinutes(now());
                                        $durasiBerjalan = sprintf('%dj %02dm', intdiv($menitBerjalan, 60), $menitBerjalan % 60);
                                    @endphp
                                    <span class="hd-pill hd-pill-warning"><i class="fas fa-hourglass-half me-1"></i>Masih Bertugas</span>
                                    <div class="hd-durasi-berjalan">{{ $durasiBerjalan }}</div>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($d->laporan_kurang === 0)
                                    <span class="hd-pill hd-pill-success"><i class="fas fa-circle-check me-1"></i>Lengkap</span>
                                @elseif($d->laporan_terlambat > 0)
                                    <span class="hd-pill hd-pill-danger"><i class="fas fa-triangle-exclamation me-1"></i>{{ $d->laporan_kurang }} kurang &middot; {{ $d->laporan_terlambat }} terlambat</span>
                                @else
                                    <span class="hd-pill hd-pill-warning"><i class="fas fa-file-pen me-1"></i>{{ $d->laporan_kurang }} kurang</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('monitoring-driver', 'detail'))
                                    <a href="{{ route('monitoring-driver.show', $d->driver->id) }}" class="hd-btn hd-btn-soft hd-btn-sm">
                                        <i class="fas fa-eye me-1"></i> Detail
                                    </a>
                                @else
                                    <span class="text-muted small">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7">
                                <div class="hd-empty">
                                    <i class="fas fa-user-slash"></i>
                                    <p class="mb-0">Tidak ada data driver yang sesuai dengan filter.</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .hd-page { padding-bottom: 1rem; }

    .hd-header-card {
        background: #f8fafc;
        border: 1px solid var(--border-color, #e5e7eb);
        border-radius: 18px;
        padding: 1.3rem 1.5rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.05);
        position: relative;
        overflow: hidden;
    }
    .hd-header-card::before {
        content: '';
        position: absolute;
        inset: 0 auto auto 0;
        width: 6px;
        height: 100%;
        background: var(--primary-blue, #2563eb);
    }
    .hd-header { display: flex; flex-wrap: wrap; gap: 1rem; justify-content: space-between; align-items: center; }
    .hd-header-icon {
        width: 54px; height: 54px; min-width: 54px; border-radius: 16px;
        background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb);
        display: flex; align-items: center; justify-content: center; font-size: 1.4rem;
    }
    .hd-header-actions { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; }
    .hd-title { font-size: 1.6rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0; }
    .hd-subtitle { color: var(--text-light, #6b7280); margin: .15rem 0 0; font-size: .9rem; }

    .hd-note {
        background: #eff6ff; border: 1px solid #dbeafe; color: #1e3a8a;
        border-radius: 14px; padding: .8rem 1.1rem; font-size: .85rem;
    }

    .hd-btn {
        display: inline-flex; align-items: center; justify-content: center; padding: .55rem 1rem; border-radius: 12px;
        font-weight: 600; font-size: .85rem; text-decoration: none; border: none; cursor: pointer;
        white-space: nowrap;
    }
    .hd-btn-primary { background: linear-gradient(135deg, var(--primary-blue, #2563eb), var(--primary-blue-dark, #1d4ed8)); color: #fff; }
    .hd-btn-primary:hover { color: #fff; opacity: .92; }
    .hd-btn-soft { background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb); }
    .hd-btn-soft:hover { color: var(--primary-blue, #2563eb); background: #dbeafe; }
    .hd-btn-sm { padding: .35rem .75rem; font-size: .78rem; border-radius: 10px; }

    .hd-periode-badge {
        display: inline-flex; align-items: center; font-size: .78rem; color: var(--text-light, #6b7280);
        background: #f8fafc; border: 1px solid var(--border-color, #e5e7eb); border-radius: 999px;
        padding: .45rem .9rem;
    }

    .hd-card {
        background: #fff; border-radius: 18px; border: 1px solid var(--border-color, #e5e7eb);
        box-shadow: 0 2px 10px rgba(17,24,39,.05); overflow: hidden;
    }
    .hd-card-header {
        padding: .9rem 1.2rem; font-weight: 600; font-size: .92rem;
        border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between;
        color: var(--text-dark, #1f2937);
    }
    .hd-card-body { padding: 1.1rem 1.2rem; }

    .hd-count-badge {
        font-size: .76rem; font-weight: 600; color: var(--primary-blue, #2563eb);
        background: var(--light-blue, #eff6ff); border-radius: 999px; padding: .3rem .75rem;
    }

    .hd-input { border-radius: 10px !important; }

    /* KPI grid (gradient) */
    .hd-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: .75rem; }
    .hd-kpi-card {
        background: linear-gradient(135deg, var(--c1), var(--c2)); color: #fff; border-radius: 16px;
        padding: 1rem 1.15rem; position: relative; overflow: hidden; box-shadow: 0 6px 16px -6px rgba(17,24,39,.25);
        transition: transform .15s ease;
    }
    .hd-kpi-card:hover { transform: translateY(-2px); }
    .hd-kpi-icon { position: absolute; right: .8rem; top: .8rem; font-size: 1.6rem; opacity: .3; }
    .hd-kpi-value { font-size: 1.5rem; font-weight: 700; line-height: 1.1; }
    .hd-kpi-label { font-size: .78rem; opacity: .9; margin-top: .25rem; }

    /* Table */
    .hd-table thead th { font-size: .78rem; text-transform: uppercase; letter-spacing: .03em; color: var(--text-light, #6b7280); border-top: none; background: #f8fafc; }
    .hd-table td { vertical-align: middle; font-size: .88rem; padding-top: .8rem; padding-bottom: .8rem; }

    /* Person cell */
    .hd-person { display: flex; align-items: center; gap: .7rem; }
    .hd-avatar {
        width: 38px; height: 38px; min-width: 38px; border-radius: 50%; display: flex; align-items: center;
        justify-content: center; font-weight: 700; font-size: .9rem; color: #fff;
        background: linear-gradient(135deg, #2563eb, #7c3aed);
    }
    .hd-person-name { font-weight: 600; color: var(--text-dark, #1f2937); line-height: 1.2; }
    .hd-person-sub { font-size: .78rem; color: var(--text-light, #6b7280); }

    /* Status pills */
    .hd-pill {
        display: inline-flex; align-items: center; white-space: nowrap; font-size: .78rem; font-weight: 600;
        padding: .35rem .75rem; border-radius: 999px;
    }
    .hd-pill-success { background: #f0fdf4; color: #15803d; }
    .hd-pill-danger  { background: #fef2f2; color: #b91c1c; }
    .hd-pill-warning { background: #fffbeb; color: #b45309; }
    .hd-pill-info    { background: #ecfeff; color: #0e7490; }
    .hd-pill-muted   { background: #f3f4f6; color: #6b7280; }
    .hd-pill-izin    { background: #fff7ed; color: #c2410c; }
    .hd-durasi-berjalan {
        margin-top: 3px;
        font-size: .72rem;
        color: #b45309;
        font-weight: 600;
    }

    .hd-empty { text-align: center; padding: 2.5rem 1rem; color: var(--text-light, #6b7280); }
    .hd-empty i { font-size: 1.8rem; margin-bottom: .6rem; display: block; opacity: .5; }
</style>
@endpush
