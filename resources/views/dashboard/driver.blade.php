@extends('layouts.app')

@section('content')
<div class="ad-page">

    {{-- ===== Header: sapaan + jam live ===== --}}
    <div class="dd-greet mb-3">
        <div class="dd-greet-text">
            <div class="dd-greet-hello">Halo, {{ explode(' ', Auth::user()->nama_kry)[0] }} 👋</div>
            <div class="dd-greet-sub">{{ Auth::user()->jabatan_kry ?: 'Driver' }} &middot; {{ Auth::user()->wilker_kry }}</div>
        </div>
        <div class="dd-greet-clock">
            <div id="live-clock" class="dd-clock-value">00:00:00</div>
            <div id="live-date" class="dd-clock-date"></div>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show ad-alert" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- ===== Status Absensi (kartu utama) ===== --}}
    <div class="ad-status-card {{ $activeAbsensi ? 'is-danger' : 'is-idle' }} mb-3">
        <div class="ad-status-icon"><i class="fas {{ $activeAbsensi ? 'fa-briefcase' : 'fa-house' }}"></i></div>
        <div class="ad-status-body">
            @if($activeAbsensi)
                <div class="ad-status-title">Sedang Bekerja</div>
                <div class="ad-status-sub">Absen sejak {{ $activeAbsensi->wktu_mul_abs->format('H:i') }}</div>
            @else
                <div class="ad-status-title">Belum Absen</div>
                <div class="ad-status-sub">Yuk mulai hari kerja kamu</div>
            @endif
        </div>
        <div class="ad-status-chip">
            @if($activeAbsensi)
                <a href="{{ route('absensi.create') }}" class="ad-link-btn" style="background:linear-gradient(135deg,#f87171,#dc2626);">
                    <i class="fas fa-sign-out-alt me-1"></i> Pulang
                </a>
            @else
                <a href="{{ route('absensi.create') }}" class="ad-link-btn" style="background:linear-gradient(135deg,#34d399,#16a34a);">
                    <i class="fas fa-sign-in-alt me-1"></i> Absen
                </a>
            @endif
        </div>
    </div>

    {{-- ===== Menu Cepat (shortcut) ===== --}}
    <div class="dd-shortcut-grid mb-3">
        <a href="{{ route('absensi.index') }}" class="dd-shortcut">
            <div class="dd-shortcut-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-fingerprint"></i></div>
            <div class="dd-shortcut-label">Absensi</div>
        </a>
        @if($activeAbsensi)
        <a href="{{ route('pekerjaan.create') }}" class="dd-shortcut">
            <div class="dd-shortcut-icon" style="background:#fef3c7;color:#b45309;"><i class="fas fa-plus"></i></div>
            <div class="dd-shortcut-label">Tambah Pekerjaan</div>
        </a>
        @endif
        <a href="{{ route('pekerjaan.index') }}" class="dd-shortcut">
            <div class="dd-shortcut-icon" style="background:#dcfce7;color:#15803d;"><i class="fas fa-clipboard-list"></i></div>
            <div class="dd-shortcut-label">Laporan Kerja</div>
        </a>
        @auth
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('approval'))
            <a href="{{ route('approval.index') }}" class="dd-shortcut">
                <div class="dd-shortcut-icon" style="background:#ede9fe;color:#6d28d9;"><i class="fas fa-file-signature"></i></div>
                <div class="dd-shortcut-label">Approval</div>
            </a>
            @endif
        @endauth
        <a href="{{ route('setting.index') }}" class="dd-shortcut">
            <div class="dd-shortcut-icon" style="background:#f1f5f9;color:#475569;"><i class="fas fa-gear"></i></div>
            <div class="dd-shortcut-label">Pengaturan</div>
        </a>
    </div>

    {{-- ===== Filter Rentang Tanggal untuk Ringkasan ===== --}}
    <div class="ad-section mb-3">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <div class="fw-semibold"><i class="fas fa-filter me-1 text-muted"></i> Ringkasan Periode</div>
            <button type="button" class="ad-icon-btn" data-bs-toggle="collapse" data-bs-target="#filterRingkasan" title="Ubah periode">
                <i class="fas fa-calendar-days"></i>
            </button>
        </div>
        <div class="collapse" id="filterRingkasan">
            <form method="GET" action="{{ route('dashboarddriver') }}" class="row g-2 mb-2">
                <div class="col-6">
                    <label class="form-label small mb-1">Dari Tanggal</label>
                    <input type="date" name="dari_tanggal" class="form-control form-control-sm" value="{{ $dariTanggal->toDateString() }}">
                </div>
                <div class="col-6">
                    <label class="form-label small mb-1">Sampai Tanggal</label>
                    <input type="date" name="sampai_tanggal" class="form-control form-control-sm" value="{{ $sampaiTanggal->toDateString() }}">
                </div>
                <div class="col-12 d-flex gap-2 mt-1">
                    <button type="submit" class="ad-link-btn justify-content-center flex-fill" style="padding:.45rem .8rem; font-size:.85rem;">
                        <i class="fas fa-check me-1"></i> Terapkan
                    </button>
                    <a href="{{ route('dashboarddriver') }}" class="ad-link-btn ad-link-btn-soft justify-content-center flex-fill" style="padding:.45rem .8rem; font-size:.85rem;">
                        Bulan Ini
                    </a>
                </div>
            </form>
        </div>
        <div class="dd-periode-label">
            <i class="fas fa-calendar me-1"></i>
            {{ $dariTanggal->format('d M Y') }} &ndash; {{ $sampaiTanggal->format('d M Y') }}
        </div>
    </div>

    {{-- ===== Kartu Ringkasan ===== --}}
    <div class="dd-summary-grid mb-3">
        <div class="dd-summary-card" style="--c1:#2563eb;--c2:#1d4ed8;">
            <i class="fas fa-calendar-check dd-summary-icon"></i>
            <div class="dd-summary-value">{{ $ringkasan['hari_kerja'] }}</div>
            <div class="dd-summary-label">Hari Kerja</div>
        </div>
        <div class="dd-summary-card" style="--c1:#7c3aed;--c2:#6d28d9;">
            <i class="fas fa-route dd-summary-icon"></i>
            <div class="dd-summary-value">{{ $ringkasan['total_jalan_dinas'] }}</div>
            <div class="dd-summary-label">Jalan Dinas</div>
        </div>
        <div class="dd-summary-card" style="--c1:#16a34a;--c2:#15803d;">
            <i class="fas fa-road dd-summary-icon"></i>
            <div class="dd-summary-value">{{ number_format($ringkasan['total_km'], 0, ',', '.') }}</div>
            <div class="dd-summary-label">Total KM</div>
        </div>
        <div class="dd-summary-card" style="--c1:#ea580c;--c2:#c2410c;">
            <i class="fas fa-gas-pump dd-summary-icon"></i>
            <div class="dd-summary-value">{{ number_format($ringkasan['total_bbm_persen'], 0, ',', '.') }}%</div>
            <div class="dd-summary-label">Pemakaian BBM</div>
        </div>
        <div class="dd-summary-card" style="--c1:#0891b2;--c2:#0e7490;">
            <i class="fas fa-road-circle-check dd-summary-icon"></i>
            <div class="dd-summary-value">Rp{{ number_format($ringkasan['total_etoll'], 0, ',', '.') }}</div>
            <div class="dd-summary-label">Pemakaian e-Toll</div>
        </div>
        <div class="dd-summary-card" style="--c1:#db2777;--c2:#be185d;">
            <i class="fas fa-hourglass-half dd-summary-icon"></i>
            <div class="dd-summary-value">{{ sprintf('%dj %02dm', intdiv($ringkasan['total_durasi_menit'], 60), $ringkasan['total_durasi_menit'] % 60) }}</div>
            <div class="dd-summary-label">Total Durasi Kerja</div>
        </div>
    </div>

    <div class="dd-mini-stats mb-3">
        <div class="dd-mini-stat">
            <i class="fas fa-briefcase"></i>
            <span>{{ $ringkasan['total_pekerjaan'] }} laporan pekerjaan selesai</span>
        </div>
        <div class="dd-mini-stat">
            <i class="fas fa-clock"></i>
            <span>Rata-rata {{ sprintf('%dj %02dm', intdiv($ringkasan['rata_durasi_menit'], 60), $ringkasan['rata_durasi_menit'] % 60) }} / hari kerja</span>
        </div>
    </div>

    {{-- ===== To Do List: Laporan Pekerjaan Belum Diselesaikan ===== --}}
    @if($todoLaporan->count() > 0)
    <div class="ad-section mb-3">
        <div class="fw-semibold mb-2"><i class="fas fa-list-check me-1 text-danger"></i> To Do: Laporan Belum Diselesaikan</div>
        @foreach($todoLaporan as $absensi)
        @php
            $laporan = $absensi->laporanHarian;
            $batas = $absensi->batas_laporan;
            $terlambat = $absensi->status_laporan === 'terlambat';

            if ($laporan) {
                $kendaraanList = $laporan->kegiatan->pluck('kendaraan.nopol_kend')->filter()->unique()->implode(', ');
                $layananList = $laporan->kegiatan->pluck('layanan.nama_layanan')->filter()->unique()->implode(', ');
                $judul = $kendaraanList ?: 'Tanpa kendaraan';
                $sub = ($layananList ?: '-') . ' &middot; ' . $laporan->kegiatan->count() . ' kegiatan';
                $href = route('pekerjaan.show', $laporan->id);
            } else {
                $judul = 'Laporan belum dibuat';
                $sub = 'Absen pulang ' . $absensi->wktu_sel_abs->format('d/m/Y H:i');
                $href = route('pekerjaan.create', $absensi->id);
            }
        @endphp
        <a href="{{ $href }}" class="dd-job-row">
            <div class="dd-job-icon" style="background:{{ $terlambat ? '#fee2e2' : '#fef3c7' }};color:{{ $terlambat ? '#b91c1c' : '#b45309' }};">
                <i class="fas {{ $terlambat ? 'fa-triangle-exclamation' : 'fa-clipboard-list' }}"></i>
            </div>
            <div class="dd-job-body">
                <div class="dd-job-title">{{ $judul }}</div>
                <div class="dd-job-sub">{!! $sub !!}</div>
                @if($batas)
                <div class="dd-job-sub">
                    <i class="fas fa-clock me-1"></i>
                    Deadline {{ $batas->format('d/m/Y H:i') }}
                </div>
                @endif
            </div>
            <div class="dd-job-time">
                <span class="chip {{ $terlambat ? 'chip-danger' : 'chip-warning' }}">
                    {{ $terlambat ? 'Terlambat' : 'Belum Selesai' }}
                </span>
            </div>
        </a>
        @endforeach
    </div>
    @endif

    {{-- ===== Pekerjaan Sedang Berjalan ===== --}}
    @if($ongoingJobs->count() > 0)
    <div class="ad-section mb-3">
        <div class="fw-semibold mb-2"><i class="fas fa-spinner fa-spin me-1 text-warning"></i> Pekerjaan Sedang Berjalan</div>
        @foreach($ongoingJobs as $job)
        @php
            $kendaraanList = $job->kegiatan->pluck('kendaraan.nopol_kend')->filter()->unique()->implode(', ');
            $layananList = $job->kegiatan->pluck('layanan.nama_layanan')->filter()->unique()->implode(', ');
        @endphp
        <a href="{{ route('pekerjaan.show', $job->id) }}" class="dd-job-row">
            <div class="dd-job-icon"><i class="fas fa-truck"></i></div>
            <div class="dd-job-body">
                <div class="dd-job-title">{{ $kendaraanList ?: 'Tanpa kendaraan' }}</div>
                <div class="dd-job-sub">{{ $layananList ?: '-' }} &middot; {{ $job->kegiatan->count() }} kegiatan</div>
            </div>
            <div class="dd-job-time">
                {{ $job->wktu_mul_keg ? $job->wktu_mul_keg->format('H:i') : '-' }}
                <i class="fas fa-chevron-right ms-1"></i>
            </div>
        </a>
        @endforeach
    </div>
    @endif

