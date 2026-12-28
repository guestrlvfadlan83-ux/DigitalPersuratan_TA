@extends('layouts/contentNavbarLayout')

@section('title', 'Laporan')

@section('content')
<div class="row gy-6 mb-6">
    <div class="col-sm-6 col-xl-3">
        <div class="card"><div class="card-body"><small class="text-body-secondary">Total Surat</small><h4 class="mb-0 mt-1">{{ $summary['total'] }}</h4></div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card"><div class="card-body"><small class="text-body-secondary">Disetujui</small><h4 class="mb-0 mt-1 text-success">{{ $summary['disetujui'] }}</h4></div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card"><div class="card-body"><small class="text-body-secondary">Diproses</small><h4 class="mb-0 mt-1 text-info">{{ $summary['proses'] }}</h4></div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card"><div class="card-body"><small class="text-body-secondary">Revisi / Ditolak</small><h4 class="mb-0 mt-1 text-warning">{{ $summary['revisi'] + $summary['ditolak'] }}</h4></div></div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <h5 class="card-title m-0">Laporan Persuratan</h5>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.pdf', request()->query()) }}" target="_blank" class="btn btn-sm btn-danger">
                <i class="ri ri-file-pdf-2-line me-1"></i>PDF
            </a>
            <a href="{{ route('reports.csv', request()->query()) }}" class="btn btn-sm btn-success">
                <i class="ri ri-file-excel-2-line me-1"></i>CSV
            </a>
        </div>
    </div>

    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('reports.index') }}" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label small">Dari</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Sampai</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Kategori</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($categoryId == $cat->id)>{{ $cat->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">ORMAWA</label>
                <select name="organization_id" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach($organizations as $org)
                        <option value="{{ $org->id }}" @selected($organizationId == $org->id)>{{ $org->kode }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="disetujui" @selected($status === 'disetujui')>Disetujui</option>
                    <option value="diajukan" @selected($status === 'diajukan')>Diajukan</option>
                    <option value="revisi" @selected($status === 'revisi')>Revisi</option>
                    <option value="ditolak" @selected($status === 'ditolak')>Ditolak</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive text-nowrap">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode &amp; Nomor</th>
                    <th>Tanggal</th>
                    <th>ORMAWA</th>
                    <th>Kategori</th>
                    <th>Perihal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody class="table-border-bottom-0">
                @forelse($letters as $i => $l)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            <div class="fw-medium">{{ $l->kodeTracking }}</div>
                            @if($l->nomorSurat)<small class="text-body-secondary">{{ $l->nomorSurat }}</small>@endif
                        </td>
                        <td>{{ optional($l->diajukanPada ?? $l->dibuatPada)->format('d/m/Y') }}</td>
                        <td><span class="badge bg-label-secondary">{{ $l->organization->kode }}</span></td>
                        <td>{{ $l->category->nama }}</td>
                        <td><a href="{{ route('letters.show', $l) }}">{{ $l->judul }}</a></td>
                        <td><span class="badge {{ $l->statusBadgeClass() }}">{{ $l->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-8 text-body-secondary">Tidak ada data pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
