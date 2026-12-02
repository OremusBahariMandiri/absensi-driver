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

            <!-- Informasi Pekerjaan -->
            <div class="alert alert-info mb-4">
                <h5 class="alert-heading"><i class="fas fa-briefcase me-1"></i> Informasi Pekerjaan</h5>
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Layanan:</strong> {{ $pekerjaan->layanan->nama_layanan ?? 'N/A' }}</p>
                        <p class="mb-1"><strong>Kendaraan:</strong> {{ $pekerjaan->kendaraan->nopol_kend ?? 'N/A' }} ({{ $pekerjaan->kendaraan->merk_kend ?? '' }})</p>
                        <p class="mb-0"><strong>Keterangan:</strong> {{ $pekerjaan->ket_kegiatan }}</p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <p class="mb-1"><strong>Waktu Mulai:</strong> {{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('d-m-Y H:i') : 'N/A' }}</p>
                        <p class="mb-1"><strong>Lokasi Awal:</strong> {{ $pekerjaan->lok_mul_keg ?? '-' }}</p>
                        <p class="mb-0"><strong>Status:</strong> <span class="badge bg-warning">Aktif</span></p>
                    </div>
                </div>
            </div>

            <form action="{{ route('pekerjaan.complete', $pekerjaan->id) }}" method="POST" enctype="multipart/form-data"
    data-kendaraan-id="{{ $pekerjaan->kendaraan->id ?? '' }}"
    data-jenis-spedo="{{ $pekerjaan->kendaraan->jenis_spedo ?? 'digital' }}"
    data-kapasitas-bbm="{{ $pekerjaan->kendaraan->kapasitas_bbm ?? 50 }}"
    data-bbm-info-url="{{ route('kendaraan.bbm-info', $pekerjaan->kendaraan->id ?? 0) }}">
                @csrf
                @method('PUT')

                {{-- ===== BAGIAN DATA AWAL KENDARAAN ===== --}}
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <i class="fas fa-car me-1"></i> Kondisi Awal Kendaraan <small>(saat berangkat)</small>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="km_awal_kend" class="form-label">Kilometer Awal <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control @error('km_awal_kend') is-invalid @enderror"
                                        id="km_awal_kend" name="km_awal_kend" value="{{ old('km_awal_kend') }}" step="0.1" required>
                                    <span class="input-group-text">km</span>
                                </div>
                                @error('km_awal_kend')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">BBM Awal <span class="text-danger">*</span></label>
                                <!-- Hidden input stores percentage 0-100 -->
                                <input type="hidden" id="bbm_awal" name="bbm_awal" value="{{ old('bbm_awal', 50) }}" required>
                                @error('bbm_awal')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <!-- Gauge rendered by JS -->
                                <div id="gauge-awal-container" class="bbm-gauge-container">
                                    <div class="gauge-loading text-muted small"><i class="fas fa-spinner fa-spin me-1"></i>Memuat gauge...</div>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="kebersihan_awal_kend" class="form-label">Kebersihan Awal <span class="text-danger">*</span></label>
                                <select class="form-select @error('kebersihan_awal_kend') is-invalid @enderror" id="kebersihan_awal_kend" name="kebersihan_awal_kend" required>
                                    <option value="" selected disabled>-- Pilih --</option>
                                    <option value="SANGAT BERSIH" {{ old('kebersihan_awal_kend') == 'SANGAT BERSIH' ? 'selected' : '' }}>SANGAT BERSIH</option>
                                    <option value="BERSIH" {{ old('kebersihan_awal_kend') == 'BERSIH' ? 'selected' : '' }}>BERSIH</option>
                                    <option value="NORMAL" {{ old('kebersihan_awal_kend') == 'NORMAL' ? 'selected' : '' }}>NORMAL</option>
                                    <option value="KOTOR" {{ old('kebersihan_awal_kend') == 'KOTOR' ? 'selected' : '' }}>KOTOR</option>
                                    <option value="SANGAT KOTOR" {{ old('kebersihan_awal_kend') == 'SANGAT KOTOR' ? 'selected' : '' }}>SANGAT KOTOR</option>
                                </select>
                                @error('kebersihan_awal_kend')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="saldo_awal_etoll" class="form-label">Saldo Awal E-Toll <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control @error('saldo_awal_etoll') is-invalid @enderror"
                                        id="saldo_awal_etoll" name="saldo_awal_etoll" value="{{ old('saldo_awal_etoll') }}" required>
                                </div>
                                @error('saldo_awal_etoll')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="saldo_kas_awal" class="form-label">Saldo Kas Awal <small class="text-muted">(opsional)</small></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control @error('saldo_kas_awal') is-invalid @enderror"
                                        id="saldo_kas_awal" name="saldo_kas_awal" value="{{ old('saldo_kas_awal') }}">
                                </div>
                                @error('saldo_kas_awal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="catatan_awal_keg" class="form-label">Catatan Awal <small class="text-muted">(opsional)</small></label>
                                <input type="text" class="form-control" id="catatan_awal_keg" name="catatan_awal_keg" value="{{ old('catatan_awal_keg') }}">
                            </div>
                        </div>

                        <!-- Foto Awal -->
                        <div class="row mt-2">
                            <div class="col-12 mb-1"><small class="text-muted fw-bold">Foto Dokumentasi Awal (opsional)</small></div>
                            <div class="col-md-4 mb-3">
                                <label for="foto_abs_msk_1" class="form-label">Foto Kendaraan</label>
                                <input type="file" class="form-control" id="foto_abs_msk_1" name="foto_abs_msk_1" accept="image/*" capture="camera">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="foto_abs_msk_2" class="form-label">Foto Saldo E-Toll</label>
                                <input type="file" class="form-control" id="foto_abs_msk_2" name="foto_abs_msk_2" accept="image/*" capture="camera">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="foto_abs_msk_3" class="form-label">Foto Odometer</label>
                                <input type="file" class="form-control" id="foto_abs_msk_3" name="foto_abs_msk_3" accept="image/*" capture="camera">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ===== BAGIAN DATA AKHIR KENDARAAN ===== --}}
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <i class="fas fa-flag-checkered me-1"></i> Kondisi Akhir Kendaraan <small>(saat selesai)</small>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="km_akhir_kend" class="form-label">Kilometer Akhir <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control @error('km_akhir_kend') is-invalid @enderror"
                                        id="km_akhir_kend" name="km_akhir_kend" value="{{ old('km_akhir_kend') }}" step="0.1" required>
                                    <span class="input-group-text">km</span>
                                </div>
                                @error('km_akhir_kend')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">BBM Akhir <span class="text-danger">*</span></label>
                                <input type="hidden" id="bbm_akhir" name="bbm_akhir" value="{{ old('bbm_akhir', 50) }}" required>
                                @error('bbm_akhir')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <div id="gauge-akhir-container" class="bbm-gauge-container">
                                    <div class="gauge-loading text-muted small"><i class="fas fa-spinner fa-spin me-1"></i>Memuat gauge...</div>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="kebersihan_akhir_kend" class="form-label">Kebersihan Akhir <span class="text-danger">*</span></label>
                                <select class="form-select @error('kebersihan_akhir_kend') is-invalid @enderror" id="kebersihan_akhir_kend" name="kebersihan_akhir_kend" required>
                                    <option value="" selected disabled>-- Pilih --</option>
                                    <option value="SANGAT BERSIH" {{ old('kebersihan_akhir_kend') == 'SANGAT BERSIH' ? 'selected' : '' }}>SANGAT BERSIH</option>
                                    <option value="BERSIH" {{ old('kebersihan_akhir_kend') == 'BERSIH' ? 'selected' : '' }}>BERSIH</option>
                                    <option value="NORMAL" {{ old('kebersihan_akhir_kend') == 'NORMAL' ? 'selected' : '' }}>NORMAL</option>
                                    <option value="KOTOR" {{ old('kebersihan_akhir_kend') == 'KOTOR' ? 'selected' : '' }}>KOTOR</option>
                                    <option value="SANGAT KOTOR" {{ old('kebersihan_akhir_kend') == 'SANGAT KOTOR' ? 'selected' : '' }}>SANGAT KOTOR</option>
                                </select>
                                @error('kebersihan_akhir_kend')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="saldo_akhir_etoll" class="form-label">Saldo Akhir E-Toll <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control @error('saldo_akhir_etoll') is-invalid @enderror"
                                        id="saldo_akhir_etoll" name="saldo_akhir_etoll" value="{{ old('saldo_akhir_etoll') }}" required>
                                </div>
                                @error('saldo_akhir_etoll')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="saldo_kas_akhir" class="form-label">Saldo Kas Akhir <small class="text-muted">(opsional)</small></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control @error('saldo_kas_akhir') is-invalid @enderror"
                                        id="saldo_kas_akhir" name="saldo_kas_akhir" value="{{ old('saldo_kas_akhir') }}">
                                </div>
                                @error('saldo_kas_akhir')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="lok_sel_keg" class="form-label">Lokasi Akhir <small class="text-muted">(opsional)</small></label>
                                <input type="text" class="form-control @error('lok_sel_keg') is-invalid @enderror"
                                    id="lok_sel_keg" name="lok_sel_keg" value="{{ old('lok_sel_keg') }}" placeholder="Contoh: Rumah Pak Albert">
                                @error('lok_sel_keg')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="catatan_akhir_keg" class="form-label">Catatan Akhir <small class="text-muted">(opsional)</small></label>
                                <textarea class="form-control" id="catatan_akhir_keg" name="catatan_akhir_keg" rows="2">{{ old('catatan_akhir_keg') }}</textarea>
                            </div>
                        </div>

                        <!-- Ringkasan otomatis -->
                        <div class="alert alert-light border mt-2 mb-3" id="summary-box" style="display:none;">
                            <strong>Ringkasan Penggunaan:</strong>
                            <div class="row mt-2">
                                <div class="col-md-3"><small class="text-muted">Jarak Tempuh:</small><br><span id="km_usage" class="fw-bold">--</span></div>
                                <div class="col-md-3"><small class="text-muted">Konsumsi BBM:</small><br><span id="bbm_usage" class="fw-bold text-warning">--</span></div>
                                <div class="col-md-3"><small class="text-muted">Penggunaan E-Toll:</small><br><span id="etoll_usage" class="fw-bold">--</span></div>
                                <div class="col-md-3"><small class="text-muted">Penggunaan Kas:</small><br><span id="kas_usage" class="fw-bold">--</span></div>
                            </div>
                        </div>

                        <!-- Foto Akhir -->
                        <div class="row mt-2">
                            <div class="col-12 mb-1"><small class="text-muted fw-bold">Foto Dokumentasi Akhir (opsional)</small></div>
                            <div class="col-md-4 mb-3">
                                <label for="foto_abs_plg_1" class="form-label">Foto Kendaraan</label>
                                <input type="file" class="form-control" id="foto_abs_plg_1" name="foto_abs_plg_1" accept="image/*" capture="camera">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="foto_abs_plg_2" class="form-label">Foto Saldo E-Toll</label>
                                <input type="file" class="form-control" id="foto_abs_plg_2" name="foto_abs_plg_2" accept="image/*" capture="camera">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="foto_abs_plg_3" class="form-label">Foto Odometer</label>
                                <input type="file" class="form-control" id="foto_abs_plg_3" name="foto_abs_plg_3" accept="image/*" capture="camera">
                            </div>
                        </div>

                        <!-- Waktu selesai otomatis -->
                        <div class="alert alert-secondary mb-0">
                            <i class="fas fa-clock me-1"></i> Waktu selesai akan dicatat otomatis saat Anda menekan tombol selesaikan.
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('pekerjaan.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-check-circle me-1"></i> Selesaikan Pekerjaan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<style>
/* ---- BBM Gauge common ---- */
.bbm-gauge-container { user-select: none; }

/* ---- Digital gauge ---- */
.gauge-digital { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 8px 0; }
.gauge-digital .gauge-bar-track {
    width: 48px; height: 160px;
    background: #1a1a2e;
    border-radius: 8px;
    border: 2px solid #334155;
    position: relative;
    overflow: hidden;
    cursor: pointer;
}
.gauge-digital .gauge-bar-fill {
    position: absolute; bottom: 0; left: 0; right: 0;
    background: linear-gradient(to top, #ef4444, #f59e0b, #22c55e);
    border-radius: 0 0 6px 6px;
    transition: height 0.2s;
}
.gauge-digital .gauge-bar-track .gauge-labels {
    position: absolute; top: 0; left: 0; right: 0; bottom: 0;
    display: flex; flex-direction: column; justify-content: space-between;
    padding: 4px 0; pointer-events: none;
}
.gauge-digital .gauge-labels span {
    font-size: 10px; color: rgba(255,255,255,0.6);
    text-align: center; line-height: 1; font-weight: 600;
}
.gauge-digital .gauge-drag-handle {
    position: absolute; left: -6px; right: -6px; height: 6px;
    background: #fff; border-radius: 3px; cursor: grab; z-index: 2;
    box-shadow: 0 0 6px rgba(255,255,255,0.8);
}
.gauge-digital .gauge-drag-handle:active { cursor: grabbing; }
.gauge-digital .gauge-value-label {
    font-size: 13px; font-weight: 700; color: #1e293b;
    background: #f1f5f9; border-radius: 6px; padding: 2px 10px;
}
.gauge-digital .gauge-liter-label { font-size: 11px; color: #64748b; }

/* ---- Analog gauge (needle) ---- */
.gauge-analog { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 4px 0; }
.gauge-analog svg { overflow: visible; cursor: pointer; }
.gauge-analog .gauge-value-label {
    font-size: 13px; font-weight: 700; color: #1e293b;
    background: #f1f5f9; border-radius: 6px; padding: 2px 10px;
}
.gauge-analog .gauge-liter-label { font-size: 11px; color: #64748b; }
</style>

<script>
/* ======================================================
   BBM Gauge Widget — works for both digital and analog
   ====================================================== */

const BBM = {
    jenis: 'digital',
    kapasitas: 50,

    init(jenis, kapasitas) {
        this.jenis = jenis;
        this.kapasitas = parseFloat(kapasitas) || 50;
        this.renderGauge('awal', parseInt($('#bbm_awal').val()) || 50);
        this.renderGauge('akhir', parseInt($('#bbm_akhir').val()) || 50);
    },

    pctToLabel(pct) {
        if (pct <= 2)  return 'Kosong (E)';
        if (pct <= 15) return '1/8';
        if (pct <= 30) return '1/4';
        if (pct <= 45) return '3/8';
        if (pct <= 55) return '1/2';
        if (pct <= 68) return '5/8';
        if (pct <= 80) return '3/4';
        if (pct <= 92) return '7/8';
        return 'Full (F)';
    },

    pctToLiters(pct) {
        return ((pct / 100) * this.kapasitas).toFixed(1);
    },

    renderGauge(which, initPct) {
        const container = document.getElementById('gauge-' + which + '-container');
        if (!container) return;
        if (this.jenis === 'jarum') {
            this._renderAnalog(container, which, initPct);
        } else {
            this._renderDigital(container, which, initPct);
        }
    },

    _updateHidden(which, pct) {
        $('#bbm_' + which).val(pct);
        calculateUsage();
    },

    /* ── Digital bar gauge ──────────────────────────────── */
    _renderDigital(container, which, initPct) {
        container.innerHTML = `
        <div class="gauge-digital" id="dg-${which}">
            <div class="gauge-bar-track" id="dg-track-${which}">
                <div class="gauge-bar-fill" id="dg-fill-${which}" style="height:${initPct}%"></div>
                <div class="gauge-drag-handle" id="dg-handle-${which}" style="bottom:calc(${initPct}% - 3px)"></div>
                <div class="gauge-labels">
                    <span>F</span><span>3/4</span><span>1/2</span><span>1/4</span><span>E</span>
                </div>
            </div>
            <div class="gauge-value-label" id="dg-label-${which}">${this.pctToLabel(initPct)}</div>
            <div class="gauge-liter-label" id="dg-liter-${which}">≈ ${this.pctToLiters(initPct)} L</div>
        </div>`;

        const track  = document.getElementById('dg-track-' + which);
        const fill   = document.getElementById('dg-fill-' + which);
        const handle = document.getElementById('dg-handle-' + which);
        let dragging = false;

        const updateFromY = (clientY) => {
            const rect = track.getBoundingClientRect();
            let pct = Math.round(((rect.bottom - clientY) / rect.height) * 100);
            pct = Math.max(0, Math.min(100, pct));
            fill.style.height = pct + '%';
            handle.style.bottom = 'calc(' + pct + '% - 3px)';
            document.getElementById('dg-label-' + which).textContent = this.pctToLabel(pct);
            document.getElementById('dg-liter-' + which).textContent = '≈ ' + this.pctToLiters(pct) + ' L';
            this._updateHidden(which, pct);
        };

        // Drag on handle
        handle.addEventListener('mousedown', (e) => { dragging = true; e.preventDefault(); });
        handle.addEventListener('touchstart', (e) => { dragging = true; }, { passive: true });
        document.addEventListener('mousemove', (e) => { if (dragging) updateFromY(e.clientY); });
        document.addEventListener('touchmove', (e) => { if (dragging) updateFromY(e.touches[0].clientY); }, { passive: true });
        document.addEventListener('mouseup',  () => { dragging = false; });
        document.addEventListener('touchend', () => { dragging = false; });
        // Click anywhere on track
        track.addEventListener('click', (e) => { if (!dragging) updateFromY(e.clientY); });
    },

    /* ── Analog needle gauge ────────────────────────────── */
    _renderAnalog(container, which, initPct) {
        const W = 220, H = 130;
        const cx = 110, cy = 112, r = 88;
        //
        // Gauge tidur (arch / setengah lingkaran ATAS):
        //   E = kiri  (deg = -180°) → titik (cx-r, cy)
        //   F = kanan (deg =    0°) → titik (cx+r, cy)
        //   Puncak arch di deg = -90° → titik (cx, cy-r) [atas di SVG]
        //
        // Kunci SVG: sweep=1 (CW di layar) dari kiri ke kanan → lewat ATAS → arch ✓
        //            sweep=0 dari kiri ke kanan → lewat BAWAH → U (salah)
        //
        // atan2 untuk titik di ATAS cy → bernilai negatif [-180..0] ✓ cocok dengan deg range
        //
        const startDeg = -180, endDeg = 0;

        const degToXY = (deg) => {
            const rad = (deg * Math.PI) / 180;
            return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) };
        };

        // Arch: kiri → kanan, sweep=1 (lewat atas)
        const arcPath = () =>
            `M ${cx - r} ${cy} A ${r} ${r} 0 1 1 ${cx + r} ${cy}`;

        const needleDeg = (pct) => startDeg + (pct / 100) * (endDeg - startDeg);
        const needlePath = (pct) => {
            const deg = needleDeg(pct);
            const rad = (deg * Math.PI) / 180;
            const tip   = { x: cx + (r - 10) * Math.cos(rad), y: cy + (r - 10) * Math.sin(rad) };
            const base1 = { x: cx + 7 * Math.cos(rad + Math.PI/2), y: cy + 7 * Math.sin(rad + Math.PI/2) };
            const base2 = { x: cx + 7 * Math.cos(rad - Math.PI/2), y: cy + 7 * Math.sin(rad - Math.PI/2) };
            return `M ${base1.x} ${base1.y} L ${tip.x} ${tip.y} L ${base2.x} ${base2.y} Z`;
        };

        // Zone arcs: harus sweep=1 agar searah arch (semua zona <50% → large=0)
        const zonePath = (fromPct, toPct) => {
            const s = degToXY(needleDeg(fromPct));
            const e = degToXY(needleDeg(toPct));
            return `M ${s.x} ${s.y} A ${r} ${r} 0 0 1 ${e.x} ${e.y}`;
        };

        const ePos = degToXY(startDeg); // (cx-r, cy) = kiri bawah
        const fPos = degToXY(endDeg);   // (cx+r, cy) = kanan bawah

        container.innerHTML = `
        <div class="gauge-analog" id="ag-${which}">
            <svg width="${W}" height="${H}" id="ag-svg-${which}" viewBox="0 0 ${W} ${H}">
                <!-- Background arch -->
                <path d="${arcPath()}" fill="none" stroke="#e2e8f0" stroke-width="14" stroke-linecap="round"/>
                <!-- Zone: merah E=0..25 -->
                <path d="${zonePath(0,25)}"   fill="none" stroke="#ef4444" stroke-width="14" stroke-linecap="round" opacity="0.85"/>
                <!-- Zone: kuning 25..60 -->
                <path d="${zonePath(25,60)}"  fill="none" stroke="#f59e0b" stroke-width="14" stroke-linecap="round" opacity="0.85"/>
                <!-- Zone: hijau 60..100 -->
                <path d="${zonePath(60,100)}" fill="none" stroke="#22c55e" stroke-width="14" stroke-linecap="round" opacity="0.85"/>
                <!-- Label E (kiri bawah) -->
                <text x="${ePos.x + 2}" y="${ePos.y + 16}" font-size="12" fill="#ef4444" font-weight="700" text-anchor="middle">E</text>
                <!-- Label F (kanan bawah) -->
                <text x="${fPos.x - 2}" y="${fPos.y + 16}" font-size="12" fill="#22c55e" font-weight="700" text-anchor="middle">F</text>
                <!-- Jarum -->
                <path d="${needlePath(initPct)}" id="ag-needle-${which}" fill="#1e293b"/>
                <circle cx="${cx}" cy="${cy}" r="7" fill="#334155"/>
                <circle cx="${cx}" cy="${cy}" r="3" fill="#94a3b8"/>
            </svg>
            <div class="gauge-value-label" id="ag-label-${which}">${this.pctToLabel(initPct)}</div>
            <div class="gauge-liter-label" id="ag-liter-${which}">≈ ${this.pctToLiters(initPct)} L</div>
        </div>`;

        const svg    = document.getElementById('ag-svg-' + which);
        const needle = document.getElementById('ag-needle-' + which);
        let dragging = false;

        const updateFromXY = (clientX, clientY) => {
            const rect = svg.getBoundingClientRect();
            const scaleX = W / rect.width;
            const scaleY = H / rect.height;
            const svgX = (clientX - rect.left) * scaleX;
            const svgY = (clientY - rect.top)  * scaleY;
            // Titik di ATAS cy → atan2 negatif [-180..0] ✓ sesuai startDeg..endDeg
            let angle = Math.atan2(svgY - cy, svgX - cx) * 180 / Math.PI;
            // Drag di BAWAH cy (angle > 0) → snap ke ujung terdekat
            if (angle > 0) angle = (svgX < cx) ? -180 : 0;
            const clamped = Math.max(startDeg, Math.min(endDeg, angle));
            let pct = Math.round(((clamped - startDeg) / (endDeg - startDeg)) * 100);
            pct = Math.max(0, Math.min(100, pct));
            needle.setAttribute('d', needlePath(pct));
            document.getElementById('ag-label-' + which).textContent = this.pctToLabel(pct);
            document.getElementById('ag-liter-' + which).textContent  = '≈ ' + this.pctToLiters(pct) + ' L';
            this._updateHidden(which, pct);
        };

        svg.addEventListener('mousedown', (e) => { dragging = true; updateFromXY(e.clientX, e.clientY); });
        svg.addEventListener('touchstart', (e) => { dragging = true; updateFromXY(e.touches[0].clientX, e.touches[0].clientY); }, { passive: true });
        document.addEventListener('mousemove', (e) => { if (dragging) updateFromXY(e.clientX, e.clientY); });
        document.addEventListener('touchmove', (e) => { if (dragging) updateFromXY(e.touches[0].clientX, e.touches[0].clientY); }, { passive: true });
        document.addEventListener('mouseup',  () => { dragging = false; });
        document.addEventListener('touchend', () => { dragging = false; });
    }
};

function calculateUsage() {
    var kmAwal   = parseFloat($('#km_awal_kend').val()) || 0;
    var kmAkhir  = parseFloat($('#km_akhir_kend').val()) || 0;
    var etollAwal  = parseFloat($('#saldo_awal_etoll').val()) || 0;
    var etollAkhir = parseFloat($('#saldo_akhir_etoll').val()) || 0;
    var kasAwal  = parseFloat($('#saldo_kas_awal').val()) || 0;
    var kasAkhir = parseFloat($('#saldo_kas_akhir').val()) || 0;
    var bbmAwal  = parseFloat($('#bbm_awal').val()) || 0;
    var bbmAkhir = parseFloat($('#bbm_akhir').val()) || 0;

    if (kmAwal > 0 && kmAkhir > 0) {
        var kmDiff = kmAkhir - kmAwal;
        $('#km_usage').text(kmDiff >= 0 ? kmDiff.toFixed(1) + ' km' : 'Periksa kembali');

        // BBM consumption in liters
        var kapasitas = BBM.kapasitas;
        var bbmDiffLiter = ((bbmAwal - bbmAkhir) / 100) * kapasitas;
        if (bbmDiffLiter > 0) {
            $('#bbm_usage').text('≈ ' + bbmDiffLiter.toFixed(1) + ' L');
        } else if (bbmDiffLiter < 0) {
            $('#bbm_usage').text('Diisi +' + Math.abs(bbmDiffLiter).toFixed(1) + ' L');
        } else {
            $('#bbm_usage').text('Tidak ada perubahan');
        }

        var etollDiff = etollAwal - etollAkhir;
        $('#etoll_usage').text('Rp ' + etollDiff.toLocaleString('id-ID'));

        var kasDiff = kasAwal - kasAkhir;
        $('#kas_usage').text(kasAwal > 0 ? 'Rp ' + kasDiff.toLocaleString('id-ID') : '-');

        $('#summary-box').show();
    }
}

$(document).ready(function() {
    // Read vehicle BBM config from the form data attributes
    var $form = $('form[data-jenis-spedo]');
    var jenis    = $form.data('jenis-spedo')   || 'digital';
    var kapasitas = $form.data('kapasitas-bbm') || 50;

    try {
        BBM.init(jenis, kapasitas);
    } catch(e) {
        console.error('[BBM Gauge] Init error:', e);
        // Fallback: show simple range input
        ['awal','akhir'].forEach(function(w) {
            var c = document.getElementById('gauge-' + w + '-container');
            if (!c) return;
            var inp = document.createElement('input');
            inp.type = 'range'; inp.min = 0; inp.max = 100; inp.className = 'form-range';
            inp.value = document.getElementById('bbm_' + w).value || 50;
            inp.addEventListener('input', function() {
                document.getElementById('bbm_' + w).value = inp.value;
                calculateUsage();
            });
            c.innerHTML = '';
            c.appendChild(inp);
        });
    }

    $('#km_awal_kend, #km_akhir_kend, #saldo_awal_etoll, #saldo_akhir_etoll, #saldo_kas_awal, #saldo_kas_akhir').on('input', calculateUsage);
});
</script>
@endpush
