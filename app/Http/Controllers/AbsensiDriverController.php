<?php

namespace App\Http\Controllers;

use App\Models\AbsensiDriver;
use App\Models\Kendaraan;
use App\Models\Layanan;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AbsensiDriverController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        // Get current date
        $today = Carbon::today()->format('Y-m-d');

        // Get current user
        $user = Auth::user();

        // Check if driver already has an active attendance record for today
        $activeAbsensi = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereDate('wktu_mul_abs', $today)
            ->whereNull('wktu_sel_abs')
            ->first();

        // Create query builder
        $query = AbsensiDriver::query();

        // If user is a driver, show only their data
        if ($user->role === 'driver') {
            $query->where('id_kode_a01', $user->id_kode);
        }

        // Get attendance records ordered by created_at
        $absensiList = $query->orderBy('created_at', 'desc')->get();

        return view('absensi-driver.index', compact('activeAbsensi', 'absensiList'));
    }

    public function create()
    {
        // Get current user
        $user = Auth::user();

        // Check if driver already has an active attendance record
        $activeAbsensi = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereNull('wktu_sel_abs')
            ->first();

        if ($activeAbsensi) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda masih memiliki sesi absensi yang aktif. Harap selesaikan pekerjaan dan absensi pulang terlebih dahulu.');
        }

        // Generate new ID for attendance record
        $newId = $this->generateId('B01', 'b01_dm_absensi_driver');

        return view('absensi-driver.create', compact('newId'));
    }

    public function store(Request $request)
    {
        // Get current user
        $user = Auth::user();

        // Check if driver already has an active attendance record
        $activeAbsensi = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereNull('wktu_sel_abs')
            ->first();

        if ($activeAbsensi) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda masih memiliki sesi absensi yang aktif.');
        }

        // Generate ID if not present
        if (empty($request->id_kode)) {
            $idKode = $this->generateId('B01', 'b01_dm_absensi_driver');
        } else {
            $idKode = $request->id_kode;
        }

        // Use client device time if provided
        if ($request->has('device_timestamp')) {
            $deviceTime = Carbon::parse($request->device_timestamp);
        } else {
            $deviceTime = now();
        }

        // Create new attendance record
        AbsensiDriver::create([
            'id_kode' => $idKode,
            'id_kode_a01' => $user->id_kode,
            'wktu_mul_abs' => $deviceTime,
            'created_by' => $user->id_kode,
        ]);

        return redirect()->route('absensi.index')
            ->with('success', 'Absensi berangkat berhasil dicatat.');
    }

    public function clockOut($id, Request $request)
    {
        // Get current user
        $user = Auth::user();

        // Find the attendance record
        $absensi = AbsensiDriver::findOrFail($id);

        // Check if the user is a driver and if the attendance record belongs to them
        if ($user->role === 'driver' && $absensi->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda tidak memiliki akses untuk mengubah data ini.');
        }

        // Check if there are any unfinished jobs
        $unfinishedJobs = $absensi->pekerjaanDriver()
            ->whereNull('wktu_sel_keg')
            ->count();

        if ($unfinishedJobs > 0) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda masih memiliki pekerjaan yang belum diselesaikan. Harap selesaikan semua pekerjaan terlebih dahulu.');
        }

        // Use client device time if provided
        if ($request->has('device_timestamp')) {
            $deviceTime = Carbon::parse($request->device_timestamp);
        } else {
            $deviceTime = now();
        }

        // Update the attendance record with clock out time
        $absensi->update([
            'wktu_sel_abs' => $deviceTime,
            'updated_by' => $user->id_kode,
        ]);

        return redirect()->route('absensi.index')
            ->with('success', 'Absensi pulang berhasil dicatat.');
    }

    public function show($id)
    {
        // Get current user
        $user = Auth::user();

        // Find the attendance record with related jobs
        $absensi = AbsensiDriver::with(['pekerjaanDriver', 'pekerjaanDriver.kendaraan', 'pekerjaanDriver.layanan', 'user'])
            ->findOrFail($id);

        // If user is a driver, check if the attendance record belongs to them
        if ($user->role === 'driver' && $absensi->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda tidak memiliki akses untuk melihat data ini.');
        }

        return view('absensi-driver.show', compact('absensi'));
    }

    public function report()
    {
        // Get current user
        $user = Auth::user();

        // Get start and end date from request or default to current month
        $startDate = request('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = request('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        // Get all attendance records for the filtered period
        $query = AbsensiDriver::with(['pekerjaanDriver', 'pekerjaanDriver.kendaraan', 'user']);

        // If user is a driver, show only their data
        if ($user->role === 'driver') {
            $query->where('id_kode_a01', $user->id_kode);
        }

        $absensiList = $query->whereBetween('wktu_mul_abs', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('wktu_mul_abs', 'desc')
            ->get();

        // Group data by vehicle
        $vehicleSummary = [];

        foreach ($absensiList as $absensi) {
            foreach ($absensi->pekerjaanDriver as $pekerjaan) {
                $vehicleId = $pekerjaan->id_kode_a03;

                if (!isset($vehicleSummary[$vehicleId])) {
                    $vehicleSummary[$vehicleId] = [
                        'vehicle' => $pekerjaan->kendaraan,
                        'total_distance' => 0,
                        'total_jobs' => 0,
                        'etol_used' => 0,
                        'cash_used' => 0,
                    ];
                }

                // Calculate distance for this job
                $distance = ($pekerjaan->km_akhir_kend ?? 0) - ($pekerjaan->km_awal_kend ?? 0);

                // Calculate etol used
                $etolUsed = ($pekerjaan->saldo_awal_etoll ?? 0) - ($pekerjaan->saldo_akhir_etoll ?? 0);

                // Calculate cash used
                $cashUsed = ($pekerjaan->saldo_kas_awal ?? 0) - ($pekerjaan->saldo_kas_akhir ?? 0);

                // Update summary
                $vehicleSummary[$vehicleId]['total_distance'] += max(0, $distance);
                $vehicleSummary[$vehicleId]['total_jobs'] += 1;
                $vehicleSummary[$vehicleId]['etol_used'] += max(0, $etolUsed);
                $vehicleSummary[$vehicleId]['cash_used'] += max(0, $cashUsed);
            }
        }

        return view('absensi-driver.report', compact('absensiList', 'startDate', 'endDate', 'vehicleSummary'));
    }
    public function destroy($id)
    {
        // Get current user
        $user = Auth::user();

        // Find the attendance record
        $absensi = AbsensiDriver::with(['pekerjaanDriver'])->findOrFail($id);

        // Check if there are related jobs
        if ($absensi->pekerjaanDriver->count() > 0) {
            return redirect()->route('absensi.index')
                ->with('error', 'Tidak dapat menghapus data absensi karena masih terdapat data pekerjaan terkait.');
        }

        // Delete the attendance record
        $absensi->delete();

        return redirect()->route('absensi.index')
            ->with('success', 'Data absensi berhasil dihapus.');
    }
}
