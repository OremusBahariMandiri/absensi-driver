@extends('layouts.app')

@section('content')
<div class="ad-page ad-page-wide">

    {{-- ===== Header ===== --}}
    <div class="ad-header">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('pekerjaan.show', $pekerjaan->id) }}" class="ad-icon-btn" title="Kembali">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="ad-title" style="font-size:1.3rem;">Edit Laporan Harian</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 ad-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('pekerjaan.show', $pekerjaan->id) }}">Laporan</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    {{-- Alert --}}
    @foreach(['success','error','info'] as $t)
    @if(session($t))
    <div class="alert alert-{{ $t === 'error' ? 'danger' : $t }} alert-dismissible fade show ad-alert" role="alert">
        {{ session($t) }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @endforeach
    @if($errors->any())
    <div class="alert alert-danger ad-alert">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
    @endif

    {{-- ===== INFO LAPORAN ===== --}}
    <div class="ad-section mb-3">
        <div class="ad-section-header">
            <h2><i class="fas fa-edit me-2 text-primary"></i>Edit Info Laporan</h2>
        </div>

        <div class="d-flex align-items-start gap-2 mb-3" style="font-size:.82rem;" >
            <i class="fas fa-info-circle text-primary mt-1"></i>
            <div class="text-muted">
                Tanggal/jam mulai, lokasi awal, dan catatan bisa diubah di sini.
                Kegiatan dikelola langsung di halaman detail laporan.
            </div>
        </div>

        <form action="{{ route('pekerjaan.update', $pekerjaan->id) }}" method="POST">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold">Tanggal Kegiatan</label>
                    <input type="text" class="form-control bg-light" readonly disabled
                        value="{{ $pekerjaan->absensiDriver->wktu_mul_abs->translatedFormat('d F Y') }}">
                    <div class="form-text"><i class="fas fa-lock me-1"></i>Mengikuti tanggal absensi berangkat, tidak bisa diubah.</div>
                </div>
                <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold">Jam Mulai Kegiatan <span class="text-danger">*</span></label>
                    <input type="time" class="form-control" name="wktu_mul_keg_jam"
                        id="wktu_mul_keg_jam"
                        value="{{ old('wktu_mul_keg_jam', optional($pekerjaan->wktu_mul_keg)->format('H:i')) }}"
                        required>
                </div>
                <div class="col-12 col-sm-6">
                    <label class="form-label fw-semibold">Lokasi Awal Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="lok_mul_keg"
                        value="{{ old('lok_mul_keg', $pekerjaan->lok_mul_keg) }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Catatan Awal <small class="text-muted fw-normal">(opsional)</small></label>
                    <textarea class="form-control" name="catatan_awal_keg" rows="2">{{ old('catatan_awal_keg', $pekerjaan->catatan_awal_keg) }}</textarea>
                </div>
            </div>

            <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-4 pt-3 border-top">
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
@endsection

@push('styles')
<style>
    .ad-page { padding: 0 .25rem 2rem; max-width: 900px; margin: 0 auto; }
    .ad-page-wide { max-width: 1100px; }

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
    .ad-icon-btn-danger { background: #fee2e2; color: #b91c1c; }

    .ad-section { background: #fff; border-radius: 18px; border: 1px solid var(--border-color, #e5e7eb);
        box-shadow: 0 2px 10px rgba(17,24,39,.05); padding: 1.1rem 1.1rem 1.25rem; }
    .ad-section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: .9rem; flex-wrap: wrap; gap: .5rem; }
    .ad-section-header h2 { font-size: 1.02rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0; }

    .ad-link-btn {
        display: inline-flex; align-items: center; padding: .5rem 1rem; border-radius: 999px;
        background: var(--primary-blue, #2563eb); color: #fff; font-weight: 600; font-size: .85rem;
        text-decoration: none; border: none; cursor: pointer;
    }
    .ad-link-btn:hover { color: #fff; opacity: .92; }
    .ad-link-btn-soft { background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb); }
</style>
@endpush
