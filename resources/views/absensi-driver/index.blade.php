@extends('layouts.app')

@section('content')
<div class="ad-page">

    {{-- ===== Header ===== --}}
    <div class="ad-header">
        <div>
            <h1 class="ad-title">Absensi & Pekerjaan</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 ad-breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Absensi Driver</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- ===== Aksi Hari Ini: Checkin & Izin Tidak Masuk (terpisah dari header) ===== --}}
    @if (auth()->user()->isDriver())
        <div class="ad-action-row mb-3">
            <div class="ad-action-col">
                <a href="{{ route('absensi.create') }}"
                    class="ad-cta ad-cta-block {{ $activeAbsensi ? 'ad-cta-danger' : ($sudahCheckoutHariIni ? 'ad-cta-outline' : 'ad-cta-success') }}">
                    <i class="fas {{ $activeAbsensi ? 'fa-sign-out-alt' : ($sudahCheckoutHariIni ? 'fa-plus' : 'fa-sign-in-alt') }}"></i>
                    <span>{{ $activeAbsensi ? 'Absen Pulang' : ($sudahCheckoutHariIni ? 'Absensi Tambahan' : 'Absensi Masuk') }}</span>
                </a>
            </div>
            <div class="ad-action-col">
                <button type="button" class="ad-cta ad-cta-block ad-cta-outline" data-bs-toggle="modal" data-bs-target="#izinTidakMasukModal">
                    <i class="fas fa-file-signature"></i>
                    <span>Izin Tidak Masuk</span>
                </button>
            </div>
        </div>
    @elseif (auth()->user()->isSuperAdmin() || auth()->user()->isAdmin() || auth()->user()->hasAccess('absensi-driver', 'tambah'))
        {{-- Role non-driver yang punya akses "tambah": input manual absensi
             (pilih driver + jam masuk/pulang bebas, bisa banyak baris
             sekaligus) untuk merekap absensi lama. --}}
        <div class="ad-action-row mb-3">
            <div class="ad-action-col">
                <a href="{{ route('absensi.create') }}" class="ad-cta ad-cta-block ad-cta-success">
                    <i class="fas fa-plus"></i>
                    <span>Input Manual Absensi</span>
                </a>
            </div>
        </div>
    @endif

    @if (auth()->user()->isDriver())
        {{-- ===== Modal Izin Tidak Masuk (hanya butuh alasan) ===== --}}
        <div class="modal fade" id="izinTidakMasukModal" tabindex="-1" aria-labelledby="izinTidakMasukModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form action="{{ route('izin.store') }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="izinTidakMasukModalLabel">Izin Tidak Masuk</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <label for="alasanIzin" class="form-label">Alasan</label>
                            <textarea name="alasan" id="alasanIzin" class="form-control" rows="4" placeholder="Tuliskan alasan tidak masuk hari ini..." required>{{ old('alasan') }}</textarea>
                            @error('alasan')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger">Kirim Izin</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ===== Alerts ===== --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show ad-alert" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show ad-alert" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('info'))
        <div class="alert alert-info alert-dismissible fade show ad-alert" role="alert">
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @php
        $laporan = $targetAbsensi?->laporanHarian;
        $laporanSelesai = $laporan && $laporan->wktu_sel_keg;
        $terlambat = $targetAbsensi && $targetAbsensi->status_laporan === 'terlambat';

        // Dipakai untuk chip countdown di header dropdown "Laporan Belum
        // Lengkap": kalau ada yang sudah lewat tempo, itu yang diprioritaskan
        // ditampilkan; kalau tidak, ambil batas waktu paling dekat.
        $adaYangTerlambat = $semuaPerluLaporan->contains(fn ($a) => $a->status_laporan === 'terlambat');
        $batasTerdekat = $semuaPerluLaporan
            ->filter(fn ($a) => $a->batas_laporan)
            ->sortBy('batas_laporan')
            ->first()?->batas_laporan;
    @endphp

    {{-- ===== Status Hari Ini ===== --}}
    @if (auth()->user()->isDriver())
        <div class="ad-status-card {{ $activeAbsensi ? 'is-active' : ($izinHariIni ? 'is-izin' : ($semuaPerluLaporan->isEmpty() ? 'is-idle' : ($adaYangTerlambat ? 'is-danger' : 'is-warning'))) }}">
            <div class="ad-status-icon">
                @if($activeAbsensi)
                    <i class="fas fa-bolt"></i>
                @elseif($izinHariIni)
                    <i class="fas fa-file-signature"></i>
                @elseif($semuaPerluLaporan->isNotEmpty())
                    <i class="fas fa-hourglass-half"></i>
                @else
                    <i class="fas fa-moon"></i>
                @endif
            </div>
            <div class="ad-status-body">
                @if ($activeAbsensi)
                    <div class="ad-status-title">Sesi absensi aktif</div>
                    <div class="ad-status-sub">
                        Mulai {{ $activeAbsensi->wktu_mul_abs->format('d M Y, H:i') }}
                    </div>
                    <div class="ad-status-note">
                        Boleh absen pulang kapan saja — laporan kegiatan bisa dilengkapi maksimal
                        <strong>2 hari</strong> setelahnya.
                    </div>
                @elseif ($izinHariIni)
                    <div class="ad-status-title">Izin tidak masuk hari ini</div>
                    <div class="ad-status-sub">
                        Alasan: {{ $izinHariIni->alasan }}
                    </div>
                @elseif ($semuaPerluLaporan->isNotEmpty())
                    <div class="ad-status-title">
                        {{ $adaYangTerlambat ? 'Ada laporan yang sudah lewat tempo' : 'Laporan kegiatan belum lengkap' }}
                    </div>
                    <div class="ad-status-sub">
                        {{ $semuaPerluLaporan->count() }} sesi perlu dilengkapi laporannya
                    </div>
                @else
                    <div class="ad-status-title">Belum absen hari ini</div>
                    <div class="ad-status-sub">Tap "Absensi Hari Ini" untuk absen berangkat.</div>
                @endif
            </div>
            @if ($izinHariIni && !$activeAbsensi)
                <div class="ad-status-chip">
                    <span class="chip chip-orange chip-lg">Izin</span>
                </div>
            @elseif ($semuaPerluLaporan->isNotEmpty() && !$activeAbsensi)
                <div class="ad-status-chip">
                    @if($adaYangTerlambat)
                        <span class="chip chip-danger chip-lg">Lewat Tempo</span>
                    @elseif($batasTerdekat)
                        <span class="chip chip-warning chip-lg countdown-badge"
                            data-deadline="{{ $batasTerdekat->toIso8601String() }}">
                            menghitung...
                        </span>
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- ===== Laporan Belum Lengkap: 1 section, model dropdown ===== --}}
    @if ($semuaPerluLaporan->isNotEmpty())
        <div class="ad-mini-card ad-dropdown-toggle mb-2" role="button" tabindex="0"
            aria-expanded="false" aria-controls="laporanBelumLengkapList"
            onclick="toggleLaporanBelumLengkap(this)">
            <div class="ad-mini-text">
                <i class="fas fa-clipboard-list me-1"></i>
                <span class="fw-semibold">Laporan Belum Lengkap ({{ $semuaPerluLaporan->count() }})</span>
            </div>
            <i class="fas fa-chevron-down ad-dropdown-chevron"></i>
        </div>

        <div class="ad-dropdown-body mb-2" id="laporanBelumLengkapList" style="display:none;">
            @foreach ($semuaPerluLaporan as $perlu)
                @php
                    $laporanPerlu = $perlu->laporanHarian;
                    $laporanPerluSelesai = $laporanPerlu && $laporanPerlu->wktu_sel_keg;
                    $terlambatPerlu = $perlu->status_laporan === 'terlambat';
                @endphp
                <div class="ad-mini-card mb-2">
                    <div class="ad-mini-text">
                        <i class="fas fa-clipboard-list me-1"></i>
                        <span class="fw-semibold">{{ $perlu->wktu_mul_abs->format('d M Y') }}</span>
                        @if ($perlu->is_tambahan)
                            <span class="chip chip-orange chip-sm"><i class="fas fa-sign-in-alt me-1"></i>Absensi Tambahan</span>
                        @endif
                        @if ($perlu->is_hari_libur_nasional)
                            <span class="chip chip-danger chip-sm"><i class="fas fa-flag me-1"></i>Libur Nasional</span>
                        @endif
                        &middot;
                        @if(!$perlu->wktu_sel_abs)
                            <span class="chip chip-warning">Aktif</span>
                        @elseif(!$laporanPerlu)
                            <span class="text-muted">belum dibuka</span>
                        @elseif($laporanPerluSelesai)
                            <span class="chip chip-success">Lengkap</span>
                        @elseif($terlambatPerlu)
                            <span class="chip chip-danger">Terlambat</span>
                        @else
                            <span>{{ $laporanPerlu->kegiatan->count() }} kegiatan tercatat</span>
                        @endif
                    </div>
                    <a href="{{ route('absensi.show', $perlu->id) }}" class="ad-link-btn">
                        <i class="fas fa-tasks me-1"></i> Kelola Laporan
                    </a>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ===== Riwayat Absensi ===== --}}
    <div class="ad-section">
        <div class="ad-section-header">
            <h2><i class="fas fa-history me-2"></i>Riwayat Absensi</h2>
        </div>

        <div class="ad-toolbar">
            <div class="ad-search">
                <i class="fas fa-search"></i>
                <input type="text" id="riwayatSearch" placeholder="Cari nama / tanggal...">
            </div>
            <div class="ad-filter-group" id="statusFilterGroup">
                <button type="button" class="ad-filter-chip active" data-filter="">Semua</button>
                <button type="button" class="ad-filter-chip" data-filter="Aktif">Aktif</button>
                <button type="button" class="ad-filter-chip" data-filter="Selesai">Selesai</button>
            </div>
        </div>

        <div class="ad-list" id="riwayatList">
            @forelse ($absensiList as $absensi)
                <div class="ad-item"
                     data-status="{{ $absensi->wktu_sel_abs ? 'Selesai' : 'Aktif' }}"
                     data-search="{{ strtolower($absensi->user->nama_kry . ' ' . $absensi->wktu_mul_abs->format('d-m-Y')) }}">
                    <div class="ad-item-dot {{ $absensi->wktu_sel_abs ? 'dot-done' : 'dot-active' }}"></div>

                    <div class="ad-item-main">
                        <div class="ad-item-top">
                            <span class="ad-item-date">{{ $absensi->wktu_mul_abs->format('d M Y') }}</span>
                            @if ($absensi->wktu_sel_abs)
                                <span class="chip chip-success chip-sm">Selesai</span>
                            @else
                                <span class="chip chip-warning chip-sm">Aktif</span>
                            @endif
                            @if ($absensi->is_tambahan)
                                <span class="chip chip-orange chip-sm"><i class="fas fa-sign-in-alt me-1"></i>Absensi Tambahan</span>
                            @endif
                            @if ($absensi->is_hari_libur_nasional)
                                <span class="chip chip-danger chip-sm"><i class="fas fa-flag me-1"></i>Libur Nasional</span>
                            @endif
                        </div>
                        <div class="ad-item-driver">{{ $absensi->user->nama_kry }}</div>
                        <div class="ad-item-times">
                            <span><i class="fas fa-sign-in-alt text-success me-1"></i>{{ $absensi->wktu_mul_abs->format('H:i') }}</span>
                            <span class="mx-1 text-muted">&rarr;</span>
                            <span>
                                <i class="fas fa-sign-out-alt text-danger me-1"></i>{{ $absensi->wktu_sel_abs ? $absensi->wktu_sel_abs->format('H:i') : '—' }}
                            </span>
                            @php
                                $durasiMenit = $absensi->wktu_mul_abs->diffInMinutes($absensi->wktu_sel_abs ?? now());
                                $durasiJam = intdiv($durasiMenit, 60);
                                $durasiSisaMenit = $durasiMenit % 60;
                            @endphp
                            <span class="ad-item-durasi ms-2">
                                <i class="fas fa-hourglass-half me-1"></i>{{ $durasiJam }}j {{ $durasiSisaMenit }}m
                            </span>
                            <span class="ad-item-jobs ms-2">
                                <i class="fas fa-briefcase me-1"></i>{{ $absensi->pekerjaanDriver->count() }} pekerjaan
                            </span>
                        </div>
                        <div class="ad-item-laporan">
                            @include('absensi-driver.partials.laporan-badge', ['absensi' => $absensi])
                        </div>
                    </div>

                    @php
                        $itemLaporan      = $absensi->laporanHarian;
                        $itemIsOwner      = $absensi->id_kode_a01 === auth()->user()->id_kode;
                        $itemIsAdmin      = in_array(auth()->user()->role, ['admin', 'superadmin']);
                        // Role lain (bukan driver) yang memang diberi permission RBAC
                        // "pekerjaan-driver" -> "tambah" juga boleh buka/kelola laporan
                        // driver lain — tapi driver SENDIRI tetap hanya boleh lewat jalur
                        // kepemilikan ($itemIsOwner), tidak lewat RBAC ini.
                        $itemBolehRbac    = !auth()->user()->isDriver() && auth()->user()->hasAccess('pekerjaan-driver', 'tambah');
                        $itemCanManageKeg = $itemIsOwner || $itemIsAdmin || $itemBolehRbac;
                        $itemTerlambatKeg = !$itemIsAdmin && $absensi->status_laporan === 'terlambat';
                    @endphp
                    <div class="ad-item-actions">
                        <a href="{{ route('absensi.show', $absensi->id) }}" class="ad-icon-btn" title="Lihat Detail">
                            <i class="fas fa-eye"></i>
                        </a>
                        @if($itemLaporan)
                            <a href="{{ route('pekerjaan.show', $itemLaporan->id) }}" class="ad-icon-btn ad-icon-btn-success"
                               title="{{ $absensi->boleh_edit_laporan ? 'Kelola Laporan' : 'Lihat Laporan' }}">
                                <i class="fas fa-clipboard-list"></i>
                            </a>
                        @elseif($itemCanManageKeg && !$itemTerlambatKeg)
                            <a href="{{ route('pekerjaan.create', $absensi->id) }}" class="ad-icon-btn ad-icon-btn-success" title="Buka Laporan">
                                <i class="fas fa-clipboard-list"></i>
                            </a>
                        @endif
                        @php
                            // Role lain (bukan driver/admin) yang diberi permission
                            // RBAC pada menu "absensi-driver" juga boleh
                            // mengelola data absensi driver manapun.
                            $itemBolehRbacUbahAbsensi  = !auth()->user()->isDriver() && auth()->user()->hasAccess('absensi-driver', 'ubah');
                            $itemBolehRbacHapusAbsensi = !auth()->user()->isDriver() && auth()->user()->hasAccess('absensi-driver', 'hapus');
                            $itemBolehEditAbsensi = $itemIsAdmin
                                || $itemBolehRbacUbahAbsensi
                                || ($itemIsOwner && $absensi->boleh_edit_laporan && auth()->user()->hasAccess('absensi-driver', 'ubah'));
                        @endphp
                        @if($itemBolehEditAbsensi)
                            <a href="{{ route('absensi.edit', $absensi->id) }}" class="ad-icon-btn" title="Edit">
                                <i class="fas fa-pen"></i>
                            </a>
                        @endif
                        @if($itemIsAdmin || $itemBolehRbacHapusAbsensi)
                            <form action="{{ route('absensi.destroy', $absensi->id) }}" method="POST"
                                onsubmit="event.preventDefault(); bukaModalKonfirmasiHapus(this, 'Apakah Anda yakin ingin menghapus data absensi ini? Semua data pekerjaan terkait juga akan terhapus.'); return false;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="ad-icon-btn ad-icon-btn-danger" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="ad-empty">
                    <i class="fas fa-inbox"></i>
                    <p>Belum ada riwayat absensi.</p>
                </div>
            @endforelse
        </div>


        <div class="text-center mt-3" id="loadMoreWrap">
            <button id="loadMore" class="ad-link-btn ad-link-btn-soft">Tampilkan Lebih Banyak</button>
        </div>
    </div>

    {{-- ===== Floating Action Button (Mobile) ===== --}}
    @if (auth()->user()->isDriver())
        <a href="{{ route('absensi.create') }}"
            class="ad-fab d-md-none {{ $activeAbsensi ? 'ad-fab-danger' : 'ad-fab-success' }}">
            <i class="fas {{ $activeAbsensi ? 'fa-sign-out-alt' : 'fa-sign-in-alt' }}"></i>
        </a>
    @elseif (auth()->user()->isSuperAdmin() || auth()->user()->isAdmin() || auth()->user()->hasAccess('absensi-driver', 'tambah'))
        <a href="{{ route('absensi.create') }}" class="ad-fab d-md-none ad-fab-success">
            <i class="fas fa-plus"></i>
        </a>
    @endif
