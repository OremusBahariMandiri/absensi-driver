<?php

namespace App\Mail;

use App\Models\AbsensiDriver;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReminderLaporanPekerjaanMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $driver;
    public AbsensiDriver $absensi;

    public function __construct(User $driver, AbsensiDriver $absensi)
    {
        $this->driver = $driver;
        $this->absensi = $absensi;
    }

    public function build()
    {
        return $this->subject('Segera Lengkapi Laporan Pekerjaan — Batas Waktu Hampir Habis')
            ->view('emails.reminder-laporan');
    }
}
