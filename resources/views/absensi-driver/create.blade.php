@extends('layouts.app')

@section('content')
<div class="ad-page">

    {{-- ===== Header ===== --}}
    <div class="ad-header">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('absensi.index') }}" class="ad-icon-btn" title="Kembali">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="ad-title" style="font-size:1.3rem;">Absensi Hari Ini</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 ad-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('absensi.index') }}">Absensi Driver</a></li>
                        <li class="breadcrumb-item active">Absensi Hari Ini</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    {{-- ===== Alerts ===== --}}
    @foreach(['success','error'] as $t)
        @if(session($t))
        <div class="alert alert-{{ $t === 'error' ? 'danger' : $t }} alert-dismissible fade show ad-alert" role="alert">
            {{ session($t) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif
    @endforeach

    {{-- ===== Jam Server (live) ===== --}}
    <div class="ad-clock-card mb-3">
        <i class="fas fa-clock ad-clock-icon"></i>
        <div class="ad-clock-label">Waktu Sekarang</div>
        <div id="live-clock" class="ad-clock-value">00:00:00</div>
        <div id="live-date" class="ad-clock-date"></div>
    </div>

    @if ($activeAbsensi)
        {{-- ===== SESI AKTIF: Absen Pulang ===== --}}
        <div class="ad-status-card is-danger mb-3">
            <div class="ad-status-icon"><i class="fas fa-sign-out-alt"></i></div>
            <div class="ad-status-body">
                <div class="ad-status-title">Absen Pulang</div>
                <div class="ad-status-sub">
                    Sesi sejak {{ $activeAbsensi->wktu_mul_abs->format('d-m-Y H:i:s') }}
                </div>
            </div>
            <div class="ad-status-chip">
                <span class="chip chip-warning chip-lg">Aktif</span>
            </div>
        </div>

        <div class="ad-section mb-3">
            <div class="ad-alert-soft">
                <i class="fas fa-info-circle me-1"></i>
                Waktu perangkat Anda saat ini akan dicatat sebagai waktu pulang.
            </div>
            <p class="ad-note mt-2 mb-0">
                Setelah absen pulang, laporan kegiatan hari ini masih bisa dilengkapi
                maksimal <strong>2 hari</strong> ke depan melalui halaman detail absensi.
            </p>

            <form action="{{ route('absensi.clockOut', $activeAbsensi->id) }}" method="POST" id="absensiForm" data-no-auto-loading>
                @csrf
                <input type="hidden" name="device_timestamp" id="device_timestamp">
                <input type="hidden" name="lat" id="geo_lat">
                <input type="hidden" name="lng" id="geo_lng">

                <div class="ad-selfie-box mt-3" data-selfie-box>
                    <label class="form-label fw-semibold mb-2 d-block">
                        <i class="fas fa-camera me-1"></i> Selfie Verifikasi <span class="text-danger">*wajib</span>
                    </label>

                    <div class="ad-selfie-preview" data-selfie-preview>
                        <div class="ad-selfie-placeholder" data-selfie-placeholder>
                            <i class="fas fa-user-circle"></i>
                            <span>Belum ada selfie</span>
                        </div>
                        <video data-selfie-video autoplay playsinline muted class="d-none"></video>
                        <img data-selfie-img class="d-none" alt="Preview selfie">
                    </div>

                    <input type="hidden" name="selfie_data" data-selfie-input>

                    <div class="d-flex gap-2 mt-2 flex-wrap" data-selfie-controls>
                        <button type="button" class="ad-link-btn ad-link-btn-soft flex-fill justify-content-center" data-selfie-open>
                            <i class="fas fa-camera me-1"></i> Buka Kamera
                        </button>
                        <button type="button" class="ad-link-btn flex-fill justify-content-center d-none" style="background:linear-gradient(135deg,#34d399,#16a34a);" data-selfie-capture>
                            <i class="fas fa-circle-dot me-1"></i> Ambil Foto
                        </button>
                        <button type="button" class="ad-link-btn ad-link-btn-soft flex-fill justify-content-center d-none" data-selfie-retake>
                            <i class="fas fa-rotate-left me-1"></i> Ambil Ulang
                        </button>
                    </div>
                    <div class="ad-selfie-hint" data-selfie-hint>
                        Selfie wajib diambil langsung dari kamera (bukan unggah galeri) sebagai bukti kehadiran.
                        Foto akan otomatis ditempeli watermark verifikasi &amp; waktu.
                    </div>
                </div>

                <div class="ad-device-time">
                    <strong>Waktu Perangkat:</strong> <span id="current-date-time"></span>
                </div>
                <div class="text-center mt-2" id="statusLokasiBadge"></div>

                <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-3">
                    <a href="{{ route('absensi.index') }}" class="ad-link-btn ad-link-btn-soft w-100 w-sm-auto justify-content-center">
                        <i class="fas fa-arrow-left me-1"></i> Kembali
                    </a>
                    <button type="button" class="ad-link-btn w-100 w-sm-auto justify-content-center" id="submitButton"
                        style="background:linear-gradient(135deg,#f87171,#dc2626);"
                        data-bs-toggle="modal" data-bs-target="#konfirmasiPulangModal">
                        <i class="fas fa-check me-1"></i> Konfirmasi Absen Pulang
                    </button>
                </div>
            </form>
        </div>
    @elseif ($sudahCheckoutHariIni)
        {{-- ===== SUDAH CHECKOUT HARI INI: tidak boleh absen berangkat biasa lagi,
             tapi bisa buat "Absensi Tambahan" kalau ada orderan tambahan ===== --}}
        <div class="ad-status-card is-muted mb-3">
            <div class="ad-status-icon"><i class="fas fa-circle-check"></i></div>
            <div class="ad-status-body">
                <div class="ad-status-title">Absensi Hari Ini Selesai</div>
                <div class="ad-status-sub">Anda sudah absen berangkat & pulang hari ini</div>
            </div>
            <div class="ad-status-chip">
                <span class="chip chip-success chip-lg">Selesai</span>
            </div>
        </div>

        <div class="ad-section mb-3">
            <div class="ad-alert-soft">
                <i class="fas fa-info-circle me-1"></i>
                Absen berangkat hanya bisa dilakukan <strong>sekali per hari</strong>.
                Kalau ada <strong>orderan pekerjaan tambahan</strong> setelah Anda checkout
                tadi, gunakan tombol <strong>"Absensi Tambahan"</strong> di bawah ini.
            </div>

            <div id="tambahanTrigger" class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-3">
                <a href="{{ route('absensi.index') }}" class="ad-link-btn ad-link-btn-soft w-100 w-sm-auto justify-content-center">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
                <button type="button" class="ad-link-btn w-100 w-sm-auto justify-content-center"
                    style="background:linear-gradient(135deg,#fbbf24,#d97706);"
                    onclick="document.getElementById('tambahanTrigger').classList.add('d-none'); document.getElementById('tambahanForm').classList.remove('d-none');">
                    <i class="fas fa-plus me-1"></i> Absensi Tambahan
                </button>
            </div>

            <form action="{{ route('absensi.store') }}" method="POST" id="tambahanForm" class="d-none mt-3" data-no-auto-loading>
                @csrf
                <input type="hidden" name="id_kode" value="{{ $newId }}">
                <input type="hidden" name="is_tambahan" value="1">
                <input type="hidden" name="device_timestamp" id="device_timestamp">
                <input type="hidden" name="lat" id="geo_lat">
                <input type="hidden" name="lng" id="geo_lng">

                <div class="ad-alert-soft">
                    <i class="fas fa-info-circle me-1"></i>
                    Ini akan membuat <strong>sesi absensi tambahan</strong> untuk orderan
                    pekerjaan baru hari ini. Waktu perangkat Anda saat ini akan dicatat
                    sebagai waktu mulai sesi tambahan.
                </div>

                <div class="form-check form-switch mt-3">
                    <input class="form-check-input" type="checkbox" role="switch"
                        id="libur_nasional_tambahan" name="is_hari_libur_nasional" value="1">
                    <label class="form-check-label" for="libur_nasional_tambahan">
                        <i class="fas fa-flag me-1 text-danger"></i> Hari ini Hari Libur Nasional
                    </label>
                </div>

                <div class="ad-selfie-box mt-3" data-selfie-box>
                    <label class="form-label fw-semibold mb-2 d-block">
                        <i class="fas fa-camera me-1"></i> Selfie Verifikasi <span class="text-danger">*wajib</span>
                    </label>

                    <div class="ad-selfie-preview" data-selfie-preview>
                        <div class="ad-selfie-placeholder" data-selfie-placeholder>
                            <i class="fas fa-user-circle"></i>
                            <span>Belum ada selfie</span>
                        </div>
                        <video data-selfie-video autoplay playsinline muted class="d-none"></video>
                        <img data-selfie-img class="d-none" alt="Preview selfie">
                    </div>

                    <input type="hidden" name="selfie_data" data-selfie-input>

                    <div class="d-flex gap-2 mt-2 flex-wrap" data-selfie-controls>
                        <button type="button" class="ad-link-btn ad-link-btn-soft flex-fill justify-content-center" data-selfie-open>
                            <i class="fas fa-camera me-1"></i> Buka Kamera
                        </button>
                        <button type="button" class="ad-link-btn flex-fill justify-content-center d-none" style="background:linear-gradient(135deg,#34d399,#16a34a);" data-selfie-capture>
                            <i class="fas fa-circle-dot me-1"></i> Ambil Foto
                        </button>
                        <button type="button" class="ad-link-btn ad-link-btn-soft flex-fill justify-content-center d-none" data-selfie-retake>
                            <i class="fas fa-rotate-left me-1"></i> Ambil Ulang
                        </button>
                    </div>
                    <div class="ad-selfie-hint" data-selfie-hint>
                        Selfie wajib diambil langsung dari kamera (bukan unggah galeri) sebagai bukti kehadiran.
                        Foto akan otomatis ditempeli watermark verifikasi &amp; waktu.
                    </div>
                </div>

                <div class="ad-device-time mt-3">
                    <strong>Waktu Perangkat:</strong> <span id="current-date-time"></span>
                </div>
                <div class="text-center mt-2" id="statusLokasiBadge"></div>

                <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-3">
                    <button type="button" class="ad-link-btn ad-link-btn-soft w-100 w-sm-auto justify-content-center"
                        onclick="document.getElementById('tambahanForm').classList.add('d-none'); document.getElementById('tambahanTrigger').classList.remove('d-none');">
                        <i class="fas fa-times me-1"></i> Batal
                    </button>
                    <button type="submit" class="ad-link-btn w-100 w-sm-auto justify-content-center" id="submitButtonTambahan"
                        style="background:linear-gradient(135deg,#fbbf24,#d97706);">
                        <i class="fas fa-check me-1"></i> Konfirmasi Absensi Tambahan
                    </button>
                </div>
            </form>
        </div>
    @else
        {{-- ===== TIDAK ADA SESI AKTIF: Absen Berangkat ===== --}}
        <div class="ad-status-card is-idle mb-3">
            <div class="ad-status-icon"><i class="fas fa-sign-in-alt"></i></div>
            <div class="ad-status-body">
                <div class="ad-status-title">Absen Berangkat</div>
                <div class="ad-status-sub">Mulai sesi absensi hari ini</div>
            </div>
        </div>

        <div class="ad-section mb-3">
            <form action="{{ route('absensi.store') }}" method="POST" id="absensiForm" data-no-auto-loading>
                @csrf
                <input type="hidden" name="id_kode" value="{{ $newId }}">
                <input type="hidden" name="device_timestamp" id="device_timestamp">
                <input type="hidden" name="lat" id="geo_lat">
                <input type="hidden" name="lng" id="geo_lng">

                <div class="ad-alert-soft">
                    <i class="fas fa-info-circle me-1"></i>
                    Anda akan melakukan absensi berangkat. Waktu perangkat Anda saat ini akan
                    dicatat sebagai waktu mulai absensi. Setelah absensi berangkat, Anda dapat
                    membuka laporan kegiatan dari halaman detail absensi.
                </div>

                <div class="form-check form-switch mt-3">
                    <input class="form-check-input" type="checkbox" role="switch"
                        id="libur_nasional" name="is_hari_libur_nasional" value="1">
                    <label class="form-check-label" for="libur_nasional">
                        <i class="fas fa-flag me-1 text-danger"></i> Hari ini Hari Libur Nasional
                    </label>
                </div>

                <div class="ad-selfie-box mt-3" data-selfie-box>
                    <label class="form-label fw-semibold mb-2 d-block">
                        <i class="fas fa-camera me-1"></i> Selfie Verifikasi <span class="text-danger">*wajib</span>
                    </label>

                    <div class="ad-selfie-preview" data-selfie-preview>
                        <div class="ad-selfie-placeholder" data-selfie-placeholder>
                            <i class="fas fa-user-circle"></i>
                            <span>Belum ada selfie</span>
                        </div>
                        <video data-selfie-video autoplay playsinline muted class="d-none"></video>
                        <img data-selfie-img class="d-none" alt="Preview selfie">
                    </div>

                    <input type="hidden" name="selfie_data" data-selfie-input>

                    <div class="d-flex gap-2 mt-2 flex-wrap" data-selfie-controls>
                        <button type="button" class="ad-link-btn ad-link-btn-soft flex-fill justify-content-center" data-selfie-open>
                            <i class="fas fa-camera me-1"></i> Buka Kamera
                        </button>
                        <button type="button" class="ad-link-btn flex-fill justify-content-center d-none" style="background:linear-gradient(135deg,#34d399,#16a34a);" data-selfie-capture>
                            <i class="fas fa-circle-dot me-1"></i> Ambil Foto
                        </button>
                        <button type="button" class="ad-link-btn ad-link-btn-soft flex-fill justify-content-center d-none" data-selfie-retake>
                            <i class="fas fa-rotate-left me-1"></i> Ambil Ulang
                        </button>
                    </div>
                    <div class="ad-selfie-hint" data-selfie-hint>
                        Selfie wajib diambil langsung dari kamera (bukan unggah galeri) sebagai bukti kehadiran.
                        Foto akan otomatis ditempeli watermark verifikasi &amp; waktu.
                    </div>
                </div>

                <div class="ad-device-time mt-3">
                    <strong>Waktu Perangkat:</strong> <span id="current-date-time"></span>
                </div>

                <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-3">
                    <a href="{{ route('absensi.index') }}" class="ad-link-btn ad-link-btn-soft w-100 w-sm-auto justify-content-center">
                        <i class="fas fa-arrow-left me-1"></i> Kembali
                    </a>
                    <button type="submit" class="ad-link-btn w-100 w-sm-auto justify-content-center" id="submitButton"
                        style="background:linear-gradient(135deg,#34d399,#16a34a);">
                        <i class="fas fa-check me-1"></i> Konfirmasi Absensi Berangkat
                    </button>
                </div>
            </form>
        </div>
    @endif

    @if ($targetAbsensi && $targetAbsensi->id !== optional($activeAbsensi)->id)
        {{-- Info laporan tertunda dari sesi sebelumnya (tidak memblokir absen berangkat) --}}
        @php $statusLap = $targetAbsensi->status_laporan; @endphp
        <div class="ad-mini-card {{ $statusLap === 'terlambat' ? 'is-danger' : 'is-warning' }}">
            <div class="ad-mini-text">
                <i class="fas fa-hourglass-half me-1"></i>
                Anda masih punya laporan kegiatan yang belum lengkap dari sesi
                {{ $targetAbsensi->wktu_mul_abs->format('d-m-Y') }}
                ({{ $statusLap === 'terlambat' ? 'sudah lewat tempo' : 'batas ' . $targetAbsensi->batas_laporan->format('d-m-Y H:i') }}).
            </div>
            <a href="{{ route('absensi.show', $targetAbsensi->id) }}" class="ad-link-btn ad-link-btn-soft">
                <i class="fas fa-arrow-right me-1"></i> Lengkapi
            </a>
        </div>
    @endif

</div>

{{-- Modal konfirmasi Absen Pulang (ganti native confirm() browser) --}}
<div class="modal fade" id="konfirmasiPulangModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:18px; border:none;">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center pt-0">
                <i class="fas fa-sign-out-alt fa-3x text-danger mb-3"></i>
                <h5 class="fw-semibold mb-2">Absen Pulang Sekarang?</h5>
                <p class="text-muted mb-0">Waktu perangkat Anda saat ini akan dicatat sebagai waktu pulang.</p>
            </div>
            <div class="modal-footer border-0 justify-content-center pb-4">
                <button type="button" class="btn btn-secondary px-4 rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger px-4 rounded-pill" id="konfirmasiPulangSubmit">
                    <i class="fas fa-check me-1"></i> Ya, Absen Pulang
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal peringatan jam/tanggal perangkat tidak sesuai (ganti native alert() browser) --}}
<div class="modal fade" id="jamTidakSesuaiModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:18px; border:none;">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center pt-0">
                <i class="fas fa-triangle-exclamation fa-3x text-warning mb-3"></i>
                <h5 class="fw-semibold mb-2">Absensi Tidak Bisa Dilakukan</h5>
                <p class="text-muted mb-0">
                    Jam/tanggal di perangkat Anda tampaknya diubah atau tidak sesuai dengan waktu server.
                    Aktifkan pengaturan tanggal &amp; waktu otomatis di HP Anda, lalu muat ulang halaman ini
                    dan coba lagi.
                </p>
            </div>
            <div class="modal-footer border-0 justify-content-center pb-4">
                <button type="button" class="btn btn-warning px-4 rounded-pill" data-bs-dismiss="modal">Mengerti</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .ad-page { padding: 0 .25rem 2rem; max-width: 640px; margin: 0 auto; }

    .ad-header {
        display: flex; flex-wrap: wrap; gap: .75rem;
        justify-content: space-between; align-items: center;
        margin: 1rem 0 1.25rem;
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
    }
    .ad-title { font-weight: 700; color: var(--text-dark, #1f2937); margin: 0 0 .1rem; }
    .ad-breadcrumb { font-size: .8rem; }

    .ad-alert { border-radius: 14px; border: none; }

    .ad-icon-btn {
        width: 38px; height: 38px; display: flex; align-items: center; justify-content: center;
        border-radius: 10px; background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb);
        border: none; text-decoration: none; font-size: .9rem; cursor: pointer; flex-shrink: 0;
    }

    .ad-clock-card {
        background: linear-gradient(135deg, #1f2937, #111827); color: #fff;
        border-radius: 18px; padding: 1.4rem 1.25rem; text-align: center;
        box-shadow: 0 2px 10px rgba(17,24,39,.12);
    }
    .ad-clock-icon { color: #facc15; font-size: 1.4rem; margin-bottom: .4rem; }
    .ad-clock-label { font-size: .78rem; color: #9ca3af; margin-bottom: .2rem; }
    .ad-clock-value { font-size: 2.1rem; font-weight: 700; color: #facc15; font-family: 'Courier New', monospace; letter-spacing: 1px; }
    .ad-clock-date { font-size: .82rem; color: #9ca3af; margin-top: .2rem; }

    .ad-status-card {
        display: flex; align-items: center; gap: 1rem;
        background: #fff; border-radius: 18px; padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(17,24,39,.06); border: 1px solid var(--border-color, #e5e7eb);
        position: relative; overflow: hidden;
    }
    .ad-status-card::before {
        content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 5px;
    }
    .ad-status-card.is-idle::before   { background: #22c55e; }
    .ad-status-card.is-danger::before { background: #dc2626; }
    .ad-status-card.is-muted::before  { background: #64748b; }

    .ad-status-icon {
        width: 46px; height: 46px; min-width: 46px; border-radius: 14px;
        display: flex; align-items: center; justify-content: center; font-size: 1.15rem;
        background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb);
    }
    .ad-status-card.is-idle .ad-status-icon   { background: #dcfce7; color: #15803d; }
    .ad-status-card.is-danger .ad-status-icon { background: #fee2e2; color: #b91c1c; }
    .ad-status-card.is-muted .ad-status-icon  { background: #f1f5f9; color: #475569; }

    .ad-status-body { flex: 1; min-width: 0; }
    .ad-status-title { font-weight: 700; font-size: 1.02rem; color: var(--text-dark, #1f2937); }
    .ad-status-sub   { font-size: .85rem; color: var(--text-light, #6b7280); margin-top: 2px; }
    .ad-status-chip  { flex-shrink: 0; align-self: center; }

    .ad-section { background: #fff; border-radius: 18px; border: 1px solid var(--border-color, #e5e7eb);
        box-shadow: 0 2px 10px rgba(17,24,39,.05); padding: 1.1rem 1.1rem 1.25rem; }

    .ad-alert-soft {
        background: var(--light-blue, #eff6ff); border: 1px solid #bfdbfe; border-radius: 14px;
        padding: .8rem 1rem; font-size: .85rem; color: #1e40af;
    }
    .ad-note { font-size: .8rem; color: var(--text-light, #6b7280); }
    .ad-device-time { text-align: center; font-size: .88rem; color: var(--text-dark, #1f2937); }

    .ad-mini-card {
        display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; justify-content: space-between;
        background: var(--light-blue, #eff6ff); border: 1px solid #bfdbfe; border-radius: 16px;
        padding: .85rem 1.1rem; margin-top: 1rem; font-size: .85rem;
    }
    .ad-mini-card.is-warning { background: #fffbeb; border-color: #fde68a; }
    .ad-mini-card.is-danger  { background: #fef2f2; border-color: #fecaca; }
    .ad-mini-text { flex: 1 1 200px; color: var(--text-dark, #1f2937); }

    .chip {
        display: inline-flex; align-items: center; padding: .28rem .7rem; border-radius: 999px;
        font-size: .75rem; font-weight: 600; white-space: nowrap;
    }
    .chip-lg { padding: .4rem .9rem; font-size: .8rem; }
    .chip-success { background: #dcfce7; color: #15803d; }
    .chip-warning { background: #fef3c7; color: #b45309; }
    .chip-danger  { background: #fee2e2; color: #b91c1c; }

    .ad-link-btn {
        display: inline-flex; align-items: center; padding: .6rem 1.1rem; border-radius: 999px;
        background: var(--primary-blue, #2563eb); color: #fff; font-weight: 600; font-size: .9rem;
        text-decoration: none; border: none; cursor: pointer;
    }
    .ad-link-btn:hover { color: #fff; opacity: .92; }
    .ad-link-btn-soft { background: var(--light-blue, #eff6ff); color: var(--primary-blue, #2563eb); }

    .ad-selfie-box {
        background: #f9fafb; border: 1px dashed #d1d5db; border-radius: 16px; padding: 1rem;
    }
    .ad-selfie-preview {
        position: relative; width: 100%; max-width: 280px; aspect-ratio: 3 / 4; margin: 0 auto;
        background: #111827; border-radius: 14px; overflow: hidden;
        display: flex; align-items: center; justify-content: center;
    }
    .ad-selfie-preview video, .ad-selfie-preview img {
        width: 100%; height: 100%; object-fit: cover;
    }
    /* Preview kamera depan dicerminkan (seperti kamera selfie HP pada
       umumnya) supaya nyaman dipakai framing diri sendiri — gerakan ke kanan
       di layar = gerakan tangan kanan asli. Foto HASIL (setelah "Ambil
       Foto") juga sengaja digambar mirrored (lihat JS ambilFoto()), supaya
       hasilnya konsisten persis seperti yang dilihat driver di preview. */
    .ad-selfie-preview video {
        transform: scaleX(-1);
    }
    .ad-selfie-placeholder {
        display: flex; flex-direction: column; align-items: center; gap: .4rem;
        color: #9ca3af; font-size: .8rem;
    }
    .ad-selfie-placeholder i { font-size: 2.6rem; }
    .ad-selfie-hint { font-size: .76rem; color: var(--text-light, #6b7280); margin-top: .6rem; }
    .ad-selfie-box.is-ok { border-style: solid; border-color: #16a34a; }
    .ad-selfie-box.is-missing { border-color: #dc2626; }
</style>
@endpush

@push('scripts')
<script>
    // ===== Pengambilan lokasi =====
    // PENTING: sebelumnya lokasi diambil "diam-diam" di awal load dan form
    // langsung bisa submit tanpa menunggu hasilnya selesai. Di HP, GPS/
    // positioning butuh beberapa detik (jauh lebih lambat dari desktop yang
    // biasanya pakai WiFi-positioning instan) — kalau driver menekan tombol
    // submit sebelum proses ini selesai, lat/lng terkirim KOSONG. Makanya
    // sekarang prosesnya dibuat sebagai Promise yang BISA ditunggu (lihat
    // ambilLokasiPromise di bawah), dan setiap submit form menunggu promise
    // ini selesai dulu (lihat handler submit di bawah).
    var STATUS_LOKASI = 'proses'; // 'proses' | 'berhasil' | 'gagal'
    var PESAN_GAGAL_LOKASI = '';

    function renderStatusLokasi() {
        var el = document.getElementById('statusLokasiBadge');
        if (!el) return;
        if (STATUS_LOKASI === 'proses') {
            el.innerHTML = '';
        } else if (STATUS_LOKASI === 'berhasil') {
            el.innerHTML = '';
        } else {
            el.innerHTML = '' +
                '';
        }
    }

    function isiInputLokasi(lat, lng) {
        document.querySelectorAll('#geo_lat').forEach(function (el) { el.value = lat; });
        document.querySelectorAll('#geo_lng').forEach(function (el) { el.value = lng; });
    }

    var resolverLokasi = null;

    function mulaiAmbilLokasi() {
        STATUS_LOKASI = 'proses';
        PESAN_GAGAL_LOKASI = '';
        renderStatusLokasi();

        var promise = new Promise(function (resolve) {
            resolverLokasi = resolve;

            if (!navigator.geolocation) {
                STATUS_LOKASI = 'gagal';
                PESAN_GAGAL_LOKASI = 'Perangkat/browser tidak mendukung lokasi';
                renderStatusLokasi();
                resolve();
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    isiInputLokasi(pos.coords.latitude, pos.coords.longitude);
                    STATUS_LOKASI = 'berhasil';
                    renderStatusLokasi();
                    resolve();
                },
                function (err) {
                    STATUS_LOKASI = 'gagal';
                    if (err.code === 1) {
                        PESAN_GAGAL_LOKASI = 'Izin lokasi ditolak. Aktifkan izin Lokasi untuk aplikasi/browser ini di pengaturan HP Anda.';
                    } else if (err.code === 2) {
                        PESAN_GAGAL_LOKASI = 'Lokasi tidak tersedia. Pastikan GPS/Lokasi di HP sedang aktif.';
                    } else {
                        PESAN_GAGAL_LOKASI = 'Pengambilan lokasi memakan waktu terlalu lama (timeout).';
                    }
                    renderStatusLokasi();
                    resolve();
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        });

        window.ambilLokasiPromise = promise;
        return promise;
    }

    function ambilLokasiUlang() {
        mulaiAmbilLokasi();
    }

    // PENTING (khusus iOS, PWA yang di-"Add to Home Screen"): WebKit/Safari
    // standalone web app TIDAK akan menampilkan prompt izin lokasi sama
    // sekali kalau navigator.geolocation.getCurrentPosition() dipanggil
    // otomatis saat halaman dimuat (tanpa gesture user) — beda dari tab
    // Safari biasa yang masih mau menampilkan prompt walau dipanggil
    // otomatis. Driver biasanya sudah pernah "Allow" di tab Safari biasa,
    // tapi begitu dibuka dari ikon PWA, pemanggilan otomatis ini gagal diam-
    // diam (STATUS_LOKASI jadi 'gagal' tanpa prompt pernah muncul).
    //
    // Makanya sekarang TIDAK dipanggil otomatis di awal load. Baru dipanggil
    // saat ada gesture user yang pertama (tap/klik di mana saja di halaman
    // ini — supaya proses lokasi tetap bisa mulai lebih awal sebelum submit,
    // bukan menunggu sampai tombol submit ditekan), dengan fallback di
    // tungguLokasiLaluJalankan() kalau user langsung menekan submit tanpa
    // sempat tap area lain dulu.
    var lokasiSudahDimulai = false;

    function pastikanLokasiDimulai() {
        if (lokasiSudahDimulai) return;
        lokasiSudahDimulai = true;
        mulaiAmbilLokasi();
    }

    ['pointerdown', 'touchstart', 'click'].forEach(function (evt) {
        document.addEventListener(evt, pastikanLokasiDimulai, { once: true, passive: true });
    });

    // Tampilkan status "menunggu tap" dulu sebelum gesture pertama terjadi,
    // supaya driver tidak bingung lihat badge kosong.
    (function tampilkanStatusAwal() {
        var el = document.getElementById('statusLokasiBadge');
        if (el) {
            el.innerHTML = '';
        }
    })();

    // Dipanggil oleh handler submit form sebelum benar-benar mengirim —
    // menunggu proses ambil lokasi selesai (berhasil ATAU gagal), supaya
    // tidak ada lagi submit yang "mendahului" proses GPS.
    function tungguLokasiLaluJalankan(callback) {
        // Submit/klik tombol itu sendiri juga gesture user yang valid — kalau
        // karena suatu hal proses lokasi belum sempat dimulai (mis. driver
        // langsung pencet submit tanpa tap area lain dulu), mulai di sini.
        pastikanLokasiDimulai();

        var submitBtns = document.querySelectorAll('#submitButton, #submitButtonTambahan');
        if (STATUS_LOKASI === 'proses') {
            submitBtns.forEach(function (b) { b.disabled = true; b.dataset.textAsli = b.innerHTML; b.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Menunggu lokasi...'; });
        }
        window.ambilLokasiPromise.then(function () {
            submitBtns.forEach(function (b) {
                b.disabled = false;
                if (b.dataset.textAsli) b.innerHTML = b.dataset.textAsli;
            });
            callback();
        });
    }

    // Waktu server saat halaman ini dimuat (dikirim dari backend), dipakai
    // untuk mendeteksi kalau jam/tanggal HP driver diubah manual sebelum
    // submit. performance.now() di bawah ini monotonic (terus berjalan maju
    // mengikuti waktu nyata) dan TIDAK ikut berubah walau user mengubah jam
    // sistem perangkatnya, jadi dipakai sebagai acuan "berapa detik sudah
    // berlalu sejak halaman dibuka" yang tidak bisa dimanipulasi dari jam HP.
    var SERVER_NOW_MS_SAAT_LOAD = {{ $serverNowMs }};
    var PERF_SAAT_LOAD = performance.now();
    var TOLERANSI_DRIFT_MS = 5 * 60 * 1000; // 5 menit, samakan dengan toleransi di server

    // ===== Selfie wajib (check-in) =====
    // Driver WAJIB ambil foto langsung dari kamera depan (bukan upload file
    // dari galeri) sebagai bukti kehadiran. Foto ditempel watermark +
    // timestamp akurat di SERVER (lihat AbsensiDriverController::
    // simpanSelfieDenganWatermark) supaya tidak bisa dipalsukan dengan
    // mengedit jam HP. Browser hanya mengambil foto mentah lalu
    // mengirimnya sebagai base64 lewat input hidden "selfie_data"; satu
    // halaman ini bisa punya lebih dari satu box selfie (form Absen
    // Berangkat & form Absensi Tambahan), jadi semua fungsi di bawah
    // bekerja per-elemen, bukan global tunggal.
    var selfieStreams = new WeakMap(); // <video> -> MediaStream aktif

    function setupSelfieBox(box) {
        var video = box.querySelector('[data-selfie-video]');
        var img = box.querySelector('[data-selfie-img]');
        var placeholder = box.querySelector('[data-selfie-placeholder]');
        var input = box.querySelector('[data-selfie-input]');
        var btnOpen = box.querySelector('[data-selfie-open]');
        var btnCapture = box.querySelector('[data-selfie-capture]');
        var btnRetake = box.querySelector('[data-selfie-retake]');
        var hint = box.querySelector('[data-selfie-hint]');

        function tampilkanPlaceholder() {
            placeholder.classList.remove('d-none');
            video.classList.add('d-none');
            img.classList.add('d-none');
            btnOpen.classList.remove('d-none');
            btnCapture.classList.add('d-none');
            btnRetake.classList.add('d-none');
        }

        function hentikanKamera() {
            var stream = selfieStreams.get(video);
            if (stream) {
                stream.getTracks().forEach(function (t) { t.stop(); });
                selfieStreams.delete(video);
            }
            video.srcObject = null;
        }

        function bukaKamera() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                hint.textContent = 'Browser ini tidak mendukung akses kamera. Gunakan browser lain atau aplikasi yang lebih baru.';
                hint.style.color = '#dc2626';
                return;
            }
            navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 960 } },
                audio: false
            }).then(function (stream) {
                selfieStreams.set(video, stream);
                video.srcObject = stream;
                placeholder.classList.add('d-none');
                img.classList.add('d-none');
                video.classList.remove('d-none');
                btnOpen.classList.add('d-none');
                btnCapture.classList.remove('d-none');
                btnRetake.classList.add('d-none');
            }).catch(function (err) {
                hint.textContent = 'Tidak bisa mengakses kamera (izin ditolak / tidak tersedia). Aktifkan izin kamera untuk situs ini di pengaturan browser/HP Anda, lalu coba lagi.';
                hint.style.color = '#dc2626';
            });
        }

        function ambilFoto() {
            var canvas = document.createElement('canvas');
            var w = video.videoWidth || 720;
            var h = video.videoHeight || 960;
            canvas.width = w;
            canvas.height = h;

            // Foto hasil digambar MIRRORED juga, biar sama persis dengan apa
            // yang dilihat driver di preview kamera (CSS scaleX(-1) di atas)
            // — bukan dibalik ke orientasi "asli" kamera.
            var ctx = canvas.getContext('2d');
            ctx.translate(w, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0, w, h);

            var dataUrl = canvas.toDataURL('image/jpeg', 0.85);
            input.value = dataUrl;
            img.src = dataUrl;

            hentikanKamera();
            video.classList.add('d-none');
            img.classList.remove('d-none');
            placeholder.classList.add('d-none');
            btnCapture.classList.add('d-none');
            btnRetake.classList.remove('d-none');

            box.classList.add('is-ok');
            box.classList.remove('is-missing');
            hint.style.color = '';
            hint.textContent = 'Selfie berhasil diambil. Foto akan otomatis ditempeli watermark verifikasi & waktu saat dikirim.';
        }

        function ambilUlang() {
            input.value = '';
            box.classList.remove('is-ok');
            bukaKamera();
        }

        btnOpen.addEventListener('click', bukaKamera);
        btnCapture.addEventListener('click', ambilFoto);
        btnRetake.addEventListener('click', ambilUlang);

        // Hentikan kamera kalau drivernya pindah halaman/tab supaya lampu
        // kamera tidak terus menyala sia-sia.
        window.addEventListener('pagehide', hentikanKamera);
    }

    document.querySelectorAll('[data-selfie-box]').forEach(setupSelfieBox);

    // Dipanggil sebelum submit form yang punya box selfie: true kalau sudah
    // ada foto, atau false + sorot box selfie & tampilkan modal peringatan
    // kalau belum (mis. driver langsung pencet submit tanpa ambil foto).
    function selfieWajibTerpenuhi(form) {
        var box = form.querySelector('[data-selfie-box]');
        if (!box) return true; // form ini (mis. Absen Pulang) tidak pakai selfie

        var input = box.querySelector('[data-selfie-input]');
        if (input && input.value) return true;

        box.classList.add('is-missing');
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
        var hint = box.querySelector('[data-selfie-hint]');
        if (hint) {
            hint.textContent = 'Selfie wajib diambil sebelum absen. Tekan "Buka Kamera" lalu "Ambil Foto".';
            hint.style.color = '#dc2626';
        }
        return false;
    }

    $(document).ready(function() {
        // Update current date and time (dipakai pada input device_timestamp)
        function updateDateTime() {
            var now = new Date();
            var options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            };
            document.getElementById('current-date-time').textContent = now.toLocaleDateString('id-ID', options);
        }

        updateDateTime();
        setInterval(updateDateTime, 1000);

        // Cek drift jam perangkat vs server. Return true kalau aman, atau
        // false + tampilkan modal peringatan (bukan alert() bawaan browser,
        // supaya tampilannya konsisten dengan PWA) kalau menyimpang.
        function jamPerangkatValid() {
            var now = new Date();
            var elapsedMs = performance.now() - PERF_SAAT_LOAD;
            var expectedNowMs = SERVER_NOW_MS_SAAT_LOAD + elapsedMs;
            var driftMs = Math.abs(now.getTime() - expectedNowMs);

            if (driftMs > TOLERANSI_DRIFT_MS) {
                var modalEl = document.getElementById('jamTidakSesuaiModal');
                if (modalEl) {
                    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                    modal.show();
                }
                return false;
            }
            return true;
        }

        function isiDeviceTimestamp() {
            var now = new Date();
            var year = now.getFullYear();
            var month = String(now.getMonth() + 1).padStart(2, '0');
            var day = String(now.getDate()).padStart(2, '0');
            var hours = String(now.getHours()).padStart(2, '0');
            var minutes = String(now.getMinutes()).padStart(2, '0');
            var seconds = String(now.getSeconds()).padStart(2, '0');
            var localDateTime = year + '-' + month + '-' + day + ' ' + hours + ':' + minutes + ':' + seconds;
            $('#device_timestamp').val(localDateTime);
            console.log("Submitting local time: " + localDateTime);
        }

        var absensiForm = document.getElementById('absensiForm');

        // Form Absen Berangkat (submit langsung lewat tombol submit biasa).
        // e.preventDefault() dulu SELALU, lalu submit ulang manual setelah
        // lokasi selesai diambil (tungguLokasiLaluJalankan) — supaya lat/lng
        // dipastikan sudah terisi sebelum form benar-benar terkirim.
        $(absensiForm).on('submit', function(e) {
            e.preventDefault();
            if (!jamPerangkatValid()) {
                return false;
            }
            if (!selfieWajibTerpenuhi(absensiForm)) {
                return false;
            }
            tungguLokasiLaluJalankan(function () {
                isiDeviceTimestamp();
                absensiForm.submit();
            });
        });

        // Form Absensi Tambahan (muncul setelah checkout hari ini, kalau ada
        // orderan pekerjaan tambahan) — perilakunya sama seperti Absen Berangkat.
        var tambahanForm = document.getElementById('tambahanForm');
        $(tambahanForm).on('submit', function(e) {
            e.preventDefault();
            if (!jamPerangkatValid()) {
                return false;
            }
            if (!selfieWajibTerpenuhi(tambahanForm)) {
                return false;
            }
            tungguLokasiLaluJalankan(function () {
                isiDeviceTimestamp();
                tambahanForm.submit();
            });
        });

        // Form Absen Pulang: tombolnya cuma membuka modal konfirmasi dulu
        // (lihat data-bs-target di tombol "Konfirmasi Absen Pulang"). Submit
        // sesungguhnya terjadi saat tombol "Ya, Absen Pulang" di modal ditekan.
        $('#konfirmasiPulangSubmit').on('click', function() {
            var tombolKonfirmasiPulang = this;
            if (window.AppLoading) window.AppLoading.lock(tombolKonfirmasiPulang);
            if (!jamPerangkatValid()) {
                // Tutup modal konfirmasi, modal peringatan jam akan tampil menggantikannya.
                var konfirmasiModalEl = document.getElementById('konfirmasiPulangModal');
                var konfirmasiModal = bootstrap.Modal.getInstance(konfirmasiModalEl);
                if (konfirmasiModal) konfirmasiModal.hide();
                if (window.AppLoading) window.AppLoading.unlock(tombolKonfirmasiPulang);
                return;
            }
            if (!selfieWajibTerpenuhi(absensiForm)) {
                // Tutup modal konfirmasi supaya driver bisa lihat & isi box selfie.
                var konfirmasiModalEl2 = document.getElementById('konfirmasiPulangModal');
                var konfirmasiModal2 = bootstrap.Modal.getInstance(konfirmasiModalEl2);
                if (konfirmasiModal2) konfirmasiModal2.hide();
                if (window.AppLoading) window.AppLoading.unlock(tombolKonfirmasiPulang);
                return;
            }
            tungguLokasiLaluJalankan(function () {
                isiDeviceTimestamp();
                absensiForm.submit();
            });
        });
    });

    function updateClock() {
        const now = new Date();
        const h = String(now.getHours()).padStart(2,'0');
        const m = String(now.getMinutes()).padStart(2,'0');
        const s = String(now.getSeconds()).padStart(2,'0');
        document.getElementById('live-clock').textContent = `${h}:${m}:${s}`;
        const days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
        const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        document.getElementById('live-date').textContent =
            `${days[now.getDay()]}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
    }
    updateClock(); setInterval(updateClock, 1000);
</script>
@endpush