</div>

@include('partials.modal-konfirmasi-hapus')
@endsection

@push('styles')
<style>
    .ad-page { padding: 0 .25rem 2rem; max-width: 1100px; margin: 0 auto; }

    .ad-header {
        display: flex; flex-wrap: wrap; gap: .75rem;
        justify-content: space-between; align-items: center;
        margin: 1rem 0 1.25rem;
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
    }
    .ad-title { font-size: 1.5rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0 0 .1rem; }
    .ad-breadcrumb { font-size: .85rem; }

    .ad-cta {
        display: inline-flex; align-items: center; gap: .5rem;
        padding: .7rem 1.25rem; border-radius: 999px; font-weight: 600; font-size: .95rem;
        color: #fff; text-decoration: none; box-shadow: 0 6px 16px rgba(0,0,0,.12);
        transition: transform .15s ease, box-shadow .15s ease;
        width: 100%; max-width: 320px; justify-content: center; border: none; cursor: pointer;
    }
    .ad-cta:hover { transform: translateY(-1px); color: #fff; }
    .ad-cta-success { background: linear-gradient(135deg, #22c55e, #16a34a); }
    .ad-cta-danger  { background: linear-gradient(135deg, #f87171, #dc2626); }
    .ad-cta-outline {
        background: #fff; color: #dc2626; border: 1px solid #fca5a5; box-shadow: none;
    }
    .ad-cta-outline:hover { color: #dc2626; background: #fef2f2; }
    @media (min-width: 768px) { .ad-cta { width: auto; } }

    /* Section baru: Checkin & Izin Tidak Masuk, berdampingan */
    .ad-action-row {
        display: flex; flex-wrap: wrap; gap: .75rem;
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
    }
    .ad-action-col { flex: 1 1 220px; display: flex; }
    .ad-cta-block { width: 100%; max-width: none; }

    .ad-alert { border-radius: 14px; border: none; }

    /* Status hero card */
    .ad-status-card {
        display: flex; align-items: flex-start; gap: 1rem;
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
        margin-bottom: 1rem; position: relative; overflow: hidden;
    }
    .ad-status-card::before {
        content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 5px;
    }
    .ad-status-card.is-idle::before   { background: #cbd5e1; }
    .ad-status-card.is-izin::before   { background: #c2410c; }
    .ad-status-card.is-active::before { background: #2563eb; }
    .ad-status-card.is-warning::before{ background: #f59e0b; }
    .ad-status-card.is-danger::before { background: #dc2626; }

    .ad-status-icon {
        width: 46px; height: 46px; min-width: 46px; border-radius: 14px;
        display: flex; align-items: center; justify-content: center; font-size: 1.15rem;
        background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb);
    }
    .ad-status-card.is-warning .ad-status-icon { background: #fef3c7; color: #b45309; }
    .ad-status-card.is-danger .ad-status-icon  { background: #fee2e2; color: #b91c1c; }
    .ad-status-card.is-idle .ad-status-icon    { background: #f1f5f9; color: #64748b; }
    .ad-status-card.is-izin .ad-status-icon    { background: #ffedd5; color: #c2410c; }

    .ad-status-body { flex: 1; min-width: 0; }
    .ad-status-title { font-weight: 700; font-size: 1.02rem; color: var(--text-dark, #1f2937); }
    .ad-status-sub   { font-size: .85rem; color: var(--text-light, #6b7280); margin-top: 2px; }
    .ad-status-note  { font-size: .8rem; color: var(--text-light, #6b7280); margin-top: 6px; }
    .ad-status-chip  { flex-shrink: 0; align-self: center; }

    /* Mini card: ringkasan laporan */
    .ad-mini-card {
        display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; justify-content: space-between;
        background: var(--light-blue, #eff6ff); border: 1px solid #bfdbfe; border-radius: 16px;
        padding: .85rem 1.1rem; margin-bottom: 1.25rem; font-size: .9rem;
    }

    /* Dropdown toggle utk daftar "Laporan Belum Lengkap" */
    .ad-dropdown-toggle { cursor: pointer; user-select: none; margin-bottom: .6rem !important; }
    .ad-dropdown-chevron { transition: transform .2s ease; color: #64748b; }
    .ad-dropdown-toggle[aria-expanded="true"] .ad-dropdown-chevron { transform: rotate(180deg); }
    .ad-dropdown-body { padding-top: .5rem; border-top: 1px dashed #cbd5e1; }

    /* Chips */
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
    .chip-orange  { background: #ffedd5; color: #c2410c; }

    /* Section */
    .ad-section { background: #fff; border-radius: 18px; border: 1px solid var(--border-color, #e5e7eb);
        box-shadow: 0 2px 10px rgba(17,24,39,.05); padding: 1.1rem 1.1rem 1.25rem; }
    .ad-section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: .9rem; flex-wrap: wrap; gap: .5rem; }
    .ad-section-header h2 { font-size: 1.05rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0; }

    .ad-link-btn {
        display: inline-flex; align-items: center; padding: .5rem 1rem; border-radius: 999px;
        background: var(--primary-blue, #2563eb); color: #fff; font-weight: 600; font-size: .85rem;
        text-decoration: none; border: none; cursor: pointer;
    }
    .ad-link-btn:hover { color: #fff; opacity: .92; }
    .ad-link-btn-soft { background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb); }

    /* Toolbar: search + filter */
    .ad-toolbar { display: flex; flex-wrap: wrap; gap: .6rem; margin-bottom: 1rem; align-items: center; }
    .ad-search { position: relative; flex: 1 1 220px; }
    .ad-search i { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #9ca3af; font-size: .85rem; }
    .ad-search input {
        width: 100%; padding: .55rem .9rem .55rem 2.1rem; border-radius: 999px;
        border: 1px solid var(--border-color, #e5e7eb); font-size: .88rem; background: #f9fafb;
    }
    .ad-search input:focus { outline: none; border-color: var(--primary-blue, #2563eb); background: #fff; }

    .ad-filter-group { display: flex; gap: .4rem; flex-wrap: wrap; }
    .ad-filter-chip {
        border: 1px solid var(--border-color, #e5e7eb); background: #fff; color: var(--text-light, #6b7280);
        padding: .4rem .9rem; border-radius: 999px; font-size: .8rem; font-weight: 600; cursor: pointer;
    }
    .ad-filter-chip.active { background: var(--primary-blue, #2563eb); border-color: var(--primary-blue, #2563eb); color: #fff; }

    /* Riwayat list — card style, dipakai di SEMUA ukuran layar (bukan tabel) */
    .ad-list { display: flex; flex-direction: column; gap: .65rem; }
    .ad-item {
        display: flex; align-items: flex-start; gap: .75rem;
        padding: .85rem .9rem; border-radius: 14px; border: 1px solid var(--border-color, #e5e7eb);
        background: #fff; transition: box-shadow .15s ease, transform .15s ease;
    }
    .ad-item:hover { box-shadow: 0 4px 14px rgba(17,24,39,.08); }
    .ad-item-dot { width: 10px; height: 10px; border-radius: 50%; margin-top: 6px; flex-shrink: 0; }
    .dot-active { background: #f59e0b; box-shadow: 0 0 0 4px #fef3c7; }
    .dot-done   { background: #22c55e; box-shadow: 0 0 0 4px #dcfce7; }

    .ad-item-main { flex: 1; min-width: 0; }
    .ad-item-top { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
    .ad-item-date { font-weight: 700; font-size: .9rem; color: var(--text-dark, #1f2937); }
    .ad-item-driver { font-size: .82rem; color: var(--text-light, #6b7280); margin-top: 1px; }
    .ad-item-times { font-size: .82rem; color: var(--text-dark, #1f2937); margin-top: 4px; display: flex; flex-wrap: wrap; align-items: center; }
    .ad-item-jobs { font-size: .78rem; color: var(--text-light, #6b7280); }
    .ad-item-laporan { margin-top: 6px; }

    .ad-item-actions {
        display: grid; grid-template-columns: repeat(2, 34px); grid-auto-flow: row;
        gap: .4rem; flex-shrink: 0; align-content: start;
    }
    .ad-item-actions form { display: contents; }
    .ad-icon-btn {
        width: 34px; height: 34px; display: flex; align-items: center; justify-content: center;
        border-radius: 10px; background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb);
        border: none; text-decoration: none; font-size: .85rem; cursor: pointer;
    }
    .ad-icon-btn-danger { background: #fee2e2; color: #b91c1c; }
    .ad-icon-btn-success { background: #dcfce7; color: #15803d; }

    .ad-empty { text-align: center; padding: 2.5rem 1rem; color: var(--text-light, #6b7280); }
    .ad-empty i { font-size: 2rem; opacity: .35; margin-bottom: .6rem; display: block; }

    /* Floating Action Button */
    .ad-fab {
        position: fixed; right: 1.1rem; bottom: 1.3rem; width: 56px; height: 56px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.2rem;
        box-shadow: 0 10px 24px rgba(0,0,0,.22); z-index: 1030; text-decoration: none;
    }
    .ad-fab-success { background: linear-gradient(135deg, #22c55e, #16a34a); }
    .ad-fab-danger  { background: linear-gradient(135deg, #f87171, #dc2626); }
</style>
@endpush

@push('scripts')
<script>
    (function () {
        var PAGE_SIZE = 8;
        var items = Array.prototype.slice.call(document.querySelectorAll('#riwayatList .ad-item'));
        var searchInput = document.getElementById('riwayatSearch');
        var filterChips = document.querySelectorAll('#statusFilterGroup .ad-filter-chip');
        var loadMoreBtn = document.getElementById('loadMore');
        var loadMoreWrap = document.getElementById('loadMoreWrap');
        var noResult = document.getElementById('noResult');

        var activeFilter = '';
        var visibleCount = PAGE_SIZE;

        function applyFilters() {
            var term = ((searchInput && searchInput.value) || '').toLowerCase().trim();
            var matched = items.filter(function (el) {
                var matchesSearch = term === '' || el.getAttribute('data-search').indexOf(term) !== -1;
                var matchesStatus = activeFilter === '' || el.getAttribute('data-status') === activeFilter;
                return matchesSearch && matchesStatus;
            });

            items.forEach(function (el) { el.style.display = 'none'; });
            matched.slice(0, visibleCount).forEach(function (el) { el.style.display = ''; });

            loadMoreWrap?.classList.toggle('d-none', matched.length <= visibleCount);
            noResult?.classList.toggle('d-none', matched.length !== 0);
        }

        searchInput?.addEventListener('keyup', function () {
            visibleCount = PAGE_SIZE;
            applyFilters();
        });

        filterChips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                filterChips.forEach(function (c) { c.classList.remove('active'); });
                chip.classList.add('active');
                activeFilter = chip.getAttribute('data-filter');
                visibleCount = PAGE_SIZE;
                applyFilters();
            });
        });

        loadMoreBtn?.addEventListener('click', function () {
            visibleCount += PAGE_SIZE;
            applyFilters();
        });

        applyFilters();

        // ── Countdown tempo laporan kegiatan (maks 2 hari setelah absen pulang) ──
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

    // Toggle dropdown "Laporan Belum Lengkap" (manual, tidak bergantung ke
    // data-bs-toggle supaya perilaku buka/tutup-nya pasti konsisten).
    function toggleLaporanBelumLengkap(trigger) {
        var body = document.getElementById('laporanBelumLengkapList');
        if (!body) return;

        var isOpen = body.style.display !== 'none';
        body.style.display = isOpen ? 'none' : 'block';
        trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
    }
</script>
@endpush
