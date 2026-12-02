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

            <div class="alert alert-info mb-4">
                <div class="d-flex align-items-center">
                    <i class="fas fa-info-circle me-3 fa-2x"></i>
                    <div>
                        <p class="mb-0"><strong>Cukup isi data pelayanan saja.</strong> Data kendaraan (KM, BBM, e-toll, foto) akan diisi nanti saat pekerjaan diselesaikan.</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('pekerjaan.store') }}" method="POST">
                @csrf

                <input type="hidden" name="id_kode" value="{{ $newId }}">

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="id_kode_a04" class="form-label">Layanan <span class="text-danger">*</span></label>
                            <select class="form-select @error('id_kode_a04') is-invalid @enderror" id="id_kode_a04" name="id_kode_a04" required>
                                <option value="" selected disabled>-- PILIH LAYANAN --</option>
                                @foreach($layanans as $layanan)
                                <option value="{{ $layanan->id_kode }}" {{ old('id_kode_a04') == $layanan->id_kode ? 'selected' : '' }}>
                                    {{ $layanan->nama_layanan }}
                                </option>
                                @endforeach
                            </select>
                            @error('id_kode_a04')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="id_kode_a03" class="form-label">Kendaraan <span class="text-danger">*</span></label>
                            <select class="form-select @error('id_kode_a03') is-invalid @enderror" id="id_kode_a03" name="id_kode_a03" required>
                                <option value="" selected disabled>-- PILIH KENDARAAN --</option>
                                @foreach($kendaraans as $kendaraan)
                                <option value="{{ $kendaraan->id_kode }}" {{ old('id_kode_a03') == $kendaraan->id_kode ? 'selected' : '' }}>
                                    {{ $kendaraan->nopol_kend }} - {{ $kendaraan->merk_kend }}
                                </option>
                                @endforeach
                            </select>
                            @error('id_kode_a03')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="ket_kegiatan" class="form-label">Keterangan Kegiatan <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('ket_kegiatan') is-invalid @enderror" id="ket_kegiatan" name="ket_kegiatan" rows="3" placeholder="Contoh: Pelayanan Pak Albert ke Bandara Soetta" required>{{ old('ket_kegiatan') }}</textarea>
                            @error('ket_kegiatan')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="lok_mul_keg" class="form-label">Lokasi Awal <small class="text-muted">(opsional)</small></label>
                            <input type="text" class="form-control @error('lok_mul_keg') is-invalid @enderror" id="lok_mul_keg" name="lok_mul_keg" value="{{ old('lok_mul_keg') }}" placeholder="Contoh: Rumah Pak Albert, Kebayoran Baru">
                            @error('lok_mul_keg')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card border-secondary h-100">
                            <div class="card-header bg-secondary text-white">
                                <i class="fas fa-clock me-1"></i> Waktu Mulai
                            </div>
                            <div class="card-body d-flex flex-column justify-content-center align-items-center text-center">
                                <p class="text-muted mb-1">Waktu mulai dicatat otomatis saat Anda menekan tombol simpan.</p>
                                <h4 class="fw-bold" id="live-clock">--:--:--</h4>
                                <small class="text-muted" id="live-date"></small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('pekerjaan.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-success btn-lg">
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
        function updateClock() {
            var now = new Date();
            var time = now.toLocaleTimeString('id-ID');
            var date = now.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            $('#live-clock').text(time);
            $('#live-date').text(date);
        }
        updateClock();
        setInterval(updateClock, 1000);
    });
</script>
@endpush
