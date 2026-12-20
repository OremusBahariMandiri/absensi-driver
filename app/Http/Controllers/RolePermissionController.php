<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RolePermissionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'superadmin']);
    }

    /**
     * Tampilkan form matriks izin (menu x operasi) untuk satu role.
     */
    public function edit(Role $role)
    {
        $permissions = Permission::orderBy('kelompok')->orderBy('nama_menu')->get();

        $existing = RolePermission::where('id_role', $role->id_kode)->get()->keyBy('id_permission');

        return view('roles.matrix', compact('role', 'permissions', 'existing'));
    }

    /**
     * Simpan matriks izin untuk role tersebut.
     */
    public function update(Request $request, Role $role)
    {
        $menuAccess = $request->input('menu_access', []);

        // Hapus semua baris izin lama milik role ini, lalu tulis ulang dari form.
        RolePermission::where('id_role', $role->id_kode)->delete();

        $permissions = Permission::all()->keyBy('id_kode');

        foreach ($permissions as $idPermission => $permission) {
            $menuKode = $permission->menu_kode;
            if (!isset($menuAccess[$menuKode])) {
                continue;
            }

            RolePermission::create([
                'id_role' => $role->id_kode,
                'id_permission' => $idPermission,
                'tambah_acs' => isset($menuAccess[$menuKode]['tambah']) ? 1 : 0,
                'ubah_acs' => isset($menuAccess[$menuKode]['ubah']) ? 1 : 0,
                'hapus_acs' => isset($menuAccess[$menuKode]['hapus']) ? 1 : 0,
                'download_acs' => isset($menuAccess[$menuKode]['download']) ? 1 : 0,
                'pilih_jenis_acs' => isset($menuAccess[$menuKode]['pilih_jenis']) ? 1 : 0,
                'detail_acs' => isset($menuAccess[$menuKode]['detail']) ? 1 : 0,
                'monitoring_acs' => isset($menuAccess[$menuKode]['monitoring']) ? 1 : 0,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
        }

        return redirect()->route('roles.index')
            ->with('success', "Hak akses untuk role \"{$role->nama_role}\" berhasil disimpan!");
    }
}
