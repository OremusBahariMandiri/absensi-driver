@extends('layouts.app')

@section('content')
<div class="container-fluid px-2 px-md-4">
    <!-- Header Section with Responsive Typography -->
    <h1 class="mt-3 mt-md-4 fs-3 fs-md-2">Data Pekerjaan Driver</h1>
    <nav aria-label="breadcrumb" class="mb-2 mb-md-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
            <li class="breadcrumb-item active">Pekerjaan Driver</li>
        </ol>
    </nav>

    <!-- Alert Messages - Stack them on mobile -->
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

    <!-- Status Absensi Card - Redesigned for mobile -->
    <div class="row mb-3 mb-md-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header py-2 py-md-3">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                        <div class="mb-2 mb-md-0">
                            <i class="fas fa-tasks me-1"></i>
                            <span class="fw-bold">Status Pekerjaan</span>
                        </div>
                        @php
                            $user = auth()->user();
                            $activeAbsensi = \App\Models\AbsensiDriver::where('id_kode_a01', $user->id_kode)
                                ->whereNull('wktu_sel_abs')
                                ->first();

                            $laporanHariIni = null;
                            if($activeAbsensi) {
                                $laporanHariIni = $activeAbsensi->pekerjaanDriver()->first();
                            }
                        @endphp

                        @if($activeAbsensi && !$laporanHariIni)
                        <a href="{{ route('pekerjaan.create') }}" class="btn btn-success btn-sm d-flex align-items-center">
                            <i class="fas fa-clipboard-plus me-1"></i> <span>Buat Laporan</span>
                        </a>
                        @elseif($activeAbsensi && $laporanHariIni)
                        <a href="{{ route('pekerjaan.show', $laporanHariIni->id) }}" class="btn btn-primary btn-sm d-flex align-items-center">
                            <i class="fas fa-folder-open me-1"></i> <span>Buka Laporan Hari Ini</span>
                        </a>
                        @endif
                    </div>
                </div>
                <div class="card-body p-3">
                    @if($activeAbsensi)
                        @if($laporanHariIni)
                        <div class="alert alert-{{ $laporanHariIni->wktu_sel_keg ? 'success' : 'warning' }} mb-0">
                            <div class="row gy-2">
                                <div class="col-12 col-md-8">
                                    <h5 class="fs-6 fw-bold">
                                        @if($laporanHariIni->wktu_sel_keg)
                                        <i class="fas fa-check-circle me-1"></i> Laporan hari ini sudah selesai
                                        @else
                                        <i class="fas fa-clock me-1"></i> Laporan hari ini sedang berjalan
                                        @endif
                                    </h5>
                                    <div class="mb-1">
                                        <strong>Kegiatan:</strong>
                                        {{ $laporanHariIni->kegiatan->count() }} kegiatan tercatat
                                    </div>
                                    <div><strong>Mulai:</strong> {{ $laporanHariIni->wktu_mul_keg ? $laporanHariIni->wktu_mul_keg->format('H:i') : '-' }}
                                        @if($laporanHariIni->wktu_sel_keg)
                                        – {{ $laporanHariIni->wktu_sel_keg->format('H:i') }}
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-md-4 d-flex flex-column gap-2 justify-content-start justify-content-md-end mt-2 mt-md-0">
                                    <a href="{{ route('pekerjaan.show', $laporanHariIni->id) }}" class="btn btn-primary w-100">
                                        <i class="fas fa-folder-open me-1"></i> Buka Laporan
                                    </a>
                                    @if(!$laporanHariIni->wktu_sel_keg && $laporanHariIni->kegiatan->isNotEmpty())
                                    <a href="{{ route('pekerjaan.complete_view', $laporanHariIni->id) }}" class="btn btn-warning w-100">
                                        <i class="fas fa-check-circle me-1"></i> Selesaikan
                                    </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @else
                        <div class="alert alert-info mb-0">
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                                <div class="mb-3 mb-md-0">
                                    <p class="mb-0">Anda sudah absen. Buat laporan harian untuk mencatat kegiatan hari ini.</p>
                                </div>
                                <div class="d-flex flex-column flex-md-row gap-2">
                                    <a href="{{ route('pekerjaan.create') }}" class="btn btn-success w-100">
                                        <i class="fas fa-clipboard-plus me-1"></i> Buat Laporan
                                    </a>
                                    <a href="{{ route('absensi.index') }}" class="btn btn-secondary w-100">
                                        <i class="fas fa-sign-out-alt me-1"></i> Ke Absensi
                                    </a>
                                </div>
                            </div>
                        </div>
                        @endif
                    @else
                    <div class="alert alert-info mb-0">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                            <div class="mb-3 mb-md-0">
                                <p class="mb-0">Anda belum melakukan absensi. Silakan melakukan absensi berangkat terlebih dahulu.</p>
                            </div>
                            <a href="{{ route('absensi.create') }}" class="btn btn-success w-100 w-md-auto">
                                <i class="fas fa-sign-in-alt me-1"></i> Absen Berangkat
                            </a>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat Pekerjaan Card - Mobile optimized -->
    <div class="card shadow-sm mb-4">
        <div class="card-header py-2 py-md-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-history me-1"></i>
                    <span class="fw-bold">Riwayat Pekerjaan</span>
                </div>
                <div class="d-block d-md-none">
                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFilter" aria-expanded="false">
                        <i class="fas fa-filter"></i>
                    </button>
                </div>
            </div>

            <!-- Mobile filter collapse section -->
            <div class="collapse mt-2" id="collapseFilter">
                <div class="card card-body bg-light p-2">
                    <div class="input-group mb-2">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" id="mobileSearch" class="form-control form-control-sm" placeholder="Cari...">
                    </div>
                    <select id="mobileStatusFilter" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="Aktif">Aktif</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card-body p-0 p-md-3">
            <!-- Desktop Table View -->
            <div class="table-responsive d-none d-md-block">
                <table id="dataTable" class="table table-bordered table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center">No</th>
                            <th>Driver</th>
                            <th>Tanggal</th>
                            <th class="text-center">Kegiatan</th>
                            <th>Kendaraan</th>
                            <th>Lokasi</th>
                            <th>Waktu Mulai</th>
                            <th>Waktu Selesai</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pekerjaanList as $index => $pekerjaan)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $pekerjaan->absensiDriver->user->nama_kry }}</td>
                            <td>{{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('d-m-Y') : 'N/A' }}</td>
                            <td class="text-center">
                                <span class="badge bg-primary fs-6">{{ $pekerjaan->kegiatan->count() }}</span>
                                @if($pekerjaan->kegiatan->where('is_jalan_dinas', true)->count() > 0)
                                <br><small class="badge bg-warning text-dark mt-1"><i class="fas fa-road me-1"></i>JD</small>
                                @endif
                            </td>
                            <td>
                                @foreach($pekerjaan->kegiatan->unique('id_kode_a03') as $keg)
                                <span class="badge bg-light text-dark border">{{ $keg->kendaraan->nopol_kend ?? '-' }}</span>
                                @endforeach
                            </td>
                            <td>
                                <span data-bs-toggle="tooltip" title="Lokasi Awal: {{ $pekerjaan->lok_mul_keg }}">
                                    {{ \Illuminate\Support\Str::limit($pekerjaan->lok_mul_keg, 20) }}
                                </span>
                                @if($pekerjaan->lok_sel_keg)
                                <i class="fas fa-arrow-right text-muted mx-1"></i>
                                <span data-bs-toggle="tooltip" title="Lokasi Akhir: {{ $pekerjaan->lok_sel_keg }}">
                                    {{ \Illuminate\Support\Str::limit($pekerjaan->lok_sel_keg, 20) }}
                                </span>
                                @endif
                            </td>
                            <td>{{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('H:i:s') : 'N/A' }}</td>
                            <td>{{ $pekerjaan->wktu_sel_keg ? $pekerjaan->wktu_sel_keg->format('H:i:s') : '-' }}</td>
                            <td>
                                @if($pekerjaan->wktu_sel_keg)
                                <span class="badge bg-success">Selesai</span>
                                @else
                                <span class="badge bg-warning">Aktif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <a href="{{ route('pekerjaan.show', $pekerjaan->id) }}" class="btn btn-info btn-sm me-1" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    @php
                                        $isOwner = $pekerjaan->absensiDriver->id_kode_a01 === auth()->user()->id_kode;
                                        $isAdmin = in_array(auth()->user()->role, ['admin', 'superadmin']);
                                        // Role lain (bukan driver/admin) yang diberi permission RBAC
                                        // pada menu "pekerjaan-driver" juga boleh mengelola laporan driver manapun.
                                        $bolehRbacUbah  = !auth()->user()->isDriver() && auth()->user()->hasAccess('pekerjaan-driver', 'ubah');
                                        $bolehRbacHapus = !auth()->user()->isDriver() && auth()->user()->hasAccess('pekerjaan-driver', 'hapus');
                                    @endphp

                                    @if(!$pekerjaan->wktu_sel_keg && $isOwner)
                                        <a href="{{ route('pekerjaan.complete_view', $pekerjaan->id) }}" class="btn btn-warning btn-sm" title="Selesaikan">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    @endif
                                        @if(($isOwner && !$pekerjaan->wktu_sel_keg) || $isAdmin || $bolehRbacUbah)
                                        <a href="{{ route('pekerjaan.edit', $pekerjaan->id) }}" class="btn btn-primary btn-sm me-1" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @endif
                                        @if($isAdmin || $bolehRbacHapus)
                                        <form action="{{ route('pekerjaan.destroy', $pekerjaan->id) }}" method="POST" class="d-inline" onsubmit="event.preventDefault(); bukaModalKonfirmasiHapus(this, 'Apakah Anda yakin ingin menghapus data ini?'); return false;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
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

            <!-- Mobile Card View -->
            <div class="d-block d-md-none">
                @foreach($pekerjaanList as $index => $pekerjaan)
                <div class="card mb-3 work-card"
                     data-status="{{ $pekerjaan->wktu_sel_keg ? 'Selesai' : 'Aktif' }}"
                     data-search="{{ $pekerjaan->kegiatan->pluck('ket_kegiatan')->implode(' ') }} {{ $pekerjaan->absensiDriver->user->nama_kry }}">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                        <div class="fw-bold text-truncate" style="max-width: 70%;">
                            {{ $pekerjaan->kegiatan->count() }} Kegiatan – {{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('d M') : '-' }}
                        </div>
                        <div>
                            @if($pekerjaan->wktu_sel_keg)
                            <span class="badge bg-success">Selesai</span>
                            @else
                            <span class="badge bg-warning">Aktif</span>
                            @endif
                        </div>
                    </div>
                    <div class="card-body p-2">
                        <div class="mb-1"><strong>Driver:</strong> {{ $pekerjaan->absensiDriver->user->nama_kry }}</div>
                        <div class="mb-1"><strong>Tanggal:</strong> {{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('d-m-Y') : 'N/A' }}</div>
                        <div class="mb-1"><strong>Kegiatan:</strong> {{ $pekerjaan->kegiatan->count() }} item
                            @if($pekerjaan->kegiatan->where('is_jalan_dinas', true)->count() > 0)
                            <span class="badge bg-warning text-dark ms-1"><i class="fas fa-road me-1"></i>JD</span>
                            @endif
                        </div>
                        <div class="mb-1">
                            @foreach($pekerjaan->kegiatan->unique('id_kode_a03')->take(3) as $keg)
                            <span class="badge bg-light text-dark border">{{ $keg->kendaraan->nopol_kend ?? '-' }}</span>
                            @endforeach
                        </div>
                        <div class="mb-1"><strong>Lokasi:</strong>
                            <span class="text-truncate d-inline-block" style="max-width: 200px;">
                                {{ \Illuminate\Support\Str::limit($pekerjaan->lok_mul_keg, 20) }}
                            </span>
                            @if($pekerjaan->lok_sel_keg)
                            <i class="fas fa-arrow-right text-muted mx-1"></i>
                            <span class="text-truncate d-inline-block" style="max-width: 200px;">
                                {{ \Illuminate\Support\Str::limit($pekerjaan->lok_sel_keg, 20) }}
                            </span>
                            @endif
                        </div>
                        <div><strong>Waktu:</strong> {{ $pekerjaan->wktu_mul_keg ? $pekerjaan->wktu_mul_keg->format('H:i:s') : 'N/A' }}
                            @if($pekerjaan->wktu_sel_keg)
                            - {{ $pekerjaan->wktu_sel_keg->format('H:i:s') }}
                            @endif
                        </div>
                    </div>
                    <div class="card-footer p-2 d-flex justify-content-between bg-light">
                        @php
                            $isOwner = $pekerjaan->absensiDriver->id_kode_a01 === auth()->user()->id_kode;
                            $isAdmin = in_array(auth()->user()->role, ['admin', 'superadmin']);
                            $bolehRbacUbah  = !auth()->user()->isDriver() && auth()->user()->hasAccess('pekerjaan-driver', 'ubah');
                            $bolehRbacHapus = !auth()->user()->isDriver() && auth()->user()->hasAccess('pekerjaan-driver', 'hapus');
                        @endphp
                        <div>
                            <a href="{{ route('pekerjaan.show', $pekerjaan->id) }}" class="btn btn-info btn-sm">
                                <i class="fas fa-eye"></i>
                            </a>
                            @if(!$pekerjaan->wktu_sel_keg && $isOwner)
                                <a href="{{ route('pekerjaan.complete_view', $pekerjaan->id) }}" class="btn btn-warning btn-sm ms-1">
                                    <i class="fas fa-check"></i>
                                </a>
                            @endif
                        </div>
                        <div>
                            @if(($isOwner && !$pekerjaan->wktu_sel_keg) || $isAdmin || $bolehRbacUbah)
                            <a href="{{ route('pekerjaan.edit', $pekerjaan->id) }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-edit"></i>
                            </a>
                            @endif
                            @if($isAdmin || $bolehRbacHapus)
                            <button type="button" class="btn btn-danger btn-sm ms-1"
                                    onclick="confirmDelete('{{ route('pekerjaan.destroy', $pekerjaan->id) }}', this)">
                                <i class="fas fa-trash"></i>
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach

                <!-- Mobile Pagination -->
                <div class="d-flex justify-content-center my-3">
                    <button id="loadMore" class="btn btn-outline-primary btn-sm">Tampilkan Lebih Banyak</button>
                </div>

                <!-- Mobile Delete Form (Hidden) -->
                <form id="deleteForm" method="POST" style="display: none;">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
    </div>

    <!-- Floating Action Button (Mobile Only) -->
    @if($activeAbsensi && !$laporanHariIni)
    <div class="position-fixed bottom-0 end-0 p-3 d-block d-md-none">
        <a href="{{ route('pekerjaan.create') }}" class="btn btn-success btn-lg rounded-circle shadow">
            <i class="fas fa-plus"></i>
        </a>
    </div>
    @endif
