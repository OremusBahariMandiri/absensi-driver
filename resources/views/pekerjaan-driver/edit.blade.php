@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Edit Pekerjaan</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('pekerjaan.index') }}">Pekerjaan Driver</a></li>
        <li class="breadcrumb-item active">Edit Pekerjaan</li>
    </ol>

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-edit me-1"></i>
            Formulir Edit Pekerjaan
        </div>
        <div class="card-body">
            <form action="{{ route('pekerjaan.update', $pekerjaan->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <!-- Informasi Pekerjaan yang Sedang Aktif -->
                <div class="alert alert-info mb-4">
                    <h5 class="alert-heading">Informasi Pekerjaan</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>ID Pekerjaan:</strong> {{ $pekerjaan->id_kode }}</p>
                            <p><strong>Status:</strong> <span class="badge bg-warning">Aktif</span></p>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <p><strong>Dibuat Pada:</strong> {{ $pekerjaan->created_at ? $pekerjaan->created_at->format('d-m-Y H:i:s') : 'N/A' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Manual Time Input Section -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="card mb-3">
                            <div class="card-header bg-success text-white">
                                <i class="fas fa-clock me-1"></i> Waktu Mulai Pekerjaan
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="manual_date" class="form-label">Tanggal <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="manual_date" name="manual_date" value="{{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('Y-m-d') : date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="manual_time" class="form-label">Jam <span class="text-danger">*</span></label>
                                        <input type="time" class="form-control" id="manual_time" name="manual_time" value="{{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('H:i') : date('H:i') }}" required>
                                    </div>
                                </div>
                                <div class="alert alert-info mb-0">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-info-circle me-3 fa-2x"></i>
                                        <div>
                                            <p class="mb-0">Masukkan tanggal dan waktu mulai pekerjaan.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="card mb-3">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-info-circle me-1"></i> Informasi Pekerjaan
                            </div>
                            <div class="card-body">
                                <div class="form-group mb-3">
                                    <label for="id_kode_a03" class="form-label">Kendaraan <span class="text-danger">*</span></label>
                                    <select class="form-select @error('id_kode_a03') is-invalid @enderror" id="id_kode_a03" name="id_kode_a03" required>
                                        <option value="" selected disabled>-- Pilih Kendaraan --</option>
                                        @foreach($kendaraans as $kendaraan)
                                            <option value="{{ $kendaraan->id_kode }}" {{ old('id_kode_a03', $pekerjaan->id_kode_a03) == $kendaraan->id_kode ? 'selected' : '' }}>
                                                {{ $kendaraan->nopol_kend }} - {{ $kendaraan->merk_kend }} {{ $kendaraan->jenis_kend }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_kode_a03')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-3">
                                    <label for="id_kode_a04" class="form-label">Layanan <span class="text-danger">*</span></label>
                                    <select class="form-select @error('id_kode_a04') is-invalid @enderror" id="id_kode_a04" name="id_kode_a04" required>
                                        <option value="" selected disabled>-- Pilih Layanan --</option>
                                        @foreach($layanans as $layanan)
                                            <option value="{{ $layanan->id_kode }}" {{ old('id_kode_a04', $pekerjaan->id_kode_a04) == $layanan->id_kode ? 'selected' : '' }}>
                                                {{ $layanan->nama_layanan }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_kode_a04')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-3">
                                    <label for="ket_kegiatan" class="form-label">Keterangan Kegiatan <span class="text-danger">*</span></label>
                                    <textarea class="form-control @error('ket_kegiatan') is-invalid @enderror" id="ket_kegiatan" name="ket_kegiatan" rows="3" required>{{ old('ket_kegiatan', $pekerjaan->ket_kegiatan) }}</textarea>
                                    @error('ket_kegiatan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-3">
                                    <label for="lok_mul_keg" class="form-label">Lokasi Mulai Kegiatan <span class="text-danger">*</span></label>
                                    <textarea class="form-control @error('lok_mul_keg') is-invalid @enderror" id="lok_mul_keg" name="lok_mul_keg" rows="3" required>{{ old('lok_mul_keg', $pekerjaan->lok_mul_keg) }}</textarea>
                                    @error('lok_mul_keg')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-3">
                                    <label for="catatan_awal_keg" class="form-label">Catatan Awal Kegiatan</label>
                                    <textarea class="form-control @error('catatan_awal_keg') is-invalid @enderror" id="catatan_awal_keg" name="catatan_awal_keg" rows="3">{{ old('catatan_awal_keg', $pekerjaan->catatan_awal_keg) }}</textarea>
                                    @error('catatan_awal_keg')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card mb-3">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-car me-1"></i> Data Kondisi Awal Kendaraan
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="km_awal_kend" class="form-label">Kilometer Awal <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="number" class="form-control @error('km_awal_kend') is-invalid @enderror" id="km_awal_kend" name="km_awal_kend" value="{{ old('km_awal_kend', $pekerjaan->km_awal_kend) }}" step="0.1" required>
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
                                            <select class="form-select @error('bbm_awal') is-invalid @enderror" id="bbm_awal" name="bbm_awal" required>
                                                <option value="" selected disabled>-- Pilih BBM --</option>
                                                <option value="Kosong" {{ old('bbm_awal', $pekerjaan->bbm_awal) == 'Kosong' ? 'selected' : '' }}>Kosong</option>
                                                <option value="1/4" {{ old('bbm_awal', $pekerjaan->bbm_awal) == '1/4' ? 'selected' : '' }}>1/4</option>
                                                <option value="1/2" {{ old('bbm_awal', $pekerjaan->bbm_awal) == '1/2' ? 'selected' : '' }}>1/2</option>
                                                <option value="3/4" {{ old('bbm_awal', $pekerjaan->bbm_awal) == '3/4' ? 'selected' : '' }}>3/4</option>
                                                <option value="Full" {{ old('bbm_awal', $pekerjaan->bbm_awal) == 'Full' ? 'selected' : '' }}>Full</option>
                                            </select>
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
                                                <input type="number" class="form-control @error('saldo_awal_etoll') is-invalid @enderror" id="saldo_awal_etoll" name="saldo_awal_etoll" value="{{ old('saldo_awal_etoll', $pekerjaan->saldo_awal_etoll) }}" required>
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
                                                <input type="number" class="form-control @error('saldo_kas_awal') is-invalid @enderror" id="saldo_kas_awal" name="saldo_kas_awal" value="{{ old('saldo_kas_awal', $pekerjaan->saldo_kas_awal) }}" required>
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
                                        <option value="SANGAT BERSIH" {{ old('kebersihan_awal_kend', $pekerjaan->kebersihan_awal_kend) == 'SANGAT BERSIH' ? 'selected' : '' }}>SANGAT BERSIH</option>
                                        <option value="BERSIH" {{ old('kebersihan_awal_kend', $pekerjaan->kebersihan_awal_kend) == 'BERSIH' ? 'selected' : '' }}>BERSIH</option>
                                        <option value="NORMAL" {{ old('kebersihan_awal_kend', $pekerjaan->kebersihan_awal_kend) == 'NORMAL' ? 'selected' : '' }}>NORMAL</option>
                                        <option value="KOTOR" {{ old('kebersihan_awal_kend', $pekerjaan->kebersihan_awal_kend) == 'KOTOR' ? 'selected' : '' }}>KOTOR</option>
                                        <option value="SANGAT KOTOR" {{ old('kebersihan_awal_kend', $pekerjaan->kebersihan_awal_kend) == 'SANGAT KOTOR' ? 'selected' : '' }}>SANGAT KOTOR</option>
                                    </select>
                                    @error('kebersihan_awal_kend')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="card mb-3">
                            <div class="card-header bg-info text-white">
                                <i class="fas fa-camera me-1"></i> Foto Dokumentasi Awal
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        @if($pekerjaan->foto_abs_msk_1)
                                        <div class="mb-3">
                                            <label class="form-label">Foto Kendaraan Saat Ini</label>
                                            <div class="mb-2">
                                                <img src="{{ asset('storage/' . $pekerjaan->foto_abs_msk_1) }}" alt="Foto Kendaraan" class="img-fluid img-thumbnail" style="max-height: 200px;">
                                            </div>
                                        </div>
                                        @endif

                                        <div class="form-group mb-3">
                                            <label for="foto_abs_msk_1" class="form-label">{{ $pekerjaan->foto_abs_msk_1 ? 'Ganti Foto Kendaraan' : 'Foto Kendaraan' }} <span class="text-danger">{{ $pekerjaan->foto_abs_msk_1 ? '' : '*' }}</span></label>
                                            <input type="file" class="form-control @error('foto_abs_msk_1') is-invalid @enderror" id="foto_abs_msk_1" name="foto_abs_msk_1" accept="image/*" capture="camera" {{ $pekerjaan->foto_abs_msk_1 ? '' : '' }}>
                                            @error('foto_abs_msk_1')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        @if($pekerjaan->foto_abs_msk_2)
                                        <div class="mb-3">
                                            <label class="form-label">Foto E-Toll Saat Ini</label>
                                            <div class="mb-2">
                                                <img src="{{ asset('storage/' . $pekerjaan->foto_abs_msk_2) }}" alt="Foto E-Toll" class="img-fluid img-thumbnail" style="max-height: 200px;">
                                            </div>
                                        </div>
                                        @endif

                                        <div class="form-group mb-3">
                                            <label for="foto_abs_msk_2" class="form-label">{{ $pekerjaan->foto_abs_msk_2 ? 'Ganti Foto Saldo E-Tol' : 'Foto Saldo E-Tol' }}</label>
                                            <input type="file" class="form-control @error('foto_abs_msk_2') is-invalid @enderror" id="foto_abs_msk_2" name="foto_abs_msk_2" accept="image/*" capture="camera">
                                            @error('foto_abs_msk_2')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        @if($pekerjaan->foto_abs_msk_3)
                                        <div class="mb-3">
                                            <label class="form-label">Foto Odometer Saat Ini</label>
                                            <div class="mb-2">
                                                <img src="{{ asset('storage/' . $pekerjaan->foto_abs_msk_3) }}" alt="Foto Odometer" class="img-fluid img-thumbnail" style="max-height: 200px;">
                                            </div>
                                        </div>
                                        @endif

                                        <div class="form-group mb-3">
                                            <label for="foto_abs_msk_3" class="form-label">{{ $pekerjaan->foto_abs_msk_3 ? 'Ganti Foto Odometer' : 'Foto Odometer' }}</label>
                                            <input type="file" class="form-control @error('foto_abs_msk_3') is-invalid @enderror" id="foto_abs_msk_3" name="foto_abs_msk_3" accept="image/*" capture="camera">
                                            @error('foto_abs_msk_3')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('pekerjaan.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Simpan Perubahan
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
        // Set current date and time in the manual inputs if not already set
        if (!$('#manual_date').val()) {
            var now = new Date();
            var year = now.getFullYear();
            var month = String(now.getMonth() + 1).padStart(2, '0');
            var day = String(now.getDate()).padStart(2, '0');
            var dateString = year + '-' + month + '-' + day;
            $('#manual_date').val(dateString);
        }

        if (!$('#manual_time').val()) {
            var now = new Date();
            var hours = String(now.getHours()).padStart(2, '0');
            var minutes = String(now.getMinutes()).padStart(2, '0');
            var timeString = hours + ':' + minutes;
            $('#manual_time').val(timeString);
        }
    });
</script>
@endpush