{{-- Badge status laporan kegiatan untuk 1 baris absensi.
     Dipakai di kartu riwayat pada absensi-driver/index & absensi-driver/show. --}}
@php
    $status = $absensi->status_laporan;
@endphp

@if($status === 'berjalan')
    <span class="chip chip-muted"><i class="fas fa-circle-notch me-1"></i>Sesi berjalan</span>
@elseif($status === 'lengkap')
    <span class="chip chip-success"><i class="fas fa-check me-1"></i>Lengkap</span>
@elseif($status === 'terlambat')
    <span class="chip chip-danger"><i class="fas fa-exclamation-triangle me-1"></i>Terlambat</span>
@else
    <span class="chip chip-warning countdown-badge"
          data-deadline="{{ $absensi->batas_laporan->toIso8601String() }}">
        <i class="fas fa-hourglass-half me-1"></i>menghitung...
    </span>
@endif
