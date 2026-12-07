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
                        <td style="background:{{ $jenis === 'checkin' ? '#2563eb' : '#d97706' }}; padding:20px 24px;">
                            <h2 style="margin:0; color:#ffffff; font-size:18px;">
                                @if($jenis === 'checkin')
                                    Pengingat Check-in
                                @else
                                    Pengingat Check-out
                                @endif
                            </h2>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px; color:#1f2937; font-size:14px; line-height:1.6;">
                            <p>Halo <strong>{{ $user->nama_kry }}</strong>,</p>
                            @if($jenis === 'checkin')
                                <p>Sampai saat ini kami belum menerima data <strong>check-in</strong> Anda untuk tanggal <strong>{{ $tanggalLabel }}</strong>.</p>
                                <p>Mohon segera lakukan check-in melalui aplikasi OREVA.</p>
                            @else
                                <p>Anda sudah check-in hari ini, tapi kami belum menerima data <strong>check-out</strong> Anda untuk tanggal <strong>{{ $tanggalLabel }}</strong>.</p>
                                <p>Mohon segera lakukan check-out melalui aplikasi OREVA setelah pekerjaan Anda selesai & Abaikan notifikasi ini jika anda masih melaksanakan pekerjaan.</p>
                            @endif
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
