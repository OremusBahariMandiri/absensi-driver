@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Log Aktivitas</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Log Aktivitas</li>
    </ol>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="alert alert-info">
        <i class="fas fa-info-circle me-1"></i>
        Halaman ini mencatat seluruh aktivitas penting di aplikasi: login/logout pengguna,
        serta setiap data yang ditambahkan, diubah, atau dihapus di menu mana pun.
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-filter me-1"></i> Filter
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('log-aktivitas.index') }}" class="row g-3">
                <div class="col-md-2">
                    <label class="form-label">Jenis Aktivitas</label>
                    <select name="aktivitas" class="form-select">
                        <option value="">Semua</option>
                        @foreach(['login' => 'Login', 'logout' => 'Logout', 'login_gagal' => 'Login Gagal', 'create' => 'Tambah Data', 'update' => 'Ubah Data', 'delete' => 'Hapus Data'] as $val => $label)
                            <option value="{{ $val }}" @selected(request('aktivitas') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Modul</label>
                    <select name="modul" class="form-select">
                        <option value="">Semua</option>
                        @foreach($daftarModul as $modul)
                            <option value="{{ $modul }}" @selected(request('modul') === $modul)>{{ ucwords(str_replace('-', ' ', $modul)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Pengguna</label>
                    <input type="text" name="user" class="form-control" placeholder="Nama / NRK" value="{{ request('user') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" name="dari_tanggal" class="form-control" value="{{ request('dari_tanggal') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" name="sampai_tanggal" class="form-control" value="{{ request('sampai_tanggal') }}">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-search me-1"></i> Cari
                    </button>
                    <a href="{{ route('log-aktivitas.index') }}" class="btn btn-outline-secondary" title="Reset">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-list me-1"></i> Daftar Aktivitas
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center">No</th>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th class="text-center">Aktivitas</th>
                            <th>Modul</th>
                            <th>Deskripsi</th>
                            <th>IP Address</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $index => $log)
                        <tr>
                            <td class="text-center">{{ $logs->firstItem() + $index }}</td>
                            <td>{{ $log->created_at?->format('d-m-Y H:i:s') }}</td>
                            <td>
                                {{ $log->user_nama ?? 'System' }}
                                @if($log->user_nrk)
                                    <div class="text-muted small">{{ $log->user_nrk }}</div>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $log->aktivitas_badge }}">{{ $log->aktivitas_label }}</span>
                            </td>
                            <td>{{ $log->modul ? ucwords(str_replace('-', ' ', $log->modul)) : '-' }}</td>
                            <td>{{ $log->deskripsi }}</td>
                            <td>{{ $log->ip_address }}</td>
                            <td class="text-center">
                                @if($log->data_lama || $log->data_baru)
                                <a href="{{ route('log-aktivitas.show', $log->id) }}" class="btn btn-info btn-sm" title="Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @else
                                -
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center">Belum ada aktivitas tercatat</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center mt-4">
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
