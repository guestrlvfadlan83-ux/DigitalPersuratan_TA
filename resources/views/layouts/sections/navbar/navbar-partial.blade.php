@php
    $authUser = auth()->user();
    $unreadNotif = $authUser ? $authUser->unreadNotificationsCount() : 0;
@endphp

@if(!isset($navbarHideToggle))
<div class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0 d-xl-none">
    <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
        <i class="icon-base ri ri-menu-line icon-md"></i>
    </a>
</div>
@endif

<div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
    <!-- Quick Tracking Search -->
    <form action="{{ route('tracking.index') }}" method="GET" class="navbar-nav align-items-center flex-grow-1">
        <div class="nav-item d-flex align-items-center w-100" style="max-width: 340px;">
            <i class="icon-base ri ri-search-line icon-lg lh-0 text-body-secondary"></i>
            @php
                $navTrackPlaceholder = 'Lacak kode tracking surat...';
                if ($authUser?->organization) {
                    $navOrgCode = preg_replace('/[^A-Z0-9]/', '', preg_replace('/\s+PEI$/i', '', strtoupper($authUser->organization->kode)));
                    if ($navOrgCode) {
                        $navTrackPlaceholder = 'Lacak kode ' . $navOrgCode . '-' . now()->format('Y') . '-...';
                    }
                }
            @endphp
            <input type="text" name="code" class="form-control border-0 shadow-none bg-transparent" placeholder="{{ $navTrackPlaceholder }}" value="{{ request('code') }}" aria-label="Lacak surat">
        </div>
    </form>

    <ul class="navbar-nav flex-row align-items-center ms-auto">
        <!-- Notifications -->
        <li class="nav-item me-3">
            <a class="nav-link position-relative" href="{{ route('notifications.index') }}" title="Notifikasi">
                <i class="icon-base ri ri-notification-3-line icon-md"></i>
                @if($unreadNotif > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                        {{ $unreadNotif }}
                    </span>
                @endif
            </a>
        </li>

        <!-- User Dropdown -->
        <li class="nav-item navbar-dropdown dropdown-user dropdown">
            <a class="nav-link dropdown-toggle hide-arrow p-0" href="javascript:void(0);" data-bs-toggle="dropdown">
                <div class="avatar avatar-online">
                    <span class="avatar-initial rounded-circle bg-label-primary fw-semibold">
                        {{ strtoupper(substr($authUser->nama, 0, 2)) }}
                    </span>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="{{ route('profile') }}">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-3">
                                <div class="avatar avatar-online">
                                    <span class="avatar-initial rounded-circle bg-label-primary fw-semibold">
                                        {{ strtoupper(substr($authUser->nama, 0, 2)) }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-0">{{ $authUser->nama }}</h6>
                                <small class="text-body-secondary">{{ $authUser->organization?->kode ?? $authUser->roleLabel() }}</small>
                            </div>
                        </div>
                    </a>
                </li>
                <li><div class="dropdown-divider my-1"></div></li>
                <li>
                    <a class="dropdown-item" href="{{ route('profile') }}">
                        <i class="icon-base ri ri-user-3-line icon-md me-3"></i>
                        <span>Profil Saya</span>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{{ route('notifications.index') }}">
                        <span class="d-flex align-items-center align-middle">
                            <i class="flex-shrink-0 icon-base ri ri-notification-3-line icon-md me-3"></i>
                            <span class="flex-grow-1 align-middle">Notifikasi</span>
                            @if($unreadNotif > 0)
                                <span class="flex-shrink-0 badge rounded-pill bg-danger">{{ $unreadNotif }}</span>
                            @endif
                        </span>
                    </a>
                </li>
                <li><div class="dropdown-divider my-1"></div></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}" class="d-grid px-4 pt-2 pb-1">
                        @csrf
                        <button type="submit" class="btn btn-danger btn-sm d-flex align-items-center justify-content-center">
                            <small class="align-middle">Keluar</small>
                            <i class="ri ri-logout-box-r-line ms-2 icon-xs"></i>
                        </button>
                    </form>
                </li>
            </ul>
        </li>
    </ul>
</div>