</div>

@include('partials.modal-konfirmasi-hapus')
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // DataTables initialization for desktop
        $('#dataTable').DataTable({
            responsive: true,
            language: {
                url: "{{ asset('js/dataTables.indonesian.json') }}"
            }
        });

        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });

        // Mobile card view pagination
        const workCards = $('.work-card');
        const cardsPerPage = 5;
        let currentPage = 1;

        // Initially hide all cards except first page
        workCards.slice(cardsPerPage).hide();

        // Check if we need the "Load More" button
        if(workCards.length <= cardsPerPage) {
            $('#loadMore').hide();
        }

        // Load More button click handler
        $('#loadMore').on('click', function() {
            currentPage++;
            const nextBatch = workCards.slice((currentPage-1)*cardsPerPage, currentPage*cardsPerPage);
            nextBatch.slideDown();

            // Hide the button if no more cards
            if(currentPage*cardsPerPage >= workCards.length) {
                $(this).hide();
            }
        });

        // Mobile search functionality
        $('#mobileSearch').on('keyup', function() {
            const searchTerm = $(this).val().toLowerCase();
            const statusFilter = $('#mobileStatusFilter').val();

            filterMobileCards(searchTerm, statusFilter);
        });

        // Mobile status filter functionality
        $('#mobileStatusFilter').on('change', function() {
            const statusFilter = $(this).val();
            const searchTerm = $('#mobileSearch').val().toLowerCase();

            filterMobileCards(searchTerm, statusFilter);
        });

        // Filter function for mobile cards
        function filterMobileCards(searchTerm, statusFilter) {
            // Reset pagination
            currentPage = 1;
            $('#loadMore').show();

            // Filter cards based on search term and status
            workCards.each(function() {
                const card = $(this);
                const cardText = card.data('search').toLowerCase();
                const cardStatus = card.data('status');

                const matchesSearch = searchTerm === '' || cardText.includes(searchTerm);
                const matchesStatus = statusFilter === '' || cardStatus === statusFilter;

                if (matchesSearch && matchesStatus) {
                    card.removeClass('filtered-out');
                } else {
                    card.addClass('filtered-out');
                }
            });

            // Show first page of filtered cards
            const visibleCards = workCards.not('.filtered-out');
            workCards.hide();
            visibleCards.slice(0, cardsPerPage).show();

            // Hide "Load More" if no more cards to show
            if(visibleCards.length <= cardsPerPage) {
                $('#loadMore').hide();
            }
        }
    });

    // Confirm delete function (for mobile view) — sekarang pakai modal
    // interaktif (bukaModalKonfirmasiHapusAksi), bukan confirm() bawaan browser.
    function confirmDelete(url, tombolDiklik) {
        bukaModalKonfirmasiHapusAksi('Apakah Anda yakin ingin menghapus data ini?', function () {
            if (window.AppLoading && tombolDiklik) window.AppLoading.lock(tombolDiklik, 'Menghapus...');
            const form = document.getElementById('deleteForm');
            form.action = url;
            form.submit();
        });
    }
</script>
@endpush