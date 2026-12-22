<x-app-layout title="Riwayat Transaksi" icon="file-text">
    <x-slot name="header">
        <x-page-header title="Riwayat Transaksi" icon="list"
            subtitle="Semua topup saldo, pembelian, dan perpanjangan layanan tunnel Anda."
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Riwayat Transaksi', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('topup.export', array_filter(['status' => $statusFilter ? strtoupper((string) $statusFilter) : null, 'q' => $search])) }}">
                    <i data-feather="download" class="me-1"></i> Ekspor CSV
                </a>
                <a class="btn btn-primary" href="{{ route('topup.create') }}">
                    <i data-feather="plus-circle" class="me-1"></i> Topup Saldo
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="row">
        <x-stat-card label="Saldo Saat Ini" :value="'Rp. ' . $saldo" icon="credit-card" color="primary" href="{{ route('topup.create') }}" link-text="Topup saldo" />
        <x-stat-card label="Total Pemasukan" :value="'Rp. ' . formatRupiah($totals['in']) " icon="arrow-down-circle" color="success" />
        <x-stat-card label="Total Pengeluaran" :value="'Rp. ' . formatRupiah(abs($totals['out']))" icon="arrow-up-circle" color="danger" />
        <x-stat-card label="Total Transaksi" :value="$invoices->total()" icon="list" color="info" hint="Seluruh riwayat transaksi" />
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <span class="fw-600"><i data-feather="file-text" class="me-1 text-primary"></i> Transaksi
                    <span class="badge bg-primary-soft text-primary ms-1">{{ $invoices->total() }}</span>
                </span>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a class="btn btn-sm btn-outline-secondary"
                        href="{{ route('topup.export', array_filter(['status' => $statusFilter ? strtoupper((string) $statusFilter) : null, 'q' => $search])) }}"
                        title="Ekspor riwayat transaksi sesuai filter aktif ke CSV">
                        <i data-feather="download" class="me-1"></i> Ekspor CSV
                    </a>
                    <form action="{{ route('topup.history') }}" method="GET" class="app-toolbar">
                        <input class="form-control form-control-sm app-search-input" type="search" name="q" value="{{ $search }}"
                            placeholder="Cari invoice, metode, atau jenis transaksi..." aria-label="Cari transaksi" />
                        @if ($statusFilter)
                            <input type="hidden" name="status" value="{{ strtoupper((string) $statusFilter) }}" />
                        @endif
                        <button class="btn btn-sm btn-primary" type="submit"><i data-feather="search" class="me-1"></i> Cari</button>
                        @if ($search !== '' || $statusFilter)
                            <a class="btn btn-sm btn-light" href="{{ route('topup.history') }}">Reset</a>
                        @endif
                    </form>
                </div>
            </div>
            <div class="app-chip-group mt-3" role="group" aria-label="Filter status transaksi">
                <a class="app-chip {{ ! $statusFilter ? 'active' : '' }}" href="{{ route('topup.history', array_filter(['q' => $search])) }}"
                    @if (! $statusFilter) aria-pressed="true" @endif>Semua</a>
                <a class="app-chip {{ strtoupper((string) $statusFilter) === 'PAID' ? 'active' : '' }}"
                    href="{{ route('topup.history', array_filter(['status' => 'PAID', 'q' => $search])) }}"
                    @if (strtoupper((string) $statusFilter) === 'PAID') aria-pressed="true" @endif>PAID</a>
                <a class="app-chip {{ strtoupper((string) $statusFilter) === 'UNPAID' ? 'active' : '' }}"
                    href="{{ route('topup.history', array_filter(['status' => 'UNPAID', 'q' => $search])) }}"
                    @if (strtoupper((string) $statusFilter) === 'UNPAID') aria-pressed="true" @endif>UNPAID</a>
                <a class="app-chip {{ strtoupper((string) $statusFilter) === 'EXPIRED' ? 'active' : '' }}"
                    href="{{ route('topup.history', array_filter(['status' => 'EXPIRED', 'q' => $search])) }}"
                    @if (strtoupper((string) $statusFilter) === 'EXPIRED') aria-pressed="true" @endif>EXPIRED</a>
            </div>
        </div>
        <div class="card-body p-0">
            @if ($invoices->isEmpty())
                <x-empty-state icon="file-text"
                    :title="$search !== '' || $statusFilter ? 'Tidak ada transaksi yang cocok' : 'Belum ada transaksi'"
                    :text="$search !== '' || $statusFilter ? 'Coba ubah kata kunci atau reset filter untuk melihat semua transaksi.' : 'Transaksi topup, pembelian, dan perpanjangan tunnel Anda akan muncul di sini.'">
                    @if ($search !== '' || $statusFilter)
                        <a class="btn btn-sm btn-light text-primary" href="{{ route('topup.history') }}">Reset Filter</a>
                    @else
                        <a class="btn btn-sm btn-primary" href="{{ route('topup.create') }}">Topup Saldo</a>
                    @endif
                </x-empty-state>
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
            <div class="card-footer">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="small text-gray-500">
                        Menampilkan {{ $invoices->firstItem() }}–{{ $invoices->lastItem() }} dari {{ $invoices->total() }} transaksi
                    </div>
                    {{ $invoices->links() }}
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
