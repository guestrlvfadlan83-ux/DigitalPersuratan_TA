@extends('layouts/contentNavbarLayout')

@section('title', 'Arsip Digital')

@section('content')
<div class="row gy-4 mb-6">
    @foreach($categories as $cat)
        <div class="col-6 col-md-4 col-xl">
            <a href="{{ route('archives.index', array_merge(request()->except('page'), ['category_id' => $cat->id])) }}" class="card text-decoration-none h-100 {{ request('category_id') == $cat->id ? 'border border-primary' : '' }}">
                <div class="card-body py-4">
                    <span class="badge bg-label-primary mb-2">{{ $cat->kode }}</span>
                    <h4 class="mb-1">{{ $cat->letters_count }}</h4>
                    <small class="text-body-secondary d-block text-truncate">{{ $cat->nama }}</small>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <h5 class="card-title m-0">Arsip Digital Surat</h5>
            <div class="btn-group btn-group-sm" role="group">
                <a href="{{ route('archives.index', array_merge(request()->except(['page', 'scope']), ['scope' => 'semua'])) }}"
                   class="btn {{ $scope === 'semua' ? 'btn-primary' : 'btn-outline-primary' }}">Semua</a>
                <a href="{{ route('archives.index', array_merge(request()->except(['page', 'scope']), ['scope' => 'dibuat'])) }}"
                   class="btn {{ $scope === 'dibuat' ? 'btn-primary' : 'btn-outline-primary' }}">Surat Dibuat</a>
                <a href="{{ route('archives.index', array_merge(request()->except(['page', 'scope']), ['scope' => 'diterima'])) }}"
                   class="btn {{ $scope === 'diterima' ? 'btn-primary' : 'btn-outline-primary' }}">Surat Diterima</a>
            </div>
        </div>

        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#archivePickerModal">
            <i class="ri ri-archive-line me-1"></i>Arsipkan Surat
            @if($unarchivedLetters->count() > 0)
                <span class="badge rounded-pill bg-white text-primary ms-1">{{ $unarchivedLetters->count() }}</span>
            @endif
        </button>
    </div>

    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('archives.index') }}" class="row g-3 align-items-center">
            <input type="hidden" name="scope" value="{{ $scope }}">
            <div class="{{ auth()->user()->peran === 'ormawa' ? 'col-md-4' : 'col-md-3' }}">
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Cari nomor surat, kode, atau perihal...">
            </div>
            <div class="col-md-3">
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->nama }}</option>
                    @endforeach
                </select>
            </div>
            @if(auth()->user()->peran !== 'ormawa')
            <div class="col-md-2">
                <select name="organization_id" class="form-select form-select-sm">
                    <option value="">Semua ORMAWA</option>
                    @foreach($organizations as $org)
                        <option value="{{ $org->id }}" @selected(request('organization_id') == $org->id)>{{ $org->kode }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-2">
                <select name="year" class="form-select form-select-sm" style="min-width: 110px;">
                    <option value="">Semua Tahun</option>
                    @foreach($years as $y)
                        <option value="{{ $y }}" @selected(request('year') == $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="{{ auth()->user()->peran === 'ormawa' ? 'col-md-3' : 'col-md-2' }} d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">Cari</button>
                <a href="{{ route('archives.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive text-nowrap">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Nomor &amp; Kode</th>
                    <th>Kategori</th>
                    <th>ORMAWA</th>
                    <th>Perihal</th>
                    <th>Tanggal Arsip</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="table-border-bottom-0">
                @forelse($archives as $item)
                    <tr>
                        <td>
                            <div class="fw-medium">{{ $item->nomorSurat ?? '-' }}</div>
                            <small class="text-body-secondary">{{ $item->kodeTracking }}</small>
                        </td>
                        <td>{{ $item->category->nama }}</td>
                        <td>
                            <span class="badge bg-label-secondary">{{ $item->organization->kode }}</span>
                            @if($item->isIncomingInvitationFor(auth()->user()))
                                <div class="mt-1"><span class="badge bg-label-success">Surat Diterima</span></div>
                            @else
                                <div class="mt-1"><span class="badge bg-label-primary">Surat Dibuat</span></div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-medium">{{ $item->judul }}</div>
                            <small class="text-body-secondary">{{ $item->attachments->count() }} lampiran</small>
                        </td>
                        <td>{{ optional($item->diarsipkanPada ?? $item->diubahPada)->format('d/m/Y') }}</td>
                        <td><span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span></td>
                        <td class="text-end">
                            <div class="d-inline-flex align-items-stretch gap-1">
                                <a href="{{ route('letters.show', $item) }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center">Detail</a>
                                <a href="{{ route('letters.pdf', $item) }}" target="_blank" class="btn btn-sm btn-outline-success d-inline-flex align-items-center" title="Unduh PDF">PDF</a>
                                <form method="POST" action="{{ route('archives.toggle', $item) }}" class="d-inline-flex">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center justify-content-center px-2" title="Keluarkan dari Arsip">
                                        <i class="ri ri-inbox-unarchive-line icon-16px"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-8 text-body-secondary">Belum ada arsip surat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($archives->hasPages())
        <div class="card-footer">{{ $archives->links() }}</div>
    @endif
</div>

<!-- Modal Pilih Surat untuk Diarsipkan (Surat Dibuat & Surat Diterima) -->
<div class="modal fade" id="archivePickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Arsipkan Surat (Dibuat &amp; Diterima)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                @if($unarchivedLetters->isEmpty())
                    <div class="text-center py-8 text-body-secondary">
                        Semua surat yang dibuat dan diterima sudah masuk Arsip Digital.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Kode &amp; Perihal</th>
                                    <th>Jenis</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($unarchivedLetters as $uItem)
                                    @php $isIncoming = $uItem->isIncomingInvitationFor(auth()->user()); @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-medium">{{ $uItem->judul }}</div>
                                            <small class="text-body-secondary">{{ $uItem->kodeTracking }} · {{ $uItem->organization->kode }} · {{ $uItem->category->nama }}</small>
                                        </td>
                                        <td>
                                            <span class="badge {{ $isIncoming ? 'bg-label-success' : 'bg-label-primary' }}">
                                                {{ $isIncoming ? 'Diterima' : 'Dibuat' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge {{ $uItem->statusBadgeClass() }}">{{ $uItem->statusLabel() }}</span>
                                        </td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ route('archives.toggle', $uItem) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    <i class="ri ri-archive-line me-1"></i>Arsipkan
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection
