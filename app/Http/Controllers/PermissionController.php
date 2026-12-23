<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'superadmin']);
    }

    public function index()
    {
        $permissions = Permission::orderBy('kelompok')->orderBy('nama_menu')->get();
        return view('permissions.index', compact('permissions'));
    }

    public function create()
    {
        return view('permissions.create');
    }

    protected function generateIdKode(): string
    {
        $last = Permission::orderBy('id', 'desc')->first();
        $next = $last ? ((int) $last->id) + 1 : 1;
        return 'PERM' . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    public function store(Request $request)
    {
        $request->validate([
            'menu_kode' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:m02_dm_permission,menu_kode'],
            'nama_menu' => 'required|string|max:100',
            'kelompok' => 'nullable|string|max:100',
        ]);

        $permission = new Permission();
        $permission->id_kode = $this->generateIdKode();
        $permission->menu_kode = Str::slug($request->menu_kode, '-');
        $permission->nama_menu = $request->nama_menu;
        $permission->kelompok = $request->kelompok;
        $permission->created_by = Auth::id();
        $permission->updated_by = Auth::id();
        $permission->save();

        return redirect()->route('permissions.index')
            ->with('success', 'Permission/menu baru berhasil ditambahkan! Jangan lupa atur hak akses untuk tiap role.');
    }

    public function edit(Permission $permission)
    {
        return view('permissions.edit', compact('permission'));
    }

    public function update(Request $request, Permission $permission)
    {
        $request->validate([
            'menu_kode' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('m02_dm_permission', 'menu_kode')->ignore($permission->id)],
            'nama_menu' => 'required|string|max:100',
            'kelompok' => 'nullable|string|max:100',
        ]);

        $permission->menu_kode = Str::slug($request->menu_kode, '-');
        $permission->nama_menu = $request->nama_menu;
        $permission->kelompok = $request->kelompok;
        $permission->updated_by = Auth::id();
        $permission->save();

        return redirect()->route('permissions.index')->with('success', 'Permission/menu berhasil diperbarui!');
    }

    public function destroy(Permission $permission)
    {
        // Hapus SATU PER SATU (bukan mass-delete query builder) supaya tiap
        // baris RolePermission yang ikut terhapus tetap tercatat di log
        // aktivitas, bukan hilang diam-diam.
        $permission->rolePermissions()->get()->each->delete();
        $permission->delete();

        return redirect()->route('permissions.index')->with('success', 'Permission/menu berhasil dihapus!');
    }
}
