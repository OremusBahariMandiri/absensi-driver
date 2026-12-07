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
                        <td style="background:{{ $peristiwa === 'selesai' ? '#16a34a' : ($peristiwa === 'ditolak' ? '#dc2626' : '#2563eb') }}; padding:20px 24px;">
                            <h2 style="margin:0; color:#ffffff; font-size:18px;">
                                @if($peristiwa === 'selesai')
                                    Approval Selesai
                                @elseif($peristiwa === 'ditolak')
                                    Approval Ditolak
                                @else
                                    Progres Approval Baru
                                @endif
                            </h2>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px; color:#1f2937; font-size:14px; line-height:1.6;">
                            <p>Halo,</p>

                            <p>
                                Pengajuan approval <strong>{{ $pengajuan->nama_pengajuan ?: $pengajuan->id_kode }}</strong>
                                untuk driver <strong>{{ $pengajuan->driver->nama_kry ?? '-' }}</strong>
                                periode <strong>{{ optional($pengajuan->periode_awal)->translatedFormat('d M Y') }} &ndash; {{ optional($pengajuan->periode_akhir)->translatedFormat('d M Y') }}</strong>
                                yang Anda buat telah mengalami perubahan status:
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0; border:1px solid #e5e7eb; border-radius:6px;">
                                <tr>
                                    <td style="padding:12px 16px; border-bottom:1px solid #e5e7eb;">
                                        <strong>Tahap:</strong> {{ $tahap->label_jabatan }} ({{ $tahap->approver->nama_kry ?? '-' }})
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px; {{ $peristiwa !== 'selesai' ? 'border-bottom:1px solid #e5e7eb;' : '' }}">
                                        <strong>Status:</strong>
                                        @if($peristiwa === 'ditolak')
                                            <span style="color:#dc2626;">Ditolak</span> &mdash; {{ $tahap->catatan }}
                                        @elseif($peristiwa === 'selesai')
                                            <span style="color:#16a34a;">Disetujui &amp; seluruh tahap approval sudah selesai (ACC)</span>
                                        @else
                                            <span style="color:#2563eb;">Disetujui</span> &mdash; menunggu tahap berikutnya
                                        @endif
                                    </td>
                                </tr>
                                @if($peristiwa !== 'selesai')
                                <tr>
                                    <td style="padding:12px 16px;">
                                        <strong>Progres:</strong> Tahap {{ $pengajuan->tahap_aktif }} dari {{ $pengajuan->tahap->count() }}
                                    </td>
                                </tr>
                                @endif
                            </table>

                            @if($peristiwa === 'selesai')
                                <p>Laporan sudah bisa dibagikan melalui menu <strong>Approval &gt; Bagikan Laporan</strong>.</p>
                            @endif

                            <p style="margin-top:24px; color:#6b7280; font-size:12px;">
                                Email ini dikirim otomatis oleh sistem OREVA karena Anda tercatat sebagai pembuat pengajuan ini. Mohon tidak membalas email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
