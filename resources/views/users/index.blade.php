@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Data Pengguna</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Data Pengguna</li>
    </ol>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-users me-1"></i>
                    Daftar Pengguna
                </div>
                @if(auth()->user()->hasAccess('pengguna', 'tambah'))
                <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i> Tambah Pengguna
                </a>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="dataTable" class="table table-bordered table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center">No</th>
                            <th>NRK</th>
                            <th>Nama</th>
                            <th>Departemen</th>
                            <th>Jabatan</th>
                            <th>Wilayah Kerja</th>
                            <th>Role</th>
                            <th class="text-center">Jam Kerja</th>
                            <th class="text-center">Hari Kerja</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $index => $user)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $user->nrk_kry }}</td>
                            <td>{{ $user->nama_kry }}</td>
                            <td>{{ $user->departemen_kry }}</td>
                            <td>{{ $user->jabatan_kry }}</td>
                            <td>{{ $user->wilker_kry }}</td>
                            <td>
                                @php
                                    $roleBadgeColor = match($user->role) {
                                        'superadmin' => 'bg-danger',
                                        'admin' => 'bg-primary',
                                        'driver' => 'bg-success',
                                        default => 'bg-secondary',
                                    };
                                @endphp
                                <span class="badge {{ $roleBadgeColor }}">{{ strtoupper($user->roleData->nama_role ?? $user->role) }}</span>
                            </td>
                            <td class="text-center">{{ $user->jam_kerja_format }}</td>
                            <td class="text-center">{{ $user->hari_kerja_label }}</td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center">
                                    @if(auth()->user()->hasAccess('pengguna', 'detail'))
                                    <a href="{{ route('users.show', $user->id) }}" class="btn btn-info btn-sm me-1" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @endif

                                    @if(auth()->user()->hasAccess('pengguna', 'ubah'))
                                    <a href="{{ route('users.edit', $user->id) }}" class="btn btn-warning btn-sm me-1" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endif

                                    @if(auth()->user()->isSuperAdmin() && $user->roleData)
                                    <a href="{{ route('roles.matrix.edit', $user->roleData->id_kode) }}" class="btn btn-secondary btn-sm me-1" title="Hak Akses Role: {{ $user->roleData->nama_role }}">
                                        <i class="fas fa-key"></i>
                                    </a>
                                    @endif

                                    @if(auth()->user()->hasAccess('pengguna', 'hapus'))
                                    <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="d-inline delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center">Tidak ada data pengguna</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center mt-4">
                {{ $users->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('#dataTable').DataTable({
            responsive: true,
            language: {
                url: "{{ asset('js/dataTables.indonesian.json') }}"
            }
        });
    });
</script>
@endpush