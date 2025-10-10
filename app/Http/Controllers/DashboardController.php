<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\AbsensiDriver;
use App\Models\Kendaraan;
use App\Models\Layanan;
use Illuminate\Support\Facades\DB;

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
            return redirect()->route('driver.dashboard');
        }

        // Get counts for dashboard statistics
        $totalDrivers = User::where('role', 'driver')->count();
        $totalVehicles = Kendaraan::count();
        $totalServices = Layanan::count();

        // Get today's attendance stats
        $today = now()->format('Y-m-d');
        $todayStats = AbsensiDriver::whereDate('created_at', $today)
            ->select('status_abs', DB::raw('count(*) as total'))
            ->groupBy('status_abs')
            ->pluck('total', 'status_abs')
            ->toArray();

        // Initialize all status types with 0 if not present
        $attendanceStats = [
            'hadir' => $todayStats['hadir'] ?? 0,
            'sakit' => $todayStats['sakit'] ?? 0,
            'izin' => $todayStats['izin'] ?? 0,
            'cuti' => $todayStats['cuti'] ?? 0,
            'alpa' => $todayStats['alpa'] ?? 0,
        ];

        // Get recent attendance records
        $recentAttendances = AbsensiDriver::with(['user', 'kendaraan', 'layanan'])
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