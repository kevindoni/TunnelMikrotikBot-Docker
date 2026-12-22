<x-app-layout title="Dashboard Admin" icon="shield">
    <x-slot name="header">
        <x-page-header title="Dashboard Admin" icon="shield"
            :subtitle="now()->translatedFormat('l, d F Y') . ' · Ringkasan seluruh pengguna dan layanan'"
            :breadcrumbs="[['label' => 'Dashboard Admin', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('admin.transactions') }}">
                    <i data-feather="file-text" class="me-1"></i> Semua Transaksi
                </a>
                <a class="btn btn-light text-primary" href="{{ route('admin.tunnels') }}">
                    <i data-feather="server" class="me-1"></i> Semua Tunnel
                </a>
                <a class="btn btn-primary" href="{{ route('users.index') }}">
                    <i data-feather="users" class="me-1"></i> Manajemen User
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    @php
        $periodLabel = $period . ' Bulan Terakhir';
        $periodStartLabel = $periodStart->translatedFormat('M Y');
    @endphp

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="icon-stack bg-primary-soft text-primary app-icon-stack-sm"><i data-feather="calendar"></i></span>
                <div>
                    <div class="fw-600">Periode Laporan</div>
                    <div class="small text-gray-500">Menampilkan data sejak {{ $periodStartLabel }} ({{ $periodLabel }})</div>
                </div>
            </div>
            <div class="app-chip-group" role="group" aria-label="Pilih periode laporan">
                @foreach ($periods as $option)
                    <a class="app-chip {{ $period === $option ? 'active' : '' }}"
                        href="{{ route('admin.dashboard', ['period' => $option]) }}"
                        @if ($period === $option) aria-pressed="true" aria-current="true" @endif>
                        {{ $option }} Bulan
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row">
        <x-stat-card label="Total Pengguna" :value="$stats['users']" icon="users" color="primary"
            :hint="$stats['verified_users'] . ' terverifikasi · +' . $stats['period_new_users'] . ' dalam ' . $period . ' bln'"
            :href="route('users.index')" link-text="Kelola user" />
        <x-stat-card label="Total Tunnel" :value="$stats['tunnels']" icon="server" color="success"
            :hint="$stats['tunnels_active'] . ' aktif · ' . $stats['tunnels_expired'] . ' expired · +' . $stats['period_new_tunnels'] . ' dalam ' . $period . ' bln'"
            :href="route('admin.tunnels')" link-text="Lihat semua tunnel" />
        <x-stat-card label="Invoice" :value="$stats['invoices']" icon="file-text" color="warning"
            :hint="$stats['invoices_unpaid'] . ' belum lunas · ' . $stats['invoices_paid'] . ' lunas · ' . $stats['invoices_expired'] . ' kedaluwarsa'"
            :href="route('admin.transactions')" link-text="Semua transaksi" />
        <x-stat-card label="Total Topup Lunas" :value="'Rp. ' . formatRupiah($stats['topup_paid'])" icon="credit-card" color="info"
            :hint="'Penjualan tunnel: Rp. ' . formatRupiah(abs($stats['tunnel_sales']))" />
    </div>

    <div class="row">
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="card h-100 border-start-lg border-start-primary shadow-sm lift-sm">
                <div class="card-body">
                    <div class="text-primary small fw-600 text-uppercase letter-spacing mb-1">Topup Lunas ({{ $period }} Bln)</div>
                    <div class="h4 mb-1">Rp. {{ formatRupiah($stats['period_topup_paid']) }}</div>
                    <div class="small text-gray-500">Sejak {{ $periodStartLabel }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="card h-100 border-start-lg border-start-danger shadow-sm lift-sm">
                <div class="card-body">
                    <div class="text-danger small fw-600 text-uppercase letter-spacing mb-1">Penjualan Tunnel ({{ $period }} Bln)</div>
                    <div class="h4 mb-1">Rp. {{ formatRupiah(abs($stats['period_tunnel_sales'])) }}</div>
                    <div class="small text-gray-500">Potongan saldo pengguna</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="card h-100 border-start-lg border-start-success shadow-sm lift-sm">
                <div class="card-body">
                    <div class="text-success small fw-600 text-uppercase letter-spacing mb-1">Pengguna Baru ({{ $period }} Bln)</div>
                    <div class="h4 mb-1">{{ $stats['period_new_users'] }}</div>
                    <div class="small text-gray-500">{{ $stats['period_new_tunnels'] }} tunnel baru</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="card h-100 border-start-lg border-start-warning shadow-sm lift-sm">
                <div class="card-body">
                    <div class="text-warning small fw-600 text-uppercase letter-spacing mb-1">Akan Berakhir (7 Hari)</div>
                    <div class="h4 mb-1">{{ $stats['tunnels_expiring'] }}</div>
                    <div class="small text-gray-500">{{ $stats['tunnels_nonaktif'] }} tunnel nonaktif · {{ $stats['tunnels_auto_renew'] }} perpanjang otomatis</div>
                </div>
            </div>
        </div>
    </div>

    @if ($stats['tunnels_expiring'] > 0)
        <x-alert type="warning" icon="clock" title="Perhatian masa aktif" class="shadow-sm mb-4">
            Ada <strong>{{ $stats['tunnels_expiring'] }} tunnel</strong> yang akan berakhir dalam 7 hari ke depan.
            <a href="{{ route('admin.tunnels') }}" class="alert-link">Lihat tunnel</a>
        </x-alert>
    @endif

    <div class="row">
        <div class="col-xl-7 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-600"><i data-feather="bar-chart-2" class="me-1 text-primary"></i> Registrasi Pengguna ({{ $periodLabel }})</span>
                    <span class="badge bg-primary-soft text-primary">{{ $stats['period_new_users'] }} pengguna</span>
                </div>
                <div class="card-body">
                    <div class="chart-bar"><canvas id="chartRegistrations"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-xl-5 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header fw-600"><i data-feather="pie-chart" class="me-1 text-primary"></i> Status Tunnel</div>
                <div class="card-body">
                    <div class="chart-pie"><canvas id="chartTunnelStatus"></canvas></div>
                    <div class="app-chart-legend justify-content-center mt-3">
                        <span><i style="background-color: #00ac69;"></i> Aktif ({{ $stats['tunnels_active'] }})</span>
                        <span><i style="background-color: #f4a100;"></i> Nonaktif ({{ $stats['tunnels_nonaktif'] }})</span>
                        <span><i style="background-color: #e81500;"></i> Kedaluwarsa ({{ $stats['tunnels_expired'] }})</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-7 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-600"><i data-feather="trending-up" class="me-1 text-primary"></i> Keuangan &amp; Tunnel Baru ({{ $periodLabel }})</span>
                    <div class="app-chart-legend">
                        <span><i style="background-color: #00ac69;"></i> Topup</span>
                        <span><i style="background-color: #e81500;"></i> Penjualan</span>
                        <span><i style="background-color: #0061f2;"></i> Tunnel Baru</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-bar"><canvas id="chartFinance"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-xl-5 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header fw-600"><i data-feather="pie-chart" class="me-1 text-primary"></i> Distribusi Status Invoice</div>
                <div class="card-body">
                    <div class="chart-pie"><canvas id="chartInvoiceStatus"></canvas></div>
                    <div class="app-chart-legend justify-content-center mt-3">
                        <span><i style="background-color: #00ac69;"></i> PAID ({{ $stats['invoices_paid'] }})</span>
                        <span><i style="background-color: #f4a100;"></i> UNPAID ({{ $stats['invoices_unpaid'] }})</span>
                        <span><i style="background-color: #e81500;"></i> EXPIRED ({{ $stats['invoices_expired'] }})</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-6 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-600"><i data-feather="user-plus" class="me-1 text-primary"></i> Pengguna Terbaru</span>
                    <a class="small fw-600" href="{{ route('users.index') }}">Lihat semua</a>
                </div>
                <div class="card-body p-0">
                    @if ($recentUsers->isEmpty())
                        <x-empty-state icon="users" title="Belum ada pengguna" compact />
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover app-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Nama</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Bergabung</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentUsers as $item)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="app-avatar">{{ mb_substr($item->name, 0, 1) }}</span>
                                                    <div class="min-w-0">
                                                        <div class="fw-600">{{ $item->name }}</div>
                                                        <div class="small text-gray-500">{{ $item->username ?? '-' }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="small">{{ $item->email }}</td>
                                            <td>
                                                <span class="badge rounded-pill {{ $item->isAdmin() ? 'bg-primary-soft text-primary' : ($item->isModerator() ? 'bg-info-soft text-info' : 'bg-light text-gray-700') }}">
                                                    {{ $item->roleLabel() }}
                                                </span>
                                            </td>
                                            <td class="small">{{ $item->created_at->format('d M Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-6 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-600"><i data-feather="server" class="me-1 text-primary"></i> Tunnel Terbaru</span>
                    <a class="small fw-600" href="{{ route('admin.tunnels') }}">Lihat semua</a>
                </div>
                <div class="card-body p-0">
                    @if ($recentTunnels->isEmpty())
                        <x-empty-state icon="server" title="Belum ada tunnel" compact />
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover app-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Pemilik</th>
                                        <th>Status</th>
                                        <th>Expired</th>
                                        <th>Perpanjang Otomatis</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentTunnels as $item)
                                        <tr>
                                            <td class="fw-600">{{ $item->username }}</td>
                                            <td class="small">{{ $item->user->name ?? '-' }}</td>
                                            <td><span class="badge rounded-pill {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span></td>
                                            <td class="small">{{ $item->expired?->format('d M Y') ?? '-' }}</td>
                                            <td>
                                                @if ($item->isAutoRenew())
                                                    <span class="badge bg-info-soft text-info" title="Perpanjangan otomatis aktif"><i data-feather="refresh-cw" class="me-1"></i>Ya</span>
                                                @else
                                                    <span class="badge bg-light text-gray-600" title="Perpanjangan otomatis nonaktif">Tidak</span>
                                                @endif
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
    </div>

    <div class="row">
        <div class="col-xl-6 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-600"><i data-feather="alert-triangle" class="me-1 text-warning"></i> Tunnel Akan Berakhir</span>
                    <span class="badge rounded-pill bg-warning-soft text-warning">{{ $expiringTunnels->count() }}</span>
                </div>
                <div class="card-body p-0">
                    @if ($expiringTunnels->isEmpty())
                        <x-empty-state icon="check-circle" title="Semua aman"
                            text="Tidak ada tunnel yang segera berakhir dalam 7 hari ke depan." compact />
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover app-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Pemilik</th>
                                        <th>Expired</th>
                                        <th>Sisa</th>
                                        <th>Perpanjang Otomatis</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($expiringTunnels as $item)
                                        <tr>
                                            <td class="fw-600">{{ $item->username }}</td>
                                            <td class="small">{{ $item->user->name ?? '-' }}</td>
                                            <td class="small">{{ $item->expired?->format('d M Y H:i') }}</td>
                                            <td><span class="badge rounded-pill {{ $item->expiryBadgeClass() }}">{{ $item->expiryLabel() }}</span></td>
                                            <td>
                                                @if ($item->isAutoRenew())
                                                    <span class="badge bg-info-soft text-info" title="Perpanjangan otomatis aktif"><i data-feather="refresh-cw" class="me-1"></i>Ya</span>
                                                @else
                                                    <span class="badge bg-light text-gray-600" title="Perpanjangan otomatis nonaktif">Tidak</span>
                                                @endif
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

        <div class="col-xl-6 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-600"><i data-feather="file-text" class="me-1 text-primary"></i> Transaksi Terbaru</span>
                    <a class="small fw-600" href="{{ route('admin.transactions') }}">Lihat semua</a>
                </div>
                <div class="card-body p-0">
                    @if ($recentInvoices->isEmpty())
                        <x-empty-state icon="file-text" title="Belum ada transaksi" compact />
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover app-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Pengguna</th>
                                        <th>Deskripsi</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentInvoices as $invoice)
                                        <tr>
                                            <td class="small fw-600">{{ $invoice->reference }}</td>
                                            <td class="small">{{ $invoice->user->name ?? '-' }}</td>
                                            <td class="small">
                                                {{ $invoice->descriptionLabel() }}
                                                @if ($invoice->isRenewal())
                                                    <span class="badge bg-info-soft text-info ms-1">Perpanjangan</span>
                                                @endif
                                            </td>
                                            <td><span class="badge rounded-pill {{ $invoice->statusBadgeClass() }}">{{ strtolower($invoice->status) }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('script')
        <script src="{{ asset('assets/vendor/chartjs/Chart.min.js') }}"></script>
        <script>
            (function () {
                var registrations = @json($monthlyRegistrations);
                var finance = @json($monthlyFinance);
                var financeLabels = finance.map(function (item) { return item.label; });

                var ctx = document.getElementById('chartRegistrations');
                if (ctx && window.Chart) {
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: registrations.map(function (item) { return item.label; }),
                            datasets: [{
                                label: 'Pengguna Baru',
                                backgroundColor: 'rgba(0, 97, 242, 0.6)',
                                hoverBackgroundColor: 'rgba(0, 97, 242, 0.85)',
                                borderColor: '#0061f2',
                                borderWidth: 1,
                                data: registrations.map(function (item) { return item.count; })
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            legend: { display: false },
                            scales: { yAxes: [{ ticks: { beginAtZero: true, precision: 0 } }] }
                        }
                    });
                }

                var financeCtx = document.getElementById('chartFinance');
                if (financeCtx && window.Chart) {
                    new Chart(financeCtx, {
                        type: 'bar',
                        data: {
                            labels: financeLabels,
                            datasets: [
                                {
                                    label: 'Topup',
                                    backgroundColor: 'rgba(0, 172, 105, 0.7)',
                                    hoverBackgroundColor: 'rgba(0, 172, 105, 0.9)',
                                    data: finance.map(function (item) { return item.topup; })
                                },
                                {
                                    label: 'Penjualan',
                                    backgroundColor: 'rgba(232, 21, 0, 0.7)',
                                    hoverBackgroundColor: 'rgba(232, 21, 0, 0.9)',
                                    data: finance.map(function (item) { return item.sales; })
                                },
                                {
                                    label: 'Tunnel Baru',
                                    type: 'line',
                                    fill: false,
                                    borderColor: '#0061f2',
                                    backgroundColor: '#0061f2',
                                    pointBackgroundColor: '#0061f2',
                                    pointRadius: 3,
                                    borderWidth: 2,
                                    yAxisID: 'y-axis-2',
                                    data: finance.map(function (item) { return item.tunnels; })
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            tooltips: {
                                mode: 'index',
                                intersect: false,
                                callbacks: {
                                    label: function (tooltipItem, data) {
                                        var label = data.datasets[tooltipItem.datasetIndex].label || '';
                                        var value = tooltipItem.yLabel;
                                        if (tooltipItem.datasetIndex === 2) {
                                            return ' ' + label + ': ' + value + ' tunnel';
                                        }
                                        return ' ' + label + ': Rp. ' + Number(value).toLocaleString('id-ID');
                                    }
                                }
                            },
                            scales: {
                                yAxes: [
                                    {
                                        id: 'y-axis-1',
                                        position: 'left',
                                        ticks: {
                                            beginAtZero: true,
                                            callback: function (value) { return 'Rp ' + Number(value).toLocaleString('id-ID'); }
                                        }
                                    },
                                    {
                                        id: 'y-axis-2',
                                        position: 'right',
                                        gridLines: { drawOnChartArea: false },
                                        ticks: { beginAtZero: true, precision: 0 }
                                    }
                                ]
                            }
                        }
                    });
                }

                var statusCtx = document.getElementById('chartTunnelStatus');
                if (statusCtx && window.Chart) {
                    new Chart(statusCtx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Aktif', 'Nonaktif', 'Kedaluwarsa'],
                            datasets: [{
                                data: [
                                    {{ $stats['tunnels_active'] }},
                                    {{ $stats['tunnels_nonaktif'] }},
                                    {{ $stats['tunnels_expired'] }}
                                ],
                                backgroundColor: ['#00ac69', '#f4a100', '#e81500'],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutoutPercentage: 68,
                            legend: { display: false },
                            tooltips: { callbacks: { label: function (tooltipItem, data) { return ' ' + data.labels[tooltipItem.index] + ': ' + data.datasets[0].data[tooltipItem.index]; } } }
                        }
                    });
                }

                var invoiceCtx = document.getElementById('chartInvoiceStatus');
                if (invoiceCtx && window.Chart) {
                    new Chart(invoiceCtx, {
                        type: 'doughnut',
                        data: {
                            labels: ['PAID', 'UNPAID', 'EXPIRED'],
                            datasets: [{
                                data: [
                                    {{ $stats['invoices_paid'] }},
                                    {{ $stats['invoices_unpaid'] }},
                                    {{ $stats['invoices_expired'] }}
                                ],
                                backgroundColor: ['#00ac69', '#f4a100', '#e81500'],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutoutPercentage: 68,
                            legend: { display: false },
                            tooltips: { callbacks: { label: function (tooltipItem, data) { return ' ' + data.labels[tooltipItem.index] + ': ' + data.datasets[0].data[tooltipItem.index]; } } }
                        }
                    });
                }
            })();
        </script>
    @endpush
</x-app-layout>
