@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Edit Kendaraan</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('kendaraan.index') }}">Data Kendaraan</a></li>
        <li class="breadcrumb-item active">Edit Kendaraan</li>
    </ol>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-car me-1"></i>
            Form Edit Kendaraan
        </div>
        <div class="card-body">
            <form action="{{ route('kendaraan.update', $kendaraan->id) }}" method="POST">
                @csrf
                @method('PUT')

                {{-- <div class="mb-3 row">
                    <label for="id_kode" class="col-sm-2 col-form-label">Kode Kendaraan</label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control" id="id_kode" value="{{ $kendaraan->id_kode }}" readonly>
                    </div>
                </div> --}}

                <div class="mb-3 row">
                    <label for="nopol_kend" class="col-sm-2 col-form-label">Nomor Polisi <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control @error('nopol_kend') is-invalid @enderror" id="nopol_kend" name="nopol_kend" value="{{ old('nopol_kend', $kendaraan->nopol_kend) }}" required>
                        @error('nopol_kend')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="jenis_kend" class="col-sm-2 col-form-label">Jenis Kendaraan <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control @error('jenis_kend') is-invalid @enderror" id="jenis_kend" name="jenis_kend" value="{{ old('jenis_kend', $kendaraan->jenis_kend) }}" required>
                        @error('jenis_kend')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                        @enderror
                        <small class="form-text text-muted">Contoh: Mobil, Motor, Bus, dll.</small>
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="merk_kend" class="col-sm-2 col-form-label">Merk Kendaraan <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control @error('merk_kend') is-invalid @enderror" id="merk_kend" name="merk_kend" value="{{ old('merk_kend', $kendaraan->merk_kend) }}" required>
                        @error('merk_kend')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                        @enderror
                        <small class="form-text text-muted">Contoh: Toyota Avanza, Honda PCX, dll.</small>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-sm-2"></div>
                    <div class="col-sm-10">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Simpan Perubahan
                        </button>
                        <a href="{{ route('kendaraan.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection