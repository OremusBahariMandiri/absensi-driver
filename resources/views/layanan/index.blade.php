@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Data Layanan</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Data Layanan</li>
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
                    <i class="fas fa-concierge-bell me-1"></i>
                    Daftar Layanan
                </div>
                @if($userPermissions['tambah'] ?? false)
                <a href="{{ route('layanan.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i> Tambah Layanan
                </a>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="dataTable" class="table table-bordered table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center">No</th>
                            <th>Nama Layanan</th>
                            <th>Keterangan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($layanans as $index => $layanan)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $layanan->nama_layanan }}</td>
                            <td>{{ $layanan->ket_layanan ?? '-' }}</td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center">
                                    @if($userPermissions['detail'] ?? false)
                                    <a href="{{ route('layanan.show', $layanan->id) }}" class="btn btn-info btn-sm me-1" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @endif

                                    @if($userPermissions['ubah'] ?? false)
                                    <a href="{{ route('layanan.edit', $layanan->id) }}" class="btn btn-warning btn-sm me-1" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endif

                                    @if($userPermissions['hapus'] ?? false)
                                    <form action="{{ route('layanan.destroy', $layanan->id) }}" method="POST" class="d-inline delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('#dataTable').DataTable({
            responsive: true,
            language: {
                url: "{{ asset('js/dataTables.indonesian.json') }}"
            }
        });
    });
</script>
@endpush