@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Tambah Pekerjaan Baru</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('pekerjaan.index') }}">Pekerjaan Driver</a></li>
        <li class="breadcrumb-item active">Tambah Pekerjaan</li>
    </ol>

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-plus-circle me-1"></i>
            Formulir Pekerjaan Baru
        </div>
        <div class="card-body">
            <form action="{{ route('pekerjaan.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <input type="hidden" name="id_kode" value="{{ $newId }}">

                <!-- Manual Time Input Section -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="card mb-3">
                            <div class="card-header bg-warning text-dark">
                                <i class="fas fa-clock me-1"></i> Waktu Mulai Pekerjaan
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="manual_date" class="form-label">Tanggal <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="manual_date" name="manual_date" value="{{ date('Y-m-d') }}" required readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="manual_time" class="form-label">Jam <span class="text-danger">*</span></label>
                                        <input type="time" class="form-control" id="manual_time" name="manual_time" value="{{ date('H:i') }}" required>
                                    </div>
                                </div>
                                <div class="alert alert-info mb-0">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-info-circle me-3 fa-2x"></i>
                                        <div>
                                            <p class="mb-0">Masukkan tanggal dan waktu secara manual untuk mencatat waktu mulai pekerjaan.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="id_kode_a03" class="form-label">Kendaraan <span class="text-danger">*</span></label>
                            <select class="form-select @error('id_kode_a03') is-invalid @enderror" id="id_kode_a03" name="id_kode_a03" required>
                                <option value="" selected disabled>-- PILIH KENDARAAN --</option>
                                @foreach($kendaraans as $kendaraan)
                                <option value="{{ $kendaraan->id_kode }}" data-nopol="{{ $kendaraan->nopol_kend }}">{{ $kendaraan->nopol_kend }} -  {{ $kendaraan->merk_kend }}</option>
                                @endforeach
                            </select>
                            @error('id_kode_a03')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="id_kode_a04" class="form-label">Layanan <span class="text-danger">*</span></label>
                            <select class="form-select @error('id_kode_a04') is-invalid @enderror" id="id_kode_a04" name="id_kode_a04" required>
                                <option value="" selected disabled>-- PILIH LAYANAN --</option>
                                @foreach($layanans as $layanan)
                                <option value="{{ $layanan->id_kode }}">{{ $layanan->nama_layanan }}</option>
                                @endforeach
                            </select>
                            @error('id_kode_a04')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="ket_kegiatan" class="form-label">Keterangan Kegiatan <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('ket_kegiatan') is-invalid @enderror" id="ket_kegiatan" name="ket_kegiatan" rows="3" required>{{ old('ket_kegiatan') }}</textarea>
                            @error('ket_kegiatan')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="lok_mul_keg" class="form-label">Lokasi Mulai Kegiatan <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('lok_mul_keg') is-invalid @enderror" id="lok_mul_keg" name="lok_mul_keg" rows="3" required>{{ old('lok_mul_keg') }}</textarea>
                            @error('lok_mul_keg')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="catatan_awal_keg" class="form-label">Catatan Awal Kegiatan</label>
                            <textarea class="form-control @error('catatan_awal_keg') is-invalid @enderror" id="catatan_awal_keg" name="catatan_awal_keg" rows="3">{{ old('catatan_awal_keg') }}</textarea>
                            @error('catatan_awal_keg')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card mb-3">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-car me-1"></i> Data Kondisi Kendaraan
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="km_awal_kend" class="form-label">Kilometer Awal <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="number" class="form-control @error('km_awal_kend') is-invalid @enderror" id="km_awal_kend" name="km_awal_kend" value="{{ old('km_awal_kend') }}" step="0.1" required>
                                                <span class="input-group-text">km</span>
                                            </div>
                                            @error('km_awal_kend')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="bbm_awal" class="form-label">BBM Awal <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="text" class="form-control @error('bbm_awal') is-invalid @enderror" id="bbm_awal" name="bbm_awal" value="{{ old('bbm_awal') }}" required>
                                                {{-- <span class="input-group-text">%</span> --}}
                                            </div>
                                            @error('bbm_awal')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="saldo_awal_etoll" class="form-label">Saldo Awal E-Toll <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text">Rp</span>
                                                <input type="number" class="form-control @error('saldo_awal_etoll') is-invalid @enderror" id="saldo_awal_etoll" name="saldo_awal_etoll" value="{{ old('saldo_awal_etoll') }}" required>
                                            </div>
                                            @error('saldo_awal_etoll')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="saldo_kas_awal" class="form-label">Saldo Kas Awal <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text">Rp</span>
                                                <input type="number" class="form-control @error('saldo_kas_awal') is-invalid @enderror" id="saldo_kas_awal" name="saldo_kas_awal" value="{{ old('saldo_kas_awal') }}" required>
                                            </div>
                                            @error('saldo_kas_awal')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="kebersihan_awal_kend" class="form-label">Kebersihan Awal Kendaraan <span class="text-danger">*</span></label>
                                    <select class="form-select @error('kebersihan_awal_kend') is-invalid @enderror" id="kebersihan_awal_kend" name="kebersihan_awal_kend" required>
                                        <option value="" selected disabled>-- Pilih Kebersihan --</option>
                                        <option value="SANGAT BERSIH">SANGAT BERSIH</option>
                                        <option value="BERSIH">BERSIH</option>
                                        <option value="NORMAL">NORMAL</option>
                                        <option value="KOTOR">KOTOR</option>
                                        <option value="SANGAT KOTOR">SANGAT KOTOR</option>
                                    </select>
                                    @error('kebersihan_awal_kend')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="card mb-3">
                            <div class="card-header bg-info text-white">
                                <i class="fas fa-camera me-1"></i> Foto Dokumentasi
                            </div>
                            <div class="card-body">
                                <div class="form-group mb-3">
                                    <label for="foto_abs_msk_1" class="form-label">Foto Kendaraan<span class="text-danger">*</span></label>
                                    <input type="file" class="form-control @error('foto_abs_msk_1') is-invalid @enderror" id="foto_abs_msk_1" name="foto_abs_msk_1" accept="image/*" capture="camera">
                                    @error('foto_abs_msk_1')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-3">
                                    <label for="foto_abs_msk_2" class="form-label">Foto Saldo E-Tol</label>
                                    <input type="file" class="form-control @error('foto_abs_msk_2') is-invalid @enderror" id="foto_abs_msk_2" name="foto_abs_msk_2" accept="image/*" capture="camera">
                                    @error('foto_abs_msk_2')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-3">
                                    <label for="foto_abs_msk_3" class="form-label">Foto Odometer</label>
                                    <input type="file" class="form-control @error('foto_abs_msk_3') is-invalid @enderror" id="foto_abs_msk_3" name="foto_abs_msk_3" accept="image/*" capture="camera">
                                    @error('foto_abs_msk_3')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('pekerjaan.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save me-1"></i> Simpan Pekerjaan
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

        // Check for shared vehicle data
        $('#id_kode_a03').change(function() {
            var vehicleId = $(this).val();

            // Implement sync functionality for shared vehicle data here
            @if($lastPekerjaan)
            if(vehicleId == '{{ $lastPekerjaan->id_kode_a03 }}') {
                if(confirm('Kendaraan ini sebelumnya digunakan. Ingin menggunakan data terakhir kendaraan ini?')) {
                    // Fill in data from the last job
                    $('#km_awal_kend').val('{{ $lastPekerjaan->km_akhir_kend }}');
                    $('#bbm_awal').val('{{ $lastPekerjaan->bbm_akhir }}');
                    $('#saldo_awal_etoll').val('{{ $lastPekerjaan->saldo_akhir_etoll }}');
                    $('#saldo_kas_awal').val('{{ $lastPekerjaan->saldo_kas_akhir }}');
                    $('#kebersihan_awal_kend').val('{{ $lastPekerjaan->kebersihan_akhir_kend }}');
                }
            }
            @endif
        });
    });
</script>
@endpush