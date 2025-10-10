@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Pengaturan</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Pengaturan</li>
    </ol>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-user-cog me-1"></i>
                    Pengaturan Akun
                </div>
            </div>
        </div>
        <div class="card-body">
            <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab" aria-controls="profile" aria-selected="true">
                        <i class="fas fa-user me-1"></i> Profil
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab" aria-controls="password" aria-selected="false">
                        <i class="fas fa-key me-1"></i> Password
                    </button>
                </li>
            </ul>

            <div class="tab-content p-3 border border-top-0 rounded-bottom" id="settingsTabsContent">
                <!-- Profile Tab -->
                <div class="tab-pane fade show active" id="profile" role="tabpanel" aria-labelledby="profile-tab">
                    <form action="{{ route('setting.profile') }}" method="POST" class="mt-3">
                        @csrf
                        @method('PUT')

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="nrk_kry" class="form-label">NRK</label>
                                <input type="text" class="form-control @error('nrk_kry') is-invalid @enderror" id="nrk_kry" name="nrk_kry" value="{{ old('nrk_kry', Auth::user()->nrk_kry) }}" readonly>
                                @error('nrk_kry')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="nama_kry" class="form-label">Nama</label>
                                <input type="text" class="form-control @error('nama_kry') is-invalid @enderror" id="nama_kry" name="nama_kry" value="{{ old('nama_kry', Auth::user()->nama_kry) }}">
                                @error('nama_kry')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="departemen_kry" class="form-label">Departemen</label>
                                <input type="text" class="form-control @error('departemen_kry') is-invalid @enderror" id="departemen_kry" name="departemen_kry" value="{{ old('departemen_kry', Auth::user()->departemen_kry) }}">
                                @error('departemen_kry')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="jabatan_kry" class="form-label">Jabatan</label>
                                <input type="text" class="form-control @error('jabatan_kry') is-invalid @enderror" id="jabatan_kry" name="jabatan_kry" value="{{ old('jabatan_kry', Auth::user()->jabatan_kry) }}">
                                @error('jabatan_kry')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="wilker_kry" class="form-label">Wilayah Kerja</label>
                            <input type="text" class="form-control @error('wilker_kry') is-invalid @enderror" id="wilker_kry" name="wilker_kry" value="{{ old('wilker_kry', Auth::user()->wilker_kry) }}">
                            @error('wilker_kry')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Password Tab -->
                <div class="tab-pane fade" id="password" role="tabpanel" aria-labelledby="password-tab">
                    <form action="{{ route('setting.password') }}" method="POST" class="mt-3">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_password" class="form-label">Password Saat Ini</label>
                            <div class="input-group">
                                <input type="password" class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password">
                                <button class="btn btn-outline-secondary toggle-password" type="button" data-target="current_password">
                                    <i class="fas fa-eye"></i>
                                </button>
                                @error('current_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password_kry" class="form-label">Password Baru</label>
                            <div class="input-group">
                                <input type="password" class="form-control @error('password_kry') is-invalid @enderror" id="password_kry" name="password_kry">
                                <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password_kry">
                                    <i class="fas fa-eye"></i>
                                </button>
                                @error('password_kry')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">Password minimal 8 karakter.</div>
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control @error('password_confirmation') is-invalid @enderror" id="password_confirmation" name="password_confirmation">
                                <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password_confirmation">
                                    <i class="fas fa-eye"></i>
                                </button>
                                @error('password_confirmation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Ubah Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Toggle password visibility
        $('.toggle-password').on('click', function() {
            const targetId = $(this).data('target');
            const inputField = $('#' + targetId);
            const icon = $(this).find('i');

            if (inputField.attr('type') === 'password') {
                inputField.attr('type', 'text');
                icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                inputField.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });

        // Keep tab state after form submission with errors
        @if($errors->has('current_password') || $errors->has('password_kry') || $errors->has('password_confirmation'))
            $('#password-tab').tab('show');
        @endif
    });
</script>
@endpush