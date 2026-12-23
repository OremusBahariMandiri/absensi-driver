<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'superadmin']);
    }

    public function index()
    {
        $roles = Role::withCount('users')->orderBy('nama_role')->get();
        return view('roles.index', compact('roles'));
    }

    public function create()
    {
        return view('roles.create');
    }

    protected function generateIdKode(): string
    {
        $last = Role::orderBy('id', 'desc')->first();
        $next = $last ? ((int) $last->id) + 1 : 1;
        return 'ROLE' . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_role' => 'required|string|max:100',
            'slug' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:m01_dm_role,slug'],
            'keterangan' => 'nullable|string|max:255',
        ]);

        $role = new Role();
        $role->id_kode = $this->generateIdKode();
        $role->nama_role = $request->nama_role;
        $role->slug = Str::slug($request->slug, '-');
        $role->keterangan = $request->keterangan;
        $role->is_system = false;
        $role->created_by = Auth::id();
        $role->updated_by = Auth::id();
        $role->save();

        return redirect()->route('roles.matrix.edit', $role->id_kode)
            ->with('success', 'Role berhasil ditambahkan! Silakan atur hak akses menu di bawah ini.');
    }

    public function edit(Role $role)
    {
        return view('roles.edit', compact('role'));
    }

    public function update(Request $request, Role $role)
    {
        $request->validate([
            'nama_role' => 'required|string|max:100',
            'slug' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('m01_dm_role', 'slug')->ignore($role->id)],
            'keterangan' => 'nullable|string|max:255',
        ]);

        // Jika slug berubah, ikut update kolom role di semua user yang memakai role ini
        $oldSlug = $role->slug;
        $newSlug = Str::slug($request->slug, '-');

        $role->nama_role = $request->nama_role;
        $role->slug = $newSlug;
        $role->keterangan = $request->keterangan;
        $role->updated_by = Auth::id();
        $role->save();

        if ($oldSlug !== $newSlug) {
            // Update SATU PER SATU (bukan mass-update query builder) supaya
            // tiap perubahan role user tetap memicu event Eloquent dan ikut
            // tercatat otomatis di log aktivitas (audit trail) — mass update
            // lewat query builder tidak memicu event per-model.
            \App\Models\User::where('role', $oldSlug)->get()->each(function ($u) use ($newSlug) {
                $u->update(['role' => $newSlug]);
            });
        }

        return redirect()->route('roles.index')->with('success', 'Role berhasil diperbarui!');
    }

    public function destroy(Role $role)
    {
        if ($role->is_system) {
            return redirect()->route('roles.index')
                ->with('error', 'Role bawaan sistem (Super Admin, Admin, Driver) tidak dapat dihapus.');
        }

        if ($role->users()->count() > 0) {
            return redirect()->route('roles.index')
                ->with('error', 'Role ini masih dipakai oleh pengguna, pindahkan dulu pengguna tersebut ke role lain.');
        }

        // Satu per satu, bukan mass-delete, supaya tercatat di log aktivitas.
        $role->rolePermissions()->get()->each->delete();
        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Role berhasil dihapus!');
    }
}
