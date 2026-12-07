@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Laporan Absensi Driver</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('absensi.index') }}">Absensi Driver</a></li>
        <li class="breadcrumb-item active">Laporan</li>
    </ol>

    <!-- Filter Form Card -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-filter me-1"></i>
            Filter Laporan
        </div>
        <div class="card-body">
            <form action="{{ route('absensi.report') }}" method="GET" class="row g-3">
                <div class="col-md-5">
                    <label for="start_date" class="form-label">Tanggal Mulai</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="{{ $startDate }}">
                </div>
                <div class="col-md-5">
                    <label for="end_date" class="form-label">Tanggal Selesai</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="{{ $endDate }}">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-1"></i> Cari
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Vehicle Usage Summary Card -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-car me-1"></i>
            Ringkasan Penggunaan Kendaraan
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center">No</th>
                            <th>Kendaraan</th>
                            <th>Jenis</th>
                            <th>Layanan</th>
                            <th class="text-center">Jarak Tempuh (km)</th>
                            <th class="text-center">Jumlah Pekerjaan</th>
                            <th class="text-center">Penggunaan E-Toll</th>
                            <th class="text-center">Penggunaan Kas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vehicleSummary as $vehicleId => $summary)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>
                                {{ $summary['vehicle']->nopol_kend ?? 'N/A' }}
                                <small class="d-block text-muted">{{ $summary['vehicle']->merk_kend ?? '' }}</small>
                            </td>
                            <td>{{ $summary['vehicle']->jenis_kend ?? '-' }}</td>
                            <td>{{ $summary['layanan'] ?: '-' }}</td>
                            <td class="text-center">{{ number_format($summary['total_distance'], 1) }} km</td>
                            <td class="text-center">{{ $summary['total_jobs'] }}</td>
                            <td class="text-center">Rp {{ number_format($summary['etol_used'], 0, ',', '.') }}</td>
                            <td class="text-center">Rp {{ number_format($summary['cash_used'], 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center">Tidak ada data untuk periode yang dipilih</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Attendance List Card -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-list me-1"></i>
            Daftar Absensi
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="dataTable" class="table table-bordered table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center">No</th>
                            <th>Driver</th>
                            <th>Tanggal</th>
                            <th>Waktu Mulai</th>
                            <th>Waktu Selesai</th>
                            <th>Durasi</th>
                            <th>Layanan</th>
                            <th>Jumlah Pekerjaan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($absensiList as $index => $absensi)
                        @php
                            $layananAbsensi = $absensi->pekerjaanDriver
                                ->flatMap(fn($p) => $p->kegiatan)
                                ->pluck('layanan.nama_layanan')
                                ->filter()
                                ->unique()
                                ->implode(', ');
                        @endphp
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $absensi->user->nama_kry ?? 'N/A' }}</td>
                            <td>{{ $absensi->wktu_mul_abs->format('d-m-Y') }}</td>
                            <td>{{ $absensi->wktu_mul_abs->format('H:i:s') }}</td>
                            <td>{{ $absensi->wktu_sel_abs ? $absensi->wktu_sel_abs->format('H:i:s') : '-' }}</td>
                            <td>
                                @if($absensi->wktu_sel_abs)
                                    @php
                                        $duration = $absensi->wktu_mul_abs->diffInSeconds($absensi->wktu_sel_abs);
                                        $hours = floor($duration / 3600);
                                        $minutes = floor(($duration % 3600) / 60);
                                    @endphp
                                    {{ $hours }} jam {{ $minutes }} menit
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $layananAbsensi ?: '-' }}</td>
                            <td class="text-center">{{ $absensi->pekerjaanDriver->count() }}</td>
                            <td class="text-center">
                                <a href="{{ route('absensi.show', $absensi->id) }}" class="btn btn-info btn-sm" title="Lihat Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @php $reportLaporan = $absensi->pekerjaanDriver->first(); @endphp
                                @if($reportLaporan)
                                    <a href="{{ route('pekerjaan.show', $reportLaporan->id) }}" class="btn btn-success btn-sm" title="Kelola Laporan">
                                        <i class="fas fa-clipboard-list"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center">Tidak ada data untuk periode yang dipilih</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <a href="{{ route('absensi.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('#dataTable').DataTable({
            responsive: true,
            language: {
                url: "{{ asset('js/dataTables.indonesian.json') }}"
            },
            dom: 'Bfrtip',
            buttons: [
                {
                    extend: 'excel',
                    text: '<i class="fas fa-file-excel me-1"></i> Excel',
                    title: 'Laporan Absensi Driver ' + $('#start_date').val() + ' s/d ' + $('#end_date').val(),
                    className: 'btn btn-success'
                },
                {
                    extend: 'pdf',
                    text: '<i class="fas fa-file-pdf me-1"></i> PDF',
                    title: 'Laporan Absensi Driver ' + $('#start_date').val() + ' s/d ' + $('#end_date').val(),
                    className: 'btn btn-danger'
                },
                {
                    extend: 'print',
                    text: '<i class="fas fa-print me-1"></i> Print',
                    title: 'Laporan Absensi Driver ' + $('#start_date').val() + ' s/d ' + $('#end_date').val(),
                    className: 'btn btn-primary'
                }
            ]
        });
    });
</script>
@endpush