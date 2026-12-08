@extends('layouts.app')

@section('content')
<div class="ad-page">

    @php
        $isDriverViewer = auth()->user()->isDriver();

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

        $laporan        = $absensi->pekerjaanDriver->first();
        $laporanSelesai = $laporan && $laporan->wktu_sel_keg;
        $isOwnerShow    = $absensi->id_kode_a01 === auth()->user()->id_kode;
        $isAdminShow    = in_array(auth()->user()->role, ['admin', 'superadmin']);
        // Role lain (bukan driver) dengan permission RBAC "pekerjaan-driver" ->
        // "tambah" juga boleh kelola laporan ini — driver sendiri tetap hanya
        // lewat jalur kepemilikan ($isOwnerShow).
        $bolehRbacShow  = !auth()->user()->isDriver() && auth()->user()->hasAccess('pekerjaan-driver', 'tambah');
        $canManageKeg   = $isOwnerShow || $isAdminShow || $bolehRbacShow;
        $statusLap      = $absensi->status_laporan;
        $terlambatKeg   = !$isAdminShow && $statusLap === 'terlambat';
    @endphp

    {{-- ===== Header ===== --}}
    <div class="ad-header">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('absensi.index') }}" class="ad-icon-btn" title="Kembali">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="ad-title" style="font-size:1.3rem;">Detail Absensi</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 ad-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('absensi.index') }}">Absensi Driver</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    {{-- ===== Alerts ===== --}}
    @foreach(['success','error','info'] as $t)
        @if(session($t))
        <div class="alert alert-{{ $t === 'error' ? 'danger' : $t }} alert-dismissible fade show ad-alert" role="alert">
            {{ session($t) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif
    @endforeach

    {{-- ===== Status Absensi ===== --}}
    <div class="ad-status-card {{ !$selesaiAbs ? 'is-active' : ($terlambatKeg ? 'is-danger' : 'is-idle') }}">
        <div class="ad-status-icon">
            <i class="fas {{ $selesaiAbs ? 'fa-moon' : 'fa-bolt' }}"></i>
        </div>
        <div class="ad-status-body">
            <div class="ad-status-title">{{ $absensi->user->nama_kry ?? '-' }}</div>
            <div class="ad-status-sub">{{ $mulaiAbs->format('l, d M Y') }}</div>
        </div>
        <div class="ad-status-chip">
            @if($selesaiAbs)
                <span class="chip chip-success chip-lg">Selesai</span>
            @else
                <span class="chip chip-warning chip-lg">Aktif</span>
            @endif
            @if($absensi->is_tambahan)
                <span class="chip chip-orange chip-lg"><i class="fas fa-sign-in-alt me-1"></i>Tambahan</span>
            @endif
            @if($absensi->is_hari_libur_nasional)
                <span class="chip chip-danger chip-lg"><i class="fas fa-flag me-1"></i>Libur Nasional</span>
            @endif
        </div>
    </div>

    {{-- ===== Ringkasan Jam (Absensi + Kegiatan) ===== --}}
    @php
        $mulaiKeg   = $laporan->wktu_mul_keg ?? null;
        $selesaiKeg = $laporan->wktu_sel_keg ?? null;
        $kegMenit   = ($mulaiKeg && $selesaiKeg) ? $selesaiKeg->diffInMinutes($mulaiKeg) : null;
        $kegJam     = $kegMenit !== null ? floor($kegMenit / 60) : null;
        $kegSisa    = $kegMenit !== null ? ($kegMenit % 60) : null;
    @endphp
    <div class="ad-section mb-3">
        <div class="ad-stat-group-label"><i class="fas fa-fingerprint me-1"></i>Absensi</div>
        <div class="ad-stat-row">
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-sign-in-alt text-success me-1"></i>Masuk</div>
                <div class="ad-stat-value">{{ $mulaiAbs->format('H:i') }}</div>
                @if(!$isDriverViewer && $absensi->maps_url_mul)
                    <a href="{{ $absensi->maps_url_mul }}" target="_blank" class="ad-stat-note-link">
                        <i class="fas fa-map-marker-alt me-1"></i>Lokasi
                    </a>
                @endif
            </div>
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-sign-out-alt text-danger me-1"></i>Pulang</div>
                <div class="ad-stat-value {{ !$selesaiAbs ? 'text-muted' : '' }}">
                    {{ $selesaiAbs ? $selesaiAbs->format('H:i') : '—' }}
                </div>
                @if(!$isDriverViewer && $absensi->maps_url_sel)
                    <a href="{{ $absensi->maps_url_sel }}" target="_blank" class="ad-stat-note-link">
                        <i class="fas fa-map-marker-alt me-1"></i>Lokasi
                    </a>
                @endif
            </div>
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-hourglass-half text-primary me-1"></i>Durasi</div>
                @if($totalMenit !== null)
                    <div class="ad-stat-value">{{ $totalJam }}j {{ $sisaMenit }}m</div>
                    <div class="ad-stat-note">
                        {{ $normalJam }}j {{ $normalSisa }}m normal
                        @if($lemburMenit > 0)
                            <span class="text-danger">+ {{ $lemburJam }}j {{ $lemburSisa }}m lembur</span>
                        @endif
                    </div>
                @else
                    <div class="ad-stat-value text-muted" style="font-size:.95rem;">Belum selesai</div>
                @endif
            </div>
        </div>

        @if($absensi->foto_mul_abs || $absensi->foto_sel_abs)
            <div class="ad-selfie-detail mt-3">
                <div class="ad-stat-group-label"><i class="fas fa-camera me-1"></i>Selfie Verifikasi</div>
                <div class="d-flex flex-wrap gap-3">
                    @if($absensi->foto_mul_abs)
                        <div class="text-center">
                            <button type="button" class="ad-selfie-thumb-link" data-selfie-lihat
                                data-src="{{ Storage::disk('public')->url($absensi->foto_mul_abs) }}"
                                data-label="Selfie Masuk — {{ $mulaiAbs->format('d-m-Y H:i') }}">
                                <img src="{{ Storage::disk('public')->url($absensi->foto_mul_abs) }}"
                                     alt="Selfie verifikasi absen masuk"
                                     class="ad-selfie-thumb">
                            </button>
                            <div class="ad-selfie-thumb-label">Masuk</div>
                        </div>
                    @endif
                    @if($absensi->foto_sel_abs)
                        <div class="text-center">
                            <button type="button" class="ad-selfie-thumb-link" data-selfie-lihat
                                data-src="{{ Storage::disk('public')->url($absensi->foto_sel_abs) }}"
                                data-label="Selfie Pulang{{ $selesaiAbs ? ' — ' . $selesaiAbs->format('d-m-Y H:i') : '' }}">
                                <img src="{{ Storage::disk('public')->url($absensi->foto_sel_abs) }}"
                                     alt="Selfie verifikasi absen pulang"
                                     class="ad-selfie-thumb">
                            </button>
                            <div class="ad-selfie-thumb-label">Pulang</div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Modal lihat foto selfie ukuran penuh --}}
        <div class="modal fade" id="selfieFotoModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius:18px; border:none; overflow:hidden;">
                    <div class="modal-header border-0 pb-0">
                        <h6 class="modal-title fw-semibold" id="selfieFotoModalLabel">Selfie Verifikasi</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body text-center pt-2">
                        <img src="" alt="Selfie verifikasi" id="selfieFotoModalImg" class="img-fluid rounded">
                    </div>
                </div>
            </div>
        </div>

        @if($laporan)
        <hr class="my-3">
        <div class="ad-stat-group-label"><i class="fas fa-list-check me-1"></i>Kegiatan</div>
        <div class="ad-stat-row">
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-play text-success me-1"></i>Mulai</div>
                <div class="ad-stat-value">{{ $mulaiKeg ? $mulaiKeg->format('H:i') : '—' }}</div>
            </div>
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-stop text-danger me-1"></i>Selesai</div>
                <div class="ad-stat-value {{ !$selesaiKeg ? 'text-muted' : '' }}">
                    {{ $selesaiKeg ? $selesaiKeg->format('H:i') : '—' }}
                </div>
            </div>
            <div class="ad-stat-tile">
                <div class="ad-stat-label"><i class="fas fa-hourglass-half text-primary me-1"></i>Durasi</div>
                @if($kegMenit !== null)
                    <div class="ad-stat-value">{{ $kegJam }}j {{ $kegSisa }}m</div>
                @else
                    <div class="ad-stat-value text-muted" style="font-size:.95rem;">Belum selesai</div>
                @endif
            </div>
        </div>
        @endif

        <div class="d-flex flex-wrap gap-2 mt-3">
            @if(!$selesaiAbs)
            <a href="{{ route('absensi.create') }}" class="ad-link-btn" style="background:linear-gradient(135deg,#f87171,#dc2626);">
                <i class="fas fa-sign-out-alt me-1"></i> Absen Pulang
            </a>
            @endif
        </div>

        {{-- ===== Laporan Kegiatan ===== --}}
        <div class="ad-mini-card {{ $terlambatKeg ? 'is-danger' : '' }} mt-3">
            <div class="ad-mini-text">
                <i class="fas fa-clipboard-list me-1"></i>
                <span class="fw-semibold">Laporan Kegiatan:</span>
                @include('absensi-driver.partials.laporan-badge', ['absensi' => $absensi])
                @if($laporan)
                    <span class="text-muted">&middot; {{ $laporan->kegiatan->count() }} kegiatan</span>
                @endif
            </div>

            @if($laporan)
                <a href="{{ route('pekerjaan.show', $laporan->id) }}" class="ad-link-btn">
                    <i class="fas fa-folder-open me-1"></i> {{ $absensi->boleh_edit_laporan ? 'Kelola Laporan' : 'Lihat Laporan' }}
                </a>
            @elseif($canManageKeg && !$terlambatKeg)
                <a href="{{ route('pekerjaan.create', $absensi->id) }}" class="ad-link-btn">
                    <i class="fas fa-plus-circle me-1"></i> Buka Laporan
                </a>
            @else
                <span class="text-muted small">Laporan belum dibuka</span>
            @endif
        </div>
    </div>

