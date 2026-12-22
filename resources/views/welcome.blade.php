<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="Panel manajemen layanan Tunnel VPN MikroTik: buat tunnel, atur port API/Winbox/Web, dan pantau masa aktif." />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'TunnelMikrotikBot') }} - Layanan Tunnel VPN MikroTik</title>
    <link href="{{ asset('css/styles.css') }}" rel="stylesheet" />
    <link href="{{ asset('css/app.css') }}" rel="stylesheet" />
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon.png') }}" />
    <script data-search-pseudo-elements defer
        src="{{ asset('assets/vendor/font-awesome/js/all.min.js') }}" crossorigin="anonymous"></script>
    <script src="{{ asset('assets/vendor/feather-icons/feather.min.js') }}" crossorigin="anonymous"></script>
</head>

<body class="bg-white">
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm app-public-nav sticky-top">
        <div class="container-xl px-4">
            <a class="navbar-brand app-public-brand" href="{{ url('/') }}">
                <span class="app-brand-mark me-2"><i data-feather="wifi"></i></span>
                {{ config('app.name') }}
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navPublic"
                aria-controls="navPublic" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navPublic">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <li class="nav-item"><a class="nav-link" href="#fitur">Fitur</a></li>
                    <li class="nav-item"><a class="nav-link" href="#cara-kerja">Cara Kerja</a></li>
                    <li class="nav-item"><a class="nav-link" href="#harga">Harga</a></li>
                    <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                        <a class="btn btn-sm btn-light text-primary" href="{{ route('login') }}">Login</a>
                    </li>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a class="btn btn-sm btn-primary" href="{{ route('register') }}">Daftar Gratis</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <header class="app-hero">
        <div class="container-xl px-4">
            <div class="row align-items-center">
                <div class="col-lg-7 mb-4 mb-lg-0">
                    <span class="app-hero-badge"><i data-feather="zap"></i> Remote management MikroTik</span>
                    <h1 class="display-5 fw-bold mb-3">Akses MikroTik Anda dari mana saja lewat satu tunnel.</h1>
                    <p class="lead text-white-75 mb-4">
                        {{ config('app.name') }} membuat tunnel VPN (L2TP, PPTP, SSTP, OpenVPN, WireGuard) + NAPT otomatis dan memberi Anda 3 port akses sekaligus:
                        API, Winbox, dan WebFig. Kelola, pantau masa aktif, dan salin script konfigurasi dari satu dashboard.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-light btn-lg text-primary" href="{{ route('register') }}">
                            <i data-feather="navigation" class="me-2"></i> Mulai Sekarang
                        </a>
                        <a class="btn btn-outline-light btn-lg" href="{{ route('login') }}">
                            <i data-feather="log-in" class="me-2"></i> Masuk ke Dashboard
                        </a>
                    </div>
                    <div class="app-hero-stats">
                        <div>
                            <div class="app-hero-stat-value">3</div>
                            <div class="app-hero-stat-label">Port akses per tunnel</div>
                        </div>
                        <div>
                            <div class="app-hero-stat-value">1 Bulan</div>
                            <div class="app-hero-stat-label">Masa aktif tunnel</div>
                        </div>
                        <div>
                            <div class="app-hero-stat-value">Rp. {{ formatRupiah(\App\Support\TunnelPackages::minPrice()) }}</div>
                            <div class="app-hero-stat-label">Mulai per tunnel / bulan</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5 text-center">
                    <div class="app-hero-illustration">
                        <img src="{{ asset('assets/img/illustrations/data-report.svg') }}"
                            alt="Ilustrasi layanan tunnel" />
                    </div>
                </div>
            </div>
        </div>
    </header>

    <section id="fitur" class="py-5">
        <div class="container-xl px-4">
            <div class="text-center mb-5">
                <span class="app-section-label">Fitur Utama</span>
                <h2 class="mb-2">Semua yang Anda butuhkan untuk remote MikroTik</h2>
                <p class="text-muted mb-0">Dibangun di atas MikroTik RouterOS dan dibungkus dashboard yang sederhana.</p>
            </div>
            <div class="row">
                <div class="col-md-6 col-xl-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm app-feature-card">
                        <div class="card-body">
                            <div class="icon-stack icon-stack-xl bg-primary-soft text-primary mb-3"><i data-feather="repeat"></i></div>
                            <h5>3 Port dalam 1 Tunnel</h5>
                            <p class="text-muted mb-0 small">Setiap tunnel langsung meneruskan akses ke port API (8728),
                                Winbox (8291), dan Web (80) tanpa perlu membuat beberapa tunnel.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm app-feature-card">
                        <div class="card-body">
                            <div class="icon-stack icon-stack-xl bg-success-soft text-success mb-3"><i data-feather="copy"></i></div>
                            <h5>Script Siap Tempel</h5>
                            <p class="text-muted mb-0 small">Salin script konfigurasi VPN (L2TP/PPTP/SSTP/OpenVPN/WireGuard) dan Netwatch sekali klik, lalu tempel
                                di terminal MikroTik Anda.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm app-feature-card">
                        <div class="card-body">
                            <div class="icon-stack icon-stack-xl bg-warning-soft text-warning mb-3"><i data-feather="activity"></i></div>
                            <h5>Monitoring Masa Aktif</h5>
                            <p class="text-muted mb-0 small">Dashboard menampilkan sisa masa aktif setiap tunnel dan memberi
                                notifikasi sebelum tunnel berakhir. Perpanjang manual atau aktifkan perpanjang otomatis.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm app-feature-card">
                        <div class="card-body">
                            <div class="icon-stack icon-stack-xl bg-info-soft text-info mb-3"><i data-feather="edit-3"></i></div>
                            <h5>Ubah Port &amp; Password</h5>
                            <p class="text-muted mb-0 small">Ganti port akses atau password tunnel kapan pun langsung dari
                                halaman detail tunnel.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm app-feature-card">
                        <div class="card-body">
                            <div class="icon-stack icon-stack-xl bg-danger-soft text-danger mb-3"><i data-feather="credit-card"></i></div>
                            <h5>Topup Saldo Online</h5>
                            <p class="text-muted mb-0 small">Isi saldo melalui berbagai kanal pembayaran Tripay, lalu gunakan
                                untuk membuat tunnel baru atau memperpanjang tunnel.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm app-feature-card">
                        <div class="card-body">
                            <div class="icon-stack icon-stack-xl bg-purple-soft text-purple mb-3"><i data-feather="shield"></i></div>
                            <h5>Keamanan Akun</h5>
                            <p class="text-muted mb-0 small">Password akun di-hash, akses tunnel dibatasi per pemilik, dan role
                                admin hanya untuk pengguna terpilih.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="cara-kerja" class="py-5 bg-light">
        <div class="container-xl px-4">
            <div class="text-center mb-5">
                <span class="app-section-label">Cara Kerja</span>
                <h2 class="mb-2">Tiga langkah dari daftar sampai remote MikroTik</h2>
                <p class="text-muted mb-0">Tanpa instalasi aplikasi tambahan di perangkat Anda.</p>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card app-step-card shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="app-step-number">1</div>
                            <h5>Daftar &amp; Topup</h5>
                            <p class="text-muted small mb-0">Buat akun, lalu isi saldo minimal Rp. 10.000 melalui kanal
                                pembayaran yang tersedia.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card app-step-card shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="app-step-number">2</div>
                            <h5>Buat Tunnel</h5>
                            <p class="text-muted small mb-0">Pilih protokol, server, dan paket, tentukan username dan password. Sistem membuat akun
                                VPN dengan profil PPP paket tersebut beserta 3 aturan NAT (atau peer WireGuard + queue).</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card app-step-card shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="app-step-number">3</div>
                            <h5>Konfigurasi &amp; Remote</h5>
                            <p class="text-muted small mb-0">Copy script VPN ke terminal MikroTik, lalu akses API, Winbox,
                                atau Web melalui alamat dan port tunnel Anda.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="harga" class="py-5">
        <div class="container-xl px-4">
            <div class="row justify-content-center">
                <div class="col-lg-6 text-center mb-4">
                    <span class="app-section-label">Harga</span>
                    <h2 class="mb-2">Pilih Paket Sesuai Kebutuhan</h2>
                    <p class="text-muted mb-0">Tanpa biaya tersembunyi.</p>
                </div>
            </div>
            <div class="row justify-content-center">
                @foreach ($packages as $package)
                    <div class="col-md-6 col-xl-4 mb-4">
                        <div class="card h-100 app-price-card border-0 shadow text-center">
                            <div class="card-body py-4 d-flex flex-column">
                                <div class="text-uppercase small fw-bold text-primary letter-spacing mb-2">{{ $package['label'] }}</div>
                                <div class="display-6 fw-bold mb-1">Rp. {{ formatRupiah($package['resolved_price']) }}</div>
                                <div class="text-muted mb-3">per tunnel / bulan</div>
                                @if ($package['description'] !== '' || $package['rate_limit'] !== '')
                                    <div class="mb-3">
                                        @if ($package['description'] !== '')
                                            <span class="badge bg-light text-gray-700 me-1">{{ $package['description'] }}</span>
                                        @endif
                                        @if ($package['rate_limit'] !== '')
                                            <span class="badge bg-light text-gray-700">{{ $package['rate_limit'] }}</span>
                                        @endif
                                    </div>
                                @endif
                                <ul class="app-check-list d-inline-block text-start mb-4">
                                    <li><i data-feather="check-circle"></i> 1 akun VPN (L2TP/PPTP/SSTP/OpenVPN/WireGuard) + 3 port akses</li>
                                    <li><i data-feather="check-circle"></i> API, Winbox, dan WebFig</li>
                                    <li><i data-feather="check-circle"></i> Script konfigurasi otomatis</li>
                                    <li><i data-feather="check-circle"></i> Monitoring masa aktif &amp; perpanjang otomatis</li>
                                </ul>
                                <div class="mt-auto">
                                    <a class="btn btn-primary btn-lg" href="{{ route('register') }}">
                                        <i data-feather="user-plus" class="me-2"></i> Daftar Sekarang
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="pb-5">
        <div class="container-xl px-4">
            <div class="app-public-cta text-center">
                <h2 class="mb-2">Siap mengelola MikroTik dari mana saja?</h2>
                <p class="text-white-75 mb-4">Daftar gratis, topup saldo, dan buat tunnel pertama Anda dalam hitungan menit.</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a class="btn btn-light btn-lg text-primary" href="{{ route('register') }}">Daftar Gratis</a>
                    <a class="btn btn-outline-light btn-lg" href="{{ route('login') }}">Masuk</a>
                </div>
            </div>
        </div>
    </section>

    <footer class="app-public-footer footer-admin mt-auto footer-light">
        <div class="container-xl px-4">
            <div class="row align-items-center">
                <div class="col-md-6 small">
                    Copyright &copy; {{ config('app.name') }} {{ date('Y') }}
                </div>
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
