@extends('layouts.app')

@section('content')
<div class="container-fluid px-2 px-md-4">
    <h1 class="mt-3 mt-md-4 fs-3 fs-md-2">Detail Laporan Harian</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('absensi.index') }}">Absensi Driver</a></li>
        <li class="breadcrumb-item active">Detail Absensi</li>
    </ol>

    @php
        $mulaiAbs   = $absensi->wktu_mul_abs;
        $selesaiAbs = $absensi->wktu_sel_abs;

        $totalMenit    = $selesaiAbs ? $selesaiAbs->diffInMinutes($mulaiAbs) : null;
        $totalJam      = $totalMenit !== null ? floor($totalMenit / 60) : null;
        $sisaMenit     = $totalMenit !== null ? ($totalMenit % 60) : null;
        $normalMenit   = $totalMenit !== null ? min($totalMenit, 600) : 0;
        $lemburMenit   = $totalMenit !== null ? max(0, $totalMenit - 600) : 0;
        $normalJam     = floor($normalMenit / 60);
        $normalSisa    = $normalMenit % 60;
        $lemburJam     = floor($lemburMenit / 60);
        $lemburSisa    = $lemburMenit % 60;

        $unfinishedJobs = $absensi->pekerjaanDriver()->whereNull('wktu_sel_keg')->count();
        $hasJobs        = $absensi->pekerjaanDriver()->count() > 0;
    @endphp

    {{-- ================================================================
         SECTION 1 — Informasi Absensi
    ================================================================ --}}
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="fas fa-id-card me-1"></i> Informasi Absensi</span>
            @if($selesaiAbs)
                <span class="text-success fw-semibold small"><i class="fas fa-circle fa-xs me-1"></i> Selesai</span>
            @else
                <span class="text-warning fw-semibold small"><i class="fas fa-circle fa-xs me-1"></i> Aktif / Sedang Berjalan</span>
            @endif
        </div>
        <div class="card-body">

            {{-- Baris info singkat --}}
            <div class="row g-3 mb-3">
                <div class="col-sm-4">
                    <div class="text-muted small mb-1">Driver</div>
                    <div class="fw-semibold">{{ $absensi->user->nama_kry ?? 'N/A' }}</div>
                </div>
                <div class="col-sm-4">
                    <div class="text-muted small mb-1">Tanggal</div>
                    <div class="fw-semibold">{{ $mulaiAbs->format('d-m-Y') }}</div>
                </div>
                <div class="col-sm-4">
                    <div class="text-muted small mb-1">Jumlah Pekerjaan</div>
                    <div class="fw-semibold">{{ $absensi->pekerjaanDriver->count() }} pekerjaan</div>
                </div>
            </div>

            {{-- Tabel waktu masuk / pulang / durasi --}}
            <div class="table-responsive" style="max-width:520px;">
                <table class="table table-bordered table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center">Waktu Masuk</th>
                            <th class="text-center">Waktu Pulang</th>
                            <th class="text-center">Total Durasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="text-center fw-semibold text-success" style="font-size:1.05rem;">
                                {{ $mulaiAbs->format('H:i') }}
                                @if($absensi->maps_url_mul)
                                    <div><a href="{{ $absensi->maps_url_mul }}" target="_blank" class="small fw-normal"><i class="fas fa-map-marker-alt me-1"></i>Lokasi</a></div>
                                @endif
                            </td>
                            <td class="text-center fw-semibold {{ $selesaiAbs ? 'text-danger' : 'text-muted' }}" style="font-size:1.05rem;">
                                {{ $selesaiAbs ? $selesaiAbs->format('H:i') : '—' }}
                                @if($absensi->maps_url_sel)
                                    <div><a href="{{ $absensi->maps_url_sel }}" target="_blank" class="small fw-normal"><i class="fas fa-map-marker-alt me-1"></i>Lokasi</a></div>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($totalMenit !== null)
                                    <span class="fw-semibold">{{ $totalJam }}j {{ $sisaMenit }}m</span>
                                    <div class="text-muted" style="font-size:0.8rem;">
                                        {{ $normalJam }}j {{ $normalSisa }}m normal
                                        @if($lemburMenit > 0)
                                            + <span class="text-danger">{{ $lemburJam }}j {{ $lemburSisa }}m lembur</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted">Belum selesai</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>
        <div class="card-footer d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('absensi.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
            @if($absensi->id_kode_a01 === auth()->user()->id_kode || in_array(auth()->user()->role, ['admin', 'superadmin']))
            <a href="{{ route('absensi.edit', $absensi->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-pen me-1"></i> Edit Waktu Absensi
            </a>
            @endif
            @if(!$selesaiAbs)
            <a href="{{ route('absensi.create') }}" class="btn btn-danger btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i> Absen Pulang
            </a>
            <small class="text-muted">Absen pulang dilakukan di halaman "Absensi Hari Ini"</small>
            @else
                @include('absensi-driver.partials.laporan-badge', ['absensi' => $absensi])
            @endif
        </div>
    </div>

    {{-- ================================================================
         SECTION 2 — Laporan Kegiatan (pekerjaan driver untuk sesi ini)
    ================================================================ --}}
    @php
        $laporan        = $absensi->pekerjaanDriver->first();
        $laporanSelesai = $laporan && $laporan->wktu_sel_keg;
        $isOwnerShow    = $absensi->id_kode_a01 === auth()->user()->id_kode;
        $isAdminShow    = in_array(auth()->user()->role, ['admin', 'superadmin']);
        $canManageKeg   = $isOwnerShow || $isAdminShow;
        $statusLap      = $absensi->status_laporan;
        $terlambatKeg   = !$isAdminShow && $statusLap === 'terlambat';
    @endphp
    <div class="card mb-4 {{ $statusLap === 'terlambat' ? 'border-danger' : '' }}">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="fas fa-clipboard-list me-1"></i> Laporan Kegiatan</span>
            @if($laporan)
            <a href="{{ route('pekerjaan.show', $laporan->id) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-external-link-alt me-1"></i> Buka Laporan Lengkap
            </a>
            @endif
        </div>
        <div class="card-body">

            @if($statusLap === 'terlambat')
                <div class="alert alert-danger mb-3">
                    <i class="fas fa-ban me-1"></i>
                    Batas waktu 2 hari untuk melengkapi laporan ini sudah lewat.
                    @if($isAdminShow)
                        Anda login sebagai admin sehingga tetap bisa mengelola laporan ini.
                    @else
                        Hubungi admin untuk bantuan.
                    @endif
                </div>
            @elseif($statusLap === 'menunggu')
                <div class="alert alert-warning small mb-3">
                    <i class="fas fa-hourglass-half me-1"></i>
                    Lengkapi laporan ini sebelum
                    <strong>{{ $absensi->batas_laporan->format('d-m-Y H:i') }}</strong>
                    (maks. 2 hari setelah absen pulang).
                </div>
            @endif

            @if(!$laporan)
                <p class="text-muted small mb-3">
                    Buka laporan kegiatan untuk sesi absensi ini, lalu tambahkan kegiatan (kendaraan &amp; layanan)
                    satu per satu. Data kendaraan (KM, BBM, e-toll, foto) diisi saat laporan diselesaikan.
                </p>
                @if($canManageKeg && !$terlambatKeg)
                <form action="{{ route('pekerjaan.store') }}" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Waktu Mulai <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" name="wktu_mul_keg"
                                value="{{ old('wktu_mul_keg', $absensi->wktu_mul_abs->format('Y-m-d\\TH:i')) }}" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold">Lokasi Awal <small class="text-muted fw-normal">(opsional)</small></label>
                            <input type="text" class="form-control" name="lok_mul_keg" value="{{ old('lok_mul_keg') }}" placeholder="Kantor / Depo">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Catatan Awal <small class="text-muted fw-normal">(opsional)</small></label>
                            <textarea class="form-control" name="catatan_awal_keg" rows="2">{{ old('catatan_awal_keg') }}</textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-folder-open me-1"></i> Buka Laporan
                            </button>
                        </div>
                    </div>
                </form>
                @endif

            @elseif(!$laporanSelesai)
                @if($laporan->kegiatan->isEmpty())
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-inbox fa-2x mb-2 d-block opacity-25"></i>
                        Belum ada kegiatan. Tambahkan kegiatan pertama di bawah.
                    </div>
                @else
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width:40px;">No</th>
                                <th>Kendaraan</th>
                                <th>Layanan</th>
                                <th>Keterangan</th>
                                <th class="text-center">Jenis</th>
                                @if($canManageKeg)
                                <th class="text-center" style="width:80px;"></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($laporan->kegiatan as $i => $keg)
                            <tr>
                                <td class="text-center small text-muted">{{ $i + 1 }}</td>
                                <td class="small">
                                    <div class="fw-semibold">{{ $keg->kendaraan?->nopol_kend ?? '-' }}</div>
                                    <div class="text-muted" style="font-size:.75rem;">{{ $keg->kendaraan?->merk_kend }}</div>
                                </td>
                                <td class="small">{{ $keg->layanan?->nama_layanan ?? '-' }}</td>
                                <td class="small text-muted">{{ $keg->ket_kegiatan }}</td>
                                <td class="text-center">
                                    @if($keg->is_jalan_dinas)
                                        <span class="small fw-semibold" style="color:#d97706;">● Dinas</span>
                                    @else
                                        <span class="small text-secondary">—</span>
                                    @endif
                                </td>
                                @if($canManageKeg)
                                <td class="text-center text-nowrap">
                                    @if(!$terlambatKeg)
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-1"
                                        data-bs-toggle="modal" data-bs-target="#editKegiatanModal{{ $keg->id }}" title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    @endif
                                    @if($isAdminShow)
                                    <form action="{{ route('pekerjaan.kegiatan.destroy', [$laporan->id, $keg->id]) }}"
                                          method="POST" class="d-inline" onsubmit="return confirm('Hapus kegiatan ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm py-0 px-1" title="Hapus (admin)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </td>
                                @endif
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Modal edit per kegiatan --}}
                @foreach($laporan->kegiatan as $keg)
                <div class="modal fade" id="editKegiatanModal{{ $keg->id }}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><i class="fas fa-pen me-1"></i> Edit Kegiatan</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form action="{{ route('pekerjaan.kegiatan.update', [$laporan->id, $keg->id]) }}" method="POST">
                                @csrf @method('PUT')
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="form-label fw-semibold">Kendaraan <span class="text-danger">*</span></label>
                                            <select class="form-select" name="id_kode_a03" required>
                                                @foreach($kendaraans as $k)
                                                <option value="{{ $k->id_kode }}" @selected($k->id_kode === $keg->id_kode_a03)>
                                                    {{ $k->nopol_kend }} - {{ $k->merk_kend }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-semibold">Layanan <span class="text-danger">*</span></label>
                                            <select class="form-select" name="id_kode_a04" required>
                                                @foreach($layanans as $l)
                                                <option value="{{ $l->id_kode }}" @selected($l->id_kode === $keg->id_kode_a04)>
                                                    {{ $l->nama_layanan }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-semibold">Keterangan <span class="text-danger">*</span></label>
                                            <textarea class="form-control" name="ket_kegiatan" rows="2" required>{{ $keg->ket_kegiatan }}</textarea>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" role="switch"
                                                    id="edit_jalan_dinas_{{ $keg->id }}" name="is_jalan_dinas" value="1"
                                                    @checked($keg->is_jalan_dinas)>
                                                <label class="form-check-label" for="edit_jalan_dinas_{{ $keg->id }}">
                                                    <i class="fas fa-road me-1 text-warning"></i> Ini adalah Jalan Dinas
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endforeach
                @endif

                @if($canManageKeg && !$terlambatKeg)
                <div class="card bg-light border-0 mb-3">
                    <div class="card-body p-3">
                        <h6 class="fw-semibold small text-uppercase text-muted mb-2">
                            <i class="fas fa-plus-circle me-1"></i> Tambah Kegiatan
                        </h6>
                        <form action="{{ route('pekerjaan.kegiatan.store', $laporan->id) }}" method="POST">
                            @csrf
                            <div class="row g-2">
                                <div class="col-12 col-sm-6">
                                    <select class="form-select form-select-sm" name="id_kode_a03" required>
                                        <option value="" disabled selected>-- Kendaraan --</option>
                                        @foreach($kendaraans as $k)
                                        <option value="{{ $k->id_kode }}">{{ $k->nopol_kend }} - {{ $k->merk_kend }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <select class="form-select form-select-sm" name="id_kode_a04" required>
                                        <option value="" disabled selected>-- Layanan --</option>
                                        @foreach($layanans as $l)
                                        <option value="{{ $l->id_kode }}">{{ $l->nama_layanan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <textarea class="form-control form-control-sm" name="ket_kegiatan" rows="2" required
                                        placeholder="Deskripsi kegiatan / tujuan perjalanan"></textarea>
                                </div>
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                            id="show_jalan_dinas" name="is_jalan_dinas" value="1">
                                        <label class="form-check-label small" for="show_jalan_dinas">
                                            <i class="fas fa-road me-1 text-warning"></i> Ini adalah Jalan Dinas
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="fas fa-plus me-1"></i> Tambahkan Kegiatan
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                @if($laporan->kegiatan->isNotEmpty())
                <a href="{{ route('pekerjaan.complete_view', $laporan->id) }}" class="btn btn-warning w-100 fw-semibold">
                    <i class="fas fa-check-circle me-1"></i> Selesaikan Laporan & Isi Data Kendaraan
                </a>
                @endif
                @endif

            @else
                <div class="alert alert-success mb-0">
                    <i class="fas fa-check-circle me-1"></i>
                    Laporan kegiatan untuk sesi absensi ini sudah <strong>lengkap</strong>.
                    @if($laporan->share_url)
                        <a href="{{ $laporan->share_url }}" target="_blank" class="ms-2">Lihat link publik</a>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- ================================================================
         SECTION 3 — Ringkasan Kendaraan
    ================================================================ --}}
    @if($laporan && $laporanSelesai && $laporan->kondisiKendaraan->isNotEmpty())
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-car me-1"></i> Ringkasan Penggunaan Kendaraan
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm mb-0 align-middle">
                    <thead>
                        <tr class="text-center">
                            <th rowspan="2" class="align-middle table-primary" style="min-width:36px;">No</th>
                            <th rowspan="2" class="align-middle table-primary" style="min-width:120px;">Kendaraan</th>
                            <th colspan="3" style="background:#dcfce7; border-bottom:0;">Odometer (km)</th>
                            <th colspan="3" style="background:#fef9c3; border-bottom:0;">E-Toll (Rp)</th>
                            <th colspan="3" style="background:#ffe4e6; border-bottom:0;">Kas (Rp)</th>
                        </tr>
                        <tr class="text-center small">
                            <th style="background:#f0fdf4;">Awal</th>
                            <th style="background:#f0fdf4;">Akhir</th>
                            <th style="background:#f0fdf4; font-weight:700;">Jarak Tempuh</th>

                            <th style="background:#fefce8;">Awal</th>
                            <th style="background:#fefce8;">Akhir</th>
                            <th style="background:#fefce8; font-weight:700;">Terpakai</th>

                            <th style="background:#fff1f2;">Awal</th>
                            <th style="background:#fff1f2;">Akhir</th>
                            <th style="background:#fff1f2; font-weight:700;">Terpakai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($laporan->kondisiKendaraan as $i => $kk)
                        @php
                            $kmSel  = ($kk->km_awal !== null && $kk->km_akhir !== null) ? max(0, $kk->km_akhir - $kk->km_awal) : null;
                            $ePakai = ($kk->saldo_awal_etoll !== null && $kk->saldo_akhir_etoll !== null) ? max(0, $kk->saldo_awal_etoll - $kk->saldo_akhir_etoll) : null;
                            $kPakai = ($kk->saldo_kas_awal !== null && $kk->saldo_kas_akhir !== null) ? max(0, $kk->saldo_kas_awal - $kk->saldo_kas_akhir) : null;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td>
                                <div class="fw-semibold small">{{ $kk->kendaraan->nopol_kend ?? 'N/A' }}</div>
                                <div class="text-muted" style="font-size:.75rem;">{{ $kk->kendaraan->merk_kend ?? '' }}</div>
                            </td>
                            <td class="text-center small">{{ $kk->km_awal !== null ? number_format($kk->km_awal, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small">{{ $kk->km_akhir !== null ? number_format($kk->km_akhir, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small fw-bold text-primary">{{ $kmSel !== null ? number_format($kmSel, 0, ',', '.') . ' km' : '—' }}</td>

                            <td class="text-center small">{{ $kk->saldo_awal_etoll !== null ? number_format($kk->saldo_awal_etoll, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small">{{ $kk->saldo_akhir_etoll !== null ? number_format($kk->saldo_akhir_etoll, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small fw-bold text-warning">{{ $ePakai !== null ? 'Rp '.number_format($ePakai, 0, ',', '.') : '—' }}</td>

                            <td class="text-center small">{{ $kk->saldo_kas_awal !== null ? number_format($kk->saldo_kas_awal, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small">{{ $kk->saldo_kas_akhir !== null ? number_format($kk->saldo_kas_akhir, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small fw-bold text-danger">{{ $kPakai !== null ? 'Rp '.number_format($kPakai, 0, ',', '.') : '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

@endsection

@push('styles')
<style>
    .chip {
        display: inline-flex; align-items: center; padding: .28rem .7rem; border-radius: 999px;
        font-size: .75rem; font-weight: 600; white-space: nowrap;
    }
    .chip-sm { padding: .18rem .55rem; font-size: .7rem; }
    .chip-lg { padding: .4rem .9rem; font-size: .8rem; }
    .chip-success { background: #dcfce7; color: #15803d; }
    .chip-warning { background: #fef3c7; color: #b45309; }
    .chip-danger  { background: #fee2e2; color: #b91c1c; }
    .chip-muted   { background: #f1f5f9; color: #64748b; }
</style>
@endpush

@push('scripts')
<script>
    (function () {
        function renderCountdowns() {
            document.querySelectorAll('.countdown-badge').forEach(function (el) {
                var deadline = new Date(el.getAttribute('data-deadline')).getTime();
                var diff = deadline - Date.now();

                if (diff <= 0) {
                    el.textContent = 'Lewat Tempo';
                    el.classList.remove('chip-warning');
                    el.classList.add('chip-danger');
                    return;
                }

                var d = Math.floor(diff / 86400000);
                var h = Math.floor((diff % 86400000) / 3600000);
                var m = Math.floor((diff % 3600000) / 60000);
                var s = Math.floor((diff % 60000) / 1000);

                var label = 'Sisa ';
                if (d > 0) label += d + 'h ' + h + 'j';
                else if (h > 0) label += h + 'j ' + m + 'm';
                else label += m + 'm ' + s + 'd';

                el.textContent = label;

                if (diff < 6 * 3600000) {
                    el.classList.remove('chip-warning');
                    el.classList.add('chip-danger');
                }
            });
        }
        renderCountdowns();
        setInterval(renderCountdowns, 1000);
    })();
</script>
@endpush
