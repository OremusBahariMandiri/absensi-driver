<?php

namespace App\Http\Controllers;

use App\Models\AbsensiDriver;
use App\Models\KegiatanPekerjaan;
use App\Models\PekerjaanDriver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardDriverController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $today = Carbon::today();

        // ===== Rentang filter ringkasan (default: bulan berjalan) =====
        // Dipakai untuk semua kartu "Ringkasan" di bawah (KM, BBM, e-Toll,
        // hari kerja, jalan dinas, durasi kerja) — supaya yang mengelola bisa
        // pilih sendiri mau lihat data dari kapan sampai kapan.
        $dariTanggal = $request->filled('dari_tanggal')
            ? Carbon::parse($request->dari_tanggal)->startOfDay()
            : Carbon::now()->startOfMonth();

        $sampaiTanggal = $request->filled('sampai_tanggal')
            ? Carbon::parse($request->sampai_tanggal)->endOfDay()
            : Carbon::now()->endOfDay();

        // Jangan sampai dari > sampai (tukar otomatis kalau terbalik)
        if ($dariTanggal->greaterThan($sampaiTanggal)) {
            [$dariTanggal, $sampaiTanggal] = [$sampaiTanggal->copy()->startOfDay(), $dariTanggal->copy()->endOfDay()];
        }

        // Sesi absensi yang masih aktif (belum absen pulang)
        $activeAbsensi = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereNull('wktu_sel_abs')
            ->first();

        // Pekerjaan yang masih berjalan (belum diselesaikan)
        $ongoingJobs = PekerjaanDriver::with(['kegiatan.kendaraan', 'kegiatan.layanan', 'absensiDriver'])
            ->whereHas('absensiDriver', function ($query) use ($user) {
                $query->where('id_kode_a01', $user->id_kode);
            })
            ->whereNull('wktu_sel_keg')
            ->orderBy('wktu_mul_keg', 'desc')
            ->get();

        // ===== To Do: laporan pekerjaan yang belum diselesaikan (+ deadline) =====
        // Diambil dari sesi absensi yang sudah absen pulang tapi laporan
        // kegiatannya (laporanHarian) belum lengkap — baik yang belum
        // dibuat sama sekali maupun yang sudah dibuat tapi belum ditutup
        // (wktu_sel_keg masih null). Diurutkan: paling mendesak (deadline
        // paling dekat / sudah lewat) tampil paling atas.
        $todoLaporan = AbsensiDriver::with(['laporanHarian.kegiatan.kendaraan', 'laporanHarian.kegiatan.layanan'])
            ->where('id_kode_a01', $user->id_kode)
            ->whereNotNull('wktu_sel_abs')
            ->whereDoesntHave('laporanHarian', function ($query) {
                $query->whereNotNull('wktu_sel_keg');
            })
            ->orderBy('wktu_sel_abs', 'asc')
            ->take(10)
            ->get();

        // Pekerjaan yang selesai hari ini (untuk kartu cepat atas)
        $completedJobsToday = PekerjaanDriver::whereHas('absensiDriver', function ($query) use ($user) {
                $query->where('id_kode_a01', $user->id_kode);
            })
            ->whereNotNull('wktu_sel_keg')
            ->whereDate('wktu_sel_keg', $today)
            ->count();

        // ===== Absensi dalam rentang filter (untuk hari kerja & durasi) =====
        $absensiRange = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereBetween('wktu_mul_abs', [$dariTanggal, $sampaiTanggal])
            ->get();

        $hariKerja = $absensiRange->map(fn ($a) => $a->wktu_mul_abs->toDateString())->unique()->count();

        $sesiSelesai = $absensiRange->filter(fn ($a) => $a->wktu_sel_abs !== null);
        $totalDurasiMenit = $sesiSelesai->sum(fn ($a) => $a->wktu_mul_abs->diffInMinutes($a->wktu_sel_abs));
        $rataDurasiMenit = $sesiSelesai->count() > 0 ? intdiv($totalDurasiMenit, $sesiSelesai->count()) : 0;

        // ===== Pekerjaan (laporan harian) yang SELESAI dalam rentang filter =====
        $pekerjaanRange = PekerjaanDriver::with(['kegiatan', 'kondisiKendaraan'])
            ->whereHas('absensiDriver', function ($query) use ($user) {
                $query->where('id_kode_a01', $user->id_kode);
            })
            ->whereNotNull('wktu_sel_keg')
            ->whereBetween('wktu_sel_keg', [$dariTanggal, $sampaiTanggal])
            ->get();

        // Jarak tempuh (km_akhir - km_awal), pemakaian BBM (bbm_awal - bbm_akhir,
        // dalam % indikator BBM), & pemakaian saldo e-Toll (saldo_awal - saldo_akhir)
        // — rumus yang sama persis dipakai di halaman Laporan Pekerjaan (show/public)
        // supaya angkanya konsisten di seluruh aplikasi.
        $totalKm = 0;
        $totalBbmPersen = 0;
        $totalEtoll = 0;

        foreach ($pekerjaanRange as $pekerjaan) {
            foreach ($pekerjaan->kondisiKendaraan as $kondisi) {
                $totalKm += max(0, ($kondisi->km_akhir ?? 0) - ($kondisi->km_awal ?? 0));
                $totalBbmPersen += max(0, ($kondisi->bbm_awal ?? 0) - ($kondisi->bbm_akhir ?? 0));
                $totalEtoll += max(0, ($kondisi->saldo_awal_etoll ?? 0) - ($kondisi->saldo_akhir_etoll ?? 0));
            }
        }

        // Total kegiatan "jalan dinas" dalam rentang filter (dihitung dari
        // kegiatan pekerjaan driver ini sendiri, baik yang sudah maupun belum
        // selesai, selama waktu mulainya masuk rentang filter)
        $totalJalanDinas = KegiatanPekerjaan::whereHas('pekerjaanDriver.absensiDriver', function ($query) use ($user) {
                $query->where('id_kode_a01', $user->id_kode);
            })
            ->whereHas('pekerjaanDriver', function ($query) use ($dariTanggal, $sampaiTanggal) {
                $query->whereBetween('wktu_mul_keg', [$dariTanggal, $sampaiTanggal]);
            })
            ->where('is_jalan_dinas', true)
            ->count();

        $ringkasan = [
            'hari_kerja'        => $hariKerja,
            'total_jalan_dinas' => $totalJalanDinas,
            'total_km'          => $totalKm,
            'total_bbm_persen'  => $totalBbmPersen,
            'total_etoll'       => $totalEtoll,
            'total_durasi_menit' => $totalDurasiMenit,
            'rata_durasi_menit'  => $rataDurasiMenit,
            'total_pekerjaan'    => $pekerjaanRange->count(),
        ];

        return view('dashboard.driver', compact(
            'activeAbsensi',
            'ongoingJobs',
            'todoLaporan',
            'completedJobsToday',
            'ringkasan',
            'dariTanggal',
            'sampaiTanggal'
        ));
    }
}
