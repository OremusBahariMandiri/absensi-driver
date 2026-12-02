@extends('layouts.app')

@section('content')
<div class="container-fluid px-2 px-md-4">
    <h1 class="mt-3 fs-3">Edit Laporan Harian</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('pekerjaan.index') }}">Pekerjaan Driver</a></li>
        <li class="breadcrumb-item"><a href="{{ route('pekerjaan.show', $pekerjaan->id) }}">Detail</a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol>

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="row">
    <div class="col-12 col-md-6">
        <div class="card">
            <div class="card-header"><i class="fas fa-edit me-1"></i> Edit Info Laporan</div>
            <div class="card-body">
                <div class="alert alert-info small">
                    <i class="fas fa-info-circle me-1"></i>
                    Hanya lokasi awal dan catatan yang bisa diubah di sini.
                    Kegiatan dikelola langsung di halaman detail laporan.
                </div>
                <form action="{{ route('pekerjaan.update', $pekerjaan->id) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Lokasi Awal</label>
                            <input type="text" class="form-control" name="lok_mul_keg"
                                value="{{ old('lok_mul_keg', $pekerjaan->lok_mul_keg) }}"
                                placeholder="Kantor / Depo">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Catatan Awal</label>
                            <textarea class="form-control" name="catatan_awal_keg" rows="2">{{ old('catatan_awal_keg', $pekerjaan->catatan_awal_keg) }}</textarea>
                        </div>
                    </div>
                    <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-4 pt-2 border-top">
                        <a href="{{ route('pekerjaan.show', $pekerjaan->id) }}" class="btn btn-secondary w-100 w-sm-auto">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary w-100 w-sm-auto">
                            <i class="fas fa-save me-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>
</div>
@endsection
