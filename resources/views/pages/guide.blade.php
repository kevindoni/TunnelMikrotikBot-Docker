<x-app-layout title="Panduan Penggunaan" icon="book-open">
    <x-slot name="header">
        <x-page-header title="Panduan Penggunaan" icon="book-open"
            subtitle="Langkah membuat tunnel, konfigurasi MikroTik, dan topup saldo."
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Panduan Penggunaan', 'url' => null]]" />
    </x-slot>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4 shadow-sm">
                <div class="card-header fw-600">
                    <span class="app-guide-step me-2">1</span> Membuat Tunnel Baru
                </div>
                <div class="card-body">
                    <ol class="mb-0 small">
                        <li class="mb-2">Pastikan saldo akun Anda mencukupi (biaya paket mulai Rp. {{ formatRupiah(\App\Support\TunnelPackages::minPrice()) }} per tunnel). Topup melalui menu
                            <a href="{{ route('topup.create') }}">Topup Saldo</a>.
                        </li>
                        <li class="mb-2">Buka menu <a href="{{ route('tunnels.create') }}">Buat Tunnel</a>, pilih protokol VPN, server, dan paket, lalu isi username dan password.</li>
                        <li class="mb-0">Setelah dibuat, Anda mendapat 3 port akses: <strong>API, Winbox, dan Web</strong> yang
                            diarahkan ke IP tunnel Anda.</li>
                    </ol>
                    @if (! empty($packages))
                        <div class="table-responsive mt-3">
                            <table class="table table-sm app-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Paket</th>
                                        <th>Profil PPP</th>
                                        <th>Harga / bulan</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($packages as $package)
                                        <tr>
                                            <td>{{ $package['label'] }}</td>
                                            <td><code>{{ $package['profile'] }}</code></td>
                                            <td>Rp. {{ formatRupiah($package['resolved_price']) }}</td>
                                            <td class="small text-gray-600">{{ trim($package['description'] . ($package['rate_limit'] !== '' ? ' (' . $package['rate_limit'] . ')' : '')) ?: '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card mb-4 shadow-sm">
                <div class="card-header fw-600">
                    <span class="app-guide-step me-2">2</span> Konfigurasi MikroTik
                </div>
                <div class="card-body">
                    <p class="small">Buka detail tunnel Anda, lalu copy <strong>Script VPN</strong> sesuai protokol yang dipilih dan paste di terminal MikroTik. Script otomatis membuat akun klien (L2TP/PPTP/SSTP/OpenVPN) atau peer WireGuard beserta route-nya.</p>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm app-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Protokol</th>
                                    <th>Transport</th>
                                    <th>Port Server</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (\App\Support\TunnelProtocols::all() as $protocol)
                                    <tr>
                                        <td class="fw-600">{{ $protocol['label'] }}</td>
                                        <td class="small">{{ $protocol['transport'] }}</td>
                                        <td><code>{{ $protocol['port'] }}</code></td>
                                        <td class="small text-gray-600">{{ $protocol['description'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="small">Contoh script klien L2TP:</p>
                    <pre class="app-code"><code>/interface l2tp-client add connect-to=... user=... password=... name=... disabled=no</code></pre>
                    <p class="small mb-0">Anda dapat menyalin script langsung melalui tombol <strong>Copy Script</strong> di halaman
                        detail tunnel. Untuk WireGuard, keypair klien dibuat otomatis dan public key server ditampilkan di detail tunnel.</p>
                </div>
            </div>

            <div class="card mb-4 shadow-sm">
                <div class="card-header fw-600">
                    <span class="app-guide-step me-2">3</span> Monitoring &amp; Perpanjangan
                </div>
                <div class="card-body">
                    <ul class="small mb-0">
                        <li class="mb-2">Gunakan menu <a href="{{ route('tunnels.monitoring') }}">Monitoring &amp; Expiry</a> untuk
                            melihat sisa masa aktif seluruh tunnel.</li>
                        <li class="mb-2">Notifikasi lonceng di navbar menampilkan tunnel yang akan berakhir dalam 7 hari.</li>
                        <li class="mb-2">Tunnel memiliki masa aktif satu bulan sejak dibuat. Perpanjang lewat tombol
                            <strong>Perpanjang</strong> di halaman detail atau monitoring tunnel; saldo dipotong sesuai
                            harga paket tunnel tersebut per bulan.</li>
                        <li class="mb-0">Aktifkan <strong>Perpanjang Otomatis</strong> agar tunnel diperpanjang otomatis
                            1 bulan saat masa aktif tersisa 1 hari bila saldo mencukupi. Tunnel yang tidak diperpanjang
                            akan dinonaktifkan otomatis setelah masa aktif berakhir.</li>
                    </ul>
                </div>
            </div>

            <div class="card mb-4 shadow-sm">
                <div class="card-header fw-600">
                    <span class="app-guide-step me-2">4</span> Keamanan Akun
                </div>
                <div class="card-body small mb-0">
                    Ubah password secara berkala melalui menu
                    <a href="{{ route('profile.edit', auth()->user()->phone) }}">Profile &amp; Password</a>.
                    Jangan bagikan password tunnel maupun akun Anda kepada orang lain.
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-4 shadow-sm">
                <div class="card-header fw-600"><i data-feather="compass" class="me-1 text-primary"></i> Navigasi Cepat</div>
                <div class="list-group list-group-flush">
                    <a class="list-group-item list-group-item-action d-flex align-items-center" href="{{ route('tunnels.create') }}">
                        <span class="app-list-icon bg-primary-soft text-primary me-2"><i data-feather="plus"></i></span> Buat Tunnel
                    </a>
                    <a class="list-group-item list-group-item-action d-flex align-items-center" href="{{ route('tunnels.index') }}">
                        <span class="app-list-icon bg-success-soft text-success me-2"><i data-feather="list"></i></span> Daftar Tunnel
                    </a>
                    <a class="list-group-item list-group-item-action d-flex align-items-center" href="{{ route('tunnels.monitoring') }}">
                        <span class="app-list-icon bg-warning-soft text-warning me-2"><i data-feather="activity"></i></span> Monitoring
                    </a>
                    <a class="list-group-item list-group-item-action d-flex align-items-center" href="{{ route('topup.create') }}">
                        <span class="app-list-icon bg-info-soft text-info me-2"><i data-feather="credit-card"></i></span> Topup Saldo
                    </a>
                    <a class="list-group-item list-group-item-action d-flex align-items-center" href="{{ route('topup.history') }}">
                        <span class="app-list-icon bg-purple-soft text-purple me-2"><i data-feather="clock"></i></span> Riwayat Transaksi
                    </a>
                </div>
            </div>
            <div class="card shadow-sm border-start-lg border-start-info">
                <div class="card-body small text-gray-600">
                    <div class="fw-600 mb-1"><i data-feather="help-circle" class="me-1 text-info"></i> Butuh bantuan?</div>
                    Hubungi admin melalui kontak yang tersedia jika mengalami kendala saat membuat atau mengonfigurasi tunnel.
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
