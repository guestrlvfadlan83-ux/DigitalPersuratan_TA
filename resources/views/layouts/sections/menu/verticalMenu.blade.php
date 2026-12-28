@php
    $authUser = auth()->user();
    $unreadNotif = $authUser ? $authUser->unreadNotificationsCount() : 0;
@endphp

<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="{{ route('dashboard') }}" class="app-brand-link gap-2">
            <span class="app-brand-logo demo">@include('_partials.macros', ['height' => 32])</span>
            <span class="app-brand-text demo menu-text fw-semibold fs-6 text-truncate">{{ config('variables.templateName') }}</span>
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="menu-toggle-icon d-xl-inline-block align-middle"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        <li class="menu-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <a href="{{ route('dashboard') }}" class="menu-link">
                <i class="menu-icon icon-base ri ri-home-smile-line"></i>
                <div>Dashboard</div>
            </a>
        </li>

        <li class="menu-header mt-5">
            <span class="menu-header-text">Persuratan</span>
        </li>

        @if(in_array($authUser->peran, ['ormawa', 'admin']))
            <li class="menu-item {{ request()->routeIs('letters.create') ? 'active' : '' }}">
                <a href="{{ route('letters.create') }}" class="menu-link">
                    <i class="menu-icon icon-base ri ri-mail-add-line"></i>
                    <div>Ajukan Surat</div>
                </a>
            </li>
        @endif

        <li class="menu-item {{ request()->routeIs('letters.index', 'letters.show', 'letters.edit') && !request()->boolean('need_action') ? 'active' : '' }}">
            <a href="{{ route('letters.index') }}" class="menu-link">
                <i class="menu-icon icon-base ri ri-file-list-3-line"></i>
                <div>{{ $authUser->peran === 'ormawa' ? 'Surat & Undangan' : 'Daftar Surat' }}</div>
            </a>
        </li>

        @if($authUser->isApprover())
            <li class="menu-item {{ request()->boolean('need_action') ? 'active' : '' }}">
                <a href="{{ route('letters.index', ['need_action' => 1]) }}" class="menu-link">
                    <i class="menu-icon icon-base ri ri-checkbox-circle-line"></i>
                    <div>Perlu Tindakan</div>
                </a>
            </li>
        @endif

        <li class="menu-item {{ request()->routeIs('tracking.*') ? 'active' : '' }}">
            <a href="{{ route('tracking.index') }}" class="menu-link">
                <i class="menu-icon icon-base ri ri-route-line"></i>
                <div>Tracking Surat</div>
            </a>
        </li>

        <li class="menu-header mt-5">
            <span class="menu-header-text">Sarpras &amp; Arsip</span>
        </li>

        <li class="menu-item {{ request()->routeIs('facilities.*') ? 'active' : '' }}">
            <a href="{{ route('facilities.index') }}" class="menu-link">
                <i class="menu-icon icon-base ri ri-building-2-line"></i>
                <div>Ruangan &amp; Fasilitas</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('archives.*') ? 'active' : '' }}">
            <a href="{{ route('archives.index') }}" class="menu-link">
                <i class="menu-icon icon-base ri ri-archive-line"></i>
                <div>Arsip Digital</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
            <a href="{{ route('notifications.index') }}" class="menu-link">
                <i class="menu-icon icon-base ri ri-notification-3-line"></i>
                <div>Notifikasi</div>
                @if($unreadNotif > 0)
                    <div class="badge rounded-pill bg-danger ms-auto">{{ $unreadNotif }}</div>
                @endif
            </a>
        </li>

        @if($authUser->isApprover())
            <li class="menu-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <a href="{{ route('reports.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ri ri-bar-chart-box-line"></i>
                    <div>Laporan</div>
                </a>
            </li>
        @endif

        @if($authUser->peran === 'admin')
            <li class="menu-header mt-5">
                <span class="menu-header-text">Administrasi</span>
            </li>

            <li class="menu-item {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                <a href="{{ route('admin.categories.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ri ri-price-tag-3-line"></i>
                    <div>Kategori &amp; Alur</div>
                </a>
            </li>

            <li class="menu-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <a href="{{ route('admin.users.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ri ri-group-line"></i>
                    <div>Pengguna &amp; ORMAWA</div>
                </a>
            </li>
        @endif
    </ul>
</aside>
