<x-app-layout title="Semua Tunnel" icon="server">
    <x-slot name="header">
        <x-page-header title="Semua Tunnel" icon="server"
            :subtitle="'Seluruh tunnel milik pengguna terdaftar · ' . $summary['total'] . ' tunnel'"
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Administrasi', 'url' => route('admin.dashboard')], ['label' => 'Semua Tunnel', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('admin.tunnels.export', array_filter(['status' => $status, 'q' => $search])) }}">
                    <i data-feather="download" class="me-1"></i> Ekspor CSV
                </a>
                <a class="btn btn-light text-primary" href="{{ route('admin.dashboard') }}">
                    <i data-feather="arrow-left" class="me-1"></i> Dashboard Admin
                </a>
                <a class="btn btn-primary" href="{{ route('users.index') }}">
                    <i data-feather="users" class="me-1"></i> Manajemen User
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="row">
        <x-stat-card label="Total Tunnel" :value="$summary['total']" icon="layers" color="primary"
            :href="route('admin.tunnels')" link-text="Semua tunnel" />
        <x-stat-card label="Aktif" :value="$summary['aktif']" icon="check-circle" color="success"
            :hint="$summary['expiring'] . ' akan berakhir dalam 7 hari'"
            :href="route('admin.tunnels', ['status' => 'aktif'])" link-text="Filter aktif" />
        <x-stat-card label="Nonaktif" :value="$summary['nonaktif']" icon="pause-circle" color="warning"
            :href="route('admin.tunnels', ['status' => 'nonaktif'])" link-text="Filter nonaktif" />
        <x-stat-card label="Kedaluwarsa" :value="$summary['expired']" icon="alert-triangle" color="danger"
            :href="route('admin.tunnels', ['status' => 'expired'])" link-text="Filter expired" />
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <span class="fw-600"><i data-feather="list" class="me-1 text-primary"></i> Data Tunnel
                    <span class="badge bg-primary-soft text-primary ms-1">{{ $tunnels->total() }}</span>
                </span>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a class="btn btn-sm btn-outline-secondary"
                        href="{{ route('admin.tunnels.export', array_filter(['status' => $status, 'q' => $search])) }}"
                        title="Ekspor data tunnel sesuai filter aktif ke CSV">
                        <i data-feather="download" class="me-1"></i> Ekspor CSV
                    </a>
                    <form action="{{ route('admin.tunnels') }}" method="GET" class="app-toolbar">
                        <select class="form-select form-select-sm" name="status" aria-label="Filter status">
                            <option value="">Semua Status</option>
                            <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="expiring" {{ $status === 'expiring' ? 'selected' : '' }}>Akan Berakhir (7 Hari)</option>
                            <option value="nonaktif" {{ $status === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                            <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Expired</option>
                        </select>
                        <input class="form-control form-control-sm app-search-input" type="search" name="q" value="{{ $search }}"
                            placeholder="Cari username / server / IP..." aria-label="Cari tunnel" />
                        <button class="btn btn-sm btn-primary" type="submit"><i data-feather="filter" class="me-1"></i> Filter</button>
                        @if ($search !== '' || $status)
                            <a class="btn btn-sm btn-light" href="{{ route('admin.tunnels') }}">Reset</a>
                        @endif
                    </form>
                </div>
            </div>
            <div class="app-chip-group mt-3" role="group" aria-label="Filter status tunnel">
                <a class="app-chip {{ ! $status ? 'active' : '' }}" href="{{ route('admin.tunnels', array_filter(['q' => $search])) }}"
                    @if (! $status) aria-pressed="true" @endif>Semua</a>
                <a class="app-chip {{ $status === 'aktif' ? 'active' : '' }}" href="{{ route('admin.tunnels', array_filter(['status' => 'aktif', 'q' => $search])) }}"
                    @if ($status === 'aktif') aria-pressed="true" @endif>Aktif</a>
                <a class="app-chip {{ $status === 'expiring' ? 'active' : '' }}" href="{{ route('admin.tunnels', array_filter(['status' => 'expiring', 'q' => $search])) }}"
                    @if ($status === 'expiring') aria-pressed="true" @endif>
                    Akan Berakhir <span class="badge bg-warning-soft text-warning">{{ $summary['expiring'] }}</span>
                </a>
                <a class="app-chip {{ $status === 'nonaktif' ? 'active' : '' }}" href="{{ route('admin.tunnels', array_filter(['status' => 'nonaktif', 'q' => $search])) }}"
                    @if ($status === 'nonaktif') aria-pressed="true" @endif>Nonaktif</a>
                <a class="app-chip {{ $status === 'expired' ? 'active' : '' }}" href="{{ route('admin.tunnels', array_filter(['status' => 'expired', 'q' => $search])) }}"
                    @if ($status === 'expired') aria-pressed="true" @endif>Expired</a>
            </div>
        </div>
        <div class="card-body p-0">
            @if ($tunnels->isEmpty())
                <x-empty-state icon="server"
                    :title="$search !== '' || $status ? 'Tidak ada tunnel yang cocok' : 'Belum ada tunnel'"
                    :text="$search !== '' || $status ? 'Coba ubah filter status atau kata kunci pencarian.' : 'Tunnel yang dibuat pengguna akan muncul di sini.'">
                    @if ($search !== '' || $status)
                        <a class="btn btn-sm btn-light text-primary" href="{{ route('admin.tunnels') }}">Reset Filter</a>
                    @endif
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table table-hover app-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Username</th>
                                <th>Pemilik</th>
                                <th>Server</th>
                                <th>Port</th>
                                <th>Status</th>
                                <th>Perpanjang Otomatis</th>
                                <th>Expired</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tunnels as $item)
                                <tr>
                                    <td class="small text-gray-500">{{ $tunnels->firstItem() + $loop->index }}</td>
                                    <td class="fw-600">{{ $item->username }}</td>
                                    <td class="small">
                                        <div class="fw-600">{{ $item->user->name ?? '-' }}</div>
                                        <div class="text-gray-500">{{ $item->user->email ?? '-' }}</div>
                                    </td>
                                    <td class="small">{{ $item->server }}<div class="text-gray-500">{{ $item->url }}:{{ $item->api }}</div><span class="badge bg-blue-soft text-blue mt-1">{{ $item->packageLabel() }}</span> <span class="badge bg-success-soft text-success mt-1">{{ $item->protocolLabel() }}</span></td>
                                    <td class="small">
                                        <span class="badge bg-orange-soft text-orange">API {{ $item->to_ports_api }}</span>
                                        <span class="badge bg-teal-soft text-teal">Winbox {{ $item->to_ports_winbox }}</span>
                                        <span class="badge bg-purple-soft text-purple">Web {{ $item->to_ports_web }}</span>
                                    </td>
                                    <td><span class="badge rounded-pill {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span></td>
                                    <td>
                                        @if ($item->isAutoRenew())
                                            <span class="badge bg-info-soft text-info" title="Perpanjangan otomatis aktif"><i data-feather="refresh-cw" class="me-1"></i>Ya</span>
                                        @else
                                            <span class="badge bg-light text-gray-600" title="Perpanjangan otomatis nonaktif">Tidak</span>
                                        @endif
                                    </td>
                                    <td class="small">
                                        {{ $item->expired?->format('d M Y H:i') ?? '-' }}
                                        <div><span class="badge rounded-pill {{ $item->expiryBadgeClass() }}">{{ $item->expiryLabel() }}</span></div>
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
