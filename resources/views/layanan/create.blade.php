@extends('layouts.app')

@section('content')
    <div class="container-fluid px-4">
        <h1 class="mt-4">Tambah Layanan</h1>
        <ol class="breadcrumb mb-4">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('layanan.index') }}">Data Layanan</a></li>
            <li class="breadcrumb-item active">Tambah Layanan</li>
        </ol>

        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-concierge-bell me-1"></i>
                Form Tambah Layanan
            </div>
            <div class="card-body">
                <form action="{{ route('layanan.store') }}" method="POST">
                    @csrf
                    <input type="text" class="form-control @error('id_kode') is-invalid @enderror" id="id_kode"
                        name="id_kode" value="{{ $newId }}" hidden>

                    <div class="mb-3 row">
                        <label for="nama_layanan" class="col-sm-2 col-form-label">Nama Layanan <span
                                class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control @error('nama_layanan') is-invalid @enderror"
                                id="nama_layanan" name="nama_layanan" value="{{ old('nama_layanan') }}" required>
                            @error('nama_layanan')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3 row">
                        <label for="ket_layanan" class="col-sm-2 col-form-label">Keterangan</label>
                        <div class="col-sm-10">
                            <textarea class="form-control @error('ket_layanan') is-invalid @enderror" id="ket_layanan" name="ket_layanan"
                                rows="3">{{ old('ket_layanan') }}</textarea>
                            @error('ket_layanan')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-sm-2"></div>
                        <div class="col-sm-10">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Simpan
                            </button>
                            <a href="{{ route('layanan.index') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Kembali
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
