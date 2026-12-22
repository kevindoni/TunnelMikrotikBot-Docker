<x-app-layout title="Semua Transaksi" icon="file-text">
    <x-slot name="header">
        <x-page-header title="Semua Transaksi" icon="file-text"
            :subtitle="'Seluruh invoice topup, pembelian, dan perpanjangan tunnel pengguna · ' . $summary['total'] . ' transaksi'"
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Administrasi', 'url' => route('admin.dashboard')], ['label' => 'Semua Transaksi', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('admin.transactions.export', array_filter(['status' => $status ? strtoupper((string) $status) : null, 'q' => $search])) }}">
                    <i data-feather="download" class="me-1"></i> Ekspor CSV
                </a>
                <a class="btn btn-light text-primary" href="{{ route('admin.dashboard') }}">
                    <i data-feather="arrow-left" class="me-1"></i> Dashboard Admin
                </a>
                <a class="btn btn-primary" href="{{ route('admin.tunnels') }}">
                    <i data-feather="server" class="me-1"></i> Semua Tunnel
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="row">
        <x-stat-card label="Total Transaksi" :value="$summary['total']" icon="file-text" color="primary"
            :href="route('admin.transactions')" link-text="Semua transaksi"
            :hint="$summary['paid'] . ' lunas · ' . $summary['unpaid'] . ' belum lunas · ' . $summary['expired'] . ' kedaluwarsa'" />
        <x-stat-card label="Lunas" :value="$summary['paid']" icon="check-circle" color="success"
            :href="route('admin.transactions', ['status' => 'PAID'])" link-text="Filter PAID" />
        <x-stat-card label="Belum Lunas" :value="$summary['unpaid']" icon="clock" color="warning"
            :href="route('admin.transactions', ['status' => 'UNPAID'])" link-text="Filter UNPAID" />
        <x-stat-card label="Kedaluwarsa" :value="$summary['expired']" icon="alert-triangle" color="danger"
            :href="route('admin.transactions', ['status' => 'EXPIRED'])" link-text="Filter EXPIRED" />
    </div>

    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card border-start-lg border-start-success shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="text-success small fw-600 text-uppercase letter-spacing mb-1">Total Topup Lunas</div>
                        <div class="h4 mb-0">Rp. {{ formatRupiah($summary['topup_paid']) }}</div>
                        <div class="small text-gray-500 mt-1">Pemasukan saldo dari pengguna.</div>
                    </div>
                    <div class="icon-stack bg-success-soft text-success"><i data-feather="arrow-down-circle"></i></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-4">
            <div class="card border-start-lg border-start-danger shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="text-danger small fw-600 text-uppercase letter-spacing mb-1">Total Penjualan Tunnel</div>
                        <div class="h4 mb-0">Rp. {{ formatRupiah(abs($summary['tunnel_sales'])) }}</div>
                        <div class="small text-gray-500 mt-1">
                            Pembelian Rp. {{ formatRupiah(abs($summary['purchase_sales'])) }} ({{ $summary['purchase_count'] }})
                            · Perpanjangan Rp. {{ formatRupiah(abs($summary['renewal_sales'])) }} ({{ $summary['renewal_count'] }})
                        </div>
                    </div>
                    <div class="icon-stack bg-danger-soft text-danger"><i data-feather="arrow-up-circle"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <span class="fw-600"><i data-feather="file-text" class="me-1 text-primary"></i> Data Transaksi
                    <span class="badge bg-primary-soft text-primary ms-1">{{ $invoices->total() }}</span>
                </span>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a class="btn btn-sm btn-outline-secondary"
                        href="{{ route('admin.transactions.export', array_filter(['status' => $status ? strtoupper((string) $status) : null, 'q' => $search])) }}"
                        title="Ekspor transaksi sesuai filter aktif ke CSV">
                        <i data-feather="download" class="me-1"></i> Ekspor CSV
                    </a>
                    <form action="{{ route('admin.transactions') }}" method="GET" class="app-toolbar">
                        <input class="form-control form-control-sm app-search-input" type="search" name="q" value="{{ $search }}"
                            placeholder="Cari invoice / pengguna / metode / jenis..." aria-label="Cari transaksi" />
                        @if ($status)
                            <input type="hidden" name="status" value="{{ strtoupper((string) $status) }}" />
                        @endif
                        <button class="btn btn-sm btn-primary" type="submit"><i data-feather="search" class="me-1"></i> Cari</button>
                        @if ($search !== '' || $status)
                            <a class="btn btn-sm btn-light" href="{{ route('admin.transactions') }}">Reset</a>
                        @endif
                    </form>
                </div>
            </div>
            <div class="app-chip-group mt-3" role="group" aria-label="Filter status transaksi">
                <a class="app-chip {{ ! $status ? 'active' : '' }}" href="{{ route('admin.transactions', array_filter(['q' => $search])) }}"
                    @if (! $status) aria-pressed="true" @endif>Semua <span class="badge bg-light text-gray-700">{{ $summary['total'] }}</span></a>
                <a class="app-chip {{ strtoupper((string) $status) === 'PAID' ? 'active' : '' }}"
                    href="{{ route('admin.transactions', array_filter(['status' => 'PAID', 'q' => $search])) }}"
                    @if (strtoupper((string) $status) === 'PAID') aria-pressed="true" @endif>PAID <span class="badge bg-success-soft text-success">{{ $summary['paid'] }}</span></a>
                <a class="app-chip {{ strtoupper((string) $status) === 'UNPAID' ? 'active' : '' }}"
                    href="{{ route('admin.transactions', array_filter(['status' => 'UNPAID', 'q' => $search])) }}"
                    @if (strtoupper((string) $status) === 'UNPAID') aria-pressed="true" @endif>UNPAID <span class="badge bg-warning-soft text-warning">{{ $summary['unpaid'] }}</span></a>
                <a class="app-chip {{ strtoupper((string) $status) === 'EXPIRED' ? 'active' : '' }}"
                    href="{{ route('admin.transactions', array_filter(['status' => 'EXPIRED', 'q' => $search])) }}"
                    @if (strtoupper((string) $status) === 'EXPIRED') aria-pressed="true" @endif>EXPIRED <span class="badge bg-danger-soft text-danger">{{ $summary['expired'] }}</span></a>
            </div>
        </div>
        <div class="card-body p-0">
            @if ($invoices->isEmpty())
                <x-empty-state icon="file-text"
                    :title="$search !== '' || $status ? 'Tidak ada transaksi yang cocok' : 'Belum ada transaksi'"
                    :text="$search !== '' || $status ? 'Coba ubah filter status atau kata kunci pencarian.' : 'Transaksi topup, pembelian, dan perpanjangan tunnel pengguna akan muncul di sini.'">
                    @if ($search !== '' || $status)
                        <a class="btn btn-sm btn-light text-primary" href="{{ route('admin.transactions') }}">Reset Filter</a>
                    @endif
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table table-hover app-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Invoice</th>
                                <th>Pengguna</th>
                                <th>Deskripsi</th>
                                <th>Metode</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoices as $invoice)
                                <tr>
                                    <td class="small text-gray-500">{{ $invoices->firstItem() + $loop->index }}</td>
                                    <td class="small">
                                        <div class="fw-600">{{ $invoice->reference }}</div>
                                        <div class="text-gray-500">{{ $invoice->merchant_ref }}</div>
                                    </td>
                                    <td class="small">
                                        <div class="fw-600">{{ $invoice->user->name ?? '-' }}</div>
                                        <div class="text-gray-500">{{ $invoice->user->email ?? '-' }}</div>
                                    </td>
                                    <td class="small">
                                        {{ $invoice->descriptionLabel() }}
                                        @if ($invoice->isTopup())
                                            <span class="badge bg-info-soft text-info ms-1">Topup</span>
                                        @elseif ($invoice->isRenewal())
                                            <span class="badge bg-info-soft text-info ms-1">Perpanjangan</span>
                                        @else
                                            <span class="badge bg-light text-gray-600 ms-1">Tunnel</span>
                                        @endif
                                    </td>
                                    <td class="small">{{ $invoice->method ?? '-' }}</td>
                                    <td class="small fw-600 {{ $invoice->signedAmount() < 0 ? 'text-danger' : 'text-success' }}">
                                        {{ $invoice->signedAmount() < 0 ? '-' : '+' }} Rp. {{ formatRupiah(abs($invoice->signedAmount())) }}
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill {{ $invoice->statusBadgeClass() }}">{{ strtolower($invoice->status) }}</span>
                                    </td>
                                    <td class="small">
                                        {{ $invoice->created_at->format('d M Y H:i') }}
                                        @if ($invoice->paid_at)
                                            <div class="text-gray-500">Lunas {{ $invoice->paid_at->format('d M Y H:i') }}</div>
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
            <div class="card-footer">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="small text-gray-500">
                        Menampilkan {{ $invoices->firstItem() }}-{{ $invoices->lastItem() }} dari {{ $invoices->total() }} transaksi
                    </div>
                    {{ $invoices->links() }}
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
