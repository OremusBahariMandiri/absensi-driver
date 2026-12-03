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

class PekerjaanDriverController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth')->except('publicShow');

        // Laporan kegiatan driver dikelola lewat 2 jalur: (1) driver mengisi
        // laporan miliknya sendiri (dibatasi lewat pengecekan kepemilikan data
        // di tiap method, bukan lewat hak akses menu - driver memang sengaja
        // tidak diberi permission menu "pekerjaan-driver"), dan (2) admin/
        // superadmin/role lain yang diberi hak akses menu ini untuk memantau
        // semua laporan. Role di luar itu wajib punya hak akses sesuai operasi.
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
            ];

            $method = $request->route()?->getActionMethod();
            if (array_key_exists($method, $operationByMethod)) {
                if (!$user->hasAccess('pekerjaan-driver', $operationByMethod[$method])) {
                    abort(403, 'Anda tidak memiliki akses ke halaman tersebut.');
                }
            } else {
                // Aksi lain (storeKegiatan, updateKegiatan, destroyKegiatan,
                // complete, complete_view, dll) tidak relevan untuk role
                // non-driver/non-admin, tolak saja.
                abort(403, 'Anda tidak memiliki akses ke halaman tersebut.');
            }

            return $next($request);
        })->except('publicShow');
    }

    // ─── INDEX ───────────────────────────────────────────────────────────────

    public function index()
    {
        $user = Auth::user();
        $role = $user->role;

        if ($role === 'admin' || $role === 'superadmin') {
            $pekerjaanList = PekerjaanDriver::with([
                    'absensiDriver', 'absensiDriver.user', 'kegiatan',
                    'kegiatan.kendaraan', 'kegiatan.layanan', 'kondisiKendaraan'
                ])
                ->orderBy('created_at', 'desc')
                ->get();
        } else {
            $pekerjaanList = PekerjaanDriver::with([
                    'absensiDriver', 'kegiatan',
                    'kegiatan.kendaraan', 'kegiatan.layanan', 'kondisiKendaraan'
                ])
                ->whereHas('absensiDriver', function ($q) use ($user) {
                    $q->where('id_kode_a01', $user->id_kode);
                })
                ->orderBy('created_at', 'desc')
                ->get();
        }

        // Cek laporan hari ini untuk status card
        $activeAbsensi = AbsensiDriver::where('id_kode_a01', $user->id_kode)
            ->whereNull('wktu_sel_abs')
            ->first();

        $laporanHariIni = $activeAbsensi
            ? PekerjaanDriver::where('id_kode_b01', $activeAbsensi->id_kode)->first()
            : null;

        return view('pekerjaan-driver.index', compact('pekerjaanList', 'laporanHariIni', 'activeAbsensi'));
    }

    // ─── CREATE ──────────────────────────────────────────────────────────────

    public function create()
    {
        $user = Auth::user();

        $activeAbsensi = AbsensiDriver::perluLaporan($user->id_kode);

        if (!$activeAbsensi) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda harus melakukan absensi berangkat terlebih dahulu.');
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

        $activeAbsensi = AbsensiDriver::perluLaporan($user->id_kode);

        if (!$activeAbsensi) {
            return redirect()->route('absensi.index')
                ->with('error', 'Anda harus melakukan absensi berangkat terlebih dahulu.');
        }

        if ($activeAbsensi->status_laporan === 'terlambat' && $user->role === 'driver') {
            return redirect()->route('absensi.index')
                ->with('error', 'Batas waktu melengkapi laporan untuk absensi tersebut sudah lewat. Hubungi admin.');
        }

        $existing = PekerjaanDriver::where('id_kode_b01', $activeAbsensi->id_kode)->first();
        if ($existing) {
            return $this->redirectAfterAction($request, $existing->id)
                ->with('info', 'Laporan harian sudah ada.');
        }

        $idKode = $this->generateId('B02', 'b02_dm_pekerjaan_driver');

        $request->validate([
            'wktu_mul_keg' => 'required|date',
        ], ['wktu_mul_keg.required' => 'Waktu mulai harus diisi']);

        $pekerjaan = PekerjaanDriver::create([
            'id_kode'          => $idKode,
            'id_kode_b01'      => $activeAbsensi->id_kode,
            'wktu_mul_keg'     => $request->wktu_mul_keg,
            'lok_mul_keg'      => $request->lok_mul_keg,
            'catatan_awal_keg' => $request->catatan_awal_keg,
            'created_by'       => $user->id_kode,
        ]);

        return $this->redirectAfterAction($request, $pekerjaan->id)
            ->with('success', 'Laporan harian dibuat. Silakan tambahkan kegiatan.');
    }

    /**
     * Setelah membuat laporan / menambah kegiatan, kembalikan ke halaman
     * Absensi (panel "Laporan Kegiatan Hari Ini") jika formulir dikirim dari
     * sana, atau ke halaman detail laporan seperti biasa.
     */
    private function redirectAfterAction(Request $request, $pekerjaanId)
    {
        if ($request->input('redirect_to') === 'absensi') {
            return redirect()->route('absensi.index');
        }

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
        if (!$isAdmin && $pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses untuk mengubah data ini.');
        }
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Laporan sudah selesai dan tidak dapat diubah.');
        }

        return view('pekerjaan-driver.edit', compact('pekerjaan'));
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with('absensiDriver')->findOrFail($id);

        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        if (!$isAdmin && $pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Laporan sudah selesai.');
        }

        $pekerjaan->update([
            'lok_mul_keg'      => $request->lok_mul_keg,
            'catatan_awal_keg' => $request->catatan_awal_keg,
            'updated_by'       => $user->id_kode,
        ]);

        return redirect()->route('pekerjaan.show', $pekerjaan->id)
            ->with('success', 'Laporan berhasil diperbarui.');
    }

    // ─── KEGIATAN: STORE ─────────────────────────────────────────────────────

    public function storeKegiatan(Request $request, $id)
    {
        $user = Auth::user();
        $pekerjaan = PekerjaanDriver::with('absensiDriver')->findOrFail($id);
        $isAdmin = in_array($user->role, ['admin', 'superadmin']);

        if (!$isAdmin && $pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.show', $id)
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.show', $id)
                ->with('error', 'Laporan sudah selesai. Tidak dapat menambah kegiatan.');
        }
        if (!$isAdmin && $pekerjaan->absensiDriver->status_laporan === 'terlambat') {
            return redirect()->route('absensi.index')
                ->with('error', 'Batas waktu melengkapi laporan ini sudah lewat. Hubungi admin.');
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

        $urutan = $pekerjaan->kegiatan()->max('urutan') + 1;
        $idKode = $this->generateId('B03', 'b03_dm_kegiatan_pekerjaan');

        KegiatanPekerjaan::create([
            'id_kode'        => $idKode,
            'id_kode_b02'    => $pekerjaan->id_kode,
            'id_kode_a03'    => $request->id_kode_a03,
            'id_kode_a04'    => $request->id_kode_a04,
            'ket_kegiatan'   => $request->ket_kegiatan,
            'is_jalan_dinas' => $request->boolean('is_jalan_dinas'),
            'urutan'         => $urutan,
            'created_by'     => $user->id_kode,
        ]);

        return $this->redirectAfterAction($request, $id)
            ->with('success', 'Kegiatan berhasil ditambahkan.');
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

        if (!$isAdmin && $pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.show', $id)
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.show', $id)
                ->with('error', 'Laporan sudah selesai. Tidak dapat mengubah kegiatan.');
        }
        if (!$isAdmin && $pekerjaan->absensiDriver->status_laporan === 'terlambat') {
            return redirect()->route('absensi.index')
                ->with('error', 'Batas waktu melengkapi laporan ini sudah lewat. Hubungi admin.');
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

        return $this->redirectAfterAction($request, $id)
            ->with('success', 'Kegiatan berhasil diperbarui.');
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

        if (!in_array($user->role, ['admin', 'superadmin'])) {
            return redirect()->route('pekerjaan.show', $id)
                ->with('error', 'Anda tidak memiliki akses untuk menghapus kegiatan. Gunakan fitur edit.');
        }
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.show', $id)
                ->with('error', 'Laporan sudah selesai.');
        }

        $kegiatan->delete();

        return redirect()->route('pekerjaan.show', $id)
            ->with('success', 'Kegiatan berhasil dihapus.');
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
        if (!$isAdmin && $pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.show', $id)
                ->with('error', 'Laporan sudah selesai.');
        }
        if (!$isAdmin && $pekerjaan->absensiDriver->status_laporan === 'terlambat') {
            return redirect()->route('absensi.index')
                ->with('error', 'Batas waktu melengkapi laporan ini sudah lewat. Hubungi admin.');
        }
        if ($pekerjaan->kegiatan->isEmpty()) {
            return redirect()->route('pekerjaan.show', $id)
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
        if (!$isAdmin && $pekerjaan->absensiDriver->id_kode_a01 !== $user->id_kode) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses.');
        }
        if ($pekerjaan->wktu_sel_keg) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Laporan sudah selesai.');
        }
        if (!$isAdmin && $pekerjaan->absensiDriver->status_laporan === 'terlambat') {
            return redirect()->route('absensi.index')
                ->with('error', 'Batas waktu melengkapi laporan ini sudah lewat. Hubungi admin.');
        }

        // Kendaraan unik dari kegiatan
        $kendaraanUnikIds = $pekerjaan->kegiatan
            ->whereNotNull('id_kode_a03')
            ->pluck('id_kode_a03')
            ->unique()
            ->values();

        // Validasi dinamis per kendaraan
        $rules   = [];
        $messages = [];
        foreach ($kendaraanUnikIds as $kendId) {
            $rules["kondisi.{$kendId}.km_awal"]          = 'required|numeric|min:0';
            $rules["kondisi.{$kendId}.km_akhir"]         = 'required|numeric|gte:kondisi.'.$kendId.'.km_awal';
            $rules["kondisi.{$kendId}.bbm_awal"]         = 'required|integer|min:0|max:100';
            $rules["kondisi.{$kendId}.bbm_akhir"]        = 'required|integer|min:0|max:100';
            $rules["kondisi.{$kendId}.saldo_awal_etoll"] = 'required|numeric|min:0';
            $rules["kondisi.{$kendId}.saldo_akhir_etoll"]= 'required|numeric|min:0';
            $rules["kondisi.{$kendId}.saldo_kas_awal"]   = 'nullable|numeric|min:0';
            $rules["kondisi.{$kendId}.saldo_kas_akhir"]  = 'nullable|numeric|min:0';
            $rules["kondisi.{$kendId}.kebersihan_awal"]  = 'required';
            $rules["kondisi.{$kendId}.kebersihan_akhir"] = 'required';
            $rules["kondisi.{$kendId}.foto_msk_1"]       = 'nullable|image|mimes:jpeg,png,jpg|max:5120';
            $rules["kondisi.{$kendId}.foto_msk_2"]       = 'nullable|image|mimes:jpeg,png,jpg|max:5120';
            $rules["kondisi.{$kendId}.foto_msk_3"]       = 'nullable|image|mimes:jpeg,png,jpg|max:5120';
            $rules["kondisi.{$kendId}.foto_plg_1"]       = 'nullable|image|mimes:jpeg,png,jpg|max:5120';
            $rules["kondisi.{$kendId}.foto_plg_2"]       = 'nullable|image|mimes:jpeg,png,jpg|max:5120';
            $rules["kondisi.{$kendId}.foto_plg_3"]       = 'nullable|image|mimes:jpeg,png,jpg|max:5120';
        }

        // Validasi data laporan umum
        $rules['wktu_sel_keg']     = 'required|date';
        $rules['lok_sel_keg']      = 'nullable|string|max:255';
        $rules['catatan_akhir_keg'] = 'nullable|string';

        $request->validate($rules);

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

            // Update laporan utama: selesai
            $pekerjaan->update([
                'lok_sel_keg'       => $request->lok_sel_keg,
                'catatan_akhir_keg' => $request->catatan_akhir_keg,
                'wktu_sel_keg'      => $request->wktu_sel_keg,
                'updated_by'        => $user->id_kode,
            ]);

            // Buat link publik (tanpa login) untuk dibagikan ke grup
            $pekerjaan->ensureShareToken();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage())->withInput();
        }

        return redirect()->route('pekerjaan.show', $pekerjaan->id)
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
        if (!$isAdmin) {
            return redirect()->route('pekerjaan.index')
                ->with('error', 'Anda tidak memiliki akses untuk menghapus laporan ini.');
        }

        // Hapus foto kondisi kendaraan
        foreach ($pekerjaan->kondisiKendaraan as $kondisi) {
            foreach (['foto_msk_1','foto_msk_2','foto_msk_3','foto_plg_1','foto_plg_2','foto_plg_3'] as $f) {
                if ($kondisi->$f) Storage::disk('public')->delete($kondisi->$f);
            }
        }

        $pekerjaan->kondisiKendaraan()->delete();
        $pekerjaan->kegiatan()->delete();
        $pekerjaan->delete();

        return redirect()->route('pekerjaan.index')
            ->with('success', 'Laporan harian berhasil dihapus.');
    }
}
