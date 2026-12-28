<!DOCTYPE html>
<html lang="id" class="layout-menu-fixed layout-compact" data-assets-path="{{ asset('/assets') . '/' }}" dir="ltr" data-skin="default" data-base-url="{{ url('/') }}" data-framework="laravel" data-bs-theme="light" data-template="vertical-menu-template">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

    <title>@yield('title', 'Dashboard') | {{ config('variables.templateName') }} {{ config('variables.templateSuffix') }}</title>
    <meta name="description" content="{{ config('variables.templateDescription') }}" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo-pei.png') }}" />

    @include('layouts/sections/styles')
    @include('layouts/sections/scriptsIncludes')
</head>

<body>
    @yield('layoutContent')
    @include('layouts/sections/scripts')
    @stack('scripts')
</body>

</html>
