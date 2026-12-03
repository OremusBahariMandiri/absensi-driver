<?php

namespace App\Http\Controllers;

use App\Models\AbsensiDriver;
use App\Models\PekerjaanDriver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardDriverController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $today = Carbon::today();

        // Get active attendance
        $activeAbsensi = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereNull('wktu_sel_abs')
            ->first();

        // Get today's attendance
        $todayAbsensi = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereDate('wktu_mul_abs', $today)
            ->first();

        // Get ongoing jobs
        $ongoingJobs = PekerjaanDriver::with(['kegiatan.kendaraan', 'kegiatan.layanan', 'absensiDriver'])
            ->whereHas('absensiDriver', function($query) use ($user) {
                $query->where('id_kode_a01', $user->id_kode);
            })
            ->whereNull('wktu_sel_keg')
            ->orderBy('wktu_mul_keg', 'desc')
            ->get();

        // Get completed jobs today
        $completedJobsToday = PekerjaanDriver::with(['kegiatan.kendaraan', 'kegiatan.layanan', 'absensiDriver'])
            ->whereHas('absensiDriver', function($query) use ($user) {
                $query->where('id_kode_a01', $user->id_kode);
            })
            ->whereNotNull('wktu_sel_keg')
            ->whereDate('wktu_sel_keg', $today)
            ->orderBy('wktu_sel_keg', 'desc')
            ->get();

        // Statistics for this month
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $monthlyStats = [
            'total_days_worked' => AbsensiDriver::where('id_kode_a01', $user->id_kode)
                ->whereBetween('wktu_mul_abs', [$startOfMonth, $endOfMonth])
                ->whereNotNull('wktu_sel_abs')
                ->count(),

            'total_jobs' => PekerjaanDriver::whereHas('absensiDriver', function($query) use ($user) {
                    $query->where('id_kode_a01', $user->id_kode);
                })
                ->whereBetween('wktu_mul_keg', [$startOfMonth, $endOfMonth])
                ->whereNotNull('wktu_sel_keg')
                ->count(),

            // Catatan: jarak tempuh (km) sekarang dicatat per-kegiatan lewat
            // tabel kondisi kendaraan (kegiatan->kendaraan), bukan lagi kolom
            // km_awal_kend/km_akhir_kend di tabel pekerjaan (sudah dihapus).
            'total_distance' => 0,
        ];

        // Recent activity (last 5 completed jobs)
        $recentJobs = PekerjaanDriver::with(['kendaraan', 'layanan', 'absensiDriver'])
            ->whereHas('absensiDriver', function($query) use ($user) {
                $query->where('id_kode_a01', $user->id_kode);
            })
            ->whereNotNull('wktu_sel_keg')
            ->orderBy('wktu_sel_keg', 'desc')
            ->take(5)
            ->get();

        return view('dashboard.driver', compact(
            'activeAbsensi',
            'todayAbsensi',
            'ongoingJobs',
            'completedJobsToday',
            'monthlyStats',
            'recentJobs'
        ));
    }
}