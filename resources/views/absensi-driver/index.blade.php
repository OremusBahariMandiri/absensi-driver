@extends('layouts.app')

@section('content')
    <div class="container-fluid px-2 px-md-4">
        <!-- Header Section - More Mobile Friendly -->
        <h1 class="mt-3 mt-md-4 fs-3 fs-md-2">Absensi Driver</h1>
        <nav aria-label="breadcrumb" class="mb-2 mb-md-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Absensi Driver</li>
            </ol>
        </nav>

        <!-- Alert Messages -->
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Status Absensi Card - Responsive Redesign -->
        <div class="row mb-3 mb-md-4">
            <div class="col-12">
                @if (auth()->user()->isDriver())
                    <div class="card shadow-sm">
                        <div class="card-header py-2 py-md-3">
                            <div
                                class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                                <div class="mb-2 mb-md-0">
                                    <i class="fas fa-clock me-1"></i>
                                    <span class="fw-bold">Status Absensi Hari Ini</span>
                                </div>
                                <div>
                                    <span id="current-date-time" class="fs-7 badge bg-light text-dark"></span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            @if ($activeAbsensi)
                                <div class="alert alert-info mb-0">
                                    <div class="row gy-3">
                                        <div class="col-12 col-md-6">
                                            <h5 class="fs-6 fw-bold">Anda sedang dalam sesi absensi aktif</h5>
                                            <div class="mb-2">
                                                <strong>Waktu mulai:</strong>
                                                {{ $activeAbsensi->wktu_mul_abs->format('d-m-Y H:i:s') }}
                                            </div>
                                            <div>
                                                <strong>Status:</strong> <span class="badge bg-success">Aktif</span>
                                            </div>
                                        </div>
                                        <div
                                            class="col-12 col-md-6 d-flex flex-column flex-md-row justify-content-start justify-content-md-end align-items-start gap-2">
                                            <a href="{{ route('pekerjaan.create') }}"
                                                class="btn btn-primary w-100 w-md-auto">
                                                <i class="fas fa-plus-circle me-1"></i> <span
                                                    class="d-md-none d-lg-inline">Tambah</span> Pekerjaan
                                            </a>

                                            <!-- Check if there are no unfinished jobs before allowing clock out -->
                                            @php
                                                $unfinishedJobs = $activeAbsensi
                                                    ->pekerjaanDriver()
                                                    ->whereNull('wktu_sel_keg')
                                                    ->count();
                                                $hasJobs = $activeAbsensi->pekerjaanDriver()->count() > 0;
                                            @endphp

                                            @if ($hasJobs && $unfinishedJobs == 0)
                                                <form action="{{ route('absensi.clockOut', $activeAbsensi->id) }}"
                                                    method="POST" class="d-inline w-100 w-md-auto" id="clockOutForm">
                                                    @csrf
                                                    <input type="hidden" name="device_timestamp" id="device_timestamp">
                                                    <button type="submit" class="btn btn-danger w-100" id="clockOutButton"
                                                        onclick="return confirm('Apakah Anda yakin ingin absen pulang?')">
                                                        <i class="fas fa-sign-out-alt me-1"></i> Absen Pulang
                                                    </button>
                                                </form>
                                            @elseif(!$hasJobs)
                                                <div class="alert alert-warning p-2 mb-0 w-100">
                                                    <i class="fas fa-exclamation-triangle me-1"></i> Belum ada pekerjaan.
                                                    Tambahkan pekerjaan terlebih dahulu.
                                                </div>
                                            @else
                                                <div class="alert alert-warning p-2 mb-0 w-100">
                                                    <i class="fas fa-exclamation-triangle me-1"></i> Selesaikan semua
                                                    pekerjaan
                                                    terlebih dahulu untuk absen pulang.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div
                                    class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                                    <div class="text-center text-md-start w-100">
                                        <p class="mb-0">Anda belum melakukan absensi hari ini</p>
                                    </div>

                                    <a href="{{ route('absensi.create') }}" class="btn btn-success w-100 w-md-auto">
                                        <i class="fas fa-sign-in-alt me-1"></i> Absen Berangkat
                                    </a>

                                </div>
                            @endif
                        </div>
                    </div>
            </div>
            @endif
        </div>

        <!-- Riwayat Absensi Card - Mobile Optimized -->
        <div class="card shadow-sm mb-4">
            <div class="card-header py-2 py-md-3">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                    <div class="mb-2 mb-md-0">
                        <i class="fas fa-history me-1"></i>
                        <span class="fw-bold">Riwayat Absensi</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <a href="{{ route('absensi.report') }}" class="btn btn-info btn-sm me-2">
                            <i class="fas fa-file-alt me-1"></i> <span class="d-none d-md-inline">Laporan</span> Absensi
                        </a>
                        <div class="d-block d-md-none">
                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse"
                                data-bs-target="#collapseFilter" aria-expanded="false">
                                <i class="fas fa-filter"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Mobile filter collapse section -->
                <div class="collapse mt-2" id="collapseFilter">
                    <div class="card card-body bg-light p-2">
                        <div class="input-group mb-2">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" id="mobileSearch" class="form-control form-control-sm"
                                placeholder="Cari...">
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
                                <th>Waktu Mulai</th>
                                <th>Waktu Selesai</th>
                                <th>Status</th>
                                <th>Jumlah Pekerjaan</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($absensiList as $index => $absensi)
                                <tr>
                                    <td class="text-center">{{ $index + 1 }}</td>
                                    <td>{{ $absensi->user->nama_kry }}</td>
                                    <td>{{ $absensi->wktu_mul_abs->format('d-m-Y') }}</td>
                                    <td>{{ $absensi->wktu_mul_abs->format('H:i:s') }}</td>
                                    <td>{{ $absensi->wktu_sel_abs ? $absensi->wktu_sel_abs->format('H:i:s') : '-' }}</td>
                                    <td>
                                        @if ($absensi->wktu_sel_abs)
                                            <span class="badge bg-success">Selesai</span>
                                        @else
                                            <span class="badge bg-warning">Aktif</span>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $absensi->pekerjaanDriver->count() }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('absensi.show', $absensi->id) }}" class="btn btn-info btn-sm">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if(in_array(auth()->user()->role, ['admin', 'superadmin']))
                                        <form action="{{ route('absensi.destroy', $absensi->id) }}" method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Apakah Anda yakin ingin menghapus data absensi ini? Semua data pekerjaan terkait juga akan terhapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="d-block d-md-none">
                    @foreach ($absensiList as $index => $absensi)
                        <div class="card mb-3 absensi-card"
                            data-status="{{ $absensi->wktu_sel_abs ? 'Selesai' : 'Aktif' }}"
                            data-search="{{ $absensi->user->nama_kry }} {{ $absensi->wktu_mul_abs->format('d-m-Y') }}">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                <div class="fw-bold">
                                    {{ $absensi->wktu_mul_abs->format('d-m-Y') }}
                                </div>
                                <div>
                                    @if ($absensi->wktu_sel_abs)
                                        <span class="badge bg-success">Selesai</span>
                                    @else
                                        <span class="badge bg-warning">Aktif</span>
                                    @endif
                                </div>
                            </div>
                            <div class="card-body p-2">
                                <div class="mb-1"><strong>Driver:</strong> {{ $absensi->user->nama_kry }}</div>
                                <div class="mb-1"><strong>Waktu Mulai:</strong>
                                    {{ $absensi->wktu_mul_abs->format('H:i:s') }}</div>
                                <div class="mb-1"><strong>Waktu Selesai:</strong>
                                    {{ $absensi->wktu_sel_abs ? $absensi->wktu_sel_abs->format('H:i:s') : '-' }}</div>
                                <div><strong>Jumlah Pekerjaan:</strong> <span
                                        class="badge bg-secondary">{{ $absensi->pekerjaanDriver->count() }}</span></div>
                            </div>
                            <div class="card-footer p-2 d-flex justify-content-between bg-light">
                                <a href="{{ route('absensi.show', $absensi->id) }}" class="btn btn-info btn-sm w-100">
                                    <i class="fas fa-eye me-1"></i> Lihat Detail
                                </a>
                                @if(in_array(auth()->user()->role, ['admin', 'superadmin']))
                                <form action="{{ route('absensi.destroy', $absensi->id) }}" method="POST"
                                    class="ms-1 w-100"
                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus data absensi ini? Semua data pekerjaan terkait juga akan terhapus.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm w-100" title="Hapus">
                                        <i class="fas fa-trash me-1"></i> Hapus
                                    </button>
                                </form>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    <!-- Mobile Pagination -->
                    <div class="d-flex justify-content-center my-3">
                        <button id="loadMore" class="btn btn-outline-primary btn-sm">Tampilkan Lebih Banyak</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Action Button for quick attendance (Mobile Only) -->
        @if (!$activeAbsensi)
            <div class="position-fixed bottom-0 end-0 p-3 d-block d-md-none">
                <a href="{{ route('absensi.create') }}" class="btn btn-success btn-lg rounded-circle shadow">
                    <i class="fas fa-sign-in-alt"></i>
                </a>
            </div>
        @endif
    </div>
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

            // Mobile card view pagination
            const absensiCards = $('.absensi-card');
            const cardsPerPage = 5;
            let currentPage = 1;

            // Initially hide all cards except first page
            absensiCards.slice(cardsPerPage).hide();

            // Check if we need the "Load More" button
            if (absensiCards.length <= cardsPerPage) {
                $('#loadMore').hide();
            }

            // Load More button click handler
            $('#loadMore').on('click', function() {
                currentPage++;
                const nextBatch = absensiCards.slice((currentPage - 1) * cardsPerPage, currentPage *
                    cardsPerPage);
                nextBatch.slideDown();

                // Hide the button if no more cards
                if (currentPage * cardsPerPage >= absensiCards.length) {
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
                absensiCards.each(function() {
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
                const visibleCards = absensiCards.not('.filtered-out');
                absensiCards.hide();
                visibleCards.slice(0, cardsPerPage).show();

                // Hide "Load More" if no more cards to show
                if (visibleCards.length <= cardsPerPage) {
                    $('#loadMore').hide();
                }
            }

            // Update current date and time
            function updateDateTime() {
                var now = new Date();
                var options = {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                };
                document.getElementById('current-date-time').textContent = now.toLocaleDateString('id-ID', options);
            }

            updateDateTime();
            setInterval(updateDateTime, 1000);

            // Set the device timestamp when form is submitted
            $('#clockOutForm').on('submit', function() {
                var now = new Date();

                // Format as YYYY-MM-DD HH:MM:SS in local timezone
                var year = now.getFullYear();
                var month = String(now.getMonth() + 1).padStart(2, '0');
                var day = String(now.getDate()).padStart(2, '0');
                var hours = String(now.getHours()).padStart(2, '0');
                var minutes = String(now.getMinutes()).padStart(2, '0');
                var seconds = String(now.getSeconds()).padStart(2, '0');

                var localDateTime = year + '-' + month + '-' + day + ' ' + hours + ':' + minutes + ':' +
                    seconds;
                $('#device_timestamp').val(localDateTime);

                // Also log the time being submitted for debugging
                console.log("Submitting local time: " + localDateTime);
            });
        });
    </script>
@endpush
