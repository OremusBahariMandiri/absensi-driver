@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Detail Pekerjaan</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('pekerjaan.index') }}">Pekerjaan Driver</a></li>
        <li class="breadcrumb-item active">Detail Pekerjaan</li>
    </ol>

    <div class="row">
        <div class="col-md-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-info-circle me-1"></i>
                            Informasi Pekerjaan
                        </div>
                        <div>
                            @if(!$pekerjaan->wktu_sel_keg && $pekerjaan->absensiDriver->id_kode_a01 === auth()->user()->id_kode)
                            <a href="{{ route('pekerjaan.edit', $pekerjaan->id) }}" class="btn btn-warning btn-sm">
                                <i class="fas fa-check me-1"></i> Selesaikan
                            </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table">
                                <tbody>
                                    {{-- <tr>
                                        <th style="width: 40%">ID Pekerjaan</th>
                                        <td>{{ $pekerjaan->id_kode }}</td>
                                    </tr> --}}
                                    <tr>
                                        <th>Driver</th>
                                        <td>{{ $pekerjaan->absensiDriver->user->nama_kry ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Kendaraan</th>
                                        <td>{{ $pekerjaan->kendaraan->nopol_kend ?? 'N/A' }} ({{ $pekerjaan->kendaraan->jenis_kend ?? '' }} {{ $pekerjaan->kendaraan->merk_kend ?? '' }})</td>
                                    </tr>
                                    <tr>
                                        <th>Layanan</th>
                                        <td>{{ $pekerjaan->layanan->nama_layanan ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Keterangan</th>
                                        <td>{{ $pekerjaan->ket_kegiatan }}</td>
                                    </tr>
                                    <tr>
                                        <th>Status</th>
                                        <td>
                                            @if($pekerjaan->wktu_sel_keg)
                                            <span class="badge bg-success">Selesai</span>
                                            @else
                                            <span class="badge bg-warning">Aktif</span>
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table">
                                <tbody>
                                    <tr>
                                        <th style="width: 40%">Lokasi Mulai</th>
                                        <td>{{ $pekerjaan->lok_mul_keg }}</td>
                                    </tr>
                                    <tr>
                                        <th>Lokasi Selesai</th>
                                        <td>{{ $pekerjaan->lok_sel_keg ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Waktu Mulai</th>
                                        <td>{{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('d-m-Y H:i:s') : 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Waktu Selesai</th>
                                        <td>{{ $pekerjaan->wktu_sel_keg ? $pekerjaan->wktu_sel_keg->format('d-m-Y H:i:s') : '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Durasi</th>
                                        <td>
                                            @if($pekerjaan->wktu_mul_keg && $pekerjaan->wktu_sel_keg)
                                                @php
                                                    $duration = $pekerjaan->wktu_mul_keg->diffInSeconds($pekerjaan->wktu_sel_keg);
                                                    $hours = floor($duration / 3600);
                                                    $minutes = floor(($duration % 3600) / 60);
                                                @endphp
                                                {{ $hours }} jam {{ $minutes }} menit
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                    {{-- <tr>
                                        <th>Dibuat Pada</th>
                                        <td>{{ $pekerjaan->created_at->format('d-m-Y H:i:s') }}</td>
                                    </tr> --}}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs for Details -->
        <div class="col-md-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs" id="detailTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="vehicle-tab" data-bs-toggle="tab" data-bs-target="#vehicle" type="button" role="tab" aria-controls="vehicle" aria-selected="true">
                                <i class="fas fa-car me-1"></i> Kondisi Kendaraan
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="notes-tab" data-bs-toggle="tab" data-bs-target="#notes" type="button" role="tab" aria-controls="notes" aria-selected="false">
                                <i class="fas fa-clipboard me-1"></i> Catatan
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="photos-tab" data-bs-toggle="tab" data-bs-target="#photos" type="button" role="tab" aria-controls="photos" aria-selected="false">
                                <i class="fas fa-images me-1"></i> Dokumentasi
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="detailTabContent">
                        <!-- Vehicle Condition Tab -->
                        <div class="tab-pane fade show active" id="vehicle" role="tabpanel" aria-labelledby="vehicle-tab">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5 class="mb-3">Kondisi Awal</h5>
                                    <table class="table table-bordered">
                                        <tbody>
                                            <tr>
                                                <th style="width: 40%">Kilometer</th>
                                                <td>{{ number_format($pekerjaan->km_awal_kend, 1) }} km</td>
                                            </tr>
                                            <tr>
                                                <th>BBM</th>
                                                <td>{{ $pekerjaan->bbm_awal }}</td>
                                            </tr>
                                            <tr>
                                                <th>Saldo E-Toll</th>
                                                <td>Rp {{ number_format($pekerjaan->saldo_awal_etoll, 0, ',', '.') }}</td>
                                            </tr>
                                            <tr>
                                                <th>Saldo Kas</th>
                                                <td>Rp {{ number_format($pekerjaan->saldo_kas_awal, 0, ',', '.') }}</td>
                                            </tr>
                                            <tr>
                                                <th>Kebersihan</th>
                                                <td>{{ $pekerjaan->kebersihan_awal_kend }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h5 class="mb-3">Kondisi Akhir</h5>
                                    <table class="table table-bordered">
                                        <tbody>
                                            <tr>
                                                <th style="width: 40%">Kilometer</th>
                                                <td>{{ $pekerjaan->km_akhir_kend ? number_format($pekerjaan->km_akhir_kend, 1) . ' km' : '-' }}</td>
                                            </tr>
                                            <tr>
                                                <th>BBM</th>
                                                <td>{{ $pekerjaan->bbm_akhir ? $pekerjaan->bbm_akhir  : '-' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Saldo E-Toll</th>
                                                <td>{{ $pekerjaan->saldo_akhir_etoll ? 'Rp ' . number_format($pekerjaan->saldo_akhir_etoll, 0, ',', '.') : '-' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Saldo Kas</th>
                                                <td>{{ $pekerjaan->saldo_kas_akhir ? 'Rp ' . number_format($pekerjaan->saldo_kas_akhir, 0, ',', '.') : '-' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Kebersihan</th>
                                                <td>{{ $pekerjaan->kebersihan_akhir_kend ?? '-' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            @if($pekerjaan->wktu_sel_keg)
                            <div class="row mt-4">
                                <div class="col-md-12">
                                    <h5 class="mb-3">Penggunaan</h5>
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr class="table-primary">
                                                <th>Jarak Tempuh</th>
                                                {{-- <th>Penggunaan BBM</th> --}}
                                                <th>Penggunaan E-Toll</th>
                                                <th>Penggunaan Kas</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>
                                                    @if($pekerjaan->km_akhir_kend && $pekerjaan->km_awal_kend)
                                                    {{ number_format($pekerjaan->km_akhir_kend - $pekerjaan->km_awal_kend, 1) }} km
                                                    @else
                                                    -
                                                    @endif
                                                </td>
                                                {{-- <td>
                                                    @if($pekerjaan->bbm_akhir && $pekerjaan->bbm_awal)
                                                    {{ $pekerjaan->bbm_awal - $pekerjaan->bbm_akhir }}%
                                                    @else
                                                    -
                                                    @endif
                                                </td> --}}
                                                <td>
                                                    @if($pekerjaan->saldo_akhir_etoll && $pekerjaan->saldo_awal_etoll)
                                                    Rp {{ number_format($pekerjaan->saldo_awal_etoll - $pekerjaan->saldo_akhir_etoll, 0, ',', '.') }}
                                                    @else
                                                    -
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($pekerjaan->saldo_kas_akhir && $pekerjaan->saldo_kas_awal)
                                                    Rp {{ number_format($pekerjaan->saldo_kas_awal - $pekerjaan->saldo_kas_akhir, 0, ',', '.') }}
                                                    @else
                                                    -
                                                    @endif
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            @endif
                        </div>

                        <!-- Notes Tab -->
                        <div class="tab-pane fade" id="notes" role="tabpanel" aria-labelledby="notes-tab">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header bg-light">
                                            <i class="fas fa-clipboard me-1"></i> Catatan Awal
                                        </div>
                                        <div class="card-body">
                                            @if($pekerjaan->catatan_awal_keg)
                                            <p class="mb-0">{{ $pekerjaan->catatan_awal_keg }}</p>
                                            @else
                                            <p class="text-muted mb-0">Tidak ada catatan awal.</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header bg-light">
                                            <i class="fas fa-clipboard-check me-1"></i> Catatan Akhir
                                        </div>
                                        <div class="card-body">
                                            @if($pekerjaan->catatan_akhir_keg)
                                            <p class="mb-0">{{ $pekerjaan->catatan_akhir_keg }}</p>
                                            @else
                                            <p class="text-muted mb-0">Tidak ada catatan akhir.</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Photos Tab -->
                        <div class="tab-pane fade" id="photos" role="tabpanel" aria-labelledby="photos-tab">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5 class="mb-3">Dokumentasi Awal</h5>
                                    <div class="row">
                                        @if($pekerjaan->foto_abs_msk_1)
                                        <div class="col-md-6 mb-3">
                                            <div class="card">
                                                <div class="card-header">Foto Depan</div>
                                                <div class="card-body p-0">
                                                    <img src="{{ asset('storage/' . $pekerjaan->foto_abs_msk_1) }}" alt="Foto Depan" class="img-fluid">
                                                </div>
                                            </div>
                                        </div>
                                        @endif

                                        @if($pekerjaan->foto_abs_msk_2)
                                        <div class="col-md-6 mb-3">
                                            <div class="card">
                                                <div class="card-header">Foto Belakang</div>
                                                <div class="card-body p-0">
                                                    <img src="{{ asset('storage/' . $pekerjaan->foto_abs_msk_2) }}" alt="Foto Belakang" class="img-fluid">
                                                </div>
                                            </div>
                                        </div>
                                        @endif

                                        @if($pekerjaan->foto_abs_msk_3)
                                        <div class="col-md-6 mb-3">
                                            <div class="card">
                                                <div class="card-header">Foto Kilometer</div>
                                                <div class="card-body p-0">
                                                    <img src="{{ asset('storage/' . $pekerjaan->foto_abs_msk_3) }}" alt="Foto Kilometer" class="img-fluid">
                                                </div>
                                            </div>
                                        </div>
                                        @endif

                                        @if(!$pekerjaan->foto_abs_msk_1 && !$pekerjaan->foto_abs_msk_2 && !$pekerjaan->foto_abs_msk_3)
                                        <div class="col-12">
                                            <div class="alert alert-info mb-0">
                                                <i class="fas fa-info-circle me-1"></i> Tidak ada dokumentasi awal.
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h5 class="mb-3">Dokumentasi Akhir</h5>
                                    <div class="row">
                                        @if($pekerjaan->foto_abs_plg_1)
                                        <div class="col-md-6 mb-3">
                                            <div class="card">
                                                <div class="card-header">Foto Depan</div>
                                                <div class="card-body p-0">
                                                    <img src="{{ asset('storage/' . $pekerjaan->foto_abs_plg_1) }}" alt="Foto Depan" class="img-fluid">
                                                </div>
                                            </div>
                                        </div>
                                        @endif

                                        @if($pekerjaan->foto_abs_plg_2)
                                        <div class="col-md-6 mb-3">
                                            <div class="card">
                                                <div class="card-header">Foto Belakang</div>
                                                <div class="card-body p-0">
                                                    <img src="{{ asset('storage/' . $pekerjaan->foto_abs_plg_2) }}" alt="Foto Belakang" class="img-fluid">
                                                </div>
                                            </div>
                                        </div>
                                        @endif

                                        @if($pekerjaan->foto_abs_plg_3)
                                        <div class="col-md-6 mb-3">
                                            <div class="card">
                                                <div class="card-header">Foto Kilometer</div>
                                                <div class="card-body p-0">
                                                    <img src="{{ asset('storage/' . $pekerjaan->foto_abs_plg_3) }}" alt="Foto Kilometer" class="img-fluid">
                                                </div>
                                            </div>
                                        </div>
                                        @endif

                                        @if(!$pekerjaan->foto_abs_plg_1 && !$pekerjaan->foto_abs_plg_2 && !$pekerjaan->foto_abs_plg_3)
                                        <div class="col-12">
                                            <div class="alert alert-info mb-0">
                                                <i class="fas fa-info-circle me-1"></i> Tidak ada dokumentasi akhir.
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('pekerjaan.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Initialize tab functionality
        var triggerTabList = [].slice.call(document.querySelectorAll('#detailTab button'))
        triggerTabList.forEach(function (triggerEl) {
            var tabTrigger = new bootstrap.Tab(triggerEl)
            triggerEl.addEventListener('click', function (event) {
                event.preventDefault()
                tabTrigger.show()
            })
        })
    });
</script>
@endpush