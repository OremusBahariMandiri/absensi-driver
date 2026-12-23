<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserAccessController extends Controller
{

    /**
     * Available menus in the application
     */
    private $availableMenus = [
        'pengguna' => 'Manajemen Pengguna',
        'layanan' => 'Manajemen Layanan',
        'kendaraan' => 'Manajemen Kendaraan',
        'absensi-driver' => 'Absensi Driver',
        'pekerjaan-driver' => 'Pekerjaan Driver',

        // Add more menus as needed
    ];

    /**
     * Show the form for editing user access.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\View\View
     */
    public function edit(User $user)
    {
        // Get all existing user access
        $userAccess = $user->userAccess;

        // Create a mapping of menu to access rights for easier use in the view
        $accessRights = [];
        foreach ($userAccess as $access) {
            $accessRights[$access->menu_acs] = $access;
        }

        return view('users.access', compact('user', 'accessRights'))
            ->with('availableMenus', $this->availableMenus);
    }

    /**
     * Update user access rights.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, User $user)
    {
        $menuAccess = $request->input('menu_access', []);

        // Delete all existing access rights — SATU PER SATU (bukan
        // mass-delete query builder) supaya tiap baris yang dihapus tetap
        // memicu event Eloquent & tercatat di log aktivitas.
        $user->userAccess()->get()->each->delete();

        // Create new access rights based on the form input
        foreach ($this->availableMenus as $menuKey => $menuName) {
            if (isset($menuAccess[$menuKey])) {
                $access = new UserAccess();
                $access->id_kode_a01 = $user->id_kode;
                $access->menu_acs = $menuKey;

                // Set permissions
                $access->tambah_acs = isset($menuAccess[$menuKey]['tambah']) ? 1 : 0;
                $access->ubah_acs = isset($menuAccess[$menuKey]['ubah']) ? 1 : 0;
                $access->hapus_acs = isset($menuAccess[$menuKey]['hapus']) ? 1 : 0;
                $access->download_acs = isset($menuAccess[$menuKey]['download']) ? 1 : 0;
                $access->detail_acs = isset($menuAccess[$menuKey]['detail']) ? 1 : 0;
                $access->monitoring_acs = isset($menuAccess[$menuKey]['monitoring']) ? 1 : 0;

                // Set creator information
                $access->created_by = Auth::id();
                $access->updated_by = Auth::id();

                // Generate a unique id_kode (you might want to customize this logic)
                $lastAccess = UserAccess::orderBy('id_kode', 'desc')->first();
                $access->id_kode = $lastAccess ? ($lastAccess->id_kode + 1) : 1;

                $access->save();
            }
        }

        return redirect()->route('users.index')
            ->with('success', 'Hak akses pengguna berhasil diperbarui!');
    }
}