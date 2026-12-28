@extends('layouts/contentNavbarLayout')

@section('title', 'Ruangan & Fasilitas')

@section('content')
<div class="card mb-6">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <h5 class="card-title m-0">Cek Ketersediaan Ruangan &amp; Fasilitas</h5>
        @if(auth()->user()->peran === 'admin')
            <button type="button" class="btn btn-sm btn-primary" onclick="openFacilityModal()">
                <i class="ri ri-add-line me-1"></i>Tambah Data
            </button>
        @endif
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('facilities.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">Jenis</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="ruangan" @selected($type === 'ruangan')>Ruangan &amp; Workshop</option>
                    <option value="fasilitas" @selected($type === 'fasilitas')>Fasilitas</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Tanggal</label>
                <input type="date" name="date" class="form-control form-control-sm" value="{{ $selectedDate }}">
            </div>
            <div class="col-md-2 col-6">
                <label class="form-label small">Mulai</label>
                <input type="time" name="start_time" class="form-control form-control-sm" value="{{ $startTime }}">
            </div>
            <div class="col-md-2 col-6">
                <label class="form-label small">Selesai</label>
                <input type="time" name="end_time" class="form-control form-control-sm" value="{{ $endTime }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">Cek</button>
                <a href="{{ route('facilities.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row gy-6 mb-6">
    @foreach($facilities as $f)
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="badge bg-label-secondary">{{ $f->kode }}</span>
                        @if($f->kondisi !== 'tersedia')
                            <span class="badge bg-label-danger">{{ $f->conditionLabel() }}</span>
                        @elseif($f->window_available)
                            <span class="badge bg-label-success">
                                Tersedia {{ $f->jenis === 'fasilitas' ? '(' . $f->remaining_qty . '/' . $f->kapasitasJumlah . ')' : '' }}
                            </span>
                        @else
                            <span class="badge bg-label-danger">Terpakai</span>
                        @endif
                    </div>

                    <h5 class="card-title mb-1">{{ $f->nama }}</h5>
                    <p class="text-body-secondary small mb-3">
                        {{ $f->lokasi ?? 'PEI' }} · {{ $f->jenis === 'ruangan' ? 'Kap. ' . $f->kapasitasJumlah . ' orang' : $f->kapasitasJumlah . ' unit' }}
                    </p>

                    @if($f->window_bookings->isNotEmpty())
                        <div class="alert alert-danger py-2 px-3 small mb-3">
                            @foreach($f->window_bookings as $wb)
                                <div>{{ $wb->letter?->organization?->kode }} ({{ $wb->waktuMulai->format('H:i') }}–{{ $wb->waktuSelesai->format('H:i') }})</div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between">
                        @if(in_array(auth()->user()->peran, ['ormawa', 'admin']) && $f->window_available)
                            <a href="{{ route('letters.create', ['facility_id' => $f->id]) }}" class="btn btn-sm btn-primary">Pinjam</a>
                        @else
                            <span class="small text-body-secondary">{{ $f->window_available ? 'Siap pakai' : 'Tidak tersedia' }}</span>
                        @endif

                        @if(auth()->user()->peran === 'admin')
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick='openEditFacilityModal(@json($f))'>Edit</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <h5 class="card-header">Jadwal Peminjaman Aktif</h5>
    <div class="table-responsive text-nowrap">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Sarana</th>
                    <th>ORMAWA</th>
                    <th>Kegiatan</th>
                    <th>Jadwal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody class="table-border-bottom-0">
                @forelse($upcomingSchedule as $s)
                    <tr>
                        <td><strong>{{ $s->facility->nama }}</strong>{{ $s->jumlah > 1 ? ' (' . $s->jumlah . ' unit)' : '' }}</td>
                        <td><span class="badge bg-label-secondary">{{ $s->letter->organization->kode }}</span></td>
                        <td><a href="{{ route('letters.show', $s->letter) }}">{{ $s->letter->namaKegiatan }}</a></td>
                        <td>{{ $s->waktuMulai->format('d M Y, H:i') }} – {{ $s->waktuSelesai->format('H:i') }}</td>
                        <td>
                            <span class="badge {{ $s->statusPeminjaman === 'dipesan' ? 'bg-label-success' : 'bg-label-warning' }}">
                                {{ $s->statusLabel() }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-6 text-body-secondary">Belum ada jadwal aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->peran === 'admin')
<div class="modal fade" id="facilityModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="facilityModalTitle">Tambah Ruangan / Fasilitas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="facilityForm" action="{{ route('facilities.store') }}">
                @csrf
                <input type="hidden" name="_method" id="facilityMethod" value="POST">
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <input type="text" name="code" id="f_code" class="form-control" placeholder="R-C1" required>
                                <label for="f_code">Kode *</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <select name="type" id="f_type" class="form-select" required>
                                    <option value="ruangan">Ruangan / Workshop</option>
                                    <option value="fasilitas">Fasilitas</option>
                                </select>
                                <label for="f_type">Jenis *</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating form-floating-outline">
                                <input type="text" name="name" id="f_name" class="form-control" placeholder="Nama sarana" required>
                                <label for="f_name">Nama *</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <input type="text" name="location" id="f_location" class="form-control" placeholder="Gedung B">
                                <label for="f_location">Lokasi</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <input type="number" name="capacity_or_qty" id="f_cap" class="form-control" min="1" value="30" required>
                                <label for="f_cap">Kapasitas / Unit *</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating form-floating-outline">
                                <select name="condition" id="f_cond" class="form-select" required>
                                    <option value="tersedia">Tersedia</option>
                                    <option value="perbaikan">Dalam Perbaikan</option>
                                    <option value="tidakaktif">Tidak Aktif</option>
                                </select>
                                <label for="f_cond">Kondisi *</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating form-floating-outline">
                                <textarea name="description" id="f_desc" class="form-control h-px-75" placeholder="Keterangan"></textarea>
                                <label for="f_desc">Keterangan</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function openFacilityModal() {
    document.getElementById('facilityModalTitle').textContent = 'Tambah Ruangan / Fasilitas';
    document.getElementById('facilityForm').action = "{{ route('facilities.store') }}";
    document.getElementById('facilityMethod').value = 'POST';
    ['f_code','f_name','f_location','f_desc'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('f_type').value = 'ruangan';
    document.getElementById('f_cap').value = '30';
    document.getElementById('f_cond').value = 'tersedia';
    new bootstrap.Modal(document.getElementById('facilityModal')).show();
}
function openEditFacilityModal(f) {
    document.getElementById('facilityModalTitle').textContent = 'Edit ' + f.nama;
    document.getElementById('facilityForm').action = "{{ url('/facilities') }}/" + f.id;
    document.getElementById('facilityMethod').value = 'PUT';
    document.getElementById('f_code').value = f.kode || '';
    document.getElementById('f_name').value = f.nama || '';
    document.getElementById('f_type').value = f.jenis || 'ruangan';
    document.getElementById('f_location').value = f.lokasi || '';
    document.getElementById('f_cap').value = f.kapasitasJumlah || 1;
    document.getElementById('f_cond').value = f.kondisi || 'tersedia';
    document.getElementById('f_desc').value = f.deskripsi || '';
    new bootstrap.Modal(document.getElementById('facilityModal')).show();
}
</script>
@endpush
@endif
@endsection
