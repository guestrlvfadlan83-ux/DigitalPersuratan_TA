@extends('layouts/contentNavbarLayout')

@section('title', 'Kategori & Alur Surat')

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title m-0">Kategori &amp; Alur Surat</h5>
        <button type="button" class="btn btn-sm btn-primary" onclick="openCatModal()">
            <i class="ri ri-add-line me-1"></i>Tambah Kategori
        </button>
    </div>

    <div class="table-responsive text-nowrap">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kategori</th>
                    <th>Alur Persetujuan</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="table-border-bottom-0">
                @foreach($categories as $cat)
                    <tr>
                        <td><span class="badge bg-label-primary">{{ $cat->kode }}</span></td>
                        <td><span class="fw-medium">{{ $cat->nama }}</span></td>
                        <td>
                            @if(strtoupper($cat->kode) === 'SUD')
                                <small>ORMAWA: Langsung · Pimpinan: Admin</small>
                            @else
                                <small>
                                    Admin
                                    @if($cat->butuhKaprodi) → Kaprodi @endif
                                    @if($cat->butuhPembina) → Pembina @endif
                                    @if($cat->butuhDirektur) → Direktur @endif
                                </small>
                            @endif
                        </td>
                        <td>{{ $cat->letters_count }}</td>
                        <td>
                            <span class="badge {{ $cat->aktif ? 'bg-label-success' : 'bg-label-danger' }}">
                                {{ $cat->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick='openEditCatModal(@json($cat))'>Edit</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="catModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="catModalTitle">Tambah Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="catForm" action="{{ route('admin.categories.store') }}">
                @csrf
                <input type="hidden" name="_method" id="catMethod" value="POST">
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="form-floating form-floating-outline">
                                <input type="text" name="code" id="c_code" class="form-control" placeholder="SIK" required>
                                <label for="c_code">Kode *</label>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-floating form-floating-outline">
                                <input type="text" name="name" id="c_name" class="form-control" placeholder="Nama kategori" required>
                                <label for="c_name">Nama *</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-floating form-floating-outline">
                                <textarea name="description" id="c_desc" class="form-control h-px-75" placeholder="Deskripsi"></textarea>
                                <label for="c_desc">Deskripsi</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Komponen Form</label>
                            <div class="d-flex flex-wrap gap-4">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="requires_room" id="c_room" value="1"><label class="form-check-label" for="c_room">Ruangan</label></div>
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="requires_facility" id="c_facility" value="1"><label class="form-check-label" for="c_facility">Fasilitas</label></div>
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="requires_budget" id="c_budget" value="1"><label class="form-check-label" for="c_budget">Dana</label></div>
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="requires_proposal" id="c_proposal" value="1"><label class="form-check-label" for="c_proposal">Proposal</label></div>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Persetujuan (Setelah Admin)</label>
                            <div class="d-flex flex-wrap gap-4">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="requires_kaprodi" id="c_kaprodi" value="1" checked><label class="form-check-label" for="c_kaprodi">Kaprodi</label></div>
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="requires_pembina" id="c_pembina" value="1" checked><label class="form-check-label" for="c_pembina">Pembina</label></div>
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="requires_direktur" id="c_direktur" value="1" checked><label class="form-check-label" for="c_direktur">Direktur</label></div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="c_active" value="1" checked>
                                <label class="form-check-label" for="c_active">Aktif</label>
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
@endsection

@push('scripts')
<script>
function openCatModal() {
    document.getElementById('catModalTitle').textContent = 'Tambah Kategori';
    document.getElementById('catForm').action = "{{ route('admin.categories.store') }}";
    document.getElementById('catMethod').value = 'POST';
    ['c_code','c_name','c_desc'].forEach(id => document.getElementById(id).value = '');
    ['c_room','c_facility','c_budget','c_proposal'].forEach(id => document.getElementById(id).checked = false);
    ['c_kaprodi','c_pembina','c_direktur','c_active'].forEach(id => document.getElementById(id).checked = true);
    new bootstrap.Modal(document.getElementById('catModal')).show();
}
function openEditCatModal(cat) {
    document.getElementById('catModalTitle').textContent = 'Edit ' + cat.nama;
    document.getElementById('catForm').action = "{{ url('/admin/categories') }}/" + cat.id;
    document.getElementById('catMethod').value = 'PUT';
    document.getElementById('c_code').value = cat.kode;
    document.getElementById('c_name').value = cat.nama;
    document.getElementById('c_desc').value = cat.deskripsi || '';
    document.getElementById('c_room').checked = !!cat.butuhRuangan;
    document.getElementById('c_facility').checked = !!cat.butuhFasilitas;
    document.getElementById('c_budget').checked = !!cat.butuhDana;
    document.getElementById('c_proposal').checked = !!cat.butuhProposal;
    document.getElementById('c_kaprodi').checked = !!cat.butuhKaprodi;
    document.getElementById('c_pembina').checked = !!cat.butuhPembina;
    document.getElementById('c_direktur').checked = !!cat.butuhDirektur;
    document.getElementById('c_active').checked = !!cat.aktif;
    new bootstrap.Modal(document.getElementById('catModal')).show();
}
</script>
@endpush
