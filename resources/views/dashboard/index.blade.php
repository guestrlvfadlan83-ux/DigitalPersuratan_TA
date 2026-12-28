@extends('layouts/contentNavbarLayout')

@section('title', 'Dashboard')

@section('vendor-style')
@vite(['resources/assets/vendor/libs/apex-charts/apex-charts.scss'])
@endsection

@section('vendor-script')
@vite(['resources/assets/vendor/libs/apex-charts/apexcharts.js'])
@endsection

@section('content')
<div class="row gy-6">
    <!-- Welcome Card (Materio Style) -->
    <div class="col-md-12 col-lg-4">
        <div class="card h-100">
            <div class="card-body text-nowrap">
                <h5 class="card-title mb-1 text-truncate">{{ $user->nama }}</h5>
                <p class="mb-3 text-body-secondary">{{ $user->organization?->kode ?? $user->roleLabel() }}</p>
                <h4 class="text-primary mb-0">
                    {{ $totalLetters }} {{ $user->peran === 'ormawa' ? 'Diajukan' : 'Surat' }}
                    @if($receivedCount > 0)
                        <span class="badge bg-label-success fs-6 align-middle ms-1">{{ $receivedCount }} Diterima</span>
                    @endif
                </h4>
                <p class="mb-4 small text-body-secondary">{{ $roomsCount }} ruangan · {{ $facilitiesCount }} fasilitas aktif</p>
                @if(in_array($user->peran, ['ormawa', 'admin']))
                    <a href="{{ route('letters.create') }}" class="btn btn-sm btn-primary">
                        <i class="ri ri-add-line me-1"></i>Ajukan Surat
                    </a>
                @else
                    <a href="{{ route('letters.index', ['need_action' => 1]) }}" class="btn btn-sm btn-primary">
                        Perlu Tindakan ({{ $pendingMyAction->count() }})
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- Stats Card (Materio Transactions Style) -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="card-title m-0">Ringkasan Persuratan</h5>
                    <span class="badge bg-label-primary">{{ $user->organization?->kode ?? $user->roleLabel() }}</span>
                </div>
                <a href="{{ route('facilities.index') }}" class="btn btn-sm btn-outline-primary">Cek Ruangan</a>
            </div>
            <div class="card-body pt-lg-6 d-flex align-items-center">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-4 w-100">
                    <div class="d-flex align-items-center">
                        <div class="avatar flex-shrink-0">
                            <div class="avatar-initial bg-primary rounded shadow-xs">
                                <i class="icon-base ri ri-mail-send-line icon-22px"></i>
                            </div>
                        </div>
                        <div class="ms-3">
                            <p class="mb-0 text-body-secondary small text-nowrap">{{ $user->peran === 'ormawa' ? 'Diajukan' : 'Total' }}</p>
                            <h5 class="mb-0">{{ $totalLetters }}</h5>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <div class="avatar flex-shrink-0">
                            <div class="avatar-initial bg-info rounded shadow-xs">
                                <i class="icon-base ri ri-time-line icon-22px"></i>
                            </div>
                        </div>
                        <div class="ms-3">
                            <p class="mb-0 text-body-secondary small text-nowrap">Proses</p>
                            <h5 class="mb-0">{{ $inProgressCount }}</h5>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <div class="avatar flex-shrink-0">
                            <div class="avatar-initial bg-success rounded shadow-xs">
                                <i class="icon-base ri ri-check-double-line icon-22px"></i>
                            </div>
                        </div>
                        <div class="ms-3">
                            <p class="mb-0 text-body-secondary small text-nowrap">Disetujui</p>
                            <h5 class="mb-0">{{ $approvedCount }}</h5>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <div class="avatar flex-shrink-0">
                            <div class="avatar-initial bg-warning rounded shadow-xs">
                                <i class="icon-base ri ri-error-warning-line icon-22px"></i>
                            </div>
                        </div>
                        <div class="ms-3">
                            <p class="mb-0 text-body-secondary small text-nowrap">Revisi/Tolak</p>
                            <h5 class="mb-0">{{ $revisionRejectedCount }}</h5>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <div class="avatar flex-shrink-0">
                            <div class="avatar-initial bg-secondary rounded shadow-xs">
                                <i class="icon-base ri ri-mail-download-line icon-22px"></i>
                            </div>
                        </div>
                        <div class="ms-3">
                            <p class="mb-0 text-body-secondary small text-nowrap">Diterima</p>
                            <h5 class="mb-0">{{ $receivedCount }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Actions for Approvers -->
    @if($user->isApprover())
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="card-title m-0">Menunggu Tindakan ({{ $pendingMyAction->count() }})</h5>
                <a href="{{ route('letters.index', ['need_action' => 1]) }}" class="btn btn-sm btn-outline-secondary">Semua</a>
            </div>
            <div class="table-responsive text-nowrap">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>ORMAWA</th>
                            <th>Kategori</th>
                            <th>Perihal</th>
                            <th>Masuk</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @forelse($pendingMyAction as $item)
                            <tr>
                                <td><span class="fw-medium">{{ $item->kodeTracking }}</span></td>
                                <td><span class="badge bg-label-secondary">{{ $item->organization->kode }}</span></td>
                                <td>{{ $item->category->nama }}</td>
                                <td>
                                    <div class="fw-medium">{{ $item->judul }}</div>
                                    <small class="text-body-secondary">{{ $item->namaKegiatan }}</small>
                                </td>
                                <td><small class="text-body-secondary">{{ optional($item->diajukanPada)->diffForHumans() }}</small></td>
                                <td class="text-end">
                                    <a href="{{ route('letters.show', $item) }}" class="btn btn-sm btn-primary">Proses</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-6 text-body-secondary">Tidak ada surat yang menunggu tindakan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- Recent Letters Table -->
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="card-title m-0">Surat Terbaru</h5>
                <a href="{{ route('letters.index') }}" class="btn btn-sm btn-outline-secondary">Semua Surat</a>
            </div>
            <div class="table-responsive text-nowrap">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Perihal</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @forelse($recentLetters as $letter)
                            <tr>
                                <td><span class="fw-medium">{{ $letter->kodeTracking }}</span></td>
                                <td>
                                    <div class="fw-medium">{{ $letter->judul }}</div>
                                    <small class="text-body-secondary">
                                        {{ $letter->organization->kode }} · {{ $letter->category->nama }}
                                        @if($letter->isIncomingInvitationFor($user))
                                            <span class="badge bg-label-success ms-1">Undangan Masuk</span>
                                        @endif
                                    </small>
                                </td>
                                <td><span class="badge {{ $letter->statusBadgeClass() }}">{{ $letter->statusLabel() }}</span></td>
                                <td class="text-end">
                                    <a href="{{ route('letters.show', $letter) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-8 text-body-secondary">Belum ada data surat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: ApexChart & Upcoming Bookings -->
    <div class="col-xl-4">
        <div class="card mb-6">
            <div class="card-header">
                <h5 class="card-title m-0">Rekap Kategori</h5>
            </div>
            <div class="card-body">
                <div id="categoryChart"></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="card-title m-0">Jadwal Ruangan</h5>
                <a href="{{ route('facilities.index') }}" class="small">Lihat Semua</a>
            </div>
            <div class="card-body">
                <ul class="p-0 m-0">
                    @forelse($upcomingBookings as $b)
                        <li class="d-flex align-items-center justify-content-between mb-4">
                            <div class="me-2">
                                <h6 class="mb-0">{{ $b->facility->nama }}</h6>
                                <small class="text-body-secondary">{{ $b->letter->organization->kode }} · {{ $b->waktuMulai->format('d M, H:i') }}</small>
                            </div>
                            <span class="badge {{ $b->statusPeminjaman === 'dipesan' ? 'bg-label-success' : 'bg-label-warning' }}">
                                {{ $b->statusLabel() }}
                            </span>
                        </li>
                    @empty
                        <li class="text-body-secondary small">Belum ada jadwal aktif.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.querySelector('#categoryChart');
    if (el && typeof ApexCharts !== 'undefined') {
        const labels = @json($categoryStats->pluck('kode'));
        const seriesData = @json($categoryStats->pluck('letters_count'));
        new ApexCharts(el, {
            chart: { type: 'bar', height: 200, toolbar: { show: false } },
            plotOptions: { bar: { borderRadius: 6, columnWidth: '45%', distributed: true } },
            dataLabels: { enabled: false },
            legend: { show: false },
            colors: ['#8c57ff', '#16b1ff', '#56ca00', '#ffb400', '#ff4c51'],
            series: [{ name: 'Jumlah Surat', data: seriesData }],
            xaxis: { categories: labels, axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { tickAmount: 3, labels: { formatter: v => Math.round(v) } },
            grid: { strokeDashArray: 4 }
        }).render();
    }
});
</script>
@endpush
