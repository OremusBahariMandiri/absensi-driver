@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Selesaikan Pekerjaan</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('pekerjaan.index') }}">Pekerjaan Driver</a></li>
        <li class="breadcrumb-item active">Selesaikan Pekerjaan</li>
    </ol>

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-check-circle me-1"></i>
            Formulir Penyelesaian Pekerjaan
        </div>
        <div class="card-body">
            <form action="{{ route('pekerjaan.complete', $pekerjaan->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <!-- Informasi Pekerjaan yang Sedang Aktif -->
                <div class="alert alert-info mb-4">
                    <h5 class="alert-heading">Informasi Pekerjaan</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>ID Pekerjaan:</strong> {{ $pekerjaan->id_kode }}</p>
                            <p><strong>Kendaraan:</strong> {{ $pekerjaan->kendaraan->nopol_kend ?? 'N/A' }} ({{ $pekerjaan->kendaraan->jenis_kend ?? '' }} {{ $pekerjaan->kendaraan->merk_kend ?? '' }})</p>
                            <p><strong>Layanan:</strong> {{ $pekerjaan->layanan->nama_layanan ?? 'N/A' }}</p>
                            <p><strong>Keterangan:</strong> {{ $pekerjaan->ket_kegiatan }}</p>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <p><strong>Lokasi Awal:</strong> {{ $pekerjaan->lok_mul_keg }}</p>
                            <p><strong>Waktu Mulai:</strong> {{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('d-m-Y H:i:s') : 'N/A' }}</p>
                            <p><strong>Status:</strong> <span class="badge bg-warning">Aktif</span></p>
                        </div>
                    </div>
                </div>

                <!-- Manual Time Input Section -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="card mb-3">
                            <div class="card-header bg-success text-white">
                                <i class="fas fa-clock me-1"></i> Waktu Selesai Pekerjaan
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="manual_date" class="form-label">Tanggal <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="manual_date" name="manual_date" value="{{ date('Y-m-d') }}" readonly required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="manual_time" class="form-label">Jam <span class="text-danger">*</span></label>
                                        <input type="time" class="form-control" id="manual_time" name="manual_time" value="{{ date('H:i') }}" required>
                                    </div>
                                </div>
                                <div class="alert alert-info mb-0">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-info-circle me-3 fa-2x"></i>
                                        <div>
                                            <p class="mb-0">Masukkan tanggal dan waktu penyelesaian pekerjaan.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Data Awal Recap -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <i class="fas fa-history me-1"></i> Rekapitulasi Data Awal
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Kilometer Awal:</label>
                                <p class="form-control-plaintext">{{ number_format($pekerjaan->km_awal_kend, 1) }} km</p>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">BBM Awal:</label>
                                <p class="form-control-plaintext">{{ $pekerjaan->bbm_awal }}</p>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Saldo E-Toll Awal:</label>
                                <p class="form-control-plaintext">Rp {{ number_format($pekerjaan->saldo_awal_etoll, 0, ',', '.') }}</p>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Saldo Kas Awal:</label>
                                <p class="form-control-plaintext">Rp {{ number_format($pekerjaan->saldo_kas_awal, 0, ',', '.') }}</p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Kebersihan Awal Kendaraan:</label>
                                <p class="form-control-plaintext">{{ $pekerjaan->kebersihan_awal_kend }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="card mb-3">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-info-circle me-1"></i> Informasi Penyelesaian
                            </div>
                            <div class="card-body">
                                <div class="form-group mb-3">
                                    <label for="lok_sel_keg" class="form-label">Lokasi Selesai Kegiatan <span class="text-danger">*</span></label>
                                    <textarea class="form-control @error('lok_sel_keg') is-invalid @enderror" id="lok_sel_keg" name="lok_sel_keg" rows="3" required>{{ old('lok_sel_keg') }}</textarea>
                                    @error('lok_sel_keg')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-3">
                                    <label for="catatan_akhir_keg" class="form-label">Catatan Akhir Kegiatan</label>
                                    <textarea class="form-control @error('catatan_akhir_keg') is-invalid @enderror" id="catatan_akhir_keg" name="catatan_akhir_keg" rows="3">{{ old('catatan_akhir_keg') }}</textarea>
                                    @error('catatan_akhir_keg')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Usage Stats -->
                                <div class="alert alert-light border mb-0">
                                    <h6 class="alert-heading">Ringkasan Penggunaan:</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <small class="text-muted d-block">Jarak Tempuh:</small>
                                            <span id="km_usage">-- km</span>
                                        </div>
                                        <div class="col-md-4">
                                            <small class="text-muted d-block">Penggunaan E-Toll:</small>
                                            <span id="etoll_usage">Rp --</span>
                                        </div>
                                        <div class="col-md-4">
                                            <small class="text-muted d-block">Penggunaan Kas:</small>
                                            <span id="kas_usage">Rp --</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card mb-3">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-car me-1"></i> Data Kondisi Akhir Kendaraan
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="km_akhir_kend" class="form-label">Kilometer Akhir <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="number" class="form-control @error('km_akhir_kend') is-invalid @enderror" id="km_akhir_kend" name="km_akhir_kend" value="{{ old('km_akhir_kend') }}" step="0.1" min="{{ $pekerjaan->km_awal_kend }}" required>
                                                <span class="input-group-text">km</span>
                                            </div>
                                            @error('km_akhir_kend')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">Min: {{ number_format($pekerjaan->km_awal_kend, 1) }} km</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="bbm_akhir" class="form-label">BBM Akhir <span class="text-danger">*</span></label>
                                            <select class="form-select @error('bbm_akhir') is-invalid @enderror" id="bbm_akhir" name="bbm_akhir" required>
                                                <option value="" selected disabled>-- Pilih BBM --</option>
                                                <option value="Kosong" {{ old('bbm_akhir') == 'Kosong' ? 'selected' : '' }}>Kosong</option>
                                                <option value="1/4" {{ old('bbm_akhir') == '1/4' ? 'selected' : '' }}>1/4</option>
                                                <option value="1/2" {{ old('bbm_akhir') == '1/2' ? 'selected' : '' }}>1/2</option>
                                                <option value="3/4" {{ old('bbm_akhir') == '3/4' ? 'selected' : '' }}>3/4</option>
                                                <option value="Full" {{ old('bbm_akhir') == 'Full' ? 'selected' : '' }}>Full</option>
                                            </select>
                                            @error('bbm_akhir')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="saldo_akhir_etoll" class="form-label">Saldo Akhir E-Toll <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text">Rp</span>
                                                <input type="number" class="form-control @error('saldo_akhir_etoll') is-invalid @enderror" id="saldo_akhir_etoll" name="saldo_akhir_etoll" value="{{ old('saldo_akhir_etoll') }}" required>
                                            </div>
                                            @error('saldo_akhir_etoll')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="saldo_kas_akhir" class="form-label">Saldo Kas Akhir <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text">Rp</span>
                                                <input type="number" class="form-control @error('saldo_kas_akhir') is-invalid @enderror" id="saldo_kas_akhir" name="saldo_kas_akhir" value="{{ old('saldo_kas_akhir') }}" required>
                                            </div>
                                            @error('saldo_kas_akhir')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="kebersihan_akhir_kend" class="form-label">Kebersihan Akhir Kendaraan <span class="text-danger">*</span></label>
                                    <select class="form-select @error('kebersihan_akhir_kend') is-invalid @enderror" id="kebersihan_akhir_kend" name="kebersihan_akhir_kend" required>
                                        <option value="" selected disabled>-- Pilih Kebersihan --</option>
                                        <option value="SANGAT BERSIH" {{ old('kebersihan_akhir_kend') == 'SANGAT BERSIH' ? 'selected' : '' }}>SANGAT BERSIH</option>
                                        <option value="BERSIH" {{ old('kebersihan_akhir_kend') == 'BERSIH' ? 'selected' : '' }}>BERSIH</option>
                                        <option value="NORMAL" {{ old('kebersihan_akhir_kend') == 'NORMAL' ? 'selected' : '' }}>NORMAL</option>
                                        <option value="KOTOR" {{ old('kebersihan_akhir_kend') == 'KOTOR' ? 'selected' : '' }}>KOTOR</option>
                                        <option value="SANGAT KOTOR" {{ old('kebersihan_akhir_kend') == 'SANGAT KOTOR' ? 'selected' : '' }}>SANGAT KOTOR</option>
                                    </select>
                                    @error('kebersihan_akhir_kend')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dokumentasi Akhir -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <i class="fas fa-camera me-1"></i> Foto Dokumentasi Akhir
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label for="foto_abs_plg_1" class="form-label">Foto Kendaraan <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control @error('foto_abs_plg_1') is-invalid @enderror" id="foto_abs_plg_1" name="foto_abs_plg_1" accept="image/*" capture="camera">
                                    @error('foto_abs_plg_1')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label for="foto_abs_plg_2" class="form-label">Foto Saldo E-Tol</label>
                                    <input type="file" class="form-control @error('foto_abs_plg_2') is-invalid @enderror" id="foto_abs_plg_2" name="foto_abs_plg_2" accept="image/*" capture="camera">
                                    @error('foto_abs_plg_2')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label for="foto_abs_plg_3" class="form-label">Foto Odometer</label>
                                    <input type="file" class="form-control @error('foto_abs_plg_3') is-invalid @enderror" id="foto_abs_plg_3" name="foto_abs_plg_3" accept="image/*" capture="camera">
                                    @error('foto_abs_plg_3')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('pekerjaan.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check-circle me-1"></i> Selesaikan Pekerjaan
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
        // Set current date and time in the manual inputs
        var now = new Date();
        var year = now.getFullYear();
        var month = String(now.getMonth() + 1).padStart(2, '0');
        var day = String(now.getDate()).padStart(2, '0');
        var hours = String(now.getHours()).padStart(2, '0');
        var minutes = String(now.getMinutes()).padStart(2, '0');

        // Set default values for date and time inputs
        var dateString = year + '-' + month + '-' + day;
        var timeString = hours + ':' + minutes;

        $('#manual_date').val(dateString);
        $('#manual_time').val(timeString);

        // Add hidden input for km awal
        $('<input>').attr({
            type: 'hidden',
            id: 'km_awal_hidden',
            value: '{{ $pekerjaan->km_awal_kend }}'
        }).appendTo('form');

        // Auto-calculate usage values
        function calculateUsage() {
            var kmAwal = parseFloat('{{ $pekerjaan->km_awal_kend }}') || 0;
            var kmAkhir = parseFloat($('#km_akhir_kend').val()) || 0;
            var kmUsage = kmAkhir - kmAwal;

            if(kmUsage >= 0) {
                $('#km_usage').text(kmUsage.toFixed(1) + ' km');
            } else {
                $('#km_usage').text('Error: Kilometer akhir < kilometer awal');
            }

            var etollAwal = parseFloat('{{ $pekerjaan->saldo_awal_etoll }}') || 0;
            var etollAkhir = parseFloat($('#saldo_akhir_etoll').val()) || 0;
            var etollUsage = etollAwal - etollAkhir;

            if(etollUsage >= 0) {
                $('#etoll_usage').text('Rp ' + etollUsage.toLocaleString('id-ID'));
            } else {
                $('#etoll_usage').text('Rp ' + etollUsage.toLocaleString('id-ID') + ' (isi ulang)');
            }

            var kasAwal = parseFloat('{{ $pekerjaan->saldo_kas_awal }}') || 0;
            var kasAkhir = parseFloat($('#saldo_kas_akhir').val()) || 0;
            var kasUsage = kasAwal - kasAkhir;

            if(kasUsage >= 0) {
                $('#kas_usage').text('Rp ' + kasUsage.toLocaleString('id-ID'));
            } else {
                $('#kas_usage').text('Rp ' + kasUsage.toLocaleString('id-ID') + ' (tambahan)');
            }
        }

        // Add event listeners to calculate usage
        $('#km_akhir_kend, #saldo_akhir_etoll, #saldo_kas_akhir').on('input', calculateUsage);
    });
</script>
@endpush