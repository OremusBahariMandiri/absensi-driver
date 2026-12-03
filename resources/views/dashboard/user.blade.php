@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="fas fa-tachometer-alt me-2"></i>Dashboard Administrator</h4>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-users fa-3x mb-3"></i>
                            <h5 class="card-title">Total Driver</h5>
                            <p class="card-text display-5">{{ $totalDrivers }}</p>
                            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('pengguna'))
                            <a href="{{ route('users.index') }}" class="btn btn-light btn-sm mt-2">Detail</a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card bg-success text-white h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-car fa-3x mb-3"></i>
                            <h5 class="card-title">Total Kendaraan</h5>
                            <p class="card-text display-5">{{ $totalVehicles }}</p>
                            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('kendaraan'))
                            <a href="{{ route('kendaraan.index') }}" class="btn btn-light btn-sm mt-2">Detail</a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card bg-info text-white h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-hand-holding fa-3x mb-3"></i>
                            <h5 class="card-title">Total Layanan</h5>
                            <p class="card-text display-5">{{ $totalServices }}</p>
                            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('layanan'))
                            <a href="{{ route('layanan.index') }}" class="btn btn-light btn-sm mt-2">Detail</a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card bg-warning text-dark h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-calendar-check fa-3x mb-3"></i>
                            <h5 class="card-title">Kehadiran Hari Ini</h5>
                            <p class="card-text display-5">{{ $attendanceStats['hadir'] }}</p>
                            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('absensi-driver'))
                            <a href="{{ route('absensi.index') }}" class="btn btn-light btn-sm mt-2">Detail</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="card h-100">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Absensi Terbaru</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Driver</th>
                                            <th>Masuk</th>
                                            <th>Pulang</th>
                                            <th>Status Laporan</th>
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
                                            <td>
                                                <span class="badge bg-{{ $statusColor }}">
                                                    {{ ucfirst($attendance->status_laporan) }}
                                                </span>
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="5" class="text-center">Tidak ada data absensi terbaru.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('absensi-driver'))
                            <div class="text-end mt-3">
                                <a href="{{ route('absensi.index') }}" class="btn btn-primary">Lihat Semua Absensi</a>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Statistik Hari Ini</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="attendanceChart" width="100%" height="260"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Menu Cepat</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('pengguna', 'tambah'))
                                <div class="col-md-3 mb-3">
                                    <a href="{{ route('users.create') }}" class="btn btn-outline-primary btn-lg w-100 h-100 d-flex flex-column justify-content-center align-items-center py-4">
                                        <i class="fas fa-user-plus fa-2x mb-2"></i>
                                        <span>Tambah Pengguna</span>
                                    </a>
                                </div>
                                @endif

                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('kendaraan', 'tambah'))
                                <div class="col-md-3 mb-3">
                                    <a href="{{ route('kendaraan.create') }}" class="btn btn-outline-success btn-lg w-100 h-100 d-flex flex-column justify-content-center align-items-center py-4">
                                        <i class="fas fa-car-side fa-2x mb-2"></i>
                                        <span>Tambah Kendaraan</span>
                                    </a>
                                </div>
                                @endif

                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('layanan', 'tambah'))
                                <div class="col-md-3 mb-3">
                                    <a href="{{ route('layanan.create') }}" class="btn btn-outline-info btn-lg w-100 h-100 d-flex flex-column justify-content-center align-items-center py-4">
                                        <i class="fas fa-plus-circle fa-2x mb-2"></i>
                                        <span>Tambah Layanan</span>
                                    </a>
                                </div>
                                @endif

                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('absensi-driver', 'monitoring'))
                                <div class="col-md-3 mb-3">
                                    <a href="{{ route('absensi.index') }}" class="btn btn-outline-warning btn-lg w-100 h-100 d-flex flex-column justify-content-center align-items-center py-4">
                                        <i class="fas fa-chart-pie fa-2x mb-2"></i>
                                        <span>Monitoring Absensi</span>
                                    </a>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Attendance pie chart
        const attendanceData = {
            labels: [
                'Berjalan',
                'Lengkap',
                'Menunggu Laporan',
                'Terlambat'
            ],
            datasets: [{
                data: [
                    {{ $attendanceStats['berjalan'] }},
                    {{ $attendanceStats['lengkap'] }},
                    {{ $attendanceStats['menunggu'] }},
                    {{ $attendanceStats['terlambat'] }}
                ],
                backgroundColor: [
                    '#6c757d',  // secondary
                    '#28a745',  // success
                    '#ffc107',  // warning
                    '#dc3545'   // danger
                ],
                hoverOffset: 4
            }]
        };

        const chartConfig = {
            type: 'doughnut',
            data: attendanceData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                    title: {
                        display: true,
                        text: 'Kehadiran Driver Hari Ini'
                    }
                }
            }
        };

        const ctx = document.getElementById('attendanceChart').getContext('2d');
        new Chart(ctx, chartConfig);
    });
</script>
@endpush