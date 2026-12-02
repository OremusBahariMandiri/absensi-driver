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

            <!-- Informasi Pekerjaan -->
            <div class="alert alert-info mb-4">
                <h5 class="alert-heading">Informasi Pekerjaan</h5>
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>ID Pekerjaan:</strong> {{ $pekerjaan->id_kode }}</p>
                        <p class="mb-0"><strong>Status:</strong> <span class="badge bg-warning">Aktif</span></p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <p class="mb-0"><strong>Dibuat Pada:</strong> {{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('d-m-Y H:i') : 'N/A' }}</p>
                    </div>
                </div>
            </div>

            <div class="alert alert-warning mb-4">
                <i class="fas fa-info-circle me-1"></i>
                Edit hanya untuk data pelayanan. Data kendaraan (KM, BBM, e-toll, foto) diisi saat pekerjaan <strong>diselesaikan</strong>.
            </div>

            <form action="{{ route('pekerjaan.update', $pekerjaan->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="id_kode_a04" class="form-label">Layanan <span class="text-danger">*</span></label>
                            <select class="form-select @error('id_kode_a04') is-invalid @enderror" id="id_kode_a04" name="id_kode_a04" required>
                                <option value="" disabled>-- PILIH LAYANAN --</option>
                                @foreach($layanans as $layanan)
                                <option value="{{ $layanan->id_kode }}"
                                    {{ (old('id_kode_a04', $pekerjaan->id_kode_a04) == $layanan->id_kode) ? 'selected' : '' }}>
                                    {{ $layanan->nama_layanan }}
                                </option>
                                @endforeach
                            </select>
                            @error('id_kode_a04')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="id_kode_a03" class="form-label">Kendaraan <span class="text-danger">*</span></label>
                            <select class="form-select @error('id_kode_a03') is-invalid @enderror" id="id_kode_a03" name="id_kode_a03" required>
                                <option value="" disabled>-- PILIH KENDARAAN --</option>
                                @foreach($kendaraans as $kendaraan)
                                <option value="{{ $kendaraan->id_kode }}"
                                    {{ (old('id_kode_a03', $pekerjaan->id_kode_a03) == $kendaraan->id_kode) ? 'selected' : '' }}>
                                    {{ $kendaraan->nopol_kend }} - {{ $kendaraan->merk_kend }}
                                </option>
                                @endforeach
                            </select>
                            @error('id_kode_a03')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="ket_kegiatan" class="form-label">Keterangan Kegiatan <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('ket_kegiatan') is-invalid @enderror"
                                id="ket_kegiatan" name="ket_kegiatan" rows="3" required>{{ old('ket_kegiatan', $pekerjaan->ket_kegiatan) }}</textarea>
                            @error('ket_kegiatan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="lok_mul_keg" class="form-label">Lokasi Awal <small class="text-muted">(opsional)</small></label>
                            <input type="text" class="form-control @error('lok_mul_keg') is-invalid @enderror"
                                id="lok_mul_keg" name="lok_mul_keg" value="{{ old('lok_mul_keg', $pekerjaan->lok_mul_keg) }}">
                            @error('lok_mul_keg')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="catatan_awal_keg" class="form-label">Catatan <small class="text-muted">(opsional)</small></label>
                            <textarea class="form-control" id="catatan_awal_keg" name="catatan_awal_keg" rows="2">{{ old('catatan_awal_keg', $pekerjaan->catatan_awal_keg) }}</textarea>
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
