@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Detail Data Lembur</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('jam-lembur.index') }}">Data Lembur</a></li>
        <li class="breadcrumb-item active">Detail</li>
    </ol>

    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-clock me-1"></i> Detail Data Lembur</div>
        <div class="card-body">
            <table class="table table-bordered">
                <tr>
                    <th width="200">Nama</th>
                    <td>{{ $jamLembur->nama_lembur }}</td>
                </tr>
                <tr>
                    <th>Jenis Lembur</th>
                    <td>
                        @php
                            $badgeColor = match($jamLembur->jenis_lembur) {
                                'per_jam'     => 'bg-primary',
                                'hari_libur'  => 'bg-warning text-dark',
                                'jalan_dinas' => 'bg-success',
                                default       => 'bg-secondary',
                            };
                        @endphp
                        <span class="badge {{ $badgeColor }}">{{ $jamLembur->labelJenis() }}</span>
                    </td>
                </tr>
                @if($jamLembur->jenis_lembur === 'per_jam')
                <tr>
                    <th>Durasi Range</th>
                    <td>
                        <span class="badge bg-info text-dark px-3 py-2">{{ $jamLembur->labelDurasi() }}</span>
                        <small class="text-muted ms-2">({{ $jamLembur->durasi_dari }} – {{ $jamLembur->durasi_sampai }} menit)</small>
                    </td>
                </tr>
                @endif
                <tr>
                    <th>Hari Berlaku</th>
                    <td>
                        @if(!empty($jamLembur->hari_berlaku))
                            <div class="d-flex flex-wrap gap-1">
                                @foreach($jamLembur->hari_berlaku as $h)
                                <span class="badge bg-secondary">{{ ucfirst($h) }}</span>
                                @endforeach
                            </div>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Nominal</th>
                    <td><strong>Rp {{ number_format($jamLembur->nominal, 0, ',', '.') }}</strong></td>
                </tr>
                <tr>
                    <th>Keterangan</th>
                    <td>{{ $jamLembur->keterangan ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Dibuat Oleh</th>
                    <td>{{ $jamLembur->createdBy->nama_kry ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Diperbarui Oleh</th>
                    <td>{{ $jamLembur->updatedBy->nama_kry ?? '-' }}</td>
                </tr>
                <tr>
                    <th>Tanggal Dibuat</th>
                    <td>{{ $jamLembur->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                </tr>
            </table>

            <div class="mt-3">
                <a href="{{ route('jam-lembur.index') }}" class="btn btn-secondary me-2">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
                <a href="{{ route('jam-lembur.edit', $jamLembur->id) }}" class="btn btn-warning">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
