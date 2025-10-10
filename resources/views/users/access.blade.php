@extends('layouts.app')

@section('content')
<div class="container">
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Kelola Hak Akses: {{ $user->nama_kry }}</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('users.access.update', $user->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle-fill me-2"></i> Pilih menu dan hak akses yang ingin diberikan kepada pengguna ini.
                    </div>
                </div>

                <!-- Show special notice for superadmins -->
                @if($user->isSuperAdmin())
                <div class="mb-3">
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <strong>Perhatian:</strong> Pengguna ini adalah Superadmin dan secara default memiliki semua hak akses. Pengaturan di bawah ini hanya akan berlaku jika peran pengguna diubah.
                    </div>
                </div>
                @endif

                <div class="table-responsive mb-4">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th width="250">Menu</th>
                                <th class="text-center">Tambah</th>
                                <th class="text-center">Ubah</th>
                                <th class="text-center">Hapus</th>
                                <th class="text-center">Download</th>
                                <th class="text-center">Detail</th>
                                <th class="text-center">Monitoring</th>
                                <th class="text-center" width="100">Semua</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($availableMenus as $menuKey => $menuName)
                            <tr>
                                <td>
                                    {{ $menuName }}
                                    <!-- Hidden input to track which menus are being processed -->
                                    <input type="hidden" name="menu_keys[]" value="{{ $menuKey }}">
                                </td>
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center">
                                        <input class="form-check-input permission-checkbox" type="checkbox"
                                               name="menu_access[{{ $menuKey }}][tambah]"
                                               id="{{ $menuKey }}_tambah"
                                               data-menu="{{ $menuKey }}"
                                               {{ isset($accessRights[$menuKey]) && $accessRights[$menuKey]->tambah_acs ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center">
                                        <input class="form-check-input permission-checkbox" type="checkbox"
                                               name="menu_access[{{ $menuKey }}][ubah]"
                                               id="{{ $menuKey }}_ubah"
                                               data-menu="{{ $menuKey }}"
                                               {{ isset($accessRights[$menuKey]) && $accessRights[$menuKey]->ubah_acs ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center">
                                        <input class="form-check-input permission-checkbox" type="checkbox"
                                               name="menu_access[{{ $menuKey }}][hapus]"
                                               id="{{ $menuKey }}_hapus"
                                               data-menu="{{ $menuKey }}"
                                               {{ isset($accessRights[$menuKey]) && $accessRights[$menuKey]->hapus_acs ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center">
                                        <input class="form-check-input permission-checkbox" type="checkbox"
                                               name="menu_access[{{ $menuKey }}][download]"
                                               id="{{ $menuKey }}_download"
                                               data-menu="{{ $menuKey }}"
                                               {{ isset($accessRights[$menuKey]) && $accessRights[$menuKey]->download_acs ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center">
                                        <input class="form-check-input permission-checkbox" type="checkbox"
                                               name="menu_access[{{ $menuKey }}][detail]"
                                               id="{{ $menuKey }}_detail"
                                               data-menu="{{ $menuKey }}"
                                               {{ isset($accessRights[$menuKey]) && $accessRights[$menuKey]->detail_acs ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center">
                                        <input class="form-check-input permission-checkbox" type="checkbox"
                                               name="menu_access[{{ $menuKey }}][monitoring]"
                                               id="{{ $menuKey }}_monitoring"
                                               data-menu="{{ $menuKey }}"
                                               {{ isset($accessRights[$menuKey]) && $accessRights[$menuKey]->monitoring_acs ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center">
                                        <input class="form-check-input select-all" type="checkbox"
                                               id="select_all_{{ $menuKey }}"
                                               data-menu="{{ $menuKey }}"
                                               {{ isset($accessRights[$menuKey]) &&
                                                  $accessRights[$menuKey]->tambah_acs &&
                                                  $accessRights[$menuKey]->ubah_acs &&
                                                  $accessRights[$menuKey]->hapus_acs &&
                                                  $accessRights[$menuKey]->download_acs &&
                                                  $accessRights[$menuKey]->detail_acs &&
                                                  $accessRights[$menuKey]->monitoring_acs ? 'checked' : '' }}>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary">Simpan Hak Akses</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle "Select All" checkboxes
    document.querySelectorAll('.select-all').forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            const menu = this.dataset.menu;
            const isChecked = this.checked;

            // Check/uncheck all permission checkboxes for this menu
            document.querySelectorAll(`.permission-checkbox[data-menu="${menu}"]`).forEach(function(permCheckbox) {
                permCheckbox.checked = isChecked;
            });
        });
    });

    // Update "Select All" checkbox when individual permissions change
    document.querySelectorAll('.permission-checkbox').forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            const menu = this.dataset.menu;
            const selectAllCheckbox = document.getElementById(`select_all_${menu}`);
            const allCheckboxes = document.querySelectorAll(`.permission-checkbox[data-menu="${menu}"]`);
            const allChecked = Array.from(allCheckboxes).every(cb => cb.checked);

            selectAllCheckbox.checked = allChecked;
        });
    });
});
</script>
@endpush
@endsection
