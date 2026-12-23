<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; background:#f3f4f6; padding:24px; margin:0;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">
                <table role="presentation" width="520" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:8px; overflow:hidden;">
                    <tr>
                        <td style="background:#d97706; padding:20px 24px;">
                            <h2 style="margin:0; color:#ffffff; font-size:18px;">Menunggu Persetujuan Anda</h2>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px; color:#1f2937; font-size:14px; line-height:1.6;">
                            <p>Halo {{ $tahap->approver->nama_kry ?? '' }},</p>

                            <p>
                                Ada pengajuan approval <strong>{{ $pengajuan->nama_pengajuan ?: $pengajuan->id_kode }}</strong>
                                untuk driver <strong>{{ $pengajuan->driver->nama_kry ?? '-' }}</strong>
                                periode <strong>{{ optional($pengajuan->periode_awal)->translatedFormat('d M Y') }} &ndash; {{ optional($pengajuan->periode_akhir)->translatedFormat('d M Y') }}</strong>
                                yang sedang <strong>menunggu persetujuan/tanda tangan Anda</strong> sebagai
                                <strong>{{ $tahap->label_jabatan }}</strong> (tahap {{ $tahap->urutan }} dari {{ $pengajuan->tahap->count() }}).
                            </p>

                            <p style="margin:24px 0; text-align:center;">
                                <a href="{{ route('approval.show', $pengajuan->id_kode) }}"
                                    style="display:inline-block; background:#2563eb; color:#ffffff; text-decoration:none; padding:10px 20px; border-radius:6px; font-weight:600;">
                                    Buka &amp; Proses Pengajuan
                                </a>
                            </p>

                            <p style="margin-top:24px; color:#6b7280; font-size:12px;">
                                Email ini dikirim otomatis oleh sistem OREVA karena Anda tercatat sebagai approver pada tahap ini. Mohon tidak membalas email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
