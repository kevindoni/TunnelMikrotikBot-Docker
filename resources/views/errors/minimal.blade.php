<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="Halaman kesalahan {{ config('app.name') }}." />
    <meta name="author" content="{{ config('app.name') }}" />
    <meta name="robots" content="noindex" />
    <title>
        @hasSection('title')
            @yield('title')
        @else
            {{ $title ?? 'Error' }}
        @endif
        - {{ config('app.name') }}
    </title>
    <link href="{{ asset('css/styles.css') }}" rel="stylesheet" />
    <link href="{{ asset('css/app.css') }}" rel="stylesheet" />
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon.png') }}" />
    <script data-search-pseudo-elements defer
        src="{{ asset('assets/vendor/font-awesome/js/all.min.js') }}" crossorigin="anonymous"></script>
    <script src="{{ asset('assets/vendor/feather-icons/feather.min.js') }}" crossorigin="anonymous"></script>
</head>

<body class="bg-white">
    <div id="layoutError" class="d-flex flex-column min-vh-100">
        <div id="layoutError_content" class="flex-grow-1">
            <main>
                <div class="container-xl px-4">
                    <div class="row justify-content-center">
                        <div class="col-lg-10 col-xl-9">
                            <div class="text-center app-error-page">
                                <a class="app-error-brand" href="{{ url('/') }}">
                                    <span class="app-brand-mark"><i data-feather="wifi"></i></span>
                                    {{ config('app.name') }}
                                </a>

                                @if (trim($__env->yieldContent('code')) !== '')
                                    <span class="app-error-code">Error {{ $__env->yieldContent('code') }}</span>
                                    <h1 class="mb-2">{{ $__env->yieldContent('title') }}</h1>
                                    <p class="lead text-muted mb-0">{{ $__env->yieldContent('message') }}</p>
                                    <div class="app-error-actions">
                                        <a class="btn btn-primary" href="{{ url('/') }}">
                                            <i data-feather="home" class="me-1"></i> Kembali ke Beranda
                                        </a>
                                    </div>
                                @else
                                    {{ $slot ?? '' }}
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
        <div id="layoutError_footer">
            <footer class="app-public-footer footer-admin mt-auto footer-light">
                <div class="container-xl px-4">
                    <div class="row">
                        <div class="col-md-6 small">
                            Copyright &copy; {{ config('app.name') }} {{ date('Y') }}
                        </div>
                        <div class="col-md-6 text-md-end small mt-2 mt-md-0">
                            <a href="{{ url('/kebijakan-privasi') }}">Kebijakan Privasi</a>
                            &middot;
                            <a href="{{ url('/syarat-ketentuan') }}">Syarat &amp; Ketentuan</a>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>
    <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}" crossorigin="anonymous"></script>
    <script src="{{ asset('js/scripts.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
</body>

</html>
