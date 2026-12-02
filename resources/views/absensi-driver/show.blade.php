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
                            </td>
                            <td class="text-center fw-semibold {{ $selesaiAbs ? 'text-danger' : 'text-muted' }}" style="font-size:1.05rem;">
                                {{ $selesaiAbs ? $selesaiAbs->format('H:i') : '—' }}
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
        <div class="card-footer d-flex flex-wrap gap-2">
            <a href="{{ route('absensi.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
            @if(!$selesaiAbs && $hasJobs && $unfinishedJobs == 0)
            <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#manualTimeModal">
                <i class="fas fa-sign-out-alt me-1"></i> Absen Pulang
            </button>
            @endif
        </div>
    </div>

    {{-- ================================================================
         SECTION 2 — Daftar Pekerjaan
    ================================================================ --}}
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="fas fa-list me-1"></i> Daftar Pekerjaan</span>
            @if(!$selesaiAbs)
            <a href="{{ route('pekerjaan.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-1"></i> Tambah Pekerjaan
            </a>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm mb-0 align-middle">
                    <thead>
                        {{-- Baris header grup --}}
                        <tr class="text-center">
                            <th rowspan="2" class="align-middle table-primary" style="min-width:36px;">No</th>
                            <th rowspan="2" class="align-middle table-primary" style="min-width:110px;">Kendaraan</th>
                            <th rowspan="2" class="align-middle table-primary" style="min-width:140px;">Kegiatan</th>
                            <th colspan="3" style="background:#dbeafe; border-bottom:0;">Waktu</th>
                            <th colspan="3" style="background:#dcfce7; border-bottom:0;">Odometer (km)</th>
                            <th colspan="3" style="background:#fef9c3; border-bottom:0;">E-Toll (Rp)</th>
                            <th colspan="3" style="background:#ffe4e6; border-bottom:0;">Kas (Rp)</th>
                            <th rowspan="2" class="align-middle table-primary text-center" style="min-width:70px;">Status</th>
                            <th rowspan="2" class="align-middle table-primary text-center" style="min-width:70px;">Aksi</th>
                        </tr>
                        {{-- Baris header kolom detail --}}
                        <tr class="text-center small">
                            <th style="background:#eff6ff;">Mulai</th>
                            <th style="background:#eff6ff;">Selesai</th>
                            <th style="background:#eff6ff;">Durasi</th>

                            <th style="background:#f0fdf4;">Awal</th>
                            <th style="background:#f0fdf4;">Akhir</th>
                            <th style="background:#f0fdf4; font-weight:700;">Selisih</th>

                            <th style="background:#fefce8;">Awal</th>
                            <th style="background:#fefce8;">Akhir</th>
                            <th style="background:#fefce8; font-weight:700;">Terpakai</th>

                            <th style="background:#fff1f2;">Awal</th>
                            <th style="background:#fff1f2;">Akhir</th>
                            <th style="background:#fff1f2; font-weight:700;">Terpakai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($absensi->pekerjaanDriver as $index => $pekerjaan)
                        @php
                            $mulKeg  = $pekerjaan->wktu_mul_keg;
                            $selKeg  = $pekerjaan->wktu_sel_keg;
                            $durMin  = ($mulKeg && $selKeg) ? $selKeg->diffInMinutes($mulKeg) : null;
                            $durJ    = $durMin !== null ? floor($durMin / 60) : null;
                            $durM    = $durMin !== null ? ($durMin % 60) : null;

                            $kmAwal   = $pekerjaan->km_awal_kend;
                            $kmAkhir  = $pekerjaan->km_akhir_kend;
                            $kmSel    = ($kmAwal !== null && $kmAkhir !== null) ? max(0, $kmAkhir - $kmAwal) : null;

                            $eAwal    = $pekerjaan->saldo_awal_etoll;
                            $eAkhir   = $pekerjaan->saldo_akhir_etoll;
                            $ePakai   = ($eAwal !== null && $eAkhir !== null) ? max(0, $eAwal - $eAkhir) : null;

                            $kAwal    = $pekerjaan->saldo_kas_awal;
                            $kAkhir   = $pekerjaan->saldo_kas_akhir;
                            $kPakai   = ($kAwal !== null && $kAkhir !== null) ? max(0, $kAwal - $kAkhir) : null;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>
                                @php $kend = $pekerjaan->kendaraanUnik->first(); @endphp
                                <div class="fw-semibold small">{{ $kend->nopol_kend ?? 'N/A' }}</div>
                                <div class="text-muted" style="font-size:.75rem;">{{ $kend->merk_kend ?? '' }}</div>
                            </td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($pekerjaan->ket_kegiatan, 40) }}</td>

                            {{-- Waktu --}}
                            <td class="text-center small">{{ $mulKeg ? $mulKeg->format('H:i') : '—' }}</td>
                            <td class="text-center small">{{ $selKeg ? $selKeg->format('H:i') : '—' }}</td>
                            <td class="text-center small">
                                @if($durMin !== null) {{ $durJ }}j {{ $durM }}m @else — @endif
                            </td>

                            {{-- Odometer --}}
                            <td class="text-center small">{{ $kmAwal !== null ? number_format($kmAwal, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small">{{ $kmAkhir !== null ? number_format($kmAkhir, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small fw-semibold {{ $kmSel ? 'text-primary' : 'text-muted' }}">
                                {{ $kmSel !== null ? number_format($kmSel, 0, ',', '.') . ' km' : '—' }}
                            </td>

                            {{-- E-Toll --}}
                            <td class="text-center small">{{ $eAwal !== null ? number_format($eAwal, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small">{{ $eAkhir !== null ? number_format($eAkhir, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small fw-semibold {{ $ePakai ? 'text-warning' : 'text-muted' }}">
                                {{ $ePakai !== null ? number_format($ePakai, 0, ',', '.') : '—' }}
                            </td>

                            {{-- Kas --}}
                            <td class="text-center small">{{ $kAwal !== null ? number_format($kAwal, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small">{{ $kAkhir !== null ? number_format($kAkhir, 0, ',', '.') : '—' }}</td>
                            <td class="text-center small fw-semibold {{ $kPakai ? 'text-danger' : 'text-muted' }}">
                                {{ $kPakai !== null ? number_format($kPakai, 0, ',', '.') : '—' }}
                            </td>

                            {{-- Status — teks saja, tanpa badge --}}
                            <td class="text-center small">
                                @if($selKeg)
                                    <span class="text-success fw-semibold">● Selesai</span>
                                @else
                                    <span class="text-warning fw-semibold">● Aktif</span>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td class="text-center">
                                <a href="{{ route('pekerjaan.show', $pekerjaan->id) }}"
                                   class="btn btn-outline-info btn-sm py-0 px-1" title="Lihat">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @if(!$selKeg)
                                <a href="{{ route('pekerjaan.edit', $pekerjaan->id) }}"
                                   class="btn btn-outline-warning btn-sm py-0 px-1 ms-1" title="Selesaikan">
                                    <i class="fas fa-check"></i>
                                </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="16" class="text-center text-muted py-4">
                                <i class="fas fa-inbox me-2"></i>Belum ada data pekerjaan
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ================================================================
         SECTION 3 — Ringkasan Kendaraan
    ================================================================ --}}
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-car me-1"></i> Ringkasan Penggunaan Kendaraan
        </div>
        <div class="card-body p-0">
            @php
            $vehicleSummary = [];
            foreach($absensi->pekerjaanDriver as $pk) {
                if(!$pk->wktu_sel_keg) continue;
                $kendaraan = $pk->kendaraanUnik->first();
                $vid = $kendaraan?->id_kode ?? $pk->id_kode;
                if(!isset($vehicleSummary[$vid])) {
                    $vehicleSummary[$vid] = [
                        'vehicle'       => $kendaraan,
                        'km_awal'       => $pk->km_awal_kend,
                        'km_akhir'      => $pk->km_akhir_kend,
                        'etoll_awal'    => $pk->saldo_awal_etoll,
                        'etoll_akhir'   => $pk->saldo_akhir_etoll,
                        'kas_awal'      => $pk->saldo_kas_awal,
                        'kas_akhir'     => $pk->saldo_kas_akhir,
                        'km_total'      => 0,
                        'etoll_total'   => 0,
                        'kas_total'     => 0,
                        'durasi_total'  => 0,
                    ];
                }
                // Simpan nilai akhir dari pekerjaan terakhir
                $vehicleSummary[$vid]['km_akhir']    = $pk->km_akhir_kend;
                $vehicleSummary[$vid]['etoll_akhir'] = $pk->saldo_akhir_etoll;
                $vehicleSummary[$vid]['kas_akhir']   = $pk->saldo_kas_akhir;
                // Akumulasi
                $vehicleSummary[$vid]['km_total']    += max(0, ($pk->km_akhir_kend ?? 0) - ($pk->km_awal_kend ?? 0));
                $vehicleSummary[$vid]['etoll_total'] += max(0, ($pk->saldo_awal_etoll ?? 0) - ($pk->saldo_akhir_etoll ?? 0));
                $vehicleSummary[$vid]['kas_total']   += max(0, ($pk->saldo_kas_awal ?? 0) - ($pk->saldo_kas_akhir ?? 0));
                $vehicleSummary[$vid]['durasi_total'] += \Carbon\Carbon::parse($pk->wktu_sel_keg)
                                                            ->diffInMinutes(\Carbon\Carbon::parse($pk->wktu_mul_keg));
            }
            @endphp

            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm mb-0 align-middle">
                    <thead>
                        <tr class="text-center">
                            <th rowspan="2" class="align-middle table-primary" style="min-width:36px;">No</th>
                            <th rowspan="2" class="align-middle table-primary" style="min-width:120px;">Kendaraan</th>
                            <th colspan="3" style="background:#dcfce7; border-bottom:0;">Odometer (km)</th>
                            <th colspan="3" style="background:#fef9c3; border-bottom:0;">E-Toll (Rp)</th>
                            <th colspan="3" style="background:#ffe4e6; border-bottom:0;">Kas (Rp)</th>
                            <th rowspan="2" class="align-middle table-primary text-center" style="min-width:90px;">Total Waktu</th>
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
                        @forelse($vehicleSummary as $summary)
                        @php
                            $rH = floor($summary['durasi_total'] / 60);
                            $rM = $summary['durasi_total'] % 60;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-semibold small">{{ $summary['vehicle']->nopol_kend ?? 'N/A' }}</div>
                                <div class="text-muted" style="font-size:.75rem;">{{ $summary['vehicle']->merk_kend ?? '' }}</div>
                            </td>

                            {{-- Odometer --}}
                            <td class="text-center small">{{ $summary['km_awal'] !== null ? number_format($summary['km_awal'], 0, ',', '.') : '—' }}</td>
                            <td class="text-center small">{{ $summary['km_akhir'] !== null ? number_format($summary['km_akhir'], 0, ',', '.') : '—' }}</td>
                            <td class="text-center small fw-bold text-primary">{{ number_format($summary['km_total'], 1, ',', '.') }} km</td>

                            {{-- E-Toll --}}
                            <td class="text-center small">{{ $summary['etoll_awal'] !== null ? number_format($summary['etoll_awal'], 0, ',', '.') : '—' }}</td>
                            <td class="text-center small">{{ $summary['etoll_akhir'] !== null ? number_format($summary['etoll_akhir'], 0, ',', '.') : '—' }}</td>
                            <td class="text-center small fw-bold text-warning">Rp {{ number_format($summary['etoll_total'], 0, ',', '.') }}</td>

                            {{-- Kas --}}
                            <td class="text-center small">{{ $summary['kas_awal'] !== null ? number_format($summary['kas_awal'], 0, ',', '.') : '—' }}</td>
                            <td class="text-center small">{{ $summary['kas_akhir'] !== null ? number_format($summary['kas_akhir'], 0, ',', '.') : '—' }}</td>
                            <td class="text-center small fw-bold text-danger">Rp {{ number_format($summary['kas_total'], 0, ',', '.') }}</td>

                            {{-- Waktu --}}
                            <td class="text-center small fw-semibold">{{ $rH }}j {{ $rM }}m</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="text-center text-muted py-4">
                                <i class="fas fa-inbox me-2"></i>Belum ada data kendaraan selesai
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

{{-- ================================================================
     MODAL — Absen Pulang
================================================================ --}}
<div class="modal fade" id="manualTimeModal" tabindex="-1" aria-labelledby="manualTimeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="manualTimeModalLabel">Input Waktu Absen Pulang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('absensi.clockOut', $absensi->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Masukkan tanggal dan waktu secara manual untuk mencatat waktu absen pulang.
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="manual_date" class="form-label">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="manual_date" name="manual_date"
                                   value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label for="manual_time" class="form-label">Jam <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="manual_time" name="manual_time"
                                   value="{{ date('H:i') }}" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-sign-out-alt me-1"></i> Konfirmasi Absen Pulang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        var now     = new Date();
        var year    = now.getFullYear();
        var month   = String(now.getMonth() + 1).padStart(2, '0');
        var day     = String(now.getDate()).padStart(2, '0');
        var hours   = String(now.getHours()).padStart(2, '0');
        var minutes = String(now.getMinutes()).padStart(2, '0');

        $('#manual_date').val(year + '-' + month + '-' + day);
        $('#manual_time').val(hours + ':' + minutes);
    });
</script>
@endpush
