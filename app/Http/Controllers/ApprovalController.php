<?php

namespace App\Http\Controllers;

use App\Mail\ApprovalMenungguTtdMail;
use App\Mail\ApprovalProgressMail;
use App\Models\AbsensiDriver;
use App\Models\ApprovalTahap;
use App\Models\KegiatanPekerjaan;
use App\Models\KondisiKendaraan;
use App\Models\PekerjaanDriver;
use App\Models\PengajuanApproval;
use App\Models\User;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ApprovalController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth')->except([
            'verifikasi',
            'shareForm',
            'shareVerify',
            'shareReport',
            'shareReportPdf',
        ]);
        $this->middleware('check.access:approval,tambah')->only('create', 'store');
        $this->middleware('check.access:approval,ubah')->only('edit', 'update');
        $this->middleware('check.access:approval,hapus')->only('destroy');
        $this->middleware('check.access:approval,download')->only('bagikan');
    }

    /**
     * Daftar pengajuan approval. Admin/superadmin melihat semua; user lain
     * cuma melihat pengajuan di mana dia driver yang bersangkutan atau
     * sedang/sudah jadi approver di salah satu tahapnya.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = PengajuanApproval::with(['driver', 'tahap.approver'])->latest();

        if (!in_array($user->role, ['admin', 'superadmin'])) {
            $query->where(function ($q) use ($user) {
                $q->where('id_kode_a01', $user->id_kode)
                  ->orWhere('created_by', $user->id_kode)
                  ->orWhereHas('tahap', fn ($t) => $t->where('id_kode_user', $user->id_kode));
            });
        }

        // ===== Pencarian (nama pengajuan / nama driver) =====
        $search = trim((string) $request->get('search'));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pengajuan', 'like', "%{$search}%")
                  ->orWhereHas('driver', fn ($d) => $d->where('nama_kry', 'like', "%{$search}%"));
            });
        }

        // ===== Filter status =====
        $status = $request->get('status');
        if ($status && in_array($status, ['berjalan', 'selesai', 'ditolak'])) {
            $query->where('status', $status);
        }

        // ===== Filter driver =====
        $driverId = $request->get('driver');
        if ($driverId) {
            $query->where('id_kode_a01', $driverId);
        }

        // ===== Filter periode (bulan) =====
        $bulan = $request->get('bulan'); // format: YYYY-MM
        if ($bulan) {
            try {
                $bulanC = \Carbon\Carbon::createFromFormat('Y-m', $bulan);
                $query->whereYear('periode_awal', $bulanC->year)
                      ->whereMonth('periode_awal', $bulanC->month);
            } catch (\Throwable $e) {
                // abaikan filter bulan kalau formatnya tidak valid
            }
        }

        $pengajuan = $query->paginate(15)->withQueryString();

        $drivers = User::where('role', 'driver')->orderBy('nama_kry')->get();

        return view('approval.index', compact('pengajuan', 'drivers'));
    }

    public function create()
    {
        $drivers = User::where('role', 'driver')->orderBy('nama_kry')->get();
        $calonApprover = User::orderBy('nama_kry')->get();

        return view('approval.create', compact('drivers', 'calonApprover'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'nama_pengajuan'               => 'nullable|string|max:255',
            'driver_id'                    => 'required|exists:a01_dm_user,id_kode',
            'bulan'                        => 'nullable|integer|min:1|max:12',
            'tahun'                        => 'nullable|integer|min:2000',
            'start_date'                   => 'nullable|date',
            'end_date'                     => 'nullable|date',
            'approver_ga'                  => 'required|exists:a01_dm_user,id_kode',
            'approver_manajer'             => 'required|exists:a01_dm_user,id_kode',
            'sembunyikan_nominal_driver'   => 'nullable|boolean',
            'sembunyikan_nominal_ga'       => 'nullable|boolean',
            'sembunyikan_nominal_manajer'  => 'nullable|boolean',
        ]);

        // --- Ambil snapshot data laporan dari logika yang sama persis dengan
        //     halaman Upah Presensi Bulanan, supaya angkanya konsisten. ---
        $queryParam = ['driver_id' => $request->driver_id];
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $queryParam['start_date'] = $request->start_date;
            $queryParam['end_date']   = $request->end_date;
        } else {
            $queryParam['bulan'] = $request->bulan ?? now()->month;
            $queryParam['tahun'] = $request->tahun ?? now()->year;
        }

        $fakeRequest = Request::create('/', 'GET', $queryParam);
        $data = app(AbsensiDriverController::class)->buildLaporanBulananData($fakeRequest);

        if (!$data['driver'] || !count($data['rows'])) {
            return back()->withErrors(['driver_id' => 'Tidak ada data absensi untuk driver/periode ini.'])->withInput();
        }

        // Total jam efektif/lembur basis Absensi (dari rows yang sudah dihitung
        // di buildLaporanBulananData) — dipakai untuk ringkasan statistik,
        // terpisah dari basis Kegiatan yang resmi (ada di $data['summary']).
        $totalAbsensiEfektifMenit = collect($data['rows'])->sum('absensi_efektif_menit');
        $totalAbsensiLemburMenit  = collect($data['rows'])->sum('absensi_lembur_menit');

        // Proxy "jumlah izin": hari kerja dalam periode yang TIDAK ada
        // absensi sama sekali (tidak ada sistem cuti/izin terpisah di
        // aplikasi ini, jadi ini pendekatan terdekat yang tersedia).
        $jumlahIzin = collect($data['rows'])
            ->filter(fn ($r) => $r['is_hari_kerja'] && !$r['has_absensi'])
            ->count();

        $statistikKendaraan = $this->hitungStatistikKendaraan(
            $data['driver']->id_kode, $data['periodeAwal'], $data['periodeAkhir']
        );

        $snapshot = [
            'driver_nama'            => $data['driver']->nama_kry,
            'driver_nrk'             => $data['driver']->nrk_kry,
            'periode_awal'           => $data['periodeAwal']->format('Y-m-d'),
            'periode_akhir'          => $data['periodeAkhir']->format('Y-m-d'),
            'rows'                   => $data['rows'],
            'summary'                => $data['summary'],
            'rincian_lembur_per_jam'    => $data['rincianLemburPerJam']->values()->all(),
            'rincian_lembur_hari_libur' => $data['rincianLemburHariLibur']->values()->all(),
            'rincian_jalan_dinas'       => $data['rincianJalanDinas']->values()->all(),

            // Ringkasan statistik tambahan.
            'total_absensi_efektif_menit' => $totalAbsensiEfektifMenit,
            'total_absensi_lembur_menit'  => $totalAbsensiLemburMenit,
            'jumlah_izin'                 => $jumlahIzin,
            'jumlah_jaldis'               => $statistikKendaraan['jumlah_jaldis'],
            'total_km_tempuh'             => $statistikKendaraan['total_km'],
            'total_bbm_terpakai'          => $statistikKendaraan['total_bbm'],
            'total_etoll_terpakai'        => $statistikKendaraan['total_etoll'],
        ];

        DB::beginTransaction();
        try {
            $idPengajuan = $this->generateId('B05', 'b05_dm_pengajuan_approval');

            // Kalau nama pengajuan dikosongkan, buat default otomatis supaya
            // tidak kosong di daftar: "<Nama Driver> - <Periode>".
            $namaPengajuan = trim((string) $request->nama_pengajuan) !== ''
                ? trim($request->nama_pengajuan)
                : $data['driver']->nama_kry . ' - ' . $data['periodeAwal']->translatedFormat('F Y');

            $pengajuan = PengajuanApproval::create([
                'id_kode'        => $idPengajuan,
                'id_kode_a01'    => $data['driver']->id_kode,
                'nama_pengajuan' => $namaPengajuan,
                'periode_awal'   => $data['periodeAwal']->format('Y-m-d'),
                'periode_akhir'  => $data['periodeAkhir']->format('Y-m-d'),
                'data_snapshot'  => $snapshot,
                'status'         => 'berjalan',
                'tahap_aktif'    => 1,
                'created_by'     => $user->id_kode,
            ]);

            $tahapData = [
                [
                    'urutan'               => 1,
                    'label_jabatan'        => 'Driver',
                    'id_kode_user'         => $data['driver']->id_kode,
                    'sembunyikan_nominal'  => $request->boolean('sembunyikan_nominal_driver'),
                ],
                [
                    'urutan'               => 2,
                    'label_jabatan'        => 'General Affair',
                    'id_kode_user'         => $request->approver_ga,
                    'sembunyikan_nominal'  => $request->boolean('sembunyikan_nominal_ga'),
                ],
                [
                    'urutan'               => 3,
                    'label_jabatan'        => 'Manajer Kesekretariatan',
                    'id_kode_user'         => $request->approver_manajer,
                    'sembunyikan_nominal'  => $request->boolean('sembunyikan_nominal_manajer'),
                ],
            ];

            $tahapPertama = null;
            foreach ($tahapData as $t) {
                $tahapBaru = ApprovalTahap::create(array_merge($t, [
                    'id_kode'      => $this->generateId('B06', 'b06_dm_approval_tahap'),
                    'id_pengajuan' => $idPengajuan,
                    'status'       => 'menunggu',
                ]));
                if ($t['urutan'] === 1) {
                    $tahapPertama = $tahapBaru;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['driver_id' => 'Gagal membuat pengajuan: ' . $e->getMessage()])->withInput();
        }

        // Beri tahu approver tahap 1 (Driver) bahwa ada dokumen yang
        // menunggu persetujuan/tanda tangan dia.
        if ($tahapPertama) {
            $this->kirimEmailMenungguTtd($pengajuan->fresh(), $tahapPertama->fresh());
        }

        return redirect()->route('approval.show', $idPengajuan)
            ->with('success', 'Pengajuan approval berhasil dibuat dan dikirim ke Driver.');
    }

    public function edit(string $id)
    {
        $pengajuan = PengajuanApproval::with('tahap')->where('id_kode', $id)->firstOrFail();

        $tahapGa      = $pengajuan->tahap->firstWhere('urutan', 2);
        $tahapManajer = $pengajuan->tahap->firstWhere('urutan', 3);
        $tahapDriver  = $pengajuan->tahap->firstWhere('urutan', 1);

        $calonApprover = User::orderBy('nama_kry')->get();

        return view('approval.edit', compact('pengajuan', 'tahapDriver', 'tahapGa', 'tahapManajer', 'calonApprover'));
    }

    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        $pengajuan = PengajuanApproval::with('tahap')->where('id_kode', $id)->firstOrFail();

        // Kalau sebagian tahap sudah pernah diproses (disetujui/ditolak),
        // simpan dulu supaya setelah data snapshot diperbarui kita tahu
        // approval mana yang harus di-reset (data berubah, jadi TTE lama
        // sudah tidak valid untuk data yang baru).
        $adaTahapTerproses = $pengajuan->tahap->contains(fn ($t) => $t->status !== 'menunggu');

        $request->validate([
            'nama_pengajuan'               => 'nullable|string|max:255',
            'bulan'                        => 'nullable|integer|min:1|max:12',
            'tahun'                        => 'nullable|integer|min:2000',
            'start_date'                   => 'nullable|date',
            'end_date'                     => 'nullable|date',
            'approver_ga'                  => 'required|exists:a01_dm_user,id_kode',
            'approver_manajer'             => 'required|exists:a01_dm_user,id_kode',
            'sembunyikan_nominal_driver'   => 'nullable|boolean',
            'sembunyikan_nominal_ga'       => 'nullable|boolean',
            'sembunyikan_nominal_manajer'  => 'nullable|boolean',
        ]);

        // Driver pengajuan tidak bisa diganti lewat halaman edit — hanya
        // periode, jenis tampilan, dan pengaturan approver/sembunyikan nominal.
        $queryParam = ['driver_id' => $pengajuan->id_kode_a01];
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $queryParam['start_date'] = $request->start_date;
            $queryParam['end_date']   = $request->end_date;
        } else {
            $queryParam['bulan'] = $request->bulan ?? now()->month;
            $queryParam['tahun'] = $request->tahun ?? now()->year;
        }

        $fakeRequest = Request::create('/', 'GET', $queryParam);
        $data = app(AbsensiDriverController::class)->buildLaporanBulananData($fakeRequest);

        if (!$data['driver'] || !count($data['rows'])) {
            return back()->withErrors(['driver_id' => 'Tidak ada data absensi untuk driver/periode ini.'])->withInput();
        }

        $totalAbsensiEfektifMenit = collect($data['rows'])->sum('absensi_efektif_menit');
        $totalAbsensiLemburMenit  = collect($data['rows'])->sum('absensi_lembur_menit');

        $jumlahIzin = collect($data['rows'])
            ->filter(fn ($r) => $r['is_hari_kerja'] && !$r['has_absensi'])
            ->count();

        $statistikKendaraan = $this->hitungStatistikKendaraan(
            $data['driver']->id_kode, $data['periodeAwal'], $data['periodeAkhir']
        );

        $snapshot = [
            'driver_nama'            => $data['driver']->nama_kry,
            'driver_nrk'             => $data['driver']->nrk_kry,
            'periode_awal'           => $data['periodeAwal']->format('Y-m-d'),
            'periode_akhir'          => $data['periodeAkhir']->format('Y-m-d'),
            'rows'                   => $data['rows'],
            'summary'                => $data['summary'],
            'rincian_lembur_per_jam'    => $data['rincianLemburPerJam']->values()->all(),
            'rincian_lembur_hari_libur' => $data['rincianLemburHariLibur']->values()->all(),
            'rincian_jalan_dinas'       => $data['rincianJalanDinas']->values()->all(),
            'total_absensi_efektif_menit' => $totalAbsensiEfektifMenit,
            'total_absensi_lembur_menit'  => $totalAbsensiLemburMenit,
            'jumlah_izin'                 => $jumlahIzin,
            'jumlah_jaldis'               => $statistikKendaraan['jumlah_jaldis'],
            'total_km_tempuh'             => $statistikKendaraan['total_km'],
            'total_bbm_terpakai'          => $statistikKendaraan['total_bbm'],
            'total_etoll_terpakai'        => $statistikKendaraan['total_etoll'],
        ];

        DB::beginTransaction();
        try {
            $namaPengajuan = trim((string) $request->nama_pengajuan) !== ''
                ? trim($request->nama_pengajuan)
                : $pengajuan->nama_pengajuan;

            $pengajuan->update([
                'nama_pengajuan' => $namaPengajuan,
                'periode_awal'   => $data['periodeAwal']->format('Y-m-d'),
                'periode_akhir'  => $data['periodeAkhir']->format('Y-m-d'),
                'data_snapshot'  => $snapshot,
                'updated_by'     => $user->id_kode,
            ]);

            $pengajuan->tahap->firstWhere('urutan', 1)?->update([
                'sembunyikan_nominal' => $request->boolean('sembunyikan_nominal_driver'),
            ]);
            $pengajuan->tahap->firstWhere('urutan', 2)?->update([
                'id_kode_user'        => $request->approver_ga,
                'sembunyikan_nominal' => $request->boolean('sembunyikan_nominal_ga'),
            ]);
            $pengajuan->tahap->firstWhere('urutan', 3)?->update([
                'id_kode_user'        => $request->approver_manajer,
                'sembunyikan_nominal' => $request->boolean('sembunyikan_nominal_manajer'),
            ]);

            // Kalau sebelumnya sudah ada tahap yang disetujui/ditolak, data
            // yang baru saja diperbarui ini sudah beda dengan yang dulu
            // mereka setujui — reset semua tahap balik ke "menunggu" (TTE &
            // catatan lama dihapus) supaya approval berjalan ulang dari
            // Driver untuk data yang sudah diperbarui ini.
            if ($adaTahapTerproses) {
                // Update SATU PER SATU (bukan mass-update query builder)
                // supaya reset status approval ini tetap memicu event
                // Eloquent dan tercatat di log aktivitas.
                $pengajuan->tahap()->get()->each(function ($t) {
                    $t->update([
                        'status'          => 'menunggu',
                        'kode_verifikasi' => null,
                        'waktu_aksi'      => null,
                        'catatan'         => null,
                    ]);
                });
                $pengajuan->update(['status' => 'berjalan', 'tahap_aktif' => 1]);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['driver_id' => 'Gagal memperbarui pengajuan: ' . $e->getMessage()])->withInput();
        }

        return redirect()->route('approval.show', $id)
            ->with('success', $adaTahapTerproses
                ? 'Pengajuan approval berhasil diperbarui. Karena data berubah, approval yang sudah diproses sebelumnya di-reset dan berjalan ulang dari Driver.'
                : 'Pengajuan approval berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $pengajuan = PengajuanApproval::with('tahap')->where('id_kode', $id)->firstOrFail();

        $pengajuan->delete(); // tahap ikut terhapus (FK cascade), termasuk TTE yang sudah terbit

        return redirect()->route('approval.index')
            ->with('success', 'Pengajuan approval berhasil dihapus.');
    }

    public function show(string $id)
    {
        $pengajuan = PengajuanApproval::with(['driver', 'tahap.approver'])->where('id_kode', $id)->firstOrFail();
        $user = Auth::user();

        $isAdmin = in_array($user->role, ['admin', 'superadmin']);
        $tahapSaya = $pengajuan->tahap->firstWhere('id_kode_user', $user->id_kode);

        // Kalau tahap milik user yang login menandai "sembunyikan nominal",
        // semua nominal (kolom Upah Lembur/Upah Dinas & section Perhitungan
        // Lembur/Jalan Dinas) disembunyikan total dari tampilan dia —
        // berlaku untuk siapa pun approver-nya, termasuk kalau kebetulan
        // role-nya admin/superadmin (yang menilai cuma tahap dia, bukan
        // haknya sebagai admin).
        $sembunyikanNominal = $tahapSaya && $tahapSaya->sembunyikan_nominal;

        $bisaAksi = $tahapSaya
            && $tahapSaya->status === 'menunggu'
            && $tahapSaya->urutan === $pengajuan->tahap_aktif
            && $pengajuan->status === 'berjalan';

        return view('approval.show', compact('pengajuan', 'tahapSaya', 'sembunyikanNominal', 'bisaAksi', 'isAdmin'));
    }

    public function setuju(Request $request, string $id, string $tahapId)
    {
        $pengajuan = PengajuanApproval::where('id_kode', $id)->firstOrFail();
        $tahap = ApprovalTahap::where('id_kode', $tahapId)->where('id_pengajuan', $id)->firstOrFail();
        $user = Auth::user();

        if ($tahap->id_kode_user !== $user->id_kode) {
            abort(403, 'Anda bukan approver pada tahap ini.');
        }
        if ($pengajuan->status !== 'berjalan' || $tahap->status !== 'menunggu' || $tahap->urutan !== $pengajuan->tahap_aktif) {
            return back()->withErrors(['approval' => 'Tahap ini belum bisa diproses (menunggu tahap sebelumnya, atau sudah selesai).']);
        }

        // Generate kode verifikasi unik untuk TTE/barcode tahap ini.
        do {
            $kode = 'TTE-' . strtoupper(Str::random(8));
        } while (ApprovalTahap::where('kode_verifikasi', $kode)->exists());

        $tahap->update([
            'status'          => 'disetujui',
            'kode_verifikasi' => $kode,
            'waktu_aksi'      => now(),
        ]);

        $tahapBerikutnya = $pengajuan->tahap()->where('urutan', $pengajuan->tahap_aktif + 1)->first();
        if ($tahapBerikutnya) {
            $pengajuan->update(['tahap_aktif' => $pengajuan->tahap_aktif + 1]);
        } else {
            $pengajuan->update(['status' => 'selesai']);
        }

        $this->kirimEmailProgresApproval($pengajuan->fresh(), $tahap->fresh(), $tahapBerikutnya ? 'disetujui' : 'selesai');

        // Tahap berikutnya baru jadi aktif — beri tahu approver-nya bahwa
        // ada dokumen yang sekarang menunggu persetujuan/tanda tangan dia.
        if ($tahapBerikutnya) {
            $this->kirimEmailMenungguTtd($pengajuan->fresh(), $tahapBerikutnya->fresh());
        }

        return back()->with('success', 'Approval berhasil disetujui. Kode TTE: ' . $kode);
    }

    public function tolak(Request $request, string $id, string $tahapId)
    {
        $request->validate(['catatan' => 'required|string|max:500']);

        $pengajuan = PengajuanApproval::where('id_kode', $id)->firstOrFail();
        $tahap = ApprovalTahap::where('id_kode', $tahapId)->where('id_pengajuan', $id)->firstOrFail();
        $user = Auth::user();

        if ($tahap->id_kode_user !== $user->id_kode) {
            abort(403, 'Anda bukan approver pada tahap ini.');
        }
        if ($pengajuan->status !== 'berjalan' || $tahap->status !== 'menunggu' || $tahap->urutan !== $pengajuan->tahap_aktif) {
            return back()->withErrors(['approval' => 'Tahap ini belum bisa diproses.']);
        }

        $tahap->update([
            'status'     => 'ditolak',
            'catatan'    => $request->catatan,
            'waktu_aksi' => now(),
        ]);
        $pengajuan->update(['status' => 'ditolak']);

        $this->kirimEmailProgresApproval($pengajuan->fresh(), $tahap->fresh(), 'ditolak');

        return back()->with('success', 'Pengajuan ditolak pada tahap ' . $tahap->label_jabatan . '.');
    }

    /**
     * Kirim email progres approval ke pembuat pengajuan (created_by) setiap
     * ada tahap yang diproses (disetujui/ditolak), serta saat seluruh tahap
     * sudah selesai (ACC semua). Gagal kirim tidak boleh mengganggu alur
     * approval, jadi dibungkus try/catch dan cukup dicatat ke log.
     */
    private function kirimEmailProgresApproval(PengajuanApproval $pengajuan, ApprovalTahap $tahap, string $peristiwa): void
    {
        if (!$pengajuan->created_by) {
            return;
        }

        $pembuat = User::where('id_kode', $pengajuan->created_by)->first();

        if (!$pembuat || !$pembuat->email) {
            return;
        }

        try {
            Mail::to($pembuat->email)->send(new ApprovalProgressMail($pengajuan, $tahap, $peristiwa));
        } catch (\Throwable $e) {
            Log::warning("Gagal kirim email progres approval ke {$pembuat->email}: " . $e->getMessage());
        }
    }

    /**
     * Email ke APPROVER tahap yang baru saja menjadi aktif (dipanggil saat
     * pengajuan baru dibuat, dan saat tahap sebelumnya disetujui sehingga
     * tahap berikutnya jadi aktif) — supaya approver tahu ada dokumen yang
     * menunggu tanda tangan/persetujuan dia, tanpa harus cek manual.
     */
    private function kirimEmailMenungguTtd(PengajuanApproval $pengajuan, ApprovalTahap $tahap): void
    {
        $approver = $tahap->approver;

        if (!$approver || !$approver->email) {
            return;
        }

        try {
            Mail::to($approver->email)->send(new ApprovalMenungguTtdMail($pengajuan, $tahap));
        } catch (\Throwable $e) {
            Log::warning("Gagal kirim email menunggu TTD ke {$approver->email}: " . $e->getMessage());
        }
    }

    /**
     * Halaman publik (tanpa login) untuk verifikasi hasil scan barcode/QR TTE.
     */
    /**
     * Hitung total jarak tempuh (odometer) & pemakaian BBM dari seluruh
     * laporan kegiatan driver pada periode tsb (tabel b04_dm_kondisi_kendaraan,
     * relasi ke b02_dm_pekerjaan_driver -> b01_dm_absensi_driver), serta
     * jumlah kegiatan yang ditandai Jalan Dinas (b03_dm_kegiatan_pekerjaan).
     */
    private function hitungStatistikKendaraan(string $idDriver, $periodeAwal, $periodeAkhir): array
    {
        $absensiIds = AbsensiDriver::where('id_kode_a01', $idDriver)
            ->whereBetween('wktu_mul_abs', [
                $periodeAwal->copy()->startOfDay(),
                $periodeAkhir->copy()->endOfDay(),
            ])
            ->pluck('id_kode');

        $pekerjaanIds = PekerjaanDriver::whereIn('id_kode_b01', $absensiIds)->pluck('id_kode');

        $totalKm = KondisiKendaraan::whereIn('id_kode_b02', $pekerjaanIds)
            ->whereNotNull('km_awal')->whereNotNull('km_akhir')
            ->get()
            ->sum(fn ($k) => max(0, (float) $k->km_akhir - (float) $k->km_awal));

        $totalBbm = KondisiKendaraan::whereIn('id_kode_b02', $pekerjaanIds)
            ->get()
            ->sum(fn ($k) => max(0, (int) ($k->bbm_awal ?? 0) - (int) ($k->bbm_akhir ?? 0)));

        // Total pemakaian e-toll = selisih saldo awal - saldo akhir (saldo
        // berkurang seiring pemakaian), dijumlahkan dari seluruh laporan
        // kondisi kendaraan pada periode tsb.
        $totalEtoll = KondisiKendaraan::whereIn('id_kode_b02', $pekerjaanIds)
            ->whereNotNull('saldo_awal_etoll')->whereNotNull('saldo_akhir_etoll')
            ->get()
            ->sum(fn ($k) => max(0, (float) $k->saldo_awal_etoll - (float) $k->saldo_akhir_etoll));

        $jumlahJaldis = KegiatanPekerjaan::whereIn('id_kode_b02', $pekerjaanIds)
            ->where('is_jalan_dinas', true)
            ->count();

        return [
            'total_km'      => round($totalKm, 1),
            'total_bbm'     => $totalBbm,
            'total_etoll'   => round($totalEtoll, 0),
            'jumlah_jaldis' => $jumlahJaldis,
        ];
    }

    public function verifikasi(string $kode)
    {
        $tahap = ApprovalTahap::with(['approver', 'pengajuan.driver'])
            ->where('kode_verifikasi', $kode)
            ->where('status', 'disetujui')
            ->first();

        return view('approval.verifikasi', compact('tahap', 'kode'));
    }

    /**
     * Buat (atau perbarui) link + kode akses untuk "Bagikan Laporan" — hanya
     * untuk pengajuan yang approval-nya sudah selesai (semua tahap ACC).
     * Link publik dilindungi kode akses 6 digit supaya tidak sembarang orang
     * yang punya link bisa langsung lihat data upah.
     */
    public function bagikan(Request $request, string $id)
    {
        $pengajuan = PengajuanApproval::where('id_kode', $id)->firstOrFail();

        if ($pengajuan->status !== 'selesai') {
            return back()->withErrors(['share' => 'Laporan baru bisa dibagikan setelah semua tahap approval selesai (ACC).']);
        }

        $regenerate = $request->boolean('regenerate');

        if (!$pengajuan->share_token || $regenerate) {
            do {
                $token = Str::random(40);
            } while (PengajuanApproval::where('share_token', $token)->exists());

            $pengajuan->update([
                'share_token'      => $token,
                'share_kode_akses' => (string) random_int(100000, 999999),
            ]);
        }

        return redirect()->route('approval.show', $id)->with('share_info', [
            'link' => route('approval.share.form', $pengajuan->share_token),
            'kode' => $pengajuan->share_kode_akses,
        ]);
    }

    /**
     * Halaman publik (tanpa login): form masukkan kode akses sebelum bisa
     * melihat laporan yang dibagikan.
     */
    public function shareForm(string $token)
    {
        $pengajuan = PengajuanApproval::where('share_token', $token)->firstOrFail();

        if ($pengajuan->status !== 'selesai') {
            abort(404);
        }

        return view('approval.share-form', compact('pengajuan', 'token'));
    }

    public function shareVerify(Request $request, string $token)
    {
        $pengajuan = PengajuanApproval::where('share_token', $token)->firstOrFail();

        $request->validate(['kode_akses' => 'required|string']);

        if ($request->kode_akses !== $pengajuan->share_kode_akses) {
            return back()->withErrors(['kode_akses' => 'Kode akses salah. Coba lagi.']);
        }

        session(["approval_share_ok_{$token}" => true]);

        return redirect()->route('approval.share.report', $token);
    }

    /**
     * Laporan lengkap publik — semua data (upah, jenis Absensi & Kegiatan,
     * TTE tiap tahap) ditampilkan utuh tanpa pembatasan sembunyikan nominal,
     * supaya atasan yang menerima link bisa melihat laporan apa adanya.
     */
    public function shareReport(string $token)
    {
        if (!session("approval_share_ok_{$token}")) {
            return redirect()->route('approval.share.form', $token);
        }

        $pengajuan = PengajuanApproval::with(['driver', 'tahap.approver'])
            ->where('share_token', $token)
            ->firstOrFail();

        if ($pengajuan->status !== 'selesai') {
            abort(404);
        }

        return view('approval.share-report', compact('pengajuan', 'token'));
    }

    /**
     * Unduh laporan yang dibagikan sebagai PDF formal (kop surat, tabel presensi
     * lengkap, rincian lembur/jalan dinas, dan status TTE tiap tahap) memakai
     * barryvdh/laravel-dompdf, supaya hasilnya rapi untuk diarsipkan/dicetak.
     */
    public function shareReportPdf(string $token)
    {
        if (!session("approval_share_ok_{$token}")) {
            return redirect()->route('approval.share.form', $token);
        }

        $pengajuan = PengajuanApproval::with(['driver', 'tahap.approver'])
            ->where('share_token', $token)
            ->firstOrFail();

        if ($pengajuan->status !== 'selesai') {
            abort(404);
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('approval.share-report-pdf', compact('pengajuan'))
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'isRemoteEnabled'      => true,
                'isHtml5ParserEnabled' => true,
                'defaultFont'          => 'DejaVu Sans',
            ]);

        $namaFile = 'Laporan-Approval-' . \Illuminate\Support\Str::slug($pengajuan->nama_pengajuan ?: ($pengajuan->driver->nama_kry ?? $pengajuan->id_kode)) . '.pdf';

        return $pdf->download($namaFile);
    }
}
