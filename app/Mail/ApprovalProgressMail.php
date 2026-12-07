<?php

namespace App\Mail;

use App\Models\ApprovalTahap;
use App\Models\PengajuanApproval;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ApprovalProgressMail extends Mailable
{
    use Queueable, SerializesModels;

    public PengajuanApproval $pengajuan;
    public ApprovalTahap $tahap;

    /** 'disetujui' | 'selesai' | 'ditolak' */
    public string $peristiwa;

    public function __construct(PengajuanApproval $pengajuan, ApprovalTahap $tahap, string $peristiwa)
    {
        $this->pengajuan = $pengajuan;
        $this->tahap = $tahap;
        $this->peristiwa = $peristiwa;
    }

    public function build()
    {
        $nama = $this->pengajuan->nama_pengajuan ?: $this->pengajuan->id_kode;

        $subject = match ($this->peristiwa) {
            'selesai'  => 'Approval Selesai: ' . $nama,
            'ditolak'  => 'Approval Ditolak: ' . $nama,
            default    => 'Progres Approval: ' . $nama,
        };

        return $this->subject($subject)
            ->view('emails.approval-progress');
    }
}
