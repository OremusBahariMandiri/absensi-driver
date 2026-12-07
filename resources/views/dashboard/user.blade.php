@extends('layouts.app')

@section('content')
<div class="hd-page">

    {{-- ===== Header ===== --}}
    <div class="hd-header mb-3">
        <div>
            <h1 class="hd-title">Dashboard</h1>
            <p class="hd-subtitle">Ringkasan aktivitas driver &amp; armada</p>
        </div>
        <div class="hd-header-actions">
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('absensi-driver'))
            <a href="{{ route('absensi.index') }}" class="hd-btn hd-btn-soft">
                <i class="fas fa-calendar-check me-1"></i> Monitoring Absensi
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show hd-alert" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show hd-alert" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- ===== Kartu ringkasan menu master (kecil) ===== --}}
    <div class="hd-mini-grid mb-3">
        <div class="hd-mini-card" style="cursor:default;">
            <div class="hd-mini-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-users"></i></div>
            <div>
                <div class="hd-mini-value">{{ $totalDrivers }}</div>
                <div class="hd-mini-label">Total Driver</div>
            </div>
        </div>
        <div class="hd-mini-card" style="cursor:default;">
            <div class="hd-mini-icon" style="background:#f0fdf4;color:#16a34a;"><i class="fas fa-car"></i></div>
            <div>
                <div class="hd-mini-value">{{ $totalVehicles }}</div>
                <div class="hd-mini-label">Total Kendaraan</div>
            </div>
        </div>
        <div class="hd-mini-card" style="cursor:default;">
            <div class="hd-mini-icon" style="background:#ecfeff;color:#0891b2;"><i class="fas fa-hand-holding"></i></div>
            <div>
                <div class="hd-mini-value">{{ $totalServices }}</div>
                <div class="hd-mini-label">Total Layanan</div>
            </div>
        </div>
        <div class="hd-mini-card" style="cursor:default;">
            <div class="hd-mini-icon" style="background:#fffbeb;color:#b45309;"><i class="fas fa-calendar-day"></i></div>
            <div>
                <div class="hd-mini-value">{{ $attendanceStats['hadir'] }}</div>
                <div class="hd-mini-label">Hadir Hari Ini</div>
            </div>
        </div>
    </div>

    {{-- ===== Filter periode untuk perbandingan driver ===== --}}
    <div class="hd-card mb-3">
        <div class="hd-card-header">
            <div><i class="fas fa-filter me-1 text-muted"></i> Periode Perbandingan Driver</div>
        </div>
        <div class="hd-card-body">
            <form method="GET" action="{{ route('home') }}" class="row g-2 align-items-end">
                <div class="col-sm-4 col-md-3">
                    <label class="form-label small mb-1">Dari Tanggal</label>
                    <input type="date" name="dari_tanggal" class="form-control form-control-sm" value="{{ $dariTanggal->toDateString() }}">
                </div>
                <div class="col-sm-4 col-md-3">
                    <label class="form-label small mb-1">Sampai Tanggal</label>
                    <input type="date" name="sampai_tanggal" class="form-control form-control-sm" value="{{ $sampaiTanggal->toDateString() }}">
                </div>
                <div class="col-sm-4 col-md-4 d-flex gap-2">
                    <button type="submit" class="hd-btn hd-btn-primary">
                        <i class="fas fa-check me-1"></i> Terapkan
                    </button>
                    <a href="{{ route('home') }}" class="hd-btn hd-btn-soft">Bulan Ini</a>
                </div>
                <div class="col-md-2 text-md-end">
                    <span class="hd-periode-badge">
                        {{ $dariTanggal->format('d M Y') }} &ndash; {{ $sampaiTanggal->format('d M Y') }}
                    </span>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== KPI gabungan semua driver dalam periode ===== --}}
    <div class="hd-kpi-grid mb-3">
        <div class="hd-kpi-card" style="--c1:#2563eb;--c2:#1d4ed8;">
            <i class="fas fa-id-badge hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ $ringkasanDriver['total_driver_aktif'] }}</div>
            <div class="hd-kpi-label">Driver Aktif</div>
        </div>
        <div class="hd-kpi-card" style="--c1:#7c3aed;--c2:#6d28d9;">
            <i class="fas fa-calendar-check hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ $ringkasanDriver['total_hari_kerja'] }}</div>
            <div class="hd-kpi-label">Total Hari Kerja</div>
        </div>
        <div class="hd-kpi-card" style="--c1:#16a34a;--c2:#15803d;">
            <i class="fas fa-road hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ number_format($ringkasanDriver['total_km'], 0, ',', '.') }}</div>
            <div class="hd-kpi-label">Total KM</div>
        </div>
        <div class="hd-kpi-card" style="--c1:#ea580c;--c2:#c2410c;">
            <i class="fas fa-gas-pump hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ number_format($ringkasanDriver['total_bbm_persen'], 0, ',', '.') }}%</div>
            <div class="hd-kpi-label">Pemakaian BBM</div>
        </div>
        <div class="hd-kpi-card" style="--c1:#0891b2;--c2:#0e7490;">
            <i class="fas fa-road-circle-check hd-kpi-icon"></i>
            <div class="hd-kpi-value">Rp{{ number_format($ringkasanDriver['total_etoll'], 0, ',', '.') }}</div>
            <div class="hd-kpi-label">Pemakaian e-Toll</div>
        </div>
        <div class="hd-kpi-card" style="--c1:#db2777;--c2:#be185d;">
            <i class="fas fa-hourglass-half hd-kpi-icon"></i>
            <div class="hd-kpi-value">{{ $ringkasanDriver['rata_jam_kerja_per_hari'] }} j</div>
            <div class="hd-kpi-label">Rata-rata Jam Kerja/Hari</div>
        </div>
    </div>

    {{-- ===== Perbandingan antar driver ===== --}}
    <div class="row mb-3 g-3">
        <div class="col-lg-6">
            <div class="hd-card h-100">
                <div class="hd-card-header">
                    <i class="fas fa-chart-bar me-1 text-primary"></i> Perbandingan Jam Kerja per Driver
                </div>
                <div class="hd-card-body">
                    @if($perDriverByJamKerja->count() > 0)
                    <canvas id="jamKerjaChart" height="{{ max(220, $perDriverByJamKerja->count() * 28) }}"></canvas>
                    @else
                    <p class="text-center text-muted mb-0 py-4">Belum ada data absensi pada periode ini</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hd-card h-100">
                <div class="hd-card-header">
                    <i class="fas fa-road me-1 text-success"></i> Perbandingan Total KM per Driver
                </div>
                <div class="hd-card-body">
                    @if($perDriverByKm->count() > 0)
                    <canvas id="kmChart" height="{{ max(220, $perDriverByKm->count() * 28) }}"></canvas>
                    @else
                    <p class="text-center text-muted mb-0 py-4">Belum ada laporan pekerjaan selesai pada periode ini</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3 g-3">
        <div class="col-lg-8">
            <div class="hd-card h-100">
                <div class="hd-card-header">
                    <i class="fas fa-history me-1 text-muted"></i> Absensi Terbaru
                </div>
                <div class="hd-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 hd-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Driver</th>
                                    <th>Masuk</th>
                                    <th>Pulang</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentAttendances as $attendance)
                                @php
                                    $statusColor = match($attendance->status_laporan) {
                                        'lengkap' => 'success',
                                        'menunggu' => 'warning',
                                        'terlambat' => 'danger',
                                        default => 'secondary',
                                    };
                                @endphp
                                <tr>
                                    <td>{{ $attendance->created_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $attendance->user->nama_kry ?? '-' }}</td>
                                    <td>{{ $attendance->wktu_mul_abs ? $attendance->wktu_mul_abs->format('H:i') : '-' }}</td>
                                    <td>{{ $attendance->wktu_sel_abs ? $attendance->wktu_sel_abs->format('H:i') : '-' }}</td>
                                    <td><span class="badge bg-{{ $statusColor }}">{{ ucfirst($attendance->status_laporan) }}</span></td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4">Tidak ada data absensi terbaru.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('absensi-driver'))
                    <div class="text-end p-3">
                        <a href="{{ route('absensi.index') }}" class="hd-btn hd-btn-soft">Lihat Semua Absensi</a>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="hd-card h-100">
                <div class="hd-card-header">
                    <i class="fas fa-chart-line me-1 text-muted"></i> Tren Kehadiran 7 Hari
                </div>
                <div class="hd-card-body">
                    <canvas id="trenKehadiranChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Menu Cepat ===== --}}
    <div class="hd-card">
        <div class="hd-card-header">Menu Cepat</div>
        <div class="hd-card-body">
            <div class="hd-shortcut-grid">
                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('pengguna', 'tambah'))
                <a href="{{ route('users.create') }}" class="hd-shortcut">
                    <div class="hd-shortcut-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-user-plus"></i></div>
                    <span>Tambah Pengguna</span>
                </a>
                @endif
                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('kendaraan', 'tambah'))
                <a href="{{ route('kendaraan.create') }}" class="hd-shortcut">
                    <div class="hd-shortcut-icon" style="background:#f0fdf4;color:#16a34a;"><i class="fas fa-car-side"></i></div>
                    <span>Tambah Kendaraan</span>
                </a>
                @endif
                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('layanan', 'tambah'))
                <a href="{{ route('layanan.create') }}" class="hd-shortcut">
                    <div class="hd-shortcut-icon" style="background:#ecfeff;color:#0891b2;"><i class="fas fa-plus-circle"></i></div>
                    <span>Tambah Layanan</span>
                </a>
                @endif
                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('absensi-driver', 'monitoring'))
                <a href="{{ route('absensi.index') }}" class="hd-shortcut">
                    <div class="hd-shortcut-icon" style="background:#fffbeb;color:#b45309;"><i class="fas fa-chart-pie"></i></div>
                    <span>Monitoring Absensi</span>
                </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .hd-page { padding-bottom: 1rem; }

    .hd-header { display: flex; flex-wrap: wrap; gap: .75rem; justify-content: space-between; align-items: center; }
    .hd-title { font-size: 1.6rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0; }
    .hd-subtitle { color: var(--text-light, #6b7280); margin: .15rem 0 0; font-size: .9rem; }

    .hd-alert { border-radius: 14px; border: none; }

    .hd-btn {
        display: inline-flex; align-items: center; padding: .55rem 1rem; border-radius: 12px;
        font-weight: 600; font-size: .85rem; text-decoration: none; border: none; cursor: pointer;
        white-space: nowrap;
    }
    .hd-btn-primary { background: linear-gradient(135deg, var(--primary-blue, #2563eb), var(--primary-blue-dark, #1d4ed8)); color: #fff; }
    .hd-btn-primary:hover { color: #fff; opacity: .92; }
    .hd-btn-soft { background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb); }
    .hd-btn-soft:hover { color: var(--primary-blue, #2563eb); background: #dbeafe; }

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

    .hd-periode-badge {
        display: inline-block; font-size: .78rem; color: var(--text-light, #6b7280);
        background: #f8fafc; border: 1px solid var(--border-color, #e5e7eb); border-radius: 999px;
        padding: .4rem .85rem;
    }

    /* Mini grid (ringkasan menu master) */
    .hd-mini-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: .75rem; }
    .hd-mini-card {
        display: flex; align-items: center; gap: .85rem; background: #fff; border-radius: 16px;
        padding: 1rem 1.1rem; border: 1px solid var(--border-color, #e5e7eb); box-shadow: 0 2px 8px rgba(17,24,39,.04);
        text-decoration: none; color: inherit; transition: transform .15s ease;
    }
    .hd-mini-card:hover { transform: translateY(-2px); color: inherit; }
    .hd-mini-icon {
        width: 46px; height: 46px; min-width: 46px; border-radius: 13px; font-size: 1.1rem;
        display: flex; align-items: center; justify-content: center;
    }
    .hd-mini-value { font-size: 1.3rem; font-weight: 700; color: var(--text-dark, #1f2937); line-height: 1.1; }
    .hd-mini-label { font-size: .78rem; color: var(--text-light, #6b7280); }

    /* KPI grid (gradient) */
    .hd-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: .75rem; }
    .hd-kpi-card {
        background: linear-gradient(135deg, var(--c1), var(--c2)); color: #fff; border-radius: 16px;
        padding: 1rem 1.15rem; position: relative; overflow: hidden; box-shadow: 0 6px 16px -6px rgba(17,24,39,.25);
    }
    .hd-kpi-icon { position: absolute; right: .8rem; top: .8rem; font-size: 1.6rem; opacity: .3; }
    .hd-kpi-value { font-size: 1.5rem; font-weight: 700; line-height: 1.1; }
    .hd-kpi-label { font-size: .78rem; opacity: .9; margin-top: .25rem; }

    /* Table */
    .hd-table thead th { font-size: .78rem; text-transform: uppercase; letter-spacing: .03em; color: var(--text-light, #6b7280); border-top: none; background: #f8fafc; }
    .hd-table td { vertical-align: middle; font-size: .88rem; }

    /* Shortcut grid */
    .hd-shortcut-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: .85rem; }
    .hd-shortcut {
        display: flex; flex-direction: column; align-items: center; gap: .6rem; text-align: center;
        background: #f8fafc; border: 1px solid var(--border-color, #e5e7eb); border-radius: 14px;
        padding: 1.3rem 1rem; text-decoration: none; color: var(--text-dark, #1f2937); font-size: .85rem; font-weight: 600;
        transition: all .15s ease;
    }
    .hd-shortcut:hover { background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb); transform: translateY(-2px); }
    .hd-shortcut-icon {
        width: 50px; height: 50px; border-radius: 14px; font-size: 1.25rem;
        display: flex; align-items: center; justify-content: center;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // ===== Perbandingan Jam Kerja per Driver (bar horizontal) =====
        @if($perDriverByJamKerja->count() > 0)
        new Chart(document.getElementById('jamKerjaChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: {!! json_encode($perDriverByJamKerja->pluck('nama')) !!},
                datasets: [{
                    label: 'Jam Kerja (jam)',
                    data: {!! json_encode($perDriverByJamKerja->pluck('jam_kerja_desimal')) !!},
                    backgroundColor: '#2563eb',
                    borderRadius: 6,
                    maxBarThickness: 22,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, title: { display: true, text: 'Jam' } } }
            }
        });
        @endif

        // ===== Perbandingan Total KM per Driver (bar horizontal) =====
        @if($perDriverByKm->count() > 0)
        new Chart(document.getElementById('kmChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: {!! json_encode($perDriverByKm->pluck('nama')) !!},
                datasets: [{
                    label: 'Total KM',
                    data: {!! json_encode($perDriverByKm->pluck('total_km')) !!},
                    backgroundColor: '#16a34a',
                    borderRadius: 6,
                    maxBarThickness: 22,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, title: { display: true, text: 'KM' } } }
            }
        });
        @endif

        // ===== Tren Kehadiran 7 Hari (line) =====
        new Chart(document.getElementById('trenKehadiranChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: {!! json_encode(collect($trenKehadiran)->pluck('label')) !!},
                datasets: [{
                    label: 'Absen Masuk',
                    data: {!! json_encode(collect($trenKehadiran)->pluck('total')) !!},
                    borderColor: '#7c3aed',
                    backgroundColor: 'rgba(124, 58, 237, 0.12)',
                    tension: .35,
                    fill: true,
                    pointRadius: 3,
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    });
</script>
@endpush
