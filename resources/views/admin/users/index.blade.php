@extends('layouts/contentNavbarLayout')

@section('title', 'Pengguna & ORMAWA')

@section('content')
<div class="row gy-6">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
                <h5 class="card-title m-0">Pengguna</h5>
                <div class="d-flex gap-2">
                    <form method="GET">
                        <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Role</option>
                            <option value="ormawa" @selected(request('role') === 'ormawa')>ORMAWA</option>
                            <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                            <option value="kaprodi" @selected(request('role') === 'kaprodi')>Kaprodi</option>
                            <option value="pembina" @selected(request('role') === 'pembina')>Pembina</option>
                            <option value="direktur" @selected(request('role') === 'direktur')>Direktur</option>
                        </select>
                    </form>
                    <button type="button" class="btn btn-sm btn-primary" onclick="openUserModal()">
                        <i class="ri ri-add-line me-1"></i>Tambah
                    </button>
                </div>
            </div>

            <div class="table-responsive text-nowrap">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>Unit / Prodi</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @foreach($users as $u)
                            <tr>
                                <td>
                                    <div class="fw-medium">{{ $u->nama }}</div>
                                    <small class="text-body-secondary">{{ $u->email }}</small>
                                </td>
                                <td><span class="badge bg-label-primary">{{ strtoupper($u->peran) }}</span></td>
                                <td>
                                    @if($u->organization) <div class="small fw-medium">{{ $u->organization->kode }}</div> @endif
                                    @if($u->prodi) <small class="text-body-secondary">{{ $u->prodi->kode }}</small> @endif
                                    @if(!$u->organization && !$u->prodi) - @endif
                                </td>
                                <td>
                                    <span class="badge {{ $u->aktif ? 'bg-label-success' : 'bg-label-danger' }}">
                                        {{ $u->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick='openEditUserModal(@json($u))'>Edit</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div class="card-footer">{{ $users->links() }}</div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <h5 class="card-header">Daftar ORMAWA</h5>
            <div class="card-body">
                <ul class="list-group list-group-flush mb-5">
                    @foreach($organizations as $org)
                        <li class="list-group-item px-0 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="fw-medium">{{ $org->kode }}</div>
                                <small class="text-body-secondary">{{ $org->nama }}</small>
                            </div>
                            <span class="badge bg-label-info">{{ $org->jenis }}</span>
                        </li>
                    @endforeach
                </ul>

                <h6 class="mb-3">Tambah ORMAWA</h6>
                <form method="POST" action="{{ route('admin.organizations.store') }}" class="row g-3">
                    @csrf
                    <div class="col-12">
                        <input type="text" name="code" class="form-control form-control-sm" placeholder="Singkatan (mis. UKM-OR)" required>
                    </div>
                    <div class="col-12">
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Nama lengkap ORMAWA" required>
                    </div>
                    <div class="col-6">
                        <select name="type" class="form-select form-select-sm" required>
                            <option value="BEM">BEM</option>
                            <option value="HMJ">HMJ</option>
                            <option value="UKM">UKM</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="prodi_id" class="form-select form-select-sm">
                            <option value="">Prodi (HMJ)</option>
                            @foreach($prodis as $p)
                                <option value="{{ $p->id }}">{{ $p->kode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 d-grid">
                        <button type="submit" class="btn btn-sm btn-primary">Simpan ORMAWA</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle">Tambah Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="userForm" action="{{ route('admin.users.store') }}">
                @csrf
                <input type="hidden" name="_method" id="userMethod" value="POST">
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <input type="text" name="name" id="u_name" class="form-control" placeholder="Nama" required>
                                <label for="u_name">Nama *</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <input type="email" name="email" id="u_email" class="form-control" placeholder="Email" required>
                                <label for="u_email">Email *</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <input type="text" name="nim_nidn" id="u_nim" class="form-control" placeholder="NIM/NIDN">
                                <label for="u_nim">NIM / NIDN</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <input type="text" name="phone" id="u_phone" class="form-control" placeholder="Telepon">
                                <label for="u_phone">Telepon</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <select name="role" id="u_role" class="form-select" required>
                                    <option value="ormawa">ORMAWA</option>
                                    <option value="admin">Admin</option>
                                    <option value="kaprodi">Kaprodi</option>
                                    <option value="pembina">Pembina</option>
                                    <option value="direktur">Direktur</option>
                                </select>
                                <label for="u_role">Role *</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <select name="organization_id" id="u_org" class="form-select">
                                    <option value="">-- Tidak Ada --</option>
                                    @foreach($organizations as $org)
                                        <option value="{{ $org->id }}">{{ $org->kode }}</option>
                                    @endforeach
                                </select>
                                <label for="u_org">ORMAWA / HMJ Binaan</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <select name="prodi_id" id="u_prodi" class="form-select">
                                    <option value="">-- Tidak Ada --</option>
                                    @foreach($prodis as $p)
                                        <option value="{{ $p->id }}">{{ $p->kode }}</option>
                                    @endforeach
                                </select>
                                <label for="u_prodi">Prodi</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <input type="password" name="password" id="u_pwd" class="form-control" placeholder="Password">
                                <label for="u_pwd" id="u_pwd_label">Kata Sandi *</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="u_active" value="1" checked>
                                <label class="form-check-label" for="u_active">Akun Aktif</label>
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
function openUserModal() {
    document.getElementById('userModalTitle').textContent = 'Tambah Pengguna';
    document.getElementById('userForm').action = "{{ route('admin.users.store') }}";
    document.getElementById('userMethod').value = 'POST';
    ['u_name','u_email','u_nim','u_phone','u_pwd'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('u_role').value = 'ormawa';
    document.getElementById('u_org').value = '';
    document.getElementById('u_prodi').value = '';
    document.getElementById('u_active').checked = true;
    document.getElementById('u_pwd').required = true;
    document.getElementById('u_pwd_label').textContent = 'Kata Sandi *';
    new bootstrap.Modal(document.getElementById('userModal')).show();
}
function openEditUserModal(u) {
    document.getElementById('userModalTitle').textContent = 'Edit ' + u.nama;
    document.getElementById('userForm').action = "{{ url('/admin/users') }}/" + u.id;
    document.getElementById('userMethod').value = 'PUT';
    document.getElementById('u_name').value = u.nama || '';
    document.getElementById('u_email').value = u.email || '';
    document.getElementById('u_nim').value = u.nimNidn || '';
    document.getElementById('u_phone').value = u.telepon || '';
    document.getElementById('u_role').value = u.peran || 'ormawa';
    document.getElementById('u_org').value = u.idOrmawa || '';
    document.getElementById('u_prodi').value = u.idProdi || '';
    document.getElementById('u_active').checked = !!u.aktif;
    document.getElementById('u_pwd').value = '';
    document.getElementById('u_pwd').required = false;
    document.getElementById('u_pwd_label').textContent = 'Kata Sandi (opsional)';
    new bootstrap.Modal(document.getElementById('userModal')).show();
}
</script>
@endpush
