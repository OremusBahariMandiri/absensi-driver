@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Rekapitulasi Absensi dan Perjalanan</h5>
                    <a href="{{ route('driver.absensi.index') }}" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>

                <div class="card-body">
                    <!-- Detail Absensi -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Detail Absensi</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Driver:</strong> {{ $absensi->user->nama_kry }}</p>
                                    <p><strong>NRK:</strong> {{ $absensi->user->nrk_kry }}</p>
                                    <p><strong>Tanggal:</strong> {{ $absensi->wktu_mul_abs->format('d/m/Y') }}</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Waktu Masuk:</strong> {{ $absensi->wktu_mul_abs->format('H:i') }}</p>
                                    <p><strong>Waktu Pulang:</strong> {{ $absensi->wktu_sel_abs ? $absensi->wktu_sel_abs->format('H:i') : '-' }}</p>
                                    <p><strong>Durasi Kerja:</strong>
                                        @if($absensi->wktu_sel_abs)
                                            {{ $absensi->wktu_mul_abs->diff($absensi->wktu_sel_abs)->format('%H jam %i menit') }}
                                        @else
                                            -
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ringkasan Pekerjaan -->
                    <div class="card mb-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0">Ringkasan Pekerjaan</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="thead-light">
                                        <tr>
                                            <th width="5%">#</th>
                                            <th width="15%">Waktu</th>
                                            <th width="20%">Kendaraan</th>
                                            <th width="20%">Layanan</th>
                                            <th width="25%">Kegiatan</th>
                                            <th width="15%">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($absensi->pekerjaanDriver as $index => $job)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>
                                                    {{ $job->wktu_mul_keg ? $job->wktu_mul_keg->format('H:i') : '-' }}
                                                    @if($job->wktu_sel_keg)
                                                        - {{ $job->wktu_sel_keg->format('H:i') }}
                                                    @endif
                                                </td>
                                                <td>{{ $job->kendaraan ? $job->kendaraan->nama_kend : '-' }}</td>
                                                <td>{{ $job->layanan ? $job->layanan->nama_lay : '-' }}</td>
                                                <td style="white-space: pre-line;">{{ $job->ket_kegiatan }}</td>
                                                <td>
                                                    @if($job->wktu_sel_keg)
                                                        <span class="badge badge-success">Selesai</span>
                                                    @else
                                                        <span class="badge badge-warning">Aktif</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center">Belum ada pekerjaan yang tercatat.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Rekap Per Kendaraan -->
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">Rekapitulasi Per Kendaraan</h5>
                        </div>
                        <div class="card-body">
                            @if(count($vehicleSummary) > 0)
                                <div class="accordion" id="vehicleSummaryAccordion">
                                    @foreach($vehicleSummary as $vehicleId => $summary)
                                        <div class="card">
                                            <div class="card-header" id="heading{{ $vehicleId }}">
                                                <h2 class="mb-0">
                                                    <button class="btn btn-link btn-block text-left" type="button" data-toggle="collapse" data-target="#collapse{{ $vehicleId }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="collapse{{ $vehicleId }}">
                                                        <strong>{{ $summary['kendaraan']->nama_kend }}</strong> - {{ $summary['kendaraan']->no_pol_kend }}
                                                    </button>
                                                </h2>
                                            </div>

                                            <div id="collapse{{ $vehicleId }}" class="collapse {{ $loop->first ? 'show' : '' }}" aria-labelledby="heading{{ $vehicleId }}" data-parent="#vehicleSummaryAccordion">
                                                <div class="card-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6 class="font-weight-bold">Pemakaian</h6>
                                                            <table class="table table-sm">
                                                                <tr>
                                                                    <td width="40%">Total Kilometer</td>
                                                                    <td width="60%">{{ number_format($summary['total_km'], 1) }} km</td>
                                                                </tr>
                                                                <tr>
                                                                    <td>Penggunaan BBM</td>
                                                                    <td>{{ number_format($summary['bbm_used'], 1) }} liter</td>
                                                                </tr>
                                                                <tr>
                                                                    <td>Penggunaan E-Toll</td>
                                                                    <td>Rp {{ number_format($summary['etoll_used'], 0, ',', '.') }}</td>
                                                                </tr>
                                                                <tr>
                                                                    <td>Penggunaan Kas</td>
                                                                    <td>Rp {{ number_format($summary['kas_used'], 0, ',', '.') }}</td>
                                                                </tr>
                                                            </table>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6 class="font-weight-bold">Detail Pekerjaan</h6>
                                                            <table class="table table-sm">
                                                                <thead>
                                                                    <tr>
                                                                        <th>Layanan</th>
                                                                        <th>Kegiatan</th>
                                                                        <th>Jarak</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($summary['jobs'] as $job)
                                                                        @if(!empty($job->wktu_sel_keg))
                                                                            <tr>
                                                                                <td>{{ $job->layanan ? $job->layanan->nama_lay : '-' }}</td>
                                                                                <td style="white-space: pre-line;">{{ Str::limit($job->ket_kegiatan, 20) }}</td>
                                                                                <td>{{ number_format(($job->km_akhir_kend ?? 0) - ($job->km_awal_kend ?? 0), 1) }} km</td>
                                                                            </tr>
                                                                        @endif
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="alert alert-info">
                                    Tidak ada data penggunaan kendaraan.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection