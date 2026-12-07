<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\AbsensiDriver;
use App\Models\Kendaraan;
use App\Models\Layanan;
use App\Models\PekerjaanDriver;
use Carbon\Carbon;

class HomeController extends Controller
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
     * Halaman utama (landing page) setelah login untuk role non-driver.
     * Fokus dashboard ini: perbandingan AKTIVITAS DRIVER (jam kerja, KM,
     * BBM, e-Toll) dalam rentang tanggal yang bisa difilter — BUKAN
     * ringkasan menu master secara umum.
     *
     * CATATAN: dashboard ini SENGAJA tidak menampilkan angka gaji/upah apa
     * pun (termasuk data Jam Lembur / Upah Lembur Bulanan), walau datanya
     * ada di sistem — itu tetap hanya bisa diakses lewat menu Laporan yang
     * sudah diberi permission RBAC tersendiri.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Driver tidak punya halaman "home" sendiri — selalu arahkan ke
        // Dashboard Driver supaya tidak ambigu.
        if ($user->isDriver()) {
            return redirect()->route('dashboarddriver');
        }

        // ===== Rentang filter (default: bulan berjalan) =====
        $dariTanggal = $request->filled('dari_tanggal')
            ? Carbon::parse($request->dari_tanggal)->startOfDay()
            : Carbon::now()->startOfMonth();

        $sampaiTanggal = $request->filled('sampai_tanggal')
            ? Carbon::parse($request->sampai_tanggal)->endOfDay()
            : Carbon::now()->endOfDay();

        if ($dariTanggal->greaterThan($sampaiTanggal)) {
            [$dariTanggal, $sampaiTanggal] = [$sampaiTanggal->copy()->startOfDay(), $dariTanggal->copy()->endOfDay()];
        }

        // Ringkasan jumlah menu master (dipakai utk 3 kartu kecil di atas)
        $totalDrivers = User::where('role', 'driver')->count();
        $totalVehicles = Kendaraan::count();
        $totalServices = Layanan::count();

        // ===== Status laporan hari ini (dipakai di kartu & chart doughnut kecil) =====
        $today = now()->format('Y-m-d');
        $todayAbsensi = AbsensiDriver::whereDate('wktu_mul_abs', $today)->get();

        $attendanceStats = [
            'hadir' => $todayAbsensi->count(),
            'berjalan' => $todayAbsensi->where('status_laporan', 'berjalan')->count(),
            'lengkap' => $todayAbsensi->where('status_laporan', 'lengkap')->count(),
            'menunggu' => $todayAbsensi->where('status_laporan', 'menunggu')->count(),
            'terlambat' => $todayAbsensi->where('status_laporan', 'terlambat')->count(),
        ];

        $recentAttendances = AbsensiDriver::with('user')
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get();

        // ===== Tren kehadiran 7 hari terakhir (line chart kecil) =====
        $trenKehadiran = [];
        for ($i = 6; $i >= 0; $i--) {
            $tanggal = Carbon::today()->subDays($i);
            $trenKehadiran[] = [
                'label' => $tanggal->translatedFormat('d M'),
                'total' => AbsensiDriver::whereDate('wktu_mul_abs', $tanggal)->count(),
            ];
        }

        // ================================================================
        // ===== FOKUS UTAMA: perbandingan per-driver dalam rentang filter ===
        // ================================================================
        $drivers = User::where('role', 'driver')->get(['id_kode', 'nama_kry', 'jam_kerja']);

        // --- Absensi dalam rentang (utk hari kerja & durasi jam kerja) ---
        $absensiRange = AbsensiDriver::whereBetween('wktu_mul_abs', [$dariTanggal, $sampaiTanggal])
            ->get()
            ->groupBy('id_kode_a01');

        // --- Pekerjaan (laporan harian) SELESAI dalam rentang (utk KM/BBM/e-Toll) ---
        $pekerjaanRange = PekerjaanDriver::with(['kondisiKendaraan', 'absensiDriver'])
            ->whereNotNull('wktu_sel_keg')
            ->whereBetween('wktu_sel_keg', [$dariTanggal, $sampaiTanggal])
            ->get()
            ->groupBy(fn ($p) => $p->absensiDriver->id_kode_a01 ?? null);

        $perDriver = collect();
        $grandTotalKm = 0;
        $grandTotalBbm = 0;
        $grandTotalEtoll = 0;
        $grandTotalHariKerja = 0;
        $grandTotalDurasiMenit = 0;

        foreach ($drivers as $driver) {
            $absensiDriverIni = $absensiRange->get($driver->id_kode, collect());
            $hariKerja = $absensiDriverIni->map(fn ($a) => $a->wktu_mul_abs->toDateString())->unique()->count();

            $sesiSelesai = $absensiDriverIni->filter(fn ($a) => $a->wktu_sel_abs !== null);
            $durasiMenit = $sesiSelesai->sum(fn ($a) => $a->wktu_mul_abs->diffInMinutes($a->wktu_sel_abs));

            $pekerjaanDriverIni = $pekerjaanRange->get($driver->id_kode, collect());
            $totalKm = 0;
            $totalBbm = 0;
            $totalEtoll = 0;

            foreach ($pekerjaanDriverIni as $pekerjaan) {
                foreach ($pekerjaan->kondisiKendaraan as $kondisi) {
                    $totalKm += max(0, ($kondisi->km_akhir ?? 0) - ($kondisi->km_awal ?? 0));
                    $totalBbm += max(0, ($kondisi->bbm_awal ?? 0) - ($kondisi->bbm_akhir ?? 0));
                    $totalEtoll += max(0, ($kondisi->saldo_awal_etoll ?? 0) - ($kondisi->saldo_akhir_etoll ?? 0));
                }
            }

            // Hanya ikutkan driver yang punya aktivitas di rentang ini, supaya
            // chart tidak penuh nama driver yang memang sedang tidak aktif.
            if ($hariKerja === 0 && $totalKm === 0 && $durasiMenit === 0) {
                continue;
            }

            $perDriver->push([
                'nama' => $driver->nama_kry,
                'hari_kerja' => $hariKerja,
                'durasi_menit' => $durasiMenit,
                'jam_kerja_desimal' => round($durasiMenit / 60, 1),
                'total_km' => $totalKm,
                'total_bbm' => $totalBbm,
                'total_etoll' => $totalEtoll,
            ]);

            $grandTotalKm += $totalKm;
            $grandTotalBbm += $totalBbm;
            $grandTotalEtoll += $totalEtoll;
            $grandTotalHariKerja += $hariKerja;
            $grandTotalDurasiMenit += $durasiMenit;
        }

        // Urutkan dari jam kerja terbanyak, batasi 15 driver teratas supaya chart tetap enak dibaca
        $perDriverByJamKerja = $perDriver->sortByDesc('jam_kerja_desimal')->take(15)->values();
        $perDriverByKm = $perDriver->sortByDesc('total_km')->take(15)->values();

        $ringkasanDriver = [
            'total_driver_aktif' => $perDriver->count(),
            'total_hari_kerja' => $grandTotalHariKerja,
            'total_km' => $grandTotalKm,
            'total_bbm_persen' => $grandTotalBbm,
            'total_etoll' => $grandTotalEtoll,
            'rata_jam_kerja_per_hari' => $grandTotalHariKerja > 0
                ? round(($grandTotalDurasiMenit / 60) / $grandTotalHariKerja, 1)
                : 0,
        ];

        return view('dashboard.user', compact(
            'user',
            'totalDrivers',
            'totalVehicles',
            'totalServices',
            'attendanceStats',
            'recentAttendances',
            'trenKehadiran',
            'dariTanggal',
            'sampaiTanggal',
            'ringkasanDriver',
            'perDriverByJamKerja',
            'perDriverByKm'
        ));
    }
}
