<?php

use App\Http\Controllers\AbsensiDriverController;
use App\Http\Controllers\IzinDriverController;
use App\Http\Controllers\JamLemburController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardDriverController;
use App\Http\Controllers\DriverDashboardController;
use App\Http\Controllers\PekerjaanDriverController;
use App\Http\Controllers\ApprovalController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    // '/' adalah start_url PWA (manifest.json) — kalau user sudah login
    // (termasuk lewat "remember me" / cookie, bukan cuma sesi aktif), jangan
    // tampilkan form login lagi, langsung arahkan ke dashboard masing-masing.
    // Tanpa ini, setiap kali PWA dibuka ulang dari ikon (setelah di-"swipe"/
    // ditutup dari recent apps), user selalu mendarat di sini dan seolah2
    // harus login ulang padahal sesinya sebenarnya masih valid.
    if (Auth::check()) {
        return redirect(Auth::user()->role === 'driver' ? route('dashboarddriver') : route('home'));
    }

    return view('/auth/login');
});

Auth::routes();

// Pintu masuk tambahan dari Portal SSO; login lokal di atas tetap aktif.
// Tanpa middleware guest/auth karena user bisa tiba dalam kondisi apa pun.
Route::get('/sso/callback', [App\Http\Controllers\Auth\SsoCallbackController::class, 'callback'])
    ->name('sso.callback');

// Halaman publik: laporan kegiatan harian driver (tanpa login), dibagikan via link unik.
Route::get('/laporan-publik/{token}', [PekerjaanDriverController::class, 'publicShow'])
    ->name('pekerjaan.public');

// Halaman publik verifikasi TTE/barcode hasil approval (tanpa login), diakses via scan QR.
Route::get('/approval/verifikasi/{kode}', [ApprovalController::class, 'verifikasi'])
    ->name('approval.verifikasi');

// Halaman publik "Bagikan Laporan" (tanpa login, dilindungi kode akses).
Route::get('/approval/bagikan/{token}', [ApprovalController::class, 'shareForm'])
    ->name('approval.share.form');
Route::post('/approval/bagikan/{token}', [ApprovalController::class, 'shareVerify'])
    ->name('approval.share.verify');
Route::get('/approval/bagikan/{token}/laporan', [ApprovalController::class, 'shareReport'])
    ->name('approval.share.report');
Route::get('/approval/bagikan/{token}/laporan/pdf', [ApprovalController::class, 'shareReportPdf'])
    ->name('approval.share.report.pdf');


// Halaman wajib ganti password (akun baru/direset superadmin) — route ini
// sengaja TIDAK diberi middleware 'force.password.change' (hanya 'auth'),
// supaya tidak terjadi redirect loop ke dirinya sendiri.
Route::middleware(['auth'])->group(function () {
    Route::get('/ganti-password-wajib', [App\Http\Controllers\Auth\ForcePasswordController::class, 'show'])->name('password.force');
    Route::post('/ganti-password-wajib', [App\Http\Controllers\Auth\ForcePasswordController::class, 'update'])->name('password.force.update');
});

