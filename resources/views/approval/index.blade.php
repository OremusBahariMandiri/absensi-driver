@extends('layouts.app')

@section('content')
<div class="ap-page">

    {{-- ===== Header ===== --}}
    <div class="ap-header">
        <div>
            <h1 class="ap-title">Pengajuan Approval</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 ap-breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Pengajuan Approval</li>
                </ol>
            </nav>
        </div>
        @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('approval', 'tambah'))
        <a href="{{ route('approval.create') }}" class="ap-cta">
            <i class="fas fa-plus"></i>
            <span>Ajukan Approval Baru</span>
        </a>
        @endif
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show ap-alert" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- ===== Ringkasan ===== --}}
    @php
        $jmlBerjalan = $pengajuan->where('status', 'berjalan')->count();
        $jmlSelesai  = $pengajuan->where('status', 'selesai')->count();
        $jmlDitolak  = $pengajuan->where('status', 'ditolak')->count();
    @endphp
    <div class="ap-stats">
        <div class="ap-stat">
            <div class="ap-stat-icon ap-stat-warning"><i class="fas fa-hourglass-half"></i></div>
            <div>
                <div class="ap-stat-value">{{ $jmlBerjalan }}</div>
                <div class="ap-stat-label">Berjalan</div>
            </div>
        </div>
        <div class="ap-stat">
            <div class="ap-stat-icon ap-stat-success"><i class="fas fa-check-circle"></i></div>
            <div>
                <div class="ap-stat-value">{{ $jmlSelesai }}</div>
                <div class="ap-stat-label">Selesai</div>
            </div>
        </div>
        <div class="ap-stat">
            <div class="ap-stat-icon ap-stat-danger"><i class="fas fa-times-circle"></i></div>
            <div>
                <div class="ap-stat-value">{{ $jmlDitolak }}</div>
                <div class="ap-stat-label">Ditolak</div>
            </div>
        </div>
    </div>

    {{-- ===== Search & Filter ===== --}}
    <form method="GET" action="{{ route('approval.index') }}" class="ap-filter-bar">
        <div class="ap-filter-search">
            <i class="fas fa-search"></i>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama pengajuan atau nama driver...">
        </div>
        <select name="status" class="ap-filter-select" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="berjalan" {{ request('status') === 'berjalan' ? 'selected' : '' }}>Berjalan</option>
            <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
            <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
        </select>
        <select name="driver" class="ap-filter-select" onchange="this.form.submit()">
            <option value="">Semua Driver</option>
            @foreach($drivers as $d)
            <option value="{{ $d->id_kode }}" {{ request('driver') == $d->id_kode ? 'selected' : '' }}>{{ $d->nama_kry }}</option>
            @endforeach
        </select>
        <input type="month" name="bulan" value="{{ request('bulan') }}" class="ap-filter-select" onchange="this.form.submit()">
        <button type="submit" class="ap-filter-btn"><i class="fas fa-filter"></i> Terapkan</button>
        @if(request('search') || request('status') || request('driver') || request('bulan'))
        <a href="{{ route('approval.index') }}" class="ap-filter-reset"><i class="fas fa-times"></i> Reset</a>
        @endif
    </form>

    {{-- ===== Daftar Pengajuan ===== --}}
    <div class="ap-section">
        <div class="ap-section-header">
            <h2><i class="fas fa-file-signature me-2 text-muted"></i>Daftar Pengajuan</h2>
        </div>

        @if($pengajuan->count())
        {{-- ===== Tampilan DESKTOP/LAPTOP: tabel (tidak diubah) ===== --}}
        <div class="ap-table-scroll d-none d-md-block">
        <table class="ap-table">
            <thead>
                <tr>
                    <th style="width:44px">No</th>
                    <th>Nama Pengajuan</th>
                    <th>Driver</th>
                    <th>Periode</th>
                    <th>Status</th>
                    <th>Tahap Aktif</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pengajuan as $p)
                @php
                    $statusChip = match($p->status) {
                        'berjalan' => 'chip-warning',
                        'selesai'  => 'chip-success',
                        'ditolak'  => 'chip-danger',
                        default    => 'chip-muted',
                    };
                    $tahapIni = $p->tahap->firstWhere('urutan', $p->tahap_aktif);
                @endphp
                <tr>
                    <td class="text-muted">{{ $pengajuan->firstItem() + $loop->index }}</td>
                    <td class="ap-td-main">{{ $p->nama_pengajuan ?: ($p->driver->nama_kry ?? '-') }}</td>
                    <td>{{ $p->driver->nama_kry ?? '-' }}</td>
                    <td class="text-nowrap">
                        <i class="fas fa-calendar-day me-1 text-muted"></i>
                        {{ \Carbon\Carbon::parse($p->periode_awal)->format('d/m/Y') }}
                        &ndash; {{ \Carbon\Carbon::parse($p->periode_akhir)->format('d/m/Y') }}
                    </td>
                    <td><span class="chip {{ $statusChip }}">{{ $p->status_label }}</span></td>
                    <td>
                        @if($p->status === 'berjalan' && $tahapIni)
                        <span class="chip chip-sm chip-muted">Tahap {{ $tahapIni->urutan }}/3</span>
                        <span class="ap-item-stage-label">{{ $tahapIni->label_jabatan }}</span>
                        @else
                        <span class="text-muted">&mdash;</span>
                        @endif
                    </td>
                    <td class="text-center text-nowrap">
                        <a href="{{ route('approval.show', $p->id_kode) }}" class="ap-item-action-btn ap-item-action-view" title="Lihat Detail">
                            <i class="fas fa-eye"></i>
                        </a>
                        @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('approval', 'ubah'))
                        <a href="{{ route('approval.edit', $p->id_kode) }}" class="ap-item-action-btn" title="Ubah">
                            <i class="fas fa-pen"></i>
                        </a>
                        @endif
                        @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('approval', 'hapus'))
                        <form action="{{ route('approval.destroy', $p->id_kode) }}" method="POST" class="d-inline"
                            onsubmit="return confirm('Hapus pengajuan approval untuk {{ $p->driver->nama_kry ?? '-' }} periode ini?{{ $p->tahap->contains(fn ($t) => $t->status !== 'menunggu') ? ' Beberapa tahap sudah diproses/TTE sudah terbit, dan akan ikut terhapus permanen.' : '' }} Tindakan ini tidak bisa dibatalkan.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ap-item-action-btn ap-item-action-danger" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        {{-- ===== Tampilan HP: card list, mengikuti pola halaman Absensi &
             Pekerjaan (resources/views/absensi-driver/index.blade.php) ===== --}}
        <div class="ap-list d-md-none">
            @foreach($pengajuan as $p)
            @php
                $statusChip = match($p->status) {
                    'berjalan' => 'chip-warning',
                    'selesai'  => 'chip-success',
                    'ditolak'  => 'chip-danger',
                    default    => 'chip-muted',
                };
                $tahapIni = $p->tahap->firstWhere('urutan', $p->tahap_aktif);
                $dotClass = match($p->status) {
                    'selesai'  => 'dot-done',
                    'ditolak'  => 'dot-danger',
                    default    => 'dot-active',
                };
            @endphp
            <div class="ap-item">
                <div class="ap-item-dot {{ $dotClass }}"></div>

                <div class="ap-item-main">
                    <div class="ap-item-top">
                        <span class="ap-item-title">{{ $p->nama_pengajuan ?: ($p->driver->nama_kry ?? '-') }}</span>
                        <span class="chip chip-sm {{ $statusChip }}">{{ $p->status_label }}</span>
                    </div>
                    <div class="ap-item-sub">{{ $p->driver->nama_kry ?? '-' }}</div>
                    <div class="ap-item-period">
                        <i class="fas fa-calendar-day me-1 text-muted"></i>
                        {{ \Carbon\Carbon::parse($p->periode_awal)->format('d/m/Y') }}
                        &ndash; {{ \Carbon\Carbon::parse($p->periode_akhir)->format('d/m/Y') }}
                    </div>
                    @if($p->status === 'berjalan' && $tahapIni)
                    <div class="ap-item-stage">
                        <span class="chip chip-sm chip-muted">Tahap {{ $tahapIni->urutan }}/3</span>
                        <span class="ap-item-stage-label">{{ $tahapIni->label_jabatan }}</span>
                    </div>
                    @endif
                </div>

                <div class="ap-item-actions">
                    <a href="{{ route('approval.show', $p->id_kode) }}" class="ap-icon-btn ap-icon-btn-view" title="Lihat Detail">
                        <i class="fas fa-eye"></i>
                    </a>
                    @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('approval', 'ubah'))
                    <a href="{{ route('approval.edit', $p->id_kode) }}" class="ap-icon-btn" title="Ubah">
                        <i class="fas fa-pen"></i>
                    </a>
                    @endif
                    @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('approval', 'hapus'))
                    <form action="{{ route('approval.destroy', $p->id_kode) }}" method="POST"
                        onsubmit="return confirm('Hapus pengajuan approval untuk {{ $p->driver->nama_kry ?? '-' }} periode ini?{{ $p->tahap->contains(fn ($t) => $t->status !== 'menunggu') ? ' Beberapa tahap sudah diproses/TTE sudah terbit, dan akan ikut terhapus permanen.' : '' }} Tindakan ini tidak bisa dibatalkan.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="ap-icon-btn ap-icon-btn-danger" title="Hapus">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="ap-empty">
            <i class="fas fa-inbox"></i>
            <p class="mb-0">Belum ada pengajuan approval.</p>
        </div>
        @endif
    </div>

    <div class="mt-3">
        {{ $pengajuan->links() }}
    </div>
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
    .ap-title { font-size: 1.5rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0 0 .1rem; }
    .ap-breadcrumb { font-size: .85rem; }
    .ap-alert { border-radius: 14px; border: none; }

    .ap-cta {
        display: inline-flex; align-items: center; gap: .5rem;
        padding: .7rem 1.25rem; border-radius: 999px; font-weight: 600; font-size: .9rem;
        color: #fff; text-decoration: none; box-shadow: 0 6px 16px rgba(37,99,235,.25);
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        transition: transform .15s ease;
    }
    .ap-cta:hover { transform: translateY(-1px); color: #fff; }

    .ap-stats { display: flex; gap: .75rem; flex-wrap: wrap; margin-bottom: 1.25rem; }
    .ap-stat {
        flex: 1; min-width: 150px; display: flex; align-items: center; gap: .75rem;
        background: #fff; border-radius: 16px; padding: .9rem 1.1rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.05); border: 1px solid var(--border-color, #e5e7eb);
    }
    .ap-stat-icon {
        width: 42px; height: 42px; min-width: 42px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center; font-size: 1.05rem;
    }
    .ap-stat-warning { background: #fef3c7; color: #b45309; }
    .ap-stat-success { background: #dcfce7; color: #15803d; }
    .ap-stat-danger  { background: #fee2e2; color: #b91c1c; }
    .ap-stat-value { font-size: 1.2rem; font-weight: 700; color: var(--text-dark, #1f2937); line-height: 1.1; }
    .ap-stat-label { font-size: .78rem; color: var(--text-light, #6b7280); }

    .ap-section { background: #fff; border-radius: 18px; border: 1px solid var(--border-color, #e5e7eb);
        box-shadow: 0 2px 10px rgba(17,24,39,.05); padding: 1.1rem; }
    .ap-section-header { margin-bottom: .75rem; }
    .ap-section-header h2 { font-size: 1.02rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0; }

    .ap-filter-bar {
        display: flex; flex-wrap: wrap; gap: .6rem; align-items: center;
        background: #fff; border-radius: 16px; padding: .85rem 1rem; margin-bottom: 1rem;
        border: 1px solid var(--border-color, #e5e7eb); box-shadow: 0 2px 10px rgba(17,24,39,.05);
    }
    .ap-filter-search {
        display: flex; align-items: center; gap: .5rem; flex: 1; min-width: 220px;
        background: #f8fafc; border: 1px solid var(--border-color, #e5e7eb); border-radius: 10px;
        padding: .5rem .8rem; color: #94a3b8;
    }
    .ap-filter-search input {
        border: none; background: transparent; outline: none; width: 100%; font-size: .85rem; color: #1f2937;
    }
    .ap-filter-select {
        border: 1px solid var(--border-color, #e5e7eb); border-radius: 10px; padding: .5rem .7rem;
        font-size: .85rem; color: #1f2937; background: #f8fafc; min-width: 140px;
    }
    .ap-filter-btn {
        display: inline-flex; align-items: center; gap: .4rem;
        border: none; border-radius: 10px; padding: .55rem 1rem; font-size: .85rem; font-weight: 600;
        color: #fff; background: linear-gradient(135deg, #3b82f6, #1d4ed8); cursor: pointer;
    }
    .ap-filter-reset {
        display: inline-flex; align-items: center; gap: .35rem;
        font-size: .83rem; color: #dc2626; text-decoration: none; font-weight: 600; padding: .55rem .4rem;
    }
    .ap-filter-reset:hover { color: #b91c1c; }

    .ap-table-scroll { overflow-x: auto; }
    .ap-table { width: 100%; border-collapse: collapse; font-size: .85rem; }
    .ap-table thead th {
        text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .03em;
        color: var(--text-light, #6b7280); font-weight: 700; padding: .6rem .75rem;
        border-bottom: 2px solid var(--border-color, #e5e7eb); white-space: nowrap;
    }
    .ap-table tbody td {
        padding: .7rem .75rem; border-bottom: 1px solid var(--border-color, #e5e7eb);
        color: var(--text-dark, #1f2937); vertical-align: middle;
    }
    .ap-table tbody tr:last-child td { border-bottom: none; }
    .ap-table tbody tr:hover td { background: #f8fafc; }
    .ap-td-main { font-weight: 700; }

    .ap-item-action-btn {
        width: 34px; height: 34px; border-radius: 10px; border: 1px solid var(--border-color, #e5e7eb);
        background: #f8fafc; color: #475569; display: inline-flex; align-items: center; justify-content: center;
        font-size: .82rem; text-decoration: none; cursor: pointer; margin: 0 2px;
    }
    .ap-item-action-btn:hover { background: #e2e8f0; color: #1f2937; }
    .ap-item-action-view { background: #eff6ff; color: #2563eb; border-color: #bfdbfe; }
    .ap-item-action-view:hover { background: #dbeafe; color: #1d4ed8; }
    .ap-item-action-danger { color: #dc2626; }
    .ap-item-action-danger:hover { background: #fee2e2; color: #b91c1c; }

    .ap-item-stage-label { font-size: .78rem; color: #b45309; font-weight: 600; margin-left: .35rem; }

    .chip {
        display: inline-flex; align-items: center; padding: .28rem .7rem; border-radius: 999px;
        font-size: .75rem; font-weight: 600; white-space: nowrap;
    }
    .chip-sm { padding: .18rem .55rem; font-size: .7rem; }
    .chip-success { background: #dcfce7; color: #15803d; }
    .chip-warning { background: #fef3c7; color: #b45309; }
    .chip-danger  { background: #fee2e2; color: #b91c1c; }
    .chip-muted   { background: #f1f5f9; color: #64748b; }

    .ap-empty { text-align: center; padding: 2.5rem 1rem; color: var(--text-light, #6b7280); }
    .ap-empty i { font-size: 2rem; opacity: .35; margin-bottom: .6rem; display: block; }

    /* ===== Tampilan HP (card list) — meniru pola halaman Absensi & Pekerjaan ===== */
    .ap-list { display: flex; flex-direction: column; gap: .65rem; }
    .ap-item {
        display: flex; align-items: flex-start; gap: .75rem;
        padding: .85rem .9rem; border-radius: 14px; border: 1px solid var(--border-color, #e5e7eb);
        background: #fff;
    }
    .ap-item-dot { width: 10px; height: 10px; border-radius: 50%; margin-top: 6px; flex-shrink: 0; }
    .ap-item-dot.dot-active { background: #f59e0b; box-shadow: 0 0 0 4px #fef3c7; }
    .ap-item-dot.dot-done   { background: #22c55e; box-shadow: 0 0 0 4px #dcfce7; }
    .ap-item-dot.dot-danger { background: #ef4444; box-shadow: 0 0 0 4px #fee2e2; }

    .ap-item-main { flex: 1; min-width: 0; }
    .ap-item-top { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
    .ap-item-title { font-weight: 700; font-size: .9rem; color: var(--text-dark, #1f2937); }
    .ap-item-sub { font-size: .82rem; color: var(--text-light, #6b7280); margin-top: 1px; }
    .ap-item-period { font-size: .8rem; color: var(--text-dark, #1f2937); margin-top: 4px; }
    .ap-item-stage { margin-top: 6px; }

    .ap-item-actions {
        display: grid; grid-template-columns: repeat(2, 34px); grid-auto-flow: row;
        gap: .4rem; flex-shrink: 0; align-content: start;
    }
    .ap-item-actions form { display: contents; }
    .ap-icon-btn {
        width: 34px; height: 34px; display: flex; align-items: center; justify-content: center;
        border-radius: 10px; background: #eff6ff; color: #2563eb;
        border: none; text-decoration: none; font-size: .85rem; cursor: pointer;
    }
    .ap-icon-btn-view { background: #eff6ff; color: #2563eb; }
    .ap-icon-btn-danger { background: #fee2e2; color: #b91c1c; }
</style>
@endpush
