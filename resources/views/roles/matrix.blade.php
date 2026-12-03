@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Hak Akses: {{ $role->nama_role }}</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Role & Hak Akses</a></li>
        <li class="breadcrumb-item active">Hak Akses: {{ $role->nama_role }}</li>
    </ol>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-key me-1"></i>
            Atur Menu & Aksi untuk Role "{{ $role->nama_role }}"
        </div>
        <div class="card-body">
            @if($role->slug === 'superadmin')
            <div class="alert alert-warning">
                <i class="fas fa-triangle-exclamation me-1"></i>
                <strong>Perhatian:</strong> Super Admin secara otomatis memiliki akses penuh ke semua menu dari dalam kode
                aplikasi, apapun pengaturan di bawah ini. Pengaturan ini hanya berpengaruh jika suatu saat role ini
                diubah menjadi bukan Super Admin.
            </div>
            @endif

            @if($permissions->isEmpty())
            <div class="alert alert-info mb-0">
                Belum ada menu/permission yang terdaftar. Tambahkan dulu di
                <a href="{{ route('permissions.index') }}">Master Permission</a>.
            </div>
            @else
            <form action="{{ route('roles.matrix.update', $role->id_kode) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width:200px;">Menu</th>
                                <th class="text-center">Tambah</th>
                                <th class="text-center">Ubah</th>
                                <th class="text-center">Hapus</th>
                                <th class="text-center">Download</th>
                                <th class="text-center">Detail</th>
                                <th class="text-center">Monitoring</th>
                                <th class="text-center" width="90">Semua</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($permissions as $permission)
                            @php
                                $current = $existing[$permission->id_kode] ?? null;
                            @endphp
                            <tr>
                                <td>
                                    {{ $permission->nama_menu }}
                                    @if($permission->kelompok)
                                        <div class="text-muted small">{{ $permission->kelompok }}</div>
                                    @endif
                                </td>
                                @foreach(['tambah','ubah','hapus','download','detail','monitoring'] as $op)
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center">
                                        <input class="form-check-input permission-checkbox"
                                               type="checkbox"
                                               name="menu_access[{{ $permission->menu_kode }}][{{ $op }}]"
                                               data-menu="{{ $permission->menu_kode }}"
                                               {{ $current && $current->{$op.'_acs'} ? 'checked' : '' }}>
                                    </div>
                                </td>
                                @endforeach
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center">
                                        <input class="form-check-input select-all-menu" type="checkbox" data-menu="{{ $permission->menu_kode }}">
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i> Simpan Hak Akses
                </button>
                <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.select-all-menu').forEach(function (master) {
        master.addEventListener('change', function () {
            var menu = this.dataset.menu;
            document.querySelectorAll('.permission-checkbox[data-menu="' + menu + '"]').forEach(function (cb) {
                cb.checked = master.checked;
            });
        });
    });
</script>
@endpush
