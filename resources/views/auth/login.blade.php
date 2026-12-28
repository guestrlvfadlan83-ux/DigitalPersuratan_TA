@extends('layouts/blankLayout')

@section('title', 'Masuk')

@section('page-style')
@vite(['resources/assets/vendor/scss/pages/page-auth.scss'])
@endsection

@section('content')
<div class="position-relative">
    <div class="authentication-wrapper authentication-basic container-p-y">
        <div class="authentication-inner py-6 mx-4">
            <div class="card p-sm-7 p-2">
                <div class="app-brand justify-content-center mt-4">
                    <a href="{{ url('/') }}" class="app-brand-link gap-3">
                        <span class="app-brand-logo demo">@include('_partials.macros')</span>
                        <span class="app-brand-text demo text-heading fw-semibold">{{ config('variables.templateName') }}</span>
                    </a>
                </div>

                <div class="card-body mt-1">
                    <h4 class="mb-1">Masuk Sistem</h4>
                    <p class="mb-5 text-body-secondary">Politeknik Enjinering Indorama</p>

                    @if(session('success'))
                        <div class="alert alert-success py-2">{{ session('success') }}</div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                    @endif

                    <form id="formAuthentication" class="mb-4" action="{{ route('login.post') }}" method="POST">
                        @csrf
                        <div class="form-floating form-floating-outline mb-5">
                            <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="nama@pei.ac.id" required autofocus />
                            <label for="email">Email Institusi</label>
                        </div>

                        <div class="mb-5">
                            <div class="input-group input-group-merge">
                                <div class="form-floating form-floating-outline">
                                    <input type="password" id="password" class="form-control" name="password" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" required />
                                    <label for="password">Kata Sandi</label>
                                </div>
                                <span class="input-group-text cursor-pointer" role="button" tabindex="0" onclick="togglePwd()" title="Tampilkan / Sembunyikan Kata Sandi">
                                    <i class="icon-base ri ri-eye-off-line icon-20px" id="pwdIcon"></i>
                                </span>
                            </div>
                        </div>

                        <div class="mb-5 pb-2 d-flex justify-content-between pt-1 align-items-center">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="remember-me" name="remember" />
                                <label class="form-check-label" for="remember-me">Ingat Saya</label>
                            </div>
                            <a href="{{ route('tracking.index') }}">
                                <span>Tracking Surat</span>
                            </a>
                        </div>

                        <div class="mb-4">
                            <button class="btn btn-primary d-grid w-100" type="submit">Masuk</button>
                        </div>
                    </form>

                    <div class="divider my-4">
                        <div class="divider-text text-body-secondary small">Akun Pengujian</div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="fillLogin('hmtrpl@pei.ac.id')">HMTRPL</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="fillLogin('bem@pei.ac.id')">BEM PEI</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="fillLogin('hmm@pei.ac.id')">HMM PEI</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="fillLogin('admin@pei.ac.id')">Admin</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="fillLogin('pembina.hmtrpl@pei.ac.id')">Pembina HMTRPL</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="fillLogin('kaprodi.trpl@pei.ac.id')">Kaprodi</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="fillLogin('pembina@pei.ac.id')">Pembina Kampus</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="fillLogin('direktur@pei.ac.id')">Direktur</button>
                    </div>
                </div>
            </div>

            <img src="{{ asset('assets/img/illustrations/tree-3.png') }}" alt="auth-tree" class="authentication-image-object-left d-none d-lg-block" />
            <img src="{{ asset('assets/img/illustrations/auth-basic-mask-light.png') }}" class="authentication-image d-none d-lg-block scaleX-n1-rtl" height="172" alt="triangle-bg" />
            <img src="{{ asset('assets/img/illustrations/tree.png') }}" alt="auth-tree" class="authentication-image-object-right d-none d-lg-block" />
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function fillLogin(email) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = 'password123';
}
function togglePwd() {
    const inp = document.getElementById('password');
    const ic = document.getElementById('pwdIcon');
    if (inp.type === 'password') {
        inp.type = 'text';
        ic.classList.replace('ri-eye-off-line', 'ri-eye-line');
    } else {
        inp.type = 'password';
        ic.classList.replace('ri-eye-line', 'ri-eye-off-line');
    }
}
</script>
@endpush
