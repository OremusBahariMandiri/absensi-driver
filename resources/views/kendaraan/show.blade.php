@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Detail Kendaraan</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('kendaraan.index') }}">Data Kendaraan</a></li>
        <li class="breadcrumb-item active">Detail Kendaraan</li>
    </ol>

    <div class="card mb-4">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-car me-1"></i>
                    Informasi Detail Kendaraan
                </div>
                <a href="{{ route('kendaraan.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-bordered">
                <tbody>
                    <tr>
                        <th width="200">Kode Kendaraan</th>
                        <td>{{ $kendaraan->id_kode }}</td>
                    </tr>
                    <tr>
                        <th>Nomor Polisi</th>
                        <td>{{ $kendaraan->nopol_kend }}</td>
                    </tr>
                    <tr>
                        <th>Jenis Kendaraan</th>
                        <td>{{ $kendaraan->jenis_kend }}</td>
                    </tr>
                    <tr>
                        <th>Merk Kendaraan</th>
                        <td>{{ $kendaraan->merk_kend }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="mt-4 d-flex">
                <a href="{{ route('kendaraan.edit', $kendaraan->id_kode) }}" class="btn btn-warning me-2">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
                <form action="{{ route('kendaraan.destroy', $kendaraan->id_kode) }}" method="POST" class="d-inline delete-form">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                        <i class="fas fa-trash me-1"></i> Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection