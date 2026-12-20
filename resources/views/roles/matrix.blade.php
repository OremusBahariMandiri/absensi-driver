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
            @php
                $grupPermission = $permissions->groupBy(fn ($p) => $p->kelompok ?: 'Lainnya');
                $opLabel = [
                    'tambah'     => 'Tambah',
                    'ubah'       => 'Ubah',
                    'hapus'      => 'Hapus',
                    'download'   => 'Download',
                ];
                $opLabelLanjutan = [
                    'detail'     => 'Detail',
                    'monitoring' => 'Monitoring',
                ];
            @endphp
            <form action="{{ route('roles.matrix.update', $role->id_kode) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="accordion module-accordion mb-4" id="moduleAccordion">
                    @foreach($grupPermission as $kelompok => $items)
                    @php
                        $groupSlug = \Illuminate\Support\Str::slug($kelompok);
                    @endphp
                    <div class="accordion-item module-card">
                        <h2 class="accordion-header" id="heading-{{ $groupSlug }}">
                            <button class="accordion-button module-card-toggle" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#collapse-{{ $groupSlug }}"
                                    aria-expanded="true" aria-controls="collapse-{{ $groupSlug }}">
                                <span class="module-card-title">
                                    <i class="fas fa-folder-open me-2 text-primary"></i>
                                    {{ $kelompok }}
                                </span>
                                <span class="badge rounded-pill text-bg-light module-count ms-2">{{ $items->count() }} menu</span>
                            </button>
                        </h2>
                        <div id="collapse-{{ $groupSlug }}" class="accordion-collapse collapse show"
                             aria-labelledby="heading-{{ $groupSlug }}" data-bs-parent="#moduleAccordion">
                            <div class="accordion-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-0 module-table">
                                        <thead class="table-light">
                                            @php
                                                $punyaPilihJenis = $items->contains('menu_kode', 'presensi-bulanan');
                                            @endphp
                                            <tr>
                                                <th style="min-width:220px;">Menu</th>
                                                @foreach($opLabel as $op => $label)
                                                <th class="text-center">{{ $label }}</th>
                                                @endforeach
                                                @if($punyaPilihJenis)
                                                <th class="text-center" style="min-width:110px" title="Khusus menu Presensi Bulanan — izin memilih/mencentang basis perhitungan (Absensi/Kegiatan) per hari">
                                                    Pemilihan Jenis
                                                </th>
                                                @endif
                                                @foreach($opLabelLanjutan as $op => $label)
                                                <th class="text-center">{{ $label }}</th>
                                                @endforeach
                                                <th class="text-center" width="90">
                                                    Semua
                                                    <div class="form-check d-flex justify-content-center mt-1">
                                                        <input class="form-check-input select-all-group" type="checkbox"
                                                               data-group="{{ $groupSlug }}"
                                                               title="Centang semua aksi untuk seluruh menu di modul &quot;{{ $kelompok }}&quot;">
                                                    </div>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody data-group="{{ $groupSlug }}">
                                            @foreach($items as $permission)
                                            @php
                                                $current = $existing[$permission->id_kode] ?? null;
                                            @endphp
                                            <tr>
                                                <td>{{ $permission->nama_menu }}</td>
                                                @foreach($opLabel as $op => $label)
                                                <td class="text-center">
                                                    <div class="form-check d-flex justify-content-center">
                                                        <input class="form-check-input permission-checkbox"
                                                               type="checkbox"
                                                               name="menu_access[{{ $permission->menu_kode }}][{{ $op }}]"
                                                               data-menu="{{ $permission->menu_kode }}"
                                                               data-group="{{ $groupSlug }}"
                                                               {{ $current && $current->{$op.'_acs'} ? 'checked' : '' }}>
                                                    </div>
                                                </td>
                                                @endforeach
                                                @if($punyaPilihJenis)
                                                <td class="text-center">
                                                    @if($permission->menu_kode === 'presensi-bulanan')
                                                    <div class="form-check d-flex justify-content-center">
                                                        <input class="form-check-input permission-checkbox"
                                                               type="checkbox"
                                                               name="menu_access[{{ $permission->menu_kode }}][pilih_jenis]"
                                                               data-menu="{{ $permission->menu_kode }}"
                                                               data-group="{{ $groupSlug }}"
                                                               {{ $current && $current->pilih_jenis_acs ? 'checked' : '' }}>
                                                    </div>
                                                    @else
                                                    <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                @endif
                                                @foreach($opLabelLanjutan as $op => $label)
                                                <td class="text-center">
                                                    <div class="form-check d-flex justify-content-center">
                                                        <input class="form-check-input permission-checkbox"
                                                               type="checkbox"
                                                               name="menu_access[{{ $permission->menu_kode }}][{{ $op }}]"
                                                               data-menu="{{ $permission->menu_kode }}"
                                                               data-group="{{ $groupSlug }}"
                                                               {{ $current && $current->{$op.'_acs'} ? 'checked' : '' }}>
                                                    </div>
                                                </td>
                                                @endforeach
                                                <td class="text-center">
                                                    <div class="form-check d-flex justify-content-center">
                                                        <input class="form-check-input select-all-menu" type="checkbox"
                                                               data-menu="{{ $permission->menu_kode }}"
                                                               data-group="{{ $groupSlug }}">
                                                    </div>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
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

@push('styles')
<style>
    .module-accordion .module-card {
        border: 1px solid #e5e7eb;
        border-radius: .5rem;
        overflow: hidden;
        margin-bottom: .75rem;
    }
    .module-accordion .module-card-toggle {
        font-weight: 600;
        background: #f8fafc;
    }
    .module-accordion .module-card-toggle:not(.collapsed) {
        background: #eff6ff;
        box-shadow: none;
    }
    .module-accordion .module-card-title {
        display: flex;
        align-items: center;
    }
    .module-accordion .module-count {
        font-weight: 500;
        font-size: .72rem;
    }
    .module-table th, .module-table td {
        font-size: .85rem;
    }
</style>
@endpush

@push('scripts')
<script>
    // Centang/un-centang semua aksi untuk 1 baris menu.
    document.querySelectorAll('.select-all-menu').forEach(function (master) {
        master.addEventListener('change', function () {
            var menu = this.dataset.menu;
            document.querySelectorAll('.permission-checkbox[data-menu="' + menu + '"]').forEach(function (cb) {
                cb.checked = master.checked;
            });
        });
    });

    // Centang/un-centang semua aksi untuk SELURUH menu dalam 1 modul sekaligus.
    document.querySelectorAll('.select-all-group').forEach(function (master) {
        master.addEventListener('change', function () {
            var group = this.dataset.group;
            document.querySelectorAll('.permission-checkbox[data-group="' + group + '"]').forEach(function (cb) {
                cb.checked = master.checked;
            });
            document.querySelectorAll('.select-all-menu[data-group="' + group + '"]').forEach(function (cb) {
                cb.checked = master.checked;
            });
        });
    });
</script>
@endpush
