<?php

namespace App\Http\Controllers;

use App\Models\AbsensiDriver;
use App\Models\JamLembur;
use App\Models\Kendaraan;
use App\Models\Layanan;
use App\Models\PekerjaanDriver;
use App\Models\User;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class AbsensiDriverController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth');

        // Halaman ini dipakai 2 jenis orang: (1) driver yang mengelola absensi
        // miliknya sendiri (dibatasi lewat pengecekan kepemilikan data di tiap
        // method), dan (2) admin/superadmin/role lain yang memang diberi hak
        // akses menu "absensi-driver" untuk memantau semua driver. Role di luar
        // itu (mis. role custom tanpa akses sama sekali) harus ditolak total,
        // bukan cuma disembunyikan dari menu.
        //
        // Halaman Laporan (Rekap Absensi, Presensi Bulanan, Upah Lembur Bulanan)
        // punya permission menu sendiri2 di RBAC (terpisah dari "absensi-driver"),
        // supaya bisa diberikan ke role lain (mis. "Payroll") tanpa harus memberi
        // akses penuh ke menu check-in/check-out & kelola laporan kegiatan.
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            $method = $request->route()?->getActionMethod();

            $reportMenus = [
                'report' => 'absensi-report',
                'reportBulanan' => 'upah-lembur',
                'presensiBulanan' => 'presensi-bulanan',
            ];

            if (array_key_exists($method, $reportMenus)) {
                // Murni ikut RBAC: driver (atau role manapun) hanya boleh akses
                // halaman laporan ini kalau role-nya memang diberi permission
                // untuk menu tersebut. Tidak ada bypass khusus untuk driver lagi.
                if ($user->isSuperAdmin() || $user->hasAccess($reportMenus[$method])) {
                    return $next($request);
                }
                abort(403, 'Anda tidak memiliki akses ke halaman tersebut.');
            }

            if (!$user->isDriver() && !$user->isSuperAdmin() && !$user->isAdmin() && !$user->hasAccess('absensi-driver')) {
                abort(403, 'Anda tidak memiliki akses ke halaman tersebut.');
            }
            return $next($request);
        });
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

        // Absensi yang masih membutuhkan laporan kegiatan (aktif, atau sudah
        // absen pulang namun laporan belum lengkap). Dipakai untuk panel
        // "Laporan Kegiatan Hari Ini" di halaman ini & untuk countdown tempo.
        $targetAbsensi = $user->role === 'driver'
            ? AbsensiDriver::perluLaporan($user->id_kode)
            : null;

        if ($targetAbsensi) {
            $targetAbsensi->load(['laporanHarian.kegiatan.kendaraan', 'laporanHarian.kegiatan.layanan']);
        }

        // Data referensi untuk form tambah laporan / tambah kegiatan inline
        $kendaraans = Kendaraan::orderBy('nopol_kend')->get();
        $layanans   = Layanan::orderBy('nama_layanan')->get();

        // Create query builder
        $query = AbsensiDriver::query();

        // If user is a driver, show only their data
        if ($user->role === 'driver') {
            $query->where('id_kode_a01', $user->id_kode);
        }

        // Get attendance records ordered by created_at
        $absensiList = $query->with('laporanHarian')->orderBy('created_at', 'desc')->get();

        return view('absensi-driver.index', compact(
            'activeAbsensi', 'absensiList', 'targetAbsensi', 'kendaraans', 'layanans'
        ));
    }

    /**
     * Halaman khusus "Absensi Hari Ini" — satu halaman untuk melakukan
     * absen berangkat ATAU absen pulang (tergantung status sesi saat ini).
     * Tidak lagi redirect ketika ada sesi aktif: halaman ini justru dipakai
     * untuk menutup (absen pulang) sesi tersebut.
     */
    public function create()
    {
        // Get current user
        $user = Auth::user();

        // Sesi absensi yang masih aktif (belum absen pulang)
        $activeAbsensi = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereNull('wktu_sel_abs')
            ->first();

        // Sesi yang laporannya masih perlu dilengkapi (aktif ATAU sudah pulang
        // tapi laporan belum selesai) — dipakai untuk info status di halaman ini
        $targetAbsensi = AbsensiDriver::perluLaporan($user->id_kode);

        // Satu driver cuma boleh absen berangkat SEKALI per hari. Kalau hari
        // ini sudah pernah absen berangkat & absen pulang (sesinya sudah
        // ditutup), tombol "Absen Berangkat" tidak ditampilkan lagi sampai
        // hari berikutnya.
        $sudahCheckoutHariIni = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereDate('wktu_mul_abs', now()->toDateString())
            ->whereNotNull('wktu_sel_abs')
            ->exists();

        // Generate new ID for attendance record (dipakai saat absen berangkat)
        $newId = $this->generateId('B01', 'b01_dm_absensi_driver');

        // Waktu server saat halaman dimuat (milidetik epoch) — dipakai di JS
        // untuk mendeteksi kalau jam HP driver diubah manual sebelum submit,
        // tanpa harus mempercayai jam sistem perangkat itu sendiri.
        $serverNowMs = (int) round(microtime(true) * 1000);

        return view('absensi-driver.create', compact(
            'newId', 'activeAbsensi', 'targetAbsensi', 'serverNowMs', 'sudahCheckoutHariIni'
        ));
    }

    /**
     * Batas toleransi selisih waktu perangkat vs waktu server (menit).
     * Kalau selisihnya lebih dari ini, kemungkinan besar jam HP driver
     * sengaja dimundurkan/dimajukan, jadi absensi ditolak.
     */
    private const TOLERANSI_DRIFT_WAKTU_MENIT = 5;

    /**
     * Validasi bahwa waktu perangkat (device_timestamp) yang dikirim dari
     * form tidak menyimpang terlalu jauh dari waktu server. Ini validasi
     * yang menentukan (tidak bisa di-bypass dari browser), sebagai lapisan
     * kedua setelah pengecekan di JavaScript. Return null kalau valid, atau
     * pesan error kalau menyimpang.
     */
    private function validasiWaktuPerangkat(Request $request): ?string
    {
        if (!$request->filled('device_timestamp')) {
            // Tidak ada data jam perangkat sama sekali (mis. JS dimatikan) —
            // tolak juga, karena kita tidak bisa memastikan jam HP-nya benar.
            return 'Tidak bisa membaca jam perangkat Anda. Pastikan JavaScript aktif di browser, lalu muat ulang halaman dan coba lagi.';
        }

        try {
            $deviceTime = Carbon::parse($request->device_timestamp);
        } catch (\Throwable $e) {
            return 'Format jam perangkat tidak valid. Silakan muat ulang halaman dan coba lagi.';
        }

        $selisihMenit = abs($deviceTime->diffInMinutes(now()));

        if ($selisihMenit > self::TOLERANSI_DRIFT_WAKTU_MENIT) {
            return 'Absensi tidak bisa dilakukan karena jam/tanggal di perangkat Anda tidak sesuai dengan waktu server (selisih ' . $selisihMenit . ' menit). Aktifkan pengaturan tanggal & waktu otomatis di HP Anda, lalu coba lagi.';
        }

        return null;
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

        // Satu driver cuma boleh absen berangkat SEKALI per hari. Kalau hari
        // ini sudah absen berangkat & absen pulang (sesi sudah ditutup),
        // tolak permintaan absen berangkat lagi di hari yang sama.
        $sudahCheckoutHariIni = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereDate('wktu_mul_abs', now()->toDateString())
            ->whereNotNull('wktu_sel_abs')
            ->exists();

        if ($sudahCheckoutHariIni) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda sudah menyelesaikan absensi hari ini. Absen berangkat hanya bisa dilakukan sekali per hari.');
        }

        // Tolak absensi kalau jam perangkat driver menyimpang dari waktu server
        // (indikasi jam HP dimundurkan/dimajukan secara sengaja).
        if ($errorWaktu = $this->validasiWaktuPerangkat($request)) {
            return back()->with('error', $errorWaktu);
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
        // Koordinat lokasi (lat/lng) diambil diam-diam dari browser via
        // Geolocation API saat halaman absensi dibuka — opsional, tanpa
        // memberi tahu atau memblokir driver jika tidak tersedia/ditolak.
        AbsensiDriver::create([
            'id_kode' => $idKode,
            'id_kode_a01' => $user->id_kode,
            'wktu_mul_abs' => $deviceTime,
            'lat_mul_abs' => $request->filled('lat') ? $request->input('lat') : null,
            'lng_mul_abs' => $request->filled('lng') ? $request->input('lng') : null,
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

        // Catatan: absen pulang TIDAK lagi diblokir oleh laporan kegiatan yang
        // belum selesai. Driver boleh absen pulang terlebih dahulu, lalu
        // melengkapi laporan kegiatan maksimal AbsensiDriver::TEMPO_LAPORAN_HARI
        // hari setelah absen pulang (lihat panel "Laporan Kegiatan Hari Ini"
        // & countdown pada halaman absensi).

        // Tolak absen pulang kalau jam perangkat menyimpang dari waktu server.
        if ($errorWaktu = $this->validasiWaktuPerangkat($request)) {
            return back()->with('error', $errorWaktu);
        }

        // Use client device time if provided
        if ($request->has('device_timestamp')) {
            $deviceTime = Carbon::parse($request->device_timestamp);
        } else {
            $deviceTime = now();
        }

        // Update the attendance record with clock out time
        // (koordinat lokasi juga diambil diam-diam seperti saat absen masuk)
        $absensi->update([
            'wktu_sel_abs' => $deviceTime,
            'lat_sel_abs' => $request->filled('lat') ? $request->input('lat') : null,
            'lng_sel_abs' => $request->filled('lng') ? $request->input('lng') : null,
            'updated_by' => $user->id_kode,
        ]);

        $batas = $absensi->fresh()->batas_laporan;
        $pesan = 'Absensi pulang berhasil dicatat.';
        if ($batas) {
            $pesan .= ' Lengkapi laporan kegiatan paling lambat ' . $batas->format('d-m-Y H:i') . '.';
        }

        return redirect()->route('absensi.index')
            ->with('success', $pesan);
    }

    public function show($id)
    {
        // Get current user
        $user = Auth::user();

        // Find the attendance record with related jobs
        $absensi = AbsensiDriver::with([
                'pekerjaanDriver',
                'pekerjaanDriver.kondisiKendaraan',
                'pekerjaanDriver.kegiatan',
                'pekerjaanDriver.kendaraanUnik',
                'user',
            ])->findOrFail($id);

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
        $query = AbsensiDriver::with(['pekerjaanDriver', 'pekerjaanDriver.kegiatan.kendaraan', 'pekerjaanDriver.kegiatan.layanan', 'pekerjaanDriver.kondisiKendaraan.kendaraan', 'user']);

        // If user is a driver, show only their data
        if ($user->role === 'driver') {
            $query->where('id_kode_a01', $user->id_kode);
        }

        $absensiList = $query->whereBetween('wktu_mul_abs', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('wktu_mul_abs', 'desc')
            ->get();

        // Group data by vehicle — diambil dari kegiatan (untuk jenis kendaraan
        // & layanan yang dipakai) dan kondisiKendaraan (untuk jarak/e-toll/kas),
        // karena data ini sekarang tersimpan per kegiatan/kondisi, bukan
        // langsung di tabel pekerjaan_driver.
        $vehicleSummary = [];

        $ensureVehicle = function ($vehicleId, $vehicle) use (&$vehicleSummary) {
            if (!$vehicleId) return;
            if (!isset($vehicleSummary[$vehicleId])) {
                $vehicleSummary[$vehicleId] = [
                    'vehicle' => $vehicle,
                    'total_distance' => 0,
                    'total_jobs' => 0,
                    'etol_used' => 0,
                    'cash_used' => 0,
                    'layanan' => collect(),
                ];
            } elseif (!$vehicleSummary[$vehicleId]['vehicle'] && $vehicle) {
                $vehicleSummary[$vehicleId]['vehicle'] = $vehicle;
            }
        };

        foreach ($absensiList as $absensi) {
            foreach ($absensi->pekerjaanDriver as $pekerjaan) {
                // Jenis pekerjaan & layanan per kendaraan, dari tiap kegiatan
                foreach ($pekerjaan->kegiatan as $keg) {
                    $vehicleId = $keg->id_kode_a03;
                    if (!$vehicleId) continue;

                    $ensureVehicle($vehicleId, $keg->kendaraan);
                    $vehicleSummary[$vehicleId]['total_jobs'] += 1;
                    if ($keg->layanan?->nama_layanan) {
                        $vehicleSummary[$vehicleId]['layanan']->push($keg->layanan->nama_layanan);
                    }
                }

                // Jarak tempuh, e-toll & kas, dari kondisi kendaraan (diisi
                // saat laporan diselesaikan)
                foreach ($pekerjaan->kondisiKendaraan as $kk) {
                    $vehicleId = $kk->id_kode_a03;
                    if (!$vehicleId) continue;

                    $ensureVehicle($vehicleId, $kk->kendaraan);

                    $distance = ($kk->km_akhir ?? 0) - ($kk->km_awal ?? 0);
                    $etolUsed = ($kk->saldo_awal_etoll ?? 0) - ($kk->saldo_akhir_etoll ?? 0);
                    $cashUsed = ($kk->saldo_kas_awal ?? 0) - ($kk->saldo_kas_akhir ?? 0);

                    $vehicleSummary[$vehicleId]['total_distance'] += max(0, $distance);
                    $vehicleSummary[$vehicleId]['etol_used'] += max(0, $etolUsed);
                    $vehicleSummary[$vehicleId]['cash_used'] += max(0, $cashUsed);
                }
            }
        }

        // Ringkas daftar layanan jadi string unik, siap tampil di view
        foreach ($vehicleSummary as $vehicleId => $summary) {
            $vehicleSummary[$vehicleId]['layanan'] = $summary['layanan']->unique()->values()->implode(', ');
        }

        return view('absensi-driver.report', compact('absensiList', 'startDate', 'endDate', 'vehicleSummary'));
    }

    /**
     * Bangun data laporan bulanan (dipakai bersama oleh halaman
     * "Upah Presensi Bulanan" dan "Presensi Bulanan").
     */
    private function buildLaporanBulananData(Request $request): array
    {
        $authUser = Auth::user();

        $bulan = (int) $request->get('bulan', now()->month);
        $tahun = (int) $request->get('tahun', now()->year);

        // List of drivers for the selector
        if ($authUser->role === 'driver') {
            $drivers = collect([$authUser]);
            $selectedDriverId = $authUser->id_kode;
        } else {
            $drivers = User::where('role', 'driver')->orderBy('nama_kry')->get();
            $selectedDriverId = $request->get('driver_id', optional($drivers->first())->id_kode);
        }

        $driver = User::where('id_kode', $selectedDriverId)->first();

        // Hari mapping
        $hariOrder = ['senin'=>1,'selasa'=>2,'rabu'=>3,'kamis'=>4,'jumat'=>5,'sabtu'=>6,'minggu'=>7];
        $hariMap   = [0=>'minggu',1=>'senin',2=>'selasa',3=>'rabu',4=>'kamis',5=>'jumat',6=>'sabtu'];
        $hariLabel = ['senin'=>'Senin','selasa'=>'Selasa','rabu'=>'Rabu','kamis'=>'Kamis',
                      'jumat'=>'Jumat','sabtu'=>'Sabtu','minggu'=>'Minggu'];

        $rows = [];
        $totalEfektifMenit  = 0;
        $totalLemburMenit   = 0;
        $totalUpahLembur    = 0;
        $totalUpahDinas     = 0;

        if ($driver) {
            $hariKerjaDariIdx   = $hariOrder[$driver->hari_kerja_dari]   ?? 1;
            $hariKerjaSampaiIdx = $hariOrder[$driver->hari_kerja_sampai] ?? 6;
            $jamKerjaMenit      = $driver->jam_kerja ?? 0;

            // Load all absensi for this driver in the period
            $absensiMap = AbsensiDriver::with([
                    'pekerjaanDriver',
                    'pekerjaanDriver.kegiatan',
                ])
                ->where('id_kode_a01', $driver->id_kode)
                ->whereYear('wktu_mul_abs', $tahun)
                ->whereMonth('wktu_mul_abs', $bulan)
                ->get()
                ->keyBy(fn ($a) => Carbon::parse($a->wktu_mul_abs)->format('Y-m-d'));

            // Load all JamLembur records grouped by type
            $jamLemburPerJam     = JamLembur::where('jenis_lembur', 'per_jam')->get();
            $jamLemburHariLibur  = JamLembur::where('jenis_lembur', 'hari_libur')->get();
            $jamLemburJalanDinas = JamLembur::where('jenis_lembur', 'jalan_dinas')->get();

            $current = Carbon::create($tahun, $bulan, 1);
            $endDate = $current->copy()->endOfMonth();

            while ($current <= $endDate) {
                $dateStr   = $current->format('Y-m-d');
                $hariNama  = $hariMap[$current->dayOfWeek];
                $hariIdx   = $hariOrder[$hariNama];
                $isHariKerja = ($hariIdx >= $hariKerjaDariIdx && $hariIdx <= $hariKerjaSampaiIdx);
                $absensi   = $absensiMap->get($dateStr);

                $row = [
                    'tanggal'        => $current->format('d/m/Y'),
                    'hari'           => $hariLabel[$hariNama],
                    'hari_nama'      => $hariNama,
                    'is_hari_kerja'  => $isHariKerja,
                    'has_absensi'    => false,
                    'efektif_masuk'  => null,
                    'efektif_pulang' => null,
                    'efektif_menit'  => 0,
                    'lembur_mulai'   => null,
                    'lembur_selesai' => null,
                    'lembur_menit'   => 0,
                    'upah_lembur'    => 0,
                    'upah_dinas'     => 0,
                    'keterangan'     => '',
                ];

                if ($absensi) {
                    $row['has_absensi'] = true;
                    $mulAbs = Carbon::parse($absensi->wktu_mul_abs);
                    $selAbs = $absensi->wktu_sel_abs ? Carbon::parse($absensi->wktu_sel_abs) : null;

                    // Collect keterangan & check jalan dinas across all kegiatan
                    $semuaKegiatan = $absensi->pekerjaanDriver->flatMap->kegiatan;
                    $ketList       = $semuaKegiatan->pluck('ket_kegiatan')->filter()->values();
                    $row['keterangan'] = $ketList->implode(', ');
                    $hasDinas = $semuaKegiatan->where('is_jalan_dinas', true)->isNotEmpty();

                    // Ambil jam masuk/pulang aktual dari data pekerjaan driver
                    // (wktu_mul_keg = mulai kegiatan, wktu_sel_keg = selesai kegiatan)
                    $pekerjaanMulai = $absensi->pekerjaanDriver
                        ->pluck('wktu_mul_keg')
                        ->filter()
                        ->map(fn ($t) => Carbon::parse($t))
                        ->sort()
                        ->first();
                    $pekerjaanSelesai = $absensi->pekerjaanDriver
                        ->pluck('wktu_sel_keg')
                        ->filter()
                        ->map(fn ($t) => Carbon::parse($t))
                        ->sort()
                        ->last();

                    if ($isHariKerja) {
                        // --- Jam Masuk/Pulang aktual (dari tabel pekerjaan: wktu_mul_keg & wktu_sel_keg) ---
                        $efektifMulai     = $pekerjaanMulai ?? $mulAbs;
                        $efektifSelesai   = $pekerjaanSelesai; // null jika pekerjaan belum selesai

                        $row['efektif_masuk']  = $efektifMulai->format('H:i');
                        $row['efektif_pulang'] = $efektifSelesai ? $efektifSelesai->format('H:i') : null;

                        if ($efektifSelesai) {
                            // Total jam kerja aktual hari itu (masuk s/d pulang)
                            $totalMenitKerja = $efektifMulai->diffInMinutes($efektifSelesai);

                            // Jam efektif = jam kerja normal sesuai master pengguna (di-cap, tidak melebihi total aktual)
                            $row['efektif_menit'] = min($totalMenitKerja, $jamKerjaMenit);

                            // --- Jam Lembur: selisih antara total jam kerja aktual dengan jam kerja normal ---
                            if ($totalMenitKerja > $jamKerjaMenit) {
                                $lemburMenit = $totalMenitKerja - $jamKerjaMenit;
                                $lemburMulai = $efektifMulai->copy()->addMinutes($jamKerjaMenit);

                                $row['lembur_mulai']   = $lemburMulai->format('H:i');
                                $row['lembur_selesai'] = $efektifSelesai->format('H:i');
                                $row['lembur_menit']   = $lemburMenit;

                                // Cocokkan selisih jam lembur dengan master data lembur (jenis per_jam)
                                // berdasarkan hari berlaku & rentang durasi (menit) yang mencakup $lemburMenit
                                $upahRec = $jamLemburPerJam
                                    ->filter(fn ($jl) =>
                                        in_array($hariNama, $jl->hari_berlaku ?? []) &&
                                        $jl->durasi_dari  <= $lemburMenit &&
                                        $jl->durasi_sampai >= $lemburMenit
                                    )
                                    ->first();
                                $row['upah_lembur'] = $upahRec?->nominal ?? 0;
                            }
                        } else {
                            // Pekerjaan hari ini belum selesai: belum bisa dihitung total jam & lembur
                            $row['efektif_menit'] = 0;
                        }
                    } else {
                        // --- Hari Libur / bukan hari kerja: seluruh jam kerja dipindah jadi Jam Lembur ---
                        // (tidak ada Jam Efektif sama sekali di hari libur)
                        $liburMulai   = $pekerjaanMulai ?? $mulAbs;
                        $liburSelesai = $pekerjaanSelesai ?? $selAbs; // fallback kalau data pekerjaan belum tersedia

                        // Pastikan Jam Efektif tetap kosong di hari libur
                        $row['efektif_masuk']  = null;
                        $row['efektif_pulang'] = null;
                        $row['efektif_menit']  = 0;

                        if ($liburSelesai) {
                            $lemburMenit = $liburMulai->diffInMinutes($liburSelesai);

                            $row['lembur_mulai']   = $liburMulai->format('H:i');
                            $row['lembur_selesai'] = $liburSelesai->format('H:i');
                            $row['lembur_menit']   = $lemburMenit;

                            $upahLiburRec = $jamLemburHariLibur
                                ->filter(fn ($jl) => in_array($hariNama, $jl->hari_berlaku ?? []))
                                ->first();
                            $row['upah_lembur'] = $upahLiburRec?->nominal ?? 0;
                        }
                    }

                    // --- Upah Jalan Dinas ---
                    if ($hasDinas) {
                        $dinasRec = $jamLemburJalanDinas
                            ->filter(fn ($jl) => in_array($hariNama, $jl->hari_berlaku ?? []))
                            ->first();
                        $row['upah_dinas'] = $dinasRec?->nominal ?? 0;
                    }
                } else {
                    if (!$isHariKerja) {
                        $row['keterangan'] = $hariLabel[$hariNama];
                    }
                }

                $totalEfektifMenit += $row['efektif_menit'];
                $totalLemburMenit  += $row['lembur_menit'];
                $totalUpahLembur   += $row['upah_lembur'];
                $totalUpahDinas    += $row['upah_dinas'];

                $rows[] = $row;
                $current->addDay();
            }
        }

        $summary = [
            'efektif_menit' => $totalEfektifMenit,
            'lembur_menit'  => $totalLemburMenit,
            'total_menit'   => $totalEfektifMenit + $totalLemburMenit,
            'upah_lembur'   => $totalUpahLembur,
            'upah_dinas'    => $totalUpahDinas,
            'total_upah'    => $totalUpahLembur + $totalUpahDinas,
        ];

        return compact(
            'drivers', 'driver', 'rows', 'summary',
            'bulan', 'tahun', 'selectedDriverId'
        );
    }

    /**
     * Halaman Upah Presensi Bulanan: rekap jam kerja + perhitungan upah lembur/dinas.
     */
    public function reportBulanan(Request $request)
    {
        return view('absensi-driver.report-bulanan', $this->buildLaporanBulananData($request));
    }

    /**
     * Halaman Presensi Bulanan: rekap jam kerja saja, tanpa kolom/ringkasan upah.
     */
    public function presensiBulanan(Request $request)
    {
        return view('absensi-driver.presensi-bulanan', $this->buildLaporanBulananData($request));
    }

    /**
     * Form edit absensi — pemilik (driver) atau admin boleh mengoreksi waktu
     * absen masuk/pulang jika salah input. Menghapus tetap hanya admin.
     */
    public function edit($id)
    {
        $user = Auth::user();
        $absensi = AbsensiDriver::with('pekerjaanDriver')->findOrFail($id);
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);

        if (!$isAdmin && $absensi->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda tidak memiliki akses untuk mengubah data ini.');
        }

        // Driver boleh mengubah waktu absensi (selesai atau belum) selama
        // masih dalam tempo 2 hari sejak absen pulang. Setelah tempo lewat,
        // terkunci total — hanya admin/superadmin yang masih bisa koreksi.
        if (!$isAdmin && !$absensi->boleh_edit_laporan) {
            return redirect()->route('absensi.show', $absensi->id)
                ->with('error', 'Batas waktu mengubah data absensi ini sudah lewat (lebih dari ' . AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }

        return view('absensi-driver.edit', compact('absensi'));
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $absensi = AbsensiDriver::with('pekerjaanDriver')->findOrFail($id);
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);

        if (!$isAdmin && $absensi->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda tidak memiliki akses untuk mengubah data ini.');
        }

        if (!$isAdmin && !$absensi->boleh_edit_laporan) {
            return redirect()->route('absensi.show', $absensi->id)
                ->with('error', 'Batas waktu mengubah data absensi ini sudah lewat (lebih dari ' . AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }

        $request->validate([
            'wktu_mul_abs' => 'required|date',
            'wktu_sel_abs' => 'nullable|date|after:wktu_mul_abs',
        ], [
            'wktu_mul_abs.required' => 'Waktu absen masuk harus diisi',
            'wktu_sel_abs.after'    => 'Waktu absen pulang harus setelah waktu absen masuk',
        ]);

        $absensi->update([
            'wktu_mul_abs' => $request->wktu_mul_abs,
            'wktu_sel_abs' => $request->wktu_sel_abs ?: null,
            'updated_by'   => $user->id_kode,
        ]);

        return redirect()->route('absensi.show', $absensi->id)
            ->with('success', 'Data absensi berhasil diperbarui.');
    }

    public function destroy($id)
    {
        // Get current user
        $user = Auth::user();
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);

        // Hanya admin/superadmin yang boleh menghapus data absensi
        if (!$isAdmin) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda tidak memiliki akses untuk menghapus data absensi.');
        }

        // Find the attendance record
        $absensi = AbsensiDriver::with(['pekerjaanDriver', 'pekerjaanDriver.kegiatan', 'pekerjaanDriver.kondisiKendaraan'])
            ->findOrFail($id);

        // Driver (non-superadmin) tidak boleh menghapus jika masih ada pekerjaan terkait
        if ($user->role !== 'superadmin' && $absensi->pekerjaanDriver->count() > 0) {
            return redirect()->route('absensi.index')
                ->with('error', 'Tidak dapat menghapus data absensi karena masih terdapat data pekerjaan terkait.');
        }

        // Superadmin: hapus total (cascade) seluruh pekerjaan, kegiatan, kondisi kendaraan & foto terkait
        DB::transaction(function () use ($absensi) {
            foreach ($absensi->pekerjaanDriver as $pekerjaan) {
                foreach ($pekerjaan->kondisiKendaraan as $kondisi) {
                    foreach (['foto_msk_1', 'foto_msk_2', 'foto_msk_3', 'foto_plg_1', 'foto_plg_2', 'foto_plg_3'] as $f) {
                        if ($kondisi->$f) {
                            Storage::disk('public')->delete($kondisi->$f);
                        }
                    }
                }
                $pekerjaan->kondisiKendaraan()->delete();
                $pekerjaan->kegiatan()->delete();
                $pekerjaan->delete();
            }

            $absensi->delete();
        });

        return redirect()->route('absensi.index')
            ->with('success', 'Data absensi berhasil dihapus.');
    }
}
