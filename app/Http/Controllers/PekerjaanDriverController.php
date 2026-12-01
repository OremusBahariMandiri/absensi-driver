<?php

namespace App\Http\Controllers;

use App\Models\AbsensiDriver;
use App\Models\PekerjaanDriver;
use App\Models\Kendaraan;
use App\Models\Layanan;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class PekerjaanDriverController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('check.access:pekerjaan-driver')->only('index');
        $this->middleware('check.access:pekerjaan-driver,detail')->only('show');
        $this->middleware('check.access:pekerjaan-driver,tambah')->only('create', 'store');
        $this->middleware('check.access:pekerjaan-driver,ubah')->only('edit', 'update');
        $this->middleware('check.access:pekerjaan-driver,hapus')->only('destroy');
    }

    public function index()
    {
        // Get current user
        $user = Auth::user();
        $role = $user->role;

        // Get jobs based on user role
        if ($role === 'admin' || $role === 'superadmin') {
            // For admin and superadmin, show all jobs
            $pekerjaanList = PekerjaanDriver::with(['absensiDriver', 'absensiDriver.user', 'kendaraan', 'layanan'])
                ->orderBy('created_at', 'desc')
                ->get();
        } else {
            // For drivers, show only their own jobs
            $pekerjaanList = PekerjaanDriver::with(['absensiDriver', 'kendaraan', 'layanan'])
                ->whereHas('absensiDriver', function($query) use ($user) {
                    $query->where('id_kode_a01', $user->id_kode);
                })
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('pekerjaan-driver.index', compact('pekerjaanList'));
    }

    public function create()
    {
        // Get current user
        $user = Auth::user();

        // Check if driver has an active attendance record
        $activeAbsensi = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereNull('wktu_sel_abs')
            ->first();

        if (!$activeAbsensi) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda harus melakukan absensi berangkat terlebih dahulu sebelum menambahkan pekerjaan.');
        }

        // Generate new ID for job record
        $newId = $this->generateId('B02', 'b02_dm_pekerjaan_driver');

        // Get all vehicles
        $kendaraans = Kendaraan::orderBy('nopol_kend', 'asc')->get();

        // Get all services
        $layanans = Layanan::orderBy('nama_layanan', 'asc')->get();

        return view('pekerjaan-driver.create', compact('newId', 'kendaraans', 'layanans', 'activeAbsensi'));
    }

    public function store(Request $request)
    {
        // Get current user
        $user = Auth::user();

        // Validate request — hanya field dasar, data kendaraan diisi saat selesai
        $request->validate([
            'id_kode_a03'  => 'required',
            'id_kode_a04'  => 'required',
            'ket_kegiatan' => 'required',
        ], [
            'id_kode_a03.required'  => 'Kendaraan harus dipilih',
            'id_kode_a04.required'  => 'Layanan harus dipilih',
            'ket_kegiatan.required' => 'Keterangan kegiatan harus diisi',
        ]);

        // Check if driver has an active attendance
        $activeAbsensi = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereNull('wktu_sel_abs')
            ->first();

        if (!$activeAbsensi) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda harus melakukan absensi berangkat terlebih dahulu sebelum menambahkan pekerjaan.');
        }

        // Generate ID if not present
        if (empty($request->id_kode)) {
            $idKode = $this->generateId('B02', 'b02_dm_pekerjaan_driver');
        } else {
            $idKode = $request->id_kode;
        }

        // Waktu mulai otomatis dari server
        $startTime = now();

        // Create new job record
        PekerjaanDriver::create([
            'id_kode'      => $idKode,
            'id_kode_b01'  => $activeAbsensi->id_kode,
            'id_kode_a03'  => $request->id_kode_a03,
            'id_kode_a04'  => $request->id_kode_a04,
            'ket_kegiatan' => $request->ket_kegiatan,
            'lok_mul_keg'  => $request->lok_mul_keg,
            'wktu_mul_keg' => $startTime,
            'created_by'   => $user->id_kode,
        ]);

        return redirect()->route('pekerjaan.index')
            ->with('success', 'Pekerjaan baru berhasil ditambahkan. Selamat bekerja!');
    }

    public function edit($id)
    {
        // Get current user
        $user = Auth::user();

        // Find the job
        $pekerjaan = PekerjaanDriver::with(['absensiDriver', 'kendaraan', 'layanan'])
            ->findOrFail($id);

        // Check if user has access to edit this job
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);

        if (!$isAdmin && $pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses untuk mengubah data ini.');
        }

        // Check if the job is already completed
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Pekerjaan ini sudah selesai dan tidak dapat diubah.');
        }

        // Get all vehicles
        $kendaraans = Kendaraan::orderBy('nopol_kend', 'asc')->get();

        // Get all services
        $layanans = Layanan::orderBy('nama_layanan', 'asc')->get();

        return view('pekerjaan-driver.edit', compact('pekerjaan', 'kendaraans', 'layanans'));
    }

    public function update(Request $request, $id)
    {
        // Get current user
        $user = Auth::user();

        // Find the job
        $pekerjaan = PekerjaanDriver::findOrFail($id);

        // Check if user has access to update this job
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);

        if (!$isAdmin && $pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses untuk mengubah data ini.');
        }

        // Check if the job is already completed
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Pekerjaan ini sudah selesai dan tidak dapat diubah.');
        }

        // Validate request — hanya field dasar
        $request->validate([
            'id_kode_a03'  => 'required',
            'id_kode_a04'  => 'required',
            'ket_kegiatan' => 'required',
        ], [
            'id_kode_a03.required'  => 'Kendaraan harus dipilih',
            'id_kode_a04.required'  => 'Layanan harus dipilih',
            'ket_kegiatan.required' => 'Keterangan kegiatan harus diisi',
        ]);

        // Update job record
        $pekerjaan->update([
            'id_kode_a03'      => $request->id_kode_a03,
            'id_kode_a04'      => $request->id_kode_a04,
            'ket_kegiatan'     => $request->ket_kegiatan,
            'lok_mul_keg'      => $request->lok_mul_keg,
            'catatan_awal_keg' => $request->catatan_awal_keg,
            'updated_by'       => $user->id_kode,
        ]);

        return redirect()->route('pekerjaan.index')
            ->with('success', 'Pekerjaan berhasil diperbarui.');
    }

    public function complete_view($id)
    {
        // Get current user
        $user = Auth::user();

        // Find the job
        $pekerjaan = PekerjaanDriver::with(['absensiDriver', 'kendaraan', 'layanan'])
            ->findOrFail($id);

        // Check if the job belongs to the current user
        if ($pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses untuk menyelesaikan pekerjaan ini.');
        }

        // Check if the job is already completed
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Pekerjaan ini sudah selesai dan tidak dapat diubah.');
        }

        return view('pekerjaan-driver.complete', compact('pekerjaan'));
    }

    public function complete(Request $request, $id)
    {
        // Get current user
        $user = Auth::user();

        // Find the job
        $pekerjaan = PekerjaanDriver::findOrFail($id);

        // Check if the job belongs to the current user
        if ($pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses untuk menyelesaikan pekerjaan ini.');
        }

        // Check if the job is already completed
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Pekerjaan ini sudah selesai dan tidak dapat diubah.');
        }

        // Validate request — data awal + akhir diisi sekarang
        $request->validate([
            // Data awal kendaraan
            'km_awal_kend'       => 'required|numeric',
            'bbm_awal'           => 'required|integer|min:0|max:100',
            'saldo_awal_etoll'   => 'required|numeric',
            'saldo_kas_awal'     => 'nullable|numeric',
            'kebersihan_awal_kend' => 'required',
            // Data akhir kendaraan
            'km_akhir_kend'      => 'required|numeric|gte:km_awal_kend',
            'bbm_akhir'          => 'required|integer|min:0|max:100',
            'saldo_akhir_etoll'  => 'required|numeric',
            'saldo_kas_akhir'    => 'nullable|numeric',
            'kebersihan_akhir_kend' => 'required',
            // Foto
            'foto_abs_msk_1'     => 'nullable|image|mimes:jpeg,png,jpg',
            'foto_abs_msk_2'     => 'nullable|image|mimes:jpeg,png,jpg',
            'foto_abs_msk_3'     => 'nullable|image|mimes:jpeg,png,jpg',
            'foto_abs_plg_1'     => 'nullable|image|mimes:jpeg,png,jpg',
            'foto_abs_plg_2'     => 'nullable|image|mimes:jpeg,png,jpg',
            'foto_abs_plg_3'     => 'nullable|image|mimes:jpeg,png,jpg',
        ], [
            'km_awal_kend.required'        => 'Kilometer awal harus diisi',
            'km_awal_kend.numeric'         => 'Kilometer awal harus berupa angka',
            'bbm_awal.required'            => 'BBM awal harus diisi',
            'saldo_awal_etoll.required'    => 'Saldo awal E-Toll harus diisi',
            'saldo_awal_etoll.numeric'     => 'Saldo awal E-Toll harus berupa angka',
            'kebersihan_awal_kend.required' => 'Kebersihan awal kendaraan harus diisi',
            'km_akhir_kend.required'       => 'Kilometer akhir harus diisi',
            'km_akhir_kend.numeric'        => 'Kilometer akhir harus berupa angka',
            'km_akhir_kend.gte'            => 'Kilometer akhir harus lebih besar atau sama dengan kilometer awal',
            'bbm_akhir.required'           => 'BBM akhir harus diisi',
            'saldo_akhir_etoll.required'   => 'Saldo akhir E-Toll harus diisi',
            'saldo_akhir_etoll.numeric'    => 'Saldo akhir E-Toll harus berupa angka',
            'kebersihan_akhir_kend.required' => 'Kebersihan akhir kendaraan harus diisi',
        ]);

        // Handle file uploads — foto awal
        $fotoAbsMsk1Path = null;
        if ($request->hasFile('foto_abs_msk_1')) {
            $fotoAbsMsk1Path = $request->file('foto_abs_msk_1')->store('absensi-photos', 'public');
        }
        $fotoAbsMsk2Path = null;
        if ($request->hasFile('foto_abs_msk_2')) {
            $fotoAbsMsk2Path = $request->file('foto_abs_msk_2')->store('absensi-photos', 'public');
        }
        $fotoAbsMsk3Path = null;
        if ($request->hasFile('foto_abs_msk_3')) {
            $fotoAbsMsk3Path = $request->file('foto_abs_msk_3')->store('absensi-photos', 'public');
        }

        // Handle file uploads — foto akhir
        $fotoAbsPlg1Path = null;
        if ($request->hasFile('foto_abs_plg_1')) {
            $fotoAbsPlg1Path = $request->file('foto_abs_plg_1')->store('absensi-photos', 'public');
        }
        $fotoAbsPlg2Path = null;
        if ($request->hasFile('foto_abs_plg_2')) {
            $fotoAbsPlg2Path = $request->file('foto_abs_plg_2')->store('absensi-photos', 'public');
        }
        $fotoAbsPlg3Path = null;
        if ($request->hasFile('foto_abs_plg_3')) {
            $fotoAbsPlg3Path = $request->file('foto_abs_plg_3')->store('absensi-photos', 'public');
        }

        // Waktu selesai otomatis dari server
        $endTime = now();

        // Update job record dengan data awal + akhir
        $pekerjaan->update([
            // Data awal (baru diisi sekarang)
            'km_awal_kend'          => $request->km_awal_kend,
            'bbm_awal'              => $request->bbm_awal,
            'saldo_awal_etoll'      => $request->saldo_awal_etoll,
            'saldo_kas_awal'        => $request->saldo_kas_awal,
            'kebersihan_awal_kend'  => $request->kebersihan_awal_kend,
            'catatan_awal_keg'      => $request->catatan_awal_keg,
            'foto_abs_msk_1'        => $fotoAbsMsk1Path,
            'foto_abs_msk_2'        => $fotoAbsMsk2Path,
            'foto_abs_msk_3'        => $fotoAbsMsk3Path,
            // Data akhir
            'lok_sel_keg'           => $request->lok_sel_keg,
            'wktu_sel_keg'          => $endTime,
            'km_akhir_kend'         => $request->km_akhir_kend,
            'bbm_akhir'             => $request->bbm_akhir,
            'saldo_akhir_etoll'     => $request->saldo_akhir_etoll,
            'saldo_kas_akhir'       => $request->saldo_kas_akhir,
            'kebersihan_akhir_kend' => $request->kebersihan_akhir_kend,
            'catatan_akhir_keg'     => $request->catatan_akhir_keg,
            'foto_abs_plg_1'        => $fotoAbsPlg1Path,
            'foto_abs_plg_2'        => $fotoAbsPlg2Path,
            'foto_abs_plg_3'        => $fotoAbsPlg3Path,
            'updated_by'            => $user->id_kode,
        ]);

        return redirect()->route('pekerjaan.index')
            ->with('success', 'Pekerjaan berhasil diselesaikan.');
    }

    public function show($id)
    {
        // Find the job with related data
        $pekerjaan = PekerjaanDriver::with(['absensiDriver', 'absensiDriver.user', 'kendaraan', 'layanan'])
            ->findOrFail($id);

        return view('pekerjaan-driver.show', compact('pekerjaan'));
    }

    public function destroy($id)
    {
        // Get current user
        $user = Auth::user();

        // Find the job
        $pekerjaan = PekerjaanDriver::findOrFail($id);

        // Check if the job belongs to the current user or user is admin/superadmin
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);

        if (!$isAdmin && $pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses untuk menghapus data ini.');
        }

        // For regular drivers, only allow deleting active jobs
        if (!$isAdmin && $pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Pekerjaan yang sudah selesai tidak dapat dihapus oleh driver. Silahkan hubungi admin.');
        }

        // Delete associated files
        $photos = [
            $pekerjaan->foto_abs_msk_1, $pekerjaan->foto_abs_msk_2, $pekerjaan->foto_abs_msk_3,
            $pekerjaan->foto_abs_plg_1, $pekerjaan->foto_abs_plg_2, $pekerjaan->foto_abs_plg_3,
        ];
        foreach ($photos as $photo) {
            if ($photo) Storage::disk('public')->delete($photo);
        }

        // Delete the job
        $pekerjaan->delete();

        return redirect()->route('pekerjaan.index')
            ->with('success', 'Pekerjaan berhasil dihapus.');
    }
}
