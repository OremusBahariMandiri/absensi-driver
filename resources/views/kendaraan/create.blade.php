@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Tambah Kendaraan</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('kendaraan.index') }}">Data Kendaraan</a></li>
        <li class="breadcrumb-item active">Tambah Kendaraan</li>
    </ol>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-car me-1"></i>
            Form Tambah Kendaraan
        </div>
        <div class="card-body">
            <form action="{{ route('kendaraan.store') }}" method="POST">
                @csrf
                        <input type="text" class="form-control @error('id_kode') is-invalid @enderror" id="id_kode" name="id_kode" value="{{ $newId }}" hidden>

                <div class="mb-3 row">
                    <label for="nopol_kend" class="col-sm-2 col-form-label">Nomor Polisi <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control @error('nopol_kend') is-invalid @enderror" id="nopol_kend" name="nopol_kend" value="{{ old('nopol_kend') }}" required>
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
                        <input type="text" class="form-control @error('jenis_kend') is-invalid @enderror" id="jenis_kend" name="jenis_kend" value="{{ old('jenis_kend') }}" required>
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
                        <input type="text" class="form-control @error('merk_kend') is-invalid @enderror" id="merk_kend" name="merk_kend" value="{{ old('merk_kend') }}" required>
                        @error('merk_kend')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                        @enderror
                        <small class="form-text text-muted">Contoh: Toyota Avanza, Honda PCX, dll.</small>
                    </div>
                </div>


                <div class="mb-3 row">
                    <label for="jenis_spedo" class="col-sm-2 col-form-label">Jenis Speedometer <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <select class="form-select @error('jenis_spedo') is-invalid @enderror" id="jenis_spedo" name="jenis_spedo" required>
                            <option value="">-- Pilih Jenis --</option>
                            <option value="digital" {{ old('jenis_spedo') == 'digital' ? 'selected' : '' }}>Digital (Bar)</option>
                            <option value="jarum" {{ old('jenis_spedo') == 'jarum' ? 'selected' : '' }}>Jarum (Analog)</option>
                        </select>
                        @error('jenis_spedo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">Menentukan tampilan gauge BBM pada form pekerjaan.</small>
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="kapasitas_bbm" class="col-sm-2 col-form-label">Kapasitas Tangki <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <div class="input-group">
                            <input type="number" step="0.5" min="1" max="200"
                                class="form-control @error('kapasitas_bbm') is-invalid @enderror"
                                id="kapasitas_bbm" name="kapasitas_bbm"
                                value="{{ old('kapasitas_bbm', 50) }}" required>
                            <span class="input-group-text">Liter</span>
                        </div>
                        @error('kapasitas_bbm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">Kapasitas penuh tangki bahan bakar kendaraan.</small>
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="digit_odometer" class="col-sm-2 col-form-label">Digit Odometer</label>
                    <div class="col-sm-10">
                        <input type="number" step="1" min="1" max="10"
                            class="form-control @error('digit_odometer') is-invalid @enderror"
                            id="digit_odometer" name="digit_odometer"
                            value="{{ old('digit_odometer') }}" placeholder="Contoh: 6">
                        @error('digit_odometer')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">
                            Jumlah digit odometer kendaraan ini (contoh: 6 berarti 000123 - 999999). Kosongkan jika tidak ingin validasi jumlah digit.
                        </small>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-sm-2"></div>
                    <div class="col-sm-10">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Simpan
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