<x-app-layout title="Pencarian" icon="search">
    <x-slot name="header">
        <x-page-header title="Pencarian" icon="search"
            :subtitle="$term !== '' ? 'Hasil untuk “' . $term . '”' : 'Masukkan kata kunci untuk mencari tunnel, invoice, atau pengguna.'"
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Pencarian', 'url' => null]]" />
    </x-slot>

    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <form action="{{ route('search') }}" method="GET" class="d-flex flex-column flex-sm-row gap-2">
                <div class="input-group">
                    <span class="input-group-text"><i data-feather="search"></i></span>
                    <input class="form-control" type="search" name="q" value="{{ $term }}"
                        placeholder="Cari username tunnel, invoice, jenis transaksi, server, atau pengguna..." aria-label="Kata kunci" />
                </div>
                <button class="btn btn-primary flex-shrink-0" type="submit">
                    <i data-feather="search" class="me-1"></i> Cari
                </button>
            </form>
        </div>
    </div>

    @if ($term !== '')
        @php
            $hasAny = $tunnels->count() + $invoices->count() + (is_iterable($users) ? collect($users)->count() : 0) > 0;
        @endphp

        @if (! $hasAny)
            <x-empty-state icon="search" title="Tidak ada hasil ditemukan"
                text="Tidak ada tunnel, invoice, atau pengguna yang cocok dengan “{{ $term }}”. Coba kata kunci lain." />
        @endif

        <div class="card mb-4 shadow-sm">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span class="fw-600"><i data-feather="server" class="me-1 text-primary"></i> Tunnel</span>
                <span class="badge rounded-pill bg-primary-soft text-primary">{{ $tunnels->count() }}</span>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($tunnels as $tunnel)
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                        href="{{ route('tunnels.show', $tunnel->username) }}">
                        <div class="min-w-0">
                            <div class="fw-600">{{ $tunnel->username }}</div>
                            <div class="small text-gray-500 text-truncate">{{ $tunnel->server }} &middot; {{ $tunnel->url }}:{{ $tunnel->api }}</div>
                        </div>
                        <span class="badge rounded-pill {{ $tunnel->statusBadgeClass() }} flex-shrink-0 ms-2">{{ $tunnel->statusLabel() }}</span>
                    </a>
                @empty
                    <div class="list-group-item text-gray-500 small">Tidak ada tunnel yang cocok.</div>
                @endforelse
            </div>
        </div>

        <div class="card mb-4 shadow-sm">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span class="fw-600"><i data-feather="file-text" class="me-1 text-primary"></i> Invoice</span>
                <span class="badge rounded-pill bg-primary-soft text-primary">{{ $invoices->count() }}</span>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($invoices as $invoice)
                    <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="fw-600">{{ $invoice->reference }}</div>
                            <div class="small text-gray-500">{{ $invoice->descriptionLabel() }} &middot; {{ $invoice->created_at->format('d M Y H:i') }}</div>
                        </div>
                        <div class="text-end">
                            <span class="badge rounded-pill {{ $invoice->statusBadgeClass() }}">{{ strtolower($invoice->status) }}</span>
                            <div class="small mt-1 fw-600 {{ $invoice->signedAmount() < 0 ? 'text-danger' : 'text-success' }}">
                                {{ $invoice->signedAmount() < 0 ? '-' : '+' }} Rp. {{ formatRupiah(abs($invoice->signedAmount())) }}
                            </div>
                            @if ($invoice->isTopup())
                                <a class="small fw-600" href="{{ route('topup.show', $invoice->reference) }}">Detail invoice</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-gray-500 small">Tidak ada invoice yang cocok.</div>
                @endforelse
            </div>
        </div>

        @if (is_iterable($users))
            <div class="card mb-4 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-600"><i data-feather="users" class="me-1 text-primary"></i> Pengguna</span>
                    <span class="badge rounded-pill bg-primary-soft text-primary">{{ collect($users)->count() }}</span>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($users as $userItem)
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="app-avatar">{{ mb_substr($userItem->name, 0, 1) }}</span>
                                <div class="min-w-0">
                                    <div class="fw-600">{{ $userItem->name }}</div>
                                    <div class="small text-gray-500 text-truncate">{{ $userItem->email }} &middot; {{ $userItem->phone }}</div>
                                </div>
                            </div>
                            <span class="badge rounded-pill bg-primary-soft text-primary flex-shrink-0 ms-2">{{ $userItem->roleLabel() }}</span>
                        </div>
                    @empty
                        <div class="list-group-item text-gray-500 small">Tidak ada pengguna yang cocok.</div>
                    @endforelse
                </div>
            </div>
        @endif
    @endif
</x-app-layout>
