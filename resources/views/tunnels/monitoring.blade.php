<x-app-layout title="Monitoring Tunnel" icon="activity">
    <x-slot name="header">
        <x-page-header title="Monitoring & Expiry Tunnel" icon="activity"
            subtitle="Pantau status dan tanggal kedaluwarsa seluruh tunnel Anda."
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Daftar Tunnel', 'url' => route('tunnels.index')], ['label' => 'Monitoring', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('tunnels.index') }}">
                    <i data-feather="list" class="me-1"></i> Daftar Tunnel
                </a>
                <a class="btn btn-primary" href="{{ route('tunnels.create') }}">
                    <i data-feather="plus-circle" class="me-1"></i> Buat Tunnel
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    @php
        $aktif = $tunnels->filter(fn ($t) => $t->effectiveStatus() === 'aktif')->count();
        $expired = $tunnels->filter(fn ($t) => $t->isExpired())->count();
        $expiring = $tunnels->filter(fn ($t) => $t->isExpiringSoon())->count();
        $nonaktif = $tunnels->filter(fn ($t) => $t->effectiveStatus() === 'nonaktif')->count();
        $sorted = $tunnels->sortBy(fn ($t) => $t->expired?->timestamp ?? PHP_INT_MAX)->values();
    @endphp

    <div class="row">
        <x-stat-card label="Aktif" :value="$aktif" icon="check-circle" color="success" />
        <x-stat-card label="Segera Berakhir (7 Hari)" :value="$expiring" icon="clock" color="warning" />
        <x-stat-card label="Kedaluwarsa" :value="$expired" icon="alert-triangle" color="danger" />
        <x-stat-card label="Total" :value="$tunnels->count()" icon="layers" color="primary" :hint="$nonaktif . ' nonaktif'" />
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <span class="fw-600"><i data-feather="activity" class="me-1 text-primary"></i> Status Tunnel
                    <span class="small fw-normal text-gray-500 d-block d-sm-inline ms-sm-1">urut berdasarkan expired terdekat</span>
                </span>
                <div class="app-toolbar">
                    <div class="input-group input-group-sm" style="width: 15rem; max-width: 100%;">
                        <span class="input-group-text"><i data-feather="search"></i></span>
                        <input class="form-control" type="search" placeholder="Filter tabel..." data-table-filter="#monitoringTable"
                            data-filter-count=".app-visible-count" aria-label="Filter tabel monitoring" />
                    </div>
                </div>
            </div>
            <div class="app-chip-group mt-3" data-table-status-group="#monitoringTable" role="group" aria-label="Filter status">
                <button type="button" class="app-chip active" data-status-filter="all" aria-pressed="true">Semua <span class="badge bg-light text-gray-700">{{ $tunnels->count() }}</span></button>
                <button type="button" class="app-chip" data-status-filter="aktif" aria-pressed="false">Aktif <span class="badge bg-success-soft text-success">{{ $aktif }}</span></button>
                <button type="button" class="app-chip" data-status-filter="expiring" aria-pressed="false">Segera Berakhir <span class="badge bg-warning-soft text-warning">{{ $expiring }}</span></button>
                <button type="button" class="app-chip" data-status-filter="nonaktif" aria-pressed="false">Nonaktif <span class="badge bg-light text-gray-700">{{ $nonaktif }}</span></button>
                <button type="button" class="app-chip" data-status-filter="expired" aria-pressed="false">Kedaluwarsa <span class="badge bg-danger-soft text-danger">{{ $expired }}</span></button>
            </div>
        </div>
        <div class="card-body p-0">
            @if ($sorted->isEmpty())
                <x-empty-state icon="server" title="Belum ada tunnel untuk dimonitor"
                    text="Tunnel yang Anda buat akan tampil di sini lengkap dengan status dan sisa masa aktifnya.">
                    <a class="btn btn-sm btn-primary" href="{{ route('tunnels.create') }}">
                        <i data-feather="plus" class="me-1"></i> Buat Tunnel
                    </a>
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table table-hover app-table align-middle mb-0" id="monitoringTable">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Server</th>
                                <th>Status</th>
                                <th>Expired</th>
                                <th>Sisa Waktu</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sorted as $item)
                                @php
                                    $rowStatus = $item->isExpired() ? 'expired' : ($item->isExpiringSoon() ? 'expiring' : ($item->effectiveStatus() === 'aktif' ? 'aktif' : 'nonaktif'));
                                @endphp
                                <tr data-status="{{ $rowStatus }}" data-filter-text="{{ strtolower($item->username . ' ' . $item->server . ' ' . $item->statusLabel() . ($item->isAutoRenew() ? ' otomatis' : '')) }}">
                                    <td>
                                        <div class="d-flex flex-wrap align-items-center gap-1">
                                            <span class="fw-600">{{ $item->username }}</span>
                                            @if ($item->isAutoRenew())
                                                <span class="badge bg-info-soft text-info" title="Perpanjangan otomatis aktif">
                                                    <i data-feather="refresh-cw" class="me-1"></i>Otomatis
                                                </span>
                                            @endif
                                        </div>
                                        <div class="small text-gray-500">
                                            @if ($item->isExpiringSoon())
                                                <span class="text-warning fw-600"><i data-feather="clock" class="me-1"></i>Segera berakhir</span>
                                            @elseif ($item->isExpired())
                                                <span class="text-danger fw-600"><i data-feather="alert-triangle" class="me-1"></i>Kedaluwarsa</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="small text-gray-600">{{ $item->server }} - {{ $item->packageLabel() }} - {{ $item->protocolLabel() }}</td>
                                    <td>
                                        <span class="badge rounded-pill {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span>
                                    </td>
                                    <td class="small">{{ $item->expired?->format('d M Y H:i') ?? '-' }}</td>
                                    <td>
                                        <span class="badge rounded-pill {{ $item->expiryBadgeClass() }}">{{ $item->expiryLabel() }}</span>
                                    </td>
                                    <td class="text-end">
                                        <form action="{{ route('tunnels.renew', $item) }}" method="post" class="d-inline"
                                            data-confirm="Perpanjang tunnel {{ $item->username }}? Saldo akan dipotong Rp. {{ formatRupiah(\App\Support\TunnelPackages::priceForProfile($item->profile)) }}."
                                            data-confirm-ok="Ya, Perpanjang">
                                            @csrf
                                            <button class="btn btn-sm btn-success" type="submit" title="Perpanjang tunnel"
                                                aria-label="Perpanjang tunnel {{ $item->username }}">
                                                <i data-feather="refresh-cw" class="me-1"></i> Perpanjang
                                            </button>
                                        </form>
                                        <a class="btn btn-sm btn-icon btn-transparent-dark" title="Detail"
                                            aria-label="Detail tunnel {{ $item->username }}"
                                            href="{{ route('tunnels.show', $item->username) }}">
                                            <i data-feather="arrow-right"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                            <tr data-filter-empty style="display:none;">
                                <td colspan="6">
                                    <div class="app-empty py-4">
                                        <div class="app-empty-title">Tidak ada data yang cocok</div>
                                        <div class="app-empty-text mb-0">Ubah kata kunci atau pilih chip status lain.</div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($sorted->isNotEmpty())
            <div class="card-footer small text-gray-500">
                Menampilkan <span class="app-visible-count">{{ $sorted->count() }}</span> dari {{ $sorted->count() }} tunnel
            </div>
        @endif
    </div>
</x-app-layout>
