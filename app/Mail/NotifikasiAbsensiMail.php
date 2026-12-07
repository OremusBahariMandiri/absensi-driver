<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NotifikasiAbsensiMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $jenis; // 'checkin' | 'checkout'
    public string $tanggalLabel;

    public function __construct(User $user, string $jenis, string $tanggalLabel)
    {
        $this->user = $user;
        $this->jenis = $jenis;
        $this->tanggalLabel = $tanggalLabel;
    }

    public function build()
    {
        $subject = $this->jenis === 'checkin'
            ? 'Pengingat: Anda belum Check-in — ' . $this->tanggalLabel
            : 'Pengingat: Anda belum Check-out — ' . $this->tanggalLabel;

        return $this->subject($subject)
            ->view('emails.notifikasi-absensi');
    }
}
