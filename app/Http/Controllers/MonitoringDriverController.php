<?php

namespace App\Http\Controllers;

use App\Models\AbsensiDriver;
use App\Models\IzinDriver;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MonitoringDriverController extends Controller
{
    /**
     * Halaman monitoring khusus untuk management: siapa saja driver yang
     * terdaftar, sudah/belum absen masuk & pulang hari ini, dan berapa
     * laporan kegiatan yang masih kurang (belum dilengkapi). Halaman ini
     * READ ONLY (tidak ada tambah/ubah/hapus) dan sengaja diberi permission
     * menu sendiri ("monitoring-driver"), terpisah dari menu "Pengguna"
     * maupun "Absensi Driver", supaya bisa diberikan ke role management
     * yang memang TIDAK diberi akses ke dua menu tersebut.
     */
    public function __construct()
    {
        $this->middleware('auth');
        // 'index' cukup bisa buka menunya; 'show' (lihat rincian 1 driver)
        // butuh permission "Detail" secara spesifik di matrix Role & Hak
        // Akses, sama seperti pola di menu Pengguna/Absensi Driver.
        $this->middleware('check.access:monitoring-driver')->only(['index']);
        $this->middleware('check.access:monitoring-driver,detail')->only(['show']);
    }

    public function index(Request $request)
    {
        $today = now()->format('Y-m-d');

        $query = User::query()->where('role', 'driver');

        if ($request->filled('cari')) {
            $cari = $request->cari;
            $query->where(function ($q) use ($cari) {
                $q->where('nama_kry', 'like', "%{$cari}%")
                  ->orWhere('nrk_kry', 'like', "%{$cari}%");
            });
        }

        if ($request->filled('wilker')) {
            $query->where('wilker_kry', $request->wilker);
        }

        $drivers = $query->orderBy('nama_kry')->get();
        $driverIds = $drivers->pluck('id_kode');

        // Absensi hari ini per driver (ambil yang paling baru kalau ada lebih
        // dari 1 sesi, mis. sesi tambahan / is_tambahan).
        $absensiHariIni = AbsensiDriver::whereIn('id_kode_a01', $driverIds)
            ->whereDate('wktu_mul_abs', $today)
            ->orderByDesc('wktu_mul_abs')
            ->get()
            ->groupBy('id_kode_a01')
            ->map(fn($rows) => $rows->first());

        // Semua absensi (tidak dibatasi hari ini) yang laporan kegiatannya
        // masih perlu dilengkapi — sama persis dengan logika yang dipakai di
        // halaman Absensi Driver milik driver sendiri (AbsensiDriver::semuaPerluLaporan),
        // tapi di-batch untuk semua driver sekaligus supaya tidak N+1 query.
        $perluLaporan = AbsensiDriver::whereIn('id_kode_a01', $driverIds)
            ->where(function ($q) {
                $q->whereNull('wktu_sel_abs')
                  ->orWhereDoesntHave('laporanHarian', function ($q2) {
                      $q2->whereNotNull('wktu_sel_keg');
                  });
            })
            ->get()
            ->groupBy('id_kode_a01');

        // Pengajuan izin tidak masuk HARI INI per driver — dipakai supaya
        // driver yang sudah mengajukan izin tapi belum absen tidak tampil
        // sebagai "Belum Masuk" (sinkron dengan logika yang sama di laporan
        // Presensi Bulanan / Upah Presensi Bulanan, lihat $izinMap di
        // AbsensiDriverController@buildLaporanBulananData).
        $izinHariIni = IzinDriver::whereIn('id_kode_a01', $driverIds)
            ->whereDate('tgl_izin', $today)
            ->get()
            ->keyBy('id_kode_a01');

        $statusFilter = $request->input('status');

        $daftarDriver = $drivers->map(function ($driver) use ($absensiHariIni, $perluLaporan, $izinHariIni) {
            $absensi = $absensiHariIni->get($driver->id_kode);
            $pending = $perluLaporan->get($driver->id_kode, collect());
            $izin    = $izinHariIni->get($driver->id_kode);

            $sudahCheckin = $absensi !== null;
            $sudahCheckout = $sudahCheckin && $absensi->wktu_sel_abs !== null;
            // Izin hanya relevan selama driver belum absen masuk hari ini —
            // begitu sudah checkin, statusnya mengikuti absensi seperti biasa.
            $izinHariIniTanpaAbsen = !$sudahCheckin && $izin !== null;

            return (object) [
                'driver'          => $driver,
                'absensi_hari_ini'=> $absensi,
                'sudah_checkin'   => $sudahCheckin,
                'sudah_checkout'  => $sudahCheckout,
                'jam_masuk'       => $sudahCheckin ? $absensi->wktu_mul_abs : null,
                'jam_pulang'      => $sudahCheckout ? $absensi->wktu_sel_abs : null,
                'izin_hari_ini'   => $izinHariIniTanpaAbsen,
                'izin_alasan'     => $izinHariIniTanpaAbsen ? $izin->alasan : null,
                'laporan_kurang'  => $pending->count(),
                'laporan_terlambat' => $pending->where('status_laporan', 'terlambat')->count(),
            ];
        });

        // Filter status ditampilkan setelah dihitung (bukan di query SQL)
        // karena statusnya hasil kombinasi beberapa tabel/accessor.
        if ($statusFilter === 'belum_checkin') {
            // "Belum Check In" sengaja TIDAK memasukkan driver yang sudah
            // mengajukan izin hari ini — mereka punya status tersendiri
            // ("Izin"), bukan dianggap belum masuk tanpa keterangan.
            $daftarDriver = $daftarDriver->filter(fn($d) => !$d->sudah_checkin && !$d->izin_hari_ini);
        } elseif ($statusFilter === 'izin') {
            $daftarDriver = $daftarDriver->where('izin_hari_ini', true);
        } elseif ($statusFilter === 'belum_checkout') {
            $daftarDriver = $daftarDriver->filter(fn($d) => $d->sudah_checkin && !$d->sudah_checkout);
        } elseif ($statusFilter === 'laporan_kurang') {
            $daftarDriver = $daftarDriver->filter(fn($d) => $d->laporan_kurang > 0);
        }

        // Ringkasan untuk kartu info di atas tabel (dihitung dari SEMUA driver
        // yang sesuai pencarian/filter wilker, sebelum filter status, supaya
        // kartu ringkasan tetap menggambarkan kondisi keseluruhan).
        $semuaUntukRingkasan = $drivers->map(function ($driver) use ($absensiHariIni, $perluLaporan, $izinHariIni) {
            $absensi = $absensiHariIni->get($driver->id_kode);
            $pending = $perluLaporan->get($driver->id_kode, collect());
            $sudahCheckin = $absensi !== null;

            return [
                'sudah_checkin'  => $sudahCheckin,
                'sudah_checkout' => $sudahCheckin && $absensi->wktu_sel_abs !== null,
                'izin_hari_ini'  => !$sudahCheckin && $izinHariIni->get($driver->id_kode) !== null,
                'laporan_kurang' => $pending->count(),
                'terlambat'      => $pending->where('status_laporan', 'terlambat')->count(),
            ];
        });

        $ringkasan = [
            'total_driver'    => $drivers->count(),
            'sudah_checkin'   => $semuaUntukRingkasan->where('sudah_checkin', true)->count(),
            // "Belum Check In" tidak lagi menghitung driver yang sudah izin
            // hari ini — ditampilkan terpisah lewat KPI "Izin" di bawah,
            // supaya tidak terlihat seolah belum masuk tanpa keterangan.
            'belum_checkin'   => $semuaUntukRingkasan->filter(fn($d) => !$d['sudah_checkin'] && !$d['izin_hari_ini'])->count(),
            'izin_hari_ini'   => $semuaUntukRingkasan->where('izin_hari_ini', true)->count(),
            'sudah_checkout'  => $semuaUntukRingkasan->where('sudah_checkout', true)->count(),
            'belum_checkout'  => $semuaUntukRingkasan->filter(fn($d) => $d['sudah_checkin'] && !$d['sudah_checkout'])->count(),
            'total_laporan_kurang' => $semuaUntukRingkasan->sum('laporan_kurang'),
            'total_laporan_terlambat' => $semuaUntukRingkasan->sum('terlambat'),
        ];

        $daftarWilker = User::where('role', 'driver')
            ->whereNotNull('wilker_kry')
            ->distinct()
            ->orderBy('wilker_kry')
            ->pluck('wilker_kry');

        return view('monitoring-driver.index', [
            'daftarDriver'  => $daftarDriver->values(),
            'ringkasan'     => $ringkasan,
            'daftarWilker'  => $daftarWilker,
            'filterCari'    => $request->input('cari'),
            'filterWilker'  => $request->input('wilker'),
            'filterStatus'  => $statusFilter,
        ]);
    }

    /**
     * Rincian 1 driver: profil singkat, ringkasan laporan yang masih
     * kurang/terlambat (keseluruhan, tanpa batas periode), serta riwayat
     * absensi (check-in/check-out) beserta kegiatan pekerjaan hariannya
     * dalam periode yang dipilih. Versi ringkas — tidak ada aksi
     * tambah/ubah/hapus di sini, murni untuk dibaca.
     */
    public function show(Request $request, User $driver)
    {
        abort_unless($driver->role === 'driver', 404);

        $dariTanggal = $request->filled('dari_tanggal')
            ? \Carbon\Carbon::parse($request->dari_tanggal)->startOfDay()
            : now()->startOfMonth();

        $sampaiTanggal = $request->filled('sampai_tanggal')
            ? \Carbon\Carbon::parse($request->sampai_tanggal)->endOfDay()
            : now()->endOfMonth();

        $riwayat = AbsensiDriver::where('id_kode_a01', $driver->id_kode)
            ->whereBetween('wktu_mul_abs', [$dariTanggal, $sampaiTanggal])
            ->with(['laporanHarian.kegiatan.kendaraan', 'laporanHarian.kegiatan.layanan'])
            ->orderByDesc('wktu_mul_abs')
            ->paginate(10)
            ->withQueryString();

        // Ringkasan laporan kurang/terlambat dihitung dari SEMUA sesi absensi
        // milik driver ini (tidak dibatasi periode filter di atas), supaya
        // management tetap tahu ada "utang" laporan lama yang belum
        // dilengkapi walau sedang melihat periode bulan berjalan.
        $perluLaporan = AbsensiDriver::semuaPerluLaporan($driver->id_kode);

        $ringkasan = [
            'hadir_periode'      => AbsensiDriver::where('id_kode_a01', $driver->id_kode)
                ->whereBetween('wktu_mul_abs', [$dariTanggal, $sampaiTanggal])
                ->count(),
            'laporan_kurang'     => $perluLaporan->count(),
            'laporan_terlambat'  => $perluLaporan->where('status_laporan', 'terlambat')->count(),
        ];

        return view('monitoring-driver.show', [
            'driver'        => $driver,
            'riwayat'       => $riwayat,
            'ringkasan'     => $ringkasan,
            'dariTanggal'   => $dariTanggal,
            'sampaiTanggal' => $sampaiTanggal,
        ]);
    }
}
