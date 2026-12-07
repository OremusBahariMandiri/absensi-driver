<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\AbsensiDriver;
use App\Models\Kendaraan;
use App\Models\Layanan;
use App\Models\KegiatanPekerjaan;
use App\Models\PengajuanApproval;
use Carbon\Carbon;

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
     * CATATAN: dashboard ini (non-driver) SENGAJA tidak menampilkan angka
     * gaji/upah apa pun (termasuk data Jam Lembur / Upah Lembur Bulanan),
     * walau datanya ada di sistem — itu tetap hanya bisa diakses lewat
     * menu Laporan yang sudah diberi permission RBAC tersendiri. Dashboard
     * ini murni untuk ringkasan OPERASIONAL (kehadiran, kendaraan, layanan,
     * approval), supaya aman dilihat oleh siapa pun yang punya akses menu.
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

        // ===== Tren kehadiran 7 hari terakhir (line chart) =====
        $trenKehadiran = [];
        for ($i = 6; $i >= 0; $i--) {
            $tanggal = Carbon::today()->subDays($i);
            $trenKehadiran[] = [
                'label' => $tanggal->translatedFormat('d M'),
                'total' => AbsensiDriver::whereDate('wktu_mul_abs', $tanggal)->count(),
            ];
        }

        // ===== Distribusi kendaraan per jenis (bar/pie chart) =====
        $distribusiKendaraan = Kendaraan::selectRaw('jenis_kend, count(*) as total')
            ->groupBy('jenis_kend')
            ->orderByDesc('total')
            ->get();

        // ===== Layanan paling sering dipakai, 30 hari terakhir (bar chart) =====
        $layananTerpopuler = KegiatanPekerjaan::with('layanan')
            ->where('created_at', '>=', now()->subDays(30))
            ->whereNotNull('id_kode_a04')
            ->get()
            ->groupBy(fn ($k) => $k->layanan->nama_layanan ?? 'Lainnya')
            ->map->count()
            ->sortDesc()
            ->take(6);

        // ===== Status Pengajuan Approval (doughnut chart), kalau user punya akses =====
        $approvalStats = null;
        if ($user->isSuperAdmin() || $user->hasAccess('approval')) {
            $approvalStats = PengajuanApproval::selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');
        }

        return view('dashboard.user', compact(
            'user',
            'totalDrivers',
            'totalVehicles',
            'totalServices',
            'attendanceStats',
            'recentAttendances',
            'trenKehadiran',
            'distribusiKendaraan',
            'layananTerpopuler',
            'approvalStats'
        ));
    }
}
