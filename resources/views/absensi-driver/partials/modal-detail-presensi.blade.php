{{--
    Partial: Modal Detail Presensi per hari.
    Dipakai bersama oleh presensi-bulanan.blade.php & report-bulanan.blade.php
    supaya layout & style selalu konsisten (meniru style halaman
    Absensi Driver / Laporan Pekerjaan: ad-section, ad-stat-row, chip, dsb).

    Variabel yang wajib dikirim via @include:
    - $row       : array baris laporan (dari buildLaporanBulananData)
    - $i         : index baris, dipakai untuk id modal unik per halaman
    - $showUpah  : (opsional, default false) tampilkan stat Upah Lembur & Upah Dinas
--}}
@php
    $showUpah = $showUpah ?? false;
    $fmtJamModal = fn ($menit) => $menit > 0
        ? sprintf('%dj %02dm', intdiv($menit, 60), $menit % 60)
        : '00.00';
    $mapsUrl = fn ($lok) => $lok ? "https://www.google.com/maps?q={$lok['lat']},{$lok['lng']}" : null;

    $sesiList = [[
        'label' => 'Sesi Utama', 'chip' => 'chip-blue', 'icon' => 'fa-fingerprint',
        'masuk' => $row['absensi_masuk'], 'pulang' => $row['absensi_pulang'],
        'foto_masuk' => $row['absensi_foto_masuk'], 'foto_pulang' => $row['absensi_foto_pulang'],
        'lokasi_masuk' => $row['absensi_lokasi_masuk'], 'lokasi_pulang' => $row['absensi_lokasi_pulang'],
        'keg_mulai' => $row['kegiatan_mulai'], 'keg_selesai' => $row['kegiatan_selesai'],
        'laporan' => $row['laporan_pekerjaan'], 'keterangan' => $row['keterangan'],
    ]];
    if ($row['has_absensi_tambahan']) {
        $sesiList[] = [
            'label' => 'Sesi Tambahan', 'chip' => 'chip-teal', 'icon' => 'fa-fingerprint',
            'masuk' => $row['abs_tambahan_masuk'], 'pulang' => $row['abs_tambahan_pulang'],
            'foto_masuk' => $row['abs_tambahan_foto_masuk'], 'foto_pulang' => $row['abs_tambahan_foto_pulang'],
            'lokasi_masuk' => $row['abs_tambahan_lokasi_masuk'], 'lokasi_pulang' => $row['abs_tambahan_lokasi_pulang'],
            'keg_mulai' => $row['keg_tambahan_mulai'], 'keg_selesai' => $row['keg_tambahan_selesai'],
            'laporan' => $row['tambahan_laporan_pekerjaan'], 'keterangan' => $row['keterangan_tambahan'],
        ];
    }
