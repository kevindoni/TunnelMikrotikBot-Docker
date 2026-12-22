@php
    $navUser = auth()->user();
    $profileNumber = $navUser->id ?? 1;
    $profileImage = 'assets/img/illustrations/profiles/profile-' . (($profileNumber % 6) + 1) . '.png';
@endphp

<nav class="topnav navbar navbar-expand shadow justify-content-between justify-content-sm-start navbar-light bg-white"
    id="sidenavAccordion">
    <!-- Sidenav Toggle Button-->
    <button class="btn btn-icon btn-transparent-dark order-1 order-lg-0 me-2 ms-lg-2 me-lg-0" id="sidebarToggle"
        aria-label="Buka atau tutup sidebar"><i data-feather="menu"></i></button>
    <!-- Navbar Brand-->
    <a class="navbar-brand pe-3 ps-4 ps-lg-2" href="{{ route('dashboard') }}">
        <span class="app-brand-mark"><i data-feather="wifi"></i></span>
        <span class="d-none d-sm-inline">{{ config('app.name') }}</span>
    </a>
    <!-- Navbar Search Input-->
    <form action="{{ route('search') }}" method="GET" role="search" class="app-search-wrap form-inline me-auto d-none d-lg-block me-3"
        data-quick-search autocomplete="off">
        <div class="input-group input-group-joined input-group-solid">
            <input class="form-control pe-0" type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}"
                placeholder="Cari menu, tunnel, invoice, atau user..." aria-label="Pencarian cepat" />
            <span class="input-group-text bg-transparent border-0 pe-1">
                <span class="app-search-kbd" title="Tekan / untuk fokus">/</span>
            </span>
            <button class="input-group-text" type="submit" aria-label="Cari"><i data-feather="search"></i></button>
        </div>
        <div class="app-search-results" data-quick-search-results role="listbox" aria-label="Saran pencarian"></div>
    </form>
    <!-- Navbar Items-->
    <ul class="navbar-nav align-items-center ms-auto">
        <!-- Navbar Search Dropdown (mobile)-->
        <li class="nav-item dropdown no-caret me-2 d-lg-none">
            <a class="btn btn-icon btn-transparent-dark dropdown-toggle" id="searchDropdown" href="#"
                role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Cari"><i
                    data-feather="search"></i></a>
            <div class="dropdown-menu dropdown-menu-end p-3 shadow animated--fade-in-up"
                aria-labelledby="searchDropdown">
                <form action="{{ route('search') }}" method="GET" class="form-inline me-auto w-100" role="search">
                    <div class="input-group input-group-joined input-group-solid">
                        <input class="form-control pe-0" type="search" name="q" placeholder="Cari..." aria-label="Cari" />
                        <button class="input-group-text" type="submit" aria-label="Cari"><i data-feather="search"></i></button>
                    </div>
                </form>
            </div>
        </li>

        @auth
            <!-- Quick create -->
            <li class="nav-item dropdown no-caret d-none d-md-block me-2">
                <a class="btn btn-sm btn-primary d-inline-flex align-items-center" href="{{ route('tunnels.create') }}"
                    aria-label="Buat Tunnel Baru" title="Buat Tunnel Baru">
                    <i data-feather="plus" class="me-1"></i> <span class="d-none d-xl-inline">Buat Tunnel</span>
                </a>
            </li>

            <!-- Notifications -->
            <li class="nav-item dropdown no-caret d-none d-sm-block me-3 dropdown-notifications">
                <a class="btn btn-icon btn-transparent-dark dropdown-toggle position-relative" id="navbarDropdownAlerts"
                    href="javascript:void(0);" role="button" data-bs-toggle="dropdown" aria-haspopup="true"
                    aria-expanded="false" aria-label="Notifikasi ({{ $notificationCount ?? 0 }})">
                    <i data-feather="bell"></i>
                    @if (($notificationCount ?? 0) > 0)
                        <span class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle app-nav-badge">{{ $notificationCount }}</span>
                    @endif
                </a>
                <div class="dropdown-menu dropdown-menu-end border-0 shadow animated--fade-in-up"
                    aria-labelledby="navbarDropdownAlerts">
                    <h6 class="dropdown-header dropdown-notifications-header">
                        <i class="me-2" data-feather="bell"></i>
                        Pusat Notifikasi
                        @if (($notificationCount ?? 0) > 0)
                            <span class="badge rounded-pill bg-white-20 ms-auto">{{ $notificationCount }} baru</span>
                        @endif
                    </h6>

                    @if (($expiredCount ?? 0) > 0)
                        <a class="dropdown-item dropdown-notifications-item" href="{{ route('tunnels.monitoring') }}">
                            <div class="dropdown-notifications-item-icon bg-danger"><i data-feather="alert-triangle"></i></div>
                            <div class="dropdown-notifications-item-content">
                                <div class="dropdown-notifications-item-content-details">Perlu tindakan</div>
                                <div class="dropdown-notifications-item-content-text">
                                    {{ $expiredCount }} tunnel sudah melewati masa aktif.
                                </div>
                            </div>
                        </a>
                    @endif

                    @foreach (($expiringSoon ?? []) as $tunnel)
                        <a class="dropdown-item dropdown-notifications-item"
                            href="{{ route('tunnels.show', $tunnel->username) }}">
                            <div class="dropdown-notifications-item-icon bg-warning"><i data-feather="clock"></i></div>
                            <div class="dropdown-notifications-item-content">
                                <div class="dropdown-notifications-item-content-details">
                                    {{ $tunnel->expired->format('d M Y') }} &middot; {{ $tunnel->expiryLabel() }}
                                </div>
                                <div class="dropdown-notifications-item-content-text">
                                    Tunnel <strong>{{ $tunnel->username }}</strong> segera berakhir.
                                </div>
                            </div>
                        </a>
                    @endforeach

                    @if (($pendingInvoices ?? 0) > 0)
                        <a class="dropdown-item dropdown-notifications-item" href="{{ route('topup.history', ['status' => 'UNPAID']) }}">
                            <div class="dropdown-notifications-item-icon bg-info"><i data-feather="file-text"></i></div>
                            <div class="dropdown-notifications-item-content">
                                <div class="dropdown-notifications-item-content-details">Pembayaran</div>
                                <div class="dropdown-notifications-item-content-text">
                                    {{ $pendingInvoices }} invoice belum lunas.
                                </div>
                            </div>
                        </a>
                    @endif

                    @if (($notificationCount ?? 0) === 0)
                        <div class="dropdown-item-text text-center text-muted small py-4">
                            <i data-feather="check-circle" class="text-success d-block mx-auto mb-2"></i>
                            Tidak ada notifikasi baru.
                        </div>
                    @endif

                    <a class="dropdown-item dropdown-notifications-footer" href="{{ route('tunnels.monitoring') }}">Lihat Monitoring</a>
                </div>
            </li>
        @endauth

        <!-- User Dropdown-->
        <li class="nav-item dropdown no-caret dropdown-user me-2 me-lg-4">
            <a class="btn btn-icon btn-transparent-dark dropdown-toggle" id="navbarDropdownUserImage"
                href="javascript:void(0);" role="button" data-bs-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false" aria-label="Menu pengguna">
                <img class="img-fluid" src="{{ asset($profileImage) }}" alt="Avatar {{ $navUser->name ?? 'User' }}" />
            </a>
            <div class="dropdown-menu dropdown-menu-end border-0 shadow animated--fade-in-up"
                aria-labelledby="navbarDropdownUserImage">
                <h6 class="dropdown-header d-flex align-items-center">
                    <img class="dropdown-user-img" src="{{ asset($profileImage) }}" alt="Avatar" />
                    <div class="dropdown-user-details">
                        <div class="dropdown-user-details-name">{{ $navUser->name ?? 'User' }}</div>
                        <div class="dropdown-user-details-email">{{ $navUser->email ?? '' }}</div>
                    </div>
                </h6>
                <div class="dropdown-divider"></div>
                @auth
                    <a class="dropdown-item" href="{{ route('profile.edit', $navUser->phone) }}">
                        <div class="dropdown-item-icon"><i data-feather="user"></i></div>
                        Profile &amp; Password
                    </a>
                    <a class="dropdown-item" href="{{ route('topup.history') }}">
                        <div class="dropdown-item-icon"><i data-feather="file-text"></i></div>
                        Riwayat Transaksi
                    </a>
                    <a class="dropdown-item" href="{{ route('pages.guide') }}">
                        <div class="dropdown-item-icon"><i data-feather="book-open"></i></div>
                        Panduan Penggunaan
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#logoutModal" href="#!">
                        <div class="dropdown-item-icon text-danger"><i data-feather="log-out"></i></div>
                        Keluar (Logout)
                    </a>
                @endauth
            </div>
        </li>
    </ul>
</nav>
