@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Detail Log Aktivitas</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('log-aktivitas.index') }}">Log Aktivitas</a></li>
        <li class="breadcrumb-item active">Detail</li>
    </ol>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-circle-info me-1"></i> Informasi
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><strong>Waktu</strong></div>
                <div class="col-md-9">{{ $log->created_at?->format('d-m-Y H:i:s') }}</div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-3"><strong>Pengguna</strong></div>
                <div class="col-md-9">{{ $log->user_nama ?? 'System' }} @if($log->user_nrk) ({{ $log->user_nrk }}) @endif</div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-3"><strong>Aktivitas</strong></div>
                <div class="col-md-9"><span class="badge {{ $log->aktivitas_badge }}">{{ $log->aktivitas_label }}</span></div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-3"><strong>Modul</strong></div>
                <div class="col-md-9">{{ $log->modul ? ucwords(str_replace('-', ' ', $log->modul)) : '-' }}</div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-3"><strong>Deskripsi</strong></div>
                <div class="col-md-9">{{ $log->deskripsi }}</div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-3"><strong>IP Address</strong></div>
                <div class="col-md-9">{{ $log->ip_address }}</div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-3"><strong>User Agent</strong></div>
                <div class="col-md-9 text-break">{{ $log->user_agent }}</div>
            </div>
        </div>
    </div>

    @if($log->data_lama || $log->data_baru)
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-code-compare me-1"></i> Perbandingan Data
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h6>Data Lama</h6>
                    <pre class="bg-light p-3 rounded border">{{ $log->data_lama ? json_encode($log->data_lama, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '-' }}</pre>
                </div>
                <div class="col-md-6">
                    <h6>Data Baru</h6>
                    <pre class="bg-light p-3 rounded border">{{ $log->data_baru ? json_encode($log->data_baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '-' }}</pre>
                </div>
            </div>
        </div>
    </div>
    @endif

    <a href="{{ route('log-aktivitas.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>
@endsection
