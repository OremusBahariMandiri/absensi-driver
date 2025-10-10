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

        // Get the last job for sync purposes
        $lastPekerjaan = PekerjaanDriver::whereHas('absensiDriver', function($query) use ($user) {
                $query->where('id_kode_a01', $user->id_kode);
            })
            ->whereNotNull('wktu_sel_keg')
            ->orderBy('created_at', 'desc')
            ->first();

        return view('pekerjaan-driver.create', compact('newId', 'kendaraans', 'layanans', 'activeAbsensi', 'lastPekerjaan'));
    }

    public function store(Request $request)
    {
        // Get current user
        $user = Auth::user();

        // Validate request
        $request->validate([
            'id_kode_a03' => 'required',
            'id_kode_a04' => 'required',
            'ket_kegiatan' => 'required',
            'lok_mul_keg' => 'required',
            'km_awal_kend' => 'required|numeric',
            'bbm_awal' => 'required',
            'saldo_awal_etoll' => 'required|numeric',
            'saldo_kas_awal' => 'required|numeric',
            'kebersihan_awal_kend' => 'required',
            'foto_abs_msk_1' => 'image|mimes:jpeg,png,jpg',
            'manual_date' => 'required|date',
            'manual_time' => 'required',
        ], [
            'id_kode_a03.required' => 'Kendaraan harus dipilih',
            'id_kode_a04.required' => 'Layanan harus dipilih',
            'ket_kegiatan.required' => 'Keterangan kegiatan harus diisi',
            'lok_mul_keg.required' => 'Lokasi mulai kegiatan harus diisi',
            'km_awal_kend.required' => 'Kilometer awal kendaraan harus diisi',
            'km_awal_kend.numeric' => 'Kilometer awal kendaraan harus berupa angka',
            'bbm_awal.required' => 'BBM awal harus diisi',
            'saldo_awal_etoll.required' => 'Saldo awal E-Toll harus diisi',
            'saldo_awal_etoll.numeric' => 'Saldo awal E-Toll harus berupa angka',
            'saldo_kas_awal.required' => 'Saldo kas awal harus diisi',
            'saldo_kas_awal.numeric' => 'Saldo kas awal harus berupa angka',
            'kebersihan_awal_kend.required' => 'Kebersihan awal kendaraan harus diisi',
            'foto_abs_msk_1.image' => 'File harus berupa gambar',
            'foto_abs_msk_1.mimes' => 'Format gambar harus jpeg, png, atau jpg',
            'manual_date.required' => 'Tanggal harus diisi',
            'manual_date.date' => 'Format tanggal tidak valid',
            'manual_time.required' => 'Jam harus diisi',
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

        // Check for any shared vehicle data to sync
        $vehicleId = $request->id_kode_a03;
        $lastVehiclePekerjaan = PekerjaanDriver::where('id_kode_a03', $vehicleId)
            ->whereNotNull('wktu_sel_keg')
            ->orderBy('created_at', 'desc')
            ->first();

        // Handle file uploads
        $fotoAbsMsk1Path = null;
        if ($request->hasFile('foto_abs_msk_1')) {
            $file = $request->file('foto_abs_msk_1');
            $fotoAbsMsk1Path = $file->store('absensi-photos', 'public');
        }

        $fotoAbsMsk2Path = null;
        if ($request->hasFile('foto_abs_msk_2')) {
            $file = $request->file('foto_abs_msk_2');
            $fotoAbsMsk2Path = $file->store('absensi-photos', 'public');
        }

        $fotoAbsMsk3Path = null;
        if ($request->hasFile('foto_abs_msk_3')) {
            $file = $request->file('foto_abs_msk_3');
            $fotoAbsMsk3Path = $file->store('absensi-photos', 'public');
        }

        // Create manual start time from date and time inputs
        $manualStartDateTime = $request->manual_date . ' ' . $request->manual_time . ':00';
        $startTime = Carbon::parse($manualStartDateTime);

        // Create new job record
        PekerjaanDriver::create([
            'id_kode' => $idKode,
            'id_kode_b01' => $activeAbsensi->id_kode,
            'id_kode_a03' => $request->id_kode_a03,
            'id_kode_a04' => $request->id_kode_a04,
            'ket_kegiatan' => $request->ket_kegiatan,
            'lok_mul_keg' => $request->lok_mul_keg,
            'wktu_mul_keg' => $startTime,
            'km_awal_kend' => $request->km_awal_kend,
            'bbm_awal' => $request->bbm_awal,
            'saldo_awal_etoll' => $request->saldo_awal_etoll,
            'saldo_kas_awal' => $request->saldo_kas_awal,
            'kebersihan_awal_kend' => $request->kebersihan_awal_kend,
            'catatan_awal_keg' => $request->catatan_awal_keg,
            'foto_abs_msk_1' => $fotoAbsMsk1Path,
            'foto_abs_msk_2' => $fotoAbsMsk2Path,
            'foto_abs_msk_3' => $fotoAbsMsk3Path,
            'created_by' => $user->id_kode,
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

        // Check if user has access to edit this job (admin can edit any job, driver can only edit their own)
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

        // Validate request
        $request->validate([
            'id_kode_a03' => 'required',
            'id_kode_a04' => 'required',
            'ket_kegiatan' => 'required',
            'lok_mul_keg' => 'required',
            'km_awal_kend' => 'required|numeric',
            'bbm_awal' => 'required',
            'saldo_awal_etoll' => 'required|numeric',
            'saldo_kas_awal' => 'required|numeric',
            'kebersihan_awal_kend' => 'required',
            'foto_abs_msk_1' => 'nullable|image|mimes:jpeg,png,jpg',
            'manual_date' => 'required|date',
            'manual_time' => 'required',
        ], [
            'id_kode_a03.required' => 'Kendaraan harus dipilih',
            'id_kode_a04.required' => 'Layanan harus dipilih',
            'ket_kegiatan.required' => 'Keterangan kegiatan harus diisi',
            'lok_mul_keg.required' => 'Lokasi mulai kegiatan harus diisi',
            'km_awal_kend.required' => 'Kilometer awal kendaraan harus diisi',
            'km_awal_kend.numeric' => 'Kilometer awal kendaraan harus berupa angka',
            'bbm_awal.required' => 'BBM awal harus diisi',
            'saldo_awal_etoll.required' => 'Saldo awal E-Toll harus diisi',
            'saldo_awal_etoll.numeric' => 'Saldo awal E-Toll harus berupa angka',
            'saldo_kas_awal.required' => 'Saldo kas awal harus diisi',
            'saldo_kas_awal.numeric' => 'Saldo kas awal harus berupa angka',
            'kebersihan_awal_kend.required' => 'Kebersihan awal kendaraan harus diisi',
            'foto_abs_msk_1.image' => 'File harus berupa gambar',
            'foto_abs_msk_1.mimes' => 'Format gambar harus jpeg, png, atau jpg',
            'manual_date.required' => 'Tanggal harus diisi',
            'manual_date.date' => 'Format tanggal tidak valid',
            'manual_time.required' => 'Jam harus diisi',
        ]);

        // Handle file uploads
        $fotoAbsMsk1Path = $pekerjaan->foto_abs_msk_1;
        if ($request->hasFile('foto_abs_msk_1')) {
            // Delete old file if exists
            if ($pekerjaan->foto_abs_msk_1) {
                Storage::disk('public')->delete($pekerjaan->foto_abs_msk_1);
            }
            $file = $request->file('foto_abs_msk_1');
            $fotoAbsMsk1Path = $file->store('absensi-photos', 'public');
        }

        $fotoAbsMsk2Path = $pekerjaan->foto_abs_msk_2;
        if ($request->hasFile('foto_abs_msk_2')) {
            // Delete old file if exists
            if ($pekerjaan->foto_abs_msk_2) {
                Storage::disk('public')->delete($pekerjaan->foto_abs_msk_2);
            }
            $file = $request->file('foto_abs_msk_2');
            $fotoAbsMsk2Path = $file->store('absensi-photos', 'public');
        }

        $fotoAbsMsk3Path = $pekerjaan->foto_abs_msk_3;
        if ($request->hasFile('foto_abs_msk_3')) {
            // Delete old file if exists
            if ($pekerjaan->foto_abs_msk_3) {
                Storage::disk('public')->delete($pekerjaan->foto_abs_msk_3);
            }
            $file = $request->file('foto_abs_msk_3');
            $fotoAbsMsk3Path = $file->store('absensi-photos', 'public');
        }

        // Create manual start time from date and time inputs
        $manualStartDateTime = $request->manual_date . ' ' . $request->manual_time . ':00';
        $startTime = Carbon::parse($manualStartDateTime);

        // Update job record
        $pekerjaan->update([
            'id_kode_a03' => $request->id_kode_a03,
            'id_kode_a04' => $request->id_kode_a04,
            'ket_kegiatan' => $request->ket_kegiatan,
            'lok_mul_keg' => $request->lok_mul_keg,
            'wktu_mul_keg' => $startTime,
            'km_awal_kend' => $request->km_awal_kend,
            'bbm_awal' => $request->bbm_awal,
            'saldo_awal_etoll' => $request->saldo_awal_etoll,
            'saldo_kas_awal' => $request->saldo_kas_awal,
            'kebersihan_awal_kend' => $request->kebersihan_awal_kend,
            'catatan_awal_keg' => $request->catatan_awal_keg,
            'foto_abs_msk_1' => $fotoAbsMsk1Path,
            'foto_abs_msk_2' => $fotoAbsMsk2Path,
            'foto_abs_msk_3' => $fotoAbsMsk3Path,
            'updated_by' => $user->id_kode,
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

        // Check if the job belongs to the current user (only drivers can complete their own jobs)
        if ($pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses untuk menyelesaikan pekerjaan ini. Hanya driver yang bertanggung jawab yang dapat menyelesaikan pekerjaan.');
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

        return view('pekerjaan-driver.complete', compact('pekerjaan', 'kendaraans', 'layanans'));
    }

    public function complete(Request $request, $id)
    {
        // Get current user
        $user = Auth::user();

        // Find the job
        $pekerjaan = PekerjaanDriver::findOrFail($id);

        // Check if the job belongs to the current user (only drivers can complete their own jobs)
        if ($pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses untuk menyelesaikan pekerjaan ini. Hanya driver yang bertanggung jawab yang dapat menyelesaikan pekerjaan.');
        }

        // Check if the job is already completed
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Pekerjaan ini sudah selesai dan tidak dapat diubah.');
        }

        // Validate request
        $request->validate([
            'lok_sel_keg' => 'required',
            'km_akhir_kend' => 'required|numeric|gte:' . $pekerjaan->km_awal_kend,
            'bbm_akhir' => 'required',
            'saldo_akhir_etoll' => 'required|numeric',
            'saldo_kas_akhir' => 'required|numeric',
            'kebersihan_akhir_kend' => 'required',
            'foto_abs_plg_1' => 'image|mimes:jpeg,png,jpg',
            'manual_date' => 'required|date',
            'manual_time' => 'required',
        ], [
            'lok_sel_keg.required' => 'Lokasi selesai kegiatan harus diisi',
            'km_akhir_kend.required' => 'Kilometer akhir kendaraan harus diisi',
            'km_akhir_kend.numeric' => 'Kilometer akhir kendaraan harus berupa angka',
            'km_akhir_kend.gte' => 'Kilometer akhir harus lebih besar atau sama dengan kilometer awal',
            'bbm_akhir.required' => 'BBM akhir harus diisi',
            'saldo_akhir_etoll.required' => 'Saldo akhir E-Toll harus diisi',
            'saldo_akhir_etoll.numeric' => 'Saldo akhir E-Toll harus berupa angka',
            'saldo_kas_akhir.required' => 'Saldo kas akhir harus diisi',
            'saldo_kas_akhir.numeric' => 'Saldo kas akhir harus berupa angka',
            'kebersihan_akhir_kend.required' => 'Kebersihan akhir kendaraan harus diisi',
            'foto_abs_plg_1.image' => 'File harus berupa gambar',
            'foto_abs_plg_1.mimes' => 'Format gambar harus jpeg, png, atau jpg',
            'manual_date.required' => 'Tanggal harus diisi',
            'manual_date.date' => 'Format tanggal tidak valid',
            'manual_time.required' => 'Jam harus diisi',
        ]);

        // Handle file uploads
        $fotoAbsPlg1Path = null;
        if ($request->hasFile('foto_abs_plg_1')) {
            $file = $request->file('foto_abs_plg_1');
            $fotoAbsPlg1Path = $file->store('absensi-photos', 'public');
        }

        $fotoAbsPlg2Path = null;
        if ($request->hasFile('foto_abs_plg_2')) {
            $file = $request->file('foto_abs_plg_2');
            $fotoAbsPlg2Path = $file->store('absensi-photos', 'public');
        }

        $fotoAbsPlg3Path = null;
        if ($request->hasFile('foto_abs_plg_3')) {
            $file = $request->file('foto_abs_plg_3');
            $fotoAbsPlg3Path = $file->store('absensi-photos', 'public');
        }

        // Create manual end time from date and time inputs
        $manualEndDateTime = $request->manual_date . ' ' . $request->manual_time . ':00';
        $endTime = Carbon::parse($manualEndDateTime);

        // Update job record
        $pekerjaan->update([
            'lok_sel_keg' => $request->lok_sel_keg,
            'wktu_sel_keg' => $endTime,
            'km_akhir_kend' => $request->km_akhir_kend,
            'bbm_akhir' => $request->bbm_akhir,
            'saldo_akhir_etoll' => $request->saldo_akhir_etoll,
            'saldo_kas_akhir' => $request->saldo_kas_akhir,
            'kebersihan_akhir_kend' => $request->kebersihan_akhir_kend,
            'catatan_akhir_keg' => $request->catatan_akhir_keg,
            'foto_abs_plg_1' => $fotoAbsPlg1Path,
            'foto_abs_plg_2' => $fotoAbsPlg2Path,
            'foto_abs_plg_3' => $fotoAbsPlg3Path,
            'updated_by' => $user->id_kode,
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
        if ($pekerjaan->foto_abs_msk_1) {
            Storage::disk('public')->delete($pekerjaan->foto_abs_msk_1);
        }
        if ($pekerjaan->foto_abs_msk_2) {
            Storage::disk('public')->delete($pekerjaan->foto_abs_msk_2);
        }
        if ($pekerjaan->foto_abs_msk_3) {
            Storage::disk('public')->delete($pekerjaan->foto_abs_msk_3);
        }
        if ($pekerjaan->foto_abs_plg_1) {
            Storage::disk('public')->delete($pekerjaan->foto_abs_plg_1);
        }
        if ($pekerjaan->foto_abs_plg_2) {
            Storage::disk('public')->delete($pekerjaan->foto_abs_plg_2);
        }
        if ($pekerjaan->foto_abs_plg_3) {
            Storage::disk('public')->delete($pekerjaan->foto_abs_plg_3);
        }

        // Delete the job
        $pekerjaan->delete();

        return redirect()->route('pekerjaan.index')
            ->with('success', 'Pekerjaan berhasil dihapus.');
    }
}