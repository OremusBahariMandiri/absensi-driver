@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Tambah Data Lembur</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('jam-lembur.index') }}">Data Lembur</a></li>
        <li class="breadcrumb-item active">Tambah</li>
    </ol>

    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-clock me-1"></i> Form Tambah Data Lembur</div>
        <div class="card-body">

            @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
            @endif

            <form action="{{ route('jam-lembur.store') }}" method="POST">
                @csrf
                <input type="hidden" name="id_kode" value="{{ $newId }}">

                {{-- JENIS LEMBUR --}}
                <div class="row mb-4">
                    <label class="col-sm-3 col-form-label fw-semibold">Jenis Lembur <span class="text-danger">*</span></label>
                    <div class="col-sm-9">
                        <div class="d-flex gap-4 flex-wrap pt-2">
                            @foreach(['per_jam' => 'Lembur Per Jam', 'hari_libur' => 'Lembur Hari Libur', 'jalan_dinas' => 'Jalan Dinas'] as $val => $label)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="jenis_lembur"
                                    id="jenis_{{ $val }}" value="{{ $val }}"
                                    {{ old('jenis_lembur', 'per_jam') == $val ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="jenis_{{ $val }}">{{ $label }}</label>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- NAMA --}}
                <div class="row mb-3">
                    <label class="col-sm-3 col-form-label fw-semibold">Nama <span class="text-danger">*</span></label>
                    <div class="col-sm-9">
                        <input type="text" name="nama_lembur" class="form-control @error('nama_lembur') is-invalid @enderror"
                            value="{{ old('nama_lembur') }}" placeholder="Nama konfigurasi lembur" required>
                        @error('nama_lembur')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- SECTION: DURASI (per_jam) --}}
                <div id="section_durasi">
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label fw-semibold">Durasi Dari <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <div class="d-flex align-items-center gap-2">
                                <div class="input-group" style="width:140px">
                                    <input type="number" name="durasi_dari_jam" id="durasi_dari_jam"
                                        class="form-control @error('durasi_dari_jam') is-invalid @enderror"
                                        value="{{ old('durasi_dari_jam', 0) }}" min="0">
                                    <span class="input-group-text">Jam</span>
                                </div>
                                <div class="input-group" style="width:140px">
                                    <input type="number" name="durasi_dari_menit" id="durasi_dari_menit"
                                        class="form-control" value="{{ old('durasi_dari_menit', 0) }}" min="0" max="59">
                                    <span class="input-group-text">Menit</span>
                                </div>
                                <span class="text-muted small" id="preview_dari">= 00:00</span>
                            </div>
                            @error('durasi_dari_jam')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label fw-semibold">Durasi Sampai <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <div class="d-flex align-items-center gap-2">
                                <div class="input-group" style="width:140px">
                                    <input type="number" name="durasi_sampai_jam" id="durasi_sampai_jam"
                                        class="form-control @error('durasi_sampai_jam') is-invalid @enderror"
                                        value="{{ old('durasi_sampai_jam', 1) }}" min="0">
                                    <span class="input-group-text">Jam</span>
                                </div>
                                <div class="input-group" style="width:140px">
                                    <input type="number" name="durasi_sampai_menit" id="durasi_sampai_menit"
                                        class="form-control" value="{{ old('durasi_sampai_menit', 30) }}" min="0" max="59">
                                    <span class="input-group-text">Menit</span>
                                </div>
                                <span class="text-muted small" id="preview_sampai">= 01:30</span>
                            </div>
                            @error('durasi_sampai_jam')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-sm-9 offset-sm-3">
                            <div class="alert alert-info py-2 d-inline-block mb-0">
                                <i class="fas fa-info-circle me-1"></i> Range: <strong id="preview_range">00:00 – 01:30</strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SECTION: HARI BERLAKU (per_jam & hari_libur & jalan_dinas) --}}
                <div id="section_hari" class="row mb-3">
                    <label class="col-sm-3 col-form-label fw-semibold">Hari Berlaku</label>
                    <div class="col-sm-9">
                        <div class="d-flex flex-wrap gap-3 pt-2">
                            @foreach(['senin'=>'Senin','selasa'=>'Selasa','rabu'=>'Rabu','kamis'=>'Kamis','jumat'=>'Jumat','sabtu'=>'Sabtu','minggu'=>'Minggu'] as $val => $label)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="hari_berlaku[]"
                                    id="hari_{{ $val }}" value="{{ $val }}"
                                    {{ in_array($val, old('hari_berlaku', [])) ? 'checked' : '' }}>
                                <label class="form-check-label" for="hari_{{ $val }}">{{ $label }}</label>
                            </div>
                            @endforeach
                            <div class="form-check border-start ps-3 ms-1" id="chk_hari_libur_wrap">
                                <input class="form-check-input" type="checkbox" name="hari_berlaku[]"
                                    id="hari_libur" value="libur"
                                    {{ in_array('libur', old('hari_berlaku', [])) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold text-danger" for="hari_libur">Hari Libur Nasional</label>
                            </div>
                        </div>
                        <div class="form-text">Centang hari-hari yang berlaku untuk jenis lembur ini. Khusus Jalan Dinas, centang "Hari Libur" supaya berlaku di hari libur apa pun (tidak terikat hari tertentu).</div>
                    </div>
                </div>

                {{-- NOMINAL --}}
                <div class="row mb-3">
                    <label class="col-sm-3 col-form-label fw-semibold">Nominal <span class="text-danger">*</span></label>
                    <div class="col-sm-9">
                        <div class="input-group" style="max-width:300px">
                            <span class="input-group-text">Rp</span>
                            <input type="number" name="nominal" class="form-control @error('nominal') is-invalid @enderror"
                                value="{{ old('nominal', 0) }}" min="0" step="1000" required>
                            @error('nominal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                {{-- KETERANGAN --}}
                <div class="row mb-4">
                    <label class="col-sm-3 col-form-label fw-semibold">Keterangan</label>
                    <div class="col-sm-9">
                        <textarea name="keterangan" class="form-control" rows="3"
                            placeholder="Keterangan tambahan (opsional)">{{ old('keterangan') }}</textarea>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-9 offset-sm-3">
                        <a href="{{ route('jam-lembur.index') }}" class="btn btn-secondary me-2">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Simpan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function pad(n) { return String(n).padStart(2,'0'); }

function updateDurasiPreview() {
    var dj = parseInt($('#durasi_dari_jam').val())||0,   dm = parseInt($('#durasi_dari_menit').val())||0;
    var sj = parseInt($('#durasi_sampai_jam').val())||0, sm = parseInt($('#durasi_sampai_menit').val())||0;
    $('#preview_dari').text('= '+pad(dj)+':'+pad(dm));
    $('#preview_sampai').text('= '+pad(sj)+':'+pad(sm));
    $('#preview_range').text(pad(dj)+':'+pad(dm)+' – '+pad(sj)+':'+pad(sm));
}

function toggleSections() {
    var jenis = $('input[name="jenis_lembur"]:checked').val();
    if (jenis === 'per_jam') {
        $('#section_durasi').show();
    } else {
        $('#section_durasi').hide();
    }
}

$('input[name="jenis_lembur"]').on('change', toggleSections);
$('#durasi_dari_jam,#durasi_dari_menit,#durasi_sampai_jam,#durasi_sampai_menit').on('input change', updateDurasiPreview);

$(document).ready(function() {
    toggleSections();
    updateDurasiPreview();
});
</script>
@endpush
