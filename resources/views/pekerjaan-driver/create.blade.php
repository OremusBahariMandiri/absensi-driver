@extends('layouts.app')

@section('content')
<div class="ad-page">

    {{-- ===== Header ===== --}}
    <div class="ad-header">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('pekerjaan.index') }}" class="ad-icon-btn" title="Kembali">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="ad-title" style="font-size:1.3rem;">Buat Laporan Harian</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 ad-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('pekerjaan.index') }}">Pekerjaan Driver</a></li>
                        <li class="breadcrumb-item active">Buat Laporan</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show ad-alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- ===== Jam Sekarang ===== --}}
    <div class="ad-clock-card mb-3">
        <i class="fas fa-clock"></i>
        <div id="live-clock" class="ad-clock-time">00:00:00</div>
        <div id="live-date" class="ad-clock-date"></div>
    </div>

    {{-- ===== Form Buka Laporan ===== --}}
    <div class="ad-section mb-3">
        <div class="ad-section-header">
            <h2><i class="fas fa-clipboard-list me-2 text-primary"></i>Buka Laporan Harian</h2>
        </div>

        <div class="d-flex align-items-start gap-2 mb-3 ad-info-note">
            <i class="fas fa-info-circle text-primary mt-1"></i>
            <div>Waktu dibawah ini merupakan waktu kegiatan pertama anda, anda bisa menyesuaikan dengan waktu kegiatan anda. waktu ini boleh berbeda dengan waktu absensi anda. Anda juga dapat mengedit waktu serta tempat pada laporan akhir nanti.</strong>
            </div>
        </div>

        <form action="{{ route('pekerjaan.store') }}" method="POST">
            @csrf
            <input type="hidden" name="absensi_id" value="{{ $activeAbsensi->id }}">
            <div class="row g-3">
                <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold">Tanggal Kegiatan</label>
                    <input type="text" class="form-control bg-light" readonly disabled
                        value="{{ $activeAbsensi->wktu_mul_abs->translatedFormat('d F Y') }}">
                    <div class="form-text"><i class="fas fa-lock me-1"></i>Mengikuti tanggal absensi berangkat, tidak bisa diubah.</div>
                </div>
                <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold">Jam Mulai Kegiatan <span class="text-danger">*</span></label>
                    <input type="time" class="form-control" name="wktu_mul_keg_jam"
                        id="wktu_mul_keg_jam"
                        value="{{ old('wktu_mul_keg_jam', ($activeAbsensi->wktu_mul_abs->isToday() ? now() : $activeAbsensi->wktu_mul_abs)->format('H:i')) }}"
                        required>
                </div>
                <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold">Lokasi Awal Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="lok_mul_keg"
                        value="{{ old('lok_mul_keg') }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Catatan Awal <small class="text-muted fw-normal">(opsional)</small></label>
                    <textarea class="form-control" name="catatan_awal_keg" rows="2">{{ old('catatan_awal_keg') }}</textarea>
                </div>
            </div>

            <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-4 pt-3 border-top">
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

@push('styles')
<style>
    .ad-page { padding: 0 .25rem 2rem; max-width: 900px; margin: 0 auto; }

    .ad-header {
        display: flex; flex-wrap: wrap; gap: .75rem;
        justify-content: space-between; align-items: center;
        margin: 1rem 0 1.25rem;
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
    }
    .ad-title { font-weight: 700; color: var(--text-dark, #1f2937); margin: 0 0 .1rem; }
    .ad-breadcrumb { font-size: .8rem; }
    .ad-alert { border-radius: 14px; border: none; }

    .ad-icon-btn {
        width: 38px; height: 38px; display: flex; align-items: center; justify-content: center;
        border-radius: 10px; background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb);
        border: none; text-decoration: none; font-size: .9rem; cursor: pointer; flex-shrink: 0;
    }

    .ad-clock-card {
        background: linear-gradient(135deg,#1e293b,#0f172a); border-radius: 18px;
        padding: 1.1rem 1rem; text-align: center; color: #fff;
        box-shadow: 0 2px 10px rgba(17,24,39,.1);
    }
    .ad-clock-card i { font-size: 1.3rem; color: #fbbf24; margin-bottom: .3rem; display: block; }
    .ad-clock-time {
        font-size: 2.1rem; font-weight: 800; color: #fbbf24; font-family: 'Courier New', monospace;
        letter-spacing: 1px;
    }
    .ad-clock-date { font-size: .78rem; color: #cbd5e1; margin-top: .2rem; }

    .ad-section { background: #fff; border-radius: 18px; border: 1px solid var(--border-color, #e5e7eb);
        box-shadow: 0 2px 10px rgba(17,24,39,.05); padding: 1.1rem 1.1rem 1.25rem; overflow: hidden; }
    .ad-section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: .9rem; flex-wrap: wrap; gap: .5rem; }
    .ad-section-header h2 { font-size: 1.02rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0; }

    .ad-info-note {
        background: var(--light-blue, #eff6ff); border: 1px solid #bfdbfe; border-radius: 14px;
        padding: .8rem .95rem; font-size: .85rem; color: #1e40af; line-height: 1.5;
    }
    .ad-info-note strong { color: #1e3a8a; }

    .ad-section-flow { border-color: #bbf7d0; background: #f0fdf4; }
    .ad-flow-steps { display: flex; flex-direction: column; gap: .7rem; }
    .ad-flow-step { display: flex; align-items: flex-start; gap: .7rem; }
    .ad-flow-num {
        flex-shrink: 0; width: 26px; height: 26px; border-radius: 50%;
        background: #16a34a; color: #fff; font-size: .78rem; font-weight: 700;
        display: flex; align-items: center; justify-content: center;
    }
    .ad-flow-step div:last-child { display: flex; flex-direction: column; font-size: .85rem; }
    .ad-flow-step strong { color: var(--text-dark, #1f2937); }
    .ad-flow-step span { color: var(--text-light, #6b7280); font-size: .78rem; }
</style>
@endpush
