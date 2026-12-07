<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Deteksi hari libur nasional / cuti bersama lewat API publik kalender
 * Indonesia (tidak ada master data manual, murni referensi tanggal merah
 * resmi tahun berjalan). Dipakai untuk menentukan apakah perlu kirim
 * notifikasi check-in (hari libur nasional = tidak perlu check-in).
 *
 * Hasil di-cache per tahun selama 1 hari supaya tidak memanggil API
 * berkali-kali (command notifikasi jalan tiap menit).
 */
class KalenderLiburService
{
    private const API_URL = 'https://api-harilibur.vercel.app/api';

    public function isHariLibur(Carbon $tanggal): bool
    {
        $daftarLibur = $this->ambilDaftarLibur((int) $tanggal->format('Y'));

        return in_array($tanggal->format('Y-m-d'), $daftarLibur, true);
    }

    /**
     * @return string[] daftar tanggal "Y-m-d" yang merupakan hari libur
     *                   nasional / cuti bersama di tahun tsb.
     */
    private function ambilDaftarLibur(int $tahun): array
    {
        return Cache::remember("hari-libur-nasional-{$tahun}", now()->addDay(), function () use ($tahun) {
            try {
                $response = Http::timeout(5)->get(self::API_URL, ['year' => $tahun]);

                if ($response->successful()) {
                    return collect($response->json())
                        ->pluck('tanggal')
                        ->filter()
                        ->values()
                        ->all();
                }

                Log::warning("Gagal ambil kalender hari libur nasional tahun {$tahun}: HTTP " . $response->status());
            } catch (\Throwable $e) {
                Log::warning("Gagal ambil kalender hari libur nasional tahun {$tahun}: " . $e->getMessage());
            }

            // Kalau API gagal/down, anggap tidak ada data libur (lebih aman
            // supaya notifikasi tetap terkirim normal daripada diam-diam
            // skip karena asumsi libur yang salah).
            return [];
        });
    }
}
