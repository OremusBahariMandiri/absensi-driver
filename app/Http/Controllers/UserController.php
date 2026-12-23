<?php

namespace App\Http\Controllers;

use App\Mail\TestEmailPenggunaMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('check.access:pengguna')->only('index');
        $this->middleware('check.access:pengguna,detail')->only('show', 'kirimTestEmail');
        $this->middleware('check.access:pengguna,tambah')->only('create', 'store');
        $this->middleware('check.access:pengguna,ubah')->only('edit', 'update');
        $this->middleware('check.access:pengguna,hapus')->only('destroy');
    }

    /**
     * Display a listing of the users.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $users = User::paginate(10);
        return view('users.index', compact('users'));
    }

    /**
     * Show the form for creating a new user.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $roles = Role::orderBy('nama_role')->get();
        return view('users.create', compact('roles'));
    }

    /**
     * Generate a unique ID code for the user.
     *
     * @return string
     */
    protected function generateIdKode()
    {
        // Get the last user ID
        $lastUser = User::orderBy('id_kode', 'desc')->first();

        if (!$lastUser) {
            return 'USR001'; // First user
        }

        // Extract the numeric part
        $lastId = $lastUser->id_kode;
        $numericPart = intval(substr($lastId, 3));

        // Generate new ID
        $newNumeric = $numericPart + 1;
        return 'USR' . str_pad($newNumeric, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Store a newly created user in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            'nrk_kry' => 'required|unique:a01_dm_user,nrk_kry',
            'nama_kry' => 'required|string|max:100',
            'email' => 'nullable|email|max:100|unique:a01_dm_user,email',
            'departemen_kry' => 'required|string|max:50',
            'jabatan_kry' => 'required|string|max:50',
            'wilker_kry' => 'required|string|max:50',
            'password_kry' => 'required|min:8',
            'role' => ['required', Rule::in(Role::pluck('slug')->toArray())],
            'jam_kerja_jam'    => 'nullable|integer|min:0|max:23',
            'jam_kerja_menit'  => 'nullable|integer|min:0|max:59',
            'hari_kerja_dari'  => 'nullable|string',
            'hari_kerja_sampai'=> 'nullable|string',
        ]);

        $user = new User();
        $user->id_kode = $this->generateIdKode();
        $user->nrk_kry = $request->nrk_kry;
        $user->nama_kry = $request->nama_kry;
        $user->email = $request->email ?: null;
        $user->departemen_kry = $request->departemen_kry;
        $user->jabatan_kry = $request->jabatan_kry;
        $user->wilker_kry = $request->wilker_kry;
        $user->password_kry = $request->password_kry; // Already hashed by the mutator
        $user->harus_ganti_password = true; // Wajib ganti password saat login pertama kali
        $user->role = $request->role;
        if ($request->filled('jam_kerja_jam') || $request->filled('jam_kerja_menit')) {
            $user->jam_kerja = (($request->jam_kerja_jam ?? 0) * 60) + ($request->jam_kerja_menit ?? 0);
        }
        $user->hari_kerja_dari   = $request->hari_kerja_dari ?: null;
        $user->hari_kerja_sampai = $request->hari_kerja_sampai ?: null;
        $user->created_by = Auth::id();
        $user->updated_by = Auth::id();

        $user->save();

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil ditambahkan!');
    }

    /**
     * Display the specified user.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\View\View
     */
    public function show(User $user)
    {
        return view('users.show', compact('user'));
    }

    /**
     * Kirim email test ke alamat email pengguna, supaya admin bisa
     * memastikan alamat email yang diinput sudah benar & bisa menerima
     * email dari sistem OREVA (dipakai sebelum mengandalkan email itu
     * untuk notifikasi absensi/approval).
     */
    public function kirimTestEmail(User $user)
    {
        if (!$user->email) {
            return back()->withErrors(['email' => 'Pengguna ini belum memiliki alamat email.']);
        }

        try {
            Mail::to($user->email)->send(new TestEmailPenggunaMail($user));
        } catch (\Throwable $e) {
            Log::warning("Gagal kirim test email ke {$user->email}: " . $e->getMessage());
            return back()->withErrors(['email' => 'Gagal mengirim email test: ' . $e->getMessage()]);
        }

        return back()->with('success', 'Email test berhasil dikirim ke ' . $user->email . '.');
    }

    /**
     * Show the form for editing the specified user.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\View\View
     */
    public function edit(User $user)
    {
        $roles = Role::orderBy('nama_role')->get();
        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified user in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, User $user)
    {
        $request->validate([
            'nrk_kry' => ['required', Rule::unique('a01_dm_user', 'nrk_kry')->ignore($user->id_kode, 'id_kode')],
            'nama_kry' => 'required|string|max:100',
            'email' => ['nullable', 'email', 'max:100', Rule::unique('a01_dm_user', 'email')->ignore($user->id_kode, 'id_kode')],
            'departemen_kry' => 'required|string|max:50',
            'jabatan_kry' => 'required|string|max:50',
            'wilker_kry' => 'required|string|max:50',
            'password_kry' => 'nullable|min:8',
            'role' => ['required', Rule::in(Role::pluck('slug')->toArray())],
            'jam_kerja_jam'    => 'nullable|integer|min:0|max:23',
            'jam_kerja_menit'  => 'nullable|integer|min:0|max:59',
            'hari_kerja_dari'  => 'nullable|string',
            'hari_kerja_sampai'=> 'nullable|string',
        ]);

        $user->nrk_kry = $request->nrk_kry;
        $user->nama_kry = $request->nama_kry;
        $user->email = $request->email ?: null;
        $user->departemen_kry = $request->departemen_kry;
        $user->jabatan_kry = $request->jabatan_kry;
        $user->wilker_kry = $request->wilker_kry;

        // Only update password if provided
        if ($request->filled('password_kry')) {
            $user->password_kry = $request->password_kry;
            $user->harus_ganti_password = true; // Password direset admin, wajib diganti saat login berikutnya
        }

        $user->role = $request->role;
        if ($request->filled('jam_kerja_jam') || $request->filled('jam_kerja_menit')) {
            $user->jam_kerja = (($request->jam_kerja_jam ?? 0) * 60) + ($request->jam_kerja_menit ?? 0);
        } else {
            $user->jam_kerja = null;
        }
        $user->hari_kerja_dari   = $request->hari_kerja_dari ?: null;
        $user->hari_kerja_sampai = $request->hari_kerja_sampai ?: null;
        $user->updated_by = Auth::id();
        $user->save();

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil diperbarui!');
    }

    /**
     * Remove the specified user from storage.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(User $user)
    {
        // Prevent deleting your own account
        if (Auth::id() === $user->id_kode) {
            return redirect()->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        // Delete all associated user access records — SATU PER SATU
        // (bukan mass-delete query builder) supaya tiap baris yang dihapus
        // tetap tercatat di log aktivitas.
        $user->userAccess()->get()->each->delete();

        // Delete the user
        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil dihapus!');
    }
}