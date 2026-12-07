@extends('layouts.app')

@section('content')
<div class="container">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Detail Pengguna</h5>
            <div>
                @if(auth()->user()->hasAccess('pengguna', 'ubah'))
                <a href="{{ route('users.edit', $user->id_kode) }}" class="btn btn-warning">Edit</a>
                @endif

                <a href="{{ route('users.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @error('email')
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ $message }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @enderror
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <th width="150">NIK</th>
                            <td>{{ $user->nik_kry }}</td>
                        </tr>
                        <tr>
                            <th>Nama</th>
                            <td>{{ $user->nama_kry }}</td>
                        </tr>
                        <tr>
                            <th>Departemen</th>
                            <td>{{ $user->departemen_kry }}</td>
                        </tr>
                        <tr>
                            <th>Jabatan</th>
                            <td>{{ $user->jabatan_kry }}</td>
                        </tr>
                        <tr>
                            <th>Wilayah Kerja</th>
                            <td>{{ $user->wilker_kry }}</td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td>
                                {{ $user->email ?: '-' }}
                                @if($user->email)
                                    <form action="{{ route('users.test-email', $user->id_kode) }}" method="POST" class="d-inline ms-2">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-paper-plane me-1"></i> Kirim Email Test
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>

                        <tr>
                            <th>Jam Kerja</th>
                            <td>{{ $user->jam_kerja_format }}</td>
                        </tr>
                        <tr>
                            <th>Hari Kerja</th>
                            <td>{{ $user->hari_kerja_label }}</td>
                        </tr>
                        <tr>
                            <th>Role</th>
                            <td>
                                @php
                                    $roleBadgeColor = match($user->role) {
                                        'superadmin' => 'bg-danger',
                                        'admin' => 'bg-primary',
                                        'driver' => 'bg-success',
                                        default => 'bg-secondary',
                                    };
                                @endphp
                                <span class="badge {{ $roleBadgeColor }}">{{ $user->roleData->nama_role ?? ucfirst($user->role) }}</span>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Hak akses sekarang diatur lewat Role (RBAC), bukan per-user lagi -->
                @if(auth()->user()->isSuperAdmin())
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">Hak Akses (Role: {{ $user->roleData->nama_role ?? $user->role }})</h6>
                            @if($user->roleData)
                            <a href="{{ route('roles.matrix.edit', $user->roleData->id_kode) }}" class="btn btn-sm btn-secondary">
                                <i class="bi bi-key"></i> Kelola Hak Akses Role
                            </a>
                            @endif
                        </div>
                        <div class="card-body">
                            @if($user->isSuperAdmin())
                            <p class="text-muted text-center mb-0">Super Admin otomatis memiliki akses penuh ke semua menu.</p>
                            @elseif($user->roleData && count($user->roleData->rolePermissions) > 0)
                            <ul class="list-group">
                                @foreach($user->roleData->rolePermissions as $access)
                                <li class="list-group-item">
                                    <strong>{{ optional($access->permission)->nama_menu ?? '-' }}</strong>
                                    <div class="mt-2 d-flex flex-wrap gap-1">
                                        @if($access->tambah_acs)
                                        <span class="badge bg-success">Tambah</span>
                                        @endif

                                        @if($access->ubah_acs)
                                        <span class="badge bg-warning text-dark">Ubah</span>
                                        @endif

                                        @if($access->hapus_acs)
                                        <span class="badge bg-danger">Hapus</span>
                                        @endif

                                        @if($access->download_acs)
                                        <span class="badge bg-info">Download</span>
                                        @endif

                                        @if($access->detail_acs)
                                        <span class="badge bg-primary">Detail</span>
                                        @endif

                                        @if($access->monitoring_acs)
                                        <span class="badge bg-secondary">Monitoring</span>
                                        @endif
                                    </div>
                                </li>
                                @endforeach
                            </ul>
                            @else
                            <p class="text-muted text-center mb-0">Role ini belum diberi hak akses menu apapun</p>
                            @endif
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
