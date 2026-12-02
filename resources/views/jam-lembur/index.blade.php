@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Data Lembur</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Data Lembur</li>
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

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fas fa-clock me-1"></i> Daftar Data Lembur</div>
            @if($userPermissions['tambah'] ?? false)
            <a href="{{ route('jam-lembur.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-1"></i> Tambah Data Lembur
            </a>
            @endif
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="dataTable" class="table table-bordered table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center" width="45">No</th>
                            <th>Nama</th>
                            <th class="text-center">Jenis</th>
                            <th class="text-center">Durasi Range</th>
                            <th class="text-center">Hari Berlaku</th>
                            <th class="text-end">Nominal</th>
                            <th class="text-center" width="110">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($jamLemburs as $index => $item)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $item->nama_lembur }}</td>
                            <td class="text-center">
                                @php
                                    $badgeColor = match($item->jenis_lembur) {
                                        'per_jam'     => 'bg-primary',
                                        'hari_libur'  => 'bg-warning text-dark',
                                        'jalan_dinas' => 'bg-success',
                                        default       => 'bg-secondary',
                                    };
                                @endphp
                                <span class="badge {{ $badgeColor }}">{{ $item->labelJenis() }}</span>
                            </td>
                            <td class="text-center">
                                @if($item->jenis_lembur === 'per_jam')
                                    <span class="badge bg-info text-dark">{{ $item->labelDurasi() }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <small>{{ $item->labelHari() }}</small>
                            </td>
                            <td class="text-end">Rp {{ number_format($item->nominal, 0, ',', '.') }}</td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    @if($userPermissions['detail'] ?? false)
                                    <a href="{{ route('jam-lembur.show', $item->id) }}" class="btn btn-info btn-sm" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @endif
                                    @if($userPermissions['ubah'] ?? false)
                                    <a href="{{ route('jam-lembur.edit', $item->id) }}" class="btn btn-warning btn-sm" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endif
                                    @if($userPermissions['hapus'] ?? false)
                                    <form action="{{ route('jam-lembur.destroy', $item->id) }}" method="POST" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm" title="Hapus"
                                            onclick="return confirm('Hapus data lembur ini?')">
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
        language: { url: "{{ asset('js/dataTables.indonesian.json') }}" }
    });
});
</script>
@endpush