</div>
@endsection

@push('styles')
<style>
    .ad-page { padding: 0 .25rem 2rem; max-width: 640px; margin: 0 auto; }

    .ad-icon-btn {
        width: 38px; height: 38px; display: flex; align-items: center; justify-content: center;
        border-radius: 10px; background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb);
        border: none; text-decoration: none; font-size: .9rem; cursor: pointer; flex-shrink: 0;
    }

    .ad-status-card {
        display: flex; align-items: center; gap: 1rem;
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
        position: relative; overflow: hidden;
    }
    .ad-status-card::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; }
    .ad-status-card.is-idle::before   { background: #22c55e; }
    .ad-status-card.is-danger::before { background: #dc2626; }
    .ad-status-icon {
        width: 46px; height: 46px; min-width: 46px; border-radius: 14px;
        display: flex; align-items: center; justify-content: center; font-size: 1.15rem;
        background: #eff6ff; color: #2563eb;
    }
    .ad-status-card.is-idle .ad-status-icon   { background: #dcfce7; color: #15803d; }
    .ad-status-card.is-danger .ad-status-icon { background: #fee2e2; color: #b91c1c; }
    .ad-status-body { flex: 1; min-width: 0; }
    .ad-status-title { font-weight: 700; font-size: 1.02rem; color: var(--text-dark, #1f2937); }
    .ad-status-sub   { font-size: .85rem; color: var(--text-light, #6b7280); margin-top: 2px; }
    .ad-status-chip  { flex-shrink: 0; align-self: center; }

    .ad-section { background: #fff; border-radius: 18px; border: 1px solid var(--border-color, #e5e7eb);
        box-shadow: 0 2px 10px rgba(17,24,39,.05); padding: 1.1rem 1.1rem 1.25rem; }
    .ad-alert { border-radius: 14px; border: none; }

    .ad-link-btn {
        display: inline-flex; align-items: center; padding: .6rem 1.1rem; border-radius: 999px;
        background: var(--primary-blue, #2563eb); color: #fff; font-weight: 600; font-size: .9rem;
        text-decoration: none; border: none; cursor: pointer;
    }
    .ad-link-btn:hover { color: #fff; opacity: .92; }
    .ad-link-btn-soft { background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb); }

    .chip {
        display: inline-flex; align-items: center; padding: .28rem .7rem; border-radius: 999px;
        font-size: .75rem; font-weight: 600; white-space: nowrap;
    }
    .chip-success { background: #dcfce7; color: #15803d; }
    .chip-danger  { background: #fee2e2; color: #b91c1c; }
    .chip-warning { background: #fef3c7; color: #b45309; }

    /* ===== Greeting header ===== */
    .dd-greet {
        display: flex; justify-content: space-between; align-items: center; gap: .75rem;
        background: linear-gradient(135deg, #1f2937, #111827); color: #fff;
        border-radius: 18px; padding: 1.15rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.12);
    }
    .dd-greet-hello { font-size: 1.05rem; font-weight: 700; }
    .dd-greet-sub { font-size: .78rem; color: #9ca3af; margin-top: 2px; }
    .dd-greet-clock { text-align: right; }
    .dd-clock-value { font-size: 1.3rem; font-weight: 700; color: #facc15; font-family: 'Courier New', monospace; }
    .dd-clock-date { font-size: .7rem; color: #9ca3af; }

    /* ===== Shortcut grid ===== */
    .dd-shortcut-grid {
        display: grid; grid-template-columns: repeat(4, 1fr); gap: .6rem;
    }
    .dd-shortcut {
        display: flex; flex-direction: column; align-items: center; gap: .4rem;
        background: #fff; border-radius: 16px; padding: .8rem .4rem;
        box-shadow: 0 2px 8px rgba(17,24,39,.05); border: 1px solid var(--border-color, #e5e7eb);
        text-decoration: none; color: var(--text-dark, #1f2937);
    }
    .dd-shortcut-icon {
        width: 42px; height: 42px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center; font-size: 1.05rem;
    }
    .dd-shortcut-label { font-size: .72rem; font-weight: 600; text-align: center; line-height: 1.1; }

    /* ===== Filter periode ===== */
    .dd-periode-label { font-size: .8rem; color: var(--text-light, #6b7280); margin-top: .25rem; }

    /* ===== Summary cards ===== */
    .dd-summary-grid {
        display: grid; grid-template-columns: repeat(2, 1fr); gap: .65rem;
    }
    .dd-summary-card {
        background: linear-gradient(135deg, var(--c1), var(--c2));
        color: #fff; border-radius: 16px; padding: .9rem 1rem;
        box-shadow: 0 2px 8px rgba(17,24,39,.08); position: relative; overflow: hidden;
    }
    .dd-summary-icon {
        position: absolute; right: .7rem; top: .7rem; font-size: 1.4rem; opacity: .35;
    }
    .dd-summary-value { font-size: 1.35rem; font-weight: 700; line-height: 1.1; }
    .dd-summary-label { font-size: .72rem; opacity: .9; margin-top: .2rem; }

    .dd-mini-stats { display: flex; flex-direction: column; gap: .5rem; }
    .dd-mini-stat {
        display: flex; align-items: center; gap: .55rem;
        background: #fff; border: 1px solid var(--border-color, #e5e7eb); border-radius: 14px;
        padding: .6rem .9rem; font-size: .82rem; color: var(--text-dark, #1f2937);
    }
    .dd-mini-stat i { color: var(--primary-blue, #2563eb); width: 18px; text-align: center; }

    /* ===== Job row (pekerjaan / aktivitas) ===== */
    .dd-job-row {
        display: flex; align-items: center; gap: .75rem;
        padding: .7rem 0; border-bottom: 1px solid #f1f5f9;
        text-decoration: none; color: inherit;
    }
    .dd-job-row:last-child { border-bottom: none; }
    .dd-job-icon {
        width: 40px; height: 40px; min-width: 40px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        background: #eff6ff; color: #2563eb; font-size: .95rem;
    }
    .dd-job-body { flex: 1; min-width: 0; }
    .dd-job-title { font-weight: 600; font-size: .9rem; color: var(--text-dark, #1f2937); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .dd-job-sub { font-size: .75rem; color: var(--text-light, #6b7280); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .dd-job-time { font-size: .78rem; color: var(--text-light, #6b7280); flex-shrink: 0; white-space: nowrap; }

    @media (max-width: 380px) {
        .dd-shortcut-grid { grid-template-columns: repeat(3, 1fr); }
    }
</style>
@endpush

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
