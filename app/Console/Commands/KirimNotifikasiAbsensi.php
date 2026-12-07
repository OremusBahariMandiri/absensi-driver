<?php

namespace App\Console\Commands;

use App\Mail\NotifikasiAbsensiMail;
use App\Models\AbsensiDriver;
use App\Models\PengaturanNotifikasiAbsensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class KirimNotifikasiAbsensi extends Command
{
    /**
     * Dijalankan tiap menit oleh scheduler (lihat app/Console/Kernel.php).
     * Setiap kali jalan, cek apakah jam saat ini (format H:i) persis sama
     * dengan salah satu jam peringatan yang diatur di menu
     * Developer > Notifikasi Absensi. Kalau cocok, kirim email ke semua
     * driver yang sudah check-in hari ini tapi belum check-out.
     */
    protected $signature = 'absensi:kirim-notifikasi';

    protected $description = 'Kirim email notifikasi otomatis ke driver yang sudah check-in tapi belum check-out, sesuai jam yang diatur di Pengaturan Notifikasi Absensi';

    public function handle(): int
    {
        $pengaturan = PengaturanNotifikasiAbsensi::aktif();

        if (!$pengaturan || !$pengaturan->checkout_aktif) {
            return self::SUCCESS;
        }

        $sekarang    = Carbon::now();
        $jamSekarang = $sekarang->format('H:i');

        if (!$this->jamCocok($jamSekarang, $pengaturan->checkout_peringatan_1, $pengaturan->checkout_peringatan_2)) {
            return self::SUCCESS;
        }

        $this->kirimPeringatanCheckout($sekarang);

        return self::SUCCESS;
    }

    /**
     * Cocokkan jam saat ini (H:i) dengan salah satu dari 2 jam peringatan.
     */
    private function jamCocok(string $jamSekarang, $peringatan1, $peringatan2): bool
    {
        foreach ([$peringatan1, $peringatan2] as $p) {
            if (!$p) {
                continue;
            }
            if (Carbon::parse($p)->format('H:i') === $jamSekarang) {
                return true;
            }
        }

        return false;
    }

    /**
     * Trigger: ada absensi hari ini (wktu_mul_abs = hari ini) yang sudah
     * check-in tapi wktu_sel_abs masih kosong (belum check-out).
     */
    private function kirimPeringatanCheckout(Carbon $sekarang): void
    {
        $belumCheckoutIds = AbsensiDriver::whereBetween('wktu_mul_abs', [
                $sekarang->copy()->startOfDay(),
                $sekarang->copy()->endOfDay(),
            ])
            ->whereNull('wktu_sel_abs')
            ->pluck('id_kode_a01')
            ->unique();

        if ($belumCheckoutIds->isEmpty()) {
            return;
        }

        $drivers = User::where('role', 'driver')
            ->whereNotNull('email')
            ->whereIn('id_kode', $belumCheckoutIds)
            ->get();

        $tanggalLabel = $sekarang->translatedFormat('d F Y');

        foreach ($drivers as $driver) {
            $this->kirimAman($driver, $tanggalLabel);
        }

        $this->info("Notifikasi check-out dikirim ke {$drivers->count()} driver.");
    }

    private function kirimAman(User $driver, string $tanggalLabel): void
    {
        try {
            Mail::to($driver->email)->send(new NotifikasiAbsensiMail($driver, 'checkout', $tanggalLabel));
        } catch (\Throwable $e) {
            Log::warning("Gagal kirim notifikasi check-out ke {$driver->email}: " . $e->getMessage());
        }
    }
}
