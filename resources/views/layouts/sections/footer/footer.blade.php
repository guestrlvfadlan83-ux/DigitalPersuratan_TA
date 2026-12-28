@php
    $containerFooter = !empty($containerNav) ? $containerNav : 'container-xxl';
@endphp

<footer class="content-footer footer bg-footer-theme">
    <div class="{{ $containerFooter }}">
        <div class="footer-container d-flex align-items-center justify-content-between py-4 flex-md-row flex-column">
            <div class="text-body">
                &copy; {{ date('Y') }} <strong>{{ config('variables.templateName') }} {{ config('variables.templateSuffix') }}</strong>
            </div>
            <div class="text-body-secondary small">
                Politeknik Enjinering Indorama
            </div>
        </div>
    </div>
</footer>