Route::middleware(['auth', 'force.password.change'])->group(function () {

    //DASHBOARD ROUTE
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/driverdashboard', [DashboardDriverController::class, 'index'])->name('dashboarddriver');
    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

    //USER ROUTE
    // Proteksi tambah/ubah/hapus/detail sudah ditangani di constructor UserController
    // lewat middleware 'check.access:pengguna,...'. (Dulu di sini ada grup route duplikat
    // yang memakai middleware alias 'check.user.access' yang TIDAK pernah terdaftar di
    // Kernel - artinya route itu rusak/dead code dan sudah dihapus supaya tidak membingungkan
    // atau sampai menimpa route resource di atas dengan middleware yang tidak valid.)
    Route::resource('users', App\Http\Controllers\UserController::class);
    Route::post('/users/{user}/test-email', [App\Http\Controllers\UserController::class, 'kirimTestEmail'])->name('users.test-email');

    // User Access Management (legacy, per-user) - Only accessible by superadmin
    Route::middleware(['superadmin'])->group(function () {
        Route::get('/users/{user}/access', [App\Http\Controllers\UserAccessController::class, 'edit'])->name('users.access.edit');
        Route::put('/users/{user}/access', [App\Http\Controllers\UserAccessController::class, 'update'])->name('users.access.update');
    });

    //RBAC: MASTER ROLE & MASTER PERMISSION (menggantikan hak akses per-user di atas)
    Route::resource('roles', App\Http\Controllers\RoleController::class)->parameters(['roles' => 'role']);
    Route::get('/roles/{role}/matrix', [App\Http\Controllers\RolePermissionController::class, 'edit'])->name('roles.matrix.edit');
    Route::put('/roles/{role}/matrix', [App\Http\Controllers\RolePermissionController::class, 'update'])->name('roles.matrix.update');
    Route::resource('permissions', App\Http\Controllers\PermissionController::class)->parameters(['permissions' => 'permission']);

    //LOG AKTIVITAS ROUTE (audit trail: login/logout & seluruh CRUD)
    Route::get('/log-aktivitas', [App\Http\Controllers\ActivityLogController::class, 'index'])->name('log-aktivitas.index');
    Route::get('/log-aktivitas/{log_aktivitas}', [App\Http\Controllers\ActivityLogController::class, 'show'])->name('log-aktivitas.show');

    //KENDARAAN ROUTE
    Route::resource('kendaraan', App\Http\Controllers\KendaraanController::class);
    Route::get('/api/kendaraan/{id}/bbm-info', [App\Http\Controllers\KendaraanController::class, 'bbmInfo'])->name('kendaraan.bbm-info');

    //LAYANAN ROUTE

    //JAM LEMBUR ROUTE
    Route::resource('jam-lembur', JamLemburController::class);
    Route::resource('layanan', App\Http\Controllers\LayananController::class);

    //PENGATURAN SMTP ROUTE (superadmin saja — middleware diterapkan di controller)
    Route::get('/pengaturan-smtp', [App\Http\Controllers\PengaturanSmtpController::class, 'index'])->name('pengaturan-smtp.index');
    Route::put('/pengaturan-smtp', [App\Http\Controllers\PengaturanSmtpController::class, 'update'])->name('pengaturan-smtp.update');
    Route::post('/pengaturan-smtp/test', [App\Http\Controllers\PengaturanSmtpController::class, 'test'])->name('pengaturan-smtp.test');

    Route::get('/pengaturan-notifikasi-absensi', [App\Http\Controllers\PengaturanNotifikasiAbsensiController::class, 'index'])->name('pengaturan-notifikasi-absensi.index');
    Route::put('/pengaturan-notifikasi-absensi', [App\Http\Controllers\PengaturanNotifikasiAbsensiController::class, 'update'])->name('pengaturan-notifikasi-absensi.update');

    //ABSENSI DRIVER ROUTE
    Route::get('/absensi', [AbsensiDriverController::class, 'index'])->name('absensi.index');
    Route::get('/absensi/create', [AbsensiDriverController::class, 'create'])->name('absensi.create');
    Route::get('/absensi/report-bulanan', [AbsensiDriverController::class, 'reportBulanan'])->name('absensi.report.bulanan');
    Route::get('/absensi/report-bulanan/cetak', [AbsensiDriverController::class, 'cetakReportBulanan'])->name('absensi.report.bulanan.cetak');
    Route::get('/absensi/report-bulanan/export-pdf', [AbsensiDriverController::class, 'exportPdfReportBulanan'])->name('absensi.report.bulanan.pdf');

    //PENGAJUAN APPROVAL ROUTE
    Route::get('/approval', [ApprovalController::class, 'index'])->name('approval.index');
    Route::get('/approval/create', [ApprovalController::class, 'create'])->name('approval.create');
    Route::post('/approval', [ApprovalController::class, 'store'])->name('approval.store');
    Route::get('/approval/{id}/edit', [ApprovalController::class, 'edit'])->name('approval.edit');
    Route::put('/approval/{id}', [ApprovalController::class, 'update'])->name('approval.update');
    Route::delete('/approval/{id}', [ApprovalController::class, 'destroy'])->name('approval.destroy');
    Route::get('/approval/{id}', [ApprovalController::class, 'show'])->name('approval.show');
    Route::post('/approval/{id}/tahap/{tahapId}/setuju', [ApprovalController::class, 'setuju'])->name('approval.setuju');
    Route::post('/approval/{id}/tahap/{tahapId}/tolak', [ApprovalController::class, 'tolak'])->name('approval.tolak');
    Route::post('/approval/{id}/bagikan', [ApprovalController::class, 'bagikan'])->name('approval.bagikan');
    Route::get('/absensi/presensi-bulanan', [AbsensiDriverController::class, 'presensiBulanan'])->name('absensi.presensi.bulanan');
    Route::get('/absensi/presensi-bulanan/export', [AbsensiDriverController::class, 'exportPresensiBulanan'])->name('absensi.presensi.bulanan.export');
    Route::post('/absensi', [AbsensiDriverController::class, 'store'])->name('absensi.store');
    Route::post('/izin-tidak-masuk', [IzinDriverController::class, 'store'])->name('izin.store');
    Route::get('/absensi/{id}', [AbsensiDriverController::class, 'show'])->name('absensi.show');
    Route::post('/absensi/{id}/clock-out', [AbsensiDriverController::class, 'clockOut'])->name('absensi.clockOut');
    Route::get('/absensi/{id}/edit', [AbsensiDriverController::class, 'edit'])->name('absensi.edit');
    Route::post('/absensi/{id}/basis-perhitungan', [AbsensiDriverController::class, 'updateBasisPerhitungan'])->name('absensi.basisPerhitungan');
    Route::put('/absensi/{id}', [AbsensiDriverController::class, 'update'])->name('absensi.update');
    Route::get('/absensi-report', [AbsensiDriverController::class, 'report'])->name('absensi.report');
    Route::delete('/absensi/{id}', [AbsensiDriverController::class, 'destroy'])->name('absensi.destroy');

    //PEKERJAAN DRIVER ROUTE
    // Laporan Harian Pekerjaan Driver
    Route::get('/pekerjaan', [PekerjaanDriverController::class, 'index'])->name('pekerjaan.index');
    Route::get('/pekerjaan/create/{absensiId?}', [PekerjaanDriverController::class, 'create'])->name('pekerjaan.create');
    Route::post('/pekerjaan', [PekerjaanDriverController::class, 'store'])->name('pekerjaan.store');
    Route::get('/pekerjaan/{id}', [PekerjaanDriverController::class, 'show'])->name('pekerjaan.show');
    Route::get('/pekerjaan/{id}/edit', [PekerjaanDriverController::class, 'edit'])->name('pekerjaan.edit');
    Route::put('/pekerjaan/{id}', [PekerjaanDriverController::class, 'update'])->name('pekerjaan.update');
    Route::delete('/pekerjaan/{id}', [PekerjaanDriverController::class, 'destroy'])->name('pekerjaan.destroy');
    Route::get('/pekerjaan/{id}/complete', [PekerjaanDriverController::class, 'complete_view'])->name('pekerjaan.complete_view');
    Route::post('/pekerjaan/{id}/complete', [PekerjaanDriverController::class, 'complete'])->name('pekerjaan.complete');
    // Kegiatan di dalam laporan harian
    Route::post('/pekerjaan/{id}/kegiatan', [PekerjaanDriverController::class, 'storeKegiatan'])->name('pekerjaan.kegiatan.store');
    Route::put('/pekerjaan/{id}/kegiatan/{kid}', [PekerjaanDriverController::class, 'updateKegiatan'])->name('pekerjaan.kegiatan.update');
    Route::delete('/pekerjaan/{id}/kegiatan/{kid}', [PekerjaanDriverController::class, 'destroyKegiatan'])->name('pekerjaan.kegiatan.destroy');
    // Aksi digabung per kendaraan (semua baris layanan utk 1 kendaraan sekaligus)
    Route::put('/pekerjaan/{id}/kendaraan/{vehicleId}/kegiatan', [PekerjaanDriverController::class, 'updateKegiatanGroup'])->name('pekerjaan.kegiatan.updateGroup');
    Route::delete('/pekerjaan/{id}/kendaraan/{vehicleId}/kegiatan', [PekerjaanDriverController::class, 'destroyKegiatanGroup'])->name('pekerjaan.kegiatan.destroyGroup');

    //MONITORING DRIVER ROUTE (read-only, menu RBAC terpisah dari 'pengguna'
    //dan 'absensi-driver' supaya management bisa diberi akses lihat saja)
    Route::get('/monitoring-driver', [App\Http\Controllers\MonitoringDriverController::class, 'index'])->name('monitoring-driver.index');
    Route::get('/monitoring-driver/{driver}', [App\Http\Controllers\MonitoringDriverController::class, 'show'])->name('monitoring-driver.show');

    //SETTING ROUTE
    Route::get('/setting', [App\Http\Controllers\SettingController::class, 'index'])->name('setting.index');
    Route::put('/setting/profile', [App\Http\Controllers\SettingController::class, 'updateProfile'])->name('setting.profile');
    Route::put('/setting/password', [App\Http\Controllers\SettingController::class, 'updatePassword'])->name('setting.password');
});