@endphp
<div class="modal fade" id="detailHari{{ $i }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#1a56db,#2563eb);color:#fff">
                <h6 class="modal-title d-flex align-items-center gap-2 mb-0">
                    <i class="fas fa-calendar-day"></i>
                    {{ $row['tanggal'] }} &middot; {{ $row['hari'] }}
                    @if($row['is_hari_libur_nasional'])
                        <span class="badge text-bg-light text-success ms-1">Libur Nasional</span>
                    @endif
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @if(!$row['has_absensi'] && $row['is_izin'])
                    <div class="detail-note-box">
                        <i class="fas fa-circle-exclamation text-warning me-1"></i>
                        <strong>Izin:</strong> {{ $row['izin_alasan'] }}
                    </div>
                @else
                    {{-- ===== Ringkasan (berlaku 1 hari, lintas sesi) ===== --}}
                    <div class="ad-section mb-3">
                        <div class="ad-section-header">
                            <h2><i class="fas fa-scale-balanced me-1"></i>Ringkasan Hari Ini</h2>
                            <span class="basis-pill">Verifikasi: {{ ucfirst($row['basis_perhitungan']) }}</span>
                        </div>
                        <div class="ad-stat-row">
                            <div class="ad-stat-tile">
                                <div class="ad-stat-label">Jam Efektif</div>
                                <div class="ad-stat-value">{{ $fmtJamModal($row['efektif_resmi_menit']) }}</div>
                            </div>
                            <div class="ad-stat-tile">
                                <div class="ad-stat-label">Jam Lembur</div>
                                <div class="ad-stat-value">{{ $fmtJamModal($row['lembur_resmi_menit']) }}</div>
                            </div>
                            <div class="ad-stat-tile">
                                <div class="ad-stat-label">Total Jam</div>
                                <div class="ad-stat-value">{{ $fmtJamModal($row['efektif_resmi_menit'] + $row['lembur_resmi_menit']) }}</div>
                            </div>
                            @if($showUpah)
                            <div class="ad-stat-tile">
                                <div class="ad-stat-label">Upah Lembur</div>
                                <div class="ad-stat-value">Rp {{ number_format($row['upah_resmi'], 0, ',', '.') }}</div>
                            </div>
                            <div class="ad-stat-tile">
                                <div class="ad-stat-label">Upah Dinas</div>
                                <div class="ad-stat-value">Rp {{ number_format($row['upah_dinas'], 0, ',', '.') }}</div>
                            </div>
                            @endif
                        </div>
                    </div>

                    {{-- ===== 1 section = 1 sesi (absensi + kegiatan + laporan pekerjaan + keterangan) ===== --}}
                    @foreach($sesiList as $sesi)
                    <div class="ad-section mb-3">
                        <div class="ad-section-header">
                            <h2><i class="fas {{ $sesi['icon'] }} me-1"></i>{{ $sesi['label'] }}</h2>
                            <span class="chip {{ $sesi['chip'] }}">{{ $sesi['label'] }}</span>
                        </div>

                        <div class="ad-stat-group-label"><i class="fas fa-right-to-bracket"></i>Absensi</div>
                        <div class="ad-stat-row">
                            <div class="ad-stat-tile">
                                <div class="ad-stat-label"><i class="fas fa-sign-in-alt text-success me-1"></i>Masuk</div>
                                <div class="ad-stat-value">{{ $sesi['masuk'] ?? '-' }}</div>
                            </div>
                            <div class="ad-stat-tile">
                                <div class="ad-stat-label"><i class="fas fa-sign-out-alt text-danger me-1"></i>Pulang</div>
                                <div class="ad-stat-value">{{ $sesi['pulang'] ?? 'Belum pulang' }}</div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-3 align-items-start mt-2">
                            <div class="detail-photos">
                                @if($sesi['foto_masuk'])
                                <div class="detail-photo-box">
                                    <a href="javascript:void(0)" onclick="bukaFotoPreview('{{ $sesi['foto_masuk'] }}', 'Selfie Masuk')"><img src="{{ $sesi['foto_masuk'] }}"></a>
                                    <div class="dpb-lbl">Selfie Masuk</div>
                                </div>
                                @endif
                                @if($sesi['foto_pulang'])
                                <div class="detail-photo-box">
                                    <a href="javascript:void(0)" onclick="bukaFotoPreview('{{ $sesi['foto_pulang'] }}', 'Selfie Pulang')"><img src="{{ $sesi['foto_pulang'] }}"></a>
                                    <div class="dpb-lbl">Selfie Pulang</div>
                                </div>
                                @endif
                            </div>
                            <div class="d-flex gap-2 flex-wrap">
                                @if($mapsUrl($sesi['lokasi_masuk']))
                                <a href="{{ $mapsUrl($sesi['lokasi_masuk']) }}" target="_blank" class="detail-pill">
                                    <i class="fas fa-location-dot"></i> Lokasi Masuk
                                </a>
                                @endif
                                @if($mapsUrl($sesi['lokasi_pulang']))
                                <a href="{{ $mapsUrl($sesi['lokasi_pulang']) }}" target="_blank" class="detail-pill">
                                    <i class="fas fa-location-dot"></i> Lokasi Pulang
                                </a>
                                @endif
                            </div>
                        </div>

                        <div class="ad-stat-group-label"><i class="fas fa-list-check"></i>Kegiatan</div>
                        <div class="ad-stat-row">
                            <div class="ad-stat-tile">
                                <div class="ad-stat-label"><i class="fas fa-play text-success me-1"></i>Mulai</div>
                                <div class="ad-stat-value">{{ $sesi['keg_mulai'] ?? '-' }}</div>
                            </div>
                            <div class="ad-stat-tile">
                                <div class="ad-stat-label"><i class="fas fa-stop text-danger me-1"></i>Selesai</div>
                                <div class="ad-stat-value">{{ $sesi['keg_selesai'] ?? '-' }}</div>
                            </div>
                        </div>

                        <div class="ad-stat-group-label"><i class="fas fa-clipboard-list"></i>Laporan Pekerjaan</div>
                        @if(count($sesi['laporan']))
                            @foreach($sesi['laporan'] as $lp)
                            <div class="trip-card">
                                <div class="trip-card-time">
                                    <i class="fas fa-clock"></i>
                                    {{ $lp['waktu_mulai'] ?? '-' }} &ndash; {{ $lp['waktu_selesai'] ?? 'berjalan' }}
                                </div>

                                <div class="trip-note-row">
                                    <span class="tnr-label">Catatan Awal</span>
                                    <span class="tnr-value">{{ $lp['catatan_awal'] ?: '-' }}</span>
                                </div>
                                <div class="trip-note-row">
                                    <span class="tnr-label">Catatan Akhir</span>
                                    <span class="tnr-value">{{ $lp['catatan_akhir'] ?: '-' }}</span>
                                </div>

                                @foreach($lp['kegiatan']->groupBy('kendaraan') as $kendaraanNama => $kegGrup)
                                <div class="trip-keg-group">
                                    <div class="tkg-vehicle"><i class="fas fa-car-side me-1 text-muted"></i>{{ $kendaraanNama }}</div>
                                    @foreach($kegGrup as $keg)
                                    <div class="tkg-layanan-row">
                                        <div class="tkg-layanan">
                                            {{ $keg['layanan'] }}
                                            @if($keg['is_jalan_dinas'])
                                                <span class="chip chip-purple ms-1">Jalan Dinas</span>
                                            @endif
                                        </div>
                                        <div class="tkg-ket">{{ $keg['keterangan'] ?: '-' }}</div>
                                    </div>
                                    @endforeach
                                </div>
                                @endforeach

                                @if(count($lp['kondisi_kendaraan']))
                                @foreach($lp['kondisi_kendaraan'] as $kk)
                                @php
                                    $kmSel      = max(0, ($kk['km_akhir'] ?? 0) - ($kk['km_awal'] ?? 0));
                                    $bbmSelDiff = ($kk['bbm_akhir'] ?? 0) - ($kk['bbm_awal'] ?? 0);
                                    $etollSelDiff = ($kk['saldo_akhir_etoll'] ?? 0) - ($kk['saldo_awal_etoll'] ?? 0);
                                    $etollSel   = abs($etollSelDiff);
                                    $kasAwal    = $kk['saldo_kas_awal'] ?? null;
                                    $kasAkhir   = $kk['saldo_kas_akhir'] ?? null;
                                    $kasSel     = ($kasAwal !== null && $kasAkhir !== null) ? max(0, $kasAwal - $kasAkhir) : null;
                                    $hasKas     = $kasAwal !== null || $kasAkhir !== null;
                                @endphp
                                <div class="mt-2 pt-2" style="border-top:1px dashed #e5e7eb">
                                    <div class="fw-semibold mb-1" style="font-size:.78rem">
                                        <i class="fas fa-car-burst me-1 text-muted"></i>Kondisi Kendaraan &middot; {{ $kk['kendaraan'] }}
                                    </div>
                                    <div class="cond-table-wrap">
                                        <table class="cond-table">
                                            <thead>
                                                <tr>
                                                    <th class="grp-kendaraan"></th>
                                                    <th colspan="3" class="grp-km">Odometer (km)</th>
                                                    <th colspan="3" class="grp-bbm">BBM (%)</th>
                                                    <th colspan="3" class="grp-etoll">E-Toll (Rp)</th>
                                                    @if($hasKas)
                                                    <th colspan="3" class="grp-kas">Kas (Rp)</th>
                                                    @endif
                                                </tr>
                                                <tr>
                                                    <th class="grp-kendaraan">Kendaraan</th>
                                                    <th class="grp-km">Awal</th><th class="grp-km">Akhir</th><th class="grp-km">Selisih</th>
                                                    <th class="grp-bbm">Awal</th><th class="grp-bbm">Akhir</th><th class="grp-bbm">Terpakai</th>
                                                    <th class="grp-etoll">Awal</th><th class="grp-etoll">Akhir</th><th class="grp-etoll">Terpakai</th>
                                                    @if($hasKas)
                                                    <th class="grp-kas">Awal</th><th class="grp-kas">Akhir</th><th class="grp-kas">Terpakai</th>
                                                    @endif
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td class="cell-kendaraan">{{ $kk['kendaraan'] }}</td>
                                                    <td>{{ number_format($kk['km_awal'] ?? 0, 0, ',', '.') }}</td>
                                                    <td>{{ number_format($kk['km_akhir'] ?? 0, 0, ',', '.') }}</td>
                                                    <td class="sel-km">{{ number_format($kmSel, 1, ',', '.') }} km</td>
                                                    <td>{{ $kk['bbm_awal'] ?? 0 }}%</td>
                                                    <td>{{ $kk['bbm_akhir'] ?? 0 }}%</td>
                                                    <td class="sel-bbm">
                                                        @if($bbmSelDiff > 0) +{{ $bbmSelDiff }}%
                                                        @elseif($bbmSelDiff < 0) -{{ abs($bbmSelDiff) }}%
                                                        @else &mdash; @endif
                                                    </td>
                                                    <td>{{ number_format($kk['saldo_awal_etoll'] ?? 0, 0, ',', '.') }}</td>
                                                    <td>{{ number_format($kk['saldo_akhir_etoll'] ?? 0, 0, ',', '.') }}</td>
                                                    <td class="sel-etoll">
                                                        @if($etollSelDiff > 0) +Rp {{ number_format($etollSel, 0, ',', '.') }}
                                                        @else Rp {{ number_format($etollSel, 0, ',', '.') }}
                                                        @endif
                                                    </td>
                                                    @if($hasKas)
                                                    <td>{{ $kasAwal !== null ? number_format($kasAwal, 0, ',', '.') : '—' }}</td>
                                                    <td>{{ $kasAkhir !== null ? number_format($kasAkhir, 0, ',', '.') : '—' }}</td>
                                                    <td class="sel-kas">{{ ($kasSel !== null && $kasSel > 0) ? 'Rp '.number_format($kasSel, 0, ',', '.') : '—' }}</td>
                                                    @endif
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    @if($kk['kebersihan_akhir'] || $kk['catatan_awal'] || $kk['catatan_akhir'])
                                    <div class="mt-1" style="font-size:.76rem;color:#6b7280">
                                        @if($kk['kebersihan_akhir'])
                                            <i class="fas fa-broom me-1"></i>Kebersihan: {{ $kk['kebersihan_akhir'] }}
                                        @endif
                                        @if($kk['catatan_awal'])
                                            &nbsp;&middot;&nbsp;<i class="fas fa-comment me-1"></i>Awal: {{ $kk['catatan_awal'] }}
                                        @endif
                                        @if($kk['catatan_akhir'])
                                            &nbsp;&middot;&nbsp;<i class="fas fa-comment me-1"></i>Akhir: {{ $kk['catatan_akhir'] }}
                                        @endif
                                    </div>
                                    @endif

                                    @if($kk['foto_masuk']->count() || $kk['foto_pulang']->count())
                                    <div class="detail-photos mt-2">
                                        @foreach($kk['foto_masuk'] as $foto)
                                        <div class="detail-photo-box">
                                            <a href="javascript:void(0)" onclick="bukaFotoPreview('{{ $foto }}', 'Kondisi Awal {{ $kk['kendaraan'] }}')"><img src="{{ $foto }}"></a>
                                            <div class="dpb-lbl">Kondisi Awal</div>
                                        </div>
                                        @endforeach
                                        @foreach($kk['foto_pulang'] as $foto)
                                        <div class="detail-photo-box">
                                            <a href="javascript:void(0)" onclick="bukaFotoPreview('{{ $foto }}', 'Kondisi Akhir {{ $kk['kendaraan'] }}')"><img src="{{ $foto }}"></a>
                                            <div class="dpb-lbl">Kondisi Akhir</div>
                                        </div>
                                        @endforeach
                                    </div>
                                    @endif
                                </div>
                                @endforeach
                                @endif
                            </div>
                            @endforeach
                        @else
                            <div class="ad-empty"><i class="fas fa-inbox"></i><br>Belum ada laporan pekerjaan.</div>
                        @endif

                        <div class="ad-stat-group-label"><i class="fas fa-note-sticky"></i>Keterangan</div>
                        <div class="detail-note-box">{{ $sesi['keterangan'] ?: '-' }}</div>
                    </div>
                    @endforeach
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
