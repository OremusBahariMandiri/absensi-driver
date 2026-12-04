@extends('layouts.app')

@section('content')
<div class="ap-page">

    <div class="ap-header">
        <div>
            <h1 class="ap-title">Ubah Pengajuan Approval</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 ap-breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('approval.index') }}">Pengajuan Approval</a></li>
                    <li class="breadcrumb-item active">Ubah</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('approval.show', $pengajuan->id_kode) }}" class="ap-back">
            <i class="fas fa-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>

    @if($errors->any())
    <div class="alert alert-danger ap-alert">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
    @endif

    <div class="ap-edit-note">
        <i class="fas fa-circle-info me-1"></i>
        Mengubah periode akan menghitung ulang data laporan (snapshot) dari data absensi terbaru.
        Driver pengajuan tidak bisa diganti di sini &mdash; kalau driver-nya salah, hapus pengajuan ini dan buat yang baru.
    </div>

    @if($pengajuan->tahap->contains(fn ($t) => $t->status !== 'menunggu'))
    <div class="ap-edit-note ap-edit-note-danger">
        <i class="fas fa-triangle-exclamation me-1"></i>
        Pengajuan ini sudah ada tahap yang diproses (disetujui/ditolak &amp; TTE sudah terbit).
        Kalau disimpan, <strong>semua tahap akan direset ke "Menunggu"</strong> (TTE lama dihapus) dan approval berjalan ulang dari Driver untuk data yang sudah diperbarui ini.
    </div>
    @endif

    <form action="{{ route('approval.update', $pengajuan->id_kode) }}" method="POST">
        @csrf
        @method('PUT')

        {{-- ===== DRIVER & PERIODE ===== --}}
        <div class="ap-section mb-3">
            <div class="ap-section-header">
                <h2><span class="ap-step-no">1</span> Driver &amp; Periode</h2>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">Nama Pengajuan</label>
                    <input type="text" name="nama_pengajuan" class="form-control"
                        value="{{ old('nama_pengajuan', $pengajuan->nama_pengajuan) }}" placeholder="Contoh: Presensi Desember 2026 - Budi Santoso">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">Driver</label>
                    <input type="text" class="form-control" value="{{ $pengajuan->driver->nama_kry ?? $pengajuan->data_snapshot['driver_nama'] ?? '-' }}" disabled>
                </div>
            </div>

            <div class="mt-3">
                <label class="form-label fw-semibold small text-secondary d-block mb-2">Periode <span class="text-danger">*</span></label>
                <div class="ap-toggle-group mb-2">
                    <label class="ap-toggle active" id="lblBulan">
                        <input type="radio" name="mode_periode" value="bulan" checked onchange="togglePeriode()"> Bulan/Tahun
                    </label>
                    <label class="ap-toggle" id="lblRentang">
                        <input type="radio" name="mode_periode" value="rentang" onchange="togglePeriode()"> Rentang Tanggal
                    </label>
                </div>

                @php
                    $periodeAwalC = \Carbon\Carbon::parse($pengajuan->periode_awal);
                @endphp
                <div id="wrapBulan" class="d-flex gap-2 flex-wrap">
                    <select name="bulan" class="form-select" style="max-width:200px">
                        @foreach(range(1,12) as $m)
                        <option value="{{ $m }}" {{ old('bulan', $periodeAwalC->month) == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                        </option>
                        @endforeach
                    </select>
                    <select name="tahun" class="form-select" style="max-width:140px">
                        @foreach(range(now()->year - 2, now()->year) as $y)
                        <option value="{{ $y }}" {{ old('tahun', $periodeAwalC->year) == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="wrapRentang" class="d-flex gap-2 flex-wrap d-none">
                    <input type="date" name="start_date" class="form-control" style="max-width:200px" value="{{ old('start_date', $pengajuan->periode_awal) }}">
                    <span class="align-self-center text-muted">s/d</span>
                    <input type="date" name="end_date" class="form-control" style="max-width:200px" value="{{ old('end_date', $pengajuan->periode_akhir) }}">
                </div>
            </div>

            <div class="mt-3">
                <label class="form-label fw-semibold small text-secondary d-block mb-2">Jenis Waktu yang Ditampilkan</label>
                <div class="d-flex gap-4 flex-wrap">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="tampilkan_absensi" value="1" id="jenis_absensi"
                            {{ old('tampilkan_absensi', $pengajuan->data_snapshot['tampilkan_absensi'] ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="jenis_absensi">Absensi (check-in / check-out)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="tampilkan_kegiatan" value="1" id="jenis_kegiatan"
                            {{ old('tampilkan_kegiatan', $pengajuan->data_snapshot['tampilkan_kegiatan'] ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="jenis_kegiatan">Kegiatan (mulai / selesai kerja)</label>
                    </div>
                </div>
                <div class="form-text">
                    Kalau cuma salah satu dicentang, baris jenis yang lain tidak akan ditampilkan sama sekali di tabel.
                </div>
            </div>
        </div>

        {{-- ===== ALUR TAHAP ===== --}}
        <div class="ap-section mb-3">
            <div class="ap-section-header">
                <h2><span class="ap-step-no">2</span> Alur Tahap Approval</h2>
            </div>
            <div class="ap-flow-hint mb-3">
                <i class="fas fa-circle-info me-1"></i>
                Approval berjalan berurutan: <strong>Driver &rarr; General Affair &rarr; Manajer Kesekretariatan</strong>.
                Tahap berikutnya baru aktif setelah tahap sebelumnya menyetujui.
            </div>

            {{-- TAHAP 1 --}}
            <div class="ap-stage-card">
                <div class="ap-stage-num ap-stage-blue">1</div>
                <div class="ap-stage-body">
                    <div class="ap-stage-title">Driver</div>
                    <div class="ap-stage-desc">Otomatis mengikuti driver pengajuan ini.</div>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="sembunyikan_nominal_driver" value="1" id="sn_driver"
                            {{ old('sembunyikan_nominal_driver', $tahapDriver->sembunyikan_nominal ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="sn_driver">
                            <i class="fas fa-eye-slash me-1 text-muted"></i>Sembunyikan nominal Upah Lembur/Dinas dari Driver
                        </label>
                    </div>
                </div>
            </div>

            {{-- TAHAP 2 --}}
            <div class="ap-stage-card">
                <div class="ap-stage-num ap-stage-cyan">2</div>
                <div class="ap-stage-body">
                    <div class="ap-stage-title">General Affair <span class="text-danger">*</span></div>
                    <select name="approver_ga" class="form-select form-select-sm mt-2" required>
                        <option value="">— Pilih Approver —</option>
                        @foreach($calonApprover as $u)
                        <option value="{{ $u->id_kode }}" {{ old('approver_ga', $tahapGa->id_kode_user ?? null) == $u->id_kode ? 'selected' : '' }}>
                            {{ $u->nama_kry }} @if($u->jabatan_kry) &middot; {{ $u->jabatan_kry }} @endif
                        </option>
                        @endforeach
                    </select>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="sembunyikan_nominal_ga" value="1" id="sn_ga"
                            {{ old('sembunyikan_nominal_ga', $tahapGa->sembunyikan_nominal ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="sn_ga">
                            <i class="fas fa-eye-slash me-1 text-muted"></i>Sembunyikan nominal Upah Lembur/Dinas dari General Affair
                        </label>
                    </div>
                </div>
            </div>

            {{-- TAHAP 3 --}}
            <div class="ap-stage-card">
                <div class="ap-stage-num ap-stage-green">3</div>
                <div class="ap-stage-body">
                    <div class="ap-stage-title">Manajer Kesekretariatan <span class="text-danger">*</span></div>
                    <select name="approver_manajer" class="form-select form-select-sm mt-2" required>
                        <option value="">— Pilih Approver —</option>
                        @foreach($calonApprover as $u)
                        <option value="{{ $u->id_kode }}" {{ old('approver_manajer', $tahapManajer->id_kode_user ?? null) == $u->id_kode ? 'selected' : '' }}>
                            {{ $u->nama_kry }} @if($u->jabatan_kry) &middot; {{ $u->jabatan_kry }} @endif
                        </option>
                        @endforeach
                    </select>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="sembunyikan_nominal_manajer" value="1" id="sn_manajer"
                            {{ old('sembunyikan_nominal_manajer', $tahapManajer->sembunyikan_nominal ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="sn_manajer">
                            <i class="fas fa-eye-slash me-1 text-muted"></i>Sembunyikan nominal Upah Lembur/Dinas dari Manajer Kesekretariatan
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('approval.show', $pengajuan->id_kode) }}" class="btn btn-light border">Batal</a>
            <button type="submit" class="ap-cta border-0">
                <i class="fas fa-save"></i>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>
</div>
@endsection

@push('styles')
<style>
    .ap-page { padding: 0 .25rem 2rem; width: 100%; max-width: 100%; margin: 0 auto; }

    .ap-header {
        display: flex; flex-wrap: wrap; gap: .75rem;
        justify-content: space-between; align-items: center;
        margin: 1rem 0 1.25rem;
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
    }
    .ap-title { font-size: 1.4rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0 0 .1rem; }
    .ap-breadcrumb { font-size: .85rem; }
    .ap-alert { border-radius: 14px; border: none; margin-bottom: 1rem; }

    .ap-edit-note {
        background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px;
        padding: .7rem .9rem; font-size: .83rem; color: #92400e; margin-bottom: 1rem;
    }
    .ap-edit-note-danger { background: #fef2f2; border-color: #fecaca; color: #991b1b; }

    .ap-back {
        display: inline-flex; align-items: center; gap: .4rem;
        padding: .5rem 1rem; border-radius: 999px; font-weight: 600; font-size: .85rem;
        background: #f1f5f9; color: #475569; text-decoration: none;
    }
    .ap-back:hover { background: #e2e8f0; color: #334155; }

    .ap-cta {
        display: inline-flex; align-items: center; gap: .5rem;
        padding: .7rem 1.3rem; border-radius: 999px; font-weight: 600; font-size: .9rem;
        color: #fff; text-decoration: none; box-shadow: 0 6px 16px rgba(37,99,235,.25);
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    }

    .ap-section { background: #fff; border-radius: 18px; border: 1px solid var(--border-color, #e5e7eb);
        box-shadow: 0 2px 10px rgba(17,24,39,.05); padding: 1.25rem; }
    .ap-section-header h2 { font-size: 1rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0 0 1rem;
        display: flex; align-items: center; gap: .6rem; }
    .ap-step-no {
        width: 26px; height: 26px; border-radius: 50%; background: #eff6ff; color: #2563eb;
        display: inline-flex; align-items: center; justify-content: center; font-size: .8rem; font-weight: 700;
    }

    .ap-toggle-group { display: inline-flex; background: #f1f5f9; border-radius: 999px; padding: 3px; }
    .ap-toggle {
        padding: .45rem 1rem; border-radius: 999px; font-size: .83rem; font-weight: 600;
        color: #64748b; cursor: pointer; margin: 0; transition: all .15s ease;
    }
    .ap-toggle input { display: none; }
    .ap-toggle.active { background: #fff; color: #1f2937; box-shadow: 0 1px 4px rgba(0,0,0,.08); }

    .ap-flow-hint {
        background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px;
        padding: .7rem .9rem; font-size: .83rem; color: #1e40af;
    }

    .ap-stage-card {
        display: flex; gap: .9rem; padding: .9rem; border: 1px solid var(--border-color, #e5e7eb);
        border-radius: 14px; margin-bottom: .75rem; background: #fcfcfd;
    }
    .ap-stage-card:last-child { margin-bottom: 0; }
    .ap-stage-num {
        width: 32px; height: 32px; min-width: 32px; border-radius: 50%; color: #fff; font-weight: 700;
        display: flex; align-items: center; justify-content: center; font-size: .9rem;
    }
    .ap-stage-blue  { background: linear-gradient(135deg, #60a5fa, #2563eb); }
    .ap-stage-cyan  { background: linear-gradient(135deg, #22d3ee, #0891b2); }
    .ap-stage-green { background: linear-gradient(135deg, #4ade80, #16a34a); }
    .ap-stage-body { flex: 1; min-width: 0; }
    .ap-stage-title { font-weight: 700; font-size: .92rem; color: var(--text-dark, #1f2937); }
    .ap-stage-desc { font-size: .8rem; color: var(--text-light, #6b7280); margin-top: 2px; }
</style>
@endpush

@push('scripts')
<script>
function togglePeriode() {
    var mode = document.querySelector('input[name="mode_periode"]:checked').value;
    document.getElementById('wrapBulan').classList.toggle('d-none', mode !== 'bulan');
    document.getElementById('wrapRentang').classList.toggle('d-none', mode !== 'rentang');
    document.getElementById('lblBulan').classList.toggle('active', mode === 'bulan');
    document.getElementById('lblRentang').classList.toggle('active', mode === 'rentang');
}
</script>
@endpush
