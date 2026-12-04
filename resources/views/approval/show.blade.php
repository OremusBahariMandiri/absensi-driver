@extends('layouts.app')

@section('content')
<div class="ap-page">

    <div class="ap-header">
        <div>
            <h1 class="ap-title">Detail Pengajuan</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 ap-breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('approval.index') }}">Pengajuan Approval</a></li>
                    <li class="breadcrumb-item active">{{ $pengajuan->id_kode }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @php
                $adaTahapTerproses = $pengajuan->tahap->contains(fn ($t) => $t->status !== 'menunggu');
            @endphp
            @if($pengajuan->status === 'selesai' && (auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('approval', 'download')))
            <form action="{{ route('approval.bagikan', $pengajuan->id_kode) }}" method="POST">
                @csrf
                <button type="submit" class="ap-back ap-back-share border-0">
                    <i class="fas fa-share-nodes"></i>
                    <span>Bagikan</span>
                </button>
            </form>
            @endif
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('approval', 'ubah'))
            <a href="{{ route('approval.edit', $pengajuan->id_kode) }}" class="ap-back">
                <i class="fas fa-pen"></i>
                <span>Ubah</span>
            </a>
            @endif
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasAccess('approval', 'hapus'))
            <form action="{{ route('approval.destroy', $pengajuan->id_kode) }}" method="POST"
                onsubmit="return confirm('Hapus pengajuan approval ini?{{ $adaTahapTerproses ? ' Beberapa tahap sudah diproses/TTE sudah terbit, dan akan ikut terhapus permanen.' : '' }} Tindakan ini tidak bisa dibatalkan.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="ap-back ap-back-danger border-0">
                    <i class="fas fa-trash"></i>
                    <span>Hapus</span>
                </button>
            </form>
            @endif
            <a href="{{ route('approval.index') }}" class="ap-back">
                <i class="fas fa-arrow-left"></i>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show ap-alert" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show ap-alert" role="alert">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @if(session('share_info'))
    @php $shareInfo = session('share_info'); @endphp
    <div class="ap-share-box">
        <div class="ap-share-box-title"><i class="fas fa-share-nodes me-1"></i> Link Bagikan Laporan</div>
        <div class="ap-share-row">
            <label>Link</label>
            <div class="input-group input-group-sm">
                <input type="text" class="form-control" id="shareLinkInput" value="{{ $shareInfo['link'] }}" readonly>
                <button class="btn btn-outline-secondary" type="button" onclick="copyShareField('shareLinkInput')">
                    <i class="fas fa-copy"></i>
                </button>
            </div>
        </div>
        <div class="ap-share-row">
            <label>Kode Akses</label>
            <div class="input-group input-group-sm" style="max-width:220px">
                <input type="text" class="form-control fw-bold" id="shareKodeInput" value="{{ $shareInfo['kode'] }}" readonly>
                <button class="btn btn-outline-secondary" type="button" onclick="copyShareField('shareKodeInput')">
                    <i class="fas fa-copy"></i>
                </button>
            </div>
        </div>
        <div class="ap-share-hint">
            Kirim link ini ke atasan/pihak terkait. Mereka perlu memasukkan kode akses di atas sebelum bisa melihat laporan.
        </div>
        <form action="{{ route('approval.bagikan', $pengajuan->id_kode) }}" method="POST" class="mt-2">
            @csrf
            <input type="hidden" name="regenerate" value="1">
            <button type="submit" class="btn btn-sm btn-outline-danger"
                onclick="return confirm('Buat kode akses baru? Link lama tidak akan bisa dipakai lagi.');">
                <i class="fas fa-rotate me-1"></i>Buat Ulang Kode (invalidkan link lama)
            </button>
        </form>
    </div>
    @endif

    @php
        $snap = $pengajuan->data_snapshot;
        $statusChip = match($pengajuan->status) {
            'berjalan' => 'chip-warning',
            'selesai'  => 'chip-success',
            'ditolak'  => 'chip-danger',
            default    => 'chip-muted',
        };
        $fmtRp = fn ($v) => 'Rp ' . number_format($v, 0, ',', '.');
        $initial = strtoupper(mb_substr($snap['driver_nama'] ?? '-', 0, 1));
    @endphp

    {{-- ========= INFO PENGAJUAN (hero) ========= --}}
    @php
        $tampilAbsensi  = $snap['tampilkan_absensi']  ?? true;
        $tampilKegiatan = $snap['tampilkan_kegiatan'] ?? true;
        $fmtJamTotal = fn ($m) => $m > 0 ? sprintf('%dj %02dm', intdiv($m, 60), $m % 60) : '00.00';
    @endphp
    <div class="ap-hero">
        <div class="ap-hero-top-row">
            <div class="ap-hero-avatar">{{ $initial }}</div>
            <div class="ap-hero-body">
                <div class="ap-hero-top">
                    <span class="ap-hero-name">{{ $pengajuan->nama_pengajuan ?: $snap['driver_nama'] }}</span>
                    <span class="chip {{ $statusChip }}">{{ $pengajuan->status_label }}</span>
                </div>
                @if($pengajuan->nama_pengajuan)
                <div class="ap-hero-driver">
                    <i class="fas fa-user me-1"></i>{{ $snap['driver_nama'] }}
                </div>
                @endif
                <div class="ap-hero-sub">
                    <i class="fas fa-id-badge me-1"></i>{{ $snap['driver_nrk'] ?? '-' }}
                    <span class="mx-2">&middot;</span>
                    <i class="fas fa-calendar-day me-1"></i>
                    {{ \Carbon\Carbon::parse($snap['periode_awal'])->format('d/m/Y') }}
                    &ndash; {{ \Carbon\Carbon::parse($snap['periode_akhir'])->format('d/m/Y') }}
                </div>
                <div class="ap-hero-id">{{ $pengajuan->id_kode }}</div>
            </div>
        </div>

        {{-- ===== Ringkasan Statistik ===== --}}
        <div class="ap-mini-stats">
            @if($tampilAbsensi)
            <div class="ap-mini-stat">
                <div class="ap-mini-stat-label">Jam Efektif Absensi</div>
                <div class="ap-mini-stat-value">{{ $fmtJamTotal($snap['total_absensi_efektif_menit'] ?? 0) }}</div>
            </div>
            <div class="ap-mini-stat">
                <div class="ap-mini-stat-label">Jam Lembur Absensi</div>
                <div class="ap-mini-stat-value">{{ $fmtJamTotal($snap['total_absensi_lembur_menit'] ?? 0) }}</div>
            </div>
            @endif
            @if($tampilKegiatan)
            <div class="ap-mini-stat">
                <div class="ap-mini-stat-label">Jam Efektif Kegiatan</div>
                <div class="ap-mini-stat-value">{{ $fmtJamTotal($snap['summary']['efektif_menit'] ?? 0) }}</div>
            </div>
            <div class="ap-mini-stat">
                <div class="ap-mini-stat-label">Jam Lembur Kegiatan</div>
                <div class="ap-mini-stat-value">{{ $fmtJamTotal($snap['summary']['lembur_menit'] ?? 0) }}</div>
            </div>
            @endif
            @if(array_key_exists('total_km_tempuh', $snap))
            <div class="ap-mini-stat">
                <div class="ap-mini-stat-label">Total Jarak Tempuh</div>
                <div class="ap-mini-stat-value">{{ number_format($snap['total_km_tempuh'], 1, ',', '.') }} km</div>
            </div>
            @endif
            @if(array_key_exists('total_bbm_terpakai', $snap))
            <div class="ap-mini-stat">
                <div class="ap-mini-stat-label">Pemakaian BBM</div>
                <div class="ap-mini-stat-value">{{ $snap['total_bbm_terpakai'] }}%</div>
            </div>
            @endif
            @if(array_key_exists('total_etoll_terpakai', $snap))
            <div class="ap-mini-stat">
                <div class="ap-mini-stat-label">Total Pemakaian E-Toll</div>
                <div class="ap-mini-stat-value">Rp {{ number_format($snap['total_etoll_terpakai'], 0, ',', '.') }}</div>
            </div>
            @endif
            @if(array_key_exists('jumlah_izin', $snap))
            <div class="ap-mini-stat">
                <div class="ap-mini-stat-label">Jumlah Izin</div>
                <div class="ap-mini-stat-value">{{ $snap['jumlah_izin'] }} hari</div>
            </div>
            @endif
            @if(array_key_exists('jumlah_jaldis', $snap))
            <div class="ap-mini-stat">
                <div class="ap-mini-stat-label">Jumlah Jalan Dinas</div>
                <div class="ap-mini-stat-value">{{ $snap['jumlah_jaldis'] }} kali</div>
            </div>
            @endif
        </div>
    </div>

    {{-- ========= TAHAP APPROVAL ========= --}}
    <div class="ap-section mb-3">
        <div class="ap-section-header">
            <h2><i class="fas fa-list-ol me-2 text-muted"></i>Alur Tahap Approval</h2>
        </div>

        <div class="row g-3 mt-2">
            @foreach($pengajuan->tahap as $t)
            @php
                $stageClass = match($t->status) {
                    'disetujui' => 'ap-stage-done',
                    'ditolak'   => 'ap-stage-rejected',
                    default     => $t->urutan === $pengajuan->tahap_aktif && $pengajuan->status === 'berjalan'
                                    ? 'ap-stage-current' : 'ap-stage-waiting',
                };
                $badgeChip = match($t->status) {
                    'disetujui' => 'chip-success',
                    'ditolak'   => 'chip-danger',
                    default     => 'chip-muted',
                };
                $iniGiliranSaya = $tahapSaya && $tahapSaya->id === $t->id && $bisaAksi;
            @endphp
            <div class="col-md-4">
                <div class="ap-stage-box {{ $stageClass }}">
                    <div class="ap-stage-badge">Tahap {{ $t->urutan }}</div>
                    <div class="ap-stage-name">{{ $t->label_jabatan }}</div>
                    <div class="ap-stage-person">{{ $t->approver->nama_kry ?? '-' }}</div>
                    <span class="chip {{ $badgeChip }} mt-2">{{ $t->status_label }}</span>

                    @if($t->status === 'disetujui')
                        <div class="mt-3">
                            <div class="qr-wrap">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=130x130&ecc=H&margin=8&data={{ urlencode(route('approval.verifikasi', $t->kode_verifikasi)) }}"
                                    alt="QR Verifikasi" width="130" height="130">
                                <span class="qr-logo">
                                    <img src="{{ asset('images/logo-obm.webp') }}" alt="Logo" width="13" height="13">
                                </span>
                            </div>
                            <div class="ap-stage-time">Disetujui {{ $t->waktu_aksi?->format('d/m/Y H:i') }}</div>
                        </div>
                    @elseif($t->status === 'ditolak')
                        <div class="ap-stage-reject-note">
                            <i class="fas fa-times-circle me-1"></i>{{ $t->catatan }}
                        </div>
                    @elseif($iniGiliranSaya)
                        <div class="mt-3 d-flex flex-column gap-2">
                            <form action="{{ route('approval.setuju', [$pengajuan->id_kode, $t->id_kode]) }}" method="POST"
                                onsubmit="return confirm('Setujui pengajuan ini pada tahap {{ $t->label_jabatan }}?')">
                                @csrf
                                <button type="submit" class="ap-btn-approve w-100">
                                    <i class="fas fa-check me-1"></i> Setujui
                                </button>
                            </form>
                            <button type="button" class="ap-btn-reject" data-bs-toggle="modal"
                                data-bs-target="#modalTolak{{ $t->id }}">
                                <i class="fas fa-times me-1"></i> Tolak
                            </button>
                        </div>

                        <div class="modal fade" id="modalTolak{{ $t->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form action="{{ route('approval.tolak', [$pengajuan->id_kode, $t->id_kode]) }}" method="POST">
                                        @csrf
                                        <div class="modal-header">
                                            <h6 class="modal-title">Tolak Pengajuan</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <label class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
                                            <textarea name="catatan" class="form-control" rows="3" required></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-danger btn-sm">Tolak Pengajuan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="ap-stage-hint mt-2">Menunggu Persetujuan</div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- ========= DATA SNAPSHOT: TABEL PRESENSI ========= --}}
    <div class="ap-section">
        <div class="ap-section-header">
            <h2><i class="fas fa-table me-2 text-muted"></i>Data Presensi &amp; Upah</h2>
        </div>
        <div class="ap-snapshot-note">snapshot data pada saat pengajuan dibuat</div>

        @if($sembunyikanNominal)
        <div class="ap-hide-banner">
            <i class="fas fa-eye-slash me-1"></i> Nominal Upah Lembur/Upah Dinas disembunyikan untuk tahap approval Anda.
        </div>
        @endif

        <div class="table-responsive mt-3">
            <table class="tbl-presensi">
                <thead>
                    <tr>
                        <th rowspan="2">No</th>
                        <th rowspan="2">Tanggal</th>
                        <th rowspan="2">Hari</th>
                        <th rowspan="2">Jenis</th>
                        <th colspan="3">Jam Efektif</th>
                        <th colspan="3">Jam Lembur</th>
                        <th rowspan="2">Total Jam</th>
                        @unless($sembunyikanNominal)
                        <th rowspan="2">Upah Lembur</th>
                        <th rowspan="2">Upah Dinas</th>
                        @endunless
                        <th rowspan="2">Keterangan</th>
                    </tr>
                    <tr class="sub-head">
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Jumlah</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($snap['rows'] as $i => $row)
                    @php
                        $fmtJam = fn ($menit) => $menit > 0 ? sprintf('%dj %02dm', intdiv($menit, 60), $menit % 60) : '00.00';
                        // 2 baris (Absensi + Kegiatan) HANYA kalau dua jenis sama-sama
                        // dicentang saat pengajuan dibuat. Kalau cuma satu jenis yang
                        // dicentang, jenis yang lain tidak ditampilkan sama sekali.
                        $splitBaris = $row['has_absensi'] && $tampilAbsensi && $tampilKegiatan;
                        $satuBarisAbsensi  = $row['has_absensi'] && $tampilAbsensi && !$tampilKegiatan;
                        $satuBarisKegiatan = $row['has_absensi'] && $tampilKegiatan && !$tampilAbsensi;

                        $rowClass = '';
                        if (!$row['is_hari_kerja'] && !$row['has_absensi']) {
                            $rowClass = 'row-libur';
                        } elseif (!$row['is_hari_kerja'] && $row['has_absensi']) {
                            $rowClass = 'row-lembur-libur';
                        } elseif ($row['is_hari_kerja'] && !$row['has_absensi']) {
                            $rowClass = 'row-kosong';
                        }
                    @endphp
                    <tr class="{{ $rowClass }}">
                        <td rowspan="{{ $splitBaris ? 2 : 1 }}">{{ $i + 1 }}</td>
                        <td rowspan="{{ $splitBaris ? 2 : 1 }}">{{ $row['tanggal'] }}</td>
                        <td rowspan="{{ $splitBaris ? 2 : 1 }}">{{ $row['hari'] }}</td>

                        @if($satuBarisKegiatan)
                        {{-- Baris Kegiatan (basis resmi: wktu_mul_keg/wktu_sel_keg) --}}
                        <td style="color:#1648c0;font-weight:600">Kegiatan</td>
                        <td class="col-efektif">{{ $row['kegiatan_mulai'] ?? '00.00' }}</td>
                        <td class="col-efektif">{{ $row['kegiatan_selesai'] ?? '...' }}</td>
                        <td class="col-efektif fw-semibold">{{ $fmtJam($row['efektif_menit']) }}</td>
                        <td class="col-lembur">{{ $row['lembur_mulai'] ?? '00.00' }}</td>
                        <td class="col-lembur">{{ $row['lembur_selesai'] ?? '00.00' }}</td>
                        <td class="col-lembur fw-semibold">{{ $fmtJam($row['lembur_menit']) }}</td>
                        <td class="fw-semibold">{{ $fmtJam($row['efektif_menit'] + $row['lembur_menit']) }}</td>
                        @unless($sembunyikanNominal)
                        <td>{{ $fmtRp($row['upah_lembur']) }}</td>
                        <td>{{ $fmtRp($row['upah_dinas']) }}</td>
                        @endunless
                        @else
                        {{-- Baris Absensi (check-in / check-out apa adanya) --}}
                        <td style="color:#1648c0;font-weight:600">{{ ($splitBaris || $satuBarisAbsensi) ? 'Absensi' : '—' }}</td>
                        <td class="col-efektif">{{ $row['absensi_masuk'] ?? '00.00' }}</td>
                        <td class="col-efektif">{{ $row['absensi_pulang'] ?? (($splitBaris || $satuBarisAbsensi) ? '...' : '00.00') }}</td>
                        <td class="col-efektif fw-semibold">{{ $fmtJam($row['absensi_efektif_menit']) }}</td>
                        <td class="col-lembur">{{ $row['absensi_lembur_mulai'] ?? '00.00' }}</td>
                        <td class="col-lembur">{{ $row['absensi_lembur_selesai'] ?? '00.00' }}</td>
                        <td class="col-lembur fw-semibold">{{ $fmtJam($row['absensi_lembur_menit']) }}</td>
                        <td class="fw-semibold">{{ $fmtJam($row['absensi_efektif_menit'] + $row['absensi_lembur_menit']) }}</td>
                        @unless($sembunyikanNominal)
                        <td>{{ $fmtRp($row['absensi_upah_lembur']) }}</td>
                        <td rowspan="{{ $splitBaris ? 2 : 1 }}">{{ $fmtRp($row['upah_dinas']) }}</td>
                        @endunless
                        @endif

                        <td class="text-left-cell" rowspan="{{ $splitBaris ? 2 : 1 }}">{{ $row['keterangan'] ?: '—' }}</td>
                    </tr>
                    @if($splitBaris)
                    <tr class="{{ $rowClass }}">
                        <td style="color:#92400e;font-weight:600">Kegiatan</td>
                        <td class="col-efektif">{{ $row['kegiatan_mulai'] ?? '00.00' }}</td>
                        <td class="col-efektif">{{ $row['kegiatan_selesai'] ?? '...' }}</td>
                        <td class="col-efektif fw-semibold">{{ $fmtJam($row['efektif_menit']) }}</td>
                        <td class="col-lembur">{{ $row['lembur_mulai'] ?? '00.00' }}</td>
                        <td class="col-lembur">{{ $row['lembur_selesai'] ?? '00.00' }}</td>
                        <td class="col-lembur fw-semibold">{{ $fmtJam($row['lembur_menit']) }}</td>
                        <td class="fw-semibold">{{ $fmtJam($row['efektif_menit'] + $row['lembur_menit']) }}</td>
                        @unless($sembunyikanNominal)
                        <td>{{ $fmtRp($row['upah_lembur']) }}</td>
                        @endunless
                    </tr>
                    @endif
                    @endforeach
                </tbody>
                @unless($sembunyikanNominal)
                @php
                    // Footer pakai basis Kegiatan (resmi) kalau jenis Kegiatan
                    // ditampilkan; kalau cuma Absensi yang ditampilkan, pakai
                    // basis Absensi supaya tidak menampilkan total dari jenis
                    // yang bahkan tidak muncul di tabel.
                    $footEfektifMenit = $tampilKegiatan ? $snap['summary']['efektif_menit'] : ($snap['total_absensi_efektif_menit'] ?? 0);
                    $footLemburMenit  = $tampilKegiatan ? $snap['summary']['lembur_menit']  : ($snap['total_absensi_lembur_menit']  ?? 0);
                @endphp
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-left-cell">TOTAL</td>
                        <td class="col-efektif" colspan="2">—</td>
                        <td class="col-efektif">{{ $fmtJam($footEfektifMenit) }}</td>
                        <td class="col-lembur" colspan="2">—</td>
                        <td class="col-lembur">{{ $fmtJam($footLemburMenit) }}</td>
                        <td>{{ $fmtJam($footEfektifMenit + $footLemburMenit) }}</td>
                        <td>{{ $fmtRp($snap['summary']['upah_lembur']) }}</td>
                        <td>{{ $fmtRp($snap['summary']['upah_dinas']) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endunless
            </table>
        </div>

        @unless($sembunyikanNominal)
        {{-- ========= RINCIAN LEMBUR & JALAN DINAS ========= --}}
        <div class="row g-3 mt-2">
            <div class="col-md-6">
                <div class="ap-calc-box">
                    <div class="ap-calc-title">Perhitungan Lembur</div>
                    <div class="row">
                        <div class="col-6">
                            <div class="ap-calc-sub">Lembur Per Jam</div>
                            @forelse($snap['rincian_lembur_per_jam'] as $r)
                            <div class="ap-calc-row">
                                <span>{{ $r['nama'] }} ({{ $r['jumlah'] }}x)</span>
                                <span>{{ $fmtRp($r['subtotal']) }}</span>
                            </div>
                            @empty
                            <div class="ap-calc-row text-muted">&mdash;</div>
                            @endforelse
                        </div>
                        <div class="col-6 ap-calc-divider">
                            <div class="ap-calc-sub">Lembur Hari Libur</div>
                            @forelse($snap['rincian_lembur_hari_libur'] as $r)
                            <div class="ap-calc-row">
                                <span>{{ $r['nama'] }} ({{ $r['jumlah'] }}x)</span>
                                <span>{{ $fmtRp($r['subtotal']) }}</span>
                            </div>
                            @empty
                            <div class="ap-calc-row text-muted">&mdash;</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="ap-calc-box">
                    <div class="ap-calc-title">Perhitungan Jalan Dinas</div>
                    @forelse($snap['rincian_jalan_dinas'] as $r)
                    <div class="ap-calc-row">
                        <span>{{ $r['nama'] }} ({{ $r['jumlah'] }}x)</span>
                        <span>{{ $fmtRp($r['subtotal']) }}</span>
                    </div>
                    @empty
                    <div class="ap-calc-row text-muted">&mdash;</div>
                    @endforelse
                </div>
            </div>
        </div>
        @endunless
    </div>
</div>
@endsection

@push('styles')
<style>
    .ap-page { padding: 0 .25rem 2rem; width: 100%; max-width: 100%; margin: 0 auto; }

    .ap-header {
        display: flex; flex-wrap: wrap; gap: .75rem;
        justify-content: space-between; align-items: center;
        margin: 1rem 0 1.25rem;
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
    }
    .ap-title { font-size: 1.4rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0 0 .1rem; }
    .ap-breadcrumb { font-size: .85rem; }
    .ap-alert { border-radius: 14px; border: none; margin-bottom: 1rem; }

    .ap-back {
        display: inline-flex; align-items: center; gap: .4rem;
        padding: .5rem 1rem; border-radius: 999px; font-weight: 600; font-size: .85rem;
        background: #f1f5f9; color: #475569; text-decoration: none;
    }
    .ap-back:hover { background: #e2e8f0; color: #334155; }
    .ap-back-danger { background: #fee2e2; color: #b91c1c; }
    .ap-back-danger:hover { background: #fecaca; color: #991b1b; }

    .ap-hero {
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
        margin-bottom: 1rem;
    }
    .ap-hero-top-row { display: flex; align-items: center; gap: 1rem; }
    .ap-hero-avatar {
        width: 54px; height: 54px; min-width: 54px; border-radius: 50%;
        background: linear-gradient(135deg, #60a5fa, #2563eb); color: #fff;
        display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.3rem;
    }
    .ap-hero-top { display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }
    .ap-hero-name { font-weight: 700; font-size: 1.05rem; color: var(--text-dark, #1f2937); }
    .ap-hero-driver { font-size: .82rem; color: #475569; font-weight: 600; margin-top: 2px; }
    .ap-hero-sub { font-size: .82rem; color: var(--text-light, #6b7280); margin-top: 2px; }
    .ap-hero-id { font-size: .72rem; color: #94a3b8; margin-top: 3px; font-family: monospace; }

    .ap-mini-stats {
        display: flex; flex-wrap: wrap; gap: .6rem;
        margin-top: 1rem; padding-top: 1rem; border-top: 1px dashed #e5e7eb;
    }
    .ap-mini-stat {
        flex: 1; min-width: 140px; background: #f8fafc; border-radius: 12px;
        padding: .65rem .85rem; border: 1px solid #eef2f6;
    }
    .ap-mini-stat-label { font-size: .7rem; color: #6b7280; font-weight: 600; }
    .ap-mini-stat-value { font-size: .98rem; font-weight: 700; color: var(--text-dark, #1f2937); margin-top: 2px; }

    .ap-section { background: #fff; border-radius: 18px; border: 1px solid var(--border-color, #e5e7eb);
        box-shadow: 0 2px 10px rgba(17,24,39,.05); padding: 1.1rem; }
    .ap-section-header h2 { font-size: 1.02rem; font-weight: 700; color: var(--text-dark, #1f2937); margin: 0; }
    .ap-snapshot-note { font-size: .75rem; color: #94a3b8; margin-top: 2px; }

    .ap-hide-banner {
        background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 10px;
        padding: .6rem .9rem; font-size: .8rem; color: #475569; margin-top: .75rem;
    }

    .chip {
        display: inline-flex; align-items: center; padding: .28rem .7rem; border-radius: 999px;
        font-size: .75rem; font-weight: 600; white-space: nowrap;
    }
    .chip-success { background: #dcfce7; color: #15803d; }
    .chip-warning { background: #fef3c7; color: #b45309; }
    .chip-danger  { background: #fee2e2; color: #b91c1c; }
    .chip-muted   { background: #f1f5f9; color: #64748b; }

    /* Stage cards */
    .ap-stage-box {
        position: relative; text-align: center; height: 100%;
        border: 1px solid var(--border-color, #e5e7eb); border-radius: 16px;
        padding: 1.1rem 1rem; background: #fcfcfd; overflow: hidden;
    }
    .ap-stage-box::before { content: ""; position: absolute; left: 0; top: 0; right: 0; height: 4px; }
    .ap-stage-waiting::before  { background: #cbd5e1; }
    .ap-stage-current::before { background: #f59e0b; }
    .ap-stage-done::before    { background: #22c55e; }
    .ap-stage-rejected::before{ background: #dc2626; }
    .ap-stage-current { background: #fffbeb; }
    .ap-stage-done    { background: #f0fdf4; }
    .ap-stage-rejected{ background: #fef2f2; }

    .ap-stage-badge {
        display: inline-block; background: #1f2937; color: #fff; font-size: .68rem; font-weight: 700;
        padding: .2rem .6rem; border-radius: 999px; margin-bottom: .5rem;
    }
    .ap-stage-name   { font-weight: 700; font-size: .95rem; color: var(--text-dark, #1f2937); }
    .ap-stage-person { font-size: .78rem; color: var(--text-light, #6b7280); margin: 2px 0 .4rem; }
    .ap-stage-hint   { font-size: .72rem; color: #94a3b8; margin-top: .5rem; }
    .ap-stage-kode   { font-family: monospace; font-size: .75rem; background: #fff; border: 1px solid #e5e7eb;
        display: inline-block; padding: .15rem .6rem; border-radius: 6px; margin-top: .5rem; }
    .ap-stage-time   { font-size: .72rem; color: #94a3b8; margin-top: .3rem; }
    .ap-stage-reject-note { font-size: .78rem; color: #b91c1c; margin-top: .5rem; }

    .ap-btn-approve {
        border: none; border-radius: 999px; padding: .5rem 1rem; font-weight: 600; font-size: .82rem;
        color: #fff; background: linear-gradient(135deg, #4ade80, #16a34a);
    }
    .ap-btn-reject {
        border: 1px solid #fecaca; border-radius: 999px; padding: .45rem 1rem; font-weight: 600; font-size: .82rem;
        color: #b91c1c; background: #fff;
    }

    .qr-wrap { position: relative; width: 130px; height: 130px; margin: 0 auto; }
    .qr-wrap img:first-child { width: 130px; height: 130px; display: block; }
    .qr-logo {
        position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
        width: 18px; height: 18px; background: #fff; border-radius: 4px;
        display: flex; align-items: center; justify-content: center; box-shadow: 0 0 0 2px #fff;
    }
    .qr-logo img { width: 13px !important; height: 13px !important; max-width: 13px; max-height: 13px; object-fit: contain; }

    /* Table */
    /* ---- Tabel presensi, disamakan persis dengan Upah Presensi Bulanan ---- */
    .tbl-presensi {
        font-size: .78rem;
        width: 100%;
        border-collapse: collapse;
    }
    .tbl-presensi thead tr th {
        background: #1a56db;
        color: #fff;
        padding: 7px 6px;
        text-align: center;
        vertical-align: middle;
        font-weight: 600;
        border: 1px solid #1648c0;
        white-space: nowrap;
    }
    .tbl-presensi thead tr.sub-head th {
        background: #2563eb;
        font-size: .72rem;
        font-weight: 500;
        padding: 5px 6px;
    }
    .tbl-presensi tbody td {
        padding: 6px 7px;
        border: 1px solid #e5e7eb;
        vertical-align: middle;
        text-align: center;
    }
    .tbl-presensi tbody td.text-left-cell { text-align: left; }

    .row-libur { background: #fff7ed; color: #92400e; }
    .row-libur td { color: #92400e; }
    .row-kosong td { color: #9ca3af; }
    .row-lembur-libur { background: #fefce8; }

    .col-efektif { background: rgba(16,185,129,.04); }
    .col-lembur  { background: rgba(245,158,11,.04); }

    .tbl-presensi tfoot td {
        padding: 8px 7px;
        font-weight: 700;
        border: 1px solid #d1d5db;
        background: #f9fafb;
        text-align: center;
    }
    .tbl-presensi tfoot td.text-left-cell { text-align: left; }

    /* Rincian boxes */
    .ap-calc-box { border: 1px solid var(--border-color, #e5e7eb); border-radius: 14px; padding: 1rem; height: 100%; }
    .ap-calc-title { font-weight: 700; text-align: center; margin-bottom: .7rem; color: var(--text-dark, #1f2937); }
    .ap-calc-sub { font-size: .78rem; font-weight: 600; color: #475569; margin-bottom: .4rem; }
    .ap-calc-row { font-size: .78rem; display: flex; justify-content: space-between; padding: .4rem 0; border-bottom: 1px dashed #e5e7eb; }
    .ap-calc-divider { border-left: 1px dashed #e5e7eb; }

    .ap-back-share { background: #ecfdf5; color: #047857; }
    .ap-back-share:hover { background: #d1fae5; color: #065f46; }

    .ap-share-box {
        background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 14px;
        padding: 1rem 1.1rem; margin-bottom: 1rem;
    }
    .ap-share-box-title { font-weight: 700; color: #065f46; margin-bottom: .6rem; }
    .ap-share-row { display: flex; align-items: center; gap: .7rem; margin-bottom: .5rem; }
    .ap-share-row label { min-width: 80px; font-size: .82rem; font-weight: 600; color: #065f46; }
    .ap-share-hint { font-size: .78rem; color: #047857; }
</style>
@endpush

@push('scripts')
<script>
function copyShareField(id) {
    var el = document.getElementById(id);
    el.select();
    el.setSelectionRange(0, 99999);
    navigator.clipboard?.writeText(el.value);
}
</script>
@endpush
