<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the settings page.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        return view('setting.index');
    }

    /**
     * Update the user's profile information.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'nama_kry' => 'required|string|max:100',
            'departemen_kry' => 'required|string|max:50',
            'jabatan_kry' => 'required|string|max:50',
            'wilker_kry' => 'required|string|max:50',
        ]);

        $user->nama_kry = $request->nama_kry;
        $user->departemen_kry = $request->departemen_kry;
        $user->jabatan_kry = $request->jabatan_kry;
        $user->wilker_kry = $request->wilker_kry;
        $user->updated_by = $user->id_kode;
        $user->save();

        return redirect()->route('setting.index')
            ->with('success', 'Profil berhasil diperbarui!');
    }

    /**
     * Update the user's password.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => 'required',
            'password_kry' => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required'
        ]);

        // Check if current password matches
        if (!Hash::check($request->current_password, $user->password_kry)) {
            return back()
                ->withErrors(['current_password' => 'Password saat ini tidak sesuai'])
                ->withInput();
        }

        // Update password
        $user->password_kry = $request->password_kry; // Will be hashed by the mutator
        $user->updated_by = $user->id_kode;
        $user->save();

        return redirect()->route('setting.index')
            ->with('success', 'Password berhasil diperbarui!');
    }
}