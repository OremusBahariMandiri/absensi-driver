<?php

namespace App\Console\Commands;

use App\Mail\ReminderLaporanPekerjaanMail;
use App\Models\AbsensiDriver;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class IngatkanLaporanPekerjaan extends Command
{
    /**
     * Dijalankan tiap beberapa menit oleh scheduler (lihat app/Console/Kernel.php).
     * Mengecek absensi yang sudah check-out, laporan kegiatannya belum
     * lengkap, dan sudah masuk 6 jam terakhir sebelum batas waktu (tempo
     * laporan = 2 hari sejak check-out). Begitu masuk jendela itu, kirim
     * satu kali email pengingat ke driver yang bersangkutan.
     */
    protected $signature = 'absensi:ingatkan-laporan';

    protected $description = 'Kirim email pengingat ke driver yang belum melengkapi laporan pekerjaan, 6 jam sebelum batas waktu (2 hari sejak check-out)';

    public function handle(): int
    {
        $sekarang = Carbon::now();

        $kandidat = AbsensiDriver::with(['user', 'laporanHarian'])
            ->whereNotNull('wktu_sel_abs')
            ->whereNull('wktu_reminder_laporan_terkirim')
            ->where(function ($q) {
                $q->whereDoesntHave('laporanHarian')
                  ->orWhereHas('laporanHarian', fn ($q2) => $q2->whereNull('wktu_sel_keg'));
            })
            ->get()
            ->filter(function (AbsensiDriver $absensi) use ($sekarang) {
                $batas = $absensi->batas_laporan;
                if (!$batas) {
                    return false;
                }
                // Jendela pengingat: 6 jam terakhir sebelum batas waktu.
                $mulaiJendela = $batas->copy()->subHours(6);

                return $sekarang->greaterThanOrEqualTo($mulaiJendela) && $sekarang->lessThan($batas);
            });

        if ($kandidat->isEmpty()) {
            return self::SUCCESS;
        }

        $terkirim = 0;

        foreach ($kandidat as $absensi) {
            $driver = $absensi->user;

            if (!$driver || !$driver->email) {
                // Tidak ada email yang bisa dikirim, tandai tetap supaya tidak
                // dicek ulang terus-menerus setiap scheduler jalan.
                $absensi->update(['wktu_reminder_laporan_terkirim' => $sekarang]);
                continue;
            }

            try {
                Mail::to($driver->email)->send(new ReminderLaporanPekerjaanMail($driver, $absensi));
                $absensi->update(['wktu_reminder_laporan_terkirim' => $sekarang]);
                $terkirim++;
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim reminder laporan pekerjaan ke {$driver->email}: " . $e->getMessage());
            }
        }

        if ($terkirim > 0) {
            $this->info("Reminder laporan pekerjaan dikirim ke {$terkirim} driver.");
        }

        return self::SUCCESS;
    }
}
