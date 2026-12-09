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

    /** Reminder ke berapa (1 atau 2) & jam-sebelum-deadline yang jadi pemicunya, dipakai untuk subjek & isi email. */
    public int $reminderKe;
    public int $jamSebelumDeadline;

    public function __construct(User $driver, AbsensiDriver $absensi, int $reminderKe = 2, int $jamSebelumDeadline = 6)
    {
        $this->driver = $driver;
        $this->absensi = $absensi;
        $this->reminderKe = $reminderKe;
        $this->jamSebelumDeadline = $jamSebelumDeadline;
    }

    public function build()
    {
        $subject = $this->reminderKe === 1
            ? 'Pengingat: Lengkapi Laporan Pekerjaan (±' . $this->jamSebelumDeadline . ' Jam Lagi)'
            : 'Segera Lengkapi Laporan Pekerjaan — Batas Waktu Hampir Habis (±' . $this->jamSebelumDeadline . ' Jam Lagi)';

        return $this->subject($subject)
            ->view('emails.reminder-laporan');
    }
}
