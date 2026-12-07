@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Pengaturan SMTP</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Pengaturan SMTP</li>
    </ol>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-envelope me-1"></i> Kredensial SMTP untuk Email Keluar</div>
        <div class="card-body">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-1"></i>
                Pengaturan ini dipakai untuk semua email keluar dari aplikasi (notifikasi otomatis
                ke email pengguna, dll). Untuk <strong>Brevo</strong>, host-nya biasanya
                <code>smtp-relay.brevo.com</code> port <code>587</code> dengan enkripsi <code>TLS</code> —
                username & password SMTP-nya diambil dari menu "SMTP &amp; API" di dashboard Brevo
                (bukan password login akun Brevo), dan email pengirim harus alamat yang sudah
                diverifikasi/terdaftar di domain Brevo Anda.
            </div>

            <form action="{{ route('pengaturan-smtp.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Host SMTP <span class="text-danger">*</span></label>
                        <input type="text" name="smtp_host" class="form-control @error('smtp_host') is-invalid @enderror"
                            value="{{ old('smtp_host', $pengaturan->smtp_host ?? '') }}" placeholder="smtp-relay.brevo.com" required>
                        @error('smtp_host')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Port <span class="text-danger">*</span></label>
                        <input type="number" name="smtp_port" class="form-control @error('smtp_port') is-invalid @enderror"
                            value="{{ old('smtp_port', $pengaturan->smtp_port ?? 587) }}" placeholder="587" required>
                        @error('smtp_port')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Enkripsi</label>
                        <select name="smtp_enkripsi" class="form-select @error('smtp_enkripsi') is-invalid @enderror">
                            @foreach(\App\Models\PengaturanSmtp::ENKRIPSI as $val => $label)
                            <option value="{{ $val }}" @selected(old('smtp_enkripsi', $pengaturan->smtp_enkripsi ?? 'tls') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('smtp_enkripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Username SMTP <span class="text-danger">*</span></label>
                        <input type="text" name="smtp_username" class="form-control @error('smtp_username') is-invalid @enderror"
                            value="{{ old('smtp_username', $pengaturan->smtp_username ?? '') }}" required>
                        @error('smtp_username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">
                            Password SMTP
                            @if(!$pengaturan)<span class="text-danger">*</span>@endif
                        </label>
                        <input type="password" name="smtp_password" class="form-control @error('smtp_password') is-invalid @enderror"
                            placeholder="{{ $pengaturan ? '•••••••• (kosongkan kalau tidak diganti)' : '' }}">
                        @error('smtp_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Email Pengirim <span class="text-danger">*</span></label>
                        <input type="email" name="email_pengirim" class="form-control @error('email_pengirim') is-invalid @enderror"
                            value="{{ old('email_pengirim', $pengaturan->email_pengirim ?? '') }}" placeholder="noreply@domainanda.com" required>
                        @error('email_pengirim')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nama Pengirim <span class="text-danger">*</span></label>
                        <input type="text" name="nama_pengirim" class="form-control @error('nama_pengirim') is-invalid @enderror"
                            value="{{ old('nama_pengirim', $pengaturan->nama_pengirim ?? 'AbsensiDriver') }}" required>
                        @error('nama_pengirim')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Pengaturan</button>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-paper-plane me-1"></i> Kirim Email Percobaan</div>
        <div class="card-body">
            <p class="text-muted">Kirim 1 email tes ke alamat di bawah ini memakai pengaturan SMTP yang sudah disimpan, untuk memastikan kredensialnya benar.</p>
            <form action="{{ route('pengaturan-smtp.test') }}" method="POST" class="row g-2">
                @csrf
                <div class="col-md-8">
                    <input type="email" name="email_tujuan" class="form-control" placeholder="email-tujuan@contoh.com" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-outline-primary w-100"><i class="fas fa-paper-plane me-1"></i> Kirim Email Tes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