</div>
@endsection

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

    .ad-status-card {
        display: flex; align-items: center; gap: 1rem;
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
        margin-bottom: 1rem; position: relative; overflow: hidden;
    }
    .ad-status-card::before {
        content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 5px;
    }
    .ad-status-card.is-idle::before   { background: #22c55e; }
    .ad-status-card.is-active::before { background: #2563eb; }
    .ad-status-card.is-danger::before { background: #dc2626; }

    .ad-status-icon {
        width: 46px; height: 46px; min-width: 46px; border-radius: 14px;
        display: flex; align-items: center; justify-content: center; font-size: 1.15rem;
        background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb);
    }
    .ad-status-card.is-idle .ad-status-icon   { background: #dcfce7; color: #15803d; }
    .ad-status-card.is-danger .ad-status-icon { background: #fee2e2; color: #b91c1c; }

    .ad-status-body { flex: 1; min-width: 0; }
    .ad-status-title { font-weight: 700; font-size: 1.02rem; color: var(--text-dark, #1f2937); }
    .ad-status-sub   { font-size: .85rem; color: var(--text-light, #6b7280); margin-top: 2px; }
    .ad-status-chip  { flex-shrink: 0; align-self: center; }

    .ad-section { background: #fff; border-radius: 18px; border: 1px solid var(--border-color, #e5e7eb);
        box-shadow: 0 2px 10px rgba(17,24,39,.05); padding: 1.1rem 1.1rem 1.25rem; }

    .ad-stat-row { display: flex; gap: .6rem; flex-wrap: wrap; }
    .ad-stat-tile { flex: 1 1 120px; background: #f9fafb; border-radius: 14px; padding: .8rem .9rem; text-align: center; }
    .ad-stat-label { font-size: .75rem; color: var(--text-light, #6b7280); font-weight: 600; margin-bottom: .3rem; }
    .ad-stat-group-label {
        font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
        color: var(--primary-blue, #2563eb); margin-bottom: .5rem;
    }
    .ad-stat-value { font-size: 1.1rem; font-weight: 700; color: var(--text-dark, #1f2937); }
    .ad-stat-note { font-size: .72rem; color: var(--text-light, #6b7280); margin-top: 2px; }
    .ad-stat-note-link { font-size: .72rem; display: inline-block; margin-top: 4px; text-decoration: none; }

    .ad-mini-card {
        display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; justify-content: space-between;
        background: var(--light-blue, #eff6ff); border: 1px solid #bfdbfe; border-radius: 16px;
        padding: .85rem 1.1rem; font-size: .9rem;
    }
    .ad-mini-card.is-danger { background: #fef2f2; border-color: #fecaca; }

    .chip {
        display: inline-flex; align-items: center; padding: .28rem .7rem; border-radius: 999px;
        font-size: .75rem; font-weight: 600; white-space: nowrap;
    }
    .chip-lg { padding: .4rem .9rem; font-size: .8rem; }
    .chip-success { background: #dcfce7; color: #15803d; }
    .chip-warning { background: #fef3c7; color: #b45309; }
    .chip-danger  { background: #fee2e2; color: #b91c1c; }
    .chip-muted   { background: #f1f5f9; color: #64748b; }

    .ad-link-btn {
        display: inline-flex; align-items: center; padding: .5rem 1rem; border-radius: 999px;
        background: var(--primary-blue, #2563eb); color: #fff; font-weight: 600; font-size: .85rem;
        text-decoration: none; border: none; cursor: pointer;
    }
    .ad-link-btn:hover { color: #fff; opacity: .92; }
    .ad-link-btn-soft { background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb); }

    .ad-selfie-thumb-link {
        display: inline-block; padding: 0; border: none; background: none; cursor: pointer;
    }
    .ad-selfie-thumb {
        width: 160px; height: 210px; object-fit: cover; border-radius: 14px;
        border: 1px solid var(--border-color, #e5e7eb); box-shadow: 0 2px 10px rgba(17,24,39,.08);
        transition: opacity .15s;
    }
    .ad-selfie-thumb-link:hover .ad-selfie-thumb { opacity: .85; }
    .ad-selfie-thumb-label { font-size: .75rem; color: var(--text-light, #6b7280); margin-top: .3rem; font-weight: 600; }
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

    // Lihat foto selfie ukuran penuh lewat modal (bukan tab baru)
    (function () {
        var modalEl = document.getElementById('selfieFotoModal');
        if (!modalEl) return;
        var modalImg = document.getElementById('selfieFotoModalImg');
        var modalLabel = document.getElementById('selfieFotoModalLabel');
        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);

        document.querySelectorAll('[data-selfie-lihat]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                modalImg.src = btn.getAttribute('data-src');
                modalLabel.textContent = btn.getAttribute('data-label') || 'Selfie Verifikasi';
                modal.show();
            });
        });

        // Bersihkan src saat modal ditutup supaya tidak kelihatan foto lama
        // sekilas saat modal dibuka lagi untuk foto yang berbeda.
        modalEl.addEventListener('hidden.bs.modal', function () {
            modalImg.src = '';
        });
    })();
</script>
@endpush
