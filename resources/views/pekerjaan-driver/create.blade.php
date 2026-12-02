@extends('layouts.app')

@section('content')
<div class="container-fluid px-2 px-md-4">
    <h1 class="mt-3 fs-3">Buat Laporan Harian</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('pekerjaan.index') }}">Pekerjaan Driver</a></li>
        <li class="breadcrumb-item active">Buat Laporan</li>
    </ol>

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-clipboard-list me-1"></i> Buka Laporan Harian
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-1"></i>
                        Laporan ini akan menampung semua kegiatan yang kamu lakukan hari ini.
                        Kegiatan (kendaraan + layanan) ditambahkan setelah laporan dibuka.
                        <strong>Data kendaraan (BBM, KM, foto) diisi saat pulang.</strong>
                    </div>

                    <form action="{{ route('pekerjaan.store') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold">Waktu Mulai <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" name="wktu_mul_keg"
                                    id="wktu_mul_keg" value="{{ old('wktu_mul_keg', now()->format('Y-m-d\\TH:i')) }}" required>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold">Lokasi Awal <small class="text-muted fw-normal">(opsional)</small></label>
                                <input type="text" class="form-control" name="lok_mul_keg"
                                    value="{{ old('lok_mul_keg') }}" placeholder="Kantor / Depo">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Catatan Awal <small class="text-muted fw-normal">(opsional)</small></label>
                                <textarea class="form-control" name="catatan_awal_keg" rows="2">{{ old('catatan_awal_keg') }}</textarea>
                            </div>
                        </div>

                        <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-4 pt-2 border-top">
                            <a href="{{ route('pekerjaan.index') }}" class="btn btn-secondary w-100 w-sm-auto">
                                <i class="fas fa-arrow-left me-1"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary w-100 w-sm-auto">
                                <i class="fas fa-folder-open me-1"></i> Buka Laporan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="card bg-dark text-white mb-3">
                <div class="card-body text-center py-4">
                    <i class="fas fa-clock fa-2x mb-2 text-warning"></i>
                    <div class="text-muted small mb-1">Waktu Sekarang</div>
                    <div id="live-clock" class="display-5 fw-bold text-warning font-monospace">00:00:00</div>
                    <div id="live-date" class="text-muted mt-1 small"></div>
                </div>
            </div>

            <div class="card border-success">
                <div class="card-body">
                    <h6 class="text-success"><i class="fas fa-route me-1"></i> Alur Laporan Harian</h6>
                    <ol class="mb-0 small ps-3">
                        <li class="mb-1"><strong>Buka laporan</strong> — saat berangkat</li>
                        <li class="mb-1"><strong>Tambah kegiatan</strong> — kendaraan &amp; layanan yang dikerjakan</li>
                        <li class="mb-1"><strong>Isi data kendaraan</strong> — BBM, KM, E-toll saat pulang</li>
                        <li><strong>Selesaikan</strong> — laporan tersimpan</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function updateClock() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2,'0');
    const m = String(now.getMinutes()).padStart(2,'0');
    const s = String(now.getSeconds()).padStart(2,'0');
    document.getElementById('live-clock').textContent = `${h}:${m}:${s}`;
    const days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    document.getElementById('live-date').textContent =
        `${days[now.getDay()]}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
}
updateClock(); setInterval(updateClock, 1000);
</script>
@endpush
