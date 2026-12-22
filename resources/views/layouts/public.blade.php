<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="Dokumen layanan {{ config('app.name') }}." />
    <meta name="author" content="{{ config('app.name') }}" />
    <title>{{ $title ?? config('app.name') }} - {{ config('app.name') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="{{ asset('css/styles.css') }}" rel="stylesheet" />
    <link href="{{ asset('css/app.css') }}" rel="stylesheet" />
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon.png') }}" />
    <script data-search-pseudo-elements defer
        src="{{ asset('assets/vendor/font-awesome/js/all.min.js') }}" crossorigin="anonymous"></script>
    <script src="{{ asset('assets/vendor/feather-icons/feather.min.js') }}" crossorigin="anonymous"></script>
</head>

<body class="bg-white">
    <nav class="navbar navbar-expand navbar-light bg-white shadow-sm app-public-nav">
        <div class="container-xl px-4">
            <a class="navbar-brand app-public-brand" href="{{ url('/') }}">
                <span class="app-brand-mark me-2"><i data-feather="wifi"></i></span>
                {{ config('app.name') }}
            </a>
            <div class="ms-auto d-flex gap-2">
                <a class="btn btn-sm btn-light text-primary" href="{{ route('login') }}">Login</a>
                <a class="btn btn-sm btn-primary" href="{{ route('register') }}">Daftar</a>
            </div>
        </div>
    </nav>
    <main class="container-xl px-4 py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-9">
                <div class="mb-4">
                    <span class="app-section-label">Informasi Layanan</span>
                    <h1 class="mb-0">{{ $title ?? '' }}</h1>
                </div>
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <div class="app-legal">
                            @include($contentView)
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <footer class="app-public-footer footer-admin mt-auto footer-light">
        <div class="container-xl px-4">
            <div class="row">
                <div class="col-md-6 small">Copyright &copy; {{ config('app.name') }} {{ date('Y') }}</div>
                <div class="col-md-6 text-md-end small mt-2 mt-md-0">
                    <a href="{{ route('pages.privacy') }}">Kebijakan Privasi</a>
                    &middot;
                    <a href="{{ route('pages.terms') }}">Syarat &amp; Ketentuan</a>
                </div>
            </div>
        </div>
    </footer>
    <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}" crossorigin="anonymous"></script>
    <script src="{{ asset('js/scripts.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
</body>

</html>
