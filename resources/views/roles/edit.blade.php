@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Edit Role</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Role & Hak Akses</a></li>
        <li class="breadcrumb-item active">Edit Role</li>
    </ol>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-user-shield me-1"></i>
            Form Edit Role
        </div>
        <div class="card-body">
            @if($role->is_system)
            <div class="alert alert-warning">
                <i class="fas fa-triangle-exclamation me-1"></i>
                Ini adalah role bawaan sistem. Mengubah slug akan ikut mengubah role semua pengguna yang memakainya, jadi lakukan dengan hati-hati.
            </div>
            @endif
            <form action="{{ route('roles.update', $role->id_kode) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3 row">
                    <label for="nama_role" class="col-sm-2 col-form-label">Nama Role <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control @error('nama_role') is-invalid @enderror"
                            id="nama_role" name="nama_role" value="{{ old('nama_role', $role->nama_role) }}" required>
                        @error('nama_role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="slug" class="col-sm-2 col-form-label">Slug <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control @error('slug') is-invalid @enderror"
                            id="slug" name="slug" value="{{ old('slug', $role->slug) }}" required>
                        @error('slug')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="keterangan" class="col-sm-2 col-form-label">Keterangan</label>
                    <div class="col-sm-10">
                        <textarea class="form-control @error('keterangan') is-invalid @enderror"
                            id="keterangan" name="keterangan" rows="3">{{ old('keterangan', $role->keterangan) }}</textarea>
                        @error('keterangan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-sm-2"></div>
                    <div class="col-sm-10">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Simpan
                        </button>
                        <a href="{{ route('roles.matrix.edit', $role->id_kode) }}" class="btn btn-info">
                            <i class="fas fa-key me-1"></i> Atur Hak Akses
                        </a>
                        <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
