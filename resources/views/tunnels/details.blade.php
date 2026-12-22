<x-app-layout :title="'Detail Tunnel ' . $tunnel->username" icon="server">
    <x-slot name="header">
        <x-page-header :title="'Detail Tunnel ' . $tunnel->username" icon="server"
            :subtitle="$tunnel->protocolLabel() . ' - ' . $tunnel->server . ' - ' . $tunnel->ip_server"
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Daftar Tunnel', 'url' => route('tunnels.index')], ['label' => $tunnel->username, 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('tunnels.index') }}">
                    <i data-feather="arrow-left" class="me-1"></i> Kembali
                </a>
                <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalTunnel" type="button">
                    <i data-feather="edit" class="me-1"></i> Edit Tunnel
                </button>
            </x-slot>
        </x-page-header>
    </x-slot>

    @if ($tunnel->isExpired())
        <x-alert type="danger" icon="alert-triangle" title="Tunnel kedaluwarsa" class="shadow-sm mb-4">
            Tunnel ini sudah kedaluwarsa sejak {{ $tunnel->expired?->format('d M Y H:i') }}.
        </x-alert>
    @elseif ($tunnel->isExpiringSoon())
        <x-alert type="warning" icon="clock" title="Masa aktif hampir berakhir" class="shadow-sm mb-4">
            Masa aktif tunnel akan berakhir pada {{ $tunnel->expired?->format('d M Y H:i') }} ({{ $tunnel->expiryLabel() }}).
        </x-alert>
    @endif

    <div class="row">
        <div class="col-xl-5 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-600"><i data-feather="server" class="me-1 text-primary"></i> Tunnel Remote</span>
                    <span class="badge rounded-pill {{ $tunnel->statusBadgeClass() }}">{{ $tunnel->statusLabel() }}</span>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <img class="img-fluid px-3 mb-3" style="width: 10rem;"
                            src="{{ asset('assets/img/illustrations/statistics.svg') }}" alt="Ilustrasi status tunnel" />
                        <div class="small text-gray-500 mb-1">Sisa masa aktif</div>
                        <span class="badge rounded-pill {{ $tunnel->expiryBadgeClass() }}" data-expires-at="{{ $tunnel->expired?->toIso8601String() }}">
                            {{ $tunnel->expiryLabel() }}
                        </span>
                        <div class="small text-gray-500 mt-2">
                            <i data-feather="calendar" class="me-1"></i>
                            Expired: {{ $tunnel->expired?->format('d F Y H:i') ?? '-' }}
                        </div>
                        <div class="small text-gray-500 mt-1">
                            <i data-feather="tag" class="me-1"></i>
                            Paket: <strong>{{ $tunnel->packageLabel() }}</strong>
                            <span class="text-gray-400">({{ $tunnel->profile }})</span>
                        </div>
                        <div class="small text-gray-500 mt-1">
                            <i data-feather="tag" class="me-1"></i>
                            Biaya perpanjangan: <strong>Rp. {{ formatRupiah($tunnelPrice) }}</strong> / bulan
                        </div>
                        <div class="mt-3 d-flex flex-wrap justify-content-center gap-2">
                            <form action="{{ route('tunnels.renew', $tunnel) }}" method="post" class="d-inline"
                                data-confirm="Perpanjang tunnel {{ $tunnel->username }}? Saldo akan dipotong Rp. {{ formatRupiah($tunnelPrice) }}."
                                data-confirm-ok="Ya, Perpanjang">
                                @csrf
                                <button class="btn btn-sm btn-success" type="submit">
                                    <i data-feather="refresh-cw" class="me-1"></i> Perpanjang Sekarang
                                </button>
                            </form>
                            <form action="{{ route('tunnels.auto-renew', $tunnel) }}" method="post" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm {{ $tunnel->isAutoRenew() ? 'btn-outline-warning' : 'btn-outline-success' }}" type="submit">
                                    <i data-feather="{{ $tunnel->isAutoRenew() ? 'pause-circle' : 'play-circle' }}" class="me-1"></i>
                                    {{ $tunnel->isAutoRenew() ? 'Matikan Perpanjang Otomatis' : 'Aktifkan Perpanjang Otomatis' }}
                                </button>
                            </form>
                        </div>
                        <div class="small mt-2">
                            @if ($tunnel->isAutoRenew())
                                <span class="badge bg-success-soft text-success"><i data-feather="check-circle" class="me-1"></i>Perpanjang otomatis aktif</span>
                            @else
                                <span class="badge bg-light text-gray-600"><i data-feather="x-circle" class="me-1"></i>Perpanjang otomatis nonaktif</span>
                            @endif
                        </div>
                    </div>
                    <div class="app-detail-row">
                        <span class="fw-600 small"><i data-feather="terminal" class="me-2 text-primary"></i> API</span>
                        <code class="small">{{ $tunnel->url }}:{{ $tunnel->api }} &rarr; {{ $tunnel->ip_tunnel }}:{{ $tunnel->to_ports_api }}</code>
                    </div>
                    <div class="app-detail-row">
                        <span class="fw-600 small"><i data-feather="monitor" class="me-2 text-warning"></i> Winbox</span>
                        <code class="small">{{ $tunnel->server }}:{{ $tunnel->winbox }} &rarr; {{ $tunnel->ip_tunnel }}:{{ $tunnel->to_ports_winbox }}</code>
                    </div>
                    <div class="app-detail-row">
                        <span class="fw-600 small"><i data-feather="globe" class="me-2 text-success"></i> Web</span>
                        <code class="small">{{ $tunnel->server }}:{{ $tunnel->web }} &rarr; {{ $tunnel->ip_tunnel }}:{{ $tunnel->to_ports_web }}</code>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-7 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header border-bottom">
                    <ul class="nav nav-tabs card-header-tabs" id="cardTab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="configurasi-tab" href="#configurasi" data-bs-toggle="tab"
                                role="tab" aria-controls="configurasi" aria-selected="true">
                                <i data-feather="code" class="me-1"></i> Script {{ $tunnel->protocolLabel() }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="netwatch-tab" href="#netwatch" data-bs-toggle="tab" role="tab"
                                aria-controls="netwatch" aria-selected="false">
                                <i data-feather="activity" class="me-1"></i> Netwatch
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="edit_delete-tab" href="#edit_delete" data-bs-toggle="tab" role="tab"
                                aria-controls="edit_delete" aria-selected="false">
                                <i data-feather="sliders" class="me-1"></i> Edit &amp; Delete
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="cardTabContent">
                        <div class="tab-pane fade show active" id="configurasi" role="tabpanel" aria-labelledby="configurasi-tab">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <h5 class="card-title mb-0">Script Konfigurasi {{ $tunnel->protocolLabel() }}</h5>
                                <button class="btn btn-sm btn-primary" type="button" data-copy-target="#vpnScript"
                                    data-copy-label="Copy Script">
                                    <i data-feather="copy"></i> Copy Script
                                </button>
                            </div>
                            <p class="text-muted small">Copy script di bawah ini lalu paste di terminal MikroTik Anda.</p>
                            @if ($tunnel->protocolKey() === 'wireguard')
                                <div class="alert alert-light border small" role="note">
                                    <i data-feather="key" class="me-1 text-primary"></i>
                                    Script ini membuat interface WireGuard dan peer ke server {{ $tunnel->server }}:{{ \App\Support\TunnelProtocols::port('wireguard') }}.
                                    Keypair sudah dibuat otomatis; jangan bagikan private key Anda.
                                </div>
                            @elseif ($tunnel->protocolKey() === 'sstp')
                                <div class="alert alert-light border small" role="note">
                                    <i data-feather="shield" class="me-1 text-primary"></i>
                                    Server SSTP menggunakan port {{ \App\Support\TunnelProtocols::port('sstp') }} (TCP/TLS) dan sertifikat server self-signed, sehingga script memakai <code>verify-server-certificate=no</code>.
                                </div>
                            @elseif ($tunnel->protocolKey() === 'openvpn')
                                <div class="alert alert-light border small" role="note">
                                    <i data-feather="shield" class="me-1 text-primary"></i>
                                    Server OpenVPN menggunakan UDP port {{ \App\Support\TunnelProtocols::port('openvpn') }}, cipher <code>aes256-gcm</code>, auth <code>sha256</code>.
                                </div>
                            @endif
                            <pre class="app-code"><code id="vpnScript">{{ $tunnel->clientScript() }}</code></pre>
                        </div>
                        <div class="tab-pane fade" id="netwatch" role="tabpanel" aria-labelledby="netwatch-tab">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <h5 class="card-title mb-0">Script Netwatch</h5>
                                <button class="btn btn-sm btn-primary" type="button" data-copy-target="#netwatchScript"
                                    data-copy-label="Copy Script">
                                    <i data-feather="copy"></i> Copy Script
                                </button>
                            </div>
                            <p class="text-muted small mb-2">Disarankan menggunakan netwatch untuk memantau koneksi.</p>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                <span class="small text-gray-500">IP Local:</span>
                                <code class="small">{{ $tunnel->local_addrss ?? '-' }}</code>
                                @if ($tunnel->local_addrss)
                                    <button class="app-copy-pill" type="button" data-copy-value="{{ $tunnel->local_addrss }}">
                                        <i data-feather="copy"></i> Copy IP
                                    </button>
                                @endif
                            </div>
                            <pre class="app-code"><code id="netwatchScript">{{ $tunnel->netwatchScript() }}</code></pre>
                        </div>
                        <div class="tab-pane fade" id="edit_delete" role="tabpanel" aria-labelledby="edit_delete-tab">
                            <h5 class="card-title">Edit &amp; Delete</h5>
                            <p class="text-muted small">
                                Gunakan tombol di bawah untuk mengubah data tunnel atau menghapus tunnel dari akun Anda.
                                Perubahan disinkronkan ke RouterOS secara otomatis.
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalTunnel" type="button">
                                    <i data-feather="edit" class="me-1"></i> Edit Tunnel
                                </button>
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                                    data-bs-target="#modalDeleteTunnel" type="button">
                                    <i data-feather="trash-2" class="me-1"></i> Hapus Tunnel
                                </button>
                            </div>
                            <div class="alert alert-light border small mt-4 mb-0" role="note">
                                <i data-feather="info" class="me-1 text-primary"></i>
                                Menghapus tunnel akan menghapus akun PPP/peer WireGuard, NAT, dan port akses terkait di RouterOS.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span class="fw-600"><i data-feather="table" class="me-1 text-primary"></i> Detail Data Tunnel</span>
            <span class="badge rounded-pill {{ $tunnel->statusBadgeClass() }}">{{ $tunnel->statusLabel() }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table app-table align-middle mb-0">
                    <tbody>
                        <tr>
                            <th style="width:24%;">Domain Server</th>
                            <td><span class="badge bg-purple-soft text-purple">{{ $tunnel->server }}</span></td>
                        </tr>
                        <tr>
                            <th style="width:24%;">Protokol VPN</th>
                            <td>
                                <span class="badge bg-success-soft text-success">{{ $tunnel->protocolLabel() }}</span>
                                <span class="small text-gray-500 ms-1">{{ \App\Support\TunnelProtocols::transport($tunnel->protocolKey()) }} :{{ \App\Support\TunnelProtocols::port($tunnel->protocolKey()) }}</span>
                            </td>
                        </tr>
                        @if ($tunnel->protocolKey() === 'wireguard')
                            <tr>
                                <th>Public Key Klien</th>
                                <td>
                                    <code class="small">{{ $tunnel->wg_public_key ?: '-' }}</code>
                                    @if ($tunnel->wg_public_key)
                                        <button class="app-copy-pill" type="button" title="Copy public key"
                                            data-copy-value="{{ $tunnel->wg_public_key }}">
                                            <i data-feather="copy"></i> Copy
                                        </button>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Public Key Server</th>
                                <td>
                                    <code class="small">{{ $tunnel->wg_server_public_key ?: '-' }}</code>
                                    @if ($tunnel->wg_server_public_key)
                                        <button class="app-copy-pill" type="button" title="Copy public key"
                                            data-copy-value="{{ $tunnel->wg_server_public_key }}">
                                            <i data-feather="copy"></i> Copy
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <th>Paket / Profile</th>
                            <td>
                                <span class="badge bg-blue-soft text-blue">{{ $tunnel->packageLabel() }}</span>
                                <span class="badge bg-light text-gray-600">{{ $tunnel->profile }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th>IP Server</th>
                            <td><span class="badge bg-purple-soft text-purple">{{ $tunnel->ip_server }}</span></td>
                        </tr>
                        <tr>
                            <th>Username</th>
                            <td>
                                <span class="badge bg-blue-soft text-blue me-2">{{ $tunnel->username }}</span>
                                <button class="app-copy-pill" type="button" title="Copy username"
                                    data-copy-value="{{ $tunnel->username }}">
                                    <i data-feather="copy"></i> Copy
                                </button>
                            </td>
                        </tr>
                        <tr>
                            <th>Password</th>
                            <td>
                                @if ($tunnel->protocolKey() === 'wireguard')
                                    <span class="badge bg-light text-gray-600">Tidak dipakai (WireGuard memakai keypair)</span>
                                @else
                                <div class="input-group input-group-sm" style="max-width:24rem;">
                                    <input id="tunnelPassword" class="form-control font-monospace" type="password"
                                        value="{{ $tunnel->password }}" readonly autocomplete="off" />
                                    <button class="btn btn-outline-secondary" type="button"
                                        data-toggle-password="#tunnelPassword" aria-label="Tampilkan password">
                                        <i data-feather="eye"></i>
                                    </button>
                                    <button class="btn btn-outline-secondary" type="button" title="Copy password"
                                        aria-label="Copy password" data-copy-value="{{ $tunnel->password }}">
                                        <i data-feather="copy"></i>
                                    </button>
                                </div>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Port API</th>
                            <td>
                                <span class="badge bg-purple-soft text-purple" title="Remote API">{{ $tunnel->server }}:{{ $tunnel->api }}</span>
                                <i data-feather="repeat" class="mx-2 text-gray-500"></i>
                                <span class="badge bg-red-soft text-red" title="IP local API">{{ $tunnel->ip_tunnel }}:{{ $tunnel->to_ports_api }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Port Winbox</th>
                            <td>
                                <span class="badge bg-purple-soft text-purple" title="Remote Winbox">{{ $tunnel->server }}:{{ $tunnel->winbox }}</span>
                                <i data-feather="repeat" class="mx-2 text-gray-500"></i>
                                <span class="badge bg-red-soft text-red" title="IP local Winbox">{{ $tunnel->ip_tunnel }}:{{ $tunnel->to_ports_winbox }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Port Web</th>
                            <td>
                                <span class="badge bg-purple-soft text-purple" title="Remote Web">{{ $tunnel->server }}:{{ $tunnel->web }}</span>
                                <i data-feather="repeat" class="mx-2 text-gray-500"></i>
                                <span class="badge bg-red-soft text-red" title="IP local Web">{{ $tunnel->ip_tunnel }}:{{ $tunnel->to_ports_web }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Local Address</th>
                            <td><code>{{ $tunnel->local_addrss ?? '-' }}</code></td>
                        </tr>
                        <tr>
                            <th>Tanggal Pembelian</th>
                            <td>{{ $tunnel->created_at?->format('d F Y H:i') }}</td>
                        </tr>
                        <tr>
                            <th>Expired</th>
                            <td>
                                {{ $tunnel->expired?->format('d F Y H:i') ?? '-' }}
                                <span class="badge rounded-pill {{ $tunnel->expiryBadgeClass() }} ms-2">{{ $tunnel->expiryLabel() }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td><span class="badge rounded-pill {{ $tunnel->statusBadgeClass() }}">{{ $tunnel->statusLabel() }}</span></td>
                        </tr>
                        <tr>
                            <th>Perpanjang Otomatis</th>
                            <td>
                                @if ($tunnel->isAutoRenew())
                                    <span class="badge bg-success-soft text-success">Aktif</span>
                                @else
                                    <span class="badge bg-light text-gray-600">Nonaktif</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @include('tunnels/delete')
    @include('tunnels/modal')
</x-app-layout>
