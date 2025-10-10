@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Detail Layanan</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('layanan.index') }}">Data Layanan</a></li>
        <li class="breadcrumb-item active">Detail Layanan</li>
    </ol>

    <div class="card mb-4">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-concierge-bell me-1"></i>
                    Informasi Detail Layanan
                </div>
                <a href="{{ route('layanan.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-bordered">
                <tbody>
                    <tr>
                        <th>Nama Layanan</th>
                        <td>{{ $layanan->nama_layanan }}</td>
                    </tr>
                    <tr>
                        <th>Keterangan</th>
                        <td>{{ $layanan->ket_layanan ?? '-' }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="mt-4 d-flex">
                <a href="{{ route('layanan.edit', $layanan->id) }}" class="btn btn-warning me-2">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
                <form action="{{ route('layanan.destroy', $layanan->id) }}" method="POST" class="d-inline delete-form">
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