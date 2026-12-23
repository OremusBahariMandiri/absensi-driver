<?php

namespace App\Http\Controllers;

use App\Models\AbsensiDriver;
use App\Models\IzinDriver;
use App\Models\JamLembur;
use App\Models\Kendaraan;
use App\Models\Layanan;
use App\Models\PekerjaanDriver;
use App\Models\User;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PresensiBulananExport;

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

            if ($user->isDriver() || $user->isSuperAdmin() || $user->isAdmin()) {
                return $next($request);
            }

            // Role lain (custom role monitoring, dsb): wajib py hak akses
            // menu "Absensi Driver" (sekarang menu gabungan Absensi +
            // Pekerjaan Driver, karena halamannya sudah jadi 1 portal) SESUAI
            // OPERASINYA — bukan cuma ada/tidaknya akses ke menu saja —
            // supaya centang ubah/hapus di matriks Permission benar-benar
            // berpengaruh, bukan cuma formalitas.
            $operationByMethod = [
                'index'   => null,
                'create'  => 'tambah',
                'store'   => 'tambah',
                'show'    => 'detail',
                'edit'    => 'ubah',
                'update'  => 'ubah',
                'destroy' => 'hapus',
                'clockOut' => 'ubah',
            ];
            $operation = array_key_exists($method, $operationByMethod) ? $operationByMethod[$method] : null;

            if (!$user->hasAccess('absensi-driver', $operation)) {
                abort(403, 'Anda tidak memiliki akses ke halaman tersebut.');
            }
            return $next($request);
        });
    }

    public function index()
    {
        // Get current user
        $user = Auth::user();

        // Sesi absensi yang masih aktif (belum absen pulang) — TIDAK dibatasi
        // tanggal, karena aturan sebenarnya adalah "cuma boleh 1 sesi terbuka
        // sekaligus" (lihat store()/create()), bukan per-hari. Kalau dibatasi
        // ke hari ini saja, sesi aktif dari hari sebelumnya yang belum
        // di-checkout tidak akan terdeteksi di sini padahal $targetAbsensi
        // (perluLaporan) tetap menemukannya, menyebabkan wktu_sel_abs null
        // tapi tidak dianggap "aktif" oleh halaman ini.
        $activeAbsensi = AbsensiDriver::where('id_kode_a01', $user->id_kode)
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

        // Semua absensi yang laporannya masih perlu dilengkapi (bukan cuma
        // 1 yang paling baru) — dipakai untuk daftar "Laporan Belum Lengkap"
        // di atas section "Kelola Laporan", supaya driver bisa lihat & buka
        // semuanya, bukan cuma sesi terakhir.
        $semuaPerluLaporan = $user->role === 'driver'
            ? AbsensiDriver::semuaPerluLaporan($user->id_kode)->load('laporanHarian')
            : collect();

        // Data referensi untuk form tambah laporan / tambah kegiatan inline
        $kendaraans = Kendaraan::orderBy('nopol_kend')->get();
        $layanans   = Layanan::orderBy('nama_layanan')->get();

        // Izin tidak masuk utk HARI INI (kalau ada) — dipakai supaya kartu
        // status di halaman ini menampilkan "Izin" alih-alih "Belum Absen"
        // ketika driver sudah mengajukan izin tidak masuk hari ini.
        $izinHariIni = $user->role === 'driver'
            ? IzinDriver::where('id_kode_a01', $user->id_kode)
                ->whereDate('tgl_izin', now()->toDateString())
                ->latest('created_at')
                ->first()
            : null;

        // Create query builder
        $query = AbsensiDriver::query();

        // If user is a driver, show only their data
        if ($user->role === 'driver') {
            $query->where('id_kode_a01', $user->id_kode);
        }

        // Urutkan berdasarkan TANGGAL ABSEN SEBENARNYA (wktu_mul_abs), bukan
        // created_at — supaya input manual untuk tanggal lama (rekap absensi
        // lama) tetap muncul di posisi kronologis yang benar (tanggal paling
        // baru di atas), bukan nyelip di atas cuma karena baru dibuat di DB.
        $absensiList = $query->with('laporanHarian')->orderBy('wktu_mul_abs', 'desc')->get();

        // Dipakai untuk label tombol aksi cepat di atas: kalau hari ini
        // driver sudah absen berangkat & absen pulang (sesinya sudah
        // ditutup) dan belum ganti hari, tombol berubah jadi
        // "Absensi Tambahan". Begitu ganti hari, balik lagi ke "Absensi Masuk".
        $sudahCheckoutHariIni = $user->role === 'driver'
            ? AbsensiDriver::where('id_kode_a01', $user->id_kode)
                ->whereDate('wktu_mul_abs', now()->toDateString())
                ->whereNotNull('wktu_sel_abs')
                ->exists()
            : false;

        return view('absensi-driver.index', compact(
            'activeAbsensi', 'absensiList', 'targetAbsensi', 'semuaPerluLaporan', 'kendaraans', 'layanans', 'izinHariIni', 'sudahCheckoutHariIni'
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

        // Role non-driver yang punya akses "tambah" ke menu "absensi-driver"
        // (admin/superadmin, atau role custom dengan permission RBAC) dapat
        // halaman khusus: form input manual (pilih driver + jam masuk/pulang
        // bebas, bisa >1 baris sekaligus) untuk merekap absensi lama yang
        // tidak sempat tercatat lewat alur selfie/GPS normal. Driver sendiri
        // TETAP memakai alur absen berangkat/pulang biasa di bawah.
        if (!$user->isDriver()) {
            $drivers = User::where('role', 'driver')->orderBy('nama_kry')->get();
            $newId = $this->generateId('B01', 'b01_dm_absensi_driver');

            return view('absensi-driver.create-manual', compact('drivers', 'newId'));
        }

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

    /**
     * Ukuran maksimum data-URL (string base64, bukan ukuran file biner) yang
     * diterima untuk 1 foto selfie. ~4 juta karakter base64 ~ setara file
     * biner ±3 MB — jauh lebih dari cukup untuk foto kamera HP hasil
     * toDataURL('image/jpeg', 0.85), tapi tetap membatasi payload supaya
     * endpoint ini tidak bisa dibanjiri data raksasa lewat request manual
     * (bypass form) yang bukan dikirim lewat alur kamera normal.
     */
    private const MAKS_PANJANG_SELFIE_DATA_URL = 4_000_000;

    /**
     * Dimensi minimum (px) foto selfie. Foto asli dari kamera (lihat JS di
     * create.blade.php, diminta ideal 720x960) jauh di atas ini — batas kecil
     * ini cukup untuk menolak gambar "boneka" 1x1 / beberapa piksel yang
     * kadang dipakai untuk mengakali validasi "ada file" tanpa kamera asli.
     */
    private const MIN_DIMENSI_SELFIE_PX = 200;

    /**
     * Simpan foto selfie (dikirim sebagai base64 data-URL dari capture kamera
     * di browser) ke disk "public", setelah ditempeli watermark verifikasi
     * aplikasi + timestamp akurat (waktu SERVER, bukan waktu perangkat, supaya
     * tidak bisa dipalsukan dengan mengubah jam HP).
     *
     * Beberapa lapis anti-bypass (catatan: tidak satu pun yang bisa menjamin
     * 100% foto ini benar2 "live" dari kamera — mencegah replay request HTTP
     * palsu secara sempurna hanya mungkin dengan verifikasi di sisi device
     * seperti native app/SDK liveness-detection, di luar cakupan aplikasi web
     * ini. Yang bisa kita lakukan realistis: batasi ukuran payload, tolak
     * gambar yang jelas bukan hasil kamera (terlalu kecil), dan tolak kalau
     * BINER foto ini persis sama dengan foto yang sudah pernah dipakai driver
     * yang sama sebelumnya — menutup celah paling umum, yaitu simpan 1 foto
     * lalu kirim ulang berkali-kali lewat request manual tanpa benar2 buka
     * kamera tiap kali absen):
     * 1. Batas panjang payload (MAKS_PANJANG_SELFIE_DATA_URL).
     * 2. Format & isi data-URL harus benar2 gambar valid.
     * 3. Dimensi minimum (MIN_DIMENSI_SELFIE_PX).
     * 4. Hash (sha1) biner foto tidak boleh sama dengan foto manapun yang
     *    sudah pernah dipakai oleh driver yang sama (foto_mul_abs_hash /
     *    foto_sel_abs_hash).
     *
     * @param  string  $dataUrl       Contoh: "data:image/jpeg;base64,/9j/4AAQ..."
     * @param  \Carbon\Carbon  $waktuAkurat  Waktu server yang dicatat di watermark.
     * @param  string  $idKodeDriver  Dipakai untuk cek duplikasi foto milik driver ini.
     * @param  string|null  $lat  Latitude lokasi (kalau ada), ditampilkan di baris ke-3 watermark.
     * @param  string|null  $lng  Longitude lokasi (kalau ada), ditampilkan di baris ke-3 watermark.
     * @return array{path: string, hash: string}
     */
    private function simpanSelfieDenganWatermark(string $dataUrl, Carbon $waktuAkurat, string $idKodeDriver, ?string $lat = null, ?string $lng = null): array
    {
        if (strlen($dataUrl) > self::MAKS_PANJANG_SELFIE_DATA_URL) {
            throw new \RuntimeException('Ukuran foto selfie terlalu besar. Coba ambil ulang (pastikan memakai kamera, bukan file lain).');
        }

        if (!preg_match('/^data:image\/(png|jpe?g|webp);base64,(.+)$/i', $dataUrl, $m)) {
            throw new \RuntimeException('Format data foto selfie tidak valid.');
        }

        $binary = base64_decode($m[2], true);
        if ($binary === false || $binary === '') {
            throw new \RuntimeException('Data foto selfie tidak bisa dibaca.');
        }

        $image = @imagecreatefromstring($binary);
        if (!$image) {
            throw new \RuntimeException('File foto selfie rusak atau bukan gambar.');
        }

        $width  = imagesx($image);
        $height = imagesy($image);

        if ($width < self::MIN_DIMENSI_SELFIE_PX || $height < self::MIN_DIMENSI_SELFIE_PX) {
            imagedestroy($image);
            throw new \RuntimeException('Foto selfie tidak valid (resolusi terlalu kecil). Pastikan mengambil foto langsung dari kamera.');
        }

        // Hash dari BINER ASLI (sebelum watermark) — dipakai mendeteksi kalau
        // foto yang persis sama pernah dipakai sebelumnya oleh driver ini
        // (indikasi file lama dikirim ulang, bukan foto baru tiap absen).
        $hash = sha1($binary);
        $sudahPernahDipakai = AbsensiDriver::where('id_kode_a01', $idKodeDriver)
            ->where(function ($q) use ($hash) {
                $q->where('foto_mul_abs_hash', $hash)
                  ->orWhere('foto_sel_abs_hash', $hash);
            })
            ->exists();

        if ($sudahPernahDipakai) {
            imagedestroy($image);
            throw new \RuntimeException('Foto selfie ini terdeteksi sama dengan foto yang sudah pernah dipakai sebelumnya. Ambil foto selfie baru secara langsung dari kamera.');
        }

        // ===== Watermark bergaya brand OREVA — versi lebih SOLID & KONTRAS
        // (bukan efek "kaca buram"): pita biru gelap nyaris penuh warna,
        // logo asli OREVA, teks besar dengan outline hitam supaya tetap
        // terbaca jelas di atas foto latar apa pun (terang/gelap/ramai). =====
        $ukuranAcuan = min($width, $height); // dipakai utk skala font/logo, konsisten baik di foto potret maupun lanskap (mis. webcam)
        $adaKoordinat = $lat !== null && $lat !== "" && $lng !== null && $lng !== "";
        $tinggiPita  = max($adaKoordinat ? 138 : 110, (int) round($height * ($adaKoordinat ? 0.27 : 0.22)));
        $yPita       = $height - $tinggiPita;
        $radius      = max(14, (int) round($ukuranAcuan * 0.045));

        // Warna brand: biru gelap OREVA (senada --primary-blue-dark #1d4ed8
        // / --text-dark #1f2937 di layout web). Alpha dibuat SANGAT kecil
        // (nyaris 0 = nyaris opaque penuh) supaya pita benar2 solid & tegas,
        // bukan transparan/buram.
        $birTua  = imagecolorallocatealpha($image, 15, 23, 42, 8);
        $putih   = imagecolorallocate($image, 255, 255, 255);
        $hitam   = imagecolorallocate($image, 0, 0, 0);
        $kuning  = imagecolorallocate($image, 250, 204, 21); // aksen kuning khas OREVA (sama dgn widget jam)
        $plateLogo = imagecolorallocate($image, 255, 255, 255); // plat solid putih (bukan transparan), biar logo tegas

        // Pita solid penuh dengan sudut atas membulat (senada kartu2
        // ber-border-radius di web) — TANPA gradasi/fade, biar tegas & jelas.
        imagefilledrectangle($image, 0, $yPita + $radius, $width, $height, $birTua);
        imagefilledrectangle($image, $radius, $yPita, $width - $radius, $yPita + $radius, $birTua);
        imagefilledarc($image, $radius, $yPita + $radius, $radius * 2, $radius * 2, 180, 270, $birTua, IMG_ARC_PIE);
        imagefilledarc($image, $width - $radius, $yPita + $radius, $radius * 2, $radius * 2, 270, 360, $birTua, IMG_ARC_PIE);

        // ===== Logo OREVA (plat bulat PUTIH SOLID di kiri pita, biar logo
        // selalu tegas kelihatan apa pun warna fotonya) =====
        $logoPath = public_path('images/oreva-logo.png');
        $logoSize = (int) round($tinggiPita * 0.6);
        $logoX = max(18, (int) round($width * 0.035));
        $logoY = $yPita + (int) round(($tinggiPita - $logoSize) / 2);

        if (is_file($logoPath)) {
            $logoSrc = @imagecreatefrompng($logoPath);
            if ($logoSrc) {
                $plateR = (int) round($logoSize * 0.6);
                $plateCx = $logoX + (int) round($logoSize / 2);
                $plateCy = $logoY + (int) round($logoSize / 2);
                imagefilledellipse($image, $plateCx, $plateCy, $plateR * 2, $plateR * 2, $plateLogo);

                imagealphablending($image, true);
                imagesavealpha($image, true);
                imagecopyresampled(
                    $image, $logoSrc,
                    $logoX, $logoY, 0, 0,
                    $logoSize, $logoSize, imagesx($logoSrc), imagesy($logoSrc)
                );
                imagedestroy($logoSrc);
            }
        }

        // ===== Teks: baris judul (kuning, bold, outline hitam) + baris jam
        // akurat (putih, outline hitam, monospace — senada widget jam server
        // di halaman absensi). Outline hitam dipakai supaya teks TETAP
        // terbaca jelas walau latar foto terang/putih/ramai. Format tanggal
        // sengaja dibuat ringkas (tanpa nama hari) supaya lebih muat. =====
        $teksJudul = 'OREVA - Terverifikasi';
        $teksWaktu = $waktuAkurat->format('d-m-Y') . '  ' . $waktuAkurat->format('H:i:s') . ' WIB';
        $teksLokasi = $adaKoordinat
            ? 'Lat ' . rtrim(rtrim(number_format((float) $lat, 6, '.', ''), '0'), '.') . ', Lng ' . rtrim(rtrim(number_format((float) $lng, 6, '.', ''), '0'), '.')
            : null;

        $xTeks = $logoX + $logoSize + max(14, (int) round($width * 0.035));
        $marginKanan = max(14, (int) round($width * 0.035));
        $lebarMaksTeks = $width - $xTeks - $marginKanan;

        $fontBold = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $fontMono = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono-Bold.ttf');

        // Gambar teks beberapa kali dengan offset tipis warna hitam (stroke/
        // outline) SEBELUM warna aslinya di atas — trik standar supaya teks
        // tetap terbaca jelas di atas latar apa pun, bukan cuma warna polos.
        $gambarTeksOutline = function ($ukuran, $x, $y, $warna, $font, $teks) use ($image, $hitam) {
            foreach ([[-1, -1], [1, -1], [-1, 1], [1, 1], [0, -1], [0, 1], [-1, 0], [1, 0]] as $offset) {
                imagettftext($image, $ukuran, 0, $x + $offset[0], $y + $offset[1], $hitam, $font, $teks);
            }
            imagettftext($image, $ukuran, 0, $x, $y, $warna, $font, $teks);
        };

        // Kecilkan ukuran font sampai LEBAR TEKS benar2 muat di sisa ruang
        // (lebarMaksTeks) — supaya tidak pernah lagi ada teks yang terpotong
        // di tepi foto, apa pun rasio lebar/tinggi fotonya (potret, lanskap,
        // webcam lebar, dll).
        $cariUkuranMuat = function ($teks, $font, $ukuranAwal, $ukuranMin) use ($lebarMaksTeks) {
            $ukuran = $ukuranAwal;
            while ($ukuran > $ukuranMin) {
                $bbox = @imagettfbbox($ukuran, 0, $font, $teks);
                if (!$bbox) {
                    break;
                }
                $lebarTeks = abs($bbox[2] - $bbox[0]);
                if ($lebarTeks <= $lebarMaksTeks) {
                    break;
                }
                $ukuran--;
            }
            return $ukuran;
        };

        if (function_exists('imagettftext') && is_file($fontBold) && is_file($fontMono)) {
            $ukuranJudulAwal = max(16, (int) round($ukuranAcuan / 16));
            $ukuranWaktuAwal = max(13, (int) round($ukuranAcuan / 20));

            $ukuranJudul = $cariUkuranMuat($teksJudul, $fontBold, $ukuranJudulAwal, 9);
            $ukuranWaktu = $cariUkuranMuat($teksWaktu, $fontMono, $ukuranWaktuAwal, 8);

            if ($adaKoordinat) {
                // 3 baris: Judul / Jam / Koordinat — proporsi disusun ulang
                // supaya ketiganya muat rapi di dalam pita yang sudah
                // dilebarkan ($tinggiPita di atas ikut disesuaikan).
                $ukuranLokasi = $cariUkuranMuat($teksLokasi, $fontMono, $ukuranWaktuAwal, 8);

                $yJudul  = $yPita + (int) round($tinggiPita * 0.32);
                $yWaktu  = $yPita + (int) round($tinggiPita * 0.58);
                $yLokasi = $yPita + (int) round($tinggiPita * 0.84);

                $gambarTeksOutline($ukuranJudul, $xTeks, $yJudul, $kuning, $fontBold, $teksJudul);
                $gambarTeksOutline($ukuranWaktu, $xTeks, $yWaktu, $putih, $fontMono, $teksWaktu);
                $gambarTeksOutline($ukuranLokasi, $xTeks, $yLokasi, $putih, $fontMono, $teksLokasi);
            } else {
                $yJudul = $yPita + (int) round($tinggiPita * 0.42);
                $yWaktu = $yPita + (int) round($tinggiPita * 0.76);

                $gambarTeksOutline($ukuranJudul, $xTeks, $yJudul, $kuning, $fontBold, $teksJudul);
                $gambarTeksOutline($ukuranWaktu, $xTeks, $yWaktu, $putih, $fontMono, $teksWaktu);
            }
        } else {
            // Fallback tanpa freetype: pakai font bitmap bawaan GD (lebih
            // kecil, tapi tetap menempelkan watermark wajib walau server
            // tidak mendukung imagettftext).
            imagestring($image, 5, $xTeks, $yPita + (int) round($tinggiPita * 0.22), $teksJudul, $kuning);
            imagestring($image, 4, $xTeks, $yPita + (int) round($tinggiPita * 0.46), $teksWaktu, $putih);
            if ($adaKoordinat) {
                imagestring($image, 4, $xTeks, $yPita + (int) round($tinggiPita * 0.68), $teksLokasi, $putih);
            }
        }

        // ===== Simpan sebagai JPEG ke disk "public" =====
        $folder = 'selfie-absensi/' . $waktuAkurat->format('Y/m');
        Storage::disk('public')->makeDirectory($folder);

        $namaFile = 'selfie-' . $waktuAkurat->format('Ymd-His') . '-' . uniqid() . '.jpg';
        $pathRelatif = $folder . '/' . $namaFile;
        $pathAbsolut = Storage::disk('public')->path($pathRelatif);

        imagejpeg($image, $pathAbsolut, 88);
        imagedestroy($image);

        return ['path' => $pathRelatif, 'hash' => $hash];
    }

    public function store(Request $request)
    {
        // Get current user
        $user = Auth::user();

        // Role non-driver dengan akses "tambah" ke menu "absensi-driver":
        // simpan lewat alur input manual (bisa >1 baris sekaligus), BUKAN
        // alur selfie/GPS driver di bawah ini.
        if (!$user->isDriver()) {
            return $this->storeManual($request, $user);
        }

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
        // tolak permintaan absen berangkat lagi di hari yang sama — KECUALI
        // ini memang "Absensi Tambahan" (ada orderan pekerjaan tambahan
        // setelah checkout), yang sengaja boleh melewati aturan 1x/hari.
        $isTambahan = $request->boolean('is_tambahan');

        $sudahCheckoutHariIni = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereDate('wktu_mul_abs', now()->toDateString())
            ->whereNotNull('wktu_sel_abs')
            ->exists();

        if ($sudahCheckoutHariIni && !$isTambahan) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda sudah menyelesaikan absensi hari ini. Absen berangkat hanya bisa dilakukan sekali per hari. Gunakan "Absensi Tambahan" jika ada orderan pekerjaan tambahan.');
        }

        // "Absensi Tambahan" hanya valid kalau memang sudah ada absensi yang
        // checkout hari ini — kalau belum pernah checkout sama sekali, tidak
        // masuk akal minta tambahan, jadi tetap diproses sebagai absensi biasa.
        $isTambahan = $isTambahan && $sudahCheckoutHariIni;

        // Tolak absensi kalau jam perangkat driver menyimpang dari waktu server
        // (indikasi jam HP dimundurkan/dimajukan secara sengaja).
        if ($errorWaktu = $this->validasiWaktuPerangkat($request)) {
            return back()->with('error', $errorWaktu);
        }

        // Selfie WAJIB saat absen berangkat (check-in) — foto diambil langsung
        // dari kamera depan di halaman absensi (lihat create.blade.php), bukan
        // upload file dari galeri, supaya memastikan driver benar hadir saat
        // itu juga. Dikirim sebagai base64 data-URL lewat input hidden
        // "selfie_data" (hasil canvas capture dari <video> kamera).
        if (!$request->filled('selfie_data')) {
            return back()->with('error', 'Selfie wajib diambil sebelum absen berangkat. Izinkan akses kamera lalu ambil foto selfie Anda.');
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

        // Waktu yang dipakai pada watermark & dicatat sebagai waktu absen HARUS
        // waktu server (now()), bukan $deviceTime dari HP driver, supaya tidak
        // bisa dipalsukan dengan mengubah jam perangkat lalu di-screenshot
        // ulang. $deviceTime di atas sudah divalidasi toleransinya (maks 5
        // menit berbeda dari server) oleh validasiWaktuPerangkat(), tapi untuk
        // stempel foto kita pakai waktu server langsung supaya 100% akurat.
        $waktuAkuratFoto = now();

        try {
            $hasilSelfie = $this->simpanSelfieDenganWatermark($request->input('selfie_data'), $waktuAkuratFoto, $user->id_kode, $request->input('lat'), $request->input('lng'));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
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
            'foto_mul_abs' => $hasilSelfie['path'],
            'foto_mul_abs_hash' => $hasilSelfie['hash'],
            'is_tambahan' => $isTambahan,
            'is_hari_libur_nasional' => $request->boolean('is_hari_libur_nasional'),
            'created_by' => $user->id_kode,
        ]);

        return redirect()->route('absensi.index')
            ->with('success', $isTambahan
                ? 'Absensi tambahan berhasil dicatat.'
                : 'Absensi berangkat berhasil dicatat.');
    }

    /**
     * Simpan 1 atau beberapa baris absensi hasil input MANUAL oleh role
     * non-driver yang punya akses "tambah" ke menu "absensi-driver" (admin,
     * superadmin, atau role custom lain lewat RBAC). Dipakai untuk merekap
     * data absensi LAMA yang tidak sempat tercatat lewat alur selfie/GPS
     * normal (lihat store() di atas) — karena itu tidak ada validasi selfie,
     * GPS, atau drift jam perangkat di sini; driver, jam masuk & jam pulang
     * semuanya diisi bebas oleh admin.
     *
     * Payload: array "rows", masing2 berisi id_kode_a01, wktu_mul_abs,
     * wktu_sel_abs (opsional) & is_hari_libur_nasional (opsional) — supaya
     * dari 1 kali submit form bisa langsung membuat banyak baris absensi
     * (mis. rekap mundur beberapa hari untuk 1 atau beberapa driver).
     */
    private function storeManual(Request $request, $user)
    {
        $rules = [
            'rows' => 'required|array|min:1',
            'rows.*.id_kode_a01' => 'required|string|exists:a01_dm_user,id_kode',
            'rows.*.wktu_mul_abs' => 'required|date',
            'rows.*.wktu_sel_abs' => 'nullable|date|after:rows.*.wktu_mul_abs',
            'rows.*.is_hari_libur_nasional' => 'nullable|boolean',
            'rows.*.is_jalan_dinas' => 'nullable|boolean',
        ];
        $messages = [
            'rows.required' => 'Minimal harus ada 1 baris absensi yang diisi.',
            'rows.*.id_kode_a01.required' => 'Driver wajib dipilih untuk setiap baris.',
            'rows.*.id_kode_a01.exists' => 'Driver yang dipilih tidak valid.',
            'rows.*.wktu_mul_abs.required' => 'Waktu absen masuk wajib diisi untuk setiap baris.',
            'rows.*.wktu_sel_abs.after' => 'Waktu absen pulang harus setelah waktu absen masuk.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        // Aturan "1 driver cuma boleh 1x checkin per tanggal": dicek manual di
        // sini (bukan lewat rule bawaan) supaya bisa membandingkan (a) antar
        // baris dalam 1 kali submit yang sama, dan (b) terhadap data yang
        // sudah ada di database — lalu nunjuk baris mana yang bentrok di
        // pesan errornya.
        $validator->after(function ($validator) use ($request) {
            $rows = $request->input('rows', []);
            $terpakaiDiBatch = []; // "idDriver|YYYY-MM-DD" => index baris pertama yang pakai

            foreach ($rows as $index => $row) {
                $idDriver = $row['id_kode_a01'] ?? null;
                $waktuMulai = $row['wktu_mul_abs'] ?? null;

                if (!$idDriver || !$waktuMulai) {
                    continue; // sudah ditangani rule required di atas
                }

                try {
                    $tanggal = Carbon::parse($waktuMulai)->toDateString();
                } catch (\Throwable $e) {
                    continue; // format tanggal invalid, sudah ditangani rule "date"
                }

                $kunci = $idDriver . '|' . $tanggal;

                if (isset($terpakaiDiBatch[$kunci])) {
                    $validator->errors()->add(
                        "rows.$index.wktu_mul_abs",
                        'Driver ini sudah ada absensi checkin pada tanggal yang sama di baris #' . ($terpakaiDiBatch[$kunci] + 1) . '.'
                    );
                    continue;
                }
                $terpakaiDiBatch[$kunci] = $index;

                $sudahAdaDiDb = AbsensiDriver::where('id_kode_a01', $idDriver)
                    ->whereDate('wktu_mul_abs', $tanggal)
                    ->exists();

                if ($sudahAdaDiDb) {
                    $validator->errors()->add(
                        "rows.$index.wktu_mul_abs",
                        'Driver ini sudah punya data absensi checkin pada tanggal tersebut. 1 driver hanya boleh 1x checkin per hari.'
                    );
                }
            }
        });

        $validated = $validator->validate();

        $idDriverValid = User::where('role', 'driver')->pluck('id_kode')->all();

        $dibuat = 0;

        DB::transaction(function () use ($validated, $user, $idDriverValid, &$dibuat) {
            foreach ($validated['rows'] as $row) {
                if (!in_array($row['id_kode_a01'], $idDriverValid, true)) {
                    // Jaga2 kalau ada id yang lolos validasi "exists" tapi
                    // ternyata bukan user dengan role driver (mis. admin lain).
                    continue;
                }

                AbsensiDriver::create([
                    'id_kode' => $this->generateId('B01', 'b01_dm_absensi_driver'),
                    'id_kode_a01' => $row['id_kode_a01'],
                    'wktu_mul_abs' => $row['wktu_mul_abs'],
                    'wktu_sel_abs' => $row['wktu_sel_abs'] ?: null,
                    'is_hari_libur_nasional' => !empty($row['is_hari_libur_nasional']),
                    'is_jalan_dinas' => !empty($row['is_jalan_dinas']),
                    'created_by' => $user->id_kode,
                ]);

                $dibuat++;
            }
        });

        if ($dibuat === 0) {
            return back()->withInput()->with('error', 'Tidak ada baris absensi yang berhasil disimpan. Pastikan driver yang dipilih valid.');
        }

        return redirect()->route('absensi.index')
            ->with('success', $dibuat > 1
                ? "Berhasil menyimpan {$dibuat} data absensi."
                : 'Data absensi berhasil disimpan.');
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

        // Selfie WAJIB juga saat absen pulang (check-out), sama seperti absen
        // berangkat — bukti driver benar hadir saat menutup sesi.
        if (!$request->filled('selfie_data')) {
            return back()->with('error', 'Selfie wajib diambil sebelum absen pulang. Izinkan akses kamera lalu ambil foto selfie Anda.');
        }

        // Use client device time if provided
        if ($request->has('device_timestamp')) {
            $deviceTime = Carbon::parse($request->device_timestamp);
        } else {
            $deviceTime = now();
        }

        // Waktu stempel watermark foto = waktu server (lihat alasan yang sama
        // seperti pada store()/absen berangkat).
        try {
            $hasilSelfiePulang = $this->simpanSelfieDenganWatermark($request->input('selfie_data'), now(), $user->id_kode, $request->input('lat'), $request->input('lng'));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        // Update the attendance record with clock out time
        // (koordinat lokasi juga diambil diam-diam seperti saat absen masuk)
        $absensi->update([
            'wktu_sel_abs' => $deviceTime,
            'lat_sel_abs' => $request->filled('lat') ? $request->input('lat') : null,
            'lng_sel_abs' => $request->filled('lng') ? $request->input('lng') : null,
            'foto_sel_abs' => $hasilSelfiePulang['path'],
            'foto_sel_abs_hash' => $hasilSelfiePulang['hash'],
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
    /**
     * Hitung Jam Efektif (di-cap sesuai jam kerja normal driver) & Jam Lembur
     * (selisih di atasnya) dari satu rentang waktu ($awal -> $akhir). Dipakai
     * terpisah untuk 2 basis waktu yang beda: berdasarkan ABSENSI (check-in/
     * check-out) dan berdasarkan KEGIATAN (mulai/selesai kerja) — supaya
     * baris "Absensi" di laporan presensi bulanan tidak lagi memakai angka
     * lembur milik baris "Kegiatan".
     *
     * - Hari kerja: jam efektif = min(durasi aktual, jam kerja normal).
     *   Kalau durasi aktual > jam kerja normal, selisihnya masuk Jam Lembur.
     *   Kalau TIDAK melebihi, Jam Lembur tetap kosong (tidak dipaksa diisi).
     * - Hari libur: tidak ada Jam Efektif sama sekali, seluruh durasi masuk
     *   Jam Lembur.
     */
    private function hitungEfektifLembur(
        ?Carbon $awal,
        ?Carbon $akhir,
        bool $isHariKerja,
        int $jamKerjaMenit,
        string $hariNama,
        $jamLemburPerJam,
        $jamLemburHariLibur,
        bool $isLiburNasional = false
    ): array {
        $hasil = [
            'efektif_menit'  => 0,
            'lembur_mulai'   => null,
            'lembur_selesai' => null,
            'lembur_menit'   => 0,
            'upah_lembur'    => 0,
            // id_kode master JamLembur yang dipakai (per_jam / hari_libur),
            // dipakai untuk rekap "Perhitungan Lembur" per master data.
            'upah_lembur_id' => null,
        ];

        if (!$awal || !$akhir) {
            return $hasil;
        }

        if ($isHariKerja) {
            $totalMenitKerja = $awal->diffInMinutes($akhir);

            // Jam efektif = jam kerja normal (di-cap, tidak melebihi total aktual)
            $hasil['efektif_menit'] = min($totalMenitKerja, $jamKerjaMenit);

            // Hanya masuk Jam Lembur kalau durasi aktual MELEBIHI jam kerja normal
            if ($totalMenitKerja > $jamKerjaMenit) {
                $lemburMenit = $totalMenitKerja - $jamKerjaMenit;
                $lemburMulai = $awal->copy()->addMinutes($jamKerjaMenit);

                $hasil['lembur_mulai']   = $lemburMulai->format('H:i');
                $hasil['lembur_selesai'] = $akhir->format('H:i');
                $hasil['lembur_menit']   = $lemburMenit;

                $upahRec = $jamLemburPerJam
                    ->filter(fn ($jl) =>
                        in_array($hariNama, $jl->hari_berlaku ?? []) &&
                        $jl->durasi_dari  <= $lemburMenit &&
                        $jl->durasi_sampai >= $lemburMenit
                    )
                    ->first();
                $hasil['upah_lembur']    = $upahRec?->nominal ?? 0;
                $hasil['upah_lembur_id'] = $upahRec?->id_kode;
            }
        } else {
            // Hari libur: tidak ada Jam Efektif, seluruh durasi jadi Jam Lembur
            $lemburMenit = $awal->diffInMinutes($akhir);

            $hasil['lembur_mulai']   = $awal->format('H:i');
            $hasil['lembur_selesai'] = $akhir->format('H:i');
            $hasil['lembur_menit']   = $lemburMenit;

            $upahLiburRec = $jamLemburHariLibur
                ->filter(fn ($jl) =>
                    in_array($hariNama, $jl->hari_berlaku ?? []) ||
                    ($isLiburNasional && in_array('libur', $jl->hari_berlaku ?? []))
                )
                ->first();

            $hasil['upah_lembur']    = $upahLiburRec?->nominal ?? 0;
            $hasil['upah_lembur_id'] = $upahLiburRec?->id_kode;
        }

        return $hasil;
    }

    /**
     * Alokasikan durasi sesi "tambahan" (absensi/kegiatan tambahan yang
     * terjadi setelah sesi normal checkout) ke Jam Efektif / Jam Lembur,
     * MENYAMBUNG dari sisa kuota jam efektif sesi normal — bukan dihitung
     * ulang dari nol seolah mulai shift baru. Artinya: kalau sesi normal
     * SUDAH masuk Jam Lembur (kuota jam efektifnya habis), maka seluruh
     * durasi tambahan otomatis ikut masuk Jam Lembur juga.
     *
     * Biaya/upah TIDAK dihitung di sini — lihat cariUpahLembur(), yang
     * dipanggil terpisah dengan total menit lembur (normal + tambahan)
     * supaya bracket master data Lembur yang dipakai sesuai total jam
     * lembur hari itu, bukan dicari 2x terpisah per sesi.
     */
    private function alokasikanTambahan(
        ?Carbon $mulaiTambahan,
        ?Carbon $selesaiTambahan,
        int $efektifNormalMenit,
        bool $isHariKerja,
        int $jamKerjaMenit
    ): array {
        $hasil = [
            'efektif_menit'  => 0,
            'lembur_mulai'   => null,
            'lembur_selesai' => null,
            'lembur_menit'   => 0,
        ];

        if (!$mulaiTambahan || !$selesaiTambahan) {
            return $hasil;
        }

        $menitTambahan = $mulaiTambahan->diffInMinutes($selesaiTambahan);

        if ($isHariKerja) {
            // Sisa kuota jam efektif normal (0 kalau normal sudah lembur/penuh
            // kuota) — tambahan hanya boleh mengisi sisa kuota ini dulu,
            // lebihnya otomatis jadi Jam Lembur.
            $sisaKuota       = max($jamKerjaMenit - $efektifNormalMenit, 0);
            $efektifTambahan = min($menitTambahan, $sisaKuota);
            $lemburTambahan  = $menitTambahan - $efektifTambahan;

            $hasil['efektif_menit'] = $efektifTambahan;

            if ($lemburTambahan > 0) {
                $hasil['lembur_mulai']   = $mulaiTambahan->copy()->addMinutes($efektifTambahan)->format('H:i');
                $hasil['lembur_selesai'] = $selesaiTambahan->format('H:i');
                $hasil['lembur_menit']   = $lemburTambahan;
            }
        } else {
            // Hari libur: sama seperti sesi normal, seluruh durasi tambahan
            // otomatis jadi Jam Lembur (tidak ada Jam Efektif di hari libur).
            $hasil['lembur_mulai']   = $mulaiTambahan->format('H:i');
            $hasil['lembur_selesai'] = $selesaiTambahan->format('H:i');
            $hasil['lembur_menit']   = $menitTambahan;
        }

        return $hasil;
    }

    /**
     * Cari 1 master data Lembur Per Jam / Lembur Hari Libur yang cocok untuk
     * TOTAL menit lembur hari itu (dipakai SATU KALI per hari, menggabungkan
     * lembur sesi normal + sesi tambahan kalau ada) supaya bracket
     * durasi_dari/durasi_sampai yang kepakai mencerminkan total jam lembur
     * hari itu, dan supaya tidak dobel pakai master data (sekali per hari).
     */
    private function cariUpahLembur(
        int $lemburMenit,
        bool $isHariKerja,
        string $hariNama,
        $jamLemburPerJam,
        $jamLemburHariLibur,
        bool $isLiburNasional
    ): array {
        if ($lemburMenit <= 0) {
            return ['nominal' => 0, 'id' => null];
        }

        if ($isHariKerja) {
            $rec = $jamLemburPerJam
                ->filter(fn ($jl) =>
                    in_array($hariNama, $jl->hari_berlaku ?? []) &&
                    $jl->durasi_dari  <= $lemburMenit &&
                    $jl->durasi_sampai >= $lemburMenit
                )
                ->first();
        } else {
            $rec = $jamLemburHariLibur
                ->filter(fn ($jl) =>
                    in_array($hariNama, $jl->hari_berlaku ?? []) ||
                    ($isLiburNasional && in_array('libur', $jl->hari_berlaku ?? []))
                )
                ->first();
        }

        return ['nominal' => $rec?->nominal ?? 0, 'id' => $rec?->id_kode];
    }

    /**
     * Dibuat public supaya bisa dipakai ulang dari ApprovalController saat
     * membuat snapshot data pengajuan approval.
     */
    /**
     * Ubah koleksi PekerjaanDriver (1 sesi absensi) jadi array rincian untuk
     * modal detail presensi: tiap trip/pekerjaan, kegiatan per kendaraan +
     * layanan, dan kondisi kendaraan (catatan + foto awal/akhir). Dipakai
     * terpisah untuk sesi normal & sesi tambahan supaya tidak tercampur.
     */
    private function pekerjaanKeDetailModal($pekerjaanDriverCollection): array
    {
        return $pekerjaanDriverCollection->map(function ($pekerjaan) {
            return [
                'waktu_mulai'   => $pekerjaan->wktu_mul_keg ? Carbon::parse($pekerjaan->wktu_mul_keg)->format('H:i') : null,
                'waktu_selesai' => $pekerjaan->wktu_sel_keg ? Carbon::parse($pekerjaan->wktu_sel_keg)->format('H:i') : null,
                'catatan_awal'  => $pekerjaan->catatan_awal_keg,
                'catatan_akhir' => $pekerjaan->catatan_akhir_keg,
                'kegiatan' => $pekerjaan->kegiatan->map(fn ($keg) => [
                    'kendaraan'      => $keg->kendaraan
                        ? trim($keg->kendaraan->nopol_kend . ' (' . $keg->kendaraan->merk_kend . ')')
                        : '-',
                    'layanan'        => $keg->layanan->nama_layanan ?? '-',
                    'keterangan'     => $keg->ket_kegiatan,
                    'is_jalan_dinas' => (bool) $keg->is_jalan_dinas,
                ])->values(),
                'kondisi_kendaraan' => $pekerjaan->kondisiKendaraan->map(fn ($kk) => [
                    'kendaraan'         => $kk->kendaraan
                        ? trim($kk->kendaraan->nopol_kend . ' (' . $kk->kendaraan->merk_kend . ')')
                        : '-',
                    'km_awal'           => $kk->km_awal,
                    'km_akhir'          => $kk->km_akhir,
                    'bbm_awal'          => $kk->bbm_awal,
                    'bbm_akhir'         => $kk->bbm_akhir,
                    'saldo_awal_etoll'  => $kk->saldo_awal_etoll,
                    'saldo_akhir_etoll' => $kk->saldo_akhir_etoll,
                    'saldo_kas_awal'    => $kk->saldo_kas_awal,
                    'saldo_kas_akhir'   => $kk->saldo_kas_akhir,
                    'kebersihan_awal'   => $kk->kebersihan_awal,
                    'kebersihan_akhir'  => $kk->kebersihan_akhir,
                    'catatan_awal'      => $kk->catatan_awal,
                    'catatan_akhir'     => $kk->catatan_akhir,
                    'foto_masuk'    => collect([$kk->foto_msk_1, $kk->foto_msk_2, $kk->foto_msk_3])
                        ->filter()
                        ->map(fn ($p) => Storage::disk('public')->url($p))
                        ->values(),
                    'foto_pulang'   => collect([$kk->foto_plg_1, $kk->foto_plg_2, $kk->foto_plg_3])
                        ->filter()
                        ->map(fn ($p) => Storage::disk('public')->url($p))
                        ->values(),
                ])->values(),
            ];
        })->values()->all();
    }

    public function buildLaporanBulananData(Request $request): array
    {
        $authUser = Auth::user();

        $bulan = (int) $request->get('bulan', now()->month);
        $tahun = (int) $request->get('tahun', now()->year);

        // Filter rentang tanggal (opsional) — kalau diisi (keduanya), dipakai
        // MENGGANTIKAN filter Bulan/Tahun di atas, supaya bisa lihat laporan
        // lintas bulan atau cuma sebagian hari dalam sebulan.
        $pakaiRentang = $request->filled('start_date') && $request->filled('end_date');

        if ($pakaiRentang) {
            $periodeAwal  = Carbon::parse($request->get('start_date'))->startOfDay();
            $periodeAkhir = Carbon::parse($request->get('end_date'))->startOfDay();

            // Validasi ringan: kalau terbalik, tukar supaya tetap bisa diproses.
            if ($periodeAwal->greaterThan($periodeAkhir)) {
                [$periodeAwal, $periodeAkhir] = [$periodeAkhir, $periodeAwal];
            }
        } else {
            $periodeAwal  = Carbon::create($tahun, $bulan, 1)->startOfDay();
            $periodeAkhir = $periodeAwal->copy()->endOfMonth()->startOfDay();
        }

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

        // Rekap pemakaian tiap master data Lembur Per Jam / Lembur Hari Libur
        // selama periode ini, dipakai untuk section "Perhitungan Lembur" di
        // laporan Upah Presensi Bulanan: [id_kode => jumlah dipakai].
        // Selalu diambil dari basis "Kegiatan" (resmi), supaya sinkron dengan
        // $totalUpahLembur / summary['upah_lembur'] dan tidak ada yang miss.
        $pakaiLemburPerJam    = [];
        $pakaiLemburHariLibur = [];
        $pakaiJalanDinas      = [];
        $rincianLemburPerJam    = collect();
        $rincianLemburHariLibur = collect();
        $rincianJalanDinas      = collect();

        if ($driver) {
            $hariKerjaDariIdx   = $hariOrder[$driver->hari_kerja_dari]   ?? 1;
            $hariKerjaSampaiIdx = $hariOrder[$driver->hari_kerja_sampai] ?? 6;
            $jamKerjaMenit      = $driver->jam_kerja ?? 0;

            // Load all absensi for this driver in the period. Satu hari bisa
            // punya lebih dari 1 sesi (absensi normal + absensi tambahan kalau
            // ada orderan pekerjaan tambahan setelah checkout), jadi di-group
            // per tanggal dulu lalu digabung (bukan keyBy biasa yang akan
            // menimpa/membuang sesi lain di hari yang sama).
            $absensiMap = AbsensiDriver::with([
                    'pekerjaanDriver',
                    'pekerjaanDriver.kegiatan.kendaraan',
                    'pekerjaanDriver.kegiatan.layanan',
                    'pekerjaanDriver.kondisiKendaraan.kendaraan',
                ])
                ->where('id_kode_a01', $driver->id_kode)
                ->whereBetween('wktu_mul_abs', [
                    $periodeAwal->copy()->startOfDay(),
                    $periodeAkhir->copy()->endOfDay(),
                ])
                ->get()
                ->groupBy(fn ($a) => Carbon::parse($a->wktu_mul_abs)->format('Y-m-d'))
                ->map(function ($sesiHariItu) {
                    // Gabungkan sekumpulan sesi (bisa 0/1/banyak) jadi satu
                    // representasi: wktu_mul_abs dipakai yang paling awal,
                    // wktu_sel_abs dipakai yang paling akhir (null kalau ada
                    // sesi yang masih aktif), dan seluruh pekerjaanDriver dari
                    // sesi-sesi itu digabung. Dipakai terpisah untuk sesi
                    // normal & sesi tambahan supaya waktu/kegiatan keduanya
                    // TIDAK tercampur satu sama lain.
                    $gabungSesi = function ($sesi) {
                        $sesi = $sesi->values();
                        if ($sesi->isEmpty()) {
                            return null;
                        }

                        $utama = $sesi->first();

                        if ($sesi->count() > 1) {
                            $adaSesiAktif = $sesi->contains(fn ($a) => $a->wktu_sel_abs === null);

                            $utama->wktu_sel_abs = $adaSesiAktif
                                ? null
                                : $sesi->pluck('wktu_sel_abs')->filter()->max();

                            $utama->setRelation(
                                'pekerjaanDriver',
                                $sesi->flatMap->pekerjaanDriver->values()
                            );
                        }

                        return $utama;
                    };

                    // Urutkan sesi dari yang paling awal mulai, lalu pisahkan
                    // sesi normal (is_tambahan = false) dari sesi tambahan
                    // (is_tambahan = true, muncul kalau driver absen lagi
                    // setelah checkout karena ada orderan pekerjaan tambahan).
                    $sesiHariItu = $sesiHariItu->sortBy('wktu_mul_abs')->values();
                    [$sesiTambahan, $sesiNormal] = $sesiHariItu->partition(fn ($a) => (bool) $a->is_tambahan);

                    // Anomali: kalau karena suatu hal SEMUA sesi hari itu
                    // malah ditandai tambahan (seharusnya tidak mungkin lewat
                    // alur normal), perlakukan sesi paling awal sebagai sesi
                    // normal supaya hari itu tetap punya baris "Absensi".
                    if ($sesiNormal->isEmpty() && $sesiTambahan->isNotEmpty()) {
                        $sesiTambahan = $sesiTambahan->values();
                        $sesiNormal   = collect([$sesiTambahan->first()]);
                        $sesiTambahan = $sesiTambahan->slice(1)->values();
                    }

                    return [
                        'semua'    => $gabungSesi($sesiHariItu),
                        'normal'   => $gabungSesi($sesiNormal),
                        'tambahan' => $gabungSesi($sesiTambahan),
                    ];
                });

            // Load all JamLembur records grouped by type
            $jamLemburPerJam     = JamLembur::where('jenis_lembur', 'per_jam')->get();
            $jamLemburHariLibur  = JamLembur::where('jenis_lembur', 'hari_libur')->get();
            $jamLemburJalanDinas = JamLembur::where('jenis_lembur', 'jalan_dinas')->get();

            // Izin tidak masuk driver ini selama periode ini — dipakai supaya
            // hari yang tidak ada absensinya tapi ada pengajuan izin, tampil
            // sebagai "Izin" (bukan dianggap kosong/alpa) di laporan Presensi
            // Bulanan & Upah Presensi Bulanan.
            $izinMap = IzinDriver::where('id_kode_a01', $driver->id_kode)
                ->whereBetween('tgl_izin', [
                    $periodeAwal->copy()->toDateString(),
                    $periodeAkhir->copy()->toDateString(),
                ])
                ->get()
                ->keyBy(fn ($izin) => Carbon::parse($izin->tgl_izin)->format('Y-m-d'));

            $current = $periodeAwal->copy();
            $endDate = $periodeAkhir->copy();

            while ($current <= $endDate) {
                $dateStr   = $current->format('Y-m-d');
                $hariNama  = $hariMap[$current->dayOfWeek];
                $hariIdx   = $hariOrder[$hariNama];
                $isHariKerja = ($hariIdx >= $hariKerjaDariIdx && $hariIdx <= $hariKerjaSampaiIdx);
                $grupAbsensi     = $absensiMap->get($dateStr);
                $absensi         = $grupAbsensi['semua'] ?? null;
                $absensiNormal   = $grupAbsensi['normal'] ?? null;
                $absensiTambahan = $grupAbsensi['tambahan'] ?? null;

                // Hari Libur Nasional yang dicentang driver saat absen (mis.
                // tanggal merah yang jatuh di hari kerja biasa) tetap dihitung
                // sebagai hari libur penuh untuk lembur/jalan dinas, walaupun
                // hari itu masuk rentang hari kerja mingguan.
                $isLiburNasional = (bool) ($absensi->is_hari_libur_nasional ?? false);
                if ($isLiburNasional) {
                    $isHariKerja = false;
                }

                $row = [
                    'tanggal'          => $current->format('d/m/Y'),
                    'hari'             => $hariLabel[$hariNama],
                    'hari_nama'        => $hariNama,
                    'is_hari_kerja'    => $isHariKerja,
                    'has_absensi'      => false,
                    'is_izin'          => false,
                    'is_hari_libur_nasional' => false,
                    'izin_alasan'      => null,
                    // Waktu absensi (check-in/check-out) & kegiatan (mulai/selesai
                    // kerja) apa adanya — beda dari jam_efektif yang sudah
                    // melalui aturan cap/lembur di bawah.
                    'absensi_masuk'    => null,
                    'absensi_pulang'   => null,
                    'kegiatan_mulai'   => null,
                    'kegiatan_selesai' => null,
                    'absensi_foto_masuk'    => null,
                    'absensi_foto_pulang'   => null,
                    'absensi_lokasi_masuk'  => null,
                    'absensi_lokasi_pulang' => null,
                    'abs_tambahan_foto_masuk'    => null,
                    'abs_tambahan_foto_pulang'   => null,
                    'abs_tambahan_lokasi_masuk'  => null,
                    'abs_tambahan_lokasi_pulang' => null,
                    'laporan_pekerjaan' => [],
                    'tambahan_laporan_pekerjaan' => [],
                    'efektif_masuk'  => null,
                    'efektif_pulang' => null,
                    'efektif_menit'  => 0,
                    'lembur_mulai'   => null,
                    'lembur_selesai' => null,
                    'lembur_menit'   => 0,
                    'upah_lembur'    => 0,
                    'upah_dinas'     => 0,
                    'keterangan'     => '',
                    // Checklist basis perhitungan resmi (Absensi vs Kegiatan)
                    // untuk hari ini — lihat blok $absensi di bawah.
                    // 'basis_perhitungan'      dipakai utk KALKULASI (fallback 'kegiatan' jika belum dipilih).
                    // 'basis_perhitungan_asli' dipakai utk TAMPILAN radio (null jika admin belum memilih apapun).
                    'basis_perhitungan'      => 'kegiatan',
                    'basis_perhitungan_asli' => null,
                    'absensi_id'          => null,
                    'efektif_resmi_menit' => 0,
                    'lembur_resmi_menit'  => 0,
                    'upah_resmi'          => 0,
                    // Basis "Absensi" (lihat hitungEfektifLembur) — khusus baris
                    // "Absensi" di laporan presensi bulanan.
                    'absensi_efektif_menit'  => 0,
                    'absensi_lembur_mulai'   => null,
                    'absensi_lembur_selesai' => null,
                    'absensi_lembur_menit'   => 0,
                    'absensi_upah_lembur'    => 0,

                    // --- Absensi Tambahan & Kegiatan Tambahan (lihat catatan di
                    //     $absensiTambahan di bawah) — hanya terisi kalau driver
                    //     punya sesi absensi tambahan di hari ini (ada orderan
                    //     pekerjaan tambahan setelah checkout absensi utama).
                    //     Waktu & jam di sini TIDAK pernah tercampur ke
                    //     field "Absensi"/"Kegiatan" non-tambahan di atas. ---
                    'has_absensi_tambahan'       => false,
                    'abs_tambahan_masuk'         => null,
                    'abs_tambahan_pulang'        => null,
                    'abs_tambahan_efektif_menit' => 0,
                    'abs_tambahan_lembur_mulai'   => null,
                    'abs_tambahan_lembur_selesai' => null,
                    'abs_tambahan_lembur_menit'   => 0,
                    'abs_tambahan_upah_lembur'    => 0,

                    'keg_tambahan_mulai'         => null,
                    'keg_tambahan_selesai'       => null,
                    'keg_tambahan_efektif_menit' => 0,
                    'keg_tambahan_lembur_mulai'   => null,
                    'keg_tambahan_lembur_selesai' => null,
                    'keg_tambahan_lembur_menit'   => 0,
                    'keg_tambahan_upah_lembur'    => 0,
                    'keterangan_tambahan'         => '',
                ];

                if ($absensi) {
                    $row['has_absensi'] = true;
                    $row['is_hari_libur_nasional'] = $isLiburNasional;

                    // Basis "Absensi" & "Kegiatan" (non-tambahan) HANYA dari sesi
                    // normal ($absensiNormal) — sengaja tidak memakai $absensi
                    // (gabungan semua sesi) supaya waktu/jam sesi tambahan tidak
                    // ikut tercampur/bocor ke baris "Absensi"/"Kegiatan" biasa.
                    $mulAbs = Carbon::parse($absensiNormal->wktu_mul_abs);
                    $selAbs = $absensiNormal->wktu_sel_abs ? Carbon::parse($absensiNormal->wktu_sel_abs) : null;

                    // Collect keterangan & check jalan dinas across all kegiatan
                    // (gabungan sesi normal + tambahan — ini catatan level hari,
                    // bukan basis perhitungan waktu, jadi boleh digabung).
                    // Digabung PER KENDARAAN dulu (bukan per baris layanan) —
                    // 1 kegiatan bisa punya beberapa layanan sekaligus yang
                    // semuanya berbagi keterangan yang sama persis, jadi kalau
                    // langsung di-pluck tanpa grouping, catatan yang sama akan
                    // ke-looping berulang (mis. "antar barang, antar barang,
                    // antar barang" utk 3 layanan di 1 kendaraan yang sama).
                    // "Keterangan" (ringkas) & "Laporan Pekerjaan" (lengkap) di sini
                    // KHUSUS dari sesi NORMAL saja — supaya laporan sesi tambahan
                    // tidak tercampur/selang-seling, dan masing2 (normal vs
                    // tambahan) jadi 1 section utuh sendiri2 di modal detail.
                    $kegiatanNormal  = $absensiNormal->pekerjaanDriver->flatMap->kegiatan;
                    $ketPerKendaraan = $kegiatanNormal->groupBy('id_kode_a03')
                        ->map(fn ($kegGrup) => $kegGrup->pluck('ket_kegiatan')->filter()->unique()->implode(', '))
                        ->filter()
                        ->values();
                    $row['keterangan'] = $ketPerKendaraan->implode(' | ');

                    // Jalan dinas tetap dicek dari GABUNGAN semua sesi hari itu
                    // (tunjangan jalan dinas berlaku 1x per hari, lintas sesi).
                    $semuaKegiatan = $absensi->pekerjaanDriver->flatMap->kegiatan;
                    // Selain dari kegiatan pekerjaan, absensi yang diinput manual
                    // (rekap data lama lewat admin/role elevated) bisa langsung
                    // ditandai "Jalan Dinas" di level absensi itu sendiri, tanpa
                    // perlu data pekerjaan/kegiatan terpisah — cek gabungan sesi
                    // hari itu juga, sama seperti $hasDinas dari kegiatan.
                    $hasDinas = $semuaKegiatan->where('is_jalan_dinas', true)->isNotEmpty()
                        || $absensi->pekerjaanDriver->isEmpty() && (bool) ($absensi->is_jalan_dinas ?? false);

                    $row['laporan_pekerjaan'] = $this->pekerjaanKeDetailModal($absensiNormal->pekerjaanDriver);

                    // Ambil jam masuk/pulang aktual dari data pekerjaan driver sesi
                    // NORMAL saja (wktu_mul_keg = mulai kegiatan, wktu_sel_keg =
                    // selesai kegiatan) — pekerjaan dari sesi tambahan ditangani
                    // terpisah di bawah (blok $absensiTambahan).
                    $pekerjaanMulai = $absensiNormal->pekerjaanDriver
                        ->pluck('wktu_mul_keg')
                        ->filter()
                        ->map(fn ($t) => Carbon::parse($t))
                        ->sort()
                        ->first();
                    $pekerjaanSelesai = $absensiNormal->pekerjaanDriver
                        ->pluck('wktu_sel_keg')
                        ->filter()
                        ->map(fn ($t) => Carbon::parse($t))
                        ->sort()
                        ->last();

                    // Waktu apa adanya untuk kolom "Absensi" & "Kegiatan" di
                    // laporan (terlepas dari hari kerja/libur atau perhitungan
                    // jam efektif/lembur di bawah).
                    $row['absensi_masuk']    = $mulAbs->format('H:i');
                    $row['absensi_pulang']   = $selAbs ? $selAbs->format('H:i') : null;
                    $row['kegiatan_mulai']   = $pekerjaanMulai ? $pekerjaanMulai->format('H:i') : null;
                    $row['kegiatan_selesai'] = $pekerjaanSelesai ? $pekerjaanSelesai->format('H:i') : null;

                    // Foto selfie & koordinat absen masuk/pulang (sesi normal) —
                    // dipakai di modal detail "Keterangan" pada laporan.
                    $row['absensi_foto_masuk']    = $absensiNormal->foto_mul_abs ? Storage::disk('public')->url($absensiNormal->foto_mul_abs) : null;
                    $row['absensi_foto_pulang']   = $absensiNormal->foto_sel_abs ? Storage::disk('public')->url($absensiNormal->foto_sel_abs) : null;
                    $row['absensi_lokasi_masuk']  = ($absensiNormal->lat_mul_abs && $absensiNormal->lng_mul_abs)
                        ? ['lat' => $absensiNormal->lat_mul_abs, 'lng' => $absensiNormal->lng_mul_abs] : null;
                    $row['absensi_lokasi_pulang'] = ($absensiNormal->lat_sel_abs && $absensiNormal->lng_sel_abs)
                        ? ['lat' => $absensiNormal->lat_sel_abs, 'lng' => $absensiNormal->lng_sel_abs] : null;

                    // --- Basis "Kegiatan" (wktu_mul_keg/wktu_sel_keg, fallback absensi
                    //     kalau pekerjaan belum dicatat) — ini basis RESMI yang dipakai
                    //     untuk total/rekap upah lembur bulanan. ---
                    $kegiatanMulai   = $pekerjaanMulai ?? $mulAbs;
                    $kegiatanSelesai = $isHariKerja ? $pekerjaanSelesai : ($pekerjaanSelesai ?? $selAbs);

                    $row['efektif_masuk']  = $isHariKerja ? $kegiatanMulai->format('H:i') : null;
                    $row['efektif_pulang'] = ($isHariKerja && $kegiatanSelesai) ? $kegiatanSelesai->format('H:i') : null;

                    // Catatan: upah_lembur BELUM di-assign & BELUM di-tally di
                    // sini — itu dihitung ULANG & SEKALI SAJA di akhir blok
                    // $absensi (setelah tahu apakah hari ini ada sesi tambahan
                    // atau tidak), dari TOTAL menit lembur hari itu (normal +
                    // tambahan), supaya bracket master data Lembur yang kepakai
                    // sesuai total jam lembur hari itu dan tidak dobel pakai.
                    $hasilKegiatan = $this->hitungEfektifLembur(
                        $kegiatanMulai, $kegiatanSelesai, $isHariKerja, $jamKerjaMenit,
                        $hariNama, $jamLemburPerJam, $jamLemburHariLibur, $isLiburNasional
                    );
                    $row['efektif_menit']  = $hasilKegiatan['efektif_menit'];
                    $row['lembur_mulai']   = $hasilKegiatan['lembur_mulai'];
                    $row['lembur_selesai'] = $hasilKegiatan['lembur_selesai'];
                    $row['lembur_menit']   = $hasilKegiatan['lembur_menit'];

                    // --- Basis "Absensi" (wktu_mul_abs/wktu_sel_abs apa adanya, TANPA
                    //     fallback ke kegiatan) — dipakai khusus untuk baris "Absensi"
                    //     di laporan presensi bulanan, supaya tidak lagi memakai angka
                    //     lembur milik baris "Kegiatan". Tidak memengaruhi total/rekap
                    //     upah lembur bulanan (itu tetap dari basis Kegiatan). ---
                    $hasilAbsensi = $this->hitungEfektifLembur(
                        $mulAbs, $selAbs, $isHariKerja, $jamKerjaMenit,
                        $hariNama, $jamLemburPerJam, $jamLemburHariLibur, $isLiburNasional
                    );
                    $row['absensi_efektif_menit']  = $hasilAbsensi['efektif_menit'];
                    $row['absensi_lembur_mulai']   = $hasilAbsensi['lembur_mulai'];
                    $row['absensi_lembur_selesai'] = $hasilAbsensi['lembur_selesai'];
                    $row['absensi_lembur_menit']   = $hasilAbsensi['lembur_menit'];
                    // Catatan: upah_lembur basis Absensi di bawah ini hanya untuk
                    // ditampilkan (cosmetic) di baris "Absensi"/"Abs Tambahan" —
                    // TIDAK dobel dihitung ke total/rekap bulanan (itu tetap dari
                    // basis Kegiatan). Dihitung ulang (digabung dgn tambahan) di
                    // bawah juga, sama seperti basis Kegiatan.
                    $row['absensi_upah_lembur']    = $hasilAbsensi['upah_lembur'];

                    // --- Upah Jalan Dinas ---
                    // Harus dibedakan HARI KERJA vs HARI LIBUR dulu (sama seperti
                    // cariUpahLembur() di atas), BUKAN cuma dicocokkan ke nama
                    // hari apa adanya. Kalau tidak, tanggal yang ditandai Hari
                    // Libur Nasional tapi jatuh di hari kerja (mis. Selasa) akan
                    // ikut kecocok ke baris master "Hari Kerja" (yang hari_berlaku-
                    // nya memang berisi "Selasa"), lalu ->first() memilih baris
                    // itu duluan — padahal harusnya pakai tarif "Hari Libur".
                    if ($hasDinas) {
                        if ($isHariKerja) {
                            // Hari kerja biasa: HANYA baris yang bukan tarif
                            // "libur" & namanya cocok hari ini.
                            $dinasRec = $jamLemburJalanDinas
                                ->filter(fn ($jl) =>
                                    !in_array('libur', $jl->hari_berlaku ?? []) &&
                                    in_array($hariNama, $jl->hari_berlaku ?? [])
                                )
                                ->first();
                        } else {
                            // Hari libur (akhir pekan ATAU libur nasional):
                            // prioritaskan baris yang ditandai "libur", baru
                            // fallback ke baris yang namanya cocok literal
                            // (mis. kalau "Minggu" didaftar terpisah tanpa tag
                            // "libur").
                            $dinasRec = $jamLemburJalanDinas
                                ->filter(fn ($jl) => in_array('libur', $jl->hari_berlaku ?? []))
                                ->first()
                                ?? $jamLemburJalanDinas
                                    ->filter(fn ($jl) => in_array($hariNama, $jl->hari_berlaku ?? []))
                                    ->first();
                        }
                        $row['upah_dinas'] = $dinasRec?->nominal ?? 0;

                        // Tally pemakaian master data Jalan Dinas hari ini — untuk
                        // section "Perhitungan Jalan Dinas".
                        if ($dinasRec) {
                            $pakaiJalanDinas[$dinasRec->id_kode]
                                = ($pakaiJalanDinas[$dinasRec->id_kode] ?? 0) + 1;
                        }
                    }

                    // --- Absensi Tambahan & Kegiatan Tambahan ---
                    // Hanya ada kalau driver absen lagi hari ini karena ada
                    // orderan pekerjaan tambahan setelah checkout absensi utama
                    // (lihat is_tambahan di AbsensiDriverController@store). Waktu
                    // & jam di sini dihitung TERPISAH dari sesi normal di atas,
                    // supaya tidak bocor ke baris "Absensi"/"Kegiatan" biasa, tapi
                    // tetap ikut ditambahkan ke total/rekap upah lembur bulanan
                    // supaya jam kerja tambahan ini tidak hilang dari rekap.
                    if ($absensiTambahan) {
                        $row['has_absensi_tambahan'] = true;

                        $mulAbsT = Carbon::parse($absensiTambahan->wktu_mul_abs);
                        $selAbsT = $absensiTambahan->wktu_sel_abs ? Carbon::parse($absensiTambahan->wktu_sel_abs) : null;

                        $row['abs_tambahan_masuk']  = $mulAbsT->format('H:i');
                        $row['abs_tambahan_pulang'] = $selAbsT ? $selAbsT->format('H:i') : null;

                        $row['abs_tambahan_foto_masuk']    = $absensiTambahan->foto_mul_abs ? Storage::disk('public')->url($absensiTambahan->foto_mul_abs) : null;
                        $row['abs_tambahan_foto_pulang']   = $absensiTambahan->foto_sel_abs ? Storage::disk('public')->url($absensiTambahan->foto_sel_abs) : null;
                        $row['abs_tambahan_lokasi_masuk']  = ($absensiTambahan->lat_mul_abs && $absensiTambahan->lng_mul_abs)
                            ? ['lat' => $absensiTambahan->lat_mul_abs, 'lng' => $absensiTambahan->lng_mul_abs] : null;
                        $row['abs_tambahan_lokasi_pulang'] = ($absensiTambahan->lat_sel_abs && $absensiTambahan->lng_sel_abs)
                            ? ['lat' => $absensiTambahan->lat_sel_abs, 'lng' => $absensiTambahan->lng_sel_abs] : null;

                        $kegT = $absensiTambahan->pekerjaanDriver->flatMap->kegiatan;
                        $row['keterangan_tambahan'] = $kegT->groupBy('id_kode_a03')
                            ->map(fn ($kegGrup) => $kegGrup->pluck('ket_kegiatan')->filter()->unique()->implode(', '))
                            ->filter()
                            ->values()
                            ->implode(' | ');

                        $row['tambahan_laporan_pekerjaan'] = $this->pekerjaanKeDetailModal($absensiTambahan->pekerjaanDriver);

                        $pekerjaanMulaiT = $absensiTambahan->pekerjaanDriver
                            ->pluck('wktu_mul_keg')
                            ->filter()
                            ->map(fn ($t) => Carbon::parse($t))
                            ->sort()
                            ->first();
                        $pekerjaanSelesaiT = $absensiTambahan->pekerjaanDriver
                            ->pluck('wktu_sel_keg')
                            ->filter()
                            ->map(fn ($t) => Carbon::parse($t))
                            ->sort()
                            ->last();

                        $row['keg_tambahan_mulai']   = $pekerjaanMulaiT ? $pekerjaanMulaiT->format('H:i') : null;
                        $row['keg_tambahan_selesai'] = $pekerjaanSelesaiT ? $pekerjaanSelesaiT->format('H:i') : null;

                        // Basis "Kegiatan Tambahan" (resmi, ikut ditotal bulanan).
                        // Penempatan Jam Efektif/Jam Lembur-nya MENYAMBUNG dari
                        // sisa kuota kegiatan normal ($hasilKegiatan di atas) —
                        // kalau kegiatan normal SUDAH masuk Jam Lembur, seluruh
                        // durasi kegiatan tambahan otomatis ikut Jam Lembur juga.
                        $kegiatanMulaiT   = $pekerjaanMulaiT ?? $mulAbsT;
                        $kegiatanSelesaiT = $pekerjaanSelesaiT ?? $selAbsT;

                        $hasilKegT = $this->alokasikanTambahan(
                            $kegiatanMulaiT, $kegiatanSelesaiT,
                            $hasilKegiatan['efektif_menit'], $isHariKerja, $jamKerjaMenit
                        );
                        $row['keg_tambahan_efektif_menit']  = $hasilKegT['efektif_menit'];
                        $row['keg_tambahan_lembur_mulai']   = $hasilKegT['lembur_mulai'];
                        $row['keg_tambahan_lembur_selesai'] = $hasilKegT['lembur_selesai'];
                        $row['keg_tambahan_lembur_menit']   = $hasilKegT['lembur_menit'];
                        // upah_lembur (basis Kegiatan, resmi) dihitung ULANG &
                        // SEKALI SAJA di akhir blok $absensi, dari TOTAL menit
                        // lembur hari itu (normal + tambahan) — lihat di bawah.

                        // Basis "Absensi Tambahan" apa adanya — dipakai khusus
                        // untuk baris "Abs Tambahan", penempatannya juga
                        // menyambung dari sisa kuota Absensi normal
                        // ($hasilAbsensi), sama seperti Kegiatan Tambahan.
                        $hasilAbsT = $this->alokasikanTambahan(
                            $mulAbsT, $selAbsT,
                            $hasilAbsensi['efektif_menit'], $isHariKerja, $jamKerjaMenit
                        );
                        $row['abs_tambahan_efektif_menit']  = $hasilAbsT['efektif_menit'];
                        $row['abs_tambahan_lembur_mulai']   = $hasilAbsT['lembur_mulai'];
                        $row['abs_tambahan_lembur_selesai'] = $hasilAbsT['lembur_selesai'];
                        $row['abs_tambahan_lembur_menit']   = $hasilAbsT['lembur_menit'];
                        // abs_tambahan_upah_lembur: cosmetic saja (lihat bawah).
                    }

                    // --- Biaya/upah lembur: dihitung per hari dari TOTAL menit
                    //     lembur masing-masing basis (normal + Tambahan kalau
                    //     ada), supaya bracket master data Lembur Per Jam/Hari
                    //     Libur yang kepakai sesuai TOTAL jam lembur hari itu,
                    //     dan supaya tidak dobel pakai master data walau
                    //     harinya punya 2 sesi (normal + tambahan). Kedua basis
                    //     ("Kegiatan" & "Absensi") tetap dihitung (cosmetic,
                    //     ditampilkan di masing-masing baris laporan) — basis
                    //     mana yang RESMI dipakai ke total/rekap bulanan
                    //     ditentukan oleh checklist "basis_perhitungan" di
                    //     bawah. ---
                    $totalLemburMenitHariIni = $row['lembur_menit'] + $row['keg_tambahan_lembur_menit'];
                    $upahHariIni = $this->cariUpahLembur(
                        $totalLemburMenitHariIni, $isHariKerja, $hariNama,
                        $jamLemburPerJam, $jamLemburHariLibur, $isLiburNasional
                    );
                    $row['upah_lembur']             = $upahHariIni['nominal'];
                    $row['keg_tambahan_upah_lembur'] = 0; // sudah termasuk di $row['upah_lembur'] gabungan

                    $totalAbsLemburMenitHariIni = $row['absensi_lembur_menit'] + $row['abs_tambahan_lembur_menit'];
                    $upahAbsHariIni = $this->cariUpahLembur(
                        $totalAbsLemburMenitHariIni, $isHariKerja, $hariNama,
                        $jamLemburPerJam, $jamLemburHariLibur, $isLiburNasional
                    );
                    $row['absensi_upah_lembur']      = $upahAbsHariIni['nominal'];
                    $row['abs_tambahan_upah_lembur']  = 0; // sudah termasuk di absensi_upah_lembur gabungan

                    // --- Checklist "basis_perhitungan" (Absensi vs Kegiatan) —
                    //     disimpan di kolom basis_perhitungan milik sesi
                    //     normal hari itu. Kalau belum pernah dipilih (null),
                    //     tetap default ke "kegiatan" supaya perilaku data
                    //     lama tidak berubah. ---
                    $basisPilihan      = $absensiNormal->basis_perhitungan ?: 'kegiatan';
                    $pakaiBasisAbsensi = ($basisPilihan === 'absensi');

                    $row['basis_perhitungan']      = $basisPilihan;
                    $row['basis_perhitungan_asli'] = $absensiNormal->basis_perhitungan; // null jika belum dipilih
                    $row['absensi_id']             = $absensiNormal->id;

                    $efektifResmiMenit = $pakaiBasisAbsensi
                        ? ($row['absensi_efektif_menit'] + $row['abs_tambahan_efektif_menit'])
                        : ($row['efektif_menit'] + $row['keg_tambahan_efektif_menit']);
                    $lemburResmiMenit = $pakaiBasisAbsensi
                        ? ($row['absensi_lembur_menit'] + $row['abs_tambahan_lembur_menit'])
                        : ($row['lembur_menit'] + $row['keg_tambahan_lembur_menit']);
                    $upahResmiHariIni = $pakaiBasisAbsensi ? $upahAbsHariIni : $upahHariIni;

                    $row['efektif_resmi_menit'] = $efektifResmiMenit;
                    $row['lembur_resmi_menit']  = $lemburResmiMenit;
                    $row['upah_resmi']          = $upahResmiHariIni['nominal'];

                    // Tally pemakaian master data Lembur HANYA dari basis yang
                    // RESMI dipakai hari itu, supaya rincian "Perhitungan
                    // Lembur" (section upah bulanan) tetap sinkron 1:1 dengan
                    // total/rekap bulanan & tidak dobel pakai master data.
                    if ($upahResmiHariIni['id']) {
                        if ($isHariKerja) {
                            $pakaiLemburPerJam[$upahResmiHariIni['id']]
                                = ($pakaiLemburPerJam[$upahResmiHariIni['id']] ?? 0) + 1;
                        } else {
                            $pakaiLemburHariLibur[$upahResmiHariIni['id']]
                                = ($pakaiLemburHariLibur[$upahResmiHariIni['id']] ?? 0) + 1;
                        }
                    }
                } else {
                    // Hari tanpa absensi: keterangan dibiarkan kosong (tidak lagi
                    // otomatis diisi nama hari seperti "Minggu"/"Sabtu") — KECUALI
                    // kalau driver mengajukan izin tidak masuk di tanggal ini.
                    $izinHariItu = $izinMap->get($dateStr);
                    if ($izinHariItu) {
                        $row['is_izin']     = true;
                        $row['izin_alasan'] = $izinHariItu->alasan;
                        $row['keterangan']  = 'Izin: ' . $izinHariItu->alasan;
                    }
                }

                // Total/rekap bulanan menjumlahkan basis Kegiatan normal +
                // basis Kegiatan Tambahan, supaya jam kerja tambahan tetap
                // ikut ke rekap/upah lembur bulanan walau ditampilkan di
                // baris terpisah ("Keg Tambahan").
                $totalEfektifMenit += $row['efektif_resmi_menit'];
                $totalLemburMenit  += $row['lembur_resmi_menit'];
                $totalUpahLembur   += $row['upah_resmi'];
                $totalUpahDinas    += $row['upah_dinas'];

                $rows[] = $row;
                $current->addDay();
            }

            // Bangun rincian "Perhitungan Lembur": SEMUA master data (ambil
            // dari $jamLemburPerJam / $jamLemburHariLibur yang sudah dimuat di
            // atas, termasuk yang jumlah pemakaiannya 0) supaya tidak ada yang
            // miss — penting karena ini berkaitan dengan gaji.
            $rincianLemburPerJam = $jamLemburPerJam->map(function ($jl) use ($pakaiLemburPerJam) {
                $jumlah = $pakaiLemburPerJam[$jl->id_kode] ?? 0;
                return [
                    'nama'     => $jl->nama_lembur,
                    'nominal'  => $jl->nominal,
                    'jumlah'   => $jumlah,
                    'subtotal' => $jl->nominal * $jumlah,
                ];
            })->values();

            $rincianLemburHariLibur = $jamLemburHariLibur->map(function ($jl) use ($pakaiLemburHariLibur) {
                $jumlah = $pakaiLemburHariLibur[$jl->id_kode] ?? 0;
                return [
                    'nama'     => $jl->nama_lembur,
                    'nominal'  => $jl->nominal,
                    'jumlah'   => $jumlah,
                    'subtotal' => $jl->nominal * $jumlah,
                ];
            })->values();

            $rincianJalanDinas = $jamLemburJalanDinas->map(function ($jl) use ($pakaiJalanDinas) {
                $jumlah = $pakaiJalanDinas[$jl->id_kode] ?? 0;
                return [
                    'nama'     => $jl->nama_lembur,
                    'nominal'  => $jl->nominal,
                    'jumlah'   => $jumlah,
                    'subtotal' => $jl->nominal * $jumlah,
                ];
            })->values();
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
            'bulan', 'tahun', 'selectedDriverId',
            'pakaiRentang', 'periodeAwal', 'periodeAkhir',
            'rincianLemburPerJam', 'rincianLemburHariLibur', 'rincianJalanDinas'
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
     * Versi cetak (print-friendly) dari Upah Presensi Bulanan: hanya berisi
     * kop, tabel presensi, perhitungan lembur/jalan dinas (dikosongkan untuk
     * diisi manual), dan section tanda tangan. Dipakai untuk export PDF lewat
     * dialog print bawaan browser (Save as PDF), karena tidak ada library PDF
     * (dompdf dll.) terpasang di project ini.
     */
    public function cetakReportBulanan(Request $request)
    {
        return view('absensi-driver.report-bulanan-cetak', $this->buildLaporanBulananData($request));
    }

    /**
     * Export PDF (dompdf) dari Upah Presensi Bulanan: data saja, tanpa section
     * tanda tangan (TTE/approval dilakukan lewat alur Pengajuan Approval).
     * Bagian mana yang ikut diexport bisa dipilih lewat checkbox "exclude_*"
     * di form export — kalau dicentang, bagian itu TIDAK ikut diexport.
     */
    public function exportPdfReportBulanan(Request $request)
    {
        $data = $this->buildLaporanBulananData($request);

        if (!$data['driver'] || !count($data['rows'])) {
            return back()->withErrors(['export' => 'Tidak ada data untuk diexport. Pilih driver dan periode terlebih dahulu.']);
        }

        $data['hideAbsensi']       = $request->boolean('exclude_absensi');
        $data['hideKegiatan']      = $request->boolean('exclude_kegiatan');
        $data['hideUpahLembur']    = $request->boolean('exclude_upah_lembur');
        $data['hideUpahDinas']     = $request->boolean('exclude_upah_dinas');
        $data['hideLemburSection'] = $request->boolean('exclude_lembur_section');
        $data['hideJaldisSection'] = $request->boolean('exclude_jaldis_section');

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('absensi-driver.report-bulanan-pdf', $data)
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'isRemoteEnabled'      => true,
                'isHtml5ParserEnabled' => true,
                'defaultFont'          => 'DejaVu Sans',
            ]);

        $namaFile = 'Upah-Presensi-Bulanan-' . \Illuminate\Support\Str::slug($data['driver']->nama_kry) . '.pdf';

        return $pdf->download($namaFile);
    }

    /**
     * Halaman Presensi Bulanan: rekap jam kerja saja, tanpa kolom/ringkasan upah.
     */
    public function presensiBulanan(Request $request)
    {
        $user = Auth::user();
        $data = $this->buildLaporanBulananData($request);
        $data['bolehUbahBasisPerhitungan'] = $user->isSuperAdmin() || $user->hasAccess('presensi-bulanan', 'pilih_jenis');

        return view('absensi-driver.presensi-bulanan', $data);
    }

    /**
     * Export Excel laporan Presensi Bulanan (halaman Presensi Kegiatan).
     * Query string "filter_export" menentukan isi export:
     * - "semua"        : seluruh baris, persis seperti tampilan tabel.
     * - "terverifikasi": hanya hari yang basis perhitungannya (Absensi/
     *                    Kegiatan) sudah diverifikasi/dipilih admin.
     * Kolom "Verifikasi" (radio pilih) tidak diikutkan di file Excel-nya.
     */
    public function exportPresensiBulanan(Request $request)
    {
        $data = $this->buildLaporanBulananData($request);

        $driver = $data['driver'] ?? null;
        if (!$driver || empty($data['rows'])) {
            return redirect()->route('absensi.presensi.bulanan', $request->query())
                ->with('error', 'Tidak ada data untuk diexport. Pilih driver dan periode yang memiliki data terlebih dahulu.');
        }

        $hanyaTerverifikasi = $request->get('filter_export') === 'terverifikasi';

        $bulanNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                       7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $periode = $data['pakaiRentang']
            ? $data['periodeAwal']->format('d-m-Y') . '_sd_' . $data['periodeAkhir']->format('d-m-Y')
            : ($bulanNames[$data['bulan']] ?? $data['bulan']) . '_' . $data['tahun'];

        $namaFile = 'Presensi_Bulanan_' . str_replace(' ', '_', $driver->nama_kry) . '_' . $periode
            . ($hanyaTerverifikasi ? '_Terverifikasi' : '_Semua') . '.xlsx';

        return Excel::download(
            new PresensiBulananExport($data['rows'], $hanyaTerverifikasi, $driver->nama_kry, $periode),
            $namaFile
        );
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
        $isOwner = $absensi->id_kode_a01 === $user->id_kode;
        // Role lain (bukan driver/admin, mis. IT, monitoring) yang memang
        // diberi permission RBAC 'ubah' pada menu "Absensi Driver" boleh
        // mengubah data absensi driver manapun — tidak dibatasi kepemilikan
        // ataupun tempo 2 hari, karena bukan driver yang bersangkutan.
        $bolehRbacUbah = !$user->isDriver() && $user->hasAccess('absensi-driver', 'ubah');

        if (!$isAdmin && !$isOwner && !$bolehRbacUbah) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda tidak memiliki akses untuk mengubah data ini.');
        }

        // Driver boleh mengubah waktu absensi (selesai atau belum) selama
        // masih dalam tempo 2 hari sejak absen pulang. Setelah tempo lewat,
        // terkunci total — hanya admin/superadmin yang masih bisa koreksi.
        if (!$isAdmin && $isOwner && !$absensi->boleh_edit_laporan) {
            return redirect()->route('absensi.show', $absensi->id)
                ->with('error', 'Batas waktu mengubah data absensi ini sudah lewat (lebih dari ' . AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }

        // Role Driver bisa dicabut hak 'ubah'-nya lewat matriks Permission
        // (menu "Absensi Driver") kalau admin ingin driver tidak bisa
        // mengoreksi sendiri absensinya setelah dicatat.
        if (!$isAdmin && $isOwner && !$user->hasAccess('absensi-driver', 'ubah')) {
            return redirect()->route('absensi.show', $absensi->id)
                ->with('error', 'Anda tidak memiliki akses untuk mengubah data ini. Hubungi admin.');
        }

        // Admin/superadmin & role RBAC lain (bukan si driver pemilik data)
        // boleh juga mengganti driver pemilik absensi ini — dipakai saat
        // mengoreksi salah pilih driver pada rekap data lama.
        $bolehGantiDriver = $isAdmin || $bolehRbacUbah;
        $drivers = $bolehGantiDriver
            ? User::where('role', 'driver')->orderBy('nama_kry')->get()
            : collect();

        return view('absensi-driver.edit', compact('absensi', 'bolehGantiDriver', 'drivers'));
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $absensi = AbsensiDriver::with('pekerjaanDriver')->findOrFail($id);
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        $isOwner = $absensi->id_kode_a01 === $user->id_kode;
        $bolehRbacUbah = !$user->isDriver() && $user->hasAccess('absensi-driver', 'ubah');

        if (!$isAdmin && !$isOwner && !$bolehRbacUbah) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda tidak memiliki akses untuk mengubah data ini.');
        }

        if (!$isAdmin && $isOwner && !$absensi->boleh_edit_laporan) {
            return redirect()->route('absensi.show', $absensi->id)
                ->with('error', 'Batas waktu mengubah data absensi ini sudah lewat (lebih dari ' . AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }

        if (!$isAdmin && $isOwner && !$user->hasAccess('absensi-driver', 'ubah')) {
            return redirect()->route('absensi.show', $absensi->id)
                ->with('error', 'Anda tidak memiliki akses untuk mengubah data ini. Hubungi admin.');
        }

        $bolehGantiDriver = $isAdmin || $bolehRbacUbah;

        $rules = [
            'wktu_mul_abs' => 'required|date',
            'wktu_sel_abs' => 'nullable|date|after:wktu_mul_abs',
        ];
        $messages = [
            'wktu_mul_abs.required' => 'Waktu absen masuk harus diisi',
            'wktu_sel_abs.after'    => 'Waktu absen pulang harus setelah waktu absen masuk',
        ];

        if ($bolehGantiDriver) {
            $rules['id_kode_a01'] = 'required|string|exists:a01_dm_user,id_kode';
            $messages['id_kode_a01.required'] = 'Driver wajib dipilih';
            $messages['id_kode_a01.exists'] = 'Driver yang dipilih tidak valid';
        }

        $request->validate($rules, $messages);

        if ($bolehGantiDriver && $request->filled('id_kode_a01')) {
            $driverValid = User::where('id_kode', $request->id_kode_a01)->where('role', 'driver')->exists();
            if (!$driverValid) {
                return back()->withInput()->with('error', 'Driver yang dipilih tidak valid.');
            }
        }

        // 1 driver cuma boleh 1x checkin per tanggal — cek bentrok terhadap
        // data lain (selain record ini sendiri), pakai driver baru kalau
        // sedang diganti lewat form ini.
        $idDriverDicek = ($bolehGantiDriver && $request->filled('id_kode_a01'))
            ? $request->id_kode_a01
            : $absensi->id_kode_a01;
        $tanggalDicek = Carbon::parse($request->wktu_mul_abs)->toDateString();
        $bentrok = AbsensiDriver::where('id_kode_a01', $idDriverDicek)
            ->whereDate('wktu_mul_abs', $tanggalDicek)
            ->where('id', '!=', $absensi->id)
            ->exists();
        if ($bentrok) {
            return back()->withInput()->with('error', 'Driver ini sudah punya data absensi checkin pada tanggal tersebut. 1 driver hanya boleh 1x checkin per hari.');
        }

        $wktuSelBaru = $request->wktu_sel_abs ?: null;

        // Kalau lewat form edit ini waktu absen pulang DIKOSONGKAN (dibatalkan),
        // foto selfie absen pulang yang sudah tersimpan jadi tidak relevan lagi
        // (merepresentasikan "pulang" yang sudah tidak ada) — hapus filenya &
        // kosongkan kolomnya juga, supaya data tetap konsisten dengan status
        // "belum pulang".
        $dataUpdate = [
            'wktu_mul_abs'           => $request->wktu_mul_abs,
            'wktu_sel_abs'           => $wktuSelBaru,
            'is_hari_libur_nasional' => $request->boolean('is_hari_libur_nasional'),
            'is_jalan_dinas'         => $request->boolean('is_jalan_dinas'),
            'updated_by'             => $user->id_kode,
        ];

        if ($bolehGantiDriver && $request->filled('id_kode_a01')) {
            $dataUpdate['id_kode_a01'] = $request->id_kode_a01;
        }

        if ($wktuSelBaru === null && $absensi->wktu_sel_abs !== null) {
            if ($absensi->foto_sel_abs) {
                Storage::disk('public')->delete($absensi->foto_sel_abs);
            }
            $dataUpdate['foto_sel_abs'] = null;
            $dataUpdate['lat_sel_abs'] = null;
            $dataUpdate['lng_sel_abs'] = null;
        }

        $absensi->update($dataUpdate);

        return redirect()->route('absensi.show', $absensi->id)
            ->with('success', 'Data absensi berhasil diperbarui.');
    }

    /**
     * Checklist "basis perhitungan" (Absensi vs Kegiatan) per hari di laporan
     * Presensi Bulanan — hanya role yang punya hak akses "ubah" pada menu
     * "Absensi Driver" (RBAC) yang boleh mengubahnya. Disimpan di record
     * absensi sesi NORMAL hari itu (id yang dikirim dari form checklist di
     * halaman laporan). Dalam 1 hari hanya boleh 1 basis yang aktif, jadi
     * tidak ada mode "toggle gabungan" — kirim ulang nilai yang sama untuk
     * membatalkan pilihan (reset ke null/default "kegiatan").
     */
    public function updateBasisPerhitungan(Request $request, $id)
    {
        $user = Auth::user();

        if (!$user->isSuperAdmin() && !$user->hasAccess('presensi-bulanan', 'pilih_jenis')) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses "Pemilihan Jenis" untuk mengubah verifikasi presensi.',
                ], 403);
            }
            return redirect()->route('absensi.presensi.bulanan')
                ->with('error', 'Anda tidak memiliki akses "Pemilihan Jenis" untuk mengubah verifikasi presensi.');
        }

        $request->validate([
            'basis_perhitungan' => 'nullable|in:absensi,kegiatan',
        ]);

        $absensi = AbsensiDriver::findOrFail($id);
        $absensi->update([
            'basis_perhitungan' => $request->get('basis_perhitungan') ?: null,
            'updated_by'        => $user->id_kode,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success'            => true,
                'message'            => 'Verifikasi presensi berhasil diperbarui.',
                'basis_perhitungan'  => $absensi->basis_perhitungan,
            ]);
        }

        return redirect()->back()
            ->with('success', 'Verifikasi presensi berhasil diperbarui.');
    }

    public function destroy($id)
    {
        // Get current user
        $user = Auth::user();
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        // Role lain (IT, monitoring, dll) yang diberi permission RBAC 'hapus'
        // pada menu "absensi-driver" juga boleh menghapus data absensi.
        $bolehRbacHapus = !$isAdmin && !$user->isDriver() && $user->hasAccess('absensi-driver', 'hapus');

        // Hanya admin/superadmin, atau role dengan permission RBAC 'hapus',
        // yang boleh menghapus data absensi.
        if (!$isAdmin && !$bolehRbacHapus) {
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

        // Superadmin: hapus total (cascade) seluruh pekerjaan, kegiatan, kondisi
        // kendaraan & SEMUA foto terkait (foto kondisi kendaraan + foto selfie
        // absen masuk/pulang) — supaya tidak ada file yatim tertinggal di disk.
        DB::transaction(function () use ($absensi) {
            foreach ($absensi->pekerjaanDriver as $pekerjaan) {
                foreach ($pekerjaan->kondisiKendaraan as $kondisi) {
                    foreach (['foto_msk_1', 'foto_msk_2', 'foto_msk_3', 'foto_plg_1', 'foto_plg_2', 'foto_plg_3'] as $f) {
                        if ($kondisi->$f) {
                            Storage::disk('public')->delete($kondisi->$f);
                        }
                    }
                }
                // Satu per satu, bukan mass-delete, supaya tercatat di log aktivitas.
                $pekerjaan->kondisiKendaraan()->get()->each->delete();
                $pekerjaan->kegiatan()->get()->each->delete();
                $pekerjaan->delete();
            }

            foreach (['foto_mul_abs', 'foto_sel_abs'] as $f) {
                if ($absensi->$f) {
                    Storage::disk('public')->delete($absensi->$f);
                }
            }

            $absensi->delete();
        });

        return redirect()->route('absensi.index')
            ->with('success', 'Data absensi berhasil dihapus.');
    }
}
