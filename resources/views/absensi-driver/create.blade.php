@extends('layouts.app')

@section('content')
<div class="container-fluid px-2 px-md-4">
    <h1 class="mt-3 mt-md-4 fs-3 fs-md-2">Absensi Berangkat</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('absensi.index') }}">Absensi Driver</a></li>
        <li class="breadcrumb-item active">Absensi Berangkat</li>
    </ol>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-sign-in-alt me-1"></i>
            Formulir Absensi Berangkat
        </div>
        <div class="card-body">
            <form action="{{ route('absensi.store') }}" method="POST" id="absensiForm">
                @csrf

                <input type="hidden" name="id_kode" value="{{ $newId }}">
                <input type="hidden" name="device_timestamp" id="device_timestamp">

                <div class="alert alert-info">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-info-circle me-3 fa-2x"></i>
                        <div>
                            <p class="mb-0">Anda akan melakukan absensi berangkat. Waktu perangkat Anda saat ini akan dicatat sebagai waktu mulai absensi.</p>
                            <p class="mb-0">Setelah absensi berangkat, Anda dapat menambahkan pekerjaan baru.</p>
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
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Update current date and time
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
        $('#absensiForm').on('submit', function() {
            var now = new Date();

            // Format as YYYY-MM-DD HH:MM:SS in local timezone
            var year = now.getFullYear();
            var month = String(now.getMonth() + 1).padStart(2, '0');
            var day = String(now.getDate()).padStart(2, '0');
            var hours = String(now.getHours()).padStart(2, '0');
            var minutes = String(now.getMinutes()).padStart(2, '0');
            var seconds = String(now.getSeconds()).padStart(2, '0');

            var localDateTime = year + '-' + month + '-' + day + ' ' + hours + ':' + minutes + ':' + seconds;
            $('#device_timestamp').val(localDateTime);

            // Also log the time being submitted for debugging
            console.log("Submitting local time: " + localDateTime);
        });
    });
</script>
@endpush