<x-app-layout title="Buat Tunnel Baru" icon="plus-circle">
    <x-slot name="header">
        <x-page-header title="Buat Tunnel Baru" icon="plus-circle"
            :subtitle="auth()->user()->name . ' · Pilih paket sesuai kebutuhan, mulai Rp. ' . formatRupiah($minPrice ?? $tunnelPrice) . ' per tunnel'"
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Daftar Tunnel', 'url' => route('tunnels.index')], ['label' => 'Buat Tunnel', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('tunnels.index') }}">
                    <i data-feather="arrow-left" class="me-1"></i> Kembali
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="row">
        <div class="col-xl-8 mb-4">
            <div class="card shadow-sm">
                <div class="card-header fw-600"><i data-feather="plus-circle" class="me-1 text-primary"></i> Detail Tunnel</div>
                <div class="card-body">
                    <form action="{{ route('tunnels.store') }}" method="post" data-loading>
                        @csrf
                        <div class="mb-3">
                            <label class="small mb-1" for="protocol">Protokol VPN</label>
                            <select class="form-select @error('protocol') is-invalid @enderror" name="protocol" id="protocol" required>
                                @php $selectedProtocol = old('protocol', \App\Support\TunnelProtocols::defaultKey()); @endphp
                                @foreach ($protocols as $protocol)
                                    <option value="{{ $protocol['key'] }}"
                                        data-label="{{ $protocol['label'] }}"
                                        data-transport="{{ $protocol['transport'] }}"
                                        data-port="{{ $protocol['port'] }}"
                                        data-description="{{ $protocol['description'] }}"
                                        {{ $selectedProtocol === $protocol['key'] ? 'selected' : '' }}>
                                        {{ $protocol['label'] }} ({{ $protocol['transport'] }} :{{ $protocol['port'] }})
                                    </option>
                                @endforeach
                            </select>
                            @error('protocol')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text" id="protocolInfo"></div>
                        </div>
                        <div class="mb-3">
                            <label class="small mb-1" for="server">Server</label>
                            <select class="form-select @error('server') is-invalid @enderror" name="server" id="server" required>
                                <option value="" disabled {{ old('server') ? '' : 'selected' }}>Pilih Server Tunnel Anda</option>
                                @foreach ($servers as $server)
                                    <option value="{{ $server['host'] }}" {{ old('server') === $server['host'] ? 'selected' : '' }}>{{ $server['label'] }}</option>
                                @endforeach
                            </select>
                            @error('server')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="small mb-1" for="package">Paket</label>
                            <select class="form-select @error('package') is-invalid @enderror" name="package" id="package" required>
                                @foreach ($packages as $package)
                                    @php
                                        $packagePrice = \App\Support\TunnelPackages::priceForProfile($package['profile']);
                                        $selectedProfile = old('package', \App\Support\TunnelPackages::default()['profile']);
                                    @endphp
                                    <option value="{{ $package['profile'] }}" data-price="{{ $packagePrice }}"
                                        {{ $selectedProfile === $package['profile'] ? 'selected' : '' }}>
                                        {{ $package['label'] }} - Rp. {{ formatRupiah($packagePrice) }}/bulan{{ $package['description'] !== '' ? ' (' . $package['description'] . ')' : '' }}{{ $package['rate_limit'] !== '' ? ' - ' . $package['rate_limit'] : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('package')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Paket menentukan profil PPP dan kecepatan tunnel Anda di RouterOS.</div>
                        </div>
                        <div class="mb-3">
                            <label class="small mb-1" for="username">Username</label>
                            <div class="input-group">
                                <span class="input-group-text"><i data-feather="user"></i></span>
                                <input class="form-control @error('username') is-invalid @enderror" id="username"
                                    name="username" type="text" placeholder="Username tunnel" value="{{ old('username') }}"
                                    autocomplete="off" required />
                                @error('username')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="small mb-1" for="password" id="passwordLabel">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i data-feather="lock"></i></span>
                                <input class="form-control @error('password') is-invalid @enderror" id="password"
                                    name="password" type="password" placeholder="Minimal 6 karakter"
                                    autocomplete="new-password" data-password-strength="#passwordStrength" required />
                                <button class="btn btn-outline-secondary" type="button" data-toggle-password="#password"
                                    aria-label="Tampilkan password"><i data-feather="eye"></i></button>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="app-strength" id="passwordStrength">
                                <div class="progress"><div class="progress-bar bg-danger" style="width: 0%;"></div></div>
                                <span class="app-strength-label text-gray-500">Kosong</span>
                            </div>
                        </div>
                        <div class="form-check form-check-solid mb-1">
                            <input class="form-check-input" id="auto_renew" type="checkbox"
                                name="auto_renew" value="1" {{ old('auto_renew') ? 'checked' : '' }} />
                            <label class="form-check-label" for="auto_renew">Perpanjang Otomatis</label>
                        </div>
                        <div class="form-text mb-3">
                            Bila aktif, tunnel diperpanjang otomatis 1 bulan saat masa aktif tersisa 1 hari
                            (saldo dipotong sesuai harga paket yang dipilih jika saldo mencukupi).
                        </div>
                        <div class="mb-4">
                            <label class="small mb-1" for="cost">Biaya</label>
                            <input id="cost" disabled class="form-control" value="Rp. {{ formatRupiah($minPrice ?? $tunnelPrice) }}" />
                            <div class="form-text">
                                Saldo saat ini: <strong>Rp. {{ formatRupiah($saldo) }}</strong>.
                                Saldo akan dipotong <span id="costNote">Rp. {{ formatRupiah($minPrice ?? $tunnelPrice) }}</span> saat tunnel berhasil dibuat.
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-primary" type="submit" data-loading-text="Membuat tunnel...">
                                <i data-feather="plus-circle" class="me-1"></i> Buat Tunnel
                            </button>
                            <a class="btn btn-light" href="{{ route('tunnels.index') }}">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-4 mb-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header fw-600"><i data-feather="info" class="me-1 text-primary"></i> Informasi</div>
                <div class="card-body small text-gray-600">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-3 d-flex">
                            <span class="icon-stack bg-primary-soft text-primary me-2 flex-shrink-0"><i data-feather="server"></i></span>
                            <span><strong>Tunnel Remote</strong> yang Anda buat memiliki akses 3 port: <strong>Winbox, API, Web</strong>.</span>
                        </li>
                        <li class="mb-3 d-flex">
                            <span class="icon-stack bg-info-soft text-info me-2 flex-shrink-0"><i data-feather="share-2"></i></span>
                            <span><strong>Port Akses:</strong> cukup satu tunnel untuk ketiga port tersebut.</span>
                        </li>
                        <li class="mb-3 d-flex">
                            <span class="icon-stack bg-warning-soft text-warning me-2 flex-shrink-0"><i data-feather="clock"></i></span>
                            <span><strong>Masa Berlaku:</strong> satu bulan. Perhatikan tanggal expired dan lakukan perpanjangan agar tunnel tidak dinonaktifkan.</span>
                        </li>
                        <li class="d-flex">
                            <span class="icon-stack bg-danger-soft text-danger me-2 flex-shrink-0"><i data-feather="alert-circle"></i></span>
                            <span><strong>Periksa kembali</strong> data yang Anda isi sebelum membuat tunnel.</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="card shadow-sm border-start-lg border-start-primary">
                <div class="card-body">
                    <div class="small text-gray-500 text-uppercase fw-600 letter-spacing mb-1">Saldo Anda</div>
                    <div class="h4 mb-2">Rp. {{ formatRupiah($saldo) }}</div>
                    <a class="small fw-600" href="{{ route('topup.create') }}">
                        <i data-feather="credit-card" class="me-1"></i> Topup saldo
                    </a>
                </div>
            </div>
        </div>
    </div>

    @push('script')
        <script>
            (function () {
                var select = document.getElementById('package');
                var cost = document.getElementById('cost');
                var note = document.getElementById('costNote');
                if (!select || !cost) return;

                function format(n) {
                    return 'Rp. ' + Number(n || 0).toLocaleString('id-ID');
                }

                function sync() {
                    var opt = select.options[select.selectedIndex];
                    var price = opt ? parseInt(opt.getAttribute('data-price'), 10) : 0;
                    if (!price || isNaN(price)) return;
                    cost.value = format(price);
                    if (note) note.textContent = format(price);
                }

                select.addEventListener('change', sync);
                sync();
            })();

            (function () {
                var protocol = document.getElementById('protocol');
                var info = document.getElementById('protocolInfo');
                var password = document.getElementById('password');
                var passwordLabel = document.getElementById('passwordLabel');
                if (!protocol || !info) return;

                function syncProtocol() {
                    var opt = protocol.options[protocol.selectedIndex];
                    if (!opt) return;
                    var label = opt.getAttribute('data-label') || '';
                    var transport = opt.getAttribute('data-transport') || '';
                    var port = opt.getAttribute('data-port') || '';
                    var description = opt.getAttribute('data-description') || '';
                    info.textContent = description + ' Port server: ' + transport + ' ' + port + '.';

                    var isWireguard = protocol.value === 'wireguard';
                    if (password) {
                        password.required = !isWireguard;
                        password.placeholder = isWireguard ? 'Opsional (tidak dipakai WireGuard)' : 'Minimal 6 karakter';
                    }
                    if (passwordLabel) {
                        passwordLabel.textContent = isWireguard ? 'Password (opsional untuk WireGuard)' : 'Password';
                    }
                }

                protocol.addEventListener('change', syncProtocol);
                syncProtocol();
            })();
        </script>
    @endpush
</x-app-layout>
