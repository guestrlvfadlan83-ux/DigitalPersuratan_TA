@extends(auth()->check() ? 'layouts/contentNavbarLayout' : 'layouts/blankLayout')

@section('title', 'Tracking Surat')

@section('content')
@if(!auth()->check())
<nav class="navbar navbar-expand-lg bg-navbar-theme shadow-xs px-6 py-3 mb-6">
    <div class="container-xxl d-flex align-items-center justify-content-between">
        <a href="{{ url('/') }}" class="app-brand-link gap-2">
            <span class="app-brand-logo demo">@include('_partials.macros')</span>
            <span class="app-brand-text demo fw-semibold text-heading">{{ config('variables.templateName') }}</span>
        </a>
        <a href="{{ route('login') }}" class="btn btn-sm btn-primary">Masuk</a>
    </div>
</nav>
<div class="container-xxl py-4" style="max-width: 960px;">
@endif

<div class="card mb-6">
    <div class="card-header">
        <h5 class="card-title m-0">Pelacakan Status Surat</h5>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('tracking.index') }}" class="row g-3">
            <div class="col-md-9">
                <div class="form-floating form-floating-outline">
                    <input type="text" id="trackCode" name="code" class="form-control" value="{{ $code }}" placeholder="Contoh: HMM-2026-0001 / HMTRPL-2026-0001" required>
                    <label for="trackCode">Kode Tracking / Nomor Surat</label>
                </div>
            </div>
            <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-primary">
                    <i class="ri ri-search-line me-1"></i>Lacak
                </button>
            </div>
        </form>
    </div>
</div>

@if($notFound)
    <div class="alert alert-danger">
        <i class="ri ri-error-warning-line me-2"></i>Surat dengan kode <strong>{{ $code }}</strong> tidak ditemukan.
    </div>
@endif

@if(!empty($accessDenied))
    <div class="alert alert-warning">
        <i class="ri ri-lock-2-line me-2"></i>Anda tidak memiliki akses untuk melacak surat dengan kode <strong>{{ $code }}</strong> karena surat tersebut bukan milik organisasi/unit Anda.
    </div>
@endif

@if($letter)
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-label-secondary">{{ $letter->kodeTracking }}</span>
                <span class="badge {{ $letter->statusBadgeClass() }}">{{ $letter->statusLabel() }}</span>
            </div>
            <h5 class="mb-0">{{ $letter->judul }}</h5>
            <small class="text-body-secondary">{{ $letter->category->nama }} · {{ $letter->organization->kode }}</small>
        </div>
        @if(auth()->check())
            <a href="{{ route('letters.show', $letter) }}" class="btn btn-sm btn-primary">Buka Detail</a>
        @endif
    </div>
    <div class="card-body">
        <!-- Steps -->
        <div class="mb-6 pb-4 border-bottom">
            @include('_partials.approval-stepper', ['letter' => $letter])
        </div>

        <!-- Log Timeline -->
        <h6 class="mb-4">Riwayat Disposisi</h6>
        <ul class="list-group list-group-flush">
            @foreach($letter->logs as $log)
                <li class="list-group-item px-0">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-medium">{{ $log->aksi }}</div>
                            <small class="text-body-secondary">{{ $log->keterangan }}</small>
                        </div>
                        <small class="text-body-secondary text-nowrap ms-3">{{ $log->dibuatPada->format('d M Y, H:i') }}</small>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</div>
@endif

@if(!auth()->check())
</div>
@endif
@endsection
