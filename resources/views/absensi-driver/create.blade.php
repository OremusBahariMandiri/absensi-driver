@extends('layouts.app')

@section('content')
<div class="container-fluid px-2 px-md-4">
    <h1 class="mt-3 mt-md-4 fs-3 fs-md-2">Absensi Hari Ini</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('absensi.index') }}">Absensi Driver</a></li>
        <li class="breadcrumb-item active">Absensi Hari Ini</li>
    </ol>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-md-6">

            @if ($activeAbsensi)
                {{-- ── SESI AKTIF: tampilkan form Absen Pulang ── --}}
                <div class="card mb-3 border-danger">
                    <div class="card-header bg-danger text-white">
                        <i class="fas fa-sign-out-alt me-1"></i> Absen Pulang
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-1"></i>
                            Anda sedang dalam sesi absensi sejak
                            <strong>{{ $activeAbsensi->wktu_mul_abs->format('d-m-Y H:i:s') }}</strong>.
                            Waktu perangkat Anda saat ini akan dicatat sebagai waktu pulang.
                        </div>

                        <p class="text-muted small">
                            Setelah absen pulang, laporan kegiatan hari ini masih bisa dilengkapi
                            maksimal <strong>2 hari</strong> ke depan melalui halaman detail absensi.
                        </p>

                        <form action="{{ route('absensi.clockOut', $activeAbsensi->id) }}" method="POST" id="absensiForm">
                            @csrf
                            <input type="hidden" name="device_timestamp" id="device_timestamp">
                            <input type="hidden" name="lat" id="geo_lat">
                            <input type="hidden" name="lng" id="geo_lng">

                            <div class="text-center mb-3">
                                <strong>Tanggal & Waktu Perangkat: </strong><span id="current-date-time"></span>
                            </div>

                            <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-4">
                                <a href="{{ route('absensi.index') }}" class="btn btn-secondary w-100 w-sm-auto">
                                    <i class="fas fa-arrow-left me-1"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-danger w-100 w-sm-auto" id="submitButton"
                                    onclick="return confirm('Absen pulang sekarang?')">
                                    <i class="fas fa-check me-1"></i> Konfirmasi Absen Pulang
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                {{-- ── TIDAK ADA SESI AKTIF: tampilkan form Absen Berangkat ── --}}
                <div class="card mb-3">
                    <div class="card-header bg-success text-white">
                        <i class="fas fa-sign-in-alt me-1"></i> Absen Berangkat
                    </div>
                    <div class="card-body">
                        <form action="{{ route('absensi.store') }}" method="POST" id="absensiForm">
                            @csrf
                            <input type="hidden" name="id_kode" value="{{ $newId }}">
                            <input type="hidden" name="device_timestamp" id="device_timestamp">
                            <input type="hidden" name="lat" id="geo_lat">
                            <input type="hidden" name="lng" id="geo_lng">

                            <div class="alert alert-info">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-info-circle me-3 fa-2x"></i>
                                    <div>
                                        <p class="mb-0">Anda akan melakukan absensi berangkat. Waktu perangkat Anda saat ini akan dicatat sebagai waktu mulai absensi.</p>
                                        <p class="mb-0">Setelah absensi berangkat, Anda dapat membuka laporan kegiatan dari halaman detail absensi.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col-12 text-center">
                                    <p><strong>Tanggal & Waktu Perangkat: </strong><span id="current-date-time"></span></p>
                                </div>
                            </div>

                            <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-4">
                                <a href="{{ route('absensi.index') }}" class="btn btn-secondary w-100 w-sm-auto">
                                    <i class="fas fa-arrow-left me-1"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-success w-100 w-sm-auto" id="submitButton">
                                    <i class="fas fa-check me-1"></i> Konfirmasi Absensi Berangkat
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            @if ($targetAbsensi && $targetAbsensi->id !== optional($activeAbsensi)->id)
                {{-- Info laporan tertunda dari sesi sebelumnya (tidak memblokir absen berangkat) --}}
                @php $statusLap = $targetAbsensi->status_laporan; @endphp
                <div class="alert {{ $statusLap === 'terlambat' ? 'alert-danger' : 'alert-warning' }} small">
                    <i class="fas fa-hourglass-half me-1"></i>
                    Anda masih punya laporan kegiatan yang belum lengkap dari sesi
                    {{ $targetAbsensi->wktu_mul_abs->format('d-m-Y') }}
                    ({{ $statusLap === 'terlambat' ? 'sudah lewat tempo' : 'batas ' . $targetAbsensi->batas_laporan->format('d-m-Y H:i') }}).
                    <a href="{{ route('absensi.show', $targetAbsensi->id) }}" class="fw-semibold">Lengkapi sekarang &raquo;</a>
                </div>
            @endif
        </div>

        <div class="col-12 col-md-6">
            <div class="card bg-dark text-white mb-3">
                <div class="card-body text-center py-4">
                    <i class="fas fa-clock fa-2x mb-2 text-warning"></i>
                    <div class="text-muted small mb-1">Waktu Sekarang</div>
                    <div id="live-clock" class="display-5 fw-bold text-warning font-monospace">00:00:00</div>
                    <div id="live-date" class="text-muted mt-1 small"></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Ambil koordinat lokasi secara diam-diam saat halaman dibuka (tanpa
    // alert/notifikasi apapun ke driver). Browser tetap akan menampilkan
    // izin akses lokasi bawaannya sendiri (tidak bisa dihilangkan karena itu
    // kontrol keamanan browser, bukan notifikasi dari aplikasi ini) — kalau
    // driver menolak atau perangkatnya tidak mendukung, absensi tetap jalan
    // seperti biasa tanpa koordinat, tidak ada pesan error yang ditampilkan.
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                var latEl = document.getElementById('geo_lat');
                var lngEl = document.getElementById('geo_lng');
                if (latEl) latEl.value = pos.coords.latitude;
                if (lngEl) lngEl.value = pos.coords.longitude;
            },
            function () {
                // Diam saja kalau ditolak / gagal / timeout — tidak memblokir absensi.
            },
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
        );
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

        // Set the device timestamp when form is submitted
        $('#absensiForm').on('submit', function(e) {
            var now = new Date();

            // Perkirakan waktu sekarang yang SEHARUSNYA, berdasarkan waktu server
            // saat halaman dimuat + waktu nyata yang sudah berlalu (performance.now()).
            var elapsedMs = performance.now() - PERF_SAAT_LOAD;
            var expectedNowMs = SERVER_NOW_MS_SAAT_LOAD + elapsedMs;
            var driftMs = Math.abs(now.getTime() - expectedNowMs);

            if (driftMs > TOLERANSI_DRIFT_MS) {
                e.preventDefault();
                alert('Absensi tidak bisa dilakukan: jam/tanggal di perangkat Anda tampaknya diubah atau tidak sesuai dengan waktu server. Aktifkan pengaturan tanggal & waktu otomatis di HP Anda, lalu muat ulang halaman ini dan coba lagi.');
                return false;
            }

            var year = now.getFullYear();
            var month = String(now.getMonth() + 1).padStart(2, '0');
            var day = String(now.getDate()).padStart(2, '0');
            var hours = String(now.getHours()).padStart(2, '0');
            var minutes = String(now.getMinutes()).padStart(2, '0');
            var seconds = String(now.getSeconds()).padStart(2, '0');

            var localDateTime = year + '-' + month + '-' + day + ' ' + hours + ':' + minutes + ':' + seconds;
            $('#device_timestamp').val(localDateTime);

            console.log("Submitting local time: " + localDateTime);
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
