<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Failed;
use App\Services\ActivityLogger;
use Carbon\Carbon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Register the check.user.access middleware
        Route::aliasMiddleware('check.user.access', \App\Http\Middleware\CheckUserAccess::class);

        // Register the superadmin middleware
        Route::aliasMiddleware('superadmin', \App\Http\Middleware\SuperadminMiddleware::class);

        // Set default string length for MySQL older than 5.7.7
        Schema::defaultStringLength(191);

        // Set the default timezone to Asia/Jakarta for all Carbon instances
        // This will affect all Carbon::now() and other Carbon time-related functions
        Carbon::setLocale('id');
        date_default_timezone_set('Asia/Jakarta');

        // You can also add this to handle all Carbon instances
        Carbon::macro('toFormattedDatetime', function () {
            return $this->format('d-m-Y H:i:s');
        });

        // Terapkan pengaturan SMTP dari DB (halaman "Pengaturan SMTP") ke
        // config mail runtime — supaya fitur kirim email apa pun nanti
        // (notifikasi otomatis ke email pengguna, dll) otomatis memakai
        // kredensial yang disimpan admin, bukan dari file .env.
        try {
            app(\App\Services\MailConfigurator::class)->terapkanDariDb();
        } catch (\Throwable $e) {
            // Jangan sampai aplikasi down total hanya gara-gara koneksi DB
            // belum siap (mis. saat `php artisan migrate` pertama kali).
        }

        $this->registerActivityLogging();
    }

    /**
     * Daftarkan "audit trail" global: login/logout & seluruh CRUD dicatat
     * otomatis ke tabel a08_dm_log_aktivitas (lihat App\Services\ActivityLogger
     * & App\Models\ActivityLog), tanpa perlu menambahkan kode apa pun di
     * masing-masing controller.
     */
    protected function registerActivityLogging(): void
    {
        // --- Login / logout ---
        Event::listen(Login::class, function (Login $event) {
            app(ActivityLogger::class)->catatAuth('login', $event->user);
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                app(ActivityLogger::class)->catatAuth('logout', $event->user);
            }
        });

        Event::listen(Failed::class, function (Failed $event) {
            $identitas = $event->credentials['nrk_kry'] ?? null;
            app(ActivityLogger::class)->catatAuth('login_gagal', null, $identitas);
        });

        // --- CRUD (create/update/delete) pada seluruh model Eloquent ---
        // Laravel menyiarkan event "eloquent.created: <ClassModel>" dkk. untuk
        // setiap model; dengan wildcard "*" kita menangkap event itu untuk
        // SEMUA model sekaligus, jadi model baru otomatis ikut tercatat.
        Event::listen('eloquent.created: *', function (string $eventName, array $data) {
            app(ActivityLogger::class)->catatModel('create', $data[0] ?? null);
        });

        Event::listen('eloquent.updated: *', function (string $eventName, array $data) {
            app(ActivityLogger::class)->catatModel('update', $data[0] ?? null);
        });

        Event::listen('eloquent.deleted: *', function (string $eventName, array $data) {
            app(ActivityLogger::class)->catatModel('delete', $data[0] ?? null);
        });
    }
}
