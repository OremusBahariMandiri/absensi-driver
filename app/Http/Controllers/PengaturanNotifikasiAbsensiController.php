<?php

namespace App\Http\Controllers;

use App\Models\PengaturanNotifikasiAbsensi;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengaturanNotifikasiAbsensiController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('check.access:pengaturan-notifikasi-absensi')->only('index');
        $this->middleware('check.access:pengaturan-notifikasi-absensi,ubah')->only('update');
    }

    /**
     * Halaman "Pengaturan Notifikasi Absensi" — hanya 1 baris data yang
     * dipakai, jadi halaman ini langsung menampilkan form edit.
     */
    public function index()
    {
        $pengaturan = PengaturanNotifikasiAbsensi::aktif();

        return view('pengaturan-notifikasi-absensi.index', compact('pengaturan'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'checkout_aktif'           => 'nullable|boolean',
            'checkout_peringatan_1'    => 'nullable|required_if:checkout_aktif,1|date_format:H:i',
            'checkout_peringatan_2'    => 'nullable|date_format:H:i',
            'laporan_aktif'            => 'nullable|boolean',
            'laporan_peringatan_1_jam' => 'required|integer|min:1|max:168',
            'laporan_peringatan_2_jam' => 'required|integer|min:1|max:168|lt:laporan_peringatan_1_jam',
        ], [
            'checkout_peringatan_1.required_if' => 'Jam peringatan pertama check-out harus diisi kalau notifikasi check-out diaktifkan.',
            '*.date_format'                     => 'Format jam tidak valid.',
            'laporan_peringatan_2_jam.lt'        => 'Jam peringatan kedua harus lebih dekat ke batas waktu daripada peringatan pertama (nilainya harus lebih kecil).',
        ]);

        $pengaturan = PengaturanNotifikasiAbsensi::aktif();

        $data = [
            'checkout_aktif'           => $request->boolean('checkout_aktif'),
            'checkout_peringatan_1'    => $request->checkout_peringatan_1 ?: null,
            'checkout_peringatan_2'    => $request->checkout_peringatan_2 ?: null,
            'laporan_aktif'            => $request->boolean('laporan_aktif'),
            'laporan_peringatan_1_jam' => $request->laporan_peringatan_1_jam,
            'laporan_peringatan_2_jam' => $request->laporan_peringatan_2_jam,
            'updated_by'               => $user->id_kode,
        ];

        if ($pengaturan) {
            $pengaturan->update($data);
        } else {
            $data['id_kode']    = $this->generateId('A07', 'a07_dm_pengaturan_notifikasi_absensi');
            $data['created_by'] = $user->id_kode;
            PengaturanNotifikasiAbsensi::create($data);
        }

        return redirect()->route('pengaturan-notifikasi-absensi.index')
            ->with('success', 'Pengaturan notifikasi absensi berhasil disimpan.');
    }
}
