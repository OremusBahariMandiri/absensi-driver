@extends('layouts.app')

@section('content')
<div class="container">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Detail Pengguna</h5>
            <div>
                @if(auth()->user()->hasAccess('users', 'ubah'))
                <a href="{{ route('users.edit', $user->id_kode) }}" class="btn btn-warning">Edit</a>
                @endif

                <a href="{{ route('users.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
        </div>
        <div class="card-body">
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
                                @if($user->role == 'superadmin')
                                <span class="badge bg-danger">Superadmin</span>
                                @elseif($user->role == 'admin')
                                <span class="badge bg-primary">Admin</span>
                                @else
                                <span class="badge bg-success">Driver</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Display user access rights if current user is superadmin -->
                @if(auth()->user()->isSuperAdmin())
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">Hak Akses</h6>
                            <a href="{{ route('users.access.edit', $user->id_kode) }}" class="btn btn-sm btn-secondary">
                                <i class="bi bi-key"></i> Kelola Hak Akses
                            </a>
                        </div>
                        <div class="card-body">
                            @if(count($user->userAccess) > 0)
                            <ul class="list-group">
                                @foreach($user->userAccess as $access)
                                <li class="list-group-item">
                                    <strong>{{ ucfirst($access->menu_acs) }}</strong>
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
                            <p class="text-muted text-center mb-0">Tidak ada hak akses yang diberikan</p>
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
