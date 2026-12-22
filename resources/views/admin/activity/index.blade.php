<x-app-layout title="Log Aktivitas" icon="clipboard">
    <x-slot name="header">
        <x-page-header title="Log Aktivitas" icon="clipboard"
            subtitle="Jejak audit lokal untuk aktivitas autentikasi, tunnel, transaksi, dan tindakan admin."
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Administrasi', 'url' => route('admin.dashboard')], ['label' => 'Log Aktivitas', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary"
                    href="{{ route('admin.activity.export', array_filter(['category' => $category, 'user' => $userId, 'q' => $search])) }}">
                    <i data-feather="download" class="me-1"></i> Ekspor CSV
                </a>
                <a class="btn btn-light text-primary" href="{{ route('admin.dashboard') }}">
                    <i data-feather="arrow-left" class="me-1"></i> Dashboard Admin
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="row">
        <x-stat-card label="Total Aktivitas" :value="$summary['total']" icon="clipboard" color="primary"
            :href="route('admin.activity')" link-text="Semua log" />
        <x-stat-card label="Aktivitas Hari Ini" :value="$summary['today']" icon="clock" color="success"
            :hint="now()->translatedFormat('d F Y')" />
        <x-stat-card label="Autentikasi" :value="$summary['auth']" icon="log-in" color="info"
            :href="route('admin.activity', ['category' => 'auth'])" link-text="Filter login" />
        <x-stat-card label="Ekspor Data" :value="$summary['export']" icon="download" color="warning"
            :href="route('admin.activity', ['category' => 'export'])" link-text="Filter ekspor" />
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <span class="fw-600"><i data-feather="clipboard" class="me-1 text-primary"></i> Riwayat Aktivitas
                    <span class="badge bg-primary-soft text-primary ms-1">{{ $logs->total() }}</span>
                </span>
                <form action="{{ route('admin.activity') }}" method="GET" class="app-toolbar">
                    @if ($category)
                        <input type="hidden" name="category" value="{{ $category }}" />
                    @endif
                    @if ($userId)
                        <input type="hidden" name="user" value="{{ $userId }}" />
                    @endif
                    <input class="form-control form-control-sm app-search-input" type="search" name="q" value="{{ $search }}"
                        placeholder="Cari deskripsi / aksi / pengguna / IP..." aria-label="Cari log aktivitas" />
                    <button class="btn btn-sm btn-primary" type="submit"><i data-feather="search" class="me-1"></i> Cari</button>
                    @if ($search !== '' || $category || $userId)
                        <a class="btn btn-sm btn-light" href="{{ route('admin.activity') }}">Reset</a>
                    @endif
                </form>
            </div>
            <div class="app-chip-group mt-3" role="group" aria-label="Filter kategori aktivitas">
                <a class="app-chip {{ ! $category ? 'active' : '' }}"
                    href="{{ route('admin.activity', array_filter(['q' => $search, 'user' => $userId])) }}"
                    @if (! $category) aria-pressed="true" @endif>Semua</a>
                @foreach (\App\Models\ActivityLog::CATEGORY_LABELS as $key => $label)
                    <a class="app-chip {{ $category === $key ? 'active' : '' }}"
                        href="{{ route('admin.activity', array_filter(['category' => $key, 'q' => $search, 'user' => $userId])) }}"
                        @if ($category === $key) aria-pressed="true" @endif>
                        {{ $label }}
                        <span class="badge bg-light text-gray-700">{{ $categoryCounts[$key] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>
            @if ($users->isNotEmpty())
                <div class="d-flex flex-wrap align-items-center gap-2 mt-3 small text-gray-500">
                    <i data-feather="user" class="app-icon-xs"></i>
                    <span>Filter pengguna:</span>
                    <a class="app-chip {{ ! $userId ? 'active' : '' }} py-1"
                        href="{{ route('admin.activity', array_filter(['category' => $category, 'q' => $search])) }}"
                        @if (! $userId) aria-pressed="true" @endif>Semua pengguna</a>
                    @foreach ($users->take(8) as $logUser)
                        <a class="app-chip {{ (string) $userId === (string) $logUser->id ? 'active' : '' }} py-1"
                            href="{{ route('admin.activity', array_filter(['category' => $category, 'q' => $search, 'user' => $logUser->id])) }}"
                            @if ((string) $userId === (string) $logUser->id) aria-pressed="true" @endif>
                            {{ $logUser->name }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="card-body p-0">
            @if ($logs->isEmpty())
                <x-empty-state icon="clipboard"
                    :title="$search !== '' || $category || $userId ? 'Tidak ada aktivitas yang cocok' : 'Belum ada aktivitas tercatat'"
                    :text="$search !== '' || $category || $userId ? 'Coba ubah kategori atau reset filter untuk melihat semua log.' : 'Aktivitas pengguna seperti login, pembuatan tunnel, dan ekspor data akan tercatat otomatis di sini.'">
                    @if ($search !== '' || $category || $userId)
                        <a class="btn btn-sm btn-light text-primary" href="{{ route('admin.activity') }}">Reset Filter</a>
                    @endif
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table table-hover app-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Pengguna</th>
                                <th>Kategori</th>
                                <th>Aktivitas</th>
                                <th>Detail</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="small">
                                        <div class="fw-600">{{ $log->created_at->format('d M Y') }}</div>
                                        <div class="text-gray-500">{{ $log->created_at->format('H:i:s') }}</div>
                                    </td>
                                    <td class="small">
                                        @if ($log->user)
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="app-avatar">{{ mb_substr($log->user->name, 0, 1) }}</span>
                                                <div class="min-w-0">
                                                    <div class="fw-600">{{ $log->user->name }}</div>
                                                    <div class="text-gray-500">{{ $log->user->email }}</div>
                                                </div>
                                            </div>
                                        @else
                                            <span class="badge bg-light text-gray-600">Sistem / tamu</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill {{ $log->categoryBadgeClass() }}">
                                            <i data-feather="{{ $log->categoryIcon() }}" class="app-badge-icon me-1"></i>
                                            {{ $log->categoryLabel() }}
                                        </span>
                                    </td>
                                    <td class="small">
                                        <div class="fw-600">{{ $log->description }}</div>
                                        <code class="text-gray-500">{{ $log->action }}</code>
                                        @if ($log->subjectLabel())
                                            <div class="text-gray-500">{{ $log->subjectLabel() }}</div>
                                        @endif
                                    </td>
                                    <td class="small text-gray-600">
                                        {{ $log->metaSummary() ?? '-' }}
                                    </td>
                                    <td class="small text-gray-500">{{ $log->ip_address ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($logs->hasPages())
            <div class="card-footer">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="small text-gray-500">
                        Menampilkan {{ $logs->firstItem() }}-{{ $logs->lastItem() }} dari {{ $logs->total() }} aktivitas
                    </div>
                    {{ $logs->links() }}
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
