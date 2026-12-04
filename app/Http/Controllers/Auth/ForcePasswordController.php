<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ForcePasswordController extends Controller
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
     * Tampilkan halaman wajib ganti password (dipaksa muncul lewat middleware
     * ForcePasswordChange selama akun masih punya flag harus_ganti_password).
     * Kalau user ternyata sudah tidak wajib ganti (misal buka manual lewat
     * URL), langsung lempar ke dashboard saja.
     */
    public function show()
    {
        if (!Auth::user()->harus_ganti_password) {
            return redirect()->route('home');
        }

        return view('auth.force-password');
    }

    /**
     * Proses ganti password wajib.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => 'required',
            'password_kry' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->password_kry)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai']);
        }

        $user->password_kry = $request->password_kry; // Di-hash otomatis oleh mutator
        $user->harus_ganti_password = false;
        $user->updated_by = $user->id_kode;
        $user->save();

        return redirect()->route('home')->with('success', 'Password berhasil diperbarui. Selamat datang!');
    }
}
