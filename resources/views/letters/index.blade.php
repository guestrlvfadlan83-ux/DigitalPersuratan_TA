@extends('layouts/contentNavbarLayout')

@section('title', 'Daftar Surat')

@section('content')
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <h5 class="card-title m-0">{{ auth()->user()->peran === 'ormawa' ? 'Surat & Undangan' : 'Daftar Surat' }}</h5>
        <div class="d-flex flex-wrap gap-2">
            @if(auth()->user()->isApprover())
                <a href="{{ route('letters.index', ['need_action' => request()->boolean('need_action') ? 0 : 1]) }}"
                   class="btn btn-sm {{ request()->boolean('need_action') ? 'btn-primary' : 'btn-outline-secondary' }}">
                    <i class="ri ri-checkbox-circle-line me-1"></i>Perlu Tindakan
                </a>
            @endif
            @if(in_array(auth()->user()->peran, ['ormawa', 'admin']))
                <a href="{{ route('letters.create') }}" class="btn btn-sm btn-primary">
                    <i class="ri ri-add-line me-1"></i>Ajukan Surat
                </a>
            @endif
        </div>
    </div>

    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('letters.index') }}" class="row g-3 align-items-center">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Cari kode, nomor, atau perihal...">
            </div>
            <div class="col-md-2">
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
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="diajukan" @selected(request('status') === 'diajukan')>Diajukan</option>
                    <option value="menunggukaprodi" @selected(request('status') === 'menunggukaprodi')>Menunggu Kaprodi</option>
                    <option value="menunggupembina" @selected(request('status') === 'menunggupembina')>Menunggu Pembina</option>
                    <option value="menunggudirektur" @selected(request('status') === 'menunggudirektur')>Menunggu Direktur</option>
                    <option value="revisi" @selected(request('status') === 'revisi')>Revisi</option>
                    <option value="disetujui" @selected(request('status') === 'disetujui')>Disetujui</option>
                    <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                <a href="{{ route('letters.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive text-nowrap">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Kode &amp; No. Surat</th>
                    <th>ORMAWA</th>
                    <th>Kategori</th>
                    <th>Perihal</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="table-border-bottom-0">
                @forelse($letters as $letter)
                    <tr>
                        <td>
                            <div class="fw-medium">{{ $letter->kodeTracking }}</div>
                            @if($letter->nomorSurat)
                                <small class="text-body-secondary">{{ $letter->nomorSurat }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-label-secondary">{{ $letter->organization->kode }}</span>
                            @if($letter->isIncomingInvitationFor(auth()->user()))
                                <div class="mt-1"><span class="badge bg-label-success">Undangan Masuk</span></div>
                            @endif
                        </td>
                        <td>
                            <div>{{ $letter->category->nama }}</div>
                            <small class="text-body-secondary">{{ optional($letter->diajukanPada ?? $letter->dibuatPada)->format('d/m/Y H:i') }}</small>
                        </td>
                        <td>
                            <div class="fw-medium">{{ $letter->judul }}</div>
                            <small class="text-body-secondary">{{ $letter->namaKegiatan }}@if($letter->tanggalMulai) · {{ $letter->tanggalMulai->format('d/m/Y') }}@endif</small>
                        </td>
                        <td><span class="badge {{ $letter->statusBadgeClass() }}">{{ $letter->statusLabel() }}</span></td>
                        <td class="text-end">
                            <div class="d-inline-flex align-items-stretch gap-1">
                                <a href="{{ route('letters.show', $letter) }}" class="btn btn-sm {{ $letter->canBeActedBy(auth()->user()) ? 'btn-primary' : 'btn-outline-primary' }} d-inline-flex align-items-center">
                                    {{ $letter->canBeActedBy(auth()->user()) ? 'Proses' : 'Detail' }}
                                </a>
                                @if($letter->status === 'revisi' && (auth()->user()->peran === 'admin' || auth()->user()->idOrmawa === $letter->idOrmawa))
                                    <a href="{{ route('letters.edit', $letter) }}" class="btn btn-sm btn-warning d-inline-flex align-items-center">Revisi</a>
                                @endif
                                @if($letter->status === 'disetujui')
                                    <a href="{{ route('letters.pdf', $letter) }}" target="_blank" class="btn btn-sm btn-outline-success d-inline-flex align-items-center justify-content-center px-2" title="Unduh PDF">
                                        <i class="ri ri-file-pdf-2-line icon-16px"></i>
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('archives.toggle', $letter) }}" class="d-inline-flex">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $letter->diarsipkan ? 'btn-outline-secondary' : 'btn-outline-info' }} d-inline-flex align-items-center justify-content-center px-2" title="{{ $letter->diarsipkan ? 'Keluarkan dari Arsip' : 'Simpan ke Arsip Digital' }}">
                                        <i class="ri {{ $letter->diarsipkan ? 'ri-inbox-unarchive-line' : 'ri-archive-line' }} icon-16px"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-8 text-body-secondary">Belum ada data surat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($letters->hasPages())
        <div class="card-footer">
            {{ $letters->links() }}
        </div>
    @endif
</div>
@endsection
