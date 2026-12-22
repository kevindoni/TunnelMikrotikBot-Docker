<x-app-layout title="Daftar Tunnel" icon="server">
    <x-slot name="header">
        <x-page-header title="Daftar Tunnel Anda" icon="list"
            :subtitle="$summary['total'] . ' tunnel terdaftar · ' . $summary['aktif'] . ' aktif' . ($summary['expiring'] > 0 ? ' · ' . $summary['expiring'] . ' segera berakhir' : '')"
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Daftar Tunnel', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('tunnels.export', array_filter(['status' => $status, 'q' => $search])) }}">
                    <i data-feather="download" class="me-1"></i> Ekspor CSV
                </a>
                <a class="btn btn-light text-primary" href="{{ route('tunnels.monitoring') }}">
                    <i data-feather="activity" class="me-1"></i> Monitoring
                </a>
                <a class="btn btn-primary" href="{{ route('tunnels.create') }}">
                    <i data-feather="plus-circle" class="me-1"></i> Buat Tunnel
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="row">
        <x-stat-card label="Total Tunnel" :value="$summary['total']" icon="layers" color="primary" href="{{ route('tunnels.index') }}" link-text="Semua tunnel" />
        <x-stat-card label="Tunnel Aktif" :value="$summary['aktif']" icon="check-circle" color="success" href="{{ route('tunnels.index', ['status' => 'aktif']) }}" link-text="Filter aktif" />
        <x-stat-card label="Akan Berakhir (7 Hari)" :value="$summary['expiring']" icon="clock" color="warning" href="{{ route('tunnels.monitoring') }}" link-text="Lihat monitoring" />
        <x-stat-card label="Kedaluwarsa" :value="$summary['expired']" icon="alert-triangle" color="danger" href="{{ route('tunnels.index', ['status' => 'expired']) }}" link-text="Filter expired" />
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <span class="fw-600"><i data-feather="list" class="me-1 text-primary"></i> Daftar Tunnels
                    <span class="badge bg-primary-soft text-primary ms-1">{{ $tunnels->total() }}</span>
                </span>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('tunnels.export', array_filter(['status' => $status, 'q' => $search])) }}"
                        title="Ekspor daftar tunnel sesuai filter aktif ke CSV">
                        <i data-feather="download" class="me-1"></i> Ekspor CSV
                    </a>
                    <form action="{{ route('tunnels.index') }}" method="GET" class="app-toolbar">
                        <input class="form-control form-control-sm app-search-input" type="search" name="q" value="{{ $search }}"
                            placeholder="Cari username / server..." aria-label="Cari tunnel" />
                        @if ($status)
                            <input type="hidden" name="status" value="{{ $status }}" />
                        @endif
                        <button class="btn btn-sm btn-primary" type="submit"><i data-feather="search" class="me-1"></i> Cari</button>
                        @if ($search !== '' || $status)
                            <a class="btn btn-sm btn-light" href="{{ route('tunnels.index') }}">Reset</a>
                        @endif
                    </form>
                </div>
            </div>
            <div class="app-chip-group mt-3" role="group" aria-label="Filter status tunnel">
                <a class="app-chip {{ ! $status ? 'active' : '' }}" href="{{ route('tunnels.index', array_filter(['q' => $search])) }}"
                    @if (! $status) aria-pressed="true" @endif>
                    Semua <span class="badge bg-light text-gray-700">{{ $summary['total'] }}</span>
                </a>
                <a class="app-chip {{ $status === 'aktif' ? 'active' : '' }}" href="{{ route('tunnels.index', array_filter(['status' => 'aktif', 'q' => $search])) }}"
                    @if ($status === 'aktif') aria-pressed="true" @endif>
                    Aktif <span class="badge bg-success-soft text-success">{{ $summary['aktif'] }}</span>
                </a>
                <a class="app-chip {{ $status === 'nonaktif' ? 'active' : '' }}" href="{{ route('tunnels.index', array_filter(['status' => 'nonaktif', 'q' => $search])) }}"
                    @if ($status === 'nonaktif') aria-pressed="true" @endif>
                    Nonaktif
                </a>
                <a class="app-chip {{ $status === 'expired' ? 'active' : '' }}" href="{{ route('tunnels.index', array_filter(['status' => 'expired', 'q' => $search])) }}"
                    @if ($status === 'expired') aria-pressed="true" @endif>
                    Expired <span class="badge bg-danger-soft text-danger">{{ $summary['expired'] }}</span>
                </a>
            </div>
        </div>
        <div class="card-body p-0">
            @if ($tunnels->isEmpty())
                <x-empty-state icon="server"
                    :title="$search !== '' || $status ? 'Tidak ada tunnel yang cocok' : 'Belum ada tunnel'"
                    :text="$search !== '' || $status ? 'Coba ubah kata kunci atau reset filter untuk melihat semua tunnel.' : 'Buat tunnel pertama Anda untuk mulai menggunakan layanan VPN MikroTik.'">
                    @if ($search !== '' || $status)
                        <a class="btn btn-sm btn-light text-primary" href="{{ route('tunnels.index') }}">Reset Filter</a>
                    @else
                        <a class="btn btn-sm btn-primary" href="{{ route('tunnels.create') }}">
                            <i data-feather="plus" class="me-1"></i> Buat Tunnel Pertama
                        </a>
                    @endif
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table table-hover app-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Username</th>
                                <th>Password</th>
                                <th>Remote API</th>
                                <th>Status</th>
                                <th>Expired</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tunnels as $tunnel)
                                <tr>
                                    <td class="small text-gray-500">{{ $tunnels->firstItem() + $loop->index }}</td>
                                    <td>
                                        <div class="fw-600">{{ $tunnel->username }}</div>
                                        <div class="small text-gray-500">{{ $tunnel->server }}</div>
                                        <span class="badge bg-blue-soft text-blue mt-1" title="Paket / PPP profile">{{ $tunnel->packageLabel() }}</span>
                                        <span class="badge bg-success-soft text-success mt-1" title="Protokol VPN">{{ $tunnel->protocolLabel() }}</span>
                                        @if ($tunnel->isAutoRenew())
                                            <span class="badge bg-info-soft text-info mt-1" title="Perpanjangan otomatis aktif">
                                                <i data-feather="refresh-cw" class="me-1"></i>Otomatis
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-gray-600" title="Password disembunyikan">
                                            <i data-feather="lock" class="me-1"></i> Tersembunyi
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-orange-soft text-orange">{{ $tunnel->url }}:{{ $tunnel->api }}</span>
                                        <i data-feather="repeat" class="mx-1 text-gray-400"></i>
                                        <span class="badge bg-teal-soft text-teal">{{ $tunnel->to_ports_api }}</span>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill {{ $tunnel->statusBadgeClass() }}">
                                            {{ $tunnel->statusLabel() }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill {{ $tunnel->expiryBadgeClass() }}">
                                            {{ $tunnel->expiryLabel() }}
                                        </span>
                                        <div class="small text-gray-500">{{ $tunnel->expired?->format('d M Y') ?? '-' }}</div>
                                    </td>
                                    <td class="text-end">
                                        <a class="btn btn-sm btn-icon btn-transparent-dark" title="Detail tunnel"
                                            aria-label="Detail tunnel {{ $tunnel->username }}"
                                            href="{{ route('tunnels.show', $tunnel->username) }}">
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
        @if ($tunnels->hasPages())
            <div class="card-footer">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="small text-gray-500">
                        Menampilkan {{ $tunnels->firstItem() }}–{{ $tunnels->lastItem() }} dari {{ $tunnels->total() }} tunnel
                    </div>
                    {{ $tunnels->links() }}
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
