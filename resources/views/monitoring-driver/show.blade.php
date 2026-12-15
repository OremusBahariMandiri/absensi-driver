@extends('layouts.app')

@section('content')
<div class="hd-page">

    {{-- ===== Header Profil Driver ===== --}}
    <div class="hd-header-card mb-3">
        <div class="hd-header">
            <div class="hd-header-avatar">{{ strtoupper(substr($driver->nama_kry ?? '?', 0, 1)) }}</div>
            <div class="flex-grow-1">
                <h1 class="hd-title mb-0">{{ $driver->nama_kry }}</h1>
                <p class="hd-subtitle mb-0">
                    {{ $driver->nrk_kry }} &bull; {{ $driver->jabatan_kry ?? '-' }}
                    @if($driver->wilker_kry)
                        &bull; {{ $driver->wilker_kry }}
                    @endif
                </p>
            </div>
            <div class="hd-header-actions">
                <a href="{{ route('monitoring-driver.index') }}" class="hd-btn hd-btn-soft">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>
    </div>

    {{-- ===== Ringkasan ===== --}}
    <div class="hd-mini-grid mb-3">
        <div class="hd-mini-card" style="cursor:default;">
            <div class="hd-mini-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-calendar-day"></i></div>
            <div>
                <div class="hd-mini-value">{{ $ringkasan['hadir_periode'] }}</div>
                <div class="hd-mini-label">Hadir Periode Ini</div>
            </div>
        </div>
        <div class="hd-mini-card" style="cursor:default;">
            <div class="hd-mini-icon" style="background:#fffbeb;color:#b45309;"><i class="fas fa-file-pen"></i></div>
            <div>
                <div class="hd-mini-value">{{ $ringkasan['laporan_kurang'] }}</div>
                <div class="hd-mini-label">Laporan Kurang (Semua)</div>
            </div>
        </div>
        <div class="hd-mini-card" style="cursor:default;">
            <div class="hd-mini-icon" style="background:#fef2f2;color:#b91c1c;"><i class="fas fa-triangle-exclamation"></i></div>
            <div>
                <div class="hd-mini-value">{{ $ringkasan['laporan_terlambat'] }}</div>
                <div class="hd-mini-label">Laporan Terlambat</div>
            </div>
        </div>
    </div>

    {{-- ===== Filter Periode ===== --}}
    <div class="hd-card mb-3">
        <div class="hd-card-header">
            <div><i class="fas fa-filter me-1 text-muted"></i> Periode Riwayat</div>
        </div>
        <div class="hd-card-body">
            <form method="GET" action="{{ route('monitoring-driver.show', $driver->id) }}" class="row g-2 align-items-end">
                <div class="col-sm-5 col-md-4">
                    <label class="form-label small mb-1">Dari Tanggal</label>
                    <input type="date" name="dari_tanggal" class="form-control form-control-sm hd-input" value="{{ $dariTanggal->toDateString() }}">
                </div>
                <div class="col-sm-5 col-md-4">
                    <label class="form-label small mb-1">Sampai Tanggal</label>
                    <input type="date" name="sampai_tanggal" class="form-control form-control-sm hd-input" value="{{ $sampaiTanggal->toDateString() }}">
                </div>
                <div class="col-sm-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="hd-btn hd-btn-primary w-100">
                        <i class="fas fa-check me-1"></i> Terapkan
                    </button>
                </div>
                <div class="col-sm-6 col-md-2">
                    <a href="{{ route('monitoring-driver.show', $driver->id) }}" class="hd-btn hd-btn-soft w-100">Bulan Ini</a>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== Riwayat Absensi & Kegiatan ===== --}}
    <div class="hd-card">
        <div class="hd-card-header">
            <div><i class="fas fa-clock-rotate-left me-1 text-muted"></i> Riwayat Absensi &amp; Kegiatan</div>
            <span class="hd-periode-badge">{{ $dariTanggal->format('d M Y') }} &ndash; {{ $sampaiTanggal->format('d M Y') }}</span>
        </div>
        <div class="hd-card-body">
            @forelse($riwayat as $absensi)
                @php
                    $statusColor = match($absensi->status_laporan) {
                        'lengkap' => 'success',
                        'menunggu' => 'warning',
                        'terlambat' => 'danger',
                        default => 'info', // berjalan
                    };
                    $statusLabel = match($absensi->status_laporan) {
                        'lengkap' => 'Laporan Lengkap',
                        'menunggu' => 'Menunggu Laporan',
                        'terlambat' => 'Laporan Terlambat',
                        default => 'Sesi Berjalan',
                    };
                @endphp
                <div class="hd-riwayat-item">
                    <div class="hd-riwayat-head">
                        <div>
                            <div class="hd-riwayat-tanggal">
                                <i class="fas fa-calendar-day me-1 text-muted"></i>
                                {{ $absensi->wktu_mul_abs->translatedFormat('l, d F Y') }}
                            </div>
                            <div class="hd-riwayat-jam">
                                <i class="fas fa-right-to-bracket me-1"></i>{{ $absensi->wktu_mul_abs->format('H:i') }}
                                <span class="mx-1">&rarr;</span>
                                @if($absensi->wktu_sel_abs)
                                    <i class="fas fa-right-from-bracket me-1"></i>{{ $absensi->wktu_sel_abs->format('H:i') }}
                                @else
                                    @php
                                        $menitBerjalanRiwayat  = $absensi->wktu_mul_abs->diffInMinutes(now());
                                        $durasiBerjalanRiwayat = sprintf('%dj %02dm', intdiv($menitBerjalanRiwayat, 60), $menitBerjalanRiwayat % 60);
                                    @endphp
                                    <span class="text-muted">belum check out</span>
                                    <span class="text-warning fw-semibold ms-1">&middot; sudah {{ $durasiBerjalanRiwayat }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="hd-pill hd-pill-{{ $statusColor }}">{{ $statusLabel }}</span>
                    </div>

                    @if($absensi->laporanHarian && $absensi->laporanHarian->kegiatan->count() > 0)
                        <ul class="hd-kegiatan-list">
                            @foreach($absensi->laporanHarian->kegiatan as $kegiatan)
                                <li>
                                    <i class="fas fa-circle-dot"></i>
                                    <span class="hd-kegiatan-main">
                                        {{ $kegiatan->layanan->nama_layanan ?? 'Kegiatan' }}
                                        @if($kegiatan->kendaraan)
                                            <span class="text-muted">&middot; {{ $kegiatan->kendaraan->nopol_kend }}</span>
                                        @endif
                                    </span>
                                    @if($kegiatan->ket_kegiatan)
                                        <div class="hd-kegiatan-ket">{{ $kegiatan->ket_kegiatan }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="hd-kegiatan-empty">
                            <i class="fas fa-circle-info me-1"></i> Belum ada kegiatan pekerjaan yang dicatat untuk sesi ini.
                        </div>
                    @endif
                </div>
            @empty
                <div class="hd-empty">
                    <i class="fas fa-calendar-xmark"></i>
                    <p class="mb-0">Tidak ada riwayat absensi pada periode ini.</p>
                </div>
            @endforelse
        </div>
        @if($riwayat->hasPages())
            <div class="hd-card-body pt-0">
                {{ $riwayat->links() }}
            </div>
        @endif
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
    .hd-header-avatar {
        width: 54px; height: 54px; min-width: 54px; border-radius: 16px;
        background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb);
        display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: 700;
    }
    .hd-header-actions { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; }
    .hd-title { font-size: 1.4rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0; }
    .hd-subtitle { color: var(--text-light, #6b7280); margin: .15rem 0 0; font-size: .88rem; }

    .hd-btn {
        display: inline-flex; align-items: center; justify-content: center; padding: .55rem 1rem; border-radius: 12px;
        font-weight: 600; font-size: .85rem; text-decoration: none; border: none; cursor: pointer; white-space: nowrap;
    }
    .hd-btn-primary { background: var(--primary-blue, #2563eb); color: #fff; }
    .hd-btn-primary:hover { color: #fff; opacity: .92; }
    .hd-btn-soft { background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb); }
    .hd-btn-soft:hover { color: var(--primary-blue, #2563eb); background: #dbeafe; }

    .hd-periode-badge {
        display: inline-flex; align-items: center; font-size: .78rem; color: var(--text-light, #6b7280);
        background: #f8fafc; border: 1px solid var(--border-color, #e5e7eb); border-radius: 999px;
        padding: .4rem .85rem;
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

    .hd-input { border-radius: 10px !important; }

    /* Mini grid */
    .hd-mini-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: .75rem; }
    .hd-mini-card {
        display: flex; align-items: center; gap: .85rem; background: #fff; border-radius: 16px;
        padding: 1rem 1.1rem; border: 1px solid var(--border-color, #e5e7eb); box-shadow: 0 2px 8px rgba(17,24,39,.04);
    }
    .hd-mini-icon {
        width: 46px; height: 46px; min-width: 46px; border-radius: 13px; font-size: 1.1rem;
        display: flex; align-items: center; justify-content: center;
    }
    .hd-mini-value { font-size: 1.3rem; font-weight: 700; color: var(--text-dark, #1f2937); line-height: 1.1; }
    .hd-mini-label { font-size: .78rem; color: var(--text-light, #6b7280); }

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

    /* Riwayat timeline item */
    .hd-riwayat-item { border: 1px solid var(--border-color, #e5e7eb); border-radius: 14px; padding: 1rem 1.1rem; margin-bottom: .85rem; }
    .hd-riwayat-item:last-child { margin-bottom: 0; }
    .hd-riwayat-head { display: flex; flex-wrap: wrap; gap: .6rem; justify-content: space-between; align-items: flex-start; margin-bottom: .6rem; }
    .hd-riwayat-tanggal { font-weight: 600; font-size: .92rem; color: var(--text-dark, #1f2937); }
    .hd-riwayat-jam { font-size: .82rem; color: var(--text-light, #6b7280); margin-top: .15rem; }

    .hd-kegiatan-list { list-style: none; margin: 0; padding: 0; border-top: 1px dashed #e5e7eb; padding-top: .6rem; }
    .hd-kegiatan-list li { display: flex; flex-direction: column; gap: .1rem; padding: .35rem 0; font-size: .85rem; }
    .hd-kegiatan-list li i { color: #2563eb; font-size: .45rem; vertical-align: middle; margin-right: .4rem; }
    .hd-kegiatan-main { color: var(--text-dark, #1f2937); font-weight: 600; }
    .hd-kegiatan-ket { color: var(--text-light, #6b7280); font-size: .8rem; margin-left: 1.1rem; }
    .hd-kegiatan-empty { font-size: .8rem; color: var(--text-light, #6b7280); border-top: 1px dashed #e5e7eb; padding-top: .6rem; }

    .hd-empty { text-align: center; padding: 2.5rem 1rem; color: var(--text-light, #6b7280); }
    .hd-empty i { font-size: 1.8rem; margin-bottom: .6rem; display: block; opacity: .5; }
</style>
@endpush
