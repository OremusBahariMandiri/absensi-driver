@extends('layouts.app')

@section('content')
<div class="container">
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Edit Pengguna</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('users.update', $user->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nrk_kry" class="form-label">NRK <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nrk_kry') is-invalid @enderror" id="nrk_kry" name="nrk_kry" value="{{ old('nrk_kry', $user->nrk_kry) }}" required>
                        @error('nrk_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="nama_kry" class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nama_kry') is-invalid @enderror" id="nama_kry" name="nama_kry" value="{{ old('nama_kry', $user->nama_kry) }}" required>
                        @error('nama_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="departemen_kry" class="form-label">Departemen <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('departemen_kry') is-invalid @enderror" id="departemen_kry" name="departemen_kry" value="{{ old('departemen_kry', $user->departemen_kry) }}" required>
                        @error('departemen_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="jabatan_kry" class="form-label">Jabatan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('jabatan_kry') is-invalid @enderror" id="jabatan_kry" name="jabatan_kry" value="{{ old('jabatan_kry', $user->jabatan_kry) }}" required>
                        @error('jabatan_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="wilker_kry" class="form-label">Wilayah Kerja <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('wilker_kry') is-invalid @enderror" id="wilker_kry" name="wilker_kry" value="{{ old('wilker_kry', $user->wilker_kry) }}" required>
                        @error('wilker_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="password_kry" class="form-label">Password <small class="text-muted">(Kosongkan jika tidak ingin mengubah)</small></label>
                        <input type="password" class="form-control @error('password_kry') is-invalid @enderror" id="password_kry" name="password_kry">
                        @error('password_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required>
                            <option value="driver" {{ (old('role', $user->role) == 'driver') ? 'selected' : '' }}>Driver</option>
                            <option value="admin" {{ (old('role', $user->role) == 'admin') ? 'selected' : '' }}>Admin</option>
                            <option value="superadmin" {{ (old('role', $user->role) == 'superadmin') ? 'selected' : '' }}>Superadmin</option>
                        </select>
                        @error('role')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection