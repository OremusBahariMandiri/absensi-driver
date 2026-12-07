<?php

namespace App\Http\Controllers;

use App\Models\IzinDriver;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IzinDriverController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Simpan pengajuan "Izin Tidak Masuk" milik driver yang sedang login.
     * Sengaja hanya minta alasan — tanggal izin otomatis hari ini.
     */
    public function store(Request $request)
    {
        $request->validate([
            'alasan' => ['required', 'string', 'max:1000'],
        ], [
            'alasan.required' => 'Alasan izin wajib diisi.',
        ]);

        $user = Auth::user();

        $idKode = $this->generateId('B03', 'b03_dm_izin_driver');

        IzinDriver::create([
            'id_kode'     => $idKode,
            'id_kode_a01' => $user->id_kode,
            'tgl_izin'    => now()->toDateString(),
            'alasan'      => $request->alasan,
            'created_by'  => $user->id_kode,
            'updated_by'  => $user->id_kode,
        ]);

        return redirect()->route('absensi.index')
            ->with('success', 'Izin tidak masuk berhasil diajukan.');
    }
}
