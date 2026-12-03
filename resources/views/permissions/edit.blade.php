@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Edit Permission</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('permissions.index') }}">Master Permission</a></li>
        <li class="breadcrumb-item active">Edit Permission</li>
    </ol>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-list-check me-1"></i>
            Form Edit Permission
        </div>
        <div class="card-body">
            <form action="{{ route('permissions.update', $permission->id_kode) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3 row">
                    <label for="nama_menu" class="col-sm-2 col-form-label">Nama Menu <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control @error('nama_menu') is-invalid @enderror"
                            id="nama_menu" name="nama_menu" value="{{ old('nama_menu', $permission->nama_menu) }}" required>
                        @error('nama_menu')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="menu_kode" class="col-sm-2 col-form-label">Kode Menu <span class="text-danger">*</span></label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control @error('menu_kode') is-invalid @enderror"
                            id="menu_kode" name="menu_kode" value="{{ old('menu_kode', $permission->menu_kode) }}" required>
                        @error('menu_kode')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3 row">
                    <label for="kelompok" class="col-sm-2 col-form-label">Kelompok</label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control @error('kelompok') is-invalid @enderror"
                            id="kelompok" name="kelompok" value="{{ old('kelompok', $permission->kelompok) }}">
                        @error('kelompok')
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
                        <a href="{{ route('permissions.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
