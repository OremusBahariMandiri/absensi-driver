@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Detail Absensi</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('absensi.index') }}">Absensi Driver</a></li>
        <li class="breadcrumb-item active">Detail Absensi</li>
    </ol>

    <div class="row">
        <!-- Absensi Detail Card -->
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-info-circle me-1"></i>
                    Informasi Absensi
                </div>
                <div class="card-body">
                    <table class="table">
                        <tbody>
                            <tr>
                                <th>Driver</th>
                                <td>{{ $absensi->user->nama_kry ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal</th>
                                <td>{{ $absensi->wktu_mul_abs->format('d-m-Y') }}</td>
                            </tr>
                            <tr>
                                <th>Waktu Mulai</th>
                                <td>{{ $absensi->wktu_mul_abs->format('H:i:s') }}</td>
                            </tr>
                            <tr>
                                <th>Waktu Selesai</th>
                                <td>{{ $absensi->wktu_sel_abs ? $absensi->wktu_sel_abs->format('H:i:s') : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Durasi</th>
                                <td>
                                    @if($absensi->wktu_sel_abs)
                                        @php
                                            $startTime = \Carbon\Carbon::parse($absensi->wktu_mul_abs);
                                            $endTime = \Carbon\Carbon::parse($absensi->wktu_sel_abs);
                                            $durationMinutes = $endTime->diffInMinutes($startTime);
                                            $hours = floor($durationMinutes / 60);
                                            $minutes = $durationMinutes % 60;

                                            // Calculate normal hours and overtime
                                            $normalHoursMinutes = min($durationMinutes, 10 * 60); // 10 hours in minutes
                                            $overtimeMinutes = max(0, $durationMinutes - (10 * 60));

                                            $normalHours = floor($normalHoursMinutes / 60);
                                            $normalMinutes = $normalHoursMinutes % 60;

                                            $overtimeHours = floor($overtimeMinutes / 60);
                                            $overtimeMinutes = $overtimeMinutes % 60;
                                        @endphp
                                        <div>{{ $hours }} jam {{ $minutes }} menit</div>
                                        <div class="text-muted small mt-1">
                                            @if($durationMinutes <= 10 * 60)
                                                <span class="text-success">{{ $normalHours }} jam {{ $normalMinutes }} menit jam kerja normal</span>
                                            @else
                                                <span class="text-success">10 jam kerja normal</span> &
                                                <span class="text-danger">{{ $overtimeHours }} jam {{ $overtimeMinutes }} menit lembur</span>
                                            @endif
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>
                                    @if($absensi->wktu_sel_abs)
                                    <span class="badge bg-success">Selesai</span>
                                    @else
                                    <span class="badge bg-warning">Aktif</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Jumlah Pekerjaan</th>
                                <td>{{ $absensi->pekerjaanDriver->count() }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    <a href="{{ route('absensi.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Kembali
                    </a>

                    @if(!$absensi->wktu_sel_abs)
                    <!-- Check if there are no unfinished jobs before allowing clock out -->
                    @php
                    $unfinishedJobs = $absensi->pekerjaanDriver()->whereNull('wktu_sel_keg')->count();
                    $hasJobs = $absensi->pekerjaanDriver()->count() > 0;
                    @endphp

                    @if($hasJobs && $unfinishedJobs == 0)
                    <form action="{{ route('absensi.clockOut', $absensi->id) }}" method="POST" class="d-inline" id="clockOutForm">
                        @csrf
                        <!-- Manual time input for clock out -->
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#manualTimeModal">
                            <i class="fas fa-sign-out-alt me-1"></i> Absen Pulang
                        </button>
                    </form>
                    @endif
                    @endif
                </div>
            </div>
        </div>

        <!-- Pekerjaan List Card -->
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-tasks me-1"></i>
                            Daftar Pekerjaan
                        </div>
                        @if(!$absensi->wktu_sel_abs)
                        <a href="{{ route('pekerjaan.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus me-1"></i> Tambah Pekerjaan
                        </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-primary">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th>Kendaraan</th>
                                    <th>Kegiatan</th>
                                    <th>Waktu Mulai</th>
                                    <th>Waktu Selesai</th>
                                    <th>Durasi</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($absensi->pekerjaanDriver as $index => $pekerjaan)
                                <tr>
                                    <td class="text-center">{{ $index + 1 }}</td>
                                    <td>
                                        {{ $pekerjaan->kendaraan->nopol_kend ?? 'N/A' }}
                                        <small class="d-block text-muted"> {{ $pekerjaan->kendaraan->merk_kend ?? '' }} {{ $pekerjaan->kendaraan->nopol_kend ?? '' }}</small>
                                    </td>
                                    <td>{{ \Illuminate\Support\Str::limit($pekerjaan->ket_kegiatan, 30) }}</td>
                                    <td>{{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('H:i:s') : '-' }}</td>
                                    <td>{{ $pekerjaan->wktu_sel_keg ? $pekerjaan->wktu_sel_keg->format('H:i:s') : '-' }}</td>
                                    <td>
                                        @if($pekerjaan->wktu_sel_keg && $pekerjaan->wktu_mul_keg)
                                            @php
                                                $startTime = \Carbon\Carbon::parse($pekerjaan->wktu_mul_keg);
                                                $endTime = \Carbon\Carbon::parse($pekerjaan->wktu_sel_keg);
                                                $durationMinutes = $endTime->diffInMinutes($startTime);
                                                $hours = floor($durationMinutes / 60);
                                                $minutes = $durationMinutes % 60;

                                                // Calculate normal hours and overtime
                                                $normalHoursMinutes = min($durationMinutes, 10 * 60); // 10 hours in minutes
                                                $overtimeMinutes = max(0, $durationMinutes - (10 * 60));

                                                $normalHours = floor($normalHoursMinutes / 60);
                                                $normalMinutes = $normalHoursMinutes % 60;

                                                $overtimeHours = floor($overtimeMinutes / 60);
                                                $overtimeMinutes = $overtimeMinutes % 60;
                                            @endphp
                                            <div>{{ $hours }}j {{ $minutes }}m</div>
                                            @if($durationMinutes > 10 * 60)
                                                <div class="small">
                                                    <span class="badge bg-info">{{ $overtimeHours }}j {{ $overtimeMinutes }}m lembur</span>
                                                </div>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        @if($pekerjaan->wktu_sel_keg)
                                        <span class="badge bg-success">Selesai</span>
                                        @else
                                        <span class="badge bg-warning">Aktif</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('pekerjaan.show', $pekerjaan->id) }}" class="btn btn-info btn-sm">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if(!$pekerjaan->wktu_sel_keg)
                                        <a href="{{ route('pekerjaan.edit', $pekerjaan->id) }}" class="btn btn-warning btn-sm">
                                            <i class="fas fa-check"></i>
                                        </a>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center">Belum ada data pekerjaan</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vehicle Usage Summary Card -->
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-chart-bar me-1"></i>
                    Ringkasan Penggunaan Kendaraan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-primary">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th>Kendaraan</th>
                                    <th class="text-center">Jarak Tempuh (km)</th>
                                    <th class="text-center">Penggunaan E-Toll</th>
                                    <th class="text-center">Penggunaan Kas</th>
                                    <th class="text-center">Total Durasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                $vehicleSummary = [];
                                foreach($absensi->pekerjaanDriver as $pekerjaan) {
                                    if(!$pekerjaan->wktu_sel_keg) continue;

                                    $vehicleId = $pekerjaan->id_kode_a03;

                                    if(!isset($vehicleSummary[$vehicleId])) {
                                        $vehicleSummary[$vehicleId] = [
                                            'vehicle' => $pekerjaan->kendaraan,
                                            'total_distance' => 0,
                                            'etol_used' => 0,
                                            'cash_used' => 0,
                                            'total_duration' => 0,
                                        ];
                                    }

                                    // Calculate distance
                                    $distance = ($pekerjaan->km_akhir_kend ?? 0) - ($pekerjaan->km_awal_kend ?? 0);

                                    // Calculate etol used
                                    $etolUsed = ($pekerjaan->saldo_awal_etoll ?? 0) - ($pekerjaan->saldo_akhir_etoll ?? 0);

                                    // Calculate cash used
                                    $cashUsed = ($pekerjaan->saldo_kas_awal ?? 0) - ($pekerjaan->saldo_kas_akhir ?? 0);

                                    // Calculate duration in minutes
                                    $startTime = \Carbon\Carbon::parse($pekerjaan->wktu_mul_keg);
                                    $endTime = \Carbon\Carbon::parse($pekerjaan->wktu_sel_keg);
                                    $durationMinutes = $endTime->diffInMinutes($startTime);

                                    // Update summary
                                    $vehicleSummary[$vehicleId]['total_distance'] += max(0, $distance);
                                    $vehicleSummary[$vehicleId]['etol_used'] += max(0, $etolUsed);
                                    $vehicleSummary[$vehicleId]['cash_used'] += max(0, $cashUsed);
                                    $vehicleSummary[$vehicleId]['total_duration'] += $durationMinutes;
                                }
                                @endphp

                                @forelse($vehicleSummary as $index => $summary)
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td>
                                        {{ $summary['vehicle']->nopol_kend ?? 'N/A' }}
                                        <small class="d-block text-muted">{{ $summary['vehicle']->merk_kend ?? '' }} {{ $summary['vehicle']->nopol_kend ?? '' }}</small>
                                    </td>
                                    <td class="text-center">{{ number_format($summary['total_distance'], 1) }} km</td>
                                    <td class="text-center">Rp {{ number_format($summary['etol_used'], 0, ',', '.') }}</td>
                                    <td class="text-center">Rp {{ number_format($summary['cash_used'], 0, ',', '.') }}</td>
                                    <td class="text-center">
                                        @php
                                            $hours = floor($summary['total_duration'] / 60);
                                            $minutes = $summary['total_duration'] % 60;

                                            // Calculate normal hours and overtime
                                            $normalHoursMinutes = min($summary['total_duration'], 10 * 60); // 10 hours in minutes
                                            $overtimeMinutes = max(0, $summary['total_duration'] - (10 * 60));

                                            $normalHours = floor($normalHoursMinutes / 60);
                                            $normalMinutes = $normalHoursMinutes % 60;

                                            $overtimeHours = floor($overtimeMinutes / 60);
                                            $overtimeMinutes = $overtimeMinutes % 60;
                                        @endphp
                                        <div>{{ $hours }} jam {{ $minutes }} menit</div>
                                        @if($overtimeMinutes > 0 || $overtimeHours > 0)
                                            <div class="small mt-1">
                                                <span class="badge bg-danger">{{ $overtimeHours }}j {{ $overtimeMinutes }}m lembur</span>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center">Belum ada data penggunaan kendaraan</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Manual Time Modal for Clock Out -->
<div class="modal fade" id="manualTimeModal" tabindex="-1" aria-labelledby="manualTimeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="manualTimeModalLabel">Input Waktu Absen Pulang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('absensi.clockOut', $absensi->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Masukkan tanggal dan waktu secara manual untuk mencatat waktu absen pulang.
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="manual_date" class="form-label">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="manual_date" name="manual_date" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label for="manual_time" class="form-label">Jam <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="manual_time" name="manual_time" value="{{ date('H:i') }}" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-sign-out-alt me-1"></i> Konfirmasi Absen Pulang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Set current date and time in the manual inputs
        var now = new Date();
        var year = now.getFullYear();
        var month = String(now.getMonth() + 1).padStart(2, '0');
        var day = String(now.getDate()).padStart(2, '0');
        var hours = String(now.getHours()).padStart(2, '0');
        var minutes = String(now.getMinutes()).padStart(2, '0');

        // Set default values for date and time inputs
        var dateString = year + '-' + month + '-' + day;
        var timeString = hours + ':' + minutes;

        $('#manual_date').val(dateString);
        $('#manual_time').val(timeString);
    });
</script>
@endpush