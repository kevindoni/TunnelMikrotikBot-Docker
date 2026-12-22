@php
    $user = auth()->user();
    $isAdmin = $user && $user->isAdmin();
    $expiringPush = $tunnelsExpiringCount ?? 0;
    $pendingPush = $pendingInvoices ?? 0;
    $expiredPush = $expiredCount ?? 0;
    $isProfileActive = Request::is('profile*');
    $isTopupActive = Request::is('topup/transaksi') || Request::is('topup/riwayat') || Request::is('topup/*/detail');
@endphp

<div id="layoutSidenav_nav">
    <nav class="sidenav shadow-right sidenav-light" aria-label="Navigasi utama">
        <div class="sidenav-menu">
            <div class="nav accordion" id="accordionSidenav">
                @if ($isAdmin)
                    <div class="sidenav-menu-heading">Administrasi</div>
                    <a class="nav-link {{ Request::is('admin*') || Request::is('users*') ? '' : 'collapsed' }}"
                        href="javascript:void(0);" data-bs-toggle="collapse" data-bs-target="#collapAdmin"
                        aria-expanded="{{ Request::is('admin*') || Request::is('users*') ? 'true' : 'false' }}"
                        aria-controls="collapAdmin">
                        <div class="nav-link-icon"><i data-feather="shield"></i></div>
                        Administrasi
                        <span class="badge bg-primary-soft text-primary ms-auto me-2">Admin</span>
                        <div class="sidenav-collapse-arrow"><i data-feather="chevron-down"></i></div>
                    </a>
                    <div class="collapse {{ Request::is('admin*') || Request::is('users*') ? 'show' : '' }}"
                        id="collapAdmin" data-bs-parent="#accordionSidenav">
                        <nav class="sidenav-menu-nested nav">
                            <a class="nav-link {{ Request::is('admin/dashboard') ? 'active' : '' }}"
                                @if (Request::is('admin/dashboard')) aria-current="page" @endif
                                href="{{ route('admin.dashboard') }}">
                                <div class="nav-link-icon"><i data-feather="pie-chart"></i></div>
                                Dashboard Admin
                            </a>
                            <a class="nav-link {{ Request::is('admin/tunnels*') ? 'active' : '' }}"
                                @if (Request::is('admin/tunnels*')) aria-current="page" @endif
                                href="{{ route('admin.tunnels') }}">
                                <div class="nav-link-icon"><i data-feather="layers"></i></div>
                                Semua Tunnel
                                <span class="badge bg-light text-gray-700 ms-auto">{{ $sidebarAdminStats['tunnels'] ?? 0 }}</span>
                            </a>
                            <a class="nav-link {{ Request::is('admin/transaksi*') ? 'active' : '' }}"
                                @if (Request::is('admin/transaksi*')) aria-current="page" @endif
                                href="{{ route('admin.transactions') }}">
                                <div class="nav-link-icon"><i data-feather="file-text"></i></div>
                                Semua Transaksi
                                <span class="badge bg-light text-gray-700 ms-auto">{{ $sidebarAdminStats['transactions'] ?? 0 }}</span>
                            </a>
                            <a class="nav-link {{ Request::is('users*') ? 'active' : '' }}"
                                @if (Request::is('users*')) aria-current="page" @endif
                                href="{{ route('users.index') }}">
                                <div class="nav-link-icon"><i data-feather="users"></i></div>
                                Manajemen User
                                <span class="badge bg-light text-gray-700 ms-auto">{{ $sidebarAdminStats['users'] ?? 0 }}</span>
                            </a>
                            <a class="nav-link {{ Request::is('admin/log-aktivitas*') ? 'active' : '' }}"
                                @if (Request::is('admin/log-aktivitas*')) aria-current="page" @endif
                                href="{{ route('admin.activity') }}">
                                <div class="nav-link-icon"><i data-feather="clipboard"></i></div>
                                Log Aktivitas
                                <span class="badge bg-light text-gray-700 ms-auto">{{ $sidebarAdminStats['activity'] ?? 0 }}</span>
                            </a>
                            <a class="nav-link {{ Request::is('admin/routeros*') ? 'active' : '' }}"
                                @if (Request::is('admin/routeros*')) aria-current="page" @endif
                                href="{{ route('admin.routeros') }}">
                                <div class="nav-link-icon"><i data-feather="cpu"></i></div>
                                Status RouterOS
                            </a>
                            <a class="nav-link {{ Request::is('admin/pengaturan*') ? 'active' : '' }}"
                                @if (Request::is('admin/pengaturan*')) aria-current="page" @endif
                                href="{{ route('admin.settings') }}">
                                <div class="nav-link-icon"><i data-feather="settings"></i></div>
                                Pengaturan Harga
                            </a>
                        </nav>
                    </div>
                @endif

                <div class="sidenav-menu-heading">Utama</div>
                <a class="nav-link {{ Request::is('dashboard*') ? 'active' : '' }}"
                    @if (Request::is('dashboard*')) aria-current="page" @endif
                    href="{{ route('dashboard') }}">
                    <div class="nav-link-icon"><i data-feather="activity"></i></div>
                    Dashboard
                </a>

                <div class="sidenav-menu-heading">Layanan Tunnel VPN</div>
                <a class="nav-link {{ Request::is('tunnels*') ? '' : 'collapsed' }}" href="javascript:void(0);"
                    data-bs-toggle="collapse" data-bs-target="#collapTunnel"
                    aria-expanded="{{ Request::is('tunnels*') ? 'true' : 'false' }}" aria-controls="collapTunnel">
                    <div class="nav-link-icon"><i data-feather="server"></i></div>
                    Layanan Tunnel
                    @if ($expiringPush + $expiredPush > 0)
                        <span class="badge bg-warning-soft text-warning ms-auto me-2">{{ $expiringPush + $expiredPush }}</span>
                    @endif
                    <div class="sidenav-collapse-arrow"><i data-feather="chevron-down"></i></div>
                </a>
                <div class="collapse {{ Request::is('tunnels*') ? 'show' : '' }}" id="collapTunnel"
                    data-bs-parent="#accordionSidenav">
                    <nav class="sidenav-menu-nested nav">
                        <a class="nav-link {{ Request::is('tunnels/create') ? 'active' : '' }}"
                            @if (Request::is('tunnels/create')) aria-current="page" @endif
                            href="{{ route('tunnels.create') }}">
                            <div class="nav-link-icon"><i data-feather="plus-circle"></i></div>
                            Buat Tunnel
                        </a>
                        <a class="nav-link {{ Request::is('tunnels') ? 'active' : '' }}"
                            @if (Request::is('tunnels')) aria-current="page" @endif
                            href="{{ route('tunnels.index') }}">
                            <div class="nav-link-icon"><i data-feather="list"></i></div>
                            Daftar Tunnel
                            <span class="badge bg-light text-gray-700 ms-auto">{{ $tunnelsCount ?? 0 }}</span>
                        </a>
                        <a class="nav-link {{ Request::is('tunnels/monitoring') ? 'active' : '' }}"
                            @if (Request::is('tunnels/monitoring')) aria-current="page" @endif
                            href="{{ route('tunnels.monitoring') }}">
                            <div class="nav-link-icon"><i data-feather="clock"></i></div>
                            Monitoring &amp; Expiry
                            @if ($expiringPush > 0)
                                <span class="badge bg-warning-soft text-warning ms-auto">{{ $expiringPush }}</span>
                            @elseif ($expiredPush > 0)
                                <span class="badge bg-danger-soft text-danger ms-auto">{{ $expiredPush }}</span>
                            @endif
                        </a>
                    </nav>
                </div>

                <div class="sidenav-menu-heading">Keuangan</div>
                <a class="nav-link {{ Request::is('topup/transaksi') ? 'active' : '' }}"
                    @if (Request::is('topup/transaksi')) aria-current="page" @endif
                    href="{{ route('topup.create') }}">
                    <div class="nav-link-icon"><i data-feather="credit-card"></i></div>
                    Topup Saldo
                    @if ($pendingPush > 0)
                        <span class="badge bg-info-soft text-info ms-auto">{{ $pendingPush }}</span>
                    @endif
                </a>
                <a class="nav-link {{ Request::is('topup/riwayat') || Request::is('topup/*/detail') ? 'active' : '' }}"
                    @if (Request::is('topup/riwayat') || Request::is('topup/*/detail')) aria-current="page" @endif
                    href="{{ route('topup.history') }}">
                    <div class="nav-link-icon"><i data-feather="file-text"></i></div>
                    Riwayat Transaksi
                </a>

                <div class="sidenav-menu-heading">Akun &amp; Bantuan</div>
                <a class="nav-link {{ $isProfileActive ? 'active' : '' }}"
                    @if ($isProfileActive) aria-current="page" @endif
                    href="{{ route('profile.edit', $user->phone) }}">
                    <div class="nav-link-icon"><i data-feather="user"></i></div>
                    Profile &amp; Password
                </a>
                <a class="nav-link {{ Request::is('panduan*') ? 'active' : '' }}"
                    @if (Request::is('panduan*')) aria-current="page" @endif
                    href="{{ route('pages.guide') }}">
                    <div class="nav-link-icon"><i data-feather="book-open"></i></div>
                    Panduan Penggunaan
                </a>
            </div>
        </div>
        <div class="sidenav-footer app-sidenav-user">
            <div class="w-100">
                <div class="app-sidenav-balance">
                    <span>Saldo akun</span>
                    <strong>Rp. {{ $sidebarSaldo ?? '0' }}</strong>
                </div>
                <div class="d-flex align-items-center px-2">
                    <span class="app-avatar me-2">{{ mb_substr($user->name ?? 'U', 0, 1) }}</span>
                    <div class="sidenav-footer-content min-w-0">
                        <div class="sidenav-footer-subtitle">Masuk sebagai</div>
                        <div class="sidenav-footer-title text-truncate">{{ $user->name }}</div>
                        <div class="small text-gray-500">{{ $user->roleLabel() }}</div>
                    </div>
                    <a class="btn btn-sm btn-icon btn-transparent-dark ms-auto" href="{{ route('profile.edit', $user->phone) }}"
                        title="Pengaturan akun" aria-label="Pengaturan akun">
                        <i data-feather="settings"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>
</div>
