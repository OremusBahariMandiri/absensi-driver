@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Pengaturan Notifikasi Absensi</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Pengaturan Notifikasi Absensi</li>
    </ol>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
    @endif

    <div class="alert alert-info">
        <i class="fas fa-info-circle me-1"></i>
        Email peringatan dikirim ke driver yang <strong>sudah check-in tapi belum check-out</strong> pada jam yang
        diatur di bawah (jam server aplikasi).
    </div>

    <form action="{{ route('pengaturan-notifikasi-absensi.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-sign-out-alt me-1"></i> Notifikasi Check-out</span>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="checkout_aktif" name="checkout_aktif" value="1"
                        @checked(old('checkout_aktif', $pengaturan->checkout_aktif ?? false))>
                    <label class="form-check-label" for="checkout_aktif">Aktif</label>
                </div>
            </div>
            <div class="card-body">
                <p class="text-muted">Dikirim ke driver yang sudah check-in tapi belum melakukan check-out pada jam-jam berikut.</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Peringatan Pertama</label>
                        <input type="time" name="checkout_peringatan_1" class="form-control @error('checkout_peringatan_1') is-invalid @enderror"
                            value="{{ old('checkout_peringatan_1', isset($pengaturan->checkout_peringatan_1) ? \Carbon\Carbon::parse($pengaturan->checkout_peringatan_1)->format('H:i') : '') }}">
                        @error('checkout_peringatan_1')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Peringatan Kedua</label>
                        <input type="time" name="checkout_peringatan_2" class="form-control @error('checkout_peringatan_2') is-invalid @enderror"
                            value="{{ old('checkout_peringatan_2', isset($pengaturan->checkout_peringatan_2) ? \Carbon\Carbon::parse($pengaturan->checkout_peringatan_2)->format('H:i') : '') }}">
                        <div class="form-text">Opsional. Kosongkan kalau hanya mau 1x peringatan.</div>
                        @error('checkout_peringatan_2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-clipboard-list me-1"></i> Notifikasi Laporan Pekerjaan Belum Selesai</span>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="laporan_aktif" name="laporan_aktif" value="1"
                        @checked(old('laporan_aktif', $pengaturan->laporan_aktif ?? true))>
                    <label class="form-check-label" for="laporan_aktif">Aktif</label>
                </div>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Dikirim ke driver yang sudah check-out tapi laporan kegiatannya belum selesai, dihitung mundur
                    dari batas waktu melengkapi laporan (2 hari sejak check-out). Masing-masing peringatan hanya
                    dikirim 1x.
                </p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Peringatan Pertama (jam sebelum batas waktu)</label>
                        <div class="input-group">
                            <input type="number" min="1" max="168" name="laporan_peringatan_1_jam"
                                class="form-control @error('laporan_peringatan_1_jam') is-invalid @enderror"
                                value="{{ old('laporan_peringatan_1_jam', $pengaturan->laporan_peringatan_1_jam ?? 24) }}">
                            <span class="input-group-text">jam sebelum deadline</span>
                            @error('laporan_peringatan_1_jam')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text">Default: 24 jam (H-24 jam).</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Peringatan Kedua (jam sebelum batas waktu)</label>
                        <div class="input-group">
                            <input type="number" min="1" max="168" name="laporan_peringatan_2_jam"
                                class="form-control @error('laporan_peringatan_2_jam') is-invalid @enderror"
                                value="{{ old('laporan_peringatan_2_jam', $pengaturan->laporan_peringatan_2_jam ?? 6) }}">
                            <span class="input-group-text">jam sebelum deadline</span>
                            @error('laporan_peringatan_2_jam')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text">Default: 6 jam (H-6 jam). Harus lebih kecil dari Peringatan Pertama.</div>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Pengaturan</button>
    </form>
</div>
@endsection
