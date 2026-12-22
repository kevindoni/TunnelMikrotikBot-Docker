<x-app-layout title="Dashboard" icon="sun">
    <x-slot name="header">
        <x-page-header :title="'Hai, ' . auth()->user()->name" icon="sun"
            :subtitle="now()->translatedFormat('l, d F Y') . ' · ' . auth()->user()->roleLabel()"
            :breadcrumbs="[['label' => 'Dashboard', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('tunnels.create') }}">
                    <i data-feather="plus-circle" class="me-1"></i> Buat Tunnel
                </a>
                <a class="btn btn-primary" href="{{ route('topup.create') }}">
                    <i data-feather="credit-card" class="me-1"></i> Topup Saldo
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    @if (auth()->user()->email_verified_at == null)
        <x-alert type="warning" icon="mail" title="Akun belum terverifikasi" class="shadow-sm mb-4">
            <p class="mb-1 small">Silakan verifikasi email Anda terlebih dahulu untuk membuka seluruh fitur.</p>
            <p class="mb-0 small">Cek inbox pada email
                <span class="badge bg-info text-white">{{ auth()->user()->email }}</span> yang terdaftar.</p>
        </x-alert>
    @endif

    @if ($expiringTunnels->isNotEmpty())
        <div class="alert alert-warning alert-icon alert-dismissible shadow-sm mb-4" role="alert">
            <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Tutup"></button>
            <div class="alert-icon-aside"><i data-feather="clock"></i></div>
            <div class="alert-icon-content">
                <h6 class="alert-heading">Masa aktif mendekati berakhir</h6>
                <div class="small">
                    @foreach ($expiringTunnels as $item)
                        <a href="{{ route('tunnels.show', $item->username) }}" class="alert-link">{{ $item->username }}</a>
                        ({{ $item->expired->format('d M Y') }}){{ $loop->last ? '.' : ',' }}
                    @endforeach
                    Segera lakukan perpanjangan sebelum tunnel dinonaktifkan.
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        <x-stat-card label="Jumlah Saldo" :value="'Rp. ' . $saldo" icon="credit-card" color="primary" solid
            :href="route('topup.create')" link-text="Topup & Rincian" />
        <x-stat-card label="Tunnel Aktif" :value="$tunnelSummary['aktif'] . ' / ' . $tunnelSummary['total']"
            icon="server" color="warning" solid :href="route('tunnels.index')" link-text="Lihat Daftar Tunnel"
            :hint="$tunnelSummary['expired'] > 0 ? $tunnelSummary['expired'] . ' kedaluwarsa' : null" />
        <x-stat-card label="Invoice Belum Lunas" :value="$invoicePending" icon="file-text" color="success" solid
            :href="route('topup.history', ['status' => 'UNPAID'])" link-text="Lihat Invoice" />
        <x-stat-card label="Invoice Lunas" :value="$invoicePaid" icon="check-circle" color="danger" solid
            :href="route('topup.history', ['status' => 'PAID'])" link-text="Riwayat Transaksi" />
    </div>

    <div class="row">
        <div class="col-xl-7 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-600"><i data-feather="server" class="me-1 text-primary"></i> Tunnel Terbaru</span>
                    <a class="small fw-600" href="{{ route('tunnels.index') }}">Semua tunnel <i data-feather="arrow-right" class="ms-1"></i></a>
                </div>
                <div class="card-body p-0">
                    @if ($recentTunnels->isEmpty())
                        <x-empty-state icon="server" title="Belum ada tunnel"
                            text="Buat tunnel pertama Anda untuk mulai mengakses layanan VPN MikroTik.">
                            <a class="btn btn-sm btn-primary" href="{{ route('tunnels.create') }}">
                                <i data-feather="plus" class="me-1"></i> Buat Tunnel Pertama
                            </a>
                        </x-empty-state>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover app-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Server</th>
                                        <th>Status</th>
                                        <th>Expired</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentTunnels as $item)
                                        <tr>
                                            <td><span class="fw-600">{{ $item->username }}</span></td>
                                            <td class="small text-gray-600">{{ $item->server }}</td>
                                            <td>
                                                <span class="badge rounded-pill {{ $item->statusBadgeClass() }}">
                                                    {{ $item->statusLabel() }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge rounded-pill {{ $item->expiryBadgeClass() }}">
                                                    {{ $item->expiryLabel() }}
                                                </span>
                                                <div class="small text-gray-500">{{ $item->expired?->format('d M Y') }}</div>
                                            </td>
                                            <td class="text-end">
                                                <a class="btn btn-sm btn-icon btn-transparent-dark" title="Detail tunnel"
                                                    aria-label="Detail tunnel {{ $item->username }}"
                                                    href="{{ route('tunnels.show', $item->username) }}">
                                                    <i data-feather="arrow-right"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-5 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header"><i data-feather="zap" class="me-1 text-warning"></i> Aksi Cepat</div>
                <div class="list-group list-group-flush">
                    <a class="list-group-item list-group-item-action d-flex align-items-center" href="{{ route('tunnels.create') }}">
                        <span class="icon-stack bg-primary-soft text-primary me-3"><i data-feather="plus"></i></span>
                        <div class="min-w-0">
                            <div class="fw-600">Buat Tunnel Baru</div>
                            <div class="small text-gray-500">Tambah akun VPN (L2TP/PPTP/SSTP/OpenVPN/WireGuard) + 3 port akses.</div>
                        </div>
                        <i data-feather="chevron-right" class="ms-auto text-gray-300"></i>
                    </a>
                    <a class="list-group-item list-group-item-action d-flex align-items-center" href="{{ route('tunnels.monitoring') }}">
                        <span class="icon-stack bg-warning-soft text-warning me-3"><i data-feather="activity"></i></span>
                        <div class="min-w-0">
                            <div class="fw-600">Monitoring &amp; Expiry</div>
                            <div class="small text-gray-500">
                                {{ $tunnelSummary['expiring'] }} tunnel akan habis dalam 7 hari.
                            </div>
                        </div>
                        <i data-feather="chevron-right" class="ms-auto text-gray-300"></i>
                    </a>
                    <a class="list-group-item list-group-item-action d-flex align-items-center" href="{{ route('topup.create') }}">
                        <span class="icon-stack bg-success-soft text-success me-3"><i data-feather="credit-card"></i></span>
                        <div class="min-w-0">
                            <div class="fw-600">Topup Saldo</div>
                            <div class="small text-gray-500">Saldo saat ini Rp. {{ $saldo }}.</div>
                        </div>
                        <i data-feather="chevron-right" class="ms-auto text-gray-300"></i>
                    </a>
                    <a class="list-group-item list-group-item-action d-flex align-items-center" href="{{ route('pages.guide') }}">
                        <span class="icon-stack bg-info-soft text-info me-3"><i data-feather="book-open"></i></span>
                        <div class="min-w-0">
                            <div class="fw-600">Panduan Penggunaan</div>
                            <div class="small text-gray-500">Cara membuat tunnel dan konfigurasi MikroTik.</div>
                        </div>
                        <i data-feather="chevron-right" class="ms-auto text-gray-300"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="fw-600"><i data-feather="clock" class="me-1"></i> Histori Transaksi</span>
            <form method="GET" action="{{ route('dashboard') }}" class="app-toolbar">
                <select class="form-select form-select-sm" name="status" aria-label="Filter status">
                    <option value="">Semua Status</option>
                    <option value="PAID" {{ $statusFilter === 'PAID' ? 'selected' : '' }}>PAID</option>
                    <option value="UNPAID" {{ $statusFilter === 'UNPAID' ? 'selected' : '' }}>UNPAID</option>
                    <option value="EXPIRED" {{ $statusFilter === 'EXPIRED' ? 'selected' : '' }}>EXPIRED</option>
                </select>
                <input class="form-control form-control-sm app-search-input" type="search" name="q" value="{{ $search }}"
                    placeholder="Cari invoice, metode, atau jenis..." aria-label="Cari invoice" />
                <button class="btn btn-sm btn-primary" type="submit"><i data-feather="filter" class="me-1"></i> Filter</button>
                @if ($search !== '' || $statusFilter)
                    <a class="btn btn-sm btn-light" href="{{ route('dashboard') }}">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p-0">
            @if ($invoices->isEmpty())
                <x-empty-state icon="file-text" title="Belum ada transaksi"
                    text="{{ $search !== '' || $statusFilter ? 'Tidak ada transaksi yang cocok dengan filter.' : 'Transaksi topup, pembelian, dan perpanjangan tunnel Anda akan muncul di sini.' }}" />
            @else
                <div class="table-responsive">
                    <table class="table table-hover app-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Invoice</th>
                                <th>Pembayaran</th>
                                <th>Deskripsi</th>
                                <th>Nominal</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoices as $invoice)
                                <tr>
                                    <td class="small text-gray-500">{{ $invoices->firstItem() + $loop->index }}</td>
                                    <td class="small fw-600">{{ $invoice->reference }}</td>
                                    <td class="small">{{ $invoice->method ?? '-' }}</td>
                                    <td class="small">{{ $invoice->descriptionLabel() }}</td>
                                    <td class="small fw-600 {{ $invoice->signedAmount() < 0 ? 'text-danger' : 'text-success' }}">
                                        {{ $invoice->signedAmount() < 0 ? '-' : '+' }}
                                        Rp. {{ formatRupiah(abs($invoice->signedAmount())) }}
                                    </td>
                                    <td class="small">{{ $invoice->created_at->format('d M Y H:i') }}</td>
                                    <td>
                                        <span class="badge rounded-pill {{ $invoice->statusBadgeClass() }}">
                                            {{ strtolower($invoice->status) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        @if ($invoice->isTopup())
                                            <a class="btn btn-sm btn-icon btn-transparent-dark" title="Detail invoice"
                                                aria-label="Detail invoice {{ $invoice->reference }}"
                                                href="{{ route('topup.show', $invoice->reference) }}">
                                                <i data-feather="external-link"></i>
                                            </a>
                                        @elseif ($invoice->isRenewal())
                                            <span class="badge bg-info-soft text-info">Perpanjangan tunnel</span>
                                        @else
                                            <span class="badge bg-light text-gray-600">Pembelian tunnel</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($invoices->hasPages())
            <div class="card-footer">{{ $invoices->links() }}</div>
        @endif
    </div>
</x-app-layout>
