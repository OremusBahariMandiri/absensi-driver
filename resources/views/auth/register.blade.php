@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">{{ __('Register') }}</div>

                <div class="card-body">
                    <form method="POST" action="{{ route('register') }}">
                        @csrf

                        <!-- NRK Karyawan -->
                        <div class="row mb-3">
                            <label for="nrk_kry" class="col-md-4 col-form-label text-md-end">{{ __('NRK Karyawan') }}</label>

                            <div class="col-md-6">
                                <input id="nrk_kry" type="text" class="form-control @error('nrk_kry') is-invalid @enderror" name="nrk_kry" value="{{ old('nrk_kry') }}" required autocomplete="nrk_kry" autofocus>

                                @error('nrk_kry')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <!-- Nama Karyawan -->
                        <div class="row mb-3">
                            <label for="nama_kry" class="col-md-4 col-form-label text-md-end">{{ __('Nama Karyawan') }}</label>

                            <div class="col-md-6">
                                <input id="nama_kry" type="text" class="form-control @error('nama_kry') is-invalid @enderror" name="nama_kry" value="{{ old('nama_kry') }}" required autocomplete="nama_kry">

                                @error('nama_kry')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <!-- Departemen -->
                        <div class="row mb-3">
                            <label for="departemen_kry" class="col-md-4 col-form-label text-md-end">{{ __('Departemen') }}</label>

                            <div class="col-md-6">
                                <input id="departemen_kry" type="text" class="form-control @error('departemen_kry') is-invalid @enderror" name="departemen_kry" value="{{ old('departemen_kry') }}" required>

                                @error('departemen_kry')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <!-- Jabatan -->
                        <div class="row mb-3">
                            <label for="jabatan_kry" class="col-md-4 col-form-label text-md-end">{{ __('Jabatan') }}</label>

                            <div class="col-md-6">
                                <input id="jabatan_kry" type="text" class="form-control @error('jabatan_kry') is-invalid @enderror" name="jabatan_kry" value="{{ old('jabatan_kry') }}" required>

                                @error('jabatan_kry')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <!-- Wilker -->
                        <div class="row mb-3">
                            <label for="wilker_kry" class="col-md-4 col-form-label text-md-end">{{ __('Wilayah Kerja') }}</label>

                            <div class="col-md-6">
                                <input id="wilker_kry" type="text" class="form-control @error('wilker_kry') is-invalid @enderror" name="wilker_kry" value="{{ old('wilker_kry') }}" required>

                                @error('wilker_kry')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <!-- Role -->
                        <div class="row mb-3">
                            <label for="role" class="col-md-4 col-form-label text-md-end">{{ __('Role') }}</label>

                            <div class="col-md-6">
                                <select id="role" class="form-control @error('role') is-invalid @enderror" name="role" required>
                                    <option value="admin">Admin</option>
                                    <option value="driver">Driver</option>
                                </select>

                                @error('role')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <!-- Password -->
                        <div class="row mb-3">
                            <label for="password" class="col-md-4 col-form-label text-md-end">{{ __('Password') }}</label>

                            <div class="col-md-6">
                                <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="new-password">

                                @error('password')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <!-- Confirm Password -->
                        <div class="row mb-3">
                            <label for="password-confirm" class="col-md-4 col-form-label text-md-end">{{ __('Confirm Password') }}</label>

                            <div class="col-md-6">
                                <input id="password-confirm" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password">
                            </div>
                        </div>

                        <div class="row mb-0">
                            <div class="col-md-6 offset-md-4">
                                <button type="submit" class="btn btn-primary">
                                    {{ __('Register') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection