<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Jalan tiap menit supaya presisi ke jam yang diatur di menu
        // Developer > Notifikasi Absensi (command ini sendiri yang mengecek
        // apakah jam sekarang cocok dengan jam peringatan sebelum kirim apa pun).
        $schedule->command('absensi:kirim-notifikasi')->everyMinute()->withoutOverlapping();

        // Cek tiap 5 menit apakah ada absensi yang sudah masuk jendela 6 jam
        // terakhir sebelum batas waktu laporan pekerjaan (tempo 2 hari sejak
        // check-out), lalu kirim email pengingat satu kali ke driver tsb.
        $schedule->command('absensi:ingatkan-laporan')->everyFiveMinutes()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
