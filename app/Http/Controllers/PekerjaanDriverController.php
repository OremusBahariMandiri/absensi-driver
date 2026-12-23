<?php

namespace App\Http\Controllers;

use App\Models\AbsensiDriver;
use App\Models\PekerjaanDriver;
use App\Models\KegiatanPekerjaan;
use App\Models\KondisiKendaraan;
use App\Models\Kendaraan;
use App\Models\Layanan;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PekerjaanDriverController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth')->except('publicShow');

        // Laporan kegiatan driver dikelola lewat 2 jalur: (1) driver mengisi
        // laporan miliknya sendiri — dibatasi lewat pengecekan kepemilikan
        // data + tempo edit DI TIAP METHOD, dan juga lewat hak akses
        // 'ubah'/'hapus' milik role Driver pada menu "pekerjaan-driver"
        // (lihat pengecekan hasAccess() di edit/update/updateKegiatan/
        // updateKegiatanGroup/destroyKegiatanGroup) — menu ini SENGAJA
        // dipisah dari "absensi-driver" (Edit Absensi/jam masuk-pulang)
        // karena "Edit Laporan Pekerjaan" adalah fitur berbeda yang perlu
        // bisa diatur independen — dan (2) admin/superadmin/role lain yang
        // diberi hak akses menu "pekerjaan-driver" untuk memantau semua
        // laporan. Role di luar itu wajib punya hak akses sesuai operasi.
        $this->middleware(function ($request, $next) {
            $user = auth()->user();

            if ($user->isDriver() || $user->isSuperAdmin() || $user->isAdmin()) {
                return $next($request);
            }

            $operationByMethod = [
                'index' => null,
                'show' => 'detail',
                'create' => 'tambah',
                'store' => 'tambah',
                'edit' => 'ubah',
                'update' => 'ubah',
                'destroy' => 'hapus',
                // Role lain (bukan driver/admin/superadmin) yang memang
                // diberi permission RBAC pada menu "pekerjaan-driver" juga
                // boleh mengelola per-kegiatan & menyelesaikan laporan —
                // method-nya sendiri yang menentukan lebih detail (lihat
                // pengecekan hasAccess() per method di atas).
                'storeKegiatan' => 'tambah',
                'updateKegiatan' => 'ubah',
                'updateKegiatanGroup' => 'ubah',
                'destroyKegiatan' => 'hapus',
                'destroyKegiatanGroup' => 'hapus',
                'complete_view' => 'ubah',
                'complete' => 'ubah',
            ];

            $method = $request->route()?->getActionMethod();
            if (array_key_exists($method, $operationByMethod)) {
                if (!$user->hasAccess('pekerjaan-driver', $operationByMethod[$method])) {
                    abort(403, 'Anda tidak memiliki akses ke halaman tersebut.');
                }
            } else {
                // Aksi lain yang tidak dikenal: tolak saja.
                abort(403, 'Anda tidak memiliki akses ke halaman tersebut.');
            }

            return $next($request);
        })->except('publicShow');
    }

    // ─── INDEX ───────────────────────────────────────────────────────────────

    /**
     * Halaman index pekerjaan berdiri sendiri sudah tidak dipakai lagi —
     * semua pengelolaan laporan kegiatan sekarang jadi 1 portal lewat
     * halaman Absensi Driver (absensi.index / absensi.show). Route ini
     * dibiarkan ada (supaya link lama tidak 404) tapi selalu dialihkan.
     */
    public function index()
    {
        return redirect()->route('absensi.index');
    }

    // ─── CREATE ──────────────────────────────────────────────────────────────

    /**
     * Resolve absensi mana yang mau dibuatkan laporannya.
     *
     * - Dipanggil TANPA $absensiId (link "Buka Laporan" versi driver sendiri,
     *   mis. dari tombol cepat yang tidak tahu id spesifik): ambil absensi
     *   milik driver yang sedang login yang laporannya masih perlu dilengkapi
     *   (perilaku lama, dipertahankan untuk kompatibilitas).
     * - Dipanggil DENGAN $absensiId (link dari halaman index/show yang sudah
     *   tahu persis absensi driver mana yang dimaksud — ini jalur yang dipakai
     *   admin/superadmin/role lain saat mengelola laporan driver lain): ambil
     *   absensi tersebut langsung, apa pun siapa yang sedang login, supaya
     *   admin tidak salah kena validasi "belum absen berangkat" milik
     *   akunnya sendiri.
     *
     * Return array [$activeAbsensi, $errorResponse]. Kalau $errorResponse
     * tidak null, caller harus langsung me-return itu.
     */
    /**
     * Gabungkan TANGGAL dari absensi (wktu_mul_abs, tidak bisa diubah dari
     * form) dengan JAM yang diinput user (field terpisah type="time") jadi
     * 1 Carbon datetime. Tanggal kegiatan SENGAJA selalu dipaksa sama dengan
     * tanggal absen berangkat (sesuai aturan: laporan hari itu harus
     * tanggalnya sama dengan absensi hari itu) — jam yang boleh diatur bebas
     * oleh driver, bukan tanggalnya. Ini dihitung di server, bukan cuma
     * dikunci lewat UI, supaya tidak bisa diakali dengan mengirim request
     * manual membawa tanggal lain.
     */
    private function gabungTanggalAbsensiDenganJam(Carbon $tanggalAbsensi, string $jam): Carbon
    {
        return Carbon::parse($tanggalAbsensi->format('Y-m-d') . ' ' . $jam);
    }

    private function resolveAbsensiUntukLaporan($user, $absensiId)
    {
        if ($absensiId) {
            $activeAbsensi = AbsensiDriver::find($absensiId);

            if (!$activeAbsensi) {
                abort(404);
            }

            // Driver hanya boleh mengelola laporan miliknya sendiri. Role lain
            // sudah pasti admin/superadmin/punya permission 'tambah' (dijamin
            // middleware constructor), jadi boleh mengelola laporan driver
            // mana pun.
            if ($user->role === 'driver' && $activeAbsensi->id_kode_a01 !== $user->id_kode) {
                abort(403, 'Anda tidak memiliki akses ke laporan ini.');
            }

            return [$activeAbsensi, null];
        }

        $activeAbsensi = AbsensiDriver::perluLaporan($user->id_kode);

        if (!$activeAbsensi) {
            // Ini HANYA jalur self-service driver (tidak ada $absensiId
            // dikirim) — kalau role lain (admin dkk) sampai ke sini berarti
            // mereka buka link lama tanpa id, bukan kasus "driver belum bikin
            // laporan", jadi pesannya disesuaikan supaya tidak menyesatkan.
            $pesan = $user->role === 'driver'
                ? 'Anda harus melakukan absensi berangkat terlebih dahulu.'
                : 'Driver tersebut belum membuat laporan pekerjaan.';

            return [null, redirect()->route('absensi.index')->with('error', $pesan)];
        }

        return [$activeAbsensi, null];
    }

    public function create($absensiId = null)
    {
        $user = Auth::user();

        [$activeAbsensi, $error] = $this->resolveAbsensiUntukLaporan($user, $absensiId);
        if ($error) {
            return $error;
        }

        if ($activeAbsensi->status_laporan === 'terlambat' && $user->role === 'driver') {
            return redirect()->route('absensi.index')
                ->with('error', 'Batas waktu melengkapi laporan untuk absensi tersebut sudah lewat. Hubungi admin.');
        }

        $existingPekerjaan = PekerjaanDriver::where('id_kode_b01', $activeAbsensi->id_kode)->first();
        if ($existingPekerjaan) {
            return redirect()->route('pekerjaan.show', $existingPekerjaan->id)
                ->with('info', 'Laporan harian sudah ada. Silakan tambah kegiatan di bawah.');
        }

        return view('pekerjaan-driver.create', compact('activeAbsensi'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        // Form create (pekerjaan-driver/create.blade.php) mengirim id absensi
        // lewat input hidden "absensi_id" supaya submit mengacu ke absensi
        // yang sama persis dengan yang ditampilkan di halaman create — bukan
        // menebak ulang lewat perluLaporan(user login), yang salah kalau
        // yang submit adalah admin yang membuatkan laporan untuk driver lain.
        [$activeAbsensi, $error] = $this->resolveAbsensiUntukLaporan($user, $request->input('absensi_id'));
        if ($error) {
            return $error;
        }

        if ($activeAbsensi->status_laporan === 'terlambat' && $user->role === 'driver') {
            return redirect()->route('absensi.index')
                ->with('error', 'Batas waktu melengkapi laporan untuk absensi tersebut sudah lewat. Hubungi admin.');
        }

        $existing = PekerjaanDriver::where('id_kode_b01', $activeAbsensi->id_kode)->first();
        if ($existing) {
            return redirect()->route('pekerjaan.show', $existing->id)
                ->with('info', 'Laporan harian sudah ada.');
        }

        $idKode = $this->generateId('B02', 'b02_dm_pekerjaan_driver');

        $request->validate([
            'wktu_mul_keg_jam' => 'required|date_format:H:i',
        ], ['wktu_mul_keg_jam.required' => 'Jam mulai kegiatan harus diisi']);

        // Tanggal kegiatan SELALU ikut tanggal absen berangkat (tidak diambil
        // dari input manapun di request) — hanya jamnya yang dipakai dari form.
        $wktuMulKeg = $this->gabungTanggalAbsensiDenganJam($activeAbsensi->wktu_mul_abs, $request->wktu_mul_keg_jam);

        $pekerjaan = PekerjaanDriver::create([
            'id_kode'          => $idKode,
            'id_kode_b01'      => $activeAbsensi->id_kode,
            'wktu_mul_keg'     => $wktuMulKeg,
            'lok_mul_keg'      => $request->lok_mul_keg,
            'catatan_awal_keg' => $request->catatan_awal_keg,
            'created_by'       => $user->id_kode,
        ]);

        return redirect()->route('pekerjaan.show', $pekerjaan->id)
            ->with('success', 'Laporan harian dibuat. Silakan tambahkan kegiatan.');
    }

    /**
     * Halaman "Laporan" (pekerjaan.show) adalah tempat semua pengelolaan
     * kegiatan & kondisi kendaraan untuk 1 sesi absensi — jadi aksi-aksi di
     * bawah ini selalu membawa user balik ke sana.
     */
    private function redirectToLaporan($pekerjaanId)
    {
        return redirect()->route('pekerjaan.show', $pekerjaanId);
    }

    // ─── SHOW ────────────────────────────────────────────────────────────────

    public function show($id)
    {
        $pekerjaan = PekerjaanDriver::with([
                'absensiDriver', 'absensiDriver.user',
                'kegiatan', 'kegiatan.kendaraan', 'kegiatan.layanan',
                'kondisiKendaraan', 'kondisiKendaraan.kendaraan'
            ])
            ->findOrFail($id);

        $kendaraans = Kendaraan::orderBy('nopol_kend')->get();
        $layanans   = Layanan::orderBy('nama_layanan')->get();

        return view('pekerjaan-driver.show', compact('pekerjaan', 'kendaraans', 'layanans'));
    }

    // ─── EDIT / UPDATE ───────────────────────────────────────────────────────

    public function edit($id)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with('absensiDriver')->findOrFail($id);

        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        $isOwner = $pekerjaan->absensiDriver->id_kode_a01 === $user->id_kode;
        // Role lain (bukan driver, bukan admin) yang memang diberi permission
        // RBAC 'ubah' pada menu "pekerjaan-driver" (mis. IT, monitoring) boleh
        // mengelola laporan driver manapun — tidak dibatasi kepemilikan
        // ataupun tempo 2 hari, karena bukan driver yang bersangkutan.
        $bolehRbacUbah = !$user->isDriver() && $user->hasAccess('pekerjaan-driver', 'ubah');

        if (!$isAdmin && !$isOwner && !$bolehRbacUbah) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses untuk mengubah data ini.');
        }
        if (!$isAdmin && $isOwner && !$pekerjaan->absensiDriver->boleh_edit_laporan) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Batas waktu mengubah laporan ini sudah lewat (lebih dari ' . \App\Models\AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }
        if (!$isAdmin && $isOwner && !$user->hasAccess('pekerjaan-driver', 'ubah')) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses untuk mengubah laporan ini. Hubungi admin.');
        }

        return view('pekerjaan-driver.edit', compact('pekerjaan'));
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with('absensiDriver')->findOrFail($id);

        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        $isOwner = $pekerjaan->absensiDriver->id_kode_a01 === $user->id_kode;
        $bolehRbacUbah = !$user->isDriver() && $user->hasAccess('pekerjaan-driver', 'ubah');

        if (!$isAdmin && !$isOwner && !$bolehRbacUbah) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$isAdmin && $isOwner && !$pekerjaan->absensiDriver->boleh_edit_laporan) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Batas waktu mengubah laporan ini sudah lewat (lebih dari ' . \App\Models\AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }
        if (!$isAdmin && $isOwner && !$user->hasAccess('pekerjaan-driver', 'ubah')) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses untuk mengubah laporan ini. Hubungi admin.');
        }

        $request->validate([
            'wktu_mul_keg_jam' => 'required|date_format:H:i',
        ], ['wktu_mul_keg_jam.required' => 'Jam mulai kegiatan harus diisi']);

        // Tanggal kegiatan tetap ikut tanggal absen berangkat, tidak bisa
        // diubah lewat form edit ini — hanya jamnya yang boleh dikoreksi.
        $wktuMulKeg = $this->gabungTanggalAbsensiDenganJam($pekerjaan->absensiDriver->wktu_mul_abs, $request->wktu_mul_keg_jam);

        $pekerjaan->update([
            'wktu_mul_keg'     => $wktuMulKeg,
            'lok_mul_keg'      => $request->lok_mul_keg,
            'catatan_awal_keg' => $request->catatan_awal_keg,
            'updated_by'       => $user->id_kode,
        ]);

        return $this->redirectToLaporan($pekerjaan->id)
            ->with('success', 'Laporan berhasil diperbarui.');
    }

    // ─── KEGIATAN: STORE ─────────────────────────────────────────────────────

    public function storeKegiatan(Request $request, $id)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with('absensiDriver')->findOrFail($id);
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        $isOwner = $pekerjaan->absensiDriver->id_kode_a01 === $user->id_kode;
        $bolehRbacTambah = !$user->isDriver() && $user->hasAccess('pekerjaan-driver', 'tambah');

        if (!$isAdmin && !$isOwner && !$bolehRbacTambah) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$isAdmin && $isOwner && !$pekerjaan->absensiDriver->boleh_edit_laporan) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Batas waktu mengubah laporan ini sudah lewat (lebih dari ' . \App\Models\AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }

        $request->validate([
            'id_kode_a03'   => 'required',
            'id_kode_a04'   => 'required|array|min:1',
            'id_kode_a04.*' => 'required|string',
            'ket_kegiatan'  => 'required',
        ], [
            'id_kode_a03.required'  => 'Kendaraan harus dipilih',
            'id_kode_a04.required'  => 'Minimal 1 layanan harus dipilih',
            'ket_kegiatan.required' => 'Keterangan harus diisi',
        ]);

        $urutan = $pekerjaan->kegiatan()->max('urutan') + 1;

        // Satu kendaraan + keterangan bisa dipakai untuk beberapa layanan
        // sekaligus — tiap layanan yang dipilih dicatat sebagai 1 baris
        // kegiatan tersendiri (skema data tetap 1 layanan per baris), supaya
        // tetap kompatibel dengan laporan/rekap yang sudah ada.
        foreach ($request->id_kode_a04 as $idLayanan) {
            $idKode = $this->generateId('B03', 'b03_dm_kegiatan_pekerjaan');

            KegiatanPekerjaan::create([
                'id_kode'        => $idKode,
                'id_kode_b02'    => $pekerjaan->id_kode,
                'id_kode_a03'    => $request->id_kode_a03,
                'id_kode_a04'    => $idLayanan,
                'ket_kegiatan'   => $request->ket_kegiatan,
                'is_jalan_dinas' => $request->boolean('is_jalan_dinas'),
                'urutan'         => $urutan++,
                'created_by'     => $user->id_kode,
            ]);
        }

        $jumlahLayanan = count($request->id_kode_a04);
        $pesan = $jumlahLayanan > 1
            ? "Kegiatan berhasil ditambahkan ({$jumlahLayanan} layanan)."
            : 'Kegiatan berhasil ditambahkan.';

        return $this->redirectToLaporan($pekerjaan->id)
            ->with('success', $pesan);
    }

    // ─── KEGIATAN: DESTROY ───────────────────────────────────────────────────

    /**
     * Mengubah data kegiatan yang sudah ditambahkan (kendaraan, layanan,
     * keterangan, jalan dinas). Driver pemilik laporan boleh mengedit,
     * tapi TIDAK boleh menghapus — hanya admin/superadmin yang boleh hapus
     * (lihat destroyKegiatan di bawah).
     */
    public function updateKegiatan(Request $request, $id, $kid)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with('absensiDriver')->findOrFail($id);
        $kegiatan  = KegiatanPekerjaan::findOrFail($kid);
        $isAdmin   = in_array($user->role, ['admin', 'superadmin']);
        $isOwner   = $pekerjaan->absensiDriver->id_kode_a01 === $user->id_kode;
        $bolehRbacUbah = !$user->isDriver() && $user->hasAccess('pekerjaan-driver', 'ubah');

        if (!$isAdmin && !$isOwner && !$bolehRbacUbah) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$isAdmin && $isOwner && !$pekerjaan->absensiDriver->boleh_edit_laporan) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Batas waktu mengubah laporan ini sudah lewat (lebih dari ' . \App\Models\AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }
        if (!$isAdmin && $isOwner && !$user->hasAccess('pekerjaan-driver', 'ubah')) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses untuk mengubah kegiatan ini. Hubungi admin.');
        }

        $request->validate([
            'id_kode_a03'  => 'required',
            'id_kode_a04'  => 'required',
            'ket_kegiatan' => 'required',
        ], [
            'id_kode_a03.required'  => 'Kendaraan harus dipilih',
            'id_kode_a04.required'  => 'Layanan harus dipilih',
            'ket_kegiatan.required' => 'Keterangan harus diisi',
        ]);

        $kegiatan->update([
            'id_kode_a03'    => $request->id_kode_a03,
            'id_kode_a04'    => $request->id_kode_a04,
            'ket_kegiatan'   => $request->ket_kegiatan,
            'is_jalan_dinas' => $request->boolean('is_jalan_dinas'),
            'updated_by'     => $user->id_kode,
        ]);

        return $this->redirectToLaporan($pekerjaan->id)
            ->with('success', 'Kegiatan berhasil diperbarui.');
    }

    /**
     * Mengubah SATU GRUP kegiatan sekaligus (semua baris kegiatan untuk 1
     * kendaraan dalam laporan ini) — dipakai oleh tombol "Edit" yang sudah
     * di-merge per kendaraan di halaman laporan (bukan per baris layanan
     * lagi). Baris lama grup ini dihapus lalu dibuat ulang sesuai layanan
     * yang dipilih di form, supaya skemanya tetap konsisten dengan
     * storeKegiatan() (1 baris = 1 layanan).
     */
    public function updateKegiatanGroup(Request $request, $id, $vehicleId)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with('absensiDriver')->findOrFail($id);
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        $isOwner = $pekerjaan->absensiDriver->id_kode_a01 === $user->id_kode;
        $bolehRbacUbah = !$user->isDriver() && $user->hasAccess('pekerjaan-driver', 'ubah');

        if (!$isAdmin && !$isOwner && !$bolehRbacUbah) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$isAdmin && $isOwner && !$pekerjaan->absensiDriver->boleh_edit_laporan) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Batas waktu mengubah laporan ini sudah lewat (lebih dari ' . \App\Models\AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }
        if (!$isAdmin && $isOwner && !$user->hasAccess('pekerjaan-driver', 'ubah')) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses untuk mengubah kegiatan ini. Hubungi admin.');
        }

        $existingGroup = $pekerjaan->kegiatan()->where('id_kode_a03', $vehicleId)->get();
        if ($existingGroup->isEmpty()) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Data kegiatan kendaraan tersebut tidak ditemukan.');
        }

        $request->validate([
            'id_kode_a03'   => 'required',
            'id_kode_a04'   => 'required|array|min:1',
            'id_kode_a04.*' => 'required|string',
            'ket_kegiatan'  => 'required',
        ], [
            'id_kode_a03.required'  => 'Kendaraan harus dipilih',
            'id_kode_a04.required'  => 'Minimal 1 layanan harus dipilih',
            'ket_kegiatan.required' => 'Keterangan harus diisi',
        ]);

        $urutan = $existingGroup->min('urutan') ?? ($pekerjaan->kegiatan()->max('urutan') + 1);
        $isJalanDinas = $request->boolean('is_jalan_dinas');

        foreach ($existingGroup as $lama) {
            $lama->delete();
        }

        foreach ($request->id_kode_a04 as $idLayanan) {
            KegiatanPekerjaan::create([
                'id_kode'        => $this->generateId('B03', 'b03_dm_kegiatan_pekerjaan'),
                'id_kode_b02'    => $pekerjaan->id_kode,
                'id_kode_a03'    => $request->id_kode_a03,
                'id_kode_a04'    => $idLayanan,
                'ket_kegiatan'   => $request->ket_kegiatan,
                'is_jalan_dinas' => $isJalanDinas,
                'urutan'         => $urutan++,
                'created_by'     => $user->id_kode,
                'updated_by'     => $user->id_kode,
            ]);
        }

        return $this->redirectToLaporan($pekerjaan->id)
            ->with('success', 'Kegiatan berhasil diperbarui.');
    }

    /**
     * Menghapus SATU GRUP kegiatan sekaligus (semua baris kegiatan untuk 1
     * kendaraan). Driver pemilik laporan boleh menghapus kegiatannya sendiri
     * selama masih dalam tempo edit (boleh_edit_laporan); admin/superadmin
     * selalu boleh kapan saja.
     */
    public function destroyKegiatanGroup($id, $vehicleId)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with('absensiDriver')->findOrFail($id);
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        $isOwner = $pekerjaan->absensiDriver->id_kode_a01 === $user->id_kode;
        $bolehRbacHapus = !$user->isDriver() && $user->hasAccess('pekerjaan-driver', 'hapus');

        if (!$isAdmin && !$isOwner && !$bolehRbacHapus) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$isAdmin && $isOwner && !$pekerjaan->absensiDriver->boleh_edit_laporan) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Batas waktu mengubah laporan ini sudah lewat (lebih dari ' . \App\Models\AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }
        if (!$isAdmin && $isOwner && !$user->hasAccess('pekerjaan-driver', 'hapus')) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses untuk menghapus kegiatan ini. Hubungi admin.');
        }

        $existingGroup = $pekerjaan->kegiatan()->where('id_kode_a03', $vehicleId)->get();
        if ($existingGroup->isEmpty()) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Data kegiatan kendaraan tersebut tidak ditemukan.');
        }

        $pekerjaan->kegiatan()->where('id_kode_a03', $vehicleId)->delete();

        // Kendaraan ini sudah tidak dipakai di kegiatan manapun pada laporan
        // ini — data "Kondisi Kendaraan" (odometer, BBM, e-toll, foto, dst)
        // jadi yatim dan harus ikut dihapus supaya tabel ringkasan tetap
        // sinkron dengan daftar kegiatan yang sebenarnya.
        $this->cleanupOrphanKondisiKendaraan($pekerjaan, $vehicleId);

        return $this->redirectToLaporan($pekerjaan->id)
            ->with('success', 'Kegiatan berhasil dihapus.');
    }

    /**
     * Menghapus kegiatan — HANYA admin/superadmin. Driver tidak diberi akses
     * hapus; jika salah input, driver menggunakan fitur edit kegiatan.
     */
    public function destroyKegiatan($id, $kid)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with('absensiDriver')->findOrFail($id);
        $kegiatan  = KegiatanPekerjaan::findOrFail($kid);

        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        // Driver tetap tidak diberi akses hapus (lihat komentar method ini),
        // tapi role lain (IT, monitoring, dll) yang memang diberi permission
        // RBAC 'hapus' pada menu "pekerjaan-driver" boleh.
        $bolehRbacHapus = !$user->isDriver() && $user->hasAccess('pekerjaan-driver', 'hapus');
        if (!$isAdmin && !$bolehRbacHapus) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses untuk menghapus kegiatan. Gunakan fitur edit.');
        }

        $vehicleId = $kegiatan->id_kode_a03;
        $kegiatan->delete();

        // Sama seperti destroyKegiatanGroup: kalau kendaraan ini tidak lagi
        // dipakai di kegiatan lain pada laporan ini, bersihkan juga data
        // kondisi kendaraannya supaya tabel ringkasan match.
        if ($vehicleId) {
            $this->cleanupOrphanKondisiKendaraan($pekerjaan, $vehicleId);
        }

        return $this->redirectToLaporan($pekerjaan->id)
            ->with('success', 'Kegiatan berhasil dihapus.');
    }

    /**
     * Hapus record Kondisi Kendaraan (+ foto-fotonya) untuk 1 kendaraan pada
     * 1 laporan, TAPI hanya kalau kendaraan tsb sudah tidak punya kegiatan
     * lain yang aktif pada laporan yang sama. Dipanggil setelah kegiatan
     * dihapus (destroyKegiatan / destroyKegiatanGroup) supaya tabel
     * "Kondisi Kendaraan" selalu match dengan "Daftar Kegiatan".
     */
    private function cleanupOrphanKondisiKendaraan(PekerjaanDriver $pekerjaan, $vehicleId)
    {
        $masihDipakai = $pekerjaan->kegiatan()->where('id_kode_a03', $vehicleId)->exists();
        if ($masihDipakai) {
            return;
        }

        $kondisi = KondisiKendaraan::where('id_kode_b02', $pekerjaan->id_kode)
            ->where('id_kode_a03', $vehicleId)
            ->first();

        if (!$kondisi) {
            return;
        }

        foreach (['foto_msk_1', 'foto_msk_2', 'foto_msk_3', 'foto_plg_1', 'foto_plg_2', 'foto_plg_3'] as $field) {
            if ($kondisi->{$field}) {
                Storage::disk('public')->delete($kondisi->{$field});
            }
        }

        $kondisi->delete();
    }

    // ─── COMPLETE VIEW ───────────────────────────────────────────────────────

    public function complete_view($id)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with([
                'absensiDriver',
                'kegiatan', 'kegiatan.kendaraan', 'kegiatan.layanan',
                'kondisiKendaraan', 'kondisiKendaraan.kendaraan'
            ])
            ->findOrFail($id);

        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        $isOwner = $pekerjaan->absensiDriver->id_kode_a01 === $user->id_kode;
        $bolehRbacUbah = !$user->isDriver() && $user->hasAccess('pekerjaan-driver', 'ubah');
        if (!$isAdmin && !$isOwner && !$bolehRbacUbah) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$isAdmin && $isOwner && !$pekerjaan->absensiDriver->boleh_edit_laporan) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Batas waktu mengubah laporan ini sudah lewat (lebih dari ' . \App\Models\AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }
        if ($pekerjaan->kegiatan->isEmpty()) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Tambahkan minimal 1 kegiatan sebelum menyelesaikan laporan.');
        }

        // Kendaraan unik dari semua kegiatan (dengan data kendaraan lengkap)
        $kendaraanUnik = $pekerjaan->kegiatan
            ->whereNotNull('id_kode_a03')
            ->pluck('kendaraan')
            ->filter()
            ->unique('id_kode')
            ->values();

        return view('pekerjaan-driver.complete', compact('pekerjaan', 'kendaraanUnik'));
    }

    public function complete(Request $request, $id)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with([
                'absensiDriver',
                'kegiatan', 'kegiatan.kendaraan',
                'kondisiKendaraan'
            ])
            ->findOrFail($id);

        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        $isOwner = $pekerjaan->absensiDriver->id_kode_a01 === $user->id_kode;
        $bolehRbacUbah = !$user->isDriver() && $user->hasAccess('pekerjaan-driver', 'ubah');
        if (!$isAdmin && !$isOwner && !$bolehRbacUbah) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$isAdmin && $isOwner && !$pekerjaan->absensiDriver->boleh_edit_laporan) {
            return $this->redirectToLaporan($pekerjaan->id)
                ->with('error', 'Batas waktu mengubah laporan ini sudah lewat (lebih dari ' . \App\Models\AbsensiDriver::TEMPO_LAPORAN_HARI . ' hari sejak absen pulang). Hubungi admin.');
        }

        // Kendaraan unik dari kegiatan (dengan data kendaraan lengkap, untuk
        // ambil digit_odometer dari master kendaraan)
        $kendaraanUnik = $pekerjaan->kegiatan
            ->whereNotNull('id_kode_a03')
            ->pluck('kendaraan')
            ->filter()
            ->unique('id_kode')
            ->values();
        $kendaraanUnikIds = $kendaraanUnik->pluck('id_kode');

        // Bersihkan nilai saldo E-Toll & Kas dari karakter non-digit (titik
        // ribuan, "Rp", spasi, dll) SEBELUM divalidasi & disimpan — jadi apa
        // pun yang berhasil ditampilkan di form (mis. "200.000" dari format
        // rupiah di JS), yang tersimpan ke DB tetap angka penuh sesuai yang
        // diketik user (200000), bukan terpotong di titik pertama. Ini
        // sengaja tidak mengandalkan JS di sisi browser saja (bisa gagal
        // jalan / di-skip), supaya aman walau JS tidak sempat membersihkan
        // nilainya sebelum form dikirim.
        $kondisiInput = $request->input('kondisi', []);
        foreach ($kondisiInput as $kendId => $fields) {
            if (!is_array($fields)) {
                continue;
            }
            foreach (['saldo_awal_etoll', 'saldo_akhir_etoll', 'saldo_kas_awal', 'saldo_kas_akhir'] as $saldoField) {
                if (array_key_exists($saldoField, $fields) && $fields[$saldoField] !== null && $fields[$saldoField] !== '') {
                    $bersih = preg_replace('/\D/', '', (string) $fields[$saldoField]);
                    $kondisiInput[$kendId][$saldoField] = $bersih === '' ? null : $bersih;
                }
            }
        }
        $request->merge(['kondisi' => $kondisiInput]);

        $fotoFields = ['foto_msk_1', 'foto_msk_2', 'foto_msk_3', 'foto_plg_1', 'foto_plg_2', 'foto_plg_3'];
        $fotoLabels = [
            'foto_msk_1' => 'Kendaraan (awal)', 'foto_msk_2' => 'Saldo E-Toll (awal)', 'foto_msk_3' => 'Odometer (awal)',
            'foto_plg_1' => 'Kendaraan (akhir)', 'foto_plg_2' => 'Saldo E-Toll (akhir)', 'foto_plg_3' => 'Odometer (akhir)',
        ];

        // "Simpan Sementara" vs "Selesaikan Pekerjaan" — draft boleh menyimpan
        // data yang belum lengkap (tidak semua field wajib), laporan TIDAK
        // ditandai selesai (wktu_sel_keg tetap kosong) supaya driver bisa
        // membuka kembali halaman ini nanti untuk melengkapi sisanya.
        $isDraft = $request->input('action') === 'draft';

        // Validasi dinamis per kendaraan
        $rules   = [];
        $messages = [];
        foreach ($kendaraanUnik as $kend) {
            $kendId = $kend->id_kode;
            $digit  = $kend->digit_odometer;
            $existingKondisi = $pekerjaan->kondisiKendaraan->firstWhere('id_kode_a03', $kendId);

            $wajibAtauOpsional = $isDraft ? 'nullable' : 'required';

            $kmRule = $digit
                ? [$wajibAtauOpsional, 'numeric', 'min:0', 'digits:' . $digit]
                : [$wajibAtauOpsional, 'numeric', 'min:0'];

            $rules["kondisi.{$kendId}.km_awal"]  = $kmRule;
            $rules["kondisi.{$kendId}.km_akhir"] = $isDraft
                ? $kmRule
                : array_merge($kmRule, ['gte:kondisi.' . $kendId . '.km_awal']);
            $rules["kondisi.{$kendId}.bbm_awal"]         = $wajibAtauOpsional . '|integer|min:0|max:100';
            $rules["kondisi.{$kendId}.bbm_akhir"]        = $wajibAtauOpsional . '|integer|min:0|max:100';
            $rules["kondisi.{$kendId}.saldo_awal_etoll"] = $wajibAtauOpsional . '|integer|min:0';
            $rules["kondisi.{$kendId}.saldo_akhir_etoll"]= $wajibAtauOpsional . '|integer|min:0';
            $rules["kondisi.{$kendId}.saldo_kas_awal"]   = 'nullable|integer|min:0';
            $rules["kondisi.{$kendId}.saldo_kas_akhir"]  = 'nullable|integer|min:0';
            $rules["kondisi.{$kendId}.kebersihan_awal"]  = $wajibAtauOpsional;
            $rules["kondisi.{$kendId}.kebersihan_akhir"] = $wajibAtauOpsional;

            if ($digit) {
                $messages["kondisi.{$kendId}.km_awal.digits"]  = "Odometer awal {$kend->nopol_kend} harus {$digit} digit.";
                $messages["kondisi.{$kendId}.km_akhir.digits"] = "Odometer akhir {$kend->nopol_kend} harus {$digit} digit.";
            }

            // Dokumentasi foto wajib diisi per kendaraan — kecuali kalau foto
            // tersebut sudah pernah di-upload sebelumnya (edit/ulang simpan),
            // atau kalau ini cuma "Simpan Sementara" (belum wajib lengkap).
            foreach ($fotoFields as $field) {
                $sudahAda = $existingKondisi && !empty($existingKondisi->{$field});
                $wajibFoto = !$isDraft && !$sudahAda;
                $rules["kondisi.{$kendId}.{$field}"] = ($wajibFoto ? 'required' : 'nullable') . '|image|mimes:jpeg,png,jpg|max:5120';
                if ($wajibFoto) {
                    $messages["kondisi.{$kendId}.{$field}.required"] =
                        "Foto {$fotoLabels[$field]} untuk kendaraan {$kend->nopol_kend} wajib diisi.";
                }
            }
        }

        // Validasi data laporan umum
        $rules['wktu_mul_keg_jam']  = $isDraft ? 'nullable|date_format:H:i' : 'required|date_format:H:i';
        $rules['lok_mul_keg']       = 'nullable|string|max:255';
        $rules['wktu_sel_keg_jam']  = $isDraft ? 'nullable|date_format:H:i' : 'required|date_format:H:i';
        $rules['lok_sel_keg']       = 'nullable|string|max:255';
        $rules['catatan_awal_keg']  = 'nullable|string';
        $rules['catatan_akhir_keg'] = 'nullable|string';

        // "Simpan Sementara": semua validasi field DIMATIKAN total — apa pun
        // yang sudah diisi driver (sebagian/tidak konsisten/format salah)
        // tetap boleh disimpan apa adanya, supaya tidak ada kasus tersendat
        // seperti validasi digit odometer dsb saat baru menyimpan sebagian
        // data. Validasi lengkap hanya berlaku saat benar-benar "Selesaikan
        // Pekerjaan".
        if (!$isDraft) {
            $request->validate($rules, $messages);
        }

        DB::beginTransaction();
        try {
            // Simpan / update kondisi per kendaraan
            foreach ($kendaraanUnikIds as $kendId) {
                $data = $request->input("kondisi.{$kendId}", []);

                $photos = [];
                foreach (['foto_msk_1','foto_msk_2','foto_msk_3','foto_plg_1','foto_plg_2','foto_plg_3'] as $f) {
                    if ($request->hasFile("kondisi.{$kendId}.{$f}")) {
                        $photos[$f] = $request->file("kondisi.{$kendId}.{$f}")
                            ->store('kondisi-kendaraan', 'public');
                    }
                }

                // updateOrCreate: 1 record per laporan+kendaraan
                $existing = $pekerjaan->kondisiKendaraan
                    ->firstWhere('id_kode_a03', $kendId);

                if ($existing) {
                    $existing->update(array_merge([
                        'km_awal'           => $data['km_awal'] ?? null,
                        'km_akhir'          => $data['km_akhir'] ?? null,
                        'bbm_awal'          => $data['bbm_awal'] ?? 50,
                        'bbm_akhir'         => $data['bbm_akhir'] ?? 50,
                        'saldo_awal_etoll'  => $data['saldo_awal_etoll'] ?? null,
                        'saldo_akhir_etoll' => $data['saldo_akhir_etoll'] ?? null,
                        'saldo_kas_awal'    => $data['saldo_kas_awal'] ?? null,
                        'saldo_kas_akhir'   => $data['saldo_kas_akhir'] ?? null,
                        'kebersihan_awal'   => $data['kebersihan_awal'] ?? null,
                        'kebersihan_akhir'  => $data['kebersihan_akhir'] ?? null,
                        'catatan_awal'      => $data['catatan_awal'] ?? null,
                        'catatan_akhir'     => $data['catatan_akhir'] ?? null,
                        'updated_by'        => $user->id_kode,
                    ], $photos));
                } else {
                    $idKode = $this->generateId('B04', 'b04_dm_kondisi_kendaraan');
                    KondisiKendaraan::create(array_merge([
                        'id_kode'           => $idKode,
                        'id_kode_b02'       => $pekerjaan->id_kode,
                        'id_kode_a03'       => $kendId,
                        'km_awal'           => $data['km_awal'] ?? null,
                        'km_akhir'          => $data['km_akhir'] ?? null,
                        'bbm_awal'          => $data['bbm_awal'] ?? 50,
                        'bbm_akhir'         => $data['bbm_akhir'] ?? 50,
                        'saldo_awal_etoll'  => $data['saldo_awal_etoll'] ?? null,
                        'saldo_akhir_etoll' => $data['saldo_akhir_etoll'] ?? null,
                        'saldo_kas_awal'    => $data['saldo_kas_awal'] ?? null,
                        'saldo_kas_akhir'   => $data['saldo_kas_akhir'] ?? null,
                        'kebersihan_awal'   => $data['kebersihan_awal'] ?? null,
                        'kebersihan_akhir'  => $data['kebersihan_akhir'] ?? null,
                        'catatan_awal'      => $data['catatan_awal'] ?? null,
                        'catatan_akhir'     => $data['catatan_akhir'] ?? null,
                        'created_by'        => $user->id_kode,
                    ], $photos));
                }
            }

            // Update laporan utama. Untuk "Simpan Sementara" (draft), wktu_sel_keg
            // SENGAJA tidak disentuh sama sekali — supaya laporan tetap berstatus
            // "belum selesai" dan driver bisa buka lagi halaman ini nanti untuk
            // melanjutkan/melengkapi data.
            $dataUpdate = [
                'lok_mul_keg'       => $request->lok_mul_keg,
                'lok_sel_keg'       => $request->lok_sel_keg,
                'catatan_awal_keg'  => $request->catatan_awal_keg,
                'catatan_akhir_keg' => $request->catatan_akhir_keg,
                'updated_by'        => $user->id_kode,
            ];
            // Tanggal kegiatan selalu ikut tanggal absen berangkat — hanya jam
            // yang diambil dari input (lihat gabungTanggalAbsensiDenganJam()).
            // Untuk draft, wktu_sel_keg SENGAJA tetap tidak disentuh sama
            // sekali (perilaku lama dipertahankan persis).
            $tanggalAbsensi = $pekerjaan->absensiDriver->wktu_mul_abs;
            if ($request->filled('wktu_mul_keg_jam')) {
                $dataUpdate['wktu_mul_keg'] = $this->gabungTanggalAbsensiDenganJam($tanggalAbsensi, $request->wktu_mul_keg_jam);
            }
            if (!$isDraft) {
                $dataUpdate['wktu_sel_keg'] = $this->gabungTanggalAbsensiDenganJam($tanggalAbsensi, $request->wktu_sel_keg_jam);
            }
            $pekerjaan->update($dataUpdate);

            // Link publik (tanpa login) untuk dibagikan ke grup — cuma dibuat
            // kalau laporan benar-benar diselesaikan, bukan sekadar draft.
            if (!$isDraft) {
                $pekerjaan->ensureShareToken();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage())->withInput();
        }

        if ($isDraft) {
            return redirect()->route('pekerjaan.complete_view', $pekerjaan->id)
                ->with('success', 'Progres laporan berhasil disimpan sementara. Lanjutkan kapan saja.');
        }

        return $this->redirectToLaporan($pekerjaan->id)
            ->with('success', 'Laporan harian berhasil diselesaikan. Jangan lupa absen pulang!')
            ->with('share_url', $pekerjaan->share_url);
    }

    // ─── PUBLIC SHARE (tanpa login) ──────────────────────────────────────────

    public function publicShow($token)
    {
        $pekerjaan = PekerjaanDriver::with([
                'absensiDriver', 'absensiDriver.user',
                'kegiatan', 'kegiatan.kendaraan', 'kegiatan.layanan',
                'kondisiKendaraan', 'kondisiKendaraan.kendaraan',
            ])
            ->where('share_token', $token)
            ->whereNotNull('wktu_sel_keg')
            ->firstOrFail();

        return view('pekerjaan-driver.public', compact('pekerjaan'));
    }

    // ─── DESTROY ─────────────────────────────────────────────────────────────

    /**
     * Menghapus laporan harian — HANYA admin/superadmin. Driver tidak lagi
     * diberi akses hapus untuk laporan/absensinya sendiri.
     */
    public function destroy($id)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with(['absensiDriver', 'kegiatan', 'kondisiKendaraan'])->findOrFail($id);

        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        // Role lain (IT, monitoring, dll) yang diberi permission RBAC 'hapus'
        // pada menu "pekerjaan-driver" juga boleh menghapus seluruh laporan
        // ini (driver pemilik tetap tidak diberi akses hapus total).
        $bolehRbacHapus = !$user->isDriver() && $user->hasAccess('pekerjaan-driver', 'hapus');
        if (!$isAdmin && !$bolehRbacHapus) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda tidak memiliki akses untuk menghapus laporan ini.');
        }

        // Hapus foto kondisi kendaraan
        foreach ($pekerjaan->kondisiKendaraan as $kondisi) {
            foreach (['foto_msk_1','foto_msk_2','foto_msk_3','foto_plg_1','foto_plg_2','foto_plg_3'] as $f) {
                if ($kondisi->$f) Storage::disk('public')->delete($kondisi->$f);
            }
        }

        // Satu per satu, bukan mass-delete, supaya tercatat di log aktivitas.
        $pekerjaan->kondisiKendaraan()->get()->each->delete();
        $pekerjaan->kegiatan()->get()->each->delete();
        $pekerjaan->delete();

        return redirect()->route('absensi.index')
            ->with('success', 'Laporan harian berhasil dihapus.');
    }
}
