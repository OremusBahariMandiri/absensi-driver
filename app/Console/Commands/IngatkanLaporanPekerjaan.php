<?php

namespace App\Console\Commands;

use App\Mail\ReminderLaporanPekerjaanMail;
use App\Models\AbsensiDriver;
use App\Models\PengaturanNotifikasiAbsensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class IngatkanLaporanPekerjaan extends Command
{
    /**
     * Dijalankan tiap beberapa menit oleh scheduler (lihat app/Console/Kernel.php).
     * Mengecek absensi yang sudah check-out, laporan kegiatannya belum
     * lengkap, lalu mengirim 2x email pengingat independen ke driver yang
     * bersangkutan — satu saat masuk jendela "Peringatan 1" (default H-24 jam
     * sebelum batas waktu) dan satu lagi saat masuk jendela "Peringatan 2"
     * (default H-6 jam). Jam H-berapa untuk masing-masing peringatan, dan
     * on/off keseluruhan fitur ini, diatur admin di menu Pengaturan
     * Notifikasi Absensi (lihat PengaturanNotifikasiAbsensiController).
     * Masing-masing dari 2 peringatan itu hanya terkirim 1x per sesi absensi
     * (ditandai wktu_reminder_laporan_1_terkirim / ..._2_terkirim).
     */
    protected $signature = 'absensi:ingatkan-laporan';

    protected $description = 'Kirim 2x email pengingat (H-sekian jam, bisa diatur) ke driver yang belum melengkapi laporan pekerjaan sebelum batas waktu';

    public function handle(): int
    {
        $pengaturan = PengaturanNotifikasiAbsensi::aktif();

        // Default kalau belum pernah disimpan sama sekali: aktif, H-24 & H-6,
        // supaya perilaku lama (selalu aktif) tidak berubah untuk server yang
        // belum sempat buka halaman pengaturan ini.
        if ($pengaturan && !$pengaturan->laporan_aktif) {
            return self::SUCCESS;
        }

        $jam1 = $pengaturan->laporan_peringatan_1_jam ?? 24;
        $jam2 = $pengaturan->laporan_peringatan_2_jam ?? 6;

        $sekarang = Carbon::now();

        $kandidat = AbsensiDriver::with(['user', 'laporanHarian'])
            ->whereNotNull('wktu_sel_abs')
            ->where(function ($q) {
                $q->whereNull('wktu_reminder_laporan_1_terkirim')
                  ->orWhereNull('wktu_reminder_laporan_2_terkirim');
            })
            ->where(function ($q) {
                $q->whereDoesntHave('laporanHarian')
                  ->orWhereHas('laporanHarian', fn ($q2) => $q2->whereNull('wktu_sel_keg'));
            })
            ->get();

        if ($kandidat->isEmpty()) {
            return self::SUCCESS;
        }

        $terkirim = 0;

        foreach ($kandidat as $absensi) {
            $batas = $absensi->batas_laporan;

            // Sudah lewat batas waktu (atau entah kenapa tidak ada batas) —
            // tidak relevan lagi dikirimi pengingat, laporan sudah/akan terkunci.
            if (!$batas || $sekarang->greaterThanOrEqualTo($batas)) {
                continue;
            }

            $driver = $absensi->user;

            if (!$driver || !$driver->email) {
                // Tidak ada email yang bisa dikirim, tandai keduanya supaya
                // tidak dicek ulang terus-menerus setiap scheduler jalan.
                $absensi->wktu_reminder_laporan_1_terkirim ??= $sekarang;
                $absensi->wktu_reminder_laporan_2_terkirim ??= $sekarang;
                $absensi->save();
                continue;
            }

            // Peringatan 1 (H-{$jam1} jam)
            if (!$absensi->wktu_reminder_laporan_1_terkirim
                && $sekarang->greaterThanOrEqualTo($batas->copy()->subHours($jam1))) {
                if ($this->kirimAman($driver, $absensi, 1, $jam1)) {
                    $absensi->wktu_reminder_laporan_1_terkirim = $sekarang;
                    $absensi->save();
                    $terkirim++;
                }
            }

            // Peringatan 2 (H-{$jam2} jam) — independen dari Peringatan 1,
            // supaya tetap terkirim walau Peringatan 1 gagal/terlewat.
            if (!$absensi->wktu_reminder_laporan_2_terkirim
                && $sekarang->greaterThanOrEqualTo($batas->copy()->subHours($jam2))) {
                if ($this->kirimAman($driver, $absensi, 2, $jam2)) {
                    $absensi->wktu_reminder_laporan_2_terkirim = $sekarang;
                    $absensi->save();
                    $terkirim++;
                }
            }
        }

        if ($terkirim > 0) {
            $this->info("Reminder laporan pekerjaan dikirim: {$terkirim} email.");
        }

        return self::SUCCESS;
    }

    private function kirimAman(User $driver, AbsensiDriver $absensi, int $reminderKe, int $jamSebelumDeadline): bool
    {
        try {
            Mail::to($driver->email)->send(new ReminderLaporanPekerjaanMail($driver, $absensi, $reminderKe, $jamSebelumDeadline));
            return true;
        } catch (\Throwable $e) {
            Log::warning("Gagal kirim reminder laporan pekerjaan (peringatan {$reminderKe}) ke {$driver->email}: " . $e->getMessage());
            return false;
        }
    }
}
