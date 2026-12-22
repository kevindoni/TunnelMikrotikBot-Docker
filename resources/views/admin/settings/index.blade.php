<x-app-layout title="Pengaturan Harga" icon="sliders">
    <x-slot name="header">
        <x-page-header title="Pengaturan Harga" icon="sliders"
            subtitle="Atur biaya pembuatan tunnel yang dipotong dari saldo pengguna."
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Administrasi', 'url' => route('admin.dashboard')], ['label' => 'Pengaturan Harga', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('admin.dashboard') }}">
                    <i data-feather="arrow-left" class="me-1"></i> Dashboard Admin
                </a>
                <a class="btn btn-light text-primary" href="{{ route('admin.tunnels') }}">
                    <i data-feather="layers" class="me-1"></i> Semua Tunnel
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="row">
        <x-stat-card label="Harga Aktif" :value="'Rp. ' . formatRupiah($tunnelPrice)" icon="tag" color="primary"
            hint="Per tunnel / bulan" />
        <x-stat-card label="Harga Default" :value="'Rp. ' . formatRupiah($defaultPrice)" icon="rotate-ccw" color="info"
            hint="Dipakai bila pengaturan belum diubah" />
        <x-stat-card label="Batas Minimum" :value="'Rp. ' . formatRupiah($minPrice)" icon="arrow-down-circle" color="success" />
        <x-stat-card label="Batas Maksimum" :value="'Rp. ' . formatRupiah($maxPrice)" icon="arrow-up-circle" color="warning" />
    </div>

    <div class="row">
        <div class="col-xl-7 mb-4">
            <div class="card shadow-sm">
                <div class="card-header fw-600">
                    <i data-feather="tag" class="me-1 text-primary"></i> Biaya Pembuatan Tunnel
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.settings.update') }}" method="POST" data-loading>
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label class="small mb-1" for="tunnel_price">Harga tunnel (Rupiah)</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rp.</span>
                                <input class="form-control @error('tunnel_price') is-invalid @enderror" id="tunnel_price"
                                    name="tunnel_price" type="number" inputmode="numeric" step="1"
                                    min="{{ $minPrice }}" max="{{ $maxPrice }}"
                                    value="{{ old('tunnel_price', $tunnelPrice) }}" required
                                    aria-describedby="tunnelPriceHelp" />
                                @error('tunnel_price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text" id="tunnelPriceHelp">
                                Harga aktif saat ini: <strong>Rp. {{ formatRupiah($tunnelPrice) }}</strong>. Harga baru
                                berlaku untuk pembuatan tunnel berikutnya; transaksi yang sudah tercatat tidak berubah.
                            </div>
                        </div>

                        <div class="alert alert-info alert-icon mb-3" role="alert">
                            <div class="alert-icon-aside"><i data-feather="info"></i></div>
                            <div class="alert-icon-content small">
                                Harga global ini dipakai untuk paket yang tidak memiliki harga khusus di
                                <code>TUNNEL_PACKAGES</code>, serta ditampilkan di landing page, panduan, dan syarat
                                &amp; ketentuan bila paket tidak diberi harga. Rentang yang diizinkan
                                Rp. {{ formatRupiah($minPrice) }} - Rp. {{ formatRupiah($maxPrice) }}.
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-primary" type="submit" data-loading-text="Menyimpan...">
                                <i data-feather="save" class="me-1"></i> Simpan Harga
                            </button>
                            <a class="btn btn-light" href="{{ route('admin.settings') }}">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-5 mb-4">
            <div class="card shadow-sm border-start-lg border-start-primary mb-4">
                <div class="card-body">
                    <div class="small text-gray-500 text-uppercase fw-600 letter-spacing mb-1">Pratinjau</div>
                    <div class="h4 mb-1" id="pricePreview">Rp. {{ formatRupiah($tunnelPrice) }}</div>
                    <div class="small text-gray-500 mb-3">per tunnel / bulan</div>
                    <ul class="list-unstyled small text-gray-600 mb-0">
                        <li class="mb-2 d-flex">
                            <span class="icon-stack bg-success-soft text-success me-2 flex-shrink-0"><i data-feather="check-circle"></i></span>
                            <span>Saldo pengguna dipotong sebesar harga paket saat tunnel berhasil dibuat.</span>
                        </li>
                        <li class="mb-2 d-flex">
                            <span class="icon-stack bg-warning-soft text-warning me-2 flex-shrink-0"><i data-feather="alert-triangle"></i></span>
                            <span>Pengguna dengan saldo di bawah harga paket tidak dapat membuat tunnel.</span>
                        </li>
                        <li class="d-flex">
                            <span class="icon-stack bg-primary-soft text-primary me-2 flex-shrink-0"><i data-feather="clipboard"></i></span>
                            <span>Setiap perubahan harga tercatat di Log Aktivitas.</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="card shadow-sm">
                <div class="card-header fw-600"><i data-feather="layers" class="me-1 text-primary"></i> Paket Aktif</div>
                <div class="list-group list-group-flush small">
                    @foreach ($packages as $package)
                        <div class="list-group-item d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-600">{{ $package['label'] }}</div>
                                <div class="text-gray-500"><code>{{ $package['profile'] }}</code>@if ($package['description'] !== '') · {{ $package['description'] }}@endif @if ($package['rate_limit'] !== '') · {{ $package['rate_limit'] }}@endif</div>
                            </div>
                            <span class="fw-600">Rp. {{ formatRupiah($package['resolved_price']) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @push('script')
        <script>
            (function () {
                var input = document.getElementById('tunnel_price');
                var preview = document.getElementById('pricePreview');
                if (!input || !preview) return;
                input.addEventListener('input', function () {
                    var n = parseInt(input.value, 10);
                    preview.textContent = 'Rp. ' + (isNaN(n) || n < 0 ? '0' : n.toLocaleString('id-ID'));
                });
            })();
        </script>
    @endpush
</x-app-layout>
