<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; background:#f3f4f6; padding:24px; margin:0;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">
                <table role="presentation" width="480" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:8px; overflow:hidden;">
                    <tr>
                        <td style="background:#d97706; padding:20px 24px;">
                            <h2 style="margin:0; color:#ffffff; font-size:18px;">Batas Waktu Laporan Pekerjaan Hampir Habis</h2>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px; color:#1f2937; font-size:14px; line-height:1.6;">
                            <p>Halo <strong>{{ $driver->nama_kry }}</strong>,</p>

                            <p>
                                Anda sudah absen pulang pada
                                <strong>{{ $absensi->wktu_sel_abs->translatedFormat('d F Y, H:i') }}</strong>,
                                tapi laporan pekerjaan untuk sesi tersebut belum dilengkapi.
                            </p>

                            <p>
                                Batas waktu melengkapi laporan adalah
                                <strong>{{ $absensi->batas_laporan->translatedFormat('d F Y, H:i') }}</strong>
                                (kurang dari {{ $jamSebelumDeadline }} jam lagi). Jika lewat dari batas waktu ini,
                                laporan tidak bisa dilengkapi lagi.
                            </p>

                            <p>Mohon segera lengkapi laporan pekerjaan melalui aplikasi OREVA.</p>

                            <p style="margin-top:24px; color:#6b7280; font-size:12px;">
                                Email ini dikirim otomatis oleh sistem OREVA. Mohon tidak membalas email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
