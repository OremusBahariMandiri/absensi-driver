<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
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
    }
}
