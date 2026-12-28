@extends('layouts/contentNavbarLayout')

@section('title', 'Profil Saya')

@section('content')
<div class="row gy-6">
    <div class="col-lg-8">
        <div class="card">
            <h5 class="card-header">Pengaturan Profil</h5>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="row g-5">
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $user->nama) }}" placeholder="Nama Lengkap" required>
                                <label for="name">Nama Lengkap</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating form-floating-outline">
                                <input type="text" id="phone" name="phone" class="form-control" value="{{ old('phone', $user->telepon) }}" placeholder="0812...">
                                <label for="phone">No. Telepon</label>
                            </div>
                        </div>

                        <div class="col-12"><hr class="my-1"></div>

                        <div class="col-md-4">
                            <div class="form-floating form-floating-outline">
                                <input type="password" id="current_password" name="current_password" class="form-control" placeholder="Kata sandi lama">
                                <label for="current_password">Kata Sandi Saat Ini</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating form-floating-outline">
                                <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Minimal 6 karakter">
                                <label for="new_password">Kata Sandi Baru</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-floating form-floating-outline">
                                <input type="password" id="new_password_confirmation" name="new_password_confirmation" class="form-control" placeholder="Ulangi kata sandi">
                                <label for="new_password_confirmation">Konfirmasi Sandi Baru</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6">
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center gap-4 mb-5">
                    <div class="avatar avatar-lg">
                        <span class="avatar-initial rounded bg-label-primary fs-4">{{ strtoupper(substr($user->nama, 0, 2)) }}</span>
                    </div>
                    <div>
                        <h5 class="mb-1">{{ $user->nama }}</h5>
                        <span class="badge bg-label-primary">{{ $user->roleLabel() }}</span>
                    </div>
                </div>

                <ul class="list-unstyled mb-0">
                    <li class="mb-3"><span class="fw-medium text-heading me-2">Email:</span><span>{{ $user->email }}</span></li>
                    <li class="mb-3"><span class="fw-medium text-heading me-2">NIM / NIDN:</span><span>{{ $user->nimNidn ?? '-' }}</span></li>
                    @if($user->organization)
                        <li class="mb-3"><span class="fw-medium text-heading me-2">ORMAWA:</span><span>{{ $user->organization->kode }} — {{ $user->organization->nama }}</span></li>
                    @endif
                    @if($user->prodi)
                        <li class="mb-0"><span class="fw-medium text-heading me-2">Prodi:</span><span>{{ $user->prodi->kode }} — {{ $user->prodi->nama }}</span></li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
