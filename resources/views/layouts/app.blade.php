<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} - {{ config('app.name', 'TunnelMikrotikBot') }}</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="description" content="Panel manajemen layanan Tunnel VPN MikroTik." />
    <meta name="author" content="{{ config('app.name') }}" />
    <link href="{{ asset('css/styles.css') }}" rel="stylesheet" />
    <link href="{{ asset('css/app.css') }}" rel="stylesheet" />
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon.png') }}" />
    <script data-search-pseudo-elements defer
        src="{{ asset('assets/vendor/font-awesome/js/all.min.js') }}" crossorigin="anonymous"></script>
    <script src="{{ asset('assets/vendor/feather-icons/feather.min.js') }}" crossorigin="anonymous"></script>
    @stack('styles')
    @stack('style')
</head>

<body class="nav-fixed">
    <x-navbar />
    <div id="layoutSidenav">
        <x-sidebar />
        <div id="layoutSidenav_content">
            <main>
                @if (isset($header) && trim((string) $header) !== '')
                    {{ $header }}
                @elseif (auth()->check())
                    <x-page-header :title="$title" :icon="$icon ?? 'layout'" :subtitle="$subtitle ?? null" :breadcrumbs="$breadcrumbs ?? []" />
                @endif
                <div class="container-xl px-4 {{ isset($header) || auth()->check() ? 'mt-n10 app-page' : 'my-4' }}">
                    @if ($errors->any())
                        <div class="alert alert-danger alert-icon alert-dismissible mb-4 shadow-sm" role="alert">
                            <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Tutup"></button>
                            <div class="alert-icon-aside"><i data-feather="alert-circle"></i></div>
                            <div class="alert-icon-content">
                                <h6 class="alert-heading">Periksa kembali data Anda.</h6>
                                <ul class="mb-0 ps-3 small">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    @if (session('status-error'))
                        <div class="alert alert-danger alert-icon alert-dismissible mb-4 shadow-sm" role="alert">
                            <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Tutup"></button>
                            <div class="alert-icon-aside"><i data-feather="alert-triangle"></i></div>
                            <div class="alert-icon-content">
                                <h6 class="alert-heading">Terjadi kendala</h6>
                                {{ session('status-error') }}
                            </div>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>
            <x-footer />
        </div>
    </div>
    <div class="toast-container position-fixed top-0 end-0 p-3 app-toast-container" id="appToastContainer" aria-live="polite" aria-atomic="true">
        @if (session('status'))
            <div class="toast" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="6000">
                <div class="toast-header">
                    <i class="me-2 text-success" data-feather="check-circle"></i>
                    <strong class="me-auto">Berhasil</strong>
                    <small class="text-gray-500">Baru saja</small>
                    <button class="btn-close" type="button" data-bs-dismiss="toast" aria-label="Tutup"></button>
                </div>
                <div class="toast-body">{{ session('status') }}</div>
            </div>
        @endif
    </div>
    <script>
        window.APP_QUICK_LINKS = @json($quickLinks ?? []);
    </script>
    <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/scripts.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('script')
</body>

</html>
