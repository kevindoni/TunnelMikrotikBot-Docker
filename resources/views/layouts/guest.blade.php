<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="Panel manajemen layanan Tunnel VPN MikroTik." />
    <meta name="author" content="{{ config('app.name') }}" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Akun' }} - {{ config('app.name') }}</title>
    <link href="{{ asset('css/styles.css') }}" rel="stylesheet" />
    <link href="{{ asset('css/app.css') }}" rel="stylesheet" />
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon.png') }}" />
    <script data-search-pseudo-elements defer
        src="{{ asset('assets/vendor/font-awesome/js/all.min.js') }}" crossorigin="anonymous"></script>
    <script src="{{ asset('assets/vendor/feather-icons/feather.min.js') }}" crossorigin="anonymous"></script>
    @stack('styles')
</head>

<body class="app-auth-body">
    <div id="layoutAuthentication">
        <div id="layoutAuthentication_content">
            <main>
                <div class="container-xl px-4">
                    <div class="app-auth-brand">
                        <span class="app-brand-mark"><i data-feather="wifi"></i></span>
                        <span class="app-auth-brand-name">{{ config('app.name') }}</span>
                        <span class="app-auth-brand-tagline">Panel Tunnel VPN MikroTik</span>
                    </div>
                    <div class="row justify-content-center">
                        {{ $slot }}
                    </div>
                </div>
            </main>
        </div>
        <div id="layoutAuthentication_footer">
            <x-footer :dark="true" :modal="false" />
        </div>
    </div>
    <div class="toast-container position-fixed top-0 end-0 p-3 app-toast-container" id="appToastContainer" aria-live="polite" aria-atomic="true"></div>
    <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/scripts.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('script')
</body>

</html>
