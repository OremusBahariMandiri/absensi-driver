<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\AbsensiDriver;
use App\Models\Kendaraan;
use App\Models\Layanan;

class DashboardController extends Controller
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
     * Show the application dashboard.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $user = Auth::user();

        // If user is a driver, redirect to driver dashboard
        if ($user->isDriver()) {
            return redirect()->route('dashboarddriver');
        }

        // Get counts for dashboard statistics
        $totalDrivers = User::where('role', 'driver')->count();
        $totalVehicles = Kendaraan::count();
        $totalServices = Layanan::count();

        // Status laporan tidak lagi disimpan sebagai kolom statis (status_abs),
        // melainkan dihitung otomatis lewat accessor status_laporan pada model.
        $today = now()->format('Y-m-d');
        $todayAbsensi = AbsensiDriver::whereDate('wktu_mul_abs', $today)->get();

        $attendanceStats = [
            'hadir' => $todayAbsensi->count(),
            'berjalan' => $todayAbsensi->where('status_laporan', 'berjalan')->count(),
            'lengkap' => $todayAbsensi->where('status_laporan', 'lengkap')->count(),
            'menunggu' => $todayAbsensi->where('status_laporan', 'menunggu')->count(),
            'terlambat' => $todayAbsensi->where('status_laporan', 'terlambat')->count(),
        ];

        // Get recent attendance records
        $recentAttendances = AbsensiDriver::with('user')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return view('dashboard.user', compact(
            'user',
            'totalDrivers',
            'totalVehicles',
            'totalServices',
            'attendanceStats',
            'recentAttendances'
        ));
    }
}
