@extends('layouts.app')

@section('content')
<div class="container-fluid px-2 px-md-4">
    <h1 class="mt-3 mt-md-4 fs-3 fs-md-2">Edit Absensi</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('absensi.index') }}">Absensi Driver</a></li>
        <li class="breadcrumb-item"><a href="{{ route('absensi.show', $absensi->id) }}">Detail</a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <i class="fas fa-edit me-1"></i> Koreksi Waktu Absensi
        </div>
        <div class="card-body">
            <div class="alert alert-info small">
                <i class="fas fa-info-circle me-1"></i>
                Gunakan form ini hanya untuk mengoreksi kesalahan waktu absen (misal: lupa catat waktu
                yang tepat). Data ini tidak bisa dihapus, hanya diperbaiki.
            </div>

            <form action="{{ route('absensi.update', $absensi->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <label class="form-label fw-semibold">Waktu Absen Masuk <span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control" name="wktu_mul_abs"
                            value="{{ old('wktu_mul_abs', $absensi->wktu_mul_abs->format('Y-m-d\\TH:i')) }}" required>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label fw-semibold">Waktu Absen Pulang <small class="text-muted fw-normal">(opsional)</small></label>
                        <input type="datetime-local" class="form-control" name="wktu_sel_abs"
                            value="{{ old('wktu_sel_abs', $absensi->wktu_sel_abs?->format('Y-m-d\\TH:i')) }}">
                        <div class="form-text">Kosongkan jika sesi ini masih berjalan (belum absen pulang).</div>
                    </div>
                </div>

                <div class="form-check form-switch mt-3">
                    <input class="form-check-input" type="checkbox" role="switch"
                        id="libur_nasional" name="is_hari_libur_nasional" value="1"
                        {{ old('is_hari_libur_nasional', $absensi->is_hari_libur_nasional) ? 'checked' : '' }}>
                    <label class="form-check-label" for="libur_nasional">
                        <i class="fas fa-flag me-1 text-danger"></i> Hari ini Hari Libur Nasional
                    </label>
                    <div class="form-text">Mempengaruhi perhitungan jam lembur di laporan bulanan.</div>
                </div>

                <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-4 pt-2 border-top">
                    <a href="{{ route('absensi.show', $absensi->id) }}" class="btn btn-secondary w-100 w-sm-auto">
                        <i class="fas fa-arrow-left me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary w-100 w-sm-auto">
                        <i class="fas fa-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
