@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mt-4 mb-4">
        <div>
            <h1 class="mb-0">Dashboard Driver</h1>
            <p class="text-muted mb-0">Selamat datang, {{ Auth::user()->nama_kry }}</p>
        </div>
        <div>
            <span id="current-date-time" class="badge bg-primary p-2"></span>
        </div>
    </div>

    <!-- Quick Action Cards -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card border-start border-primary border-4 h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">Status Absensi</div>
                            @if($activeAbsensi)
                                <div class="h5 mb-2">
                                    <span class="badge bg-success">Aktif Bekerja</span>
                                </div>
                                <div class="text-muted small">
                                    Mulai: {{ $activeAbsensi->wktu_mul_abs->format('H:i') }}
                                </div>
                            @else
                                <div class="h5 mb-2">
                                    <span class="badge bg-secondary">Belum Absen</span>
                                </div>
                            @endif
                        </div>
                        <div>
                            @if($activeAbsensi)
                                <a href="{{ route('pekerjaan.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Tambah Pekerjaan
                                </a>
                            @else
                                <a href="{{ route('absensi.create') }}" class="btn btn-success">
                                    <i class="fas fa-sign-in-alt"></i> Absen Berangkat
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-start border-info border-4 h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small">Pekerjaan Hari Ini</div>
                            <div class="h5 mb-0">
                                <i class="fas fa-tasks text-info"></i>
                                {{ $ongoingJobs->count() }} sedang berjalan
                            </div>
                            <div class="text-muted small">
                                {{ $completedJobsToday->count() }} selesai
                            </div>
                        </div>
                        <div>
                            <a href="{{ route('pekerjaan.index') }}" class="btn btn-outline-info">
                                <i class="fas fa-list"></i> Lihat Semua
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-75 small mb-1">Hari Kerja Bulan Ini</div>
                            <div class="h2 mb-0">{{ $monthlyStats['total_days_worked'] }}</div>
                        </div>
                        <div>
                            <i class="fas fa-calendar-check fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-75 small mb-1">Total Pekerjaan</div>
                            <div class="h2 mb-0">{{ $monthlyStats['total_jobs'] }}</div>
                        </div>
                        <div>
                            <i class="fas fa-briefcase fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card bg-warning text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-75 small mb-1">Jarak Tempuh (KM)</div>
                            <div class="h2 mb-0">{{ number_format($monthlyStats['total_distance'], 0, ',', '.') }}</div>
                        </div>
                        <div>
                            <i class="fas fa-road fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ongoing Jobs -->
    @if($ongoingJobs->count() > 0)
    <div class="card mb-4">
        <div class="card-header bg-warning text-dark">
            <i class="fas fa-spinner fa-spin me-1"></i>
            Pekerjaan Sedang Berjalan
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kendaraan</th>
                            <th>Layanan</th>
                            <th>Jml Kegiatan</th>
                            <th>Waktu Mulai</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ongoingJobs as $job)
                        @php
                            $kendaraanList = $job->kegiatan->pluck('kendaraan.nopol_kend')->filter()->unique()->implode(', ');
                            $layananList = $job->kegiatan->pluck('layanan.nama_layanan')->filter()->unique()->implode(', ');
                        @endphp
                        <tr>
                            <td><strong>{{ $kendaraanList ?: '-' }}</strong></td>
                            <td>{{ $layananList ?: '-' }}</td>
                            <td>{{ $job->kegiatan->count() }}</td>
                            <td>{{ $job->wktu_mul_keg ? $job->wktu_mul_keg->format('H:i') : '-' }}</td>
                            <td>
                                <a href="{{ route('pekerjaan.show', $job->id) }}" class="btn btn-sm btn-success">
                                    <i class="fas fa-check"></i> Kelola / Selesaikan
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- Recent Activity -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-history me-1"></i>
            Aktivitas Terakhir
        </div>
        <div class="card-body">
            @if($recentJobs->count() > 0)
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Kendaraan</th>
                            <th>Layanan</th>
                            <th>Jml Kegiatan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentJobs as $job)
                        @php
                            $kendaraanList = $job->kegiatan->pluck('kendaraan.nopol_kend')->filter()->unique()->implode(', ');
                            $layananList = $job->kegiatan->pluck('layanan.nama_layanan')->filter()->unique()->implode(', ');
                        @endphp
                        <tr>
                            <td>{{ $job->wktu_sel_keg ? $job->wktu_sel_keg->format('d/m/Y') : '-' }}</td>
                            <td><strong>{{ $kendaraanList ?: '-' }}</strong></td>
                            <td>{{ $layananList ?: '-' }}</td>
                            <td>{{ $job->kegiatan->count() }}</td>
                            <td><span class="badge bg-success">Selesai</span></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <p class="text-center text-muted mb-0">Belum ada aktivitas</p>
            @endif
        </div>
        @if($recentJobs->count() > 0)
        <div class="card-footer text-center">
            <a href="{{ route('pekerjaan.index') }}" class="text-decoration-none">
                Lihat Semua Pekerjaan <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Update current date and time
    function updateDateTime() {
        var now = new Date();
        var options = {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        };
        document.getElementById('current-date-time').textContent = now.toLocaleDateString('id-ID', options);
    }

    updateDateTime();
    setInterval(updateDateTime, 1000);
</script>
@endpush