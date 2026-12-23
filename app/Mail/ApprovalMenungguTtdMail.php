<?php

namespace App\Mail;

use App\Models\ApprovalTahap;
use App\Models\PengajuanApproval;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Email ke APPROVER (bukan pembuat pengajuan) yang memberi tahu bahwa ada
 * dokumen/pengajuan approval yang sedang menunggu tanda tangan (TTE) dia,
 * dikirim setiap kali sebuah tahap baru menjadi aktif: (1) saat pengajuan
 * pertama kali dibuat (tahap 1), dan (2) saat tahap sebelumnya disetujui
 * sehingga giliran tahap berikutnya (lihat ApprovalController::store() &
 * setuju()).
 */
class ApprovalMenungguTtdMail extends Mailable
{
    use Queueable, SerializesModels;

    public PengajuanApproval $pengajuan;
    public ApprovalTahap $tahap;

    public function __construct(PengajuanApproval $pengajuan, ApprovalTahap $tahap)
    {
        $this->pengajuan = $pengajuan;
        $this->tahap = $tahap;
    }

    public function build()
    {
        $nama = $this->pengajuan->nama_pengajuan ?: $this->pengajuan->id_kode;

        return $this->subject('Menunggu Persetujuan Anda: ' . $nama)
            ->view('emails.approval-menunggu-ttd');
    }
}
