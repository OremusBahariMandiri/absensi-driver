<?php

namespace App\Services;

use App\Models\PengaturanSmtp;
use Illuminate\Support\Facades\Schema;

class MailConfigurator
{
    /**
     * Terapkan pengaturan SMTP dari database (a06_dm_pengaturan_smtp) ke
     * config runtime Laravel ('mail.mailers.smtp.*' & 'mail.from.*') —
     * supaya kredensial SMTP dikelola lewat halaman "Pengaturan SMTP",
     * bukan ditulis manual di file .env server.
     *
     * Dipanggil otomatis tiap request lewat AppServiceProvider::boot(), jadi
     * fitur apa pun nanti yang mengirim email (Mail::to(...)->send(...))
     * otomatis memakai pengaturan ini tanpa perlu panggil method ini lagi.
     */
    public function terapkanDariDb(): void
    {
        // Tabel mungkin belum ada (sebelum migrate) — jangan sampai bikin
        // seluruh aplikasi error cuma gara-gara ini.
        if (!Schema::hasTable('a06_dm_pengaturan_smtp')) {
            return;
        }

        $pengaturan = PengaturanSmtp::aktif();

        if ($pengaturan && $pengaturan->apakahLengkap()) {
            $this->terapkan($pengaturan);
        }
    }

    public function terapkan(PengaturanSmtp $pengaturan): void
    {
        config([
            'mail.default'                  => 'smtp',
            'mail.mailers.smtp.transport'   => 'smtp',
            'mail.mailers.smtp.host'        => $pengaturan->smtp_host,
            'mail.mailers.smtp.port'        => $pengaturan->smtp_port,
            'mail.mailers.smtp.encryption'  => $pengaturan->smtp_enkripsi ?: null,
            'mail.mailers.smtp.username'    => $pengaturan->smtp_username,
            'mail.mailers.smtp.password'    => $pengaturan->smtp_password,
            'mail.from.address'             => $pengaturan->email_pengirim,
            'mail.from.name'                => $pengaturan->nama_pengirim,
        ]);
    }
}
